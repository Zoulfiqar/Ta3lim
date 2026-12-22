<?php
/**
 * Quiz page: introduction, questions or result.
 *
 * Override: yourtheme/ta3lim/quiz.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Frontend::quiz().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_quiz     = $args['quiz'];
$ta3lim_settings = $args['settings'];
$ta3lim_attempt  = $args['attempt'];
$ta3lim_labels   = array(
	'passed'      => __( 'Passed', 'ta3lim' ),
	'failed'      => __( 'Not passed', 'ta3lim' ),
	'pending'     => __( 'Waiting for review', 'ta3lim' ),
	'in_progress' => __( 'In progress', 'ta3lim' ),
);

/**
 * Text of an answer (true/false follow the visitor's language).
 *
 * @param array $q Question.
 * @param int   $i Answer index.
 * @return string
 */
$ta3lim_answer_text = static function ( $q, $i ) {
	if ( 'true_false' === $q['type'] ) {
		return 0 === (int) $i ? __( 'True', 'ta3lim' ) : __( 'False', 'ta3lim' );
	}
	return isset( $q['answers'][ $i ]['text'] ) ? $q['answers'][ $i ]['text'] : '';
};

/**
 * An image of an answer or of a matching item (empty without one).
 *
 * @param int    $id  Attachment.
 * @param string $alt Text of the answer, used as alternative text.
 * @return string HTML.
 */
$ta3lim_image = static function ( $id, $alt ) {
	$attrs = array( 'class' => 'ta3lim-choice-image', 'loading' => 'lazy' );
	if ( '' !== $alt ) {
		// The text is right next to the image: an empty alternative avoids reading it twice.
		$attrs['alt'] = '';
	}
	return $id ? wp_get_attachment_image( (int) $id, 'medium', false, $attrs ) : '';
};

