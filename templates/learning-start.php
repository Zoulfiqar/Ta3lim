<?php
/**
 * Opens the learning layout of lessons and quizzes: curriculum on the side.
 *
 * Override: yourtheme/ta3lim/learning-start.php
 *
 * @package Ta3lim
 * @var array $args lesson or quiz, course_id, done, access, locked, user_id.
 */

defined( 'ABSPATH' ) || exit;

if ( isset( $args['lesson'] ) ) {
	$ta3lim_item = $args['lesson'];
} elseif ( isset( $args['assignment'] ) ) {
	$ta3lim_item = $args['assignment'];
} else {
	$ta3lim_item = $args['quiz'];
}
$ta3lim_opens     = $args['user_id'] ? Ta3lim\Drip::opens_at( $args['user_id'], $ta3lim_item->ID ) : 0;
$ta3lim_course_id = (int) $args['course_id'];
$ta3lim_percent   = $args['user_id'] ? Ta3lim\Progress::percent( $args['user_id'], $ta3lim_course_id ) : 0;

/**
 * The list of all the steps, beside each lesson, quiz and assignment.
 *
 * @param bool $show      True by default.
 * @param int  $course_id Course.
 */
$ta3lim_outline = apply_filters( 'ta3lim_learning_outline', true, $ta3lim_course_id );
?>
<div class="ta3lim ta3lim-learning-wrap<?php echo $ta3lim_outline ? '' : ' ta3lim-learning-wrap--plain'; ?>"><div class="ta3lim-learning">
	<aside class="ta3lim-learning__side">
		<a class="ta3lim-learning__course" href="<?php echo esc_url( get_permalink( $ta3lim_course_id ) ); ?>">
			<span aria-hidden="true">&larr;</span> <?php echo esc_html( get_the_title( $ta3lim_course_id ) ); ?>
		</a>
		<?php if ( Ta3lim\Enrollment::is_enrolled( $args['user_id'], $ta3lim_course_id ) ) : ?>
			<div class="ta3lim-progress ta3lim-progress--small" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $ta3lim_percent; ?>">
				<span style="width: <?php echo (int) $ta3lim_percent; ?>%"></span>
			</div>
		<?php endif; ?>
		<?php
		if ( $ta3lim_outline ) {
			echo ta3lim_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'curriculum',
				array(
					'course_id' => $ta3lim_course_id,
					'done'      => $args['done'],
					'current'   => (int) $ta3lim_item->ID,
				)
			);
		}
		?>
	</aside>
	<div class="ta3lim-learning__main">
		<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( ! $args['access'] && ta3lim_is_reader( $ta3lim_course_id ) ) : ?>
			<div class="ta3lim-gate">
				<p><?php esc_html_e( 'This step is for the students. Their answers and their results are in their records.', 'ta3lim' ); ?></p>
				<a class="ta3lim-button" href="<?php echo esc_url( Ta3lim\Students::url() ); ?>"><?php esc_html_e( 'My students', 'ta3lim' ); ?></a>
			</div>
		<?php elseif ( ! $args['access'] ) : ?>
			<div class="ta3lim-gate">
				<p><?php esc_html_e( 'This step is reserved for the students of the course.', 'ta3lim' ); ?></p>
				<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $ta3lim_course_id ) ); ?>"><?php esc_html_e( 'See the course', 'ta3lim' ); ?></a>
			</div>
		<?php elseif ( $args['locked'] && $ta3lim_opens && ! Ta3lim\Progress::is_waiting( $args['user_id'], $ta3lim_item->ID ) ) : ?>
			<div class="ta3lim-gate">
				<p><?php echo esc_html( Ta3lim\Drip::label( $ta3lim_opens ) ); ?></p>
				<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( get_permalink( $ta3lim_course_id ) ); ?>"><?php esc_html_e( 'See the course', 'ta3lim' ); ?></a>
			</div>
		<?php elseif ( $args['locked'] ) : ?>
			<?php $ta3lim_next = Ta3lim\Progress::next_item( $args['user_id'], $ta3lim_course_id ); ?>
			<div class="ta3lim-gate">
				<p><?php esc_html_e( 'This step opens once you finish the previous ones.', 'ta3lim' ); ?></p>
				<?php if ( $ta3lim_next ) : ?>
					<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $ta3lim_next ) ); ?>"><?php esc_html_e( 'Go to your next step', 'ta3lim' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
