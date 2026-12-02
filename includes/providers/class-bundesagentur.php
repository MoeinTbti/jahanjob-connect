<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bundesagentur Provider
 *
 * @package JahanJobConnect
 */

class JJC_Bundesagentur extends JJC_Provider {

	/**
	 * Provider Name
	 */
	public function get_name() {
		return 'Bundesagentur für Arbeit';
	}

	/**
	 * Provider Slug
	 */
	public function get_slug() {
		return 'bundesagentur';
	}

	/**
	 * Build Test Endpoint
	 */
	private function build_test_endpoint() {

		return JJC_Config::BA_API_VERSION .
			'/jobs?' .
			http_build_query(
				array(
					'angebotsart' => 1,
					'page'        => 1,
					'size'        => 1,
					'pav'         => 'false',
				)
			);
	}

	/**
	 * Test API Connection
	 */
	public function test_connection() {

		$client = new JJC_API_Client();

		$response = $client->get(
			$this->build_test_endpoint()
		);

		JJC_Logger::write(
			print_r( $response, true )
		);

		if ( is_wp_error( $response ) ) {

			JJC_Logger::write(
				'WP Error: ' .
				$response->get_error_message()
			);

			return false;
		}

		$code = wp_remote_retrieve_response_code(
			$response
		);

		$body = wp_remote_retrieve_body(
			$response
		);

		JJC_Logger::write(
			'HTTP Code: ' . $code
		);

		JJC_Logger::write(
			'Response Body:'
		);

		JJC_Logger::write(
			$body
		);

		JJC_Logger::write(
			print_r(
				wp_remote_retrieve_headers( $response ),
				true
			)
		);

		return ( 200 === $code );
	}

	/**
	 * Build HTML Job URL
	 */
	private function build_job_url( string $refnr ): string {

		return 'https://www.arbeitsagentur.de/jobsuche/jobdetail/' .
			rawurlencode( $refnr );
	}

	/**
	 * Download HTML
	 */
	private function fetch_job_html( string $url ): string {

		$args = array(
			'timeout'     => 30,
			'redirection' => 5,
			'user-agent'  => JJC_Config::USER_AGENT,
			'headers'     => array(
				'Accept-Language' => 'de-DE,de;q=0.9',
			),
		);

		JJC_Logger::write(
			'HTML GET: ' . $url
		);

		$response = wp_remote_get(
			$url,
			$args
		);

		if ( is_wp_error( $response ) ) {

			JJC_Logger::write(
				'HTML ERROR: ' .
				$response->get_error_message()
			);

			return '';
		}

		$code = wp_remote_retrieve_response_code(
			$response
		);

		JJC_Logger::write(
			'HTML HTTP: ' . $code
		);

		$html = wp_remote_retrieve_body(
			$response
		);

		JJC_Logger::write(
			'HTML SIZE: ' . strlen( $html )
		);

		return $html;
	}

	/**
	 * Save Small Preview
	 */
	private function log_html_preview( string $html ): void {

		if ( empty( $html ) ) {
			return;
		}

		JJC_Logger::write(
			'===== HTML PREVIEW ====='
		);

		JJC_Logger::write(
			substr( $html, 0, 3000 )
		);
	}

	/**
	 * Extract ng-state JSON
	 *
	 * @param string $html
	 * @return array
	 */
	private function extract_jobdetail_from_html( string $html ): array {

		if ( empty( $html ) ) {
			return array();
		}

		if (
			! preg_match(
				'#<script id="ng-state"[^>]*>(.*?)</script>#is',
				$html,
				$matches
			)
		) {

			JJC_Logger::write(
				'ng-state NOT FOUND'
			);

			return array();
		}

		$json = trim(
			html_entity_decode(
				$matches[1],
				ENT_QUOTES | ENT_HTML5,
				'UTF-8'
			)
		);

		$data = json_decode(
			$json,
			true
		);

		if ( json_last_error() !== JSON_ERROR_NONE ) {

			JJC_Logger::write(
				'JSON ERROR: ' .
				json_last_error_msg()
			);

			return array();
		}

		if ( empty( $data['jobdetail'] ) ) {

			JJC_Logger::write(
				'jobdetail NOT FOUND'
			);

			return array();
		}

		JJC_Logger::write(
			'===== JOBDETAIL FOUND ====='
		);

		JJC_Logger::write(
			print_r(
				array_keys( $data['jobdetail'] ),
				true
			)
		);

		return $data['jobdetail'];
	}

