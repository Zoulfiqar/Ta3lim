<?php
/**
 * Quizzes: questions, attempts, grading.
 *
 * Question types: single (one right answer), multiple (several),
 * true_false, short (typed answer compared to accepted answers),
 * matching (link each item to its match), ordering (put items back in
 * order), open (free text, graded by the instructor). Answers of single
 * and multiple choice, and the items of a matching question, can have
 * an image.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Quiz logic.
 */
class Quiz {

	const TYPES = array( 'single', 'multiple', 'true_false', 'short', 'matching', 'ordering', 'open' );

	/**
	 * When the student sees the result: right away, once an instructor
	 * publishes it, or never.
	 */
	const RESULTS = array( 'now', 'review', 'never' );

	/**
	 * Seconds allowed after the end of a timed quiz, for the time the answers take to arrive.
	 */
	const GRACE = 5;

	/**
	 * Most extra minutes an instructor can give a student.
	 */
	const MAX_EXTRA = 600;

	/**
	 * Attempts table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ta3lim_quiz_attempts';
	}

	/**
	 * Labels of the question types.
	 *
	 * @return string[]
	 */
	public static function type_labels() {
		return array(
			'single'     => __( 'Single choice', 'ta3lim' ),
			'multiple'   => __( 'Multiple choice', 'ta3lim' ),
			'true_false' => __( 'True or false', 'ta3lim' ),
			'short'      => __( 'Short answer', 'ta3lim' ),
			'matching'   => __( 'Matching', 'ta3lim' ),
			'ordering'   => __( 'Ordering', 'ta3lim' ),
			'open'       => __( 'Open answer (graded by hand)', 'ta3lim' ),
		);
	}

	/**
	 * Questions of a quiz.
	 *
	 * @param int $quiz_id Quiz.
	 * @return array[]
	 */
	public static function questions( $quiz_id ) {
		$questions = get_post_meta( $quiz_id, '_ta3lim_questions', true );
		return is_array( $questions ) ? $questions : array();
	}

	/**
	 * Settings of a quiz, with defaults.
	 *
	 * @param int $quiz_id Quiz.
	 * @return array
	 */
	public static function settings( $quiz_id ) {
		$pass     = get_post_meta( $quiz_id, '_ta3lim_pass_mark', true );
		$limit    = get_post_meta( $quiz_id, '_ta3lim_time_limit', true );
		$results  = get_post_meta( $quiz_id, '_ta3lim_results', true );
		$defaults = self::course_defaults( ta3lim_item_course( $quiz_id ) );
		return array(
			'pass_mark'    => '' === $pass ? 70 : min( 100, absint( $pass ) ),
			// Empty: the course's default. 0: no time limit.
			'time_limit'   => '' === $limit ? $defaults['time_limit'] : absint( $limit ),
			'own_limit'    => '' === $limit ? '' : absint( $limit ),
			'results'      => in_array( $results, self::RESULTS, true ) ? $results : $defaults['results'],
			'own_results'  => in_array( $results, self::RESULTS, true ) ? $results : '',
			'max_attempts' => absint( get_post_meta( $quiz_id, '_ta3lim_max_attempts', true ) ),
			'randomize'    => (bool) get_post_meta( $quiz_id, '_ta3lim_randomize', true ),
			'show_answers' => '0' !== get_post_meta( $quiz_id, '_ta3lim_show_answers', true ),
			// One question per screen, the result shown only when the student opens it.
			'one_by_one'   => '0' !== get_post_meta( $quiz_id, '_ta3lim_one_by_one', true ),
		);
	}

	/**
	 * What the quizzes of a course do unless they say otherwise.
	 *
	 * @param int $course_id Course.
	 * @return array time_limit (minutes, 0 = none), results (now, review or never).
	 */
	public static function course_defaults( $course_id ) {
		$results = $course_id ? get_post_meta( $course_id, '_ta3lim_quiz_results', true ) : '';
		return array(
			'time_limit' => $course_id ? absint( get_post_meta( $course_id, '_ta3lim_quiz_time_limit', true ) ) : 0,
			'results'    => in_array( $results, self::RESULTS, true ) ? $results : 'now',
		);
	}

	/**
	 * Labels of the result modes.
	 *
	 * @return string[]
	 */
	public static function results_labels() {
		return array(
			'now'    => __( 'Right after the quiz', 'ta3lim' ),
			'review' => __( 'Once an instructor publishes them', 'ta3lim' ),
			'never'  => __( 'Never (only instructors see them)', 'ta3lim' ),
		);
	}

