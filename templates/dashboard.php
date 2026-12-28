<?php
/**
 * Learning dashboard ([ta3lim_dashboard]).
 *
 * Override: yourtheme/ta3lim/dashboard.php
 *
 * @package Ta3lim
 * @var array $args See Ta3lim\Shortcodes::dashboard().
 */

defined( 'ABSPATH' ) || exit;

$ta3lim_user      = $args['user'];
$ta3lim_active    = array();
$ta3lim_completed = array();
foreach ( $args['enrollments'] as $ta3lim_row ) {
	if ( ! get_post( $ta3lim_row->course_id ) ) {
		continue;
	}
	if ( 'completed' === $ta3lim_row->status ) {
		$ta3lim_completed[] = $ta3lim_row;
	} else {
		$ta3lim_active[] = $ta3lim_row;
	}
}
$ta3lim_status = array(
	'passed'  => __( 'Passed', 'ta3lim' ),
	'failed'  => __( 'Not passed', 'ta3lim' ),
	'pending' => __( 'Waiting for review', 'ta3lim' ),
);

/**
 * One course row with its progress.
 *
 * @param object $row Enrollment.
 */
$ta3lim_course_row = static function ( $row ) {
	$id      = (int) $row->course_id;
	$percent = Ta3lim\Progress::percent( (int) $row->user_id, $id );
	$next    = Ta3lim\Progress::next_item( (int) $row->user_id, $id );
	?>
	<li class="ta3lim-course-row">
		<a class="ta3lim-course-row__title" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a>
		<div class="ta3lim-progress ta3lim-progress--small"><span style="width: <?php echo (int) $percent; ?>%"></span></div>
		<span class="ta3lim-muted">
			<?php
			/* translators: %d: percent */
			echo esc_html( sprintf( __( '%d%% complete', 'ta3lim' ), $percent ) );
			?>
		</span>
		<?php if ( 'completed' !== $row->status && $next ) : ?>
			<a class="ta3lim-button ta3lim-button--small" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><?php esc_html_e( 'Continue', 'ta3lim' ); ?></a>
		<?php endif; ?>
	</li>
	<?php
};
?>
<div class="ta3lim ta3lim-dashboard">
	<?php echo ta3lim_flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<header class="ta3lim-dashboard__head">
		<?php echo get_avatar( $ta3lim_user->ID, 56 ); ?>
		<div>
			<p class="ta3lim-muted"><?php esc_html_e( 'Welcome back', 'ta3lim' ); ?></p>
			<strong><?php echo esc_html( $ta3lim_user->display_name ); ?></strong>
		</div>
		<a class="ta3lim-dashboard__logout" href="<?php echo esc_url( wp_logout_url( ta3lim_dashboard_url() ) ); ?>"><?php esc_html_e( 'Log out', 'ta3lim' ); ?></a>
	</header>

	<nav class="ta3lim-tabs" aria-label="<?php esc_attr_e( 'Dashboard', 'ta3lim' ); ?>">
		<?php foreach ( $args['tabs'] as $ta3lim_slug => $ta3lim_label ) : ?>
			<a href="<?php echo esc_url( ta3lim_dashboard_url( $ta3lim_slug ) ); ?>" <?php echo $args['tab'] === $ta3lim_slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $ta3lim_label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<div class="ta3lim-dashboard__panel">
	<?php
	switch ( $args['tab'] ) :
		case 'courses':
			?>
			<h2><?php esc_html_e( 'In progress', 'ta3lim' ); ?></h2>
			<?php if ( $ta3lim_active ) : ?>
				<ul class="ta3lim-course-list"><?php array_map( $ta3lim_course_row, $ta3lim_active ); ?></ul>
			<?php else : ?>
				<p class="ta3lim-muted"><?php esc_html_e( 'No course in progress.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Completed', 'ta3lim' ); ?></h2>
			<?php if ( $ta3lim_completed ) : ?>
				<ul class="ta3lim-course-list"><?php array_map( $ta3lim_course_row, $ta3lim_completed ); ?></ul>
			<?php else : ?>
				<p class="ta3lim-muted"><?php esc_html_e( 'No course completed yet.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<?php
			break;

		case 'quizzes':
			if ( empty( $args['attempts'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'You have not taken any quiz yet.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<table class="ta3lim-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Quiz', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Date', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Score', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Result', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $args['attempts'] as $ta3lim_a ) : ?>
					<?php $ta3lim_seen = Ta3lim\Quiz::results_visible( $ta3lim_a ); ?>
					<tr>
						<td><a href="<?php echo esc_url( add_query_arg( 'attempt', (int) $ta3lim_a->id, get_permalink( $ta3lim_a->quiz_id ) ) ); ?>"><?php echo esc_html( get_the_title( $ta3lim_a->quiz_id ) ); ?></a></td>
						<td><?php echo esc_html( ta3lim_date( $ta3lim_a->finished_at ) ); ?></td>
						<td><?php echo esc_html( ! $ta3lim_seen ? '—' : ta3lim_percent( $ta3lim_a->max_score > 0 ? $ta3lim_a->score * 100 / $ta3lim_a->max_score : 100 ) ); ?></td>
						<td><?php echo esc_html( ! $ta3lim_seen ? __( 'Answers handed in', 'ta3lim' ) : ( isset( $ta3lim_status[ $ta3lim_a->status ] ) ? $ta3lim_status[ $ta3lim_a->status ] : $ta3lim_a->status ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			break;

		case 'certificates':
			if ( ! $args['certificates'] ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'Finish a course to earn your first certificate.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<ul class="ta3lim-course-list">
				<?php foreach ( $args['certificates'] as $ta3lim_cert ) : ?>
					<li class="ta3lim-course-row">
						<span class="ta3lim-course-row__title"><?php echo esc_html( get_the_title( $ta3lim_cert->course_id ) ); ?></span>
						<span class="ta3lim-muted"><?php echo esc_html( ta3lim_date( $ta3lim_cert->issued_at ) ); ?></span>
						<a class="ta3lim-button ta3lim-button--small" href="<?php echo esc_url( Ta3lim\Certificate::url( $ta3lim_cert ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open', 'ta3lim' ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
			break;

		case 'grades':
			if ( empty( $args['grades'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'Your grades will appear here once you have taken a quiz or handed in an assignment.', 'ta3lim' ) . '</p>';
				break;
			}
			foreach ( $args['grades'] as $ta3lim_cid => $ta3lim_g ) :
				?>
				<h2><?php echo esc_html( get_the_title( $ta3lim_cid ) ); ?></h2>
				<table class="ta3lim-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Step', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Grade', 'ta3lim' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $ta3lim_g['items'] as $ta3lim_iid => $ta3lim_value ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( get_permalink( $ta3lim_iid ) ); ?>"><?php echo esc_html( get_the_title( $ta3lim_iid ) ); ?></a></td>
							<td><?php echo esc_html( Ta3lim\Gradebook::format( $ta3lim_value ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr>
							<th><?php esc_html_e( 'Average', 'ta3lim' ); ?></th>
							<th><?php echo esc_html( Ta3lim\Gradebook::format( $ta3lim_g['average'] ) ); ?></th>
						</tr>
					</tfoot>
				</table>
				<?php
			endforeach;
			break;

		case 'calendar':
			if ( empty( $args['events'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'Nothing planned in the next three months.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<ul class="ta3lim-agenda">
				<?php foreach ( $args['events'] as $ta3lim_e ) : ?>
					<li>
						<time datetime="<?php echo esc_attr( gmdate( 'c', $ta3lim_e['time'] ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $ta3lim_e['time'] ) ); ?></time>
						<a href="<?php echo esc_url( $ta3lim_e['url'] ); ?>"><?php echo esc_html( $ta3lim_e['label'] ); ?></a>
						<span class="ta3lim-muted"><?php echo esc_html( get_the_title( $ta3lim_e['course'] ) ); ?></span>
						<?php if ( ! empty( $ta3lim_e['ics'] ) ) : ?>
							<a class="ta3lim-agenda__ics" href="<?php echo esc_url( $ta3lim_e['ics'] ); ?>"><?php echo esc_html( wp_date( get_option( 'time_format' ), $ta3lim_e['time'] ) ); ?> · <?php esc_html_e( 'Add to my calendar', 'ta3lim' ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
			break;

		case 'announcements':
			if ( empty( $args['announcements'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'No announcements in your courses.', 'ta3lim' ) . '</p>';
				break;
			}
			foreach ( $args['announcements'] as $ta3lim_post ) :
				?>
				<article class="ta3lim-announcement">
					<h3><?php echo esc_html( get_the_title( $ta3lim_post ) ); ?></h3>
					<p class="ta3lim-muted"><?php echo esc_html( get_the_title( $ta3lim_post->post_parent ) . ', ' . get_the_date( '', $ta3lim_post ) ); ?></p>
					<?php echo wp_kses_post( wpautop( $ta3lim_post->post_content ) ); ?>
				</article>
				<?php
			endforeach;
			break;

		case 'wishlist':
			if ( empty( $args['wishlist'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'Your wishlist is empty. Add a course from its page.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<ul class="ta3lim-course-list">
				<?php foreach ( $args['wishlist'] as $ta3lim_wid ) : ?>
					<?php
					if ( 'publish' !== get_post_status( $ta3lim_wid ) ) {
						continue;
					}
					?>
					<li class="ta3lim-course-row">
						<a class="ta3lim-course-row__title" href="<?php echo esc_url( get_permalink( $ta3lim_wid ) ); ?>"><?php echo esc_html( get_the_title( $ta3lim_wid ) ); ?></a>
						<?php echo Ta3lim\Wishlist::button( $ta3lim_wid ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
			break;

		case 'notifications':
			if ( empty( $args['notifications'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'No notifications yet.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<ul class="ta3lim-notifications">
				<?php foreach ( $args['notifications'] as $ta3lim_n ) : ?>
					<li class="<?php echo $ta3lim_n->read_at ? '' : 'is-unread'; ?>">
						<?php if ( $ta3lim_n->url ) : ?>
							<a href="<?php echo esc_url( $ta3lim_n->url ); ?>"><?php echo esc_html( $ta3lim_n->message ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $ta3lim_n->message ); ?>
						<?php endif; ?>
						<span class="ta3lim-muted"><?php echo esc_html( ta3lim_date( $ta3lim_n->created_at ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
			break;

		case 'coach':
			$ta3lim_badges_won = wp_list_filter( $args['coach'], array( 'kind' => 'badge' ) );
			$ta3lim_open       = array_filter(
				$args['coach'],
				static function ( $row ) {
					return 'challenge' === $row->kind && ! $row->done_at;
				}
			);
			?>
			<?php if ( $ta3lim_badges_won ) : ?>
				<h2><?php esc_html_e( 'My badges', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-badges ta3lim-badges--won">
					<?php
					$ta3lim_all = Ta3lim\Coaching::badges();
					foreach ( $ta3lim_badges_won as $ta3lim_row ) :
						?>
						<li class="ta3lim-badges__pick">
							<span class="ta3lim-medal"><?php echo Ta3lim\Coaching::badge_svg( $ta3lim_row->extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered by wp_kses. ?></span>
							<span><?php echo esc_html( isset( $ta3lim_all[ $ta3lim_row->extra ] ) ? $ta3lim_all[ $ta3lim_row->extra ]['label'] : $ta3lim_row->extra ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $ta3lim_open ) : ?>
				<h2><?php esc_html_e( 'My challenges', 'ta3lim' ); ?></h2>
				<?php echo ta3lim_template( 'coach-list', array( 'rows' => $ta3lim_open, 'for' => 'student' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
			<?php $ta3lim_rest = array_diff_key( $args['coach'], $ta3lim_open ); ?>
			<?php if ( $ta3lim_rest ) : ?>
				<h2><?php esc_html_e( 'Messages', 'ta3lim' ); ?></h2>
				<?php echo ta3lim_template( 'coach-list', array( 'rows' => $ta3lim_rest, 'for' => 'student' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
			<?php
			break;

		case 'questions':
			if ( empty( $args['questions'] ) ) {
				echo '<p class="ta3lim-muted">' . esc_html__( 'Every question has an answer. Well done.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<ul class="ta3lim-notifications">
				<?php foreach ( $args['questions'] as $ta3lim_q ) : ?>
					<li>
						<a href="<?php echo esc_url( get_permalink( $ta3lim_q->comment_post_ID ) . '#ta3lim-q-' . $ta3lim_q->comment_ID ); ?>"><?php echo esc_html( wp_trim_words( $ta3lim_q->comment_content, 20 ) ); ?></a>
						<span class="ta3lim-muted"><?php echo esc_html( $ta3lim_q->comment_author . ', ' . get_the_title( $ta3lim_q->comment_post_ID ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
			break;

		case 'teaching':
			$ta3lim_st = $args['stats'];
			?>
			<p><a class="ta3lim-button" href="<?php echo esc_url( \Ta3lim\Students::url() ); ?>"><?php esc_html_e( 'My students', 'ta3lim' ); ?></a></p>
			<div class="ta3lim-stats">
				<div class="ta3lim-stat"><strong><?php echo (int) $ta3lim_st['students']; ?></strong><span><?php esc_html_e( 'Students', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-stat"><strong><?php echo (int) $ta3lim_st['active']; ?></strong><span><?php esc_html_e( 'Active this month', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-stat"><strong><?php echo (int) $ta3lim_st['rate']; ?> %</strong><span><?php esc_html_e( 'Completion rate', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-stat"><strong><?php echo $ta3lim_st['rating'] ? esc_html( number_format_i18n( $ta3lim_st['rating'], 1 ) ) : '—'; ?></strong><span><?php esc_html_e( 'Average rating', 'ta3lim' ); ?></span></div>
			</div>
			<p><a class="ta3lim-button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=ta3lim_course' ) ); ?>"><?php esc_html_e( 'Create a course', 'ta3lim' ); ?></a></p>
			<?php if ( ! empty( $args['to_grade'] ) ) : ?>
				<div class="ta3lim-notice ta3lim-notice--info">
					<?php
					$ta3lim_n = count( $args['to_grade'] );
					/* translators: %d: number of assignments */
					echo esc_html( sprintf( _n( '%d assignment is waiting for your grade.', '%d assignments are waiting for your grade.', $ta3lim_n, 'ta3lim' ), $ta3lim_n ) );
					?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-assignments' ) ); ?>"><?php esc_html_e( 'Grade them', 'ta3lim' ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $args['pending'] ) ) : ?>
				<div class="ta3lim-notice ta3lim-notice--info">
					<?php
					$ta3lim_n = count( $args['pending'] );
					/* translators: %d: number of attempts */
					echo esc_html( sprintf( _n( '%d quiz attempt is waiting for your grade.', '%d quiz attempts are waiting for your grade.', $ta3lim_n, 'ta3lim' ), $ta3lim_n ) );
					?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts&status=pending' ) ); ?>"><?php esc_html_e( 'Grade them', 'ta3lim' ); ?></a>
				</div>
			<?php endif; ?>
			<?php if ( empty( $args['teaching'] ) ) : ?>
				<p class="ta3lim-muted"><?php esc_html_e( 'You have not created any course yet.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<table class="ta3lim-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Status', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Students', 'ta3lim' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $args['teaching'] as $ta3lim_c ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( get_permalink( $ta3lim_c ) ); ?>"><?php echo esc_html( get_the_title( $ta3lim_c ) ); ?></a></td>
							<td><?php echo esc_html( get_post_status_object( $ta3lim_c->post_status )->label ); ?></td>
							<td><?php echo (int) Ta3lim\Enrollment::count_students( $ta3lim_c->ID ); ?></td>
							<td><a href="<?php echo esc_url( get_edit_post_link( $ta3lim_c->ID ) ); ?>"><?php esc_html_e( 'Edit', 'ta3lim' ); ?></a></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php
			break;

		case 'teach':
			if ( ! empty( $args['application'] ) ) {
				echo '<p class="ta3lim-notice ta3lim-notice--info">' . esc_html__( 'Your application has been sent. An administrator will review it.', 'ta3lim' ) . '</p>';
				break;
			}
			?>
			<h2><?php esc_html_e( 'Share what you know', 'ta3lim' ); ?></h2>
			<p><?php esc_html_e( 'Instructors create their own courses, follow their students and grade their quizzes.', 'ta3lim' ); ?></p>
			<form method="post" action="<?php echo esc_url( ta3lim_action_url() ); ?>" class="ta3lim-form">
				<?php echo ta3lim_form_fields( 'ta3lim_apply_instructor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<label for="ta3lim-apply-message"><?php esc_html_e( 'What would you like to teach?', 'ta3lim' ); ?></label>
				<textarea id="ta3lim-apply-message" class="ta3lim-input" name="message" rows="4" maxlength="2000"></textarea>
				<button type="submit" class="ta3lim-button"><?php esc_html_e( 'Send my application', 'ta3lim' ); ?></button>
			</form>
			<?php
			break;

		default:
			$ta3lim_next = null;
			$ta3lim_id   = Ta3lim\Progress::resume_course( $ta3lim_user->ID, wp_list_pluck( $ta3lim_active, 'course_id' ) );
			foreach ( $ta3lim_active as $ta3lim_row ) {
				if ( (int) $ta3lim_row->course_id === $ta3lim_id ) {
					$ta3lim_next = $ta3lim_row;
				}
			}
			?>
			<div class="ta3lim-stats">
				<div class="ta3lim-stat"><strong><?php echo count( $ta3lim_active ) + count( $ta3lim_completed ); ?></strong><span><?php esc_html_e( 'Enrolled courses', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-stat"><strong><?php echo count( $ta3lim_active ); ?></strong><span><?php esc_html_e( 'In progress', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-stat"><strong><?php echo count( $ta3lim_completed ); ?></strong><span><?php esc_html_e( 'Completed', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-stat"><strong><?php echo count( $args['certificates'] ); ?></strong><span><?php esc_html_e( 'Certificates', 'ta3lim' ); ?></span></div>
			</div>
			<?php if ( $ta3lim_next ) : ?>
				<h2><?php esc_html_e( 'Pick up where you left off', 'ta3lim' ); ?></h2>
				<ul class="ta3lim-course-list"><?php $ta3lim_course_row( $ta3lim_next ); ?></ul>
			<?php else : ?>
				<p>
					<?php esc_html_e( 'Ready to learn something new?', 'ta3lim' ); ?>
					<?php $ta3lim_catalog = (int) ta3lim_option( 'courses_page' ); ?>
					<?php if ( $ta3lim_catalog ) : ?>
						<a href="<?php echo esc_url( get_permalink( $ta3lim_catalog ) ); ?>"><?php esc_html_e( 'Browse the courses', 'ta3lim' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
			<?php
	endswitch;
	?>
	</div>
</div>
