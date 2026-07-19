<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSM_Admin {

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
		add_filter( 'manage_blsm_style_posts_columns', array( $this, 'add_admin_columns' ) );
		add_action( 'manage_blsm_style_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );

		// Row actions (enable/disable, duplicate) and their handlers.
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_blsm_toggle', array( $this, 'handle_toggle' ) );
		add_action( 'admin_post_blsm_duplicate', array( $this, 'handle_duplicate' ) );
	}

	public function enqueue_scripts( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'blsm_style' !== $screen->post_type ) {
			return;
		}

		// Enqueue CodeMirror
		$settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );

		wp_enqueue_style( 'blsm-slimselect-css', BLSM_URL . 'assets/css/slimselect.css', array(), '2.8.2' );
		wp_enqueue_style( 'blsm-admin-css', BLSM_URL . 'assets/css/admin.css', array( 'blsm-slimselect-css' ), BLSM_VERSION );

		wp_enqueue_script( 'blsm-slimselect-js', BLSM_URL . 'assets/js/slimselect.min.js', array(), '2.8.2', true );
		wp_enqueue_script( 'blsm-admin-js', BLSM_URL . 'assets/js/admin.js', array( 'jquery', 'blsm-slimselect-js' ), BLSM_VERSION, true );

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

		wp_localize_script( 'blsm-admin-js', 'blsmData', array(
			'codeEditor'      => $settings,
			'blocks'          => $blocks_data,
			// Stylesheets loaded inside the preview iframe so sample blocks
			// resemble the real front end.
			'blockLibraryCss' => includes_url( 'css/dist/block-library/style.min.css' ),
			'globalStyles'    => wp_get_global_stylesheet(),
			'i18n'            => array(
				'previewEmpty'    => __( 'Select a target block to preview your style.', 'block-styles-manager' ),
				'unscopedWarning' => __( 'These selectors are not scoped to this style and may affect the whole site:', 'block-styles-manager' ),
				'sampleText'      => __( 'The quick brown fox jumps over the lazy dog.', 'block-styles-manager' ),
				'sampleHeading'   => __( 'Sample Heading', 'block-styles-manager' ),
				'sampleButton'    => __( 'Button', 'block-styles-manager' ),
				'sampleQuote'     => __( 'Design is not just what it looks like and feels like. Design is how it works.', 'block-styles-manager' ),
				'sampleCite'      => __( 'Steve Jobs', 'block-styles-manager' ),
			),
		) );
	}

	public function add_meta_boxes() {
		add_meta_box(
			'blsm_style_options',
			__( 'Style Options', 'block-styles-manager' ),
			array( $this, 'render_meta_box' ),
			'blsm_style',
			'normal',
			'high'
		);

		// Status + notes live in the right-hand sidebar.
		add_meta_box(
			'blsm_details',
			__( 'Details', 'block-styles-manager' ),
			array( $this, 'render_details_meta_box' ),
			'blsm_style',
			'side',
			'high'
		);
	}

	public function render_details_meta_box( $post ) {
		// Missing meta (legacy or brand-new styles) counts as enabled.
		$is_enabled  = ( '0' !== get_post_meta( $post->ID, '_blsm_enabled', true ) );
		$description = get_post_meta( $post->ID, '_blsm_description', true );
		?>
		<div class="blsm-field">
			<label class="blsm-toggle">
				<input type="checkbox" name="blsm_enabled" value="1" <?php checked( $is_enabled ); ?>>
				<?php esc_html_e( 'Enabled', 'block-styles-manager' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Disable to stop loading this style on the front end without deleting it.', 'block-styles-manager' ); ?></p>
		</div>

		<div class="blsm-field" style="margin-bottom:0;">
			<label for="blsm-description"><?php esc_html_e( 'Notes', 'block-styles-manager' ); ?></label>
			<textarea id="blsm-description" name="blsm_description" rows="3" style="width:100%;" placeholder="<?php esc_attr_e( 'What this style does, where to use it…', 'block-styles-manager' ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
		</div>
		<?php
	}

	public function render_meta_box( $post ) {
		// Nonce is tied to the post ID so it cannot be replayed against another post.
		wp_nonce_field( 'blsm_save_style_' . $post->ID, 'blsm_nonce' );

		$target_blocks = get_post_meta( $post->ID, '_blsm_target_blocks', true );
		if ( ! is_array( $target_blocks ) ) {
			$target_blocks = array();
		}
		$css_code = get_post_meta( $post->ID, '_blsm_css_code', true );
		?>
		<div class="blsm-meta-box">
			<div class="blsm-field">
				<label for="blsm-target-blocks"><?php esc_html_e( 'Target Blocks', 'block-styles-manager' ); ?></label>
				<select id="blsm-target-blocks" name="blsm_target_blocks[]" multiple style="width: 100%; height: 200px;">
					<!-- Populated by JS -->
				</select>
				
			</div>

			<div class="blsm-field">
				<label for="blsm-css-code"><?php esc_html_e( 'CSS Code', 'block-styles-manager' ); ?></label>
				<div class="blsm-helper-text">
					<?php esc_html_e( 'Generated Selector: ', 'block-styles-manager' ); ?> <code id="blsm-generated-selector"></code>
					<button type="button" id="blsm-copy-selector" class="button button-small" style="margin-left: 10px;"><?php esc_html_e( 'Copy', 'block-styles-manager' ); ?></button>
					<button type="button" id="blsm-insert-selector" class="button button-small" style="margin-left: 6px;"><?php esc_html_e( 'Insert', 'block-styles-manager' ); ?></button>
					<span id="blsm-copy-success" style="display:none; margin-left: 10px; color: #007017; font-weight: 500;"><?php esc_html_e( 'Copied!', 'block-styles-manager' ); ?></span>
				</div>
				<textarea id="blsm-css-code" name="blsm_css_code"><?php echo esc_textarea( $css_code ); ?></textarea>

				<div id="blsm-scope-warning" class="blsm-scope-warning" style="display:none;"></div>
			</div>

			<div class="blsm-field">
				<label><?php esc_html_e( 'Live Preview', 'block-styles-manager' ); ?></label>
				<div class="blsm-preview-wrap">
					<iframe id="blsm-preview" class="blsm-preview" sandbox="allow-same-origin" title="<?php esc_attr_e( 'Live style preview', 'block-styles-manager' ); ?>"></iframe>
				</div>
			</div>
		</div>

		<!-- Hidden input to store selected values for JS to read on load -->
		<input type="hidden" id="blsm-saved-blocks" value="<?php echo esc_attr( wp_json_encode( $target_blocks ) ); ?>">
		<?php
	}

	public function save_post( $post_id ) {
		// Only handle our style CPT; ignore revisions and autosaves.
		if ( 'blsm_style' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Nonce is tied to the post ID so it cannot be replayed against another post.
		if ( ! isset( $_POST['blsm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['blsm_nonce'] ) ), 'blsm_save_style_' . $post_id ) ) {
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

		// Enabled state (unchecked checkbox submits nothing).
		update_post_meta( $post_id, '_blsm_enabled', isset( $_POST['blsm_enabled'] ) ? '1' : '0' );

		// Notes / description.
		if ( isset( $_POST['blsm_description'] ) ) {
			update_post_meta( $post_id, '_blsm_description', sanitize_textarea_field( wp_unslash( $_POST['blsm_description'] ) ) );
		}

		if ( isset( $_POST['blsm_target_blocks'] ) && is_array( $_POST['blsm_target_blocks'] ) ) {
			$blocks = array_map( 'sanitize_text_field', wp_unslash( $_POST['blsm_target_blocks'] ) );

			// Only keep names of blocks that are actually registered.
			$registry = WP_Block_Type_Registry::get_instance();
			$blocks   = array_values(
				array_filter(
					$blocks,
					function ( $name ) use ( $registry ) {
						return $registry->is_registered( $name );
					}
				)
			);

			if ( ! empty( $blocks ) ) {
				update_post_meta( $post_id, '_blsm_target_blocks', $blocks );
			} else {
				delete_post_meta( $post_id, '_blsm_target_blocks' );
			}
		} else {
			delete_post_meta( $post_id, '_blsm_target_blocks' );
		}

		if ( isset( $_POST['blsm_css_code'] ) ) {
			$helper = new BLSM_Helper();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via BLSM_Helper::sanitize_css() below.
			$sanitized_css = $helper->sanitize_css( wp_unslash( $_POST['blsm_css_code'] ) );

			// Only overwrite the stored CSS when sanitization succeeds. If the CSS
			// is flagged as unsafe we keep the previously saved value instead of
			// blanking it out, and surface a notice to the editor.
			if ( is_wp_error( $sanitized_css ) ) {
				set_transient( 'blsm_css_error_' . $post_id, $sanitized_css->get_error_message(), 60 );
			} else {
				update_post_meta( $post_id, '_blsm_css_code', $sanitized_css );

				// Advisory: warn (without blocking) about selectors that are not
				// scoped to this style and would leak onto the whole site.
				$slug     = get_post_field( 'post_name', $post_id );
				$unscoped = $helper->find_unscoped_selectors( $sanitized_css, $slug );
				if ( ! empty( $unscoped ) ) {
					set_transient( 'blsm_css_warning_' . $post_id, $unscoped, 60 );
				} else {
					delete_transient( 'blsm_css_warning_' . $post_id );
				}
			}
		}

		// Update Cache
		$this->cache->update_cache();

		/**
		 * Fires after a block style has been saved and the cache rebuilt.
		 *
		 * @since 1.0.0
		 * @param int $post_id The saved style ID.
		 */
		do_action( 'blsm_style_saved', $post_id );
	}

	public function css_error_notice() {
		global $post;

		if ( ! $post || 'blsm_style' !== $post->post_type ) {
			return;
		}

		$message = get_transient( 'blsm_css_error_' . $post->ID );
		if ( $message ) {
			delete_transient( 'blsm_css_error_' . $post->ID );
			printf(
				'<div class="notice notice-error is-dismissible"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'Block Styles Manager:', 'block-styles-manager' ),
				esc_html( $message . ' ' . __( 'Your previously saved CSS was kept unchanged.', 'block-styles-manager' ) )
			);
		}

		$unscoped = get_transient( 'blsm_css_warning_' . $post->ID );
		if ( ! empty( $unscoped ) && is_array( $unscoped ) ) {
			delete_transient( 'blsm_css_warning_' . $post->ID );
			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>%s</strong> %s</p><p><code>%s</code></p></div>',
				esc_html__( 'Block Styles Manager:', 'block-styles-manager' ),
				esc_html__( 'These selectors are not scoped to this style and may affect the whole site:', 'block-styles-manager' ),
				esc_html( implode( '  ,  ', $unscoped ) )
			);
		}
	}

	public function add_admin_columns( $columns ) {
		// Insert our columns before "Date".
		$new_columns = array();
		foreach ( $columns as $key => $value ) {
			if ( 'date' === $key ) {
				$new_columns['blsm_blocks'] = __( 'Blocks', 'block-styles-manager' );
				$new_columns['blsm_slug']   = __( 'Style Class', 'block-styles-manager' );
				$new_columns['blsm_size']   = __( 'CSS Size', 'block-styles-manager' );
				$new_columns['blsm_status'] = __( 'Status', 'block-styles-manager' );
			}
			$new_columns[ $key ] = $value;
		}
		return $new_columns;
	}

	public function render_admin_columns( $column, $post_id ) {
		if ( 'blsm_blocks' === $column ) {
			$target_blocks = get_post_meta( $post_id, '_blsm_target_blocks', true );
			if ( is_array( $target_blocks ) && ! empty( $target_blocks ) ) {
				// Clean up block names for display (e.g. core/paragraph -> paragraph)
				$display_blocks = array_map( function( $block ) {
					return str_replace( 'core/', '', $block );
				}, $target_blocks );

				echo esc_html( implode( ', ', $display_blocks ) );
			} else {
				echo '<span style="color: #999;">' . esc_html__( 'No blocks selected', 'block-styles-manager' ) . '</span>';
			}
		} elseif ( 'blsm_slug' === $column ) {
			$slug = get_post_field( 'post_name', $post_id );
			if ( $slug ) {
				echo '<code>.is-style-' . esc_html( $slug ) . '</code>';
			} else {
				echo '&mdash;';
			}
		} elseif ( 'blsm_size' === $column ) {
			$css = (string) get_post_meta( $post_id, '_blsm_css_code', true );
			if ( '' === trim( $css ) ) {
				echo '<span style="color:#999;">' . esc_html__( 'Empty', 'block-styles-manager' ) . '</span>';
			} else {
				echo esc_html( size_format( strlen( $css ), 0 ) );
			}
		} elseif ( 'blsm_status' === $column ) {
			$is_enabled = ( '0' !== get_post_meta( $post_id, '_blsm_enabled', true ) );
			if ( $is_enabled ) {
				echo '<span style="color:#007017;font-weight:600;">&#9679; ' . esc_html__( 'Enabled', 'block-styles-manager' ) . '</span>';
			} else {
				echo '<span style="color:#999;font-weight:600;">&#9679; ' . esc_html__( 'Disabled', 'block-styles-manager' ) . '</span>';
			}
		}
	}

	/**
	 * Add Enable/Disable and Duplicate links to the row actions.
	 *
	 * @param array   $actions Existing row actions.
	 * @param WP_Post $post    Current post.
	 * @return array
	 */
	public function row_actions( $actions, $post ) {
		if ( 'blsm_style' !== $post->post_type || ! current_user_can( 'edit_theme_options' ) ) {
			return $actions;
		}

		$is_enabled = ( '0' !== get_post_meta( $post->ID, '_blsm_enabled', true ) );

		$toggle_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=blsm_toggle&post=' . $post->ID ),
			'blsm_toggle_' . $post->ID
		);
		$actions['blsm_toggle'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $toggle_url ),
			$is_enabled ? esc_html__( 'Disable', 'block-styles-manager' ) : esc_html__( 'Enable', 'block-styles-manager' )
		);

		$duplicate_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=blsm_duplicate&post=' . $post->ID ),
			'blsm_duplicate_' . $post->ID
		);
		$actions['blsm_duplicate'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $duplicate_url ),
			esc_html__( 'Duplicate', 'block-styles-manager' )
		);

		return $actions;
	}

	/**
	 * Toggle a style's enabled state, then rebuild the cache.
	 */
	public function handle_toggle() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'blsm_toggle_' . $post_id );

		if ( ! $post_id || 'blsm_style' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'block-styles-manager' ) );
		}

		$new_state = ( '0' === get_post_meta( $post_id, '_blsm_enabled', true ) ) ? '1' : '0';
		update_post_meta( $post_id, '_blsm_enabled', $new_state );

		$this->cache->update_cache();

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=blsm_style' ) );
		exit;
	}

	/**
	 * Duplicate a style as a new draft, remapping its CSS to the new slug.
	 */
	public function handle_duplicate() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'blsm_duplicate_' . $post_id );

		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || 'blsm_style' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'block-styles-manager' ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'   => 'blsm_style',
				/* translators: %s: original style title. */
				'post_title'  => sprintf( __( '%s (copy)', 'block-styles-manager' ), $post->post_title ),
				'post_status' => 'draft',
			),
			true
		);

		if ( is_wp_error( $new_id ) || ! $new_id ) {
			wp_die( esc_html__( 'Could not duplicate the style.', 'block-styles-manager' ) );
		}

		// Copy target blocks and enabled state.
		$target_blocks = get_post_meta( $post_id, '_blsm_target_blocks', true );
		if ( is_array( $target_blocks ) && ! empty( $target_blocks ) ) {
			update_post_meta( $new_id, '_blsm_target_blocks', $target_blocks );
		}
		update_post_meta( $new_id, '_blsm_enabled', '0' === get_post_meta( $post_id, '_blsm_enabled', true ) ? '0' : '1' );

		// Copy CSS, remapping .is-style-{oldslug} to the new slug so the
		// duplicate actually targets itself rather than the original.
		$css      = (string) get_post_meta( $post_id, '_blsm_css_code', true );
		$old_slug = $post->post_name;
		$new_slug = get_post_field( 'post_name', $new_id );
		if ( '' !== $css && $old_slug && $new_slug && $old_slug !== $new_slug ) {
			$css = str_replace( '.is-style-' . $old_slug, '.is-style-' . $new_slug, $css );
		}
		update_post_meta( $new_id, '_blsm_css_code', $css );

		// New copy is a draft, so it does not enter the front-end cache yet.
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new_id ) );
		exit;
	}
}
