<?php
/**
 * The Ta3lim menu: a few lines, and tabs for the screens behind each of them.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Every screen stays registered under Ta3lim, so its address and its rights do not
 * change. Only the drawing of the menu does: the screens of a same subject are one
 * line, and show each other as tabs.
 */
class Menu {

	const COURSES = 'edit.php?post_type=ta3lim_course';
	const MODULES = 'edit-tags.php?taxonomy=ta3lim_course_cat&post_type=ta3lim_course';

	/**
	 * The screens the user may open, by slug (null until the menu is ready).
	 *
	 * @var array|null
	 */
	private static $allowed = null;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		// After WordPress has checked the right to open the page, before it draws the menu.
		add_action( 'admin_head', array( __CLASS__, 'shorten' ), 99 );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ), 20 );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ), 20 );
		add_action( 'all_admin_notices', array( __CLASS__, 'tabs' ), 1 );
	}

	/**
	 * The lines of the menu, each with the screens it holds.
	 *
	 * @return array[] Slug of the line => label, tabs (slug => label).
	 */
	public static function lines() {
		return array(
			'ta3lim'               => array(
				'label' => __( 'Home', 'ta3lim' ),
				'tabs'  => array(),
			),
			self::COURSES          => array(
				'label' => __( 'Courses', 'ta3lim' ),
				'tabs'  => array(
					self::COURSES                          => __( 'Courses', 'ta3lim' ),
					self::MODULES                          => __( 'Modules', 'ta3lim' ),
					'edit.php?post_type=ta3lim_lesson'     => __( 'Lessons', 'ta3lim' ),
					'edit.php?post_type=ta3lim_quiz'       => __( 'Quizzes', 'ta3lim' ),
					'edit.php?post_type=ta3lim_assignment' => __( 'Assignments', 'ta3lim' ),
				),
			),
			'ta3lim-students'      => array(
				'label' => __( 'Students', 'ta3lim' ),
				'tabs'  => array(
					'ta3lim-students'                   => __( 'Students', 'ta3lim' ),
					'edit.php?post_type=ta3lim_group'   => __( 'Groups', 'ta3lim' ),
					'edit.php?post_type=ta3lim_program' => __( 'Programmes', 'ta3lim' ),
					'ta3lim-instructors'                => __( 'Instructors', 'ta3lim' ),
				),
			),
			'ta3lim-grading'       => array(
				'label' => __( 'To grade', 'ta3lim' ),
				'tabs'  => array(
					'ta3lim-grading'     => __( 'To grade', 'ta3lim' ),
					'ta3lim-attempts'    => __( 'Handed-in quizzes', 'ta3lim' ),
					'ta3lim-assignments' => __( 'Handed-in assignments', 'ta3lim' ),
				),
			),
			'ta3lim-announcements' => array(
				'label' => __( 'Announcements', 'ta3lim' ),
				'tabs'  => array(),
			),
			'ta3lim-gradebook'     => array(
				'label' => __( 'Results', 'ta3lim' ),
				'tabs'  => array(
					'ta3lim-gradebook' => __( 'Gradebook', 'ta3lim' ),
					'ta3lim-reports'   => __( 'Reports', 'ta3lim' ),
				),
			),
			'ta3lim-settings'      => array(
				'label' => __( 'Settings', 'ta3lim' ),
				'tabs'  => array(
					'ta3lim-settings'    => __( 'Settings', 'ta3lim' ),
					'ta3lim-certificate' => __( 'Certificate', 'ta3lim' ),
					'ta3lim-import'      => __( 'Import', 'ta3lim' ),
				),
			),
		);
	}

	/**
	 * The line of the menu that holds a screen.
	 *
	 * @param string $slug Screen.
	 * @return string Slug of the line, or '' for a screen that is not ours.
	 */
	public static function line_of( $slug ) {
		// Tags have no tab of their own: they are reached from a course.
		if ( 0 === strpos( $slug, 'edit-tags.php?taxonomy=ta3lim_course_tag' ) ) {
			return self::COURSES;
		}
		foreach ( self::lines() as $line => $data ) {
			if ( $line === $slug || isset( $data['tabs'][ $slug ] ) ) {
				return $line;
			}
		}
		return '';
	}

	/**
	 * The slug of the screen on display.
	 *
	 * @return string
	 */
	private static function current() {
		global $plugin_page;
		if ( $plugin_page ) {
			return (string) $plugin_page;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return '';
		}
		if ( $screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=ta3lim_course';
		}
		return $screen->post_type ? 'edit.php?post_type=' . $screen->post_type : '';
	}

	/**
	 * Draws the short menu: our lines first, then what other plugins added under Ta3lim.
	 */
	public static function shorten() {
		global $submenu;
		if ( empty( $submenu['ta3lim'] ) || null !== self::$allowed ) {
			return;
		}
		$items = array();
		foreach ( $submenu['ta3lim'] as $item ) {
			$items[ html_entity_decode( $item[2] ) ] = $item;
		}
		self::$allowed = $items;
		$menu          = array();
		$lines         = self::lines();
		if ( Admin::follows_only() ) {
			// No course: nothing to grade, to announce or to report.
			$lines = array_intersect_key( $lines, array_flip( array( 'ta3lim', 'ta3lim-students' ) ) );
		}
		foreach ( $lines as $slug => $line ) {
			if ( isset( $items[ $slug ] ) ) {
				$item    = $items[ $slug ];
				$item[0] = $line['label'] . ( 'ta3lim-grading' === $slug ? Grading::bubble() : '' );
				$menu[]  = $item;
			}
		}
		foreach ( $items as $slug => $item ) {
			if ( ! self::line_of( $slug ) ) {
				$menu[] = $item;
			}
		}
		$submenu['ta3lim'] = $menu; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- only the drawing of our own menu.
	}

	/**
	 * Keeps the Ta3lim menu open on all its screens.
	 *
	 * @param string $file Parent file.
	 * @return string
	 */
	public static function parent_file( $file ) {
		return self::line_of( self::current() ) ? 'ta3lim' : $file;
	}

	/**
	 * Lights the line that holds the screen on display.
	 *
	 * @param string|null $file Submenu file.
	 * @return string|null
	 */
	public static function submenu_file( $file ) {
		$line = self::line_of( self::current() );
		return $line ? $line : $file;
	}

	/**
	 * The tabs, above the title of the screen.
	 */
	public static function tabs() {
		$screen  = get_current_screen();
		$current = self::current();
		$line    = self::line_of( $current );
		if ( ! $line || ! $screen || $screen->is_block_editor() || null === self::$allowed ) {
			return;
		}
		$lines = self::lines();
		$tabs  = array_intersect_key( $lines[ $line ]['tabs'], self::$allowed );
		if ( count( $tabs ) < 2 ) {
			return;
		}
		echo '<nav class="nav-tab-wrapper ta3lim-tabs" aria-label="' . esc_attr( $lines[ $line ]['label'] ) . '">';
		foreach ( $tabs as $slug => $label ) {
			$url = admin_url( false === strpos( $slug, '.php' ) ? 'admin.php?page=' . $slug : $slug );
			printf(
				'<a class="nav-tab%s" href="%s"%s>%s</a>',
				$slug === $current ? ' nav-tab-active' : '',
				esc_url( $url ),
				$slug === $current ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		if ( 'ta3lim-students' === $line && \Ta3lim\Students::can_use( get_current_user_id() ) ) {
			printf( '<a class="nav-tab" href="%s">%s</a>', esc_url( \Ta3lim\Students::url() ), esc_html__( 'Student records', 'ta3lim' ) );
		}
		echo '</nav>';
	}
}
