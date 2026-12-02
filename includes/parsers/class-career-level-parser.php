<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Career Level Parser
 *
 * Detects career level from
 * German & English job descriptions.
 *
 * @package JahanJobConnect
 */

class JJC_Career_Level_Parser {

	/**
	 * Parse Career Level
	 *
	 * @param string $text
	 * @return string
	 */
	public static function parse( string $text ): string {

		if ( empty( $text ) ) {
			return '';
		}

		$text = wp_strip_all_tags( $text );

		/*
		 * ----------------------------------------
		 * Director
		 * ----------------------------------------
		 */

		$patterns = array(

			'Head of',
			'Director',
			'Vice President',
			'VP',
			'Chief',
			'CEO',
			'CIO',
			'CTO',
			'COO',
			'CFO',
			'Geschäftsführer',
			'Bereichsleiter',
			'Direktor',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				JJC_Logger::write(
					'Career Level Keyword: ' . $pattern
				);

				return 'Director';

			}

		}

		/*
		 * ----------------------------------------
		 * Manager
		 * ----------------------------------------
		 */

		$patterns = array(

			'Manager',
			'Team Lead',
			'Teamleiter',
			'Projektleiter',
			'Project Manager',
			'Delivery Manager',
			'Engineering Manager',
			'Abteilungsleiter',
			'Gruppenleiter',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				JJC_Logger::write(
					'Career Level Keyword: ' . $pattern
				);

				return 'Manager';

			}

		}

		/*
		 * ----------------------------------------
		 * Senior
		 * ----------------------------------------
		 */

		$patterns = array(

			'Senior',
			'Principal',
			'Lead Developer',
			'Lead Engineer',
			'Staff Engineer',
			'Expert',
			'Senior Consultant',
			'Leitender',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				JJC_Logger::write(
					'Career Level Keyword: ' . $pattern
				);

				return 'Senior';

			}

		}

		/*
		 * ----------------------------------------
		 * Mid-Level
		 * ----------------------------------------
		 */

		$patterns = array(

			'Professional',
			'Experienced',
			'Specialist',
			'Fachkraft',
			'Spezialist',
			'Berufserfahrung',
			'Berufspraxis',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				JJC_Logger::write(
					'Career Level Keyword: ' . $pattern
				);

				return 'Mid-Level';

			}

		}

		/*
		 * ----------------------------------------
		 * Junior
		 * ----------------------------------------
		 */

		$patterns = array(

			'Junior',
			'Graduate',
			'Entry Level',
			'Entry-Level',
			'Trainee',
			'Intern',
			'Internship',
			'Absolvent',
			'Berufsanfänger',
			'Berufseinsteiger',
			'Praktikum',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				JJC_Logger::write(
					'Career Level Keyword: ' . $pattern
				);

				return 'Junior';

			}

		}

		return '';

	}

}