	/**
	 * Fetch Jobs
	 */
	public function fetch_jobs( $args = array() ) {

		$client = new JJC_API_Client();

		$mapper = new JJC_Job_Mapper();

		/**
		 * ---------------------------------------
		 * API Defaults
		 * ---------------------------------------
		 *
		 * در این مرحله هیچ فیلتر شغلی یا مکانی
		 * اعمال نمی‌کنیم.
		 *
		 * هدف:
		 * بررسی رفتار واقعی API و ترتیب نتایج.
		 */
		$defaults = array(
			'page'        => 1,
			'size'        => 10,
			'angebotsart' => 1,
			'pav'         => 'false',
		);

		$query = wp_parse_args(
			$args,
			$defaults
		);

		/**
		 * ---------------------------------------
		 * Build API Endpoint
		 * ---------------------------------------
		 */
		$endpoint =
			JJC_Config::BA_API_VERSION .
			'/jobs?' .
			http_build_query( $query );

		/**
		 * ---------------------------------------
		 * Request Debug
		 * ---------------------------------------
		 *
		 * هدف:
		 * مشخص کردن دقیق پارامترهای ارسال‌شده
		 * به API و بررسی اینکه آیا API خودش
		 * ترتیب خاصی برای نتایج دارد یا خیر.
		 */
		JJC_Logger::write(
			'===== DATE SORT REQUEST DEBUG ====='
		);

		JJC_Logger::write(
			'QUERY PARAMS: ' .
			print_r(
				$query,
				true
			)
		);

		JJC_Logger::write(
			'REQUEST ENDPOINT: ' .
			$endpoint
		);

		JJC_Logger::write(
			'===== BA FETCH REQUEST ====='
		);

		JJC_Logger::write(
			'REQUEST URL: ' . $endpoint
		);

		$response = $client->get(
			$endpoint
		);

		if ( is_wp_error( $response ) ) {

			JJC_Logger::write(
				'BA API ERROR: ' .
				$response->get_error_message()
			);

			return array();
		}

		$body = wp_remote_retrieve_body(
			$response
		);

		JJC_Logger::write(
			'RAW RESPONSE LENGTH: ' .
			strlen( $body )
		);

		/**
		 * Decode JSON
		 */
		$json = json_decode(
			$body,
			true
		);
		
		/*test*/
		JJC_Logger::write(
	'===== BA PAGINATION DEBUG ====='
);

JJC_Logger::write(
	'maxErgebnisse: ' .
	( $json['maxErgebnisse'] ?? 'N/A' )
);

JJC_Logger::write(
	'page: ' .
	( $json['page'] ?? 'N/A' )
);

JJC_Logger::write(
	'size: ' .
	( $json['size'] ?? 'N/A' )
);
		/*test*/

		if ( ! is_array( $json ) ) {

			JJC_Logger::write(
				'BA API INVALID JSON'
			);

			JJC_Logger::write(
				$body
			);

			return array();
		}

		/**
		 * ---------------------------------------
		 * Result Count
		 * ---------------------------------------
		 */
		$result_count = ! empty( $json['ergebnisliste'] )
			? count( $json['ergebnisliste'] )
			: 0;

		JJC_Logger::write(
			'BA API RESULT COUNT: ' .
			$result_count
		);

		/**
		 * ---------------------------------------
		 * Log First Job
		 * ---------------------------------------
		 */
		if ( ! empty( $json['ergebnisliste'][0] ) ) {

			JJC_Logger::write(
				'===== FIRST JOB ====='
			);

			JJC_Logger::write(
				print_r(
					$json['ergebnisliste'][0],
					true
				)
			);
		}

		/**
		 * ---------------------------------------
		 * Map Jobs
		 * ---------------------------------------
		 */
		$jobs = array();

		if ( ! empty( $json['ergebnisliste'] ) ) {

			foreach ( $json['ergebnisliste'] as $index => $item ) {

				JJC_Logger::write(
					'===== PROCESSING API JOB #' .
					( $index + 1 ) .
					' ====='
				);

				$job = $mapper->map(
					$item
				);

				/**
				 * ---------------------------------------
				 * Job Date Debug
				 * ---------------------------------------
				 *
				 * هدف:
				 * بررسی ترتیب زمانی نتایج API
				 * بین Fetch های مختلف.
				 */
				JJC_Logger::write(
					'===== JOB DATE DEBUG #' .
					( $index + 1 ) .
					' ====='
				);

				JJC_Logger::write(
					'API RESULT POSITION: ' .
					( $index + 1 )
				);

				JJC_Logger::write(
					'External ID: ' .
					$job->external_id
				);

				JJC_Logger::write(
					'Job Title: ' .
					$job->title
				);

				/**
				 * ---------------------------------------
				 * Raw API Date Fields
				 * ---------------------------------------
				 */
				$date_fields = array();

				foreach ( $item as $key => $value ) {

					if (
						stripos( $key, 'date' ) !== false ||
						stripos( $key, 'datum' ) !== false ||
						stripos( $key, 'zeit' ) !== false ||
						stripos( $key, 'start' ) !== false ||
						stripos( $key, 'ende' ) !== false ||
						stripos( $key, 'beginn' ) !== false ||
						stripos( $key, 'aktual' ) !== false ||
						stripos( $key, 'aender' ) !== false ||
						stripos( $key, 'veroeff' ) !== false
					) {

						$date_fields[ $key ] = $value;

					}

				}

				JJC_Logger::write(
					'RAW DATE FIELDS: ' .
					print_r(
						$date_fields,
						true
					)
				);

				/**
				 * ---------------------------------------
				 * Basic Job Debug
				 * ---------------------------------------
				 */
				JJC_Logger::write(
					'JOB TITLE: ' .
					$job->title
				);

				JJC_Logger::write(
					'JOB OCCUPATION: ' .
					$job->occupation
				);

				JJC_Logger::write(
					'JOB CATEGORY: ' .
					$job->category
				);

				JJC_Logger::write(
					'JOB CITY: ' .
					$job->city
				);

				JJC_Logger::write(
					'JOB EXTERNAL ID: ' .
					$job->external_id
				);

				/**
				 * ---------------------------------------
				 * Fetch HTML Job Details
				 * ---------------------------------------
				 *
				 * مهم:
				 * Job Detail API در دسترس نیست.
				 * بنابراین اطلاعات کامل آگهی، مخصوصاً
				 * Description، همچنان از HTML سایت
				 * Bundesagentur خوانده می‌شود.
				 */
				$html = $this->fetch_job_html(
					$this->build_job_url(
						$job->external_id
					)
				);

				$this->log_html_preview(
					$html
				);

				/**
				 * ---------------------------------------
				 * Extract Job Detail From HTML
				 * ---------------------------------------
				 */
				$details = $this->extract_jobdetail_from_html(
					$html
				);

				/**
				 * ---------------------------------------
				 * Detail Date Debug
				 * ---------------------------------------
				 *
				 * بررسی تاریخ‌هایی که در Job Detail
				 * صفحه HTML وجود دارند.
				 */
				$detail_date_fields = array();

				foreach ( $details as $key => $value ) {

					if (
						stripos( $key, 'date' ) !== false ||
						stripos( $key, 'datum' ) !== false ||
						stripos( $key, 'zeit' ) !== false ||
						stripos( $key, 'start' ) !== false ||
						stripos( $key, 'ende' ) !== false ||
						stripos( $key, 'beginn' ) !== false ||
						stripos( $key, 'aktual' ) !== false ||
						stripos( $key, 'aender' ) !== false ||
						stripos( $key, 'veroeff' ) !== false
					) {

						$detail_date_fields[ $key ] = $value;

					}

				}

				JJC_Logger::write(
					'HTML DETAIL DATE FIELDS: ' .
					print_r(
						$detail_date_fields,
						true
					)
				);

				/**
				 * ---------------------------------------
				 * Merge Details
				 * ---------------------------------------
				 */
				$job = $mapper->merge_details(
					$job,
					$details
				);

				/**
				 * ---------------------------------------
				 * Detail Debug
				 * ---------------------------------------
				 */
				JJC_Logger::write(
					'DETAIL TITLE: ' .
					(
						$details['stellenangebotsTitel']
						?? 'NONE'
					)
				);

				JJC_Logger::write(
					'DETAIL DESCRIPTION LENGTH: ' .
					strlen(
						$details['stellenangebotsBeschreibung']
						?? ''
					)
				);

				if (
					! empty(
						$details['stellenangebotsBeschreibung']
					)
				) {

					JJC_Logger::write(
						'DETAIL DESCRIPTION FOUND'
					);
				}

				if (
					! empty(
						$details['referenznummer']
					)
				) {

					JJC_Logger::write(
						'DETAIL REFNR: ' .
						$details['referenznummer']
					);
				}

				$jobs[] = $job;
			}
		}

		JJC_Logger::write(
			'===== BA FETCH COMPLETED ====='
		);

		JJC_Logger::write(
			'FINAL MAPPED JOBS: ' .
			count( $jobs )
		);

		return $jobs;
	}

