<?php
/**
 * One student's record, for their instructors: summary, path, quizzes, activity.
 *
 * Override: yourtheme/ta3lim/student.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Students::record().
 */

defined( 'ABSPATH' ) || exit;

use Ta3lim\Activity;
use Ta3lim\Avatar;
use Ta3lim\Coaching;
use Ta3lim\Gradebook;
use Ta3lim\Students;

$ta3lim_user   = $args['user'];
$ta3lim_states = array(
	'not_started' => __( 'Not started', 'ta3lim' ),
	'in_progress' => __( 'In progress', 'ta3lim' ),
	'validated'   => __( 'Validated', 'ta3lim' ),
);
$ta3lim_kinds  = array(
	'lesson'     => __( 'Lesson', 'ta3lim' ),
	'quiz'       => __( 'Quiz', 'ta3lim' ),
	'assignment' => __( 'Assignment', 'ta3lim' ),
);
?>
<div class="ta3lim ta3lim-record">
	<div class="ta3lim-record__head">
		<nav class="ta3lim-record__nav" aria-label="<?php esc_attr_e( 'Students', 'ta3lim' ); ?>">
			<a class="ta3lim-record__back" href="<?php echo esc_url( $args['list_url'] ); ?>" aria-label="<?php esc_attr_e( 'Back to my students', 'ta3lim' ); ?>">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</a>
			<span class="ta3lim-record__arrows">
				<?php if ( $args['prev'] ) : ?>
					<?php /* translators: %s: student name */ ?>
					<a href="<?php echo esc_url( $args['prev']['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Previous student: %s', 'ta3lim' ), $args['prev']['name'] ) ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
				<?php else : ?>
					<span class="is-off" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
				<?php endif; ?>
				<?php if ( $args['next'] ) : ?>
					<?php /* translators: %s: student name */ ?>
					<a href="<?php echo esc_url( $args['next']['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Next student: %s', 'ta3lim' ), $args['next']['name'] ) ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
				<?php else : ?>
					<span class="is-off" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
				<?php endif; ?>
			</span>
		</nav>
		<div class="ta3lim-record__who">
			<?php echo get_avatar( $ta3lim_user->ID, 56, '', '', array( 'class' => 'ta3lim-record__avatar' ) ); ?>
			<div>
				<h1 class="ta3lim-record__name"><?php echo esc_html( $ta3lim_user->display_name ); ?></h1>
				<?php if ( $args['groups'] ) : ?>
					<p class="ta3lim-record__groups"><?php echo esc_html( implode( ' · ', wp_list_pluck( $args['groups'], 'post_title' ) ) ); ?></p>
				<?php endif; ?>
				<form class="ta3lim-record__photo" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php echo ta3lim_form_fields( 'ta3lim_photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
					<input class="screen-reader-text" type="file" id="ta3lim-photo" name="photo" accept="image/jpeg,image/png,image/webp" data-ta3lim-send>
					<label for="ta3lim-photo"><?php echo esc_html( Avatar::url( $ta3lim_user->ID ) ? __( 'Change the photo', 'ta3lim' ) : __( 'Add a photo', 'ta3lim' ) ); ?></label>
					<noscript><button><?php esc_html_e( 'Save', 'ta3lim' ); ?></button></noscript>
					<?php if ( Avatar::own( $ta3lim_user->ID ) ) : ?>
						<button name="remove" value="1"><?php esc_html_e( 'Remove', 'ta3lim' ); ?></button>
					<?php endif; ?>
				</form>
			</div>
		</div>
		<p class="ta3lim-record__sentence"><?php echo esc_html( $args['sentence'] ); ?></p>
		<dl class="ta3lim-record__facts">
			<div><dt><?php esc_html_e( 'Signed up', 'ta3lim' ); ?></dt><dd><?php echo esc_html( ta3lim_date( $ta3lim_user->user_registered ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Last activity', 'ta3lim' ); ?></dt><dd><?php echo esc_html( $args['last'] ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $args['last'] . ' UTC' ) ) : Students::ago( null ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Days in a row', 'ta3lim' ); ?></dt><dd><?php echo (int) $args['streak']; ?></dd></div>
		</dl>
		<?php if ( count( Students::visible_ids( $args['viewer'] ) ) > 1 ) : ?>
			<a class="ta3lim-record__compare" href="<?php echo esc_url( $args['compare'] ); ?>"><?php esc_html_e( 'Compare with another student', 'ta3lim' ); ?></a>
		<?php endif; ?>
	</div>

	<ul class="ta3lim-record__numbers">
		<li class="is-wide">
			<span class="ta3lim-roster__path">
				<span class="ta3lim-roster__now">
					<?php
					echo esc_html( $args['now'] );
					if ( $args['overview']['current'] && '' !== $args['overview']['current']['step'] && ( $args['overview']['started'] || $args['seconds'] ) ) {
						/* translators: %s: lesson or quiz */
						echo '<small>' . esc_html( sprintf( __( 'Next step: %s', 'ta3lim' ), $args['overview']['current']['step'] ) ) . '</small>';
					}
					?>
				</span>
				<strong class="ta3lim-roster__percent"><?php echo (int) $args['progress']; ?> % <small><?php esc_html_e( 'overall', 'ta3lim' ); ?></small></strong>
				<span class="ta3lim-bar" aria-hidden="true"><span style="width:<?php echo (int) $args['progress']; ?>%"></span></span>
			</span>
		</li>
		<li><strong><?php echo esc_html( Activity::words( $args['seconds'] ) ); ?></strong><span><?php esc_html_e( 'time in all', 'ta3lim' ); ?></span></li>
		<li><strong><?php echo esc_html( $args['overview']['total'] ? $args['validated'] . ' / ' . $args['overview']['total'] : '—' ); ?></strong><span><?php esc_html_e( 'themes validated', 'ta3lim' ); ?></span></li>
		<li><strong><?php echo (int) $args['lessons']; ?></strong><span><?php esc_html_e( 'lessons done', 'ta3lim' ); ?></span></li>
		<li><strong><?php echo esc_html( Gradebook::format( $args['average'] ) ); ?></strong><span><?php esc_html_e( 'quiz average', 'ta3lim' ); ?></span></li>
	</ul>

	<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<nav class="ta3lim-record__tabs" aria-label="<?php esc_attr_e( 'Record', 'ta3lim' ); ?>">
		<?php foreach ( $args['tabs'] as $ta3lim_slug => $ta3lim_label ) : ?>
			<a href="<?php echo esc_url( add_query_arg( 'tab', $ta3lim_slug, $args['url'] ) ); ?>" <?php echo $args['tab'] === $ta3lim_slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $ta3lim_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<section class="ta3lim-record__panel">
	<?php
	switch ( $args['tab'] ) :
		case 'summary':
			?>
			<?php if ( $args['modules'] || $args['overview']['extras'] ) : ?>
				<h2><?php esc_html_e( 'Progress by module', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-record__modules">
					<?php
					foreach ( $args['modules'] as $ta3lim_module ) :
						$ta3lim_all     = count( $ta3lim_module['themes'] );
						$ta3lim_ok      = count( wp_list_filter( $ta3lim_module['themes'], array( 'status' => 'validated' ) ) );
						$ta3lim_percent = (int) round( array_sum( wp_list_pluck( $ta3lim_module['themes'], 'percent' ) ) / $ta3lim_all );
						$ta3lim_doing   = wp_list_pluck( wp_list_filter( $ta3lim_module['themes'], array( 'status' => 'in_progress' ) ), 'title' );
						?>
						<li>
							<a class="ta3lim-roster__path" href="<?php echo esc_url( add_query_arg( 'tab', 'path', $args['url'] ) . '#ta3lim-module-' . (int) $ta3lim_module['id'] ); ?>">
								<span class="ta3lim-roster__now">
									<strong><?php echo esc_html( $ta3lim_module['title'] ); ?></strong>
									<small>
										<?php
										/* translators: 1: themes validated, 2: all the themes */
										echo esc_html( sprintf( _n( '%1$d theme validated out of %2$d', '%1$d themes validated out of %2$d', $ta3lim_ok, 'ta3lim' ), $ta3lim_ok, $ta3lim_all ) );
										if ( $ta3lim_doing ) {
											/* translators: %s: themes */
											echo ' · ' . esc_html( sprintf( __( 'in progress: %s', 'ta3lim' ), implode( ', ', array_slice( $ta3lim_doing, 0, 3 ) ) . ( count( $ta3lim_doing ) > 3 ? '…' : '' ) ) );
										}
										?>
									</small>
								</span>
								<strong class="ta3lim-roster__percent"><?php echo (int) $ta3lim_percent; ?> %</strong>
								<span class="ta3lim-bar" aria-hidden="true"><span style="width:<?php echo (int) $ta3lim_percent; ?>%"></span></span>
							</a>
						</li>
					<?php endforeach; ?>
					<?php foreach ( $args['overview']['extras'] as $ta3lim_extra ) : ?>
						<li>
							<a class="ta3lim-roster__path" href="<?php echo esc_url( add_query_arg( 'tab', $ta3lim_extra['tab'], $args['url'] ) ); ?>">
								<span class="ta3lim-roster__now">
									<strong><?php echo esc_html( $ta3lim_extra['title'] ); ?></strong>
									<small><?php echo esc_html( $ta3lim_extra['text'] ); ?></small>
								</span>
								<strong class="ta3lim-roster__percent"><?php echo (int) $ta3lim_extra['percent']; ?> %</strong>
								<span class="ta3lim-bar" aria-hidden="true"><span style="width:<?php echo (int) $ta3lim_extra['percent']; ?>%"></span></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Strong points', 'ta3lim' ); ?></h2>
			<?php if ( $args['strong'] ) : ?>
				<ul class="ta3lim-record__marks">
					<?php foreach ( $args['strong'] as $ta3lim_title => $ta3lim_value ) : ?>
						<li><span><?php echo esc_html( $ta3lim_title ); ?></span><strong class="is-good"><?php echo esc_html( Gradebook::format( $ta3lim_value ) ); ?></strong></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'None yet: no theme with a quiz average of 75 % or more.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<h2><?php esc_html_e( 'To work on', 'ta3lim' ); ?></h2>
			<?php if ( $args['weak'] ) : ?>
				<ul class="ta3lim-record__marks">
					<?php foreach ( $args['weak'] as $ta3lim_title => $ta3lim_value ) : ?>
						<li><span><?php echo esc_html( $ta3lim_title ); ?></span><strong class="is-low"><?php echo esc_html( Gradebook::format( $ta3lim_value ) ); ?></strong></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'No theme under 50 % in the quizzes.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<?php if ( $args['missed'] ) : ?>
				<h2><?php esc_html_e( 'Questions missed several times', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-record__missed">
					<?php
					foreach ( $args['missed'] as $ta3lim_i => $ta3lim_m ) :
						$ta3lim_lessons = isset( $args['quizzes'][ $ta3lim_m['quiz'] ] ) ? $args['quizzes'][ $ta3lim_m['quiz'] ]['lessons'] : array();
						?>
						<li>
							<p><?php echo esc_html( $ta3lim_m['text'] ); ?></p>
							<span>
								<?php
								/* translators: 1: number of times, 2: quiz title */
								echo esc_html( sprintf( _n( 'Missed %1$d time · %2$s', 'Missed %1$d times · %2$s', $ta3lim_m['count'], 'ta3lim' ), $ta3lim_m['count'], $ta3lim_m['title'] ) );
								?>
							</span>
							<?php if ( $ta3lim_lessons ) : ?>
								<details class="ta3lim-revise">
									<summary><?php esc_html_e( 'Suggest a review of this lesson', 'ta3lim' ); ?></summary>
									<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
										<?php echo ta3lim_form_fields( 'ta3lim_coach_send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
										<input type="hidden" name="kind" value="challenge">
										<input type="hidden" name="quiz_id" value="<?php echo (int) $ta3lim_m['quiz']; ?>">
										<input type="hidden" name="tab" value="summary">
										<label for="ta3lim-revise-<?php echo (int) $ta3lim_i; ?>"><?php esc_html_e( 'Lesson to review', 'ta3lim' ); ?></label>
										<select id="ta3lim-revise-<?php echo (int) $ta3lim_i; ?>" name="item_id">
											<?php foreach ( $ta3lim_lessons as $ta3lim_lesson ) : ?>
												<option value="<?php echo (int) $ta3lim_lesson['id']; ?>"><?php echo esc_html( $ta3lim_lesson['title'] ); ?></option>
											<?php endforeach; ?>
										</select>
										<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Send to the student', 'ta3lim' ); ?></button>
									</form>
								</details>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php
			break;

		case 'path':
			if ( ! $args['modules'] ) :
				?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'This student follows no theme yet.', 'ta3lim' ); ?></p>
				<?php
			endif;
			foreach ( $args['modules'] as $ta3lim_module ) :
				?>
				<h2 id="ta3lim-module-<?php echo (int) $ta3lim_module['id']; ?>"><?php echo esc_html( $ta3lim_module['title'] ); ?></h2>
				<ul class="ta3lim-record__themes">
					<?php foreach ( $ta3lim_module['themes'] as $ta3lim_theme ) : ?>
						<li class="ta3lim-theme is-<?php echo esc_attr( $ta3lim_theme['status'] ); ?>">
							<details>
								<summary>
									<span class="ta3lim-theme__top">
										<strong class="ta3lim-theme__title"><?php echo esc_html( $ta3lim_theme['title'] ); ?></strong>
										<span class="ta3lim-theme__state"><?php echo esc_html( $ta3lim_theme['locked'] ? __( 'Locked', 'ta3lim' ) : $ta3lim_states[ $ta3lim_theme['status'] ] ); ?></span>
									</span>
									<span class="ta3lim-bar" role="img" aria-label="<?php echo esc_attr( $ta3lim_theme['percent'] . ' %' ); ?>"><span style="width:<?php echo (int) $ta3lim_theme['percent']; ?>%"></span></span>
									<span class="ta3lim-theme__meta">
										<span><?php echo (int) $ta3lim_theme['percent']; ?> %</span>
										<span><?php echo esc_html( Activity::words( $ta3lim_theme['seconds'] ) ); ?></span>
										<?php if ( $ta3lim_theme['started'] && 'not_started' !== $ta3lim_theme['status'] ) : ?>
											<?php /* translators: %s: date */ ?>
											<span><?php echo esc_html( sprintf( __( 'started %s', 'ta3lim' ), ta3lim_date( $ta3lim_theme['started'] ) ) ); ?></span>
										<?php endif; ?>
										<?php if ( $ta3lim_theme['validated'] ) : ?>
											<?php /* translators: %s: date */ ?>
											<span><?php echo esc_html( sprintf( __( 'validated %s', 'ta3lim' ), ta3lim_date( $ta3lim_theme['validated'] ) ) ); ?></span>
										<?php endif; ?>
									</span>
								</summary>
								<?php if ( $ta3lim_theme['steps'] ) : ?>
									<ol class="ta3lim-theme__steps">
										<?php foreach ( $ta3lim_theme['steps'] as $ta3lim_step ) : ?>
											<li class="<?php echo $ta3lim_step['done'] ? 'is-done' : ( $ta3lim_step['visits'] ? 'is-seen' : 'is-new' ); ?>">
												<span class="ta3lim-theme__step">
													<span class="ta3lim-theme__kind"><?php echo esc_html( $ta3lim_kinds[ $ta3lim_step['kind'] ] ); ?></span>
													<?php echo esc_html( $ta3lim_step['title'] ); ?>
												</span>
												<span class="ta3lim-theme__stepmeta">
													<span><?php echo esc_html( $ta3lim_step['done'] ? __( 'Done', 'ta3lim' ) : ( $ta3lim_step['visits'] ? __( 'Opened', 'ta3lim' ) : __( 'Not opened', 'ta3lim' ) ) ); ?></span>
													<?php if ( $ta3lim_step['visits'] ) : ?>
														<span><?php echo esc_html( Activity::words( $ta3lim_step['seconds'] ) ); ?></span>
														<?php /* translators: %d: number of visits */ ?>
														<span><?php echo esc_html( sprintf( _n( '%d visit', '%d visits', $ta3lim_step['visits'], 'ta3lim' ), $ta3lim_step['visits'] ) ); ?></span>
														<span><?php echo esc_html( Students::ago( $ta3lim_step['last'] ) ); ?></span>
													<?php endif; ?>
												</span>
											</li>
										<?php endforeach; ?>
									</ol>
								<?php endif; ?>
								<?php if ( $ta3lim_theme['locked'] || 'not_started' !== $ta3lim_theme['status'] ) : ?>
									<div class="ta3lim-theme__actions">
										<?php if ( $ta3lim_theme['locked'] ) : ?>
											<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
												<?php echo ta3lim_form_fields( 'ta3lim_theme_unlock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
												<input type="hidden" name="course_id" value="<?php echo (int) $ta3lim_theme['id']; ?>">
												<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Unlock this theme', 'ta3lim' ); ?></button>
												<span><?php esc_html_e( 'The student can open it now, without finishing the themes before it.', 'ta3lim' ); ?></span>
											</form>
										<?php endif; ?>
										<?php if ( 'not_started' !== $ta3lim_theme['status'] ) : ?>
											<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" data-ta3lim-ask="<?php esc_attr_e( 'Start this theme over for this student? Their progress in it is cleared. Their quiz attempts stay in the record.', 'ta3lim' ); ?>">
												<?php echo ta3lim_form_fields( 'ta3lim_theme_reset' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
												<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
												<input type="hidden" name="course_id" value="<?php echo (int) $ta3lim_theme['id']; ?>">
												<button type="submit" class="ta3lim-button ta3lim-button--small ta3lim-button--ghost"><?php esc_html_e( 'Start the theme over', 'ta3lim' ); ?></button>
											</form>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</details>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php
			endforeach;
			break;

		case 'quizzes':
			?>
			<form class="ta3lim-record__extra" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
				<?php echo ta3lim_form_fields( 'ta3lim_extra_time' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
				<label for="ta3lim-extra"><?php esc_html_e( 'Extra time on timed quizzes', 'ta3lim' ); ?></label>
				<span class="ta3lim-record__extra-field">
					<input type="number" id="ta3lim-extra" name="minutes" min="0" max="<?php echo (int) Ta3lim\Quiz::MAX_EXTRA; ?>" inputmode="numeric" value="<?php echo (int) $args['extra']; ?>">
					<span><?php esc_html_e( 'min', 'ta3lim' ); ?></span>
					<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Save', 'ta3lim' ); ?></button>
				</span>
			</form>
			<?php
			if ( ! $args['quizzes'] ) :
				?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'No quiz finished yet.', 'ta3lim' ); ?></p>
				<?php
			endif;
			foreach ( $args['quizzes'] as $ta3lim_quiz ) :
				$ta3lim_last = $ta3lim_quiz['attempts'][0];
				?>
				<article class="ta3lim-quizcard">
					<details>
						<summary>
							<span class="ta3lim-quizcard__top">
								<span>
									<strong><?php echo esc_html( $ta3lim_quiz['title'] ); ?></strong>
									<span class="ta3lim-quizcard__course"><?php echo esc_html( $ta3lim_quiz['course'] ); ?></span>
								</span>
								<span class="ta3lim-quizcard__score <?php echo null !== $ta3lim_last['percent'] && $ta3lim_last['percent'] < Students::LOW ? 'is-low' : ''; ?>"><?php echo esc_html( null === $ta3lim_last['percent'] ? __( 'to grade', 'ta3lim' ) : Gradebook::format( $ta3lim_last['percent'] ) ); ?></span>
							</span>
							<span class="ta3lim-quizcard__meta">
								<?php /* translators: %d: number of attempts */ ?>
								<span><?php echo esc_html( sprintf( _n( '%d attempt', '%d attempts', count( $ta3lim_quiz['attempts'] ), 'ta3lim' ), count( $ta3lim_quiz['attempts'] ) ) ); ?></span>
								<?php /* translators: %s: score */ ?>
								<span><?php echo esc_html( sprintf( __( 'best %s', 'ta3lim' ), Gradebook::format( $ta3lim_quiz['best'] ) ) ); ?></span>
								<?php /* translators: %s: duration */ ?>
								<span><?php echo esc_html( sprintf( __( 'took %s', 'ta3lim' ), Activity::words( $ta3lim_last['duration'] ) ) ); ?></span>
								<?php if ( $ta3lim_last['timed_out'] ) : ?>
									<span class="ta3lim-flag ta3lim-flag--low"><?php esc_html_e( 'ended by the timer', 'ta3lim' ); ?></span>
								<?php elseif ( $ta3lim_last['left'] ) : ?>
									<span class="ta3lim-flag ta3lim-flag--low"><?php esc_html_e( 'left the quiz', 'ta3lim' ); ?></span>
								<?php endif; ?>
								<?php if ( $ta3lim_quiz['waiting'] ) : ?>
									<span class="ta3lim-flag ta3lim-flag--idle"><?php esc_html_e( 'result not published', 'ta3lim' ); ?></span>
								<?php elseif ( 'never' === $ta3lim_quiz['results'] ) : ?>
									<span class="ta3lim-flag"><?php esc_html_e( 'hidden from the student', 'ta3lim' ); ?></span>
								<?php endif; ?>
							</span>
						</summary>
						<?php if ( $ta3lim_quiz['waiting'] ) : ?>
							<form class="ta3lim-quizcard__publish" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
								<?php echo ta3lim_form_fields( 'ta3lim_publish_results' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<input type="hidden" name="quiz_id" value="<?php echo (int) $ta3lim_quiz['id']; ?>">
								<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
								<input type="hidden" name="back" value="<?php echo esc_url( Ta3lim\Students::url( $ta3lim_user->ID, array( 'tab' => 'quizzes' ) ) ); ?>">
								<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Publish the results', 'ta3lim' ); ?></button>
								<span><?php esc_html_e( 'The student sees the score and the correction of the attempts finished so far.', 'ta3lim' ); ?></span>
							</form>
						<?php endif; ?>
						<?php if ( $ta3lim_quiz['attempts'] ) : ?>
							<ol class="ta3lim-quizcard__attempts">
								<?php foreach ( $ta3lim_quiz['attempts'] as $ta3lim_attempt ) : ?>
									<li>
										<span><?php echo esc_html( ta3lim_date( $ta3lim_attempt['date'] ) ); ?></span>
										<strong><?php echo esc_html( null === $ta3lim_attempt['percent'] ? __( 'to grade', 'ta3lim' ) : Gradebook::format( $ta3lim_attempt['percent'] ) ); ?></strong>
										<span><?php echo esc_html( Activity::words( $ta3lim_attempt['duration'] ) ); ?><?php echo $ta3lim_attempt['timed_out'] ? ' · ' . esc_html__( 'timer', 'ta3lim' ) : ''; ?><?php echo $ta3lim_attempt['left'] ? ' · ' . esc_html__( 'left the quiz', 'ta3lim' ) : ''; ?></span>
										<a class="ta3lim-quizcard__copy" href="<?php echo esc_url( Ta3lim\Quiz_Copy::url( $ta3lim_attempt['id'] ) ); ?>" target="_blank"><?php esc_html_e( 'See the copy (PDF)', 'ta3lim' ); ?></a>
									</li>
								<?php endforeach; ?>
							</ol>
						<?php endif; ?>
						<h3><?php esc_html_e( 'Last attempt, question by question', 'ta3lim' ); ?></h3>
						<ol class="ta3lim-quizcard__questions">
							<?php
							$ta3lim_missed = wp_list_pluck( wp_list_filter( $args['missed'], array( 'quiz' => $ta3lim_quiz['id'] ) ), 'qid' );
							foreach ( $ta3lim_quiz['detail'] as $ta3lim_q ) :
								$ta3lim_class = true === $ta3lim_q['result'] ? 'is-right' : ( null === $ta3lim_q['result'] ? 'is-pending' : 'is-wrong' );
								?>
								<li class="<?php echo esc_attr( $ta3lim_class ); ?>">
									<p class="ta3lim-quizcard__q">
										<?php echo esc_html( $ta3lim_q['text'] ); ?>
										<?php if ( in_array( $ta3lim_q['qid'], $ta3lim_missed, true ) ) : ?>
											<span class="ta3lim-flag ta3lim-flag--low"><?php esc_html_e( 'often missed', 'ta3lim' ); ?></span>
										<?php endif; ?>
									</p>
									<p><span class="ta3lim-quizcard__label"><?php esc_html_e( 'Answer given', 'ta3lim' ); ?></span> <?php echo esc_html( $ta3lim_q['given'] ? implode( ' · ', $ta3lim_q['given'] ) : __( 'No answer', 'ta3lim' ) ); ?></p>
									<?php if ( $ta3lim_q['right'] && true !== $ta3lim_q['result'] ) : ?>
										<p><span class="ta3lim-quizcard__label"><?php esc_html_e( 'Right answer', 'ta3lim' ); ?></span> <?php echo esc_html( implode( ' · ', $ta3lim_q['right'] ) ); ?></p>
									<?php endif; ?>
									<span class="ta3lim-quizcard__mark"><?php echo esc_html( true === $ta3lim_q['result'] ? __( 'Right', 'ta3lim' ) : ( null === $ta3lim_q['result'] ? __( 'To grade', 'ta3lim' ) : __( 'Wrong', 'ta3lim' ) ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ol>
					</details>
					<a class="ta3lim-quizcard__last" href="<?php echo esc_url( Ta3lim\Quiz_Copy::url( $ta3lim_last['id'] ) ); ?>" target="_blank"><?php esc_html_e( 'See the last copy (PDF)', 'ta3lim' ); ?></a>
					<?php if ( $ta3lim_quiz['max'] ) : ?>
						<form class="ta3lim-quizcard__retry" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
							<?php echo ta3lim_form_fields( 'ta3lim_quiz_retry' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
							<input type="hidden" name="quiz_id" value="<?php echo (int) $ta3lim_quiz['id']; ?>">
							<?php /* translators: %d: attempts left */ ?>
							<span class="<?php echo $ta3lim_quiz['left'] ? '' : 'is-low'; ?>"><?php echo esc_html( sprintf( _n( '%d attempt left', '%d attempts left', (int) $ta3lim_quiz['left'], 'ta3lim' ), (int) $ta3lim_quiz['left'] ) ); ?></span>
							<button type="submit" class="ta3lim-button ta3lim-button--small ta3lim-button--ghost"><?php esc_html_e( 'Allow one more attempt', 'ta3lim' ); ?></button>
						</form>
					<?php endif; ?>
				</article>
				<?php
			endforeach;
			?>
			<?php if ( $args['tasks'] ) : ?>
				<h2><?php esc_html_e( 'Assignments', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-record__marks ta3lim-record__marks--tasks">
					<?php foreach ( $args['tasks'] as $ta3lim_task ) : ?>
						<li>
							<span>
								<a href="<?php echo esc_url( $ta3lim_task['url'] ); ?>"><?php echo esc_html( $ta3lim_task['title'] ); ?></a>
								<?php /* translators: %s: date */ ?>
								<small><?php echo esc_html( sprintf( __( 'handed in %s', 'ta3lim' ), ta3lim_date( $ta3lim_task['date'] ) ) ); ?></small>
								<?php if ( '' !== $ta3lim_task['feedback'] ) : ?>
									<small class="ta3lim-record__feedback"><?php echo esc_html( $ta3lim_task['feedback'] ); ?></small>
								<?php endif; ?>
							</span>
							<strong><?php echo esc_html( null === $ta3lim_task['grade'] ? __( 'to grade', 'ta3lim' ) : ta3lim_number( $ta3lim_task['grade'] ) . ' / ' . ta3lim_number( $ta3lim_task['points'] ) ); ?></strong>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $args['questions'] ) : ?>
				<h2><?php esc_html_e( 'Questions asked', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-record__asked">
					<?php foreach ( $args['questions'] as $ta3lim_asked ) : ?>
						<li>
							<p><?php echo esc_html( wp_trim_words( $ta3lim_asked['text'], 40 ) ); ?></p>
							<span>
								<span class="ta3lim-flag <?php echo $ta3lim_asked['answered'] ? '' : 'ta3lim-flag--idle'; ?>"><?php echo esc_html( $ta3lim_asked['answered'] ? __( 'Answered', 'ta3lim' ) : __( 'Waiting', 'ta3lim' ) ); ?></span>
								<a href="<?php echo esc_url( $ta3lim_asked['url'] ); ?>"><?php echo esc_html( $ta3lim_asked['where'] ); ?></a>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php
			break;

		case 'activity':
			$ta3lim_cal  = $args['calendar'];
			$ta3lim_days = array();
			$ta3lim_max  = 1;
			for ( $ta3lim_i = 13; $ta3lim_i >= 0; $ta3lim_i-- ) {
				$ta3lim_day                 = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' 12:00 UTC' ) - $ta3lim_i * DAY_IN_SECONDS );
				$ta3lim_days[ $ta3lim_day ] = isset( $ta3lim_cal['days'][ $ta3lim_day ] ) ? $ta3lim_cal['days'][ $ta3lim_day ] : 0;
				$ta3lim_max                 = max( $ta3lim_max, $ta3lim_days[ $ta3lim_day ] );
			}
			$ta3lim_h      = $ta3lim_cal['hours'];
			$ta3lim_moments = array(
				__( 'Morning', 'ta3lim' )   => array_sum( array_slice( $ta3lim_h, 5, 7 ) ),
				__( 'Afternoon', 'ta3lim' ) => array_sum( array_slice( $ta3lim_h, 12, 6 ) ),
				__( 'Evening', 'ta3lim' )   => array_sum( array_slice( $ta3lim_h, 18, 6 ) ),
				__( 'Night', 'ta3lim' )     => array_sum( array_slice( $ta3lim_h, 0, 5 ) ),
			);
			$ta3lim_all = max( 1, array_sum( $ta3lim_h ) );
			?>
			<h2><?php esc_html_e( 'The last 14 days', 'ta3lim' ); ?></h2>
			<ol class="ta3lim-days">
				<?php foreach ( $ta3lim_days as $ta3lim_day => $ta3lim_sec ) : ?>
					<li title="<?php echo esc_attr( date_i18n( get_option( 'date_format' ), strtotime( $ta3lim_day . ' 12:00' ) ) . ' · ' . Activity::words( $ta3lim_sec ) ); ?>">
						<span class="ta3lim-days__bar" style="height:<?php echo (int) round( $ta3lim_sec * 100 / $ta3lim_max ); ?>%"></span>
						<span class="ta3lim-days__label"><?php echo esc_html( date_i18n( 'D', strtotime( $ta3lim_day . ' 12:00' ) ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>
			<h2><?php esc_html_e( 'Usual study times', 'ta3lim' ); ?></h2>
			<?php if ( ! array_sum( $ta3lim_h ) ) : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'No time measured yet.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<ul class="ta3lim-record__marks">
					<?php foreach ( $ta3lim_moments as $ta3lim_label => $ta3lim_sec ) : ?>
						<li><span><?php echo esc_html( $ta3lim_label ); ?></span><strong><?php echo esc_html( round( $ta3lim_sec * 100 / $ta3lim_all ) . ' %' ); ?></strong></li>
					<?php endforeach; ?>
					<li><span><?php esc_html_e( 'Weekend', 'ta3lim' ); ?></span><strong><?php echo esc_html( round( $ta3lim_cal['weekend'] * 100 / $ta3lim_all ) . ' %' ); ?></strong></li>
				</ul>
			<?php endif; ?>
			<p class="ta3lim-record__note"><?php esc_html_e( 'Only active time counts: the page in front, and a scroll, a tap or a video playing in the last minute.', 'ta3lim' ); ?></p>
			<?php
			break;

		case 'notes':
			?>
			<form class="ta3lim-coach" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
				<?php echo ta3lim_form_fields( 'ta3lim_note_add' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
				<label class="ta3lim-coach__title" for="ta3lim-note"><?php esc_html_e( 'A note for the instructors', 'ta3lim' ); ?></label>
				<textarea id="ta3lim-note" name="body" rows="3" maxlength="<?php echo (int) Coaching::MAX_TEXT; ?>" required></textarea>
				<p class="ta3lim-record__note"><?php esc_html_e( 'Only the instructors of this student can read it, never the student.', 'ta3lim' ); ?></p>
				<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Add the note', 'ta3lim' ); ?></button>
			</form>
			<h2><?php esc_html_e( 'Notes', 'ta3lim' ); ?></h2>
			<?php if ( ! $args['notes'] ) : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'No note yet.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<ul class="ta3lim-sent">
					<?php foreach ( $args['notes'] as $ta3lim_row ) : ?>
						<li>
							<p class="ta3lim-sent__body"><?php echo nl2br( esc_html( $ta3lim_row->body ) ); ?></p>
							<span class="ta3lim-sent__meta">
								<span><?php echo esc_html( get_the_author_meta( 'display_name', (int) $ta3lim_row->author_id ) ); ?></span>
								<span><?php echo esc_html( ta3lim_date( $ta3lim_row->created_at ) ); ?></span>
								<?php if ( (int) $ta3lim_row->author_id === $args['viewer'] || current_user_can( 'manage_ta3lim' ) ) : ?>
									<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" data-ta3lim-ask="<?php esc_attr_e( 'Delete this note?', 'ta3lim' ); ?>">
										<?php echo ta3lim_form_fields( 'ta3lim_note_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
										<input type="hidden" name="id" value="<?php echo (int) $ta3lim_row->id; ?>">
										<button type="submit" class="ta3lim-linkbutton"><?php esc_html_e( 'Delete', 'ta3lim' ); ?></button>
									</form>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Record log', 'ta3lim' ); ?></h2>
			<?php if ( ! $args['log'] ) : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'Nothing yet.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<ol class="ta3lim-log">
					<?php foreach ( $args['log'] as $ta3lim_row ) : ?>
						<li>
							<span><?php echo esc_html( Coaching::log_text( $ta3lim_row ) ); ?></span>
							<time datetime="<?php echo esc_attr( gmdate( 'c', strtotime( $ta3lim_row->created_at . ' UTC' ) ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $ta3lim_row->created_at . ' UTC' ) ) ); ?></time>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<p class="ta3lim-record__note"><?php esc_html_e( 'The instructors of this student see who opened the record and what was done from it.', 'ta3lim' ); ?></p>
			<?php
			break;

		case 'messages':
			$ta3lim_badges = Coaching::badges();
			$ta3lim_steps  = array();
			foreach ( $args['modules'] as $ta3lim_module ) {
				foreach ( $ta3lim_module['themes'] as $ta3lim_theme ) {
					if ( $ta3lim_theme['steps'] && ! $ta3lim_theme['locked'] ) {
						$ta3lim_steps[ $ta3lim_theme['title'] ] = $ta3lim_theme['steps'];
					}
				}
			}
			?>
			<form class="ta3lim-coach" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
				<?php echo ta3lim_form_fields( 'ta3lim_coach_send' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
				<?php /* translators: %s: student name */ ?>
				<h2 class="ta3lim-coach__title"><?php echo esc_html( sprintf( __( 'Write to %s', 'ta3lim' ), $ta3lim_user->display_name ) ); ?></h2>
				<fieldset class="ta3lim-coach__kind">
					<legend class="screen-reader-text"><?php esc_html_e( 'What you send', 'ta3lim' ); ?></legend>
					<label class="ta3lim-chip"><input type="radio" name="kind" value="message" checked><span><?php esc_html_e( 'A message', 'ta3lim' ); ?></span></label>
					<label class="ta3lim-chip"><input type="radio" name="kind" value="challenge"><span><?php esc_html_e( 'A challenge', 'ta3lim' ); ?></span></label>
				</fieldset>
				<p class="ta3lim-coach__fills">
					<?php foreach ( Coaching::encouragements() as $ta3lim_words ) : ?>
						<button type="button" class="ta3lim-fill" data-ta3lim-fill="<?php echo esc_attr( $ta3lim_words ); ?>"><?php echo esc_html( $ta3lim_words ); ?></button>
					<?php endforeach; ?>
				</p>
				<label class="screen-reader-text" for="ta3lim-body"><?php esc_html_e( 'Your message', 'ta3lim' ); ?></label>
				<textarea id="ta3lim-body" name="body" rows="4" maxlength="<?php echo (int) Coaching::MAX_TEXT; ?>" placeholder="<?php esc_attr_e( 'Your message', 'ta3lim' ); ?>"></textarea>
				<div class="ta3lim-coach__challenge">
					<label for="ta3lim-step"><?php esc_html_e( 'Step to do (optional)', 'ta3lim' ); ?></label>
					<select id="ta3lim-step" name="item_id">
						<option value="0"><?php esc_html_e( 'None', 'ta3lim' ); ?></option>
						<?php foreach ( $ta3lim_steps as $ta3lim_title => $ta3lim_list ) : ?>
							<optgroup label="<?php echo esc_attr( $ta3lim_title ); ?>">
								<?php foreach ( $ta3lim_list as $ta3lim_step ) : ?>
									<option value="<?php echo (int) $ta3lim_step['id']; ?>"><?php echo esc_html( $ta3lim_step['title'] ); ?></option>
								<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
					<label for="ta3lim-due"><?php esc_html_e( 'By (optional)', 'ta3lim' ); ?></label>
					<input type="date" id="ta3lim-due" name="due" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
				</div>
				<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Send', 'ta3lim' ); ?></button>
			</form>

			<form class="ta3lim-coach" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
				<?php echo ta3lim_form_fields( 'ta3lim_badge_give' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
				<h2 class="ta3lim-coach__title"><?php esc_html_e( 'Give a badge', 'ta3lim' ); ?></h2>
				<fieldset class="ta3lim-badges">
					<legend class="screen-reader-text"><?php esc_html_e( 'Badge', 'ta3lim' ); ?></legend>
					<?php foreach ( $ta3lim_badges as $ta3lim_key => $ta3lim_badge ) : ?>
						<label class="ta3lim-badges__pick">
							<input type="radio" name="badge" value="<?php echo esc_attr( $ta3lim_key ); ?>" required>
							<span class="ta3lim-medal"><?php echo Coaching::badge_svg( $ta3lim_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered by wp_kses. ?></span>
							<span><?php echo esc_html( $ta3lim_badge['label'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<label for="ta3lim-word"><?php esc_html_e( 'A word with it (optional)', 'ta3lim' ); ?></label>
				<input type="text" id="ta3lim-word" name="body" maxlength="300">
				<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Give the badge', 'ta3lim' ); ?></button>
			</form>

			<h2><?php esc_html_e( 'Already sent', 'ta3lim' ); ?></h2>
			<?php if ( ! $args['sent'] ) : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'Nothing sent to this student yet.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<?php echo ta3lim_template( 'coach-list', array( 'rows' => $args['sent'], 'for' => 'instructor' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
			<?php
			break;

		default:
			/**
			 * A tab added with the ta3lim_student_tabs filter.
			 *
			 * @param int $user_id Student.
			 */
			do_action( 'ta3lim_student_tab_' . $args['tab'], (int) $ta3lim_user->ID );
	endswitch;
	?>
	</section>

	<form class="ta3lim-record__export" method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
		<?php echo ta3lim_form_fields( 'ta3lim_record_csv' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="student" value="<?php echo (int) $ta3lim_user->ID; ?>">
		<button type="submit" class="ta3lim-button ta3lim-button--small ta3lim-button--ghost"><?php esc_html_e( 'Export the record (CSV)', 'ta3lim' ); ?></button>
		<label><input type="checkbox" name="names" value="1"> <?php esc_html_e( 'With the full name', 'ta3lim' ); ?></label>
		<?php /* translators: 1: student number, 2: initials */ ?>
		<p class="ta3lim-record__note"><?php echo esc_html( sprintf( __( 'Without it, the file says “Student %1$d (%2$s)”.', 'ta3lim' ), (int) $ta3lim_user->ID, Coaching::initials( $ta3lim_user->display_name ) ) ); ?></p>
	</form>
</div>
