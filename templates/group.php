<?php
/**
 * A group seen as a whole, for its instructors: themes, questions to go over, activity, students.
 *
 * Override: yourtheme/ta3lim/group.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Group_Board::board().
 */

defined( 'ABSPATH' ) || exit;

use Ta3lim\Activity;
use Ta3lim\Gradebook;
use Ta3lim\Students;

$ta3lim_avg = $args['averages'];
?>
<div class="ta3lim ta3lim-record ta3lim-board">
	<div class="ta3lim-record__head">
		<nav class="ta3lim-record__nav" aria-label="<?php esc_attr_e( 'Students', 'ta3lim' ); ?>">
			<a class="ta3lim-record__back" href="<?php echo esc_url( $args['list_url'] ); ?>" aria-label="<?php esc_attr_e( 'Back to my students', 'ta3lim' ); ?>">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</a>
		</nav>
		<p class="ta3lim-board__kicker"><?php esc_html_e( 'Group', 'ta3lim' ); ?></p>
		<h1 class="ta3lim-record__name"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( $args['trainers'] ) : ?>
			<?php /* translators: %s: names of the instructors */ ?>
			<p class="ta3lim-record__groups"><?php echo esc_html( sprintf( __( 'Followed by %s', 'ta3lim' ), wp_sprintf_l( '%l', $args['trainers'] ) ) ); ?></p>
		<?php endif; ?>
		<p class="ta3lim-record__sentence"><?php echo esc_html( $args['sentence'] ); ?></p>
	</div>

	<?php if ( $args['count'] ) : ?>
		<ul class="ta3lim-record__numbers">
			<li><strong><?php echo (int) $ta3lim_avg['progress']; ?> %</strong><span><?php esc_html_e( 'average progress', 'ta3lim' ); ?></span></li>
			<li><strong><?php echo (int) $args['active']; ?> / <?php echo (int) $args['count']; ?></strong><span>
				<?php
				/* translators: %d: number of days */
				echo esc_html( sprintf( __( 'active in the last %d days', 'ta3lim' ), Students::INACTIVE ) );
				?>
			</span></li>
			<li><strong><?php echo esc_html( Gradebook::format( $ta3lim_avg['average'] ) ); ?></strong><span><?php esc_html_e( 'quiz average', 'ta3lim' ); ?></span></li>
			<li><strong><?php echo esc_html( Activity::words( (int) $ta3lim_avg['seconds'] ) ); ?></strong><span><?php esc_html_e( 'time per student', 'ta3lim' ); ?></span></li>
		</ul>
	<?php endif; ?>

	<section class="ta3lim-record__panel">
		<?php if ( ! $args['count'] ) : ?>
			<p class="ta3lim-record__none"><?php esc_html_e( 'This group has no students yet. An administrator adds them in Ta3lim > Students > Groups.', 'ta3lim' ); ?></p>
		<?php else : ?>

			<h2><?php esc_html_e( 'Theme by theme', 'ta3lim' ); ?></h2>
			<p class="ta3lim-board__legend" aria-hidden="true">
				<span><i class="is-done"></i><?php esc_html_e( 'validated', 'ta3lim' ); ?></span>
				<span><i class="is-doing"></i><?php esc_html_e( 'in progress', 'ta3lim' ); ?></span>
				<span><i></i><?php esc_html_e( 'not started', 'ta3lim' ); ?></span>
			</p>
			<?php
			foreach ( $args['modules'] as $ta3lim_module => $ta3lim_themes ) :
				// Themes nobody has opened yet fit in one line: the cards stay for what the group is doing.
				$ta3lim_idle   = array();
				$ta3lim_themes = array_filter(
					$ta3lim_themes,
					static function ( $t ) use ( &$ta3lim_idle ) {
						if ( $t['validated'] || $t['in_progress'] ) {
							return true;
						}
						$ta3lim_idle[] = $t['title'];
						return false;
					}
				);
				?>
				<?php if ( count( $args['modules'] ) > 1 ) : ?>
					<h3 class="ta3lim-board__module"><?php echo esc_html( $ta3lim_module ); ?></h3>
				<?php endif; ?>
				<?php if ( $ta3lim_themes ) : ?>
				<ul class="ta3lim-board__themes">
					<?php
					foreach ( $ta3lim_themes as $ta3lim_t ) :
						$ta3lim_seen = max( 1, $ta3lim_t['seen'] );
						/* translators: 1: validated, 2: in progress, 3: not started */
						$ta3lim_said = sprintf( __( '%1$d validated, %2$d in progress, %3$d not started', 'ta3lim' ), $ta3lim_t['validated'], $ta3lim_t['in_progress'], $ta3lim_t['not_started'] );
						?>
						<li>
							<span class="ta3lim-board__top">
								<strong><?php echo esc_html( $ta3lim_t['title'] ); ?></strong>
								<?php if ( null !== $ta3lim_t['average'] ) : ?>
									<span class="ta3lim-board__score <?php echo $ta3lim_t['average'] < Students::LOW ? 'is-low' : ''; ?>">
										<?php echo esc_html( Gradebook::format( $ta3lim_t['average'] ) ); ?>
										<?php /* translators: %d: number of students */ ?>
										<small><?php echo esc_html( sprintf( _n( 'quiz, %d student', 'quiz, %d students', $ta3lim_t['scored'], 'ta3lim' ), $ta3lim_t['scored'] ) ); ?></small>
									</span>
								<?php endif; ?>
							</span>
							<span class="ta3lim-stack" role="img" aria-label="<?php echo esc_attr( $ta3lim_said ); ?>">
								<span class="is-done" style="width:<?php echo esc_attr( round( $ta3lim_t['validated'] * 100 / $ta3lim_seen, 2 ) ); ?>%"></span>
								<span class="is-doing" style="width:<?php echo esc_attr( round( $ta3lim_t['in_progress'] * 100 / $ta3lim_seen, 2 ) ); ?>%"></span>
							</span>
							<span class="ta3lim-board__counts">
								<span><?php echo esc_html( $ta3lim_said ); ?></span>
								<?php if ( $ta3lim_t['time'] ) : ?>
									<?php /* translators: %s: duration */ ?>
									<span><?php echo esc_html( sprintf( __( '%s each on average', 'ta3lim' ), Activity::words( $ta3lim_t['time'] ) ) ); ?></span>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>
				<?php if ( $ta3lim_idle ) : ?>
					<?php /* translators: %s: list of themes */ ?>
					<p class="ta3lim-board__idle"><?php echo esc_html( sprintf( __( 'Not opened by anyone yet: %s.', 'ta3lim' ), wp_sprintf_l( '%l', $ta3lim_idle ) ) ); ?></p>
				<?php endif; ?>
			<?php endforeach; ?>

			<h2><?php esc_html_e( 'Strong points of the group', 'ta3lim' ); ?></h2>
			<?php if ( $args['strong'] ) : ?>
				<ul class="ta3lim-record__marks">
					<?php foreach ( $args['strong'] as $ta3lim_t ) : ?>
						<li><span><?php echo esc_html( $ta3lim_t['title'] ); ?></span><strong class="is-good"><?php echo esc_html( Gradebook::format( $ta3lim_t['average'] ) ); ?></strong></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'None yet: no theme with a group quiz average of 75 % or more.', 'ta3lim' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'To go over together', 'ta3lim' ); ?></h2>
			<?php if ( $args['weak'] ) : ?>
				<ul class="ta3lim-record__marks">
					<?php foreach ( $args['weak'] as $ta3lim_t ) : ?>
						<li><span><?php echo esc_html( $ta3lim_t['title'] ); ?></span><strong class="is-low"><?php echo esc_html( Gradebook::format( $ta3lim_t['average'] ) ); ?></strong></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $args['missed'] ) : ?>
				<ul class="ta3lim-record__missed ta3lim-board__missed">
					<?php foreach ( $args['missed'] as $ta3lim_m ) : ?>
						<li>
							<p><?php echo esc_html( $ta3lim_m['text'] ); ?></p>
							<span>
								<?php
								/* translators: 1: students who missed it, 2: students who took the quiz */
								echo '<strong>' . esc_html( sprintf( _n( '%1$d of %2$d student missed it', '%1$d of %2$d students missed it', $ta3lim_m['takers'], 'ta3lim' ), $ta3lim_m['students'], $ta3lim_m['takers'] ) ) . '</strong>';
								?>
								<span><?php echo esc_html( $ta3lim_m['title'] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( ! $args['weak'] ) : ?>
				<p class="ta3lim-record__none"><?php esc_html_e( 'Nothing stands out: no theme under 50 % and no question missed by several students.', 'ta3lim' ); ?></p>
			<?php endif; ?>

			<?php if ( $args['watch'] ) : ?>
				<h2><?php esc_html_e( 'To keep an eye on', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-board__watch">
					<?php foreach ( $args['watch'] as $ta3lim_s ) : ?>
						<li>
							<a href="<?php echo esc_url( $ta3lim_s['url'] ); ?>">
								<?php echo get_avatar( $ta3lim_s['id'], 32, '', '', array( 'class' => 'ta3lim-roster__avatar' ) ); ?>
								<strong><?php echo esc_html( $ta3lim_s['user']->display_name ); ?></strong>
								<span>
									<?php if ( $ta3lim_s['inactive'] ) : ?>
										<?php /* translators: %s: today, yesterday, 5 days ago */ ?>
										<span class="ta3lim-flag ta3lim-flag--idle"><?php echo esc_html( $ta3lim_s['last'] ? sprintf( __( 'seen %s', 'ta3lim' ), Students::ago( $ta3lim_s['last'] ) ) : __( 'no visit yet', 'ta3lim' ) ); ?></span>
									<?php endif; ?>
									<?php if ( $ta3lim_s['struggling'] ) : ?>
										<?php /* translators: %s: average */ ?>
										<span class="ta3lim-flag ta3lim-flag--low"><?php echo esc_html( sprintf( __( 'quizzes %s', 'ta3lim' ), Gradebook::format( $ta3lim_s['average'] ) ) ); ?></span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<h2><?php esc_html_e( 'The last 14 days', 'ta3lim' ); ?></h2>
			<?php
			$ta3lim_max = max( 1, max( wp_list_pluck( $args['days'], 'seconds' ) ) );
			?>
			<ol class="ta3lim-days">
				<?php foreach ( $args['days'] as $ta3lim_day => $ta3lim_d ) : ?>
					<?php /* translators: 1: date, 2: duration, 3: number of students */ ?>
					<li title="<?php echo esc_attr( sprintf( _n( '%1$s: %2$s, %3$d student', '%1$s: %2$s, %3$d students', $ta3lim_d['students'], 'ta3lim' ), wp_date( get_option( 'date_format' ), strtotime( $ta3lim_day . ' 12:00 UTC' ) ), Activity::words( $ta3lim_d['seconds'] ), $ta3lim_d['students'] ) ); ?>">
						<span class="ta3lim-days__bar" style="height:<?php echo (int) round( $ta3lim_d['seconds'] * 100 / $ta3lim_max ); ?>%"></span>
						<span class="ta3lim-days__label"><?php echo esc_html( wp_date( 'D', strtotime( $ta3lim_day . ' 12:00 UTC' ) ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>

			<h2><?php esc_html_e( 'The students', 'ta3lim' ); ?></h2>
			<?php /* translators: %d: average progress in percent */ ?>
			<p class="ta3lim-board__note"><span class="ta3lim-board__tick" aria-hidden="true"></span><?php echo esc_html( sprintf( __( 'The small mark is the group average (%d %%).', 'ta3lim' ), (int) $ta3lim_avg['progress'] ) ); ?></p>
			<ul class="ta3lim-board__students">
				<?php foreach ( $args['students'] as $ta3lim_s ) : ?>
					<li>
						<a href="<?php echo esc_url( $ta3lim_s['url'] ); ?>">
							<?php echo get_avatar( $ta3lim_s['id'], 36, '', '', array( 'class' => 'ta3lim-roster__avatar' ) ); ?>
							<span class="ta3lim-board__who">
								<strong><?php echo esc_html( $ta3lim_s['user']->display_name ); ?></strong>
								<span class="ta3lim-bar ta3lim-bar--marked" aria-hidden="true">
									<span style="width:<?php echo (int) $ta3lim_s['progress']; ?>%"></span>
									<i style="left:<?php echo (int) $ta3lim_avg['progress']; ?>%"></i>
								</span>
								<span class="ta3lim-board__meta">
									<?php /* translators: %d: progress in percent */ ?>
									<span><?php echo esc_html( sprintf( __( '%d %% done', 'ta3lim' ), $ta3lim_s['progress'] ) ); ?></span>
									<span><?php echo esc_html( Activity::words( $ta3lim_s['seconds'] ) ); ?></span>
									<?php /* translators: %s: average */ ?>
									<span><?php echo esc_html( sprintf( __( 'quizzes %s', 'ta3lim' ), Gradebook::format( $ta3lim_s['average'] ) ) ); ?></span>
								</span>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $args['count'] > 1 ) : ?>
				<form class="ta3lim-coach ta3lim-board__compare" method="get" action="<?php echo esc_url( $args['compare_url'] ); ?>">
					<h2 class="ta3lim-coach__title"><?php esc_html_e( 'Compare two students', 'ta3lim' ); ?></h2>
					<?php
					// The address may already carry the view and the group (plain permalinks): keep them as fields.
					wp_parse_str( (string) wp_parse_url( $args['compare_url'], PHP_URL_QUERY ), $ta3lim_keep );
					foreach ( $ta3lim_keep as $ta3lim_k => $ta3lim_v ) :
						?>
						<input type="hidden" name="<?php echo esc_attr( $ta3lim_k ); ?>" value="<?php echo esc_attr( $ta3lim_v ); ?>">
					<?php endforeach; ?>
					<?php foreach ( array( 'a', 'b' ) as $ta3lim_i => $ta3lim_side ) : ?>
						<label>
							<span><?php echo esc_html( 0 === $ta3lim_i ? __( 'First student', 'ta3lim' ) : __( 'Second student', 'ta3lim' ) ); ?></span>
							<select name="<?php echo esc_attr( $ta3lim_side ); ?>">
								<?php foreach ( $args['students'] as $ta3lim_j => $ta3lim_s ) : ?>
									<option value="<?php echo (int) $ta3lim_s['id']; ?>" <?php selected( $ta3lim_j, $ta3lim_i ); ?>><?php echo esc_html( $ta3lim_s['user']->display_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endforeach; ?>
					<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Compare', 'ta3lim' ); ?></button>
				</form>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $args['others'] ) : ?>
			<h2><?php esc_html_e( 'My other groups', 'ta3lim' ); ?></h2>
			<ul class="ta3lim-board__groups">
				<?php foreach ( $args['others'] as $ta3lim_g ) : ?>
					<li><a href="<?php echo esc_url( $ta3lim_g['url'] ); ?>"><strong><?php echo esc_html( $ta3lim_g['title'] ); ?></strong>
						<?php /* translators: %d: number of students */ ?>
						<span><?php echo esc_html( sprintf( _n( '%d student', '%d students', $ta3lim_g['count'], 'ta3lim' ), $ta3lim_g['count'] ) ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
</div>
