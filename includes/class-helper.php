<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper Class
 *
 * @package JahanJobConnect
 */

class JJC_Helper {

	/**
	 * Get plugin version.
	 *
	 * @return string
	 */
	public static function version() {
		return JJC_VERSION;
	}

	/**
	 * Is debug enabled?
	 *
	 * @return bool
	 */
	public static function debug_enabled() {
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}
}