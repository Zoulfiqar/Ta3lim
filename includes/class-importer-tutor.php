<?php
/**
 * Import from Tutor LMS.
 *
 * Reads Tutor's data straight from the database (so it works even when
 * Tutor is deactivated) and copies it into Ta3lim. Tutor's data is never
 * changed. Every copied post keeps the ID of its source in
 * _ta3lim_tutor_id, so running the import again updates instead of
 * duplicating.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Tutor LMS importer.
 */
class Importer_Tutor {

	const SOURCE_META = '_ta3lim_tutor_id';

	/**
	 * Report of the current course.
	 *
	 * @var array
	 */
	private $report = array();

	/**
	 * Is there Tutor data on this site?
	 *
	 * @return bool
	 */
	public static function has_data() {
		global $wpdb;
		return (bool) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'courses' AND post_status <> 'trash' LIMIT 1" );
	}

	/**
	 * Tutor courses, with the Ta3lim course they were copied to.
	 *
	 * @return object[] ID, post_title, post_status, ta3lim_id.
	 */
	public static function courses() {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT ID, post_title, post_status FROM {$wpdb->posts} WHERE post_type = 'courses' AND post_status NOT IN ('trash','auto-draft') ORDER BY menu_order, post_date" );
		foreach ( $rows as $row ) {
			$row->ta3lim_id = self::find( 'ta3lim_course', (int) $row->ID );
		}
		return $rows;
	}

