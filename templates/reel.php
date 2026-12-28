<?php
/**
 * Video lesson full screen ("Reel"): swipe up for the next lesson.
 *
 * Override: yourtheme/ta3lim/reel.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Reel::data().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_lesson = $args['lesson'];
$ta3lim_source = $args['source'];
$ta3lim_course = (int) $args['course_id'];
$ta3lim_total  = count( $args['lessons'] );
$ta3lim_after  = (int) $args['after'];
$ta3lim_files  = array_filter( array_map( 'absint', (array) get_post_meta( $ta3lim_lesson->ID, '_ta3lim_files', true ) ) );
$ta3lim_text   = has_excerpt( $ta3lim_lesson ) ? get_the_excerpt( $ta3lim_lesson ) : '';
?>
<div class="ta3lim ta3lim-reel<?php echo $args['vertical'] ? ' is-vertical' : ''; ?>" data-ta3lim-reel
	data-kind="<?php echo esc_attr( $ta3lim_source['kind'] ); ?>"
	data-lesson="<?php echo (int) $ta3lim_lesson->ID; ?>"
	data-done="<?php echo $args['complete'] ? '1' : '0'; ?>"
	data-enrolled="<?php echo $args['enrolled'] ? '1' : '0'; ?>"
	data-next="<?php echo $args['next'] ? esc_url( get_permalink( $args['next'] ) ) : ''; ?>"
	data-next-open="<?php echo $args['next_open'] ? '1' : '0'; ?>"
	data-prev="<?php echo $args['prev'] ? esc_url( get_permalink( $args['prev'] ) ) : ''; ?>"
	style="view-transition-name: ta3lim-item-<?php echo (int) $ta3lim_lesson->ID; ?>">

	<div class="ta3lim-reel__stage" data-ta3lim-reel-stage>
		<div class="ta3lim-reel__backdrop" aria-hidden="true"></div>
		<div class="ta3lim-reel__player">
			<?php if ( 'file' === $ta3lim_source['kind'] ) : ?>
				<video class="ta3lim-reel__media" data-ta3lim-media src="<?php echo esc_url( $ta3lim_source['src'] ); ?>"<?php echo has_post_thumbnail( $ta3lim_lesson ) ? ' poster="' . esc_url( get_the_post_thumbnail_url( $ta3lim_lesson, 'large' ) ) . '"' : ''; ?> playsinline preload="metadata"></video>
			<?php else : ?>
				<iframe class="ta3lim-reel__media" data-ta3lim-media src="<?php echo esc_url( $ta3lim_source['src'] ); ?>" title="<?php echo esc_attr( get_the_title( $ta3lim_lesson ) ); ?>" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
			<?php endif; ?>
		</div>
		<?php // Over the video: a tap pauses, a swipe changes lesson. ?>
		<button type="button" class="ta3lim-reel__surface" data-ta3lim-reel-surface aria-label="<?php esc_attr_e( 'Pause or play the video', 'ta3lim' ); ?>"></button>
	</div>

	<ol class="ta3lim-reel__segments" aria-hidden="true">
		<?php foreach ( $args['lessons'] as $ta3lim_id ) : ?>
			<?php
			$ta3lim_state = (int) $ta3lim_id === (int) $ta3lim_lesson->ID ? 'is-current' : ( in_array( (int) $ta3lim_id, array_map( 'intval', $args['done'] ), true ) ? 'is-done' : '' );
			?>
			<li class="<?php echo esc_attr( $ta3lim_state ); ?>"><span<?php echo 'is-current' === $ta3lim_state ? ' data-ta3lim-reel-fill' : ''; ?>></span></li>
		<?php endforeach; ?>
	</ol>

	<a class="ta3lim-reel__back" href="<?php echo esc_url( get_permalink( $ta3lim_course ) ); ?>">
		<span aria-hidden="true">‹ </span><?php echo esc_html( get_the_title( $ta3lim_course ) ); ?>
		<span class="ta3lim-reel__count">
			<?php
			/* translators: 1: number of the lesson, 2: number of lessons */
			echo esc_html( sprintf( __( 'Lesson %1$d/%2$d', 'ta3lim' ), $args['position'], $ta3lim_total ) );
			?>
		</span>
	</a>

	<div class="ta3lim-reel__caption" data-ta3lim-reel-caption>
		<h1 class="ta3lim-reel__title"><?php echo esc_html( get_the_title( $ta3lim_lesson ) ); ?></h1>
		<?php if ( '' !== $ta3lim_text ) : ?>
			<p class="ta3lim-reel__text"><?php echo esc_html( $ta3lim_text ); ?></p>
		<?php endif; ?>
	</div>

	<div class="ta3lim-reel__tools">
		<button type="button" class="ta3lim-reel__tool" data-ta3lim-reel-sound aria-pressed="false" aria-label="<?php esc_attr_e( 'Sound', 'ta3lim' ); ?>">
			<svg class="ta3lim-reel__icon-off" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z" fill="currentColor"/><path d="M17 9l4 6M21 9l-4 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
			<svg class="ta3lim-reel__icon-on" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z" fill="currentColor"/><path d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
		</button>
		<button type="button" class="ta3lim-reel__tool" data-ta3lim-reel-notes aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'Notes and files', 'ta3lim' ); ?>">
			<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="5" y="3.5" width="14" height="17" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9 9h6M9 13h6M9 17h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
		</button>
		<?php if ( $args['prev'] ) : ?>
			<button type="button" class="ta3lim-reel__tool ta3lim-reel__step" data-ta3lim-reel-go="prev" aria-label="<?php esc_attr_e( 'Previous lesson', 'ta3lim' ); ?>">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 15l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
		<?php endif; ?>
		<button type="button" class="ta3lim-reel__tool ta3lim-reel__step" data-ta3lim-reel-go="next" aria-label="<?php esc_attr_e( 'Next lesson', 'ta3lim' ); ?>">
			<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
	</div>

	<div class="ta3lim-reel__time" data-ta3lim-reel-time hidden>
		<span class="ta3lim-reel__clock" data-ta3lim-reel-clock aria-hidden="true">0:00</span>
		<button type="button" class="ta3lim-reel__skip" data-ta3lim-reel-skip="-10" aria-label="<?php esc_attr_e( 'Back 10 seconds', 'ta3lim' ); ?>">
			<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M5 5v5h5M5.5 10a7.5 7.5 0 1 1-1 4.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg> 10 s
		</button>
		<button type="button" class="ta3lim-reel__skip" data-ta3lim-reel-skip="10" aria-label="<?php esc_attr_e( 'Forward 10 seconds', 'ta3lim' ); ?>">
			10 s <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M19 5v5h-5M18.5 10a7.5 7.5 0 1 0 1 4.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
		<div class="ta3lim-reel__scrub" data-ta3lim-reel-scrub role="slider" tabindex="0" aria-label="<?php esc_attr_e( 'Position in the video', 'ta3lim' ); ?>" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0"><span class="ta3lim-reel__track"><i></i></span><b></b></div>
	</div>

	<p class="ta3lim-reel__hint" data-ta3lim-reel-hint hidden>
		<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 15l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
		<?php echo $args['next'] ? esc_html__( 'Swipe up for the next lesson', 'ta3lim' ) : esc_html__( 'Swipe up to finish', 'ta3lim' ); ?>
	</p>

	<p class="ta3lim-reel__toast" data-ta3lim-reel-toast role="status" aria-live="polite"></p>

	<div class="ta3lim-reel__end" data-ta3lim-reel-end hidden tabindex="-1">
		<div class="ta3lim-reel__card">
			<?php if ( $args['missing'] ) : ?>
				<p class="ta3lim-reel__card-title">
					<?php
					/* translators: %d: number of lessons not watched yet */
					echo esc_html( sprintf( _n( '%d lesson of this course is still to watch.', '%d lessons of this course are still to watch.', $args['missing'], 'ta3lim' ), $args['missing'] ) );
					?>
				</p>
			<?php elseif ( $ta3lim_after && 'quiz' === ta3lim_item_kind( $ta3lim_after ) ) : ?>
				<p class="ta3lim-reel__card-title"><?php esc_html_e( 'You have watched the lessons.', 'ta3lim' ); ?></p>
				<a class="ta3lim-button ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $ta3lim_after ) ); ?>"><?php esc_html_e( 'Take the course quiz', 'ta3lim' ); ?></a>
			<?php elseif ( $ta3lim_after ) : ?>
				<p class="ta3lim-reel__card-title"><?php echo esc_html( get_the_title( $ta3lim_after ) ); ?></p>
				<a class="ta3lim-button ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $ta3lim_after ) ); ?>"><?php esc_html_e( 'Continue', 'ta3lim' ); ?></a>
			<?php else : ?>
				<p class="ta3lim-reel__card-title"><?php esc_html_e( 'You have watched the lessons.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<a class="ta3lim-button<?php echo $args['missing'] ? '' : ' ta3lim-button--ghost'; ?> ta3lim-button--wide" href="<?php echo esc_url( get_permalink( $ta3lim_course ) ); ?>"><?php esc_html_e( 'Back to the course', 'ta3lim' ); ?></a>
		</div>
	</div>

	<dialog class="ta3lim-reel__notes" data-ta3lim-reel-dialog aria-labelledby="ta3lim-reel-notes-title">
		<div class="ta3lim-reel__sheet">
			<h2 id="ta3lim-reel-notes-title"><?php echo esc_html( get_the_title( $ta3lim_lesson ) ); ?></h2>
			<div class="ta3lim-lesson__content"><?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the post content. ?></div>
			<?php if ( $ta3lim_files ) : ?>
				<ul class="ta3lim-files">
					<?php foreach ( $ta3lim_files as $ta3lim_file ) : ?>
						<?php $ta3lim_url = wp_get_attachment_url( $ta3lim_file ); ?>
						<?php if ( $ta3lim_url ) : ?>
							<li><a href="<?php echo esc_url( $ta3lim_url ); ?>" download><?php echo esc_html( get_the_title( $ta3lim_file ) ); ?></a></li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $args['enrolled'] && ! $args['complete'] ) : ?>
				<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" data-ta3lim-reel-complete>
					<?php echo ta3lim_form_fields( 'ta3lim_complete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="item_id" value="<?php echo (int) $ta3lim_lesson->ID; ?>">
					<button type="submit" class="ta3lim-button ta3lim-button--wide"><?php esc_html_e( 'Mark as complete and continue', 'ta3lim' ); ?></button>
				</form>
			<?php endif; ?>
			<p><a href="<?php echo esc_url( add_query_arg( 'reel', '0', get_permalink( $ta3lim_lesson ) ) ); ?>"><?php esc_html_e( 'Open the full lesson page (questions, files)', 'ta3lim' ); ?></a></p>
			<button type="button" class="ta3lim-button ta3lim-button--ghost ta3lim-button--wide" data-ta3lim-reel-close><?php esc_html_e( 'Close', 'ta3lim' ); ?></button>
		</div>
	</dialog>
</div>
