<?php
/**
 * Learning path of a course category ([ta3lim_path]).
 *
 * Override: yourtheme/ta3lim/path.php
 *
 * @package Ta3lim
 * @var array $args term, steps (course, state, percent, after), done.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_term  = $args['term'];
$ta3lim_steps = $args['steps'];
$ta3lim_total = count( $ta3lim_steps );
$ta3lim_icons = array(
	'done'   => '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	'locked' => '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2.5" fill="currentColor"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" fill="none" stroke="currentColor" stroke-width="2.4"/></svg>',
);
$ta3lim_state_labels = array(
	'done'    => __( 'Completed', 'ta3lim' ),
	'current' => __( 'Next up', 'ta3lim' ),
	'open'    => __( 'Open', 'ta3lim' ),
	'locked'  => __( 'Locked', 'ta3lim' ),
);
// Full screen, the page has no other title.
$ta3lim_tag = Ta3lim\App_Page::is_app() ? 'h1' : 'h2';
?>
<section class="ta3lim ta3lim-path" aria-labelledby="ta3lim-path-<?php echo (int) $ta3lim_term->term_id; ?>">
	<header class="ta3lim-path__head" style="view-transition-name: ta3lim-module-<?php echo (int) $ta3lim_term->term_id; ?>">
		<p class="ta3lim-path__kicker"><?php esc_html_e( 'Learning path', 'ta3lim' ); ?></p>
		<<?php echo esc_attr( $ta3lim_tag ); ?> class="ta3lim-path__title" id="ta3lim-path-<?php echo (int) $ta3lim_term->term_id; ?>"><?php echo esc_html( $ta3lim_term->name ); ?></<?php echo esc_attr( $ta3lim_tag ); ?>>
		<?php if ( $ta3lim_term->description ) : ?>
			<p class="ta3lim-path__intro"><?php echo esc_html( $ta3lim_term->description ); ?></p>
		<?php endif; ?>
		<?php if ( $ta3lim_total ) : ?>
			<p class="ta3lim-path__count">
				<?php
				/* translators: 1: courses completed, 2: number of courses */
				echo esc_html( sprintf( _n( '%1$d of %2$d course completed', '%1$d of %2$d courses completed', $ta3lim_total, 'ta3lim' ), $args['done'], $ta3lim_total ) );
				?>
			</p>
			<div class="ta3lim-path__bar" aria-hidden="true"><span style="width:<?php echo esc_attr( round( $args['done'] * 100 / $ta3lim_total ) ); ?>%"></span></div>
		<?php endif; ?>
	</header>

	<?php if ( ! $ta3lim_total ) : ?>
		<p class="ta3lim-muted"><?php esc_html_e( 'No courses in this path yet.', 'ta3lim' ); ?></p>
	<?php else : ?>
		<ol class="ta3lim-path__list">
			<?php foreach ( $ta3lim_steps as $ta3lim_n => $ta3lim_step ) : ?>
				<?php
				$ta3lim_course = $ta3lim_step['course'];
				$ta3lim_state  = $ta3lim_step['state'];
				if ( 'done' === $ta3lim_state ) {
					$ta3lim_note = __( 'Completed', 'ta3lim' );
				} elseif ( 'locked' === $ta3lim_state ) {
					/* translators: %s: title of the course to finish first */
					$ta3lim_note = $ta3lim_step['after'] ? sprintf( __( 'Opens after “%s”', 'ta3lim' ), get_the_title( $ta3lim_step['after'] ) ) : __( 'Complete the required courses first.', 'ta3lim' );
				} elseif ( $ta3lim_step['percent'] > 0 ) {
					/* translators: %d: percent of the course done */
					$ta3lim_note = sprintf( __( '%d%% done', 'ta3lim' ), $ta3lim_step['percent'] );
				} else {
					$ta3lim_note = 'current' === $ta3lim_state ? __( 'Start here', 'ta3lim' ) : '';
				}
				?>
				<li class="ta3lim-path__step is-<?php echo esc_attr( $ta3lim_state ); ?>"<?php echo 'current' === $ta3lim_state ? ' aria-current="step"' : ''; ?> style="--i: <?php echo (int) $ta3lim_n; ?>"
					<?php if ( get_current_user_id() ) : ?>
						data-ta3lim-track="course-<?php echo (int) $ta3lim_course->ID; ?>" data-state="<?php echo esc_attr( $ta3lim_state ); ?>"
					<?php endif; ?>>
					<span class="ta3lim-path__node">
						<?php
						if ( isset( $ta3lim_icons[ $ta3lim_state ] ) ) {
							echo $ta3lim_icons[ $ta3lim_state ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG above.
						} else {
							echo (int) ( $ta3lim_n + 1 );
						}
						?>
					</span>
					<span class="ta3lim-path__body">
						<a class="ta3lim-path__link" href="<?php echo esc_url( get_permalink( $ta3lim_course ) ); ?>">
							<span class="screen-reader-text"><?php echo esc_html( $ta3lim_state_labels[ $ta3lim_state ] . ', '); ?></span><?php echo esc_html( get_the_title( $ta3lim_course ) ); ?>
						</a>
						<?php if ( '' !== $ta3lim_note ) : ?>
							<span class="ta3lim-path__note"><?php echo esc_html( $ta3lim_note ); ?></span>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
</section>
