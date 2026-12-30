<?php
/**
 * Student records for instructors: the list of their students, and one page per
 * student with their whole path, their quizzes and their time.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Two addresses, outside the pages of the site:
 * /instructor/ (the list) and /instructor/student/<id>/ (one record).
 * Rights are checked on the server: an administrator reads every student, an
 * instructor the students of their groups, nobody else anything.
 */
class Students {

	const VAR_VIEW = 'ta3lim_students';
	const VAR_ID   = 'ta3lim_student';
	const INACTIVE = 7;   // Days without activity: "inactive".
	const LOW      = 50;  // Quiz average under this: "struggling".

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'rules' ), 11 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 1 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ) );
		add_action( 'admin_post_ta3lim_publish_results', array( __CLASS__, 'publish_results' ) );
		add_action( 'admin_post_ta3lim_extra_time', array( __CLASS__, 'save_extra_time' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 80 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'admin_bar_style' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_bar_style' ) );
		add_filter( 'user_row_actions', array( __CLASS__, 'user_row_action' ), 10, 2 );
	}

	/**
	 * "My students" in the toolbar, on the site and in the admin.
	 *
	 * @param \WP_Admin_Bar $bar Toolbar.
	 */
	public static function admin_bar( $bar ) {
		if ( ! is_admin_bar_showing() || ! self::can_use( get_current_user_id() ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'ta3lim-students',
				'title' => '<span class="ab-icon dashicons dashicons-groups" aria-hidden="true" style="top:2px"></span><span class="ab-label">' . esc_html__( 'My students', 'ta3lim' ) . '</span>',
				'href'  => self::url(),
			)
		);
	}

	/**
	 * On a phone WordPress hides the toolbar items it does not know: keep "My students", as an icon.
	 */
	public static function admin_bar_style() {
		if ( ! is_admin_bar_showing() || ! self::can_use( get_current_user_id() ) ) {
			return;
		}
		wp_add_inline_style(
			'admin-bar',
			'@media screen and (max-width:782px){#wpadminbar li#wp-admin-bar-ta3lim-students{display:block}#wpadminbar #wp-admin-bar-ta3lim-students>.ab-item{width:52px;padding:0;text-align:center}#wpadminbar #wp-admin-bar-ta3lim-students .ab-icon{margin:0;padding:0;width:52px;height:46px;font:normal 32px/46px dashicons!important;top:0!important}#wpadminbar #wp-admin-bar-ta3lim-students .ab-label{display:none}}'
		);
	}

	/**
	 * "Record" under a student's name, in Users.
	 *
	 * @param string[] $actions Row links.
	 * @param \WP_User $user    User of the row.
	 * @return string[]
	 */
	public static function user_row_action( $actions, $user ) {
		if ( self::can_view( get_current_user_id(), $user->ID ) ) {
			$actions['ta3lim_record'] = sprintf( '<a href="%s">%s</a>', esc_url( self::url( $user->ID ) ), esc_html__( 'Record', 'ta3lim' ) );
		}
		return $actions;
	}

	/**
	 * Checks the nonce of an instructor's form, and that the sender may use the records.
	 *
	 * @param string $action Action name.
	 * @return int The instructor.
	 */
	public static function check_form( $action ) {
		$nonce  = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		$viewer = get_current_user_id();
		if ( ! wp_verify_nonce( $nonce, $action ) || ! self::can_use( $viewer ) ) {
			self::refuse();
		}
		return $viewer;
	}

	/**
	 * Back to where the form was, with a message.
	 *
	 * @param string $fallback Address when the form gave none.
	 * @param string $code     Message code.
	 */
	public static function back( $fallback, $code ) {
		$back = isset( $_POST['back'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['back'] ) ), $fallback ) : $fallback; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', $code, remove_query_arg( 'ta3lim_msg', $back ) ) );
		exit;
	}

	/**
	 * Publishes the results of a quiz: to one student, or to all the students the instructor follows.
	 */
	public static function publish_results() {
		$viewer  = self::check_form( 'ta3lim_publish_results' );
		$quiz_id = isset( $_POST['quiz_id'] ) ? absint( $_POST['quiz_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		$student = isset( $_POST['student'] ) ? absint( $_POST['student'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		if ( 'ta3lim_quiz' !== get_post_type( $quiz_id ) || ( $student && ! self::can_view( $viewer, $student ) ) ) {
			self::refuse();
		}
		$told = $student ? array( $student ) : self::visible_ids( $viewer );
		$waiting = array_filter(
			$told,
			static function ( $one ) use ( $quiz_id ) {
				return Quiz::waiting( $one, $quiz_id );
			}
		);
		Quiz::publish( $quiz_id, $told );
		foreach ( $waiting as $one ) {
			Coaching::log( $one, $viewer, 'published', get_the_title( $quiz_id ) );
		}
		self::back( self::url( $student ), 'published' );
	}

	/**
	 * Saves the extra minutes a student gets on timed quizzes.
	 */
	public static function save_extra_time() {
		$viewer  = self::check_form( 'ta3lim_extra_time' );
		$student = isset( $_POST['student'] ) ? absint( $_POST['student'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		if ( ! self::can_view( $viewer, $student ) ) {
			self::refuse();
		}
		$minutes = isset( $_POST['minutes'] ) ? min( Quiz::MAX_EXTRA, absint( $_POST['minutes'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		if ( $minutes ) {
			update_user_meta( $student, '_ta3lim_extra_time', $minutes );
		} else {
			delete_user_meta( $student, '_ta3lim_extra_time' );
		}
		Coaching::log( $student, $viewer, 'extra_time', Activity::words( $minutes * MINUTE_IN_SECONDS ) );
		self::back( self::url( $student, array( 'tab' => 'quizzes' ) ), 'extra_time' );
	}

	/**
	 * Quizzes whose results wait to be published, among the students a user follows.
	 *
	 * @param int $viewer User.
	 * @return array[] Each with id, title and students (IDs).
	 */
	public static function to_publish( $viewer ) {
		global $wpdb;
		$ids = self::visible_ids( $viewer );
		if ( ! $ids ) {
			return array();
		}
		$table = Quiz::table();
		$rows  = $wpdb->get_results( "SELECT DISTINCT user_id, quiz_id FROM {$table} WHERE status <> 'in_progress' AND user_id IN (" . implode( ',', array_map( 'intval', $ids ) ) . ')' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- integers only.
		$list  = array();
		foreach ( $rows as $row ) {
			$quiz_id = (int) $row->quiz_id;
			if ( Quiz::waiting( (int) $row->user_id, $quiz_id ) ) {
				if ( ! isset( $list[ $quiz_id ] ) ) {
					$list[ $quiz_id ] = array(
						'id'       => $quiz_id,
						'title'    => get_the_title( $quiz_id ),
						'students' => array(),
					);
				}
				$list[ $quiz_id ]['students'][] = (int) $row->user_id;
			}
		}
		return array_values( $list );
	}

	/**
	 * The words of the addresses, translated (formateur, eleve, groupe, comparer in French).
	 *
	 * @return array base, student, group, compare.
	 */
	public static function slugs() {
		/**
		 * The words of the addresses of the student records.
		 *
		 * @param array $slugs base (the list), student (one record), group (a group's board), compare (two students side by side).
		 */
		$slugs = (array) apply_filters(
			'ta3lim_students_slugs',
			array(
				'base'    => __( 'instructor', 'ta3lim' ),
				'student' => __( 'student', 'ta3lim' ),
				'group'   => __( 'group', 'ta3lim' ),
				'compare' => __( 'compare', 'ta3lim' ),
			)
		);
		return array(
			'base'    => sanitize_title( isset( $slugs['base'] ) ? $slugs['base'] : 'instructor' ),
			'student' => sanitize_title( isset( $slugs['student'] ) ? $slugs['student'] : 'student' ),
			'group'   => sanitize_title( isset( $slugs['group'] ) ? $slugs['group'] : 'group' ),
			'compare' => sanitize_title( isset( $slugs['compare'] ) ? $slugs['compare'] : 'compare' ),
		);
	}

	/**
	 * The rewrite rules. They are written again whenever the saved rules lack them:
	 * another plugin may rebuild the rules before these are added (on an update, an activation),
	 * and the records would then answer "page not found".
	 */
	public static function rules() {
		$s    = self::slugs();
		$list = '^' . $s['base'] . '/?$';
		add_rewrite_rule( $list, 'index.php?' . self::VAR_VIEW . '=list', 'top' );
		add_rewrite_rule( '^' . $s['base'] . '/' . $s['student'] . '/([0-9]+)/?$', 'index.php?' . self::VAR_VIEW . '=one&' . self::VAR_ID . '=$matches[1]', 'top' );
		add_rewrite_rule( '^' . $s['base'] . '/' . $s['group'] . '/([0-9]+)/?$', 'index.php?' . self::VAR_VIEW . '=group&' . self::VAR_ID . '=$matches[1]', 'top' );
		add_rewrite_rule( '^' . $s['base'] . '/' . $s['compare'] . '/?$', 'index.php?' . self::VAR_VIEW . '=compare', 'top' );
		if ( ! get_option( 'permalink_structure' ) ) {
			return;
		}
		$saved = get_option( 'rewrite_rules' );
		if ( is_array( $saved ) && ! isset( $saved[ $list ] ) ) {
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Query vars.
	 *
	 * @param string[] $vars Vars.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::VAR_VIEW;
		$vars[] = self::VAR_ID;
		return $vars;
	}

	/**
	 * Address of the list, or of one record.
	 *
	 * @param int   $student_id Student, 0 for the list.
	 * @param array $args       Query arguments.
	 * @return string
	 */
	public static function url( $student_id = 0, $args = array() ) {
		$s   = self::slugs();
		$url = $student_id ? home_url( user_trailingslashit( $s['base'] . '/' . $s['student'] . '/' . (int) $student_id ) ) : home_url( user_trailingslashit( $s['base'] ) );
		if ( ! get_option( 'permalink_structure' ) ) {
			$url = add_query_arg( $student_id ? array( self::VAR_VIEW => 'one', self::VAR_ID => (int) $student_id ) : array( self::VAR_VIEW => 'list' ), home_url( '/' ) );
		}
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/**
	 * Address of a group's board.
	 *
	 * @param int $group_id Group.
	 * @return string
	 */
	public static function group_url( $group_id ) {
		$s = self::slugs();
		if ( ! get_option( 'permalink_structure' ) ) {
			return add_query_arg( array( self::VAR_VIEW => 'group', self::VAR_ID => (int) $group_id ), home_url( '/' ) );
		}
		return home_url( user_trailingslashit( $s['base'] . '/' . $s['group'] . '/' . (int) $group_id ) );
	}

	/**
	 * Address of the comparison of two students.
	 *
	 * @param int $a     First student.
	 * @param int $b     Second student.
	 * @param int $group Group to compare with.
	 * @return string
	 */
	public static function compare_url( $a = 0, $b = 0, $group = 0 ) {
		$s    = self::slugs();
		$url  = get_option( 'permalink_structure' ) ? home_url( user_trailingslashit( $s['base'] . '/' . $s['compare'] ) ) : add_query_arg( self::VAR_VIEW, 'compare', home_url( '/' ) );
		$args = array_filter(
			array(
				'a'     => (int) $a,
				'b'     => (int) $b,
				'group' => (int) $group,
			)
		);
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/**
	 * Which view, if any, is asked for.
	 *
	 * @return string '', list, one, group or compare.
	 */
	public static function view() {
		$view = get_query_var( self::VAR_VIEW );
		return in_array( $view, array( 'list', 'one', 'group', 'compare' ), true ) ? $view : '';
	}

	/**
	 * Can this user open the student records at all?
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	public static function can_use( $user_id ) {
		return $user_id && ( user_can( $user_id, 'manage_ta3lim' ) || Roles::is_instructor( $user_id ) );
	}

	/**
	 * The students a user may read, by name.
	 *
	 * @param int $viewer User.
	 * @return int[]
	 */
	public static function visible_ids( $viewer ) {
		static $cache = array();
		$viewer = (int) $viewer;
		$all    = Follow::all( $viewer );
		$key    = $viewer . '-' . ( $all ? 'all' : implode( ',', Follow::students( $viewer ) ) );
		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}
		$ids = array();
		if ( user_can( $viewer, 'manage_ta3lim' ) ) {
			$ids = self::everyone();
		} elseif ( $all ) {
			// The colleagues who try a course are not students.
			$ids = array_filter(
				self::everyone(),
				static function ( $user_id ) {
					return ! Roles::is_instructor( $user_id );
				}
			);
		} elseif ( Roles::is_instructor( $viewer ) ) {
			$ids = Follow::students( $viewer );
			foreach ( Groups::of_trainer( $viewer ) as $group ) {
				$ids = array_merge( $ids, Groups::students( $group->ID ) );
			}
		}
		$ids   = array_values( array_diff( array_unique( array_map( 'intval', $ids ) ), array( $viewer ) ) );
		$users = $ids ? get_users(
			array(
				'include' => $ids,
				'orderby' => 'display_name',
				'fields'  => array( 'ID' ),
			)
		) : array();
		$cache[ $key ] = array_map( 'intval', wp_list_pluck( $users, 'ID' ) );
		return $cache[ $key ];
	}

	/**
	 * Every student of the site: enrolled in a course, in a group or in a programme.
	 *
	 * @return int[]
	 */
	private static function everyone() {
		global $wpdb;
		$table = Enrollment::table();
		$ids   = array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT user_id FROM {$table} WHERE status IN ('active','completed')" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( Groups::all() as $group ) {
			$ids = array_merge( $ids, Groups::students( $group->ID ) );
		}
		foreach ( Programs::all() as $program ) {
			$ids = array_merge( $ids, Programs::students( $program->ID ) );
		}
		// A module given one by one may hold no course yet: no enrollment tells it.
		$direct = array_filter(
			get_users( array( 'meta_key' => Programs::DIRECT, 'fields' => 'ID', 'number' => 1000 ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			static function ( $user_id ) {
				return array_filter( (array) get_user_meta( $user_id, Programs::DIRECT, true ) );
			}
		);
		return array_values( array_unique( array_merge( $ids, array_map( 'intval', $direct ) ) ) );
	}

	/**
	 * May this user read this student's record?
	 *
	 * @param int $viewer     User.
	 * @param int $student_id Student.
	 * @return bool
	 */
	public static function can_view( $viewer, $student_id ) {
		return $viewer && $student_id && in_array( (int) $student_id, self::visible_ids( $viewer ), true );
	}

	/**
	 * Shows the list or a record, after the checks.
	 */
	public static function route() {
		$view = self::view();
		if ( ! $view ) {
			return;
		}
		$viewer = get_current_user_id();
		if ( ! $viewer ) {
			wp_safe_redirect( wp_login_url( self::url( 'one' === $view ? absint( get_query_var( self::VAR_ID ) ) : 0 ) ) );
			exit;
		}
		nocache_headers();
		if ( ! self::can_use( $viewer ) ) {
			self::refuse();
		}
		if ( 'one' === $view ) {
			$student_id = absint( get_query_var( self::VAR_ID ) );
			if ( ! self::can_view( $viewer, $student_id ) || ! get_userdata( $student_id ) ) {
				self::refuse();
			}
			Coaching::log_view( $student_id, $viewer );
			$html = ta3lim_template( 'student', self::record( $student_id, $viewer ) );
			wp_enqueue_script( 'ta3lim-record', TA3LIM_URL . 'assets/js/record.js', array(), TA3LIM_VERSION, true );
		} elseif ( 'group' === $view ) {
			$group_id = absint( get_query_var( self::VAR_ID ) );
			if ( ! Group_Board::can_see( $viewer, $group_id ) ) {
				self::refuse();
			}
			$html = ta3lim_template( 'group', Group_Board::board( $group_id, $viewer ) );
		} elseif ( 'compare' === $view ) {
			$html = ta3lim_template( 'compare', Group_Board::compare( $viewer ) );
		} else {
			$html = ta3lim_template( 'students', self::listing( $viewer ) );
		}
		wp_enqueue_style( 'ta3lim', TA3LIM_URL . 'assets/css/front.css', array(), TA3LIM_VERSION );
		status_header( 200 );
		$frame = locate_template( 'ta3lim/students-app.php' );
		( static function ( $ta3lim_frame, $ta3lim_html ) {
			include $ta3lim_frame;
		} )( $frame ? $frame : TA3LIM_DIR . 'templates/students-app.php', $html );
		exit;
	}

	/**
	 * Not allowed: a plain 403, without saying whether the student exists.
	 */
	public static function refuse() {
		wp_die( esc_html__( 'You cannot see this page.', 'ta3lim' ), esc_html__( 'You cannot see this page.', 'ta3lim' ), array( 'response' => 403 ) );
	}

	/**
	 * Body class: the full screen frame.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::view() ) {
			$classes[] = 'ta3lim-app';
			$classes[] = 'ta3lim-students-page';
		}
		return $classes;
	}

	/**
	 * Title of the browser tab.
	 *
	 * @param array $parts Parts.
	 * @return array
	 */
	public static function title( $parts ) {
		$view = self::view();
		if ( 'list' === $view ) {
			$parts['title'] = __( 'My students', 'ta3lim' );
		} elseif ( 'one' === $view ) {
			$user           = get_userdata( absint( get_query_var( self::VAR_ID ) ) );
			$parts['title'] = $user && self::can_view( get_current_user_id(), $user->ID ) ? $user->display_name : __( 'Student', 'ta3lim' );
		} elseif ( 'group' === $view ) {
			$group_id       = absint( get_query_var( self::VAR_ID ) );
			$parts['title'] = Group_Board::can_see( get_current_user_id(), $group_id ) ? get_the_title( $group_id ) : __( 'Group', 'ta3lim' );
		} elseif ( 'compare' === $view ) {
			$parts['title'] = __( 'Compare two students', 'ta3lim' );
		}
		return $parts;
	}

	/* ------------------------------------------------------------------ */
	/* Figures                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Quizzes a student finished at least once.
	 *
	 * @param int $user_id Student.
	 * @return int[]
	 */
	public static function quiz_ids( $user_id ) {
		global $wpdb;
		$table = Quiz::table();
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT quiz_id FROM {$table} WHERE user_id = %d AND status IN ('passed','failed') ORDER BY quiz_id", $user_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Average of a student's quiz scores (each quiz counted once, with the site's grading method).
	 * A quiz taken out of its course no longer counts, as in the average of the theme.
	 *
	 * @param int $user_id Student.
	 * @return float|null
	 */
	public static function quiz_average( $user_id ) {
		$scores = array();
		foreach ( self::quiz_ids( $user_id ) as $quiz_id ) {
			if ( ! in_array( $quiz_id, Gradebook::graded_items( ta3lim_item_course( $quiz_id ) ), true ) ) {
				continue;
			}
			$score = Gradebook::quiz( $user_id, $quiz_id );
			if ( null !== $score ) {
				$scores[] = $score;
			}
		}
		return $scores ? round( array_sum( $scores ) / count( $scores ), 1 ) : null;
	}

	/**
	 * Progress over all the courses a student follows, in percent.
	 *
	 * @param object[] $rows Enrollments.
	 * @param int      $user_id Student.
	 * @return int
	 */
	public static function progress( $rows, $user_id ) {
		if ( ! $rows ) {
			return 0;
		}
		$sum = 0;
		foreach ( $rows as $row ) {
			$sum += 'completed' === $row->status ? 100 : Progress::percent( $user_id, (int) $row->course_id );
		}
		return (int) round( $sum / count( $rows ) );
	}

	/**
	 * Where a student stands, over all the themes they see, started or not: the
	 * same count as the record, without its heavy figures.
	 *
	 * @param int $user_id Student.
	 * @return array progress (percent), extras, validated, total, started, current (id, title, percent, step) or null.
	 */
	public static function overview( $user_id ) {
		$ids    = array();
		$active = array();
		$rows   = array();
		foreach ( Programs::modules_of_user( $user_id ) as $term_id ) {
			$ids = array_merge( $ids, wp_list_pluck( Path::courses( $term_id ), 'ID' ) );
		}
		foreach ( Enrollment::user_courses( $user_id ) as $row ) {
			$ids[]                          = $row->course_id;
			$rows[ (int) $row->course_id ] = $row;
		}
		$percents  = array();
		$validated = 0;
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $course_id ) {
			$row     = isset( $rows[ $course_id ] ) && 'cancelled' !== $rows[ $course_id ]->status ? $rows[ $course_id ] : null;
			$percent = 0;
			if ( $row && 'completed' === $row->status ) {
				$percent = 100;
				++$validated;
			} elseif ( $row ) {
				$percent  = (int) Progress::percent( $user_id, $course_id );
				$active[] = $course_id;
			}
			$percents[ $course_id ] = $percent;
		}
		/**
		 * What the student learns outside the courses (a reading, a memorisation…).
		 *
		 * @param array[] $extras  Each with title, text ("2 rules of 6"), percent and tab (of the record).
		 * @param int     $user_id Student.
		 */
		$extras  = (array) apply_filters( 'ta3lim_student_extras', array(), $user_id );
		$shares  = $percents ? $percents : wp_list_pluck( $extras, 'percent' );
		$current = $active ? Progress::resume_course( $user_id, $active ) : 0;
		$step    = $current ? Progress::next_item( $user_id, $current ) : 0;
		return array(
			'progress'  => $shares ? (int) round( array_sum( $shares ) / count( $shares ) ) : 0,
			'extras'    => $extras,
			'validated' => $validated,
			'total'     => count( $percents ),
			'started'   => array_sum( $percents ) > 0,
			'current'   => $current ? array(
				'id'      => $current,
				'title'   => get_the_title( $current ),
				'percent' => isset( $percents[ $current ] ) ? $percents[ $current ] : 0,
				'step'    => $step ? get_the_title( $step ) : '',
			) : null,
		);
	}

	/**
	 * Where a student stands, in a few words: "Now on: Taharah", "Not started yet"…
	 *
	 * @param array $overview Result of overview().
	 * @param int   $seconds  Time spent.
	 * @return string
	 */
	public static function now( $overview, $seconds = 0 ) {
		if ( ! $overview['total'] && $overview['extras'] ) {
			$extra = reset( $overview['extras'] );
			/* translators: 1: what the student learns, 2: where they stand */
			return sprintf( __( '%1$s: %2$s', 'ta3lim' ), $extra['title'], $extra['text'] );
		}
		if ( ! $overview['total'] ) {
			return __( 'No theme open yet', 'ta3lim' );
		}
		if ( $overview['validated'] === $overview['total'] ) {
			return __( 'All the themes are validated', 'ta3lim' );
		}
		if ( ! $overview['started'] && ! $seconds ) {
			return __( 'Not started yet', 'ta3lim' );
		}
		if ( ! $overview['current'] ) {
			return __( 'Waiting for the next theme', 'ta3lim' );
		}
		/* translators: %s: theme */
		return sprintf( __( 'Now on: %s', 'ta3lim' ), $overview['current']['title'] );
	}

	/**
	 * The most recent of two UTC datetimes.
	 *
	 * @param string|null $a Date.
	 * @param string|null $b Date.
	 * @return string|null
	 */
	private static function latest( $a, $b ) {
		if ( ! $a ) {
			return $b ? $b : null;
		}
		return $b && strcmp( $b, $a ) > 0 ? $b : $a;
	}

	/**
	 * Last visit of a student: the last activity, or the last login when it is more recent.
	 *
	 * @param int         $user_id Student.
	 * @param string|null $seen    Last activity (UTC).
	 * @return string|null
	 */
	public static function last_visit( $user_id, $seen ) {
		$login = get_user_meta( $user_id, 'ta3lim_last_login', true );
		return self::latest( $seen, $login ? $login : null );
	}

	/**
	 * "Today", "yesterday", "5 days ago", "never".
	 *
	 * @param string|null $gmt UTC datetime.
	 * @return string
	 */
	public static function ago( $gmt ) {
		if ( ! $gmt ) {
			return __( 'never', 'ta3lim' );
		}
		$day   = get_date_from_gmt( $gmt, 'Y-m-d' );
		$today = current_time( 'Y-m-d' );
		$days  = (int) round( ( strtotime( $today . ' 12:00 UTC' ) - strtotime( $day . ' 12:00 UTC' ) ) / DAY_IN_SECONDS );
		if ( $days <= 0 ) {
			return __( 'today', 'ta3lim' );
		}
		if ( 1 === $days ) {
			return __( 'yesterday', 'ta3lim' );
		}
		/* translators: %d: number of days */
		return sprintf( _n( '%d day ago', '%d days ago', $days, 'ta3lim' ), $days );
	}

	/**
	 * Number of whole days since a UTC datetime (null: never).
	 *
	 * @param string|null $gmt UTC datetime.
	 * @return int|null
	 */
	public static function days_since( $gmt ) {
		return $gmt ? (int) floor( ( time() - strtotime( $gmt . ' UTC' ) ) / DAY_IN_SECONDS ) : null;
	}

	/* ------------------------------------------------------------------ */
	/* The list                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Data of the list page, filtered by the query string.
	 *
	 * @param int $viewer Instructor.
	 * @return array
	 */
	public static function listing( $viewer ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
		$filters = array(
			// Not "q" in the address: some servers put the path of the page in it.
			'q'          => isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '',
			'group'      => isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0,
			'module'     => isset( $_GET['module'] ) ? absint( $_GET['module'] ) : 0,
			'inactive'   => ! empty( $_GET['inactive'] ),
			'struggling' => ! empty( $_GET['struggling'] ),
			'sort'       => isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : '',
		);
		// phpcs:enable
		$ids    = self::visible_ids( $viewer );
		$groups = Groups::of_trainer( $viewer );
		$totals = Activity::totals( $ids );

		if ( $filters['group'] ) {
			$allowed = wp_list_pluck( $groups, 'ID' );
			$ids     = in_array( $filters['group'], array_map( 'intval', $allowed ), true ) ? array_values( array_intersect( $ids, Groups::students( $filters['group'] ) ) ) : array();
		}
		$module_courses = $filters['module'] ? array_map( 'intval', wp_list_pluck( Path::courses( $filters['module'] ), 'ID' ) ) : array();

		$rows    = array();
		$modules = array();
		foreach ( $ids as $user_id ) {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				continue;
			}
			if ( '' !== $filters['q'] && false === stripos( remove_accents( $user->display_name . ' ' . $user->user_login ), remove_accents( $filters['q'] ) ) ) {
				continue;
			}
			$enrolled = Enrollment::user_courses( $user_id );
			foreach ( Programs::modules_of_user( $user_id ) as $term_id ) {
				$modules[ $term_id ] = true;
			}
			if ( $filters['module'] && ! array_intersect( $module_courses, array_map( 'intval', wp_list_pluck( $enrolled, 'course_id' ) ) ) ) {
				continue;
			}
			$time       = isset( $totals[ $user_id ] ) ? $totals[ $user_id ] : array( 'seconds' => 0, 'last_seen' => null );
			$login      = get_user_meta( $user_id, 'ta3lim_last_login', true );
			$last       = self::last_visit( $user_id, $time['last_seen'] );
			$average    = self::quiz_average( $user_id );
			$idle       = self::days_since( $last );
			$inactive   = null === $idle || $idle >= self::INACTIVE;
			$struggling = null !== $average && $average < self::LOW;
			if ( ( $filters['inactive'] && ! $inactive ) || ( $filters['struggling'] && ! $struggling ) ) {
				continue;
			}
			$overview = self::overview( $user_id );
			$rows[]   = array(
				'user'       => $user,
				'url'        => self::url( $user_id ),
				'id'         => (int) $user_id,
				'last'       => $last,
				'login'      => $login ? $login : null,
				'progress'   => $overview['progress'],
				'validated'  => $overview['validated'],
				'themes'     => $overview['total'],
				'now'        => self::now( $overview, $time['seconds'] ),
				'seconds'    => $time['seconds'],
				'average'    => $average,
				'inactive'   => $inactive,
				'struggling' => $struggling,
			);
		}
		if ( in_array( $filters['sort'], array( 'behind', 'ahead', 'away' ), true ) ) {
			$sort = $filters['sort'];
			usort(
				$rows,
				static function ( $a, $b ) use ( $sort ) {
					if ( 'away' === $sort ) {
						return strcmp( (string) $a['last'], (string) $b['last'] );
					}
					return 'behind' === $sort ? $a['progress'] - $b['progress'] : $b['progress'] - $a['progress'];
				}
			);
		}
		$terms = $modules ? get_terms(
			array(
				'taxonomy'   => 'ta3lim_course_cat',
				'include'    => array_keys( $modules ),
				'hide_empty' => false,
			)
		) : array();
		return array(
			'rows'    => $rows,
			'filters' => $filters,
			'groups'  => $groups,
			'modules' => is_array( $terms ) ? $terms : array(),
			'total'   => count( self::visible_ids( $viewer ) ),
			'url'     => self::url(),
			'publish' => self::to_publish( $viewer ),
			'boards'  => Group_Board::cards( $viewer ),
			'compare' => self::compare_url(),
		);
	}

	/* ------------------------------------------------------------------ */
	/* One record                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Status of a theme for the record.
	 *
	 * @param object|null $row     Enrollment.
	 * @param int         $percent Progress.
	 * @param int         $seconds Time spent.
	 * @return string not_started, in_progress or validated.
	 */
	private static function status( $row, $percent, $seconds ) {
		if ( $row && 'completed' === $row->status ) {
			return 'validated';
		}
		if ( $row && 'cancelled' !== $row->status && ( $percent > 0 || $seconds > 0 ) ) {
			return 'in_progress';
		}
		return 'not_started';
	}

	/**
	 * One theme (course) of the record, with its steps.
	 *
	 * @param int   $course_id Course.
	 * @param int   $user_id   Student.
	 * @param array $items     Activity by step.
	 * @param array $per_course Seconds by course.
	 * @param bool  $locked    Locked in its path.
	 * @return array
	 */
	private static function theme( $course_id, $user_id, $items, $per_course, $locked = false ) {
		$row     = Enrollment::get( $user_id, $course_id );
		$row     = $row && 'cancelled' !== $row->status ? $row : null;
		$percent = $row ? ( 'completed' === $row->status ? 100 : Progress::percent( $user_id, $course_id ) ) : 0;
		$seconds = isset( $per_course[ $course_id ] ) ? $per_course[ $course_id ] : 0;
		$done    = $row ? Progress::completed_items( $user_id, $course_id ) : array();
		$steps   = array();
		foreach ( ta3lim_course_items( $course_id ) as $item_id ) {
			$a       = isset( $items[ $item_id ] ) ? $items[ $item_id ] : null;
			$steps[] = array(
				'id'      => $item_id,
				'title'   => get_the_title( $item_id ),
				'kind'    => ta3lim_item_kind( $item_id ),
				'done'    => in_array( (int) $item_id, $done, true ),
				'seconds' => $a ? $a['seconds'] : 0,
				'visits'  => $a ? $a['visits'] : 0,
				'last'    => $a ? $a['last_seen'] : null,
			);
		}
		$grades = Gradebook::course( $user_id, $course_id );
		return array(
			'id'        => $course_id,
			'title'     => get_the_title( $course_id ),
			'status'    => self::status( $row, $percent, $seconds ),
			'locked'    => $locked && ! $row,
			'percent'   => $percent,
			'seconds'   => $seconds,
			'started'   => $row ? $row->enrolled_at : null,
			'validated' => $row && 'completed' === $row->status ? $row->completed_at : null,
			'average'   => $grades['average'],
			'steps'     => $steps,
		);
	}

	/**
	 * The right answer of a question, in words.
	 *
	 * @param array $q Question.
	 * @return string[]
	 */
	public static function right_answer( $q ) {
		$lines = array();
		switch ( $q['type'] ) {
			case 'single':
			case 'multiple':
			case 'true_false':
				foreach ( $q['answers'] as $i => $a ) {
					if ( ! empty( $a['correct'] ) ) {
						$lines[] = '' !== $a['text'] ? $a['text'] : '#' . ( $i + 1 );
					}
				}
				break;
			case 'short':
				$lines = array_slice( $q['accepted'], 0, 3 );
				break;
			case 'matching':
				foreach ( $q['pairs'] as $pair ) {
					$lines[] = $pair['left'] . ' → ' . $pair['right'];
				}
				break;
			case 'ordering':
				foreach ( $q['items'] as $i => $item ) {
					$lines[] = ( $i + 1 ) . '. ' . $item;
				}
				break;
		}
		return $lines;
	}

	/**
	 * Was the attempt ended by the timer?
	 *
	 * @param object $attempt Attempt.
	 * @return bool
	 */
	public static function timed_out( $attempt ) {
		$deadline = Quiz::deadline( $attempt );
		return $deadline && $attempt->finished_at && strtotime( $attempt->finished_at . ' UTC' ) >= $deadline;
	}

	/**
	 * The quizzes of a student: every attempt, the detail of the last one, and
	 * the questions missed again and again.
	 *
	 * @param int $user_id Student.
	 * @return array quizzes, missed, wrong (every question missed at least once).
	 */
	private static function quizzes( $user_id ) {
		$quizzes = array();
		$wrong   = array();
		foreach ( self::quiz_ids( $user_id ) as $quiz_id ) {
			$attempts = array_values(
				array_filter(
					Quiz::user_attempts( $user_id, $quiz_id ),
					static function ( $a ) {
						return 'in_progress' !== $a->status;
					}
				)
			);
			if ( ! $attempts ) {
				continue;
			}
			$best = null;
			$list = array();
			foreach ( $attempts as $attempt ) {
				$percent = $attempt->max_score > 0 ? round( $attempt->score * 100 / $attempt->max_score, 1 ) : 100.0;
				$best    = null === $best || $percent > $best ? $percent : $best;
				$list[]  = array(
					'id'        => (int) $attempt->id,
					'percent'   => 'pending' === $attempt->status ? null : $percent,
					'status'    => $attempt->status,
					'date'      => $attempt->finished_at,
					'duration'  => $attempt->finished_at ? max( 0, strtotime( $attempt->finished_at . ' UTC' ) - strtotime( $attempt->started_at . ' UTC' ) ) : 0,
					'left'      => 'left' === $attempt->end_reason,
					'timed_out' => 'left' !== $attempt->end_reason && self::timed_out( $attempt ),
				);
				foreach ( $attempt->questions as $q ) {
					if ( isset( $attempt->results[ $q['id'] ] ) && false === $attempt->results[ $q['id'] ]['correct'] ) {
						$key = $quiz_id . ':' . $q['id'];
						if ( ! isset( $wrong[ $key ] ) ) {
							$wrong[ $key ] = array(
								'quiz'  => $quiz_id,
								'qid'   => $q['id'],
								'text'  => wp_strip_all_tags( $q['text'] ),
								'count' => 0,
							);
						}
						++$wrong[ $key ]['count'];
					}
				}
			}
			$last   = $attempts[0];
			$detail = array();
			foreach ( $last->questions as $q ) {
				$given    = isset( $last->answers[ $q['id'] ] ) ? $last->answers[ $q['id'] ] : null;
				$result   = isset( $last->results[ $q['id'] ] ) ? $last->results[ $q['id'] ]['correct'] : false;
				$detail[] = array(
					'qid'    => $q['id'],
					'text'   => wp_strip_all_tags( $q['text'] ),
					'given'  => Quiz::describe_answer( $q, $given ),
					'right'  => self::right_answer( $q ),
					'result' => $result, // true, false, or null (open question to grade).
				);
			}
			$course_id           = ta3lim_item_course( $quiz_id );
			$quizzes[ $quiz_id ] = array(
				'id'       => $quiz_id,
				'title'    => get_the_title( $quiz_id ),
				'course'   => $course_id ? get_the_title( $course_id ) : '',
				'url'      => get_permalink( $quiz_id ),
				'attempts' => $list,
				'best'     => $best,
				'score'    => Gradebook::quiz( $user_id, $quiz_id ),
				'detail'   => $detail,
				'results'  => Quiz::settings( $quiz_id )['results'],
				'waiting'  => Quiz::waiting( $user_id, $quiz_id ),
				'max'      => Quiz::settings( $quiz_id )['max_attempts'],
				'left'     => Quiz::attempts_left( $user_id, $quiz_id ),
				'lessons'  => self::lessons( $course_id, $quiz_id ),
			);
		}
		$missed = array_values(
			array_filter(
				$wrong,
				static function ( $w ) {
					return $w['count'] >= 2;
				}
			)
		);
		usort(
			$missed,
			static function ( $a, $b ) {
				return $b['count'] - $a['count'];
			}
		);
		foreach ( $missed as &$m ) {
			$m['title'] = get_the_title( $m['quiz'] );
			$m['url']   = get_permalink( $m['quiz'] );
		}
		unset( $m );
		return array(
			'quizzes' => $quizzes,
			'missed'  => array_slice( $missed, 0, 8 ),
			'wrong'   => $wrong,
		);
	}

	/**
	 * The lessons of a theme, for "review this lesson": the one just before the quiz first.
	 *
	 * @param int $course_id Theme.
	 * @param int $quiz_id   Quiz.
	 * @return array[] id, title.
	 */
	private static function lessons( $course_id, $quiz_id ) {
		$before = array();
		$after  = array();
		$passed = false;
		foreach ( $course_id ? ta3lim_course_items( $course_id ) : array() as $item_id ) {
			if ( (int) $item_id === (int) $quiz_id ) {
				$passed = true;
				continue;
			}
			if ( 'lesson' !== ta3lim_item_kind( $item_id ) ) {
				continue;
			}
			$one = array(
				'id'    => (int) $item_id,
				'title' => get_the_title( $item_id ),
			);
			if ( $passed ) {
				$after[] = $one;
			} else {
				array_unshift( $before, $one );
			}
		}
		return array_merge( $before, $after );
	}

	/**
	 * Handed-in assignments.
	 *
	 * @param int $user_id Student.
	 * @return array[]
	 */
	private static function assignments( $user_id ) {
		$out = array();
		foreach ( Assignments::query( array( 'user_id' => $user_id, 'limit' => 100 ) ) as $sub ) {
			$id    = (int) $sub->assignment_id;
			$out[] = array(
				'title'    => get_the_title( $id ),
				'url'      => get_permalink( $id ),
				'date'     => $sub->submitted_at,
				'status'   => $sub->status,
				'grade'    => null === $sub->grade ? null : (float) $sub->grade,
				'points'   => Assignments::settings( $id )['points'],
				'feedback' => (string) $sub->feedback,
			);
		}
		return $out;
	}

	/**
	 * Questions the student asked in the lessons.
	 *
	 * @param int $user_id Student.
	 * @return array[]
	 */
	private static function questions( $user_id ) {
		if ( ! ta3lim_option( 'discussions' ) ) {
			return array();
		}
		$out = array();
		foreach ( get_comments(
			array(
				'type'    => Discussions::TYPE,
				'user_id' => $user_id,
				'parent'  => 0,
				'status'  => 'approve',
				'number'  => 50,
			)
		) as $c ) {
			$out[] = array(
				'text'     => $c->comment_content,
				'date'     => $c->comment_date_gmt,
				'where'    => get_the_title( (int) $c->comment_post_ID ),
				'url'      => get_permalink( (int) $c->comment_post_ID ) . '#ta3lim-q-' . (int) $c->comment_ID,
				'answered' => (bool) get_comment_meta( (int) $c->comment_ID, 'ta3lim_answered', true ),
			);
		}
		return $out;
	}

	/**
	 * A student's figures, shared by the record, the group board and the comparison.
	 *
	 * @param int $user_id Student.
	 * @return array
	 */
	public static function figures( $user_id ) {
		$items      = Activity::by_item( $user_id );
		$per_course = Activity::by_course( $items );
		$calendar   = Activity::calendar( $user_id );
		$login      = get_user_meta( $user_id, 'ta3lim_last_login', true );
		$last       = self::latest( Activity::last_seen( $user_id ), $login ? $login : null );

		// The path: each module the student sees, with all its themes.
		$modules = array();
		$placed  = array();
		foreach ( Programs::modules_of_user( $user_id ) as $term_id ) {
			$term = get_term( $term_id, 'ta3lim_course_cat' );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$themes = array();
			foreach ( Path::steps( $term_id, $user_id ) as $step ) {
				$themes[] = self::theme( $step['course']->ID, $user_id, $items, $per_course, 'locked' === $step['state'] );
				$placed[] = (int) $step['course']->ID;
			}
			if ( $themes ) {
				$modules[] = array(
					'id'     => (int) $term_id,
					'title'  => $term->name,
					'themes' => $themes,
				);
			}
		}
		$others = array();
		foreach ( Enrollment::user_courses( $user_id ) as $row ) {
			if ( ! in_array( (int) $row->course_id, $placed, true ) ) {
				$others[] = self::theme( (int) $row->course_id, $user_id, $items, $per_course );
			}
		}
		if ( $others ) {
			$modules[] = array(
				'id'     => 0,
				'title'  => __( 'Other themes', 'ta3lim' ),
				'themes' => $others,
			);
		}

		$validated = 0;
		$lessons   = 0;
		$percents  = array();
		$averages  = array();
		foreach ( $modules as $module ) {
			foreach ( $module['themes'] as $theme ) {
				$validated += 'validated' === $theme['status'] ? 1 : 0;
				$percents[] = $theme['percent'];
				foreach ( $theme['steps'] as $step ) {
					$lessons += 'lesson' === $step['kind'] && $step['done'] ? 1 : 0;
				}
				if ( null !== $theme['average'] ) {
					$averages[ $theme['title'] ] = $theme['average'];
				}
			}
		}
		asort( $averages );
		$strong = array();
		$weak   = array();
		foreach ( $averages as $title => $value ) {
			if ( $value < self::LOW ) {
				$weak[ $title ] = $value;
			} elseif ( $value >= 75 ) {
				$strong[ $title ] = $value;
			}
		}
		$quiz = self::quizzes( $user_id );

		return array(
			'calendar'  => $calendar,
			'seconds'   => array_sum( $calendar['days'] ),
			'login'     => $login ? $login : null,
			'last'      => $last,
			'idle'      => self::days_since( $last ),
			'streak'    => Activity::streak( $calendar['days'] ),
			'modules'   => $modules,
			'validated' => $validated,
			'lessons'   => $lessons,
			// Over all the themes the student sees, started or not, like the path.
			'progress'  => $percents ? (int) round( array_sum( $percents ) / count( $percents ) ) : 0,
			'averages'  => $averages,
			'average'   => self::quiz_average( $user_id ),
			'strong'    => array_reverse( $strong, true ),
			'weak'      => $weak,
			'quizzes'   => $quiz['quizzes'],
			'missed'    => $quiz['missed'],
			'wrong'     => $quiz['wrong'],
		);
	}

	/**
	 * Everything the record shows.
	 *
	 * @param int $user_id Student.
	 * @param int $viewer  Instructor.
	 * @return array
	 */
	public static function record( $user_id, $viewer ) {
		$user     = get_userdata( $user_id );
		$figures  = self::figures( $user_id );
		$overview = self::overview( $user_id );

		// Neighbours in the instructor's list.
		$ids  = self::visible_ids( $viewer );
		$at   = array_search( (int) $user_id, $ids, true );
		$prev = false !== $at && $at > 0 ? $ids[ $at - 1 ] : 0;
		$next = false !== $at && $at < count( $ids ) - 1 ? $ids[ $at + 1 ] : 0;

		$tabs = array(
			'summary'  => __( 'Summary', 'ta3lim' ),
			'path'     => __( 'Path', 'ta3lim' ),
			'quizzes'  => __( 'Quizzes', 'ta3lim' ),
			'activity' => __( 'Activity', 'ta3lim' ),
			'notes'    => __( 'Notes', 'ta3lim' ),
			'messages' => __( 'Messages', 'ta3lim' ),
		);
		/**
		 * Tabs of a student record.
		 *
		 * @param string[] $tabs    slug => label.
		 * @param int      $user_id Student.
		 */
		$tabs = (array) apply_filters( 'ta3lim_student_tabs', $tabs, $user_id );
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'summary'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'summary';
		}

		return array(
			'user'      => $user,
			'url'       => self::url( $user_id ),
			'list_url'  => self::url(),
			'compare'   => self::compare_url( $user_id ),
			'prev'      => $prev ? array( 'url' => self::url( $prev, array( 'tab' => $tab ) ), 'name' => get_the_author_meta( 'display_name', $prev ) ) : null,
			'next'      => $next ? array( 'url' => self::url( $next, array( 'tab' => $tab ) ), 'name' => get_the_author_meta( 'display_name', $next ) ) : null,
			'tabs'      => $tabs,
			'tab'       => $tab,
			'groups'    => Groups::of_student( $user_id ),
			'last'      => $figures['last'],
			'login'     => $figures['login'],
			'streak'    => $figures['streak'],
			'seconds'   => $figures['seconds'],
			'progress'  => $overview['progress'],
			'overview'  => $overview,
			'now'       => self::now( $overview, $figures['seconds'] ),
			'validated' => $figures['validated'],
			'lessons'   => $figures['lessons'],
			'average'   => $figures['average'],
			'sentence'  => self::sentence( $figures['last'], $figures['seconds'], $figures['averages'], $figures['average'] ),
			'modules'   => $figures['modules'],
			'strong'    => $figures['strong'],
			'weak'      => $figures['weak'],
			'quizzes'   => $figures['quizzes'],
			'missed'    => $figures['missed'],
			'tasks'     => self::assignments( $user_id ),
			'questions' => self::questions( $user_id ),
			'calendar'  => $figures['calendar'],
			'extra'     => Quiz::extra_time( $user_id ),
			'viewer'    => (int) $viewer,
			'notes'     => 'notes' === $tab ? Coaching::rows( $user_id, array( 'note' ), 100 ) : array(),
			'log'       => 'notes' === $tab ? Coaching::rows( $user_id, array( 'log' ), 40 ) : array(),
			'sent'      => 'messages' === $tab ? Coaching::rows( $user_id, array( 'message', 'challenge', 'badge' ), 100 ) : array(),
		);
	}

	/**
	 * The record in one sentence: "Active yesterday, 4 h 20 in all, struggling with Taharah."
	 *
	 * @param string|null $last     Last activity.
	 * @param int         $seconds  Total time.
	 * @param array       $averages Theme => quiz average, lowest first.
	 * @param float|null  $average  Quiz average.
	 * @return string
	 */
	private static function sentence( $last, $seconds, $averages, $average ) {
		if ( ! $last ) {
			$start = __( 'Never active', 'ta3lim' );
		} else {
			/* translators: %s: today, yesterday, 5 days ago */
			$start = sprintf( __( 'Active %s', 'ta3lim' ), self::ago( $last ) );
		}
		/* translators: %s: a duration */
		$parts = array( $start, sprintf( __( '%s in all', 'ta3lim' ), Activity::words( $seconds ) ) );
		$low   = $averages ? array_key_first( $averages ) : null;
		if ( null !== $low && $averages[ $low ] < self::LOW ) {
			/* translators: %s: theme */
			$parts[] = sprintf( __( 'struggling with %s', 'ta3lim' ), $low );
		} elseif ( null !== $average ) {
			/* translators: %s: average in percent */
			$parts[] = sprintf( __( 'quiz average %s', 'ta3lim' ), Gradebook::format( $average ) );
		} else {
			$parts[] = __( 'no quiz yet', 'ta3lim' );
		}
		return implode( ', ', $parts ) . '.';
	}
}
