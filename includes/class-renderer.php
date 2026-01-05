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

		if ( empty( $registered_styles ) || ! is_array( $registered_styles ) ) {
			return;
		}

		foreach ( $registered_styles as $block_name => $styles ) {
			foreach ( $styles as $style ) {

				if ( empty( $style['name'] ) || empty( $style['label'] ) ) {
					continue;
				}

				register_block_style(
					$block_name,
					array(
						'name'         => esc_attr( $style['name'] ),
						'label'        => esc_attr( $style['label'] ),
						'inline_style' => esc_attr( $style['inline_style'] ),
					)
				);
			}
		}
	}
}