	/**
	 * Extra minutes a student gets on every timed quiz.
	 *
	 * @param int $user_id User.
	 * @return int
	 */
	public static function extra_time( $user_id ) {
		return min( self::MAX_EXTRA, absint( get_user_meta( $user_id, '_ta3lim_extra_time', true ) ) );
	}

	/**
	 * Can the student see the score and the correction of this attempt?
	 * Instructors always can: this only rules what the student is shown.
	 *
	 * @param object $attempt Attempt.
	 * @return bool
	 */
	public static function results_visible( $attempt ) {
		if ( 'in_progress' === $attempt->status ) {
			return false;
		}
		switch ( self::settings( (int) $attempt->quiz_id )['results'] ) {
			case 'never':
				return false;
			case 'review':
				$published = self::published( (int) $attempt->user_id, (int) $attempt->quiz_id );
				return $published && $attempt->finished_at && strtotime( $attempt->finished_at . ' UTC' ) <= $published;
			default:
				return true;
		}
	}

	/**
	 * When the results of a quiz were last published to a student (Unix time, 0 if never).
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return int
	 */
	public static function published( $user_id, $quiz_id ) {
		$list = get_user_meta( $user_id, '_ta3lim_published', true );
		return is_array( $list ) && isset( $list[ $quiz_id ] ) ? (int) $list[ $quiz_id ] : 0;
	}

