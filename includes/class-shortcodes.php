<?php
/**
 * Shortcodes: [ta3lim_courses] and [ta3lim_dashboard].
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Course catalog and learning dashboard.
 */
class Shortcodes {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_shortcode( 'ta3lim_courses', array( __CLASS__, 'courses' ) );
		add_shortcode( 'ta3lim_dashboard', array( __CLASS__, 'dashboard' ) );
	}

	/**
	 * Course catalog.
	 *
	 * Attributes: per_page, category (slug), orderby (date, title, menu_order), search (yes/no).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function courses( $atts ) {
		wp_enqueue_style( 'ta3lim' );
		$atts = shortcode_atts(
			array(
				'per_page' => ta3lim_option( 'courses_per_page' ),
				'category' => '',
				'orderby'  => 'date',
				'search'   => 'yes',
			),
			$atts,
			'ta3lim_courses'
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public filters.
		$page   = isset( $_GET['ta3lim_page'] ) ? max( 1, absint( $_GET['ta3lim_page'] ) ) : 1;
		$search = isset( $_GET['ta3lim_s'] ) ? sanitize_text_field( wp_unslash( $_GET['ta3lim_s'] ) ) : '';
		$cat    = isset( $_GET['ta3lim_cat'] ) ? sanitize_title( wp_unslash( $_GET['ta3lim_cat'] ) ) : sanitize_title( $atts['category'] );
		// phpcs:enable
		$query_args = array(
			'post_type'      => 'ta3lim_course',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 100, absint( $atts['per_page'] ) ) ),
			'paged'          => $page,
			'orderby'        => in_array( $atts['orderby'], array( 'date', 'title', 'menu_order' ), true ) ? $atts['orderby'] : 'date',
			'order'          => 'title' === $atts['orderby'] ? 'ASC' : 'DESC',
		);
		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}
		if ( '' !== $cat ) {
			$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'ta3lim_course_cat',
					'field'    => 'slug',
					'terms'    => $cat,
				),
			);
		}
		$query = new \WP_Query( $query_args );

		return ta3lim_template(
			'courses',
			array(
				'query'      => $query,
				'page'       => $page,
				'search'     => $search,
				'category'   => $cat,
				'filters'    => 'no' !== $atts['search'],
				'categories' => get_terms( array( 'taxonomy' => 'ta3lim_course_cat', 'hide_empty' => true ) ),
			)
		);
	}

	/**
	 * Learning dashboard (students and instructors).
	 *
	 * @return string
	 */
	public static function dashboard() {
		wp_enqueue_style( 'ta3lim' );
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return ta3lim_template( 'dashboard-login', array() );
		}
		$unread = Notifications::unread( $user_id );
		$tabs   = array(
			'overview'      => __( 'Overview', 'ta3lim' ),
			'courses'       => __( 'My courses', 'ta3lim' ),
			'quizzes'       => __( 'Quiz attempts', 'ta3lim' ),
			'grades'        => __( 'Grades', 'ta3lim' ),
			'calendar'      => __( 'Calendar', 'ta3lim' ),
			'announcements' => __( 'Announcements', 'ta3lim' ),
			'certificates'  => __( 'Certificates', 'ta3lim' ),
		);
		if ( ta3lim_option( 'wishlist' ) ) {
			$tabs['wishlist'] = __( 'Wishlist', 'ta3lim' );
		}
		/* translators: %d: number of unread notifications */
		$tabs['notifications'] = $unread ? sprintf( __( 'Notifications (%d)', 'ta3lim' ), $unread ) : __( 'Notifications', 'ta3lim' );
		if ( Coaching::count_for_student( $user_id ) ) {
			$coach_new     = Coaching::unread( $user_id );
			$tabs['coach'] = $coach_new
				/* translators: %d: number of new messages */
				? sprintf( __( 'From my instructors (%d)', 'ta3lim' ), $coach_new )
				: __( 'From my instructors', 'ta3lim' );
		}
		$teacher               = Roles::is_instructor( $user_id );
		if ( $teacher ) {
			$tabs['teaching'] = __( 'Teaching', 'ta3lim' );
			if ( ta3lim_option( 'discussions' ) ) {
				$tabs['questions'] = __( 'Questions', 'ta3lim' );
			}
		} elseif ( ta3lim_option( 'allow_applications' ) ) {
			$tabs['teach'] = __( 'Become an instructor', 'ta3lim' );
		}
		$tabs = apply_filters( 'ta3lim_dashboard_tabs', $tabs, $user_id );
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'overview';
		}

		$enrollments = Enrollment::user_courses( $user_id );
		$data        = array(
			'tabs'         => $tabs,
			'tab'          => $tab,
			'user'         => wp_get_current_user(),
			'enrollments'  => $enrollments,
			'certificates' => Certificate::for_user( $user_id ),
			'teacher'      => $teacher,
		);
		if ( 'quizzes' === $tab ) {
			$data['attempts'] = Quiz::query( array( 'user_id' => $user_id, 'limit' => 100 ) );
		}
		$course_ids = wp_list_pluck( $enrollments, 'course_id' );
		if ( 'grades' === $tab ) {
			$data['grades'] = array();
			foreach ( $course_ids as $course ) {
				if ( Gradebook::graded_items( (int) $course ) ) {
					$data['grades'][ (int) $course ] = Gradebook::course( $user_id, (int) $course, true );
				}
			}
		}
		if ( 'calendar' === $tab ) {
			$data['events'] = Calendar::events( $user_id );
		}
		if ( 'announcements' === $tab ) {
			$data['announcements'] = Announcements::for_courses( $course_ids, 30 );
		}
		if ( 'wishlist' === $tab ) {
			$data['wishlist'] = Wishlist::get( $user_id );
		}
		if ( 'notifications' === $tab ) {
			$data['notifications'] = Notifications::for_user( $user_id, 50 );
			Notifications::mark_read( $user_id );
		}
		if ( 'coach' === $tab ) {
			$data['coach'] = Coaching::rows( $user_id, array( 'message', 'challenge', 'badge' ), 100 );
			Coaching::mark_read( $user_id );
		}
		if ( 'questions' === $tab ) {
			$data['questions'] = Discussions::for_instructor( $user_id, true, 50 );
		}
		if ( 'teaching' === $tab ) {
			$taught           = Instructors::course_ids( $user_id );
			$data['teaching'] = $taught ? get_posts(
				array(
					'post_type'      => 'ta3lim_course',
					'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
					'post__in'       => $taught,
					'posts_per_page' => 100,
				)
			) : array();
			$data['stats']    = Reports::instructor( $taught );
			$quiz_ids         = Instructors::manageable_ids( $user_id, 'ta3lim_quiz' );
			$data['pending']  = $quiz_ids ? Quiz::query( array( 'status' => 'pending', 'quiz_ids' => $quiz_ids, 'limit' => 20 ) ) : array();
			$assignment_ids   = Instructors::manageable_ids( $user_id, 'ta3lim_assignment' );
			$data['to_grade'] = $assignment_ids ? Assignments::query( array( 'status' => 'submitted', 'assignment_ids' => $assignment_ids, 'limit' => 50 ) ) : array();
		}
		if ( 'teach' === $tab ) {
			$data['application'] = get_user_meta( $user_id, '_ta3lim_instructor_application', true );
		}
		return ta3lim_template( 'dashboard', $data );
	}
}
