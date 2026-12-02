<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Translation_Storage {

	/**
	 * Save Translation
	 *
	 * @param int    $post_id
	 * @param string $translation
	 * @return bool
	 */
	public function save(
		int $post_id,
		string $translation
	): bool {

		/*
		 * ---------------------------------------
		 * Validate Translation
		 * ---------------------------------------
		 */

		$translation = trim( $translation );

		if ( empty( $translation ) ) {

			JJC_Logger::write(
				'Translation Storage Failed: Empty Translation - ' .
				$post_id
			);

			return false;

		}

		/*
		 * ---------------------------------------
		 * Original German Description
		 * ---------------------------------------
		 *
		 * نسخه اصلی همیشه باید از
		 * _jjc_description_original
		 * خوانده شود.
		 *
		 * هرگز از _job_description استفاده نمی‌کنیم،
		 * چون این فیلد ممکن است بعد از ترجمه فارسی شده باشد.
		 */

		$original = get_post_meta(
			$post_id,
			'_jjc_description_original',
			true
		);

		if ( empty( $original ) ) {

			JJC_Logger::write(
				'Original Description Missing During Translation Storage: ' .
				$post_id
			);

		} else {

			JJC_Logger::write(
				'Original Description Confirmed: ' .
				$post_id
			);

		}

		/*
		 * ---------------------------------------
		 * Save Persian Translation
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_jjc_description_fa',
			$translation
		);

		/*
		 * ---------------------------------------
		 * Update Job Description Meta
		 * ---------------------------------------
		 *
		 * این فیلد متن فعلی نمایشی آگهی است.
		 * بعد از ترجمه باید فارسی باشد.
		 */

		update_post_meta(
			$post_id,
			'_job_description',
			$translation
		);

		JJC_Logger::write(
			'Translation Saved: ' .
			$post_id
		);

		JJC_Logger::write(
			'Translation Length: ' .
			mb_strlen( $translation )
		);

		return true;

	}

}