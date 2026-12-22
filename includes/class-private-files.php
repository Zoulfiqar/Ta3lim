<?php
/**
 * Files handed in by students, out of reach of visitors.
 *
 * The file sits in uploads/ta3lim-private/<random folder>/. An .htaccess closes
 * that folder on Apache; elsewhere the random name keeps the address unknown,
 * so it is never printed. The attachment is private (not in the REST API nor in
 * a visitor's search), and the file is read through admin-post.php, which checks
 * who asks.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Private files.
 */
class Private_Files {

	const DIR    = 'ta3lim-private';
	const META   = '_ta3lim_submission';
	const CURSOR = 'ta3lim_files_cursor';
	const BATCH  = 50;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_file', array( __CLASS__, 'serve' ) );
		add_action( 'admin_post_nopriv_ta3lim_file', array( __CLASS__, 'login' ) );
		add_action( 'ta3lim_protect_files', array( __CLASS__, 'protect_old' ) );
	}

	/**
	 * A new folder with a name nobody can guess, relative to the uploads folder.
	 *
	 * @return string
	 */
	private static function new_folder() {
		$uploads = wp_upload_dir( null, false );
		$base    = trailingslashit( $uploads['basedir'] ) . self::DIR;
		wp_mkdir_p( $base );
		if ( ! file_exists( $base . '/.htaccess' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $base . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
		}
		if ( ! file_exists( $base . '/index.php' ) ) {
			file_put_contents( $base . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return self::DIR . '/' . bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Keeps an uploaded file.
	 *
	 * @param array $file    Name, type, tmp_name, error and size.
	 * @param int   $user_id Student.
	 * @return int|\WP_Error Attachment.
	 */
	public static function store( $file, $user_id ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$folder = self::new_folder();
		$move   = static function ( $dirs ) use ( $folder ) {
			$dirs['subdir'] = '/' . $folder;
			$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
			$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];
			return $dirs;
		};
		// One file only: no thumbnails, no reduced copy.
		add_filter( 'upload_dir', $move, 999 );
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 999 );
		add_filter( 'fallback_intermediate_image_sizes', '__return_empty_array', 999 );
		add_filter( 'big_image_size_threshold', '__return_false', 999 );
		$id = media_handle_sideload(
			$file,
			0,
			null,
			array(
				'post_author' => $user_id,
				'post_status' => 'private',
			)
		);
		remove_filter( 'upload_dir', $move, 999 );
		remove_filter( 'intermediate_image_sizes_advanced', '__return_empty_array', 999 );
		remove_filter( 'fallback_intermediate_image_sizes', '__return_empty_array', 999 );
		remove_filter( 'big_image_size_threshold', '__return_false', 999 );
		if ( ! is_wp_error( $id ) ) {
			// 0 until the submission is saved: nobody can read it yet.
			update_post_meta( $id, self::META, 0 );
		}
		return $id;
	}

	/**
	 * Ties files to the submission that decides who may read them.
	 *
	 * @param int[] $files         Attachments.
	 * @param int   $submission_id Submission.
	 */
	public static function attach( $files, $submission_id ) {
		foreach ( $files as $file ) {
			if ( metadata_exists( 'post', $file, self::META ) ) {
				update_post_meta( $file, self::META, (int) $submission_id );
			}
		}
	}

	/**
	 * Is it one of our private files?
	 *
	 * @param int $file Attachment.
	 * @return bool
	 */
	public static function is_private( $file ) {
		return 'attachment' === get_post_type( $file ) && metadata_exists( 'post', $file, self::META );
	}

	/**
	 * Address of a file, for the people who may read it.
	 *
	 * @param int $file Attachment.
	 * @return string
	 */
	public static function url( $file ) {
		if ( ! self::is_private( $file ) ) {
			return (string) wp_get_attachment_url( $file );
		}
		return add_query_arg(
			array(
				'action' => 'ta3lim_file',
				'file'   => (int) $file,
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * May this user read the file? The student who handed it in, and those who
	 * manage the course.
	 *
	 * @param int $user_id User.
	 * @param int $file    Attachment.
	 * @return bool
	 */
	public static function can_read( $user_id, $file ) {
		if ( ! $user_id || ! self::is_private( $file ) ) {
			return false;
		}
		$sub = Assignments::get( (int) get_post_meta( $file, self::META, true ) );
		if ( ! $sub || ! in_array( (int) $file, $sub->files, true ) ) {
			return false;
		}
		return (int) $sub->user_id === (int) $user_id || ta3lim_can_manage_course( (int) $sub->course_id, $user_id );
	}

	/**
	 * Visitors log in first, then come back to the file.
	 */
	public static function login() {
		$file = isset( $_GET['file'] ) ? absint( $_GET['file'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$back = add_query_arg( array( 'action' => 'ta3lim_file', 'file' => $file ), admin_url( 'admin-post.php' ) );
		wp_safe_redirect( wp_login_url( $back ) );
		exit;
	}

	/**
	 * Part of a file asked by the browser (Range header), needed to play sound and video.
	 *
	 * @param string $header Range header.
	 * @param int    $size   Size of the file.
	 * @return int[]|null First and last byte, null to send everything.
	 */
	public static function range( $header, $size ) {
		if ( $size < 1 || ! preg_match( '/^bytes=(\d*)-(\d*)$/', trim( $header ), $m ) || ( '' === $m[1] && '' === $m[2] ) ) {
			return null;
		}
		if ( '' === $m[1] ) {
			return array( max( 0, $size - (int) $m[2] ), $size - 1 );
		}
		$first = (int) $m[1];
		$last  = '' === $m[2] ? $size - 1 : min( $size - 1, (int) $m[2] );
		return $first <= $last ? array( $first, $last ) : null;
	}

	/**
	 * Sends a file to someone who may read it.
	 */
	public static function serve() {
		$file = isset( $_GET['file'] ) ? absint( $_GET['file'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading only.
		$path = self::can_read( get_current_user_id(), $file ) ? (string) get_attached_file( $file ) : '';
		if ( '' === $path || ! is_file( $path ) ) {
			// The same answer whether the file does not exist or is not theirs.
			wp_die( esc_html__( 'This file does not exist, or you cannot open it.', 'ta3lim' ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		$type   = wp_check_filetype( $path, Assignments::mimes() );
		$mime   = $type['type'] ? $type['type'] : 'application/octet-stream';
		$inline = (bool) preg_match( '#^(application/pdf|image/(jpeg|png|gif|webp)|audio/.+|video/.+)$#', $mime );
		$name   = basename( $path );
		$size   = (int) filesize( $path );
		$range  = isset( $_SERVER['HTTP_RANGE'] ) ? self::range( sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ), $size ) : null;
		$first  = $range ? $range[0] : 0;
		$left   = $range ? $range[1] - $range[0] + 1 : $size;

		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . "; filename*=UTF-8''" . rawurlencode( $name ) );
		header( 'Accept-Ranges: bytes' );
		header( 'Content-Length: ' . $left );
		if ( $range ) {
			status_header( 206 );
			header( 'Content-Range: bytes ' . $range[0] . '-' . $range[1] . '/' . $size );
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions -- streamed, so that a video does not fill the memory.
		$handle = fopen( $path, 'rb' );
		if ( $handle ) {
			fseek( $handle, $first );
			while ( $left > 0 && ! feof( $handle ) ) {
				$chunk = (string) fread( $handle, min( 1048576, $left ) );
				$left -= strlen( $chunk );
				echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the file itself.
				flush();
			}
			fclose( $handle );
		}
		// phpcs:enable
		exit;
	}

	/**
	 * Deletes private files for good (never another file of the media library).
	 *
	 * @param int[] $files Attachments.
	 */
	public static function delete( $files ) {
		foreach ( $files as $file ) {
			if ( ! self::is_private( $file ) ) {
				continue;
			}
			$folder = dirname( (string) get_attached_file( $file ) );
			wp_delete_attachment( $file, true );
			if ( self::DIR === basename( dirname( $folder ) ) && is_dir( $folder ) && 2 === count( (array) scandir( $folder ) ) ) {
				rmdir( $folder ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
			}
		}
	}

	/**
	 * Moves a file handed in before version 0.5.3 out of the public media library.
	 *
	 * @param int    $file Attachment.
	 * @param object $sub  Its submission.
	 * @return bool Moved.
	 */
	private static function protect( $file, $sub ) {
		$post = get_post( $file );
		if ( ! $post || 'attachment' !== $post->post_type || (int) $post->post_author !== (int) $sub->user_id || self::is_private( $file ) ) {
			return false;
		}
		wp_update_post(
			array(
				'ID'          => $file,
				'post_status' => 'private',
			)
		);
		$current = (string) get_attached_file( $file );
		$meta    = wp_get_attachment_metadata( $file );
		$meta    = is_array( $meta ) ? $meta : array();
		// A big photo is kept twice by WordPress: the original and a reduced one.
		$source  = ! empty( $meta['original_image'] ) ? dirname( $current ) . '/' . wp_basename( $meta['original_image'] ) : $current;
		$source  = is_file( $source ) ? $source : $current;
		if ( ! is_file( $source ) ) {
			return false;
		}
		$uploads = wp_upload_dir( null, false );
		$folder  = trailingslashit( $uploads['basedir'] ) . self::new_folder();
		$target  = $folder . '/' . wp_basename( $source );
		if ( ! wp_mkdir_p( $folder ) || ! rename( $source, $target ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
			return false;
		}
		$copies = array( $current );
		foreach ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$copies[] = dirname( $current ) . '/' . wp_basename( $size['file'] );
			}
		}
		foreach ( array_unique( $copies ) as $copy ) {
			if ( is_file( $copy ) ) {
				wp_delete_file( $copy );
			}
		}
		update_attached_file( $file, $target );
		wp_update_attachment_metadata( $file, array( 'file' => _wp_relative_upload_path( $target ) ) );
		update_post_meta( $file, self::META, (int) $sub->id );
		return true;
	}

	/**
	 * Protects the files handed in before version 0.5.3, a few at a time
	 * (the rest goes on in the background).
	 */
	public static function protect_old() {
		global $wpdb;
		$table = Assignments::table();
		$from  = (int) get_option( self::CURSOR, 0 );
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE id > %d AND files IS NOT NULL AND files NOT IN ('','[]') ORDER BY id LIMIT %d", $from, self::BATCH ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $ids as $id ) {
			$sub = Assignments::get( (int) $id );
			foreach ( $sub ? $sub->files : array() as $file ) {
				self::protect( $file, $sub );
			}
			update_option( self::CURSOR, (int) $id, false );
		}
		if ( count( $ids ) === self::BATCH ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'ta3lim_protect_files' );
		} else {
			delete_option( self::CURSOR );
		}
	}
}
