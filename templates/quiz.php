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

if ( $args['course_id'] ) {
	echo ta3lim_template( 'learning-start', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
} else {
	echo '<div class="ta3lim"><div class="ta3lim-learning__main">';
}

if ( $args['access'] && ! $args['locked'] ) :

	if ( 'form' === $args['view'] ) :
		$ta3lim_deadline = Ta3lim\Quiz::deadline( $ta3lim_attempt );
		?>
		<form class="ta3lim-quiz" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" data-deadline="<?php echo (int) $ta3lim_deadline; ?>" data-now="<?php echo (int) time(); ?>">
			<?php echo ta3lim_form_fields( 'ta3lim_quiz_submit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<input type="hidden" name="attempt_id" value="<?php echo (int) $ta3lim_attempt->id; ?>">
			<?php if ( $ta3lim_deadline ) : ?>
				<div class="ta3lim-timer" aria-live="polite"><?php esc_html_e( 'Time left', 'ta3lim' ); ?> <strong data-ta3lim-timer>--:--</strong></div>
			<?php endif; ?>

			<?php foreach ( $ta3lim_attempt->questions as $ta3lim_n => $ta3lim_q ) : ?>
				<?php $ta3lim_name = 'answers[' . $ta3lim_q['id'] . ']'; ?>
				<fieldset class="ta3lim-question">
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

			<button type="submit" class="ta3lim-button" data-ta3lim-confirm><?php esc_html_e( 'Hand in my answers', 'ta3lim' ); ?></button>
		</form>
		<?php

	elseif ( 'result' === $args['view'] ) :
		$ta3lim_percent = $ta3lim_attempt->max_score > 0 ? round( $ta3lim_attempt->score * 100 / $ta3lim_attempt->max_score ) : 100;
		?>
		<div class="ta3lim-result ta3lim-result--<?php echo esc_attr( $ta3lim_attempt->status ); ?>">
			<p class="ta3lim-result__score"><?php echo esc_html( $ta3lim_percent ); ?>%</p>
			<p class="ta3lim-badge ta3lim-badge--<?php echo 'passed' === $ta3lim_attempt->status ? 'success' : ( 'failed' === $ta3lim_attempt->status ? 'error' : 'info' ); ?>">
				<?php echo esc_html( $ta3lim_labels[ $ta3lim_attempt->status ] ); ?>
			</p>
			<p class="ta3lim-muted">
				<?php
				/* translators: 1: score, 2: maximum score, 3: pass mark in percent */
				echo esc_html( sprintf( __( 'Score: %1$s / %2$s. You need %3$d%% to pass.', 'ta3lim' ), number_format_i18n( $ta3lim_attempt->score, 1 ), number_format_i18n( $ta3lim_attempt->max_score, 1 ), $ta3lim_settings['pass_mark'] ) );
				?>
			</p>
			<?php if ( 'pending' === $ta3lim_attempt->status ) : ?>
				<p><?php esc_html_e( 'Your instructor will grade the open answers soon. Come back later to see your final score.', 'ta3lim' ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $ta3lim_settings['show_answers'] && 'pending' !== $ta3lim_attempt->status ) : ?>
			<h2><?php esc_html_e( 'Your answers', 'ta3lim' ); ?></h2>
			<ol class="ta3lim-review">
				<?php
				foreach ( $ta3lim_attempt->questions as $ta3lim_q ) :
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
		<?php endif; ?>

		<div class="ta3lim-row">
			<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( get_permalink( $ta3lim_quiz ) ); ?>"><?php esc_html_e( 'Back to the quiz', 'ta3lim' ); ?></a>
			<?php if ( 'passed' === $ta3lim_attempt->status && $args['around'][1] ) : ?>
				<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $args['around'][1] ) ); ?>"><?php esc_html_e( 'Continue', 'ta3lim' ); ?></a>
			<?php endif; ?>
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
					? esc_html( sprintf( __( 'Time limit: %s', 'ta3lim' ), ta3lim_duration( $ta3lim_settings['time_limit'] ) ) )
					: esc_html__( 'No time limit', 'ta3lim' );
				?>
			</li>
			<li>
				<?php
				/* translators: %d: percent */
				echo esc_html( sprintf( __( 'Pass mark: %d%%', 'ta3lim' ), $ta3lim_settings['pass_mark'] ) );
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

		<?php if ( ! $args['user_id'] ) : ?>
			<a class="ta3lim-button" href="<?php echo esc_url( wp_login_url( get_permalink( $ta3lim_quiz ) ) ); ?>"><?php esc_html_e( 'Log in to take the quiz', 'ta3lim' ); ?></a>
		<?php elseif ( ! $args['count'] ) : ?>
			<p class="ta3lim-muted"><?php esc_html_e( 'This quiz has no questions yet.', 'ta3lim' ); ?></p>
		<?php elseif ( 0 === $args['left'] ) : ?>
			<p class="ta3lim-notice ta3lim-notice--error"><?php esc_html_e( 'You have no attempts left for this quiz.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
				<?php echo ta3lim_form_fields( 'ta3lim_quiz_start' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="quiz_id" value="<?php echo (int) $ta3lim_quiz->ID; ?>">
				<button type="submit" class="ta3lim-button"><?php echo $args['attempts'] ? esc_html__( 'Try again', 'ta3lim' ) : esc_html__( 'Start the quiz', 'ta3lim' ); ?></button>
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
						<tr>
							<td><a href="<?php echo esc_url( add_query_arg( 'attempt', (int) $ta3lim_row->id, get_permalink( $ta3lim_quiz ) ) ); ?>"><?php echo esc_html( ta3lim_date( $ta3lim_row->finished_at ) ); ?></a></td>
							<td><?php echo esc_html( $ta3lim_row->max_score > 0 ? round( $ta3lim_row->score * 100 / $ta3lim_row->max_score ) . '%' : '100%' ); ?></td>
							<td><?php echo esc_html( $ta3lim_labels[ $ta3lim_row->status ] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	endif;
endif;

if ( $args['course_id'] ) {
	echo ta3lim_template( 'learning-end', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
} else {
	echo '</div></div>';
}
