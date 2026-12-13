<?php
/**
 * Quizzes: questions, attempts, grading.
 *
 * Question types: single (one right answer), multiple (several),
 * true_false, short (typed answer compared to accepted answers),
 * open (free text, graded by the instructor).
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Quiz logic.
 */
class Quiz {

	const TYPES = array( 'single', 'multiple', 'true_false', 'short', 'open' );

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
		$pass = get_post_meta( $quiz_id, '_ta3lim_pass_mark', true );
		return array(
			'pass_mark'    => '' === $pass ? 70 : min( 100, absint( $pass ) ),
			'time_limit'   => absint( get_post_meta( $quiz_id, '_ta3lim_time_limit', true ) ),
			'max_attempts' => absint( get_post_meta( $quiz_id, '_ta3lim_max_attempts', true ) ),
			'randomize'    => (bool) get_post_meta( $quiz_id, '_ta3lim_randomize', true ),
			'show_answers' => '0' !== get_post_meta( $quiz_id, '_ta3lim_show_answers', true ),
		);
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

			if ( 'true_false' === $type ) {
				$true_is_right       = ! empty( $q['answers'][0]['correct'] );
				$question['answers'] = array(
					array( 'text' => __( 'True', 'ta3lim' ), 'correct' => $true_is_right ),
					array( 'text' => __( 'False', 'ta3lim' ), 'correct' => ! $true_is_right ),
				);
			} elseif ( in_array( $type, array( 'single', 'multiple' ), true ) && isset( $q['answers'] ) && is_array( $q['answers'] ) ) {
				$has_right = false;
				foreach ( array_slice( $q['answers'], 0, 20 ) as $a ) {
					$text = isset( $a['text'] ) ? sanitize_text_field( (string) $a['text'] ) : '';
					if ( '' === $text ) {
						continue;
					}
					$right = ! empty( $a['correct'] ) && ( 'multiple' === $type || ! $has_right );
					$has_right = $has_right || $right;
					$question['answers'][] = array( 'text' => $text, 'correct' => $right );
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
				self::submit( $attempt, array() );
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
		$used = 0;
		foreach ( self::user_attempts( $user_id, $quiz_id ) as $attempt ) {
			if ( 'in_progress' !== $attempt->status ) {
				++$used;
			}
		}
		return max( 0, $max - $used );
	}

	/**
	 * Deadline of an attempt (Unix time), 0 without time limit.
	 *
	 * @param object $attempt Attempt.
	 * @return int
	 */
	public static function deadline( $attempt ) {
		$limit = self::settings( $attempt->quiz_id )['time_limit'];
		return $limit ? strtotime( $attempt->started_at . ' UTC' ) + $limit * MINUTE_IN_SECONDS : 0;
	}

	/**
	 * Is the time over (with 30 seconds of grace for slow connections)?
	 *
	 * @param object $attempt Attempt.
	 * @return bool
	 */
	public static function is_expired( $attempt ) {
		$deadline = self::deadline( $attempt );
		return $deadline && time() > $deadline + 30;
	}

	/**
	 * Starts an attempt (or returns the one in progress).
	 *
	 * @param int $user_id User.
	 * @param int $quiz_id Quiz.
	 * @return int|string Attempt ID or an error code.
	 */
	public static function start( $user_id, $quiz_id ) {
		global $wpdb;
		$current = self::in_progress( $user_id, $quiz_id );
		if ( $current ) {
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
	 * Ends an attempt with the student's answers.
	 *
	 * @param object $attempt Attempt (decoded).
	 * @param array  $answers Clean answers.
	 * @return string New status.
	 */
	public static function submit( $attempt, $answers ) {
		global $wpdb;
		$grade  = self::grade( $attempt->questions, $answers );
		$status = self::status_for( $attempt->quiz_id, $grade );
		$wpdb->update(
			self::table(),
			array(
				'status'      => $status,
				'answers'     => wp_json_encode( $answers ),
				'results'     => wp_json_encode( $grade['results'] ),
				'score'       => $grade['score'],
				'max_score'   => $grade['max'],
				'finished_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $attempt->id )
		);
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
