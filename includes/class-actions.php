<?php
/**
 * Front-end form handlers (admin-post.php). They work without JavaScript.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Student actions: enroll, complete a lesson, take a quiz, apply as instructor.
 */
class Actions {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		foreach ( array( 'enroll', 'complete', 'quiz_start', 'quiz_submit', 'apply_instructor', 'course_reset' ) as $action ) {
			add_action( 'admin_post_ta3lim_' . $action, array( __CLASS__, $action ) );
			add_action( 'admin_post_nopriv_ta3lim_' . $action, array( __CLASS__, 'login_first' ) );
		}
		add_action( 'wp_ajax_ta3lim_quiz_save', array( __CLASS__, 'quiz_save' ) );
	}

	/**
	 * Saves the answers of a quiz in progress, sent by the browser as the
	 * student goes (same nonce as handing it in). Answers in JSON.
	 */
	public static function quiz_save() {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ta3lim_quiz_submit' ) ) {
			wp_send_json_error( null, 403 );
		}
		$attempt = Quiz::get_attempt( self::int( 'attempt_id' ) );
		if ( ! $attempt || (int) $attempt->user_id !== get_current_user_id() ) {
			wp_send_json_error( null, 403 );
		}
		$raw = isset( $_POST['answers'] ) ? wp_unslash( $_POST['answers'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Quiz::sanitize_answers().
		$ok  = Quiz::save_draft( $attempt, Quiz::sanitize_answers( $attempt->questions, $raw ) );
		// Ended elsewhere (another tab, another device): the page goes to the result.
		wp_send_json( array( 'saved' => $ok, 'closed' => 'in_progress' !== $attempt->status ) );
	}

	/**
	 * Visitors are sent to the login page, then back.
	 */
	public static function login_first() {
		$back = wp_get_referer();
		wp_safe_redirect( wp_login_url( $back ? $back : home_url( '/' ) ) );
		exit;
	}

	/**
	 * Checks the nonce of a form.
	 *
	 * @param string $action Action name.
	 */
	private static function verify( $action ) {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die( esc_html__( 'This link has expired. Go back and try again.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
	}

	/**
	 * Integer from the form.
	 *
	 * @param string $key Field.
	 * @return int
	 */
	private static function int( $key ) {
		return isset( $_POST[ $key ] ) ? absint( wp_unslash( $_POST[ $key ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified before.
	}

	/**
	 * Redirects with a message.
	 *
	 * @param string $url  Where.
	 * @param string $code Message code (see ta3lim_flash()).
	 */
	private static function back( $url, $code = '' ) {
		$url = $url ? $url : home_url( '/' );
		wp_safe_redirect( $code ? add_query_arg( 'ta3lim_msg', $code, $url ) : $url );
		exit;
	}

	/**
	 * Enroll in a course.
	 */
	public static function enroll() {
		self::verify( 'ta3lim_enroll' );
		$course_id = self::int( 'course_id' );
		$user_id   = get_current_user_id();
		$url       = get_permalink( $course_id );
		if ( Enrollment::is_enrolled( $user_id, $course_id ) ) {
			self::back( $url );
		}
		$check = Enrollment::can_enroll( $user_id, $course_id );
		if ( true !== $check ) {
			self::back( $url, is_string( $check ) ? $check : 'error' );
		}
		Enrollment::enroll( $user_id, $course_id );
		$first = ta3lim_course_items( $course_id );
		self::back( $first ? get_permalink( $first[0] ) : $url, 'enrolled' );
	}

	/**
	 * Mark a lesson as complete.
	 */
	public static function complete() {
		self::verify( 'ta3lim_complete' );
		$item_id   = self::int( 'item_id' );
		$user_id   = get_current_user_id();
		$course_id = ta3lim_item_course( $item_id );
		if ( 'ta3lim_lesson' !== get_post_type( $item_id ) || ! $course_id ) {
			self::back( wp_get_referer(), 'error' );
		}
		if ( ! Enrollment::is_enrolled( $user_id, $course_id ) ) {
			self::back( get_permalink( $course_id ), 'no_access' );
		}
		if ( Progress::is_locked( $user_id, $item_id ) ) {
			self::back( get_permalink( $item_id ), 'locked' );
		}
		$finished = Progress::mark_complete( $user_id, $item_id );
		if ( $finished ) {
			self::back( get_permalink( $course_id ), 'course_done' );
		}
		list( , $next ) = Progress::neighbours( $item_id );
		self::back( $next ? get_permalink( $next ) : get_permalink( $course_id ), 'completed' );
	}

	/**
	 * Start a quiz.
	 */
	public static function quiz_start() {
		self::verify( 'ta3lim_quiz_start' );
		$quiz_id = self::int( 'quiz_id' );
		$user_id = get_current_user_id();
		$url     = get_permalink( $quiz_id );
		if ( 'ta3lim_quiz' !== get_post_type( $quiz_id ) || ! ta3lim_can_access_item( $quiz_id, $user_id ) ) {
			self::back( $url, 'no_access' );
		}
		if ( Progress::is_locked( $user_id, $quiz_id ) ) {
			self::back( $url, 'locked' );
		}
		$result = Quiz::start( $user_id, $quiz_id );
		if ( ! is_int( $result ) ) {
			self::back( $url, $result );
		}
		self::back( Exam::url( Quiz::get_attempt( $result ) ) );
	}

	/**
	 * Hand in a quiz.
	 */
	public static function quiz_submit() {
		self::verify( 'ta3lim_quiz_submit' );
		$attempt = Quiz::get_attempt( self::int( 'attempt_id' ) );
		if ( ! $attempt || (int) $attempt->user_id !== get_current_user_id() ) {
			self::back( wp_get_referer(), 'error' );
		}
		if ( 'in_progress' === $attempt->status ) {
			$raw     = isset( $_POST['answers'] ) ? wp_unslash( $_POST['answers'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Quiz::sanitize_answers().
			$answers = Quiz::sanitize_answers( $attempt->questions, $raw );
			// Too late: only what was saved before the end counts, never answers sent afterwards.
			if ( Quiz::is_expired( $attempt ) ) {
				$answers = Quiz::late_answers( $attempt );
			}
			// "Abandon" mode: answers sent after the time limit do not count.
			$ta3lim_end = Quiz::deadline( $attempt );
			if ( 'abandon' === ta3lim_option( 'quiz_time_up' ) && $ta3lim_end && time() >= $ta3lim_end ) {
				$answers = array();
			}
			Quiz::submit( $attempt, $answers, self::int( 'left' ) ? 'left' : '' );
		}
		$ended = Quiz::get_attempt( (int) $attempt->id );
		self::back( Exam::result_url( $ended, 'left' === $ended->end_reason ) );
	}

	/**
	 * Start a course over: progress is cleared, grades and certificate stay.
	 */
	public static function course_reset() {
		self::verify( 'ta3lim_course_reset' );
		$course_id = self::int( 'course_id' );
		$user_id   = get_current_user_id();
		$url       = get_permalink( $course_id );
		if ( ! ta3lim_option( 'course_reset' ) || ! Enrollment::is_enrolled( $user_id, $course_id ) ) {
			self::back( $url, 'error' );
		}
		global $wpdb;
		Progress::reset( $user_id, $course_id );
		$wpdb->update( Enrollment::table(), array( 'status' => 'active', 'completed_at' => null ), array( 'user_id' => $user_id, 'course_id' => $course_id ) );
		do_action( 'ta3lim_course_reset', $user_id, $course_id );
		self::back( $url, 'reset' );
	}

	/**
	 * Ask to become an instructor.
	 */
	public static function apply_instructor() {
		self::verify( 'ta3lim_apply_instructor' );
		$user_id = get_current_user_id();
		if ( ! ta3lim_option( 'allow_applications' ) || Roles::is_instructor( $user_id ) ) {
			self::back( ta3lim_dashboard_url(), 'error' );
		}
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		update_user_meta( $user_id, '_ta3lim_instructor_application', array( 'time' => time(), 'message' => mb_substr( $message, 0, 2000 ) ) );

		$user = wp_get_current_user();
		wp_mail(
			get_option( 'admin_email' ),
			/* translators: %s: site name */
			sprintf( __( '[%s] New instructor application', 'ta3lim' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			/* translators: 1: user name, 2: admin URL */
			sprintf( __( "%1\$s would like to teach on your site.\n\nReview the application: %2\$s", 'ta3lim' ), $user->display_name, admin_url( 'admin.php?page=ta3lim-instructors' ) )
		);
		self::back( ta3lim_dashboard_url(), 'applied' );
	}
}
