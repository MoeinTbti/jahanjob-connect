<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Taxonomy Service
 *
 * Assigns WP Job Board Pro taxonomies
 * to imported jobs.
 *
 * Category terms must already exist in WordPress.
 * Location and Tag terms may be created automatically.
 *
 * @package JahanJobConnect
 */

class JJC_Taxonomy_Service {

	/**
	 * Assign all taxonomies.
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	public function assign( $post_id, JJC_Job $job ) {

		$this->assign_category( $post_id, $job );

		$this->assign_location( $post_id, $job );

		$this->assign_type( $post_id, $job );

		$this->assign_tags( $post_id, $job );

	}

	/**
	 * Assign Category.
	 *
	 * Category terms must already exist.
	 *
	 * Supported categories:
	 *
	 * 1. فناوری اطلاعات
	 * 2. برق و الکترونیک
	 * 3. مکانیک
	 * 4. عمران و تاسیسات
	 * 5. پرستاری
	 * 6. پیراپزشکی
	 * 7. سایر
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	private function assign_category( $post_id, JJC_Job $job ) {

		if ( empty( $job->category ) ) {

			JJC_Logger::write(
				'Category Assignment Skipped: Empty Category'
			);

			return;
		}

		$term = get_term_by(
			'name',
			$job->category,
			'job_listing_category'
		);

		/*
		 * Category term must already exist.
		 *
		 * We intentionally do NOT allow WordPress
		 * to create a new category automatically.
		 */
		if ( ! $term || is_wp_error( $term ) ) {

			JJC_Logger::write(
				'Category Term Not Found: ' .
				$job->category
			);

			JJC_Logger::write(
				sprintf(
					'Category Assignment Failed: [%s] => %s',
					$job->occupation,
					$job->category
				)
			);

			return;
		}

		/*
		 * Replace existing category assignment.
		 *
		 * Each imported job must have exactly
		 * one internal category.
		 */
		$result = wp_set_object_terms(
			$post_id,
			array( $term->term_id ),
			'job_listing_category',
			false
		);

		if ( is_wp_error( $result ) ) {

			JJC_Logger::write(
				'Category Assignment Error: ' .
				$result->get_error_message()
			);

			return;
		}

