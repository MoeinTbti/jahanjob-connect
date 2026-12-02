<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Version Manager
 *
 * @package JahanJobConnect
 */

class JJC_Version {

	/**
	 * Current plugin version.
	 *
	 * @return string
	 */
	public static function current() {
		return get_option( 'jjc_version', JJC_VERSION );
	}

	/**
	 * Save plugin version.
	 *
	 * @return void
	 */
	public static function update() {
		update_option( 'jjc_version', JJC_VERSION );
	}
}