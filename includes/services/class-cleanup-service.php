<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JJC_Cleanup_Service {

	/**
	 * Expire a job removed from the provider.
	 *
	 * Sets the WP Job Board Pro expiry date to today
	 * (site timezone) and switches the post status to
	 * 'expired' immediately. The job is NOT trashed.
	 *
	 * @param int $post_id
	 * @return bool
	 */
	public function expire_job( $post_id ) {

		$post_id = absint( $post_id );

		if ( ! $post_id ) {
			return false;
		}

		$today = current_time( 'Y-m-d' );

		update_post_meta( $post_id, '_job_expiry_date', $today );
		update_post_meta( $post_id, '_jjc_removed_at', $today );

		$post = get_post( $post_id );

        if ( ! $post ) {
	        return false;
        }

        $result = wp_update_post(
	        array(
		        'ID'            => $post_id,
		        'post_status'   => 'expired',
		        // تاریخ ارسال اصلی حفظ شود (وردپرس برای draft تاریخ را بازنویسی نکند).
		        'post_date'     => $post->post_date,
		        'post_date_gmt' => $post->post_date_gmt,
		        'edit_date'     => true,
	        ),
	        true
        );

		if ( is_wp_error( $result ) || ! $result ) {
			return false;
		}

		return true;
	}

	public function trash_removed_jobs( array $removed_ids ) {

		foreach ( $removed_ids as $external_id ) {

			$post = $this->find_post( $external_id );

			if ( ! $post ) {
				continue;
			}

			$this->expire_job( $post );

			JJC_Logger::write(
				'Moved To Expired: ' . $external_id
			);

		}

	}

	private function find_post( $external_id ) {

		$query = new WP_Query(
			array(
				'post_type'      => 'job_listing',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_jjc_external_id',
						'value' => $external_id,
					),
				),
			)
		);

		if ( empty( $query->posts ) ) {
			return false;
		}

		return $query->posts[0];

	}

}