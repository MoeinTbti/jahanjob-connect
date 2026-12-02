<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sync Service
 *
 * Handles synchronization between providers
 * and internal DTO objects.
 *
 * @package JahanJobConnect
 */

class JJC_Sync_Service {

	/**
	 * Test / Normal Sync
	 *
	 * Fetches recently published jobs only.
	 *
	 * @return array
	 */
	public function test_fetch() {

		JJC_Logger::write(
			'===== SYNC START ====='
		);

		$provider = new JJC_Bundesagentur();

		/**
		 * ---------------------------------------
		 * Sync Window
		 * ---------------------------------------
		 *
		 * فقط آگهی‌هایی که در چند روز اخیر
		 * منتشر شده‌اند دریافت می‌شوند.
		 *
		 * مقدار 3 روز عمداً انتخاب شده تا
		 * در صورت اجرا نشدن Sync برای یک روز،
		 * آگهی‌ها از دست نروند.
		 */
		$published_since = 3;

		JJC_Logger::write(
			'Sync Window: ' .
			$published_since .
			' days'
		);

		/**
		 * ---------------------------------------
		 * Fetch Recent Jobs
		 * ---------------------------------------
		 *
		 * Pagination دیگر در Sync کنترل نمی‌شود.
		 *
		 * size و سایر Default ها توسط
		 * class-bundesagentur.php مدیریت می‌شوند.
		 *
		 * veroeffentlichtseit مستقیماً به Provider
		 * ارسال می‌شود.
		 */
		JJC_Logger::write(
			'===== FETCH RECENT JOBS ====='
		);

		JJC_Logger::write(
			'veroeffentlichtseit: ' .
			$published_since
		);

		$jobs = $provider->fetch_jobs(
			array(
				'veroeffentlichtseit' => $published_since,
			)
		);

		$count = count( $jobs );

		JJC_Logger::write(
			'Recent Jobs Fetched: ' .
			$count
		);

		/**
		 * ---------------------------------------
		 * Empty Result
		 * ---------------------------------------
		 */
		if ( empty( $jobs ) ) {

			JJC_Logger::write(
				'No recent jobs received.'
			);

			JJC_Logger::write(
				'===== SYNC END ====='
			);

			return array();
		}

		/**
		 * ---------------------------------------
		 * Collect API External IDs
		 * ---------------------------------------
		 *
		 * فقط برای Debug.
		 */
		$api_ids = array();

		foreach ( $jobs as $job ) {

			if ( empty( $job->external_id ) ) {
				continue;
			}

			$api_ids[] = $job->external_id;
		}

		$api_ids = array_values(
			array_unique(
				$api_ids
			)
		);

		JJC_Logger::write(
			'Unique Recent API External IDs: ' .
			count( $api_ids )
		);

		JJC_Logger::write(
			'===== RECENT API IDS ====='
		);

		JJC_Logger::write(
			print_r(
				$api_ids,
				true
			)
		);

		/**
		 * ---------------------------------------
		 * Active Sync / Cleanup
		 * ---------------------------------------
		 *
		 * فقط آگهی‌هایی که توسط
		 * JahanJob Connect مدیریت می‌شوند
		 * بررسی خواهند شد.
		 *
		 * برای تشخیص وضعیت واقعی هر آگهی،
		 * از check_job_status() استفاده می‌شود.
		 *
		 * وضعیت‌ها:
		 *
		 * active
		 * removed
		 * unknown
		 */
		JJC_Logger::write(
			'===== ACTIVE SYNC START ====='
		);

		$managed_jobs =
			$this->get_database_external_ids();

		JJC_Logger::write(
			'Managed Jobs To Check: ' .
			count( $managed_jobs )
		);

		foreach ( $managed_jobs as $managed_job ) {

			if (
				empty( $managed_job['post_id'] ) ||
				empty( $managed_job['external_id'] )
			) {
				continue;
			}

			$post_id =
				$managed_job['post_id'];

			$external_id =
				$managed_job['external_id'];

			JJC_Logger::write(
				'===== JOB STATUS CHECK ====='
			);

			JJC_Logger::write(
				'Post ID: ' .
				$post_id
			);

			JJC_Logger::write(
				'External ID: ' .
				$external_id
			);

			/**
			 * Check actual job status
			 * from Bundesagentur HTML page.
			 */
			$status =
				$provider->check_job_status(
					$external_id
				);

			JJC_Logger::write(
				'JOB STATUS RESULT: ' .
				$status
			);

			/**
			 * ---------------------------------------
			 * Job Removed
			 * ---------------------------------------
			 *
			 * فقط وقتی آگهی واقعاً حذف شده باشد،
			 * به Trash منتقل می‌شود.
			 */
			if ( 'removed' === $status ) {

				$cleanup = new JJC_Cleanup_Service();

                $expired =
	                $cleanup->expire_job(
		                $post_id
	                );

                if ( $expired ) {

	                JJC_Logger::write(
		            'Job moved to Expired.'
	                );

                } else {

	                JJC_Logger::write(
		            'Failed to move Job to Expired.'
	                );
                }

				continue;
			}

			/**
			 * ---------------------------------------
			 * Job Active
			 * ---------------------------------------
			 */
			if ( 'active' === $status ) {

				JJC_Logger::write(
					'Job is still ACTIVE.'
				);

				continue;
			}

			/**
			 * ---------------------------------------
			 * Unknown Status
			 * ---------------------------------------
			 *
			 * در صورت خطای شبکه یا هر وضعیت
			 * نامشخص، هیچ آگهی حذف نمی‌شود.
			 */
			JJC_Logger::write(
				'Job status UNKNOWN. No action taken.'
			);
		}

		JJC_Logger::write(
			'===== ACTIVE SYNC END ====='
		);

		/**
		 * ---------------------------------------
		 * Import / Update Jobs
		 * ---------------------------------------
		 */
		JJC_Logger::write(
			'===== IMPORT PHASE START ====='
		);

		JJC_Logger::write(
			'Jobs waiting for import: ' .
			count( $jobs )
		);

		$details_service = new JJC_Details_Service(
			$provider
		);

		$importer = new JJC_Importer();

		foreach ( $jobs as $job ) {

			if ( empty( $job->external_id ) ) {

				JJC_Logger::write(
					'Skipping job without External ID.'
				);

				continue;
			}

			/**
			 * ---------------------------------------
			 * Enrich Job
			 * ---------------------------------------
			 */
			JJC_Logger::write(
				'===== ENRICH START ====='
			);

			JJC_Logger::write(
				'External ID: ' .
				$job->external_id
			);

			$job = $details_service->enrich(
				$job
			);

			JJC_Logger::write(
				'===== ENRICH END ====='
			);

			JJC_Logger::write(
				'External ID: ' .
				$job->external_id
			);

			/**
			 * ---------------------------------------
			 * Import / Update
			 * ---------------------------------------
			 */
			JJC_Logger::write(
				'===== IMPORT JOB ====='
			);

			JJC_Logger::write(
				'External ID: ' .
				$job->external_id
			);

			$importer->import(
				$job
			);

			JJC_Logger::write(
				'===== IMPORT JOB END ====='
			);
		}

		JJC_Logger::write(
			'===== IMPORT PHASE END ====='
		);

		JJC_Logger::write(
			'Imported / Updated Jobs: ' .
			count( $jobs )
		);

		JJC_Logger::write(
			'===== SYNC END ====='
		);

		return $jobs;
	}

	/**
	 * Get all imported External IDs
	 * from database.
	 *
	 * @return array
	 */
	private function get_database_external_ids() {

		$query = new WP_Query(

			array(

				'post_type'      => 'job_listing',

				'post_status'    => array(
					'draft',
					'publish',
				),

				'posts_per_page' => -1,

				'fields'         => 'ids',

				'meta_query'     => array(

					array(

						'key'   => '_jjc_provider',

						'value' => 'bundesagentur',

					),

					array(

						'key'   => '_jjc_sync_managed',

						'value' => '1',

					),

				),

			)

		);

		$jobs = array();

		foreach ( $query->posts as $post_id ) {

			$external_id = get_post_meta(

				$post_id,

				'_jjc_external_id',

				true

			);

			if ( empty( $external_id ) ) {
				continue;
			}

			$jobs[] = array(

				'post_id'     => $post_id,

				'external_id' => $external_id,

			);
		}

		wp_reset_postdata();

		JJC_Logger::write(
			'===== SYNC MANAGED JOBS ====='
		);

		JJC_Logger::write(
			'Managed Jobs Count: ' .
			count( $jobs )
		);

		return $jobs;
	}
	
}
