<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Meta_Debug {

	/**
	 * Dump all available WP Job Board Pro fields.
	 */
	public static function dump() {

		if ( ! class_exists( 'WP_Job_Board_Pro_Custom_Fields' ) ) {
			return;
		}

		$fields = WP_Job_Board_Pro_Custom_Fields::get_custom_fields(
			array(),
			'all',
			0,
			WP_JOB_BOARD_PRO_JOB_LISTING_PREFIX
		);

		JJC_Logger::write(
			'===== JOB META FIELDS ====='
		);

		foreach ( $fields as $field ) {

			if ( empty( $field['id'] ) ) {
				continue;
			}

			JJC_Logger::write(
				$field['id'] . ' => ' . ( $field['name'] ?? '' )
			);

		}

	}

	/**
	 * Dump all meta values for one Job Listing.
	 *
	 * @param int $post_id
	 * @return void
	 */
	public static function dump_post_meta( $post_id ) {

		JJC_Logger::write(
			'===== POST META DUMP ====='
		);

		$meta = get_post_meta( $post_id );

		foreach ( $meta as $key => $value ) {

			JJC_Logger::write(
				$key . ' => ' . print_r(
					maybe_unserialize( $value[0] ),
					true
				)
			);

		}

	}
	
	public static function dump_taxonomies() {

    	JJC_Logger::write(
		    '===== JOB TAXONOMIES ====='
	    );

    	$taxonomies = get_object_taxonomies(
	    	'job_listing',
	    	'objects'
    	);

    	foreach ( $taxonomies as $taxonomy ) {

	    	JJC_Logger::write(
		    	$taxonomy->name . ' => ' . $taxonomy->label
	    	);

	    }

    }

}