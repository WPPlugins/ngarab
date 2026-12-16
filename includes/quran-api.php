<?php
/**
 * Quran Verse Fetcher REST API Proxy for (ng)Arab
 *
 * Fetches Quranic verses (Arabic Uthmani text, transliteration, translation, and audio URL)
 * on demand inside the Block Editor with WordPress transient caching.
 *
 * @package Ngarab
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the REST API route for fetching Quranic verses in the editor.
 *
 * @return void
 */
function ngarab_register_quran_rest_route() {
	register_rest_route(
		'ngarab/v1',
		'/quran',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ngarab_rest_fetch_quran_verse',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'args'                => array(
				'surah'    => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $param ) {
						$val = absint( $param );
						return $val >= 1 && $val <= 114;
					},
				),
				'ayah'     => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
					'validate_callback' => static function ( $param ) {
						$val = absint( $param );
						return $val >= 1 && $val <= 286;
					},
				),
				'end_ayah' => array(
					'required'          => false,
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'lang'     => array(
					'required'          => false,
					'type'              => 'string',
					'default'           => 'id',
					'sanitize_callback' => static function ( $param ) {
						return in_array( $param, array( 'id', 'en' ), true ) ? $param : 'id';
					},
				),
			),
		)
	);
}

/**
 * Fetch a single verse from AlQuran Cloud API with transient caching.
 *
 * @param int    $surah Surah number (1-114).
 * @param int    $ayah  Ayah number (1-286).
 * @param string $lang  Translation language ('id' or 'en').
 * @return array|WP_Error Parsed verse payload or WP_Error.
 */
function ngarab_fetch_single_ayah( $surah, $ayah, $lang = 'id' ) {
	$cache_key = sprintf( 'ngarab_quran_%d_%d_%s', $surah, $ayah, $lang );
	$cached    = get_transient( $cache_key );
	if ( false !== $cached && is_array( $cached ) ) {
		return $cached;
	}

	$translation_edition = ( 'en' === $lang ) ? 'en.sahih' : 'id.indonesian';
	$editions            = sprintf( 'quran-uthmani,en.transliteration,%s,ar.alafasy', $translation_edition );
	$api_url             = sprintf( 'https://api.alquran.cloud/v1/ayah/%d:%d/editions/%s', $surah, $ayah, $editions );

	$response = wp_remote_get(
		$api_url,
		array(
			'timeout'    => 10,
			'user-agent' => '(ng)Arab WordPress Plugin/' . NGARAB_VERSION,
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error(
			'ngarab_quran_http_error',
			__( 'Could not connect to the Quran API. Please try again.', 'ngarab' ),
			array( 'status' => 502 )
		);
	}

	$status_code = wp_remote_retrieve_response_code( $response );
	$body        = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( 200 !== $status_code || empty( $body['data'] ) || ! is_array( $body['data'] ) ) {
		return new WP_Error(
			'ngarab_quran_not_found',
			__( 'Verse not found. Please check the Surah and Ayah numbers.', 'ngarab' ),
			array( 'status' => 404 )
		);
	}

	$arabic          = '';
	$transliteration = '';
	$translation     = '';
	$audio           = '';
	$surah_name      = '';

	foreach ( $body['data'] as $edition_item ) {
		if ( empty( $edition_item['edition']['identifier'] ) ) {
			continue;
		}
		$identifier = $edition_item['edition']['identifier'];
		if ( empty( $surah_name ) && ! empty( $edition_item['surah']['englishName'] ) ) {
			$surah_name = sanitize_text_field( $edition_item['surah']['englishName'] );
		}

		if ( 'quran-uthmani' === $identifier ) {
			$arabic = wp_kses_post( $edition_item['text'] ?? '' );
		} elseif ( 'en.transliteration' === $identifier ) {
			$transliteration = sanitize_text_field( $edition_item['text'] ?? '' );
		} elseif ( $translation_edition === $identifier ) {
			$translation = sanitize_text_field( $edition_item['text'] ?? '' );
		} elseif ( 'ar.alafasy' === $identifier ) {
			$audio = esc_url_raw( $edition_item['audio'] ?? '' );
		}
	}

	$result = array(
		'surah'           => $surah,
		'ayah'            => $ayah,
		'surahName'       => $surah_name,
		'arabic'          => $arabic,
		'transliteration' => $transliteration,
		'translation'     => $translation,
		'audio'           => $audio,
	);

	set_transient( $cache_key, $result, WEEK_IN_SECONDS );

	return $result;
}

/**
 * REST callback to fetch one or a small range of Quranic verses.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response|WP_Error
 */
function ngarab_rest_fetch_quran_verse( WP_REST_Request $request ) {
	$surah    = (int) $request->get_param( 'surah' );
	$ayah     = (int) $request->get_param( 'ayah' );
	$end_ayah = (int) $request->get_param( 'end_ayah' );
	$lang     = (string) $request->get_param( 'lang' );

	if ( $end_ayah < $ayah ) {
		$end_ayah = $ayah;
	}

	// Cap verse ranges to 10 verses per request to stay fast and responsive.
	if ( ( $end_ayah - $ayah ) >= 10 ) {
		return new WP_Error(
			'ngarab_quran_range_too_large',
			__( 'Please fetch at most 10 verses at a time.', 'ngarab' ),
			array( 'status' => 400 )
		);
	}

	$arabic_parts = array();
	$trans_parts  = array();
	$trj_parts    = array();
	$audio_url    = '';
	$surah_name   = '';

	for ( $current = $ayah; $current <= $end_ayah; $current++ ) {
		$verse = ngarab_fetch_single_ayah( $surah, $current, $lang );
		if ( is_wp_error( $verse ) ) {
			return $verse;
		}

		if ( '' === $surah_name && ! empty( $verse['surahName'] ) ) {
			$surah_name = $verse['surahName'];
		}
		if ( '' === $audio_url && ! empty( $verse['audio'] ) ) {
			$audio_url = $verse['audio'];
		}

		$marker         = sprintf( ' (%d)', $current );
		$arabic_parts[] = trim( $verse['arabic'] ) . $marker;
		if ( ! empty( $verse['transliteration'] ) ) {
			$trans_parts[] = trim( $verse['transliteration'] );
		}
		if ( ! empty( $verse['translation'] ) ) {
			$trj_parts[] = trim( $verse['translation'] );
		}
	}

	$ref_label = ( $end_ayah > $ayah )
		? sprintf( 'QS. %s %d:%d-%d', $surah_name, $surah, $ayah, $end_ayah )
		: sprintf( 'QS. %s %d:%d', $surah_name, $surah, $ayah );

	return rest_ensure_response(
		array(
			'arabText'  => implode( ' ', $arabic_parts ),
			'trans'     => implode( ' ', $trans_parts ),
			'trj'       => implode( ' ', $trj_parts ) . ' (' . $ref_label . ')',
			'audioUrl'  => ( $end_ayah === $ayah ) ? $audio_url : '',
			'reference' => $ref_label,
		)
	);
}
