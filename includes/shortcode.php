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
	$default_size    = ngarab_sanitize_font_size( get_option( 'ngarab_font_size', 24 ) );
	$default_mobile  = ngarab_sanitize_mobile_font_size( get_option( 'ngarab_mobile_font_size', 20 ) );
	$default_height  = ngarab_sanitize_line_height( get_option( 'ngarab_line_height', 45 ) );
	$default_font    = ngarab_sanitize_font_family( get_option( 'ngarab_font_family', ngarab_get_default_font() ) );
	$default_style   = ngarab_sanitize_style_preset( get_option( 'ngarab_default_style', 'default' ) );
	$default_ayah    = ngarab_sanitize_ayah_style( get_option( 'ngarab_ayah_style', 'standard' ) );
	$default_conv    = (bool) get_option( 'ngarab_convert_numbers', true );
	$default_readers = (bool) get_option( 'ngarab_reader_controls', false );

	$atts = shortcode_atts(
		array(
			'size'            => $default_size,
			'mobile_size'     => $default_mobile,
			'height'          => $default_height,
			'font'            => $default_font,
			'style'           => $default_style,
			'ayah_style'      => $default_ayah,
			'color'           => '',
			'trans'           => '', // Transliteration.
			'trj'             => '', // Translation.
			'audio'           => '', // Optional audio murottal URL.
			'show_copy'       => '0', // Show Copy Button.
			'copy'            => '',  // Legacy alias for show_copy ("yes" / "1").
			'show_share'      => '0', // Show WhatsApp Share & Quote Card download.
			'reader_controls' => $default_readers ? '1' : '0', // Show interactive reader toolbar.
			'convert_num'     => $default_conv ? '1' : '0', // Convert standard numbers to Arabic.
			'align'           => 'right', // Text alignment: left, center, right.
		),
		$atts,
		'ngarab'
	);

	// Sanitize and normalize attributes.
	$font_key    = ! empty( $atts['font'] ) ? ngarab_sanitize_font_family( $atts['font'] ) : $default_font;
	$font_family = ngarab_get_font_family( $font_key );
	$font_size   = ! empty( $atts['size'] ) ? ngarab_sanitize_font_size( $atts['size'], $default_size ) : $default_size;
	$mobile_size = ! empty( $atts['mobile_size'] ) ? ngarab_sanitize_font_size( $atts['mobile_size'], $default_mobile ) : $default_mobile;
	$line_height = ! empty( $atts['height'] ) ? ngarab_sanitize_line_height( $atts['height'] ) : $default_height;
	$style_key   = ! empty( $atts['style'] ) ? ngarab_sanitize_style_preset( $atts['style'] ) : $default_style;
	$ayah_style  = ! empty( $atts['ayah_style'] ) ? ngarab_sanitize_ayah_style( $atts['ayah_style'] ) : $default_ayah;
	$color       = sanitize_hex_color( $atts['color'] );
	$align       = ngarab_sanitize_align( $atts['align'] );
	$audio_url   = ! empty( $atts['audio'] ) ? esc_url( $atts['audio'] ) : '';

	$show_copy       = '' !== (string) $atts['copy'] ? ngarab_is_truthy( $atts['copy'] ) : ngarab_is_truthy( $atts['show_copy'] );
	$show_share      = ngarab_is_truthy( $atts['show_share'] );
	$reader_controls = ngarab_is_truthy( $atts['reader_controls'] );
	$convert_num     = ngarab_is_truthy( $atts['convert_num'] );

	// Enqueue frontend CSS and the specific Google Font on demand.
	wp_enqueue_style( 'ngarab-style' );
	ngarab_enqueue_google_font( $font_key );

	// Only enqueue frontend JS if an interactive control is enabled on this block.
	if ( $show_copy || $show_share || $reader_controls || ! empty( $audio_url ) ) {
		wp_enqueue_script( 'ngarab-script' );
	}

	$container_style = sprintf(
		'--ng-arab-font-family: %s; --ng-arab-font-size: %dpt; --ng-arab-mobile-font-size: %dpt; --ng-arab-line-height: %dpx; text-align: %s;',
		$font_family,
		$font_size,
		$mobile_size,
		$line_height,
		$align
	);

	if ( ! empty( $color ) ) {
		$container_style .= sprintf( ' --ng-arab-color: %s;', $color );
	}

	$rendered_content = wp_kses_post( do_shortcode( (string) $content ) );
	if ( $convert_num ) {
		$rendered_content = ngarab_convert_arabic_numbers( $rendered_content );
	}
	$rendered_content = ngarab_format_ayah_markers( $rendered_content, $ayah_style );

	$plain_arabic = trim( wp_strip_all_tags( $rendered_content ) );
	$has_meta     = ! empty( $atts['trans'] ) || ! empty( $atts['trj'] );

	$container_classes = 'arab-container ngarab-style-' . $style_key;

	$output = sprintf(
		'<div class="%s" style="%s" data-font-size="%d" data-font-family="%s">',
		esc_attr( $container_classes ),
		esc_attr( $container_style ),
		(int) $font_size,
		esc_attr( $font_family )
	);

	// Optional Reader Controls toolbar (A-, A+, Harakat toggle, Meta toggle).
	if ( $reader_controls ) {
		$output .= '<div class="ngarab-reader-bar" role="toolbar" aria-label="' . esc_attr__( 'Arabic reading controls', 'ngarab' ) . '">';
		$output .= '<button type="button" class="ngarab-tool-btn ngarab-zoom-out" title="' . esc_attr__( 'Decrease font size', 'ngarab' ) . '" aria-label="' . esc_attr__( 'Decrease font size', 'ngarab' ) . '">A-</button>';
		$output .= '<button type="button" class="ngarab-tool-btn ngarab-zoom-in" title="' . esc_attr__( 'Increase font size', 'ngarab' ) . '" aria-label="' . esc_attr__( 'Increase font size', 'ngarab' ) . '">A+</button>';
		$output .= '<button type="button" class="ngarab-tool-btn ngarab-toggle-harakat" aria-pressed="false" title="' . esc_attr__( 'Toggle harakat (diacritics)', 'ngarab' ) . '">' . esc_html__( 'Harakat', 'ngarab' ) . '</button>';
		if ( $has_meta ) {
			$output .= '<button type="button" class="ngarab-tool-btn ngarab-toggle-meta" aria-pressed="false" title="' . esc_attr__( 'Toggle translation', 'ngarab' ) . '">' . esc_html__( 'Translation', 'ngarab' ) . '</button>';
		}
		$output .= '</div>';
	}

	$output .= '<div class="arab" lang="ar" dir="rtl">' . $rendered_content . '</div>';

	// Transliteration & Translation.
	if ( $has_meta ) {
		$output .= '<div class="arab-meta">';
		if ( ! empty( $atts['trans'] ) ) {
			$output .= '<span class="arab-trans">' . esc_html( $atts['trans'] ) . '</span>';
		}
		if ( ! empty( $atts['trj'] ) ) {
			$output .= '<div class="arab-trj">' . esc_html( $atts['trj'] ) . '</div>';
		}
		$output .= '</div>';
	}

	// Action Bar (Audio, Copy, WhatsApp Share, Quote Card PNG).
	if ( $show_copy || $show_share || ! empty( $audio_url ) ) {
		$output .= '<div class="ngarab-actions">';

		if ( ! empty( $audio_url ) ) {
			$output .= sprintf(
				'<button type="button" class="ngarab-action-btn ngarab-audio-btn" data-audio-url="%s" aria-pressed="false">%s</button>',
				esc_url( $audio_url ),
				esc_html__( 'Listen', 'ngarab' )
			);
		}

		if ( $show_copy ) {
			$output .= sprintf(
				'<button type="button" class="ngarab-action-btn arab-copy-btn" data-clipboard-text="%s">%s</button>',
				esc_attr( $plain_arabic ),
				esc_html__( 'Copy', 'ngarab' )
			);
		}

		if ( $show_share ) {
			$output .= sprintf(
				'<button type="button" class="ngarab-action-btn ngarab-wa-btn" data-arabic="%s" data-translation="%s">%s</button>',
				esc_attr( $plain_arabic ),
				esc_attr( $atts['trj'] ),
				esc_html__( 'WhatsApp', 'ngarab' )
			);
			$output .= sprintf(
				'<button type="button" class="ngarab-action-btn ngarab-card-btn" data-arabic="%s" data-translation="%s">%s</button>',
				esc_attr( $plain_arabic ),
				esc_attr( $atts['trj'] ),
				esc_html__( 'Save Image', 'ngarab' )
			);
		}

		$output .= '</div>';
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
			'play_text'   => __( 'Listen', 'ngarab' ),
			'pause_text'  => __( 'Pause', 'ngarab' ),
			'site_name'   => get_bloginfo( 'name' ),
			'card_theme'  => ngarab_sanitize_card_theme( get_option( 'ngarab_card_theme', 'parchment' ) ),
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
