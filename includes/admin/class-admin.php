<?php
/**
 * Admin menu, assets and list columns.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Enrollment;
use Ta3lim\Quiz;

defined( 'ABSPATH' ) || exit;

/**
 * Admin glue.
 */
class Admin {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'submenus' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_ta3lim_course_posts_columns', array( __CLASS__, 'course_columns' ) );
		add_action( 'manage_ta3lim_course_posts_custom_column', array( __CLASS__, 'course_column' ), 10, 2 );
		add_filter( 'manage_ta3lim_lesson_posts_columns', array( __CLASS__, 'item_columns' ) );
		add_filter( 'manage_ta3lim_quiz_posts_columns', array( __CLASS__, 'item_columns' ) );
		add_action( 'manage_ta3lim_lesson_posts_custom_column', array( __CLASS__, 'item_column' ), 10, 2 );
		add_action( 'manage_ta3lim_quiz_posts_custom_column', array( __CLASS__, 'item_column' ), 10, 2 );
		add_filter( 'manage_ta3lim_assignment_posts_columns', array( __CLASS__, 'item_columns' ) );
		add_action( 'manage_ta3lim_assignment_posts_custom_column', array( __CLASS__, 'item_column' ), 10, 2 );
		add_action( 'pre_get_posts', array( __CLASS__, 'own_content_only' ) );
		add_filter( 'ajax_query_attachments_args', array( __CLASS__, 'own_media' ) );
		add_filter( 'wp_count_posts', array( __CLASS__, 'own_counts' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( TA3LIM_FILE ), array( __CLASS__, 'plugin_links' ) );
	}

