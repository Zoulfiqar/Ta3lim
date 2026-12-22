<?php
/**
 * A quiz in progress is an exam: its questions are shown once, on a page that
 * leads nowhere else. Leaving that page hands in the answers given so far, and
 * the attempt cannot be opened again.
 *
 * The browser announces the departure (front.js), but the rule does not rest on
 * it: any other page the student opens ends the attempt here, on the server.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Opens, watches and ends the quiz a student is taking.
 */
class Exam {

	/**
	 * Address argument that opens the questions of an attempt, once.
	 */
	const PARAM = 'ta3lim_go';

	/**
	 * Seconds during which the same page may be asked for twice (double tap,
	 * browser trying again on a bad network), as long as nothing is answered.
	 */
	const TWICE = 10;

	/**
	 * Attempt whose questions this page shows.
	 *
	 * @var object|null
	 */
	private static $shown = null;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// Before the admin bar (0) and before any page of the site is prepared.
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), -10 );
		add_action( 'wp_ajax_ta3lim_quiz_leave', array( __CLASS__, 'leave' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ), 20 );
	}

	/**
	 * The attempt whose questions this page shows.
	 *
	 * @return object|null
	 */
	public static function showing() {
		return self::$shown;
	}

	/**
	 * Quizzes a student has opened and not handed in.
	 *
	 * @param int $user_id User.
	 * @return object[] Attempts (decoded).
	 */
	public static function running( $user_id ) {
		global $wpdb;
		if ( ! $user_id ) {
			return array();
		}
		$table = Quiz::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND status = 'in_progress' AND opened_at IS NOT NULL ORDER BY id DESC", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( 'Ta3lim\\Quiz', 'decode' ), $rows );
	}

	/**
	 * Address that opens the questions of an attempt.
	 *
	 * @param object $attempt Attempt.
	 * @return string
	 */
	public static function url( $attempt ) {
		return add_query_arg( self::PARAM, (int) $attempt->id, get_permalink( (int) $attempt->quiz_id ) );
	}

	/**
	 * Address of the result of an attempt.
	 *
	 * @param object $attempt Attempt.
	 * @param bool   $left    Say that the quiz ended because the student left it.
	 * @return string
	 */
	public static function result_url( $attempt, $left = false ) {
		$args = array( 'attempt' => (int) $attempt->id );
		if ( $left ) {
			$args['ta3lim_msg'] = 'quiz_left';
		}
		return add_query_arg( $args, get_permalink( (int) $attempt->quiz_id ) );
	}

	/**
	 * Opens an attempt: works once. The time starts now, not when the attempt was made.
	 *
	 * @param object $attempt Attempt.
	 * @return bool False when it was already open.
	 */
	public static function open( $attempt ) {
		global $wpdb;
		$table = Quiz::table();
		$now   = current_time( 'mysql', true );
		return 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET opened_at = %s, started_at = %s, answers = NULL WHERE id = %d AND status = 'in_progress' AND opened_at IS NULL", $now, $now, $attempt->id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Was the attempt opened a moment ago, with nothing answered yet?
	 *
	 * @param object $attempt Attempt (decoded).
	 * @return bool
	 */
	public static function just_opened( $attempt ) {
		return 'in_progress' === $attempt->status && $attempt->opened_at && ! $attempt->answers && time() - strtotime( $attempt->opened_at . ' UTC' ) <= self::TWICE;
	}

	/**
	 * Hands in an attempt its student has left, with the answers saved so far.
	 *
	 * @param object     $attempt Attempt (decoded).
	 * @param array|null $answers Clean answers sent with the departure, null for the saved ones.
	 */
	public static function close( $attempt, $answers = null ) {
		if ( Quiz::is_expired( $attempt ) ) {
			// The time was over before the student left: the timer ended it.
			Quiz::submit( $attempt, Quiz::late_answers( $attempt ) );
			return;
		}
		Quiz::submit( $attempt, null === $answers ? $attempt->answers : $answers, 'left' );
	}

	/**
	 * Is this a page the person really opens? Requests a browser makes by itself
	 * (prefetch, service worker, frame) must not end a quiz.
	 *
	 * @return bool
	 */
	private static function is_visit() {
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- only compared.
		$purpose = ( isset( $_SERVER['HTTP_SEC_PURPOSE'] ) ? $_SERVER['HTTP_SEC_PURPOSE'] : '' ) . ( isset( $_SERVER['HTTP_PURPOSE'] ) ? $_SERVER['HTTP_PURPOSE'] : '' );
		$method  = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET';
		if ( 'HEAD' === $method || false !== strpos( $purpose, 'prefetch' ) ) {
			return false;
		}
		if ( isset( $_SERVER['HTTP_SEC_FETCH_DEST'] ) ) {
			return 'document' === $_SERVER['HTTP_SEC_FETCH_DEST'];
		}
		// Older browsers: only a page being opened asks for HTML by name.
		return isset( $_SERVER['HTTP_ACCEPT'] ) && false !== strpos( $_SERVER['HTTP_ACCEPT'], 'text/html' );
		// phpcs:enable
	}

	/**
	 * On every page of the site: shows the questions once, and ends the quiz of
	 * a student who opens anything else.
	 */
	public static function guard() {
		$user_id = get_current_user_id();
		if ( ! $user_id || is_robots() || is_favicon() || is_feed() ) {
			return;
		}
		$visit = self::is_visit();
		$go    = isset( $_GET[ self::PARAM ] ) ? absint( $_GET[ self::PARAM ] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- opens the person's own attempt, nothing else.
		if ( $go && $visit ) {
			$attempt = Quiz::get_attempt( $go );
			$mine    = $attempt && (int) $attempt->user_id === $user_id && is_singular( 'ta3lim_quiz' ) && (int) get_queried_object_id() === (int) $attempt->quiz_id;
			if ( $mine && 'in_progress' !== $attempt->status ) {
				wp_safe_redirect( self::result_url( $attempt, 'left' === $attempt->end_reason ) );
				exit;
			}
			if ( $mine && ta3lim_can_access_item( (int) $attempt->quiz_id, $user_id ) && ! Progress::is_locked( $user_id, (int) $attempt->quiz_id ) && ( self::open( $attempt ) || self::just_opened( $attempt ) ) ) {
				self::$shown = Quiz::get_attempt( $go );
				nocache_headers();
				add_filter( 'show_admin_bar', '__return_false', 99 );
				return;
			}
		}
		$running = self::running( $user_id );
		if ( ! $running ) {
			return;
		}
		if ( ! $visit ) {
			// Not a departure, but no lesson goes out this way either.
			if ( is_singular( array_merge( array( 'ta3lim_course' ), ta3lim_item_types() ) ) ) {
				status_header( 403 );
				nocache_headers();
				exit;
			}
			return;
		}
		foreach ( $running as $attempt ) {
			self::close( $attempt );
		}
		$last = Quiz::get_attempt( (int) $running[0]->id );
		nocache_headers();
		wp_safe_redirect( self::result_url( $last, 'left' === $last->end_reason ) );
		exit;
	}

	/**
	 * The browser says the student is leaving, with all the answers given.
	 * Same nonce as handing the quiz in.
	 */
	public static function leave() {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ta3lim_quiz_submit' ) ) {
			wp_send_json_error( null, 403 );
		}
		$attempt = Quiz::get_attempt( isset( $_POST['attempt_id'] ) ? absint( $_POST['attempt_id'] ) : 0 );
		if ( ! $attempt || (int) $attempt->user_id !== get_current_user_id() ) {
			wp_send_json_error( null, 403 );
		}
		if ( 'in_progress' === $attempt->status && $attempt->opened_at ) {
			$raw = isset( $_POST['answers'] ) ? wp_unslash( $_POST['answers'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Quiz::sanitize_answers().
			self::close( $attempt, Quiz::sanitize_answers( $attempt->questions, $raw ) );
		}
		wp_send_json( array( 'closed' => true ) );
	}

	/**
	 * The questions have their own frame, without a menu, a bar or a link.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::$shown ) {
			return $template;
		}
		$override = locate_template( 'ta3lim/quiz-app.php' );
		return $override ? $override : TA3LIM_DIR . 'templates/quiz-app.php';
	}

	/**
	 * Body classes of the frame.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( ! self::$shown ) {
			return $classes;
		}
		return array_values( array_unique( array_merge( $classes, array( 'ta3lim-app', 'ta3lim-app--single', 'ta3lim-in-quiz' ) ) ) );
	}
}
