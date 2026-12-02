<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gender Parser
 *
 * Detect gender requirement
 * from Job Title first,
 * then Description.
 *
 * @package JahanJobConnect
 */

class JJC_Gender_Parser {

	/**
	 * Parse Gender
	 *
	 * @param string $title
	 * @param string $description
	 * @return string
	 */
	public static function parse(
		string $title = '',
		string $description = ''
	): string {

		/*
		 * ----------------------------------------
		 * Title First
		 * ----------------------------------------
		 */

		if ( ! empty( $title ) ) {

			$result = self::detect(
				wp_strip_all_tags( $title ),
				'Title'
			);

			if ( ! empty( $result ) ) {

				return $result;

			}

		}

		/*
		 * ----------------------------------------
		 * Description Second
		 * ----------------------------------------
		 */

		if ( ! empty( $description ) ) {

			$result = self::detect(
				wp_strip_all_tags( $description ),
				'Description'
			);

			if ( ! empty( $result ) ) {

				return $result;

			}

		}

		return '';

	}

	/**
	 * Detect Gender
	 *
	 * @param string $text
	 * @param string $source
	 * @return string
	 */
	private static function detect(
		string $text,
		string $source
	): string {

		$patterns = array(

			'm/w/d',
			'm/w/x',
			'w/m/d',
			'd/m/w',
			'm/f/d',
			'f/m/d',
			'female/male/diverse',
			'all genders',
			'gender neutral',
			'geschlecht',
			'divers',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				JJC_Logger::write(
					'Gender Keyword (' . $source . '): ' . $pattern
				);

				return 'هردو';

			}

		}

		return '';

	}

}