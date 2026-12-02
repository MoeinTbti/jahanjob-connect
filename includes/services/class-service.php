<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Service Layer
 *
 * @package JahanJobConnect
 */

class JJC_Service {

	protected $provider;

	public function __construct( JJC_Provider $provider ) {

		$this->provider = $provider;

	}

	public function test_connection() {

	JJC_Logger::write( 'Service layer started.' );

	return $this->provider->test_connection();

    }

}