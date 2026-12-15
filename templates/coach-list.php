<?php
/**
 * Messages, challenges and badges from the instructors: in the student record
 * (what was sent) and in the student's dashboard (what they received).
 *
 * Override: yourtheme/ta3lim/coach-list.php
 *
 * @package Ta3lim
 * @var array $args rows (objects of Ta3lim\Coaching), for (instructor or student).
 */

defined( 'ABSPATH' ) || exit;

use Ta3lim\Coaching;

$ta3lim_badges  = Coaching::badges();
$ta3lim_student = 'student' === $args['for'];
?>
<ul class="ta3lim-sent">
	<?php
	foreach ( $args['rows'] as $ta3lim_row ) :
		$ta3lim_kind = $ta3lim_row->kind;
		?>
		<li class="ta3lim-sent__item is-<?php echo esc_attr( $ta3lim_kind ); ?><?php echo 'challenge' === $ta3lim_kind && $ta3lim_row->done_at ? ' is-done' : ''; ?>">
			<?php if ( 'badge' === $ta3lim_kind ) : ?>
				<p class="ta3lim-sent__badge">
					<span class="ta3lim-badge"><?php echo Coaching::badge_svg( $ta3lim_row->extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered by wp_kses. ?></span>
					<strong><?php echo esc_html( isset( $ta3lim_badges[ $ta3lim_row->extra ] ) ? $ta3lim_badges[ $ta3lim_row->extra ]['label'] : $ta3lim_row->extra ); ?></strong>
				</p>
			<?php elseif ( 'challenge' === $ta3lim_kind ) : ?>
				<span class="ta3lim-flag <?php echo $ta3lim_row->done_at ? '' : 'ta3lim-flag--idle'; ?>"><?php echo esc_html( $ta3lim_row->done_at ? __( 'Challenge met', 'ta3lim' ) : __( 'Challenge', 'ta3lim' ) ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== (string) $ta3lim_row->body ) : ?>
				<p class="ta3lim-sent__body"><?php echo nl2br( esc_html( $ta3lim_row->body ) ); ?></p>
			<?php endif; ?>
			<?php if ( 'challenge' === $ta3lim_kind && ( $ta3lim_row->item_id || $ta3lim_row->extra ) ) : ?>
				<p class="ta3lim-sent__todo">
					<?php if ( $ta3lim_row->item_id && get_post( (int) $ta3lim_row->item_id ) ) : ?>
						<a href="<?php echo esc_url( get_permalink( (int) $ta3lim_row->item_id ) ); ?>"><?php echo esc_html( get_the_title( (int) $ta3lim_row->item_id ) ); ?></a>
					<?php endif; ?>
					<?php if ( $ta3lim_row->extra ) : ?>
						<?php /* translators: %s: date */ ?>
						<span><?php echo esc_html( sprintf( __( 'by %s', 'ta3lim' ), date_i18n( get_option( 'date_format' ), strtotime( $ta3lim_row->extra . ' 12:00' ) ) ) ); ?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<span class="ta3lim-sent__meta">
				<?php if ( $ta3lim_student ) : ?>
					<span><?php echo esc_html( get_the_author_meta( 'display_name', (int) $ta3lim_row->author_id ) ); ?></span>
				<?php else : ?>
					<span><?php echo esc_html( $ta3lim_row->read_at ? __( 'Seen', 'ta3lim' ) : __( 'Not seen yet', 'ta3lim' ) ); ?></span>
				<?php endif; ?>
				<span><?php echo esc_html( ta3lim_date( $ta3lim_row->created_at ) ); ?></span>
			</span>
			<?php if ( $ta3lim_student && 'challenge' === $ta3lim_kind && ! $ta3lim_row->done_at ) : ?>
				<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
					<?php echo ta3lim_form_fields( 'ta3lim_challenge_done' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="id" value="<?php echo (int) $ta3lim_row->id; ?>">
					<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Done!', 'ta3lim' ); ?></button>
				</form>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
