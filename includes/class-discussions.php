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
	 * @return \WP_Comment[]
	 */
	public static function for_instructor( $user_id, $unanswered_only = true, $number = 30 ) {
		$courses = Instructors::course_ids( $user_id );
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
		if ( $parent && ( ! $question || self::TYPE !== $question->comment_type || (int) $question->comment_post_ID !== $post_id || (int) $question->comment_parent ) ) {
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
				sprintf( __( '%1$s asked a question on “%2$s”.', 'ta3lim' ), $user->display_name, get_the_title( $post_id ) ),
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
					sprintf( __( '%1$s answered your question on “%2$s”.', 'ta3lim' ), $user->display_name, get_the_title( $post_id ) ),
					$link,
					$text
				);
			}
		}
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', 'posted', $url ) . '#ta3lim-q-' . ( $parent ? $parent : $id ) );
		exit;
	}
}
