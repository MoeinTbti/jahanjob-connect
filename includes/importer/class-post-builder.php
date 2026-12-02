<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Post_Builder {

	/**
	 * تعداد کلمات عنوان که در slug می‌آید.
	 */
	const SLUG_WORDS = 3;

	public function build( JJC_Job $job ) {

		return array(

			'post_type'   => 'job_listing',

			'post_status' => 'draft',

			'post_title'  => $job->title,

			'post_content'=> $job->description,

			'post_name'   => $this->build_slug( $job->title ),

		);

	}

	/**
	 * ساخت slug: چند کلمه‌ی اول عنوان + تاریخ fetch.
	 *
	 * @param string $title
	 * @return string
	 */
	public function build_slug( $title ) {

		$title = wp_strip_all_tags( (string) $title );

		// حذف نشانگرهای جنسیتی: (m/w/d)، (m/w/d/x)، (m/w/*)، (gn)، (all genders)
		$patterns = array(
			'/[\(\[]\s*[mwdfx*](?:\s*[\/|,:]\s*[mwdfx*])+\s*[\)\]]/iu',
			'/[\(\[]\s*(?:gn|all genders|alle geschlechter)\s*[\)\]]/iu',
			'/\b[mwdfx](?:\s*\/\s*[mwdfx]){1,3}\b/iu',
		);

		$title = preg_replace( $patterns, ' ', $title );

		$slug  = sanitize_title( $title );
		$words = array_filter( explode( '-', $slug ) );

		$stop = array(
			'und', 'oder', 'in', 'im', 'am', 'an', 'bei', 'fur', 'fuer',
			'mit', 'von', 'vom', 'zu', 'zur', 'zum', 'der', 'die', 'das',
			'den', 'dem', 'ein', 'eine', 'als', 'auf', 'bzw',
		);

		$words = array_values( array_diff( $words, $stop ) );
		$words = array_slice( $words, 0, self::SLUG_WORDS );

		$base = trim( substr( implode( '-', $words ), 0, 60 ), '-' );

		if ( '' === $base ) {
			$base = 'job';
		}

		return $base . '-' . current_time( 'Ymd' );

	}

}