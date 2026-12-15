<?php
/**
 * Admin screens: overview, students, quiz attempts, instructors.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Enrollment;
use Ta3lim\Quiz;
use Ta3lim\Roles;
use Ta3lim\Progress;

defined( 'ABSPATH' ) || exit;

/**
 * Admin pages and their form handlers.
 */
class Pages {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_ta3lim_admin_enroll', array( __CLASS__, 'handle_enroll' ) );
		add_action( 'admin_post_ta3lim_admin_unenroll', array( __CLASS__, 'handle_unenroll' ) );
		add_action( 'admin_post_ta3lim_review', array( __CLASS__, 'handle_review' ) );
		add_action( 'admin_post_ta3lim_instructor', array( __CLASS__, 'handle_instructor' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	/**
	 * Messages after a redirect.
	 */
	public static function notices() {
		$code = isset( $_GET['ta3lim_done'] ) ? sanitize_key( wp_unslash( $_GET['ta3lim_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$list = array(
			'enrolled'   => array( 'success', __( 'The student is enrolled.', 'ta3lim' ) ),
			'unenrolled' => array( 'success', __( 'The student was removed from the course. Their progress is kept.', 'ta3lim' ) ),
			'reviewed'   => array( 'success', __( 'The grade is saved.', 'ta3lim' ) ),
			'approved'   => array( 'success', __( 'This user is now an instructor.', 'ta3lim' ) ),
			'rejected'   => array( 'success', __( 'The application was declined.', 'ta3lim' ) ),
			'revoked'    => array( 'success', __( 'This user is no longer an instructor.', 'ta3lim' ) ),
			'module_in'  => array( 'success', __( 'The students are enrolled in the module.', 'ta3lim' ) ),
			'module_out' => array( 'success', __( 'The students were taken out of the module. Their progress is kept.', 'ta3lim' ) ),
			'no_user'    => array( 'error', __( 'No user found with this email or username.', 'ta3lim' ) ),
			'denied'     => array( 'error', __( 'You are not allowed to do that.', 'ta3lim' ) ),
		);
		if ( isset( $list[ $code ] ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $list[ $code ][0] ), esc_html( $list[ $code ][1] ) );
		}
	}

	/**
	 * Checks the nonce of an admin form.
	 *
	 * @param string $action Action.
	 */
	private static function verify( $action ) {
		check_admin_referer( $action, '_ta3lim_nonce' );
	}

	/**
	 * Back to a page with a message.
	 *
	 * @param string $page Admin page slug (with its query).
	 * @param string $code Message.
	 */
	private static function back( $page, $code ) {
		wp_safe_redirect( add_query_arg( 'ta3lim_done', $code, admin_url( 'admin.php?page=' . $page ) ) );
		exit;
	}

	/**
	 * Overview.
	 */
	public static function overview() {
		$course_ids = Admin::my_ids( 'ta3lim_course' );
		$quiz_ids   = Admin::my_ids( 'ta3lim_quiz' );
		$counts     = wp_count_posts( 'ta3lim_course' );
		$pending    = Quiz::query( array( 'status' => 'pending', 'quiz_ids' => $quiz_ids, 'limit' => 100 ) );
		$students   = null === $course_ids ? Enrollment::count( array() ) : ( $course_ids ? Enrollment::count( $course_ids ) : 0 );
		$latest     = null === $course_ids ? Enrollment::query( array(), 8 ) : ( $course_ids ? Enrollment::query( $course_ids, 8 ) : array() );
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Ta3lim', 'ta3lim' ); ?></h1>
			<p class="ta3lim-admin__lead"><?php esc_html_e( 'Free and open-source learning for WordPress.', 'ta3lim' ); ?></p>
			<div class="ta3lim-admin__stats">
				<div><strong><?php echo null === $course_ids ? (int) $counts->publish : count( $course_ids ); ?></strong><span><?php esc_html_e( 'Courses', 'ta3lim' ); ?></span></div>
				<div><strong><?php echo (int) $students; ?></strong><span><?php esc_html_e( 'Enrollments', 'ta3lim' ); ?></span></div>
				<div><strong><?php echo count( $pending ); ?></strong><span><?php esc_html_e( 'Answers to grade', 'ta3lim' ); ?></span></div>
			</div>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=ta3lim_course' ) ); ?>"><?php esc_html_e( 'Create a course', 'ta3lim' ); ?></a>
				<?php $catalog = (int) ta3lim_option( 'courses_page' ); ?>
				<?php if ( $catalog ) : ?>
					<a class="button" href="<?php echo esc_url( get_permalink( $catalog ) ); ?>"><?php esc_html_e( 'View the catalog', 'ta3lim' ); ?></a>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( ta3lim_dashboard_url() ); ?>"><?php esc_html_e( 'View the learning dashboard', 'ta3lim' ); ?></a>
			</p>
			<h2><?php esc_html_e( 'Latest enrollments', 'ta3lim' ); ?></h2>
			<?php self::enrollment_table( $latest, false ); ?>
		</div>
		<?php
	}

	/**
	 * Table of enrollments.
	 *
	 * @param object[] $rows    Enrollments.
	 * @param bool     $actions Show the remove button.
	 */
	private static function enrollment_table( $rows, $actions ) {
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No enrollments yet.', 'ta3lim' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Progress', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Enrolled on', 'ta3lim' ); ?></th>
					<?php if ( $actions ) : ?>
						<th></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<?php $user = get_userdata( $row->user_id ); ?>
					<tr>
						<td>
							<?php if ( $user && \Ta3lim\Students::can_view( get_current_user_id(), $user->ID ) ) : ?>
								<a href="<?php echo esc_url( \Ta3lim\Students::url( $user->ID ) ); ?>"><strong><?php echo esc_html( $user->display_name ); ?></strong></a>
								<?php echo esc_html( '(' . $user->user_email . ')' ); ?>
							<?php else : ?>
								<?php echo $user ? esc_html( $user->display_name . ' (' . $user->user_email . ')' ) : '—'; ?>
							<?php endif; ?>
						</td>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( $row->course_id ) ); ?>"><?php echo esc_html( get_the_title( $row->course_id ) ); ?></a></td>
						<td>
							<?php
							echo 'completed' === $row->status
								? esc_html__( 'Completed', 'ta3lim' )
								: esc_html( Progress::percent( (int) $row->user_id, (int) $row->course_id ) . '%' );
							$cert = 'completed' === $row->status ? \Ta3lim\Certificate::get_for( (int) $row->user_id, (int) $row->course_id ) : null;
							if ( $cert ) {
								printf( ' · <a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( \Ta3lim\Certificate::url( $cert ) ), esc_html__( 'Certificate', 'ta3lim' ) );
							}
							?>
						</td>
						<td><?php echo esc_html( ta3lim_date( $row->enrolled_at ) ); ?></td>
						<?php if ( $actions ) : ?>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Remove this student from the course?', 'ta3lim' ) ) ); ?>);">
									<?php wp_nonce_field( 'ta3lim_admin_unenroll', '_ta3lim_nonce' ); ?>
									<input type="hidden" name="action" value="ta3lim_admin_unenroll">
									<input type="hidden" name="user_id" value="<?php echo (int) $row->user_id; ?>">
									<input type="hidden" name="course_id" value="<?php echo (int) $row->course_id; ?>">
									<button class="button-link button-link-delete" type="submit"><?php esc_html_e( 'Remove', 'ta3lim' ); ?></button>
								</form>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Students screen.
	 */
	public static function students() {
		$courses = Admin::editable_courses();
		$mine    = wp_list_pluck( $courses, 'ID' );
		$filter  = isset( $_GET['course'] ) ? absint( $_GET['course'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $filter && ! in_array( $filter, array_map( 'intval', $mine ), true ) ) {
			$filter = 0;
		}
		$scope    = $filter ? array( $filter ) : ( current_user_can( 'edit_others_ta3lim_courses' ) ? array() : $mine );
		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page = 50;
		$total    = ( ! $scope && ! current_user_can( 'edit_others_ta3lim_courses' ) ) ? 0 : Enrollment::count( $scope );
		$rows     = $total ? Enrollment::query( $scope, $per_page, ( $paged - 1 ) * $per_page ) : array();
		?>
		<div class="wrap ta3lim-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Students', 'ta3lim' ); ?></h1>
			<?php if ( \Ta3lim\Students::can_use( get_current_user_id() ) ) : ?>
				<a class="page-title-action" href="<?php echo esc_url( \Ta3lim\Students::url() ); ?>"><?php esc_html_e( 'Open the student records', 'ta3lim' ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">

			<form method="get" class="ta3lim-admin__filter">
				<input type="hidden" name="page" value="ta3lim-students">
				<select name="course">
					<option value="0"><?php esc_html_e( 'All my courses', 'ta3lim' ); ?></option>
					<?php foreach ( $courses as $course ) : ?>
						<option value="<?php echo (int) $course->ID; ?>" <?php selected( $filter, (int) $course->ID ); ?>><?php echo esc_html( get_the_title( $course ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button"><?php esc_html_e( 'Filter', 'ta3lim' ); ?></button>
			</form>

			<?php self::enrollment_table( $rows, true ); ?>

			<?php
			if ( $total > $per_page ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $paged,
							'total'   => (int) ceil( $total / $per_page ),
						)
					)
				);
				echo '</div></div>';
			}
			?>

			<?php if ( $courses ) : ?>
				<h2><?php esc_html_e( 'Enroll a student', 'ta3lim' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ta3lim-admin__filter">
					<?php wp_nonce_field( 'ta3lim_admin_enroll', '_ta3lim_nonce' ); ?>
					<input type="hidden" name="action" value="ta3lim_admin_enroll">
					<input type="text" name="user" required placeholder="<?php esc_attr_e( 'Email or username', 'ta3lim' ); ?>" aria-label="<?php esc_attr_e( 'Email or username', 'ta3lim' ); ?>">
					<select name="course_id" required aria-label="<?php esc_attr_e( 'Course', 'ta3lim' ); ?>">
						<?php foreach ( $courses as $course ) : ?>
							<option value="<?php echo (int) $course->ID; ?>" <?php selected( $filter, (int) $course->ID ); ?>><?php echo esc_html( get_the_title( $course ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<button class="button button-primary"><?php esc_html_e( 'Enroll', 'ta3lim' ); ?></button>
				</form>
				<p class="description"><?php esc_html_e( 'Works for closed and full courses too.', 'ta3lim' ); ?></p>
			<?php endif; ?>
			<?php
			/**
			 * More on the Students screen (Ta3lim adds the enrollment in a module).
			 */
			do_action( 'ta3lim_students_screen' );
			?>
		</div>
		<?php
	}

	/**
	 * Manual enrollment.
	 */
	public static function handle_enroll() {
		self::verify( 'ta3lim_admin_enroll' );
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		if ( 'ta3lim_course' !== get_post_type( $course_id ) || ! current_user_can( 'edit_post', $course_id ) ) {
			self::back( 'ta3lim-students', 'denied' );
		}
		$login = isset( $_POST['user'] ) ? sanitize_text_field( wp_unslash( $_POST['user'] ) ) : '';
		$user  = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
		if ( ! $user ) {
			self::back( 'ta3lim-students&course=' . $course_id, 'no_user' );
		}
		Enrollment::enroll( $user->ID, $course_id );
		self::back( 'ta3lim-students&course=' . $course_id, 'enrolled' );
	}

	/**
	 * Removes a student.
	 */
	public static function handle_unenroll() {
		self::verify( 'ta3lim_admin_unenroll' );
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$user_id   = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! current_user_can( 'edit_post', $course_id ) ) {
			self::back( 'ta3lim-students', 'denied' );
		}
		Enrollment::cancel( $user_id, $course_id );
		self::back( 'ta3lim-students&course=' . $course_id, 'unenrolled' );
	}

	/**
	 * Quiz attempts: list, or one attempt to grade.
	 */
	public static function attempts() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['attempt'] ) ? absint( $_GET['attempt'] ) : 0;
		if ( $view ) {
			self::attempt( $view );
			return;
		}
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		// phpcs:enable
		$status  = in_array( $status, array( 'pending', 'passed', 'failed' ), true ) ? $status : '';
		$args    = array( 'status' => $status, 'limit' => 200 );
		$mine    = Admin::my_ids( 'ta3lim_quiz' );
		if ( null !== $mine ) {
			$args['quiz_ids'] = $mine;
		}
		$rows   = Quiz::query( $args );
		$labels = array(
			''        => __( 'All', 'ta3lim' ),
			'pending' => __( 'To grade', 'ta3lim' ),
			'passed'  => __( 'Passed', 'ta3lim' ),
			'failed'  => __( 'Not passed', 'ta3lim' ),
		);
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Quiz attempts', 'ta3lim' ); ?></h1>
			<ul class="subsubsub">
				<?php foreach ( $labels as $key => $label ) : ?>
					<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts' . ( $key ? '&status=' . $key : '' ) ) ); ?>" <?php echo $status === $key ? 'class="current"' : ''; ?>><?php echo esc_html( $label ); ?></a> <?php echo 'failed' === $key ? '' : '|'; ?></li>
				<?php endforeach; ?>
			</ul>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Quiz', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Date', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Score', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Result', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="5"><?php esc_html_e( 'Nothing here.', 'ta3lim' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php $user = get_userdata( $row->user_id ); ?>
						<tr>
							<td><?php echo $user ? esc_html( $user->display_name ) : '—'; ?></td>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $row->id ) ); ?>"><?php echo esc_html( get_the_title( $row->quiz_id ) ); ?></a></td>
							<td><?php echo esc_html( ta3lim_date( $row->finished_at ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $row->score, 1 ) . ' / ' . number_format_i18n( $row->max_score, 1 ) ); ?></td>
							<td>
								<?php if ( 'pending' === $row->status ) : ?>
									<a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $row->id ) ); ?>"><?php esc_html_e( 'Grade', 'ta3lim' ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $labels[ $row->status ] ); ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * One attempt, with the grading form for open answers.
	 *
	 * @param int $attempt_id Attempt.
	 */
	private static function attempt( $attempt_id ) {
		$attempt = Quiz::get_attempt( $attempt_id );
		if ( ! $attempt || ! current_user_can( 'edit_post', $attempt->quiz_id ) ) {
			echo '<div class="wrap"><p>' . esc_html__( 'You are not allowed to do that.', 'ta3lim' ) . '</p></div>';
			return;
		}
		$user = get_userdata( $attempt->user_id );
		?>
		<div class="wrap ta3lim-admin">
			<h1>
				<?php
				/* translators: 1: student, 2: quiz */
				echo esc_html( sprintf( __( '%1$s · %2$s', 'ta3lim' ), $user ? $user->display_name : '—', get_the_title( $attempt->quiz_id ) ) );
				?>
			</h1>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts' ) ); ?>">&larr; <?php esc_html_e( 'All attempts', 'ta3lim' ); ?></a></p>
			<p>
				<?php
				/* translators: 1: score, 2: max score */
				echo esc_html( sprintf( __( 'Current score: %1$s / %2$s', 'ta3lim' ), number_format_i18n( $attempt->score, 1 ), number_format_i18n( $attempt->max_score, 1 ) ) );
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'ta3lim_review', '_ta3lim_nonce' ); ?>
				<input type="hidden" name="action" value="ta3lim_review">
				<input type="hidden" name="attempt_id" value="<?php echo (int) $attempt->id; ?>">
				<ol class="ta3lim-admin__answers">
					<?php
					foreach ( $attempt->questions as $q ) :
						$given  = isset( $attempt->answers[ $q['id'] ] ) ? $attempt->answers[ $q['id'] ] : null;
						$result = isset( $attempt->results[ $q['id'] ] ) ? $attempt->results[ $q['id'] ] : array( 'correct' => null, 'points' => 0 );
						$shown  = Quiz::describe_answer( $q, $given );
						?>
						<li class="<?php echo 'open' === $q['type'] ? 'is-open' : ( $result['correct'] ? 'is-right' : 'is-wrong' ); ?>">
							<div><?php echo wp_kses_post( wpautop( $q['text'] ) ); ?></div>
							<blockquote><?php echo $shown ? nl2br( esc_html( implode( ', ', $shown ) ) ) : '<em>' . esc_html__( 'No answer', 'ta3lim' ) . '</em>'; ?></blockquote>
							<?php if ( 'open' === $q['type'] ) : ?>
								<label>
									<?php esc_html_e( 'Points', 'ta3lim' ); ?>
									<input type="number" step="0.5" min="0" max="<?php echo esc_attr( $q['points'] ); ?>" name="points[<?php echo esc_attr( $q['id'] ); ?>]" value="<?php echo esc_attr( $result['points'] ); ?>"> / <?php echo esc_html( $q['points'] ); ?>
								</label>
							<?php else : ?>
								<p class="description"><?php echo esc_html( $result['points'] . ' / ' . $q['points'] ); ?></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
				<?php submit_button( __( 'Save the grade', 'ta3lim' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Saves a manual grade.
	 */
	public static function handle_review() {
		self::verify( 'ta3lim_review' );
		$attempt = Quiz::get_attempt( isset( $_POST['attempt_id'] ) ? absint( $_POST['attempt_id'] ) : 0 );
		if ( ! $attempt || 'in_progress' === $attempt->status || ! current_user_can( 'edit_post', $attempt->quiz_id ) ) {
			self::back( 'ta3lim-attempts', 'denied' );
		}
		$points = array();
		if ( isset( $_POST['points'] ) && is_array( $_POST['points'] ) ) {
			foreach ( wp_unslash( $_POST['points'] ) as $qid => $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cast below.
				$points[ sanitize_key( $qid ) ] = (float) $value;
			}
		}
		Quiz::review( $attempt, $points, get_current_user_id() );
		self::back( 'ta3lim-attempts&attempt=' . (int) $attempt->id, 'reviewed' );
	}

	/**
	 * Instructors and applications.
	 */
	public static function instructors() {
		$applicants  = get_users( array( 'meta_key' => '_ta3lim_instructor_application', 'number' => 100 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$instructors = get_users( array( 'role' => Roles::INSTRUCTOR, 'number' => 500 ) );
		$button      = static function ( $user_id, $decision, $label, $class ) {
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
				<?php wp_nonce_field( 'ta3lim_instructor', '_ta3lim_nonce' ); ?>
				<input type="hidden" name="action" value="ta3lim_instructor">
				<input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
				<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
				<button class="button <?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
			</form>
			<?php
		};
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Instructors', 'ta3lim' ); ?></h1>

			<h2><?php esc_html_e( 'Applications', 'ta3lim' ); ?></h2>
			<?php if ( ! $applicants ) : ?>
				<p><?php esc_html_e( 'No application for now.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<tbody>
						<?php foreach ( $applicants as $user ) : ?>
							<?php $app = get_user_meta( $user->ID, '_ta3lim_instructor_application', true ); ?>
							<tr>
								<td><strong><?php echo esc_html( $user->display_name ); ?></strong><br><?php echo esc_html( $user->user_email ); ?></td>
								<td><?php echo nl2br( esc_html( is_array( $app ) && isset( $app['message'] ) ? $app['message'] : '' ) ); ?></td>
								<td>
									<?php $button( $user->ID, 'approve', __( 'Approve', 'ta3lim' ), 'button-primary' ); ?>
									<?php $button( $user->ID, 'reject', __( 'Decline', 'ta3lim' ), '' ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Current instructors', 'ta3lim' ); ?></h2>
			<?php if ( ! $instructors ) : ?>
				<p><?php esc_html_e( 'No instructor yet. Administrators can always create courses.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<tbody>
						<?php foreach ( $instructors as $user ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $user->display_name ); ?></strong><br><?php echo esc_html( $user->user_email ); ?></td>
								<td>
									<?php
									$n = count_user_posts( $user->ID, 'ta3lim_course' );
									/* translators: %d: number of courses */
									echo esc_html( sprintf( _n( '%d course', '%d courses', $n, 'ta3lim' ), $n ) );
									?>
								</td>
								<td><?php $button( $user->ID, 'revoke', __( 'Remove the instructor role', 'ta3lim' ), '' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'You can also give the Instructor role from the user profile.', 'ta3lim' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Approve, decline or revoke an instructor.
	 */
	public static function handle_instructor() {
		self::verify( 'ta3lim_instructor' );
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			self::back( 'ta3lim-instructors', 'denied' );
		}
		$user_id  = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$decision = isset( $_POST['decision'] ) ? sanitize_key( $_POST['decision'] ) : '';
		$user     = get_userdata( $user_id );
		if ( ! $user ) {
			self::back( 'ta3lim-instructors', 'no_user' );
		}
		if ( 'approve' === $decision ) {
			Roles::make_instructor( $user_id );
			self::back( 'ta3lim-instructors', 'approved' );
		}
		if ( 'revoke' === $decision ) {
			$user->remove_role( Roles::INSTRUCTOR );
			if ( ! $user->roles ) {
				$user->add_role( get_option( 'default_role', 'subscriber' ) );
			}
			self::back( 'ta3lim-instructors', 'revoked' );
		}
		delete_user_meta( $user_id, '_ta3lim_instructor_application' );
		self::back( 'ta3lim-instructors', 'rejected' );
	}
}
