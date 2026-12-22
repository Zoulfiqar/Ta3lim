<?php
/**
 * Who is enrolled in which course.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Enrollment storage and rules.
 */
class Enrollment {

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_enrollments';
	}

	/**
	 * One enrollment row.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return object|null
	 */
	public static function get( $user_id, $course_id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Is the user enrolled (active or completed)?
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function is_enrolled( $user_id, $course_id ) {
		if ( ! $user_id || ! $course_id ) {
			return false;
		}
		$row = self::get( $user_id, $course_id );
		return $row && in_array( $row->status, array( 'active', 'completed' ), true );
	}

	/**
	 * Can the user enroll? Returns true or an error code.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return true|string
	 */
	public static function can_enroll( $user_id, $course_id ) {
		$course = get_post( $course_id );
		if ( ! $user_id || ! $course || 'ta3lim_course' !== $course->post_type || 'publish' !== $course->post_status ) {
			return 'error';
		}
		if ( 'closed' === get_post_meta( $course_id, '_ta3lim_access', true ) ) {
			return 'closed';
		}
		$max = absint( get_post_meta( $course_id, '_ta3lim_max_students', true ) );
		if ( $max && self::count_students( $course_id ) >= $max ) {
			return 'full';
		}
		$required = (array) get_post_meta( $course_id, '_ta3lim_prerequisites', true );
		foreach ( array_filter( array_map( 'absint', $required ) ) as $required_id ) {
			$row = self::get( $user_id, $required_id );
			if ( ! $row || 'completed' !== $row->status ) {
				return 'prerequisites';
			}
		}
		return apply_filters( 'ta3lim_can_enroll', true, $user_id, $course_id );
	}

	/**
	 * Enrolls a user (or re-activates a cancelled enrollment).
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function enroll( $user_id, $course_id ) {
		global $wpdb;
		$row = self::get( $user_id, $course_id );
		if ( $row ) {
			if ( 'cancelled' === $row->status ) {
				$wpdb->update( self::table(), array( 'status' => 'active' ), array( 'id' => $row->id ) );
				do_action( 'ta3lim_enrolled', $user_id, $course_id );
			}
			return true;
		}
		$ok = $wpdb->insert(
			self::table(),
			array(
				'user_id'     => $user_id,
				'course_id'   => $course_id,
				'status'      => 'active',
				'enrolled_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%s', '%s' )
		);
		if ( $ok ) {
			do_action( 'ta3lim_enrolled', $user_id, $course_id );
		}
		return (bool) $ok;
	}

	/**
	 * Cancels an enrollment. Progress is kept in case they come back.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 */
	public static function cancel( $user_id, $course_id ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'status' => 'cancelled' ), array( 'user_id' => $user_id, 'course_id' => $course_id ) );
		do_action( 'ta3lim_unenrolled', $user_id, $course_id );
	}

	/**
	 * Marks the enrollment as completed.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 */
	public static function complete( $user_id, $course_id ) {
		global $wpdb;
		$wpdb->update(
			self::table(),
			array( 'status' => 'completed', 'completed_at' => current_time( 'mysql', true ) ),
			array( 'user_id' => $user_id, 'course_id' => $course_id )
		);
	}

	/**
	 * Courses of a user.
	 *
	 * @param int         $user_id User.
	 * @param string|null $status  active, completed or null for both.
	 * @return object[]
	 */
	public static function user_courses( $user_id, $status = null ) {
		global $wpdb;
		$table = self::table();
		if ( $status ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND status = %s ORDER BY enrolled_at DESC", $user_id, $status ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND status IN ('active','completed') ORDER BY enrolled_at DESC", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Number of students in a course.
	 *
	 * @param int $course_id Course.
	 * @return int
	 */
	public static function count_students( $course_id ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE course_id = %d AND status IN ('active','completed')", $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Enrollments, for the admin list.
	 *
	 * @param int[] $course_ids Limit to these courses (empty: all).
	 * @param int   $limit      Rows.
	 * @param int   $offset     Offset.
	 * @return object[]
	 */
	public static function query( $course_ids, $limit = 50, $offset = 0 ) {
		global $wpdb;
		$table = self::table();
		$where = "status IN ('active','completed')";
		if ( $course_ids ) {
			$where .= ' AND course_id IN (' . implode( ',', array_map( 'absint', $course_ids ) ) . ')';
		}
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} ORDER BY enrolled_at DESC LIMIT %d OFFSET %d", $limit, $offset ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * The people enrolled in some courses.
	 *
	 * @param int[] $course_ids Courses.
	 * @return int[]
	 */
	public static function student_ids( $course_ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', $course_ids ) );
		if ( ! $ids ) {
			return array();
		}
		$table = self::table();
		return array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT user_id FROM {$table} WHERE status IN ('active','completed') AND course_id IN (" . implode( ',', $ids ) . ')' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- integers only.
	}

	/**
	 * Conditions of the list of people.
	 *
	 * @param int[]  $course_ids Limit to these courses (empty: all).
	 * @param string $search     Part of the name, the username or the e-mail.
	 * @return string SQL, already prepared.
	 */
	private static function people_where( $course_ids, $search ) {
		global $wpdb;
		$where = "e.status IN ('active','completed')";
		if ( $course_ids ) {
			$where .= ' AND e.course_id IN (' . implode( ',', array_map( 'absint', $course_ids ) ) . ')';
		}
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= $wpdb->prepare( ' AND ( u.display_name LIKE %s OR u.user_login LIKE %s OR u.user_email LIKE %s )', $like, $like, $like );
		}
		return $where;
	}

	/**
	 * The students, one row each, by name.
	 *
	 * @param int[]  $course_ids Limit to these courses (empty: all).
	 * @param string $search     Part of the name, the username or the e-mail.
	 * @param int    $limit      Rows.
	 * @param int    $offset     Offset.
	 * @return int[] User IDs.
	 */
	public static function people( $course_ids, $search = '', $limit = 50, $offset = 0 ) {
		global $wpdb;
		$table = self::table();
		$where = self::people_where( $course_ids, $search );
		$limit = 'LIMIT ' . absint( $limit ) . ' OFFSET ' . absint( $offset );
		return array_map( 'intval', $wpdb->get_col( "SELECT u.ID FROM {$table} e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE {$where} GROUP BY u.ID, u.display_name ORDER BY u.display_name ASC, u.ID ASC {$limit}" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- prepared in people_where().
	}

	/**
	 * Number of students, each counted once.
	 *
	 * @param int[]  $course_ids Limit to these courses (empty: all).
	 * @param string $search     Part of the name, the username or the e-mail.
	 * @return int
	 */
	public static function count_people( $course_ids, $search = '' ) {
		global $wpdb;
		$table = self::table();
		$where = self::people_where( $course_ids, $search );
		return (int) $wpdb->get_var( "SELECT COUNT(DISTINCT u.ID) FROM {$table} e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE {$where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- prepared in people_where().
	}

	/**
	 * Counts enrollments, for the admin list.
	 *
	 * @param int[] $course_ids Limit to these courses (empty: all).
	 * @return int
	 */
	public static function count( $course_ids ) {
		global $wpdb;
		$table = self::table();
		$where = "status IN ('active','completed')";
		if ( $course_ids ) {
			$where .= ' AND course_id IN (' . implode( ',', array_map( 'absint', $course_ids ) ) . ')';
		}
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE {$where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
