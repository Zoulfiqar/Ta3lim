<?php
/**
 * Course catalog ([ta3lim_courses]).
 *
 * Override: yourtheme/ta3lim/courses.php
 *
 * @package Ta3lim
 * @var array $args query, page, search, category, filters, categories.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_query = $args['query'];
?>
<div class="ta3lim ta3lim-catalog">
	<?php if ( $args['filters'] ) : ?>
		<form class="ta3lim-filters" method="get" role="search">
			<input class="ta3lim-input" type="search" name="ta3lim_s" value="<?php echo esc_attr( $args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search a course', 'ta3lim' ); ?>" aria-label="<?php esc_attr_e( 'Search a course', 'ta3lim' ); ?>">
			<?php if ( $args['categories'] && ! is_wp_error( $args['categories'] ) ) : ?>
				<select class="ta3lim-input" name="ta3lim_cat" aria-label="<?php esc_attr_e( 'Category', 'ta3lim' ); ?>">
					<option value=""><?php esc_html_e( 'All categories', 'ta3lim' ); ?></option>
					<?php foreach ( $args['categories'] as $ta3lim_term ) : ?>
						<option value="<?php echo esc_attr( $ta3lim_term->slug ); ?>" <?php selected( $args['category'], $ta3lim_term->slug ); ?>><?php echo esc_html( $ta3lim_term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Search', 'ta3lim' ); ?></button>
		</form>
	<?php endif; ?>

	<?php if ( ! $ta3lim_query->have_posts() ) : ?>
		<p class="ta3lim-muted"><?php esc_html_e( 'No courses found.', 'ta3lim' ); ?></p>
	<?php else : ?>
		<div class="ta3lim-grid">
			<?php
			foreach ( $ta3lim_query->posts as $ta3lim_course ) {
				echo ta3lim_template( 'course-card', array( 'course' => $ta3lim_course ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
		<?php if ( $ta3lim_query->max_num_pages > 1 ) : ?>
			<nav class="ta3lim-pagination">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'ta3lim_page', '%#%' ),
							'format'  => '',
							'current' => $args['page'],
							'total'   => $ta3lim_query->max_num_pages,
						)
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
