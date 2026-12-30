<?php
// Multisite: the Plugins screens name the sites whose data goes with the plugin. A single site ignores `sites`.
$GLOBALS['se_t_remove'] = true;
$insights               = se_t_free()->insights();
$insights->init(); // The fixture runs with insights off.
$sites  = [ get_current_blog_id() ];
$config = [
	'get'           => '__return_true',
	'set'           => function ( bool $on ) {
		$GLOBALS['se_t_remove'] = $on;
	},
	'sites'         => function () use ( &$sites ) {
		return $sites;
	},
	'settings_path' => 'admin.php?page=x&tab=y',
];
$notice = function ( string $hook = 'admin_notices', string $page = 'plugins.php' ) use ( $insights ) {
	$GLOBALS['pagenow'] = $page;
	ob_start();
	'admin_notices' === $hook ? $insights->data_removal_notice() : $insights->network_data_removal_notice();

	return ob_get_clean();
};
$admin  = (int) get_users( [ 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ] )[0];
wp_set_current_user( $admin );
$insights->set_data_removal( $config );

if ( ! is_multisite() ) {
	se_t_assert( $insights->can_offer_data_removal(), 'single site: the modal still offers the choice' );
	se_t_assert( false !== strpos( $notice(), 'Your data will be erased' ), 'single site: the ordinary notice is shown' );
	se_t_assert( '' === $notice( 'network_admin_notices' ), 'single site: no network notice' );
	$insights->set_data_removal( [ 'sites' => $config['sites'] ] );
	se_t_assert( ! $insights->has_data_removal(), 'single site: `sites` alone is no config' );
	return;
}

se_t_assert( false !== has_action( 'network_admin_notices', [ $insights, 'network_data_removal_notice' ] ), 'network: runs in the network admin' );
foreach ( [ 'admin_notices', 'network_admin_notices' ] as $hook ) {
	$html = $notice( $hook );
	se_t_assert( 1 === substr_count( $html, 'Deleting SE SDK Fixture free will erase the data of these sites' ), "$hook: shown once" );
	se_t_assert( false !== strpos( $html, 'href="' . esc_url( admin_url( 'admin.php?page=x&tab=y' ) ) . '"' ) && false !== strpos( $html, '(' . esc_html( home_url() ) . ')' ), "$hook: the site is named and linked" );
	se_t_assert( '' === $notice( $hook, 'index.php' ), "$hook: only on the Plugins screen" );
}
se_t_assert( ! $insights->can_offer_data_removal() && null === $insights->get_data_removal_notice(), 'network: no choice in the modal' );

add_filter( 'pre_option_blogname', $own_name = function () {
	return 'A <b>& B';
} );
se_t_assert( false !== strpos( $notice(), 'A &lt;b&gt;&amp; B' ), 'network: site names are escaped' );
remove_filter( 'pre_option_blogname', $own_name );

$sites = array_fill( 0, 12, get_current_blog_id() );
$html  = $notice();
se_t_assert( 10 === substr_count( $html, '<li>' ) && false !== strpos( $html, 'And 2 more sites.' ), 'network: ten sites are named, the others counted' );
$sites = [];
se_t_assert( '' === $notice(), 'network: nothing when no site deletes its data' );
$sites = [ get_current_blog_id() ];

$insights->set_data_removal( $config + [ 'network_notice_title' => 'Own title', 'network_notice' => 'Own <i>text</i>' ] );
se_t_assert( false !== strpos( $notice(), 'Own title' ) && false !== strpos( $notice(), 'Own &lt;i&gt;text&lt;/i&gt;' ), 'network: own texts are used and escaped' );
$insights->set_data_removal( $config + [ 'notice' => false ] );
se_t_assert( '' === $notice(), 'network: false switches it off' );
$insights->set_data_removal( [ 'sites' => $config['sites'] ] );
se_t_assert( false !== strpos( $notice(), '<li>' ) && false === strpos( $notice(), '<a ' ), 'network: works without `get`, `set` and a settings path' );

add_filter( 'wp_is_large_network', '__return_true' );
se_t_assert( '' === $notice(), 'network: not on a large network' );
remove_filter( 'wp_is_large_network', '__return_true' );

$insights->set_data_removal( [ 'get' => $config['get'], 'set' => $config['set'] ] );
se_t_assert( false !== strpos( $notice(), 'Your data will be erased' ) && '' === $notice( 'network_admin_notices' ), 'network: without `sites` nothing changes' );

$insights->set_data_removal( $config );
$_REQUEST['_wpnonce'] = wp_create_nonce( se_t_free()->getHookName( 'insight_action' ) );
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
ob_end_clean();
se_t_assert( true === $GLOBALS['se_t_remove'], 'network: the modal request can\'t change one site\'s setting' );

wp_set_current_user( 0 );
se_t_assert( '' === $notice(), 'network: who may not delete plugins gets no notice' );
