<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translation Queue
 *
 * Commit 5.3
 */

class JJC_Translation_Queue {

	/**
	 * Queue Option Name
	 */
	const OPTION_NAME = 'jjc_translation_queue';

	/**
	 * Add Job To Queue
	 */
	public function enqueue( int $post_id ) {

		$status = get_post_meta(
			$post_id,
			'_jjc_translation_status',
			true
		);

		if ( $status === 'translated' ) {

			JJC_Logger::write(
				'Already Translated: ' . $post_id
			);

			return;

		}

		$queue = get_option(
			self::OPTION_NAME,
			array()
		);

		if ( ! in_array( $post_id, $queue, true ) ) {

			$queue[] = $post_id;

			update_option(
				self::OPTION_NAME,
				$queue,
				false
			);

			JJC_Logger::write(
				'Queued Job: ' . $post_id
			);

		}

	}

	/**
	 * Return entire queue
	 */
	public function get_queue() {

		return get_option(
			self::OPTION_NAME,
			array()
		);

	}

	/**
	 * Is queue empty?
	 */
	public function is_empty(): bool {

		$queue = $this->get_queue();

		return empty( $queue );

	}

	/**
	 * Peek first item
	 */
	public function peek() {

		$queue = $this->get_queue();

		if ( empty( $queue ) ) {
			return false;
		}

		return $queue[0];

	}

	/**
	 * Pop first item
	 */
	public function dequeue() {

		$queue = $this->get_queue();

		if ( empty( $queue ) ) {

			return false;

		}

		$post_id = array_shift( $queue );

		update_option(
			self::OPTION_NAME,
			$queue,
			false
		);

		JJC_Logger::write(
			'Dequeued Job: ' . $post_id
		);

		return $post_id;

	}

	/**
	 * Remove specific item
	 */
	public function remove( int $post_id ) {

		$queue = $this->get_queue();

		$queue = array_values(

			array_filter(

				$queue,

				function ( $id ) use ( $post_id ) {

					return (int) $id !== $post_id;

				}

			)

		);

		update_option(
			self::OPTION_NAME,
			$queue,
			false
		);

		JJC_Logger::write(
			'Removed From Queue: ' . $post_id
		);

	}

	/**
	 * Clear Queue
	 *
	 * Remove all pending translation jobs.
	 *
	 * @return int Number of removed items
	 */
	public function clear(): int {

		$queue = $this->get_queue();

		$count = count( $queue );


		update_option(
			self::OPTION_NAME,
			array(),
			false
		);


		JJC_Logger::write(
			'Translation Queue Reset. Removed Items: ' . $count
		);


		return $count;

	}

}