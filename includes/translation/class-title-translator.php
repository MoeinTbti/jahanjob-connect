<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Title Translator
 *
 * ترجمه‌ی عنوان آگهی به فارسی و ساخت عنوان نمایشی با این قالب:
 *
 *   [عنوان دقیق شغلی] در شرکت [نام کارفرما] ([شهر])
 *
 * متاهای ذخیره‌شده روی آگهی:
 *   _jjc_title_original  عنوان آلمانی/انگلیسی اصلی
 *   _jjc_title_fa        فقط عنوان شغلی فارسی (بدون شرکت و شهر)
 *   _jjc_title_status    translated
 *
 * ثابت اختیاری در wp-config.php برای ترجمه‌ی دسته‌ای آگهی‌های قدیمی:
 *   define( 'JJC_TITLE_BACKFILL', true );   // موقت
 * آدرس اجرا (فقط مدیر): /wp-admin/?jjc_translate_titles=1
 *
 * @package JahanJobConnect
 */

class JJC_Title_Translator {

	const MAX_LENGTH = 200;
	const BATCH      = 10;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		if ( defined( 'JJC_TITLE_BACKFILL' ) && JJC_TITLE_BACKFILL ) {
			add_action( 'admin_init', array( __CLASS__, 'maybe_run_backfill' ) );
		}

	}

	/**
	 * ترجمه و اعمال عنوان یک آگهی (قابل تکرار بدون خطر).
	 *
	 * @param int $post_id
	 * @return bool
	 */
	public static function translate_for_post( $post_id ) {

		$post_id = absint( $post_id );
		$post    = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || 'job_listing' !== $post->post_type ) {
			return false;
		}

		// عنوان اصلی قبل از هر تغییری ذخیره می‌شود.
		$original = (string) get_post_meta( $post_id, '_jjc_title_original', true );

		if ( '' === $original ) {

			$original = $post->post_title;
			update_post_meta( $post_id, '_jjc_title_original', $original );

		}

		$pure = (string) get_post_meta( $post_id, '_jjc_title_fa', true );

		if ( '' === $pure ) {

			$pure = self::request_title( $original );

			if ( '' === $pure ) {

				JJC_Logger::write( 'Title Translation Failed: ' . $post_id );
				return false;

			}

			update_post_meta( $post_id, '_jjc_title_fa', $pure );

		}

		$title = self::compose( $post_id, $pure );

		if ( $title !== $post->post_title ) {

			// تاریخ ارسال حفظ می‌شود (برای Draft وردپرس تاریخ را بازنویسی می‌کند).
			wp_update_post(
				array(
					'ID'            => $post_id,
					'post_title'    => wp_slash( $title ),
					'post_date'     => $post->post_date,
					'post_date_gmt' => $post->post_date_gmt,
					'edit_date'     => true,
				)
			);

		}

		update_post_meta( $post_id, '_jjc_title_status', 'translated' );

		JJC_Logger::write( 'Title Translated: ' . $post_id . ' => ' . $title );

		return true;

	}

	/**
	 * ساخت عنوان نمایشی: [عنوان] در شرکت [کارفرما] ([شهر])
	 *
	 * اگر نام کارفرما یا شهر موجود نباشد، همان بخش حذف می‌شود.
	 *
	 * @param int    $post_id
	 * @param string $pure
	 * @return string
	 */
	public static function compose( $post_id, $pure ) {

		$company = trim( wp_strip_all_tags( (string) get_post_meta( $post_id, '_jjc_company', true ) ) );

		// شهر از _job_address («Country ، City») خوانده می‌شود.
		$address = (string) get_post_meta( $post_id, '_job_address', true );
		$parts   = preg_split( '/\s*،\s*/u', $address, 2 );
		$city    = trim( isset( $parts[1] ) ? $parts[1] : '' );

		$title = 'استخدام ' . $pure;

        if ( '' !== $company ) {
	        $title .= ' در شرکت ' . $company;
        }

        if ( '' !== $city ) {
	        $title .= ' در شهر ' . $city;
        }

		return apply_filters( 'jjc_translated_title', $title, $post_id, $pure );

	}

	/**
	 * درخواست ترجمه‌ی عنوان به OpenAI (همان تنظیمات و آدرس ترجمه‌ی توضیحات).
	 *
	 * @param string $title
	 * @return string فقط عنوان شغلی فارسی، یا رشته‌ی خالی در صورت شکست
	 */
	private static function request_title( $title ) {

		$api_key = trim( (string) get_option( 'jjc_openai_api_key', '' ) );
		$model   = trim( (string) get_option( 'jjc_openai_model', 'gpt-5.5' ) );

		if ( '' === $api_key || '' === trim( $title ) ) {
			return '';
		}

		$prompt = <<<PROMPT
You are a professional translator specializing in job advertisements.

Translate the following job title (German or English) into a short, natural Persian job title.

Rules:

- Output ONLY the Persian job title on a single line. No quotes, no explanation.
- Keep only the exact job title (the role itself). Seniority words such as Senior or Junior are part of the role and must be kept.
- Remove gender markers such as (m/w/d), (w/m/d), (m/f/d), (m/w/x), (gn), (all genders).
- Remove the employer name, the city or location, employment-type words (Vollzeit, Teilzeit, full-time), start-date phrases (ab sofort), job reference codes, and promotional words. These are added separately.
- Keep company, product, programming language, and technology names unchanged in their original spelling.

JOB TITLE:

{$title}
PROMPT;

		$response = wp_remote_post(
			JJC_Config::OPENAI_API_URL,
			array(
				'timeout' => JJC_Config::OPENAI_TIMEOUT,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'       => $model,
						'messages'    => array(
							array(
								'role'    => 'user',
								'content' => $prompt,
							),
						),
						'temperature' => 0,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {

			JJC_Logger::write( 'Title Translation Error: ' . $response->get_error_message() );
			return '';

		}

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {

			JJC_Logger::write( 'Title Translation HTTP ' . wp_remote_retrieve_response_code( $response ) . ': ' . wp_remote_retrieve_body( $response ) );
			return '';

		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$text = isset( $body['choices'][0]['message']['content'] ) ? (string) $body['choices'][0]['message']['content'] : '';

		// فقط خط اول، بدون نقل‌قول و فاصله‌ی اضافه.
		$lines = preg_split( '/\R/u', trim( $text ) );
		$text  = (string) $lines[0];
		$text  = wp_strip_all_tags( $text );
		// حذف نقل‌قول‌ها با regex یونیکد (trim روی بایت کار می‌کند و حروف فارسی را خراب می‌کند).
		$text  = preg_replace( '/^[\s"\'«»“”]+|[\s"\'«»“”]+$/u', '', $text );
		$text  = trim( preg_replace( '/\s+/u', ' ', $text ) );

		if ( function_exists( 'mb_substr' ) ) {
			$text = mb_substr( $text, 0, self::MAX_LENGTH );
		}

		return $text;

	}

	/**
	 * =======================================
	 * Backfill (آگهی‌های قبلاً ترجمه‌شده)
	 * =======================================
	 *
	 * هر بار اجرا حداکثر BATCH آگهی را پردازش می‌کند.
	 *
	 * @return int تعداد پردازش‌شده
	 */
	public static function run_backfill() {

		$ids = get_posts(
			array(
				'post_type'      => 'job_listing',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'expired' ),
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
						'key'   => '_jjc_translation_status',
						'value' => 'translated',
					),
					array(
						'key'     => '_jjc_title_fa',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		foreach ( $ids as $post_id ) {
			self::translate_for_post( $post_id );
		}

		return count( $ids );

	}
	
	/**
    * ساخت دوباره‌ی عنوان همه‌ی آگهی‌هایی که عنوان فارسی دارند (بدون درخواست به OpenAI).
    *
    * @return int
    */
    public static function recompose_all() {

	    $ids = get_posts(
		    array(
			    'post_type'      => 'job_listing',
			    'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'expired' ),
			    'posts_per_page' => -1,
			    'fields'         => 'ids',
			    'no_found_rows'  => true,
			    'meta_query'     => array(
				    array(
					    'key'     => '_jjc_title_fa',
					    'compare' => 'EXISTS',
				    ),
			    ),
		    )
	    );

	    foreach ( $ids as $post_id ) {
		    self::translate_for_post( $post_id );
	    }

	    return count( $ids );

    }

	/**
	 * اجرای دستی: /wp-admin/?jjc_translate_titles=1  (فقط مدیر)
	 *
	 * @return void
	 */
	public static function maybe_run_backfill() {

		if ( ! current_user_can( 'manage_options' ) ) {
	        return;
        }

        if ( isset( $_GET['jjc_recompose_titles'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	        wp_die( esc_html( 'JJC titles recomposed: ' . self::recompose_all() ) );
        }

        if ( ! isset( $_GET['jjc_translate_titles'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	        return;
        }

        $done = self::run_backfill();

		wp_die(
			esc_html(
				'JJC title backfill: ' . $done . ' job(s) processed. ' .
				( $done >= self::BATCH ? 'More may remain: reload this page.' : 'Finished.' )
			)
		);

	}

}

JJC_Title_Translator::init();
