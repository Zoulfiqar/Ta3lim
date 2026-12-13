<?php
/**
 * Module catalogue ([ta3lim_modules]): the module in progress in a large card,
 * then the others in a grid.
 *
 * Override: yourtheme/ta3lim/modules.php
 *
 * @package Ta3lim
 * @var array $args resume (a card or null), cards: term, url, total, done, percent, state, next, step.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_badges = array(
	'start'    => __( 'Start', 'ta3lim' ),
	'continue' => __( 'Continue', 'ta3lim' ),
	'done'     => __( 'Completed', 'ta3lim' ),
	'soon'     => __( 'Coming soon', 'ta3lim' ),
);
$ta3lim_resume = $args['resume'];
?>
<section class="ta3lim ta3lim-modules">
	<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( ! $args['cards'] && ! $ta3lim_resume ) : ?>
		<?php if ( ! empty( $args['restricted'] ) && ! is_user_logged_in() ) : ?>
			<p class="ta3lim-modules__empty"><?php esc_html_e( 'Log in to see your modules.', 'ta3lim' ); ?> <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Log in', 'ta3lim' ); ?></a></p>
		<?php elseif ( ! empty( $args['restricted'] ) ) : ?>
			<p class="ta3lim-modules__empty"><?php esc_html_e( 'You have no modules yet. Ask the person in charge to enroll you.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<p class="ta3lim-muted"><?php esc_html_e( 'No modules yet. Each course category becomes a module here.', 'ta3lim' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $ta3lim_resume ) : ?>
		<?php
		$ta3lim_term = $ta3lim_resume['term'];
		$ta3lim_step = $ta3lim_resume['step'];
		?>
		<a class="ta3lim-modules__resume" href="<?php echo esc_url( $ta3lim_resume['url'] ); ?>" style="view-transition-name: ta3lim-module-<?php echo (int) $ta3lim_term->term_id; ?>">
			<span class="ta3lim-modules__kicker"><?php esc_html_e( 'Pick up where you left off', 'ta3lim' ); ?></span>
			<span class="ta3lim-modules__name"><?php echo esc_html( $ta3lim_term->name ); ?></span>
			<?php if ( $ta3lim_resume['next'] ) : ?>
				<span class="ta3lim-modules__where">
					<?php
					/* translators: %s: title of the course in progress */
					echo esc_html( sprintf( __( 'Current course: %s', 'ta3lim' ), get_the_title( $ta3lim_resume['next'] ) ) );
					if ( $ta3lim_step && $ta3lim_step['position'] ) {
						/* translators: 1: number of the lesson, 2: number of lessons */
						echo ' · ' . esc_html( sprintf( __( 'Lesson %1$d of %2$d', 'ta3lim' ), $ta3lim_step['position'], $ta3lim_step['total'] ) );
					} elseif ( $ta3lim_step && 'quiz' === $ta3lim_step['kind'] ) {
						echo ' · ' . esc_html__( 'Quiz', 'ta3lim' );
					}
					?>
				</span>
			<?php endif; ?>
			<span class="ta3lim-module__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $ta3lim_resume['percent']; ?>" aria-label="<?php echo esc_attr( $ta3lim_term->name ); ?>">
				<span style="--p: <?php echo esc_attr( $ta3lim_resume['percent'] / 100 ); ?>"></span>
			</span>
			<span class="ta3lim-modules__percent">
				<?php
				/* translators: %d: percent of the module done */
				echo esc_html( sprintf( __( '%d%% of the module', 'ta3lim' ), $ta3lim_resume['percent'] ) );
				?>
			</span>
		</a>
	<?php endif; ?>

	<?php if ( $args['cards'] ) : ?>
		<ul class="ta3lim-modules__list">
			<?php foreach ( $args['cards'] as $ta3lim_i => $ta3lim_card ) : ?>
				<?php
				$ta3lim_term  = $ta3lim_card['term'];
				$ta3lim_state = $ta3lim_card['state'];
				$ta3lim_tag   = 'soon' === $ta3lim_state || '' === $ta3lim_card['url'] ? 'div' : 'a';
				?>
				<li class="ta3lim-module is-<?php echo esc_attr( $ta3lim_state ); ?><?php echo empty( $ta3lim_card['preview'] ) ? '' : ' is-preview'; ?>" style="--i: <?php echo (int) $ta3lim_i + ( $ta3lim_resume ? 1 : 0 ); ?>">
					<<?php echo esc_html( $ta3lim_tag ); ?> class="ta3lim-module__card"<?php echo 'a' === $ta3lim_tag ? ' href="' . esc_url( $ta3lim_card['url'] ) . '"' : ' aria-disabled="true"'; ?> style="view-transition-name: ta3lim-module-<?php echo (int) $ta3lim_term->term_id; ?>">
						<?php if ( ! empty( $ta3lim_card['preview'] ) ) : ?>
							<span class="ta3lim-module__preview" title="<?php esc_attr_e( 'You are not enrolled in this module: you see it as a preview.', 'ta3lim' ); ?>"><?php esc_html_e( 'Preview', 'ta3lim' ); ?></span>
						<?php endif; ?>
						<span class="ta3lim-module__name"><?php echo esc_html( $ta3lim_term->name ); ?></span>
						<?php if ( 'soon' !== $ta3lim_state ) : ?>
							<span class="ta3lim-module__meta">
								<?php
								/* translators: %d: number of courses in the module */
								echo esc_html( sprintf( _n( '%d course', '%d courses', $ta3lim_card['total'], 'ta3lim' ), $ta3lim_card['total'] ) );
								?>
								<span class="ta3lim-module__percent">
									<?php
									/* translators: %d: percent of the module done */
									echo esc_html( sprintf( __( '%d%%', 'ta3lim' ), $ta3lim_card['percent'] ) );
									?>
								</span>
							</span>
							<span class="ta3lim-module__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $ta3lim_card['percent']; ?>" aria-label="<?php echo esc_attr( $ta3lim_term->name ); ?>">
								<span style="--p: <?php echo esc_attr( $ta3lim_card['percent'] / 100 ); ?>"></span>
							</span>
							<?php if ( 'continue' === $ta3lim_state && $ta3lim_card['next'] ) : ?>
								<span class="ta3lim-module__next">
									<?php
									/* translators: %s: title of the next course */
									echo esc_html( sprintf( __( 'Up next: “%s”', 'ta3lim' ), get_the_title( $ta3lim_card['next'] ) ) );
									?>
								</span>
							<?php endif; ?>
						<?php elseif ( $ta3lim_term->description ) : ?>
							<span class="ta3lim-module__meta"><?php echo esc_html( $ta3lim_term->description ); ?></span>
						<?php endif; ?>
						<span class="ta3lim-module__badge">
							<?php if ( 'done' === $ta3lim_state ) : ?>
								<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?php endif; ?>
							<?php echo esc_html( $ta3lim_badges[ $ta3lim_state ] ); ?>
						</span>
					</<?php echo esc_html( $ta3lim_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
