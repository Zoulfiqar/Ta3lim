<?php
/**
 * Calendar: what is coming for a student (assignment deadlines, steps
 * that open with the content drip, live sessions).
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Calendar.
 */
class Calendar {

	/**
	 * Upcoming events of a student, soonest first.
	 *
	 * @param int $user_id User.
	 * @param int $days    How far to look.
	 * @return array[] time, label, url, course.
	 */
	public static function events( $user_id, $days = 90 ) {
		$events = array();
		$until  = time() + $days * DAY_IN_SECONDS;
		foreach ( Enrollment::user_courses( $user_id, 'active' ) as $row ) {
			$course = (int) $row->course_id;
			foreach ( ta3lim_course_items( $course ) as $id ) {
				$opens = Drip::planned( $user_id, $id );
				if ( $opens > time() && $opens <= $until ) {
					$events[] = array(
						'time'   => $opens,
						/* translators: %s: step title */
						'label'  => sprintf( __( '“%s” opens', 'ta3lim' ), get_the_title( $id ) ),
						'url'    => get_permalink( $id ),
						'course' => $course,
					);
				}
				$live = 'lesson' === ta3lim_item_kind( $id ) ? Live::get( $id ) : null;
				if ( $live && $live['end'] > time() && $live['start'] <= $until ) {
					$events[] = array(
						'time'   => $live['start'],
						/* translators: %s: lesson title */
						'label'  => sprintf( __( 'Live session “%s”', 'ta3lim' ), get_the_title( $id ) ),
						'url'    => get_permalink( $id ),
						'course' => $course,
						'ics'    => Live::ics_url( $id ),
					);
				}
				if ( 'assignment' === ta3lim_item_kind( $id ) ) {
					$deadline = Assignments::deadline( $user_id, $id );
					$sub      = Assignments::latest( $user_id, $id );
					if ( $deadline > time() && $deadline <= $until && ! $sub ) {
						$events[] = array(
							'time'   => $deadline,
							/* translators: %s: assignment title */
							'label'  => sprintf( __( 'Hand in “%s”', 'ta3lim' ), get_the_title( $id ) ),
							'url'    => get_permalink( $id ),
							'course' => $course,
						);
					}
				}
			}
		}
		usort(
			$events,
			static function ( $a, $b ) {
				return $a['time'] - $b['time'];
			}
		);
		return $events;
	}
}