// While the questions are shown, nothing leads elsewhere: no steps, no link to the course.
$ta3lim_bare = 'form' === $args['view'] || ! $args['course_id'];
if ( ! $ta3lim_bare ) {
	echo ta3lim_template( 'learning-start', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
} else {
	echo '<div class="ta3lim"><div class="ta3lim-learning__main">';
}

if ( $args['access'] && ! $args['locked'] ) :

	if ( 'form' === $args['view'] ) :
		$ta3lim_deadline = Ta3lim\Quiz::deadline( $ta3lim_attempt );
		$ta3lim_total    = count( $ta3lim_attempt->questions );
		$ta3lim_hidden   = 'now' !== $ta3lim_settings['results'];
		// One question per screen: the script shows them one by one; without it, the whole form stays.
		$ta3lim_steps = $ta3lim_settings['one_by_one'] && $ta3lim_total > 1;
		?>
		<form class="ta3lim-quiz<?php echo $ta3lim_steps ? ' ta3lim-quiz--steps' : ''; ?>" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" data-deadline="<?php echo (int) $ta3lim_deadline; ?>" data-limit="<?php echo (int) Ta3lim\Quiz::duration( $ta3lim_attempt ); ?>" data-now="<?php echo (int) time(); ?>" data-attempt="<?php echo (int) $ta3lim_attempt->id; ?>" data-save="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-result="<?php echo esc_url( Ta3lim\Exam::result_url( $ta3lim_attempt, true ) ); ?>" <?php echo $ta3lim_steps ? 'data-ta3lim-steps autocomplete="off"' : ''; ?>>
			<?php echo ta3lim_form_fields( 'ta3lim_quiz_submit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="attempt_id" value="<?php echo (int) $ta3lim_attempt->id; ?>">
			<?php if ( $ta3lim_deadline ) : ?>
				<div class="ta3lim-timer" role="timer">
					<svg class="ta3lim-timer__clock" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="13" r="8" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 9v4l2.5 2M10 3h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
					<span class="ta3lim-timer__label"><?php esc_html_e( 'Time left', 'ta3lim' ); ?></span>
					<strong data-ta3lim-timer>--:--</strong>
					<span class="ta3lim-timer__bar" aria-hidden="true"><span data-ta3lim-timer-bar></span></span>
					<span class="screen-reader-text" data-ta3lim-timer-say aria-live="assertive"></span>
				</div>
			<?php endif; ?>

			<?php if ( $ta3lim_steps ) : ?>
				<div class="ta3lim-steps" data-ta3lim-progress hidden>
					<p class="ta3lim-steps__label" data-ta3lim-step-label aria-live="polite"></p>
					<div class="ta3lim-steps__bar" aria-hidden="true"><span data-ta3lim-step-bar></span></div>
				</div>
			<?php endif; ?>

			<?php foreach ( $ta3lim_attempt->questions as $ta3lim_n => $ta3lim_q ) : ?>
				<?php $ta3lim_name = 'answers[' . $ta3lim_q['id'] . ']'; ?>
				<fieldset class="ta3lim-question" data-ta3lim-question>
					<legend>
						<span class="ta3lim-question__number"><?php echo (int) $ta3lim_n + 1; ?></span>
						<span class="ta3lim-question__points">
							<?php
							/* translators: %s: points */
							echo esc_html( sprintf( _n( '%s point', '%s points', (float) $ta3lim_q['points'], 'ta3lim' ), number_format_i18n( $ta3lim_q['points'], floor( $ta3lim_q['points'] ) == $ta3lim_q['points'] ? 0 : 1 ) ) ); // phpcs:ignore Universal.Operators.StrictComparisons
							?>
						</span>
					</legend>
					<div class="ta3lim-question__text"><?php echo wp_kses_post( wpautop( $ta3lim_q['text'] ) ); ?></div>

					<?php if ( in_array( $ta3lim_q['type'], array( 'single', 'true_false', 'multiple' ), true ) ) : ?>
						<?php $ta3lim_multi = 'multiple' === $ta3lim_q['type']; ?>
						<?php if ( $ta3lim_multi ) : ?>
							<p class="ta3lim-muted"><?php esc_html_e( 'Several answers are possible.', 'ta3lim' ); ?></p>
						<?php endif; ?>
						<ul class="ta3lim-choices">
							<?php foreach ( array_keys( $ta3lim_q['answers'] ) as $ta3lim_i ) : ?>
								<li>
									<label>
										<input type="<?php echo $ta3lim_multi ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr( $ta3lim_name . ( $ta3lim_multi ? '[]' : '' ) ); ?>" value="<?php echo (int) $ta3lim_i; ?>">
										<?php echo $ta3lim_image( isset( $ta3lim_q['answers'][ $ta3lim_i ]['image'] ) ? $ta3lim_q['answers'][ $ta3lim_i ]['image'] : 0, $ta3lim_answer_text( $ta3lim_q, $ta3lim_i ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span><?php echo esc_html( $ta3lim_answer_text( $ta3lim_q, $ta3lim_i ) ); ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php elseif ( 'matching' === $ta3lim_q['type'] ) : ?>
						<?php $ta3lim_options = Ta3lim\Quiz::shuffled( $ta3lim_attempt->id, $ta3lim_q['id'] . 'r', count( $ta3lim_q['pairs'] ) ); ?>
						<p class="ta3lim-muted"><?php esc_html_e( 'Choose the match of each item.', 'ta3lim' ); ?></p>
						<ul class="ta3lim-match">
							<?php foreach ( Ta3lim\Quiz::shuffled( $ta3lim_attempt->id, $ta3lim_q['id'], count( $ta3lim_q['pairs'] ) ) as $ta3lim_i ) : ?>
								<?php
								$ta3lim_pair = $ta3lim_q['pairs'][ $ta3lim_i ];
								$ta3lim_fid  = 'ta3lim-' . $ta3lim_q['id'] . '-' . $ta3lim_i;
								?>
								<li>
									<label for="<?php echo esc_attr( $ta3lim_fid ); ?>" class="ta3lim-match__item">
										<?php echo $ta3lim_image( isset( $ta3lim_pair['image'] ) ? $ta3lim_pair['image'] : 0, $ta3lim_pair['left'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<span><?php echo esc_html( $ta3lim_pair['left'] ); ?></span>
									</label>
									<select id="<?php echo esc_attr( $ta3lim_fid ); ?>" name="<?php echo esc_attr( $ta3lim_name . '[' . $ta3lim_i . ']' ); ?>">
										<option value=""><?php esc_html_e( 'Choose…', 'ta3lim' ); ?></option>
										<?php foreach ( $ta3lim_options as $ta3lim_o ) : ?>
											<option value="<?php echo (int) $ta3lim_o; ?>"><?php echo esc_html( $ta3lim_q['pairs'][ $ta3lim_o ]['right'] ); ?></option>
										<?php endforeach; ?>
									</select>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php elseif ( 'ordering' === $ta3lim_q['type'] ) : ?>
						<?php $ta3lim_size = count( $ta3lim_q['items'] ); ?>
						<p class="ta3lim-muted"><?php esc_html_e( 'Give each item its place, from first to last.', 'ta3lim' ); ?></p>
						<ul class="ta3lim-match ta3lim-order">
							<?php foreach ( Ta3lim\Quiz::shuffled( $ta3lim_attempt->id, $ta3lim_q['id'], $ta3lim_size ) as $ta3lim_i ) : ?>
								<?php $ta3lim_fid = 'ta3lim-' . $ta3lim_q['id'] . '-' . $ta3lim_i; ?>
								<li>
									<select id="<?php echo esc_attr( $ta3lim_fid ); ?>" name="<?php echo esc_attr( $ta3lim_name . '[' . $ta3lim_i . ']' ); ?>">
										<option value=""><?php esc_html_e( 'Place', 'ta3lim' ); ?></option>
										<?php for ( $ta3lim_p = 1; $ta3lim_p <= $ta3lim_size; $ta3lim_p++ ) : ?>
											<option value="<?php echo (int) $ta3lim_p; ?>"><?php echo (int) $ta3lim_p; ?></option>
										<?php endfor; ?>
									</select>
									<label for="<?php echo esc_attr( $ta3lim_fid ); ?>" class="ta3lim-match__item"><span><?php echo esc_html( $ta3lim_q['items'][ $ta3lim_i ] ); ?></span></label>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php elseif ( 'short' === $ta3lim_q['type'] ) : ?>
						<input class="ta3lim-input" type="text" name="<?php echo esc_attr( $ta3lim_name ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'Your answer', 'ta3lim' ); ?>">
					<?php else : ?>
						<textarea class="ta3lim-input" name="<?php echo esc_attr( $ta3lim_name ); ?>" rows="5" aria-label="<?php esc_attr_e( 'Your answer', 'ta3lim' ); ?>"></textarea>
					<?php endif; ?>
				</fieldset>
			<?php endforeach; ?>

			<button type="submit" class="ta3lim-button" data-ta3lim-confirm data-ta3lim-plain><?php esc_html_e( 'Hand in my answers', 'ta3lim' ); ?></button>

			<?php if ( $ta3lim_steps ) : ?>
				<div class="ta3lim-steps__actions" data-ta3lim-next-box hidden>
					<button type="button" class="ta3lim-button ta3lim-button--wide" data-ta3lim-next disabled><?php esc_html_e( 'Confirm my answer', 'ta3lim' ); ?></button>
					<p class="ta3lim-steps__hint"><?php echo $ta3lim_hidden ? esc_html__( 'No correction here: your instructor sees your answers.', 'ta3lim' ) : esc_html__( 'No correction for now: you will see your result at the end.', 'ta3lim' ); ?></p>
				</div>
				<div class="ta3lim-done" data-ta3lim-done hidden tabindex="-1">
					<svg class="ta3lim-done__mark" viewBox="0 0 48 48" width="72" height="72" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="currentColor" opacity=".12"/><path d="M14 25l7 7 13-15" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
					<h2 class="ta3lim-done__title">
						<?php
						/* translators: %d: number of answers */
						echo esc_html( sprintf( _n( '%d answer saved', '%d answers saved', $ta3lim_total, 'ta3lim' ), $ta3lim_total ) );
						?>
					</h2>
					<p class="ta3lim-done__text"><?php echo $ta3lim_hidden ? esc_html__( 'Hand them in to finish the quiz.', 'ta3lim' ) : esc_html__( 'Your result is ready. It stays hidden until you open it.', 'ta3lim' ); ?></p>
					<ol class="ta3lim-done__dots" aria-hidden="true">
						<?php for ( $ta3lim_d = 1; $ta3lim_d <= $ta3lim_total; $ta3lim_d++ ) : ?>
							<li><?php echo (int) $ta3lim_d; ?></li>
						<?php endfor; ?>
					</ol>
					<button type="submit" class="ta3lim-button ta3lim-button--wide" data-ta3lim-reveal><?php echo $ta3lim_hidden ? esc_html__( 'Hand in my answers', 'ta3lim' ) : esc_html__( 'See my result', 'ta3lim' ); ?></button>
				</div>
			<?php endif; ?>
		</form>
		<dialog class="ta3lim-quit" data-ta3lim-quit-box aria-labelledby="ta3lim-quit-title">
			<h2 id="ta3lim-quit-title"><?php esc_html_e( 'Leave the quiz?', 'ta3lim' ); ?></h2>
			<p><?php esc_html_e( 'The answers you have given will be handed in. You will not be able to come back to them.', 'ta3lim' ); ?></p>
			<button type="button" class="ta3lim-button ta3lim-button--wide" data-ta3lim-stay><?php esc_html_e( 'Continue the quiz', 'ta3lim' ); ?></button>
			<button type="button" class="ta3lim-button ta3lim-button--ghost ta3lim-button--wide" data-ta3lim-go><?php esc_html_e( 'Leave and hand in', 'ta3lim' ); ?></button>
		</dialog>
		<div class="ta3lim-gate" data-ta3lim-gone hidden>
			<p><?php esc_html_e( 'You left the quiz: the answers you had given are handed in.', 'ta3lim' ); ?></p>
			<a class="ta3lim-button" href="<?php echo esc_url( Ta3lim\Exam::result_url( $ta3lim_attempt, true ) ); ?>"><?php esc_html_e( 'Continue', 'ta3lim' ); ?></a>
		</div>
		<?php

	elseif ( 'result' === $args['view'] && ! Ta3lim\Quiz::results_visible( $ta3lim_attempt ) ) :
		// The score, the status and the correction stay on the server.
		?>
		<div class="ta3lim-result ta3lim-result--handed">
			<p class="ta3lim-result__quiz"><?php echo esc_html( get_the_title( $ta3lim_quiz ) ); ?></p>
			<svg class="ta3lim-done__mark" viewBox="0 0 48 48" width="72" height="72" aria-hidden="true"><circle cx="24" cy="24" r="22" fill="currentColor" opacity=".12"/><path d="M14 25l7 7 13-15" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
			<h2 class="ta3lim-result__title"><?php esc_html_e( 'Answers handed in', 'ta3lim' ); ?></h2>
			<p>
				<?php
				echo 'review' === $ta3lim_settings['results']
					? esc_html__( 'Your instructor will publish the results. You will be told when they are ready.', 'ta3lim' )
					: esc_html__( 'The results of this quiz are not shown to students. Your instructor sees them.', 'ta3lim' );
				?>
			</p>
		</div>
		<div class="ta3lim-row ta3lim-result__actions">
			<?php if ( $args['course_id'] ) : ?>
				<a class="ta3lim-button ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $args['course_id'] ) ); ?>"><?php esc_html_e( 'Back to the course', 'ta3lim' ); ?></a>
			<?php endif; ?>
			<a class="ta3lim-button ta3lim-button--ghost ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $ta3lim_quiz ) ); ?>"><?php esc_html_e( 'Back to the quiz', 'ta3lim' ); ?></a>
		</div>
		<?php

	elseif ( 'result' === $args['view'] ) :
		$ta3lim_percent = $ta3lim_attempt->max_score > 0 ? round( $ta3lim_attempt->score * 100 / $ta3lim_attempt->max_score ) : 100;
		$ta3lim_right_n = 0;
		foreach ( $ta3lim_attempt->questions as $ta3lim_q ) {
			if ( ! empty( $ta3lim_attempt->results[ $ta3lim_q['id'] ]['correct'] ) ) {
				++$ta3lim_right_n;
			}
		}
		/* translators: 1: questions right, 2: number of questions */
		$ta3lim_score  = sprintf( __( '%1$d/%2$d', 'ta3lim' ), $ta3lim_right_n, count( $ta3lim_attempt->questions ) );
		$ta3lim_titles = array(
			'passed'  => __( 'Quiz passed', 'ta3lim' ),
			'failed'  => __( 'Not passed yet', 'ta3lim' ),
			'pending' => __( 'Waiting for review', 'ta3lim' ),
		);
		$ta3lim_next   = 'passed' === $ta3lim_attempt->status && $args['around'][1] ? $args['around'][1] : 0;
		?>
		<div class="ta3lim-result ta3lim-result--<?php echo esc_attr( $ta3lim_attempt->status ); ?>">
			<p class="ta3lim-result__quiz"><?php echo esc_html( get_the_title( $ta3lim_quiz ) ); ?></p>
			<div class="ta3lim-result__ring">
				<?php if ( $ta3lim_right_n || ! $ta3lim_attempt->questions ) : ?>
					<svg class="ta3lim-result__arc" viewBox="0 0 100 100" aria-hidden="true" focusable="false"><circle cx="50" cy="50" r="47" pathLength="100" style="--p: <?php echo esc_attr( $ta3lim_attempt->questions ? $ta3lim_right_n / count( $ta3lim_attempt->questions ) : 1 ); ?>"/></svg>
				<?php endif; ?>
				<?php
				/**
				 * Inside the ring of the result, above the score (a site's emblem when the quiz is passed, for example).
				 *
				 * @param object $attempt Attempt (status: passed, failed or pending).
				 * @param int    $quiz_id Quiz.
				 */
				do_action( 'ta3lim_quiz_result_ring', $ta3lim_attempt, (int) $ta3lim_quiz->ID );
				?>
				<p class="ta3lim-result__score" data-ta3lim-count="<?php echo (int) $ta3lim_right_n; ?>" style="--chars: <?php echo (int) strlen( $ta3lim_score ); ?>"><?php echo esc_html( $ta3lim_score ); ?></p>
				<p class="ta3lim-result__percent"><?php echo esc_html( ta3lim_percent( $ta3lim_percent ) ); ?></p>
			</div>
			<h2 class="ta3lim-result__title"><?php echo esc_html( isset( $ta3lim_titles[ $ta3lim_attempt->status ] ) ? $ta3lim_titles[ $ta3lim_attempt->status ] : '' ); ?></h2>
			<?php if ( 'pending' === $ta3lim_attempt->status ) : ?>
				<p><?php esc_html_e( 'Your instructor will grade the open answers soon. Come back later to see your final score.', 'ta3lim' ); ?></p>
			<?php elseif ( $ta3lim_next ) : ?>
				<p>
					<?php
					/* translators: %s: title of the next step */
					echo esc_html( sprintf( __( 'Well done. Next up: “%s”.', 'ta3lim' ), get_the_title( $ta3lim_next ) ) );
					?>
				</p>
			<?php elseif ( 'failed' === $ta3lim_attempt->status ) : ?>
				<p><?php $ta3lim_settings['show_answers'] ? esc_html_e( 'Go over the questions below, then try again.', 'ta3lim' ) : esc_html_e( 'Go over the lessons, then try again.', 'ta3lim' ); ?></p>
			<?php endif; ?>
		</div>

		<?php
		if ( $ta3lim_settings['show_answers'] && 'pending' !== $ta3lim_attempt->status ) :
			// The questions to go over come first; the others wait in a closed box.
			$ta3lim_wrong = array();
			$ta3lim_good  = array();
			foreach ( $ta3lim_attempt->questions as $ta3lim_q ) {
				if ( empty( $ta3lim_attempt->results[ $ta3lim_q['id'] ]['correct'] ) ) {
					$ta3lim_wrong[] = $ta3lim_q;
				} else {
					$ta3lim_good[] = $ta3lim_q;
				}
			}
			$ta3lim_groups = array( 'wrong' => $ta3lim_wrong, 'good' => $ta3lim_good );
			?>
			<?php if ( ! $ta3lim_wrong ) : ?>
				<p class="ta3lim-review__all"><?php esc_html_e( 'You got every question right.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $ta3lim_groups as $ta3lim_group => $ta3lim_list ) : ?>
				<?php
				if ( ! $ta3lim_list ) {
					continue;
				}
				if ( 'wrong' === $ta3lim_group ) {
					echo '<h2 class="ta3lim-review__title">' . esc_html( _n( 'The question to go over', 'The questions to go over', count( $ta3lim_list ), 'ta3lim' ) ) . '</h2>';
				} else {
					/* translators: %d: number of questions */
					echo '<details class="ta3lim-review__more"><summary>' . esc_html( sprintf( _n( '%d question right', '%d questions right', count( $ta3lim_list ), 'ta3lim' ), count( $ta3lim_list ) ) ) . '</summary>';
				}
				?>
			<ol class="ta3lim-review">
				<?php
				foreach ( $ta3lim_list as $ta3lim_q ) :
					$ta3lim_res   = isset( $ta3lim_attempt->results[ $ta3lim_q['id'] ] ) ? $ta3lim_attempt->results[ $ta3lim_q['id'] ] : array( 'correct' => false );
					$ta3lim_given = isset( $ta3lim_attempt->answers[ $ta3lim_q['id'] ] ) ? $ta3lim_attempt->answers[ $ta3lim_q['id'] ] : null;
					$ta3lim_shown = array();
					$ta3lim_right = array();
					if ( in_array( $ta3lim_q['type'], array( 'single', 'true_false', 'multiple' ), true ) ) {
						foreach ( (array) $ta3lim_given as $ta3lim_i ) {
							if ( null !== $ta3lim_i && '' !== $ta3lim_i ) {
								$ta3lim_shown[] = $ta3lim_answer_text( $ta3lim_q, (int) $ta3lim_i );
							}
						}
						foreach ( $ta3lim_q['answers'] as $ta3lim_i => $ta3lim_a ) {
							if ( ! empty( $ta3lim_a['correct'] ) ) {
								$ta3lim_right[] = $ta3lim_answer_text( $ta3lim_q, $ta3lim_i );
							}
						}
					} elseif ( 'matching' === $ta3lim_q['type'] ) {
						$ta3lim_shown = Ta3lim\Quiz::describe_answer( $ta3lim_q, $ta3lim_given );
						foreach ( $ta3lim_q['pairs'] as $ta3lim_i => $ta3lim_pair ) {
							$ta3lim_right[] = ( '' !== $ta3lim_pair['left'] ? $ta3lim_pair['left'] : '#' . ( $ta3lim_i + 1 ) ) . ' → ' . $ta3lim_pair['right'];
						}
					} elseif ( 'ordering' === $ta3lim_q['type'] ) {
						$ta3lim_shown = Ta3lim\Quiz::describe_answer( $ta3lim_q, $ta3lim_given );
						foreach ( $ta3lim_q['items'] as $ta3lim_i => $ta3lim_item ) {
							$ta3lim_right[] = ( $ta3lim_i + 1 ) . '. ' . $ta3lim_item;
						}
					} else {
						$ta3lim_shown = null !== $ta3lim_given && '' !== $ta3lim_given ? array( (string) $ta3lim_given ) : array();
						$ta3lim_right = 'short' === $ta3lim_q['type'] ? $ta3lim_q['accepted'] : array();
					}
					?>
					<li class="ta3lim-review__item <?php echo $ta3lim_res['correct'] ? 'is-right' : 'is-wrong'; ?>">
						<div class="ta3lim-question__text"><?php echo wp_kses_post( wpautop( $ta3lim_q['text'] ) ); ?></div>
						<p>
							<strong><?php esc_html_e( 'Your answer:', 'ta3lim' ); ?></strong>
							<?php echo $ta3lim_shown ? esc_html( implode( ', ', $ta3lim_shown ) ) : '<em>' . esc_html__( 'No answer', 'ta3lim' ) . '</em>'; ?>
						</p>
						<?php if ( ! $ta3lim_res['correct'] && $ta3lim_right ) : ?>
							<p><strong><?php esc_html_e( 'Correct answer:', 'ta3lim' ); ?></strong> <?php echo esc_html( implode( ', ', $ta3lim_right ) ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $ta3lim_q['explanation'] ) ) : ?>
							<p class="ta3lim-muted"><?php echo esc_html( $ta3lim_q['explanation'] ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
				<?php echo 'good' === $ta3lim_group ? '</details>' : ''; ?>
			<?php endforeach; ?>
		<?php endif; ?>

		<div class="ta3lim-row ta3lim-result__actions">
			<?php if ( $ta3lim_next ) : ?>
				<a class="ta3lim-button ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $ta3lim_next ) ); ?>"><?php esc_html_e( 'Next step', 'ta3lim' ); ?></a>
			<?php elseif ( 'passed' === $ta3lim_attempt->status && $args['course_id'] ) : ?>
				<a class="ta3lim-button ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $args['course_id'] ) ); ?>"><?php esc_html_e( 'Back to the course', 'ta3lim' ); ?></a>
			<?php endif; ?>
			<a class="ta3lim-button<?php echo 'passed' === $ta3lim_attempt->status ? ' ta3lim-button--ghost' : ''; ?> ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $ta3lim_quiz ) ); ?>"><?php echo 'failed' === $ta3lim_attempt->status && 0 !== $args['left'] ? esc_html__( 'Try again', 'ta3lim' ) : esc_html__( 'Back to the quiz', 'ta3lim' ); ?></a>
		</div>
		<?php

	else :
		?>
		<div class="ta3lim-quiz__intro"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the post content. ?></div>

		<ul class="ta3lim-facts">
			<li>
				<?php
				/* translators: %d: number of questions */
				echo esc_html( sprintf( _n( '%d question', '%d questions', $args['count'], 'ta3lim' ), $args['count'] ) );
				?>
			</li>
			<li>
				<?php
				echo $ta3lim_settings['time_limit']
					/* translators: %s: duration */
					? esc_html( sprintf( __( 'Time limit: %s', 'ta3lim' ), ta3lim_duration( $ta3lim_settings['time_limit'] + ( $args['user_id'] ? Ta3lim\Quiz::extra_time( $args['user_id'] ) : 0 ) ) ) )
					: esc_html__( 'No time limit', 'ta3lim' );
				?>
			</li>
			<?php if ( null !== $args['left'] ) : ?>
				<li>
					<?php
					/* translators: %d: attempts left */
					echo esc_html( sprintf( _n( '%d attempt left', '%d attempts left', $args['left'], 'ta3lim' ), $args['left'] ) );
					?>
				</li>
			<?php endif; ?>
		</ul>

		<?php if ( $ta3lim_settings['time_limit'] && $args['user_id'] && $args['count'] && 0 !== $args['left'] ) : ?>
			<?php $ta3lim_minutes = $ta3lim_settings['time_limit'] + Ta3lim\Quiz::extra_time( $args['user_id'] ); ?>
			<div class="ta3lim-notice ta3lim-timer-warning">
				<p><strong>
					<?php
					/* translators: %s: duration */
					echo esc_html( sprintf( __( 'You will have %s.', 'ta3lim' ), ta3lim_duration( $ta3lim_minutes ) ) );
					?>
				</strong></p>
				<p><?php esc_html_e( 'The time starts when you press the button. At the end, your answers are handed in by themselves.', 'ta3lim' ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( $args['user_id'] && $args['count'] && 0 !== $args['left'] ) : ?>
			<div class="ta3lim-notice ta3lim-timer-warning">
				<p><strong><?php esc_html_e( 'Once started, stay on the quiz until the end.', 'ta3lim' ); ?></strong></p>
				<p><?php esc_html_e( 'If you open another page, another tab or another app, or if you lock your phone, the quiz ends: the answers already given are handed in and you cannot come back to them.', 'ta3lim' ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( 'now' !== $ta3lim_settings['results'] ) : ?>
			<p class="ta3lim-muted">
				<?php
				echo 'review' === $ta3lim_settings['results']
					? esc_html__( 'Your instructor publishes the results after the quiz.', 'ta3lim' )
					: esc_html__( 'The results of this quiz are not shown to students.', 'ta3lim' );
				?>
			</p>
		<?php endif; ?>

		<?php if ( ! $args['user_id'] ) : ?>
			<a class="ta3lim-button" href="<?php echo esc_url( wp_login_url( get_permalink( $ta3lim_quiz ) ) ); ?>"><?php esc_html_e( 'Log in to take the quiz', 'ta3lim' ); ?></a>
		<?php elseif ( ! $args['count'] ) : ?>
			<p class="ta3lim-muted"><?php esc_html_e( 'This quiz has no questions yet.', 'ta3lim' ); ?></p>
		<?php elseif ( 0 === $args['left'] ) : ?>
			<p class="ta3lim-notice ta3lim-notice--error"><?php esc_html_e( 'You have no attempts left for this quiz.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" data-ta3lim-once>
				<?php echo ta3lim_form_fields( 'ta3lim_quiz_start' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="quiz_id" value="<?php echo (int) $ta3lim_quiz->ID; ?>">
				<button type="submit" class="ta3lim-button ta3lim-button--wide"><?php echo $args['attempts'] ? esc_html__( 'Try again', 'ta3lim' ) : esc_html__( 'Start the quiz', 'ta3lim' ); ?></button>
			</form>
		<?php endif; ?>

		<?php if ( $args['attempts'] ) : ?>
			<h2><?php esc_html_e( 'Your attempts', 'ta3lim' ); ?></h2>
			<table class="ta3lim-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Score', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Result', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $args['attempts'] as $ta3lim_row ) : ?>
						<?php
						if ( 'in_progress' === $ta3lim_row->status ) {
							continue;
						}
						?>
						<?php $ta3lim_seen = Ta3lim\Quiz::results_visible( $ta3lim_row ); ?>
						<tr>
							<td><a href="<?php echo esc_url( add_query_arg( 'attempt', (int) $ta3lim_row->id, get_permalink( $ta3lim_quiz ) ) ); ?>"><?php echo esc_html( ta3lim_date( $ta3lim_row->finished_at ) ); ?></a></td>
							<td><?php echo esc_html( ! $ta3lim_seen ? '—' : ta3lim_percent( $ta3lim_row->max_score > 0 ? $ta3lim_row->score * 100 / $ta3lim_row->max_score : 100 ) ); ?></td>
							<td><?php echo esc_html( $ta3lim_seen ? $ta3lim_labels[ $ta3lim_row->status ] : __( 'Answers handed in', 'ta3lim' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	endif;
endif;

if ( ! $ta3lim_bare ) {
	echo ta3lim_template( 'learning-end', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
} else {
	echo '</div></div>';
}
