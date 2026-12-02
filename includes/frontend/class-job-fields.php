<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job Fields (Country + Languages)
 *
 * اضافه کردن دو فیلد «کشور» و «زبان» به بخش Job Overview
 * در صفحه‌ی تک‌آگهی، از طریق هوک قالب (بدون ویرایش قالب).
 *
 * @package JahanJobConnect
 */

class JJC_Job_Fields {

	/**
	 * نسخه‌ی قواعد استخراج زبان.
	 * با تغییر این عدد، زبان‌ها برای همه‌ی آگهی‌ها دوباره محاسبه می‌شوند.
	 */
	const LANG_VERSION = '1';

	/**
	 * کشور پیش‌فرض (وقتی از آدرس آگهی قابل تشخیص نباشد).
	 */
	const DEFAULT_COUNTRY = 'DE';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		add_action(
			'wp-job-board-pro-single-job-details',
			array( __CLASS__, 'render' ),
			20,
			1
		);

	}

	/**
	 * ---------------------------------------
	 * Render
	 * ---------------------------------------
	 *
	 * @param WP_Post $post
	 * @return void
	 */
	public static function render( $post ) {

		if ( ! $post || 'job_listing' !== $post->post_type ) {
			return;
		}

		// فقط آگهی‌های وارد شده توسط JahanJob Connect.
		if ( ! get_post_meta( $post->ID, '_jjc_external_id', true ) ) {
			return;
		}

		$country   = self::get_country_name( $post->ID );
		$languages = self::get_languages( $post->ID );

		if ( '' !== $country ) {
			self::render_item( 'flaticon-location', 'کشور', $country );
		}

		if ( ! empty( $languages ) ) {

			$items = array();

			foreach ( $languages as $language ) {

				$label = $language['name'];

				if ( ! empty( $language['level'] ) ) {
					$label .= ' (' . $language['level'] . ')';
				}

				$items[] = $label;

			}

			self::render_item( 'flaticon-translation', 'زبان', implode( '، ', $items ) );

		}

	}

	/**
	 * خروجی یک آیتم با همان ساختار بقیه‌ی فیلدهای Job Overview.
	 */
	private static function render_item( $icon, $title, $value ) {
		?>
		<li>
			<div class="icon">
				<i class="<?php echo esc_attr( $icon ); ?>"></i>
			</div>
			<div class="details">
				<div class="text"><?php echo esc_html( $title ); ?></div>
				<div class="value"><?php echo esc_html( $value ); ?></div>
			</div>
		</li>
		<?php
	}

	/**
	 * =======================================
	 * Country
	 * =======================================
	 */

	/**
	 * نام فارسی کشورها (کد ISO => نام).
	 * برای اضافه کردن کشور جدید، یک خط به این آرایه اضافه کن
	 * یا از فیلتر jjc_country_names استفاده کن.
	 *
	 * @return array
	 */
	public static function country_names() {

		return apply_filters(
			'jjc_country_names',
			array(
				'DE' => 'آلمان',
				'AT' => 'اتریش',
				'CH' => 'سوئیس',
				'LU' => 'لوکزامبورگ',
				'NL' => 'هلند',
				'BE' => 'بلژیک',
				'FR' => 'فرانسه',
				'PL' => 'لهستان',
				'CZ' => 'جمهوری چک',
				'DK' => 'دانمارک',
			)
		);

	}

	/**
	 * نام‌های آلمانی/انگلیسی کشورها (حروف کوچک) => کد ISO.
	 * این نام‌ها از آدرس آگهی خوانده می‌شوند.
	 *
	 * @return array
	 */
	public static function country_aliases() {

		return apply_filters(
			'jjc_country_aliases',
			array(
				'deutschland'  => 'DE',
				'germany'      => 'DE',
				'österreich'   => 'AT',
				'austria'      => 'AT',
				'schweiz'      => 'CH',
				'switzerland'  => 'CH',
				'luxemburg'    => 'LU',
				'niederlande'  => 'NL',
				'belgien'      => 'BE',
				'frankreich'   => 'FR',
				'polen'        => 'PL',
				'tschechien'   => 'CZ',
				'dänemark'     => 'DK',
			)
		);

	}

	/**
	 * نام کشور برای نمایش.
	 *
	 * ترتیب: متای _jjc_country_code ← کشور داخل _job_address ← پیش‌فرض.
	 *
	 * @param int $post_id
	 * @return string
	 */
	public static function get_country_name( $post_id ) {

		$names   = self::country_names();
		$aliases = self::country_aliases();

		// ۱) کد ذخیره‌شده (برای استفاده‌ی آینده).
		$code = strtoupper( (string) get_post_meta( $post_id, '_jjc_country_code', true ) );

		if ( $code && isset( $names[ $code ] ) ) {
			return $names[ $code ];
		}

		// ۲) کشور داخل آدرس: «Country ، City».
		$address = (string) get_post_meta( $post_id, '_job_address', true );

		if ( '' !== trim( $address ) ) {

			$parts = preg_split( '/\s*،\s*/u', $address, 2 );
			$raw   = trim( isset( $parts[0] ) ? $parts[0] : '' );

			if ( '' !== $raw ) {

				$key = function_exists( 'mb_strtolower' ) ? mb_strtolower( $raw, 'UTF-8' ) : strtolower( $raw );

				if ( isset( $aliases[ $key ] ) && isset( $names[ $aliases[ $key ] ] ) ) {
					return $names[ $aliases[ $key ] ];
				}

				// کشوری که در فهرست نیست: همان نام خام نمایش داده شود،
				// نه اینکه به‌اشتباه «آلمان» دیده شود.
				return $raw;

			}

		}

		// ۳) پیش‌فرض.
		$default = apply_filters( 'jjc_default_country_code', self::DEFAULT_COUNTRY );

		return isset( $names[ $default ] ) ? $names[ $default ] : '';

	}

	/**
	 * =======================================
	 * Languages
	 * =======================================
	 */

	/**
	 * زبان‌های مورد نیاز آگهی.
	 *
	 * نتیجه برای هر آگهی یک بار از متن آلمانی اصلی استخراج
	 * و در متای _jjc_languages ذخیره می‌شود.
	 *
	 * @param int $post_id
	 * @return array [ ['code'=>..., 'name'=>..., 'level'=>...], ... ]
	 */
	public static function get_languages( $post_id ) {

		$version = get_post_meta( $post_id, '_jjc_languages_ver', true );

		if ( self::LANG_VERSION === $version ) {

			$saved = get_post_meta( $post_id, '_jjc_languages', true );

			return is_array( $saved ) ? $saved : array();

		}

		$text      = (string) get_post_meta( $post_id, '_jjc_description_original', true );
		$languages = self::extract_languages( $text );

		update_post_meta( $post_id, '_jjc_languages', $languages );
		update_post_meta( $post_id, '_jjc_languages_ver', self::LANG_VERSION );

		return $languages;

	}

	/**
	 * تعریف زبان‌ها: کد => [ نام فارسی, الگوهای آلمانی ].
	 * الگوها regex هستند (بدون delimiter).
	 *
	 * @return array
	 */
	public static function language_definitions() {

		return apply_filters(
			'jjc_language_definitions',
			array(
				'de' => array( 'آلمانی', array( 'Deutsch\b', 'Deutsch-?kenntnis\w*', '[Dd]eutsch-?sprachig\w*', 'deutsch(?:e|er|en|es)?\s+Sprache\w*' ) ),
				'en' => array( 'انگلیسی', array( 'Englisch\b', 'Englisch-?kenntnis\w*', '[Ee]nglisch-?sprachig\w*', 'englisch(?:e|er|en|es)?\s+Sprache\w*', 'English\b' ) ),
				'fr' => array( 'فرانسوی', array( 'Französisch\b', 'Französisch-?kenntnis\w*', '[Ff]ranzösisch-?sprachig\w*' ) ),
				'es' => array( 'اسپانیایی', array( 'Spanisch\b', 'Spanisch-?kenntnis\w*' ) ),
				'it' => array( 'ایتالیایی', array( 'Italienisch\b', 'Italienisch-?kenntnis\w*' ) ),
				'tr' => array( 'ترکی', array( 'Türkisch\b', 'Türkisch-?kenntnis\w*' ) ),
				'ru' => array( 'روسی', array( 'Russisch\b', 'Russisch-?kenntnis\w*' ) ),
				'pl' => array( 'لهستانی', array( 'Polnisch\b', 'Polnisch-?kenntnis\w*' ) ),
				'ar' => array( 'عربی', array( 'Arabisch\b', 'Arabisch-?kenntnis\w*' ) ),
				'fa' => array( 'فارسی', array( 'Persisch\b', 'Farsi\b', 'Persisch-?kenntnis\w*' ) ),
				'ro' => array( 'رومانیایی', array( 'Rumänisch\b', 'Rumänisch-?kenntnis\w*' ) ),
				'nl' => array( 'هلندی', array( 'Niederländisch\b', 'Niederländisch-?kenntnis\w*' ) ),
			)
		);

	}

	/**
	 * کلمات توصیف‌کننده‌ی سطح: [ برچسب فارسی, regex ].
	 * ترتیب مهم است (الگوی خاص‌تر اول).
	 *
	 * @return array
	 */
	private static function level_words() {

		return array(
			array( 'بسیار خوب', 'sehr\s+gut\w*|hervorragend\w*' ),
			array( 'زبان مادری', 'muttersprach\w*|erstsprach\w*' ),
			array( 'مسلط', 'flie(?:ß|ss)end\w*|verhandlungssicher\w*|perfekt\w*|exzellent\w*|ausgezeichnet\w*' ),
			array( 'خوب', '\bgut(?:e|er|en|es)?\b' ),
			array( 'مقدماتی', 'grundkenntnis\w*|basiskenntnis\w*|grundlegende\w*' ),
			array( 'کافی', 'ausreichend\w*' ),
			array( 'گفتاری و نوشتاری', 'in\s+wort\s+und\s+schrift|schriftlich\s+und\s+mündlich|mündlich\s+und\s+schriftlich' ),
			array( 'مزیت محسوب می‌شود', 'von\s+vorteil|wünschenswert|erwünscht|ein\s+plus|vorteilhaft' ),
		);

	}

	/**
	 * استخراج زبان‌ها و سطح از متن (قاعده‌محور).
	 *
	 * @param string $text متن آلمانی آگهی (HTML یا متن ساده)
	 * @return array
	 */
	public static function extract_languages( $text ) {

		$text = (string) $text;

		if ( '' === trim( $text ) ) {
			return array();
		}

		// HTML → متن، با حفظ مرز خطوط و آیتم‌های لیست.
		$text = preg_replace( '#<(?:br\s*/?|/p|/li|/h[1-6]|/div|/ul|/ol)\s*>#i', "\n", $text );
		$text = wp_strip_all_tags( $text );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( '/[ \t\x{00A0}]+/u', ' ', $text );

		$clauses = preg_split( '/\n+|(?<=[.;!?])\s+|\s[•·|]\s|[•·]/u', $text );

		if ( ! is_array( $clauses ) ) {
			return array();
		}

		$definitions = self::language_definitions();
		$level_words = self::level_words();

		$result = array(); // code => level parts
		$order  = array();

		foreach ( $clauses as $clause ) {

			$clause = trim( $clause );

			if ( '' === $clause ) {
				continue;
			}

			// جمله‌هایی درباره‌ی دوره‌ی زبان (مزیت شرکت، نه نیاز آگهی).
			if ( preg_match( '/(?:Sprach|Deutsch|Integrations)kurs\w*|Sprachförderung|Sprachunterricht|Sprachschule/iu', $clause ) ) {
				continue;
			}

			// ۱) نام زبان‌ها.
			$mentions = array();

			foreach ( $definitions as $code => $definition ) {

				foreach ( $definition[1] as $pattern ) {

					if ( preg_match_all( '~' . $pattern . '~u', $clause, $m, PREG_OFFSET_CAPTURE ) ) {

						foreach ( $m[0] as $hit ) {
							$mentions[] = array(
								'start' => $hit[1],
								'end'   => $hit[1] + strlen( $hit[0] ),
								'code'  => $code,
							);
						}

					}

				}

			}

			if ( empty( $mentions ) ) {
				continue;
			}

			usort(
				$mentions,
				function ( $a, $b ) {
					return $a['start'] - $b['start'];
				}
			);

			// حذف تکرار هم‌پوشان برای یک زبان.
			$unique = array();

			foreach ( $mentions as $mention ) {

				$last = end( $unique );

				if ( $last && $mention['start'] < $last['end'] && $mention['code'] === $last['code'] ) {
					continue;
				}

				$unique[] = $mention;

			}

			$mentions = $unique;
			$count    = count( $mentions );

			// ۲) نشانه‌های سطح.
			$tokens = array();

			// سطح CEFR: A1 تا C2 (به‌جز «Klasse C1» که گواهینامه است).
			if ( preg_match_all( '~\b[ABC][12]\b~u', $clause, $m, PREG_OFFSET_CAPTURE ) ) {

				foreach ( $m[0] as $hit ) {

					$before = substr( $clause, max( 0, $hit[1] - 16 ), min( 16, $hit[1] ) );

					if ( preg_match( '~(?:Klasse|F.{1,2}hrerschein|Fahrerlaubnis|FS)\s*$~i', $before ) ) {
						continue;
					}

					$tokens[] = array(
						'start' => $hit[1],
						'end'   => $hit[1] + strlen( $hit[0] ),
						'type'  => 'cefr',
						'value' => $hit[0],
					);

				}

			}

			// کلمات توصیفی.
			$used = array();

			foreach ( $level_words as $word ) {

				if ( ! preg_match_all( '~' . $word[1] . '~iu', $clause, $m, PREG_OFFSET_CAPTURE ) ) {
					continue;
				}

				foreach ( $m[0] as $hit ) {

					$start = $hit[1];
					$end   = $hit[1] + strlen( $hit[0] );
					$taken = false;

					foreach ( $used as $span ) {
						if ( $start < $span[1] && $span[0] < $end ) {
							$taken = true;
							break;
						}
					}

					if ( $taken ) {
						continue;
					}

					$used[] = array( $start, $end );

					$tokens[] = array(
						'start' => $start,
						'end'   => $end,
						'type'  => 'desc',
						'value' => $word[0],
					);

				}

			}

			usort(
				$tokens,
				function ( $a, $b ) {
					return $a['start'] - $b['start'];
				}
			);

			// ۳) گروه‌بندی زبان‌های متصل با «und / oder / sowie / & / ».
			$group = array( 0 );

			for ( $i = 1; $i < $count; $i++ ) {

				$gap_start = $mentions[ $i - 1 ]['end'];
				$gap_len   = max( 0, $mentions[ $i ]['start'] - $gap_start );
				$gap       = substr( $clause, $gap_start, $gap_len );

				if ( preg_match( '~^[\s\-–]*(?:und|oder|sowie|&|/)[\s\-–]*$~iu', $gap ) ) {
					$group[ $i ] = $group[ $i - 1 ];
				} else {
					$group[ $i ] = $group[ $i - 1 ] + 1;
				}

			}

			// ۴) نسبت دادن هر نشانه به نزدیک‌ترین زبان (یا به کل گروه).
			$parts = array();

			for ( $i = 0; $i < $count; $i++ ) {
				$parts[ $i ] = array( 'cefr' => array(), 'desc' => array() );
			}

			foreach ( $tokens as $t_index => $token ) {

				$best      = 0;
				$best_dist = null;

				foreach ( $mentions as $i => $mention ) {

					if ( $token['start'] < $mention['end'] && $mention['start'] < $token['end'] ) {
						$dist = 0;
					} elseif ( $token['end'] <= $mention['start'] ) {
						$dist = $mention['start'] - $token['end'];
					} else {
						$dist = $token['start'] - $mention['end'];
					}

					if ( null === $best_dist || $dist < $best_dist ) {
						$best_dist = $dist;
						$best      = $i;
					}

				}

				$members = array();

				for ( $i = 0; $i < $count; $i++ ) {
					if ( $group[ $i ] === $group[ $best ] ) {
						$members[] = $i;
					}
				}

				$first = $mentions[ $members[0] ]['start'];
				$last  = $mentions[ $members[ count( $members ) - 1 ] ]['end'];

				// آیا نشانه‌ی دیگری بین زبان‌های این گروه هست؟
				$inside = false;

				foreach ( $tokens as $other_index => $other ) {

					if ( $other_index === $t_index ) {
						continue;
					}

					if ( $other['start'] >= $last || $other['end'] <= $first ) {
						continue;
					}

					if ( ( $other['start'] > $first && $other['start'] < $last ) || ( $other['end'] > $first && $other['end'] < $last ) ) {
						$inside = true;
						break;
					}

				}

				$targets = ( count( $members ) > 1 && ! $inside ) ? $members : array( $best );

				foreach ( $targets as $i ) {
					$parts[ $i ][ 'cefr' === $token['type'] ? 'cefr' : 'desc' ][] = $token['value'];
				}

			}

			// ۵) ساخت متن سطح و ادغام در نتیجه‌ی کلی.
			foreach ( $mentions as $i => $mention ) {

				$code  = $mention['code'];
				$level = array();
				$cefr  = array_values( array_unique( $parts[ $i ]['cefr'] ) );

				if ( count( $cefr ) >= 2 ) {
					$level[] = $cefr[0] . '–' . $cefr[ count( $cefr ) - 1 ];
				} elseif ( 1 === count( $cefr ) ) {
					$level[] = $cefr[0];
				}

				foreach ( array_unique( $parts[ $i ]['desc'] ) as $label ) {
					$level[] = $label;
				}

				if ( ! isset( $result[ $code ] ) ) {
					$result[ $code ] = $level;
					$order[]         = $code;
				} elseif ( empty( $result[ $code ] ) && ! empty( $level ) ) {
					$result[ $code ] = $level;
				}

			}

		}

		$output = array();

		foreach ( $order as $code ) {

			$output[] = array(
				'code'  => $code,
				'name'  => $definitions[ $code ][0],
				'level' => implode( '، ', $result[ $code ] ),
			);

		}

		return $output;

	}

}

JJC_Job_Fields::init();
