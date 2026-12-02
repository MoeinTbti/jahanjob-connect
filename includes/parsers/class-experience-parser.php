<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Experience Parser
 *
 * Detects required work experience
 * from German job descriptions.
 *
 * @package JahanJobConnect
 */

class JJC_Experience_Parser {

	/**
	 * Parse Experience
	 *
	 * @param string $text
	 * @return string
	 */
	public static function parse( string $text ): string {

		if ( empty( $text ) ) {
			return '';
		}

		/*
		 * ----------------------------------------
		 * Normalize
		 * ----------------------------------------
		 */

		$text = wp_strip_all_tags( $text );
		
		/*
        * ----------------------------------------
        * Ignore Technical Experience Phrases
        * ----------------------------------------
        */

        $ignore_patterns = array(

            'Erfahrung mit',
            'Erfahrung in',
            'Kenntnisse in',
            'Kenntnisse mit',
            'Umgang mit',
            'gute Kenntnisse',

        );

        $ignore_general_experience = false;

        foreach ( $ignore_patterns as $ignore ) {

            if ( stripos( $text, $ignore ) !== false ) {

                $ignore_general_experience = true;
                break;

            }

        }

		/*
		 * ----------------------------------------
		 * Numeric Years Detection
		 * ----------------------------------------
		 */

		if (

			preg_match(

				'/(?:mindestens|mind\\.?|at\\s+least)?\\s*(\\d{1,2})\\s*(?:\\+)?\\s*(?:jahre|jahr|year|years)/iu',

				$text,

				$matches

			)

		) {

			$years = (int) $matches[1];

			JJC_Logger::write(
				'Experience Years Detected: ' . $years
			);

			return self::map_years( $years );

		}

		/*
		 * ----------------------------------------
		 * Phrase Detection
		 * ----------------------------------------
		 */

		$phrase_rules = array(

            // German

            'langjährige Berufserfahrung'      => 'بالای ۱۵ سال',
            'mehrjährige Berufserfahrung'      => '۸ تا ۱۵ سال',
            'mehrjährige Erfahrung'            => '۸ تا ۱۵ سال',
            'umfangreiche Erfahrung'           => '۸ تا ۱۵ سال',

            'einschlägige Berufserfahrung'     => '۳ تا ۸ سال',
            'fundierte Berufserfahrung'        => '۳ تا ۸ سال',
            'fundierte Erfahrung'              => '۳ تا ۸ سال',
            'relevante Berufserfahrung'        => '۳ تا ۸ سال',
            'relevante Erfahrung'              => '۳ تا ۸ سال',

            'Berufspraxis'                     => '۳ تا ۸ سال',
            'Praxiserfahrung'                  => '۳ تا ۸ سال',

            'erste praktische Erfahrung'       => '۱ تا ۳ سال',
            'erste Berufserfahrung'            => '۱ تا ۳ سال',
            'praktische Erfahrung'             => '۱ تا ۳ سال',
            'praktische Kenntnisse'            => '۱ تا ۳ سال',

            // English

            'several years of experience'      => '۳ تا ۸ سال',
            'multiple years of experience'     => '۳ تا ۸ سال',
            'professional experience'          => '۳ تا ۸ سال',
            'working experience'               => '۳ تا ۸ سال',
            'hands-on experience'              => '۳ تا ۸ سال',
            'relevant experience'              => '۳ تا ۸ سال',

            'extensive experience'             => '۸ تا ۱۵ سال',

        );

		foreach ( $phrase_rules as $phrase => $result ) {

			if ( stripos( $text, $phrase ) !== false ) {

				JJC_Logger::write(
					'Experience Phrase: ' . $phrase
				);

				return $result;

			}

		}

		/*
		 * ----------------------------------------
		 * Regex Detection
		 * ----------------------------------------
		 */

		$regex_rules = array(

			'/([1-2])\s*(?:-|bis|to)\s*3\s*Jahr/i'
				=> '۱ تا ۳ سال',

			'/3\s*(?:-|bis|to)\s*5\s*Jahr/i'
				=> '۳ تا ۸ سال',

			'/3\s*(?:-|bis|to)\s*8\s*Jahr/i'
				=> '۳ تا ۸ سال',

			'/5\s*(?:-|bis|to)\s*8\s*Jahr/i'
				=> '۸ تا ۱۵ سال',

			'/8\s*(?:-|bis|to)\s*10\s*Jahr/i'
				=> '۸ تا ۱۵ سال',

			'/8\s*(?:-|bis|to)\s*15\s*Jahr/i'
				=> '۸ تا ۱۵ سال',

			'/mindestens\s*3\s*Jahr/i'
				=> '۳ تا ۸ سال',

			'/mindestens\s*5\s*Jahr/i'
				=> '۸ تا ۱۵ سال',

			'/mindestens\s*8\s*Jahr/i'
				=> 'بالای ۱۵ سال',

			'/mehr\s+als\s+10\s*Jahr/i'
				=> 'بالای ۱۵ سال',

			'/10\+\s*Jahr/i'
				=> 'بالای ۱۵ سال',

			'/über\s*10\s*Jahr/i'
				=> 'بالای ۱۵ سال',

		);

		foreach ( $regex_rules as $regex => $result ) {

			if ( preg_match( $regex, $text ) ) {

				JJC_Logger::write(
					'Experience Regex Matched: ' . $regex
				);

				return $result;

			}

		}

		/*
		 * ----------------------------------------
		 * بیش از ۱۵ سال
		 * ----------------------------------------
		 */

		$patterns = array(

			'Senior',

			'Lead',

			'Principal',

			'Architect',
			
			'Manager',
			
            'Head of',
            
            'Team Lead',
            
            'Tech Lead',
            
            'Principal Engineer',
            
            'Staff Engineer',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				return 'بالای ۱۵ سال';

			}

		}

