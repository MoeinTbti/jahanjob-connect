<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API Client
 *
 * @package JahanJobConnect
 */

class JJC_API_Client {

	/**
	 * Send GET request.
	 *
	 * @param string $url Endpoint.
	 * @param array  $args Arguments.
	 *
	 * @return array|WP_Error
	 */
	public function get( $endpoint, $headers = array() ) {

    $url = trailingslashit( JJC_Config::BA_API_BASE ) . ltrim( $endpoint, '/' );

    $default_headers = array(
        'Accept'     => 'application/json',
        'X-API-Key'  => JJC_Config::BA_API_KEY,
    );

    $args = array(

        'timeout'     => JJC_Config::API_TIMEOUT,

        'redirection' => 5,

        'sslverify'   => true,

        'user-agent'  => JJC_Config::USER_AGENT,

        'headers'     => array_merge(
            $default_headers,
            $headers
        ),

    );

    JJC_Logger::write( 'GET ' . $url );

    return wp_remote_get( $url, $args );

}

}