<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Only define the command when running under WP-CLI.
if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	return;
}

/**
 * Manage Block Styles Manager styles from the command line.
 *
 * @since 1.0.0
 */
class BLSM_CLI {

	/**
	 * List all block styles.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 *   - ids
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp blsm list
	 *     wp blsm list --format=json
	 *
	 * @subcommand list
	 */
	public function list_( $args, $assoc_args ) {
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

		$query = new WP_Query(
			array(
				'post_type'      => 'blsm_style',
				'posts_per_page' => -1,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'no_found_rows'  => true,
			)
		);

		$rows = array();
		foreach ( $query->posts as $post ) {
			$blocks = get_post_meta( $post->ID, '_blsm_target_blocks', true );
			$rows[] = array(
				'id'      => $post->ID,
				'title'   => $post->post_title,
				'slug'    => $post->post_name,
				'blocks'  => is_array( $blocks ) ? implode( ' ', $blocks ) : '',
				'enabled' => ( '0' === get_post_meta( $post->ID, '_blsm_enabled', true ) ) ? 'no' : 'yes',
				'status'  => $post->post_status,
			);
		}

		WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'title', 'slug', 'blocks', 'enabled', 'status' ) );
	}

	/**
	 * Export all block styles to JSON.
	 *
	 * ## OPTIONS
	 *
	 * [--file=<file>]
	 * : Write the export to this file instead of stdout.
	 *
	 * ## EXAMPLES
	 *
	 *     wp blsm export --file=styles.json
	 *     wp blsm export > styles.json
	 */
	public function export( $args, $assoc_args ) {
		$import_export = new BLSM_ImportExport( new BLSM_Cache() );
		$data          = $import_export->get_export_data();
		$json          = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! empty( $assoc_args['file'] ) ) {
			$file = $assoc_args['file'];
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- CLI writing to a user-specified path.
			if ( false === file_put_contents( $file, $json ) ) {
				WP_CLI::error( "Could not write to {$file}." );
			}
			WP_CLI::success( sprintf( 'Exported %d style(s) to %s', count( $data['styles'] ), $file ) );
		} else {
			WP_CLI::line( $json );
		}
	}

	/**
	 * Import block styles from a JSON export file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to a JSON file produced by `wp blsm export` or the admin exporter.
	 *
	 * ## EXAMPLES
	 *
	 *     wp blsm import styles.json
	 */
	public function import( $args, $assoc_args ) {
		$file = isset( $args[0] ) ? $args[0] : '';
		if ( ! $file || ! file_exists( $file ) ) {
			WP_CLI::error( "File not found: {$file}" );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- CLI reading a user-specified local file.
		$raw  = file_get_contents( $file );
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || empty( $data['styles'] ) || ! is_array( $data['styles'] ) ) {
			WP_CLI::error( 'The file is not a valid Block Styles Manager export.' );
		}

		$import_export = new BLSM_ImportExport( new BLSM_Cache() );
		$result        = $import_export->import_data( $data );

		WP_CLI::success( sprintf( 'Imported %d style(s), skipped %d.', $result['imported'], $result['skipped'] ) );
	}
}

WP_CLI::add_command( 'blsm', 'BLSM_CLI' );
