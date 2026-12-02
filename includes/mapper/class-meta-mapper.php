<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta Mapper
 *
 * Saves Job DTO meta
 * into WP Job Board Pro.
 *
 * @package JahanJobConnect
 */

class JJC_Meta_Mapper {

	/**
	 * Save Job Meta
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	public function save( $post_id, JJC_Job $job ) {

		/**
		 * ---------------------------------------
		 * Description
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_description',
			$job->description
		);

		update_post_meta(
			$post_id,
			'_jjc_description_original',
			$job->description_original
		);

		/**
		 * ---------------------------------------
		 * Qualification
		 * ---------------------------------------
		 */

		if ( ! empty( $job->qualification ) ) {

			update_post_meta(
				$post_id,
				'_job_qualification',
				$job->qualification
			);

		}

		/**
		 * ---------------------------------------
		 * Experience
		 * ---------------------------------------
		 */

		if ( ! empty( $job->experience ) ) {

			update_post_meta(
				$post_id,
				'_job_experience',
				$job->experience
			);

		}

		JJC_Logger::write(
			'Saved Experience Meta: ' .
			$job->experience
		);

		/**
		 * ---------------------------------------
		 * Career Level
		 * ---------------------------------------
		 */

		if ( ! empty( $job->career_level ) ) {

			update_post_meta(
				$post_id,
				'_job_career_level',
				$job->career_level
			);

			JJC_Logger::write(
				'Saved Career Level Meta: ' .
				$job->career_level
			);

		}

		/**
		 * ---------------------------------------
		 * Gender
		 * ---------------------------------------
		 */

		if ( ! empty( $job->gender ) ) {

			update_post_meta(
				$post_id,
				'_job_gender',
				$job->gender
			);

			JJC_Logger::write(
				'Saved Gender Meta: ' .
				$job->gender
			);

		}

		/**
		 * ---------------------------------------
		 * Apply URL
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_apply_url',
			$job->apply_url
		);

		/**
		 * ---------------------------------------
		 * Address
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_address',
			trim(
				$job->country . ' ، ' .
				$job->city
			)
		);

		/**
		 * ---------------------------------------
		 * Published Date
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_jjc_published_at',
			$job->published_at
		);
		
		/**
		 * ---------------------------------------
		 * Company
		 * ---------------------------------------
		 */
		 
		 update_post_meta(
	        $post_id,
	        '_jjc_company',
	        $job->company
        );

		/**
		 * ---------------------------------------
		 * Last Updated Date
		 * ---------------------------------------
		 *
		 * تاریخ آخرین بروزرسانی آگهی
		 * از aenderungsdatum در API
		 * Bundesagentur.
		 */

		update_post_meta(
			$post_id,
			'_jjc_updated_at',
			$job->updated_at
		);

		JJC_Logger::write(
			'Saved Updated At Meta: ' .
			$job->updated_at
		);

		/**
		 * ---------------------------------------
		 * Expiry Date
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_expiry_date',
			$job->expiry_date
		);

		JJC_Logger::write(
			'Meta Saved: ' .
			$post_id
		);

	}

	/**
	 * Update Existing Job
	 *
	 * فقط اطلاعات قابل بروزرسانی
	 * را آپدیت می‌کند.
	 *
	 * اگر ترجمه فارسی وجود داشته باشد:
	 * - ترجمه حفظ می‌شود.
	 * - post_content تغییر نمی‌کند.
	 * - _job_description تغییر نمی‌کند.
	 *
	 * اگر ترجمه فارسی وجود نداشته باشد:
	 * - Description اصلی آلمانی ذخیره می‌شود.
	 * - post_content نیز آلمانی باقی می‌ماند.
	 * - _job_description نیز آلمانی خواهد بود.
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	public function update_existing(
		int $post_id,
		JJC_Job $job
	) {

		/**
		 * ---------------------------------------
		 * Original Description
		 * ---------------------------------------
		 *
		 * همیشه نسخه اصلی آلمانی را به‌روز می‌کنیم.
		 *
		 * این مقدار منبع اصلی Translation Worker است.
		 */

