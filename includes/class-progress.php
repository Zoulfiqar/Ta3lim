<?php
/**
 * Lesson and quiz completion, course progress.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Progress tracking.
 */
class Progress {

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_progress';
	}

	/**
	 * Marks a lesson or quiz as done, then checks if the course is finished.
	 *
	 * @param int $user_id User.
	 * @param int $item_id Lesson or quiz.
	 * @return bool True if the course was completed by this step.
	 */
	public static function mark_complete( $user_id, $item_id ) {
		global $wpdb;
		$course_id = ta3lim_item_course( $item_id );
		if ( ! self::is_complete( $user_id, $item_id ) ) {
			$wpdb->insert(
				self::table(),
				array(
					'user_id'      => $user_id,
					'course_id'    => $course_id,
					'item_id'      => $item_id,
					'completed_at' => current_time( 'mysql', true ),
				),
				array( '%d', '%d', '%d', '%s' )
			);
			do_action( 'ta3lim_item_completed', $user_id, $item_id, $course_id );
		}
		return $course_id ? self::maybe_complete_course( $user_id, $course_id ) : false;
	}

	/**
	 * Is this lesson or quiz done?
	 *
	 * @param int $user_id User.
	 * @param int $item_id Item.
	 * @return bool
	 */
	public static function is_complete( $user_id, $item_id ) {
		return in_array( (int) $item_id, self::completed_items( $user_id, ta3lim_item_course( $item_id ) ), true );
	}

	/**
	 * Done items of a course.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return int[]
	 */
	public static function completed_items( $user_id, $course_id ) {
		global $wpdb;
		if ( ! $user_id ) {
			return array();
		}
		$key   = $user_id . ':' . $course_id;
		$cache = wp_cache_get( $key, 'ta3lim_progress' );
		if ( false !== $cache ) {
			return $cache;
		}
		$table = self::table();
		$ids   = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT item_id FROM {$table} WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		wp_cache_set( $key, $ids, 'ta3lim_progress' );
		return $ids;
	}

	/**
	 * Progress in percent (0 to 100).
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return int
	 */
	public static function percent( $user_id, $course_id ) {
		$items = ta3lim_course_items( $course_id );
		if ( ! $items ) {
			return 0;
		}
		$done = array_intersect( $items, self::completed_items( $user_id, $course_id ) );
		return (int) floor( count( $done ) * 100 / count( $items ) );
	}

	/**
	 * Completes the course when every item is done.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool True if it was completed just now.
	 */
	public static function maybe_complete_course( $user_id, $course_id ) {
		wp_cache_delete( $user_id . ':' . $course_id, 'ta3lim_progress' );
		$row = Enrollment::get( $user_id, $course_id );
		if ( ! $row || 'active' !== $row->status || ! ta3lim_course_items( $course_id ) || self::percent( $user_id, $course_id ) < 100 ) {
			return false;
		}
		Enrollment::complete( $user_id, $course_id );
		if ( '0' !== get_post_meta( $course_id, '_ta3lim_certificate', true ) ) {
			Certificate::issue( $user_id, $course_id );
		}
		do_action( 'ta3lim_course_completed', $user_id, $course_id );
		return true;
	}

	/**
	 * First item not done yet, to continue the course.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return int Item ID, or the first item, or 0.
	 */
	public static function next_item( $user_id, $course_id ) {
		$items = ta3lim_course_items( $course_id );
		$done  = self::completed_items( $user_id, $course_id );
		foreach ( $items as $id ) {
			if ( ! in_array( $id, $done, true ) ) {
				return $id;
			}
		}
		return $items ? $items[0] : 0;
	}

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'ta3lim_item_locked', array( __CLASS__, 'lock_quiz' ), 10, 3 );
	}

	/**
	 * Do the quizzes of this course open only once every lesson is done?
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function quizzes_last( $course_id ) {
		/**
		 * Quizzes open once every lesson of the course is done.
		 *
		 * @param bool $last      The course setting.
		 * @param int  $course_id Course.
		 */
		return (bool) apply_filters( 'ta3lim_quizzes_after_lessons', '1' === get_post_meta( $course_id, '_ta3lim_quizzes_last', true ), $course_id );
	}

	/**
	 * Lessons the user still has to finish before this quiz opens.
	 *
	 * @param int $user_id User.
	 * @param int $item_id Step.
	 * @return int Number of lessons left (0: the quiz is open, or it is not a quiz).
	 */
	public static function lessons_left( $user_id, $item_id ) {
		if ( 'quiz' !== ta3lim_item_kind( $item_id ) ) {
			return 0;
		}
		$course_id = ta3lim_item_course( $item_id );
		if ( ! $course_id || ! self::quizzes_last( $course_id ) || ta3lim_can_manage_course( $course_id, $user_id ) ) {
			return 0;
		}
		$done = self::completed_items( $user_id, $course_id );
		$left = 0;
		foreach ( ta3lim_course_items( $course_id ) as $id ) {
			if ( 'lesson' === ta3lim_item_kind( $id ) && ! in_array( $id, $done, true ) ) {
				++$left;
			}
		}
		return $left;
	}

	/**
	 * Keeps a quiz closed while lessons are left, when the course asks for it.
	 *
	 * @param bool $locked  Locked already.
	 * @param int  $user_id User.
	 * @param int  $item_id Step.
	 * @return bool
	 */
	public static function lock_quiz( $locked, $user_id, $item_id ) {
		return $locked || self::lessons_left( $user_id, $item_id ) > 0;
	}

	/**
	 * Is the item locked because the course is sequential?
	 *
	 * @param int $user_id User.
	 * @param int $item_id Item.
	 * @return bool
	 */
	public static function is_locked( $user_id, $item_id ) {
		/**
		 * Is a step locked for a user? Content drip uses it.
		 *
		 * @param bool $locked  Locked by the order of the steps.
		 * @param int  $user_id User.
		 * @param int  $item_id Step.
		 */
		return (bool) apply_filters( 'ta3lim_item_locked', self::is_waiting( $user_id, $item_id ), $user_id, $item_id );
	}

	/**
	 * Is the step waiting for previous steps (sequential course)?
	 *
	 * @param int $user_id User.
	 * @param int $item_id Item.
	 * @return bool
	 */
	public static function is_waiting( $user_id, $item_id ) {
		$course_id = ta3lim_item_course( $item_id );
		if ( ! $course_id || ! get_post_meta( $course_id, '_ta3lim_sequential', true ) || ta3lim_can_manage_course( $course_id, $user_id ) ) {
			return false;
		}
		$done = self::completed_items( $user_id, $course_id );
		foreach ( ta3lim_course_items( $course_id ) as $id ) {
			if ( (int) $item_id === $id ) {
				return false;
			}
			if ( ! in_array( $id, $done, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Previous and next items around one item.
	 *
	 * @param int $item_id Item.
	 * @return int[] array( previous ID or 0, next ID or 0 ).
	 */
	public static function neighbours( $item_id ) {
		$items = ta3lim_course_items( ta3lim_item_course( $item_id ) );
		$pos   = array_search( (int) $item_id, $items, true );
		if ( false === $pos ) {
			return array( 0, 0 );
		}
		return array(
			$pos > 0 ? $items[ $pos - 1 ] : 0,
			isset( $items[ $pos + 1 ] ) ? $items[ $pos + 1 ] : 0,
		);
	}

	/**
	 * Starts the course over.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 */
	public static function reset( $user_id, $course_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'user_id' => $user_id, 'course_id' => $course_id ), array( '%d', '%d' ) );
		wp_cache_delete( $user_id . ':' . $course_id, 'ta3lim_progress' );
	}
}
