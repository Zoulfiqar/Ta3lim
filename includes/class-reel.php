<?php
/**
 * Reel: video lessons full screen, one after the other with a swipe.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * A course can show its video lessons as a Reel: the video fills the phone
 * screen, a swipe up goes to the next lesson, the end of the video completes
 * the lesson. The classic page stays one tap away (?reel=0).
 */
class Reel {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Is this course set to show its video lessons as a Reel?
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public static function course_on( $course_id ) {
		/**
		 * Video lessons of a course shown full screen, with a swipe.
		 *
		 * @param bool $on        The course setting.
		 * @param int  $course_id Course.
		 */
		return (bool) apply_filters( 'ta3lim_reel', '1' === get_post_meta( $course_id, '_ta3lim_reel', true ), $course_id );
	}

	/**
	 * Is this lesson shown as a Reel for the current visitor?
	 *
	 * @param int $lesson_id Lesson.
	 * @return bool
	 */
	public static function active( $lesson_id ) {
		if ( 'ta3lim_lesson' !== get_post_type( $lesson_id ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a view switch.
		if ( isset( $_GET['reel'] ) && '0' === $_GET['reel'] ) {
			return false;
		}
		$course_id = ta3lim_item_course( $lesson_id );
		if ( ! $course_id || ! self::course_on( $course_id ) || Live::get( $lesson_id ) ) {
			return false;
		}
		$user_id = get_current_user_id();
		if ( ! ta3lim_can_access_item( $lesson_id ) || Progress::is_locked( $user_id, $lesson_id ) ) {
			return false;
		}
		return null !== self::source( self::video( $lesson_id )['url'] );
	}

	/**
	 * The video of a lesson: its "Video URL" field, or else the first video
	 * placed in its text (a Video block, a [video] shortcode, a YouTube or Vimeo
	 * embed or address alone on its line).
	 *
	 * @param int $lesson_id Lesson.
	 * @return array url, and found: the piece of text holding it ('' when it comes from the field).
	 */
	public static function video( $lesson_id ) {
		$url = trim( (string) get_post_meta( $lesson_id, '_ta3lim_video', true ) );
		if ( '' !== $url ) {
			return array(
				'url'   => $url,
				'found' => '',
			);
		}
		return self::video_in_text( (string) get_post_field( 'post_content', $lesson_id ) );
	}

	/**
	 * The first video placed in a text.
	 *
	 * @param string $text Post content, as saved.
	 * @return array url ('' when none), found (the piece of text holding it).
	 */
	public static function video_in_text( $text ) {
		$patterns = array(
			// Video block: the address is in its <video> tag.
			'~<!--\s+wp:video\b.*?<!--\s+/wp:video\s+-->~s'               => '~<video[^>]*\ssrc="([^"]+)"~',
			// Embed block (YouTube, Vimeo…): the address is in its attributes.
			'~<!--\s+wp:(?:core-)?embed\b[^>]*-->.*?<!--\s+/wp:(?:core-)?embed\s+-->~s' => '~"url":"([^"]+)"~',
			// [video src="…"], [video mp4="…"]…
			'~\[video\b[^\]]*\](?:\s*\[/video\])?~'                          => '~\b(?:src|mp4|webm|m4v|mov)="([^"]+)"~',
			// A <video> tag written by hand.
			'~<video\b[^>]*\ssrc="[^"]+"[^>]*>(?:.*?</video>)?~s'          => '~\ssrc="([^"]+)"~',
			// A YouTube or Vimeo address alone on its line, which WordPress turns into a player.
			'~^[ \t]*(https?://(?:www\.)?(?:youtube\.com|youtu\.be|vimeo\.com)/\S+)[ \t]*$~mi' => '~(https?://\S+)~',
		);
		$best = array(
			'url'   => '',
			'found' => '',
			'at'    => PHP_INT_MAX,
		);
		foreach ( $patterns as $piece => $address ) {
			if ( ! preg_match( $piece, $text, $m, PREG_OFFSET_CAPTURE ) || $m[0][1] >= $best['at'] ) {
				continue;
			}
			if ( ! preg_match( $address, $m[0][0], $a ) ) {
				continue;
			}
			// Block attributes escape some characters: \/ for a slash, \u0026 for &.
			$url = html_entity_decode( str_replace( array( '\/', '\\u' . '0026' ), array( '/', '&' ), $a[1] ), ENT_QUOTES );
			if ( null === self::source( $url ) ) {
				continue;
			}
			$best = array(
				'url'   => $url,
				'found' => $m[0][0],
				'at'    => $m[0][1],
			);
		}
		unset( $best['at'] );
		return $best;
	}

	/**
	 * What kind of video, and where to play it from.
	 *
	 * @param string $url Video address.
	 * @return array|null kind (youtube, vimeo, file), src, vertical (true when the address says so).
	 */
	public static function source( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return null;
		}
		if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
			$args = array(
				'enablejsapi'    => 1,
				'autoplay'       => 1,
				'mute'           => 1,
				'playsinline'    => 1,
				'controls'       => 0,
				'rel'            => 0,
				'modestbranding' => 1,
				'cc_load_policy' => 1,
				'hl'             => substr( determine_locale(), 0, 2 ),
				'origin'         => home_url(),
			);
			return array(
				'kind'     => 'youtube',
				'src'      => add_query_arg( $args, 'https://www.youtube-nocookie.com/embed/' . $m[1] ),
				'vertical' => false !== strpos( $url, '/shorts/' ),
			);
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
			$args = array(
				'autoplay'    => 1,
				'muted'       => 1,
				'playsinline' => 1,
				'controls'    => 0,
				'dnt'         => 1,
				'texttrack'   => substr( determine_locale(), 0, 2 ),
			);
			return array(
				'kind'     => 'vimeo',
				'src'      => add_query_arg( $args, 'https://player.vimeo.com/video/' . $m[1] ),
				'vertical' => false,
			);
		}
		if ( preg_match( '/\.(mp4|webm|m4v|mov)(\?.*)?$/i', $url ) ) {
			return array(
				'kind'     => 'file',
				'src'      => esc_url_raw( $url ),
				'vertical' => false,
			);
		}
		return null;
	}

