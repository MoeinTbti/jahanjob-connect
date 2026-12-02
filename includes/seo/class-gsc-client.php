<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Search Console client (Service Account)
 *
 * خواندن تعداد کلیک هر آدرس از Search Console API.
 *
 * تنظیمات در wp-config.php:
 *   define( 'JJC_GSC_KEY_PATH', '/مسیر/خارج/از/وب‌روت/کلید.json' );
 *   define( 'JJC_GSC_SITE_URL', 'https://jahanjob.com/' ); // اختیاری
 *
 * @package JahanJobConnect
 */

class JJC_GSC_Client {

	const SCOPE           = 'https://www.googleapis.com/auth/webmasters.readonly';
	const TOKEN_URL       = 'https://oauth2.googleapis.com/token';
	const TOKEN_TRANSIENT = 'jjc_gsc_access_token';

	/**
	 * آیا کلید تنظیم شده و قابل خواندن است؟
	 *
	 * @return bool
	 */
	public static function is_configured() {

		return defined( 'JJC_GSC_KEY_PATH' )
			&& is_readable( JJC_GSC_KEY_PATH )
			&& function_exists( 'openssl_sign' );

	}

	/**
	 * آدرس پراپرتی در Search Console (URL-prefix).
	 *
	 * @return string
	 */
	public static function site_url() {

		return defined( 'JJC_GSC_SITE_URL' ) ? JJC_GSC_SITE_URL : 'https://jahanjob.com/';

	}

	private static function b64url( $data ) {

		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );

	}

	/**
	 * دریافت access token (با کش).
	 *
	 * @return string|WP_Error
	 */
	private static function get_token() {

		$cached = get_transient( self::TOKEN_TRANSIENT );

		if ( $cached ) {
			return $cached;
		}

		if ( ! self::is_configured() ) {
			return new WP_Error( 'jjc_gsc_config', 'GSC key file is not configured or openssl is missing.' );
		}

		$key = json_decode( (string) file_get_contents( JJC_GSC_KEY_PATH ), true );

		if ( empty( $key['client_email'] ) || empty( $key['private_key'] ) ) {
			return new WP_Error( 'jjc_gsc_key', 'GSC key file is invalid.' );
		}

		$now    = time();
		$header = self::b64url( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
		$claims = self::b64url(
			wp_json_encode(
				array(
					'iss'   => $key['client_email'],
					'scope' => self::SCOPE,
					'aud'   => self::TOKEN_URL,
					'iat'   => $now,
					'exp'   => $now + 3600,
				)
			)
		);

		$signature = '';

		if ( ! openssl_sign( $header . '.' . $claims, $signature, $key['private_key'], OPENSSL_ALGO_SHA256 ) ) {
			return new WP_Error( 'jjc_gsc_sign', 'Could not sign the JWT (check private_key).' );
		}

		$jwt = $header . '.' . $claims . '.' . self::b64url( $signature );

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $jwt,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'jjc_gsc_token_http', $response->get_error_message() );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['access_token'] ) ) {

			$message = isset( $body['error_description'] ) ? $body['error_description'] : ( isset( $body['error'] ) ? $body['error'] : 'unknown error' );

			return new WP_Error( 'jjc_gsc_token', 'Token request failed: ' . $message );

		}

		$ttl = isset( $body['expires_in'] ) ? max( 60, (int) $body['expires_in'] - 300 ) : 3000;

		set_transient( self::TOKEN_TRANSIENT, $body['access_token'], $ttl );

		return $body['access_token'];

	}

	/**
	 * سطح دسترسی Service Account به پراپرتی (برای تست اتصال).
	 *
	 * @return string|WP_Error مثل siteOwner / siteFullUser / siteRestrictedUser
	 */
	public static function get_permission_level() {

		$token = self::get_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = wp_remote_get(
			'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( self::site_url() ),
			array(
				'timeout' => 20,
				'headers' => array( 'Authorization' => 'Bearer ' . $token ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'jjc_gsc_http', $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code ) {

			$message = isset( $data['error']['message'] ) ? $data['error']['message'] : 'unknown error';

			return new WP_Error( 'jjc_gsc_api', 'HTTP ' . $code . ': ' . $message );

		}

		return isset( $data['permissionLevel'] ) ? $data['permissionLevel'] : 'unknown';

	}

	/**
	 * تعداد کلیک یک آدرس در بازه‌ی تاریخ (جستجوی وب گوگل).
	 *
	 * @param string $page_url   آدرس دقیق صفحه (همان‌طور که در Search Console دیده می‌شود)
	 * @param string $start_date Y-m-d
	 * @param string $end_date   Y-m-d
	 * @return int|WP_Error
	 */
	public static function get_clicks( $page_url, $start_date, $end_date ) {

		$token = self::get_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$endpoint = 'https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode( self::site_url() ) . '/searchAnalytics/query';

		$payload = array(
			'startDate'             => $start_date,
			'endDate'               => $end_date,
			'dimensions'            => array( 'page' ),
			'dimensionFilterGroups' => array(
				array(
					'filters' => array(
						array(
							'dimension'  => 'page',
							'operator'   => 'equals',
							'expression' => $page_url,
						),
					),
				),
			),
			'rowLimit'              => 1,
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'jjc_gsc_http', $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 401 === $code ) {
			delete_transient( self::TOKEN_TRANSIENT );
		}

		if ( 200 !== $code ) {

			$message = isset( $data['error']['message'] ) ? $data['error']['message'] : 'unknown error';

			return new WP_Error( 'jjc_gsc_api', 'HTTP ' . $code . ': ' . $message );

		}

		if ( empty( $data['rows'][0]['clicks'] ) ) {
			return 0;
		}

		return (int) round( $data['rows'][0]['clicks'] );

	}

}
