<?php
/**
 * The copy of a student: one quiz attempt on a page made to be printed or saved
 * as a PDF by the browser. For instructors only.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Printable page of an attempt.
 */
class Quiz_Copy {

	const VAR_ID = 'ta3lim_copy';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render_page' ) );
	}

	/**
	 * Adds ?ta3lim_copy=ID.
	 *
	 * @param string[] $vars Query vars.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::VAR_ID;
		return $vars;
	}

	/**
	 * Address of a copy.
	 *
	 * @param int $attempt_id Attempt.
	 * @return string
	 */
	public static function url( $attempt_id ) {
		return add_query_arg( self::VAR_ID, (int) $attempt_id, home_url( '/' ) );
	}

	/**
	 * Who may read a copy: those who follow the student, and those who grade the quiz.
	 *
	 * @param int         $viewer  User.
	 * @param object|null $attempt Attempt.
	 * @return bool
	 */
	public static function can_see( $viewer, $attempt ) {
		if ( ! $viewer || ! $attempt || 'in_progress' === $attempt->status || (int) $attempt->user_id === (int) $viewer ) {
			return false;
		}
		return Students::can_view( $viewer, (int) $attempt->user_id ) || user_can( $viewer, 'edit_post', (int) $attempt->quiz_id );
	}

	/**
	 * Shows the page, or refuses without saying whether the copy exists.
	 */
	public static function render_page() {
		$id = absint( get_query_var( self::VAR_ID ) );
		if ( ! $id ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( self::url( $id ) ) );
			exit;
		}
		$attempt = Quiz::get_attempt( $id );
		if ( ! self::can_see( get_current_user_id(), $attempt ) ) {
			Students::refuse();
		}
		status_header( 200 );
		nocache_headers();
		echo ta3lim_template( 'quiz-copy', self::data( $attempt ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
		exit;
	}

	/**
	 * What the page shows.
	 *
	 * @param object $attempt Attempt (decoded).
	 * @return array student, quiz, course, date, seconds, left, timed_out, status, score, max, percent, questions.
	 */
	public static function data( $attempt ) {
		$user      = get_userdata( (int) $attempt->user_id );
		$course_id = ta3lim_item_course( (int) $attempt->quiz_id );
		$questions = array();
		foreach ( $attempt->questions as $q ) {
			$given   = isset( $attempt->answers[ $q['id'] ] ) ? $attempt->answers[ $q['id'] ] : null;
			$result  = isset( $attempt->results[ $q['id'] ] ) ? $attempt->results[ $q['id'] ] : array( 'correct' => false, 'points' => 0 );
			$choices = array();
			if ( in_array( $q['type'], array( 'single', 'multiple', 'true_false' ), true ) ) {
				$picked = null === $given ? array() : array_map( 'intval', (array) $given );
				foreach ( array_keys( $q['answers'] ) as $i ) {
					$choices[] = array(
						'text'   => implode( '', Quiz::describe_answer( $q, array( $i ) ) ),
						'picked' => in_array( (int) $i, $picked, true ),
						'right'  => ! empty( $q['answers'][ $i ]['correct'] ),
					);
				}
			}
			$questions[] = array(
				'text'    => $q['text'],
				'type'    => $q['type'],
				'points'  => (float) $result['points'],
				'max'     => (float) $q['points'],
				'correct' => $result['correct'], // true, false, or null (open answer to grade).
				'given'   => Quiz::describe_answer( $q, $given ),
				'choices' => $choices,
				'right'   => Students::right_answer( $q ),
			);
		}
		return array(
			'student'   => $user ? $user->display_name : __( 'Former student', 'ta3lim' ),
			'quiz'      => get_the_title( (int) $attempt->quiz_id ),
			'course'    => $course_id ? get_the_title( $course_id ) : '',
			'date'      => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $attempt->finished_at . ' UTC' ) ),
			'seconds'   => max( 0, strtotime( $attempt->finished_at . ' UTC' ) - strtotime( $attempt->started_at . ' UTC' ) ),
			'left'      => 'left' === $attempt->end_reason,
			'timed_out' => 'left' !== $attempt->end_reason && Students::timed_out( $attempt ),
			'status'    => $attempt->status,
			'score'     => (float) $attempt->score,
			'max'       => (float) $attempt->max_score,
			'percent'   => $attempt->max_score > 0 ? round( $attempt->score * 100 / $attempt->max_score ) : 100,
			'questions' => $questions,
		);
	}
}
