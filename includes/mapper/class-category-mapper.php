<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Category Mapper
 *
 * Maps occupations and job titles
 * to internal Jahan Job categories.
 *
 * Only occupation and title are used
 * for category detection.
 *
 * @package JahanJobConnect
 */

class JJC_Category_Mapper {

	/**
	 * Map Job to Internal Category
	 *
	 * @param JJC_Job $job
	 * @return string
	 */
	public function map( JJC_Job $job ) {

		/**
		 * ---------------------------------------
		 * Category Source
		 * ---------------------------------------
		 *
		 * فقط عنوان شغل و Occupation
		 * برای تشخیص دسته‌بندی استفاده می‌شوند.
		 *
		 * Description عمداً استفاده نمی‌شود
		 * تا کلمات موجود در متن آگهی باعث
		 * دسته‌بندی اشتباه نشوند.
		 */

		$text = trim(
			$job->occupation . ' ' .
			$job->title
		);

		/**
		 * ---------------------------------------
		 * Empty Source
		 * ---------------------------------------
		 */

		if ( empty( $text ) ) {

			JJC_Logger::write(
				'CATEGORY FALLBACK: سایر - Empty Title/Occupation'
			);

			return 'سایر';

		}

		/**
		 * ---------------------------------------
		 * Normalize Text
		 * ---------------------------------------
		 */

		$text = mb_strtolower(
			$text,
			'UTF-8'
		);

		/**
		 * Normalize common separators.
		 *
		 * This helps matching titles such as:
		 *
		 * Software-Entwickler
		 * Software Entwickler
		 * Software_Entwickler
		 */

		$text = str_replace(
			array(
				'-',
				'_',
				'/',
			),
			' ',
			$text
		);

		$text = preg_replace(
			'/\s+/u',
			' ',
			$text
		);

		$text = trim( $text );

		/**
		 * ---------------------------------------
		 * Load Rules
		 * ---------------------------------------
		 */

		$rules = JJC_Category_Rules::get();

		/**
		 * ---------------------------------------
		 * Match Category
		 * ---------------------------------------
		 */

		foreach ( $rules as $category => $keywords ) {

			foreach ( $keywords as $keyword ) {

				$keyword = mb_strtolower(
					trim( $keyword ),
					'UTF-8'
				);

				if ( empty( $keyword ) ) {
					continue;
				}

				/**
				 * Normalize keyword in the same way
				 * as the source text.
				 */

				$normalized_keyword = str_replace(
					array(
						'-',
						'_',
						'/',
					),
					' ',
					$keyword
				);

				$normalized_keyword = preg_replace(
					'/\s+/u',
					' ',
					$normalized_keyword
				);

				$normalized_keyword = trim(
					$normalized_keyword
				);

				/**
				 * Match keyword.
				 *
				 * mb_strpos is intentionally used
				 * because German job titles often
				 * contain compound words.
				 */

				if (
					mb_strpos(
						$text,
						$normalized_keyword,
						0,
						'UTF-8'
					) !== false
				) {

					JJC_Logger::write(
						sprintf(
							'Category Matched: [%s] => %s | Keyword: %s',
							$job->occupation,
							$category,
							$keyword
						)
					);

					return $category;

				}

			}

		}

		/**
		 * ---------------------------------------
		 * Fallback
		 * ---------------------------------------
		 *
		 * اگر هیچ‌یک از شش دسته تخصصی
		 * Match نشد، آگهی حذف نمی‌شود.
		 *
		 * در دسته "سایر" قرار می‌گیرد.
		 */

		JJC_Logger::write(
			'CATEGORY FALLBACK: سایر'
		);

		JJC_Logger::write(
			print_r(
				array(
					'external_id' => $job->external_id,
					'occupation'  => $job->occupation,
					'title'       => $job->title,
					'company'     => $job->company,
				),
				true
			)
		);

		return 'سایر';

	}

}