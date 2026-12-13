<?php
/**
 * Module catalogue ([ta3lim_modules]).
 *
 * Override: yourtheme/ta3lim/modules.php
 *
 * @package Ta3lim
 * @var array $args cards: term, url, total, done, percent, state, next.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_badges = array(
	'start'    => __( 'Start', 'ta3lim' ),
	'continue' => __( 'Continue', 'ta3lim' ),
	'done'     => __( 'Completed', 'ta3lim' ),
	'soon'     => __( 'Coming soon', 'ta3lim' ),
);
?>
<section class="ta3lim ta3lim-modules">
	<?php if ( ! $args['cards'] ) : ?>
		<p class="ta3lim-muted"><?php esc_html_e( 'No modules yet. Each course category becomes a module here.', 'ta3lim' ); ?></p>
	<?php else : ?>
		<ul class="ta3lim-modules__list">
			<?php foreach ( $args['cards'] as $ta3lim_i => $ta3lim_card ) : ?>
				<?php
				$ta3lim_term  = $ta3lim_card['term'];
				$ta3lim_state = $ta3lim_card['state'];
				$ta3lim_tag   = 'soon' === $ta3lim_state || '' === $ta3lim_card['url'] ? 'div' : 'a';
				?>
				<li class="ta3lim-module is-<?php echo esc_attr( $ta3lim_state ); ?>" style="--i: <?php echo (int) $ta3lim_i; ?>">
					<<?php echo esc_html( $ta3lim_tag ); ?> class="ta3lim-module__card"<?php echo 'a' === $ta3lim_tag ? ' href="' . esc_url( $ta3lim_card['url'] ) . '"' : ' aria-disabled="true"'; ?> style="view-transition-name: ta3lim-module-<?php echo (int) $ta3lim_term->term_id; ?>">
						<span class="ta3lim-module__top">
							<span class="ta3lim-module__name"><?php echo esc_html( $ta3lim_term->name ); ?></span>
							<span class="ta3lim-module__badge">
								<?php if ( 'done' === $ta3lim_state ) : ?>
									<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
								<?php endif; ?>
								<?php echo esc_html( $ta3lim_badges[ $ta3lim_state ] ); ?>
							</span>
						</span>
						<?php if ( 'soon' !== $ta3lim_state ) : ?>
							<span class="ta3lim-module__meta">
								<?php
								/* translators: %d: number of courses in the module */
								echo esc_html( sprintf( _n( '%d course', '%d courses', $ta3lim_card['total'], 'ta3lim' ), $ta3lim_card['total'] ) );
								?>
								<?php if ( $ta3lim_card['percent'] > 0 ) : ?>
									<span class="ta3lim-module__percent">
										<?php
										/* translators: %d: percent of the module done */
										echo esc_html( sprintf( __( '%d%% done', 'ta3lim' ), $ta3lim_card['percent'] ) );
										?>
									</span>
								<?php endif; ?>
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
					</<?php echo esc_html( $ta3lim_tag ); ?>>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
