<?php
/**
 * Plugin Name:       Presentkort (Swish & PDF)
 * Plugin URI:        https://lentzit.se
 * Description:       Sälj digitala presentkort med Swish (vanligt företagsnummer, utan API) och automatisk PDF via e-post. Kortkod: [presentkort_swish]
 * Version:           1.0.3
 * Requires at least: 6.0
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Lentzit AB
 * Author URI:        https://lentzit.se
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       presentkort-swish
 */

defined( 'ABSPATH' ) || exit;

define( 'PKS_VERSION', '1.0.3' );
define( 'PKS_DB_VERSION', '2' );
define( 'PKS_FILE', __FILE__ );
define( 'PKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'PKS_URL', plugin_dir_url( __FILE__ ) );

require_once PKS_DIR . 'includes/class-settings.php';
require_once PKS_DIR . 'includes/class-db.php';
require_once PKS_DIR . 'includes/class-pdf.php';
require_once PKS_DIR . 'includes/class-mailer.php';
require_once PKS_DIR . 'includes/class-rest.php';
require_once PKS_DIR . 'includes/class-shortcode.php';
require_once PKS_DIR . 'includes/class-admin.php';

register_activation_hook( __FILE__, array( 'PKS_DB', 'install' ) );

add_action( 'plugins_loaded', array( 'PKS_DB', 'maybe_upgrade' ) );
add_action( 'rest_api_init', array( 'PKS_REST', 'register_routes' ) );
PKS_Shortcode::init();
if ( is_admin() ) {
	PKS_Admin::init();
}
