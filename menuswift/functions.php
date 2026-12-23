<?php
/** MenuSwift: loads the parts of the theme. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MSW_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );
define( 'MSW_DIR', get_template_directory() );
define( 'MSW_URL', get_template_directory_uri() );

foreach ( array( 'options', 'setup', 'menu-items', 'blocks', 'form', 'schema', 'speed', 'customizer', 'tailwind', 'connect' ) as $msw_part ) {
	require MSW_DIR . '/inc/' . $msw_part . '.php';
}
if ( is_admin() ) {
	require_once MSW_DIR . '/inc/admin.php';
	require_once MSW_DIR . '/inc/connect-admin.php';
}