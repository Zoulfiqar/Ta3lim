<?php
/**
 * Course reviews: a rating from 1 to 5 and a few words, one per student.
 *
 * Reviews are WordPress comments of type ta3lim_review, so they can be
 * moderated in Comments like any other comment.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Reviews.
 */
class Reviews {

	const TYPE = 'ta3lim_review';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_course_review', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_ta3lim_course_review', array( 'Ta3lim\\Actions', 'login_first' ) );
		add_action( 'wp_set_comment_status', array( __CLASS__, 'changed' ) );
		add_action( 'edit_comment', array( __CLASS__, 'changed' ) );
		add_action( 'delete_comment', array( __CLASS__, 'deleting' ), 10, 2 );
		// Our comments never show up as ordinary comments of the theme (classic or block theme).
		add_filter( 'comments_template_query_args', array( __CLASS__, 'hide_from_theme' ) );
		add_filter( 'widget_comments_args', array( __CLASS__, 'hide_from_theme' ) );
		add_action( 'parse_comment_query', array( __CLASS__, 'hide_from_queries' ) );
		add_filter( 'pre_wp_update_comment_count_now', array( __CLASS__, 'comment_count' ), 10, 3 );
		add_filter( 'admin_comment_types_dropdown', array( __CLASS__, 'admin_types' ) );
	}

	/**
	 * Comment types of Ta3lim.
	 *
	 * @return string[]
	 */
	public static function comment_types() {
		return array( self::TYPE, Discussions::TYPE );
	}

	/**
	 * Leaves our comments out of a comment query.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public static function hide_from_theme( $args ) {
		$args['type__not_in'] = array_merge( isset( $args['type__not_in'] ) ? array_filter( (array) $args['type__not_in'] ) : array(), self::comment_types() );
		return $args;
	}

	/**
	 * Front-end comment queries that do not ask for a type leave ours out
	 * (the Comments block of block themes builds its own query).
	 *
	 * @param \WP_Comment_Query $query Query.
	 */
	public static function hide_from_queries( $query ) {
		if ( is_admin() || ! empty( $query->query_vars['type'] ) || ! empty( $query->query_vars['type__in'] ) ) {
			return;
		}
		$query->query_vars['type__not_in'] = array_merge( array_filter( (array) $query->query_vars['type__not_in'] ), self::comment_types() );
	}

	/**
	 * The comment count of a post leaves our reviews and questions out.
	 *
	 * @param int|null $new     Count (null: let WordPress count).
	 * @param int      $old     Previous count.
	 * @param int      $post_id Post.
	 * @return int|null
	 */
	public static function comment_count( $new, $old, $post_id ) {
		unset( $old );
		if ( null !== $new || ! in_array( get_post_type( $post_id ), array_merge( array( 'ta3lim_course' ), ta3lim_item_types() ), true ) ) {
			return $new;
		}
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_post_ID = %d AND comment_approved = '1' AND comment_type NOT IN ('ta3lim_review','ta3lim_question')", $post_id ) );
	}

	/**
	 * Filter of the Comments screen.
	 *
	 * @param string[] $types Types.
	 * @return string[]
	 */
	public static function admin_types( $types ) {
		$types[ self::TYPE ]          = __( 'Course reviews', 'ta3lim' );
		$types[ Discussions::TYPE ] = __( 'Questions and answers', 'ta3lim' );
		return $types;
	}

	/**
	 * Can this user review the course?
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function can_review( $user_id, $course_id ) {
		if ( ! $user_id || ! ta3lim_option( 'reviews' ) || ta3lim_can_manage_course( $course_id, $user_id ) ) {
			return false;
		}
		$row = Enrollment::get( $user_id, $course_id );
		return $row && 'cancelled' !== $row->status;
	}

	/**
	 * The review a user left on a course, approved or not.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return \WP_Comment|null
	 */
	public static function user_review( $user_id, $course_id ) {
		$found = get_comments(
			array(
				'post_id' => $course_id,
				'user_id' => $user_id,
				'type'    => self::TYPE,
				'status'  => 'all',
				'number'  => 1,
			)
		);
		return $found ? $found[0] : null;
	}

	/**
	 * Approved reviews of a course, newest first.
	 *
	 * @param int $course_id Course.
	 * @param int $number    How many.
	 * @return \WP_Comment[]
	 */
	public static function for_course( $course_id, $number = 20 ) {
		return get_comments(
			array(
				'post_id' => $course_id,
				'type'    => self::TYPE,
				'status'  => 'approve',
				'number'  => $number,
			)
		);
	}

	/**
	 * Rating of one review.
	 *
	 * @param int $comment_id Review.
	 * @return int 1 to 5.
	 */
	public static function rating( $comment_id ) {
		return max( 1, min( 5, (int) get_comment_meta( $comment_id, 'ta3lim_rating', true ) ) );
	}

	/**
	 * Average and number of approved reviews.
	 *
	 * @param int $course_id Course.
	 * @return array avg (float), count (int).
	 */
	public static function stats( $course_id ) {
		$stats = get_post_meta( $course_id, '_ta3lim_rating', true );
		if ( ! is_array( $stats ) ) {
			$stats = self::recount( $course_id );
		}
		return array(
			'avg'   => isset( $stats['avg'] ) ? (float) $stats['avg'] : 0.0,
			'count' => isset( $stats['count'] ) ? (int) $stats['count'] : 0,
		);
	}

	/**
	 * Recounts the rating of a course.
	 *
	 * @param int $course_id Course.
	 * @return array
	 */
	public static function recount( $course_id ) {
		global $wpdb;
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS n, AVG(CAST(m.meta_value AS DECIMAL(3,2))) AS avg FROM {$wpdb->comments} c
				INNER JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = 'ta3lim_rating'
				WHERE c.comment_post_ID = %d AND c.comment_type = %s AND c.comment_approved = '1'",
				$course_id,
				self::TYPE
			)
		);
		$stats = array(
			'avg'   => $row && $row->n ? round( (float) $row->avg, 2 ) : 0,
			'count' => $row ? (int) $row->n : 0,
		);
		update_post_meta( $course_id, '_ta3lim_rating', $stats );
		return $stats;
	}

	/**
	 * A review changed status or text.
	 *
	 * @param int $comment_id Comment.
	 */
	public static function changed( $comment_id ) {
		$comment = get_comment( $comment_id );
		if ( $comment && self::TYPE === $comment->comment_type ) {
			self::recount( (int) $comment->comment_post_ID );
		}
	}

	/**
	 * A review is being deleted.
	 *
	 * @param int         $comment_id Comment.
	 * @param \WP_Comment $comment    Comment.
	 */
	public static function deleting( $comment_id, $comment ) {
		if ( $comment && self::TYPE === $comment->comment_type ) {
			$course = (int) $comment->comment_post_ID;
			add_action(
				'deleted_comment',
				static function () use ( $course ) {
					Reviews::recount( $course );
				}
			);
		}
	}

	/**
	 * Saves a review sent from the course page.
	 */
	public static function handle() {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ta3lim_course_review' ) ) {
			wp_die( esc_html__( 'This link has expired. Go back and try again.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$user_id   = get_current_user_id();
		$url       = get_permalink( $course_id ) . '#ta3lim-reviews';
		if ( 'ta3lim_course' !== get_post_type( $course_id ) || ! self::can_review( $user_id, $course_id ) ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_msg', 'error', $url ) );
			exit;
		}
		$rating = isset( $_POST['rating'] ) ? max( 1, min( 5, absint( $_POST['rating'] ) ) ) : 5;
		$text   = isset( $_POST['review'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['review'] ) ), 0, 3000 ) : '';
		$held   = (bool) ta3lim_option( 'reviews_moderation' );
		$user   = wp_get_current_user();
		$old    = self::user_review( $user_id, $course_id );
		$data   = array(
			'comment_post_ID'      => $course_id,
			'comment_content'      => $text,
			'comment_type'         => self::TYPE,
			'user_id'              => $user_id,
			'comment_author'       => $user->display_name,
			'comment_author_email' => $user->user_email,
			'comment_approved'     => $held ? 0 : 1,
		);
		if ( $old ) {
			$data['comment_ID'] = (int) $old->comment_ID;
			wp_update_comment( wp_slash( $data ) );
			$id = (int) $old->comment_ID;
		} else {
			$id = (int) wp_insert_comment( wp_slash( $data ) );
			self::notify( $id, $course_id, $user );
		}
		if ( $id ) {
			update_comment_meta( $id, 'ta3lim_rating', $rating );
			self::recount( $course_id );
		}
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', $held ? 'review_held' : 'reviewed', get_permalink( $course_id ) ) . '#ta3lim-reviews' );
		exit;
	}

	/**
	 * Tells the instructors.
	 *
	 * @param int      $id        Review.
	 * @param int      $course_id Course.
	 * @param \WP_User $user      Author.
	 */
	private static function notify( $id, $course_id, $user ) {
		if ( ! $id ) {
			return;
		}
		Notifications::send(
			ta3lim_course_instructors( $course_id ),
			'review',
			/* translators: 1: student name, 2: course title */
			sprintf( __( '%1$s reviewed “%2$s”.', 'ta3lim' ), $user->display_name, get_the_title( $course_id ) ),
			get_permalink( $course_id ) . '#ta3lim-reviews'
		);
	}

	/**
	 * Stars, readable by screen readers.
	 *
	 * @param float $avg   Average (0 to 5).
	 * @param int   $count Number of reviews, shown after the stars when given.
	 * @return string HTML.
	 */
	public static function stars( $avg, $count = null ) {
		$avg   = max( 0, min( 5, (float) $avg ) );
		/* translators: %s: average rating */
		$label = sprintf( __( 'Rated %s out of 5', 'ta3lim' ), number_format_i18n( $avg, 1 ) );
		$html  = '<span class="ta3lim-stars" role="img" aria-label="' . esc_attr( $label ) . '"><span style="width:' . esc_attr( (string) round( $avg * 20 ) ) . '%"></span></span>';
		if ( null !== $count ) {
			$html .= ' <span class="ta3lim-stars__count">' . esc_html( number_format_i18n( $avg, 1 ) ) . ' (' . esc_html( number_format_i18n( $count ) ) . ')</span>';
		}
		return $html;
	}
}
