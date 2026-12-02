<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings Controller
 *
 * @package JahanJobConnect
 */

class JJC_Settings {

	/**
	 * Constructor
	 */
	public function __construct() {

		add_action(
			'admin_init',
			array( $this, 'register_settings' )
		);

	}

	/**
	 * Register Settings
	 *
	 * @return void
	 */
	public function register_settings() {

		/*
		 * ----------------------------------------
		 * Register Options
		 * ----------------------------------------
		 */

		register_setting(
			'jjc_settings_group',
			'jjc_openai_api_key',
			array(
			    'type'              => 'string',
			    'sanitize_callback' => 'sanitize_text_field',
			    'default'           => '',
		    )
		);

		register_setting(
			'jjc_settings_group',
			'jjc_openai_model',
			array(
			    'type'              => 'string',
			    'sanitize_callback' => 'sanitize_text_field',
			    'default'           => 'gpt-5.5',
		    )
		);

		register_setting(
			'jjc_settings_group',
			'jjc_translation_enabled',
			array(
			    'type'              => 'boolean',
			    'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			    'default'           => 0,
		    )
		);

		register_setting(
			'jjc_settings_group',
			'jjc_keep_original_description',
			array(
			    'type'              => 'boolean',
			    'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
			    'default'           => 1,
		    )
		);

		/*
		 * ----------------------------------------
		 * Settings Section
		 * ----------------------------------------
		 */

		add_settings_section(

			'jjc_openai_section',

			'OpenAI Settings',

			'__return_false',

			'jjc-settings'

		);

	}
	
	/**
    * Sanitize Checkbox
    *
    * @param mixed $value
    * @return int
    */
    public function sanitize_checkbox( $value ) {

	    return ! empty( $value ) ? 1 : 0;

    }

	/**
	 * Render Settings Page
	 *
	 * @return void
	 */
	public function render() {

		require JJC_PLUGIN_PATH . 'admin/views/settings.php';

	}

}