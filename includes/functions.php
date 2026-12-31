<?php
/**
 * Helper functions available everywhere (themes included).
 *
 * @package Ta3lim
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values of the settings.
 *
 * @return array
 */
function ta3lim_default_settings() {
	return array(
		'courses_page'         => 0,
		'dashboard_page'       => 0,
		'courses_per_page'     => 12,
		'instructor_publish'   => 0,
		'instructors_read'     => 0,
		'allow_applications'   => 1,
		'brand_color'          => '#2547B5',
		'certificate_org'      => '',
		'certificate_signer'   => '',
		'delete_on_uninstall'  => 0,
		// Courses.
		'login_to_view'        => 0,
		'course_reset'         => 1,
		'programs_only'        => 0,
		'hide_blocks'          => array(),
		// Community.
		'reviews'              => 1,
		'reviews_moderation'   => 0,
		'discussions'          => 1,
		'wishlist'             => 1,
		// Quizzes.
		'quiz_grade_method'    => 'highest',
		'quiz_time_up'         => 'submit',
		// Assignments.
		'assignment_max_mb'    => 10,
		// Emails (event => on/off).
		'emails'               => array_fill_keys( array( 'enrolled', 'course_completed', 'quiz_to_review', 'quiz_graded', 'assignment_submitted', 'assignment_graded', 'question', 'answer', 'announcement', 'review', 'live', 'coach' ), 1 ),
	);
}

/**
 * Events that can send an e-mail, with their label.
 *
 * @return string[]
 */
function ta3lim_email_events() {
	return array(
		'enrolled'            => __( 'A student is enrolled in a course (to the student)', 'ta3lim' ),
		'course_completed'    => __( 'A course is completed (to the student, with the certificate)', 'ta3lim' ),
		'quiz_to_review'      => __( 'A quiz waits for a grade (to the instructors)', 'ta3lim' ),
		'quiz_graded'         => __( 'A quiz has been graded (to the student)', 'ta3lim' ),
		'assignment_submitted'=> __( 'An assignment is handed in (to the instructors)', 'ta3lim' ),
		'assignment_graded'   => __( 'An assignment has been graded (to the student)', 'ta3lim' ),
		'question'            => __( 'A student asks a question (to the instructors)', 'ta3lim' ),
		'answer'              => __( 'Someone answers a question (to the person who asked)', 'ta3lim' ),
		'announcement'        => __( 'A new announcement (to the students of the course)', 'ta3lim' ),
		'review'              => __( 'A new review (to the instructors)', 'ta3lim' ),
		'live'                => __( 'A live session is scheduled, and one hour before it starts (to the students)', 'ta3lim' ),
		'coach'               => __( 'An instructor writes to a student, gives a challenge, a badge or one more attempt (to the student)', 'ta3lim' ),
	);
}

/**
 * Blocks of the course page that can be hidden in the settings.
 *
 * @return string[]
 */
function ta3lim_course_blocks() {
	return array(
		'author'       => __( 'Instructor name at the top', 'ta3lim' ),
		'level'        => __( 'Level', 'ta3lim' ),
		'duration'     => __( 'Duration', 'ta3lim' ),
		'students'     => __( 'Number of students', 'ta3lim' ),
		'updated'      => __( 'Last update date', 'ta3lim' ),
		'outcomes'     => __( 'What you will learn', 'ta3lim' ),
		'requirements' => __( 'Requirements', 'ta3lim' ),
		'instructor'   => __( 'Instructor box', 'ta3lim' ),
		'reviews'      => __( 'Reviews', 'ta3lim' ),
	);
}

/**
 * Should a block of the course page be shown?
 *
 * @param string $block Block key (see ta3lim_course_blocks()).
 * @return bool
 */
function ta3lim_show( $block ) {
	return ! in_array( $block, (array) ta3lim_option( 'hide_blocks' ), true );
}

/**
 * Post types that can be a step of a course.
 *
 * @return string[]
 */
function ta3lim_item_types() {
	return array( 'ta3lim_lesson', 'ta3lim_quiz', 'ta3lim_assignment' );
}

/**
 * Short type of a step: lesson, quiz or assignment.
 *
 * @param int $item_id Item.
 * @return string
 */