	/**
	 * Top-level menu (the post types add themselves under it).
	 */
	public static function menu() {
		add_menu_page( 'Ta3lim', 'Ta3lim', 'edit_ta3lim_courses', 'ta3lim', array( 'Ta3lim\\Admin\\Pages', 'overview' ), self::menu_icon(), 26 );
		add_submenu_page( 'ta3lim', __( 'Home', 'ta3lim' ), __( 'Home', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim', array( 'Ta3lim\\Admin\\Pages', 'overview' ) );
	}

	/**
	 * The menu icon: the hoopoe's head in one color, which WordPress paints in
	 * the colors of the admin scheme.
	 *
	 * @return string
	 */
	public static function menu_icon() {
		$svg = file_get_contents( TA3LIM_DIR . 'assets/img/menu-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the plugin.
		return $svg ? 'data:image/svg+xml;base64,' . base64_encode( trim( $svg ) ) : 'dashicons-welcome-learn-more'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress takes SVG menu icons this way.
	}

	/**
	 * Pages after the post types. The menu itself is drawn by Menu: a page registered
	 * here shows in it only through one of the lines of Menu::lines().
	 */
	public static function submenus() {
		add_submenu_page( 'ta3lim', __( 'Modules', 'ta3lim' ), __( 'Modules', 'ta3lim' ), 'manage_ta3lim', 'edit-tags.php?taxonomy=ta3lim_course_cat&post_type=ta3lim_course' );
		add_submenu_page( 'ta3lim', __( 'Students', 'ta3lim' ), __( 'Students', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-students', array( 'Ta3lim\\Admin\\Pages', 'students' ) );
		add_submenu_page( 'ta3lim', __( 'To grade', 'ta3lim' ), __( 'To grade', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-grading', array( 'Ta3lim\\Admin\\Grading', 'page' ) );
		add_submenu_page( 'ta3lim', __( 'Handed-in quizzes', 'ta3lim' ), __( 'Handed-in quizzes', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-attempts', array( 'Ta3lim\\Admin\\Pages', 'attempts' ) );
		add_submenu_page( 'ta3lim', __( 'Handed-in assignments', 'ta3lim' ), __( 'Handed-in assignments', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-assignments', array( 'Ta3lim\\Admin\\Learning', 'assignments' ) );
		add_submenu_page( 'ta3lim', __( 'Announcements', 'ta3lim' ), __( 'Announcements', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-announcements', array( 'Ta3lim\\Admin\\Learning', 'announcements' ) );
		add_submenu_page( 'ta3lim', __( 'Gradebook', 'ta3lim' ), __( 'Gradebook', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-gradebook', array( 'Ta3lim\\Admin\\Learning', 'gradebook' ) );
		add_submenu_page( 'ta3lim', __( 'Reports', 'ta3lim' ), __( 'Reports', 'ta3lim' ), 'edit_ta3lim_courses', 'ta3lim-reports', array( 'Ta3lim\\Admin\\Learning', 'reports' ) );
		add_submenu_page( 'ta3lim', __( 'Certificate', 'ta3lim' ), __( 'Certificate', 'ta3lim' ), 'manage_ta3lim', 'ta3lim-certificate', array( 'Ta3lim\\Admin\\Certificates', 'page' ) );
		add_submenu_page( 'ta3lim', __( 'Instructors', 'ta3lim' ), __( 'Instructors', 'ta3lim' ), 'manage_ta3lim', 'ta3lim-instructors', array( 'Ta3lim\\Admin\\Pages', 'instructors' ) );
		add_submenu_page( 'ta3lim', __( 'Settings', 'ta3lim' ), __( 'Settings', 'ta3lim' ), 'manage_ta3lim', 'ta3lim-settings', array( 'Ta3lim\\Admin\\Settings', 'page' ) );
	}

	/**
	 * IDs of the posts the current user may manage (null = all of them).
	 *
	 * @param string $post_type Post type.
	 * @return int[]|null
	 */
	public static function my_ids( $post_type ) {
		if ( current_user_can( 'edit_others_ta3lim_courses' ) ) {
			return null;
		}
		return \Ta3lim\Instructors::manageable_ids( get_current_user_id(), $post_type );
	}

	/**
	 * Instructors only see their own courses, lessons and quizzes in the lists.
	 *
	 * @param \WP_Query $query Query.
	 */
	public static function own_content_only( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || current_user_can( 'edit_others_ta3lim_courses' ) ) {
			return;
		}
		$type = $query->get( 'post_type' );
		if ( 'attachment' === $type && \Ta3lim\Roles::is_instructor( get_current_user_id() ) && ! current_user_can( 'edit_others_posts' ) ) {
			$query->set( 'author', get_current_user_id() );
			return;
		}
		if ( is_string( $type ) && in_array( $type, array_merge( array( 'ta3lim_course' ), ta3lim_item_types() ), true ) ) {
			$ids = self::my_ids( $type );
			$query->set( 'post__in', $ids ? $ids : array( 0 ) );
		}
	}

	/**
	 * In the media library, an instructor finds their own files, not those of the
	 * whole site.
	 *
	 * @param array $query Query of the library.
	 * @return array
	 */
	public static function own_media( $query ) {
		if ( \Ta3lim\Roles::is_instructor( get_current_user_id() ) && ! current_user_can( 'edit_others_ta3lim_courses' ) && ! current_user_can( 'edit_others_posts' ) ) {
			$query['author'] = get_current_user_id();
		}
		return $query;
	}

	/**
	 * The numbers above these lists ("All (3)") count the same courses, lessons and
	 * quizzes as the lists.
	 *
	 * @param object $counts Number of posts by status.
	 * @param string $type   Post type.
	 * @return object
	 */
	public static function own_counts( $counts, $type ) {
		$screen = is_admin() && function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit' !== $screen->base || current_user_can( 'edit_others_ta3lim_courses' ) || ! in_array( $type, array_merge( array( 'ta3lim_course' ), ta3lim_item_types() ), true ) ) {
			return $counts;
		}
		$own = (object) array_fill_keys( array_keys( (array) $counts ), 0 );
		foreach ( (array) self::my_ids( $type ) as $id ) {
			$status         = get_post_status( $id );
			$own->{$status} = ( isset( $own->{$status} ) ? $own->{$status} : 0 ) + 1;
		}
		return $own;
	}

	/**
	 * Does the current user follow the students without teaching a course of their
	 * own? In a team, such an instructor only needs the screens about the students.
	 *
	 * @return bool
	 */
	public static function follows_only() {
		return ta3lim_instructors_read() && ! current_user_can( 'edit_others_ta3lim_courses' ) && ! self::my_ids( 'ta3lim_course' );
	}

	/**
	 * Scripts and styles of our screens.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		$screen = get_current_screen();
		$ours   = $screen && ( in_array( $screen->post_type, array_merge( array( 'ta3lim_course', \Ta3lim\Groups::TYPE, \Ta3lim\Programs::TYPE ), ta3lim_item_types() ), true ) || false !== strpos( $hook, 'ta3lim' ) );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'ta3lim-admin', TA3LIM_URL . 'assets/css/admin.css', array(), TA3LIM_VERSION );

		if ( 'post' !== $screen->base ) {
			return;
		}
		if ( in_array( $screen->post_type, array( 'ta3lim_lesson', 'ta3lim_assignment' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'ta3lim-files', TA3LIM_URL . 'assets/js/files.js', array( 'jquery' ), TA3LIM_VERSION, true );
			wp_localize_script(
				'ta3lim-files',
				'ta3limFiles',
				array(
					'title'  => __( 'Files for this step', 'ta3lim' ),
					'button' => __( 'Attach', 'ta3lim' ),
					'remove' => __( 'Remove', 'ta3lim' ),
				)
			);
		}
		if ( 'ta3lim_course' === $screen->post_type ) {
			wp_enqueue_script( 'ta3lim-course-screen', TA3LIM_URL . 'assets/js/course-screen.js', array( 'wp-data', 'wp-dom-ready', 'wp-preferences' ), TA3LIM_VERSION, true );
			wp_enqueue_script( 'ta3lim-builder', TA3LIM_URL . 'assets/js/builder.js', array(), TA3LIM_VERSION, true );
			wp_localize_script(
				'ta3lim-builder',
				'ta3limBuilder',
				array(
					'rest'  => esc_url_raw( rest_url( 'ta3lim/v1/items' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
					'i18n'  => array(
						'topic'        => __( 'Topic', 'ta3lim' ),
						'newTopic'     => __( 'New topic', 'ta3lim' ),
						'topicTitle'   => __( 'Topic title', 'ta3lim' ),
						'summary'      => __( 'Short summary (optional)', 'ta3lim' ),
						'addLesson'    => __( 'Add a lesson', 'ta3lim' ),
						'addQuiz'      => __( 'Add a quiz', 'ta3lim' ),
						'addAssignment' => __( 'Add an assignment', 'ta3lim' ),
						'lessonTitle'  => __( 'Title of the new lesson', 'ta3lim' ),
						'quizTitle'    => __( 'Title of the new quiz', 'ta3lim' ),
						'assignmentTitle' => __( 'Title of the new assignment', 'ta3lim' ),
						'assignment'   => __( 'Assignment', 'ta3lim' ),
						'create'       => __( 'Create', 'ta3lim' ),
						'cancel'       => __( 'Cancel', 'ta3lim' ),
						'lesson'       => __( 'Lesson', 'ta3lim' ),
						'quiz'         => __( 'Quiz', 'ta3lim' ),
						'edit'         => __( 'Edit', 'ta3lim' ),
						'remove'       => __( 'Remove from the course', 'ta3lim' ),
						'removeTopic'  => __( 'Delete this topic', 'ta3lim' ),
						'confirmTopic' => __( 'Delete this topic? Its lessons and quizzes stay in the site, outside the course.', 'ta3lim' ),
						'up'           => __( 'Move up', 'ta3lim' ),
						'down'         => __( 'Move down', 'ta3lim' ),
						'draft'        => __( 'Draft', 'ta3lim' ),
						'empty'        => __( 'Drop lessons and quizzes here, or add new ones.', 'ta3lim' ),
						'loose'        => __( 'Linked to this course but not in the curriculum:', 'ta3lim' ),
						'add'          => __( 'Add', 'ta3lim' ),
						'error'        => __( 'It could not be created. Save the course first, then try again.', 'ta3lim' ),
					),
				)
			);
		}
		if ( 'ta3lim_quiz' === $screen->post_type ) {
			wp_enqueue_media();
			wp_enqueue_script( 'ta3lim-quiz-editor', TA3LIM_URL . 'assets/js/quiz-editor.js', array(), TA3LIM_VERSION, true );
			wp_localize_script(
				'ta3lim-quiz-editor',
				'ta3limQuiz',
				array(
					'types' => Quiz::type_labels(),
					'i18n'  => array(
						'question'    => __( 'Question', 'ta3lim' ),
						'text'        => __( 'Question text', 'ta3lim' ),
						'points'      => __( 'Points', 'ta3lim' ),
						'type'        => __( 'Type', 'ta3lim' ),
						'answers'     => __( 'Answers (tick the right ones)', 'ta3lim' ),
						'answer'      => __( 'Answer', 'ta3lim' ),
						'addAnswer'   => __( 'Add an answer', 'ta3lim' ),
						'accepted'    => __( 'Accepted answers, one per line (case and accents are ignored)', 'ta3lim' ),
						'openHelp'    => __( 'The student writes freely. You grade it in Ta3lim > To grade.', 'ta3lim' ),
						'trueRight'   => __( 'The right answer is True', 'ta3lim' ),
						'falseRight'  => __( 'The right answer is False', 'ta3lim' ),
						'explanation' => __( 'Explanation shown after the quiz (optional)', 'ta3lim' ),
						'add'         => __( 'Add a question', 'ta3lim' ),
						'remove'      => __( 'Delete', 'ta3lim' ),
						'confirm'     => __( 'Delete this question?', 'ta3lim' ),
						'duplicate'   => __( 'Duplicate', 'ta3lim' ),
						'up'          => __( 'Move up', 'ta3lim' ),
						'down'        => __( 'Move down', 'ta3lim' ),
						'none'        => __( 'No questions yet. Add the first one.', 'ta3lim' ),
						'export'      => __( 'Export the questions', 'ta3lim' ),
						'import'      => __( 'Import questions', 'ta3lim' ),
						'imported'    => __( 'Questions added. Save the quiz to keep them.', 'ta3lim' ),
						'badFile'     => __( 'This file is not a Ta3lim quiz export.', 'ta3lim' ),
						'image'       => __( 'Image', 'ta3lim' ),
						'chooseImage' => __( 'Choose an image', 'ta3lim' ),
						'removeImage' => __( 'Remove the image', 'ta3lim' ),
						'pairs'       => __( 'Each item and its match (the matches are shuffled for the student)', 'ta3lim' ),
						'item'        => __( 'Item', 'ta3lim' ),
						'match'       => __( 'Match', 'ta3lim' ),
						'addPair'     => __( 'Add a pair', 'ta3lim' ),
						'items'       => __( 'The items in the right order (they are shuffled for the student)', 'ta3lim' ),
						'addItem'     => __( 'Add an item', 'ta3lim' ),
					),
				)
			);
		}
	}

	/**
	 * Course list columns.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function course_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['ta3lim_steps']    = __( 'Steps', 'ta3lim' );
				$new['ta3lim_students'] = __( 'Students', 'ta3lim' );
			}
		}
		return $new;
	}

	/**
	 * Course list cells.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Course.
	 */
	public static function course_column( $column, $post_id ) {
		if ( 'ta3lim_steps' === $column ) {
			echo (int) count( ta3lim_course_items( $post_id, false ) );
		} elseif ( 'ta3lim_students' === $column ) {
			$n = Enrollment::count_students( $post_id );
			printf( '<a href="%s">%d</a>', esc_url( admin_url( 'admin.php?page=ta3lim-students&course=' . $post_id ) ), (int) $n );
		}
	}

	/**
	 * Lesson and quiz list columns.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function item_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['ta3lim_course'] = __( 'Course', 'ta3lim' );
			}
		}
		return $new;
	}

	/**
	 * Lesson and quiz list cells.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Item.
	 */
	public static function item_column( $column, $post_id ) {
		if ( 'ta3lim_course' !== $column ) {
			return;
		}
		$course = ta3lim_item_course( $post_id );
		if ( $course && get_post( $course ) ) {
			printf( '<a href="%s">%s</a>', esc_url( (string) get_edit_post_link( $course ) ), esc_html( get_the_title( $course ) ) );
		} else {
			echo '<span aria-hidden="true">—</span>';
		}
	}

	/**
	 * "Settings" link on the plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function plugin_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=ta3lim-settings' ) ) . '">' . esc_html__( 'Settings', 'ta3lim' ) . '</a>' );
		return $links;
	}

	/**
	 * Courses the current user can attach lessons and quizzes to.
	 *
	 * @return \WP_Post[]
	 */
	public static function editable_courses() {
		$args = array(
			'post_type'      => 'ta3lim_course',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 500,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);
		if ( ! current_user_can( 'edit_others_ta3lim_courses' ) ) {
			$ids              = \Ta3lim\Instructors::course_ids( get_current_user_id() );
			$args['post__in'] = $ids ? $ids : array( 0 );
		}
		return get_posts( $args );
	}

	/**
	 * A <select> of courses.
	 *
	 * @param string $name     Field name.
	 * @param int    $selected Selected course.
	 */
	public static function course_select( $name, $selected ) {
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" class="widefat">';
		echo '<option value="0">' . esc_html__( '— No course —', 'ta3lim' ) . '</option>';
		foreach ( self::editable_courses() as $course ) {
			printf( '<option value="%d" %s>%s</option>', (int) $course->ID, selected( (int) $selected, (int) $course->ID, false ), esc_html( get_the_title( $course ) ) );
		}
		echo '</select>';
	}
}
