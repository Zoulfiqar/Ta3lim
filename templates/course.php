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

$ta3lim_course = $args['course'];
$ta3lim_id     = (int) $ta3lim_course->ID;
$ta3lim_items  = ta3lim_course_items( $ta3lim_id );
$ta3lim_count  = array(
	'lesson'     => 0,
	'quiz'       => 0,
	'assignment' => 0,
);
foreach ( $ta3lim_items as $ta3lim_item ) {
	$ta3lim_kind = ta3lim_item_kind( $ta3lim_item );
	if ( isset( $ta3lim_count[ $ta3lim_kind ] ) ) {
		++$ta3lim_count[ $ta3lim_kind ];
	}
}
$ta3lim_level    = get_post_meta( $ta3lim_id, '_ta3lim_level', true );
$ta3lim_levels   = ta3lim_levels();
$ta3lim_duration = ta3lim_duration( get_post_meta( $ta3lim_id, '_ta3lim_duration', true ) );
$ta3lim_outcomes = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $ta3lim_id, '_ta3lim_outcomes', true ) ) ) );
$ta3lim_require  = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $ta3lim_id, '_ta3lim_requirements', true ) ) ) );
$ta3lim_video    = get_post_meta( $ta3lim_id, '_ta3lim_video', true );
$ta3lim_teachers = ta3lim_course_instructors( $ta3lim_id );
$ta3lim_author   = (int) $ta3lim_course->post_author;
$ta3lim_reasons  = array(
	'closed'        => __( 'Enrollment is closed for this course.', 'ta3lim' ),
	'full'          => __( 'This course is full.', 'ta3lim' ),
	'prerequisites' => __( 'Complete the required courses first.', 'ta3lim' ),
	'program'       => __( 'This course is part of a programme. Your teachers enroll you in it.', 'ta3lim' ),
	'error'       => __( 'This course is not open yet.', 'ta3lim' ),
);
$ta3lim_prereq   = array_filter( array_map( 'absint', (array) get_post_meta( $ta3lim_id, '_ta3lim_prerequisites', true ) ) );
$ta3lim_reviews  = ta3lim_option( 'reviews' ) && ta3lim_show( 'reviews' );
$ta3lim_rating   = $ta3lim_reviews ? Ta3lim\Reviews::stats( $ta3lim_id ) : null;
$ta3lim_news     = $args['enrolled'] || $args['manager'] ? Ta3lim\Announcements::for_courses( array( $ta3lim_id ), 5 ) : array();
$ta3lim_place    = Ta3lim\Path::place( $ta3lim_id );
$ta3lim_track    = $args['enrolled'] && $ta3lim_items;
// In the full screen frame, the theme shows no title: the course head carries it.
$ta3lim_titled   = Ta3lim\App_Page::is_single();
?>
<div class="ta3lim ta3lim-course">
	<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( $ta3lim_place || $ta3lim_track || $ta3lim_titled ) : ?>
		<div class="ta3lim-course__head">
			<?php if ( $ta3lim_titled ) : ?>
				<h1 class="ta3lim-course__title"><?php echo esc_html( get_the_title( $ta3lim_course ) ); ?></h1>
			<?php endif; ?>
			<?php if ( $ta3lim_place ) : ?>
				<p class="ta3lim-course__path">
					<?php if ( $ta3lim_place['url'] ) : ?>
						<a href="<?php echo esc_url( $ta3lim_place['url'] ); ?>"><span aria-hidden="true">‹ </span><?php echo esc_html( $ta3lim_place['term']->name ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $ta3lim_place['term']->name ); ?>
					<?php endif; ?>
					<span class="ta3lim-course__position">
						<?php
						/* translators: 1: place of the course in its path, 2: number of courses */
						echo esc_html( sprintf( __( 'Course %1$d of %2$d', 'ta3lim' ), $ta3lim_place['position'], $ta3lim_place['total'] ) );
						?>
					</span>
				</p>
			<?php endif; ?>
			<?php
			if ( $ta3lim_track ) :
				$ta3lim_done_n = count( array_intersect( $ta3lim_items, array_map( 'intval', (array) $args['done'] ) ) );
				/* translators: 1: steps done, 2: number of steps */
				$ta3lim_track_label = sprintf( __( '%1$d of %2$d steps done', 'ta3lim' ), $ta3lim_done_n, count( $ta3lim_items ) );
				?>
				<ol class="ta3lim-segments" role="img" aria-label="<?php echo esc_attr( $ta3lim_track_label ); ?>">
					<?php foreach ( $ta3lim_items as $ta3lim_item ) : ?>
						<li<?php echo in_array( (int) $ta3lim_item, array_map( 'intval', (array) $args['done'] ), true ) ? ' class="is-done"' : ''; ?>></li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<ul class="ta3lim-facts">
		<?php if ( ta3lim_show( 'author' ) ) : ?>
			<li><?php echo get_avatar( $ta3lim_author, 28 ); ?> <?php echo esc_html( implode( ', ', array_map( static function ( $u ) { return get_the_author_meta( 'display_name', $u ); }, $ta3lim_teachers ) ) ); ?></li>
		<?php endif; ?>
		<?php if ( $ta3lim_rating && $ta3lim_rating['count'] ) : ?>
			<li><a href="#ta3lim-reviews"><?php echo Ta3lim\Reviews::stars( $ta3lim_rating['avg'], $ta3lim_rating['count'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
		<?php endif; ?>
		<?php if ( ta3lim_show( 'level' ) && $ta3lim_level && isset( $ta3lim_levels[ $ta3lim_level ] ) ) : ?>
			<li><?php echo esc_html( $ta3lim_levels[ $ta3lim_level ] ); ?></li>
		<?php endif; ?>
		<?php if ( ta3lim_show( 'duration' ) && $ta3lim_duration ) : ?>
			<li><?php echo esc_html( $ta3lim_duration ); ?></li>
		<?php endif; ?>
		<li>
			<?php
			$ta3lim_parts = array();
			if ( $ta3lim_count['lesson'] ) {
				/* translators: %d: number of lessons */
				$ta3lim_parts[] = sprintf( _n( '%d lesson', '%d lessons', $ta3lim_count['lesson'], 'ta3lim' ), $ta3lim_count['lesson'] );
			}
			if ( $ta3lim_count['quiz'] ) {
				/* translators: %d: number of quizzes */
				$ta3lim_parts[] = sprintf( _n( '%d quiz', '%d quizzes', $ta3lim_count['quiz'], 'ta3lim' ), $ta3lim_count['quiz'] );
			}
			if ( $ta3lim_count['assignment'] ) {
				/* translators: %d: number of assignments */
				$ta3lim_parts[] = sprintf( _n( '%d assignment', '%d assignments', $ta3lim_count['assignment'], 'ta3lim' ), $ta3lim_count['assignment'] );
			}
			echo esc_html( $ta3lim_parts ? implode( ', ', $ta3lim_parts ) : __( 'No lessons yet', 'ta3lim' ) );
			?>
		</li>
		<?php if ( ta3lim_show( 'students' ) ) : ?>
			<li>
				<?php
				/* translators: %d: number of students */
				echo esc_html( sprintf( _n( '%d student', '%d students', $args['students'], 'ta3lim' ), $args['students'] ) );
				?>
			</li>
		<?php endif; ?>
	</ul>

	<div class="ta3lim-course__layout">
		<div class="ta3lim-course__main">
			<?php
			if ( $ta3lim_video ) {
				echo ta3lim_video_html( $ta3lim_video ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>

			<?php if ( $ta3lim_news ) : ?>
				<section class="ta3lim-box ta3lim-news">
					<h2><?php esc_html_e( 'Announcements', 'ta3lim' ); ?></h2>
					<?php foreach ( $ta3lim_news as $ta3lim_post ) : ?>
						<article class="ta3lim-announcement">
							<h3><?php echo esc_html( get_the_title( $ta3lim_post ) ); ?></h3>
							<p class="ta3lim-muted"><?php echo esc_html( get_the_date( '', $ta3lim_post ) ); ?></p>
							<?php echo wp_kses_post( wpautop( $ta3lim_post->post_content ) ); ?>
						</article>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>

			<div class="ta3lim-course__description"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the post content. ?></div>

			<?php if ( ta3lim_show( 'outcomes' ) && $ta3lim_outcomes ) : ?>
				<section class="ta3lim-box">
					<h2><?php esc_html_e( 'What you will learn', 'ta3lim' ); ?></h2>
					<ul class="ta3lim-checklist">
						<?php foreach ( $ta3lim_outcomes as $ta3lim_line ) : ?>
							<li><?php echo esc_html( $ta3lim_line ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>

			<?php if ( ( ta3lim_show( 'requirements' ) && $ta3lim_require ) || $ta3lim_prereq ) : ?>
				<section>
					<h2><?php esc_html_e( 'Requirements', 'ta3lim' ); ?></h2>
					<ul>
						<?php if ( ta3lim_show( 'requirements' ) ) : ?>
							<?php foreach ( $ta3lim_require as $ta3lim_line ) : ?>
								<li><?php echo esc_html( $ta3lim_line ); ?></li>
							<?php endforeach; ?>
						<?php endif; ?>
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

			<?php if ( ta3lim_show( 'instructor' ) ) : ?>
				<section class="ta3lim-instructor">
					<h2><?php echo esc_html( _n( 'Your instructor', 'Your instructors', count( $ta3lim_teachers ), 'ta3lim' ) ); ?></h2>
					<?php foreach ( $ta3lim_teachers as $ta3lim_teacher ) : ?>
						<div class="ta3lim-instructor__card">
							<?php echo get_avatar( $ta3lim_teacher, 72 ); ?>
							<div>
								<strong><?php echo esc_html( get_the_author_meta( 'display_name', $ta3lim_teacher ) ); ?></strong>
								<p><?php echo esc_html( get_the_author_meta( 'description', $ta3lim_teacher ) ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				</section>
			<?php endif; ?>

			<?php
			if ( $ta3lim_reviews ) {
				echo ta3lim_template( 'reviews', array( 'course_id' => $ta3lim_id, 'stats' => $ta3lim_rating ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo ta3lim_template( 'discussion', array( 'post_id' => $ta3lim_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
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
					<?php if ( ta3lim_option( 'course_reset' ) && $args['done'] ) : ?>
						<details class="ta3lim-reset">
							<summary><?php esc_html_e( 'Start over', 'ta3lim' ); ?></summary>
							<p class="ta3lim-muted"><?php esc_html_e( 'Your progress is cleared. Your grades and your certificate stay.', 'ta3lim' ); ?></p>
							<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
								<?php echo ta3lim_form_fields( 'ta3lim_course_reset' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<input type="hidden" name="course_id" value="<?php echo (int) $ta3lim_id; ?>">
								<button type="submit" class="ta3lim-button ta3lim-button--ghost ta3lim-button--small"><?php esc_html_e( 'Clear my progress', 'ta3lim' ); ?></button>
							</form>
						</details>
					<?php endif; ?>
				<?php elseif ( $args['manager'] ) : ?>
					<p class="ta3lim-muted"><?php esc_html_e( 'You manage this course.', 'ta3lim' ); ?></p>
					<a class="ta3lim-button" href="<?php echo esc_url( get_edit_post_link( $ta3lim_id ) ); ?>"><?php esc_html_e( 'Edit course', 'ta3lim' ); ?></a>
					<?php if ( $ta3lim_items ) : ?>
						<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( get_permalink( $ta3lim_items[0] ) ); ?>"><?php esc_html_e( 'Preview lessons', 'ta3lim' ); ?></a>
					<?php endif; ?>
				<?php elseif ( ! empty( $args['reader'] ) ) : ?>
				<?php if ( $ta3lim_items && 'lesson' === ta3lim_item_kind( $ta3lim_items[0] ) ) : ?>
					<a class="ta3lim-button" href="<?php echo esc_url( get_permalink( $ta3lim_items[0] ) ); ?>"><?php esc_html_e( 'Read the lessons', 'ta3lim' ); ?></a>
				<?php endif; ?>
				<a class="ta3lim-button ta3lim-button--ghost" href="<?php echo esc_url( Ta3lim\Students::url() ); ?>"><?php esc_html_e( 'My students', 'ta3lim' ); ?></a>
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

				<?php
				if ( $args['user_id'] && ! $args['enrolled'] && ! $args['manager'] && empty( $args['reader'] ) ) {
					echo Ta3lim\Wishlist::button( $ta3lim_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>

				<ul class="ta3lim-enroll__facts">
					<?php if ( '0' !== get_post_meta( $ta3lim_id, '_ta3lim_certificate', true ) ) : ?>
						<li><?php esc_html_e( 'Certificate of completion', 'ta3lim' ); ?></li>
					<?php endif; ?>
					<li><?php echo Ta3lim\Drip::mode( $ta3lim_id ) ? esc_html__( 'Lessons open step by step', 'ta3lim' ) : esc_html__( 'Learn at your own pace', 'ta3lim' ); ?></li>
					<?php if ( ta3lim_show( 'updated' ) ) : ?>
						<li>
							<?php
							/* translators: %s: date */
							echo esc_html( sprintf( __( 'Updated %s', 'ta3lim' ), get_the_modified_date( '', $ta3lim_course ) ) );
							?>
						</li>
					<?php endif; ?>
				</ul>
			</div>
		</aside>
	</div>
</div>
