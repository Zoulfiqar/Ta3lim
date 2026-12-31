<?php
/**
 * Profile photos: the one an instructor adds on a student record, otherwise the
 * one the person chose in Tutor LMS.
 *
 * WordPress only knows Gravatar. Tutor kept its own photos, in the media library,
 * and stopped showing them once it was turned off. Ours stay out of the library,
 * which anyone can list: students are often minors.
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

	/** User meta: file name of the photo added by an instructor. */
	const META = '_ta3lim_photo';

	/** Folder of these photos, in the uploads folder. */
	const DIR = 'ta3lim-photos';

	/** Side of the square kept, in pixels. */
	const SIDE = 300;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'data' ), 10, 2 );
		add_action( 'admin_post_ta3lim_photo', array( __CLASS__, 'handle' ) );
		// Before the account goes: afterwards the file name is lost.
		add_action( 'delete_user', array( __CLASS__, 'remove' ) );
	}

	/**
	 * Where a photo is kept.
	 *
	 * @param string $name File name.
	 * @param string $base basedir (path) or baseurl (address).
	 * @return string
	 */
	private static function place( $name, $base = 'basedir' ) {
		$uploads = wp_upload_dir( null, false );
		return trailingslashit( $uploads[ $base ] ) . self::DIR . '/' . $name;
	}

	/**
	 * The photo an instructor added, if there is one.
	 *
	 * @param int $user_id User.
	 * @return string File name, or empty.
	 */
	public static function own( $user_id ) {
		$name = (string) get_user_meta( $user_id, self::META, true );
		return preg_match( '/^[a-f0-9]{32}\.(?:jpe?g|png|webp|avif)$/', $name ) ? $name : '';
	}

	/**
	 * Keeps a photo: a small square, drawn again so that nothing of the original
	 * file remains (a phone writes the place in it).
	 *
	 * @param int    $user_id User.
	 * @param string $source  Path of the image.
	 * @return bool
	 */
	public static function save( $user_id, $source ) {
		$type = wp_get_image_mime( $source );
		if ( ! in_array( $type, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return false;
		}
		$image = wp_get_image_editor( $source );
		if ( is_wp_error( $image ) ) {
			return false;
		}
		if ( method_exists( $image, 'maybe_exif_rotate' ) ) {
			$image->maybe_exif_rotate();
		}
		$size = $image->get_size();
		$side = min( $size['width'], $size['height'] );
		$new  = min( $side, self::SIDE );
		// On a portrait the face is above the middle.
		if ( ! $side || is_wp_error( $image->crop( (int) ( ( $size['width'] - $side ) / 2 ), (int) ( ( $size['height'] - $side ) / 3 ), $side, $side, $new, $new ) ) ) {
			return false;
		}
		wp_mkdir_p( self::place( '' ) );
		if ( ! file_exists( self::place( 'index.php' ) ) ) {
			file_put_contents( self::place( 'index.php' ), "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		// A name nobody can guess, new each time: browsers do not keep the old photo.
		$saved = $image->save( self::place( bin2hex( random_bytes( 16 ) ) . '.jpg' ), 'image/jpeg' );
		if ( is_wp_error( $saved ) ) {
			return false;
		}
		self::remove( $user_id );
		// A site may save its images in another format: the name then ends otherwise.
		update_user_meta( $user_id, self::META, wp_basename( $saved['path'] ) );
		return true;
	}

	/**
	 * Removes the photo an instructor added.
	 *
	 * @param int $user_id User.
	 */
	public static function remove( $user_id ) {
		$name = self::own( $user_id );
		if ( $name ) {
			wp_delete_file( self::place( $name ) );
			delete_user_meta( $user_id, self::META );
		}
	}

	/**
	 * An instructor adds, changes or removes the photo of one of their students.
	 */
	public static function handle() {
		$viewer  = Students::check_form( 'ta3lim_photo' );
		$student = isset( $_POST['student'] ) ? absint( $_POST['student'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
		if ( ! Students::can_view( $viewer, $student ) ) {
			Students::refuse();
		}
		$record = Students::url( $student );
		if ( isset( $_POST['remove'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in check_form().
			self::remove( $student );
			Coaching::log( $student, $viewer, 'photo' );
			Students::back( $record, 'photo_removed' );
		}
		$file = isset( $_FILES['photo']['tmp_name'], $_FILES['photo']['error'] ) && UPLOAD_ERR_OK === $_FILES['photo']['error'] ? $_FILES['photo']['tmp_name'] : ''; // phpcs:ignore WordPress.Security -- a path given by PHP, checked just below.
		if ( ! $file || ! is_uploaded_file( $file ) || ! self::save( $student, $file ) ) {
			Students::back( $record, 'photo_error' );
		}
		Coaching::log( $student, $viewer, 'photo' );
		Students::back( $record, 'photo_saved' );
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
		$own = self::own( $user_id );
		if ( $own ) {
			return self::place( $own, 'baseurl' );
		}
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
