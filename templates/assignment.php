<?php
/**
 * Assignment page: instructions, hand-in form, grade.
 *
 * Override: yourtheme/ta3lim/assignment.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Frontend::assignment().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_assignment = $args['assignment'];
$ta3lim_course_id  = (int) $args['course_id'];

if ( ! $ta3lim_course_id ) {
	echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

echo ta3lim_template( 'learning-start', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! $args['access'] || $args['locked'] ) {
	echo ta3lim_template( 'learning-end', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	return;
}

$ta3lim_s   = $args['settings'];
$ta3lim_sub = $args['submission'];
?>
<ul class="ta3lim-facts">
	<li>
		<?php
		/* translators: 1: points to pass, 2: total points */
		echo esc_html( sprintf( __( 'Pass with %1$s out of %2$s points', 'ta3lim' ), number_format_i18n( $ta3lim_s['pass'], 1 ), number_format_i18n( $ta3lim_s['points'], 1 ) ) );
		?>
	</li>
	<?php if ( $args['deadline'] ) : ?>
		<li>
			<?php
			/* translators: %s: date and time */
			echo esc_html( sprintf( __( 'Hand in before %s', 'ta3lim' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $args['deadline'] ) ) );
			?>
		</li>
	<?php endif; ?>
</ul>

<div class="ta3lim-lesson__content"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the post content. ?></div>

<?php if ( $ta3lim_sub ) : ?>
	<section class="ta3lim-box ta3lim-submission">
		<h2><?php esc_html_e( 'Your work', 'ta3lim' ); ?></h2>
		<p class="ta3lim-muted">
			<?php
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'Handed in on %s', 'ta3lim' ), ta3lim_date( $ta3lim_sub->submitted_at ) ) );
			?>
		</p>
		<?php if ( $ta3lim_sub->content ) : ?>
			<div class="ta3lim-submission__text"><?php echo wp_kses_post( wpautop( $ta3lim_sub->content ) ); ?></div>
		<?php endif; ?>
		<?php echo Ta3lim\Assignments::files_html( $ta3lim_sub->files ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( 'graded' === $ta3lim_sub->status ) : ?>
			<p class="ta3lim-badge <?php echo Ta3lim\Assignments::passed( $ta3lim_sub ) ? 'ta3lim-badge--success' : 'ta3lim-badge--error'; ?>">
				<?php
				/* translators: 1: grade, 2: total points */
				echo esc_html( sprintf( __( 'Grade: %1$s / %2$s', 'ta3lim' ), number_format_i18n( (float) $ta3lim_sub->grade, 1 ), number_format_i18n( $ta3lim_s['points'], 1 ) ) );
				?>
			</p>
			<?php if ( $ta3lim_sub->feedback ) : ?>
				<blockquote class="ta3lim-feedback"><?php echo wp_kses_post( wpautop( esc_html( $ta3lim_sub->feedback ) ) ); ?></blockquote>
			<?php endif; ?>
		<?php else : ?>
			<p class="ta3lim-badge"><?php esc_html_e( 'Waiting for a grade', 'ta3lim' ); ?></p>
		<?php endif; ?>
	</section>
<?php endif; ?>

<?php if ( true === $args['can_submit'] ) : ?>
	<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" enctype="multipart/form-data" class="ta3lim-form ta3lim-box">
		<h2><?php echo $ta3lim_sub ? esc_html__( 'Hand in a new version', 'ta3lim' ) : esc_html__( 'Hand in your work', 'ta3lim' ); ?></h2>
		<?php echo ta3lim_form_fields( 'ta3lim_assignment_submit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="assignment_id" value="<?php echo (int) $ta3lim_assignment->ID; ?>">
		<label for="ta3lim-work"><?php esc_html_e( 'Your answer', 'ta3lim' ); ?></label>
		<textarea id="ta3lim-work" class="ta3lim-input" name="content" rows="8"><?php echo $ta3lim_sub && 'submitted' === $ta3lim_sub->status ? esc_textarea( $ta3lim_sub->content ) : ''; ?></textarea>
		<?php if ( $ta3lim_s['files'] ) : ?>
			<label for="ta3lim-files">
				<?php
				/* translators: 1: number of files, 2: size in MB */
				echo esc_html( sprintf( _n( 'Attach up to %1$d file (%2$d MB at most)', 'Attach up to %1$d files (%2$d MB each at most)', $ta3lim_s['files'], 'ta3lim' ), $ta3lim_s['files'], absint( ta3lim_option( 'assignment_max_mb' ) ) ) );
				?>
			</label>
			<input type="file" id="ta3lim-files" name="files[]" <?php echo $ta3lim_s['files'] > 1 ? 'multiple' : ''; ?>>
		<?php endif; ?>
		<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Hand in', 'ta3lim' ); ?></button>
	</form>
<?php elseif ( 'too_late' === $args['can_submit'] && ! $ta3lim_sub ) : ?>
	<p class="ta3lim-notice ta3lim-notice--error"><?php esc_html_e( 'The deadline of this assignment has passed.', 'ta3lim' ); ?></p>
<?php elseif ( ! $args['enrolled'] && ! ta3lim_can_manage_course( $ta3lim_course_id ) ) : ?>
	<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $ta3lim_course_id ) ); ?>"><?php esc_html_e( 'Enroll to follow your progress', 'ta3lim' ); ?></a>
<?php endif; ?>

<?php
echo ta3lim_template( 'discussion', array( 'post_id' => $ta3lim_assignment->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo ta3lim_template( 'learning-end', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
