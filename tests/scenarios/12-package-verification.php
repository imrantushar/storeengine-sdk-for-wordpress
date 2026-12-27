<?php
// A package comes from a trusted host on every hop and matches its checksum.
$client = se_t_pro();
$body   = 'zip ' . wp_rand();
$base   = 'https://license.example.test/files/';
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( $base, $body ) {
	$go = [ $base . 'hop' => $base . 'good', $base . 'evil' => 'https://evil.example/x.zip', $base . 'plain' => 'http://license.example.test/files/good', $base . 'loop' => $base . 'loop' ];
	if ( isset( $go[ $url ] ) ) {
		return [ 'headers' => [ 'location' => $go[ $url ] ], 'body' => '', 'response' => [ 'code' => 302, 'message' => '' ], 'cookies' => [], 'filename' => $args['filename'] ];
	}
	if ( $base . 'good' === $url || false !== strpos( $url, 'evil.example' ) || 0 === strpos( $url, 'http://' ) ) {
		$GLOBALS['se_t_fetched'][] = $url;
		file_put_contents( $args['filename'], $body );
		return [ 'headers' => [], 'body' => '', 'response' => [ 'code' => 200, 'message' => '' ], 'cookies' => [], 'filename' => $args['filename'] ];
	}
	return $pre;
}, 5, 3 ); // After the fake license server.
$code = fn( $r ) => is_wp_error( $r ) ? $r->get_error_code() : ( is_string( $r ) ? file_get_contents( $r ) : $r );
$pre  = fn( $url, $sha = '' ) => $client->updater()->verify_package_download( false, $url, null, [ 'plugin' => $client->getBasename(), 'storeengine_sdk' => [ 'sha256' => $sha ] ] );
$sha  = hash( 'sha256', $body );
foreach ( [ 'https://evil.example/x', 'http://license.example.test/x', 'https://example.test/x', 'https://license.example.test:8443/x', 'https://license.example.test@evil.example/x' ] as $url ) {
	se_t_assert( is_wp_error( $client->is_trusted_package_url( $url ) ), 'refused: ' . $url );
}
se_t_assert( true === $client->is_trusted_package_url( $base . 'good' ), 'the license host is accepted' );
se_t_assert( $body === $code( $pre( $base . 'good', $sha ) ), 'the published file is used' );
se_t_assert( $body === $code( $pre( $base . 'hop', $sha ) ), 'a redirect on the same host is followed' );
$GLOBALS['se_t_fetched'] = [];
se_t_assert( 'sdk-untrusted-package-host' === $code( $pre( $base . 'evil', $sha ) ), 'a redirect to another host is refused' );
se_t_assert( 'sdk-untrusted-package-url' === $code( $pre( $base . 'plain', $sha ) ), 'a redirect to http is refused' );
se_t_assert( [] === $GLOBALS['se_t_fetched'], 'and nothing was fetched from there' );
se_t_assert( 'sdk-download-failed' === $code( $pre( $base . 'loop', $sha ) ), 'a redirect loop ends' );
se_t_assert( 'sdk-package-hash-mismatch' === $code( $pre( $base . 'good', str_repeat( 'a', 64 ) ) ), 'a swapped file is refused' );
se_t_assert( $body === $code( $pre( $base . 'good' ) ), 'without a checksum it installs, unless the product requires one' );
$p = new ReflectionProperty( $client, 'require_checksum' );
$p->setAccessible( true );
$p->setValue( $client, true );
se_t_assert( 'sdk-package-hash-missing' === $code( $pre( $base . 'good' ) ), 'a product that requires a checksum is not installed without' );
unset( $_SERVER['SERVER_ADDR'] );
add_filter( 'pre_http_request', fn( $r, $a, $u ) => false !== strpos( $u, 'icanhazip' ) ? new WP_Error( 'x' ) : $r, 0, 3 );
set_error_handler( function ( $n, $m ) { $GLOBALS['se_t_warned'] = $m; return true; } );
se_t_assert( '' === $client->get_server_ip_address() && empty( $GLOBALS['se_t_warned'] ), 'no server address on the command line: empty, no warning' );
restore_error_handler();
