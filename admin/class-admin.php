<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Class
 *
 * @package JahanJobConnect
 */

class JJC_Admin {

	/**
	 * Constructor.
	 */
	private $dashboard;
	private $settings;
	private $logs;


	public function __construct() {

		$this->dashboard = new JJC_Dashboard();
		$this->settings  = new JJC_Settings();
		$this->logs      = new JJC_Logs();


		add_action(
			'admin_menu',
			array( $this, 'register_menu' ),
			99
		);


		add_action(
			'wp_ajax_jjc_reset_translation_queue',
			array(
				$this,
				'reset_translation_queue'
			)
		);

	}


	/**
	 * Register admin submenu.
	 *
	 * @return void
	 */
	public function register_menu() {

		add_submenu_page(
			'edit.php?post_type=job_listing',
			__( 'JahanJob Connect', 'jahanjob-connect' ),
			__( 'JahanJob Connect', 'jahanjob-connect' ),
			'manage_options',
			'jahanjob-connect',
			array( $this, 'dashboard_page' )
		);


		add_submenu_page(
			'edit.php?post_type=job_listing',
			__('Settings','jahanjob-connect'),
			__('Settings','jahanjob-connect'),
			'manage_options',
			'jjc-settings',
			array($this,'settings_page')
		);


		add_submenu_page(
			'edit.php?post_type=job_listing',
			__('Logs','jahanjob-connect'),
			__('Logs','jahanjob-connect'),
			'manage_options',
			'jjc-logs',
			array($this,'logs_page')
		);

	}


	/**
	 * Dashboard page.
	 *
	 * @return void
	 */
	public function dashboard_page() {

		$this->dashboard->render();

	}


	public function settings_page() {

		$this->settings->render();

	}


	public function logs_page() {

		$this->logs->render();

	}


	/**
	 * Reset Translation Queue
	 *
	 * @return void
	 */
	public function reset_translation_queue() {


		check_ajax_referer(
			'jjc_nonce',
			'nonce'
		);



		if (
			! current_user_can( 'manage_options' )
		) {

			wp_send_json_error(
				array(
					'message' => 'Permission denied'
				)
			);

		}



		$queue = new JJC_Translation_Queue();


		$count = $queue->clear();



		wp_send_json_success(
			array(
				'message' => 'Translation queue reset successfully.',
				'removed' => $count
			)
		);


	}
	
}