<?php
/**
 * Wishlist: courses a student keeps for later.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Wishlist.
 */
class Wishlist {

	const META = '_ta3lim_wishlist';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_wishlist', array( __CLASS__, 'toggle' ) );
		add_action( 'admin_post_nopriv_ta3lim_wishlist', array( 'Ta3lim\\Actions', 'login_first' ) );
	}

	/**
	 * Courses in the wishlist.
	 *
	 * @param int $user_id User.
	 * @return int[]
	 */
	public static function get( $user_id ) {
		$list = get_user_meta( $user_id, self::META, true );
		return is_array( $list ) ? array_values( array_filter( array_map( 'absint', $list ) ) ) : array();
	}

	/**
	 * Is the course in the wishlist?
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function has( $user_id, $course_id ) {
		return $user_id && in_array( (int) $course_id, self::get( $user_id ), true );
	}

	/**
	 * Adds or removes a course.
	 */
	public static function toggle() {
		$nonce = isset( $_POST['_ta3lim_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ta3lim_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ta3lim_wishlist' ) ) {
			wp_die( esc_html__( 'This link has expired. Go back and try again.', 'ta3lim' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$course  = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$user_id = get_current_user_id();
		$back    = wp_get_referer() ? wp_get_referer() : get_permalink( $course );
		if ( 'ta3lim_course' !== get_post_type( $course ) || ! ta3lim_option( 'wishlist' ) ) {
			wp_safe_redirect( add_query_arg( 'ta3lim_msg', 'error', $back ) );
			exit;
		}
		$list = self::get( $user_id );
		if ( in_array( $course, $list, true ) ) {
			$list = array_values( array_diff( $list, array( $course ) ) );
			$code = 'unwishlisted';
		} else {
			$list[] = $course;
			$code   = 'wishlisted';
		}
		update_user_meta( $user_id, self::META, array_slice( $list, -200 ) );
		wp_safe_redirect( add_query_arg( 'ta3lim_msg', $code, remove_query_arg( 'ta3lim_msg', $back ) ) );
		exit;
	}

	/**
	 * The heart button.
	 *
	 * @param int $course_id Course.
	 * @return string HTML.
	 */
	public static function button( $course_id ) {
		if ( ! ta3lim_option( 'wishlist' ) ) {
			return '';
		}
		$on = self::has( get_current_user_id(), $course_id );
		return '<form method="post" action="' . esc_url( ta3lim_action_url() ) . '" class="ta3lim-wishlist">'
			. ta3lim_form_fields( 'ta3lim_wishlist' )
			. '<input type="hidden" name="course_id" value="' . (int) $course_id . '">'
			. '<button type="submit" class="ta3lim-wishlist__button' . ( $on ? ' is-on' : '' ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">'
			. '<span aria-hidden="true">' . ( $on ? '♥' : '♡' ) . '</span> '
			. esc_html( $on ? __( 'In your wishlist', 'ta3lim' ) : __( 'Add to wishlist', 'ta3lim' ) )
			. '</button></form>';
	}
}
