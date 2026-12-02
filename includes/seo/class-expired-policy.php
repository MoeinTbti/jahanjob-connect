<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Expired Jobs Policy (مرحله ۲)
 *
 * ۳۰ روز بعد از تاریخ Expired شدن (_job_expiry_date):
 *   - کلیک ≥ ۱۰ (از Publish تا Expired)  ←  ریدایرکت ۳۰۱ به /jobs-list/
 *   - کلیک کمتر                            ←  noindex, nofollow
 *
 * تا آن روز، آگهی Expired همان‌طور که هست (ایندکس‌پذیر، با UI آگهی Expired) می‌ماند.
 *
 * متاهای ذخیره‌شده روی آگهی:
 *   _jjc_seo_state       redirect | noindex
 *   _jjc_gsc_clicks      تعداد کلیک محاسبه‌شده
 *   _jjc_seo_decided_at  تاریخ تصمیم (Y-m-d)
 *
 * ثابت‌های اختیاری در wp-config.php (برای تست):
 *   define( 'JJC_EXPIRED_DELAY_DAYS', 0 );       // به‌جای ۳۰
 *   define( 'JJC_GSC_TEST_CLICKS', 15 );          // کلیک ساختگی برای همه
 *   define( 'JJC_EXPIRED_POLICY_DEBUG', true );   // اجرای دستی از پنل مدیریت
 *
 * @package JahanJobConnect
 */

class JJC_Expired_Policy {

