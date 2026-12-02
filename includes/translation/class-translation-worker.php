<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Translation_Worker {

	public function run(): JJC_Translation_Result {

		$result = new JJC_Translation_Result();

		$queue = new JJC_Translation_Queue();

		/*
		 * فقط نگاه کن، حذف نکن
		 */
		$post_id = $queue->peek();

		if ( empty( $post_id ) ) {

			$result->message = 'Queue Empty';

			return $result;

		}

		/*
		 * ---------------------------------------
		 * Validate Queue Item
		 * ---------------------------------------
		 *
		 * ممکن است آگهی بعد از ورود به Queue
		 * از WordPress حذف شده باشد.
		 *
		 * در این حالت نباید:
		 *
		 * - Translation اجرا شود
		 * - Meta ساخته شود
		 * - Pending ثبت شود
		 *
		 * فقط آیتم خراب از Queue حذف می‌شود.
		 */

		$post = get_post( $post_id );

		if (
			! $post ||
			'job_listing' !== $post->post_type
		) {

			JJC_Logger::write(
				'STALE QUEUE ITEM REMOVED: ' . $post_id
			);

			$queue->dequeue();

			$result->success = true;
			$result->post_id = (int) $post_id;
			$result->message = 'Stale Queue Item Removed';

			return $result;

		}

		/*
		 * ---------------------------------------
		 * Translation Pending
		 * ---------------------------------------
		 */

		update_post_meta(
			$post_id,
			'_jjc_translation_pending',
			1
		);

		JJC_Logger::write(
			'Worker Started: ' . $post_id
		);

		/*
		 * ---------------------------------------
		 * Already Translated?
		 * ---------------------------------------
		 */

		$already_translated = get_post_meta(
			$post_id,
			'_jjc_description_fa',
			true
		);

		if ( ! empty( $already_translated ) ) {

			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => $already_translated,
				)
			);

			update_post_meta(
				$post_id,
				'_job_description',
				$already_translated
			);

			update_post_meta(
				$post_id,
				'_jjc_translation_status',
				'translated'
			);

			delete_post_meta(
				$post_id,
				'_jjc_translation_pending'
			);

			/*
			 * حالا از صف حذف شود
			 */
			$queue->dequeue();

			JJC_Logger::write(
				'Already Translated: ' . $post_id
			);

			$result->success = true;
			$result->post_id = $post_id;
			$result->message = 'Already Translated';

			return $result;

		}

		/*
		 * ---------------------------------------
		 * Translation Source
		 * ---------------------------------------
		 *
		 * منبع اصلی ترجمه همیشه نسخه آلمانی
		 * ذخیره شده در _jjc_description_original است.
		 */

		$description = get_post_meta(
			$post_id,
			'_jjc_description_original',
			true
		);

		JJC_Logger::write(
			'Translation Source Check: ' . $post_id
		);

		JJC_Logger::write(
			'Original Meta Exists: ' .
			(
				metadata_exists(
					'post',
					$post_id,
					'_jjc_description_original'
				)
				? 'YES'
				: 'NO'
			)
		);

		JJC_Logger::write(
			'Original Description Length: ' .
			mb_strlen(
				(string) $description
			)
		);

		/*
		 * Description وجود ندارد
		 */
		if ( empty( $description ) ) {

			delete_post_meta(
				$post_id,
				'_jjc_translation_pending'
			);

			JJC_Logger::write(
				'Description Missing: ' . $post_id
			);

			/*
			 * این آگهی دیگر قابل ترجمه نیست.
			 * بنابراین نباید Queue را برای همیشه
			 * متوقف کند.
			 */
			$queue->dequeue();

			JJC_Logger::write(
				'Removed Queue Item With Missing Description: ' .
				$post_id
			);

			$result->success = true;
			$result->post_id = $post_id;
			$result->message = 'Description Missing - Removed From Queue';

			return $result;

		}

		JJC_Logger::write(
			'DESCRIPTION LENGTH: ' .
			mb_strlen( $description )
		);

		/*
		 * ---------------------------------------
		 * Translation
		 * ---------------------------------------
		 */

		$translator = new JJC_Translator_Service();

		$translation = $translator->translate(
			$description
		);

		JJC_Logger::write(
			'Translation Returned: ' .
			(
				empty( $translation )
					? 'EMPTY'
					: 'NOT EMPTY'
			)
		);

		/*
		 * اگر ترجمه شکست خورد
		 *
		 * آیتم از Queue حذف نمی‌شود.
		 */
		if ( empty( $translation ) ) {

			delete_post_meta(
				$post_id,
				'_jjc_translation_pending'
			);

			JJC_Logger::write(
				'Translation Failed - Keeping In Queue: ' .
				$post_id
			);

			$result->message = 'Translation Failed';

			return $result;

		}

		/*
		 * ---------------------------------------
		 * Save Translation
		 * ---------------------------------------
		 */

		$storage = new JJC_Translation_Storage();

		$storage->save(
			$post_id,
			$translation
		);

		/*
		 * ---------------------------------------
		 * Replace Display Content
		 * ---------------------------------------
		 */

		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $translation,
			)
		);

		update_post_meta(
			$post_id,
			'_job_description',
			$translation
		);

		update_post_meta(
			$post_id,
			'_jjc_translation_status',
			'translated'
		);

		delete_post_meta(
			$post_id,
			'_jjc_translation_pending'
		);
		
		/*
        * ترجمه‌ی عنوان (اگر شکست بخورد، ترجمه‌ی توضیحات حفظ می‌شود).
        */
        JJC_Title_Translator::translate_for_post( $post_id );

		/*
		 * ---------------------------------------
		 * Remove From Queue
		 * ---------------------------------------
		 */

		$queue->dequeue();

		JJC_Logger::write(
			'Translation Completed -> Removed From Queue: ' .
			$post_id
		);

		$result->success = true;
		$result->post_id = $post_id;
		$result->message = 'Success';

		JJC_Logger::write(
			'Worker Finished: ' . $post_id
		);

		return $result;

	}

}