<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Job CTAs (Elementor templates)
 *
 * نمایش دو قالب المنتور (CTA) به‌صورت پشت‌سرهم، درست زیر متن آگهی
 * در صفحه‌ی تک‌آگهی. برای آگهی‌های Expired نمایش داده نمی‌شوند.
 *
 * @package JahanJobConnect
 */

class JJC_Job_CTAs {

	/**
	 * شناسه‌ی قالب‌های المنتور (به ترتیب نمایش).
	 * برای تغییر، این آرایه را عوض کن یا از فیلتر jjc_job_cta_templates استفاده کن.
	 *
	 * @return array
	 */
	public static function templates() {

		return apply_filters(
			'jjc_job_cta_templates',
			array( 11262, 11266 )
		);

	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {

		add_action(
			'wp-job-board-pro-single-job-description',
			array( __CLASS__, 'render' ),
			20,
			1
		);

	}

	/**
	 * Render CTAs.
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

		// برای آگهی‌های Expired نمایش داده نشود.
		if ( 'expired' === get_post_status( $post ) ) {
			return;
		}

		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}

		$blocks = array();

		foreach ( self::templates() as $template_id ) {

			$template_id = absint( $template_id );

			if ( ! $template_id || 'publish' !== get_post_status( $template_id ) ) {
				continue;
			}

			$html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id, true );

			if ( '' !== trim( (string) $html ) ) {
				$blocks[] = $html;
			}

		}

		if ( empty( $blocks ) ) {
			return;
		}

		?>
		<style>
			.jjc-job-ctas{margin-top:30px;}
			.jjc-job-cta + .jjc-job-cta{margin-top:20px;}
		</style>
		<div class="jjc-job-ctas">
			<?php foreach ( $blocks as $html ) : ?>
				<div class="jjc-job-cta">
					<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- خروجی المنتور. ?>
				</div>
			<?php endforeach; ?>
		</div>
		<script>
		(function(){
			var box = document.querySelector('.jjc-job-ctas');
			if ( ! box ) { return; }

			/**
			 * عرض CTAها تا انتهای ناحیه‌ی سایدبار کشیده می‌شود
			 * (برابر عرض کل محتوا: ستون اصلی + سایدبار).
			 * اگر سایدبار از محل CTA پایین‌تر برود، عریض نمی‌شود تا روی ابزارک‌ها نیفتد.
			 */
			function update(){
				box.style.width = '';
				box.style.maxWidth = '';

				var area = box.closest('.job-content-area');
				var side = document.querySelector('.sidebar-job');

				if ( ! area || ! side || window.innerWidth < 992 ) { return; }

				var cs    = window.getComputedStyle( area );
				var inner = area.clientWidth - parseFloat( cs.paddingLeft ) - parseFloat( cs.paddingRight );
				var top   = box.getBoundingClientRect().top + window.pageYOffset;
				var sideBottom = side.getBoundingClientRect().bottom + window.pageYOffset;

				if ( sideBottom + 10 > top ) { return; }

				box.style.width    = inner + 'px';
				box.style.maxWidth = 'none';
			}

			update();
			window.addEventListener('load', update);
			window.addEventListener('resize', update);
			setTimeout( update, 1000 );
		})();
		</script>
		<?php

	}

}

JJC_Job_CTAs::init();
