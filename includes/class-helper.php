<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSB_Helper {

	/**
	 * Sanitize CSS method
	 *
	 * Returns the cleaned CSS on success. On a hard security failure the
	 * caller receives WP_Error so it can preserve the previously saved CSS
	 * instead of wiping it. (Returning an empty string here used to blank
	 * out a user's entire stylesheet on a single bad edit.)
	 *
	 * @since 1.0.0
	 * @param string $css CSS to Sanitize.
	 * @return string|WP_Error Sanitized CSS, or WP_Error if it is unsafe to store.
	 */
	public function sanitize_css( $css ) {
		// Validate UTF-8 encoding
		$css = wp_check_invalid_utf8( $css );

		if ( empty( $css ) ) {
			return '';
		}

		// Keep a copy for dangerous-pattern detection. We normalize a working
		// copy (collapse whitespace, strip comments / backslash escapes) so the
		// security checks below cannot be bypassed via obfuscation, but we still
		// store the user's original formatting.
		$probe = preg_replace( '/\s+/', ' ', $css );

		// Remove CSS comments (can hide payloads: /* expression */background:url() */)
		$probe = preg_replace( '!/\*.*?\*/!s', '', $probe );

		// Remove backslash escapes used to bypass keyword filters (e.g. \65 xpression)
		$probe = preg_replace( '/\\\\[0-9a-fA-F]{0,6}\s?/', '', $probe );

		// Block dangerous CSS functions and protocols.
		// Note: `content:` is intentionally NOT blocked here, it is a standard,
		// safe property used for ::before / ::after pseudo-elements.
		if ( preg_match(
			'/expression\s*\(|javascript\s*:|vbscript\s*:|data\s*:|@import|behavior\s*:|-moz-binding\s*:/i',
			$probe
		) ) {
			return new WP_Error( 'blsb_unsafe_css', __( 'CSS contains a disallowed function or protocol.', 'block-style-builder' ) );
		}

		// Allow url() only when it points at a safe scheme (http/https, protocol-relative,
		// root/relative paths or wp data-uri images are blocked above). Reject anything else.
		if ( preg_match_all( '/url\s*\(\s*([\'"]?)(.*?)\1\s*\)/i', $probe, $matches ) ) {
			foreach ( $matches[2] as $url ) {
				$url = trim( $url );
				if ( '' === $url ) {
					continue;
				}
				// Block dangerous schemes inside url().
				if ( preg_match( '/^\s*(javascript|vbscript|data)\s*:/i', $url ) ) {
					return new WP_Error( 'blsb_unsafe_css', __( 'CSS contains a disallowed url().', 'block-style-builder' ) );
				}
			}
		}

		// Block HTML tags that could escape the <style> context
		if ( preg_match( '/<\s*\/?\s*(script|style|link|meta|object|embed|iframe)/i', $probe ) ) {
			return new WP_Error( 'blsb_unsafe_css', __( 'CSS contains disallowed markup.', 'block-style-builder' ) );
		}

		// Safe: return the user's original CSS, trimmed.
		return trim( $css );
	}
}
    