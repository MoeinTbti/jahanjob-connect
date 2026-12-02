<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job Mapper
 *
 * Commit 5.9.2
 * Compatible with BA API v6
 */

class JJC_Job_Mapper {

	/**
	 * Map Provider Item
	 *
	 * @param array $item
	 * @return JJC_Job
	 */
	public function map( array $item ): JJC_Job {

		$job = new JJC_Job();

		$category_mapper = new JJC_Category_Mapper();

		/**
		 * -------------------------------------------------
		 * Basic
		 * -------------------------------------------------
		 */

		$job->provider = 'bundesagentur';

		$job->external_id = $item['referenznummer'] ?? '';

		$job->title = $item['stellenangebotsTitel'] ?? '';

		$job->occupation = $item['hauptberuf'] ?? '';

		$job->company = $item['firma'] ?? '';

		/**
		 * -------------------------------------------------
		 * Category
		 * -------------------------------------------------
		 */

		$job->category = $category_mapper->map( $job );

		/**
		 * -------------------------------------------------
		 * Location
		 * -------------------------------------------------
		 */

		if ( ! empty( $item['stellenlokationen'][0] ) ) {

			$location = $item['stellenlokationen'][0];

			$address = $location['adresse'] ?? array();

			$job->city        = $address['ort'] ?? '';

			$job->postal_code = $address['plz'] ?? '';

			$job->region      = $address['region'] ?? '';

			$job->country     = $address['land'] ?? '';

			$job->street =
				trim(
					($address['strasse'] ?? '') .
					' ' .
					($address['hausnummer'] ?? '')
				);

			$job->latitude  = $location['breite'] ?? 0;

			$job->longitude = $location['laenge'] ?? 0;

		}

		/**
		 * -------------------------------------------------
		 * Dates
		 * -------------------------------------------------
		 */

		$job->published_at =
			$item['datumErsteVeroeffentlichung']
			?? '';
			
		$job->updated_at =
	        $item['aenderungsdatum']
	        ?? '';	

		if ( ! empty( $item['ablaufdatum'] ) ) {

			$job->expiry_date = $item['ablaufdatum'];

			JJC_Logger::write(
				'Real Expiry Date: ' .
				$job->expiry_date
			);

		}
		elseif ( ! empty( $item['gueltigBis'] ) ) {

			$job->expiry_date = $item['gueltigBis'];

			JJC_Logger::write(
				'Real Expiry Date: ' .
				$job->expiry_date
			);

		}
		else {

			$job->expiry_date = '';

			JJC_Logger::write(
				'Expiry Date: Not Provided By Provider'
			);

		}

		/**
		 * -------------------------------------------------
		 * Apply URL
		 * -------------------------------------------------
		 */

		$job->apply_url =
			$item['externeURL']
			?? '';

		/**
		 * -------------------------------------------------
		 * Working Time
		 * -------------------------------------------------
		 */

		$job->employment_type =
			! empty( $item['arbeitszeitVollzeit'] )
				? 'full_time'
				: 'part_time';

		/**
		 * -------------------------------------------------
		 * Contract
		 * -------------------------------------------------
		 */

		$job->contract_type =
			$item['vertragsdauer']
			?? '';

		/**
		 * -------------------------------------------------
		 * Home Office
		 * -------------------------------------------------
		 */

		$job->remote =
			! empty( $item['homeofficemoeglich'] );

		/**
		 * -------------------------------------------------
		 * Salary Discovery
		 * -------------------------------------------------
		 */

		$salary_keys = array(
			'entgelt',
			'gehalt',
			'verdienst',
			'lohn',
			'brutto',
			'netto',
			'entgeltspanne',
			'arbeitsbedingungen',
		);

		foreach ( $salary_keys as $key ) {

			if ( array_key_exists( $key, $item ) ) {

				JJC_Logger::write(
					sprintf(
						'SALARY KEY FOUND: %s',
						$key
					)
				);

				JJC_Logger::write(
					print_r(
						$item[ $key ],
						true
					)
				);

			}

		}

		/**
		 * -------------------------------------------------
		 * Raw Keys
		 * -------------------------------------------------
		 */

		JJC_Logger::write(
			'===== RAW JOB KEYS ====='
		);

		JJC_Logger::write(
			print_r(
				array_keys( $item ),
				true
			)
		);

		/**
		 * -------------------------------------------------
		 * Raw Provider Data
		 * -------------------------------------------------
		 */

		$job->raw = $item;

		return $job;

	}
	
	/**
 * Merge Job Detail Into DTO
 *
 * @param JJC_Job $job
 * @param array   $detail
 * @return JJC_Job
 */
public function merge_details(
    JJC_Job $job,
    array $detail
): JJC_Job {

    /*
     * Original Description
     */
    if ( ! empty( $detail['stellenangebotsBeschreibung'] ) ) {

        $job->description_original =
            trim(
                $detail['stellenangebotsBeschreibung']
            );

    }

    /*
     * Contract Type
     */
    if ( ! empty( $detail['vertragsdauer'] ) ) {

        $job->contract_type =
            $detail['vertragsdauer'];

    }

    /*
     * Remote
     */
    if ( isset( $detail['homeofficemoeglich'] ) ) {

        $job->remote =
            (bool) $detail['homeofficemoeglich'];

    }

    /*
     * Remote Type
     */
    if ( ! empty( $detail['homeofficetyp'] ) ) {

        $job->remote_type =
            $detail['homeofficetyp'];

    }

    /*
     * Apply URL
     */
    if ( ! empty( $detail['externeURL'] ) ) {

        $job->apply_url =
            $detail['externeURL'];

    }

    /*
     * Start Date
     */
    if (
        ! empty(
            $detail['eintrittszeitraum']['von']
        )
    ) {

        $job->start_date =
            $detail['eintrittszeitraum']['von'];

    }

    /*
     * Full Description
     */
    if ( empty( $job->description ) ) {

        $job->description =
            $job->description_original;

    }

    return $job;

}

}