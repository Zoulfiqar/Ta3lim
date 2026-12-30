<?php
/**
 * Content drip: steps open some days after enrollment, or on a date.
 *
 * Course meta _ta3lim_drip: '' (off), 'days' or 'date'.
 * Step meta _ta3lim_drip_days (days after enrollment) or _ta3lim_drip_date (Y-m-d).
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Drip.
 */
class Drip {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'ta3lim_item_locked', array( __CLASS__, 'lock' ), 10, 3 );
	}

	/**
	 * Drip mode of a course.
	 *
	 * @param int $course_id Course.
	 * @return string '', days or date.
	 */
	public static function mode( $course_id ) {
		$mode = get_post_meta( $course_id, '_ta3lim_drip', true );
		return in_array( $mode, array( 'days', 'date' ), true ) ? $mode : '';
	}

	/**
	 * When a step opens for a user (Unix time), or 0 when it is open.
	 *
	 * @param int $user_id User.
	 * @param int $item_id Step.
	 * @return int
	 */
	public static function opens_at( $user_id, $item_id ) {
		$course = ta3lim_item_course( $item_id );
		$mode   = $course ? self::mode( $course ) : '';
		if ( '' === $mode || ta3lim_can_manage_course( $course, $user_id ) || ta3lim_is_reader( $course, $user_id ) ) {
			return 0;
		}
		$time = self::planned( $user_id, $item_id, $mode, $course );
		return $time > time() ? $time : 0;
	}

	/**
	 * Planned opening time of a step, open or not (0 when there is none).
	 *
	 * @param int    $user_id User.
	 * @param int    $item_id Step.
	 * @param string $mode    Mode (read from the course when empty).
	 * @param int    $course  Course.
	 * @return int
	 */
	public static function planned( $user_id, $item_id, $mode = '', $course = 0 ) {
		$course = $course ? $course : ta3lim_item_course( $item_id );
		$mode   = $mode ? $mode : self::mode( $course );
		if ( 'days' === $mode ) {
			$days = absint( get_post_meta( $item_id, '_ta3lim_drip_days', true ) );
			$row  = $user_id ? Enrollment::get( $user_id, $course ) : null;
			if ( ! $days || ! $row ) {
				return 0;
			}
			return strtotime( $row->enrolled_at . ' UTC' ) + $days * DAY_IN_SECONDS;
		}
		if ( 'date' === $mode ) {
			$date = (string) get_post_meta( $item_id, '_ta3lim_drip_date', true );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				return 0;
			}
			$local = date_create_immutable( $date . ' 00:00:00', wp_timezone() );
			return $local ? $local->getTimestamp() : 0;
		}
		return 0;
	}

	/**
	 * Locks a step that is not open yet.
	 *
	 * @param bool $locked  Locked so far.
	 * @param int  $user_id User.
	 * @param int  $item_id Step.
	 * @return bool
	 */
	public static function lock( $locked, $user_id, $item_id ) {
		return $locked || self::opens_at( $user_id, $item_id ) > 0;
	}

	/**
	 * "Opens on …" for a step.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	public static function label( $time ) {
		/* translators: %s: date */
		return sprintf( __( 'Opens on %s', 'ta3lim' ), wp_date( get_option( 'date_format' ), $time ) );
	}
}
