<?php
/**
 * Two students side by side, measured against their group.
 *
 * Override: yourtheme/ta3lim/compare.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Group_Board::compare().
 */

defined( 'ABSPATH' ) || exit;

use Ta3lim\Activity;
use Ta3lim\Gradebook;
use Ta3lim\Students;

$ta3lim_back = ! empty( $args['group_url'] ) ? $args['group_url'] : $args['list_url'];
$ta3lim_rows = array(
	'progress'  => __( 'Progress', 'ta3lim' ),
	'seconds'   => __( 'Time in all', 'ta3lim' ),
	'average'   => __( 'Quiz average', 'ta3lim' ),
	'validated' => __( 'Themes validated', 'ta3lim' ),
	'lessons'   => __( 'Lessons done', 'ta3lim' ),
	'streak'    => __( 'Days in a row', 'ta3lim' ),
);

/**
 * One figure, written for its row.
 *
 * @param string     $key   Row.
 * @param float|null $value Value.
 * @return string
 */
$ta3lim_show = static function ( $key, $value ) {
	if ( null === $value ) {
		return '–';
	}
	switch ( $key ) {
		case 'progress':
			return (int) round( $value ) . ' %';
		case 'seconds':
			return Activity::words( (int) $value );
		case 'average':
			return Gradebook::format( $value );
		default:
			return (string) ( floor( $value ) == $value ? (int) $value : number_format_i18n( $value, 1 ) ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
	}
};
?>
<div class="ta3lim ta3lim-record ta3lim-duel">
	<div class="ta3lim-record__head">
		<nav class="ta3lim-record__nav" aria-label="<?php esc_attr_e( 'Students', 'ta3lim' ); ?>">
			<a class="ta3lim-record__back" href="<?php echo esc_url( $ta3lim_back ); ?>" aria-label="<?php esc_attr_e( 'Back', 'ta3lim' ); ?>">
				<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</a>
		</nav>
		<h1 class="ta3lim-record__name"><?php esc_html_e( 'Compare two students', 'ta3lim' ); ?></h1>
		<?php if ( ! empty( $args['group_name'] ) ) : ?>
			<?php /* translators: %s: group */ ?>
			<p class="ta3lim-record__groups"><?php echo esc_html( sprintf( __( 'Measured against the average of %s', 'ta3lim' ), $args['group_name'] ) ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( $args['ready'] ) : ?>
		<details class="ta3lim-duel__change"><summary><?php esc_html_e( 'Choose other students', 'ta3lim' ); ?></summary>
	<?php endif; ?>
	<form class="ta3lim-coach ta3lim-duel__pick" method="get" action="<?php echo esc_url( $args['url'] ); ?>">
		<?php
		wp_parse_str( (string) wp_parse_url( $args['url'], PHP_URL_QUERY ), $ta3lim_keep );
		foreach ( $ta3lim_keep as $ta3lim_k => $ta3lim_v ) :
			?>
			<input type="hidden" name="<?php echo esc_attr( $ta3lim_k ); ?>" value="<?php echo esc_attr( $ta3lim_v ); ?>">
		<?php endforeach; ?>
		<?php if ( $args['group'] ) : ?>
			<input type="hidden" name="group" value="<?php echo (int) $args['group']; ?>">
		<?php endif; ?>
		<?php foreach ( array( 'a', 'b' ) as $ta3lim_i => $ta3lim_side ) : ?>
			<label class="is-<?php echo esc_attr( $ta3lim_side ); ?>">
				<span><?php echo esc_html( 0 === $ta3lim_i ? __( 'First student', 'ta3lim' ) : __( 'Second student', 'ta3lim' ) ); ?></span>
				<select name="<?php echo esc_attr( $ta3lim_side ); ?>" required>
					<option value=""><?php esc_html_e( 'Choose…', 'ta3lim' ); ?></option>
					<?php foreach ( $args['people'] as $ta3lim_id => $ta3lim_name ) : ?>
						<option value="<?php echo (int) $ta3lim_id; ?>" <?php selected( $args[ $ta3lim_side ], $ta3lim_id ); ?>><?php echo esc_html( $ta3lim_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>
		<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Compare', 'ta3lim' ); ?></button>
	</form>
	<?php if ( $args['ready'] ) : ?>
		</details>
	<?php endif; ?>

	<?php if ( $args['ready'] ) : ?>
		<?php list( $ta3lim_ua, $ta3lim_ub ) = $args['users']; ?>
		<div class="ta3lim-duel__people">
			<a class="is-a" href="<?php echo esc_url( $args['urls'][0] ); ?>">
				<?php echo get_avatar( $ta3lim_ua->ID, 40, '', '', array( 'class' => 'ta3lim-roster__avatar' ) ); ?>
				<strong><?php echo esc_html( $ta3lim_ua->display_name ); ?></strong>
				<?php /* translators: %s: today, yesterday, 5 days ago */ ?>
				<span><?php echo esc_html( sprintf( __( 'Seen %s', 'ta3lim' ), Students::ago( $args['last'][0] ) ) ); ?></span>
			</a>
			<a class="ta3lim-duel__swap" href="<?php echo esc_url( $args['swap_url'] ); ?>" aria-label="<?php esc_attr_e( 'Swap the two students', 'ta3lim' ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M7 7h12l-3-3M17 17H5l3 3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</a>
			<a class="is-b" href="<?php echo esc_url( $args['urls'][1] ); ?>">
				<?php echo get_avatar( $ta3lim_ub->ID, 40, '', '', array( 'class' => 'ta3lim-roster__avatar' ) ); ?>
				<strong><?php echo esc_html( $ta3lim_ub->display_name ); ?></strong>
				<?php /* translators: %s: today, yesterday, 5 days ago */ ?>
				<span><?php echo esc_html( sprintf( __( 'Seen %s', 'ta3lim' ), Students::ago( $args['last'][1] ) ) ); ?></span>
			</a>
		</div>

		<section class="ta3lim-record__panel">
			<h2><?php esc_html_e( 'In figures', 'ta3lim' ); ?></h2>
			<ul class="ta3lim-duel__figures">
				<?php
				foreach ( $ta3lim_rows as $ta3lim_key => $ta3lim_label ) :
					list( $ta3lim_a, $ta3lim_b, $ta3lim_g ) = $args['figures'][ $ta3lim_key ];
					$ta3lim_lead = null === $ta3lim_a || null === $ta3lim_b || $ta3lim_a == $ta3lim_b ? '' : ( $ta3lim_a > $ta3lim_b ? 'a' : 'b' ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
					?>
					<li>
						<span class="ta3lim-duel__label"><?php echo esc_html( $ta3lim_label ); ?></span>
						<strong class="is-a <?php echo 'a' === $ta3lim_lead ? 'is-ahead' : ''; ?>"><?php echo esc_html( $ta3lim_show( $ta3lim_key, $ta3lim_a ) ); ?></strong>
						<strong class="is-b <?php echo 'b' === $ta3lim_lead ? 'is-ahead' : ''; ?>"><?php echo esc_html( $ta3lim_show( $ta3lim_key, $ta3lim_b ) ); ?></strong>
						<?php if ( $args['group'] ) : ?>
							<?php /* translators: %s: the group's value */ ?>
							<span class="ta3lim-duel__group"><?php echo esc_html( sprintf( __( 'group %s', 'ta3lim' ), $ta3lim_show( $ta3lim_key, $ta3lim_g ) ) ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<h2><?php esc_html_e( 'Theme by theme', 'ta3lim' ); ?></h2>
			<?php if ( $args['group'] ) : ?>
				<p class="ta3lim-board__note"><span class="ta3lim-board__tick" aria-hidden="true"></span><?php esc_html_e( 'The small mark is the group average.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<?php
			// Themes neither has started fit in one line.
			$ta3lim_idle   = array();
			$ta3lim_themes = array_filter(
				$args['themes'],
				static function ( $t ) use ( &$ta3lim_idle ) {
					foreach ( array( 'a', 'b' ) as $side ) {
						if ( $t[ $side ] && 'not_started' !== $t[ $side ]['status'] ) {
							return true;
						}
					}
					$ta3lim_idle[] = $t['title'];
					return false;
				}
			);
			?>
			<ul class="ta3lim-duel__themes">
				<?php foreach ( $ta3lim_themes as $ta3lim_t ) : ?>
					<li>
						<span class="ta3lim-board__top">
							<strong><?php echo esc_html( $ta3lim_t['title'] ); ?></strong>
							<span class="ta3lim-duel__module"><?php echo esc_html( $ta3lim_t['module'] ); ?></span>
						</span>
						<?php
						foreach ( array( 'a', 'b' ) as $ta3lim_i => $ta3lim_side ) :
							$ta3lim_one  = $ta3lim_t[ $ta3lim_side ];
							$ta3lim_user = $args['users'][ $ta3lim_i ];
							?>
							<span class="ta3lim-duel__line is-<?php echo esc_attr( $ta3lim_side ); ?>">
								<span class="ta3lim-duel__who"><?php echo esc_html( $ta3lim_user->display_name ); ?></span>
								<?php if ( $ta3lim_one ) : ?>
								<span class="ta3lim-bar ta3lim-bar--marked" aria-hidden="true">
									<span style="width:<?php echo (int) ( $ta3lim_one ? $ta3lim_one['percent'] : 0 ); ?>%"></span>
									<?php if ( $ta3lim_t['group'] ) : ?>
										<i style="left:<?php echo (int) $ta3lim_t['group']['percent']; ?>%"></i>
									<?php endif; ?>
								</span>
								<?php endif; ?>
								<span class="ta3lim-duel__value">
									<?php
									if ( ! $ta3lim_one ) {
										esc_html_e( 'not in their path', 'ta3lim' );
									} elseif ( $ta3lim_one['locked'] ) {
										esc_html_e( 'locked', 'ta3lim' );
									} else {
										echo esc_html( $ta3lim_one['percent'] . ' %' );
										if ( null !== $ta3lim_one['average'] ) {
											/* translators: %s: quiz average */
											echo ' <small>' . esc_html( sprintf( __( 'quiz %s', 'ta3lim' ), Gradebook::format( $ta3lim_one['average'] ) ) ) . '</small>';
										}
									}
									?>
								</span>
							</span>
						<?php endforeach; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $ta3lim_idle ) : ?>
				<?php /* translators: %s: list of themes */ ?>
				<p class="ta3lim-board__idle"><?php echo esc_html( sprintf( __( 'Not started by either: %s.', 'ta3lim' ), wp_sprintf_l( '%l', $ta3lim_idle ) ) ); ?></p>
			<?php endif; ?>

			<div class="ta3lim-duel__marks">
				<?php foreach ( array( 0, 1 ) as $ta3lim_i ) : ?>
					<div class="is-<?php echo 0 === $ta3lim_i ? 'a' : 'b'; ?>">
						<h2><?php echo esc_html( $args['users'][ $ta3lim_i ]->display_name ); ?></h2>
						<h3><?php esc_html_e( 'Strong points', 'ta3lim' ); ?></h3>
						<?php if ( $args['strong'][ $ta3lim_i ] ) : ?>
							<ul class="ta3lim-record__marks">
								<?php foreach ( $args['strong'][ $ta3lim_i ] as $ta3lim_title => $ta3lim_value ) : ?>
									<li><span><?php echo esc_html( $ta3lim_title ); ?></span><strong class="is-good"><?php echo esc_html( Gradebook::format( $ta3lim_value ) ); ?></strong></li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="ta3lim-record__none"><?php esc_html_e( 'None yet.', 'ta3lim' ); ?></p>
						<?php endif; ?>
						<h3><?php esc_html_e( 'To work on', 'ta3lim' ); ?></h3>
						<?php if ( $args['weak'][ $ta3lim_i ] ) : ?>
							<ul class="ta3lim-record__marks">
								<?php foreach ( $args['weak'][ $ta3lim_i ] as $ta3lim_title => $ta3lim_value ) : ?>
									<li><span><?php echo esc_html( $ta3lim_title ); ?></span><strong class="is-low"><?php echo esc_html( Gradebook::format( $ta3lim_value ) ); ?></strong></li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="ta3lim-record__none"><?php esc_html_e( 'Nothing under 50 %.', 'ta3lim' ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php elseif ( count( $args['people'] ) < 2 ) : ?>
		<p class="ta3lim-record__none"><?php esc_html_e( 'You need at least two students to compare.', 'ta3lim' ); ?></p>
	<?php endif; ?>
</div>
