<?php
// While the product's delete setting is on, the deactivation modal warns and offers to keep the data.
$GLOBALS['se_t_remove'] = false;
$insights               = se_t_free()->insights();
$accessors              = [
	'get' => function () {
		return $GLOBALS['se_t_remove'];
	},
	'set' => function ( bool $on ) {
		$GLOBALS['se_t_remove'] = $on;
	},
];
$render                 = function () use ( $insights ) {
	$GLOBALS['pagenow'] = 'plugins.php';
	ob_start();
	$insights->deactivate_scripts();

	return ob_get_clean();
};
$chosen                 = function ( string $html ) {
	return preg_match( '#name="se-sdk-fixture-free-data-removal" value="([01])"\s+checked#', $html, $m ) ? $m[1] : null;
};

wp_set_current_user( (int) get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] );

$insights->set_data_removal( null );
$html = $render();
$hidden = function ( string $html ) use ( $chosen ) {
	return null === $chosen( $html ) && false === strpos( $html, 'confirm-removal' ) && false !== strpos( $html, 'Quick Feedback' );
};
se_t_assert( $hidden( $html ), 'no config: nothing about data is shown' );

$insights->set_data_removal( $accessors );
se_t_assert( $hidden( $render() ), 'setting off: nothing about data is shown' );
$GLOBALS['se_t_remove'] = true;
$html                   = $render();
se_t_assert( '1' === $chosen( $html ) && false !== strpos( $html, 'If you delete SE SDK Fixture free later' ), 'setting on: "delete" is chosen, with default texts' );

$notice = function () use ( $insights ) {
	ob_start();
	$insights->data_removal_notice();

	return ob_get_clean();
};
$insights->init(); // The fixture runs with insights off.
se_t_assert( false !== has_action( 'admin_notices', [ $insights, 'data_removal_notice' ] ), 'notice: runs on every admin screen' );
se_t_assert( false !== strpos( $notice(), '<h3>Your data will be erased if you delete SE SDK Fixture free</h3>' ) && false !== strpos( $notice(), 'Deleting data is turned on' ) && false === strpos( $notice(), '<a ' ), 'notice: shown while the setting is on, with title and text, without a button by default' );
$insights->set_data_removal( $accessors + [ 'notice_title' => 'Own <b>title</b>', 'notice' => 'Own <i>notice</i>', 'settings_url' => 'http://example.test/?a=1&b=2' ] );
se_t_assert( false !== strpos( $notice(), 'Own &lt;i&gt;notice&lt;/i&gt;' ) && false !== strpos( $notice(), 'Own &lt;b&gt;title&lt;/b&gt;' ) && false !== strpos( $notice(), 'href="http://example.test/?a=1&#038;b=2"' ), 'notice: own title, text and link are used and escaped' );
$insights->set_data_removal( $accessors + [ 'notice' => false ] );
se_t_assert( '' === $notice() && null === $insights->get_data_removal_notice(), 'notice: false switches it off' );
$insights->set_data_removal( $accessors );
$GLOBALS['se_t_remove'] = false;
se_t_assert( '' === $notice(), 'notice: gone when the setting is off' );
$GLOBALS['se_t_remove'] = true;

$insights->set_data_removal( $accessors + [ 'label' => 'Old label' ] );
se_t_assert( false !== strpos( $render(), '<span>Old label</span>' ), 'the label of older configs is still shown' );

$calls = 0;
$insights->set_data_removal( $accessors + [
	'delete_text' => function () use ( &$calls ) {
		++$calls;

		return 'Gone <b>& done</b>';
	},
	'keep_text'   => 'Trim', // Also the name of a PHP function: must stay text.
	'note'        => 'My note',
] );
se_t_assert( 0 === $calls, 'a Closure text is not read before the modal is shown' );
$html = $render();
se_t_assert( false !== strpos( $html, '<span>Gone &lt;b&gt;&amp; done&lt;/b&gt;</span>' ), 'own text is used and escaped' );
se_t_assert( false !== strpos( $html, '<span>Trim</span>' ) && false !== strpos( $html, '>My note</p>' ), 'own plain texts are used as they are' );

wp_set_current_user( 0 );
se_t_assert( ! $insights->can_offer_data_removal(), 'who may not delete plugins gets no choice' );
se_t_assert( '' === $notice(), 'who may not delete plugins gets no notice' );

// The request behind "keep": it can only turn the setting off.
$post = function ( string $nonce ) use ( $insights ) {
	$_REQUEST['_wpnonce'] = $nonce;
	$_POST                = [ 'remove_data' => '1', 'confirmed' => '1' ];
	add_filter( 'wp_doing_ajax', '__return_true' );
	add_filter( 'wp_die_ajax_handler', function () {
		return function () {
			throw new \RuntimeException( 'done' );
		};
	} );
	ob_start();
	try {
		$insights->data_removal_submission();
	} catch ( \RuntimeException $e ) {
		unset( $e );
	}

	return ob_get_clean();
};
$action = se_t_free()->getHookName( 'insight_action' );
$post( wp_create_nonce( $action ) );
se_t_assert( true === $GLOBALS['se_t_remove'], 'keep: refused without the right to delete plugins' );
wp_set_current_user( (int) get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0] );
$post( 'wrong' );
se_t_assert( true === $GLOBALS['se_t_remove'], 'keep: refused without a valid nonce' );
$post( wp_create_nonce( $action ) );
se_t_assert( false === $GLOBALS['se_t_remove'], 'keep: turns the setting off' );
$post( wp_create_nonce( $action ) );
se_t_assert( false === $GLOBALS['se_t_remove'], 'the request can never turn it on' );
