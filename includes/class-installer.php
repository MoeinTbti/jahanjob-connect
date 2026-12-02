<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Installer
 *
 * @package JahanJobConnect
 */

class JJC_Installer {

	/**
	 * Run installer.
	 *
	 * @return void
	 */
	public static function install() {

		JJC_Version::update();

		if ( ! get_option( 'jjc_installed' ) ) {
			update_option(
				'jjc_installed',
				current_time( 'mysql' )
			);
		}
	}
}