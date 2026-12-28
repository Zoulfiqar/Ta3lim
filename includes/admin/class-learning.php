<?php
/**
 * Admin screens added in 0.2: handed-in assignments, announcements,
 * gradebook and reports.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Announcements;
use Ta3lim\Assignments;
use Ta3lim\Enrollment;
use Ta3lim\Gradebook;
use Ta3lim\Reports;

defined( 'ABSPATH' ) || exit;

/**
 * Ta3lim > Handed-in assignments, Announcements, Gradebook, Reports.
 */
class Learning {

	/**
	 * Courses the current user manages (null: all).
	 *
	 * @return int[]|null
	 */
	private static function courses() {
		return current_user_can( 'edit_others_ta3lim_courses' ) ? null : \Ta3lim\Instructors::course_ids( get_current_user_id() );
	}

	/**
	 * A <select> of the courses the user manages.
	 *
	 * @param string $name     Field name.
	 * @param int    $selected Selected course.
	 * @param bool   $any      Offer "All courses".
	 */
	private static function course_filter( $name, $selected, $any = true ) {
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
		if ( $any ) {
			echo '<option value="0">' . esc_html__( 'All courses', 'ta3lim' ) . '</option>';
		}
		foreach ( Admin::editable_courses() as $course ) {
			printf( '<option value="%d" %s>%s</option>', (int) $course->ID, selected( (int) $selected, (int) $course->ID, false ), esc_html( get_the_title( $course ) ) );
		}
		echo '</select>';
	}

