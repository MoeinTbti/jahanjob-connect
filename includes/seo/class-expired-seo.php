<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Expired Jobs SEO (مرحله ۱)
 *
 * ۱) حذف فوری آگهی‌های Expired از sitemap (Rank Math).
 * ۲) فعال بودن structured data (JobPosting) برای آگهی‌های Expired
 *    وارد شده توسط این پلاگین؛ مقدار validThrough همان تاریخ
 *    _job_expiry_date (روز Expired شدن) است و توسط خود افزونه
 *    wp-job-board-pro خوانده می‌شود.
 *
 * @package JahanJobConnect
 */

class JJC_Expired_SEO {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		add_filter(
			'wp_job_board_pro_output_job_listing_structured_data',
			array( __CLASS__, 'output_structured_data' ),
			10,
			2
		);

		add_filter(
			'rank_math/sitemap/entry',
			array( __CLASS__, 'sitemap_entry' ),
			10,
			3
		);

		add_action(
			'transition_post_status',
			array( __CLASS__, 'on_transition' ),
			10,
			3
		);

	}

	/**
	 * خروجی JobPosting برای آگهی Expired.
	 *
	 * فقط آگهی‌های وارد شده توسط JahanJob Connect که تاریخ انقضا دارند
	 * و Filled نشده‌اند.
	 *
	 * @param bool    $output
	 * @param WP_Post $post
	 * @return bool
	 */
	public static function output_structured_data( $output, $post ) {

		if ( $output || ! $post || 'job_listing' !== $post->post_type ) {
			return $output;
		}

		if ( 'expired' !== $post->post_status ) {
			return $output;
		}

		if ( ! get_post_meta( $post->ID, '_jjc_external_id', true ) ) {
			return $output;
		}

		// بدون تاریخ انقضا، validThrough ساخته نمی‌شود؛ پس خروجی نده.
		if ( ! get_post_meta( $post->ID, '_job_expiry_date', true ) ) {
			return $output;
		}

		if ( class_exists( 'WP_Job_Board_Pro_Job_Listing' ) ) {

			$filled = WP_Job_Board_Pro_Job_Listing::get_post_meta( $post->ID, 'filled', true );

			if ( $filled ) {
				return $output;
			}

		}

		return true;

	}

	/**
	 * حذف آگهی Expired از sitemap.
	 *
	 * @param array|false $url
	 * @param string      $type
	 * @param mixed       $object
	 * @return array|false
	 */
	public static function sitemap_entry( $url, $type, $object ) {

		if ( $object instanceof WP_Post && 'job_listing' === $object->post_type && 'expired' === $object->post_status ) {
			return false;
		}

		return $url;

	}

	/**
	 * هنگام Expired شدن آگهی: کش sitemap و کش صفحه پاک شود.
	 *
	 * @param string  $new_status
	 * @param string  $old_status
	 * @param WP_Post $post
	 * @return void
	 */
	public static function on_transition( $new_status, $old_status, $post ) {

		if ( ! $post || 'job_listing' !== $post->post_type ) {
			return;
		}

		if ( 'expired' !== $new_status || 'expired' === $old_status ) {
			return;
		}

		// کش sitemap در Rank Math.
		if ( is_callable( array( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) ) {

			try {
				\RankMath\Sitemap\Cache::invalidate_storage( 'job_listing' );
			} catch ( \Throwable $e ) {
				// نادیده گرفته می‌شود تا روند Expired شدن آگهی مختل نشود.
			}

		}

		// کش صفحه در LiteSpeed (اگر نصب باشد).
		do_action( 'litespeed_purge_url', get_permalink( $post->ID ) );
		do_action( 'litespeed_purge_post', $post->ID );

	}

}

JJC_Expired_SEO::init();
