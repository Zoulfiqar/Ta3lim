<?php
/**
 * Roles and capabilities: administrators and instructors.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the instructor role.
 */
class Roles {

	const INSTRUCTOR = 'ta3lim_instructor';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'update_option_ta3lim_settings', array( __CLASS__, 'sync_instructor' ) );
	}

	/**
	 * Capabilities of the course post types (lessons and quizzes share them).
	 *
	 * @return string[]
	 */
	public static function all_caps() {
		return array(
			'edit_ta3lim_courses',
			'edit_others_ta3lim_courses',
			'edit_private_ta3lim_courses',
			'edit_published_ta3lim_courses',
			'publish_ta3lim_courses',
			'read_private_ta3lim_courses',
			'delete_ta3lim_courses',
			'delete_others_ta3lim_courses',
			'delete_private_ta3lim_courses',
			'delete_published_ta3lim_courses',
			'manage_ta3lim',
		);
	}

	/**
	 * What an instructor can do: only their own courses.
	 *
	 * @return array<string,bool>
	 */
	public static function instructor_caps() {
		return array(
			'read'                            => true,
			'upload_files'                    => true,
			'edit_ta3lim_courses'             => true,
			'edit_published_ta3lim_courses'   => true,
			'delete_ta3lim_courses'           => true,
			'delete_published_ta3lim_courses' => true,
			'publish_ta3lim_courses'          => (bool) ta3lim_option( 'instructor_publish' ),
		);
	}

	/**
	 * Creates the role and gives every capability to administrators.
	 */
	public static function install() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::all_caps() as $cap ) {
				$admin->add_cap( $cap );
			}
		}
		if ( ! get_role( self::INSTRUCTOR ) ) {
			add_role( self::INSTRUCTOR, __( 'Ta3lim instructor', 'ta3lim' ), array( 'read' => true ) );
		}
		self::rename_instructor();
		self::sync_instructor();
	}

	/**
	 * Gives the role its current name on sites that already have it. WordPress keeps
	 * the name in the database, and other plugins may have an instructor role too.
	 */
	private static function rename_instructor() {
		$roles = wp_roles();
		$name  = __( 'Ta3lim instructor', 'ta3lim' );
		if ( ! isset( $roles->roles[ self::INSTRUCTOR ] ) || $name === $roles->roles[ self::INSTRUCTOR ]['name'] ) {
			return;
		}
		$roles->roles[ self::INSTRUCTOR ]['name'] = $name;
		$roles->role_names[ self::INSTRUCTOR ]    = $name;
		update_option( $roles->role_key, $roles->roles );
	}

	/**
	 * Applies the "instructors can publish" setting to the role.
	 */
	public static function sync_instructor() {
		$role = get_role( self::INSTRUCTOR );
		if ( ! $role ) {
			return;
		}
		foreach ( self::instructor_caps() as $cap => $grant ) {
			if ( $grant ) {
				$role->add_cap( $cap );
			} else {
				$role->remove_cap( $cap );
			}
		}
	}

	/**
	 * Removes everything (uninstall).
	 */
	public static function uninstall() {
		remove_role( self::INSTRUCTOR );
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::all_caps() as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}

	/**
	 * Is the user an instructor (or an administrator)?
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_instructor( $user_id ) {
		return $user_id && user_can( $user_id, 'edit_ta3lim_courses' );
	}

	/**
	 * Turns a user into an instructor.
	 *
	 * @param int $user_id User ID.
	 */
	public static function make_instructor( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$user->add_role( self::INSTRUCTOR );
		delete_user_meta( $user_id, '_ta3lim_instructor_application' );
		do_action( 'ta3lim_instructor_approved', $user_id );
	}
}
