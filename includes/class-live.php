<?php
/**
 * Live lessons: a lesson with a date, a length and a link to a video
 * meeting (Zoom, Google Meet, Jitsi, Teams, BigBlueButton or any other).
 *
 * Students see the date in the lesson and in their calendar, can add it
 * to their own calendar (.ics file), get a notification when it is
 * scheduled and a reminder one hour before. The link is only shown to
 * people who can open the lesson.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Live sessions of lessons.
 */
class Live {

	/**
	 * The join button appears this long before the start.
	 */
	const EARLY = 15 * MINUTE_IN_SECONDS;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'template_redirect', array( __CLASS__, 'ics' ) );
		add_action( 'ta3lim_live_reminder', array( __CLASS__, 'remind' ), 10, 2 );
	}

	/**
	 * The live session of a lesson.
	 *
	 * @param int $lesson_id Lesson.
	 * @return array|null start and end (Unix time), minutes, url; null when the lesson is not live.
	 */
	public static function get( $lesson_id ) {
		$start = (int) get_post_meta( $lesson_id, '_ta3lim_live_start', true );
		if ( ! $start ) {
			return null;
		}
		$minutes = (int) get_post_meta( $lesson_id, '_ta3lim_live_minutes', true );
		$minutes = $minutes > 0 ? $minutes : 60;
		return array(
			'start'   => $start,
			'end'     => $start + $minutes * MINUTE_IN_SECONDS,
			'minutes' => $minutes,
			'url'     => (string) get_post_meta( $lesson_id, '_ta3lim_live_url', true ),
		);
	}

	/**
	 * Where the session stands now.
	 *
	 * @param array $live Result of get().
	 * @return string soon, open (the link works) or over.
	 */
	public static function state( $live ) {
		$now = time();
		if ( $now > $live['end'] ) {
			return 'over';
		}
		return $now >= $live['start'] - self::EARLY ? 'open' : 'soon';
	}

	/**
	 * Name of the meeting service, from its address.
	 *
	 * @param string $url Link.
	 * @return string Empty when unknown.
	 */
	public static function platform( $url ) {
		$host  = (string) wp_parse_url( $url, PHP_URL_HOST );
		$known = array(
			'zoom.us'           => 'Zoom',
			'meet.google.com'   => 'Google Meet',
			'meet.jit.si'       => 'Jitsi Meet',
			'teams.microsoft'   => 'Microsoft Teams',
			'teams.live.com'    => 'Microsoft Teams',
			'whereby.com'       => 'Whereby',
			'bigbluebutton'     => 'BigBlueButton',
		);
		foreach ( $known as $part => $name ) {
			if ( false !== strpos( $host, $part ) ) {
				return $name;
			}
		}
		return '';
	}

	/**
	 * Date and time in the site's time zone.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	public static function when( $time ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
	}

	/**
	 * Saves the live session from the lesson screen, notifies the students
	 * when the date is new or has moved, and plans the reminder.
	 *
	 * @param int    $lesson_id Lesson.
	 * @param string $local     Date and time typed in the site's time zone (Y-m-d\TH:i), empty to remove.
	 * @param int    $minutes   Length.
	 * @param string $url       Meeting link.
	 */
	public static function save( $lesson_id, $local, $minutes, $url ) {
		$before = (int) get_post_meta( $lesson_id, '_ta3lim_live_start', true );
		$start  = 0;
		if ( '' !== $local ) {
			$date  = \DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $local, wp_timezone() );
			$start = $date ? $date->getTimestamp() : 0;
		}
		if ( ! $start ) {
			delete_post_meta( $lesson_id, '_ta3lim_live_start' );
			delete_post_meta( $lesson_id, '_ta3lim_live_minutes' );
			delete_post_meta( $lesson_id, '_ta3lim_live_url' );
			wp_clear_scheduled_hook( 'ta3lim_live_reminder', array( $lesson_id, $before ) );
			return;
		}
		update_post_meta( $lesson_id, '_ta3lim_live_start', $start );
		update_post_meta( $lesson_id, '_ta3lim_live_minutes', max( 5, min( 1440, (int) $minutes ) ) );
		update_post_meta( $lesson_id, '_ta3lim_live_url', esc_url_raw( $url, array( 'http', 'https' ) ) );

		if ( $start === $before ) {
			return;
		}
		wp_clear_scheduled_hook( 'ta3lim_live_reminder', array( $lesson_id, $before ) );
		if ( $start - HOUR_IN_SECONDS > time() ) {
			wp_schedule_single_event( $start - HOUR_IN_SECONDS, 'ta3lim_live_reminder', array( $lesson_id, $start ) );
		}
		if ( $start > time() && 'publish' === get_post_status( $lesson_id ) ) {
			self::notify(
				$lesson_id,
				/* translators: 1: lesson title, 2: date and time */
				sprintf( __( 'Live session “%1$s” on %2$s.', 'ta3lim' ), get_the_title( $lesson_id ), self::when( $start ) )
			);
		}
	}

	/**
	 * Reminder one hour before (WP-Cron). Skipped if the date has moved since.
	 *
	 * @param int $lesson_id Lesson.
	 * @param int $start     Start planned when the reminder was set.
	 */
	public static function remind( $lesson_id, $start ) {
		$live = self::get( (int) $lesson_id );
		if ( ! $live || (int) $start !== $live['start'] || 'publish' !== get_post_status( $lesson_id ) ) {
			return;
		}
		self::notify(
			(int) $lesson_id,
			/* translators: 1: lesson title, 2: time */
			sprintf( __( 'Live session “%1$s” starts at %2$s.', 'ta3lim' ), get_the_title( $lesson_id ), wp_date( get_option( 'time_format' ), $live['start'] ) )
		);
	}

	/**
	 * Tells the students of the lesson's course.
	 *
	 * @param int    $lesson_id Lesson.
	 * @param string $message   Message.
	 */
	private static function notify( $lesson_id, $message ) {
		$course = ta3lim_item_course( $lesson_id );
		if ( ! $course ) {
			return;
		}
		global $wpdb;
		$table    = Enrollment::table();
		$students = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$table} WHERE course_id = %d AND status = 'active'", $course ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		Notifications::send( $students, 'live', $message, get_permalink( $lesson_id ) );
	}

	/**
	 * Upcoming live sessions of a course.
	 *
	 * @param int $course_id Course.
	 * @return array[] lesson => result of get(), sessions not over yet.
	 */
	public static function upcoming( $course_id ) {
		$out = array();
		foreach ( ta3lim_course_items( $course_id ) as $id ) {
			$live = 'lesson' === ta3lim_item_kind( $id ) ? self::get( $id ) : null;
			if ( $live && 'over' !== self::state( $live ) ) {
				$out[ $id ] = $live;
			}
		}
		return $out;
	}

	/**
	 * Address of the .ics file of a live lesson.
	 *
	 * @param int $lesson_id Lesson.
	 * @return string
	 */
	public static function ics_url( $lesson_id ) {
		return add_query_arg( 'ta3lim_ics', (int) $lesson_id, home_url( '/' ) );
	}

	/**
	 * Sends the .ics file (?ta3lim_ics=lesson), for people who can open the lesson.
	 */
	public static function ics() {
		if ( ! isset( $_GET['ta3lim_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$lesson_id = absint( $_GET['ta3lim_ics'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$live      = 'lesson' === ta3lim_item_kind( $lesson_id ) ? self::get( $lesson_id ) : null;
		if ( ! $live || 'publish' !== get_post_status( $lesson_id ) || ! ta3lim_can_access_item( $lesson_id ) ) {
			status_header( 404 );
			exit;
		}
		$escape = static function ( $text ) {
			return str_replace( array( '\\', ';', ',', "\r", "\n" ), array( '\\\\', '\;', '\,', '', '\n' ), wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) ) );
		};
		$stamp  = static function ( $time ) {
			return gmdate( 'Ymd\THis\Z', $time );
		};
		$link   = $live['url'] ? $live['url'] : get_permalink( $lesson_id );
		$lines  = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Ta3lim//Live lesson//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:ta3lim-live-' . $lesson_id . '-' . $live['start'] . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'DTSTAMP:' . $stamp( time() ),
			'DTSTART:' . $stamp( $live['start'] ),
			'DTEND:' . $stamp( $live['end'] ),
			'SUMMARY:' . $escape( get_the_title( $lesson_id ) ),
			'DESCRIPTION:' . $escape( get_the_title( ta3lim_item_course( $lesson_id ) ) . "\n" . $link ),
			'URL:' . $escape( get_permalink( $lesson_id ) ),
			'LOCATION:' . $escape( $link ),
			'END:VEVENT',
			'END:VCALENDAR',
		);
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $lesson_id ) ) . '.ics"' );
		echo implode( "\r\n", $lines ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a calendar file, escaped above.
		exit;
	}
}
