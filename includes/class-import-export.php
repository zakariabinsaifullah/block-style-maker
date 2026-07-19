<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Import / Export of block styles as a portable JSON file.
 *
 * @since 1.0.0
 */
class BLSM_ImportExport {

	/**
	 * Capability required to import/export.
	 */
	const CAP = 'edit_theme_options';

	/**
	 * Max import file size (bytes).
	 */
	const MAX_IMPORT_BYTES = 2097152; // 2 MB.

	/**
	 * @var BLSM_Cache
	 */
	private $cache;

	public function __construct( $cache ) {
		$this->cache = $cache;
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_blsm_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_blsm_import', array( $this, 'handle_import' ) );
	}

	/**
	 * Register the Import / Export submenu under the Block Styles CPT.
	 */
	public function add_menu() {
		add_submenu_page(
			'edit.php?post_type=blsm_style',
			__( 'Import / Export', 'block-styles-manager' ),
			__( 'Import / Export', 'block-styles-manager' ),
			self::CAP,
			'blsm-import-export',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render the Import / Export admin screen.
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'block-styles-manager' ) );
		}

		$this->maybe_render_notice();
		$action_url = admin_url( 'admin-post.php' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Block Styles: Import / Export', 'block-styles-manager' ); ?></h1>

			<div class="card" style="max-width:640px;">
				<h2><?php esc_html_e( 'Export', 'block-styles-manager' ); ?></h2>
				<p><?php esc_html_e( 'Download all of your block styles as a JSON file you can back up or import on another site.', 'block-styles-manager' ); ?></p>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>">
					<input type="hidden" name="action" value="blsm_export">
					<?php wp_nonce_field( 'blsm_export' ); ?>
					<?php submit_button( __( 'Export Styles', 'block-styles-manager' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="card" style="max-width:640px;">
				<h2><?php esc_html_e( 'Import', 'block-styles-manager' ); ?></h2>
				<p><?php esc_html_e( 'Upload a JSON file exported from Block Styles Manager. Styles with a matching slug are updated; new slugs are created.', 'block-styles-manager' ); ?></p>
				<form method="post" action="<?php echo esc_url( $action_url ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="blsm_import">
					<?php wp_nonce_field( 'blsm_import' ); ?>
					<input type="file" name="blsm_import_file" accept=".json,application/json" required>
					<?php submit_button( __( 'Import Styles', 'block-styles-manager' ), 'primary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Stream all styles to the browser as a JSON download.
	 */
	public function handle_export() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to export.', 'block-styles-manager' ) );
		}
		check_admin_referer( 'blsm_export' );

		$data = $this->get_export_data();

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="block-styles-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Build the exportable data structure for all styles.
	 *
	 * @return array
	 */
	public function get_export_data() {
		$query = new WP_Query(
			array(
				'post_type'      => 'blsm_style',
				'posts_per_page' => -1,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'no_found_rows'  => true,
			)
		);

		$styles = array();
		foreach ( $query->posts as $post ) {
			$target_blocks = get_post_meta( $post->ID, '_blsm_target_blocks', true );
			$styles[]      = array(
				'title'         => $post->post_title,
				'slug'          => $post->post_name,
				'status'        => $post->post_status,
				'enabled'       => ( '0' !== get_post_meta( $post->ID, '_blsm_enabled', true ) ) ? '1' : '0',
				'description'   => (string) get_post_meta( $post->ID, '_blsm_description', true ),
				'target_blocks' => is_array( $target_blocks ) ? array_values( $target_blocks ) : array(),
				'css'           => (string) get_post_meta( $post->ID, '_blsm_css_code', true ),
			);
		}

		return array(
			'plugin'   => 'block-styles-manager',
			'version'  => BLSM_VERSION,
			'exported' => gmdate( 'c' ),
			'styles'   => $styles,
		);
	}

	/**
	 * Process an uploaded JSON export and upsert the styles.
	 */
	public function handle_import() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to import.', 'block-styles-manager' ) );
		}
		check_admin_referer( 'blsm_import' );

		$raw = $this->read_uploaded_file();
		if ( is_wp_error( $raw ) ) {
			$this->redirect_back( array( 'blsm_error' => $raw->get_error_code() ) );
		}

		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || empty( $data['styles'] ) || ! is_array( $data['styles'] ) ) {
			$this->redirect_back( array( 'blsm_error' => 'invalid_json' ) );
		}

		$result = $this->import_data( $data );

		$this->redirect_back(
			array(
				'blsm_imported' => $result['imported'],
				'blsm_skipped'  => $result['skipped'],
			)
		);
	}

	/**
	 * Import a decoded export payload: sanitize, upsert by slug, rebuild cache.
	 *
	 * @param array $data Decoded export data (expects a 'styles' array).
	 * @return array { imported: int, skipped: int }
	 */
	public function import_data( $data ) {
		$imported = 0;
		$skipped  = 0;

		if ( empty( $data['styles'] ) || ! is_array( $data['styles'] ) ) {
			return array( 'imported' => 0, 'skipped' => 0 );
		}

		$helper   = new BLSM_Helper();
		$registry = WP_Block_Type_Registry::get_instance();

		foreach ( $data['styles'] as $style ) {
			if ( ! is_array( $style ) || empty( $style['title'] ) ) {
				++$skipped;
				continue;
			}

			$title = sanitize_text_field( $style['title'] );
			$slug  = ! empty( $style['slug'] ) ? sanitize_title( $style['slug'] ) : sanitize_title( $title );

			// Sanitize CSS; skip entries we cannot safely store.
			$css = isset( $style['css'] ) ? (string) $style['css'] : '';
			if ( '' !== $css ) {
				$css = $helper->sanitize_css( $css );
				if ( is_wp_error( $css ) ) {
					++$skipped;
					continue;
				}
			}

			// Keep only currently registered blocks.
			$blocks = array();
			if ( ! empty( $style['target_blocks'] ) && is_array( $style['target_blocks'] ) ) {
				foreach ( $style['target_blocks'] as $block_name ) {
					$block_name = sanitize_text_field( $block_name );
					if ( $registry->is_registered( $block_name ) ) {
						$blocks[] = $block_name;
					}
				}
			}

			$status = ! empty( $style['status'] ) ? sanitize_key( $style['status'] ) : 'publish';
			if ( ! in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ) {
				$status = 'publish';
			}

			$existing = get_posts(
				array(
					'post_type'        => 'blsm_style',
					'name'             => $slug,
					'post_status'      => 'any',
					'numberposts'      => 1,
					'suppress_filters' => false,
				)
			);

			if ( $existing ) {
				$post_id = wp_update_post(
					array(
						'ID'         => $existing[0]->ID,
						'post_title' => $title,
					),
					true
				);
			} else {
				$post_id = wp_insert_post(
					array(
						'post_type'   => 'blsm_style',
						'post_title'  => $title,
						'post_name'   => $slug,
						'post_status' => $status,
					),
					true
				);
			}

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				++$skipped;
				continue;
			}

			if ( ! empty( $blocks ) ) {
				update_post_meta( $post_id, '_blsm_target_blocks', $blocks );
			} else {
				delete_post_meta( $post_id, '_blsm_target_blocks' );
			}
			update_post_meta( $post_id, '_blsm_css_code', $css );

			// Optional enabled state / description from the export.
			if ( isset( $style['enabled'] ) ) {
				update_post_meta( $post_id, '_blsm_enabled', '0' === (string) $style['enabled'] ? '0' : '1' );
			}
			if ( isset( $style['description'] ) ) {
				update_post_meta( $post_id, '_blsm_description', sanitize_textarea_field( (string) $style['description'] ) );
			}

			++$imported;
		}

		// Refresh the front-end style cache from the imported posts.
		$this->cache->update_cache();

		return array(
			'imported' => $imported,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Validate and read the uploaded import file.
	 *
	 * @return string|WP_Error File contents, or WP_Error on failure.
	 */
	private function read_uploaded_file() {
		// Nonce is verified by check_admin_referer( 'blsm_import' ) in the caller,
		// handle_import(), before this runs. PHPCS cannot trace across the call.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( empty( $_FILES['blsm_import_file'] ) || ! isset( $_FILES['blsm_import_file']['tmp_name'] ) ) {
			return new WP_Error( 'no_file' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- error code is an int; validated below.
		$error = isset( $_FILES['blsm_import_file']['error'] ) ? (int) $_FILES['blsm_import_file']['error'] : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_OK !== $error ) {
			return new WP_Error( 'upload_failed' );
		}

		$tmp = sanitize_text_field( wp_unslash( $_FILES['blsm_import_file']['tmp_name'] ) );
		if ( ! is_uploaded_file( $tmp ) ) {
			return new WP_Error( 'no_file' );
		}

		$size = isset( $_FILES['blsm_import_file']['size'] ) ? (int) $_FILES['blsm_import_file']['size'] : 0;
		if ( $size <= 0 || $size > self::MAX_IMPORT_BYTES ) {
			return new WP_Error( 'too_large' );
		}

		$contents = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading a local uploaded temp file.
		if ( false === $contents ) {
			return new WP_Error( 'unreadable' );
		}

		return $contents;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Redirect back to the Import / Export screen with status args.
	 *
	 * @param array $args Query args to append.
	 */
	private function redirect_back( $args ) {
		$url = add_query_arg(
			$args,
			admin_url( 'edit.php?post_type=blsm_style&page=blsm-import-export' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Render a success/error notice after an import redirect.
	 */
	private function maybe_render_notice() {
		// Read-only status flags from our own redirect; nonce not required.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['blsm_error'] ) ) {
			$errors  = array(
				'no_file'      => __( 'No file was uploaded.', 'block-styles-manager' ),
				'upload_failed' => __( 'The file could not be uploaded.', 'block-styles-manager' ),
				'too_large'    => __( 'The file is missing or larger than 2 MB.', 'block-styles-manager' ),
				'unreadable'   => __( 'The uploaded file could not be read.', 'block-styles-manager' ),
				'invalid_json' => __( 'The file is not a valid Block Styles Manager export.', 'block-styles-manager' ),
			);
			$code    = sanitize_key( wp_unslash( $_GET['blsm_error'] ) );
			$message = isset( $errors[ $code ] ) ? $errors[ $code ] : __( 'Import failed.', 'block-styles-manager' );
			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $message ) );
		} elseif ( isset( $_GET['blsm_imported'] ) ) {
			$imported = (int) $_GET['blsm_imported'];
			$skipped  = isset( $_GET['blsm_skipped'] ) ? (int) $_GET['blsm_skipped'] : 0;
			$message  = sprintf(
				/* translators: 1: number of styles imported, 2: number skipped. */
				__( 'Import complete: %1$d style(s) imported, %2$d skipped.', 'block-styles-manager' ),
				$imported,
				$skipped
			);
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $message ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
}
