<?php
/**
 * Admin screens: overview, students, quiz attempts, instructors.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Enrollment;
use Ta3lim\Quiz;
use Ta3lim\Quiz_Copy;
use Ta3lim\Roles;
use Ta3lim\Progress;
use Ta3lim\Students;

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
		add_action( 'admin_post_ta3lim_follow', array( __CLASS__, 'handle_follow' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'widget' ) );
	}

	/**
	 * Messages after a redirect.
	 */
	public static function notices() {
		$code = isset( $_GET['ta3lim_done'] ) ? sanitize_key( wp_unslash( $_GET['ta3lim_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$list = array(
			'enrolled'   => array( 'success', __( 'The students are enrolled in the course.', 'ta3lim' ) ),
			'unenrolled' => array( 'success', __( 'The student was removed from the course. Their progress is kept.', 'ta3lim' ) ),
			'reviewed'   => array( 'success', __( 'The grade is saved.', 'ta3lim' ) ),
			'approved'   => array( 'success', __( 'This user is now an instructor.', 'ta3lim' ) ),
			'rejected'   => array( 'success', __( 'The application was declined.', 'ta3lim' ) ),
			'follows'    => array( 'success', __( 'The students of this instructor are saved.', 'ta3lim' ) ),
			'follows_no' => array( 'warning', __( 'Saved, but some names match no account.', 'ta3lim' ) ),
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
	 * What waits for the current user, the most urgent first.
	 *
	 * @return array[] text, url, button.
	 */
	public static function to_do() {
		$viewer = get_current_user_id();
		$list   = array();
		$n      = count( Grading::waiting() );
		if ( $n ) {
			$list[] = array(
				/* translators: %d: number of quizzes and assignments */
				'text'   => sprintf( _n( '%d copy to grade', '%d copies to grade', $n, 'ta3lim' ), $n ),
				'url'    => admin_url( 'admin.php?page=ta3lim-grading' ),
				'button' => __( 'Grade', 'ta3lim' ),
			);
		}
		foreach ( Students::to_publish( $viewer ) as $quiz ) {
			$n      = count( $quiz['students'] );
			$list[] = array(
				/* translators: 1: quiz, 2: number of students */
				'text'   => sprintf( _n( 'Results of “%1$s” to publish: %2$d student waits', 'Results of “%1$s” to publish: %2$d students wait', $n, 'ta3lim' ), $quiz['title'], $n ),
				'url'    => Students::url(),
				'button' => __( 'Publish', 'ta3lim' ),
			);
		}
		if ( ta3lim_option( 'discussions' ) ) {
			$courses = current_user_can( 'edit_others_ta3lim_courses' ) ? wp_list_pluck( Admin::editable_courses(), 'ID' ) : null;
			foreach ( \Ta3lim\Discussions::for_instructor( $viewer, true, 10, $courses ) as $question ) {
				$list[] = array(
					/* translators: 1: student, 2: beginning of the question */
					'text'   => sprintf( __( '%1$s asks: “%2$s”', 'ta3lim' ), $question->comment_author, wp_trim_words( wp_strip_all_tags( $question->comment_content ), 14 ) ),
					'url'    => get_permalink( (int) $question->comment_post_ID ) . '#ta3lim-discussion',
					'button' => __( 'Reply to the question', 'ta3lim' ),
				);
			}
		}
		if ( current_user_can( 'manage_ta3lim' ) ) {
			$n = count( get_users( array( 'meta_key' => '_ta3lim_instructor_application', 'number' => 100, 'fields' => 'ID' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			if ( $n ) {
				$list[] = array(
					/* translators: %d: number of people */
					'text'   => sprintf( _n( '%d person would like to teach', '%d people would like to teach', $n, 'ta3lim' ), $n ),
					'url'    => admin_url( 'admin.php?page=ta3lim-instructors' ),
					'button' => __( 'See', 'ta3lim' ),
				);
			}
			$n = (int) wp_count_posts( 'ta3lim_course' )->pending;
			if ( $n ) {
				$list[] = array(
					/* translators: %d: number of courses */
					'text'   => sprintf( _n( '%d course waits for your approval', '%d courses wait for your approval', $n, 'ta3lim' ), $n ),
					'url'    => admin_url( 'edit.php?post_type=ta3lim_course&post_status=pending' ),
					'button' => __( 'See', 'ta3lim' ),
				);
			}
		}
		return $list;
	}

	/**
	 * On the WordPress dashboard, an instructor finds their students first.
	 */
	public static function widget() {
		$viewer = get_current_user_id();
		if ( Students::can_use( $viewer ) && ! current_user_can( 'manage_ta3lim' ) ) {
			wp_add_dashboard_widget(
				'ta3lim_students',
				__( 'My students', 'ta3lim' ),
				static function () {
					self::followed( 8 );
				},
				null,
				null,
				'normal',
				'high'
			);
		}
	}

	/**
	 * The students the current user follows, each with where they stand.
	 *
	 * @param int $limit Number of lines (0: all).
	 */
	private static function followed( $limit = 0 ) {
		$ids = Students::visible_ids( get_current_user_id() );
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'You follow no student yet. Ask the person in charge of the site which students are yours: they will appear here.', 'ta3lim' ) . '</p>';
			return;
		}
		$totals = \Ta3lim\Activity::totals( $ids );
		$rows   = array();
		foreach ( $ids as $user_id ) {
			$rows[ $user_id ]              = isset( $totals[ $user_id ] ) ? $totals[ $user_id ] : array( 'seconds' => 0, 'last_seen' => null );
			$rows[ $user_id ]['last_seen'] = Students::last_visit( $user_id, $rows[ $user_id ]['last_seen'] );
		}
		if ( $limit ) {
			// The short list shows who came last.
			uasort(
				$rows,
				static function ( $a, $b ) {
					return strcmp( (string) $b['last_seen'], (string) $a['last_seen'] );
				}
			);
			$rows = array_slice( $rows, 0, $limit, true );
		}
		?>
		<table class="widefat striped ta3lim-followed">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Progress', 'ta3lim' ); ?></th>
					<th><?php esc_html_e( 'Last visit', 'ta3lim' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $user_id => $time ) : ?>
					<?php $overview = Students::overview( $user_id ); ?>
					<tr>
						<td><?php self::person( get_userdata( $user_id ), false ); ?></td>
						<td><?php echo (int) $overview['progress']; ?> % <?php esc_html_e( 'overall', 'ta3lim' ); ?><br><span class="description"><?php echo esc_html( Students::now( $overview, $time['seconds'] ) ); ?></span></td>
						<td><?php echo esc_html( Students::ago( $time['last_seen'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( Students::url() ); ?>">
				<?php
				/* translators: %d: number of students */
				echo esc_html( sprintf( _n( 'See my %d student', 'See my %d students', count( $ids ), 'ta3lim' ), count( $ids ) ) );
				?>
			</a>
		</p>
		<?php
	}

	/**
	 * Home: what there is to do, then a few figures.
	 */
	public static function overview() {
		if ( Admin::follows_only() ) {
			$to_do = self::to_do();
			?>
			<div class="wrap ta3lim-admin">
				<h1><?php esc_html_e( 'Home', 'ta3lim' ); ?></h1>
				<?php if ( $to_do ) : ?>
					<h2><?php esc_html_e( 'To do', 'ta3lim' ); ?></h2>
					<?php self::to_do_list( $to_do ); ?>
				<?php endif; ?>
				<h2><?php esc_html_e( 'My students', 'ta3lim' ); ?></h2>
				<?php self::followed( 8 ); ?>
			</div>
			<?php
			return;
		}
		$mine    = Admin::my_ids( 'ta3lim_course' );
		$courses = null === $mine ? (int) wp_count_posts( 'ta3lim_course' )->publish : count( $mine );
		$people  = null === $mine ? Enrollment::count_people( array() ) : ( $mine ? Enrollment::count_people( $mine ) : 0 );
		$latest  = null === $mine ? Enrollment::query( array(), 8 ) : ( $mine ? Enrollment::query( $mine, 8 ) : array() );
		$to_do   = self::to_do();
		$catalog = (int) ta3lim_option( 'courses_page' );
		?>
		<div class="wrap ta3lim-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Home', 'ta3lim' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=ta3lim_course' ) ); ?>"><?php esc_html_e( 'Create a course', 'ta3lim' ); ?></a>
			<hr class="wp-header-end">

			<h2><?php esc_html_e( 'To do', 'ta3lim' ); ?></h2>
			<?php if ( ! $courses && ! $to_do ) : ?>
				<p class="ta3lim-admin__lead"><?php esc_html_e( 'Start with a course: give it a title, add its lessons, then publish it.', 'ta3lim' ); ?></p>
			<?php elseif ( ! $to_do ) : ?>
				<p class="ta3lim-admin__lead"><?php esc_html_e( 'Nothing is waiting for you.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<?php self::to_do_list( $to_do ); ?>
			<?php endif; ?>

			<div class="ta3lim-admin__stats">
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ta3lim_course' ) ); ?>"><strong><?php echo (int) $courses; ?></strong><span><?php esc_html_e( 'Courses', 'ta3lim' ); ?></span></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-students' ) ); ?>"><strong><?php echo (int) $people; ?></strong><span><?php esc_html_e( 'Students', 'ta3lim' ); ?></span></a>
			</div>

			<h2><?php esc_html_e( 'Latest enrollments', 'ta3lim' ); ?></h2>
			<?php self::latest_table( $latest ); ?>
			<p>
				<?php esc_html_e( 'As students see it:', 'ta3lim' ); ?>
				<?php if ( $catalog ) : ?>
					<a href="<?php echo esc_url( get_permalink( $catalog ) ); ?>"><?php esc_html_e( 'View the catalog', 'ta3lim' ); ?></a> ·
				<?php endif; ?>
				<a href="<?php echo esc_url( ta3lim_dashboard_url() ); ?>"><?php esc_html_e( 'View the learning dashboard', 'ta3lim' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * What there is to do, one line and one button each.
	 *
	 * @param array[] $to_do Result of to_do().
	 */
	private static function to_do_list( $to_do ) {
		?>
		<ul class="ta3lim-todo">
			<?php foreach ( $to_do as $item ) : ?>
				<li><span><?php echo esc_html( $item['text'] ); ?></span> <a class="button" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['button'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * A student's name, linked to their record when the user may read it.
	 *
	 * @param \WP_User|false $user  Student.
	 * @param bool           $email Show the e-mail too.
	 */
	private static function person( $user, $email = true ) {
		if ( ! $user ) {
			echo '—';
			return;
		}
		if ( Students::can_view( get_current_user_id(), $user->ID ) ) {
			printf( '<a href="%s"><strong>%s</strong></a>', esc_url( Students::url( $user->ID ) ), esc_html( $user->display_name ) );
		} else {
			echo '<strong>' . esc_html( $user->display_name ) . '</strong>';
		}
		if ( $email ) {
			echo '<br><span class="description">' . esc_html( $user->user_email ) . '</span>';
		}
	}

	/**
	 * The latest enrollments.
	 *
	 * @param object[] $rows Enrollments.
	 */
	private static function latest_table( $rows ) {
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
					<th><?php esc_html_e( 'Enrolled on', 'ta3lim' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php self::person( get_userdata( $row->user_id ), false ); ?></td>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( $row->course_id ) ); ?>"><?php echo esc_html( get_the_title( $row->course_id ) ); ?></a></td>
						<td><?php echo esc_html( ta3lim_date( $row->enrolled_at ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * The courses of one student, with their progress and a button to take them out.
	 *
	 * @param int      $user_id Student.
	 * @param object[] $rows    Enrollments.
	 * @param bool     $open    Unfolded.
	 */
	private static function student_courses( $user_id, $rows, $open ) {
		$done = count( wp_list_filter( $rows, array( 'status' => 'completed' ) ) );
		$n    = count( $rows );
		?>
		<details class="ta3lim-student-courses" <?php echo $open ? 'open' : ''; ?>>
			<summary>
				<?php
				/* translators: %d: number of courses */
				echo esc_html( sprintf( _n( '%d course', '%d courses', $n, 'ta3lim' ), $n ) );
				if ( $done ) {
					/* translators: %d: number of courses */
					echo ', ' . esc_html( sprintf( _n( '%d completed', '%d completed', $done, 'ta3lim' ), $done ) );
				}
				?>
			</summary>
			<ul>
				<?php foreach ( $rows as $row ) : ?>
					<li>
						<span>
							<?php echo esc_html( get_the_title( $row->course_id ) ); ?>:
							<?php
							echo 'completed' === $row->status
								? esc_html__( 'Completed', 'ta3lim' )
								: esc_html( Progress::percent( $user_id, (int) $row->course_id ) . ' %' );
							$cert = 'completed' === $row->status ? \Ta3lim\Certificate::get_for( $user_id, (int) $row->course_id ) : null;
							if ( $cert ) {
								printf( ' <a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( \Ta3lim\Certificate::url( $cert ) ), esc_html__( 'Certificate', 'ta3lim' ) );
							}
							?>
						</span>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Remove this student from the course?', 'ta3lim' ) ) ); ?>);">
							<?php echo ta3lim_nonce_field( 'ta3lim_admin_unenroll' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="action" value="ta3lim_admin_unenroll">
							<input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
							<input type="hidden" name="course_id" value="<?php echo (int) $row->course_id; ?>">
							<button class="button-link button-link-delete" type="submit"><?php esc_html_e( 'Remove from the course', 'ta3lim' ); ?></button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
		<?php
	}

	/**
	 * Students screen: one line per person.
	 */
	public static function students() {
		if ( Admin::follows_only() ) {
			echo '<div class="wrap ta3lim-admin"><h1>' . esc_html__( 'Students', 'ta3lim' ) . '</h1>';
			self::followed();
			echo '</div>';
			return;
		}
		$courses = Admin::editable_courses();
		$mine    = array_map( 'intval', wp_list_pluck( $courses, 'ID' ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$filter = isset( $_GET['course'] ) ? absint( $_GET['course'] ) : 0;
		$search = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$all      = current_user_can( 'edit_others_ta3lim_courses' );
		$filter   = in_array( $filter, $mine, true ) ? $filter : 0;
		$scope    = $filter ? array( $filter ) : ( $all ? array() : $mine );
		$per_page = 50;
		$nobody   = ! $scope && ! $all;
		$total    = $nobody ? 0 : Enrollment::count_people( $scope, $search );
		$people   = $total ? Enrollment::people( $scope, $search, $per_page, ( $paged - 1 ) * $per_page ) : array();
		$groups   = \Ta3lim\Groups::all();
		?>
		<div class="wrap ta3lim-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Students', 'ta3lim' ); ?></h1>
			<?php if ( $courses ) : ?>
				<a class="page-title-action" href="#ta3lim-enroll"><?php esc_html_e( 'Enroll students', 'ta3lim' ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">

			<form method="get" class="ta3lim-admin__filter">
				<input type="hidden" name="page" value="ta3lim-students">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name or e-mail', 'ta3lim' ); ?>" aria-label="<?php esc_attr_e( 'Name or e-mail', 'ta3lim' ); ?>">
				<select name="course" aria-label="<?php esc_attr_e( 'Course', 'ta3lim' ); ?>">
					<option value="0"><?php esc_html_e( 'All courses', 'ta3lim' ); ?></option>
					<?php foreach ( $courses as $course ) : ?>
						<option value="<?php echo (int) $course->ID; ?>" <?php selected( $filter, (int) $course->ID ); ?>><?php echo esc_html( get_the_title( $course ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button"><?php esc_html_e( 'Filter', 'ta3lim' ); ?></button>
				<span class="description">
					<?php
					/* translators: %d: number of students */
					echo esc_html( sprintf( _n( '%d student', '%d students', $total, 'ta3lim' ), $total ) );
					?>
				</span>
			</form>

			<?php if ( ! $people ) : ?>
				<p><?php echo $search || $filter ? esc_html__( 'Nobody matches.', 'ta3lim' ) : esc_html__( 'No students yet.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Courses', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Progress', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Last visit', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Groups', 'ta3lim' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $people as $user_id ) : ?>
							<?php
							$rows = Enrollment::user_courses( $user_id );
							if ( $scope ) {
								$rows = array_values(
									array_filter(
										$rows,
										static function ( $row ) use ( $scope ) {
											return in_array( (int) $row->course_id, $scope, true );
										}
									)
								);
							}
							$names = array();
							foreach ( $groups as $group ) {
								if ( in_array( $user_id, \Ta3lim\Groups::students( $group->ID ), true ) ) {
									$names[] = get_the_title( $group );
								}
							}
							?>
							<tr>
								<td><?php self::person( get_userdata( $user_id ) ); ?></td>
								<td><?php self::student_courses( $user_id, $rows, (bool) $filter ); ?></td>
								<td><?php echo (int) Students::progress( $rows, $user_id ); ?> %</td>
								<td><?php echo esc_html( Students::ago( Students::last_visit( $user_id, \Ta3lim\Activity::last_seen( $user_id ) ) ) ); ?></td>
								<td><?php echo esc_html( $names ? implode( ', ', $names ) : '—' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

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
				<h2 id="ta3lim-enroll"><?php esc_html_e( 'Enroll in a course', 'ta3lim' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php echo ta3lim_nonce_field( 'ta3lim_admin_enroll' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<input type="hidden" name="action" value="ta3lim_admin_enroll">
					<p>
						<label for="ta3lim-enroll-course"><?php esc_html_e( 'Course', 'ta3lim' ); ?></label><br>
						<select id="ta3lim-enroll-course" name="course_id" required>
							<?php foreach ( $courses as $course ) : ?>
								<option value="<?php echo (int) $course->ID; ?>" <?php selected( $filter, (int) $course->ID ); ?>><?php echo esc_html( get_the_title( $course ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p><label for="ta3lim-enroll-users"><?php esc_html_e( 'Students', 'ta3lim' ); ?></label></p>
					<?php People::field( 'users', 'ta3lim-enroll-users', true ); ?>
					<p><button class="button button-primary"><?php esc_html_e( 'Enroll in the course', 'ta3lim' ); ?></button></p>
					<p class="description"><?php esc_html_e( 'Works for closed and full courses too.', 'ta3lim' ); ?></p>
				</form>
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
		// "users" comes from the search by name; "user" was the field before 0.6.
		$text    = isset( $_POST['users'] ) ? sanitize_textarea_field( wp_unslash( $_POST['users'] ) ) : '';
		$text   .= isset( $_POST['user'] ) ? "\n" . sanitize_text_field( wp_unslash( $_POST['user'] ) ) : '';
		$people  = People::read( $text );
		foreach ( $people['ids'] as $user_id ) {
			Enrollment::enroll( $user_id, $course_id );
		}
		if ( $people['unknown'] ) {
			set_transient( 'ta3lim_program_unknown_' . get_current_user_id(), array_slice( $people['unknown'], 0, 50 ), MINUTE_IN_SECONDS );
		}
		self::back( 'ta3lim-students&course=' . $course_id, $people['ids'] ? 'enrolled' : 'no_user' );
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
		// Back to the same list, with its filters.
		$from = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'ta3lim_done', 'unenrolled', $from ? $from : admin_url( 'admin.php?page=ta3lim-students' ) ) );
		exit;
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
			<h1><?php esc_html_e( 'Handed-in quizzes', 'ta3lim' ); ?></h1>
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
						<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Date', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Score', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Result', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'Nothing here.', 'ta3lim' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php $user = get_userdata( $row->user_id ); ?>
						<tr>
							<td><?php echo $user ? esc_html( $user->display_name ) : '—'; ?></td>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $row->id ) ); ?>"><?php echo esc_html( get_the_title( $row->quiz_id ) ); ?></a></td>
							<?php $course = ta3lim_item_course( (int) $row->quiz_id ); ?>
							<td><?php echo $course ? esc_html( get_the_title( $course ) ) : '—'; ?></td>
							<td><?php echo esc_html( ta3lim_date( $row->finished_at ) ); ?></td>
							<td><?php echo esc_html( ta3lim_number( $row->score ) . ' / ' . ta3lim_number( $row->max_score ) ); ?></td>
							<td>
								<?php if ( 'pending' === $row->status ) : ?>
									<a class="button button-small button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $row->id ) ); ?>"><?php esc_html_e( 'Grade', 'ta3lim' ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $labels[ $row->status ] ); ?>
								<?php endif; ?>
								<?php if ( 'left' === $row->end_reason ) : ?>
									<br><em><?php esc_html_e( 'left the quiz', 'ta3lim' ); ?></em>
								<?php endif; ?>
								<br><a href="<?php echo esc_url( Quiz_Copy::url( $row->id ) ); ?>" target="_blank"><?php esc_html_e( 'See the copy (PDF)', 'ta3lim' ); ?></a>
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
			<?php Grading::around( admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $attempt->id ) ); ?>
			<p>
				<?php
				/* translators: 1: score, 2: max score */
				echo esc_html( sprintf( __( 'Current score: %1$s / %2$s', 'ta3lim' ), ta3lim_number( $attempt->score ), ta3lim_number( $attempt->max_score ) ) );
				?>
			</p>
			<?php if ( 'left' === $attempt->end_reason ) : ?>
				<p><strong><?php esc_html_e( 'The student left the quiz before the end: the answers given until then were handed in.', 'ta3lim' ); ?></strong></p>
			<?php endif; ?>
			<p><a class="button" href="<?php echo esc_url( Quiz_Copy::url( $attempt->id ) ); ?>" target="_blank"><?php esc_html_e( 'See the copy (PDF)', 'ta3lim' ); ?></a></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php echo ta3lim_nonce_field( 'ta3lim_review' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
				<?php echo ta3lim_nonce_field( 'ta3lim_instructor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
					<thead>
						<tr>
							<th><?php esc_html_e( 'Instructor', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Students followed', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Courses', 'ta3lim' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $instructors as $user ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $user->display_name ); ?></strong><br><?php echo esc_html( $user->user_email ); ?></td>
								<td><?php \Ta3lim\Follow::form( $user->ID ); ?></td>
								<td>
									<?php
									$n = count( \Ta3lim\Instructors::course_ids( $user->ID ) );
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
	 * Records which students an instructor follows.
	 */
	public static function handle_follow() {
		self::verify( 'ta3lim_follow' );
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! current_user_can( 'manage_ta3lim' ) || ! Roles::is_instructor( $user_id ) ) {
			self::back( 'ta3lim-instructors', 'denied' );
		}
		$list  = static function ( $key ) {
			return isset( $_POST[ $key ] ) ? array_map( 'absint', (array) wp_unslash( $_POST[ $key ] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		};
		$added = People::read( isset( $_POST['add'] ) ? sanitize_textarea_field( wp_unslash( $_POST['add'] ) ) : '' );
		\Ta3lim\Follow::save(
			$user_id,
			isset( $_POST['follow'] ) && 'all' === $_POST['follow'],
			$list( 'groups' ),
			array_merge( $list( 'keep' ), $added['ids'] )
		);
		self::back( 'ta3lim-instructors', $added['unknown'] ? 'follows_no' : 'follows' );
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
