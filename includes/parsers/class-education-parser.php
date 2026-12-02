<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Education Parser
 *
 * Parses education level
 * from German Job Description.
 *
 * @package JahanJobConnect
 */

class JJC_Education_Parser {

	/**
	 * Parse Qualification
	 *
	 * @param string $text
	 * @return string
	 */
	public static function parse( $text ) {

		if ( empty( $text ) ) {
			return '';
		}

		$text = mb_strtolower( $text );

		/*
		 * Highest level first
		 */

		if (

			str_contains( $text, 'promotion' ) ||

			str_contains( $text, 'doktor' ) ||

			str_contains( $text, 'phd' )

		) {

			return 'دکترا';

		}

		if (

			str_contains( $text, 'master' )

		) {

			return 'مدرک کارشناسی ارشد';

		}

		if (

			str_contains( $text, 'bachelor' )

		) {

			return 'مدرک کارشناسی';

		}

		if (

			str_contains( $text, 'studium' ) ||

			str_contains( $text, 'hochschulstudium' ) ||

			str_contains( $text, 'universitätsstudium' ) ||

			str_contains( $text, 'universitaetsstudium' ) ||

			str_contains( $text, 'diplom' )

		) {

			return 'مدرک کارشناسی';

		}

		if (

			str_contains( $text, 'ausbildung' ) ||

			str_contains( $text, 'berufsausbildung' )

		) {

			return 'گواهی';

		}

		return '';

	}

}