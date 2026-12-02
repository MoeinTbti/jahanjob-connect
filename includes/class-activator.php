<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Activator
 *
 * @package JahanJobConnect
 */

class JJC_Activator {

	/**
	 * Plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {

		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {

			wp_die(
				esc_html__( 'JahanJob Connect requires PHP 7.4 or higher.', 'jahanjob-connect' )
			);

		}
		
		require_once JJC_PLUGIN_PATH . 'includes/class-version.php';
        require_once JJC_PLUGIN_PATH . 'includes/class-installer.php';

		update_option( 'jjc_version', JJC_VERSION );

		JJC_Installer::install();

        flush_rewrite_rules();

	}

}