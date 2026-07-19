<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class BLSM_Helper {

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

		// Markup is never valid in CSS and this content is printed inside a
		// <style> tag. Rejecting any "<" (the same rule core applies in
		// WP_Customize_Custom_CSS_Setting) guarantees the style context can
		// never be escaped, with no tag blacklist to bypass.
		if ( false !== strpos( $css, '<' ) ) {
			return new WP_Error( 'blsm_unsafe_css', __( 'Markup is not allowed in CSS.', 'block-styles-manager' ) );
		}

		// Keep a copy for dangerous-pattern detection. We normalize a working
		// copy (collapse whitespace, strip comments, decode escapes) so the
		// security checks below see the same characters a browser's CSS parser
		// will, but we still store the user's original formatting.
		$probe = preg_replace( '/\s+/', ' ', $css );

		// Remove CSS comments (can hide payloads: /* expression */background:url() */)
		$probe = preg_replace( '!/\*.*?\*/!s', '', $probe );

		// Decode CSS hex escapes (e.g. \69 → i) instead of stripping them.
		// Stripping would turn `@\69mport` into `@mport`, slipping past the
		// keyword checks below while the browser still parses it as `@import`.
		// Printable ASCII is decoded; other code points can never be part of
		// an ASCII keyword, so they become a space.
		$probe = preg_replace_callback(
			'/\\\\([0-9a-fA-F]{1,6})[ \t\r\n\f]?/',
			function ( $matches ) {
				$code = hexdec( $matches[1] );
				return ( $code >= 32 && $code <= 126 ) ? chr( $code ) : ' ';
			},
			$probe
		);

		// Unwrap remaining single-character escapes (e.g. \: → :) so escaped
		// punctuation cannot be used to split a keyword either.
		$probe = preg_replace( '/\\\\(.)/s', '$1', $probe );

		// Block dangerous CSS functions and protocols.
		// Note: `content:` is intentionally NOT blocked here, it is a standard,
		// safe property used for ::before / ::after pseudo-elements.
		if ( preg_match(
			'/expression\s*\(|javascript\s*:|vbscript\s*:|data\s*:|@import|behavior\s*:|-moz-binding\s*:/i',
			$probe
		) ) {
			return new WP_Error( 'blsm_unsafe_css', __( 'CSS contains a disallowed function or protocol.', 'block-styles-manager' ) );
		}

		// Defense in depth: reject dangerous schemes inside url(). The global
		// check above already blocks these anywhere in the stylesheet; this
		// stays as a second layer in case that pattern is ever relaxed.
		if ( preg_match_all( '/url\s*\(\s*([\'"]?)(.*?)\1\s*\)/i', $probe, $matches ) ) {
			foreach ( $matches[2] as $url ) {
				$url = trim( $url );
				if ( '' === $url ) {
					continue;
				}
				// Block dangerous schemes inside url().
				if ( preg_match( '/^\s*(javascript|vbscript|data)\s*:/i', $url ) ) {
					return new WP_Error( 'blsm_unsafe_css', __( 'CSS contains a disallowed url().', 'block-styles-manager' ) );
				}
			}
		}

		// Safe: return the user's original CSS, trimmed.
		return trim( $css );
	}

	/**
	 * Find top-level selectors that are not scoped to this style.
	 *
	 * A style's CSS is only "scoped" when every selector includes the
	 * `.is-style-{slug}` token, which is what actually limits the rule to
	 * blocks the user chose. Anything else (e.g. `body`, `.wp-block-image`)
	 * leaks onto the whole site. This is advisory only: we surface the
	 * offending selectors so the author can fix them, we never rewrite them.
	 *
	 * The parser is intentionally lightweight (it is not a full CSS parser):
	 * it collects the text before each `{`, skips at-rule preludes and
	 * keyframe steps, and checks the remaining selector lists for the token.
	 *
	 * @since 1.0.0
	 * @param string $css  CSS to inspect.
	 * @param string $slug The style slug (post_name).
	 * @return string[] Unscoped selectors (empty when everything is scoped).
	 */
	public function find_unscoped_selectors( $css, $slug ) {
		$unscoped = array();

		$css  = (string) $css;
		$slug = (string) $slug;
		if ( '' === trim( $css ) || '' === $slug ) {
			return $unscoped;
		}

		$token = '.is-style-' . $slug;

		// Strip comments so tokens inside them are ignored.
		$work = preg_replace( '!/\*.*?\*/!s', '', $css );

		// Grab the text preceding every opening brace.
		if ( ! preg_match_all( '/([^{}]+)\{/', $work, $matches ) ) {
			return $unscoped;
		}

		foreach ( $matches[1] as $candidate ) {
			$candidate = trim( $candidate );

			// Skip at-rule preludes (@media, @supports, @keyframes, @font-face…).
			if ( '' === $candidate || '@' === $candidate[0] ) {
				continue;
			}

			// A selector list can hold several comma-separated selectors.
			foreach ( explode( ',', $candidate ) as $selector ) {
				$selector = trim( $selector );
				if ( '' === $selector ) {
					continue;
				}

				// Skip keyframe steps (0%, 50%, from, to).
				if ( preg_match( '/^(\d+%|from|to)$/i', $selector ) ) {
					continue;
				}

				if ( false === strpos( $selector, $token ) ) {
					$unscoped[] = $selector;
				}
			}
		}

		return array_values( array_unique( $unscoped ) );
	}
}
