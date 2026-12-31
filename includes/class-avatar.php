<?php
/**
 * Profile photos: the one a person chose in Tutor LMS keeps showing.
 *
 * WordPress only knows Gravatar. Tutor kept its own photos, in the media library,
 * and stopped showing them once it was turned off.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Profile photos.
 */
class Avatar {

	/** User meta of Tutor: the attachment of the photo. */
	const TUTOR_META = '_tutor_profile_photo';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'data' ), 10, 2 );
	}

	/**
	 * Gives WordPress the photo of the site, when the person has one.
	 *
	 * @param array $args        Avatar data: size, url…
	 * @param mixed $id_or_email User, number, email address, comment or post.
	 * @return array
	 */
	public static function data( $args, $id_or_email ) {
		if ( ! empty( $args['url'] ) || ! empty( $args['force_default'] ) ) {
			return $args;
		}
		$user_id = self::user_id( $id_or_email );
		$url     = $user_id ? self::url( $user_id, isset( $args['size'] ) ? (int) $args['size'] : 96 ) : '';
		if ( $url ) {
			$args['url']          = $url;
			$args['found_avatar'] = true;
		}
		return $args;
	}

	/**
	 * Address of the photo of a person.
	 *
	 * @param int $user_id User.
	 * @param int $size    Size shown, in pixels.
	 * @return string Empty without a photo.
	 */
	public static function url( $user_id, $size = 96 ) {
		$photo = absint( get_user_meta( $user_id, self::TUTOR_META, true ) );
		if ( ! $photo || ! wp_attachment_is_image( $photo ) ) {
			return '';
		}
		// The thumbnail is the only square size: enough up to 150 px.
		return (string) wp_get_attachment_image_url( $photo, $size > 150 ? 'medium' : 'thumbnail' );
	}

	/**
	 * The person behind what WordPress accepts for an avatar.
	 *
	 * @param mixed $id_or_email User, number, email address, comment or post.
	 * @return int 0 without an account.
	 */
	private static function user_id( $id_or_email ) {
		if ( is_numeric( $id_or_email ) ) {
			return absint( $id_or_email );
		}
		if ( $id_or_email instanceof \WP_User ) {
			return (int) $id_or_email->ID;
		}
		if ( $id_or_email instanceof \WP_Post ) {
			return (int) $id_or_email->post_author;
		}
		if ( $id_or_email instanceof \WP_Comment ) {
			return (int) $id_or_email->user_id;
		}
		$user = is_string( $id_or_email ) && is_email( $id_or_email ) ? get_user_by( 'email', $id_or_email ) : false;
		return $user ? (int) $user->ID : 0;
	}
}