		/*
		 * ----------------------------------------
		 * ۱ تا ۳ سال
		 * ----------------------------------------
		 */

		$patterns = array(

			'Junior',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				return '۱ تا ۳ سال';

			}

		}

		/*
		 * ----------------------------------------
		 * ۸ تا ۱۵ سال
		 * ----------------------------------------
		 */

		$patterns = array(

			'Expert',
			
            'Specialist',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				return '۸ تا ۱۵ سال';

			}

		}
		
		/*
		 * ----------------------------------------
		 * بعد از فارغ التحصیلی
		 * ----------------------------------------
		 */

		$patterns = array(

			'Berufsanfänger',

			'Berufseinsteiger',

			'Absolvent',

			'gleich nach dem Studium',

		);

		foreach ( $patterns as $pattern ) {

			if ( stripos( $text, $pattern ) !== false ) {

				return 'بعد از فارغ التحصیلی';

			}

		}

		/*
		 * ----------------------------------------
		 * ۳ تا ۸ سال
		 * ----------------------------------------
		 */

		$patterns = array(

			'Berufserfahrung',

			'Erfahrung',

			'Kenntnisse',
			
			'Experienced',
			
            'Professional',
            
            'Berufspraxis',
            
            'Praxiserfahrung',

		);

		foreach ( $patterns as $pattern ) {

            if (

                stripos( $text, $pattern ) !== false &&
                ! $ignore_general_experience

            ) {

                return '۳ تا ۸ سال';

            }
            
        }

		return '';

	}

	/**
	 * Convert Numeric Years
	 *
	 * @param int $years
	 * @return string
	 */
	private static function map_years( int $years ): string {

		if ( $years <= 2 ) {

			return '۱ تا ۳ سال';

		}

		if ( $years <= 7 ) {

			return '۳ تا ۸ سال';

		}

		if ( $years <= 9 ) {

			return '۸ تا ۱۵ سال';

		}

		return 'بالای ۱۵ سال';

	}

}