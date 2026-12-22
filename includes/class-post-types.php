<?php
/**
 * Courses, lessons, quizzes and course categories.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the content types.
 */
class Post_Types {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'transition_post_status', array( __CLASS__, 'publish_items_with_course' ), 10, 3 );
		add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'classic_editor_for_quiz' ), 10, 2 );
	}

	/**
	 * Registers everything.
	 */
	public static function register() {
		$caps = array( 'ta3lim_course', 'ta3lim_courses' );

		register_post_type(
			'ta3lim_course',
			array(
				'labels'          => array(
					'name'               => __( 'Courses', 'ta3lim' ),
					'singular_name'      => __( 'Course', 'ta3lim' ),
					'add_new'            => __( 'Add course', 'ta3lim' ),
					'add_new_item'       => __( 'Add a new course', 'ta3lim' ),
					'edit_item'          => __( 'Edit course', 'ta3lim' ),
					'view_item'          => __( 'View course', 'ta3lim' ),
					'all_items'          => __( 'Courses', 'ta3lim' ),
					'search_items'       => __( 'Search courses', 'ta3lim' ),
					'not_found'          => __( 'No courses found.', 'ta3lim' ),
					'not_found_in_trash' => __( 'No courses found in Trash.', 'ta3lim' ),
				),
				'public'          => true,
				'show_in_rest'    => true,
				'show_in_menu'    => 'ta3lim',
				'has_archive'     => false,
				'rewrite'         => array( 'slug' => 'course', 'with_front' => false ),
				// page-attributes: the "Order" field, which sets the place of the course in a learning path.
				'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'page-attributes' ),
				'capability_type' => $caps,
				'map_meta_cap'    => true,
				'menu_icon'       => 'dashicons-welcome-learn-more',
			)
		);

		register_post_type(
			'ta3lim_lesson',
			array(
				'labels'              => array(
					'name'          => __( 'Lessons', 'ta3lim' ),
					'singular_name' => __( 'Lesson', 'ta3lim' ),
					'add_new_item'  => __( 'Add a new lesson', 'ta3lim' ),
					'edit_item'     => __( 'Edit lesson', 'ta3lim' ),
					'view_item'     => __( 'View lesson', 'ta3lim' ),
					'all_items'     => __( 'Lessons', 'ta3lim' ),
					'not_found'     => __( 'No lessons found.', 'ta3lim' ),
				),
				'public'              => true,
				'exclude_from_search' => true,
				'show_in_rest'        => true,
				'show_in_menu'        => 'ta3lim',
				'show_in_nav_menus'   => false,
				'rewrite'             => array( 'slug' => 'lesson', 'with_front' => false ),
				'supports'            => array( 'title', 'editor', 'thumbnail', 'author', 'revisions' ),
				'capability_type'     => $caps,
				'map_meta_cap'        => true,
			)
		);

		register_post_type(
			'ta3lim_quiz',
			array(
				'labels'              => array(
					'name'          => __( 'Quizzes', 'ta3lim' ),
					'singular_name' => __( 'Quiz', 'ta3lim' ),
					'add_new_item'  => __( 'Add a new quiz', 'ta3lim' ),
					'edit_item'     => __( 'Edit quiz', 'ta3lim' ),
					'view_item'     => __( 'View quiz', 'ta3lim' ),
					'all_items'     => __( 'Quizzes', 'ta3lim' ),
					'not_found'     => __( 'No quizzes found.', 'ta3lim' ),
				),
				'public'              => true,
				'exclude_from_search' => true,
				'show_in_rest'        => true,
				'show_in_menu'        => 'ta3lim',
				'show_in_nav_menus'   => false,
				'rewrite'             => array( 'slug' => 'quiz', 'with_front' => false ),
				'supports'            => array( 'title', 'editor', 'author' ),
				'capability_type'     => $caps,
				'map_meta_cap'        => true,
			)
		);

		register_post_type(
			'ta3lim_assignment',
			array(
				'labels'              => array(
					'name'          => __( 'Assignments', 'ta3lim' ),
					'singular_name' => __( 'Assignment', 'ta3lim' ),
					'add_new_item'  => __( 'Add a new assignment', 'ta3lim' ),
					'edit_item'     => __( 'Edit assignment', 'ta3lim' ),
					'view_item'     => __( 'View assignment', 'ta3lim' ),
					'all_items'     => __( 'Assignments', 'ta3lim' ),
					'not_found'     => __( 'No assignments found.', 'ta3lim' ),
				),
				'public'              => true,
				'exclude_from_search' => true,
				'show_in_rest'        => true,
				'show_in_menu'        => 'ta3lim',
				'show_in_nav_menus'   => false,
				'rewrite'             => array( 'slug' => 'assignment', 'with_front' => false ),
				'supports'            => array( 'title', 'editor', 'author', 'revisions' ),
				'capability_type'     => $caps,
				'map_meta_cap'        => true,
			)
		);

		// Announcements live inside their course: no page of their own.
		register_post_type(
			'ta3lim_announcement',
			array(
				'labels'          => array(
					'name'          => __( 'Announcements', 'ta3lim' ),
					'singular_name' => __( 'Announcement', 'ta3lim' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'supports'        => array( 'title', 'editor', 'author' ),
				'capability_type' => $caps,
				'map_meta_cap'    => true,
			)
		);

		$tax_caps = array(
			'manage_terms' => 'manage_ta3lim',
			'edit_terms'   => 'manage_ta3lim',
			'delete_terms' => 'manage_ta3lim',
			'assign_terms' => 'edit_ta3lim_courses',
		);

		register_taxonomy(
			'ta3lim_course_cat',
			'ta3lim_course',
			array(
				'labels'            => array(
					'name'          => __( 'Modules', 'ta3lim' ),
					'singular_name' => __( 'Module', 'ta3lim' ),
					'add_new_item'  => __( 'Add a module', 'ta3lim' ),
					'edit_item'     => __( 'Edit the module', 'ta3lim' ),
					'update_item'   => __( 'Update the module', 'ta3lim' ),
					'parent_item'   => __( 'Parent module', 'ta3lim' ),
					'search_items'  => __( 'Search modules', 'ta3lim' ),
					'not_found'     => __( 'No modules yet.', 'ta3lim' ),
					'back_to_items' => __( 'Back to the modules', 'ta3lim' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'course-category', 'with_front' => false ),
				'capabilities'      => $tax_caps,
			)
		);

		register_taxonomy(
			'ta3lim_course_tag',
			'ta3lim_course',
			array(
				'labels'       => array(
					'name'          => __( 'Course tags', 'ta3lim' ),
					'singular_name' => __( 'Course tag', 'ta3lim' ),
				),
				'hierarchical' => false,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'course-tag', 'with_front' => false ),
				'capabilities' => $tax_caps,
			)
		);
	}

	/**
	 * When a course goes live, its draft lessons and quizzes go live with it.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 */
	public static function publish_items_with_course( $new_status, $old_status, $post ) {
		if ( 'ta3lim_course' !== $post->post_type || 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		foreach ( ta3lim_course_items( $post->ID, false ) as $item_id ) {
			if ( 'draft' === get_post_status( $item_id ) ) {
				wp_update_post( array( 'ID' => $item_id, 'post_status' => 'publish' ) );
			}
		}
	}

	/**
	 * Quizzes use the classic editor: the question editor needs room.
	 *
	 * @param bool   $use       Default.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function classic_editor_for_quiz( $use, $post_type ) {
		return 'ta3lim_quiz' === $post_type ? false : $use;
	}
}
