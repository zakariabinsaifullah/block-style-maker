<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen: site-wide global custom CSS.
 *
 * @since 1.0.0
 */
class BLSM_Settings {

	const CAP         = 'edit_theme_options';
	const OPTION      = 'blsm_global_css';
	const GROUP       = 'blsm_settings_group';

	/**
	 * Settings page hook suffix, for targeted asset loading.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_editor' ) );

		// Output the global CSS site-wide.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_global_css' ) );
	}

	public function add_menu() {
		$this->hook_suffix = add_submenu_page(
			'edit.php?post_type=blsm_style',
			__( 'Settings', 'block-styles-manager' ),
			__( 'Settings', 'block-styles-manager' ),
			self::CAP,
			'blsm-settings',
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_global_css' ),
				'default'           => '',
			)
		);
	}

	/**
	 * Sanitize the global CSS; keep the previous value if it is unsafe.
	 *
	 * @param string $input Raw CSS.
	 * @return string
	 */
	public function sanitize_global_css( $input ) {
		$helper = new BLSM_Helper();
		$result = $helper->sanitize_css( (string) $input );

		if ( is_wp_error( $result ) ) {
			add_settings_error(
				self::OPTION,
				'blsm_unsafe_css',
				$result->get_error_message() . ' ' . __( 'Your previously saved global CSS was kept unchanged.', 'block-styles-manager' )
			);
			return (string) get_option( self::OPTION, '' );
		}

		return $result;
	}

	/**
	 * Print the global CSS on the front end (no separate HTTP request).
	 */
	public function enqueue_global_css() {
		$css = (string) get_option( self::OPTION, '' );
		if ( '' === trim( $css ) ) {
			return;
		}
		wp_register_style( 'blsm-global-css', false, array(), BLSM_VERSION );
		wp_enqueue_style( 'blsm-global-css' );
		wp_add_inline_style( 'blsm-global-css', $css );
	}

	/**
	 * Load the CodeMirror editor on the settings screen only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_editor( $hook ) {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		$settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
		if ( false === $settings ) {
			return; // User disabled the syntax highlighter.
		}

		$init = 'jQuery(function($){ if(window.wp&&wp.codeEditor){ var s=' . wp_json_encode( $settings ) . ';'
			. ' s.codemirror=$.extend({},s.codemirror,{lineNumbers:true,lint:true,gutters:["CodeMirror-lint-markers"]});'
			. ' wp.codeEditor.initialize("blsm-global-css-editor", s); } });';
		wp_add_inline_script( 'code-editor', $init );
	}

	public function render_page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'block-styles-manager' ) );
		}

		$css = (string) get_option( self::OPTION, '' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Block Styles: Settings', 'block-styles-manager' ); ?></h1>
			<?php settings_errors(); ?>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<h2><?php esc_html_e( 'Global Custom CSS', 'block-styles-manager' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'CSS added here loads on every page of your site. Use it for site-wide tweaks that are not tied to a single block style.', 'block-styles-manager' ); ?>
				</p>
				<textarea
					id="blsm-global-css-editor"
					name="<?php echo esc_attr( self::OPTION ); ?>"
					rows="12"
					class="large-text code"
				><?php echo esc_textarea( $css ); ?></textarea>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
