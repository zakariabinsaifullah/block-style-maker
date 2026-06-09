<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSB_Renderer {

	public function init() {
		add_action( 'init', array( $this, 'register_styles' ), 99 );
	}

	public function register_styles() {
		$registered_styles = get_option( 'blsb_registered_styles', array() );

		if ( empty( $registered_styles ) || ! is_array( $registered_styles ) ) {
			return;
		}

		$helper = new BLSB_Helper();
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
						'inline_style' => $helper->sanitize_css( $style['inline_style'] ),
					)
				);
			}
		}
	}
}
