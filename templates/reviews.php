<?php
/**
 * Reviews of a course: average, list and form.
 *
 * Override: yourtheme/ta3lim/reviews.php
 *
 * @package Ta3lim
 * @var array $args course_id, stats.
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_course  = (int) $args['course_id'];
$ta3lim_stats   = $args['stats'];
$ta3lim_user    = get_current_user_id();
$ta3lim_list    = Ta3lim\Reviews::for_course( $ta3lim_course, 30 );
$ta3lim_mine    = $ta3lim_user ? Ta3lim\Reviews::user_review( $ta3lim_user, $ta3lim_course ) : null;
$ta3lim_can     = Ta3lim\Reviews::can_review( $ta3lim_user, $ta3lim_course );
$ta3lim_current = $ta3lim_mine ? Ta3lim\Reviews::rating( $ta3lim_mine->comment_ID ) : 5;
?>
<section class="ta3lim-reviews" id="ta3lim-reviews">
	<h2><?php esc_html_e( 'Reviews', 'ta3lim' ); ?></h2>
	<?php if ( $ta3lim_stats['count'] ) : ?>
		<p class="ta3lim-reviews__summary">
			<strong><?php echo esc_html( number_format_i18n( $ta3lim_stats['avg'], 1 ) ); ?></strong>
			<?php echo Ta3lim\Reviews::stars( $ta3lim_stats['avg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="ta3lim-muted">
				<?php
				/* translators: %d: number of reviews */
				echo esc_html( sprintf( _n( '%d review', '%d reviews', $ta3lim_stats['count'], 'ta3lim' ), $ta3lim_stats['count'] ) );
				?>
			</span>
		</p>
	<?php elseif ( ! $ta3lim_can ) : ?>
		<p class="ta3lim-muted"><?php esc_html_e( 'No reviews yet.', 'ta3lim' ); ?></p>
	<?php endif; ?>

	<?php if ( $ta3lim_can ) : ?>
		<details class="ta3lim-reviews__form" <?php echo $ta3lim_mine ? '' : 'open'; ?>>
			<summary><?php echo $ta3lim_mine ? esc_html__( 'Edit my review', 'ta3lim' ) : esc_html__( 'Rate this course', 'ta3lim' ); ?></summary>
			<?php if ( $ta3lim_mine && '1' !== (string) $ta3lim_mine->comment_approved ) : ?>
				<p class="ta3lim-muted"><?php esc_html_e( 'Your review is waiting for approval.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" class="ta3lim-form">
				<?php echo ta3lim_form_fields( 'ta3lim_course_review' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="course_id" value="<?php echo (int) $ta3lim_course; ?>">
				<fieldset class="ta3lim-rate">
					<legend><?php esc_html_e( 'Your rating', 'ta3lim' ); ?></legend>
					<?php for ( $ta3lim_i = 5; $ta3lim_i >= 1; $ta3lim_i-- ) : ?>
						<input type="radio" id="ta3lim-rate-<?php echo (int) $ta3lim_i; ?>" name="rating" value="<?php echo (int) $ta3lim_i; ?>" <?php checked( $ta3lim_current, $ta3lim_i ); ?>>
						<label for="ta3lim-rate-<?php echo (int) $ta3lim_i; ?>" title="<?php echo esc_attr( $ta3lim_i ); ?>">
							<span class="screen-reader-text">
								<?php
								/* translators: %d: rating */
								echo esc_html( sprintf( _n( '%d star', '%d stars', $ta3lim_i, 'ta3lim' ), $ta3lim_i ) );
								?>
							</span>
						</label>
					<?php endfor; ?>
				</fieldset>
				<label for="ta3lim-review-text"><?php esc_html_e( 'A few words (optional)', 'ta3lim' ); ?></label>
				<textarea id="ta3lim-review-text" class="ta3lim-input" name="review" rows="3" maxlength="3000"><?php echo $ta3lim_mine ? esc_textarea( $ta3lim_mine->comment_content ) : ''; ?></textarea>
				<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Publish my review', 'ta3lim' ); ?></button>
			</form>
		</details>
	<?php endif; ?>

	<?php foreach ( $ta3lim_list as $ta3lim_review ) : ?>
		<article class="ta3lim-message ta3lim-review">
			<?php echo get_avatar( (int) $ta3lim_review->user_id, 36 ); ?>
			<div>
				<p class="ta3lim-message__head">
					<strong><?php echo esc_html( $ta3lim_review->comment_author ); ?></strong>
					<?php echo Ta3lim\Reviews::stars( Ta3lim\Reviews::rating( $ta3lim_review->comment_ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="ta3lim-muted"><?php echo esc_html( ta3lim_date( $ta3lim_review->comment_date_gmt ) ); ?></span>
				</p>
				<?php if ( $ta3lim_review->comment_content ) : ?>
					<div class="ta3lim-message__text"><?php echo wp_kses_post( wpautop( esc_html( $ta3lim_review->comment_content ) ) ); ?></div>
				<?php endif; ?>
			</div>
		</article>
	<?php endforeach; ?>
</section>