	const HOOK       = 'jjc_expired_policy_daily';
	const MIN_CLICKS = 10;
	const BATCH      = 50;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( self::HOOK, array( __CLASS__, 'process' ) );
		add_action( 'template_redirect', array( __CLASS__, 'apply_state' ), 1 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'filter_robots' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'on_transition' ), 10, 3 );

		if ( defined( 'JJC_EXPIRED_POLICY_DEBUG' ) && JJC_EXPIRED_POLICY_DEBUG ) {
			add_action( 'admin_init', array( __CLASS__, 'maybe_run_manually' ) );
		}

	}

	/**
	 * تعداد روز تأخیر بعد از Expired شدن.
	 *
	 * @return int
	 */
	public static function delay_days() {

		return defined( 'JJC_EXPIRED_DELAY_DAYS' ) ? max( 0, (int) JJC_EXPIRED_DELAY_DAYS ) : 30;

	}

	/**
	 * زمان‌بندی کران روزانه.
	 *
	 * @return void
	 */
	public static function schedule() {

		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 600, 'daily', self::HOOK );
		}

	}

	/**
	 * =======================================
	 * Decision engine
	 * =======================================
	 */

	/**
	 * تاریخ میلادی (Y-m-d) به وقت سایت، N روز قبل.
	 *
	 * عمداً از wp_date() استفاده نمی‌شود: افزونه‌های تقویم شمسی خروجی آن را
	 * به تاریخ شمسی تبدیل می‌کنند، در حالی که متاها و Search Console میلادی هستند.
	 *
	 * @param int $days
	 * @return string
	 */
	private static function date_ago( $days ) {

		$date = new DateTime( 'now', wp_timezone() );

		if ( $days > 0 ) {
			$date->modify( '-' . (int) $days . ' days' );
		}

		return $date->format( 'Y-m-d' );

	}

	/**
	 * بررسی آگهی‌های Expired که ۳۰ روز از انقضایشان گذشته و هنوز تصمیمی ندارند.
	 *
	 * @return void
	 */
	public static function process() {

		if ( ! defined( 'JJC_GSC_TEST_CLICKS' ) && ! JJC_GSC_Client::is_configured() ) {
			JJC_Logger::write( 'Expired policy: GSC is not configured. Skipped.' );
			return;
		}

		$cutoff = self::date_ago( self::delay_days() );

		$ids = get_posts(
			array(
				'post_type'      => 'job_listing',
				'post_status'    => 'expired',
				'posts_per_page' => self::BATCH,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => '_jjc_external_id',
						'compare' => 'EXISTS',
					),
					array(
						'key'     => '_jjc_seo_state',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_job_expiry_date',
						'value'   => $cutoff,
						'compare' => '<=',
						'type'    => 'DATE',
					),
				),
			)
		);

		JJC_Logger::write( 'Expired policy: ' . count( $ids ) . ' job(s) to evaluate (cutoff ' . $cutoff . ').' );

		foreach ( $ids as $post_id ) {

			$clicks = self::get_job_clicks( $post_id );

			if ( is_wp_error( $clicks ) ) {

				// خطای API: تصمیم گرفته نمی‌شود و روز بعد دوباره امتحان می‌شود.
				JJC_Logger::write( 'Expired policy: stopped. ' . $clicks->get_error_message() );
				return;

			}

			$state = ( $clicks >= self::MIN_CLICKS ) ? 'redirect' : 'noindex';

			update_post_meta( $post_id, '_jjc_gsc_clicks', $clicks );
			update_post_meta( $post_id, '_jjc_seo_state', $state );
			update_post_meta( $post_id, '_jjc_seo_decided_at', self::date_ago( 0 ) );

			// کش صفحه پاک شود تا وضعیت جدید فوراً اعمال شود.
			self::purge_cache( $post_id );

			JJC_Logger::write( 'Expired policy: Post ' . $post_id . ' => ' . $state . ' (clicks: ' . $clicks . ')' );

		}

	}

	/**
	 * پاک کردن کش صفحه‌ی آگهی (LiteSpeed).
	 *
	 * فقط purge_post کافی نیست: LiteSpeed برای پست‌هایی با وضعیت غیرمعمول
	 * (مثل expired) آن را نادیده می‌گیرد. پس آدرس صفحه هم مستقیم پاک می‌شود.
	 *
	 * @param int $post_id
	 * @return void
	 */
	private static function purge_cache( $post_id ) {

		do_action( 'litespeed_purge_url', get_permalink( $post_id ) );
		do_action( 'litespeed_purge_post', $post_id );

	}

	/**
	 * تعداد کلیک آگهی از روز Publish تا روز Expired.
	 *
	 * @param int $post_id
	 * @return int|WP_Error
	 */
	private static function get_job_clicks( $post_id ) {

		if ( defined( 'JJC_GSC_TEST_CLICKS' ) ) {
			return (int) JJC_GSC_TEST_CLICKS;
		}

		$post = get_post( $post_id );

		if ( ! $post ) {
			return new WP_Error( 'jjc_policy_post', 'Post not found: ' . $post_id );
		}

		$end   = (string) get_post_meta( $post_id, '_job_expiry_date', true );
		$start = substr( $post->post_date, 0, 10 );

		if ( strtotime( $start ) > strtotime( $end ) ) {
			$start = $end;
		}

		// داده‌ی Search Console حدود ۱۶ ماه نگه داشته می‌شود.
		$oldest = self::date_ago( 480 );

		if ( $start < $oldest ) {
			$start = $oldest;
		}

		if ( $end < $start ) {
			$end = $start;
		}

		$url = apply_filters( 'jjc_gsc_page_url', get_permalink( $post_id ), $post_id );

		return JJC_GSC_Client::get_clicks( $url, $start, $end );

	}

	/**
	 * =======================================
	 * Frontend: redirect / noindex
	 * =======================================
	 */

	/**
	 * وضعیت سئوی آگهی Expired (فقط وقتی هنوز Expired است).
	 *
	 * @param int $post_id
	 * @return string
	 */
	private static function get_state( $post_id ) {

		if ( 'expired' !== get_post_status( $post_id ) ) {
			return '';
		}

		return (string) get_post_meta( $post_id, '_jjc_seo_state', true );

	}

	/**
	 * اعمال ریدایرکت ۳۰۱ یا هدر noindex.
	 *
	 * @return void
	 */
	public static function apply_state() {

		if ( ! is_singular( 'job_listing' ) ) {
			return;
		}

		$post_id = get_queried_object_id();
		$state   = self::get_state( $post_id );

		if ( 'redirect' === $state ) {

			// مدیرها و ویرایشگران می‌توانند آگهی را ببینند.
			if ( current_user_can( 'edit_post', $post_id ) ) {
				return;
			}

			wp_redirect( apply_filters( 'jjc_expired_redirect_url', home_url( '/jobs-list/' ), $post_id ), 301 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;

		}

		if ( 'noindex' === $state ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}

	}

	/**
	 * noindex, nofollow در meta robots (Rank Math).
	 *
	 * @param array $robots
	 * @return array
	 */
	public static function filter_robots( $robots ) {

		if ( is_singular( 'job_listing' ) && 'noindex' === self::get_state( get_queried_object_id() ) ) {

			$robots['index']  = 'noindex';
			$robots['follow'] = 'nofollow';

		}

		return $robots;

	}

	/**
	 * اگر آگهی دوباره از Expired خارج شد، تصمیم قبلی پاک شود.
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

		if ( 'expired' === $old_status && 'expired' !== $new_status ) {

			delete_post_meta( $post->ID, '_jjc_seo_state' );
			delete_post_meta( $post->ID, '_jjc_gsc_clicks' );
			delete_post_meta( $post->ID, '_jjc_seo_decided_at' );

		}

	}

	/**
	 * =======================================
	 * Debug (فقط وقتی JJC_EXPIRED_POLICY_DEBUG فعال است)
	 * =======================================
	 *
	 * آدرس: /wp-admin/?jjc_run_policy=1   (فقط مدیر)
	 */
	public static function maybe_run_manually() {

		if ( ! isset( $_GET['jjc_run_policy'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		// تست اتصال: کلیک صفحه‌ی اصلی پراپرتی در ~۳۰ روز اخیر.
		if ( ! defined( 'JJC_GSC_TEST_CLICKS' ) ) {

			$test = JJC_GSC_Client::get_clicks(
				JJC_GSC_Client::site_url(),
				self::date_ago( 35 ),
				self::date_ago( 5 )
			);

			if ( is_wp_error( $test ) ) {
				JJC_Logger::write( 'GSC connection test FAILED: ' . $test->get_error_message() );
			} else {
				JJC_Logger::write( 'GSC connection test OK. Homepage clicks (last ~30 days): ' . $test );
			}

			$permission = JJC_GSC_Client::get_permission_level();

			if ( is_wp_error( $permission ) ) {
				JJC_Logger::write( 'GSC permission check FAILED: ' . $permission->get_error_message() );
			} else {
				JJC_Logger::write( 'GSC permission level: ' . $permission );
			}

		}

		self::process();

		wp_die( 'JJC expired policy executed. See debug.log for [JJC] lines.' );

	}

}

JJC_Expired_Policy::init();
