<?php
/**
 * Shortcode Handler and Frontend Assets for (ng)Arab
 *
 * @package Ngarab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle the [ngarab] shortcode.
 *
 * @param array|string $atts    Shortcode attributes.
 * @param string|null  $content Shortcode content.
 * @return string Rendered HTML output.
 */
function ngarab_shortcode_handler( $atts, $content = null ) {
	$default_size   = ngarab_sanitize_font_size( get_option( 'ngarab_font_size', 24 ) );
	$default_height = ngarab_sanitize_line_height( get_option( 'ngarab_line_height', 45 ) );
	$default_font   = ngarab_sanitize_font_family( get_option( 'ngarab_font_family', ngarab_get_default_font() ) );
	$default_conv   = (bool) get_option( 'ngarab_convert_numbers', false );

	$atts = shortcode_atts(
		array(
			'size'        => $default_size,
			'height'      => $default_height,
			'font'        => $default_font,
			'color'       => '',
			'trans'       => '', // Transliteration.
			'trj'         => '', // Translation.
			'show_copy'   => '0', // Show Copy Button.
			'copy'        => '',  // Legacy alias for show_copy ("yes" / "1").
			'convert_num' => $default_conv ? '1' : '0', // Convert standard numbers to Arabic.
			'align'       => 'right', // Text alignment: left, center, right.
		),
		$atts,
		'ngarab'
	);

	// Sanitize and normalize attributes.
	$font_key    = ! empty( $atts['font'] ) ? ngarab_sanitize_font_family( $atts['font'] ) : $default_font;
	$font_family = ngarab_get_font_family( $font_key );
	$font_size   = ngarab_sanitize_font_size( $atts['size'] );
	$line_height = ngarab_sanitize_line_height( $atts['height'] );
	$color       = sanitize_hex_color( $atts['color'] );
	$align       = ngarab_sanitize_align( $atts['align'] );

	$show_copy_raw = '' !== (string) $atts['copy'] ? strtolower( (string) $atts['copy'] ) : strtolower( (string) $atts['show_copy'] );
	$show_copy     = in_array( $show_copy_raw, array( '1', 'true', 'yes' ), true );

	$convert_num = true === $atts['convert_num'] || in_array( strtolower( (string) $atts['convert_num'] ), array( '1', 'true', 'yes' ), true );

	// Enqueue frontend CSS and the specific Google Font on demand.
	wp_enqueue_style( 'ngarab-style' );
	ngarab_enqueue_google_font( $font_key );

	if ( $show_copy ) {
		wp_enqueue_script( 'ngarab-script' );
	}

	$style = sprintf(
		'font-family: %s; font-size: %dpt !important; line-height: %dpx !important;',
		$font_family,
		$font_size,
		$line_height
	);

	if ( ! empty( $color ) ) {
		$style .= sprintf( ' color: %s !important;', $color );
	}

	$rendered_content = wp_kses_post( do_shortcode( (string) $content ) );
	if ( $convert_num ) {
		$rendered_content = ngarab_convert_arabic_numbers( $rendered_content );
	}

	$output  = '<div class="arab-container" style="text-align: ' . esc_attr( $align ) . ';">';
	$output .= '<div class="arab" style="' . esc_attr( $style ) . '">' . $rendered_content . '</div>';

	// Transliteration & Translation.
	if ( ! empty( $atts['trans'] ) || ! empty( $atts['trj'] ) ) {
		$output .= '<div class="arab-meta">';
		if ( ! empty( $atts['trans'] ) ) {
			$output .= '<span class="arab-trans">' . esc_html( $atts['trans'] ) . '</span>';
		}
		if ( ! empty( $atts['trj'] ) ) {
			$output .= '<div class="arab-trj">' . esc_html( $atts['trj'] ) . '</div>';
		}
		$output .= '</div>';
	}

	// Copy Button.
	if ( $show_copy ) {
		$output .= '<button type="button" class="arab-copy-btn" data-clipboard-text="' . esc_attr( wp_strip_all_tags( $rendered_content ) ) . '">';
		$output .= esc_html__( 'Copy', 'ngarab' );
		$output .= '</button>';
	}

	$output .= '</div>';

	return $output;
}

/**
 * Register frontend scripts and styles, and pre-enqueue CSS on singular pages using (ng)Arab.
 *
 * @return void
 */
function ngarab_frontend_assets() {
	wp_register_style(
		'ngarab-style',
		NGARAB_PLUGIN_URL . 'assets/css/wedak.css',
		array(),
		NGARAB_VERSION
	);

	// Reuse WordPress core's built-in 'clipboard' handle instead of registering a duplicate.
	wp_register_script(
		'ngarab-script',
		NGARAB_PLUGIN_URL . 'assets/js/copy.js',
		array( 'clipboard' ),
		NGARAB_VERSION,
		true
	);

	wp_localize_script(
		'ngarab-script',
		'ngarab_copy_vars',
		array(
			'copied_text' => __( 'Copied!', 'ngarab' ),
		)
	);

	// Pre-enqueue stylesheet in <head> when the current post uses the shortcode or block to avoid FOUC.
	if ( is_singular() ) {
		$post = get_post();
		if ( $post instanceof WP_Post && (
			has_shortcode( $post->post_content, 'ngarab' ) ||
			has_block( 'ngarab/ngarab-block', $post ) ||
			has_block( 'ngarab/main', $post )
		) ) {
			wp_enqueue_style( 'ngarab-style' );
		}
	}
}
