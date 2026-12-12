<?php
/**
 * Course page (inside the theme's content area).
 *
 * Override: yourtheme/ta3lim/course.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Frontend::course().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_course  = $args['course'];
$ta3lim_id      = (int) $ta3lim_course->ID;
$ta3lim_items   = ta3lim_course_items( $ta3lim_id );
$ta3lim_quizzes = count( array_filter( $ta3lim_items, static function ( $id ) {
	return 'ta3lim_quiz' === get_post_type( $id );
} ) );
$ta3lim_lessons  = count( $ta3lim_items ) - $ta3lim_quizzes;
$ta3lim_level    = get_post_meta( $ta3lim_id, '_ta3lim_level', true );
$ta3lim_levels   = ta3lim_levels();
$ta3lim_duration = ta3lim_duration( get_post_meta( $ta3lim_id, '_ta3lim_duration', true ) );
$ta3lim_outcomes = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $ta3lim_id, '_ta3lim_outcomes', true ) ) ) );
$ta3lim_require  = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $ta3lim_id, '_ta3lim_requirements', true ) ) ) );
$ta3lim_video    = get_post_meta( $ta3lim_id, '_ta3lim_video', true );
$ta3lim_author   = (int) $ta3lim_course->post_author;
$ta3lim_reasons  = array(
	'closed'        => __( 'Enrollment is closed for this course.', 'ta3lim' ),
	'full'          => __( 'This course is full.', 'ta3lim' ),
	'prerequisites' => __( 'Complete the required courses first.', 'ta3lim' ),
	'error'         => __( 'This course is not open yet.', 'ta3lim' ),
);
$ta3lim_prereq = array_filter( array_map( 'absint', (array) get_post_meta( $ta3lim_id, '_ta3lim_prerequisites', true ) ) );
?>
<div class="ta3lim ta3lim-course">
	<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<ul class="ta3lim-facts">
		<li><?php echo get_avatar( $ta3lim_author, 28 ); ?> <?php echo esc_html( get_the_author_meta( 'display_name', $ta3lim_author ) ); ?></li>
		<?php if ( $ta3lim_level && isset( $ta3lim_levels[ $ta3lim_level ] ) ) : ?>
			<li><?php echo esc_html( $ta3lim_levels[ $ta3lim_level ] ); ?></li>
		<?php endif; ?>
		<?php if ( $ta3lim_duration ) : ?>
			<li><?php echo esc_html( $ta3lim_duration ); ?></li>
		<?php endif; ?>
		<li>
			<?php
			/* translators: %d: number of lessons */
			echo esc_html( sprintf( _n( '%d lesson', '%d lessons', $ta3lim_lessons, 'ta3lim' ), $ta3lim_lessons ) );
			if ( $ta3lim_quizzes ) {
				/* translators: %d: number of quizzes */
				echo ' · ' . esc_html( sprintf( _n( '%d quiz', '%d quizzes', $ta3lim_quizzes, 'ta3lim' ), $ta3lim_quizzes ) );
			}
			?>
		</li>
		<li>
			<?php
			/* translators: %d: number of students */
			echo esc_html( sprintf( _n( '%d student', '%d students', $args['students'], 'ta3lim' ), $args['students'] ) );
			?>
		</li>
	</ul>

	<div class="ta3lim-course__layout">
		<div class="ta3lim-course__main">
			<?php
			if ( $ta3lim_video ) {
				echo ta3lim_video_html( $ta3lim_video ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>

			<div class="ta3lim-course__description"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the post content. ?></div>

			<?php if ( $ta3lim_outcomes ) : ?>
				<section class="ta3lim-box">
					<h2><?php esc_html_e( 'What you will learn', 'ta3lim' ); ?></h2>
					<ul class="ta3lim-checklist">
						<?php foreach ( $ta3lim_outcomes as $ta3lim_line ) : ?>
							<li><?php echo esc_html( $ta3lim_line ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( $ta3lim_require || $ta3lim_prereq ) : ?>
				<section>
					<h2><?php esc_html_e( 'Requirements', 'ta3lim' ); ?></h2>
					<ul>
						<?php foreach ( $ta3lim_require as $ta3lim_line ) : ?>
							<li><?php echo esc_html( $ta3lim_line ); ?></li>
						<?php endforeach; ?>
						<?php foreach ( $ta3lim_prereq as $ta3lim_req ) : ?>
							<li>
								<?php esc_html_e( 'Complete the course', 'ta3lim' ); ?>
								<a href="<?php echo esc_url( get_permalink( $ta3lim_req ) ); ?>"><?php echo esc_html( get_the_title( $ta3lim_req ) ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<section>
				<h2><?php esc_html_e( 'Curriculum', 'ta3lim' ); ?></h2>
				<?php
				echo ta3lim_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'curriculum',
					array(
						'course_id' => $ta3lim_id,
						'done'      => $args['done'],
						'open'      => true,
					)
				);
				?>
			</section>

			<section class="ta3lim-instructor">
				<h2><?php esc_html_e( 'Your instructor', 'ta3lim' ); ?></h2>
				<div class="ta3lim-instructor__card">
					<?php echo get_avatar( $ta3lim_author, 72 ); ?>
					<div>
						<strong><?php echo esc_html( get_the_author_meta( 'display_name', $ta3lim_author ) ); ?></strong>
						<p><?php echo esc_html( get_the_author_meta( 'description', $ta3lim_author ) ); ?></p>
					</div>
				</div>
			</section>
		</div>

		<aside class="ta3lim-course__side">
			<div class="ta3lim-card ta3lim-enroll">
				<?php if ( has_post_thumbnail( $ta3lim_course ) ) : ?>
					<?php echo get_the_post_thumbnail( $ta3lim_course, 'medium_large', array( 'class' => 'ta3lim-enroll__image' ) ); ?>
				<?php endif; ?>

				<?php if ( $args['enrolled'] ) : ?>
					<?php if ( 'completed' === $args['enrollment']->status ) : ?>
						<p class="ta3lim-badge ta3lim-badge--success"><?php esc_html_e( 'Course completed', 'ta3lim' ); ?></p>
						<?php if ( $args['certificate'] ) : ?>
							<a class="ta3lim-button" href="<?php echo esc_url( Ta3lim\Certificate::url( $args['certificate'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View my certificate', 'ta3lim' ); ?></a>
						<?php endif; ?>
						<?php if ( $args['next'] ) : ?>
							<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( get_permalink( $args['next'] ) ); ?>"><?php esc_html_e( 'Review the course', 'ta3lim' ); ?></a>
						<?php endif; ?>
					<?php else : ?>
						<div class="ta3lim-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $args['percent']; ?>">
							<span style="width: <?php echo (int) $args['percent']; ?>%"></span>
						</div>
						<p class="ta3lim-muted">
							<?php
							/* translators: %d: percent */
							echo esc_html( sprintf( __( '%d%% complete', 'ta3lim' ), $args['percent'] ) );
							?>
						</p>
						<?php if ( $args['next'] ) : ?>
							<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $args['next'] ) ); ?>">
								<?php echo $args['done'] ? esc_html__( 'Continue learning', 'ta3lim' ) : esc_html__( 'Start learning', 'ta3lim' ); ?>
							</a>
						<?php endif; ?>
					<?php endif; ?>
				<?php elseif ( $args['manager'] ) : ?>
					<p class="ta3lim-muted"><?php esc_html_e( 'You manage this course.', 'ta3lim' ); ?></p>
					<a class="ta3lim-button" href="<?php echo esc_url( get_edit_post_link( $ta3lim_id ) ); ?>"><?php esc_html_e( 'Edit course', 'ta3lim' ); ?></a>
					<?php if ( $ta3lim_items ) : ?>
						<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( get_permalink( $ta3lim_items[0] ) ); ?>"><?php esc_html_e( 'Preview lessons', 'ta3lim' ); ?></a>
					<?php endif; ?>
				<?php elseif ( ! $args['user_id'] ) : ?>
					<p class="ta3lim-price"><?php esc_html_e( 'Free', 'ta3lim' ); ?></p>
					<a class="ta3lim-button" href="<?php echo esc_url( wp_login_url( get_permalink( $ta3lim_id ) ) ); ?>"><?php esc_html_e( 'Log in to enroll', 'ta3lim' ); ?></a>
					<?php if ( get_option( 'users_can_register' ) ) : ?>
						<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( wp_registration_url() ); ?>"><?php esc_html_e( 'Create an account', 'ta3lim' ); ?></a>
					<?php endif; ?>
				<?php elseif ( true !== $args['can_enroll'] ) : ?>
					<p class="ta3lim-notice ta3lim-notice--error"><?php echo esc_html( isset( $ta3lim_reasons[ $args['can_enroll'] ] ) ? $ta3lim_reasons[ $args['can_enroll'] ] : $ta3lim_reasons['error'] ); ?></p>
				<?php else : ?>
					<p class="ta3lim-price"><?php esc_html_e( 'Free', 'ta3lim' ); ?></p>
					<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
						<?php echo ta3lim_form_fields( 'ta3lim_enroll' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<input type="hidden" name="course_id" value="<?php echo (int) $ta3lim_id; ?>">
						<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Enroll now', 'ta3lim' ); ?></button>
					</form>
				<?php endif; ?>

				<ul class="ta3lim-enroll__facts">
					<?php if ( '0' !== get_post_meta( $ta3lim_id, '_ta3lim_certificate', true ) ) : ?>
						<li><?php esc_html_e( 'Certificate of completion', 'ta3lim' ); ?></li>
					<?php endif; ?>
					<li><?php esc_html_e( 'Learn at your own pace', 'ta3lim' ); ?></li>
					<li>
						<?php
						/* translators: %s: date */
						echo esc_html( sprintf( __( 'Updated %s', 'ta3lim' ), get_the_modified_date( '', $ta3lim_course ) ) );
						?>
					</li>
				</ul>
			</div>
		</aside>
	</div>
</div>
