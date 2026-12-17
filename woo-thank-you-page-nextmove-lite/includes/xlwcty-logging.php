<?php
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'xlplugins_force_log' ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Existing XLPlugins logging API retained for compatibility.
	function xlplugins_force_log( $string, $filename = 'force.txt', $mode = 'a' ) {

		if ( empty( $string ) ) {
			return false;
		}

		$current_date_obj = new DateTime( 'now', new DateTimeZone( 'UTC' ) );

		$upload_dir = wp_upload_dir();
		$base_path  = $upload_dir['basedir'] . '/xlplugins';

		if ( ! file_exists( $base_path ) ) {
			wp_mkdir_p( $base_path );
		}
		$filename  = str_replace( '.txt', '-' . gmdate( 'Y-m' ) . '.txt', $filename );
		$file_path = $base_path . '/' . $filename;
		$file      = fopen( $file_path, $mode ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- append-mode debug log; WP_Filesystem has no append.
		$curTime   = $current_date_obj->format( 'M d, Y H.i.s' ) . ': ';
		$string    = "\r\n" . $curTime . $string;
		fwrite( $file, $string ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- see fopen above.
		fclose( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- see fopen above.

		return true;
	}
}
