<?php
/**
 * Programmes: modules and courses assigned to students, who are enrolled for them.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * A programme gathers whole modules (course categories) and single courses.
 * Its students are enrolled in its courses as they open: all at once in a
 * free module, one after the other in a module set to "in order". The site
 * can keep enrollment to programmes only.
 */
class Programs {

	const TYPE     = 'ta3lim_program';
	const MODULES  = '_ta3lim_program_modules';
	const COURSES  = '_ta3lim_program_courses';
	const STUDENTS = '_ta3lim_program_students';
	const DIRECT   = '_ta3lim_modules'; // User meta: modules given to a student one by one.

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		// After the login wall (10), before the category address leads to its path page (20).
		add_action( 'template_redirect', array( __CLASS__, 'guard' ), 15 );
		add_action( 'admin_post_ta3lim_module_students', array( __CLASS__, 'handle_module' ) );
		add_action( 'ta3lim_students_screen', array( __CLASS__, 'module_form' ) );
		add_filter( 'ta3lim_can_enroll', array( __CLASS__, 'only_programs' ), 20, 3 );
		// The next course of a module opens: the student is enrolled in it.
		add_action( 'ta3lim_course_completed', array( __CLASS__, 'sync' ), 20, 1 );
		// Courses added to a module later reach the students on their next visit.
		add_action( 'template_redirect', array( __CLASS__, 'sync_visitor' ), 5 );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'boxes' ) );
			add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ), 10, 2 );
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
			add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}
	}

	/**
	 * The programme type, kept to the people who run the school.
	 */
	public static function register() {
		$cap = 'manage_ta3lim';
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Programmes', 'ta3lim' ),
					'singular_name' => __( 'Programme', 'ta3lim' ),
					'add_new'       => __( 'Add programme', 'ta3lim' ),
					'add_new_item'  => __( 'Add a programme', 'ta3lim' ),
					'edit_item'     => __( 'Edit the programme', 'ta3lim' ),
					'all_items'     => __( 'Programmes', 'ta3lim' ),
					'not_found'     => __( 'No programmes yet.', 'ta3lim' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'ta3lim',
				'supports'     => array( 'title' ),
				'map_meta_cap' => false,
				'capabilities' => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'edit_published_posts'   => $cap,
				),
			)
		);
	}

	/**
	 * Published programmes.
	 *
	 * @return \WP_Post[]
	 */
	public static function all() {
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
	}

	/**
	 * The students of a programme.
	 *
	 * @param int $program_id Programme.
	 * @return int[]
	 */
	public static function students( $program_id ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) get_post_meta( $program_id, self::STUDENTS, true ) ) ) ) );
	}

	/**
	 * The published programmes a student follows.
	 *
	 * @param int $user_id User.
	 * @return \WP_Post[]
	 */
	public static function of_user( $user_id ) {
		if ( ! $user_id ) {
			return array();
		}
		return array_values(
			array_filter(
				self::all(),
				static function ( $program ) use ( $user_id ) {
					return in_array( (int) $user_id, self::students( $program->ID ), true );
				}
			)
		);
	}

	/**
	 * The modules (course categories) of a programme.
	 *
	 * @param int $program_id Programme.
	 * @return int[]
	 */
	public static function modules( $program_id ) {
		return array_values( array_filter( array_map( 'absint', (array) get_post_meta( $program_id, self::MODULES, true ) ) ) );
	}

	/**
	 * The courses of some modules, each in the order of its path.
	 *
	 * @param int[] $term_ids Modules.
	 * @return int[]
	 */
	private static function module_courses( $term_ids ) {
		$ids = array();
		foreach ( $term_ids as $term_id ) {
			foreach ( Path::courses( $term_id ) as $course ) {
				$ids[] = (int) $course->ID;
			}
		}
		return $ids;
	}

	/**
	 * The single courses of a programme.
	 *
	 * @param int $program_id Programme.
	 * @return int[]
	 */
	private static function singles( $program_id ) {
		$ids = array();
		foreach ( array_map( 'absint', (array) get_post_meta( $program_id, self::COURSES, true ) ) as $course_id ) {
			if ( $course_id && 'publish' === get_post_status( $course_id ) && 'ta3lim_course' === get_post_type( $course_id ) ) {
				$ids[] = $course_id;
			}
		}
		return $ids;
	}

	/**
	 * Every course of a programme, in order: the courses of each module in the
	 * order of its path, then the single courses.
	 *
	 * @param int $program_id Programme.
	 * @return int[]
	 */
	public static function courses( $program_id ) {
		return array_values( array_unique( array_merge( self::module_courses( self::modules( $program_id ) ), self::singles( $program_id ) ) ) );
	}

	/**
	 * The modules a student is enrolled in: those of their programmes, and those
	 * an administrator gave them directly.
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function assigned_modules( $user_id ) {
		$ids = array_map( 'absint', (array) get_user_meta( $user_id, self::DIRECT, true ) );
		foreach ( self::of_user( $user_id ) as $program ) {
			$ids = array_merge( $ids, self::modules( $program->ID ) );
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * The courses a student reaches through their modules and programmes.
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function courses_of_user( $user_id ) {
		$ids = self::module_courses( self::assigned_modules( $user_id ) );
		foreach ( self::of_user( $user_id ) as $program ) {
			$ids = array_merge( $ids, self::singles( $program->ID ) );
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * The modules a student sees: the ones they are enrolled in, and the ones
	 * holding a course they already follow (so that nothing begun is lost).
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function modules_of_user( $user_id ) {
		static $cache = array();
		$user_id = (int) $user_id;
		if ( isset( $cache[ $user_id ] ) ) {
			return $cache[ $user_id ];
		}
		$ids = self::assigned_modules( $user_id );
		foreach ( Enrollment::user_courses( $user_id ) as $row ) {
			$terms = get_the_terms( (int) $row->course_id, 'ta3lim_course_cat' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$ids = array_merge( $ids, wp_list_pluck( $terms, 'term_id' ) );
			}
		}
		$cache[ $user_id ] = array_values( array_unique( array_map( 'intval', $ids ) ) );
		return $cache[ $user_id ];
	}

	/**
	 * Does this person see everything (administrators and instructors)?
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	public static function sees_all( $user_id ) {
		return $user_id && user_can( $user_id, 'edit_ta3lim_courses' );
	}

	/**
	 * Can the user open this module? Always, unless enrollment is kept to programmes.
	 *
	 * @param int $term_id Module.
	 * @param int $user_id User (0 for a visitor).
	 * @return bool
	 */
	public static function can_see_module( $term_id, $user_id ) {
		if ( ! self::only() || self::sees_all( $user_id ) ) {
			return true;
		}
		return $user_id && in_array( (int) $term_id, self::modules_of_user( $user_id ), true );
	}

	/**
	 * Can the user open this course and its steps? A course outside every module
	 * stays open to view (enrolling in it is decided elsewhere).
	 *
	 * @param int $course_id Course.
	 * @param int $user_id   User (0 for a visitor).
	 * @return bool
	 */
	public static function can_see_course( $course_id, $user_id ) {
		if ( ! self::only() || self::sees_all( $user_id ) || Enrollment::is_enrolled( $user_id, $course_id ) ) {
			return true;
		}
		if ( $user_id && in_array( (int) $course_id, self::courses_of_user( $user_id ), true ) ) {
			return true;
		}
		$terms = get_the_terms( $course_id, 'ta3lim_course_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return true;
		}
		foreach ( $terms as $term ) {
			if ( self::can_see_module( $term->term_id, $user_id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The page holding [ta3lim_modules] (remembered once found), else the dashboard.
	 *
	 * @return string
	 */
	public static function modules_url() {
		$page = (int) get_option( 'ta3lim_modules_page' );
		if ( ! $page || 'publish' !== get_post_status( $page ) || ! has_shortcode( (string) get_post_field( 'post_content', $page ), 'ta3lim_modules' ) ) {
			$page = 0;
			foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => 'ta3lim_modules', 'posts_per_page' => 20, 'no_found_rows' => true ) ) as $candidate ) {
				if ( has_shortcode( $candidate->post_content, 'ta3lim_modules' ) ) {
					$page = (int) $candidate->ID;
					break;
				}
			}
			update_option( 'ta3lim_modules_page', $page, false );
		}
		/**
		 * Where a student is sent back when a module is not open to them.
		 *
		 * @param string $url Address.
		 */
		return (string) apply_filters( 'ta3lim_modules_url', $page ? get_permalink( $page ) : ta3lim_dashboard_url() );
	}

	/**
	 * With enrollment kept to programmes, the addresses of a module the student is
	 * not enrolled in (its path, its courses, lessons and quizzes) lead back to the
	 * module catalogue with a short note.
	 */
	public static function guard() {
		if ( ! self::only() || is_admin() || wp_doing_ajax() ) {
			return;
		}
		$user_id = get_current_user_id();
		if ( self::sees_all( $user_id ) ) {
			return;
		}
		$blocked = false;
		if ( is_tax( 'ta3lim_course_cat' ) ) {
			$blocked = ! self::can_see_module( get_queried_object_id(), $user_id );
		} elseif ( is_singular( 'ta3lim_course' ) ) {
			$blocked = ! self::can_see_course( get_queried_object_id(), $user_id );
		} elseif ( is_singular( ta3lim_item_types() ) ) {
			$course  = ta3lim_item_course( get_queried_object_id() );
			$blocked = $course && ! self::can_see_course( $course, $user_id );
		} elseif ( is_singular() ) {
			$content = (string) get_post_field( 'post_content', get_queried_object_id() );
			if ( has_shortcode( $content, 'ta3lim_path' ) && preg_match_all( '/' . get_shortcode_regex( array( 'ta3lim_path' ) ) . '/', $content, $found, PREG_SET_ORDER ) ) {
				foreach ( $found as $shortcode ) {
					$term = Path::term( shortcode_parse_atts( $shortcode[3] ) );
					if ( $term && ! self::can_see_module( $term->term_id, $user_id ) ) {
						$blocked = true;
						break;
					}
				}
			}
		}
		if ( $blocked ) {
			$url = self::modules_url();
			if ( untrailingslashit( strtok( $url, '?' ) ) === untrailingslashit( home_url( strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), '?' ) ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				return; // Never send a page to itself.
			}
			wp_safe_redirect( add_query_arg( 'ta3lim_msg', 'no_module', $url ), 302 );
			exit;
		}
	}

	/**
	 * Is enrollment kept to programmes?
	 *
	 * @return bool
	 */
	public static function only() {
		return (bool) ta3lim_option( 'programs_only', 0 );
	}

	/**
	 * With enrollment kept to programmes, people enroll only in the courses of
	 * their programmes (and are enrolled in them for their part). Course staff
	 * keep their access.
	 *
	 * @param true|string $result    Current answer.
	 * @param int         $user_id   User.
	 * @param int         $course_id Course.
	 * @return true|string
	 */
	public static function only_programs( $result, $user_id, $course_id ) {
		if ( true !== $result || ! self::only() || ta3lim_can_manage_course( $course_id, $user_id ) ) {
			return $result;
		}
		return in_array( (int) $course_id, self::courses_of_user( $user_id ), true ) ? true : 'program';
	}

	/**
	 * Can this course open for the student now? Its place in an "in order"
	 * module and its required courses decide, not the open or closed setting.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	private static function ready( $user_id, $course_id ) {
		if ( true !== Path::check_order( true, $user_id, $course_id ) ) {
			return false;
		}
		foreach ( array_filter( array_map( 'absint', (array) get_post_meta( $course_id, '_ta3lim_prerequisites', true ) ) ) as $required ) {
			$row = Enrollment::get( $user_id, $required );
			if ( ! $row || 'completed' !== $row->status ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Enrolls a student in every course of their programmes that is open to them.
	 * A course they left (cancelled) stays left.
	 *
	 * @param int $user_id User.
	 * @return int Number of new enrollments.
	 */
	public static function sync( $user_id ) {
		$user_id = (int) $user_id;
		$opened  = array();
		foreach ( self::courses_of_user( $user_id ) as $course_id ) {
			if ( Enrollment::get( $user_id, $course_id ) || ! self::ready( $user_id, $course_id ) ) {
				continue;
			}
			$opened[] = $course_id;
		}
		if ( ! $opened ) {
			return 0;
		}
		// One notice for the lot rather than one per course.
		$quiet = count( $opened ) > 1;
		if ( $quiet ) {
			remove_action( 'ta3lim_enrolled', array( 'Ta3lim\\Notifications', 'on_enrolled' ), 10 );
		}
		$new = 0;
		foreach ( $opened as $course_id ) {
			$new += Enrollment::enroll( $user_id, $course_id ) ? 1 : 0;
		}
		if ( $quiet ) {
			add_action( 'ta3lim_enrolled', array( 'Ta3lim\\Notifications', 'on_enrolled' ), 10, 2 );
			if ( $new ) {
				/* translators: %d: number of courses */
				Notifications::send( $user_id, 'enrolled', sprintf( _n( '%d new course is open to you in your programme.', '%d new courses are open to you in your programme.', $new, 'ta3lim' ), $new ), ta3lim_dashboard_url() );
			}
		}
		return $new;
	}

	/**
	 * Keeps the visitor's enrollments in step with their programmes, once in a while.
	 */
	public static function sync_visitor() {
		$user_id = get_current_user_id();
		if ( ! $user_id || is_admin() || get_transient( 'ta3lim_program_sync_' . $user_id ) ) {
			return;
		}
		set_transient( 'ta3lim_program_sync_' . $user_id, 1, 10 * MINUTE_IN_SECONDS );
		self::sync( $user_id );
	}

	/**
	 * Boxes of the programme screen.
	 */
	public static function boxes() {
		add_meta_box( 'ta3lim-program-content', __( 'What the programme holds', 'ta3lim' ), array( __CLASS__, 'content_box' ), self::TYPE, 'normal', 'high' );
		add_meta_box( 'ta3lim-program-students', __( 'Students of the programme', 'ta3lim' ), array( __CLASS__, 'students_box' ), self::TYPE, 'normal', 'default' );
	}

	/**
	 * Modules and single courses.
	 *
	 * @param \WP_Post $post Programme.
	 */
	public static function content_box( $post ) {
		wp_nonce_field( 'ta3lim_program', '_ta3lim_program_nonce' );
		$modules = self::modules( $post->ID );
		$singles = array_map( 'absint', (array) get_post_meta( $post->ID, self::COURSES, true ) );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'ta3lim_course_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$courses = get_posts(
			array(
				'post_type'      => 'ta3lim_course',
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		?>
		<p><?php esc_html_e( 'Its students are enrolled in these courses as they open: all at once in a module, one after the other in a module set to “Open the courses one after the other”.', 'ta3lim' ); ?></p>
		<h4><?php esc_html_e( 'Whole modules', 'ta3lim' ); ?></h4>
		<?php if ( ! $terms || is_wp_error( $terms ) ) : ?>
			<p class="description"><?php esc_html_e( 'No course categories yet. Each category is a module.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<fieldset class="ta3lim-program__choices">
				<?php foreach ( $terms as $term ) : ?>
					<label>
						<input type="checkbox" name="ta3lim_program_modules[]" value="<?php echo (int) $term->term_id; ?>" <?php checked( in_array( (int) $term->term_id, $modules, true ) ); ?>>
						<?php echo esc_html( $term->name ); ?>
						<span class="description">
							<?php
							$count = count( Path::courses( $term->term_id ) );
							/* translators: %d: number of courses */
							echo esc_html( sprintf( _n( '(%d course)', '(%d courses)', $count, 'ta3lim' ), $count ) );
							?>
						</span>
					</label><br>
				<?php endforeach; ?>
			</fieldset>
		<?php endif; ?>
		<h4><?php esc_html_e( 'Single courses', 'ta3lim' ); ?></h4>
		<?php if ( ! $courses ) : ?>
			<p class="description"><?php esc_html_e( 'No published courses yet.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<details>
				<summary><?php esc_html_e( 'Choose courses outside the modules above', 'ta3lim' ); ?></summary>
				<fieldset class="ta3lim-program__choices">
					<?php foreach ( $courses as $course ) : ?>
						<label><input type="checkbox" name="ta3lim_program_courses[]" value="<?php echo (int) $course->ID; ?>" <?php checked( in_array( (int) $course->ID, $singles, true ) ); ?>> <?php echo esc_html( get_the_title( $course ) ); ?></label><br>
					<?php endforeach; ?>
				</fieldset>
			</details>
		<?php endif; ?>
		<?php
	}

	/**
	 * Students: the list, and a box to add several at once.
	 *
	 * @param \WP_Post $post Programme.
	 */
	public static function students_box( $post ) {
		$students = self::students( $post->ID );
		$courses  = self::courses( $post->ID );
		?>
		<?php if ( $students ) : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Courses completed', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Remove', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $students as $user_id ) : ?>
						<?php
						$user = get_userdata( $user_id );
						if ( ! $user ) {
							continue;
						}
						$done = 0;
						foreach ( $courses as $course_id ) {
							$row   = Enrollment::get( $user_id, $course_id );
							$done += $row && 'completed' === $row->status ? 1 : 0;
						}
						?>
						<tr>
							<td><?php echo esc_html( $user->display_name ); ?> <span class="description"><?php echo esc_html( $user->user_email ); ?></span></td>
							<td><?php echo esc_html( $done . ' / ' . count( $courses ) ); ?></td>
							<td><label><input type="checkbox" name="ta3lim_program_remove[]" value="<?php echo (int) $user_id; ?>"> <span class="screen-reader-text"><?php echo esc_html( $user->display_name ); ?></span></label></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'A student removed from the programme leaves the courses not yet completed, unless another of their programmes holds them. Their progress is kept.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'No students yet.', 'ta3lim' ); ?></p>
		<?php endif; ?>
		<p>
			<label for="ta3lim-program-add"><strong><?php esc_html_e( 'Add students', 'ta3lim' ); ?></strong></label><br>
			<textarea id="ta3lim-program-add" name="ta3lim_program_add" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'One e-mail or username per line', 'ta3lim' ); ?>"></textarea>
		</p>
		<p class="description"><?php esc_html_e( 'They need an account on the site. They are enrolled when you save the programme.', 'ta3lim' ); ?></p>
		<?php
	}

	/**
	 * Saves the programme and enrolls its students.
	 *
	 * @param int      $post_id Programme.
	 * @param \WP_Post $post    Programme.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['_ta3lim_program_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_ta3lim_program_nonce'] ) ), 'ta3lim_program' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_ta3lim' ) ) {
			return;
		}
		$modules = isset( $_POST['ta3lim_program_modules'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_program_modules'] ) ) ) ) : array();
		$modules = array_values(
			array_filter(
				$modules,
				static function ( $term_id ) {
					return (bool) term_exists( $term_id, 'ta3lim_course_cat' );
				}
			)
		);
		$singles = isset( $_POST['ta3lim_program_courses'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_program_courses'] ) ) ) ) : array();
		$singles = array_values(
			array_filter(
				$singles,
				static function ( $course_id ) {
					return 'ta3lim_course' === get_post_type( $course_id );
				}
			)
		);
		$before = self::courses( $post_id );
		update_post_meta( $post_id, self::MODULES, $modules );
		update_post_meta( $post_id, self::COURSES, $singles );

		$students = self::students( $post_id );
		$removed  = isset( $_POST['ta3lim_program_remove'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_program_remove'] ) ) : array();
		$unknown  = array();
		$lines    = isset( $_POST['ta3lim_program_add'] ) ? preg_split( '/[\r\n,;]+/', sanitize_textarea_field( wp_unslash( $_POST['ta3lim_program_add'] ) ) ) : array();
		foreach ( array_filter( array_map( 'trim', $lines ), 'strlen' ) as $login ) {
			$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
			if ( $user ) {
				$students[] = (int) $user->ID;
			} else {
				$unknown[] = $login;
			}
		}
		$students = array_values( array_diff( array_unique( $students ), $removed ) );
		update_post_meta( $post_id, self::STUDENTS, $students );

		// Students who leave, and courses that leave the programme: their unfinished enrollments end.
		foreach ( $removed as $user_id ) {
			self::release( $user_id, $before );
		}
		$dropped = array_diff( $before, self::courses( $post_id ) );
		if ( $dropped ) {
			foreach ( $students as $user_id ) {
				self::release( $user_id, $dropped );
			}
		}
		if ( 'publish' === $post->post_status ) {
			foreach ( $students as $user_id ) {
				self::sync( $user_id );
			}
		}
		if ( $unknown ) {
			set_transient( 'ta3lim_program_unknown_' . get_current_user_id(), array_slice( $unknown, 0, 50 ), MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Ends a student's unfinished enrollments in these courses, unless another of
	 * their programmes holds them. Progress is kept.
	 *
	 * @param int   $user_id User.
	 * @param int[] $courses Courses.
	 */
	private static function release( $user_id, $courses ) {
		$kept = self::courses_of_user( $user_id );
		foreach ( $courses as $course_id ) {
			$row = Enrollment::get( $user_id, $course_id );
			if ( $row && 'active' === $row->status && ! in_array( (int) $course_id, $kept, true ) ) {
				Enrollment::cancel( $user_id, $course_id );
			}
		}
	}

	/**
	 * The students enrolled in a module one by one.
	 *
	 * @param int $term_id Module.
	 * @return int[]
	 */
	public static function direct_students( $term_id ) {
		$ids = array();
		foreach ( get_users( array( 'meta_key' => self::DIRECT, 'fields' => 'ID', 'number' => 1000 ) ) as $user_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			if ( in_array( (int) $term_id, array_map( 'absint', (array) get_user_meta( $user_id, self::DIRECT, true ) ), true ) ) {
				$ids[] = (int) $user_id;
			}
		}
		return $ids;
	}

	/**
	 * Students screen: enroll students in a whole module, or take them out.
	 */
	public static function module_form() {
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			return;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'ta3lim_course_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( ! $terms || is_wp_error( $terms ) ) {
			return;
		}
		?>
		<h2 id="ta3lim-module-students"><?php esc_html_e( 'Enroll in a module', 'ta3lim' ); ?></h2>
		<p><?php esc_html_e( 'The students are enrolled in all the courses of the module as these open. For a whole group with several modules, a programme is easier.', 'ta3lim' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'ta3lim_module_students', '_ta3lim_nonce' ); ?>
			<input type="hidden" name="action" value="ta3lim_module_students">
			<p>
				<label for="ta3lim-module-pick"><?php esc_html_e( 'Module', 'ta3lim' ); ?></label><br>
				<select id="ta3lim-module-pick" name="term_id" required>
					<?php foreach ( $terms as $term ) : ?>
						<option value="<?php echo (int) $term->term_id; ?>">
							<?php
							$count = count( self::direct_students( $term->term_id ) );
							/* translators: 1: module, 2: number of students enrolled one by one */
							echo esc_html( sprintf( _n( '%1$s (%2$d student)', '%1$s (%2$d students)', $count, 'ta3lim' ), $term->name, $count ) );
							?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="ta3lim-module-users"><?php esc_html_e( 'Students', 'ta3lim' ); ?></label><br>
				<textarea id="ta3lim-module-users" name="users" rows="4" class="large-text" required placeholder="<?php esc_attr_e( 'One e-mail or username per line', 'ta3lim' ); ?>"></textarea>
			</p>
			<p>
				<button class="button button-primary" name="do" value="add"><?php esc_html_e( 'Enroll in the module', 'ta3lim' ); ?></button>
				<button class="button" name="do" value="remove"><?php esc_html_e( 'Take out of the module', 'ta3lim' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'Taken out, a student leaves the courses of the module not yet completed, unless a programme holds them. Their progress is kept.', 'ta3lim' ); ?></p>
		</form>
		<?php
	}

	/**
	 * Enrolls students in a module, or takes them out.
	 */
	public static function handle_module() {
		check_admin_referer( 'ta3lim_module_students', '_ta3lim_nonce' );
		$back = admin_url( 'admin.php?page=ta3lim-students' );
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_done', 'denied', $back ) );
			exit;
		}
		$term_id = isset( $_POST['term_id'] ) ? absint( $_POST['term_id'] ) : 0;
		$remove  = isset( $_POST['do'] ) && 'remove' === $_POST['do'];
		if ( ! term_exists( $term_id, 'ta3lim_course_cat' ) ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_done', 'denied', $back ) );
			exit;
		}
		$lines   = isset( $_POST['users'] ) ? preg_split( '/[\r\n,;]+/', sanitize_textarea_field( wp_unslash( $_POST['users'] ) ) ) : array();
		$unknown = array();
		$changed = 0;
		foreach ( array_filter( array_map( 'trim', $lines ), 'strlen' ) as $login ) {
			$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
			if ( ! $user ) {
				$unknown[] = $login;
				continue;
			}
			$mine = array_map( 'absint', (array) get_user_meta( $user->ID, self::DIRECT, true ) );
			if ( $remove ) {
				update_user_meta( $user->ID, self::DIRECT, array_values( array_diff( array_filter( $mine ), array( $term_id ) ) ) );
				self::release( $user->ID, self::module_courses( array( $term_id ) ) );
			} else {
				$mine[] = $term_id;
				update_user_meta( $user->ID, self::DIRECT, array_values( array_unique( array_filter( $mine ) ) ) );
				self::sync( $user->ID );
			}
			++$changed;
		}
		if ( $unknown ) {
			set_transient( 'ta3lim_program_unknown_' . get_current_user_id(), array_slice( $unknown, 0, 50 ), MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( add_query_arg( 'ta3lim_done', $changed ? ( $remove ? 'module_out' : 'module_in' ) : 'no_user', $back ) . '#ta3lim-module-students' );
		exit;
	}

	/**
	 * Tells which e-mails or usernames matched no account.
	 */
	public static function notice() {
		$unknown = get_transient( 'ta3lim_program_unknown_' . get_current_user_id() );
		if ( ! $unknown ) {
			return;
		}
		delete_transient( 'ta3lim_program_unknown_' . get_current_user_id() );
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'No account was found for:', 'ta3lim' ) . ' ' . esc_html( implode( ', ', $unknown ) ) . '</p></div>';
	}

	/**
	 * Columns of the programme list.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : '';
		unset( $columns['date'] );
		$columns['ta3lim_courses']  = __( 'Courses', 'ta3lim' );
		$columns['ta3lim_students'] = __( 'Students', 'ta3lim' );
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * A column of the programme list.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Programme.
	 */
	public static function column( $column, $post_id ) {
		if ( 'ta3lim_courses' === $column ) {
			echo (int) count( self::courses( $post_id ) );
		} elseif ( 'ta3lim_students' === $column ) {
			echo (int) count( self::students( $post_id ) );
		}
	}
}
