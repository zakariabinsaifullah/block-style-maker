<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSM_Cache {

	/**
	 * Register cache-invalidation hooks.
	 *
	 * Rebuilds the cached style list whenever a style is trashed, restored,
	 * (un)published, or permanently deleted, so removed styles stop being
	 * registered in the editor and on the front end.
	 */
	public function init() {
		add_action( 'transition_post_status', array( $this, 'on_transition' ), 10, 3 );
		add_action( 'deleted_post', array( $this, 'on_deleted' ), 10, 2 );
	}

	/**
	 * Rebuild the cache when a style changes status (publish, draft, trash…).
	 *
	 * @param string  $new_status New post status.
	 * @param string  $old_status Previous post status.
	 * @param WP_Post $post       Post being transitioned.
	 */
	public function on_transition( $new_status, $old_status, $post ) {
		if ( 'blsm_style' === $post->post_type && $new_status !== $old_status ) {
			$this->update_cache();
		}
	}

	/**
	 * Rebuild the cache when a style is permanently deleted.
	 *
	 * @param int          $post_id Deleted post ID.
	 * @param WP_Post|null $post    Deleted post object (WP 5.5+).
	 */
	public function on_deleted( $post_id, $post = null ) {
		$post_type = $post ? $post->post_type : get_post_type( $post_id );
		if ( 'blsm_style' === $post_type ) {
			$this->update_cache();
		}
	}

	public function update_cache() {
		$args = array(
			'post_type'      => 'blsm_style',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		$query = new WP_Query( $args );
		$registered_styles = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post_id = get_the_ID();

				// Skip styles that have been explicitly disabled. Missing meta
				// (legacy styles) is treated as enabled.
				if ( '0' === get_post_meta( $post_id, '_blsm_enabled', true ) ) {
					continue;
				}

				$target_blocks = get_post_meta( $post_id, '_blsm_target_blocks', true );
				$css_code = get_post_meta( $post_id, '_blsm_css_code', true );
				$style_name = get_post_field( 'post_name', $post_id );
				$label = get_the_title();

				if ( ! empty( $target_blocks ) && is_array( $target_blocks ) ) {
					foreach ( $target_blocks as $block_name ) {
						if ( ! isset( $registered_styles[ $block_name ] ) ) {
							$registered_styles[ $block_name ] = array();
						}

						$registered_styles[ $block_name ][] = array(
							'name'         => $style_name,
							'label'        => $label,
							'inline_style' => $css_code,
						);
					}
				}
			}
			wp_reset_postdata();
		}

		update_option( 'blsm_registered_styles', $registered_styles );

		/**
		 * Fires after the block-styles cache has been rebuilt.
		 *
		 * @since 1.0.0
		 * @param array $registered_styles The freshly cached styles.
		 */
		do_action( 'blsm_cache_updated', $registered_styles );
	}
}