		JJC_Logger::write(
			sprintf(
				'Category Assigned: [%s] => %s | Term ID: %d',
				$job->occupation,
				$term->name,
				$term->term_id
			)
		);

	}

	/**
	 * Assign Location.
	 *
	 * Location terms may be created automatically
	 * because new cities can appear in the provider API.
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	private function assign_location( $post_id, JJC_Job $job ) {

		if ( empty( $job->city ) ) {
			return;
		}

		$this->assign_term(
			$post_id,
			'job_listing_location',
			$job->city
		);

	}

	/**
	 * Assign Job Types.
	 *
	 * Provider / DTO values are mapped
	 * to existing Persian Job Type terms.
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	private function assign_type( $post_id, JJC_Job $job ) {

		if (
			empty( $job->job_types ) ||
			! is_array( $job->job_types )
		) {
			return;
		}

		$mapped_slugs = array();

		foreach ( $job->job_types as $type ) {

			$slug = $this->map_job_type( $type );

			if ( ! empty( $slug ) ) {

				$mapped_slugs[] = $slug;

				JJC_Logger::write(
					sprintf(
						'Job Type Mapped: %s => %s',
						$type,
						$slug
					)
				);

			} else {

				JJC_Logger::write(
					sprintf(
						'Job Type Mapping Not Found: %s',
						$type
					)
				);

			}

		}

		$mapped_slugs = array_unique(
			array_filter( $mapped_slugs )
		);

		if ( empty( $mapped_slugs ) ) {
			return;
		}

		/*
		 * Assign existing taxonomy terms by slug.
		 */
		$result = wp_set_object_terms(
			$post_id,
			$mapped_slugs,
			'job_listing_type'
		);

		if ( is_wp_error( $result ) ) {

			JJC_Logger::write(
				'Job Type Assignment Error: ' .
				$result->get_error_message()
			);

			return;
		}

		/*
		 * Verify what was actually stored.
		 */
		$assigned = wp_get_object_terms(
			$post_id,
			'job_listing_type',
			array(
				'fields' => 'all',
			)
		);

		if ( ! is_wp_error( $assigned ) ) {

			$assigned_log = array();

			foreach ( $assigned as $term ) {

				$assigned_log[] = array(
					'id'   => $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);

			}

			JJC_Logger::write(
				'DATABASE JOB TYPES: ' .
				print_r(
					$assigned_log,
					true
				)
			);

		}

		JJC_Logger::write(
			'Assigned Job Type Slugs: ' .
			print_r(
				$mapped_slugs,
				true
			)
		);

	}

	/**
	 * Map provider Job Type to existing taxonomy slug.
	 *
	 * These slugs must already exist in WordPress.
	 *
	 * @param string $type
	 * @return string
	 */
	private function map_job_type( $type ) {

		$type = trim(
			mb_strtolower(
				(string) $type,
				'UTF-8'
			)
		);

		/*
		 * Normalize separators and whitespace.
		 */
		$type = str_replace(
			array(
				'_',
				'–',
				'—',
			),
			array(
				'-',
				'-',
				'-',
			),
			$type
		);

		$type = preg_replace(
			'/\s+/',
			' ',
			$type
		);

		$type = trim( $type );

		/*
		 * Existing Persian Job Type slugs.
		 */
		$map = array(

			/*
			 * Full Time
			 */
			'full time'   => 'full-time',
			'full-time'   => 'full-time',
			'fulltime'    => 'full-time',

			/*
			 * Part Time
			 */
			'part time'   => 'part-time',
			'part-time'   => 'part-time',
			'parttime'    => 'part-time',

			/*
			 * Hybrid
			 */
			'hybrid'      => 'hybrid',

			/*
			 * Remote
			 */
			'remote'      => 'remote',

			/*
			 * On Site
			 */
			'on site'     => 'on-site',
			'on-site'     => 'on-site',
			'onsite'      => 'on-site',

			/*
			 * Shift
			 */
			'shift'       => 'shift',

			/*
			 * Freelance
			 */
			'freelance'   => 'freelance',

			/*
			 * Home Office
			 */
			'home office' => 'home-office',
			'home-office' => 'home-office',
			'homeoffice'  => 'home-office',

			/*
			 * Internship
			 */
			'internship'  => 'internship',

			/*
			 * Temporary
			 */
			'temporary'   => 'temporary',

		);

		return $map[ $type ] ?? '';

	}

	/**
	 * Assign Tags.
	 *
	 * Occupation is used as the Job Listing Tag.
	 *
	 * @param int     $post_id
	 * @param JJC_Job $job
	 */
	private function assign_tags( $post_id, JJC_Job $job ) {

		if ( empty( $job->occupation ) ) {
			return;
		}

		$this->assign_term(
			$post_id,
			'job_listing_tag',
			$job->occupation
		);

	}

	/**
	 * Generic Taxonomy Assignment.
	 *
	 * Used for Location and Tag taxonomies.
	 *
	 * @param int    $post_id
	 * @param string $taxonomy
	 * @param string $term
	 */
	private function assign_term(
		$post_id,
		$taxonomy,
		$term
	) {

		if ( empty( $term ) ) {
			return;
		}

		$result = wp_set_object_terms(
			$post_id,
			array( $term ),
			$taxonomy
		);

		if ( is_wp_error( $result ) ) {

			JJC_Logger::write(
				sprintf(
					'Taxonomy Assignment Error [%s]: %s',
					$taxonomy,
					$result->get_error_message()
				)
			);

			return;
		}

		JJC_Logger::write(
			sprintf(
				'Assigned [%s] => %s',
				$taxonomy,
				$term
			)
		);

	}

}