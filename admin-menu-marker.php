<?php
/**
 * Plugin Name:       Admin Menu Marker
 * Plugin URI:        https://wordpress.org/plugins/admin-menu-marker/
 * Description:       Mark visible WordPress admin menu items with individual colors and display styles.
 * Version:           2.0.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            RedRice Solutions GmbH
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       admin-menu-marker
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMM_VERSION', '2.0.2' );
define( 'AMM_FILE', __FILE__ );
define( 'AMM_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMM_URL', plugin_dir_url( __FILE__ ) );

require_once AMM_DIR . 'includes/class-admin-menu-marker-menu-registry.php';
require_once AMM_DIR . 'includes/class-admin-menu-marker-settings.php';
require_once AMM_DIR . 'includes/class-admin-menu-marker-plugin.php';

Admin_Menu_Marker_Plugin::init();
