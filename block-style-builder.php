<?php
/**
 * Plugin Name: Block Style Builder
 * Description: Create custom block styles for any existing blocks.
 * Version: 1.0.0
 * Author: Zakaria Binsaifullah
 * Text Domain: block-style-builder
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLSB_VERSION', '1.0.0' );
define( 'BLSB_PATH', plugin_dir_path( __FILE__ ) );
define( 'BLSB_URL', plugin_dir_url( __FILE__ ) );

require_once BLSB_PATH . 'includes/class-helper.php';
require_once BLSB_PATH . 'includes/class-cpt.php';
require_once BLSB_PATH . 'includes/class-cache.php';
require_once BLSB_PATH . 'includes/class-admin.php';
require_once BLSB_PATH . 'includes/class-renderer.php';

function blsb_init() {
	$cpt = new BLSB_CPT();
	$cpt->init();

	$cache = new BLSB_Cache();

	if ( is_admin() ) {
		$admin = new BLSB_Admin( $cache );
		$admin->init();
	}

	$renderer = new BLSB_Renderer();
	$renderer->init();
}
add_action( 'plugins_loaded', 'blsb_init' );

// Activation hook to flush rewrite rules
register_activation_hook( __FILE__, 'blsb_activate' );
function blsb_activate() {
	require_once BLSB_PATH . 'includes/class-cpt.php';
	$cpt = new BLSB_CPT();
	$cpt->register_post_type();
	flush_rewrite_rules();
}
