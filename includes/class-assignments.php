<?php
/**
 * Assignments: the student hands in a text and files, an instructor grades it.
 *
 * Step meta: _ta3lim_points (total), _ta3lim_pass_points (to pass),
 * _ta3lim_deadline_days (days after enrollment, 0 = none),
 * _ta3lim_max_files (0 = text only).
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Assignments.
 */
class Assignments {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_assignment_submit', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_nopriv_ta3lim_assignment_submit', array( 'Ta3lim\\Actions', 'login_first' ) );
		add_action( 'admin_post_ta3lim_assignment_grade', array( __CLASS__, 'handle_grade' ) );
	}

	/**
	 * Table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_submissions';
	}

	/**
	 * Settings of an assignment.
	 *
	 * @param int $id Assignment.
	 * @return array points, pass, days, files.
	 */
	public static function settings( $id ) {
		$points = get_post_meta( $id, '_ta3lim_points', true );
		$pass   = get_post_meta( $id, '_ta3lim_pass_points', true );
		$files  = get_post_meta( $id, '_ta3lim_max_files', true );
		$points = '' === $points ? 10 : max( 1, (float) $points );
		return array(
			'points' => $points,
			'pass'   => '' === $pass ? $points / 2 : min( $points, max( 0, (float) $pass ) ),
			'days'   => absint( get_post_meta( $id, '_ta3lim_deadline_days', true ) ),
			'files'  => '' === $files ? 1 : min( 10, absint( $files ) ),
		);
	}

	/**
	 * File types a student may hand in.
	 *
	 * @return string[] extension regex => mime.
	 */
	public static function mimes() {
		$allowed = array(
			'pdf'                  => 'application/pdf',
			'doc'                  => 'application/msword',
			'docx'                 => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'odt'                  => 'application/vnd.oasis.opendocument.text',
			'xls'                  => 'application/vnd.ms-excel',
			'xlsx'                 => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'ods'                  => 'application/vnd.oasis.opendocument.spreadsheet',
			'ppt'                  => 'application/vnd.ms-powerpoint',
			'pptx'                 => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'odp'                  => 'application/vnd.oasis.opendocument.presentation',
			'txt'                  => 'text/plain',
			'jpg|jpeg|jpe'         => 'image/jpeg',
			'png'                  => 'image/png',
			'gif'                  => 'image/gif',
			'webp'                 => 'image/webp',
			'mp3'                  => 'audio/mpeg',
			'm4a'                  => 'audio/mp4',
			'mp4|m4v'              => 'video/mp4',
			'zip'                  => 'application/zip',
		);
		/**
		 * File types students may hand in.
		 *
		 * @param string[] $allowed Extension regex => mime.
		 */
		return apply_filters( 'ta3lim_assignment_mimes', $allowed );
	}

	/**
	 * Deadline for a user (Unix time), 0 without.
	 *
	 * @param int $user_id User.
	 * @param int $id      Assignment.
	 * @return int
	 */
	public static function deadline( $user_id, $id ) {
		$days = self::settings( $id )['days'];
		$row  = $days && $user_id ? Enrollment::get( $user_id, ta3lim_item_course( $id ) ) : null;
		return $row ? strtotime( $row->enrolled_at . ' UTC' ) + $days * DAY_IN_SECONDS : 0;
	}

	/**
	 * Decodes a submission row.
	 *
	 * @param object $row Row.
	 * @return object
	 */
	private static function decode( $row ) {
		$files     = $row->files ? json_decode( $row->files, true ) : array();
		$row->files = is_array( $files ) ? array_map( 'absint', $files ) : array();
		return $row;
	}

	/**
	 * One submission.
	 *
	 * @param int $id Submission.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::decode( $row ) : null;
	}

	/**
	 * Latest submission of a user.
	 *
	 * @param int $user_id User.
	 * @param int $id      Assignment.
	 * @return object|null
	 */
	public static function latest( $user_id, $id ) {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND assignment_id = %d ORDER BY id DESC LIMIT 1", $user_id, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::decode( $row ) : null;
	}

	/**
	 * Submissions for the admin list.
	 *
	 * @param array $args status, assignment_ids, user_id, course_id, limit.
	 * @return object[]
	 */
	public static function query( $args ) {
		global $wpdb;
		$table = self::table();
		$where = array( '1 = 1' );
		if ( ! empty( $args['status'] ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}
		if ( isset( $args['assignment_ids'] ) ) {
			$ids     = array_filter( array_map( 'absint', (array) $args['assignment_ids'] ) );
			$where[] = $ids ? 'assignment_id IN (' . implode( ',', $ids ) . ')' : '1 = 0';
		}
		if ( ! empty( $args['user_id'] ) ) {
			$where[] = $wpdb->prepare( 'user_id = %d', $args['user_id'] );
		}
		if ( ! empty( $args['course_id'] ) ) {
			$where[] = $wpdb->prepare( 'course_id = %d', $args['course_id'] );
		}
		$limit = isset( $args['limit'] ) ? absint( $args['limit'] ) : 50;
		$sql   = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY id DESC LIMIT {$limit}";
		return array_map( array( __CLASS__, 'decode' ), $wpdb->get_results( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Did the submission pass?
	 *
	 * @param object $sub Submission.
	 * @return bool
	 */
	public static function passed( $sub ) {
		return $sub && 'graded' === $sub->status && (float) $sub->grade >= self::settings( (int) $sub->assignment_id )['pass'];
	}

	/**
	 * Can the student hand in (again)?
	 *
	 * @param int $user_id User.
	 * @param int $id      Assignment.
	 * @return true|string True or an error code.
	 */
	public static function can_submit( $user_id, $id ) {
		$course = ta3lim_item_course( $id );
		if ( ! $user_id || ! $course || ! Enrollment::is_enrolled( $user_id, $course ) ) {
			return 'no_access';
		}
		if ( Progress::is_locked( $user_id, $id ) ) {
			return 'locked';
		}
		$deadline = self::deadline( $user_id, $id );
		if ( $deadline && time() > $deadline ) {
			return 'too_late';
		}
		$last = self::latest( $user_id, $id );
		if ( $last && self::passed( $last ) ) {
			return 'error';
		}
		return true;
	}

	/**
	 * The student hands in.
	 */
	public static function handle_submit() {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ta3lim_assignment_submit' ) ) {
			wp_die( esc_html__( 'This link has expired. Go back and try again.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$id      = isset( $_POST['assignment_id'] ) ? absint( $_POST['assignment_id'] ) : 0;
		$user_id = get_current_user_id();
		$url     = get_permalink( $id );
		$back    = static function ( $code ) use ( $url ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_msg', $code, $url ) );
			exit;
		};
		if ( 'ta3lim_assignment' !== get_post_type( $id ) ) {
			$back( 'error' );
		}
		$check = self::can_submit( $user_id, $id );
		if ( true !== $check ) {
			$back( $check );
		}
		$text     = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$settings = self::settings( $id );
		$files    = self::upload_files( $settings['files'] );
		if ( is_wp_error( $files ) ) {
			$back( 'file_error' );
		}
		if ( '' === trim( wp_strip_all_tags( $text ) ) && ! $files ) {
			$back( 'empty' );
		}

		global $wpdb;
		$last = self::latest( $user_id, $id );
		$data = array(
			'user_id'       => $user_id,
			'assignment_id' => $id,
			'course_id'     => ta3lim_item_course( $id ),
			'content'       => $text,
			'files'         => wp_json_encode( $files ),
			'status'        => 'submitted',
			'submitted_at'  => current_time( 'mysql', true ),
		);
		if ( $last && 'submitted' === $last->status ) {
			// Not graded yet: the new version replaces the old one (old files stay unless replaced).
			if ( ! $files ) {
				$data['files'] = wp_json_encode( $last->files );
			}
			$saved = $wpdb->update( self::table(), $data, array( 'id' => $last->id ) );
			if ( $files && false !== $saved ) {
				Private_Files::delete( $last->files );
			}
			$sub_id = (int) $last->id;
		} else {
			$wpdb->insert( self::table(), $data );
			$sub_id = (int) $wpdb->insert_id;
		}
		Private_Files::attach( $files, $sub_id );
		$user = wp_get_current_user();
		Notifications::send(
			ta3lim_course_instructors( ta3lim_item_course( $id ) ),
			'assignment_submitted',
			/* translators: 1: student name, 2: assignment title */
			sprintf( __( '%1$s handed in “%2$s”.', 'ta3lim' ), $user->display_name, get_the_title( $id ) ),
			admin_url( 'admin.php?page=ta3lim-assignments&submission=' . $sub_id )
		);
		do_action( 'ta3lim_assignment_submitted', $sub_id, $id, $user_id );
		$back( 'submitted' );
	}

	/**
	 * Saves the uploaded files, out of reach of visitors (see Private_Files).
	 *
	 * @param int $max Most files allowed.
	 * @return int[]|\WP_Error Attachment IDs.
	 */
	private static function upload_files( $max ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked by the caller.
		if ( ! $max || empty( $_FILES['files'] ) || ! is_array( $_FILES['files']['name'] ) ) {
			return array();
		}
		$limit = max( 1, absint( ta3lim_option( 'assignment_max_mb' ) ) ) * MB_IN_BYTES;
		$ids   = array();
		$raw   = $_FILES['files']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( array_keys( $raw['name'] ) as $i ) {
			if ( count( $ids ) >= $max ) {
				break;
			}
			if ( UPLOAD_ERR_NO_FILE === (int) $raw['error'][ $i ] ) {
				continue;
			}
			$file = array(
				'name'     => sanitize_file_name( $raw['name'][ $i ] ),
				'type'     => $raw['type'][ $i ],
				'tmp_name' => $raw['tmp_name'][ $i ],
				'error'    => (int) $raw['error'][ $i ],
				'size'     => (int) $raw['size'][ $i ],
			);
			$type = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::mimes() );
			if ( UPLOAD_ERR_OK !== $file['error'] || $file['size'] > $limit || empty( $type['ext'] ) ) {
				Private_Files::delete( $ids );
				return new \WP_Error( 'ta3lim_file' );
			}
			$id = Private_Files::store( $file, get_current_user_id() );
			if ( is_wp_error( $id ) ) {
				Private_Files::delete( $ids );
				return $id;
			}
			$ids[] = (int) $id;
		}
		// phpcs:enable
		return $ids;
	}

	/**
	 * Saves a grade (admin screen).
	 */
	public static function handle_grade() {
		$sub_id = isset( $_POST['submission_id'] ) ? absint( $_POST['submission_id'] ) : 0;
		check_admin_referer( 'ta3lim_assignment_grade_' . $sub_id, '_ta3lim_nonce' );
		$sub = self::get( $sub_id );
		if ( ! $sub || ! ta3lim_can_manage_course( (int) $sub->course_id ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ta3lim' ), 403 );
		}
		$settings = self::settings( (int) $sub->assignment_id );
		$grade    = isset( $_POST['grade'] ) ? max( 0, min( $settings['points'], (float) wp_unslash( $_POST['grade'] ) ) ) : 0;
		$feedback = isset( $_POST['feedback'] ) ? sanitize_textarea_field( wp_unslash( $_POST['feedback'] ) ) : '';
		self::grade( $sub, $grade, $feedback, get_current_user_id() );
		wp_safe_redirect( admin_url( 'admin.php?page=ta3lim-assignments&submission=' . $sub_id . '&ta3lim_done=graded' ) );
		exit;
	}

	/**
	 * Grades a submission.
	 *
	 * @param object $sub      Submission.
	 * @param float  $grade    Points.
	 * @param string $feedback Comment for the student.
	 * @param int    $grader   Who graded.
	 */
	public static function grade( $sub, $grade, $feedback, $grader ) {
		global $wpdb;
		$wpdb->update(
			self::table(),
			array(
				'status'    => 'graded',
				'grade'     => $grade,
				'feedback'  => $feedback,
				'graded_at' => current_time( 'mysql', true ),
				'graded_by' => $grader,
			),
			array( 'id' => $sub->id )
		);
		$sub = self::get( (int) $sub->id );
		if ( self::passed( $sub ) ) {
			Progress::mark_complete( (int) $sub->user_id, (int) $sub->assignment_id );
		}
		Notifications::send(
			(int) $sub->user_id,
			'assignment_graded',
			/* translators: %s: assignment title */
			sprintf( __( 'Your assignment “%s” has been graded.', 'ta3lim' ), get_the_title( (int) $sub->assignment_id ) ),
			get_permalink( (int) $sub->assignment_id ),
			$feedback
		);
		do_action( 'ta3lim_assignment_graded', $sub );
	}

	/**
	 * Links to the files of a submission.
	 *
	 * @param int[] $files Attachments.
	 * @return string HTML.
	 */
	public static function files_html( $files ) {
		$items = '';
		foreach ( $files as $file ) {
			$url = Private_Files::url( $file );
			if ( $url ) {
				$items .= '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( basename( (string) get_attached_file( $file ) ) ) . '</a></li>';
			}
		}
		return $items ? '<ul class="ta3lim-files">' . $items . '</ul>' : '';
	}
}