	/**
	 * A "done" notice.
	 *
	 * @param string[] $messages Code => text.
	 */
	private static function notice( $messages ) {
		$done = isset( $_GET['ta3lim_done'] ) ? sanitize_key( wp_unslash( $_GET['ta3lim_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $messages[ $done ] ) ) {
			$class = 'empty' === $done ? 'notice-error' : 'notice-success';
			echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $messages[ $done ] ) . '</p></div>';
		}
	}

	/**
	 * Handed-in assignments: list and grading.
	 */
	public static function assignments() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filters and links.
		$sub_id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0;
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'submitted';
		// phpcs:enable
		echo '<div class="wrap ta3lim-admin">';
		echo '<h1>' . esc_html__( 'Handed-in assignments', 'ta3lim' ) . '</h1>';
		self::notice( array( 'graded' => __( 'Grade saved. The student has been told.', 'ta3lim' ) ) );

		if ( $sub_id ) {
			$sub = Assignments::get( $sub_id );
			if ( ! $sub || ! ta3lim_can_manage_course( (int) $sub->course_id ) ) {
				echo '<p>' . esc_html__( 'You are not allowed to do that.', 'ta3lim' ) . '</p></div>';
				return;
			}
			$s    = Assignments::settings( (int) $sub->assignment_id );
			$user = get_userdata( (int) $sub->user_id );
			?>
			<?php Grading::around( admin_url( 'admin.php?page=ta3lim-assignments&submission=' . (int) $sub->id ) ); ?>
			<div class="ta3lim-panel">
				<h2><?php echo esc_html( get_the_title( (int) $sub->assignment_id ) ); ?></h2>
				<p>
					<strong><?php echo esc_html( $user ? $user->display_name : '#' . $sub->user_id ); ?></strong>,
					<?php echo esc_html( get_the_title( (int) $sub->course_id ) ); ?>,
					<?php echo esc_html( ta3lim_date( $sub->submitted_at ) ); ?>
				</p>
				<div class="ta3lim-submission-text"><?php echo $sub->content ? wp_kses_post( wpautop( $sub->content ) ) : '<p><em>' . esc_html__( 'No text.', 'ta3lim' ) . '</em></p>'; ?></div>
				<?php echo Assignments::files_html( $sub->files ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ta3lim_assignment_grade">
					<input type="hidden" name="submission_id" value="<?php echo (int) $sub->id; ?>">
					<?php echo ta3lim_nonce_field( 'ta3lim_assignment_grade_' . $sub->id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<p>
						<label for="ta3lim-grade"><strong><?php esc_html_e( 'Grade', 'ta3lim' ); ?></strong></label><br>
						<input type="number" id="ta3lim-grade" name="grade" min="0" max="<?php echo esc_attr( $s['points'] ); ?>" step="0.5" class="small-text" value="<?php echo esc_attr( null === $sub->grade ? '' : (float) $sub->grade ); ?>" required>
						/ <?php echo esc_html( ta3lim_number( $s['points'] ) ); ?>
						<span class="description">
							<?php
							/* translators: %s: points */
							echo esc_html( sprintf( __( 'Passes with %s', 'ta3lim' ), ta3lim_number( $s['pass'] ) ) );
							?>
						</span>
					</p>
					<p>
						<label for="ta3lim-feedback"><strong><?php esc_html_e( 'Comment for the student', 'ta3lim' ); ?></strong></label><br>
						<textarea id="ta3lim-feedback" name="feedback" rows="5" class="large-text"><?php echo esc_textarea( (string) $sub->feedback ); ?></textarea>
					</p>
					<?php submit_button( __( 'Save the grade', 'ta3lim' ) ); ?>
				</form>
			</div>
			<?php
			echo '</div>';
			return;
		}

		$mine = Admin::my_ids( 'ta3lim_assignment' );
		$rows = null === $mine || $mine ? Assignments::query(
			array(
				'status'         => in_array( $status, array( 'submitted', 'graded' ), true ) ? $status : '',
				'assignment_ids' => $mine,
				'limit'          => 200,
			)
		) : array();
		$tabs = array(
			'submitted' => __( 'To grade', 'ta3lim' ),
			'graded'    => __( 'Graded', 'ta3lim' ),
		);
		echo '<ul class="subsubsub">';
		$links = array();
		foreach ( $tabs as $key => $label ) {
			$links[] = '<li><a href="' . esc_url( admin_url( 'admin.php?page=ta3lim-assignments&status=' . $key ) ) . '"' . ( $status === $key ? ' class="current"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo implode( ' | </li>', $links ) . '</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Assignment', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Handed in', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Grade', 'ta3lim' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'Nothing here.', 'ta3lim' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<?php $user = get_userdata( (int) $row->user_id ); ?>
				<tr>
					<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-assignments&submission=' . (int) $row->id ) ); ?>"><?php echo esc_html( $user ? $user->display_name : '#' . $row->user_id ); ?></a></td>
					<td><?php echo esc_html( get_the_title( (int) $row->assignment_id ) ); ?></td>
					<td><?php echo esc_html( get_the_title( (int) $row->course_id ) ); ?></td>
					<td><?php echo esc_html( ta3lim_date( $row->submitted_at ) ); ?></td>
					<td>
						<?php
						if ( 'graded' === $row->status ) {
							echo esc_html( ta3lim_number( (float) $row->grade ) . ' / ' . ta3lim_number( Assignments::settings( (int) $row->assignment_id )['points'] ) );
						} else {
							echo '<a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=ta3lim-assignments&submission=' . (int) $row->id ) ) . '">' . esc_html__( 'Grade', 'ta3lim' ) . '</a>';
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	/**
	 * Announcements: write one, see the latest.
	 */
	public static function announcements() {
		$courses = self::courses();
		$list    = Announcements::for_courses( null === $courses ? wp_list_pluck( Admin::editable_courses(), 'ID' ) : $courses, 50 );
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Announcements', 'ta3lim' ); ?></h1>
			<?php
			self::notice(
				array(
					'announced' => __( 'Announcement published. The students have been told.', 'ta3lim' ),
					'deleted'   => __( 'Announcement deleted.', 'ta3lim' ),
					'empty'     => __( 'Give the announcement a title and a message.', 'ta3lim' ),
				)
			);
			?>
			<div class="ta3lim-panel">
				<h2><?php esc_html_e( 'New announcement', 'ta3lim' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ta3lim_announce">
					<?php echo ta3lim_nonce_field( 'ta3lim_announce' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<p>
						<label for="course_id"><strong><?php esc_html_e( 'Course', 'ta3lim' ); ?></strong></label><br>
						<?php self::course_filter( 'course_id', 0, false ); ?>
					</p>
					<p>
						<label for="ta3lim-ann-title"><strong><?php esc_html_e( 'Title', 'ta3lim' ); ?></strong></label><br>
						<input type="text" id="ta3lim-ann-title" name="title" class="regular-text" maxlength="200" required>
					</p>
					<p>
						<label for="ta3lim-ann-message"><strong><?php esc_html_e( 'Message', 'ta3lim' ); ?></strong></label><br>
						<textarea id="ta3lim-ann-message" name="message" rows="5" class="large-text" required></textarea>
					</p>
					<?php submit_button( __( 'Publish and tell the students', 'ta3lim' ) ); ?>
				</form>
			</div>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Title', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Date', 'ta3lim' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $list ) : ?>
					<tr><td colspan="4"><?php esc_html_e( 'No announcements yet.', 'ta3lim' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $list as $post ) : ?>
					<tr>
						<td><strong><?php echo esc_html( get_the_title( $post ) ); ?></strong><br><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 ) ); ?></td>
						<td><?php echo esc_html( get_the_title( $post->post_parent ) ); ?></td>
						<td><?php echo esc_html( get_the_date( '', $post ) ); ?></td>
						<td><a class="ta3lim-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ta3lim_announce_delete&id=' . (int) $post->ID ), 'ta3lim_announce_delete_' . $post->ID ) ); ?>" onclick="return confirm(this.dataset.confirm)" data-confirm="<?php esc_attr_e( 'Delete this announcement?', 'ta3lim' ); ?>"><?php esc_html_e( 'Delete', 'ta3lim' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * The course the gradebook opens on: the first with something graded and students,
	 * so that the screen is not empty for no reason.
	 *
	 * @param \WP_Post[] $courses Courses.
	 * @return int
	 */
	public static function first_graded( $courses ) {
		$fallback = 0;
		foreach ( $courses as $course ) {
			if ( Gradebook::graded_items( $course->ID ) ) {
				if ( Enrollment::count_students( $course->ID ) ) {
					return (int) $course->ID;
				}
				$fallback = $fallback ? $fallback : (int) $course->ID;
			}
		}
		return $fallback ? $fallback : ( $courses ? (int) $courses[0]->ID : 0 );
	}

	/**
	 * Gradebook of one course.
	 */
	public static function gradebook() {
		$all    = Admin::editable_courses();
		$course = isset( $_GET['course'] ) ? absint( $_GET['course'] ) : self::first_graded( $all ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Gradebook', 'ta3lim' ); ?></h1>
			<form method="get" class="ta3lim-filter">
				<input type="hidden" name="page" value="ta3lim-gradebook">
				<label for="course"><?php esc_html_e( 'Course', 'ta3lim' ); ?></label>
				<?php self::course_filter( 'course', $course, false ); ?>
				<?php submit_button( __( 'Show', 'ta3lim' ), 'secondary', '', false ); ?>
			</form>
			<?php
			if ( ! $course || ! ta3lim_can_manage_course( $course ) ) {
				echo '<p>' . esc_html__( 'Choose a course.', 'ta3lim' ) . '</p></div>';
				return;
			}
			$items = Gradebook::graded_items( $course );
			if ( ! $items ) {
				echo '<p>' . esc_html__( 'This course has no quiz and no assignment.', 'ta3lim' ) . '</p></div>';
				return;
			}
			global $wpdb;
			$table    = Enrollment::table();
			$students = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$table} WHERE course_id = %d AND status IN ('active','completed') ORDER BY enrolled_at ASC LIMIT 500", $course ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$methods  = array(
				'highest' => __( 'Best attempt', 'ta3lim' ),
				'average' => __( 'Average of the attempts', 'ta3lim' ),
				'first'   => __( 'First attempt', 'ta3lim' ),
				'last'    => __( 'Last attempt', 'ta3lim' ),
			);
			$method   = ta3lim_option( 'quiz_grade_method' );
			?>
			<p class="description">
				<?php
				/* translators: %s: method, such as "Best attempt" */
				echo esc_html( sprintf( __( 'Quizzes taken several times count with: %s (see Settings).', 'ta3lim' ), isset( $methods[ $method ] ) ? $methods[ $method ] : $methods['highest'] ) );
				?>
			</p>
			<div class="ta3lim-scroll">
				<table class="widefat striped ta3lim-gradebook">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
							<?php foreach ( $items as $item ) : ?>
								<th><?php echo esc_html( get_the_title( $item ) ); ?></th>
							<?php endforeach; ?>
							<th><?php esc_html_e( 'Average', 'ta3lim' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php if ( ! $students ) : ?>
						<tr><td colspan="<?php echo count( $items ) + 2; ?>"><?php esc_html_e( 'No students yet.', 'ta3lim' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $students as $student ) : ?>
						<?php
						$user   = get_userdata( (int) $student );
						$grades = Gradebook::course( (int) $student, $course );
						?>
						<tr>
							<td><?php echo esc_html( $user ? $user->display_name : '#' . $student ); ?></td>
							<?php foreach ( $items as $item ) : ?>
								<td><?php echo esc_html( Gradebook::format( $grades['items'][ $item ] ) ); ?></td>
							<?php endforeach; ?>
							<td><strong><?php echo esc_html( Gradebook::format( $grades['average'] ) ); ?></strong></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Reports.
	 */
	public static function reports() {
		$courses = self::courses();
		$rows    = Reports::courses( $courses );
		$months  = Reports::per_month( 12, $courses );
		$total   = Reports::instructor( null === $courses ? array_keys( $rows ) : $courses );
		$peak    = max( 1, max( $months ) );
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Reports', 'ta3lim' ); ?></h1>
			<div class="ta3lim-cards">
				<div class="ta3lim-cardstat"><strong><?php echo (int) $total['students']; ?></strong><span><?php esc_html_e( 'Enrollments', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-cardstat"><strong><?php echo (int) $total['completed']; ?></strong><span><?php esc_html_e( 'Completed', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-cardstat"><strong><?php echo (int) $total['rate']; ?> %</strong><span><?php esc_html_e( 'Completion rate', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-cardstat"><strong><?php echo (int) $total['active']; ?></strong><span><?php esc_html_e( 'Active this month', 'ta3lim' ); ?></span></div>
				<div class="ta3lim-cardstat"><strong><?php echo $total['rating'] ? esc_html( number_format_i18n( $total['rating'], 1 ) ) : '—'; ?></strong><span><?php esc_html_e( 'Average rating', 'ta3lim' ); ?></span></div>
			</div>

			<h2><?php esc_html_e( 'New enrollments, month by month', 'ta3lim' ); ?></h2>
			<table class="ta3lim-bars" role="presentation">
				<?php foreach ( $months as $ym => $n ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( wp_date( 'M Y', strtotime( $ym . '-15' ) ) ); ?></th>
						<td><span class="ta3lim-bar" style="width: <?php echo esc_attr( (string) round( $n * 100 / $peak ) ); ?>%"></span></td>
						<td class="ta3lim-bars__n"><?php echo (int) $n; ?></td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2><?php esc_html_e( 'Courses', 'ta3lim' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Students', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Completed', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Completion rate', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Active this month', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Rating', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'No enrollments yet.', 'ta3lim' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $id => $row ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-students&course=' . (int) $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></td>
						<td><?php echo (int) $row['students']; ?></td>
						<td><?php echo (int) $row['completed']; ?></td>
						<td><?php echo (int) $row['rate']; ?> %</td>
						<td><?php echo (int) $row['active']; ?></td>
						<td><?php echo $row['reviews'] ? esc_html( number_format_i18n( $row['rating'], 1 ) . ' (' . $row['reviews'] . ')' ) : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
