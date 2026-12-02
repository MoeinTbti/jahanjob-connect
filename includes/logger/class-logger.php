<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logger
 *
 * @package JahanJobConnect
 */

class JJC_Logger {

	/**
	 * Write log.
	 *
	 * @param string $message Log message.
	 *
	 * @return void
	 */
	public static function write( $message ) {

		if ( ! JJC_Helper::debug_enabled() ) {
			return;
		}

		error_log(
			'[JJC] ' . $message
		);

	}

}