<?php
/**
 * Personal data of a student: copy, erasure, and what goes with a deleted account.
 *
 * The time spent (Activity) and the notes of the instructors (Coaching) look
 * after their own table. Everything else is here.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Personal data.
 */
class Privacy {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'deleted_user', array( __CLASS__, 'account_deleted' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
	}

	/**
	 * A deleted account: its data goes, and so does its place in groups,
	 * programmes and course teams.
	 *
	 * @param int $user_id User.
	 */
	public static function account_deleted( $user_id ) {
		self::forget( $user_id );
		self::leave( $user_id, 'ta3lim_group', Groups::TRAINERS );
		self::leave( $user_id, 'ta3lim_course', '_ta3lim_instructors' );
	}

	/**
	 * Removes what a person did as a student.
	 *
	 * @param int $user_id User.
	 * @return bool Something was removed.
	 */
	public static function forget( $user_id ) {
		global $wpdb;
		$user_id = (int) $user_id;
		if ( ! $user_id ) {
			return false;
		}
		$removed = 0;

		// Notices sent to the instructors name the student: found by their address.
		$record = $wpdb->esc_like( untrailingslashit( Students::url( $user_id ) ) );
		$links  = array( $record, $record . '/%', $record . '?%', $record . '&%' );
		foreach ( Assignments::query( array( 'user_id' => $user_id, 'limit' => 100000 ) ) as $sub ) {
			Private_Files::delete( $sub->files );
			$links[] = '%' . $wpdb->esc_like( '&submission=' . $sub->id );
		}
		foreach ( self::comments( $user_id ) as $comment ) {
			++$removed;
			$links[] = '%' . $wpdb->esc_like( '#ta3lim-q-' . $comment->comment_ID );
			if ( Discussions::TYPE === $comment->comment_type && ! (int) $comment->comment_parent ) {
				Discussions::remove( $comment );
			} else {
				Discussions::anonymize( $comment );
			}
		}
		$table = Notifications::table();
		foreach ( $links as $link ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE url LIKE %s", $link ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		$courses = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT course_id FROM ' . Progress::table() . ' WHERE user_id = %d', $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		foreach ( self::tables() as $name ) {
			$removed += (int) $wpdb->delete( $name, array( 'user_id' => $user_id ), array( '%d' ) );
		}
		foreach ( $courses as $course_id ) {
			wp_cache_delete( $user_id . ':' . $course_id, 'ta3lim_progress' );
		}

		Avatar::remove( $user_id );
		foreach ( array_keys( (array) get_user_meta( $user_id ) ) as $key ) {
			if ( 0 === strpos( $key, '_ta3lim_' ) ) {
				delete_user_meta( $user_id, $key );
				++$removed;
			}
		}

		$removed += self::leave( $user_id, 'ta3lim_group', Groups::STUDENTS );
		$removed += self::leave( $user_id, 'ta3lim_program', Programs::STUDENTS );
		$removed += Follow::forget( $user_id );
		return $removed > 0;
	}

	/**
	 * Tables with one or more rows per student.
	 *
	 * @return string[]
	 */
	private static function tables() {
		return array( Enrollment::table(), Progress::table(), Quiz::table(), Certificate::table(), Assignments::table(), Notifications::table() );
	}

	/**
	 * Reviews, questions and answers of a person.
	 *
	 * @param int $user_id User.
	 * @return \WP_Comment[]
	 */
	private static function comments( $user_id ) {
		return get_comments(
			array(
				'user_id' => $user_id,
				'type'    => Reviews::comment_types(),
				'status'  => 'any',
			)
		);
	}

