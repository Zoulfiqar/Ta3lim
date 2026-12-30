<?php
/**
 * An instructor's students: search, filters, one line per student.
 *
 * Override: yourtheme/ta3lim/students.php
 *
 * @package Ta3lim
 * @var array $args rows, filters, groups, modules, total, url.
 */

defined( 'ABSPATH' ) || exit;

use Ta3lim\Activity;
use Ta3lim\Gradebook;
use Ta3lim\Students;

$ta3lim_f = $args['filters'];
?>
<div class="ta3lim ta3lim-roster">
	<div class="ta3lim-roster__head">
		<p class="ta3lim-roster__kicker"><?php esc_html_e( 'Instructor', 'ta3lim' ); ?></p>
		<h1 class="ta3lim-roster__title"><?php esc_html_e( 'My students', 'ta3lim' ); ?></h1>
		<p class="ta3lim-roster__count">
			<?php
			/* translators: 1: students shown, 2: all students */
			echo esc_html( sprintf( __( '%1$d of %2$d students', 'ta3lim' ), count( $args['rows'] ), $args['total'] ) );
			?>
		</p>
	</div>

	<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

	<?php if ( ! empty( $args['boards'] ) ) : ?>
		<section class="ta3lim-roster__boards" aria-labelledby="ta3lim-boards-title">
			<h2 id="ta3lim-boards-title"><?php echo esc_html( _n( 'My group', 'My groups', count( $args['boards'] ), 'ta3lim' ) ); ?></h2>
			<ul>
				<?php foreach ( $args['boards'] as $ta3lim_board ) : ?>
					<li>
						<a href="<?php echo esc_url( $ta3lim_board['url'] ); ?>">
							<strong><?php echo esc_html( $ta3lim_board['title'] ); ?></strong>
							<?php /* translators: %d: number of students */ ?>
							<span><?php echo esc_html( sprintf( _n( '%d student', '%d students', $ta3lim_board['count'], 'ta3lim' ), $ta3lim_board['count'] ) ); ?></span>
							<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $args['total'] > 1 ) : ?>
				<a class="ta3lim-button ta3lim-button--small ta3lim-button--ghost" href="<?php echo esc_url( $args['compare'] ); ?>"><?php esc_html_e( 'Compare two students', 'ta3lim' ); ?></a>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $args['publish'] ) ) : ?>
		<section class="ta3lim-roster__publish" aria-labelledby="ta3lim-publish-title">
			<h2 id="ta3lim-publish-title"><?php esc_html_e( 'Results to publish', 'ta3lim' ); ?></h2>
			<ul>
				<?php foreach ( $args['publish'] as $ta3lim_quiz ) : ?>
					<li>
						<span>
							<strong><?php echo esc_html( $ta3lim_quiz['title'] ); ?></strong>
							<?php
							$ta3lim_n = count( $ta3lim_quiz['students'] );
							/* translators: %d: number of students */
							echo '<span>' . esc_html( sprintf( _n( '%d student waits for the result', '%d students wait for their result', $ta3lim_n, 'ta3lim' ), $ta3lim_n ) ) . '</span>';
							?>
						</span>
						<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>">
							<?php echo ta3lim_form_fields( 'ta3lim_publish_results' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="quiz_id" value="<?php echo (int) $ta3lim_quiz['id']; ?>">
							<input type="hidden" name="back" value="<?php echo esc_url( $args['url'] ); ?>">
							<button type="submit" class="ta3lim-button ta3lim-button--small"><?php esc_html_e( 'Publish the results', 'ta3lim' ); ?></button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php if ( $args['total'] ) : ?>
	<form class="ta3lim-roster__filters" method="get" action="<?php echo esc_url( $args['url'] ); ?>" role="search">
		<label class="ta3lim-roster__search">
			<span class="screen-reader-text"><?php esc_html_e( 'Search a student', 'ta3lim' ); ?></span>
			<input type="search" name="search" value="<?php echo esc_attr( $ta3lim_f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Search a student', 'ta3lim' ); ?>" autocomplete="off">
		</label>
		<?php
		$ta3lim_sorts = array(
			''       => __( 'By name', 'ta3lim' ),
			'behind' => __( 'Least advanced first', 'ta3lim' ),
			'ahead'  => __( 'Most advanced first', 'ta3lim' ),
			'away'   => __( 'Longest away first', 'ta3lim' ),
		);
		?>
		<label class="ta3lim-roster__sort">
			<span class="screen-reader-text"><?php esc_html_e( 'Order', 'ta3lim' ); ?></span>
			<select name="sort" data-ta3lim-auto>
				<?php foreach ( $ta3lim_sorts as $ta3lim_key => $ta3lim_label ) : ?>
					<option value="<?php echo esc_attr( $ta3lim_key ); ?>" <?php selected( $ta3lim_f['sort'], $ta3lim_key ); ?>><?php echo esc_html( $ta3lim_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<details class="ta3lim-roster__more"<?php echo $ta3lim_f['group'] || $ta3lim_f['module'] || $ta3lim_f['inactive'] || $ta3lim_f['struggling'] ? ' open' : ''; ?>>
		<summary><?php esc_html_e( 'Filter', 'ta3lim' ); ?></summary>
		<div class="ta3lim-roster__selects">
			<?php if ( $args['groups'] ) : ?>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Group', 'ta3lim' ); ?></span>
					<select name="group" data-ta3lim-auto>
						<option value="0"><?php esc_html_e( 'All groups', 'ta3lim' ); ?></option>
						<?php foreach ( $args['groups'] as $ta3lim_group ) : ?>
							<option value="<?php echo (int) $ta3lim_group->ID; ?>" <?php selected( $ta3lim_f['group'], (int) $ta3lim_group->ID ); ?>><?php echo esc_html( get_the_title( $ta3lim_group ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<?php if ( $args['modules'] ) : ?>
				<label>
					<span class="screen-reader-text"><?php esc_html_e( 'Module', 'ta3lim' ); ?></span>
					<select name="module" data-ta3lim-auto>
						<option value="0"><?php esc_html_e( 'All modules', 'ta3lim' ); ?></option>
						<?php foreach ( $args['modules'] as $ta3lim_term ) : ?>
							<option value="<?php echo (int) $ta3lim_term->term_id; ?>" <?php selected( $ta3lim_f['module'], (int) $ta3lim_term->term_id ); ?>><?php echo esc_html( $ta3lim_term->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
		</div>
		<div class="ta3lim-roster__chips">
			<label class="ta3lim-chip"><input type="checkbox" name="inactive" value="1" data-ta3lim-auto <?php checked( $ta3lim_f['inactive'] ); ?>> <span>
				<?php
				/* translators: %d: number of days */
				echo esc_html( sprintf( __( 'Inactive for %d days', 'ta3lim' ), Students::INACTIVE ) );
				?>
			</span></label>
			<label class="ta3lim-chip"><input type="checkbox" name="struggling" value="1" data-ta3lim-auto <?php checked( $ta3lim_f['struggling'] ); ?>> <span>
				<?php
				/* translators: %d: percent */
				echo esc_html( sprintf( __( 'Struggling (under %d %%)', 'ta3lim' ), Students::LOW ) );
				?>
			</span></label>
		</div>
		</details>
		<noscript><button type="submit" class="ta3lim-button"><?php esc_html_e( 'Filter', 'ta3lim' ); ?></button></noscript>
	</form>
	<?php endif; ?>

	<?php if ( ! $args['total'] ) : ?>
		<p class="ta3lim-roster__empty"><?php esc_html_e( 'You follow no student yet. Ask the person in charge of the site which students are yours: they will appear here.', 'ta3lim' ); ?></p>
	<?php elseif ( ! $args['rows'] ) : ?>
		<p class="ta3lim-roster__empty"><?php esc_html_e( 'No student matches these filters.', 'ta3lim' ); ?> <a href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'Show all', 'ta3lim' ); ?></a></p>
	<?php else : ?>
		<ul class="ta3lim-roster__list">
			<?php foreach ( $args['rows'] as $ta3lim_row ) : ?>
				<li>
					<a class="ta3lim-roster__row" href="<?php echo esc_url( $ta3lim_row['url'] ); ?>">
						<span class="ta3lim-roster__who">
							<?php echo get_avatar( $ta3lim_row['user']->ID, 40, '', '', array( 'class' => 'ta3lim-roster__avatar' ) ); ?>
							<span>
								<strong class="ta3lim-roster__name"><?php echo esc_html( $ta3lim_row['user']->display_name ); ?></strong>
								<span class="ta3lim-roster__seen">
									<?php
									/* translators: %s: today, yesterday, 5 days ago */
									echo esc_html( $ta3lim_row['last'] ? sprintf( __( 'Seen %s', 'ta3lim' ), Students::ago( $ta3lim_row['last'] ) ) : __( 'Has not come yet', 'ta3lim' ) );
									?>
									<?php if ( $ta3lim_row['inactive'] ) : ?>
										<span class="ta3lim-flag ta3lim-flag--idle"><?php esc_html_e( 'inactive', 'ta3lim' ); ?></span>
									<?php endif; ?>
									<?php if ( $ta3lim_row['struggling'] ) : ?>
										<span class="ta3lim-flag ta3lim-flag--low"><?php esc_html_e( 'struggling', 'ta3lim' ); ?></span>
									<?php endif; ?>
								</span>
							</span>
						</span>
						<span class="ta3lim-roster__path">
							<span class="ta3lim-roster__now"><?php echo esc_html( $ta3lim_row['now'] ); ?></span>
							<strong class="ta3lim-roster__percent"><?php echo (int) $ta3lim_row['progress']; ?> %<span class="screen-reader-text"> <?php esc_html_e( 'progress', 'ta3lim' ); ?></span></strong>
							<span class="ta3lim-bar" aria-hidden="true"><span style="width:<?php echo (int) $ta3lim_row['progress']; ?>%"></span></span>
						</span>
						<span class="ta3lim-roster__figures">
							<span class="ta3lim-roster__figure">
								<strong><?php echo esc_html( $ta3lim_row['themes'] ? $ta3lim_row['validated'] . ' / ' . $ta3lim_row['themes'] : '—' ); ?></strong>
								<span><?php esc_html_e( 'themes validated', 'ta3lim' ); ?></span>
							</span>
							<span class="ta3lim-roster__figure">
								<strong><?php echo esc_html( Activity::words( $ta3lim_row['seconds'] ) ); ?></strong>
								<span><?php esc_html_e( 'time', 'ta3lim' ); ?></span>
							</span>
							<span class="ta3lim-roster__figure">
								<strong><?php echo esc_html( Gradebook::format( $ta3lim_row['average'] ) ); ?></strong>
								<span><?php esc_html_e( 'quizzes', 'ta3lim' ); ?></span>
							</span>
						</span>
						<?php if ( $ta3lim_row['login'] ) : ?>
							<span class="screen-reader-text">
								<?php
								/* translators: %s: date */
								echo esc_html( sprintf( __( 'Last login: %s', 'ta3lim' ), ta3lim_date( $ta3lim_row['login'] ) ) );
								?>
							</span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
<script>
document.querySelectorAll( '[data-ta3lim-auto]' ).forEach( function ( field ) {
	field.addEventListener( 'change', function () { field.form.submit(); } );
} );
</script>