	/**
	 * Ta3lim post copied from a Tutor post.
	 *
	 * @param string $type      Ta3lim post type.
	 * @param int    $source_id Tutor post.
	 * @return int 0 if none.
	 */
	public static function find( $type, $source_id ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
				WHERE m.meta_value = %d AND p.post_type = %s AND p.post_status <> 'trash' LIMIT 1",
				self::SOURCE_META,
				$source_id,
				$type
			)
		);
	}

	/**
	 * Children of a Tutor post, in order.
	 *
	 * @param int      $parent Parent post.
	 * @param string[] $types  Post types.
	 * @return object[]
	 */
	private static function children( $parent, $types ) {
		global $wpdb;
		$in = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->posts} WHERE post_parent = %d AND post_type IN ($in) AND post_status NOT IN ('trash','auto-draft') ORDER BY menu_order, ID", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$parent
			)
		);
	}

	/**
	 * Does a table exist?
	 *
	 * @param string $table Full name.
	 * @return bool
	 */
	private static function table_exists( $table ) {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Imports one Tutor course with everything in it.
	 *
	 * @param int $source_id Tutor course.
	 * @return array|\WP_Error Report.
	 */
	public function import_course( $source_id ) {
		$source = get_post( $source_id );
		if ( ! $source || 'courses' !== $source->post_type ) {
			return new \WP_Error( 'ta3lim_not_found', __( 'This Tutor course does not exist.', 'ta3lim' ) );
		}
		$this->report = array(
			'source'      => $source_id,
			'title'       => $source->post_title,
			'course'      => 0,
			'lessons'     => 0,
			'quizzes'     => 0,
			'questions'   => 0,
			'students'    => 0,
			'completions' => 0,
			'attempts'    => 0,
			'notes'       => array(),
		);

		$course_id = $this->copy_post( $source, 'ta3lim_course', $source->post_status );
		if ( ! $course_id ) {
			return new \WP_Error( 'ta3lim_failed', __( 'The course could not be created.', 'ta3lim' ) );
		}
		$this->report['course'] = $course_id;
		$this->course_meta( $source_id, $course_id );

		// Lessons and quizzes go live with the course, like in Ta3lim.
		$item_status = in_array( $source->post_status, array( 'publish', 'private' ), true ) ? 'publish' : 'draft';
		$map         = array();
		$topics      = array();
		foreach ( self::children( $source_id, array( 'topics' ) ) as $topic ) {
			$items = array();
			foreach ( self::children( (int) $topic->ID, array( 'lesson', 'tutor_quiz', 'tutor_assignments', 'tutor_zoom_meeting', 'tutor-google-meet' ) ) as $child ) {
				$new = 0;
				if ( 'lesson' === $child->post_type ) {
					$new = $this->copy_lesson( $child, $course_id, $item_status );
					$items[] = array( 'type' => 'lesson', 'id' => $new );
				} elseif ( 'tutor_quiz' === $child->post_type ) {
					$new = $this->copy_quiz( $child, $course_id, $item_status );
					$items[] = array( 'type' => 'quiz', 'id' => $new );
				} elseif ( 'tutor_assignments' === $child->post_type ) {
					/* translators: %s: assignment title. */
					$this->report['notes'][] = sprintf( __( 'Assignment “%s” was not imported: Ta3lim has no assignments yet.', 'ta3lim' ), $child->post_title );
				} else {
					/* translators: %s: live lesson title. */
					$this->report['notes'][] = sprintf( __( 'Live lesson “%s” was not imported.', 'ta3lim' ), $child->post_title );
				}
				if ( $new ) {
					$map[ (int) $child->ID ] = $new;
				}
			}
			$items    = array_values( array_filter( $items, static function ( $i ) { return ! empty( $i['id'] ); } ) );
			$topics[] = array(
				'title'   => $topic->post_title,
				'summary' => wp_strip_all_tags( $topic->post_content ),
				'items'   => $items,
			);
		}
		update_post_meta( $course_id, '_ta3lim_curriculum', wp_slash( $topics ) );

		$this->students( $source_id, $course_id, $map );
		$this->instructors( $source_id, (int) $source->post_author );
		self::link_prerequisites();

		/**
		 * After a Tutor course was imported.
		 *
		 * @param array $report Counts and notes.
		 */
		do_action( 'ta3lim_tutor_course_imported', $this->report );
		return $this->report;
	}

	/**
	 * Creates or updates the copy of a post.
	 *
	 * @param \WP_Post $source Tutor post.
	 * @param string   $type   Ta3lim post type.
	 * @param string   $status Status.
	 * @return int
	 */
	private function copy_post( $source, $type, $status ) {
		$status   = in_array( $status, array( 'publish', 'draft', 'pending', 'private', 'future' ), true ) ? $status : 'draft';
		$existing = self::find( $type, (int) $source->ID );
		$data     = array(
			'post_type'      => $type,
			'post_status'    => $status,
			'post_title'     => $source->post_title,
			'post_content'   => $source->post_content,
			'post_excerpt'   => $source->post_excerpt,
			'post_author'    => $source->post_author,
			'post_date'      => $source->post_date,
			'post_date_gmt'  => $source->post_date_gmt,
			'post_name'      => $source->post_name,
			'menu_order'     => $source->menu_order,
			'comment_status' => 'closed',
		);
		if ( $existing ) {
			$data['ID'] = $existing;
		}
		// Content is copied as it is: it was already accepted by WordPress.
		kses_remove_filters();
		$id = $existing ? wp_update_post( wp_slash( $data ), true ) : wp_insert_post( wp_slash( $data ), true );
		kses_init();
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		update_post_meta( $id, self::SOURCE_META, (int) $source->ID );
		$thumb = (int) get_post_meta( $source->ID, '_thumbnail_id', true );
		if ( $thumb ) {
			update_post_meta( $id, '_thumbnail_id', $thumb );
		}
		return (int) $id;
	}

	/**
	 * Course details.
	 *
	 * @param int $source_id Tutor course.
	 * @param int $course_id Ta3lim course.
	 */
	private function course_meta( $source_id, $course_id ) {
		$level  = (string) get_post_meta( $source_id, '_tutor_course_level', true );
		$levels = array( 'beginner' => 'beginner', 'intermediate' => 'intermediate', 'expert' => 'expert' );
		update_post_meta( $course_id, '_ta3lim_level', isset( $levels[ $level ] ) ? $levels[ $level ] : 'all' );

		$duration = get_post_meta( $source_id, '_course_duration', true );
		$minutes  = is_array( $duration ) ? 60 * absint( isset( $duration['hours'] ) ? $duration['hours'] : 0 ) + absint( isset( $duration['minutes'] ) ? $duration['minutes'] : 0 ) : 0;
		update_post_meta( $course_id, '_ta3lim_duration', $minutes );

		$outcomes = trim( (string) get_post_meta( $source_id, '_tutor_course_benefits', true ) );
		$require  = trim( (string) get_post_meta( $source_id, '_tutor_course_requirements', true ) );
		update_post_meta( $course_id, '_ta3lim_outcomes', sanitize_textarea_field( $outcomes ) );
		update_post_meta( $course_id, '_ta3lim_requirements', sanitize_textarea_field( $require ) );

		$settings = get_post_meta( $source_id, '_tutor_course_settings', true );
		update_post_meta( $course_id, '_ta3lim_max_students', is_array( $settings ) && isset( $settings['maximum_students'] ) ? absint( $settings['maximum_students'] ) : 0 );
		update_post_meta( $course_id, '_ta3lim_video', self::video_url( get_post_meta( $source_id, '_video', true ) ) );
		if ( '' === get_post_meta( $course_id, '_ta3lim_access', true ) ) {
			update_post_meta( $course_id, '_ta3lim_access', 'open' );
		}
		if ( '' === get_post_meta( $course_id, '_ta3lim_certificate', true ) ) {
			update_post_meta( $course_id, '_ta3lim_certificate', '1' );
		}
		if ( 'paid' === get_post_meta( $source_id, '_tutor_course_price_type', true ) ) {
			$this->report['notes'][] = __( 'This course is paid in Tutor. Ta3lim does not sell courses yet: it is open to every logged-in user until you close its enrollment.', 'ta3lim' );
		}

		$taxonomies = array(
			'course-category' => 'ta3lim_course_cat',
			'course-tag'      => 'ta3lim_course_tag',
		);
		foreach ( $taxonomies as $from => $to ) {
			$names = self::term_names( $source_id, $from );
			if ( $names ) {
				wp_set_object_terms( $course_id, $names, $to );
			}
		}
	}

	/**
	 * Names of the terms of a post (works without the taxonomy being registered).
	 *
	 * @param int    $post_id  Post.
	 * @param string $taxonomy Taxonomy.
	 * @return string[]
	 */
	private static function term_names( $post_id, $taxonomy ) {
		global $wpdb;
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT t.name FROM {$wpdb->terms} t
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy = %s
				INNER JOIN {$wpdb->term_relationships} r ON r.term_taxonomy_id = tt.term_taxonomy_id
				WHERE r.object_id = %d",
				$taxonomy,
				$post_id
			)
		);
	}

	/**
	 * URL of a Tutor video setting.
	 *
	 * @param mixed $video Value of _video.
	 * @return string
	 */
	private static function video_url( $video ) {
		if ( ! is_array( $video ) || empty( $video['source'] ) ) {
			return '';
		}
		switch ( $video['source'] ) {
			case 'youtube':
				$url = isset( $video['source_youtube'] ) ? $video['source_youtube'] : '';
				break;
			case 'vimeo':
				$url = isset( $video['source_vimeo'] ) ? $video['source_vimeo'] : '';
				break;
			case 'external_url':
				$url = isset( $video['source_external_url'] ) ? $video['source_external_url'] : '';
				break;
			case 'html5':
				$url = ! empty( $video['source_video_id'] ) ? (string) wp_get_attachment_url( (int) $video['source_video_id'] ) : '';
				if ( '' === $url && ! empty( $video['source_html5'] ) ) {
					$url = $video['source_html5'];
				}
				break;
			default:
				$url = '';
		}
		$url = esc_url_raw( (string) $url );
		return 0 === strpos( $url, 'http' ) ? $url : '';
	}

	/**
	 * Embedded or shortcode videos stay in the lesson text.
	 *
	 * @param mixed $video Value of _video.
	 * @return string HTML to add before the content.
	 */
	private static function video_embed( $video ) {
		if ( ! is_array( $video ) || empty( $video['source'] ) ) {
			return '';
		}
		if ( 'embedded' === $video['source'] && ! empty( $video['source_embedded'] ) ) {
			return "<!-- wp:html -->\n" . $video['source_embedded'] . "\n<!-- /wp:html -->\n\n";
		}
		if ( 'shortcode' === $video['source'] && ! empty( $video['source_shortcode'] ) ) {
			return "<!-- wp:shortcode -->\n" . $video['source_shortcode'] . "\n<!-- /wp:shortcode -->\n\n";
		}
		return '';
	}

	/**
	 * Copies a lesson.
	 *
	 * @param \WP_Post $source    Tutor lesson.
	 * @param int      $course_id Ta3lim course.
	 * @param string   $status    Status.
	 * @return int
	 */
	private function copy_lesson( $source, $course_id, $status ) {
		$video = get_post_meta( $source->ID, '_video', true );
		$copy  = clone $source;
		$extra = self::video_embed( $video );
		$files = self::attachments_html( $source->ID );
		if ( $extra || $files ) {
			$copy->post_content = $extra . $source->post_content . $files;
		}
		$id = $this->copy_post( $copy, 'ta3lim_lesson', $status );
		if ( ! $id ) {
			/* translators: %s: lesson title. */
			$this->report['notes'][] = sprintf( __( 'Lesson “%s” could not be copied.', 'ta3lim' ), $source->post_title );
			return 0;
		}
		update_post_meta( $id, '_ta3lim_course_id', $course_id );
		update_post_meta( $id, '_ta3lim_video', self::video_url( $video ) );
		$runtime = is_array( $video ) && isset( $video['runtime'] ) && is_array( $video['runtime'] ) ? $video['runtime'] : array();
		$seconds = 3600 * absint( isset( $runtime['hours'] ) ? $runtime['hours'] : 0 ) + 60 * absint( isset( $runtime['minutes'] ) ? $runtime['minutes'] : 0 ) + absint( isset( $runtime['seconds'] ) ? $runtime['seconds'] : 0 );
		update_post_meta( $id, '_ta3lim_duration', (int) ceil( $seconds / 60 ) );
		$preview = get_post_meta( $source->ID, '_is_preview', true );
		update_post_meta( $id, '_ta3lim_preview', $preview && 'no' !== $preview ? '1' : '' );
		++$this->report['lessons'];
		return $id;
	}

	/**
	 * Lesson attachments as a list of links.
	 *
	 * @param int $lesson_id Tutor lesson.
	 * @return string
	 */
	private static function attachments_html( $lesson_id ) {
		$ids = get_post_meta( $lesson_id, '_tutor_attachments', true );
		if ( ! is_array( $ids ) || ! $ids ) {
			return '';
		}
		$links = '';
		foreach ( $ids as $attachment ) {
			$url = wp_get_attachment_url( (int) $attachment );
			if ( $url ) {
				$links .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( (int) $attachment ) ) . '</a></li>';
			}
		}
		if ( '' === $links ) {
			return '';
		}
		return "\n\n<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . esc_html__( 'Files', 'ta3lim' ) . "</h3>\n<!-- /wp:heading -->\n\n<!-- wp:list -->\n<ul class=\"ta3lim-files\">" . $links . "</ul>\n<!-- /wp:list -->";
	}

	/**
	 * Copies a quiz and its questions.
	 *
	 * @param \WP_Post $source    Tutor quiz.
	 * @param int      $course_id Ta3lim course.
	 * @param string   $status    Status.
	 * @return int
	 */
	private function copy_quiz( $source, $course_id, $status ) {
		$id = $this->copy_post( $source, 'ta3lim_quiz', $status );
		if ( ! $id ) {
			/* translators: %s: quiz title. */
			$this->report['notes'][] = sprintf( __( 'Quiz “%s” could not be copied.', 'ta3lim' ), $source->post_title );
			return 0;
		}
		update_post_meta( $id, '_ta3lim_course_id', $course_id );

		$options = get_post_meta( $source->ID, 'tutor_quiz_option', true );
		$options = is_array( $options ) ? $options : array();
		update_post_meta( $id, '_ta3lim_pass_mark', isset( $options['passing_grade'] ) ? min( 100, absint( $options['passing_grade'] ) ) : 80 );
		update_post_meta( $id, '_ta3lim_time_limit', self::minutes( isset( $options['time_limit'] ) ? $options['time_limit'] : null ) );
		$limited = ! isset( $options['limit_attempts_allowed'] ) || '0' !== (string) $options['limit_attempts_allowed'];
		update_post_meta( $id, '_ta3lim_max_attempts', $limited && isset( $options['attempts_allowed'] ) ? absint( $options['attempts_allowed'] ) : 0 );
		update_post_meta( $id, '_ta3lim_randomize', isset( $options['questions_order'] ) && 'rand' === $options['questions_order'] ? '1' : '' );
		update_post_meta( $id, '_ta3lim_show_answers', isset( $options['enable_answer_reveal'] ) && ! $options['enable_answer_reveal'] ? '0' : '1' );

		$questions = Quiz::sanitize_questions( $this->questions( (int) $source->ID, $source->post_title ) );
		update_post_meta( $id, '_ta3lim_questions', wp_slash( $questions ) );
		$this->report['questions'] += count( $questions );
		++$this->report['quizzes'];
		return $id;
	}

	/**
	 * Tutor time limit in minutes (rounded up, at least 1 when set).
	 *
	 * @param mixed $limit time_limit option.
	 * @return int
	 */
	private static function minutes( $limit ) {
		if ( ! is_array( $limit ) || empty( $limit['time_value'] ) ) {
			return 0;
		}
		$value = (float) $limit['time_value'];
		$per   = array( 'seconds' => 1 / 60, 'minutes' => 1, 'hours' => 60, 'days' => 1440, 'weeks' => 10080 );
		$type  = isset( $limit['time_type'] ) && isset( $per[ $limit['time_type'] ] ) ? $limit['time_type'] : 'minutes';
		return max( 1, (int) ceil( $value * $per[ $type ] ) );
	}

	/**
	 * Questions of a Tutor quiz in Ta3lim's format.
	 *
	 * @param int    $quiz_id Tutor quiz.
	 * @param string $title   Quiz title, for the notes.
	 * @return array[]
	 */
	private function questions( $quiz_id, $title ) {
		global $wpdb;
		$table   = $wpdb->prefix . 'tutor_quiz_questions';
		$answers = $wpdb->prefix . 'tutor_quiz_question_answers';
		if ( ! self::table_exists( $table ) ) {
			return array();
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE quiz_id = %d ORDER BY question_order, question_id", $quiz_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		$kept = array();
		foreach ( $rows as $row ) {
			$choices = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$answers} WHERE belongs_question_id = %d ORDER BY answer_order, answer_id", $row->question_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$text    = trim( $row->question_title );
			if ( trim( wp_strip_all_tags( (string) $row->question_description ) ) ) {
				$text .= "\n" . $row->question_description;
			}
			$q = array(
				'id'          => 't' . $row->question_id,
				'type'        => 'open',
				'text'        => $text,
				'points'      => (float) $row->question_mark > 0 ? (float) $row->question_mark : 1,
				'explanation' => wp_strip_all_tags( (string) $row->answer_explanation ),
				'answers'     => array(),
				'accepted'    => array(),
			);
			$settings = maybe_unserialize( $row->question_settings );
			switch ( $row->question_type ) {
				case 'single_choice':
				case 'multiple_choice':
					$several = 'multiple_choice' === $row->question_type && is_array( $settings ) && ! empty( $settings['has_multiple_correct_answer'] );
					$right   = 0;
					foreach ( $choices as $choice ) {
						$right       += $choice->is_correct ? 1 : 0;
						$q['answers'][] = array( 'text' => wp_strip_all_tags( $choice->answer_title ), 'correct' => (bool) $choice->is_correct );
					}
					$q['type'] = $several || $right > 1 ? 'multiple' : 'single';
					break;
				case 'true_false':
					$true_right = true;
					foreach ( $choices as $choice ) {
						if ( $choice->is_correct ) {
							$true_right = 0 === strcasecmp( trim( $choice->answer_title ), 'true' ) || 1 === (int) $choice->answer_order;
						}
					}
					$q['type']    = 'true_false';
					$q['answers'] = array( array( 'correct' => $true_right ), array( 'correct' => ! $true_right ) );
					break;
				case 'fill_in_the_blank':
					$choice = $choices ? $choices[0] : null;
					if ( $choice ) {
						$gaps = substr_count( $choice->answer_title, '{dash}' );
						$q['text'] = str_replace( '{dash}', '______', $choice->answer_title );
						$words     = array_values( array_filter( array_map( 'trim', explode( '|', (string) $choice->answer_two_gap_match ) ), 'strlen' ) );
						if ( $gaps <= 1 && $words ) {
							$q['type']     = 'short';
							$q['accepted'] = $words;
						} else {
							$q['explanation'] = trim( $q['explanation'] . "\n" . implode( ' / ', $words ) );
							$kept['fill_in_the_blank'] = true;
						}
					}
					break;
				case 'short_answer':
				case 'open_ended':
					break;
				default:
					$kept[ $row->question_type ] = true;
			}
			$out[] = $q;
		}
		if ( $kept ) {
			$this->report['notes'][] = sprintf(
				/* translators: 1: quiz title, 2: list of question types. */
				__( 'Quiz “%1$s”: questions of type %2$s became open questions, graded by hand.', 'ta3lim' ),
				$title,
				implode( ', ', array_keys( $kept ) )
			);
		}
		return $out;
	}

	/**
	 * Enrollments, progress, quiz results and completions.
	 *
	 * @param int   $source_id Tutor course.
	 * @param int   $course_id Ta3lim course.
	 * @param int[] $map       Tutor item => Ta3lim item.
	 */
	private function students( $source_id, $course_id, $map ) {
		global $wpdb;
		$enrollments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_author, post_date_gmt, post_date FROM {$wpdb->posts} WHERE post_type = 'tutor_enrolled' AND post_parent = %d AND post_status = 'completed'",
				$source_id
			)
		);
		$table = Enrollment::table();
		$users = array();
		foreach ( $enrollments as $row ) {
			$user_id = (int) $row->post_author;
			if ( ! $user_id || ! get_userdata( $user_id ) ) {
				continue;
			}
			$users[ $user_id ] = true;
			$date = '0000-00-00 00:00:00' !== $row->post_date_gmt ? $row->post_date_gmt : get_gmt_from_date( $row->post_date );
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (user_id, course_id, status, enrolled_at) VALUES (%d, %d, 'active', %s)", $user_id, $course_id, $date ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$this->report['students'] = count( $users );

		// Lessons done: user meta _tutor_completed_lesson_id_<lesson> = local Unix time.
		$progress = Progress::table();
		foreach ( $map as $old => $new ) {
			if ( 'ta3lim_lesson' !== get_post_type( $new ) ) {
				continue;
			}
			$done = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", '_tutor_completed_lesson_id_' . $old ) );
			foreach ( $done as $row ) {
				if ( isset( $users[ (int) $row->user_id ] ) ) {
					$this->progress_row( $progress, (int) $row->user_id, $course_id, $new, self::gmt_from_local_time( $row->meta_value ) );
				}
			}
		}

		$this->attempts( $course_id, $map, $users, $progress );

		// Completed courses: a course_completed comment, its content is the certificate code.
		$done = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, comment_content, comment_date_gmt FROM {$wpdb->comments} WHERE comment_type = 'course_completed' AND comment_agent = 'TutorLMSPlugin' AND comment_post_ID = %d",
				$source_id
			)
		);
		$certificates = Certificate::table();
		foreach ( $done as $row ) {
			$user_id = (int) $row->user_id;
			if ( ! $user_id || ! get_userdata( $user_id ) ) {
				continue;
			}
			if ( ! isset( $users[ $user_id ] ) ) {
				$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (user_id, course_id, status, enrolled_at) VALUES (%d, %d, 'active', %s)", $user_id, $course_id, $row->comment_date_gmt ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$users[ $user_id ] = true;
				++$this->report['students'];
			}
			$wpdb->update( $table, array( 'status' => 'completed', 'completed_at' => $row->comment_date_gmt ), array( 'user_id' => $user_id, 'course_id' => $course_id ) );
			$code = substr( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $row->comment_content ), 0, 32 );
			if ( '' !== $code && ! Certificate::get_for( $user_id, $course_id ) && ! Certificate::get_by_code( $code ) ) {
				$wpdb->insert( $certificates, array( 'user_id' => $user_id, 'course_id' => $course_id, 'code' => $code, 'issued_at' => $row->comment_date_gmt ), array( '%d', '%d', '%s', '%s' ) );
			}
			++$this->report['completions'];
		}
	}

	/**
	 * Adds a progress row if it is missing.
	 *
	 * @param string $table     Progress table.
	 * @param int    $user_id   User.
	 * @param int    $course_id Course.
	 * @param int    $item_id   Item.
	 * @param string $date      GMT date.
	 */
	private function progress_row( $table, $user_id, $course_id, $item_id, $date ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (user_id, course_id, item_id, completed_at) VALUES (%d, %d, %d, %s)", $user_id, $course_id, $item_id, $date ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		wp_cache_delete( $user_id . ':' . $course_id, 'ta3lim_progress' );
	}

	/**
	 * Tutor stores times shifted to the site's time zone.
	 *
	 * @param mixed $value Unix time, shifted.
	 * @return string GMT date.
	 */
	private static function gmt_from_local_time( $value ) {
		$time = absint( $value );
		if ( ! $time ) {
			return current_time( 'mysql', true );
		}
		return get_gmt_from_date( gmdate( 'Y-m-d H:i:s', $time ) );
	}

	/**
	 * Quiz attempts: the score is kept, the detail of the answers is not.
	 * A passed quiz counts as a done step.
	 *
	 * @param int    $course_id Ta3lim course.
	 * @param int[]  $map       Tutor item => Ta3lim item.
	 * @param bool[] $users     Enrolled users.
	 * @param string $progress  Progress table.
	 */
	private function attempts( $course_id, $map, $users, $progress ) {
		global $wpdb;
		$source = $wpdb->prefix . 'tutor_quiz_attempts';
		if ( ! self::table_exists( $source ) ) {
			return;
		}
		$target = Quiz::table();
		foreach ( $map as $old => $new ) {
			if ( 'ta3lim_quiz' !== get_post_type( $new ) ) {
				continue;
			}
			$questions = wp_json_encode( Quiz::questions( $new ) );
			$rows      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$source} WHERE quiz_id = %d ORDER BY attempt_id", $old ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $rows as $row ) {
				$user_id = (int) $row->user_id;
				if ( ! isset( $users[ $user_id ] ) || 'attempt_started' === $row->attempt_status ) {
					continue;
				}
				$pass   = (int) get_post_meta( $new, '_ta3lim_pass_mark', true );
				$max    = (float) $row->total_marks;
				$score  = (float) $row->earned_marks;
				$result = isset( $row->result ) ? (string) $row->result : '';
				if ( 'review_required' === $row->attempt_status || 'pending' === $result ) {
					$status = 'pending';
				} elseif ( 'pass' === $result || ( '' === $result && $max > 0 && $score * 100 / $max >= $pass ) ) {
					$status = 'passed';
				} else {
					$status = 'failed';
				}
				$started  = self::gmt_or_now( $row->attempt_started_at );
				$finished = self::gmt_or_now( $row->attempt_ended_at ? $row->attempt_ended_at : $row->attempt_started_at );
				$exists   = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$target} WHERE user_id = %d AND quiz_id = %d AND started_at = %s", $user_id, $new, $started ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( ! $exists ) {
					$wpdb->insert(
						$target,
						array(
							'user_id'     => $user_id,
							'quiz_id'     => $new,
							'course_id'   => $course_id,
							'status'      => $status,
							'questions'   => $questions,
							'answers'     => '{}',
							'results'     => '{}',
							'score'       => $score,
							'max_score'   => $max,
							'started_at'  => $started,
							'finished_at' => $finished,
						),
						array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%f', '%f', '%s', '%s' )
					);
					++$this->report['attempts'];
				}
				if ( 'passed' === $status ) {
					$this->progress_row( $progress, $user_id, $course_id, $new, $finished );
				}
			}
		}
	}

	/**
	 * Tutor attempt dates are in the site's time zone.
	 *
	 * @param string|null $date Local date.
	 * @return string GMT date.
	 */
	private static function gmt_or_now( $date ) {
		return $date && '0000-00-00 00:00:00' !== $date ? get_gmt_from_date( $date ) : current_time( 'mysql', true );
	}

	/**
	 * Gives the instructor role to the approved Tutor instructors of a course.
	 *
	 * @param int $source_id Tutor course.
	 * @param int $author    Course author.
	 */
	private function instructors( $source_id, $author ) {
		global $wpdb;
		$ids   = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = '_tutor_instructor_course_id' AND meta_value = %d", $source_id ) ) );
		$ids[] = $author;
		$extra = 0;
		foreach ( array_unique( array_filter( $ids ) ) as $user_id ) {
			if ( user_can( $user_id, 'manage_ta3lim' ) || Roles::is_instructor( $user_id ) ) {
				continue;
			}
			if ( 'approved' === get_user_meta( $user_id, '_tutor_instructor_status', true ) || $user_id === $author ) {
				Roles::make_instructor( $user_id );
			}
			if ( $user_id !== $author ) {
				++$extra;
			}
		}
		if ( $extra ) {
			$this->report['notes'][] = __( 'This course has co-instructors in Tutor. In Ta3lim only its author manages it.', 'ta3lim' );
		}
	}

	/**
	 * Links prerequisites (Tutor Pro) between imported courses.
	 */
	public static function link_prerequisites() {
		foreach ( self::courses() as $course ) {
			if ( ! $course->ta3lim_id ) {
				continue;
			}
			$old = get_post_meta( $course->ID, '_tutor_course_prerequisites_ids', true );
			if ( ! is_array( $old ) || ! $old ) {
				continue;
			}
			$new = array();
			foreach ( $old as $id ) {
				$found = self::find( 'ta3lim_course', (int) $id );
				if ( $found ) {
					$new[] = $found;
				}
			}
			update_post_meta( $course->ta3lim_id, '_ta3lim_prerequisites', $new );
		}
	}
}
