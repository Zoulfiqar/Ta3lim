<?php
/**
 * Notifications: a list in the dashboard, and an e-mail when the site
 * owner left that event switched on (Ta3lim > Settings > E-mails).
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Notifies students and instructors.
 */
class Notifications {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'ta3lim_enrolled', array( __CLASS__, 'on_enrolled' ), 10, 2 );
		add_action( 'ta3lim_course_completed', array( __CLASS__, 'on_completed' ), 20, 2 );
		add_action( 'ta3lim_quiz_finished', array( __CLASS__, 'on_quiz_finished' ), 10, 2 );
		add_action( 'ta3lim_quiz_reviewed', array( __CLASS__, 'on_quiz_reviewed' ), 10, 2 );
	}

	/**
	 * Table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_notifications';
	}

	/**
	 * Sends a notification to one or several users.
	 *
	 * @param int|int[] $users   Users.
	 * @param string    $event   Event key (see ta3lim_email_events()).
	 * @param string    $message One sentence.
	 * @param string    $url     Where to look.
	 * @param string    $body    Longer text for the e-mail (optional).
	 */
	public static function send( $users, $event, $message, $url = '', $body = '' ) {
		global $wpdb;
		$users = array_unique( array_filter( array_map( 'absint', (array) $users ) ) );
		/**
		 * Users who get a notification.
		 *
		 * @param int[]  $users Users.
		 * @param string $event Event.
		 */
		$users  = apply_filters( 'ta3lim_notification_users', $users, $event );
		$emails = (array) ta3lim_option( 'emails' );
		// An event added after the settings were last saved follows its default.
		if ( ! array_key_exists( $event, $emails ) ) {
			$defaults          = ta3lim_default_settings();
			$emails[ $event ] = ! empty( $defaults['emails'][ $event ] );
		}
		$site   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		foreach ( $users as $user_id ) {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				continue;
			}
			$wpdb->insert(
				self::table(),
				array(
					'user_id'    => $user_id,
					'type'       => sanitize_key( $event ),
					'message'    => wp_strip_all_tags( $message ),
					'url'        => esc_url_raw( $url ),
					'created_at' => current_time( 'mysql', true ),
				),
				array( '%d', '%s', '%s', '%s', '%s' )
			);
			if ( ! empty( $emails[ $event ] ) && $user->user_email ) {
				$text = $body ? $body : $message;
				if ( $url ) {
					$text .= "\n\n" . $url;
				}
				wp_mail( $user->user_email, sprintf( '[%s] %s', $site, wp_strip_all_tags( $message ) ), $text );
			}
		}
	}

	/**
	 * Notifications of a user, newest first.
	 *
	 * @param int $user_id User.
	 * @param int $limit   How many.
	 * @return object[]
	 */
	public static function for_user( $user_id, $limit = 50 ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Unread notifications.
	 *
	 * @param int $user_id User.
	 * @return int
	 */
	public static function unread( $user_id ) {
		global $wpdb;
		if ( ! $user_id ) {
			return 0;
		}
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND read_at IS NULL", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Marks everything as read.
	 *
	 * @param int $user_id User.
	 */
	public static function mark_read( $user_id ) {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET read_at = %s WHERE user_id = %d AND read_at IS NULL", current_time( 'mysql', true ), $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Enrolled.
	 *
	 * @param int $user_id   Student.
	 * @param int $course_id Course.
	 */
	public static function on_enrolled( $user_id, $course_id ) {
		/* translators: %s: course title */
		self::send( $user_id, 'enrolled', sprintf( __( 'You are enrolled in “%s”.', 'ta3lim' ), get_the_title( $course_id ) ), get_permalink( $course_id ) );
	}

	/**
	 * Course completed.
	 *
	 * @param int $user_id   Student.
	 * @param int $course_id Course.
	 */
	public static function on_completed( $user_id, $course_id ) {
		$cert = Certificate::get_for( $user_id, $course_id );
		/* translators: %s: course title */
		$message = sprintf( __( 'Congratulations, you have completed “%s”!', 'ta3lim' ), get_the_title( $course_id ) );
		self::send( $user_id, 'course_completed', $message, $cert ? Certificate::url( $cert ) : get_permalink( $course_id ) );
	}

	/**
	 * A quiz waits for a grade.
	 *
	 * @param object $attempt Attempt.
	 * @param string $status  Status.
	 */
	public static function on_quiz_finished( $attempt, $status ) {
		if ( 'pending' !== $status ) {
			return;
		}
		$course = ta3lim_item_course( (int) $attempt->quiz_id );
		$user   = get_userdata( (int) $attempt->user_id );
		self::send(
			$course ? ta3lim_course_instructors( $course ) : array( (int) get_post_field( 'post_author', (int) $attempt->quiz_id ) ),
			'quiz_to_review',
			/* translators: 1: student name, 2: quiz title */
			sprintf( __( '%1$s finished “%2$s”: it waits for your grade.', 'ta3lim' ), $user ? $user->display_name : '', get_the_title( (int) $attempt->quiz_id ) ),
			admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $attempt->id )
		);
	}

	/**
	 * A quiz has been graded by hand.
	 *
	 * @param object $attempt Attempt.
	 * @param string $status  Status.
	 */
	public static function on_quiz_reviewed( $attempt, $status ) {
		unset( $status );
		// Hidden results: the student hears about them when they are published.
		if ( ! Quiz::results_visible( $attempt ) ) {
			return;
		}
		self::send(
			(int) $attempt->user_id,
			'quiz_graded',
			/* translators: %s: quiz title */
			sprintf( __( 'Your quiz “%s” has been graded.', 'ta3lim' ), get_the_title( (int) $attempt->quiz_id ) ),
			add_query_arg( 'attempt', (int) $attempt->id, get_permalink( (int) $attempt->quiz_id ) )
		);
	}
}