	/**
	 * Does a student have a finished attempt whose result waits to be published?
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return bool
	 */
	public static function waiting( $user_id, $quiz_id ) {
		if ( 'review' !== self::settings( $quiz_id )['results'] ) {
			return false;
		}
		foreach ( self::user_attempts( $user_id, $quiz_id ) as $attempt ) {
			if ( 'in_progress' !== $attempt->status && ! self::results_visible( $attempt ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Shows students their results of a quiz: every attempt finished until now.
	 * Later attempts wait for the next publication.
	 *
	 * @param int   $quiz_id  Quiz.
	 * @param int[] $user_ids Students.
	 * @return int Students who had a result waiting.
	 */
	public static function publish( $quiz_id, $user_ids ) {
		$told = array();
		foreach ( array_unique( array_map( 'absint', (array) $user_ids ) ) as $user_id ) {
			if ( ! $user_id || ! self::waiting( $user_id, $quiz_id ) ) {
				continue;
			}
			$list             = get_user_meta( $user_id, '_ta3lim_published', true );
			$list             = is_array( $list ) ? $list : array();
			$list[ $quiz_id ] = time();
			update_user_meta( $user_id, '_ta3lim_published', $list );
			$told[] = $user_id;
		}
		if ( $told ) {
			Notifications::send(
				$told,
				'quiz_graded',
				/* translators: %s: quiz title */
				sprintf( __( 'Your results for “%s” are published.', 'ta3lim' ), get_the_title( $quiz_id ) ),
				get_permalink( $quiz_id )
			);
			/**
			 * Results of a quiz were published to students.
			 *
			 * @param int   $quiz_id  Quiz.
			 * @param int[] $user_ids Students who had a result waiting.
			 */
			do_action( 'ta3lim_quiz_published', $quiz_id, $told );
		}
		return count( $told );
	}

	/**
	 * Keeps the answers given so far, so that a quiz ended by the server
	 * (closed tab, lost connection) is graded with them.
	 *
	 * @param object $attempt Attempt (decoded).
	 * @param array  $answers Clean answers.
	 * @return bool Saved.
	 */
	public static function save_draft( $attempt, $answers ) {
		global $wpdb;
		if ( 'in_progress' !== $attempt->status || self::is_expired( $attempt ) ) {
			return false;
		}
		return false !== $wpdb->update( self::table(), array( 'answers' => wp_json_encode( $answers ) ), array( 'id' => $attempt->id, 'status' => 'in_progress' ) );
	}

	/**
	 * Cleans questions coming from the editor.
	 *
	 * @param mixed $raw Decoded JSON.
	 * @return array[]
	 */
	public static function sanitize_questions( $raw ) {
		$clean = array();
		$seen  = array();
		if ( ! is_array( $raw ) ) {
			return $clean;
		}
		foreach ( array_slice( $raw, 0, 200 ) as $q ) {
			if ( ! is_array( $q ) ) {
				continue;
			}
			$type = isset( $q['type'] ) && in_array( $q['type'], self::TYPES, true ) ? $q['type'] : 'single';
			$id   = isset( $q['id'] ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $q['id'] ) ) : '';
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = strtolower( wp_generate_password( 8, false ) );
			}
			$seen[ $id ] = true;

			$question = array(
				'id'          => $id,
				'type'        => $type,
				'text'        => isset( $q['text'] ) ? wp_kses_post( (string) $q['text'] ) : '',
				'points'      => isset( $q['points'] ) ? max( 0, min( 1000, (float) $q['points'] ) ) : 1,
				'explanation' => isset( $q['explanation'] ) ? sanitize_textarea_field( (string) $q['explanation'] ) : '',
				'answers'     => array(),
				'accepted'    => array(),
			);
			if ( '' === trim( wp_strip_all_tags( $question['text'] ) ) ) {
				continue;
			}
			if ( 'matching' === $type ) {
				$question['pairs'] = self::clean_pairs( isset( $q['pairs'] ) ? $q['pairs'] : array() );
			} elseif ( 'ordering' === $type ) {
				$items             = isset( $q['items'] ) && is_array( $q['items'] ) ? $q['items'] : array();
				$items             = array_map( 'strval', array_filter( array_slice( $items, 0, 20 ), 'is_scalar' ) );
				$question['items'] = array_values( array_filter( array_map( 'sanitize_text_field', $items ), 'strlen' ) );
			}
			// A matching question without pairs, or an ordering one with less than
			// two items, cannot be graded: it becomes an open question.
			if ( ( 'matching' === $type && ! $question['pairs'] ) || ( 'ordering' === $type && count( $question['items'] ) < 2 ) ) {
				$question['type'] = 'open';
				unset( $question['pairs'], $question['items'] );
			}

			if ( 'true_false' === $type ) {
				$true_is_right       = ! empty( $q['answers'][0]['correct'] );
				$question['answers'] = array(
					array( 'text' => __( 'True', 'ta3lim' ), 'correct' => $true_is_right ),
					array( 'text' => __( 'False', 'ta3lim' ), 'correct' => ! $true_is_right ),
				);
			} elseif ( in_array( $type, array( 'single', 'multiple' ), true ) && isset( $q['answers'] ) && is_array( $q['answers'] ) ) {
				$has_right = false;
				foreach ( array_slice( $q['answers'], 0, 20 ) as $a ) {
					$text  = isset( $a['text'] ) ? sanitize_text_field( (string) $a['text'] ) : '';
					$image = self::clean_image( isset( $a['image'] ) ? $a['image'] : 0 );
					if ( '' === $text && ! $image ) {
						continue;
					}
					$right     = ! empty( $a['correct'] ) && ( 'multiple' === $type || ! $has_right );
					$has_right = $has_right || $right;
					$answer    = array( 'text' => $text, 'correct' => $right );
					if ( $image ) {
						$answer['image'] = $image;
					}
					$question['answers'][] = $answer;
				}
			} elseif ( 'short' === $type && isset( $q['accepted'] ) ) {
				$list                 = is_array( $q['accepted'] ) ? $q['accepted'] : explode( "\n", (string) $q['accepted'] );
				$question['accepted'] = array_values( array_filter( array_map( 'sanitize_text_field', array_slice( $list, 0, 20 ) ), 'strlen' ) );
			}
			$clean[] = $question;
		}
		return $clean;
	}

	/**
	 * An image of the media library, or 0.
	 *
	 * @param mixed $id Attachment ID.
	 * @return int
	 */
	public static function clean_image( $id ) {
		$id = absint( $id );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/**
	 * Pairs of a matching question: an item (text, image or both) and its match.
	 *
	 * @param mixed $raw Pairs from the editor.
	 * @return array[] Each with left, right and maybe image.
	 */
	public static function clean_pairs( $raw ) {
		$pairs = array();
		foreach ( array_slice( is_array( $raw ) ? $raw : array(), 0, 20 ) as $pair ) {
			if ( ! is_array( $pair ) ) {
				continue;
			}
			$left  = isset( $pair['left'] ) ? sanitize_text_field( (string) $pair['left'] ) : '';
			$right = isset( $pair['right'] ) ? sanitize_text_field( (string) $pair['right'] ) : '';
			$image = self::clean_image( isset( $pair['image'] ) ? $pair['image'] : 0 );
			if ( '' === $right || ( '' === $left && ! $image ) ) {
				continue;
			}
			$clean = array( 'left' => $left, 'right' => $right );
			if ( $image ) {
				$clean['image'] = $image;
			}
			$pairs[] = $clean;
		}
		return $pairs;
	}

	/**
	 * A shuffled order that stays the same for one attempt and one question,
	 * so that reloading the page does not move the answers around.
	 *
	 * @param int    $attempt_id Attempt.
	 * @param string $qid        Question ID.
	 * @param int    $count      Number of entries.
	 * @return int[] Indexes in display order.
	 */
	public static function shuffled( $attempt_id, $qid, $count ) {
		$keys = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$keys[ $i ] = md5( $attempt_id . '|' . $qid . '|' . $i );
		}
		asort( $keys );
		$order = array_keys( $keys );
		// Never show an ordering question already in the right order.
		if ( $count > 1 && range( 0, $count - 1 ) === $order ) {
			$order = array_reverse( $order );
		}
		return $order;
	}

	/**
	 * An answer in words, for the review screens.
	 *
	 * @param array $q     Question.
	 * @param mixed $given Clean answer.
	 * @return string[] Lines (empty when unanswered).
	 */
	public static function describe_answer( $q, $given ) {
		$lines = array();
		if ( null === $given || '' === $given || array() === $given ) {
			return $lines;
		}
		switch ( $q['type'] ) {
			case 'single':
			case 'multiple':
			case 'true_false':
				foreach ( (array) $given as $i ) {
					if ( isset( $q['answers'][ (int) $i ] ) ) {
						$text    = 'true_false' === $q['type'] ? ( 0 === (int) $i ? __( 'True', 'ta3lim' ) : __( 'False', 'ta3lim' ) ) : $q['answers'][ (int) $i ]['text'];
						$lines[] = '' !== $text ? $text : '#' . ( (int) $i + 1 );
					}
				}
				break;
			case 'matching':
				foreach ( (array) $given as $i => $j ) {
					if ( isset( $q['pairs'][ $i ], $q['pairs'][ $j ] ) ) {
						$left    = '' !== $q['pairs'][ $i ]['left'] ? $q['pairs'][ $i ]['left'] : '#' . ( $i + 1 );
						$lines[] = $left . ' → ' . $q['pairs'][ $j ]['right'];
					}
				}
				break;
			case 'ordering':
				$given = (array) $given;
				asort( $given );
				foreach ( $given as $i => $place ) {
					if ( isset( $q['items'][ $i ] ) ) {
						$lines[] = $place . '. ' . $q['items'][ $i ];
					}
				}
				break;
			default:
				$lines[] = (string) $given;
		}
		return $lines;
	}

	/**
	 * One attempt.
	 *
	 * @param int $attempt_id Attempt.
	 * @return object|null With questions, answers and results decoded.
	 */
	public static function get_attempt( $attempt_id ) {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $attempt_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::decode( $row ) : null;
	}

	/**
	 * Decodes the JSON columns of an attempt.
	 *
	 * @param object $row Row.
	 * @return object
	 */
	public static function decode( $row ) {
		foreach ( array( 'questions', 'answers', 'results' ) as $col ) {
			$value       = $row->$col ? json_decode( $row->$col, true ) : array();
			$row->$col   = is_array( $value ) ? $value : array();
		}
		return $row;
	}

	/**
	 * Attempts of a user on a quiz, newest first.
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return object[]
	 */
	public static function user_attempts( $user_id, $quiz_id ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND quiz_id = %d ORDER BY id DESC", $user_id, $quiz_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'decode' ), $rows );
	}

	/**
	 * The attempt in progress, if any (an expired one is closed first).
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return object|null
	 */
	public static function in_progress( $user_id, $quiz_id ) {
		foreach ( self::user_attempts( $user_id, $quiz_id ) as $attempt ) {
			if ( 'in_progress' !== $attempt->status ) {
				continue;
			}
			if ( self::is_expired( $attempt ) ) {
				self::submit( $attempt, self::late_answers( $attempt ) );
				continue;
			}
			return $attempt;
		}
		return null;
	}

	/**
	 * Attempts left (null when unlimited).
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return int|null
	 */
	public static function attempts_left( $user_id, $quiz_id ) {
		$max = self::settings( $quiz_id )['max_attempts'];
		if ( ! $max ) {
			return null;
		}
		// An instructor may add attempts, or start the theme over: older attempts then no longer count.
		$since = Coaching::reset_time( $user_id, ta3lim_item_course( $quiz_id ) );
		$used  = 0;
		foreach ( self::user_attempts( $user_id, $quiz_id ) as $attempt ) {
			if ( 'in_progress' !== $attempt->status && strtotime( $attempt->started_at . ' UTC' ) >= $since ) {
				++$used;
			}
		}
		return max( 0, $max + Coaching::bonus_attempts( $user_id, $quiz_id ) - $used );
	}

	/**
	 * Deadline of an attempt (Unix time), 0 without time limit.
	 *
	 * @param object $attempt Attempt.
	 * @return int
	 */
	public static function deadline( $attempt ) {
		$limit = self::settings( $attempt->quiz_id )['time_limit'];
		if ( ! $limit ) {
			return 0;
		}
		$limit += self::extra_time( (int) $attempt->user_id );
		return strtotime( $attempt->started_at . ' UTC' ) + $limit * MINUTE_IN_SECONDS;
	}

	/**
	 * Length of an attempt in seconds, extra time included (0 without time limit).
	 *
	 * @param object $attempt Attempt.
	 * @return int
	 */
	public static function duration( $attempt ) {
		$deadline = self::deadline( $attempt );
		return $deadline ? $deadline - strtotime( $attempt->started_at . ' UTC' ) : 0;
	}

	/**
	 * Is the time over (with a few seconds of grace for the answers to arrive)?
	 * The time of an attempt whose questions were never shown does not run.
	 *
	 * @param object $attempt Attempt.
	 * @return bool
	 */
	public static function is_expired( $attempt ) {
		if ( 'in_progress' === $attempt->status && ! $attempt->opened_at ) {
			return false;
		}
		$deadline = self::deadline( $attempt );
		return $deadline && time() > $deadline + self::GRACE;
	}

	/**
	 * Answers that count once the time is over: those the browser saved along
	 * the way, or none when the site drops late attempts. The same rule whether
	 * the student hands in late or comes back later.
	 *
	 * @param object $attempt Attempt (decoded).
	 * @return array
	 */
	public static function late_answers( $attempt ) {
		return 'abandon' === ta3lim_option( 'quiz_time_up' ) ? array() : $attempt->answers;
	}

	/**
	 * Prepares an attempt; Exam::open() then shows its questions, once. An
	 * attempt already opened is never resumed: it is handed in.
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return int|string Attempt ID or an error code.
	 */
	public static function start( $user_id, $quiz_id ) {
		global $wpdb;
		foreach ( Exam::running( $user_id ) as $open ) {
			if ( (int) $open->quiz_id === (int) $quiz_id && Exam::just_opened( $open ) ) {
				// The button was pressed twice.
				return (int) $open->id;
			}
			Exam::close( $open );
		}
		$current = self::in_progress( $user_id, $quiz_id );
		if ( $current ) {
			// Its questions were never shown (lost connection).
			return (int) $current->id;
		}
		$left = self::attempts_left( $user_id, $quiz_id );
		if ( null !== $left && $left <= 0 ) {
			return 'no_attempts';
		}
		$questions = self::questions( $quiz_id );
		if ( ! $questions ) {
			return 'error';
		}
		if ( self::settings( $quiz_id )['randomize'] ) {
			shuffle( $questions );
		}
		$wpdb->insert(
			self::table(),
			array(
				'user_id'    => $user_id,
				'quiz_id'    => $quiz_id,
				'course_id'  => ta3lim_item_course( $quiz_id ),
				'status'     => 'in_progress',
				'questions'  => wp_json_encode( $questions ),
				'started_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s' )
		);
		return $wpdb->insert_id ? (int) $wpdb->insert_id : 'error';
	}

	/**
	 * Cleans the answers sent by the student.
	 *
	 * @param array $questions Questions of the attempt.
	 * @param mixed $raw       $_POST['answers'].
	 * @return array qid => answer.
	 */
	public static function sanitize_answers( $questions, $raw ) {
		$raw     = is_array( $raw ) ? $raw : array();
		$answers = array();
		foreach ( $questions as $q ) {
			$id = $q['id'];
			if ( ! isset( $raw[ $id ] ) ) {
				continue;
			}
			$value = $raw[ $id ];
			switch ( $q['type'] ) {
				case 'multiple':
					$answers[ $id ] = array_values( array_unique( array_map( 'absint', (array) $value ) ) );
					break;
				case 'single':
				case 'true_false':
					$answers[ $id ] = absint( is_array( $value ) ? reset( $value ) : $value );
					break;
				case 'short':
					$answers[ $id ] = sanitize_text_field( (string) $value );
					break;
				case 'matching':
				case 'ordering':
					// Item index => chosen match (matching) or chosen position (ordering).
					$size  = 'matching' === $q['type'] ? count( $q['pairs'] ) : count( $q['items'] );
					$clean = array();
					foreach ( (array) $value as $key => $choice ) {
						$key = absint( $key );
						if ( $key < $size && '' !== $choice && null !== $choice ) {
							$clean[ $key ] = absint( $choice );
						}
					}
					$answers[ $id ] = $clean;
					break;
				default:
					$answers[ $id ] = sanitize_textarea_field( (string) $value );
			}
		}
		return $answers;
	}

	/**
	 * Normalises a typed answer: case, accents and spaces don't matter.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function normalise( $text ) {
		$text = remove_accents( wp_strip_all_tags( (string) $text ) );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
		return trim( preg_replace( '/\s+/', ' ', $text ) );
	}

	/**
	 * Grades answers.
	 *
	 * @param array $questions Questions.
	 * @param array $answers   qid => answer.
	 * @param array $manual    qid => points given by hand (open questions).
	 * @return array score, max, pending, results (qid => correct, points).
	 */
	public static function grade( $questions, $answers, $manual = array() ) {
		$score   = 0.0;
		$max     = 0.0;
		$pending = false;
		$results = array();
		foreach ( $questions as $q ) {
			$id     = $q['id'];
			$points = (float) $q['points'];
			$given  = isset( $answers[ $id ] ) ? $answers[ $id ] : null;
			$max   += $points;
			$right  = false;

			switch ( $q['type'] ) {
				case 'single':
				case 'true_false':
					$right = null !== $given && ! empty( $q['answers'][ (int) $given ]['correct'] );
					break;
				case 'multiple':
					$expected = array();
					foreach ( $q['answers'] as $i => $a ) {
						if ( ! empty( $a['correct'] ) ) {
							$expected[] = $i;
						}
					}
					$given = is_array( $given ) ? array_map( 'intval', $given ) : array();
					sort( $given );
					$right = $expected && $given === $expected;
					break;
				case 'short':
					$typed = self::normalise( (string) $given );
					foreach ( $q['accepted'] as $accepted ) {
						if ( '' !== $typed && self::normalise( $accepted ) === $typed ) {
							$right = true;
						}
					}
					break;
				case 'matching':
					// Compared by text, so two items with the same match both count.
					$given = is_array( $given ) ? $given : array();
					$right = ! empty( $q['pairs'] );
					foreach ( $q['pairs'] as $i => $pair ) {
						$chosen = isset( $given[ $i ] ) && isset( $q['pairs'][ $given[ $i ] ] ) ? $q['pairs'][ $given[ $i ] ]['right'] : null;
						if ( null === $chosen || self::normalise( $chosen ) !== self::normalise( $pair['right'] ) ) {
							$right = false;
						}
					}
					break;
				case 'ordering':
					$given = is_array( $given ) ? $given : array();
					$right = ! empty( $q['items'] );
					foreach ( array_keys( $q['items'] ) as $i ) {
						if ( ! isset( $given[ $i ] ) || (int) $given[ $i ] !== $i + 1 ) {
							$right = false;
						}
					}
					break;
				case 'open':
					if ( array_key_exists( $id, $manual ) ) {
						$awarded        = max( 0, min( $points, (float) $manual[ $id ] ) );
						$score         += $awarded;
						$results[ $id ] = array( 'correct' => $awarded >= $points, 'points' => $awarded );
					} else {
						$pending        = true;
						$results[ $id ] = array( 'correct' => null, 'points' => 0 );
					}
					continue 2;
			}
			$results[ $id ] = array( 'correct' => $right, 'points' => $right ? $points : 0 );
			$score         += $right ? $points : 0;
		}
		return array(
			'score'   => round( $score, 2 ),
			'max'     => round( $max, 2 ),
			'pending' => $pending,
			'results' => $results,
		);
	}

	/**
	 * Final status from a grade.
	 *
	 * @param int   $quiz_id Quiz.
	 * @param array $grade   Result of grade().
	 * @return string passed, failed or pending.
	 */
	private static function status_for( $quiz_id, $grade ) {
		if ( $grade['pending'] ) {
			return 'pending';
		}
		$percent = $grade['max'] > 0 ? $grade['score'] * 100 / $grade['max'] : 100;
		return $percent >= self::settings( $quiz_id )['pass_mark'] ? 'passed' : 'failed';
	}

	/**
	 * Ends an attempt with the student's answers. Only the first call counts:
	 * the browser and the server may both end it at the same moment.
	 *
	 * @param object $attempt Attempt (decoded).
	 * @param array  $answers Clean answers.
	 * @param string $reason  'left' when the student left the quiz, else empty.
	 * @return string Status.
	 */
	public static function submit( $attempt, $answers, $reason = '' ) {
		global $wpdb;
		$grade  = self::grade( $attempt->questions, $answers );
		$status = self::status_for( $attempt->quiz_id, $grade );
		$done   = $wpdb->update(
			self::table(),
			array(
				'status'      => $status,
				'end_reason'  => $reason,
				'answers'     => wp_json_encode( $answers ),
				'results'     => wp_json_encode( $grade['results'] ),
				'score'       => $grade['score'],
				'max_score'   => $grade['max'],
				'finished_at' => current_time( 'mysql', true ),
			),
			array(
				'id'     => $attempt->id,
				'status' => 'in_progress',
			)
		);
		if ( ! $done ) {
			$now = self::get_attempt( $attempt->id );
			return $now ? $now->status : $status;
		}
		self::after_status( $attempt, $status );
		return $status;
	}

	/**
	 * Grades the open questions of an attempt by hand.
	 *
	 * @param object $attempt  Attempt (decoded).
	 * @param array  $points   qid => points.
	 * @param int    $reviewer User who graded.
	 * @return string New status.
	 */
	public static function review( $attempt, $points, $reviewer ) {
		global $wpdb;
		$manual = array();
		foreach ( $attempt->questions as $q ) {
			if ( 'open' === $q['type'] ) {
				$manual[ $q['id'] ] = isset( $points[ $q['id'] ] ) ? (float) $points[ $q['id'] ] : 0;
			}
		}
		$grade  = self::grade( $attempt->questions, $attempt->answers, $manual );
		$status = self::status_for( $attempt->quiz_id, $grade );
		$wpdb->update(
			self::table(),
			array(
				'status'      => $status,
				'results'     => wp_json_encode( $grade['results'] ),
				'score'       => $grade['score'],
				'max_score'   => $grade['max'],
				'reviewed_by' => $reviewer,
			),
			array( 'id' => $attempt->id )
		);
		self::after_status( $attempt, $status );
		do_action( 'ta3lim_quiz_reviewed', $attempt, $status );
		return $status;
	}

	/**
	 * A passed quiz counts as a completed step.
	 *
	 * @param object $attempt Attempt.
	 * @param string $status  New status.
	 */
	private static function after_status( $attempt, $status ) {
		if ( 'passed' === $status ) {
			Progress::mark_complete( (int) $attempt->user_id, (int) $attempt->quiz_id );
		}
		do_action( 'ta3lim_quiz_finished', $attempt, $status );
	}

	/**
	 * Attempts for the admin list.
	 *
	 * @param array $args status, quiz_ids, limit, offset.
	 * @return object[]
	 */
	public static function query( $args ) {
		global $wpdb;
		$table = self::table();
		$where = array( "status <> 'in_progress'" );
		if ( ! empty( $args['status'] ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}
		if ( isset( $args['quiz_ids'] ) ) {
			$ids     = array_filter( array_map( 'absint', (array) $args['quiz_ids'] ) );
			$where[] = $ids ? 'quiz_id IN (' . implode( ',', $ids ) . ')' : '1 = 0';
		}
		if ( ! empty( $args['user_id'] ) ) {
			$where[] = $wpdb->prepare( 'user_id = %d', $args['user_id'] );
		}
		$limit  = isset( $args['limit'] ) ? absint( $args['limit'] ) : 50;
		$offset = isset( $args['offset'] ) ? absint( $args['offset'] ) : 0;
		$sql    = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";
		return array_map( array( __CLASS__, 'decode' ), $wpdb->get_results( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
