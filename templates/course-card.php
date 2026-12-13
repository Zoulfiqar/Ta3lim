<?php
/**
 * One course in the catalog.
 *
 * Override: yourtheme/ta3lim/course-card.php
 *
 * @package Ta3lim
 * @var array $args course (WP_Post).
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_course  = $args['course'];
$ta3lim_id      = (int) $ta3lim_course->ID;
$ta3lim_user    = get_current_user_id();
$ta3lim_count   = count( ta3lim_course_items( $ta3lim_id ) );
$ta3lim_levels  = ta3lim_levels();
$ta3lim_level   = get_post_meta( $ta3lim_id, '_ta3lim_level', true );
$ta3lim_joined  = Ta3lim\Enrollment::is_enrolled( $ta3lim_user, $ta3lim_id );
$ta3lim_percent = $ta3lim_joined ? Ta3lim\Progress::percent( $ta3lim_user, $ta3lim_id ) : 0;
?>
<article class="ta3lim-card ta3lim-course-card">
	<a class="ta3lim-course-card__image" href="<?php echo esc_url( get_permalink( $ta3lim_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail( $ta3lim_id ) ) : ?>
			<?php echo get_the_post_thumbnail( $ta3lim_id, 'medium_large' ); ?>
		<?php else : ?>
			<span class="ta3lim-course-card__placeholder"><?php echo esc_html( mb_substr( get_the_title( $ta3lim_id ), 0, 1 ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="ta3lim-course-card__body">
		<?php if ( $ta3lim_level && isset( $ta3lim_levels[ $ta3lim_level ] ) ) : ?>
			<span class="ta3lim-tag"><?php echo esc_html( $ta3lim_levels[ $ta3lim_level ] ); ?></span>
		<?php endif; ?>
		<h3 class="ta3lim-course-card__title"><a href="<?php echo esc_url( get_permalink( $ta3lim_id ) ); ?>"><?php echo esc_html( get_the_title( $ta3lim_id ) ); ?></a></h3>
		<?php if ( ta3lim_show( 'author' ) ) : ?>
			<p class="ta3lim-muted"><?php echo esc_html( get_the_author_meta( 'display_name', $ta3lim_course->post_author ) ); ?></p>
		<?php endif; ?>
		<?php
		if ( ta3lim_option( 'reviews' ) && ta3lim_show( 'reviews' ) ) {
			$ta3lim_rating = Ta3lim\Reviews::stats( $ta3lim_id );
			if ( $ta3lim_rating['count'] ) {
				echo '<p class="ta3lim-course-card__rating">' . Ta3lim\Reviews::stars( $ta3lim_rating['avg'], $ta3lim_rating['count'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
		?>
		<?php if ( has_excerpt( $ta3lim_id ) ) : ?>
			<p class="ta3lim-course-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt( $ta3lim_id ), 22 ) ); ?></p>
		<?php endif; ?>
		<div class="ta3lim-course-card__footer">
			<?php if ( $ta3lim_joined ) : ?>
				<div class="ta3lim-progress ta3lim-progress--small"><span style="width: <?php echo (int) $ta3lim_percent; ?>%"></span></div>
				<span>
					<?php
					/* translators: %d: percent */
					echo esc_html( sprintf( __( '%d%% complete', 'ta3lim' ), $ta3lim_percent ) );
					?>
				</span>
			<?php else : ?>
				<span>
					<?php
					/* translators: %d: number of steps */
					echo esc_html( sprintf( _n( '%d step', '%d steps', $ta3lim_count, 'ta3lim' ), $ta3lim_count ) );
					?>
				</span>
				<strong><?php esc_html_e( 'Free', 'ta3lim' ); ?></strong>
			<?php endif; ?>
		</div>
	</div>
</article>
