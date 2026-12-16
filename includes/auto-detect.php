<?php
/**
 * Auto-Detect Arabic Text (Zero-Shortcode Mode) for (ng)Arab
 *
 * When enabled in Settings, automatically wraps Arabic text runs inside post content
 * with (ng)Arab typography and RTL attributes without requiring shortcodes or blocks.
 *
 * @package Ngarab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Automatically wrap Arabic text runs in post content when enabled.
 *
 * @param string $content Post HTML content.
 * @return string Filtered HTML content.
 */
function ngarab_auto_detect_arabic_content( $content ) {
	if ( is_admin() || is_feed() || ! is_string( $content ) || '' === $content ) {
		return $content;
	}

	if ( ! (bool) get_option( 'ngarab_auto_detect', false ) ) {
		return $content;
	}

	// Quick check: bail early if there are no Arabic Unicode characters.
	if ( ! preg_match( '/\p{Arabic}/u', $content ) ) {
		return $content;
	}

	$font_key    = ngarab_sanitize_font_family( get_option( 'ngarab_font_family', ngarab_get_default_font() ) );
	$font_family = ngarab_get_font_family( $font_key );
	$font_size   = ngarab_sanitize_font_size( get_option( 'ngarab_font_size', 24 ) );
	$mobile_size = ngarab_sanitize_mobile_font_size( get_option( 'ngarab_mobile_font_size', 20 ) );
	$line_height = ngarab_sanitize_line_height( get_option( 'ngarab_line_height', 45 ) );
	$found       = false;

	// Split HTML into tags/protected blocks vs plain text segments.
	// Skips existing arab-container blocks, script, style, code, pre, textarea, and HTML tags.
	$parts = preg_split(
		'/(<div\b[^>]*class=["\'][^"\']*arab-container[^"\']*["\'][^>]*>.*?<\/div>\s*<\/div>|<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>|<code\b[^>]*>.*?<\/code>|<pre\b[^>]*>.*?<\/pre>|<textarea\b[^>]*>.*?<\/textarea>|<[^>]+>)/is',
		$content,
		-1,
		PREG_SPLIT_DELIM_CAPTURE
	);

	if ( ! is_array( $parts ) ) {
		return $content;
	}

	$inline_style = sprintf(
		'--ng-arab-font-family: %s; --ng-arab-font-size: %dpt; --ng-arab-mobile-font-size: %dpt; --ng-arab-line-height: %dpx;',
		$font_family,
		$font_size,
		$mobile_size,
		$line_height
	);

	// Match Arabic phrases (at least 4 Arabic characters/marks/spaces/punctuation).
	$arabic_pattern = '/(\p{Arabic}[\p{Arabic}\p{Mn}\p{Cf}\s\x{060C}\x{061B}\x{061F}\x{0660}-\x{0669}\x{FD3E}\x{FD3F}()]{3,})/u';

	foreach ( $parts as $index => $segment ) {
		// Even indices are text nodes outside tags; odd indices are tags/protected blocks.
		if ( 0 !== $index % 2 || '' === $segment || ! preg_match( '/\p{Arabic}/u', $segment ) ) {
			continue;
		}

		$replaced = preg_replace_callback(
			$arabic_pattern,
			static function ( $matches ) use ( $inline_style, &$found ) {
				$found = true;
				return '<span class="ngarab-auto-arab" lang="ar" dir="rtl" style="' . esc_attr( $inline_style ) . '">' . $matches[1] . '</span>';
			},
			$segment
		);

		if ( null !== $replaced ) {
			$parts[ $index ] = $replaced;
		}
	}

	if ( $found ) {
		wp_enqueue_style( 'ngarab-style' );
		ngarab_enqueue_google_font( $font_key );
		return implode( '', $parts );
	}

	return $content;
}
