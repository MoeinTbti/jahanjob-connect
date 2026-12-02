<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logs Controller
 *
 * @package JahanJobConnect
 */

class JJC_Logs {

	/**
	 * Render logs page.
	 *
	 * @return void
	 */
	public function render() {

		require JJC_PLUGIN_PATH . 'admin/views/logs.php';

	}
}