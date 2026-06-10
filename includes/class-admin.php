<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSB_Admin {

	private $cache;

	public function __construct( $cache ) {
		$this->cache = $cache;
	}

	public function init() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_post' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_notices', array( $this, 'css_error_notice' ) );
		
		// Custom Columns
		add_filter( 'manage_blsb_style_posts_columns', array( $this, 'add_admin_columns' ) );
		add_action( 'manage_blsb_style_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );
	}

	public function enqueue_scripts( $hook ) {
		global $post;

		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		if ( 'blsb_style' !== $post->post_type ) {
			return;
		}

		// Enqueue CodeMirror
		$settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );

		wp_enqueue_style( 'blsb-slimselect-css', BLSB_URL . 'assets/css/slimselect.css', array(), '2.8.2' );
		wp_enqueue_style( 'blsb-admin-css', BLSB_URL . 'assets/css/admin.css', array( 'blsb-slimselect-css' ), BLSB_VERSION );

		wp_enqueue_script( 'blsb-slimselect-js', BLSB_URL . 'assets/js/slimselect.min.js', array(), '2.8.2', true );
		wp_enqueue_script( 'blsb-admin-js', BLSB_URL . 'assets/js/admin.js', array( 'jquery', 'blsb-slimselect-js' ), BLSB_VERSION, true );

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

		wp_localize_script( 'blsb-admin-js', 'blsbData', array(
			'codeEditor' => $settings,
			'blocks' => $blocks_data,
		) );
	}

	public function add_meta_boxes() {
		add_meta_box(
			'blsb_style_options',
			__( 'Style Options', 'block-style-builder' ),
			array( $this, 'render_meta_box' ),
			'blsb_style',
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( 'blsb_save_style', 'blsb_nonce' );

		$target_blocks = get_post_meta( $post->ID, '_blsb_target_blocks', true );
		if ( ! is_array( $target_blocks ) ) {
			$target_blocks = array();
		}
		$css_code = get_post_meta( $post->ID, '_blsb_css_code', true );
		?>
		<div class="blsb-meta-box">
			<div class="blsb-field">
				<label for="blsb-target-blocks"><?php esc_html_e( 'Target Blocks', 'block-style-builder' ); ?></label>
				<select id="blsb-target-blocks" name="blsb_target_blocks[]" multiple style="width: 100%; height: 200px;">
					<!-- Populated by JS -->
				</select>
				
			</div>

			<div class="blsb-field">
				<label for="blsb-css-code"><?php esc_html_e( 'CSS Code', 'block-style-builder' ); ?></label>
				<div class="blsb-helper-text">
					<?php esc_html_e( 'Generated Selector: ', 'block-style-builder' ); ?> <code id="blsb-generated-selector"></code>
					<button type="button" id="blsb-copy-selector" class="button button-small" style="margin-left: 10px;"><?php esc_html_e( 'Copy', 'block-style-builder' ); ?></button>
					<span id="blsb-copy-success" style="display:none; margin-left: 10px; color: #007017; font-weight: 500;"><?php esc_html_e( 'Copied!', 'block-style-builder' ); ?></span>
				</div>
				<textarea id="blsb-css-code" name="blsb_css_code"><?php echo esc_textarea( $css_code ); ?></textarea>
			</div>
		</div>
		
		<!-- Hidden input to store selected values for JS to read on load -->
		<input type="hidden" id="blsb-saved-blocks" value="<?php echo esc_attr( json_encode( $target_blocks ) ); ?>">
		<?php
	}

	public function save_post( $post_id ) {
		if ( ! isset( $_POST['blsb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['blsb_nonce'] ) ), 'blsb_save_style' ) ) {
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

		if ( isset( $_POST['blsb_target_blocks'] ) ) {
			$blocks = array_map( 'sanitize_text_field', wp_unslash( $_POST['blsb_target_blocks'] ) );
			update_post_meta( $post_id, '_blsb_target_blocks', $blocks );
		} else {
			delete_post_meta( $post_id, '_blsb_target_blocks' );
		}

		if ( isset( $_POST['blsb_css_code'] ) ) {
			$helper = new BLSB_Helper();
			$sanitized_css = $helper->sanitize_css( wp_unslash( $_POST['blsb_css_code'] ) );

			// Only overwrite the stored CSS when sanitization succeeds. If the CSS
			// is flagged as unsafe we keep the previously saved value instead of
			// blanking it out, and surface a notice to the editor.
			if ( is_wp_error( $sanitized_css ) ) {
				set_transient( 'blsb_css_error_' . $post_id, $sanitized_css->get_error_message(), 60 );
			} else {
				update_post_meta( $post_id, '_blsb_css_code', $sanitized_css );
			}
		}

		// Update Cache
		$this->cache->update_cache();
	}

	public function css_error_notice() {
		global $post;

		if ( ! $post || 'blsb_style' !== $post->post_type ) {
			return;
		}

		$message = get_transient( 'blsb_css_error_' . $post->ID );
		if ( $message ) {
			delete_transient( 'blsb_css_error_' . $post->ID );
			printf(
				'<div class="notice notice-error is-dismissible"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Block Style Builder:', 'block-style-builder' ),
				esc_html( $message . ' ' . __( 'Your previously saved CSS was kept unchanged.', 'block-style-builder' ) )
			);
		}
	}

	public function add_admin_columns( $columns ) {
		// Insert "Blocks" column before "Date"
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			if ( 'date' === $key ) {
				$new_columns['blsb_blocks'] = __( 'Blocks', 'block-style-builder' );
			}
			$new_columns[ $key ] = $value;
		}
		return $new_columns;
	}

	public function render_admin_columns( $column, $post_id ) {
		if ( 'blsb_blocks' === $column ) {
			$target_blocks = get_post_meta( $post_id, '_blsb_target_blocks', true );
			if ( is_array( $target_blocks ) && ! empty( $target_blocks ) ) {
				// Clean up block names for display (e.g. core/paragraph -> paragraph)
				$display_blocks = array_map( function( $block ) {
					return str_replace( 'core/', '', $block );
				}, $target_blocks );
				
				echo esc_html( implode( ', ', $display_blocks ) );
			} else {
				echo '<span style="color: #999;">' . esc_html__( 'No blocks selected', 'block-style-builder' ) . '</span>';
			}
		}
	}
}
