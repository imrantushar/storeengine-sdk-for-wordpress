<?php
// A 200 answer with nothing usable in it (empty, not JSON, no data) is a failed
// check, not a fatal error: it is cached as a failure and not asked again at once.
$GLOBALS['se_t_raw'] = '';

// Runs after the fake server in the bootstrap and replaces its body.
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	if ( ! preg_match( '#license\.example\.test.*/software/(check-update|package-info)/#', $url ) ) {
		return $pre;
	}

	return [ 'headers' => [], 'body' => $GLOBALS['se_t_raw'], 'response' => [ 'code' => 200, 'message' => 'OK' ], 'cookies' => [], 'filename' => null ];
}, 2, 3 );

// Whether the stored update entry is the failure marker (not just unreadable).
$failed = function ( $updater ) {
	return ( function () {
		$info = get_site_transient( $this->cache_key . 'plugin_update' );

		return is_object( $info ) && ! empty( $info->se_sdk_check_failed );
	} )->call( $updater );
};

foreach ( [ '', '<html></html>', '{}', '[]', '{"message":"ok"}', '"ok"', 'true' ] as $raw ) {
	se_t_reset_state();
	$GLOBALS['se_t_raw'] = $raw;
	$label               = '' === $raw ? 'empty body' : $raw;
	$updater             = se_t_pro()->updater();

	// Each call stands for a new page load, so drop the per-request cache.
	$page_load = function () use ( $updater ) {
		( function () {
			$this->runtime_cache = [];
		} )->call( $updater );

		return se_t_call( $updater, 'get_information', 'plugin_information' );
	};

	try {
		$first  = $page_load();
		$second = $page_load();
		se_t_assert( false === $first && false === $second, "{$label}: details screen gets no data" );
		se_t_assert( 1 === count( se_t_hits( 'check-update' ) ), "{$label}: asked once (got " . count( se_t_hits( 'check-update' ) ) . ')' );

		$updater->refresh_single();
		se_t_assert( $failed( $updater ), "{$label}: background check records a failure" );
	} catch ( \Throwable $e ) {
		se_t_assert( false, "{$label}: threw " . $e->getMessage() );
	}
}

// The batch path stores an empty answer as a failure too.
se_t_reset_state();
$updater = se_t_pro()->updater();
$updater->store_update_response( [ 'success' => true, 'data' => [] ] );
se_t_assert( $failed( $updater ), 'empty batch item is recorded as a failure' );
