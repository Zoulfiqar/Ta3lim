<?php
/**
 * What instructors do from a student record: private notes, messages and
 * challenges, badges, unlocking or resetting a theme, one more quiz attempt,
 * the CSV export, and the log of all this.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * One table holds it all, one row per thing:
 * note (seen by instructors only), message, challenge, badge (seen by the
 * student too) and log (who did what on the record, and when).
 */
class Coaching {

	const KINDS     = array( 'note', 'message', 'challenge', 'badge', 'log' );
	const MAX_TEXT  = 2000;
	const VIEW_GAP  = 1800; // A new "opened the record" line after 30 min only.
	const BONUS_KEY = '_ta3lim_bonus_attempts';
	const RESET_KEY = '_ta3lim_course_reset';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		foreach ( array( 'note_add', 'note_delete', 'coach_send', 'badge_give', 'theme_unlock', 'theme_reset', 'quiz_retry', 'record_csv' ) as $action ) {
			add_action( 'admin_post_ta3lim_' . $action, array( __CLASS__, $action ) );
		}
		add_action( 'admin_post_ta3lim_challenge_done', array( __CLASS__, 'challenge_done' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'deleted_user', array( __CLASS__, 'forget' ) );
	}

	/**
	 * Table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_coaching';
	}

	/* ------------------------------------------------------------------ */
	/* Rows                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Adds a row.
	 *
	 * @param int    $student Student.
	 * @param int    $author  Who writes (an instructor, or the student for their own log lines).
	 * @param string $kind    One of KINDS.
	 * @param string $body    Text.
	 * @param int    $item_id Linked step, theme or quiz.
	 * @param string $extra   Badge key, log code or due date.
	 * @return int Row ID.
	 */
	public static function add( $student, $author, $kind, $body = '', $item_id = 0, $extra = '' ) {
		global $wpdb;
		if ( ! in_array( $kind, self::KINDS, true ) ) {
			return 0;
		}
		$wpdb->insert(
			self::table(),
			array(
				'student_id' => (int) $student,
				'author_id'  => (int) $author,
				'kind'       => $kind,
				'body'       => (string) $body,
				'item_id'    => (int) $item_id,
				'extra'      => substr( (string) $extra, 0, 100 ),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%s', '%s', '%d', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Rows about a student, newest first.
	 *
	 * @param int      $student Student.
	 * @param string[] $kinds   Kinds.
	 * @param int      $limit   How many.
	 * @return object[]
	 */
	public static function rows( $student, $kinds, $limit = 100 ) {
		global $wpdb;
		$kinds = array_values( array_intersect( (array) $kinds, self::KINDS ) );
		if ( ! $kinds ) {
			return array();
		}
		$table = self::table();
		$in    = implode( ',', array_fill( 0, count( $kinds ), '%s' ) );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE student_id = %d AND kind IN ({$in}) ORDER BY id DESC LIMIT %d", array_merge( array( (int) $student ), $kinds, array( (int) $limit ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * One row.
	 *
	 * @param int $id Row.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * What the student sees: messages, challenges and badges.
	 *
	 * @param int $student Student.
	 * @return int How many, and how many unread.
	 */
	public static function count_for_student( $student ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE student_id = %d AND kind IN ('message','challenge','badge')", $student ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Messages and badges the student has not opened yet.
	 *
	 * @param int $student Student.
	 * @return int
	 */
	public static function unread( $student ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE student_id = %d AND kind IN ('message','badge','challenge') AND read_at IS NULL", $student ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * The student opened their page: everything is read.
	 *
	 * @param int $student Student.
	 */
	public static function mark_read( $student ) {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET read_at = %s WHERE student_id = %d AND kind IN ('message','badge','challenge') AND read_at IS NULL", current_time( 'mysql', true ), $student ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * A line in the log of the record.
	 *
	 * @param int    $student Student.
	 * @param int    $author  Who.
	 * @param string $code    What (see log_labels()).
	 * @param string $subject What it was about (a title).
	 */
	public static function log( $student, $author, $code, $subject = '' ) {
		self::add( $student, $author, 'log', wp_strip_all_tags( $subject ), 0, sanitize_key( $code ) );
	}

	/**
	 * Someone opened the record (or compared it). Once per half hour and per person, so the log stays readable.
	 *
	 * @param int    $student Student.
	 * @param int    $viewer  Instructor.
	 * @param string $code    viewed or compared.
	 * @param string $subject What it was about (the other student, for a comparison).
	 */
	public static function log_view( $student, $viewer, $code = 'viewed', $subject = '' ) {
		global $wpdb;
		$table = self::table();
		$last  = $wpdb->get_var( $wpdb->prepare( "SELECT created_at FROM {$table} WHERE student_id = %d AND author_id = %d AND kind = 'log' AND extra = %s AND body = %s ORDER BY id DESC LIMIT 1", $student, $viewer, $code, wp_strip_all_tags( $subject ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $last || time() - strtotime( $last . ' UTC' ) >= self::VIEW_GAP ) {
			self::log( $student, $viewer, $code, $subject );
		}
	}

	/**
	 * How each log line reads. %1$s is the person, %2$s what it was about.
	 *
	 * @return string[]
	 */
	public static function log_labels() {
		return array(
			/* translators: %1$s: person */
			'viewed'     => __( '%1$s opened the record', 'ta3lim' ),
			/* translators: 1: person, 2: the other student */
			'compared'   => __( '%1$s compared the record with %2$s', 'ta3lim' ),
			/* translators: %1$s: person */
			'note'       => __( '%1$s wrote a note', 'ta3lim' ),
			/* translators: %1$s: person */
			'message'    => __( '%1$s sent a message', 'ta3lim' ),
			/* translators: 1: person, 2: challenge */
			'challenge'  => __( '%1$s gave a challenge: %2$s', 'ta3lim' ),
			/* translators: 1: person, 2: badge */
			'badge'      => __( '%1$s gave the badge “%2$s”', 'ta3lim' ),
			/* translators: 1: person, 2: theme */
			'unlock'     => __( '%1$s unlocked the theme “%2$s”', 'ta3lim' ),
			/* translators: 1: person, 2: theme */
			'reset'      => __( '%1$s reset the theme “%2$s”', 'ta3lim' ),
			/* translators: 1: person, 2: quiz */
			'retry'      => __( '%1$s allowed a new attempt at “%2$s”', 'ta3lim' ),
			/* translators: 1: person, 2: minutes */
			'extra_time' => __( '%1$s set the extra time to %2$s', 'ta3lim' ),
			/* translators: 1: person, 2: quiz */
			'published'  => __( '%1$s published the results of “%2$s”', 'ta3lim' ),
			/* translators: %1$s: person */
			'photo'      => __( '%1$s changed the photo', 'ta3lim' ),
			/* translators: %1$s: person */
			'export'     => __( '%1$s exported the record (CSV)', 'ta3lim' ),
			/* translators: 1: person, 2: challenge */
			'done'       => __( '%1$s met the challenge: %2$s', 'ta3lim' ),
		);
	}

	/**
	 * A log line in words.
	 *
	 * @param object $row Row.
	 * @return string
	 */
	public static function log_text( $row ) {
		$labels = self::log_labels();
		$label  = isset( $labels[ $row->extra ] ) ? $labels[ $row->extra ] : '%1$s: %2$s';
		$who    = get_the_author_meta( 'display_name', (int) $row->author_id );
		return sprintf( $label, $who ? $who : __( 'Someone', 'ta3lim' ), $row->body );
	}

	/* ------------------------------------------------------------------ */
	/* Badges                                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * The badges an instructor can give: key => label and drawing (SVG paths, 24 × 24).
	 *
	 * @return array[]
	 */
	public static function badges() {
		$badges = array(
			'steady'   => array(
				'label' => __( 'Steady work', 'ta3lim' ),
				'icon'  => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4M9 15l2 2 4-4"/>',
			),
			'effort'   => array(
				'label' => __( 'Perseverance', 'ta3lim' ),
				'icon'  => '<path d="M3 20l6-10 4 6 3-4 5 8z"/><path d="M9 10V4l4 2-4 2"/>',
			),
			'progress' => array(
				'label' => __( 'Great progress', 'ta3lim' ),
				'icon'  => '<path d="M4 18l5-5 4 3 7-8"/><path d="M15 8h5v5"/>',
			),
			'helper'   => array(
				'label' => __( 'Helping others', 'ta3lim' ),
				'icon'  => '<circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><path d="M2.5 20c0-3 2.5-5 5.5-5 1.6 0 3 .6 4 1.6 1-1 2.4-1.6 4-1.6 3 0 5.5 2 5.5 5"/>',
			),
			'quiz'     => array(
				'label' => __( 'Brilliant quiz', 'ta3lim' ),
				'icon'  => '<circle cx="12" cy="12" r="8.5"/><path d="M8 12.5l3 3 5-6"/>',
			),
		);
		/**
		 * The badges instructors can give from a student record.
		 *
		 * @param array[] $badges key => label, icon (SVG paths in a 24 × 24 box).
		 */
		return (array) apply_filters( 'ta3lim_badges', $badges );
	}

	/**
	 * A badge drawn.
	 *
	 * @param string $key Badge.
	 * @return string SVG.
	 */
	public static function badge_svg( $key ) {
		$badges = self::badges();
		$icon   = isset( $badges[ $key ]['icon'] ) ? $badges[ $key ]['icon'] : '<circle cx="12" cy="12" r="8.5"/>';
		// wp_kses drops the slash of "<path/>": the browser would then nest the shapes. Close them by hand.
		$icon = preg_replace( '#<(path|circle|rect)\b([^>]*?)\s*/>#', '<$1$2></$1>', $icon );
		return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . wp_kses(
			$icon,
			array(
				'path'   => array( 'd' => true ),
				'circle' => array( 'cx' => true, 'cy' => true, 'r' => true ),
				'rect'   => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ),
			)
		) . '</svg>';
	}

	/**
	 * Ready-made words of encouragement.
	 *
	 * @return string[]
	 */
	public static function encouragements() {
		/**
		 * Ready-made words an instructor can send in one tap.
		 *
		 * @param string[] $words Sentences.
		 */
		return (array) apply_filters(
			'ta3lim_encouragements',
			array(
				__( 'Well done, keep it up!', 'ta3lim' ),
				__( 'I can see your efforts. Do not give up.', 'ta3lim' ),
				__( 'We miss you: come back when you can.', 'ta3lim' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Quiz attempts                                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * Attempts an instructor added on a quiz.
	 *
	 * @param int $student Student.
	 * @param int $quiz_id Quiz.
	 * @return int
	 */
	public static function bonus_attempts( $student, $quiz_id ) {
		$bonus = get_user_meta( $student, self::BONUS_KEY, true );
		return is_array( $bonus ) && isset( $bonus[ $quiz_id ] ) ? (int) $bonus[ $quiz_id ] : 0;
	}

	/**
	 * When a theme was last reset for a student (Unix time, 0 never).
	 * Attempts before it no longer count against the limit.
	 *
	 * @param int $student   Student.
	 * @param int $course_id Theme.
	 * @return int
	 */
	public static function reset_time( $student, $course_id ) {
		$resets = get_user_meta( $student, self::RESET_KEY, true );
		return is_array( $resets ) && isset( $resets[ $course_id ] ) ? (int) $resets[ $course_id ] : 0;
	}

	/* ------------------------------------------------------------------ */
	/* Forms                                                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Checks an instructor's form and the student it is about.
	 *
	 * @param string $action Action.
	 * @return int[] viewer, student.
	 */
	private static function guard( $action ) {
		$viewer  = Students::check_form( $action );
		$student = isset( $_POST['student'] ) ? absint( $_POST['student'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		if ( ! Students::can_view( $viewer, $student ) ) {
			Students::refuse();
		}
		return array( $viewer, $student );
	}

	/**
	 * A text field of the form, trimmed and cut.
	 *
	 * @param string $name Field.
	 * @return string
	 */
	private static function text( $name ) {
		$value = isset( $_POST[ $name ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		return trim( mb_substr( $value, 0, self::MAX_TEXT ) );
	}

	/**
	 * A private note for the instructors.
	 */
	public static function note_add() {
		list( $viewer, $student ) = self::guard( 'ta3lim_note_add' );
		$body                     = self::text( 'body' );
		if ( '' === $body ) {
			Students::back( Students::url( $student, array( 'tab' => 'notes' ) ), 'empty' );
		}
		self::add( $student, $viewer, 'note', $body );
		self::log( $student, $viewer, 'note' );
		Students::back( Students::url( $student, array( 'tab' => 'notes' ) ), 'note_saved' );
	}

	/**
	 * Deletes a note: its author, or an administrator.
	 */
	public static function note_delete() {
		list( $viewer, $student ) = self::guard( 'ta3lim_note_delete' );
		$row                      = self::get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		if ( ! $row || 'note' !== $row->kind || (int) $row->student_id !== $student || ( (int) $row->author_id !== $viewer && ! user_can( $viewer, 'manage_ta3lim' ) ) ) {
			Students::refuse();
		}
		global $wpdb;
		$wpdb->delete( self::table(), array( 'id' => (int) $row->id ), array( '%d' ) );
		Students::back( Students::url( $student, array( 'tab' => 'notes' ) ), 'note_deleted' );
	}

	/**
	 * A step of the student's themes, or 0.
	 *
	 * @param int $student Student.
	 * @param int $item_id Step.
	 * @return int
	 */
	private static function own_step( $student, $item_id ) {
		if ( ! $item_id ) {
			return 0;
		}
		$course = ta3lim_item_course( $item_id );
		return $course && in_array( $course, self::student_courses( $student ), true ) ? $item_id : 0;
	}

	/**
	 * A message, or a challenge (a message with a step to do and maybe a date).
	 */
	public static function coach_send() {
		list( $viewer, $student ) = self::guard( 'ta3lim_coach_send' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in guard().
		$kind    = isset( $_POST['kind'] ) && 'challenge' === $_POST['kind'] ? 'challenge' : 'message';
		$item_id = self::own_step( $student, isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0 );
		$due     = isset( $_POST['due'] ) ? sanitize_text_field( wp_unslash( $_POST['due'] ) ) : '';
		$quiz_id = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0;
		// phpcs:enable
		$due  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ? $due : '';
		$body = self::text( 'body' );
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'messages'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		if ( '' === $body && 'challenge' === $kind && $item_id ) {
			$body = $quiz_id && 'ta3lim_quiz' === get_post_type( $quiz_id )
				/* translators: 1: lesson, 2: quiz */
				? sprintf( __( 'Review the lesson “%1$s”: a question of the quiz “%2$s” still gets in your way.', 'ta3lim' ), get_the_title( $item_id ), get_the_title( $quiz_id ) )
				/* translators: %s: step */
				: sprintf( __( 'Do the step “%s”.', 'ta3lim' ), get_the_title( $item_id ) );
		}
		if ( '' === $body ) {
			Students::back( Students::url( $student, array( 'tab' => $tab ) ), 'empty' );
		}
		self::add( $student, $viewer, $kind, $body, $item_id, $due );
		$name = get_the_author_meta( 'display_name', $viewer );
		if ( 'challenge' === $kind ) {
			self::log( $student, $viewer, 'challenge', wp_trim_words( $body, 12 ) );
			/* translators: %s: instructor */
			$message = sprintf( __( '%s gives you a challenge.', 'ta3lim' ), $name );
		} else {
			self::log( $student, $viewer, 'message' );
			/* translators: %s: instructor */
			$message = sprintf( __( '%s wrote to you.', 'ta3lim' ), $name );
		}
		Notifications::send( $student, 'coach', $message, ta3lim_dashboard_url( 'coach' ), $body );
		Students::back( Students::url( $student, array( 'tab' => $tab ) ), 'challenge' === $kind ? 'challenge_sent' : 'message_sent' );
	}

	/**
	 * A badge, with a word if the instructor wants.
	 */
	public static function badge_give() {
		list( $viewer, $student ) = self::guard( 'ta3lim_badge_give' );
		$key                      = isset( $_POST['badge'] ) ? sanitize_key( wp_unslash( $_POST['badge'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		$badges                   = self::badges();
		if ( ! isset( $badges[ $key ] ) ) {
			Students::back( Students::url( $student, array( 'tab' => 'messages' ) ), 'no_badge' );
		}
		$body = self::text( 'body' );
		self::add( $student, $viewer, 'badge', $body, 0, $key );
		self::log( $student, $viewer, 'badge', $badges[ $key ]['label'] );
		Notifications::send(
			$student,
			'coach',
			/* translators: 1: instructor, 2: badge */
			sprintf( __( '%1$s gives you the badge “%2$s”.', 'ta3lim' ), get_the_author_meta( 'display_name', $viewer ), $badges[ $key ]['label'] ),
			ta3lim_dashboard_url( 'coach' ),
			$body
		);
		Students::back( Students::url( $student, array( 'tab' => 'messages' ) ), 'badge_given' );
	}

	/**
	 * Themes of the modules a student sees, and the themes they are enrolled in.
	 *
	 * @param int $student Student.
	 * @return int[]
	 */
	public static function student_courses( $student ) {
		$ids = array_map( 'intval', wp_list_pluck( Enrollment::user_courses( $student ), 'course_id' ) );
		foreach ( Programs::modules_of_user( $student ) as $term_id ) {
			$ids = array_merge( $ids, array_map( 'intval', wp_list_pluck( Path::courses( $term_id ), 'ID' ) ) );
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * The theme a form is about, if it is one of the student's.
	 *
	 * @param int $student Student.
	 * @return int
	 */
	private static function posted_course( $student ) {
		$course = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		if ( 'ta3lim_course' !== get_post_type( $course ) || ! in_array( $course, self::student_courses( $student ), true ) ) {
			Students::refuse();
		}
		return $course;
	}

	/**
	 * Opens a theme to a student, whatever the order of the path says.
	 */
	public static function theme_unlock() {
		list( $viewer, $student ) = self::guard( 'ta3lim_theme_unlock' );
		$course                   = self::posted_course( $student );
		Enrollment::enroll( $student, $course );
		self::log( $student, $viewer, 'unlock', get_the_title( $course ) );
		Notifications::send(
			$student,
			'coach',
			/* translators: %s: theme */
			sprintf( __( 'The theme “%s” is open to you.', 'ta3lim' ), get_the_title( $course ) ),
			get_permalink( $course )
		);
		Students::back( Students::url( $student, array( 'tab' => 'path' ) ), 'unlocked' );
	}

	/**
	 * Starts a theme over for a student. The past attempts stay in the record,
	 * but no longer count against the limit of a quiz.
	 */
	public static function theme_reset() {
		global $wpdb;
		list( $viewer, $student ) = self::guard( 'ta3lim_theme_reset' );
		$course                   = self::posted_course( $student );
		Progress::reset( $student, $course );
		$wpdb->update( Enrollment::table(), array( 'status' => 'active', 'completed_at' => null ), array( 'user_id' => $student, 'course_id' => $course ) );
		$resets = get_user_meta( $student, self::RESET_KEY, true );
		$resets = is_array( $resets ) ? $resets : array();
		// The theme's quizzes start from zero: their extra attempts go with the old ones.
		$bonus = get_user_meta( $student, self::BONUS_KEY, true );
		if ( is_array( $bonus ) ) {
			foreach ( ta3lim_course_items( $course ) as $item_id ) {
				unset( $bonus[ $item_id ] );
			}
			update_user_meta( $student, self::BONUS_KEY, $bonus );
		}
		$resets[ $course ] = time();
		update_user_meta( $student, self::RESET_KEY, $resets );
		self::log( $student, $viewer, 'reset', get_the_title( $course ) );
		Students::back( Students::url( $student, array( 'tab' => 'path' ) ), 'theme_reset' );
	}

	/**
	 * One more attempt at a quiz.
	 */
	public static function quiz_retry() {
		list( $viewer, $student ) = self::guard( 'ta3lim_quiz_retry' );
		$quiz_id                  = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		if ( 'ta3lim_quiz' !== get_post_type( $quiz_id ) || ! in_array( ta3lim_item_course( $quiz_id ), self::student_courses( $student ), true ) ) {
			Students::refuse();
		}
		$bonus             = get_user_meta( $student, self::BONUS_KEY, true );
		$bonus             = is_array( $bonus ) ? $bonus : array();
		$bonus[ $quiz_id ] = ( isset( $bonus[ $quiz_id ] ) ? (int) $bonus[ $quiz_id ] : 0 ) + 1;
		update_user_meta( $student, self::BONUS_KEY, $bonus );
		self::log( $student, $viewer, 'retry', get_the_title( $quiz_id ) );
		Notifications::send(
			$student,
			'coach',
			/* translators: %s: quiz */
			sprintf( __( 'You can take the quiz “%s” once more.', 'ta3lim' ), get_the_title( $quiz_id ) ),
			get_permalink( $quiz_id )
		);
		Students::back( Students::url( $student, array( 'tab' => 'quizzes' ) ), 'retry' );
	}

	/**
	 * The student met a challenge.
	 */
	public static function challenge_done() {
		$nonce   = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		$student = get_current_user_id();
		$row     = self::get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $student || ! wp_verify_nonce( $nonce, 'ta3lim_challenge_done' ) || ! $row || 'challenge' !== $row->kind || (int) $row->student_id !== $student ) {
			wp_die( esc_html__( 'You cannot see this page.', 'ta3lim' ), '', array( 'response' => 403 ) );
		}
		if ( ! $row->done_at ) {
			global $wpdb;
			$wpdb->update( self::table(), array( 'done_at' => current_time( 'mysql', true ) ), array( 'id' => (int) $row->id ) );
			self::log( $student, $student, 'done', wp_trim_words( $row->body, 12 ) );
			Notifications::send(
				(int) $row->author_id,
				'coach',
				/* translators: %s: student */
				sprintf( __( '%s met your challenge.', 'ta3lim' ), get_the_author_meta( 'display_name', $student ) ),
				Students::url( $student, array( 'tab' => 'messages' ) )
			);
		}
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', 'challenge_done', ta3lim_dashboard_url( 'coach' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* CSV                                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Downloads the record as a CSV file. Without the full name unless asked.
	 */
	public static function record_csv() {
		list( $viewer, $student ) = self::guard( 'ta3lim_record_csv' );
		$names                    = ! empty( $_POST['names'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		$data                     = Students::record( $student, $viewer );
		$user                     = $data['user'];
		self::log( $student, $viewer, 'export' );

		/* translators: %d: student number */
		$who = $names ? $user->display_name : sprintf( __( 'Student %d', 'ta3lim' ), $student ) . ' (' . self::initials( $user->display_name ) . ')';
		$sep = false !== strpos( number_format_i18n( 1.5, 1 ), ',' ) ? ';' : ',';

		$rows   = array();
		$rows[] = array( __( 'Student', 'ta3lim' ), $who );
		$rows[] = array( __( 'Groups', 'ta3lim' ), implode( ', ', wp_list_pluck( $data['groups'], 'post_title' ) ) );
		$rows[] = array( __( 'Time in all (min)', 'ta3lim' ), (int) round( $data['seconds'] / 60 ) );
		$rows[] = array( __( 'Themes validated', 'ta3lim' ), (int) $data['validated'] );
		$rows[] = array( __( 'Lessons done', 'ta3lim' ), (int) $data['lessons'] );
		$rows[] = array( __( 'Quiz average', 'ta3lim' ), null === $data['average'] ? '' : number_format_i18n( $data['average'], 1 ) );
		$rows[] = array();
		$rows[] = array( __( 'Module', 'ta3lim' ), __( 'Theme', 'ta3lim' ), __( 'Step', 'ta3lim' ), __( 'Status', 'ta3lim' ), __( 'Time (min)', 'ta3lim' ), __( 'Visits', 'ta3lim' ), __( 'Last visit', 'ta3lim' ) );
		$states = array(
			'not_started' => __( 'Not started', 'ta3lim' ),
			'in_progress' => __( 'In progress', 'ta3lim' ),
			'validated'   => __( 'Validated', 'ta3lim' ),
		);
		foreach ( $data['modules'] as $module ) {
			foreach ( $module['themes'] as $theme ) {
				$rows[] = array( $module['title'], $theme['title'], '', $states[ $theme['status'] ] . ' (' . $theme['percent'] . ' %)', (int) round( $theme['seconds'] / 60 ), '', '' );
				foreach ( $theme['steps'] as $step ) {
					$rows[] = array( $module['title'], $theme['title'], $step['title'], $step['done'] ? __( 'Done', 'ta3lim' ) : ( $step['visits'] ? __( 'Opened', 'ta3lim' ) : __( 'Not opened', 'ta3lim' ) ), (int) round( $step['seconds'] / 60 ), (int) $step['visits'], $step['last'] ? get_date_from_gmt( $step['last'], 'Y-m-d H:i' ) : '' );
				}
			}
		}
		$rows[] = array();
		$rows[] = array( __( 'Quiz', 'ta3lim' ), __( 'Theme', 'ta3lim' ), __( 'Attempts', 'ta3lim' ), __( 'Best', 'ta3lim' ), __( 'Grade', 'ta3lim' ), __( 'Ended by the timer', 'ta3lim' ) );
		foreach ( $data['quizzes'] as $quiz ) {
			$rows[] = array( $quiz['title'], $quiz['course'], count( $quiz['attempts'] ), null === $quiz['best'] ? '' : number_format_i18n( $quiz['best'], 1 ), null === $quiz['score'] ? '' : number_format_i18n( $quiz['score'], 1 ), $quiz['attempts'][0]['timed_out'] ? __( 'yes', 'ta3lim' ) : '' );
		}

		$file = sanitize_file_name( ( $names ? $user->display_name : 'eleve-' . $student ) . '-' . gmdate( 'Y-m-d' ) . '.csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $file . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- So spreadsheets read the accents.
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $row ), $sep, '"', '' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * A cell a spreadsheet will not run as a formula.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function cell( $value ) {
		$value = (string) $value;
		return '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) && ! is_numeric( $value ) ? "'" . $value : $value;
	}

	/**
	 * "Yasmine Haddad" → "Y. H."
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function initials( $name ) {
		$out = array();
		foreach ( preg_split( '/\s+/u', trim( $name ) ) as $part ) {
			if ( '' !== $part ) {
				$first = mb_substr( $part, 0, 1 );
				$out[] = ( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first ) : strtoupper( $first ) ) . '.';
			}
		}
		return implode( ' ', $out );
	}

	/* ------------------------------------------------------------------ */
	/* Privacy                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Tools > Export personal data.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function exporters( $exporters ) {
		$exporters['ta3lim-coaching'] = array(
			'exporter_friendly_name' => __( 'Notes and messages of the instructors (Ta3lim)', 'ta3lim' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Tools > Erase personal data.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function erasers( $erasers ) {
		$erasers['ta3lim-coaching'] = array(
			'eraser_friendly_name' => __( 'Notes and messages of the instructors (Ta3lim)', 'ta3lim' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Everything written about one person.
	 *
	 * @param string $email E-mail.
	 * @return array
	 */
	public static function export( $email ) {
		$user  = get_user_by( 'email', $email );
		$data  = array();
		$kinds = array(
			'note'      => __( 'Note', 'ta3lim' ),
			'message'   => __( 'Message', 'ta3lim' ),
			'challenge' => __( 'Challenge', 'ta3lim' ),
			'badge'     => __( 'Badge', 'ta3lim' ),
			'log'       => __( 'Record log', 'ta3lim' ),
		);
		if ( $user ) {
			foreach ( self::rows( $user->ID, self::KINDS, 1000 ) as $row ) {
				$data[] = array(
					'group_id'    => 'ta3lim-coaching',
					'group_label' => __( 'Notes and messages of the instructors', 'ta3lim' ),
					'item_id'     => 'ta3lim-coaching-' . $row->id,
					'data'        => array(
						array(
							'name'  => __( 'Kind', 'ta3lim' ),
							'value' => $kinds[ $row->kind ],
						),
						array(
							'name'  => __( 'Text', 'ta3lim' ),
							'value' => 'log' === $row->kind ? self::log_text( $row ) : $row->body,
						),
						array(
							'name'  => __( 'Date', 'ta3lim' ),
							'value' => get_date_from_gmt( $row->created_at ),
						),
					),
				);
			}
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erases everything about one person.
	 *
	 * @param string $email E-mail.
	 * @return array
	 */
	public static function erase( $email ) {
		$user = get_user_by( 'email', $email );
		return array(
			'items_removed'  => $user ? self::forget( $user->ID ) : false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Removes the rows about a student (and their extra attempts).
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	public static function forget( $user_id ) {
		global $wpdb;
		delete_user_meta( $user_id, self::BONUS_KEY );
		delete_user_meta( $user_id, self::RESET_KEY );
		return (bool) $wpdb->delete( self::table(), array( 'student_id' => (int) $user_id ), array( '%d' ) );
	}
}
