<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Fetch_Service {

	private $provider;

	public function __construct( JJC_Provider $provider ) {

		$this->provider = $provider;

	}

	public function fetch( $args = array() ) {

		JJC_Logger::write(
			'Fetch Service Started'
		);

		$jobs = $this->provider->fetch_jobs( $args );

		JJC_Logger::write(
			'Fetched Jobs: ' . count( $jobs )
		);

		return $jobs;

	}

}