	/**
	 * Takes a person out of a list of users kept in a meta.
	 *
	 * @param int    $user_id   User.
	 * @param string $post_type Groups, programmes or courses.
	 * @param string $key       Meta key.
	 * @return int How many lists changed.
	 */
	private static function leave( $user_id, $post_type, $key ) {
		$changed = 0;
		$posts   = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		foreach ( $posts as $post_id ) {
			$list = array_map( 'absint', array_filter( (array) get_post_meta( $post_id, $key, true ) ) );
			if ( in_array( (int) $user_id, $list, true ) ) {
				update_post_meta( $post_id, $key, array_values( array_diff( $list, array( (int) $user_id ) ) ) );
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * Tools > Export personal data.
	 *
	 * @param array $exporters Exporters.
	 * @return array
	 */
	public static function exporters( $exporters ) {
		$exporters['ta3lim-learning'] = array(
			'exporter_friendly_name' => __( 'Courses, quizzes and assignments (Ta3lim)', 'ta3lim' ),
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
		$erasers['ta3lim-learning'] = array(
			'eraser_friendly_name' => __( 'Courses, quizzes and assignments (Ta3lim)', 'ta3lim' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Erases the learning data of one person.
	 *
	 * @param string $email E-mail.
	 * @return array
	 */
	public static function erase( $email ) {
		$user = get_user_by( 'email', $email );
		return array(
			'items_removed'  => $user ? self::forget( $user->ID ) : false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * One entry of the export. Empty values are left out.
	 *
	 * @param string $id     Unique ID.
	 * @param array  $values Label => value.
	 * @return array
	 */
	private static function entry( $id, $values ) {
		$data = array();
		foreach ( $values as $name => $value ) {
			if ( '' !== (string) $value ) {
				$data[] = array(
					'name'  => $name,
					'value' => $value,
				);
			}
		}
		return array(
			'group_id'    => 'ta3lim-learning',
			'group_label' => __( 'Courses, quizzes and assignments', 'ta3lim' ),
			'item_id'     => 'ta3lim-' . $id,
			'data'        => $data,
		);
	}

	/**
	 * An answer of a quiz in words, whatever the type of question.
	 *
	 * @param array $question Question.
	 * @param mixed $answer   Answer kept.
	 * @return string
	 */
	private static function answer_text( $question, $answer ) {
		$words = array();
		foreach ( (array) $answer as $key => $value ) {
			if ( in_array( $question['type'], array( 'single', 'multiple', 'true_false' ), true ) ) {
				$words[] = isset( $question['answers'][ $value ]['text'] ) ? $question['answers'][ $value ]['text'] : '';
			} elseif ( 'ordering' === $question['type'] ) {
				$words[] = ( isset( $question['items'][ $key ] ) ? $question['items'][ $key ] : '' ) . ': ' . $value;
			} else {
				$words[] = (string) $value;
			}
		}
		return implode( ', ', array_filter( $words, 'strlen' ) );
	}

	/**
	 * Everything a person did in the courses.
	 *
	 * @param string $email E-mail.
	 * @return array
	 */
	public static function export( $email ) {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( $user ) {
			$rows = static function ( $table ) use ( $wpdb, $user ) {
				return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id", $user->ID ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			};
			foreach ( $rows( Enrollment::table() ) as $row ) {
				$data[] = self::entry(
					'enrollment-' . $row->id,
					array(
						__( 'Course', 'ta3lim' )       => get_the_title( $row->course_id ),
						__( 'Status', 'ta3lim' )       => $row->status,
						__( 'Enrolled on', 'ta3lim' )  => get_date_from_gmt( $row->enrolled_at ),
						__( 'Completed on', 'ta3lim' ) => $row->completed_at ? get_date_from_gmt( $row->completed_at ) : '',
					)
				);
			}
			foreach ( $rows( Progress::table() ) as $row ) {
				$data[] = self::entry(
					'progress-' . $row->id,
					array(
						__( 'Step', 'ta3lim' )         => get_the_title( $row->item_id ),
						__( 'Completed on', 'ta3lim' ) => get_date_from_gmt( $row->completed_at ),
					)
				);
			}
			foreach ( $rows( Quiz::table() ) as $row ) {
				$attempt = Quiz::get_attempt( $row->id );
				$visible = Quiz::results_visible( $attempt );
				$values  = array(
					__( 'Quiz', 'ta3lim' )  => get_the_title( $row->quiz_id ),
					__( 'Date', 'ta3lim' )  => get_date_from_gmt( $row->started_at ),
					// Results an instructor keeps back stay so here too.
					__( 'Score', 'ta3lim' ) => $visible && 'in_progress' !== $row->status ? (float) $row->score . ' / ' . (float) $row->max_score : '',
				);
				foreach ( $attempt->questions as $question ) {
					if ( isset( $attempt->answers[ $question['id'] ] ) ) {
						$values[ wp_strip_all_tags( $question['text'] ) ] = self::answer_text( $question, $attempt->answers[ $question['id'] ] );
					}
				}
				$data[] = self::entry( 'quiz-' . $row->id, $values );
			}
			foreach ( Assignments::query( array( 'user_id' => $user->ID, 'limit' => 100000 ) ) as $sub ) {
				$names = array();
				foreach ( $sub->files as $file ) {
					$names[] = basename( (string) get_attached_file( $file ) );
				}
				$data[] = self::entry(
					'assignment-' . $sub->id,
					array(
						__( 'Assignment', 'ta3lim' )              => get_the_title( $sub->assignment_id ),
						__( 'Date', 'ta3lim' )                    => get_date_from_gmt( $sub->submitted_at ),
						__( 'Text', 'ta3lim' )                    => $sub->content,
						__( 'Files', 'ta3lim' )                   => implode( ', ', array_filter( $names ) ),
						__( 'Score', 'ta3lim' )                   => 'graded' === $sub->status ? (string) (float) $sub->grade : '',
						__( 'Comment for the student', 'ta3lim' ) => $sub->feedback,
					)
				);
			}
			foreach ( $rows( Certificate::table() ) as $row ) {
				$data[] = self::entry(
					'certificate-' . $row->id,
					array(
						__( 'Certificate', 'ta3lim' ) => get_the_title( $row->course_id ) . ' (' . $row->code . ')',
						__( 'Date', 'ta3lim' )        => get_date_from_gmt( $row->issued_at ),
					)
				);
			}
			foreach ( $rows( Notifications::table() ) as $row ) {
				$data[] = self::entry(
					'notification-' . $row->id,
					array(
						__( 'Notifications', 'ta3lim' ) => $row->message,
						__( 'Date', 'ta3lim' )          => get_date_from_gmt( $row->created_at ),
					)
				);
			}
			if ( Avatar::own( $user->ID ) ) {
				$data[] = self::entry( 'photo', array( __( 'Photo', 'ta3lim' ) => Avatar::url( $user->ID ) ) );
			}
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}
}
