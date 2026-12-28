<?php
/**
 * Course editing: curriculum builder, course details, lesson settings.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Meta boxes of courses and lessons.
 */
class Course_Builder {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_ta3lim_course', array( __CLASS__, 'save_course' ), 10, 2 );
		add_action( 'save_post_ta3lim_lesson', array( __CLASS__, 'save_lesson' ), 10, 2 );
		add_action( 'save_post_ta3lim_assignment', array( __CLASS__, 'save_assignment' ), 10, 2 );
		add_action( 'save_post', array( __CLASS__, 'save_step_extras' ), 10, 2 );
	}

	/**
	 * Registers the boxes.
	 */
	public static function boxes() {
		add_meta_box( 'ta3lim-curriculum', __( 'Lessons and quizzes of the course', 'ta3lim' ), array( __CLASS__, 'curriculum_box' ), 'ta3lim_course', 'normal', 'high' );
		add_meta_box( 'ta3lim-details', __( 'Course details', 'ta3lim' ), array( __CLASS__, 'details_box' ), 'ta3lim_course', 'normal', 'default' );
		add_meta_box( 'ta3lim-lesson', __( 'Lesson settings', 'ta3lim' ), array( __CLASS__, 'lesson_box' ), 'ta3lim_lesson', 'side', 'high' );
		add_meta_box( 'ta3lim-assignment', __( 'Assignment settings', 'ta3lim' ), array( __CLASS__, 'assignment_box' ), 'ta3lim_assignment', 'side', 'high' );
		add_meta_box( 'ta3lim-files', __( 'Files', 'ta3lim' ), array( __CLASS__, 'files_box' ), array( 'ta3lim_lesson', 'ta3lim_assignment' ), 'normal', 'default' );
		add_meta_box( 'ta3lim-drip', __( 'Opening', 'ta3lim' ), array( __CLASS__, 'drip_box' ), ta3lim_item_types(), 'side', 'default' );
	}

	/**
	 * Assignment settings.
	 *
	 * @param \WP_Post $post Assignment.
	 */
	public static function assignment_box( $post ) {
		wp_nonce_field( 'ta3lim_assignment', 'ta3lim_assignment' );
		$s = \Ta3lim\Assignments::settings( $post->ID );
		?>
		<p>
			<label for="ta3lim_course_id"><strong><?php esc_html_e( 'Course', 'ta3lim' ); ?></strong></label>
			<?php Admin::course_select( 'ta3lim_course_id', ta3lim_item_course( $post->ID ) ); ?>
		</p>
		<p>
			<label for="ta3lim_points"><strong><?php esc_html_e( 'Total points', 'ta3lim' ); ?></strong></label>
			<input type="number" min="1" step="0.5" class="small-text" name="ta3lim_points" id="ta3lim_points" value="<?php echo esc_attr( $s['points'] ); ?>">
		</p>
		<p>
			<label for="ta3lim_pass_points"><strong><?php esc_html_e( 'Points to pass', 'ta3lim' ); ?></strong></label>
			<input type="number" min="0" step="0.5" class="small-text" name="ta3lim_pass_points" id="ta3lim_pass_points" value="<?php echo esc_attr( $s['pass'] ); ?>">
		</p>
		<p>
			<label for="ta3lim_deadline_days"><strong><?php esc_html_e( 'Deadline (days after enrolling, 0 = none)', 'ta3lim' ); ?></strong></label>
			<input type="number" min="0" class="small-text" name="ta3lim_deadline_days" id="ta3lim_deadline_days" value="<?php echo esc_attr( $s['days'] ); ?>">
		</p>
		<p>
			<label for="ta3lim_max_files"><strong><?php esc_html_e( 'Files the student can attach (0 = text only)', 'ta3lim' ); ?></strong></label>
			<input type="number" min="0" max="10" class="small-text" name="ta3lim_max_files" id="ta3lim_max_files" value="<?php echo esc_attr( $s['files'] ); ?>">
		</p>
		<?php
	}

	/**
	 * Saves the assignment settings.
	 *
	 * @param int      $post_id Assignment.
	 * @param \WP_Post $post    Assignment.
	 */
	public static function save_assignment( $post_id, $post ) {
		unset( $post );
		if ( ! self::can_save( $post_id, 'ta3lim_assignment' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in can_save().
		self::save_course_link( $post_id );
		$points = isset( $_POST['ta3lim_points'] ) ? max( 1, min( 10000, (float) $_POST['ta3lim_points'] ) ) : 10;
		$pass   = isset( $_POST['ta3lim_pass_points'] ) ? max( 0, min( $points, (float) $_POST['ta3lim_pass_points'] ) ) : $points / 2;
		update_post_meta( $post_id, '_ta3lim_points', $points );
		update_post_meta( $post_id, '_ta3lim_pass_points', $pass );
		update_post_meta( $post_id, '_ta3lim_deadline_days', isset( $_POST['ta3lim_deadline_days'] ) ? min( 3650, absint( $_POST['ta3lim_deadline_days'] ) ) : 0 );
		update_post_meta( $post_id, '_ta3lim_max_files', isset( $_POST['ta3lim_max_files'] ) ? min( 10, absint( $_POST['ta3lim_max_files'] ) ) : 1 );
		// phpcs:enable
	}

	/**
	 * Files attached to a lesson or an assignment.
	 *
	 * @param \WP_Post $post Step.
	 */
	public static function files_box( $post ) {
		// The nonce is printed by drip_box(), shown on every step.
		$files = array_filter( array_map( 'absint', (array) get_post_meta( $post->ID, '_ta3lim_files', true ) ) );
		?>
		<div class="ta3lim-files-box">
			<ul class="ta3lim-files-box__list">
				<?php foreach ( $files as $file ) : ?>
					<?php
					if ( ! get_post( $file ) ) {
						continue;
					}
					?>
					<li data-id="<?php echo (int) $file; ?>">
						<span><?php echo esc_html( get_the_title( $file ) ); ?></span>
						<button type="button" class="button-link ta3lim-files-box__remove"><?php esc_html_e( 'Remove', 'ta3lim' ); ?></button>
					</li>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" name="ta3lim_files" class="ta3lim-files-box__ids" value="<?php echo esc_attr( implode( ',', $files ) ); ?>">
			<button type="button" class="button ta3lim-files-box__add"><?php esc_html_e( 'Add files', 'ta3lim' ); ?></button>
			<p class="description"><?php esc_html_e( 'Students download them below the content.', 'ta3lim' ); ?></p>
		</div>
		<?php
	}

	/**
	 * When the step opens (content drip).
	 *
	 * @param \WP_Post $post Step.
	 */
	public static function drip_box( $post ) {
		wp_nonce_field( 'ta3lim_step_extras', 'ta3lim_step_extras' );
		$course = ta3lim_item_course( $post->ID );
		$mode   = $course ? \Ta3lim\Drip::mode( $course ) : '';
		if ( 'days' === $mode ) :
			?>
			<p>
				<label for="ta3lim_drip_days"><?php esc_html_e( 'Opens this many days after enrolling', 'ta3lim' ); ?></label>
				<input type="number" min="0" class="small-text" name="ta3lim_drip_days" id="ta3lim_drip_days" value="<?php echo esc_attr( (int) get_post_meta( $post->ID, '_ta3lim_drip_days', true ) ); ?>">
			</p>
		<?php elseif ( 'date' === $mode ) : ?>
			<p>
				<label for="ta3lim_drip_date"><?php esc_html_e( 'Opens on', 'ta3lim' ); ?></label>
				<input type="date" name="ta3lim_drip_date" id="ta3lim_drip_date" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ta3lim_drip_date', true ) ); ?>">
			</p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'All steps are open. To open them little by little, choose a schedule in the course details.', 'ta3lim' ); ?></p>
			<?php
		endif;
	}

	/**
	 * Saves the files and the opening of a step.
	 *
	 * @param int      $post_id Step.
	 * @param \WP_Post $post    Step.
	 */
	public static function save_step_extras( $post_id, $post ) {
		if ( ! in_array( $post->post_type, ta3lim_item_types(), true ) || ! self::can_save( $post_id, 'ta3lim_step_extras' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in can_save().
		if ( isset( $_POST['ta3lim_files'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ta3lim_files'] ) ) ) ) );
			$ids = array_values(
				array_filter(
					array_unique( $ids ),
					static function ( $id ) {
						return 'attachment' === get_post_type( $id );
					}
				)
			);
			update_post_meta( $post_id, '_ta3lim_files', array_slice( $ids, 0, 50 ) );
		}
		if ( isset( $_POST['ta3lim_drip_days'] ) ) {
			update_post_meta( $post_id, '_ta3lim_drip_days', min( 3650, absint( $_POST['ta3lim_drip_days'] ) ) );
		}
		if ( isset( $_POST['ta3lim_drip_date'] ) ) {
			$date = sanitize_text_field( wp_unslash( $_POST['ta3lim_drip_date'] ) );
			update_post_meta( $post_id, '_ta3lim_drip_date', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '' );
		}
		// phpcs:enable
	}

	/**
	 * Can the current user save this post?
	 *
	 * @param int    $post_id Post.
	 * @param string $nonce   Nonce field and action.
	 * @return bool
	 */
	private static function can_save( $post_id, $nonce ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return false;
		}
		if ( ! isset( $_POST[ $nonce ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce ] ) ), $nonce ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Information about every item a course may show in the builder.
	 *
	 * @param int $course_id Course.
	 * @return array[] id => title, type, status, edit.
	 */
	private static function items_info( $course_id ) {
		$ids = ta3lim_course_items( $course_id, false );
		$linked = get_posts(
			array(
				'post_type'      => ta3lim_item_types(),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'meta_key'       => '_ta3lim_course_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $course_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$info = array();
		foreach ( array_unique( array_merge( $ids, array_map( 'intval', $linked ) ) ) as $id ) {
			$info[ $id ] = array(
				'title'  => get_the_title( $id ),
				'type'   => ta3lim_item_kind( $id ),
				'status' => get_post_status( $id ),
				'edit'   => (string) get_edit_post_link( $id, 'raw' ),
			);
		}
		return $info;
	}

	/**
	 * Curriculum builder (filled by assets/js/builder.js).
	 *
	 * @param \WP_Post $post Course.
	 */
	public static function curriculum_box( $post ) {
		wp_nonce_field( 'ta3lim_course', 'ta3lim_course' );
		$topics = ta3lim_curriculum( $post->ID );
		$clean  = array();
		foreach ( $topics as $topic ) {
			$items = array();
			foreach ( (array) ( isset( $topic['items'] ) ? $topic['items'] : array() ) as $item ) {
				$status = empty( $item['id'] ) ? false : get_post_status( (int) $item['id'] );
				if ( $status && 'trash' !== $status ) {
					$items[] = array( 'id' => (int) $item['id'] );
				}
			}
			$clean[] = array(
				'title'   => isset( $topic['title'] ) ? $topic['title'] : '',
				'summary' => isset( $topic['summary'] ) ? $topic['summary'] : '',
				'items'   => $items,
			);
		}
		if ( ! $clean ) {
			$clean[] = array( 'title' => __( 'Introduction', 'ta3lim' ), 'summary' => '', 'items' => array() );
		}
		?>
		<div id="ta3lim-builder" data-course="<?php echo (int) $post->ID; ?>" data-items="<?php echo esc_attr( wp_json_encode( (object) self::items_info( $post->ID ) ) ); ?>"></div>
		<input type="hidden" name="ta3lim_curriculum" id="ta3lim-curriculum-data" value="<?php echo esc_attr( wp_json_encode( $clean ) ); ?>">
		<p>
			<button type="button" class="button" id="ta3lim-add-topic"><?php esc_html_e( 'Add a topic', 'ta3lim' ); ?></button>
		</p>
		<noscript><p><?php esc_html_e( 'The curriculum builder needs JavaScript.', 'ta3lim' ); ?></p></noscript>
		<?php
	}

	/**
	 * Course details.
	 *
	 * @param \WP_Post $post Course.
	 */
	public static function details_box( $post ) {
		$id      = $post->ID;
		$level   = get_post_meta( $id, '_ta3lim_level', true );
		$prereq  = array_map( 'intval', (array) get_post_meta( $id, '_ta3lim_prerequisites', true ) );
		$courses = get_posts(
			array(
				'post_type'      => 'ta3lim_course',
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'exclude'        => array( $id ),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		?>
		<details class="ta3lim-group">
			<summary><strong><?php esc_html_e( 'Presentation', 'ta3lim' ); ?></strong> <span class="description"><?php esc_html_e( 'Level, duration, video, what students will learn', 'ta3lim' ); ?></span></summary>
			<div class="ta3lim-fields">
			<p>
				<label for="ta3lim_level"><?php esc_html_e( 'Level', 'ta3lim' ); ?></label>
				<select name="ta3lim_level" id="ta3lim_level">
					<?php foreach ( ta3lim_levels() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $level, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="ta3lim_duration"><?php esc_html_e( 'Total duration (minutes)', 'ta3lim' ); ?></label>
				<input type="number" min="0" step="1" name="ta3lim_duration" id="ta3lim_duration" value="<?php echo esc_attr( get_post_meta( $id, '_ta3lim_duration', true ) ); ?>">
			</p>
			<p class="ta3lim-fields__wide">
				<label for="ta3lim_video"><?php esc_html_e( 'Intro video (YouTube, Vimeo or file URL)', 'ta3lim' ); ?></label>
				<input type="url" class="widefat" name="ta3lim_video" id="ta3lim_video" value="<?php echo esc_attr( get_post_meta( $id, '_ta3lim_video', true ) ); ?>">
			</p>
			<p class="ta3lim-fields__wide">
				<label for="ta3lim_outcomes"><?php esc_html_e( 'What students will learn (one per line)', 'ta3lim' ); ?></label>
				<textarea class="widefat" rows="4" name="ta3lim_outcomes" id="ta3lim_outcomes"><?php echo esc_textarea( get_post_meta( $id, '_ta3lim_outcomes', true ) ); ?></textarea>
			</p>
			<p class="ta3lim-fields__wide">
				<label for="ta3lim_requirements"><?php esc_html_e( 'Requirements (one per line)', 'ta3lim' ); ?></label>
				<textarea class="widefat" rows="3" name="ta3lim_requirements" id="ta3lim_requirements"><?php echo esc_textarea( get_post_meta( $id, '_ta3lim_requirements', true ) ); ?></textarea>
			</p>
			</div>
		</details>
		<details class="ta3lim-group">
			<summary><strong><?php esc_html_e( 'Enrollment', 'ta3lim' ); ?></strong> <span class="description"><?php esc_html_e( 'Who can enroll, how many, after which courses', 'ta3lim' ); ?></span></summary>
			<div class="ta3lim-fields">
			<p>
				<label for="ta3lim_access"><?php esc_html_e( 'Enrollment', 'ta3lim' ); ?></label>
				<select name="ta3lim_access" id="ta3lim_access">
					<option value="open"><?php esc_html_e( 'Open: anyone with an account can enroll', 'ta3lim' ); ?></option>
					<option value="closed" <?php selected( get_post_meta( $id, '_ta3lim_access', true ), 'closed' ); ?>><?php esc_html_e( 'Closed: only you enroll students', 'ta3lim' ); ?></option>
				</select>
			</p>
			<p>
				<label for="ta3lim_max_students"><?php esc_html_e( 'Maximum students (0 = no limit)', 'ta3lim' ); ?></label>
				<input type="number" min="0" step="1" name="ta3lim_max_students" id="ta3lim_max_students" value="<?php echo esc_attr( (int) get_post_meta( $id, '_ta3lim_max_students', true ) ); ?>">
			</p>
			<?php if ( $courses ) : ?>
				<p class="ta3lim-fields__wide">
					<label for="ta3lim_prerequisites"><?php esc_html_e( 'Courses to complete first', 'ta3lim' ); ?></label>
					<select multiple size="4" class="widefat" name="ta3lim_prerequisites[]" id="ta3lim_prerequisites">
						<?php foreach ( $courses as $course ) : ?>
							<option value="<?php echo (int) $course->ID; ?>" <?php selected( in_array( (int) $course->ID, $prereq, true ) ); ?>><?php echo esc_html( get_the_title( $course ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php endif; ?>
			</div>
		</details>
		<details class="ta3lim-group">
			<summary><strong><?php esc_html_e( 'Progress of the course', 'ta3lim' ); ?></strong> <span class="description"><?php esc_html_e( 'In what order and when the steps open', 'ta3lim' ); ?></span></summary>
			<div class="ta3lim-fields">
			<p>
				<label for="ta3lim_drip"><?php esc_html_e( 'Steps open', 'ta3lim' ); ?></label>
				<select name="ta3lim_drip" id="ta3lim_drip">
					<option value=""><?php esc_html_e( 'All at once', 'ta3lim' ); ?></option>
					<option value="days" <?php selected( \Ta3lim\Drip::mode( $id ), 'days' ); ?>><?php esc_html_e( 'Some days after enrolling', 'ta3lim' ); ?></option>
					<option value="date" <?php selected( \Ta3lim\Drip::mode( $id ), 'date' ); ?>><?php esc_html_e( 'On fixed dates', 'ta3lim' ); ?></option>
				</select>
				<span class="description"><?php esc_html_e( 'Set the day of each step in its "Opening" box.', 'ta3lim' ); ?></span>
			</p>
			<p class="ta3lim-fields__wide">
				<label><input type="checkbox" name="ta3lim_sequential" value="1" <?php checked( (bool) get_post_meta( $id, '_ta3lim_sequential', true ) ); ?>> <?php esc_html_e( 'Students follow the steps in order (each step opens when the previous one is done)', 'ta3lim' ); ?></label><br>
				<label><input type="checkbox" name="ta3lim_quizzes_last" value="1" <?php checked( '1' === get_post_meta( $id, '_ta3lim_quizzes_last', true ) ); ?>> <?php esc_html_e( 'Quizzes open once every lesson is done', 'ta3lim' ); ?></label><br>
				<label><input type="checkbox" name="ta3lim_reel" value="1" <?php checked( '1' === get_post_meta( $id, '_ta3lim_reel', true ) ); ?>> <?php esc_html_e( 'Video lessons full screen, one after the other with a swipe (like short videos on a phone)', 'ta3lim' ); ?></label>
			</p>
			</div>
		</details>
		<details class="ta3lim-group">
			<summary><strong><?php esc_html_e( 'Quizzes', 'ta3lim' ); ?></strong> <span class="description"><?php esc_html_e( 'Time limit, scores and corrections', 'ta3lim' ); ?></span></summary>
			<div class="ta3lim-fields">
			<?php $ta3lim_quiz_defaults = \Ta3lim\Quiz::course_defaults( $id ); ?>
			<p>
				<label for="ta3lim_quiz_time_limit"><?php esc_html_e( 'Time limit of its quizzes, in minutes (0 = none)', 'ta3lim' ); ?></label>
				<input type="number" min="0" max="1440" class="small-text" name="ta3lim_quiz_time_limit" id="ta3lim_quiz_time_limit" value="<?php echo (int) $ta3lim_quiz_defaults['time_limit']; ?>">
				<span class="description"><?php esc_html_e( 'A quiz can set its own.', 'ta3lim' ); ?></span>
			</p>
			<p>
				<label for="ta3lim_quiz_results"><?php esc_html_e( 'Students see the score and the correction of its quizzes', 'ta3lim' ); ?></label>
				<select name="ta3lim_quiz_results" id="ta3lim_quiz_results">
					<?php foreach ( \Ta3lim\Quiz::results_labels() as $ta3lim_key => $ta3lim_label ) : ?>
						<option value="<?php echo esc_attr( $ta3lim_key ); ?>" <?php selected( $ta3lim_quiz_defaults['results'], $ta3lim_key ); ?>><?php echo esc_html( $ta3lim_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			</div>
		</details>
		<details class="ta3lim-group">
			<summary><strong><?php esc_html_e( 'Instructors and certificate', 'ta3lim' ); ?></strong> <span class="description"><?php esc_html_e( 'Who teaches with you, who signs', 'ta3lim' ); ?></span></summary>
			<div class="ta3lim-fields">
			<?php
			$author = (int) $post->post_author;
			if ( ! $author || $author === get_current_user_id() || current_user_can( 'edit_others_ta3lim_courses' ) ) :
				$others = get_users(
					array(
						'capability' => 'edit_ta3lim_courses',
						'exclude'    => array( $author ? $author : get_current_user_id() ),
						'orderby'    => 'display_name',
						'number'     => 300,
						'fields'     => array( 'ID', 'display_name' ),
					)
				);
				$chosen = array_map( 'absint', (array) get_post_meta( $id, '_ta3lim_instructors', true ) );
				if ( $others ) :
					?>
					<p class="ta3lim-fields__wide">
						<input type="hidden" name="ta3lim_instructors_sent" value="1">
						<label for="ta3lim_instructors"><?php esc_html_e( 'Co-instructors (they can edit the course and grade its students)', 'ta3lim' ); ?></label>
						<select multiple size="4" class="widefat" name="ta3lim_instructors[]" id="ta3lim_instructors">
							<?php foreach ( $others as $user ) : ?>
								<option value="<?php echo (int) $user->ID; ?>" <?php selected( in_array( (int) $user->ID, $chosen, true ) ); ?>><?php echo esc_html( $user->display_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<?php
				endif;
			endif;
			?>
			<p class="ta3lim-fields__wide">
				<label><input type="checkbox" name="ta3lim_certificate" value="1" <?php checked( '0' !== get_post_meta( $id, '_ta3lim_certificate', true ) ); ?>> <?php esc_html_e( 'Give a certificate when the course is completed', 'ta3lim' ); ?></label>
			</p>
			<p>
				<label for="ta3lim_cert_signer"><?php esc_html_e( 'Certificate signed by', 'ta3lim' ); ?></label>
				<input type="text" class="widefat" name="ta3lim_cert_signer" id="ta3lim_cert_signer" value="<?php echo esc_attr( get_post_meta( $id, '_ta3lim_cert_signer', true ) ); ?>" placeholder="<?php esc_attr_e( 'Empty: as set in Ta3lim > Settings > Certificate', 'ta3lim' ); ?>">
			</p>
			</div>
		</details>
		<?php
	}

	/**
	 * Saves the course.
	 *
	 * @param int      $post_id Course.
	 * @param \WP_Post $post    Course.
	 */
	public static function save_course( $post_id, $post ) {
		unset( $post );
		if ( ! self::can_save( $post_id, 'ta3lim_course' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in can_save().
		$raw    = isset( $_POST['ta3lim_curriculum'] ) ? json_decode( wp_unslash( $_POST['ta3lim_curriculum'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$topics = array();
		foreach ( is_array( $raw ) ? array_slice( $raw, 0, 100 ) : array() as $topic ) {
			if ( ! is_array( $topic ) ) {
				continue;
			}
			$items = array();
			foreach ( isset( $topic['items'] ) && is_array( $topic['items'] ) ? $topic['items'] : array() as $item ) {
				$id   = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
				$type = $id ? get_post_type( $id ) : '';
				if ( ! in_array( $type, ta3lim_item_types(), true ) || ! current_user_can( 'edit_post', $id ) ) {
					continue;
				}
				$items[] = array( 'type' => ta3lim_item_kind( $id ), 'id' => $id );
				update_post_meta( $id, '_ta3lim_course_id', $post_id );
			}
			$topics[] = array(
				'title'   => isset( $topic['title'] ) ? sanitize_text_field( $topic['title'] ) : '',
				'summary' => isset( $topic['summary'] ) ? sanitize_textarea_field( $topic['summary'] ) : '',
				'items'   => $items,
			);
		}
		update_post_meta( $post_id, '_ta3lim_curriculum', wp_slash( $topics ) );

		$level = isset( $_POST['ta3lim_level'] ) ? sanitize_key( $_POST['ta3lim_level'] ) : 'all';
		update_post_meta( $post_id, '_ta3lim_level', array_key_exists( $level, ta3lim_levels() ) ? $level : 'all' );
		update_post_meta( $post_id, '_ta3lim_duration', isset( $_POST['ta3lim_duration'] ) ? absint( $_POST['ta3lim_duration'] ) : 0 );
		update_post_meta( $post_id, '_ta3lim_access', isset( $_POST['ta3lim_access'] ) && 'closed' === $_POST['ta3lim_access'] ? 'closed' : 'open' );
		update_post_meta( $post_id, '_ta3lim_max_students', isset( $_POST['ta3lim_max_students'] ) ? absint( $_POST['ta3lim_max_students'] ) : 0 );
		update_post_meta( $post_id, '_ta3lim_video', isset( $_POST['ta3lim_video'] ) ? esc_url_raw( wp_unslash( $_POST['ta3lim_video'] ) ) : '' );
		update_post_meta( $post_id, '_ta3lim_outcomes', isset( $_POST['ta3lim_outcomes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ta3lim_outcomes'] ) ) : '' );
		update_post_meta( $post_id, '_ta3lim_requirements', isset( $_POST['ta3lim_requirements'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ta3lim_requirements'] ) ) : '' );
		$prereq = isset( $_POST['ta3lim_prerequisites'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_prerequisites'] ) ) : array();
		update_post_meta( $post_id, '_ta3lim_prerequisites', array_values( array_diff( array_filter( $prereq ), array( $post_id ) ) ) );
		update_post_meta( $post_id, '_ta3lim_sequential', empty( $_POST['ta3lim_sequential'] ) ? '' : '1' );
		update_post_meta( $post_id, '_ta3lim_quiz_time_limit', isset( $_POST['ta3lim_quiz_time_limit'] ) ? min( 1440, absint( $_POST['ta3lim_quiz_time_limit'] ) ) : 0 );
		$ta3lim_results = isset( $_POST['ta3lim_quiz_results'] ) ? sanitize_key( wp_unslash( $_POST['ta3lim_quiz_results'] ) ) : 'now';
		update_post_meta( $post_id, '_ta3lim_quiz_results', in_array( $ta3lim_results, \Ta3lim\Quiz::RESULTS, true ) ? $ta3lim_results : 'now' );
		update_post_meta( $post_id, '_ta3lim_quizzes_last', empty( $_POST['ta3lim_quizzes_last'] ) ? '0' : '1' );
		update_post_meta( $post_id, '_ta3lim_reel', empty( $_POST['ta3lim_reel'] ) ? '0' : '1' );
		update_post_meta( $post_id, '_ta3lim_certificate', empty( $_POST['ta3lim_certificate'] ) ? '0' : '1' );
		update_post_meta( $post_id, '_ta3lim_cert_signer', isset( $_POST['ta3lim_cert_signer'] ) ? sanitize_text_field( wp_unslash( $_POST['ta3lim_cert_signer'] ) ) : '' );
		$drip = isset( $_POST['ta3lim_drip'] ) ? sanitize_key( $_POST['ta3lim_drip'] ) : '';
		update_post_meta( $post_id, '_ta3lim_drip', in_array( $drip, array( 'days', 'date' ), true ) ? $drip : '' );
		// Only the author of the course (or an administrator) chooses the co-instructors.
		if ( isset( $_POST['ta3lim_instructors_sent'] ) && ( (int) get_post_field( 'post_author', $post_id ) === get_current_user_id() || current_user_can( 'edit_others_ta3lim_courses' ) ) ) {
			$author = (int) get_post_field( 'post_author', $post_id );
			$chosen = isset( $_POST['ta3lim_instructors'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_instructors'] ) ) : array();
			$chosen = array_values(
				array_filter(
					array_unique( $chosen ),
					static function ( $user ) use ( $author ) {
						return $user && $user !== $author && user_can( $user, 'edit_ta3lim_courses' );
					}
				)
			);
			update_post_meta( $post_id, '_ta3lim_instructors', array_slice( $chosen, 0, 20 ) );
		}
		// phpcs:enable

		// Lessons and quizzes of a live course go live with it (they are only reachable through it).
		if ( 'publish' === get_post_status( $post_id ) ) {
			foreach ( ta3lim_course_items( $post_id, false ) as $item_id ) {
				if ( 'draft' === get_post_status( $item_id ) ) {
					wp_update_post( array( 'ID' => $item_id, 'post_status' => 'publish' ) );
				}
			}
		}
	}

	/**
	 * Lesson settings.
	 *
	 * @param \WP_Post $post Lesson.
	 */
	public static function lesson_box( $post ) {
		wp_nonce_field( 'ta3lim_lesson', 'ta3lim_lesson' );
		$course = ta3lim_item_course( $post->ID );
		?>
		<p>
			<label for="ta3lim_course_id"><strong><?php esc_html_e( 'Course', 'ta3lim' ); ?></strong></label>
			<?php Admin::course_select( 'ta3lim_course_id', $course ); ?>
		</p>
		<?php if ( $course ) : ?>
			<p><a href="<?php echo esc_url( (string) get_edit_post_link( $course ) ); ?>"><?php esc_html_e( 'Open the course', 'ta3lim' ); ?></a></p>
		<?php endif; ?>
		<p>
			<label for="ta3lim_video"><strong><?php esc_html_e( 'Video URL', 'ta3lim' ); ?></strong></label>
			<input type="url" class="widefat" name="ta3lim_video" id="ta3lim_video" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ta3lim_video', true ) ); ?>" placeholder="https://www.youtube.com/watch?v=…">
			<label><input type="checkbox" name="ta3lim_vertical" value="1" <?php checked( '1' === get_post_meta( $post->ID, '_ta3lim_vertical', true ) ); ?>> <?php esc_html_e( 'Vertical video (9:16), filmed for a phone', 'ta3lim' ); ?></label>
		</p>
		<p>
			<label for="ta3lim_duration"><strong><?php esc_html_e( 'Duration (minutes)', 'ta3lim' ); ?></strong></label>
			<input type="number" min="0" class="small-text" name="ta3lim_duration" id="ta3lim_duration" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ta3lim_duration', true ) ); ?>">
		</p>
		<p>
			<label><input type="checkbox" name="ta3lim_preview" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_ta3lim_preview', true ) ); ?>> <?php esc_html_e( 'Free preview: visitors can watch it without enrolling', 'ta3lim' ); ?></label>
		</p>
		<?php $live = \Ta3lim\Live::get( $post->ID ); ?>
		<fieldset class="ta3lim-live-box">
			<legend><strong><?php esc_html_e( 'Live session', 'ta3lim' ); ?></strong></legend>
			<p>
				<label for="ta3lim_live_start"><?php esc_html_e( 'Date and time', 'ta3lim' ); ?></label>
				<input type="datetime-local" class="widefat" name="ta3lim_live_start" id="ta3lim_live_start" value="<?php echo esc_attr( $live ? wp_date( 'Y-m-d\TH:i', $live['start'] ) : '' ); ?>">
				<span class="description">
					<?php
					/* translators: %s: time zone of the site, like Europe/Paris */
					echo esc_html( sprintf( __( 'Time zone of the site: %s. Leave empty for an ordinary lesson.', 'ta3lim' ), wp_timezone_string() ) );
					?>
				</span>
			</p>
			<p>
				<label for="ta3lim_live_minutes"><?php esc_html_e( 'Length (minutes)', 'ta3lim' ); ?></label>
				<input type="number" min="5" max="1440" class="small-text" name="ta3lim_live_minutes" id="ta3lim_live_minutes" value="<?php echo esc_attr( $live ? $live['minutes'] : 60 ); ?>">
			</p>
			<p>
				<label for="ta3lim_live_url"><?php esc_html_e( 'Meeting link', 'ta3lim' ); ?></label>
				<input type="url" class="widefat" name="ta3lim_live_url" id="ta3lim_live_url" value="<?php echo esc_attr( $live ? $live['url'] : '' ); ?>" placeholder="https://meet.jit.si/…">
				<span class="description"><?php esc_html_e( 'Zoom, Google Meet, Jitsi, Teams… Only students of the course see it. After the session, put the recording in the video URL.', 'ta3lim' ); ?></span>
			</p>
		</fieldset>
		<?php
	}

	/**
	 * Saves the lesson settings.
	 *
	 * @param int      $post_id Lesson.
	 * @param \WP_Post $post    Lesson.
	 */
	public static function save_lesson( $post_id, $post ) {
		unset( $post );
		if ( ! self::can_save( $post_id, 'ta3lim_lesson' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in can_save().
		self::save_course_link( $post_id );
		update_post_meta( $post_id, '_ta3lim_video', isset( $_POST['ta3lim_video'] ) ? esc_url_raw( wp_unslash( $_POST['ta3lim_video'] ) ) : '' );
		update_post_meta( $post_id, '_ta3lim_duration', isset( $_POST['ta3lim_duration'] ) ? absint( $_POST['ta3lim_duration'] ) : 0 );
		update_post_meta( $post_id, '_ta3lim_preview', empty( $_POST['ta3lim_preview'] ) ? '' : '1' );
		update_post_meta( $post_id, '_ta3lim_vertical', empty( $_POST['ta3lim_vertical'] ) ? '0' : '1' );
		if ( isset( $_POST['ta3lim_live_start'] ) ) {
			\Ta3lim\Live::save(
				$post_id,
				sanitize_text_field( wp_unslash( $_POST['ta3lim_live_start'] ) ),
				isset( $_POST['ta3lim_live_minutes'] ) ? absint( $_POST['ta3lim_live_minutes'] ) : 60,
				isset( $_POST['ta3lim_live_url'] ) ? esc_url_raw( wp_unslash( $_POST['ta3lim_live_url'] ) ) : ''
			);
		}
		// phpcs:enable
	}

	/**
	 * Saves the course a lesson or quiz belongs to (only a course the user can edit).
	 *
	 * @param int $post_id Lesson or quiz.
	 */
	public static function save_course_link( $post_id ) {
		$course = isset( $_POST['ta3lim_course_id'] ) ? absint( $_POST['ta3lim_course_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $course && ( 'ta3lim_course' !== get_post_type( $course ) || ! current_user_can( 'edit_post', $course ) ) ) {
			return;
		}
		$old = ta3lim_item_course( $post_id );
		if ( $old && $old !== $course ) {
			self::remove_from_curriculum( $old, $post_id );
		}
		update_post_meta( $post_id, '_ta3lim_course_id', $course );
	}

	/**
	 * Takes an item out of a course's curriculum.
	 *
	 * @param int $course_id Course.
	 * @param int $item_id   Item.
	 */
	private static function remove_from_curriculum( $course_id, $item_id ) {
		$topics = ta3lim_curriculum( $course_id );
		foreach ( $topics as &$topic ) {
			$topic['items'] = array_values(
				array_filter(
					isset( $topic['items'] ) ? (array) $topic['items'] : array(),
					static function ( $item ) use ( $item_id ) {
						return (int) $item['id'] !== (int) $item_id;
					}
				)
			);
		}
		unset( $topic );
		update_post_meta( $course_id, '_ta3lim_curriculum', wp_slash( $topics ) );
	}
}
