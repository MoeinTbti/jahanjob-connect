<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract Provider
 *
 * Base class for all job providers.
 *
 * @package JahanJobConnect
 */

abstract class JJC_Provider {

	/**
	 * Provider name.
	 *
	 * @return string
	 */
	abstract public function get_name();

	/**
	 * Provider slug.
	 *
	 * @return string
	 */
	abstract public function get_slug();

	/**
	 * Test provider connection.
	 *
	 * @return bool
	 */
	abstract public function test_connection();

	/**
    * Fetch jobs from provider.
    *
    * @param array $args Query arguments.
    * @return JJC_Job[]
    */
    abstract public function fetch_jobs( $args = array() );

}