	/**
	 * Everything the Reel template needs.
	 *
	 * @param \WP_Post $lesson  Lesson.
	 * @param string   $content Lesson content.
	 * @return array
	 */
	public static function data( $lesson, $content ) {
		$user_id   = get_current_user_id();
		$course_id = ta3lim_item_course( $lesson->ID );
		$done      = $user_id ? Progress::completed_items( $user_id, $course_id ) : array();
		$lessons   = array_values(
			array_filter(
				ta3lim_course_items( $course_id ),
				static function ( $id ) {
					return 'lesson' === ta3lim_item_kind( $id );
				}
			)
		);
		list( $prev, $next ) = Progress::neighbours( $lesson->ID );
		$video               = self::video( $lesson->ID );
		$source              = self::source( $video['url'] );
		// A video taken from the text plays full screen: the notes leave it out.
		if ( '' !== $video['found'] ) {
			$content = apply_filters( 'the_content', str_replace( $video['found'], '', (string) $lesson->post_content ) );
		}
		$next_kind           = $next ? ta3lim_item_kind( $next ) : '';
		$complete            = in_array( (int) $lesson->ID, $done, true );
		// Lessons still to watch, besides this one, when the Reel ends.
		$missing = count(
			array_filter(
				$lessons,
				static function ( $id ) use ( $done, $lesson ) {
					return (int) $id !== (int) $lesson->ID && ! in_array( (int) $id, $done, true );
				}
			)
		);
		return array(
			'lesson'    => $lesson,
			'content'   => $content,
			'course_id' => $course_id,
			'enrolled'  => Enrollment::is_enrolled( $user_id, $course_id ),
			'complete'  => $complete,
			'missing'   => $missing,
			'done'      => $done,
			'lessons'   => $lessons,
			'position'  => (int) array_search( (int) $lesson->ID, $lessons, true ) + 1,
			'source'    => $source,
			'vertical'  => $source['vertical'] || '1' === get_post_meta( $lesson->ID, '_ta3lim_vertical', true ),
			// Swiping goes from lesson to lesson; a quiz or an assignment ends the Reel with a card.
			'prev'      => $prev && 'lesson' === ta3lim_item_kind( $prev ) ? $prev : 0,
			'next'      => 'lesson' === $next_kind ? $next : 0,
			'next_open' => 'lesson' === $next_kind && ! Progress::is_locked( $user_id, $next ),
			'after'     => $next && 'lesson' !== $next_kind ? $next : 0,
		);
	}

	/**
	 * Body class, so the theme around the Reel can stay still.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( is_singular( 'ta3lim_lesson' ) && self::active( get_queried_object_id() ) ) {
			$classes[] = 'ta3lim-reel-page';
		}
		return $classes;
	}
}
