<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Importer {

	/**
	 * Jahan Job Employer ID
	 *
	 * Employer used for all imported jobs.
	 *
	 * @var int
	 */
	private const JAHAN_JOB_EMPLOYER_ID = 1015;

	/**
	 * Post Builder
	 *
	 * @var JJC_Post_Builder
	 */
	private $builder;

	/**
	 * Constructor
	 */
	public function __construct() {

		$this->builder = new JJC_Post_Builder();

	}

	/**
	 * Import Job
	 *
	 * @param JJC_Job $job
	 * @return int|false
	 */
	public function import( JJC_Job $job ) {

		$post = $this->builder->build( $job );

		$existing = $this->find_existing( $job );

		/**
		 * ---------------------------------------
		 * Existing Job
		 * ---------------------------------------
		 */

		if ( $existing ) {

			$post['ID'] = $existing;

			/*
			 * ترجمه فارسی فعلی آگهی حفظ شود.
			 *
			 * بنابراین post_content هنگام Update
			 * توسط Builder جایگزین نمی‌شود.
			 */
			unset( $post['post_content'] );
			unset( $post['post_name'] );
			unset( $post['post_title'] );

			$post_id = wp_update_post( $post );

			JJC_Logger::write(
				'Updated Post ID: ' . $post_id
			);

		} else {

			/**
			 * ---------------------------------------
			 * New Job
			 * ---------------------------------------
			 */

			$post_id = wp_insert_post( $post );

			JJC_Logger::write(
				'Inserted Post ID: ' . $post_id
			);

		}

		/**
		 * ---------------------------------------
		 * Validate Post
		 * ---------------------------------------
		 */

		if ( is_wp_error( $post_id ) ) {

			JJC_Logger::write(
				'Import Failed'
			);

			return false;

		}

		/**
		 * ---------------------------------------
		 * Jahan Job Employer
		 * ---------------------------------------
		 *
		 * تمام آگهی‌های واردشده توسط
		 * JahanJob Connect به Employer
		 * رسمی جهان‌جاب متصل می‌شوند.
		 *
		 * قالب Superio لوگوی Employer را
		 * از Featured Image همین Employer
		 * دریافت می‌کند.
		 */

		update_post_meta(
			$post_id,
			'_job_employer_posted_by',
			self::JAHAN_JOB_EMPLOYER_ID
		);

		JJC_Logger::write(
			'Jahan Job Employer Assigned: ' .
			$post_id .
			' => Employer ID ' .
			self::JAHAN_JOB_EMPLOYER_ID
		);

		/**
		 * ---------------------------------------
		 * Meta Mapper
		 * ---------------------------------------
		 *
		 * New vs Existing
		 * ---------------------------------------
		 */

		$meta_mapper = new JJC_Meta_Mapper();

		if ( ! $existing ) {

			$meta_mapper->save(
				$post_id,
				$job
			);

		} else {

			$meta_mapper->update_existing(
				$post_id,
				$job
			);

		}

		/**
		 * ---------------------------------------
		 * Provider Meta
		 * ---------------------------------------
		 */

		if ( ! $existing ) {

			update_post_meta(
				$post_id,
				'_jjc_external_id',
				$job->external_id
			);

			update_post_meta(
				$post_id,
				'_jjc_provider',
				$job->provider
			);
			
			 update_post_meta(
                $post_id,
                '_jjc_sync_managed',
                1
            );

		}
		
		/**
        * ---------------------------------------
        * Provider Updated Date
        * ---------------------------------------
        *
        * Stores the provider's last modification
        * timestamp for sorting latest jobs.
        */

        if ( ! empty( $job->updated_at ) ) {

	        update_post_meta(
		        $post_id,
		        '_jjc_updated_at',
		        $job->updated_at
	        );

        }

		/**
		 * ---------------------------------------
		 * Taxonomies
		 * ---------------------------------------
		 */

		$taxonomy = new JJC_Taxonomy_Service();

		$taxonomy->assign(
			$post_id,
			$job
		);

		/**
		 * ---------------------------------------
		 * Translation Queue
		 * ---------------------------------------
		 *
		 * فقط آگهی جدید وارد Queue می‌شود.
		 */

		if (
			! $existing &&
			get_option(
				'jjc_translation_enabled',
				1
			)
		) {

			$queue = new JJC_Translation_Queue();

			$queue->enqueue(
				$post_id
			);

		}

		JJC_Logger::write(
			'Imported Post ID: ' . $post_id
		);

		return $post_id;

	}

	/**
	 * Find Existing Job
	 *
	 * @param JJC_Job $job
	 * @return int|false
	 */
	private function find_existing( JJC_Job $job ) {

		$query = new WP_Query(

			array(

				'post_type'      => 'job_listing',

				'post_status'    => array(
					'draft',
					'publish'
				),

				'posts_per_page' => 1,

				'meta_query' => array(

					array(

						'key'   => '_jjc_external_id',

						'value' => $job->external_id,

					)

				)

			)

		);

		if ( $query->have_posts() ) {

			$post_id = $query->posts[0]->ID;

			wp_reset_postdata();

			return $post_id;

		}

		wp_reset_postdata();

		return false;

	}

}