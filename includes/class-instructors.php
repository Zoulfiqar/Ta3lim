<?php
/**
 * Co-instructors: a course can be taught by several people.
 *
 * The author of the course chooses them. A co-instructor edits the course,
 * its steps, grades its quizzes and assignments, and answers its questions,
 * but cannot delete the course or change its instructors.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Co-instructors.
 */
class Instructors {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_caps' ), 10, 4 );
	}

	/**
	 * Courses a user teaches (author or co-instructor).
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function course_ids( $user_id ) {
		global $wpdb;
		if ( ! $user_id ) {
			return array();
		}
		$own    = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ta3lim_course' AND post_status NOT IN ('trash','auto-draft') AND post_author = %d", $user_id ) );
		$shared = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ta3lim_instructors' AND meta_value LIKE %s",
				'%' . $wpdb->esc_like( 'i:' . (int) $user_id . ';' ) . '%'
			)
		);
		$ids = array();
		foreach ( array_merge( $own, $shared ) as $id ) {
			$id = (int) $id;
			if ( (int) get_post_field( 'post_author', $id ) === (int) $user_id || in_array( (int) $user_id, ta3lim_course_instructors( $id ), true ) ) {
				$ids[] = $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Is the user a co-instructor (not the author) of the course?
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function is_co_instructor( $user_id, $course_id ) {
		$others = array_map( 'absint', (array) get_post_meta( $course_id, '_ta3lim_instructors', true ) );
		return $user_id && in_array( (int) $user_id, $others, true );
	}

	/**
	 * Lets co-instructors edit the course and its steps.
	 *
	 * @param string[] $caps    Required capabilities.
	 * @param string   $cap     Capability checked.
	 * @param int      $user_id User.
	 * @param array    $args    Arguments (post ID first).
	 * @return string[]
	 */
	public static function map_caps( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( 'edit_post', 'read_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}
		$post = get_post( (int) $args[0] );
		if ( ! $post ) {
			return $caps;
		}
		$types = array_merge( array( 'ta3lim_course', 'ta3lim_announcement' ), ta3lim_item_types() );
		if ( ! in_array( $post->post_type, $types, true ) ) {
			return $caps;
		}
		if ( 'ta3lim_course' === $post->post_type ) {
			$course = (int) $post->ID;
		} elseif ( 'ta3lim_announcement' === $post->post_type ) {
			$course = (int) $post->post_parent;
		} else {
			$course = ta3lim_item_course( $post->ID );
		}
		if ( $course && self::is_co_instructor( $user_id, $course ) ) {
			return array( 'edit_ta3lim_courses' );
		}
		return $caps;
	}

	/**
	 * Steps and courses a user may manage, for the admin lists.
	 *
	 * @param int    $user_id   User.
	 * @param string $post_type Post type.
	 * @return int[]
	 */
	public static function manageable_ids( $user_id, $post_type ) {
		global $wpdb;
		$courses = self::course_ids( $user_id );
		if ( 'ta3lim_course' === $post_type ) {
			return $courses;
		}
		$own = array_map(
			'intval',
			$wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft') AND post_author = %d", $post_type, $user_id ) )
		);
		if ( $courses ) {
			$linked = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ta3lim_course_id'
					WHERE p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value IN (" . implode( ',', array_map( 'absint', $courses ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$post_type
				)
			);
			$own = array_merge( $own, array_map( 'intval', $linked ) );
		}
		return array_values( array_unique( $own ) );
	}
}
