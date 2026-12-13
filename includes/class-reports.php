<?php
/**
 * Reports: numbers for the instructors and the administrators.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Reports.
 */
class Reports {

	/**
	 * Numbers of each course.
	 *
	 * @param int[]|null $course_ids Courses (null: all).
	 * @return array[] course => students, completed, active, rate, rating, reviews.
	 */
	public static function courses( $course_ids = null ) {
		global $wpdb;
		$table = Enrollment::table();
		$where = "status IN ('active','completed')";
		if ( null !== $course_ids ) {
			$course_ids = array_filter( array_map( 'absint', (array) $course_ids ) );
			if ( ! $course_ids ) {
				return array();
			}
			$where .= ' AND course_id IN (' . implode( ',', $course_ids ) . ')';
		}
		$month = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$rows  = $wpdb->get_results( "SELECT course_id, COUNT(*) AS students, SUM(status = 'completed') AS completed FROM {$table} WHERE {$where} GROUP BY course_id" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ptab  = Progress::table();
		$out   = array();
		foreach ( $rows as $row ) {
			$id = (int) $row->course_id;
			if ( ! get_post( $id ) ) {
				continue;
			}
			$active      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$ptab} WHERE course_id = %d AND completed_at >= %s", $id, $month ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rating      = Reviews::stats( $id );
			$out[ $id ]  = array(
				'students'  => (int) $row->students,
				'completed' => (int) $row->completed,
				'active'    => $active,
				'rate'      => $row->students ? round( $row->completed * 100 / $row->students ) : 0,
				'rating'    => $rating['avg'],
				'reviews'   => $rating['count'],
			);
		}
		return $out;
	}

	/**
	 * Totals for an instructor's courses.
	 *
	 * @param int[] $course_ids Courses.
	 * @return array students, completed, rate, rating, active.
	 */
	public static function instructor( $course_ids ) {
		$rows   = self::courses( $course_ids );
		$total  = array(
			'students'  => 0,
			'completed' => 0,
			'active'    => 0,
			'rate'      => 0,
			'rating'    => 0.0,
		);
		$rated  = 0;
		$points = 0.0;
		foreach ( $rows as $row ) {
			$total['students']  += $row['students'];
			$total['completed'] += $row['completed'];
			$total['active']    += $row['active'];
			$points             += $row['rating'] * $row['reviews'];
			$rated              += $row['reviews'];
		}
		$total['rate']   = $total['students'] ? round( $total['completed'] * 100 / $total['students'] ) : 0;
		$total['rating'] = $rated ? round( $points / $rated, 1 ) : 0.0;
		return $total;
	}

	/**
	 * New enrollments in each of the last months.
	 *
	 * @param int        $months     How many months.
	 * @param int[]|null $course_ids Courses (null: all).
	 * @return int[] 'Y-m' => count, oldest first.
	 */
	public static function per_month( $months = 12, $course_ids = null ) {
		global $wpdb;
		$table = Enrollment::table();
		$start = gmdate( 'Y-m-01 00:00:00', strtotime( '-' . ( $months - 1 ) . ' months', strtotime( gmdate( 'Y-m-01' ) ) ) );
		$where = $wpdb->prepare( 'enrolled_at >= %s', $start );
		if ( null !== $course_ids ) {
			$ids    = array_filter( array_map( 'absint', (array) $course_ids ) );
			$where .= $ids ? ' AND course_id IN (' . implode( ',', $ids ) . ')' : ' AND 1 = 0';
		}
		$rows = $wpdb->get_results( "SELECT DATE_FORMAT(enrolled_at, '%Y-%m') AS ym, COUNT(*) AS n FROM {$table} WHERE {$where} GROUP BY ym" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		for ( $i = $months - 1; $i >= 0; $i-- ) {
			$out[ gmdate( 'Y-m', strtotime( "-{$i} months", strtotime( gmdate( 'Y-m-01' ) ) ) ) ] = 0;
		}
		foreach ( $rows as $row ) {
			if ( isset( $out[ $row->ym ] ) ) {
				$out[ $row->ym ] = (int) $row->n;
			}
		}
		return $out;
	}
}
