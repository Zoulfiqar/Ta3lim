<?php
/**
 * Questions and answers under a course, a lesson or an assignment.
 *
 * Only the students of the course and its instructors can read and write.
 * They are WordPress comments of type ta3lim_question; an answer is a
 * reply to the question.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Discussions.
 */
class Discussions {

	const TYPE = 'ta3lim_question';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_discussion', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_ta3lim_discussion', array( 'Ta3lim\\Actions', 'login_first' ) );
		foreach ( array( 'edit', 'delete' ) as $action ) {
			add_action( 'admin_post_ta3lim_discussion_' . $action, array( __CLASS__, 'handle_' . $action ) );
			add_action( 'admin_post_nopriv_ta3lim_discussion_' . $action, array( 'Ta3lim\\Actions', 'login_first' ) );
		}
		add_filter( 'comment_feed_where', array( __CLASS__, 'hide_from_feeds' ) );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'protect_rest' ), 10, 3 );
	}

	/**
	 * Comment feeds are public: our questions and reviews stay out of them.
	 *
	 * @param string $where SQL condition.
	 * @return string
	 */
	public static function hide_from_feeds( $where ) {
		return $where . " AND comment_type NOT IN ('" . implode( "','", array_map( 'esc_sql', Reviews::comment_types() ) ) . "')";
	}

	/**
	 * The REST API gives any approved comment by its number: a question is
	 * only for the people of the course.
	 *
	 * @param mixed            $response Response so far.
	 * @param array            $handler  Handler.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public static function protect_rest( $response, $handler, $request ) {
		unset( $handler );
		if ( is_wp_error( $response ) || ! preg_match( '#^/wp/v2/comments/(\d+)/?$#i', $request->get_route(), $m ) ) {
			return $response;
		}
		$comment = get_comment( (int) $m[1] );
		if ( ! $comment || self::TYPE !== $comment->comment_type || current_user_can( 'moderate_comments' ) || self::can_use( get_current_user_id(), (int) $comment->comment_post_ID ) ) {
			return $response;
		}
		return new \WP_Error( 'rest_comment_invalid_id', __( 'This message does not exist, or you cannot read it.', 'ta3lim' ), array( 'status' => 404 ) );
	}

	/**
	 * Course of a post (the course itself, or the course of a step).
	 *
	 * @param int $post_id Course or step.
	 * @return int
	 */
	public static function course_of( $post_id ) {
		return 'ta3lim_course' === get_post_type( $post_id ) ? (int) $post_id : ta3lim_item_course( $post_id );
	}

	/**
	 * Can the user read and write here?
	 *
	 * @param int $user_id User.
	 * @param int $post_id Course or step.
	 * @return bool
	 */
	public static function can_use( $user_id, $post_id ) {
		$course = self::course_of( $post_id );
		if ( ! $user_id || ! $course || ! ta3lim_option( 'discussions' ) ) {
			return false;
		}
		return ta3lim_can_manage_course( $course, $user_id ) || Enrollment::is_enrolled( $user_id, $course );
	}

	/**
	 * Questions of a post, oldest first, each with its answers.
	 *
	 * @param int $post_id Course or step.
	 * @return array[] question (WP_Comment), answers (WP_Comment[]).
	 */
	public static function thread( $post_id ) {
		$all = get_comments(
			array(
				'post_id' => $post_id,
				'type'    => self::TYPE,
				'status'  => 'approve',
				'orderby' => 'comment_date_gmt',
				'order'   => 'ASC',
				'number'  => 500,
			)
		);
		$questions = array();
		foreach ( $all as $c ) {
			if ( ! (int) $c->comment_parent ) {
				$questions[ (int) $c->comment_ID ] = array( 'question' => $c, 'answers' => array() );
			}
		}
		foreach ( $all as $c ) {
			$parent = (int) $c->comment_parent;
			if ( $parent && isset( $questions[ $parent ] ) ) {
				$questions[ $parent ]['answers'][] = $c;
			}
		}
		return array_reverse( array_values( $questions ) );
	}

	/**
	 * Latest questions in the courses of an instructor.
	 *
	 * @param int  $user_id         Instructor.
	 * @param bool $unanswered_only Only those no instructor answered yet.
	 * @param int  $number          How many.
	 * @param int[]|null $courses   Courses to look at (null: those the instructor teaches).
	 * @return \WP_Comment[]
	 */
	public static function for_instructor( $user_id, $unanswered_only = true, $number = 30, $courses = null ) {
		$courses = null === $courses ? Instructors::course_ids( $user_id ) : $courses;
		if ( ! $courses ) {
			return array();
		}
		$args = array(
			'type'       => self::TYPE,
			'parent'     => 0,
			'status'     => 'approve',
			'number'     => $number,
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => 'ta3lim_course',
					'value'   => $courses,
					'compare' => 'IN',
				),
			),
		);
		if ( $unanswered_only ) {
			$args['meta_query'][] = array(
				'key'     => 'ta3lim_answered',
				'compare' => 'NOT EXISTS',
			);
		}
		return get_comments( $args );
	}

	/**
	 * Saves a question or an answer.
	 */
	public static function handle() {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ta3lim_discussion' ) ) {
			wp_die( esc_html__( 'This link has expired. Go back and try again.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$parent  = isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0;
		$text    = isset( $_POST['message'] ) ? trim( mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ), 0, 5000 ) ) : '';
		$user_id = get_current_user_id();
		$url     = get_permalink( $post_id );
		$back    = static function ( $code, $anchor = 'ta3lim-discussion' ) use ( $url ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_msg', $code, $url ) . '#' . $anchor );
			exit;
		};
		if ( ! $url || ! self::can_use( $user_id, $post_id ) ) {
			$back( 'error' );
		}
		if ( '' === $text ) {
			$back( 'empty' );
		}
		$question = $parent ? get_comment( $parent ) : null;
		if ( $parent && ( ! $question || self::TYPE !== $question->comment_type || (int) $question->comment_post_ID !== $post_id || (int) $question->comment_parent || get_comment_meta( $parent, 'ta3lim_removed', true ) ) ) {
			$back( 'error' );
		}
		$course = self::course_of( $post_id );
		$user   = wp_get_current_user();
		$id     = (int) wp_insert_comment(
			wp_slash(
				array(
					'comment_post_ID'      => $post_id,
					'comment_parent'       => $parent,
					'comment_content'      => $text,
					'comment_type'         => self::TYPE,
					'user_id'              => $user_id,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
					'comment_approved'     => 1,
				)
			)
		);
		if ( ! $id ) {
			$back( 'error' );
		}
		update_comment_meta( $id, 'ta3lim_course', $course );
		$link = $url . '#ta3lim-q-' . ( $parent ? $parent : $id );
		if ( ! $parent ) {
			Notifications::send(
				array_diff( ta3lim_course_instructors( $course ), array( $user_id ) ),
				'question',
				/* translators: 1: student name, 2: lesson or course title */
				sprintf( __( '%1$s asked a question on “%2$s”.', 'ta3lim' ), $user->display_name, ta3lim_full_title( $post_id ) ),
				$link,
				$text
			);
		} else {
			if ( ta3lim_can_manage_course( $course, $user_id ) ) {
				update_comment_meta( $parent, 'ta3lim_answered', 1 );
			}
			if ( (int) $question->user_id !== $user_id ) {
				Notifications::send(
					(int) $question->user_id,
					'answer',
					/* translators: 1: name, 2: lesson or course title */
					sprintf( __( '%1$s answered your question on “%2$s”.', 'ta3lim' ), $user->display_name, ta3lim_full_title( $post_id ) ),
					$link,
					$text
				);
			}
		}
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', 'posted', $url ) . '#ta3lim-q-' . ( $parent ? $parent : $id ) );
		exit;
	}

	/**
	 * May the user change the text? Only its author, while still in the course.
	 *
	 * @param int         $user_id User.
	 * @param \WP_Comment $comment Question or answer.
	 * @return bool
	 */
	public static function can_edit( $user_id, $comment ) {
		return self::TYPE === $comment->comment_type && $user_id && (int) $comment->user_id === (int) $user_id
			&& self::can_use( $user_id, (int) $comment->comment_post_ID );
	}

	/**
	 * May the user delete it? Its author, and the instructors of the course.
	 *
	 * @param int         $user_id User.
	 * @param \WP_Comment $comment Question or answer.
	 * @return bool
	 */
	public static function can_delete( $user_id, $comment ) {
		return self::can_edit( $user_id, $comment )
			|| ( self::TYPE === $comment->comment_type && ta3lim_can_manage_course( self::course_of( (int) $comment->comment_post_ID ), $user_id ) );
	}

	/**
	 * Reads the message a form is about, or stops.
	 *
	 * @param string $action Form action.
	 * @return \WP_Comment
	 */
	private static function from_form( $action ) {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die( esc_html__( 'This link has expired. Go back and try again.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$comment = isset( $_POST['comment_id'] ) ? get_comment( absint( $_POST['comment_id'] ) ) : null;
		$allowed = $comment && ( 'ta3lim_discussion_edit' === $action ? self::can_edit( get_current_user_id(), $comment ) : self::can_delete( get_current_user_id(), $comment ) );
		if ( ! $allowed ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		return $comment;
	}

	/**
	 * Back to the page of a message.
	 *
	 * @param \WP_Comment $comment Question or answer.
	 * @param string      $code    Message code.
	 */
	private static function back_to( $comment, $code ) {
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', $code, get_permalink( (int) $comment->comment_post_ID ) ) . '#ta3lim-discussion' );
		exit;
	}

	/**
	 * Saves the new text of a question or an answer.
	 */
	public static function handle_edit() {
		$comment = self::from_form( 'ta3lim_discussion_edit' );
		$text    = isset( $_POST['message'] ) ? trim( mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ), 0, 5000 ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by from_form().
		if ( '' === $text ) {
			self::back_to( $comment, 'empty' );
		}
		if ( $text !== $comment->comment_content ) {
			self::write( $comment, array( 'comment_content' => $text ) );
			update_comment_meta( (int) $comment->comment_ID, 'ta3lim_edited', 1 );
		}
		self::back_to( $comment, 'post_edited' );
	}

	/**
	 * Deletes a question or an answer. An instructor removes the whole
	 * conversation; a student only what is theirs.
	 */
	public static function handle_delete() {
		$comment = self::from_form( 'ta3lim_discussion_delete' );
		self::remove( $comment, ta3lim_can_manage_course( self::course_of( (int) $comment->comment_post_ID ), get_current_user_id() ) );
		self::back_to( $comment, 'post_deleted' );
	}

	/**
	 * Changes the row of a comment as is (wp_update_comment() would encode the text again).
	 *
	 * @param \WP_Comment $comment Comment.
	 * @param array       $data    Column => value.
	 */
	private static function write( $comment, $data ) {
		global $wpdb;
		$wpdb->update( $wpdb->comments, $data, array( 'comment_ID' => (int) $comment->comment_ID ) );
		clean_comment_cache( (int) $comment->comment_ID );
	}

	/**
	 * Takes the name of its author off a question, an answer or a review.
	 *
	 * @param \WP_Comment $comment Comment.
	 * @param array       $more    Other columns to change.
	 */
	public static function anonymize( $comment, $more = array() ) {
		self::write(
			$comment,
			array_merge(
				array(
					'user_id'              => 0,
					'comment_author'       => __( 'Anonymous', 'ta3lim' ),
					'comment_author_email' => '',
					'comment_author_url'   => '',
					'comment_author_IP'    => '',
					'comment_agent'        => '',
				),
				$more
			)
		);
	}

	/**
	 * Removes a message. When others answered a question, their answers stay:
	 * only its text and the name of its author go.
	 *
	 * @param \WP_Comment $comment Question or answer.
	 * @param bool        $thread  Remove the answers too.
	 */
	public static function remove( $comment, $thread = false ) {
		$id      = (int) $comment->comment_ID;
		$parent  = (int) $comment->comment_parent;
		$answers = $parent ? array() : get_comments(
			array(
				'parent' => $id,
				'type'   => self::TYPE,
				'status' => 'any',
			)
		);
		if ( $answers && ! $thread ) {
			self::anonymize( $comment, array( 'comment_content' => '' ) );
			update_comment_meta( $id, 'ta3lim_removed', 1 );
			// Nothing left to answer.
			update_comment_meta( $id, 'ta3lim_answered', 1 );
			return;
		}
		foreach ( $answers as $answer ) {
			wp_delete_comment( $answer, true );
		}
		wp_delete_comment( $id, true );
		if ( ! $parent ) {
			return;
		}

		$left     = get_comments( array( 'parent' => $parent, 'type' => self::TYPE, 'status' => 'approve' ) );
		$question = get_comment( $parent );
		if ( ! $question || get_comment_meta( $parent, 'ta3lim_removed', true ) ) {
			// The last answer to a deleted question takes it along.
			if ( $question && ! $left ) {
				wp_delete_comment( $parent, true );
			}
			return;
		}
		// Without an answer from an instructor, the question waits for one again.
		$teachers = ta3lim_course_instructors( self::course_of( (int) $question->comment_post_ID ) );
		if ( ! array_intersect( array_map( 'intval', wp_list_pluck( $left, 'user_id' ) ), $teachers ) ) {
			delete_comment_meta( $parent, 'ta3lim_answered' );
		}
	}
}
