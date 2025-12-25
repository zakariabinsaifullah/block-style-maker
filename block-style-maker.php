<?php
/**
 * Plugin Name: Block Style Maker
 * Description: Create custom block styles for any existing blocks.
 * Version: 1.0.0
 * Author: Zakaria Binsaifullah
 * Text Domain: block-style-maker
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BSM_VERSION', '1.0.0' );
define( 'BSM_PATH', plugin_dir_path( __FILE__ ) );
define( 'BSM_URL', plugin_dir_url( __FILE__ ) );

require_once BSM_PATH . 'includes/class-cpt.php';
require_once BSM_PATH . 'includes/class-cache.php';
require_once BSM_PATH . 'includes/class-admin.php';
require_once BSM_PATH . 'includes/class-renderer.php';

function bsm_init() {
	$cpt = new BSM_CPT();
	$cpt->init();

	$cache = new BSM_Cache();

	if ( is_admin() ) {
		$admin = new BSM_Admin( $cache );
		$admin->init();
	}

	$renderer = new BSM_Renderer();
	$renderer->init();
}
add_action( 'plugins_loaded', 'bsm_init' );

// Activation hook to flush rewrite rules
register_activation_hook( __FILE__, 'bsm_activate' );
function bsm_activate() {
	require_once BSM_PATH . 'includes/class-cpt.php';
	$cpt = new BSM_CPT();
	$cpt->register_post_type();
	flush_rewrite_rules();
}
