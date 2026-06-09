<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSB_Helper {

	/**
	 * Sanitize CSS method
	 *
	 * @since 1.0.0
	 * @param string $css CSS to Sanitize.
	 * @return string
	 */
	public function sanitize_css( $css ) {
		// Validate UTF-8 encoding
		$css = wp_check_invalid_utf8( $css );

		if ( empty( $css ) ) {
			return '';
		}

		// Normalize whitespace to prevent obfuscation tricks
		$css = preg_replace( '/\s+/', ' ', $css );

		// Remove CSS comments (can hide payloads: /* expression */background:url() */)
		$css = preg_replace( '!/\*.*?\*/!s', '', $css );

		// Remove backslash escapes used to bypass keyword filters (e.g. \65 xpression)
		$css = preg_replace( '/\\\\[0-9a-fA-F]{0,6}\s?/', '', $css );

		// Block dangerous CSS functions and protocols
		// Covers: expression(), url(), javascript:, vbscript:, data:, behavior
		if ( preg_match(
			'/expression\s*\(|url\s*\(|javascript\s*:|vbscript\s*:|data\s*:|@import|behavior\s*:|-moz-binding\s*:|content\s*:/i',
			$css
		) ) {
			return '';
		}

		// Block HTML tags that could escape the <style> context
		if ( preg_match( '/<\s*\/?\s*(script|style|link|meta|object|embed|iframe)/i', $css ) ) {
			return '';
		}

		// Trim and return
		return trim( $css );
	}
}
    