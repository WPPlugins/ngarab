<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * When the plugin is deleted from the WordPress dashboard, this file is run.
 * This is the place to clean up all data stored by the plugin.
 *
 * @link       https://github.com/khoirulaksara/ngarab
 * @since      3.0.0
 *
 * @package    Ngarab
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * List of options to delete.
 */
$ngarab_options = array(
	'ngarab_font_size',
	'ngarab_line_height',
	'ngarab_font_family',
	'ngarab_convert_numbers',
);

foreach ( $ngarab_options as $ngarab_option_name ) {
	delete_option( $ngarab_option_name );
}
