<?php
/**
 * REST routes used by the course builder.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Route ta3lim/v1/items: creates a lesson, quiz or assignment inside a course.
 */
class Rest {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Registers the routes.
	 */
	public static function routes() {
		register_rest_route(
			'ta3lim/v1',
			'/items',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_item' ),
				'permission_callback' => static function ( $request ) {
					return ta3lim_can_manage_course( absint( $request['course_id'] ) );
				},
				'args'                => array(
					'course_id' => array( 'required' => true, 'type' => 'integer' ),
					'type'      => array( 'required' => true, 'type' => 'string', 'enum' => array( 'lesson', 'quiz', 'assignment' ) ),
					'title'     => array( 'required' => true, 'type' => 'string' ),
				),
			)
		);
	}

	/**
	 * Creates the step and links it to the course.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create_item( $request ) {
		$course_id = absint( $request['course_id'] );
		$type      = 'ta3lim_' . ( in_array( $request['type'], array( 'quiz', 'assignment' ), true ) ? $request['type'] : 'lesson' );
		$title     = sanitize_text_field( $request['title'] );
		if ( '' === $title ) {
			return new \WP_Error( 'ta3lim_title', __( 'A title is required.', 'ta3lim' ), array( 'status' => 400 ) );
		}
		$live = 'publish' === get_post_status( $course_id ) && current_user_can( 'publish_ta3lim_courses' );
		$id   = wp_insert_post(
			array(
				'post_type'   => $type,
				'post_title'  => $title,
				'post_status' => $live ? 'publish' : 'draft',
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_ta3lim_course_id', $course_id );
		return rest_ensure_response(
			array(
				'id'     => $id,
				'type'   => substr( $type, 7 ),
				'title'  => $title,
				'status' => get_post_status( $id ),
				'edit'   => get_edit_post_link( $id, 'raw' ),
			)
		);
	}
}