function ta3lim_item_kind( $item_id ) {
	$types = array(
		'ta3lim_lesson'     => 'lesson',
		'ta3lim_quiz'       => 'quiz',
		'ta3lim_assignment' => 'assignment',
	);
	$type  = get_post_type( $item_id );
	return isset( $types[ $type ] ) ? $types[ $type ] : '';
}

/**
 * Everyone who teaches a course: its author first, then the co-instructors.
 *
 * @param int $course_id Course.
 * @return int[]
 */
function ta3lim_course_instructors( $course_id ) {
	$author = (int) get_post_field( 'post_author', $course_id );
	$others = array_map( 'absint', (array) get_post_meta( $course_id, '_ta3lim_instructors', true ) );
	return array_values( array_unique( array_filter( array_merge( array( $author ), $others ) ) ) );
}

/**
 * Read one setting.
 *
 * @param string $key     Setting name.
 * @param mixed  $default Fallback when not set.
 * @return mixed
 */
function ta3lim_option( $key, $default = null ) {
	$settings = get_option( 'ta3lim_settings', array() );
	$defaults = ta3lim_default_settings();
	if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) {
		return $settings[ $key ];
	}
	if ( null !== $default ) {
		return $default;
	}
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : null;
}

/**
 * Render a template. A theme can override it with yourtheme/ta3lim/<name>.php.
 *
 * @param string $name Template name without extension.
 * @param array  $args Variables given to the template.
 * @return string HTML.
 */
function ta3lim_template( $name, $args = array() ) {
	$name     = sanitize_file_name( $name );
	$override = locate_template( 'ta3lim/' . $name . '.php' );
	$file     = $override ? $override : TA3LIM_DIR . 'templates/' . $name . '.php';
	$file     = apply_filters( 'ta3lim_template_file', $file, $name, $args );
	if ( ! is_readable( $file ) ) {
		return '';
	}
	ob_start();
	( static function ( $ta3lim_file, $args ) {
		include $ta3lim_file;
	} )( $file, $args );
	return (string) ob_get_clean();
}

/**
 * The curriculum of a course: a list of topics, each with its items.
 *
 * @param int $course_id Course ID.
 * @return array[] Topics: title, summary, items (type, id).
 */
function ta3lim_curriculum( $course_id ) {
	$raw = get_post_meta( $course_id, '_ta3lim_curriculum', true );
	$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	return is_array( $data ) ? $data : array();
}

/**
 * The lessons and quizzes of a course, in order, as post IDs.
 *
 * @param int  $course_id     Course ID.
 * @param bool $published_only Leave out drafts (used for progress). What is in the trash is always left out.
 * @return int[]
 */
