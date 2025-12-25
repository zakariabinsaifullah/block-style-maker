<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BSM_Admin {

	private $cache;

	public function __construct( $cache ) {
		$this->cache = $cache;
	}

	public function init() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_post' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	public function enqueue_scripts( $hook ) {
		global $post;

		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		if ( 'bsm_style' !== $post->post_type ) {
			return;
		}

		// Enqueue CodeMirror
		$settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );

		wp_enqueue_style( 'bsm-admin-css', BSM_URL . 'assets/css/admin.css', array(), BSM_VERSION );
		wp_enqueue_script( 'bsm-admin-js', BSM_URL . 'assets/js/admin.js', array( 'jquery' ), BSM_VERSION, true );

		// Pass available blocks to JS
		$registered_blocks = WP_Block_Type_Registry::get_instance()->get_all_registered();
		$blocks_data = array();
		foreach ( $registered_blocks as $name => $block ) {
			$blocks_data[] = array(
				'name' => $name,
				'title' => $block->title,
			);
		}
		
		// Sort blocks by title
		usort( $blocks_data, function( $a, $b ) {
			return strcmp( $a['title'], $b['title'] );
		} );

		wp_localize_script( 'bsm-admin-js', 'bsmData', array(
			'codeEditor' => $settings,
			'blocks' => $blocks_data,
		) );
	}

	public function add_meta_boxes() {
		add_meta_box(
			'bsm_style_options',
			__( 'Style Options', 'block-style-maker' ),
			array( $this, 'render_meta_box' ),
			'bsm_style',
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'bsm_save_style', 'bsm_nonce' );

		$target_blocks = get_post_meta( $post->ID, '_bsm_target_blocks', true );
		if ( ! is_array( $target_blocks ) ) {
			$target_blocks = array();
		}
		$css_code = get_post_meta( $post->ID, '_bsm_css_code', true );
		?>
		<div class="bsm-meta-box">
			<div class="bsm-field">
				<label for="bsm-target-blocks"><?php _e( 'Target Blocks', 'block-style-maker' ); ?></label>
				<select id="bsm-target-blocks" name="bsm_target_blocks[]" multiple style="width: 100%; height: 200px;">
					<!-- Populated by JS -->
				</select>
				<p class="description"><?php _e( 'Select the blocks this style applies to. Hold Ctrl/Cmd to select multiple.', 'block-style-maker' ); ?></p>
			</div>

			<div class="bsm-field">
				<label for="bsm-css-code"><?php _e( 'CSS Code', 'block-style-maker' ); ?></label>
				<div class="bsm-helper-text">
					<?php _e( 'Generated Selector: ', 'block-style-maker' ); ?> <code id="bsm-generated-selector"></code>
				</div>
				<textarea id="bsm-css-code" name="bsm_css_code"><?php echo esc_textarea( $css_code ); ?></textarea>
			</div>
		</div>
		
		<!-- Hidden input to store selected values for JS to read on load -->
		<input type="hidden" id="bsm-saved-blocks" value="<?php echo esc_attr( json_encode( $target_blocks ) ); ?>">
		<?php
	}

	public function save_post( $post_id ) {
		if ( ! isset( $_POST['bsm_nonce'] ) || ! wp_verify_nonce( $_POST['bsm_nonce'], 'bsm_save_style' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		
		// Security check: Only allow users who can edit theme options (admins) to save CSS
		// This is a crucial security measure as CSS can be used for defacement
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		if ( isset( $_POST['bsm_target_blocks'] ) ) {
			$blocks = array_map( 'sanitize_text_field', $_POST['bsm_target_blocks'] );
			update_post_meta( $post_id, '_bsm_target_blocks', $blocks );
		} else {
			delete_post_meta( $post_id, '_bsm_target_blocks' );
		}

		if ( isset( $_POST['bsm_css_code'] ) ) {
			// We allow CSS, so we don't use sanitize_text_field which strips tags.
			// However, we should still be careful. Since we restricted to admins, it's generally acceptable.
			// Ideally we would use a CSS sanitizer, but WP doesn't have a robust one built-in for this context easily accessible.
			// For now, we trust the admin.
			update_post_meta( $post_id, '_bsm_css_code', $_POST['bsm_css_code'] );
		}

		// Update Cache
		$this->cache->update_cache();
	}
}
