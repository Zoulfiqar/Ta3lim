<?php
/**
 * Certificates: issued at course completion, printable, verifiable by code.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Certificate storage and page.
 */
class Certificate {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render_page' ) );
		add_action( 'admin_post_ta3lim_certificate_preview', array( __CLASS__, 'preview' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_certificates';
	}

	/**
	 * Adds ?ta3lim_certificate=CODE.
	 *
	 * @param string[] $vars Query vars.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'ta3lim_certificate';
		return $vars;
	}

	/**
	 * Issues a certificate (once per user and course).
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return object|null
	 */
	public static function issue( $user_id, $course_id ) {
		global $wpdb;
		$existing = self::get_for( $user_id, $course_id );
		if ( $existing ) {
			return $existing;
		}
		do {
			$code = strtoupper( wp_generate_password( 4, false ) . '-' . wp_generate_password( 4, false ) . '-' . wp_generate_password( 4, false ) );
		} while ( self::get_by_code( $code ) );
		$wpdb->insert(
			self::table(),
			array(
				'user_id'   => $user_id,
				'course_id' => $course_id,
				'code'      => $code,
				'issued_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%s', '%s' )
		);
		$cert = self::get_by_code( $code );
		if ( $cert ) {
			do_action( 'ta3lim_certificate_issued', $cert );
		}
		return $cert;
	}

	/**
	 * Certificate by its code.
	 *
	 * @param string $code Code.
	 * @return object|null
	 */
	public static function get_by_code( $code ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE code = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Certificate of a user for a course.
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return object|null
	 */
	public static function get_for( $user_id, $course_id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Every certificate of a user.
	 *
	 * @param int $user_id User.
	 * @return object[]
	 */
	public static function for_user( $user_id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY issued_at DESC", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Public URL of a certificate (also used to verify it).
	 *
	 * @param object $cert Certificate.
	 * @return string
	 */
	public static function url( $cert ) {
		return add_query_arg( 'ta3lim_certificate', rawurlencode( $cert->code ), home_url( '/' ) );
	}

	/**
	 * Shows the printable certificate page.
	 */
	public static function render_page() {
		$code = get_query_var( 'ta3lim_certificate' );
		if ( ! $code ) {
			return;
		}
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $code ) );
		$cert = self::get_by_code( $code );
		if ( ! $cert ) {
			status_header( 404 );
			nocache_headers();
			wp_die( esc_html__( 'This certificate does not exist. Check the code.', 'ta3lim' ), esc_html__( 'Certificate not found', 'ta3lim' ), array( 'response' => 404 ) );
		}
		$user   = get_userdata( $cert->user_id );
		$course = get_post( $cert->course_id );
		$facts  = array(
			'student'    => $user ? $user->display_name : __( 'Former student', 'ta3lim' ),
			'course'     => $course ? get_the_title( $course ) : __( 'Deleted course', 'ta3lim' ),
			'date'       => ta3lim_date( $cert->issued_at ),
			'duration'   => $course ? ta3lim_duration( get_post_meta( $course->ID, '_ta3lim_duration', true ) ) : '',
			'instructor' => $course ? get_the_author_meta( 'display_name', $course->post_author ) : '',
			'code'       => $cert->code,
			'url'        => self::url( $cert ),
			'signer'     => $course ? (string) get_post_meta( $course->ID, '_ta3lim_cert_signer', true ) : '',
		);
		self::output( Certificate_Design::build( Certificate_Design::get(), $facts ) + array( 'cert' => $cert ) );
	}

	/**
	 * Prints the certificate page and stops.
	 *
	 * @param array $args See Certificate_Design::build(), plus cert (and preview).
	 */
	public static function output( $args ) {
		status_header( 200 );
		nocache_headers();
		echo ta3lim_template( 'certificate', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
		exit;
	}

	/**
	 * Live preview for the certificate editor (admin-post.php, POST).
	 */
	public static function preview() {
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'ta3lim' ), 403 );
		}
		check_admin_referer( 'ta3lim_certificate_preview', '_ta3lim_nonce' );
		$design = Certificate_Design::sanitize( isset( $_POST['design'] ) ? wp_unslash( $_POST['design'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Certificate_Design::sanitize().
		$facts  = Certificate_Design::sample_facts();
		$cert   = (object) array(
			'code'      => $facts['code'],
			'issued_at' => $facts['issued_at'],
		);
		self::output( Certificate_Design::build( $design, $facts ) + array( 'cert' => $cert, 'preview' => true ) );
	}
}
