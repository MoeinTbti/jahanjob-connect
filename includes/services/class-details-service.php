<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Details Service
 *
 * Retrieves additional information
 * for a Job from Provider.
 *
 * @package JahanJobConnect
 */

class JJC_Details_Service {

	/**
	 * Provider
	 *
	 * @var JJC_Bundesagentur
	 */
	protected $provider;

	/**
	 * Constructor
	 */
	public function __construct( JJC_Bundesagentur $provider ) {

		$this->provider = $provider;

	}

	/**
	 * Enrich Job DTO
	 *
	 * @param JJC_Job $job
	 * @return JJC_Job
	 */
	public function enrich( JJC_Job $job ): JJC_Job {

		$details = $this->provider->fetch_job_details(
			$job->external_id
		);

		/**
		 * Salary Discovery (Debug)
		 */
		JJC_Logger::write(
			'===== SALARY FIELDS ====='
		);

		foreach ( $details as $key => $value ) {

			if (

				stripos( $key, 'verg' ) !== false ||

				stripos( $key, 'salary' ) !== false ||

				stripos( $key, 'gehalt' ) !== false ||

				stripos( $key, 'lohn' ) !== false ||

				stripos( $key, 'entgelt' ) !== false ||

				stripos( $key, 'bezahl' ) !== false

			) {

				JJC_Logger::write(
					$key . ' => ' .
					print_r( $value, true )
				);

			}

		}
		
		/**
        * ----------------------------------------
        * Education Discovery (Temporary Debug)
        * ----------------------------------------
        */

        JJC_Logger::write(
	        '===== EDUCATION FIELDS ====='
        );

        foreach ( $details as $key => $value ) {

	        if (

		        stripos( $key, 'bildung' ) !== false ||

		        stripos( $key, 'abschluss' ) !== false ||

		        stripos( $key, 'qualifikation' ) !== false ||

		        stripos( $key, 'studium' ) !== false ||
        
		        stripos( $key, 'schule' ) !== false ||

		        stripos( $key, 'ausbildung' ) !== false ||

		        stripos( $key, 'education' ) !== false ||

		        stripos( $key, 'degree' ) !== false

	        ) {

		        JJC_Logger::write(
			        $key . ' => ' .
			        print_r(
				        $value,
				        true
			        )
		        );

	        }

        }

		/**
		 * Description
		 */
		if ( ! empty( $details['stellenangebotsBeschreibung'] ) ) {

			$job->description_original =
                $details['stellenangebotsBeschreibung'];

            $job->description =
                $job->description_original;

		}
		
		/**
		 * qualification
		 */
		
		$job->qualification =
	        JJC_Education_Parser::parse(
	   	        $job->description
	        );

        if ( ! empty( $job->qualification ) ) {

	        JJC_Logger::write(
		        'Qualification: ' .
		        $job->qualification
	        );

        }
        
       /**
        * Experience
        */

        $job->experience =
	        JJC_Experience_Parser::parse(
		        $job->description
	        );

        if ( ! empty( $job->experience ) ) {

	        JJC_Logger::write(
		        'Experience: ' .
		        $job->experience
	        );

        }
        
        /**
        * Career Level
        */
        
        $job->career_level =
	        JJC_Career_Level_Parser::parse(
		        $job->description
	        );

        if ( ! empty( $job->career_level ) ) {

	        JJC_Logger::write(
		        'Career Level: ' .
		        $job->career_level
	        );

        }
        
        /**
        * Gender
        */
        
        $job->gender = JJC_Gender_Parser::parse(
	        $job->title,

            $job->description
        );

        if ( ! empty( $job->gender ) ) {

	        JJC_Logger::write(
		        'Gender: ' . $job->gender
	        );

        }

		/**
		 * Employment Type
		 */
		if ( ! empty( $details['arbeitszeitVollzeit'] ) ) {

			$job->employment_type = 'Full Time';

		} elseif (

			! empty( $details['arbeitszeitTeilzeitVormittag'] ) ||
			! empty( $details['arbeitszeitTeilzeitNachmittag'] ) ||
			! empty( $details['arbeitszeitTeilzeitAbend'] ) ||
			! empty( $details['arbeitszeitTeilzeitFlexibel'] )

		) {

			$job->employment_type = 'Part Time';

		} elseif (

			! empty( $details['arbeitszeitSchichtNachtWochenende'] )

		) {

			$job->employment_type = 'Shift';

		}

		if ( ! empty( $job->employment_type ) ) {

			JJC_Logger::write(
				'Employment Type: ' .
				$job->employment_type
			);

		}

		/**
		 * Contract Type
		 */
		if ( ! empty( $details['vertragsdauer'] ) ) {

			switch ( $details['vertragsdauer'] ) {

				case 'UNBEFRISTET':
					$job->contract_type = 'Permanent';
					break;

				case 'BEFRISTET':
					$job->contract_type = 'Contract';
					break;

				default:
					$job->contract_type = '';
					break;

			}

			if ( ! empty( $job->contract_type ) ) {

				JJC_Logger::write(
					'Contract Type: ' .
					$job->contract_type
				);

			}

		}

		/**
		 * ----------------------------------------
		 * Home Office Mapping
		 * ----------------------------------------
		 */

		$job->job_types = array();

		if ( ! empty( $job->employment_type ) ) {

			$job->job_types[] = $job->employment_type;

		}

		if ( ! empty( $details['homeofficemoeglich'] ) ) {

			if (

				! empty( $details['homeofficetyp'] ) &&
				$details['homeofficetyp'] === 'NACH_VEREINBARUNG'

			) {

				$job->remote_type = 'Hybrid';

			} else {

				$job->remote_type = 'Remote';

			}

		} else {

			$job->remote_type = 'On Site';

		}

		$job->job_types[] = $job->remote_type;

		JJC_Logger::write(
			'Job Types: ' .
			print_r( $job->job_types, true )
		);

		/**
		 * Debug
		 */
		if ( ! empty( $job->description ) ) {

			JJC_Logger::write(
				'Description Length: ' .
				mb_strlen( $job->description )
			);

		}
		
		/**
        * ----------------------------------------
        * Education Parser Discovery
        * ----------------------------------------
        */

        if ( ! empty( $job->description ) ) {

	        $education_keywords = array(

		        'Bachelor',
		        'Master',
		        'Studium',
		        'Ausbildung',
		        'Berufsausbildung',
		        'Diplom',
		        'Promotion',
		        'Doktor',
		        'Techniker',
		        'Meister',
		        'Abitur',
		        'Universit채t',
		        'Hochschule',
		        'Fachhochschule'

	        );

	        foreach ( $education_keywords as $keyword ) {

		        if ( stripos( $job->description, $keyword ) !== false ) {

			        JJC_Logger::write(
				        'Education Keyword Found: ' . $keyword
			        );

		        }

	        }

        }

		return $job;

	}

}