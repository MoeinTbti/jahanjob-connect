<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Deactivator
 *
 * @package JahanJobConnect
 */

class JJC_Deactivator {

	/**
	 * Plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
        
        wp_clear_scheduled_hook( 'jjc_expired_policy_daily' );
		flush_rewrite_rules();

	}

}