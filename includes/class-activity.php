<?php
/**
 * Time spent learning: only active time, measured by a heartbeat from the page.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * The page of a lesson, quiz or assignment sends a beat every 15 seconds while
 * it is visible and the student did something lately (scroll, tap, key, a video
 * playing). Each beat adds 15 seconds, at most one every 12 seconds. The time is
 * kept per student, step, day and hour, in the site's timezone.
 */
class Activity {

	const BEAT  = 15;          // Seconds added by one beat.
	const GAP   = 12;          // Fewer seconds between two beats: the second one is ignored.
	const VISIT = 1800;        // A step opened again after 30 min of silence is a new visit.

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'script' ), 20 );
		add_action( 'wp_login', array( __CLASS__, 'on_login' ), 10, 2 );
		add_action( 'deleted_user', array( __CLASS__, 'forget' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	/**
	 * The table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_activity';
	}

	/**
	 * Route ta3lim/v1/activity.
	 */
	public static function routes() {
		register_rest_route(
			'ta3lim/v1',
			'/activity',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'beat' ),
				'permission_callback' => 'is_user_logged_in',
				'args'                => array(
					'item'  => array( 'required' => true, 'type' => 'integer' ),
					'start' => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
	}

	/**
	 * Should the time of this user on this step be measured?
	 *
	 * @param int $user_id User.
	 * @param int $item_id Lesson, quiz or assignment.
	 * @return bool
	 */
	public static function measured( $user_id, $item_id ) {
		if ( ! $user_id || ! in_array( get_post_type( $item_id ), ta3lim_item_types(), true ) || 'publish' !== get_post_status( $item_id ) ) {
			return false;
		}
		$course_id = ta3lim_item_course( $item_id );
		// The people who build the course are not its students.
		if ( ! $course_id || ta3lim_can_manage_course( $course_id, $user_id ) || ta3lim_is_reader( $course_id, $user_id ) ) {
			return false;
		}
		return ta3lim_can_access_item( $item_id, $user_id );
	}

	/**
	 * One beat from the page.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function beat( $request ) {
		$user_id = get_current_user_id();
		$item_id = absint( $request['item'] );
		if ( ! self::measured( $user_id, $item_id ) ) {
			return rest_ensure_response( array( 'counted' => 0 ) );
		}
		$visit   = 0;
		$seconds = 0;
		if ( $request['start'] ) {
			$last  = self::last_seen( $user_id, $item_id );
			$visit = ( ! $last || time() - strtotime( $last . ' UTC' ) > self::VISIT ) ? 1 : 0;
		} else {
			$key  = 'ta3lim_beat_' . $user_id;
			$prev = (int) get_transient( $key );
			if ( $prev && time() - $prev < self::GAP ) {
				return rest_ensure_response( array( 'counted' => 0 ) );
			}
			set_transient( $key, time(), MINUTE_IN_SECONDS );
			$seconds = self::BEAT;
		}
		self::add( $user_id, $item_id, $seconds, $visit );
		return rest_ensure_response( array( 'counted' => $seconds ) );
	}

	/**
	 * Adds time (and maybe a visit) to the current hour.
	 *
	 * @param int $user_id User.
	 * @param int $item_id Step.
	 * @param int $seconds Seconds.
	 * @param int $visit   1 for a new visit.
	 */
	public static function add( $user_id, $item_id, $seconds, $visit ) {
		global $wpdb;
		$table = self::table();
		$now   = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (user_id, item_id, course_id, day, hour, seconds, visits, last_seen) VALUES (%d, %d, %d, %s, %d, %d, %d, %s)
				ON DUPLICATE KEY UPDATE seconds = seconds + VALUES(seconds), visits = visits + VALUES(visits), last_seen = VALUES(last_seen)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_id,
				$item_id,
				ta3lim_item_course( $item_id ),
				current_time( 'Y-m-d' ),
				(int) current_time( 'G' ),
				$seconds,
				$visit,
				$now
			)
		);
	}

	/**
	 * Last time a user was seen (on one step, or anywhere).
	 *
	 * @param int $user_id User.
	 * @param int $item_id Step, 0 for any.
	 * @return string|null MySQL datetime in UTC.
	 */
	public static function last_seen( $user_id, $item_id = 0 ) {
		global $wpdb;
		$table = self::table();
		if ( $item_id ) {
			return $wpdb->get_var( $wpdb->prepare( "SELECT MAX(last_seen) FROM {$table} WHERE user_id = %d AND item_id = %d", $user_id, $item_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $wpdb->get_var( $wpdb->prepare( "SELECT MAX(last_seen) FROM {$table} WHERE user_id = %d", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Total time and last activity of several users at once.
	 *
	 * @param int[] $user_ids Users.
	 * @return array user_id => array( seconds, last_seen ).
	 */
	public static function totals( $user_ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $user_ids ) );
		if ( ! $ids ) {
			return array();
		}
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT user_id, SUM(seconds) AS seconds, MAX(last_seen) AS last_seen FROM {$table} WHERE user_id IN (" . implode( ',', $ids ) . ') GROUP BY user_id' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$out   = array();
		foreach ( $rows as $row ) {
			$out[ (int) $row->user_id ] = array(
				'seconds'   => (int) $row->seconds,
				'last_seen' => $row->last_seen,
			);
		}
		return $out;
	}

	/**
	 * Time, visits and last visit of each step a user opened.
	 *
	 * @param int $user_id User.
	 * @return array item_id => array( seconds, visits, last_seen, course_id ).
	 */
	public static function by_item( $user_id ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT item_id, course_id, SUM(seconds) AS seconds, SUM(visits) AS visits, MAX(last_seen) AS last_seen FROM {$table} WHERE user_id = %d GROUP BY item_id, course_id", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( $rows as $row ) {
			$out[ (int) $row->item_id ] = array(
				'seconds'   => (int) $row->seconds,
				'visits'    => (int) $row->visits,
				'last_seen' => $row->last_seen,
				'course_id' => (int) $row->course_id,
			);
		}
		return $out;
	}

	/**
	 * Time of a user per course.
	 *
	 * @param array $items Result of by_item().
	 * @return array course_id => seconds.
	 */
	public static function by_course( $items ) {
		$out = array();
		foreach ( $items as $row ) {
			$out[ $row['course_id'] ] = ( isset( $out[ $row['course_id'] ] ) ? $out[ $row['course_id'] ] : 0 ) + $row['seconds'];
		}
		return $out;
	}

	/**
	 * Seconds per day and per hour of a user.
	 *
	 * @param int $user_id User.
	 * @return array days (Y-m-d => seconds), hours (0-23 => seconds), weekend (seconds).
	 */
	public static function calendar( $user_id ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT day, hour, SUM(seconds) AS seconds FROM {$table} WHERE user_id = %d GROUP BY day, hour", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$days    = array();
		$hours   = array_fill( 0, 24, 0 );
		$weekend = 0;
		foreach ( $rows as $row ) {
			$sec                 = (int) $row->seconds;
			$days[ $row->day ]   = ( isset( $days[ $row->day ] ) ? $days[ $row->day ] : 0 ) + $sec;
			$hours[ (int) $row->hour ] += $sec;
			if ( (int) gmdate( 'N', strtotime( $row->day . ' 12:00 UTC' ) ) >= 6 ) {
				$weekend += $sec;
			}
		}
		ksort( $days );
		return array(
			'days'    => $days,
			'hours'   => $hours,
			'weekend' => $weekend,
		);
	}

	/**
	 * Days in a row with some learning, up to today (or yesterday: today may still come).
	 *
	 * @param array $days Y-m-d => seconds.
	 * @return int
	 */
	public static function streak( $days ) {
		$day = current_time( 'Y-m-d' );
		if ( empty( $days[ $day ] ) ) {
			$day = gmdate( 'Y-m-d', strtotime( $day . ' 12:00 UTC' ) - DAY_IN_SECONDS );
		}
		$count = 0;
		while ( ! empty( $days[ $day ] ) ) {
			++$count;
			$day = gmdate( 'Y-m-d', strtotime( $day . ' 12:00 UTC' ) - DAY_IN_SECONDS );
		}
		return $count;
	}

	/**
	 * A duration in words: 4 h 20, 12 min, less than a minute.
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function words( $seconds ) {
		$minutes = (int) floor( $seconds / 60 );
		if ( $minutes < 1 ) {
			return $seconds > 0 ? __( 'under 1 min', 'ta3lim' ) : __( '0 min', 'ta3lim' );
		}
		return ta3lim_duration( $minutes );
	}

	/**
	 * The heartbeat script, on the steps of a course the student follows.
	 */
	public static function script() {
		if ( ! is_singular( ta3lim_item_types() ) || ! self::measured( get_current_user_id(), get_queried_object_id() ) ) {
			return;
		}
		wp_enqueue_script( 'ta3lim-activity', TA3LIM_URL . 'assets/js/activity.js', array(), TA3LIM_VERSION, true );
		wp_localize_script(
			'ta3lim-activity',
			'ta3limActivity',
			array(
				'url'   => esc_url_raw( rest_url( 'ta3lim/v1/activity' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'item'  => get_queried_object_id(),
				'beat'  => self::BEAT,
			)
		);
	}

	/**
	 * Remembers the last login.
	 *
	 * @param string   $login User login.
	 * @param \WP_User $user  User.
	 */
	public static function on_login( $login, $user ) {
		unset( $login );
		update_user_meta( $user->ID, 'ta3lim_last_login', current_time( 'mysql', true ) );
	}

	/**
	 * A deleted account leaves no trace.
	 *
	 * @param int $user_id User.
	 */
	public static function forget( $user_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'user_id' => (int) $user_id ), array( '%d' ) );
	}

	/**
	 * Tools > Export personal data.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function exporters( $exporters ) {
		$exporters['ta3lim-activity'] = array(
			'exporter_friendly_name' => __( 'Time spent learning (Ta3lim)', 'ta3lim' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Tools > Erase personal data.
	 *
	 * @param array $erasers Erasers.
	 * @return array
	 */
	public static function erasers( $erasers ) {
		$erasers['ta3lim-activity'] = array(
			'eraser_friendly_name' => __( 'Time spent learning (Ta3lim)', 'ta3lim' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * The time of one person, step by step.
	 *
	 * @param string $email E-mail.
	 * @return array
	 */
	public static function export( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( $user ) {
			foreach ( self::by_item( $user->ID ) as $item_id => $row ) {
				$data[] = array(
					'group_id'    => 'ta3lim-activity',
					'group_label' => __( 'Time spent learning', 'ta3lim' ),
					'item_id'     => 'ta3lim-activity-' . $item_id,
					'data'        => array(
						array(
							'name'  => __( 'Step', 'ta3lim' ),
							'value' => get_the_title( $item_id ),
						),
						array(
							'name'  => __( 'Time spent', 'ta3lim' ),
							'value' => self::words( $row['seconds'] ),
						),
						array(
							'name'  => __( 'Visits', 'ta3lim' ),
							'value' => $row['visits'],
						),
						array(
							'name'  => __( 'Last visit', 'ta3lim' ),
							'value' => get_date_from_gmt( $row['last_seen'] ),
						),
					),
				);
			}
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erases the time of one person.
	 *
	 * @param string $email E-mail.
	 * @return array
	 */
	public static function erase( $email ) {
		$user    = get_user_by( 'email', $email );
		$removed = false;
		if ( $user ) {
			global $wpdb;
			$removed = (bool) $wpdb->delete( self::table(), array( 'user_id' => (int) $user->ID ), array( '%d' ) );
			delete_user_meta( $user->ID, 'ta3lim_last_login' );
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Suggested text for the privacy policy.
	 */
	public static function policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'Ta3lim',
			'<p>' . esc_html__( 'While you study a lesson, a quiz or an assignment, the site counts the time you are active on it (the page is in front and you scrolled, tapped or watched lately), the number of visits and the last visit. Your quiz answers and results are kept too. Only you, your instructors and the administrators of the site can see them. Nothing is shared outside this site. You can ask the administrators for a copy or for the deletion of this data at any time.', 'ta3lim' ) . '</p>'
		);
	}
}
