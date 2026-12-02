<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Structured Data (JobPosting) fixes
 *
 * اصلاح خروجی JobPosting افزونه wp-job-board-pro
 * فقط برای آگهی‌هایی که توسط این پلاگین وارد شده‌اند.
 *
 * @package JahanJobConnect
 */

class JJC_Structured_Data {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		add_filter(
			'wp_job_board_pro_get_job_listing_structured_data',
			array( __CLASS__, 'filter' ),
			20,
			2
		);

	}

	/**
	 * Filter JobPosting data.
	 *
	 * @param array   $data
	 * @param WP_Post $post
	 * @return array
	 */
	public static function filter( $data, $post ) {

		if ( ! is_array( $data ) || ! $post ) {
			return $data;
		}

		// فقط آگهی‌های وارد شده توسط JahanJob Connect.
		$external_id = get_post_meta( $post->ID, '_jjc_external_id', true );

		if ( empty( $external_id ) ) {
			return $data;
		}

		/**
		 * ---------------------------------------
		 * baseSalary
		 * ---------------------------------------
		 *
		 * آگهی‌های اداره کار معمولاً حقوق ندارند. اگر حقوق خالی است،
		 * baseSalary حذف می‌شود. اگر پر است، ارز به کد ISO تبدیل می‌شود.
		 */

		$min_salary = WP_Job_Board_Pro_Job_Listing::get_post_meta( $post->ID, 'salary', true );
		$max_salary = WP_Job_Board_Pro_Job_Listing::get_post_meta( $post->ID, 'max_salary', true );

		if ( empty( $min_salary ) && empty( $max_salary ) ) {

			unset( $data['baseSalary'] );

		} elseif ( isset( $data['baseSalary'] ) ) {

			$data['baseSalary']['currency'] = 'EUR';

		}

		/**
		 * ---------------------------------------
		 * jobLocation
		 * ---------------------------------------
		 *
		 * مقدار _job_address به شکل «Country ، City» ذخیره شده است.
		 * از روی آن PostalAddress ساخته می‌شود.
		 */

		$has_structured_address =
			isset( $data['jobLocation']['address'] ) &&
			is_array( $data['jobLocation']['address'] );

		if ( ! $has_structured_address ) {

			$address = (string) get_post_meta( $post->ID, '_job_address', true );

			if ( '' !== trim( $address ) ) {

				$parts        = preg_split( '/\s*،\s*/u', $address, 2 );
				$country_name = trim( isset( $parts[0] ) ? $parts[0] : '' );
				$locality     = trim( isset( $parts[1] ) ? $parts[1] : '' );

				$country_map = array(
					'deutschland' => 'DE',
					'germany'     => 'DE',
					'österreich'  => 'AT',
					'austria'     => 'AT',
					'schweiz'     => 'CH',
					'switzerland' => 'CH',
				);

				$key     = function_exists( 'mb_strtolower' ) ? mb_strtolower( $country_name, 'UTF-8' ) : strtolower( $country_name );
				$country = isset( $country_map[ $key ] ) ? $country_map[ $key ] : 'DE'; // منبع آگهی‌ها آلمان است.

				$postal_address = array(
					'@type'          => 'PostalAddress',
					'addressCountry' => $country,
				);

				if ( '' !== $locality ) {
					$postal_address['addressLocality'] = $locality;
				}

				$data['jobLocation'] = array(
					'@type'   => 'Place',
					'address' => $postal_address,
				);

			}

		}

		/**
		 * ---------------------------------------
		 * identifier
		 * ---------------------------------------
		 *
		 * به‌جای guid (آدرس با &#038;) از شناسه‌ی پایدار منبع استفاده می‌شود.
		 */

		if ( isset( $data['identifier'] ) && is_array( $data['identifier'] ) ) {
			$data['identifier']['value'] = (string) $external_id;
		}

		/**
		 * ---------------------------------------
		 * description
		 * ---------------------------------------
		 *
		 * به‌جای متن خام، چند تگ ساده‌ی HTML نگه داشته می‌شود
		 * تا لیست‌ها و پاراگراف‌ها از بین نروند.
		 */

		$allowed = array(
			'p'      => array(),
			'br'     => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'h2'     => array(),
			'h3'     => array(),
			'h4'     => array(),
		);

		$html = wp_kses( apply_filters( 'the_content', $post->post_content ), $allowed );
		$html = trim( $html );

		if ( '' !== trim( wp_strip_all_tags( $html ) ) ) {
			$data['description'] = $html;
		}

		/**
		 * ---------------------------------------
		 * hiringOrganization
		 * ---------------------------------------
		 *
		 * فقط name عوض می‌شود: اگر نام کارفرمای واقعی (از API اداره کار)
		 * ذخیره شده باشد، به‌جای نام سایت استفاده می‌شود.
		 * logo بدون تغییر می‌ماند. sameAs و url هم همان مقدار قبلی هستند
		 * ولی با https.
		 * اگر نام کارفرما خالی باشد، name پیش‌فرض افزونه می‌ماند.
		 */

		if ( isset( $data['hiringOrganization'] ) && is_array( $data['hiringOrganization'] ) ) {

			$company = trim( wp_strip_all_tags( (string) get_post_meta( $post->ID, '_jjc_company', true ) ) );

			if ( '' !== $company ) {

				$data['hiringOrganization']['name'] = $company;

				if ( isset( $data['identifier'] ) && is_array( $data['identifier'] ) ) {
					$data['identifier']['name'] = $company;
				}

			}

			foreach ( array( 'sameAs', 'url' ) as $field ) {

				if ( ! empty( $data['hiringOrganization'][ $field ] ) ) {
					$data['hiringOrganization'][ $field ] = set_url_scheme( $data['hiringOrganization'][ $field ], 'https' );
				}

			}

		}
		
		// عنوان JobPosting فقط عنوان شغلی باشد (بدون نام شرکت و شهر).
        $pure_title = trim( (string) get_post_meta( $post->ID, '_jjc_title_fa', true ) );

        if ( '' !== $pure_title ) {
	        $data['title'] = $pure_title;
        }

		return $data;

	}

}

JJC_Structured_Data::init();
