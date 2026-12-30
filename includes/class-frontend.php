<?php
/**
 * Front end: course, lesson and quiz pages are built inside the theme's
 * content area, so it works with classic and block themes alike.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the learning pages.
 */
class Frontend {

	/**
	 * Avoids rendering twice when a theme calls the_content again.
	 *
	 * @var bool
	 */
	private static $rendering = false;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'the_content', array( __CLASS__, 'content' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'rest_prepare_ta3lim_lesson', array( __CLASS__, 'protect_rest' ), 10, 2 );
		add_filter( 'rest_prepare_ta3lim_quiz', array( __CLASS__, 'protect_rest' ), 10, 2 );
		add_filter( 'rest_prepare_ta3lim_assignment', array( __CLASS__, 'protect_rest' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'login_wall' ) );
		add_filter( 'get_the_excerpt', array( __CLASS__, 'protect_excerpt' ), 20, 2 );
	}

	/**
	 * The REST API must not give away lessons to people who are not enrolled,
	 * nor a step that is still locked.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Lesson or quiz.
	 * @return \WP_REST_Response
	 */
	public static function protect_rest( $response, $post ) {
		if ( ta3lim_can_read_item( $post->ID ) ) {
			return $response;
		}
		$data = $response->get_data();
		foreach ( array( 'content', 'excerpt' ) as $field ) {
			if ( isset( $data[ $field ] ) && is_array( $data[ $field ] ) ) {
				$data[ $field ]['rendered']  = '';
				$data[ $field ]['protected'] = true;
				unset( $data[ $field ]['raw'] );
			}
		}
		$response->set_data( $data );
		return $response;
	}

	/**
	 * With "login to view courses", visitors are sent to the login page.
	 */
	public static function login_wall() {
		if ( is_user_logged_in() || ! ta3lim_option( 'login_to_view' ) ) {
			return;
		}
		if ( self::is_learning_page() && ! is_singular( 'page' ) || is_post_type_archive( 'ta3lim_course' ) || is_tax( array( 'ta3lim_course_cat', 'ta3lim_course_tag' ) ) ) {
			$url = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
			wp_safe_redirect( wp_login_url( $url ) );
			exit;
		}
	}

	/**
	 * No excerpt of a lesson for people who cannot open it.
	 *
	 * @param string   $excerpt Excerpt.
	 * @param \WP_Post $post    Post.
	 * @return string
	 */
	public static function protect_excerpt( $excerpt, $post = null ) {
		$post = get_post( $post );
		if ( $post && in_array( $post->post_type, ta3lim_item_types(), true ) && ! ta3lim_can_read_item( $post->ID ) ) {
			return '';
		}
		return $excerpt;
	}

	/**
	 * Styles and scripts.
	 */
	public static function assets() {
		wp_register_style( 'ta3lim', TA3LIM_URL . 'assets/css/front.css', array(), TA3LIM_VERSION );
		$color = sanitize_hex_color( ta3lim_option( 'brand_color' ) );
		if ( $color ) {
			wp_add_inline_style( 'ta3lim', ':root{--ta3lim-brand:' . $color . ';}' );
		}
		wp_register_script( 'ta3lim', TA3LIM_URL . 'assets/js/front.js', array(), TA3LIM_VERSION, true );
		wp_localize_script(
			'ta3lim',
			'ta3lim',
			array(
				'timeUp'  => __( 'Time is up. Your answers are being sent.', 'ta3lim' ),
				'confirm' => __( 'Hand in the quiz now? You will not be able to change your answers.', 'ta3lim' ),
				'left'       => __( 'Time left', 'ta3lim' ),
				'lowTime'    => __( 'A quarter of the time is left.', 'ta3lim' ),
				'lastMinute' => __( 'Last minute. Your answers will be handed in by themselves.', 'ta3lim' ),
				/* translators: 1: number of the question, 2: number of questions */
				'step'    => __( 'Question %1$d of %2$d', 'ta3lim' ),
			)
		);
		if ( self::is_learning_page() ) {
			wp_enqueue_style( 'ta3lim' );
			wp_enqueue_script( 'ta3lim' );
		}
	}

	/**
	 * Is this a course, lesson, quiz or a page with a Ta3lim shortcode?
	 *
	 * @return bool
	 */
	public static function is_learning_page() {
		if ( is_singular( array_merge( array( 'ta3lim_course' ), ta3lim_item_types() ) ) ) {
			return true;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		foreach ( array( 'ta3lim_courses', 'ta3lim_dashboard', 'ta3lim_path', 'ta3lim_modules' ) as $shortcode ) {
			if ( has_shortcode( $post->post_content, $shortcode ) ) {
				return true;
			}
		}
		return App_Page::is_app();
	}

	/**
	 * Body class for themes that want to style around us.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_learning_page() ) {
			$classes[] = 'ta3lim-page';
		}
		return $classes;
	}

	/**
	 * Replaces the content of course, lesson and quiz pages.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function content( $content ) {
		if ( self::$rendering || is_admin() ) {
			return $content;
		}
		$post = get_post();
		$main = $post && is_singular() && in_the_loop() && is_main_query() && (int) $post->ID === (int) get_queried_object_id();
		if ( ! $main ) {
			// Elsewhere (query loops, widgets...), a lesson's content stays reserved to its students.
			if ( $post && in_array( $post->post_type, ta3lim_item_types(), true ) && ! ta3lim_can_read_item( $post->ID ) ) {
				return '';
			}
			return $content;
		}
		$methods = array(
			'ta3lim_course'     => 'course',
			'ta3lim_lesson'     => 'lesson',
			'ta3lim_quiz'       => 'quiz',
			'ta3lim_assignment' => 'assignment',
		);
		if ( ! isset( $methods[ $post->post_type ] ) ) {
			return $content;
		}
		wp_enqueue_style( 'ta3lim' );
		wp_enqueue_script( 'ta3lim' );
		self::$rendering = true;
		$html            = call_user_func( array( __CLASS__, $methods[ $post->post_type ] ), $post, $content );
		self::$rendering = false;
		return $html;
	}

	/**
	 * Course page.
	 *
	 * @param \WP_Post $post    Course.
	 * @param string   $content Description.
	 * @return string
	 */
	public static function course( $post, $content ) {
		$user_id = get_current_user_id();
		$row     = $user_id ? Enrollment::get( $user_id, $post->ID ) : null;
		$enrolled = $row && 'cancelled' !== $row->status;
		/**
		 * What the course page shows (see templates/course.php): who manages it,
		 * the student's progress, the next step…
		 *
		 * @param array    $args Arguments of the template.
		 * @param \WP_Post $post Course.
		 */
		$args = apply_filters(
			'ta3lim_course_args',
			array(
				'course'      => $post,
				'content'     => $content,
				'user_id'     => $user_id,
				'enrolled'    => $enrolled,
				'enrollment'  => $row,
				'manager'     => ta3lim_can_manage_course( $post->ID ),
				'reader'      => ta3lim_is_reader( $post->ID ),
				'percent'     => $enrolled ? Progress::percent( $user_id, $post->ID ) : 0,
				'done'        => $enrolled ? Progress::completed_items( $user_id, $post->ID ) : array(),
				'next'        => $enrolled ? Progress::next_item( $user_id, $post->ID ) : 0,
				'can_enroll'  => $user_id ? Enrollment::can_enroll( $user_id, $post->ID ) : true,
				'certificate' => $user_id ? Certificate::get_for( $user_id, $post->ID ) : null,
				'students'    => Enrollment::count_students( $post->ID ),
			),
			$post
		);
		return ta3lim_template( 'course', $args );
	}

	/**
	 * Lesson page.
	 *
	 * @param \WP_Post $post    Lesson.
	 * @param string   $content Lesson content.
	 * @return string
	 */
	public static function lesson( $post, $content ) {
		if ( Reel::active( $post->ID ) ) {
			wp_enqueue_script( 'ta3lim-reel', TA3LIM_URL . 'assets/js/reel.js', array(), TA3LIM_VERSION, true );
			wp_localize_script(
				'ta3lim-reel',
				'ta3limReel',
				array(
					'soundOn'     => __( 'Turn the sound on', 'ta3lim' ),
					'soundOff'    => __( 'Turn the sound off', 'ta3lim' ),
					'finishFirst' => __( 'Finish this lesson first', 'ta3lim' ),
				)
			);
			$data            = Reel::data( $post, $content );
			$data['content'] = ta3lim_lower_headings( $data['content'] );
			return ta3lim_template( 'reel', $data );
		}
		$user_id   = get_current_user_id();
		$course_id = ta3lim_item_course( $post->ID );
		return ta3lim_template(
			'lesson',
			array(
				'lesson'    => $post,
				'content'   => ta3lim_lower_headings( $content ),
				'course_id' => $course_id,
				'user_id'   => $user_id,
				'access'    => ta3lim_can_access_item( $post->ID ),
				'locked'    => Progress::is_locked( $user_id, $post->ID ),
				'enrolled'  => Enrollment::is_enrolled( $user_id, $course_id ),
				'done'      => $user_id ? Progress::completed_items( $user_id, $course_id ) : array(),
				'complete'  => $user_id && Progress::is_complete( $user_id, $post->ID ),
				'around'    => Progress::neighbours( $post->ID ),
			)
		);
	}

	/**
	 * Assignment page.
	 *
	 * @param \WP_Post $post    Assignment.
	 * @param string   $content Instructions.
	 * @return string
	 */
	public static function assignment( $post, $content ) {
		$user_id   = get_current_user_id();
		$course_id = ta3lim_item_course( $post->ID );
		return ta3lim_template(
			'assignment',
			array(
				'assignment' => $post,
				'content'    => ta3lim_lower_headings( $content ),
				'course_id'  => $course_id,
				'user_id'    => $user_id,
				'access'     => ta3lim_can_access_item( $post->ID ),
				'locked'     => Progress::is_locked( $user_id, $post->ID ),
				'enrolled'   => Enrollment::is_enrolled( $user_id, $course_id ),
				'done'       => $user_id ? Progress::completed_items( $user_id, $course_id ) : array(),
				'around'     => Progress::neighbours( $post->ID ),
				'settings'   => Assignments::settings( $post->ID ),
				'submission' => $user_id ? Assignments::latest( $user_id, $post->ID ) : null,
				'deadline'   => Assignments::deadline( $user_id, $post->ID ),
				'can_submit' => Assignments::can_submit( $user_id, $post->ID ),
			)
		);
	}

	/**
	 * Quiz page: intro, questions or result.
	 *
	 * @param \WP_Post $post    Quiz.
	 * @param string   $content Quiz description.
	 * @return string
	 */
	public static function quiz( $post, $content ) {
		$user_id   = get_current_user_id();
		$course_id = ta3lim_item_course( $post->ID );
		$args      = array(
			'quiz'      => $post,
			'content'   => $content,
			'course_id' => $course_id,
			'user_id'   => $user_id,
			'access'    => ta3lim_can_access_item( $post->ID ),
			'locked'    => Progress::is_locked( $user_id, $post->ID ),
			'settings'  => Quiz::settings( $post->ID ),
			'count'     => count( Quiz::questions( $post->ID ) ),
			'done'      => $user_id ? Progress::completed_items( $user_id, $course_id ) : array(),
			'around'    => Progress::neighbours( $post->ID ),
			'attempt'   => null,
			'view'      => 'intro',
			'attempts'  => array(),
			'left'      => null,
		);
		if ( $user_id && $args['access'] ) {
			$shown = isset( $_GET['attempt'] ) ? absint( $_GET['attempt'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$open  = Exam::showing();
			if ( $open && (int) $open->quiz_id === (int) $post->ID ) {
				$args['view']    = 'form';
				$args['attempt'] = $open;
			} elseif ( $shown ) {
				$attempt = Quiz::get_attempt( $shown );
				if ( $attempt && (int) $attempt->user_id === $user_id && (int) $attempt->quiz_id === (int) $post->ID ) {
					$args['view']    = 'result';
					$args['attempt'] = $attempt;
				}
			}
			$args['attempts'] = array_filter(
				Quiz::user_attempts( $user_id, $post->ID ),
				static function ( $attempt ) {
					return 'in_progress' !== $attempt->status;
				}
			);
			$args['left']     = Quiz::attempts_left( $user_id, $post->ID );
		}
		return ta3lim_template( 'quiz', $args );
	}
}