	/**
	 * Fetch Job Details
	 *
	 * Legacy/API compatibility method.
	 *
	 * @param string $refnr
	 * @return array
	 */
	public function fetch_job_details( string $refnr ) {

		$client = new JJC_API_Client();

		$encoded = base64_encode(
			$refnr
		);

		$endpoint =
			JJC_Config::BA_API_VERSION .
			'/jobdetails/' .
			rawurlencode( $encoded );

		JJC_Logger::write(
			'Job Details Endpoint: ' .
			$endpoint
		);

		$response = $client->get(
			$endpoint
		);

		if ( is_wp_error( $response ) ) {

			JJC_Logger::write(
				'Details Error: ' .
				$response->get_error_message()
			);

			return array();
		}

		$body = wp_remote_retrieve_body(
			$response
		);

		$json = json_decode(
			$body,
			true
		);

		JJC_Logger::write(
			'===== JOB DETAILS ====='
		);

		JJC_Logger::write(
			print_r(
				$json,
				true
			)
		);

		return is_array( $json )
			? $json
			: array();
	}
	
	/**
 * Check Job Status
 *
 * Determines whether a job still exists
 * on Bundesagentur by checking the public
 * HTML Job Detail page.
 *
 * IMPORTANT:
 * Job Details API is no longer used because
 * it returns HTTP 403.
 *
 * @param string $refnr
 * @return string
 *
 * Possible values:
 * active
 * removed
 * unknown
 */
public function check_job_status( string $refnr ): string {

	/**
	 * ---------------------------------------
	 * Validate External ID
	 * ---------------------------------------
	 */
	if ( empty( $refnr ) ) {

		JJC_Logger::write(
			'STATUS CHECK: Empty External ID.'
		);

		return 'unknown';
	}

	JJC_Logger::write(
		'===== JOB STATUS CHECK ====='
	);

	JJC_Logger::write(
		'External ID: ' . $refnr
	);

	/**
	 * ---------------------------------------
	 * Build Public HTML Job URL
	 * ---------------------------------------
	 *
	 * We intentionally use the public
	 * Job Detail page instead of the
	 * private Job Details API.
	 */
	$url = $this->build_job_url(
		$refnr
	);

	JJC_Logger::write(
		'STATUS HTML URL: ' . $url
	);

	/**
	 * ---------------------------------------
	 * Request HTML
	 * ---------------------------------------
	 */
	$args = array(
		'timeout'     => 30,
		'redirection' => 5,
		'user-agent'  => JJC_Config::USER_AGENT,
		'headers'     => array(
			'Accept' =>
				'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
			'Accept-Language' =>
				'de-DE,de;q=0.9',
		),
	);

	$response = wp_remote_get(
		$url,
		$args
	);

	/**
	 * ---------------------------------------
	 * WP Error
	 * ---------------------------------------
	 *
	 * Network errors, timeout etc.
	 * are NOT considered removal.
	 */
	if ( is_wp_error( $response ) ) {

		JJC_Logger::write(
			'STATUS HTML ERROR: ' .
			$response->get_error_message()
		);

		JJC_Logger::write(
			'JOB STATUS: UNKNOWN'
		);

		return 'unknown';
	}

	/**
	 * ---------------------------------------
	 * HTTP Status
	 * ---------------------------------------
	 */
	$code = wp_remote_retrieve_response_code(
		$response
	);

	JJC_Logger::write(
		'STATUS HTML HTTP CODE: ' . $code
	);

	/**
	 * ---------------------------------------
	 * Removed
	 * ---------------------------------------
	 *
	 * Only explicit 404 / 410 responses
	 * are considered a confirmed removal.
	 */
	if (
		404 === $code ||
		410 === $code
	) {

		JJC_Logger::write(
			'JOB STATUS: REMOVED'
		);

		return 'removed';
	}

	/**
	 * ---------------------------------------
	 * Other HTTP Errors
	 * ---------------------------------------
	 *
	 * 403, 429, 5xx etc. do NOT mean
	 * that the job has been removed.
	 */
	if ( $code < 200 || $code >= 300 ) {

		JJC_Logger::write(
			'JOB STATUS: UNKNOWN'
		);

		JJC_Logger::write(
			'Reason: Non-success HTTP status.'
		);

		return 'unknown';
	}

	/**
	 * ---------------------------------------
	 * Read HTML
	 * ---------------------------------------
	 */
	$html = wp_remote_retrieve_body(
		$response
	);

	if ( empty( $html ) ) {

		JJC_Logger::write(
			'STATUS HTML EMPTY'
		);

		JJC_Logger::write(
			'JOB STATUS: UNKNOWN'
		);

		return 'unknown';
	}

	JJC_Logger::write(
		'STATUS HTML SIZE: ' .
		strlen( $html )
	);

	/**
	 * ---------------------------------------
	 * Validate Job Detail
	 * ---------------------------------------
	 *
	 * We use the same ng-state structure
	 * already used by the normal detail
	 * extraction process.
	 */
	$details =
		$this->extract_jobdetail_from_html(
			$html
		);

	/**
	 * ---------------------------------------
	 * Active
	 * ---------------------------------------
	 *
	 * A valid jobdetail object means that
	 * the Provider still exposes the job.
	 */
	if ( ! empty( $details ) ) {

		JJC_Logger::write(
			'JOB STATUS: ACTIVE'
		);

		JJC_Logger::write(
			'Reason: Valid jobdetail found in HTML.'
		);

		return 'active';
	}

	/**
	 * ---------------------------------------
	 * Unknown
	 * ---------------------------------------
	 *
	 * HTTP 200 alone is NOT enough.
	 *
	 * If the page is accessible but the
	 * expected jobdetail structure cannot
	 * be found, we do not assume removal.
	 */
	JJC_Logger::write(
		'JOB STATUS: UNKNOWN'
	);

	JJC_Logger::write(
		'Reason: HTTP 200 but valid jobdetail was not found.'
	);

	return 'unknown';
    }

}