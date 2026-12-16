<?php
/**
 * Gutenberg Block Registration for (ng)Arab
 *
 * @package Ngarab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Gutenberg block and legacy block fallback.
 *
 * @return void
 */
function ngarab_register_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	// Register Block Script.
	wp_register_script(
		'ngarab-block-js',
		NGARAB_PLUGIN_URL . 'assets/js/block.js',
		array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-block-editor', 'wp-components' ),
		NGARAB_VERSION,
		true
	);

	// Pass saved global defaults to the block editor.
	wp_localize_script(
		'ngarab-block-js',
		'ngarabBlockDefaults',
		array(
			'defaultFont'       => ngarab_sanitize_font_family( get_option( 'ngarab_font_family', ngarab_get_default_font() ) ),
			'defaultFontSize'   => ngarab_sanitize_font_size( get_option( 'ngarab_font_size', 24 ) ),
			'defaultLineHeight' => ngarab_sanitize_line_height( get_option( 'ngarab_line_height', 45 ) ),
			'defaultConvertNum' => (bool) get_option( 'ngarab_convert_numbers', false ),
		)
	);

	// Register Google Fonts for the Block Editor canvas (including iframed editor).
	$editor_style_deps = array();
	$google_fonts_url  = ngarab_get_google_fonts_url( 'all' );
	if ( ! empty( $google_fonts_url ) ) {
		wp_register_style(
			'ngarab-block-google-fonts',
			$google_fonts_url,
			array(),
			null
		);
		$editor_style_deps[] = 'ngarab-block-google-fonts';
	}

	// Register Block Style for Editor.
	wp_register_style(
		'ngarab-block-editor-style',
		NGARAB_PLUGIN_URL . 'assets/css/wedak.css',
		$editor_style_deps,
		NGARAB_VERSION
	);

	// Add script translations.
	wp_set_script_translations( 'ngarab-block-js', 'ngarab', NGARAB_PLUGIN_DIR . 'languages' );

	$default_convert_num = (bool) get_option( 'ngarab_convert_numbers', false );

	$attributes = array(
		'arabText'   => array(
			'type'    => 'string',
			'default' => '',
		),
		'font'       => array(
			'type'    => 'string',
			'default' => '',
		),
		'color'      => array(
			'type'    => 'string',
			'default' => '',
		),
		'trans'      => array(
			'type'    => 'string',
			'default' => '',
		),
		'trj'        => array(
			'type'    => 'string',
			'default' => '',
		),
		'showCopy'   => array(
			'type'    => 'boolean',
			'default' => false,
		),
		'convertNum' => array(
			'type'    => 'boolean',
			'default' => $default_convert_num,
		),
		'align'      => array(
			'type'    => 'string',
			'default' => 'right',
		),
	);

	// Register Block Type (API v3 for iframe editor compatibility).
	register_block_type(
		'ngarab/ngarab-block',
		array(
			'api_version'     => 3,
			'editor_script'   => 'ngarab-block-js',
			'editor_style'    => 'ngarab-block-editor-style',
			'attributes'      => $attributes,
			'render_callback' => 'ngarab_block_render_callback',
		)
	);

	// Register server-side render fallback for legacy 'ngarab/main' block.
	register_block_type(
		'ngarab/main',
		array(
			'api_version'     => 3,
			'attributes'      => $attributes,
			'render_callback' => 'ngarab_block_render_callback',
		)
	);
}

/**
 * Render callback for the Gutenberg block.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Block inner content (unused for dynamic block).
 * @return string Rendered HTML.
 */
function ngarab_block_render_callback( $attributes, $content = '' ) {
	$default_convert_num = (bool) get_option( 'ngarab_convert_numbers', false );

	// Map Gutenberg attributes to shortcode attributes safely.
	$atts = array(
		'font'        => isset( $attributes['font'] ) ? $attributes['font'] : '',
		'color'       => isset( $attributes['color'] ) ? $attributes['color'] : '',
		'trans'       => isset( $attributes['trans'] ) ? $attributes['trans'] : '',
		'trj'         => isset( $attributes['trj'] ) ? $attributes['trj'] : '',
		'show_copy'   => ! empty( $attributes['showCopy'] ) ? '1' : '0',
		'convert_num' => ( isset( $attributes['convertNum'] ) ? (bool) $attributes['convertNum'] : $default_convert_num ) ? '1' : '0',
		'align'       => isset( $attributes['align'] ) ? $attributes['align'] : 'right',
	);

	$arab_text = isset( $attributes['arabText'] ) ? $attributes['arabText'] : '';

	// Reuse the shortcode handler for consistency.
	return ngarab_shortcode_handler( $atts, $arab_text );
}
