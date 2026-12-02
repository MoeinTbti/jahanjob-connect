<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Ajax {

	public function __construct() {

		add_action(
			'wp_ajax_jjc_test_connection',
			array( $this, 'test_connection' )
		);
		
		add_action(
	        'wp_ajax_jjc_fetch_jobs',
        	array( $this, 'fetch_jobs' )
        );
        
        add_action(
            'wp_ajax_jjc_run_translation_worker',
            array(
                $this,
                'run_translation_worker'
            )
        );

	}

	public function test_connection() {

		check_ajax_referer( 'jjc_nonce', 'nonce' );

		$provider = new JJC_Bundesagentur();

		$service = new JJC_Service( $provider );

		$result = $service->test_connection();

		wp_send_json_success(
			array(
				'connected' => $result,
			)
		);

	}
	
	public function fetch_jobs() {

	check_ajax_referer( 'jjc_nonce', 'nonce' );

	$service = new JJC_Sync_Service();

	$jobs = $service->test_fetch();

	$count = count( $jobs );

    wp_send_json_success(
	array(
		'message' => sprintf(
			'%d job(s) fetched successfully.',
			$count
	    	),
		'count' => $count,
    	)   
    );

    }
    
    public function run_translation_worker() {

	    check_ajax_referer(
		    'jjc_nonce',
		    'nonce'
	    );

	    $worker = new JJC_Translation_Worker();

	    $result = $worker->run();

	    wp_send_json_success(

		    array(

			    'success' => $result->success,

			    'post_id' => $result->post_id,

			    'message' => $result->message,

		    )

	    );

    }

}