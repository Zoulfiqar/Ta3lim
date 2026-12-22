<?php
/**
 * Quiz editing: settings and question editor.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Quiz;

defined( 'ABSPATH' ) || exit;

/**
 * Meta boxes of quizzes.
 */
class Quiz_Editor {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_ta3lim_quiz', array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'wp_editor_settings', array( __CLASS__, 'short_text' ), 10, 2 );
		add_filter( 'wp_editor_expand', array( __CLASS__, 'no_expand' ), 10, 2 );
	}

	/**
	 * A short box for the introduction of the quiz: the questions come right after it.
	 *
	 * @param array  $settings  Editor settings.
	 * @param string $editor_id Editor.
	 * @return array
	 */
	public static function short_text( $settings, $editor_id ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( 'content' === $editor_id && $screen && 'ta3lim_quiz' === $screen->post_type ) {
			$settings['editor_height'] = 120;
		}
		return $settings;
	}

	/**
	 * WordPress stretches the main text box of a screen: not the one of a quiz.
	 *
	 * @param bool   $expand    Default.
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function no_expand( $expand, $post_type ) {
		return 'ta3lim_quiz' === $post_type ? false : $expand;
	}

	/**
	 * Registers the boxes.
	 */
	public static function boxes() {
		add_meta_box( 'ta3lim-questions', __( 'Questions', 'ta3lim' ), array( __CLASS__, 'questions_box' ), 'ta3lim_quiz', 'normal', 'high' );
		add_meta_box( 'ta3lim-quiz-settings', __( 'Quiz settings', 'ta3lim' ), array( __CLASS__, 'settings_box' ), 'ta3lim_quiz', 'side', 'high' );
	}

	/**
	 * Question editor (filled by assets/js/quiz-editor.js).
	 *
	 * @param \WP_Post $post Quiz.
	 */
	public static function questions_box( $post ) {
		wp_nonce_field( 'ta3lim_quiz', 'ta3lim_quiz' );
		?>
		<div id="ta3lim-questions-editor"></div>
		<input type="hidden" name="ta3lim_questions" id="ta3lim-questions-data" value="<?php echo esc_attr( wp_json_encode( Quiz::questions( $post->ID ) ) ); ?>">
		<p><button type="button" class="button button-primary" id="ta3lim-add-question"><?php esc_html_e( 'Add a question', 'ta3lim' ); ?></button></p>
		<noscript><p><?php esc_html_e( 'The question editor needs JavaScript.', 'ta3lim' ); ?></p></noscript>
		<?php
	}

	/**
	 * Settings box.
	 *
	 * @param \WP_Post $post Quiz.
	 */
	public static function settings_box( $post ) {
		$s = Quiz::settings( $post->ID );
		?>
		<p>
			<label for="ta3lim_course_id"><strong><?php esc_html_e( 'Course', 'ta3lim' ); ?></strong></label>
			<?php Admin::course_select( 'ta3lim_course_id', ta3lim_item_course( $post->ID ) ); ?>
		</p>
		<p>
			<label for="ta3lim_pass_mark"><?php esc_html_e( 'Pass mark (%)', 'ta3lim' ); ?></label>
			<input type="number" min="0" max="100" class="small-text" name="ta3lim_pass_mark" id="ta3lim_pass_mark" value="<?php echo (int) $s['pass_mark']; ?>">
		</p>
		<p>
			<label for="ta3lim_time_limit"><?php esc_html_e( 'Time limit in minutes (0 = none, empty = the course default)', 'ta3lim' ); ?></label>
			<input type="number" min="0" max="1440" class="small-text" name="ta3lim_time_limit" id="ta3lim_time_limit" value="<?php echo esc_attr( (string) $s['own_limit'] ); ?>" placeholder="<?php echo (int) $s['time_limit']; ?>">
		</p>
		<p>
			<label for="ta3lim_results"><?php esc_html_e( 'Students see their score and the correction', 'ta3lim' ); ?></label><br>
			<select name="ta3lim_results" id="ta3lim_results">
				<option value=""><?php esc_html_e( 'As the course says', 'ta3lim' ); ?></option>
				<?php foreach ( Quiz::results_labels() as $ta3lim_key => $ta3lim_label ) : ?>
					<option value="<?php echo esc_attr( $ta3lim_key ); ?>" <?php selected( $s['own_results'], $ta3lim_key ); ?>><?php echo esc_html( $ta3lim_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="ta3lim_max_attempts"><?php esc_html_e( 'Attempts allowed (0 = unlimited)', 'ta3lim' ); ?></label>
			<input type="number" min="0" class="small-text" name="ta3lim_max_attempts" id="ta3lim_max_attempts" value="<?php echo (int) $s['max_attempts']; ?>">
		</p>
		<p>
			<label><input type="checkbox" name="ta3lim_one_by_one" value="1" <?php checked( $s['one_by_one'] ); ?>> <?php esc_html_e( 'One question per screen, the result shown at the end', 'ta3lim' ); ?></label><br>
			<label><input type="checkbox" name="ta3lim_randomize" value="1" <?php checked( $s['randomize'] ); ?>> <?php esc_html_e( 'Shuffle the questions', 'ta3lim' ); ?></label><br>
			<label><input type="checkbox" name="ta3lim_show_answers" value="1" <?php checked( $s['show_answers'] ); ?>> <?php esc_html_e( 'Show the right answers after the quiz', 'ta3lim' ); ?></label>
		</p>
		<?php
	}

	/**
	 * Saves the quiz.
	 *
	 * @param int      $post_id Quiz.
	 * @param \WP_Post $post    Quiz.
	 */
	public static function save( $post_id, $post ) {
		unset( $post );
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['ta3lim_quiz'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ta3lim_quiz'] ) ), 'ta3lim_quiz' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw       = isset( $_POST['ta3lim_questions'] ) ? json_decode( wp_unslash( $_POST['ta3lim_questions'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$questions = Quiz::sanitize_questions( $raw );
		update_post_meta( $post_id, '_ta3lim_questions', wp_slash( $questions ) );

		Course_Builder::save_course_link( $post_id );
		update_post_meta( $post_id, '_ta3lim_pass_mark', isset( $_POST['ta3lim_pass_mark'] ) ? min( 100, absint( $_POST['ta3lim_pass_mark'] ) ) : 70 );
		$limit = isset( $_POST['ta3lim_time_limit'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ta3lim_time_limit'] ) ) ) : '';
		update_post_meta( $post_id, '_ta3lim_time_limit', '' === $limit ? '' : (string) min( 1440, absint( $limit ) ) );
		$results = isset( $_POST['ta3lim_results'] ) ? sanitize_key( wp_unslash( $_POST['ta3lim_results'] ) ) : '';
		update_post_meta( $post_id, '_ta3lim_results', in_array( $results, Quiz::RESULTS, true ) ? $results : '' );
		update_post_meta( $post_id, '_ta3lim_max_attempts', isset( $_POST['ta3lim_max_attempts'] ) ? absint( $_POST['ta3lim_max_attempts'] ) : 0 );
		update_post_meta( $post_id, '_ta3lim_randomize', empty( $_POST['ta3lim_randomize'] ) ? '' : '1' );
		update_post_meta( $post_id, '_ta3lim_show_answers', empty( $_POST['ta3lim_show_answers'] ) ? '0' : '1' );
		update_post_meta( $post_id, '_ta3lim_one_by_one', empty( $_POST['ta3lim_one_by_one'] ) ? '0' : '1' );
	}
}
