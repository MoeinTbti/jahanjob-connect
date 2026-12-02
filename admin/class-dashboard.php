<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard Controller
 *
 * @package JahanJobConnect
 */

class JJC_Dashboard {

	/**
	 * Render dashboard page.
	 *
	 * @return void
	 */
	public function render() {

		require JJC_PLUGIN_PATH . 'admin/views/dashboard.php';

	}
}