function ta3lim_course_items( $course_id, $published_only = true ) {
	$ids = array();
	foreach ( ta3lim_curriculum( $course_id ) as $topic ) {
		if ( empty( $topic['items'] ) || ! is_array( $topic['items'] ) ) {
			continue;
		}
		foreach ( $topic['items'] as $item ) {
			$id   = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			$post = $id ? get_post( $id ) : null;
			if ( ! $post || ! in_array( $post->post_type, ta3lim_item_types(), true ) ) {
				continue;
			}
			if ( 'trash' === $post->post_status || ( $published_only && 'publish' !== $post->post_status ) ) {
				continue;
			}
			$ids[] = $id;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * The course a lesson or quiz belongs to.
 *
 * @param int $item_id Lesson or quiz ID.
 * @return int Course ID or 0.
 */
function ta3lim_item_course( $item_id ) {
	return absint( get_post_meta( $item_id, '_ta3lim_course_id', true ) );
}

/**
 * Can this user edit (and so see everything of) the course?
 *
 * @param int      $course_id Course ID.
 * @param int|null $user_id   User, current one by default.
 * @return bool
 */
function ta3lim_can_manage_course( $course_id, $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return $user_id && $course_id && user_can( $user_id, 'edit_post', $course_id );
}

/**
 * Does every instructor read every lesson, the courses of the others included?
 *
 * @return bool
 */
function ta3lim_instructors_read() {
	return (bool) ta3lim_option( 'instructors_read' );
}

/**
 * Does this user read the lessons of a course as an instructor of the school:
 * without managing it and without being one of its students?
 *
 * @param int      $course_id Course ID.
 * @param int|null $user_id   User, current one by default.
 * @return bool
 */
function ta3lim_is_reader( $course_id, $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return $user_id && $course_id && ta3lim_instructors_read()
		&& 'publish' === get_post_status( $course_id )
		&& \Ta3lim\Roles::is_instructor( $user_id )
		&& ! ta3lim_can_manage_course( $course_id, $user_id )
		&& ! \Ta3lim\Enrollment::is_enrolled( $user_id, $course_id );
}

/**
 * Can this user open a lesson or a quiz?
 *
 * @param int      $item_id Lesson or quiz ID.
 * @param int|null $user_id User, current one by default.
 * @return bool
 */
function ta3lim_can_access_item( $item_id, $user_id = null ) {
	$user_id   = null === $user_id ? get_current_user_id() : (int) $user_id;
	$course_id = ta3lim_item_course( $item_id );
	if ( ! $course_id ) {
		return $user_id && user_can( $user_id, 'edit_post', $item_id );
	}
	if ( ta3lim_can_manage_course( $course_id, $user_id ) ) {
		return true;
	}
	if ( 'ta3lim_lesson' === get_post_type( $item_id ) && get_post_meta( $item_id, '_ta3lim_preview', true ) ) {
		return true;
	}
	// They read the lessons, not the quizzes: a quiz page is made to be taken.
	if ( 'ta3lim_lesson' === get_post_type( $item_id ) && ta3lim_is_reader( $course_id, $user_id ) ) {
		return true;
	}
	return $user_id && \Ta3lim\Enrollment::is_enrolled( $user_id, $course_id );
}

/**
 * Can this user read a step now? Like its page: open to the user, and not
 * locked (steps in order, content drip, quizzes after the lessons). Nothing is
 * readable while the user takes a quiz.
 *
 * @param int      $item_id Step.
 * @param int|null $user_id User, current one by default.
 * @return bool
 */
function ta3lim_can_read_item( $item_id, $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return ta3lim_can_access_item( $item_id, $user_id ) && ! \Ta3lim\Progress::is_locked( $user_id, $item_id ) && ! \Ta3lim\Exam::running( $user_id );
}

/**
 * Embed a video from a URL (YouTube, Vimeo... or a direct file).
 *
 * @param string $url Video URL.
 * @return string HTML.
 */
function ta3lim_video_html( $url ) {
	$url = esc_url_raw( trim( (string) $url ) );
	if ( '' === $url ) {
		return '';
	}
	if ( preg_match( '/\.(mp4|webm|ogv|m4v|mov)(\?.*)?$/i', $url ) ) {
		$html = wp_video_shortcode( array( 'src' => $url ) );
	} else {
		$html = wp_oembed_get( $url );
	}
	if ( ! $html ) {
		$html = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a>';
	}
	return '<div class="ta3lim-video">' . $html . '</div>';
}

/**
 * A percentage, written the same way everywhere ("80 %").
 *
 * @param float $value Percentage.
 * @return string
 */
function ta3lim_percent( $value ) {
	return number_format_i18n( round( $value ) ) . "\xC2\xA0%";
}

/**
 * Human readable duration from minutes.
 *
 * @param int $minutes Minutes.
 * @return string
 */
function ta3lim_duration( $minutes ) {
	$minutes = absint( $minutes );
	if ( ! $minutes ) {
		return '';
	}
	$h = intdiv( $minutes, 60 );
	$m = $minutes % 60;
	if ( $h && $m ) {
		/* translators: 1: hours, 2: minutes */
		return sprintf( __( '%1$d h %2$d min', 'ta3lim' ), $h, $m );
	}
	if ( $h ) {
		/* translators: %d: hours */
		return sprintf( __( '%d h', 'ta3lim' ), $h );
	}
	/* translators: %d: minutes */
	return sprintf( __( '%d min', 'ta3lim' ), $m );
}

/**
 * Course levels.
 *
 * @return string[]
 */
function ta3lim_levels() {
	return array(
		'all'          => __( 'All levels', 'ta3lim' ),
		'beginner'     => __( 'Beginner', 'ta3lim' ),
		'intermediate' => __( 'Intermediate', 'ta3lim' ),
		'expert'       => __( 'Expert', 'ta3lim' ),
	);
}

/**
 * URL of the front-end dashboard, optionally on a tab.
 *
 * @param string $tab Tab slug.
 * @return string
 */
function ta3lim_dashboard_url( $tab = '' ) {
	$page = (int) ta3lim_option( 'dashboard_page' );
	$url  = $page ? get_permalink( $page ) : home_url( '/' );
	return $tab ? add_query_arg( 'tab', $tab, $url ) : $url;
}

/**
 * Points without a useless decimal: "5", "7,5".
 *
 * @param float $value Points.
 * @return string
 */
function ta3lim_number( $value ) {
	$value = round( (float) $value, 1 );
	return number_format_i18n( $value, floor( $value ) === $value ? 0 : 1 );
}

/**
 * The title of the page is its only first-level title: the headings of a text
 * that uses that level go down one step.
 *
 * @param string $html Content of a lesson or an assignment.
 * @return string
 */
function ta3lim_lower_headings( $html ) {
	if ( ! preg_match( '/<h1[\s>]/i', $html ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<(/?)h([1-5])(?=[\s>])#i',
		static function ( $m ) {
			return '<' . $m[1] . 'h' . ( (int) $m[2] + 1 );
		},
		$html
	);
}

/**
 * A step with its course, for a message read away from the page: "Lesson (Course)".
 *
 * @param int $post_id Step or course.
 * @return string
 */
function ta3lim_full_title( $post_id ) {
	$title  = get_the_title( $post_id );
	$course = 'ta3lim_course' === get_post_type( $post_id ) ? 0 : ta3lim_item_course( $post_id );
	return $course ? $title . ' (' . get_the_title( $course ) . ')' : $title;
}

/**
 * URL of a form handler (admin-post.php) action.
 *
 * @return string
 */
function ta3lim_action_url() {
	return admin_url( 'admin-post.php' );
}

/**
 * The nonce of a form. wp_nonce_field() gives its field an id, and a page can
 * hold several forms: this one has none.
 *
 * @param string $action Action name.
 * @return string HTML.
 */
function ta3lim_nonce_field( $action ) {
	return '<input type="hidden" name="_ta3lim_nonce" value="' . esc_attr( wp_create_nonce( $action ) ) . '">' . wp_referer_field( false );
}

/**
 * Hidden fields every front-end form needs.
 *
 * @param string $action Action name.
 * @return string HTML.
 */
function ta3lim_form_fields( $action ) {
	return '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">'
		. ta3lim_nonce_field( $action );
}

/**
 * A date stored in UTC, shown in the site's timezone and format.
 *
 * @param string $gmt MySQL datetime in UTC.
 * @return string
 */
function ta3lim_date( $gmt ) {
	if ( ! $gmt ) {
		return '';
	}
	// wp_date() turns the time zone and translates the month names; get_date_from_gmt() does not translate.
	return wp_date( get_option( 'date_format' ), strtotime( $gmt . ' UTC' ) );
}

/**
 * Show a one-time notice after a redirect (?ta3lim_msg=...).
 *
 * @return string HTML.
 */
function ta3lim_flash() {
	$code = isset( $_GET['ta3lim_msg'] ) ? sanitize_key( wp_unslash( $_GET['ta3lim_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $code ) {
		return '';
	}
	$messages = array(
		'enrolled'      => array( 'success', __( 'You are enrolled. Happy learning!', 'ta3lim' ) ),
		'completed'     => array( 'success', __( 'Lesson completed.', 'ta3lim' ) ),
		'course_done'   => array( 'success', __( 'Congratulations, you have completed this course!', 'ta3lim' ) ),
		'applied'       => array( 'success', __( 'Your application has been sent. An administrator will review it.', 'ta3lim' ) ),
		'locked'        => array( 'error', __( 'Finish the previous steps first.', 'ta3lim' ) ),
		'no_access'     => array( 'error', __( 'You need to enroll in this course first.', 'ta3lim' ) ),
		'full'          => array( 'error', __( 'This course is full.', 'ta3lim' ) ),
		'closed'        => array( 'error', __( 'Enrollment is closed for this course.', 'ta3lim' ) ),
		'prerequisites' => array( 'error', __( 'Complete the required courses first.', 'ta3lim' ) ),
		'program'       => array( 'error', __( 'This course is part of a programme. Your teachers enroll you in it.', 'ta3lim' ) ),
		'no_module'     => array( 'error', __( 'This module is not open to you. Here are your modules.', 'ta3lim' ) ),
		'quiz_left'     => array( 'info', __( 'You left the quiz: the answers you had given are handed in.', 'ta3lim' ) ),
		'no_attempts'   => array( 'error', __( 'You have no attempts left for this quiz.', 'ta3lim' ) ),
		'reviewed'      => array( 'success', __( 'Thank you for your review.', 'ta3lim' ) ),
		'review_held'   => array( 'success', __( 'Thank you. Your review will appear once it is approved.', 'ta3lim' ) ),
		'posted'        => array( 'success', __( 'Your message is posted.', 'ta3lim' ) ),
		'post_edited'   => array( 'success', __( 'Your changes are saved.', 'ta3lim' ) ),
		'post_deleted'  => array( 'success', __( 'The message is deleted.', 'ta3lim' ) ),
		'wishlisted'    => array( 'success', __( 'Added to your wishlist.', 'ta3lim' ) ),
		'unwishlisted'  => array( 'success', __( 'Removed from your wishlist.', 'ta3lim' ) ),
		'reset'         => array( 'success', __( 'Your progress is reset. You can start the course again.', 'ta3lim' ) ),
		'submitted'     => array( 'success', __( 'Your assignment is handed in.', 'ta3lim' ) ),
		'too_late'      => array( 'error', __( 'The deadline of this assignment has passed.', 'ta3lim' ) ),
		'file_error'    => array( 'error', __( 'A file could not be uploaded. Check its type and size.', 'ta3lim' ) ),
		'empty'         => array( 'error', __( 'Write something first.', 'ta3lim' ) ),
		'not_open'      => array( 'error', __( 'This step is not open yet.', 'ta3lim' ) ),
		'published'     => array( 'success', __( 'The results are published. The students can see them now.', 'ta3lim' ) ),
		'extra_time'    => array( 'success', __( 'The extra time is saved.', 'ta3lim' ) ),
		'note_saved'    => array( 'success', __( 'The note is saved. Only the instructors can read it.', 'ta3lim' ) ),
		'note_deleted'  => array( 'success', __( 'The note is deleted.', 'ta3lim' ) ),
		'message_sent'  => array( 'success', __( 'The message is sent.', 'ta3lim' ) ),
		'challenge_sent'=> array( 'success', __( 'The challenge is sent.', 'ta3lim' ) ),
		'photo_saved'   => array( 'success', __( 'The photo is saved.', 'ta3lim' ) ),
		'photo_removed' => array( 'success', __( 'The photo is removed.', 'ta3lim' ) ),
		'photo_error'   => array( 'error', __( 'This photo could not be saved. Choose a JPG, PNG or WebP image, not too heavy.', 'ta3lim' ) ),
		'badge_given'   => array( 'success', __( 'The badge is given.', 'ta3lim' ) ),
		'no_badge'      => array( 'error', __( 'Choose a badge first.', 'ta3lim' ) ),
		'unlocked'      => array( 'success', __( 'The theme is open to the student.', 'ta3lim' ) ),
		'theme_reset'   => array( 'success', __( 'The theme starts over for the student.', 'ta3lim' ) ),
		'retry'         => array( 'success', __( 'The student can take the quiz once more.', 'ta3lim' ) ),
		'challenge_done'=> array( 'success', __( 'Well done! Your instructor will see it.', 'ta3lim' ) ),
		'error'         => array( 'error', __( 'Something went wrong. Please try again.', 'ta3lim' ) ),
	);
	if ( ! isset( $messages[ $code ] ) ) {
		return '';
	}
	return '<div class="ta3lim-notice ta3lim-notice--' . esc_attr( $messages[ $code ][0] ) . '" role="status">' . esc_html( $messages[ $code ][1] ) . '</div>';
}
