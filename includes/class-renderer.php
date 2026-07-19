<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSM_Renderer {

	public function init() {
		add_action( 'init', array( $this, 'register_styles' ), 99 );
	}

	public function register_styles() {
		$registered_styles = get_option( 'blsm_registered_styles', array() );

		/**
		 * Filter the block styles registered on the front end / editor.
		 *
		 * @since 1.0.0
		 * @param array $registered_styles Map of block name => array of styles.
		 */
		$registered_styles = apply_filters( 'blsm_registered_styles', $registered_styles );

		if ( empty( $registered_styles ) || ! is_array( $registered_styles ) ) {
			return;
		}

		$helper = new BLSM_Helper();
		foreach ( $registered_styles as $block_name => $styles ) {
			foreach ( $styles as $style ) {

				if ( empty( $style['name'] ) || empty( $style['label'] ) ) {
					continue;
				}

				// Re-sanitize on output; never print CSS that fails the check.
				$inline_style = $helper->sanitize_css( $style['inline_style'] );
				if ( is_wp_error( $inline_style ) ) {
					$inline_style = '';
				}

				register_block_style(
					$block_name,
					array(
						'name'         => esc_attr( $style['name'] ),
						'label'        => esc_attr( $style['label'] ),
						'inline_style' => $inline_style,
					)
				);
			}
		}
	}
}
