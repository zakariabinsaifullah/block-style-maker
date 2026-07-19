<?php
/**
 * Plugin Name: Block Styles Manager
 * Description: Create custom block styles for any existing blocks.
 * Version: 1.0.0
 * Author: Zakaria Binsaifullah
 * Text Domain: block-styles-manager
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLSM_VERSION', '1.0.0' );
define( 'BLSM_PATH', plugin_dir_path( __FILE__ ) );
define( 'BLSM_URL', plugin_dir_url( __FILE__ ) );

require_once BLSM_PATH . 'includes/class-helper.php';
require_once BLSM_PATH . 'includes/class-cpt.php';
require_once BLSM_PATH . 'includes/class-cache.php';
require_once BLSM_PATH . 'includes/class-admin.php';
require_once BLSM_PATH . 'includes/class-import-export.php';
require_once BLSM_PATH . 'includes/class-settings.php';
require_once BLSM_PATH . 'includes/class-renderer.php';
require_once BLSM_PATH . 'includes/class-cli.php';

function blsm_init() {
	$cpt = new BLSM_CPT();
	$cpt->init();

	$cache = new BLSM_Cache();
	$cache->init();

	// Settings need a front-end hook (global CSS), so init outside is_admin().
	$settings = new BLSM_Settings();
	$settings->init();

	if ( is_admin() ) {
		$admin = new BLSM_Admin( $cache );
		$admin->init();

		$import_export = new BLSM_ImportExport( $cache );
		$import_export->init();
	}

	$renderer = new BLSM_Renderer();
	$renderer->init();
}
add_action( 'plugins_loaded', 'blsm_init' );

// Activation hook to flush rewrite rules
register_activation_hook( __FILE__, 'blsm_activate' );
function blsm_activate() {
	require_once BLSM_PATH . 'includes/class-cpt.php';
	$cpt = new BLSM_CPT();
	$cpt->register_post_type();
	flush_rewrite_rules();
}
