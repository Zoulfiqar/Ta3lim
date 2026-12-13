<?php
/**
 * Closes the learning layout: previous and next steps.
 *
 * Override: yourtheme/ta3lim/learning-end.php
 *
 * @package Ta3lim
 * @var array $args around (previous ID, next ID), access, locked.
 */

defined( 'ABSPATH' ) || exit;

list( $ta3lim_prev, $ta3lim_next ) = $args['around'];
?>
		<?php if ( $args['access'] && ! $args['locked'] && ( $ta3lim_prev || $ta3lim_next ) ) : ?>
			<nav class="ta3lim-pager" aria-label="<?php esc_attr_e( 'Course steps', 'ta3lim' ); ?>">
				<?php if ( $ta3lim_prev ) : ?>
					<a class="ta3lim-pager__prev" href="<?php echo esc_url( get_permalink( $ta3lim_prev ) ); ?>">
						<small><?php esc_html_e( 'Previous', 'ta3lim' ); ?></small>
						<?php echo esc_html( get_the_title( $ta3lim_prev ) ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $ta3lim_next ) : ?>
					<a class="ta3lim-pager__next" href="<?php echo esc_url( get_permalink( $ta3lim_next ) ); ?>">
						<small><?php esc_html_e( 'Next', 'ta3lim' ); ?></small>
						<?php echo esc_html( get_the_title( $ta3lim_next ) ); ?>
					</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	</div>
</div></div>