		update_post_meta(
			$post_id,
			'_jjc_description_original',
			$job->description_original
		);

		/**
		 * ---------------------------------------
		 * Translation State
		 * ---------------------------------------
		 */

		$translated_description = get_post_meta(
			$post_id,
			'_jjc_description_fa',
			true
		);

		/**
		 * ---------------------------------------
		 * Description Without Translation
		 * ---------------------------------------
		 *
		 * اگر ترجمه فارسی وجود نداشته باشد،
		 * متن اصلی آلمانی باید در سایت قابل نمایش باشد.
		 */

		if ( empty( $translated_description ) ) {

			/*
			 * _job_description
			 */
			update_post_meta(
				$post_id,
				'_job_description',
				$job->description_original
			);

			/*
			 * WordPress post_content
			 */
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => $job->description_original,
				)
			);

			JJC_Logger::write(
				'Original Description Restored: ' .
				$post_id
			);

		} else {

			/**
			 * ---------------------------------------
			 * Existing Persian Translation
			 * ---------------------------------------
			 *
			 * ترجمه فارسی موجود است.
			 *
			 * بنابراین:
			 * - post_content دست‌نخورده می‌ماند.
			 * - _job_description دست‌نخورده می‌ماند.
			 */

			JJC_Logger::write(
				'Translated Description Preserved: ' .
				$post_id
			);

		}

		/**
		 * ---------------------------------------
		 * Qualification
		 * ---------------------------------------
		 */

		if ( ! empty( $job->qualification ) ) {

			update_post_meta(
				$post_id,
				'_job_qualification',
				$job->qualification
			);

		}

		/**
		 * ---------------------------------------
		 * Experience
		 * ---------------------------------------
		 */

		if ( ! empty( $job->experience ) ) {

			update_post_meta(
				$post_id,
				'_job_experience',
				$job->experience
			);

		}

		/**
		 * ---------------------------------------
		 * Career Level
		 * ---------------------------------------
		 */

		if ( ! empty( $job->career_level ) ) {

			update_post_meta(
				$post_id,
				'_job_career_level',
				$job->career_level
			);

		}

		/**
		 * ---------------------------------------
		 * Gender
		 * ---------------------------------------
		 */

		if ( ! empty( $job->gender ) ) {

			update_post_meta(
				$post_id,
				'_job_gender',
				$job->gender
			);

		}

		/**
		 * ---------------------------------------
		 * Apply URL
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_apply_url',
			$job->apply_url
		);

		/**
		 * ---------------------------------------
		 * Address
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_address',
			trim(
				$job->country . ' ، ' .
				$job->city
			)
		);

		/**
		 * ---------------------------------------
		 * Published Date
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_jjc_published_at',
			$job->published_at
		);
		
		/**
		 * ---------------------------------------
		 * Company
		 * ---------------------------------------
		 */
		 
		 update_post_meta(
	        $post_id,
	        '_jjc_company',
	        $job->company
        );

		/**
		 * ---------------------------------------
		 * Last Updated Date
		 * ---------------------------------------
		 *
		 * همیشه باید با آخرین مقدار
		 * aenderungsdatum از API به‌روز شود.
		 *
		 * این مقدار در مرحله Sync/Cleanup
		 * برای تشخیص وضعیت آخرین نسخه آگهی
		 * نیز قابل استفاده خواهد بود.
		 */

		update_post_meta(
			$post_id,
			'_jjc_updated_at',
			$job->updated_at
		);

		JJC_Logger::write(
			'Updated Updated At Meta: ' .
			$post_id .
			' => ' .
			$job->updated_at
		);

		/**
		 * ---------------------------------------
		 * Expiry
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_job_expiry_date',
			$job->expiry_date
		);

		JJC_Logger::write(
			'Existing Job Updated: ' .
			$post_id
		);

	}

}