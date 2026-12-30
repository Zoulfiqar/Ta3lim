<?php
/**
 * Curriculum list: topics with their lessons and quizzes.
 *
 * Override: yourtheme/ta3lim/curriculum.php
 *
 * @package Ta3lim
 * @var array $args course_id, done (int[]), current (int), open (bool).
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_course_id = (int) $args['course_id'];
$ta3lim_done      = isset( $args['done'] ) ? (array) $args['done'] : array();
$ta3lim_current   = isset( $args['current'] ) ? (int) $args['current'] : 0;
$ta3lim_user      = get_current_user_id();
$ta3lim_manager   = ta3lim_can_manage_course( $ta3lim_course_id );
$ta3lim_enrolled  = Ta3lim\Enrollment::is_enrolled( $ta3lim_user, $ta3lim_course_id );
$ta3lim_visible   = ta3lim_course_items( $ta3lim_course_id, ! $ta3lim_manager );
$ta3lim_seq       = get_post_meta( $ta3lim_course_id, '_ta3lim_sequential', true ) && ! $ta3lim_manager && ! ta3lim_is_reader( $ta3lim_course_id );
// The instructors of the team open the lessons; the quizzes stay for the students.
$ta3lim_reader    = ta3lim_is_reader( $ta3lim_course_id );
$ta3lim_blocked   = false;
$ta3lim_next_set  = false;
$ta3lim_topics    = ta3lim_curriculum( $ta3lim_course_id );
$ta3lim_reel      = Ta3lim\Reel::course_on( $ta3lim_course_id );
$ta3lim_n         = 0;

if ( ! $ta3lim_topics || ! $ta3lim_visible ) {
	echo '<p class="ta3lim-muted">' . esc_html__( 'The curriculum is being prepared.', 'ta3lim' ) . '</p>';
	return;
}
?>
<div class="ta3lim-curriculum">
	<?php
	foreach ( $ta3lim_topics as $ta3lim_topic ) :
		$ta3lim_items = array();
		foreach ( (array) ( isset( $ta3lim_topic['items'] ) ? $ta3lim_topic['items'] : array() ) as $ta3lim_item ) {
			$ta3lim_id = isset( $ta3lim_item['id'] ) ? (int) $ta3lim_item['id'] : 0;
			if ( in_array( $ta3lim_id, $ta3lim_visible, true ) ) {
				$ta3lim_items[] = $ta3lim_id;
			}
		}
		if ( ! $ta3lim_items ) {
			continue;
		}
		$ta3lim_has_current = in_array( $ta3lim_current, $ta3lim_items, true );
		?>
		<?php
		// One step only: its own line, without a heading to unfold that says the same thing.
		$ta3lim_single = 1 === count( $ta3lim_items );
		if ( $ta3lim_single ) :
			?>
		<div class="ta3lim-topic ta3lim-topic--single">
		<?php else : ?>
		<details class="ta3lim-topic" <?php echo ( ! empty( $args['open'] ) || $ta3lim_has_current ) ? 'open' : ''; ?>>
			<summary>
				<span class="ta3lim-topic__title"><?php echo esc_html( isset( $ta3lim_topic['title'] ) ? $ta3lim_topic['title'] : '' ); ?></span>
				<span class="ta3lim-topic__count">
					<?php
					/* translators: %d: number of steps */
					echo esc_html( sprintf( _n( '%d step', '%d steps', count( $ta3lim_items ), 'ta3lim' ), count( $ta3lim_items ) ) );
					?>
				</span>
			</summary>
		<?php endif; ?>
			<?php if ( ! empty( $ta3lim_topic['summary'] ) ) : ?>
				<p class="ta3lim-topic__summary"><?php echo esc_html( $ta3lim_topic['summary'] ); ?></p>
			<?php endif; ?>
			<ol class="ta3lim-items">
				<?php
				foreach ( $ta3lim_items as $ta3lim_id ) :
					$ta3lim_kind     = ta3lim_item_kind( $ta3lim_id );
					$ta3lim_is_quiz  = 'quiz' === $ta3lim_kind;
					$ta3lim_is_done  = in_array( $ta3lim_id, $ta3lim_done, true );
					$ta3lim_preview  = 'lesson' === $ta3lim_kind && get_post_meta( $ta3lim_id, '_ta3lim_preview', true );
					$ta3lim_opens    = $ta3lim_enrolled ? Ta3lim\Drip::opens_at( $ta3lim_user, $ta3lim_id ) : 0;
					$ta3lim_left     = $ta3lim_enrolled ? Ta3lim\Progress::lessons_left( $ta3lim_user, $ta3lim_id ) : 0;
					$ta3lim_is_open  = ( $ta3lim_manager || $ta3lim_enrolled || $ta3lim_preview || ( $ta3lim_reader && 'lesson' === $ta3lim_kind ) ) && ! ( $ta3lim_blocked && ! $ta3lim_preview ) && ! $ta3lim_opens && ! $ta3lim_left;
					$ta3lim_classes  = array( 'ta3lim-item', 'is-' . $ta3lim_kind );
					if ( $ta3lim_is_done ) {
						$ta3lim_classes[] = 'is-done';
					}
					if ( $ta3lim_current === $ta3lim_id ) {
						$ta3lim_classes[] = 'is-current';
					}
					if ( ! $ta3lim_is_open ) {
						$ta3lim_classes[] = 'is-locked';
					} elseif ( ! $ta3lim_current && $ta3lim_enrolled && ! $ta3lim_is_done && ! $ta3lim_next_set ) {
						// On the course page, the step to take next.
						$ta3lim_classes[] = 'is-next';
						$ta3lim_next_set  = true;
					}
					$ta3lim_minutes = $ta3lim_is_quiz ? Ta3lim\Quiz::settings( $ta3lim_id )['time_limit'] : ( 'lesson' === $ta3lim_kind ? get_post_meta( $ta3lim_id, '_ta3lim_duration', true ) : 0 );
					?>
					<?php
					// A video lesson of a Reel course zooms into the full screen video (where browsers can).
					$ta3lim_morph = $ta3lim_reel && $ta3lim_is_open && 'lesson' === $ta3lim_kind && get_post_meta( $ta3lim_id, '_ta3lim_video', true ) ? ' view-transition-name: ta3lim-item-' . $ta3lim_id . ';' : '';
					?>
					<li class="<?php echo esc_attr( implode( ' ', $ta3lim_classes ) ); ?>" style="--i: <?php echo (int) $ta3lim_n++; ?>;<?php echo esc_attr( $ta3lim_morph ); ?>"
						<?php if ( $ta3lim_enrolled ) : ?>
							data-ta3lim-track="item-<?php echo (int) $ta3lim_id; ?>" data-state="<?php echo esc_attr( $ta3lim_is_done ? 'done' : ( $ta3lim_is_open ? 'open' : 'locked' ) ); ?>"
						<?php endif; ?>>
						<span class="ta3lim-item__icon" aria-hidden="true"></span>
						<?php if ( $ta3lim_is_done ) : ?>
							<span class="screen-reader-text"><?php esc_html_e( 'Completed', 'ta3lim' ); ?>, </span>
						<?php elseif ( ! $ta3lim_is_open ) : ?>
							<span class="screen-reader-text"><?php esc_html_e( 'Locked', 'ta3lim' ); ?>, </span>
						<?php endif; ?>
						<?php if ( $ta3lim_is_open ) : ?>
							<a href="<?php echo esc_url( get_permalink( $ta3lim_id ) ); ?>" <?php echo $ta3lim_current === $ta3lim_id ? 'aria-current="page"' : ''; ?>><?php echo esc_html( get_the_title( $ta3lim_id ) ); ?></a>
						<?php else : ?>
							<span><?php echo esc_html( get_the_title( $ta3lim_id ) ); ?></span>
						<?php endif; ?>
						<span class="ta3lim-item__meta">
							<?php if ( $ta3lim_is_quiz ) : ?>
								<span class="ta3lim-tag"><?php esc_html_e( 'Quiz', 'ta3lim' ); ?></span>
							<?php elseif ( 'assignment' === $ta3lim_kind ) : ?>
								<span class="ta3lim-tag"><?php esc_html_e( 'Assignment', 'ta3lim' ); ?></span>
							<?php elseif ( get_post_meta( $ta3lim_id, '_ta3lim_video', true ) ) : ?>
								<span class="ta3lim-item__kind"><?php esc_html_e( 'Video', 'ta3lim' ); ?></span>
							<?php endif; ?>
							<?php if ( $ta3lim_left ) : ?>
								<span class="ta3lim-item__wait">
									<?php
									/* translators: %d: number of lessons left */
									echo esc_html( sprintf( _n( 'Opens once %d more lesson is done', 'Opens once %d more lessons are done', $ta3lim_left, 'ta3lim' ), $ta3lim_left ) );
									?>
								</span>
							<?php endif; ?>
							<?php $ta3lim_live = 'lesson' === $ta3lim_kind ? Ta3lim\Live::get( $ta3lim_id ) : null; ?>
						<?php if ( $ta3lim_live && 'over' !== Ta3lim\Live::state( $ta3lim_live ) ) : ?>
							<span class="ta3lim-tag ta3lim-tag--accent"><?php echo esc_html( sprintf( /* translators: %s: date and time */ __( 'Live %s', 'ta3lim' ), Ta3lim\Live::when( $ta3lim_live['start'] ) ) ); ?></span>
						<?php endif; ?>
						<?php if ( $ta3lim_opens ) : ?>
								<span class="ta3lim-tag ta3lim-tag--muted"><?php echo esc_html( Ta3lim\Drip::label( $ta3lim_opens ) ); ?></span>
							<?php endif; ?>
							<?php if ( $ta3lim_preview && ! $ta3lim_enrolled && ! $ta3lim_manager ) : ?>
								<span class="ta3lim-tag ta3lim-tag--accent"><?php esc_html_e( 'Free preview', 'ta3lim' ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( ta3lim_duration( $ta3lim_minutes ) ); ?>
						</span>
					</li>
					<?php
					if ( $ta3lim_seq && ! $ta3lim_is_done ) {
						$ta3lim_blocked = true;
					}
				endforeach;
				?>
			</ol>
		<?php echo $ta3lim_single ? '</div>' : '</details>'; ?>
	<?php endforeach; ?>
</div>
