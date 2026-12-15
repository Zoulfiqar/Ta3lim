<?php
/**
 * Gradebook: the grade of each quiz and assignment, and the course average.
 *
 * The score of a quiz with several attempts follows the setting
 * "quiz_grade_method": highest, average, first or last attempt.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Gradebook.
 */
class Gradebook {

	/**
	 * Score of a quiz in percent, or null without a finished attempt.
	 *
	 * @param int  $user_id     User.
	 * @param int  $quiz_id     Quiz.
	 * @param bool $for_student Leave out the results the student may not see yet.
	 * @return float|null
	 */
	public static function quiz( $user_id, $quiz_id, $for_student = false ) {
		$scores = array();
		foreach ( array_reverse( Quiz::user_attempts( $user_id, $quiz_id ) ) as $attempt ) {
			if ( $for_student && ! Quiz::results_visible( $attempt ) ) {
				continue;
			}
			if ( in_array( $attempt->status, array( 'passed', 'failed' ), true ) ) {
				$scores[] = $attempt->max_score > 0 ? $attempt->score * 100 / $attempt->max_score : 100;
			}
		}
		if ( ! $scores ) {
			return null;
		}
		switch ( ta3lim_option( 'quiz_grade_method' ) ) {
			case 'average':
				return round( array_sum( $scores ) / count( $scores ), 1 );
			case 'first':
				return round( $scores[0], 1 );
			case 'last':
				return round( end( $scores ), 1 );
			default:
				return round( max( $scores ), 1 );
		}
	}

	/**
	 * Score of an assignment in percent, or null when not graded.
	 *
	 * @param int $user_id User.
	 * @param int $id      Assignment.
	 * @return float|null
	 */
	public static function assignment( $user_id, $id ) {
		$sub = Assignments::latest( $user_id, $id );
		if ( ! $sub || 'graded' !== $sub->status ) {
			return null;
		}
		return round( (float) $sub->grade * 100 / Assignments::settings( $id )['points'], 1 );
	}

	/**
	 * Graded steps of a course (quizzes and assignments).
	 *
	 * @param int $course_id Course.
	 * @return int[]
	 */
	public static function graded_items( $course_id ) {
		return array_values(
			array_filter(
				ta3lim_course_items( $course_id ),
				static function ( $id ) {
					return in_array( ta3lim_item_kind( $id ), array( 'quiz', 'assignment' ), true );
				}
			)
		);
	}

	/**
	 * Grades of a student in a course.
	 *
	 * @param int  $user_id     User.
	 * @param int  $course_id   Course.
	 * @param bool $for_student Leave out the quiz results the student may not see yet.
	 * @return array items (id => percent or null), average (float or null).
	 */
	public static function course( $user_id, $course_id, $for_student = false ) {
		$items = array();
		foreach ( self::graded_items( $course_id ) as $id ) {
			$items[ $id ] = 'quiz' === ta3lim_item_kind( $id ) ? self::quiz( $user_id, $id, $for_student ) : self::assignment( $user_id, $id );
		}
		$known = array_filter(
			$items,
			static function ( $v ) {
				return null !== $v;
			}
		);
		return array(
			'items'   => $items,
			'average' => $known ? round( array_sum( $known ) / count( $known ), 1 ) : null,
		);
	}

	/**
	 * A percent for display.
	 *
	 * @param float|null $value Percent.
	 * @return string
	 */
	public static function format( $value ) {
		return null === $value ? '—' : number_format_i18n( $value, 0 ) . ' %';
	}
}
