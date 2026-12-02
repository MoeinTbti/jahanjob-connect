<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Loader
 *
 * Loads all required plugin classes.
 *
 * @package JahanJobConnect
 */

class JJC_Loader {

	/**
	 * Constructor.
	 */
	public function __construct() {

		$this->load_core();
		
		$this->load_config();
		
		$this->load_dto();
		
		$this->load_mapper();

		$this->load_api();

		$this->load_providers();
		
		$this->load_translation();
		
		$this->load_services();
		
		$this->load_tools();

		$this->load_logger();
		
		$this->load_importer();
		
		$this->load_parsers();

		$this->load_admin();

	}

	/**
	 * Load core classes.
	 *
	 * @return void
	 */
	private function load_core() {

		require_once JJC_PLUGIN_PATH . 'includes/class-helper.php';
		require_once JJC_PLUGIN_PATH . 'includes/class-version.php';
		require_once JJC_PLUGIN_PATH . 'includes/class-installer.php';
		require_once JJC_PLUGIN_PATH . 'includes/seo/class-structured-data.php';
		require_once JJC_PLUGIN_PATH . 'includes/seo/class-expired-seo.php';
		require_once JJC_PLUGIN_PATH . 'includes/seo/class-gsc-client.php';
        require_once JJC_PLUGIN_PATH . 'includes/seo/class-expired-policy.php';
		require_once JJC_PLUGIN_PATH . 'includes/frontend/class-job-fields.php';
		require_once JJC_PLUGIN_PATH . 'includes/frontend/class-job-ctas.php';

	}
	
	
	/**
	 * Load config classes.
	 *
	 * @return void
	 */  
	private function load_config() {
	     
	  require_once JJC_PLUGIN_PATH . 'includes/config/class-config.php';
	  require_once JJC_PLUGIN_PATH . 'includes/config/class-category-rules.php';
	     
	 }
	 
	/**
	 * Load dto classes.
	 *
	 * @return void
	 */ 
	private function load_dto() {

	require_once JJC_PLUGIN_PATH . 'includes/dto/class-job.php';

    }
    
    /**
	 * Load mapper classes.
	 *
	 * @return void
	 */
    private function load_mapper() {

	require_once JJC_PLUGIN_PATH .
		'includes/mapper/class-job-mapper.php';
	require_once JJC_PLUGIN_PATH .
        'includes/mapper/class-category-mapper.php';
    require_once JJC_PLUGIN_PATH . 'includes/mapper/class-meta-mapper.php';    

    }

	/**
	 * Load API classes.
	 *
	 * @return void
	 */
	private function load_api() {

		require_once JJC_PLUGIN_PATH . 'includes/api/class-api-client.php';

	}

	/**
	 * Load provider classes.
	 *
	 * @return void
	 */
	private function load_providers() {

		require_once JJC_PLUGIN_PATH . 'includes/providers/class-provider.php';
		require_once JJC_PLUGIN_PATH . 'includes/providers/class-bundesagentur.php';

	}
	
	/**
	 * Load translation classes.
	 *
	 * @return void
	 */
	 
	 private function load_translation() {

	require_once JJC_PLUGIN_PATH . 
	    'includes/translation/interface-translator.php';
	require_once JJC_PLUGIN_PATH . 
	    'includes/translation/class-openai-translator.php';
	require_once JJC_PLUGIN_PATH . 
	    'includes/translation/class-translator-factory.php';
	require_once JJC_PLUGIN_PATH .
        'includes/translation/class-translation-queue.php';
    require_once JJC_PLUGIN_PATH .
        'includes/translation/class-translation-worker.php';
    require_once JJC_PLUGIN_PATH . 
        'includes/translation/class-title-translator.php';
    require_once JJC_PLUGIN_PATH .
        'includes/translation/class-translation-storage.php';
    require_once JJC_PLUGIN_PATH .
        'includes/translation/class-translation-result.php';    

    }
	
	/**
	 * Load services classes.
	 *
	 * @return void
	 */  
	private function load_services() {
	     
	  require_once JJC_PLUGIN_PATH . 'includes/services/class-service.php';
	  require_once JJC_PLUGIN_PATH .
        'includes/services/class-taxonomy-service.php';
      require_once JJC_PLUGIN_PATH .
        'includes/services/class-fetch-service.php';
      require_once JJC_PLUGIN_PATH .
		'includes/services/class-details-service.php';    
	  require_once JJC_PLUGIN_PATH . 'includes/services/class-sync-service.php';
      require_once JJC_PLUGIN_PATH . 'includes/services/class-cleanup-service.php';
      require_once JJC_PLUGIN_PATH . 'includes/services/class-translation-service.php';
      require_once JJC_PLUGIN_PATH . 'includes/services/class-translator-service.php';
	     
	 }
	 
	 /**
	 * Load tools classes.
	 *
	 * @return void
	 */ 
	private function load_tools() {

	  require_once JJC_PLUGIN_PATH .
	    'includes/tools/class-meta-debug.php';

    }

	/**
	 * Load logger classes.
	 *
	 * @return void
	 */
	private function load_logger() {

		require_once JJC_PLUGIN_PATH . 'includes/logger/class-logger.php';

	}
	
	/**
	 * Load importer classes.
	 *
	 * @return void
	 */
	private function load_importer() {

	require_once JJC_PLUGIN_PATH .
		'includes/importer/class-post-builder.php';

	require_once JJC_PLUGIN_PATH .
		'includes/importer/class-importer.php';

    }
    
    /**
	 * Load parsers classes.
	 *
	 * @return void
	 */
	private function load_parsers() {

	require_once JJC_PLUGIN_PATH .
        'includes/parsers/class-education-parser.php';
    require_once JJC_PLUGIN_PATH .
        'includes/parsers/class-experience-parser.php';
    require_once JJC_PLUGIN_PATH .
        'includes/parsers/class-career-level-parser.php';
    require_once JJC_PLUGIN_PATH .
        'includes/parsers/class-gender-parser.php';    

    }
	 

	/**
	 * Load admin classes.
	 *
	 * @return void
	 */
	private function load_admin() {

		require_once JJC_PLUGIN_PATH . 'admin/class-admin.php';
		require_once JJC_PLUGIN_PATH . 'admin/class-dashboard.php';
		require_once JJC_PLUGIN_PATH . 'admin/class-settings.php';
		require_once JJC_PLUGIN_PATH . 'admin/class-logs.php';
		require_once JJC_PLUGIN_PATH . 'admin/class-ajax.php';

	}
	

	/**
	 * Run plugin.
	 *
	 * @return void
	 */
	public function run() {

		new JJC_Admin();

        new JJC_Ajax();

	}

}