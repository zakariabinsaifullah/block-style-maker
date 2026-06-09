<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSB_Cache {

	public function update_cache() {
		$args = array(
			'post_type'      => 'blsb_style',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		$query = new WP_Query( $args );
		$registered_styles = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post_id = get_the_ID();
				$target_blocks = get_post_meta( $post_id, '_blsb_target_blocks', true );
				$css_code = get_post_meta( $post_id, '_blsb_css_code', true );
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

		update_option( 'blsb_registered_styles', $registered_styles );
	}
}
