<?php
/**
 * Announcements from the instructors to the students of a course.
 *
 * An announcement is a ta3lim_announcement post whose parent is the course.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Announcements.
 */
class Announcements {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_announce', array( __CLASS__, 'create' ) );
		add_action( 'admin_post_ta3lim_announce_delete', array( __CLASS__, 'delete' ) );
	}

	/**
	 * Announcements of some courses, newest first.
	 *
	 * @param int[] $course_ids Courses.
	 * @param int   $number     How many.
	 * @return \WP_Post[]
	 */
	public static function for_courses( $course_ids, $number = 20 ) {
		$course_ids = array_filter( array_map( 'absint', (array) $course_ids ) );
		if ( ! $course_ids ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'       => 'ta3lim_announcement',
				'post_status'     => 'publish',
				'post_parent__in' => $course_ids,
				'posts_per_page'  => $number,
				'orderby'         => 'date',
				'order'           => 'DESC',
			)
		);
	}

	/**
	 * Publishes an announcement and tells the students.
	 */
	public static function create() {
		check_admin_referer( 'ta3lim_announce', '_ta3lim_nonce' );
		$course = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$title  = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$text   = isset( $_POST['message'] ) ? wp_kses_post( wp_unslash( $_POST['message'] ) ) : '';
		$back   = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=ta3lim-announcements' );
		if ( 'ta3lim_course' !== get_post_type( $course ) || ! ta3lim_can_manage_course( $course ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ta3lim' ), 403 );
		}
		if ( '' === $title || '' === trim( wp_strip_all_tags( $text ) ) ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_done', 'empty', remove_query_arg( 'ta3lim_done', $back ) ) );
			exit;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'ta3lim_announcement',
				'post_status'  => 'publish',
				'post_parent'  => $course,
				'post_title'   => $title,
				'post_content' => $text,
				'post_author'  => get_current_user_id(),
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			global $wpdb;
			$table    = Enrollment::table();
			$students = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$table} WHERE course_id = %d AND status IN ('active','completed')", $course ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			Notifications::send(
				$students,
				'announcement',
				/* translators: 1: course title, 2: announcement title */
				sprintf( __( 'New announcement in “%1$s”: %2$s', 'ta3lim' ), get_the_title( $course ), $title ),
				ta3lim_dashboard_url( 'announcements' ),
				wp_strip_all_tags( $text )
			);
			do_action( 'ta3lim_announcement_published', $id, $course );
		}
		wp_safe_redirect( add_query_arg( 'ta3lim_done', 'announced', remove_query_arg( 'ta3lim_done', $back ) ) );
		exit;
	}

	/**
	 * Deletes an announcement.
	 */
	public static function delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'ta3lim_announce_delete_' . $id );
		$post = get_post( $id );
		if ( ! $post || 'ta3lim_announcement' !== $post->post_type || ! ta3lim_can_manage_course( (int) $post->post_parent ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ta3lim' ), 403 );
		}
		wp_delete_post( $id, true );
		wp_safe_redirect( admin_url( 'admin.php?page=ta3lim-announcements&ta3lim_done=deleted' ) );
		exit;
	}
}
