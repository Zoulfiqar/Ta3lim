<?php
/**
 * Admin page: import from Tutor LMS.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Importer_Tutor;

defined( 'ABSPATH' ) || exit;

/**
 * Import page.
 */
class Import {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'wp_ajax_ta3lim_import_tutor', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_ta3lim_import_tutor', array( __CLASS__, 'post' ) );
	}

	/**
	 * Submenu, only when there is something to import.
	 */
	public static function menu() {
		if ( current_user_can( 'manage_ta3lim' ) && Importer_Tutor::has_data() ) {
			add_submenu_page( 'ta3lim', __( 'Import from Tutor LMS', 'ta3lim' ), __( 'Import', 'ta3lim' ), 'manage_ta3lim', 'ta3lim-import', array( __CLASS__, 'page' ) );
		}
	}

	/**
	 * Imports the courses asked for.
	 *
	 * @param int[] $ids Tutor courses.
	 * @return array[] Reports (or error messages).
	 */
	private static function run( $ids ) {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
		$importer = new Importer_Tutor();
		$reports  = array();
		foreach ( $ids as $id ) {
			$report    = $importer->import_course( $id );
			$reports[] = is_wp_error( $report ) ? array( 'source' => $id, 'error' => $report->get_error_message() ) : $report;
		}
		return $reports;
	}

	/**
	 * One course, from the page's script.
	 */
	public static function ajax() {
		check_ajax_referer( 'ta3lim_import_tutor', 'nonce' );
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			wp_send_json_error( __( 'You are not allowed to do that.', 'ta3lim' ), 403 );
		}
		$id      = isset( $_POST['course'] ) ? absint( $_POST['course'] ) : 0;
		$reports = self::run( array( $id ) );
		$report  = $reports[0];
		if ( isset( $report['error'] ) ) {
			wp_send_json_error( $report['error'] );
		}
		$report['summary'] = self::summary( $report );
		$report['link']    = (string) get_edit_post_link( $report['course'], 'raw' );
		wp_send_json_success( $report );
	}

	/**
	 * All checked courses at once (without JavaScript).
	 */
	public static function post() {
		check_admin_referer( 'ta3lim_import_tutor', 'nonce' );
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ta3lim' ), 403 );
		}
		$ids = isset( $_POST['courses'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['courses'] ) ) : array();
		set_transient( 'ta3lim_import_' . get_current_user_id(), self::run( array_filter( $ids ) ), HOUR_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=ta3lim-import&done=1' ) );
		exit;
	}

	/**
	 * One line about an imported course.
	 *
	 * @param array $r Report.
	 * @return string
	 */
	private static function summary( $r ) {
		return sprintf(
			/* translators: 1: lessons, 2: quizzes, 3: questions, 4: students, 5: completions, 6: quiz attempts. */
			__( '%1$d lessons, %2$d quizzes (%3$d questions), %4$d students, %5$d completed, %6$d quiz results.', 'ta3lim' ),
			$r['lessons'],
			$r['quizzes'],
			$r['questions'],
			$r['students'],
			$r['completions'],
			$r['attempts']
		) . ' ' . sprintf(
			/* translators: 1: assignments, 2: handed-in assignments, 3: reviews, 4: questions, 5: announcements. */
			__( '%1$d assignments (%2$d handed in), %3$d reviews, %4$d questions, %5$d announcements.', 'ta3lim' ),
			$r['assignments'],
			$r['submissions'],
			$r['reviews'],
			$r['questions_asked'],
			$r['announcements']
		);
	}

	/**
	 * A report, as HTML.
	 *
	 * @param array $r Report.
	 */
	private static function print_report( $r ) {
		if ( isset( $r['error'] ) ) {
			printf( '<li class="ta3lim-import__error">%s</li>', esc_html( $r['error'] ) );
			return;
		}
		echo '<li><strong><a href="' . esc_url( (string) get_edit_post_link( $r['course'] ) ) . '">' . esc_html( $r['title'] ) . '</a></strong> : ' . esc_html( self::summary( $r ) );
		if ( $r['notes'] ) {
			echo '<ul>';
			foreach ( $r['notes'] as $note ) {
				echo '<li>' . esc_html( $note ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</li>';
	}

	/**
	 * The page.
	 */
	public static function page() {
		$courses = Importer_Tutor::courses();
		$key     = 'ta3lim_import_' . get_current_user_id();
		$last    = isset( $_GET['done'] ) ? get_transient( $key ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $last ) {
			delete_transient( $key );
		}
		wp_enqueue_script( 'ta3lim-import', TA3LIM_URL . 'assets/js/import.js', array(), TA3LIM_VERSION, true );
		wp_localize_script(
			'ta3lim-import',
			'ta3limImport',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'ta3lim_import_tutor' ),
				'i18n'  => array(
					'running' => __( 'Importing %1$d of %2$d…', 'ta3lim' ),
					'done'    => __( 'Import finished.', 'ta3lim' ),
					'failed'  => __( 'This course could not be imported:', 'ta3lim' ),
					'none'    => __( 'Check at least one course.', 'ta3lim' ),
					'open'    => __( 'Open', 'ta3lim' ),
				),
			)
		);
		?>
		<div class="wrap ta3lim-admin ta3lim-import">
			<h1><?php esc_html_e( 'Import from Tutor LMS', 'ta3lim' ); ?></h1>
			<p><?php esc_html_e( 'Ta3lim copies your Tutor courses with their topics, lessons, quizzes, students, progress, quiz results and certificates. Tutor’s data is not changed: you can import again at any time, the copies are updated instead of duplicated.', 'ta3lim' ); ?></p>
			<p><?php esc_html_e( 'Make a backup of your site before the first import, and try it on a copy of the site if you can.', 'ta3lim' ); ?></p>

			<?php if ( $last ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Import finished.', 'ta3lim' ); ?></p></div>
				<ul class="ta3lim-import__reports">
					<?php
					foreach ( (array) $last as $report ) {
						self::print_report( $report );
					}
					?>
				</ul>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ta3lim-import-form">
				<input type="hidden" name="action" value="ta3lim_import_tutor">
				<?php wp_nonce_field( 'ta3lim_import_tutor', 'nonce' ); ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<td class="check-column"><input type="checkbox" id="ta3lim-import-all" checked aria-label="<?php esc_attr_e( 'Select all', 'ta3lim' ); ?>"></td>
							<th><?php esc_html_e( 'Tutor course', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Status', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'In Ta3lim', 'ta3lim' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $courses as $course ) : ?>
							<tr data-course="<?php echo (int) $course->ID; ?>">
								<th class="check-column"><input type="checkbox" name="courses[]" value="<?php echo (int) $course->ID; ?>" checked aria-label="<?php echo esc_attr( $course->post_title ); ?>"></th>
								<td><?php echo esc_html( $course->post_title ); ?></td>
								<td><?php echo esc_html( get_post_status_object( $course->post_status ) ? get_post_status_object( $course->post_status )->label : $course->post_status ); ?></td>
								<td class="ta3lim-import__state">
									<?php if ( $course->ta3lim_id ) : ?>
										<a href="<?php echo esc_url( (string) get_edit_post_link( $course->ta3lim_id ) ); ?>"><?php esc_html_e( 'Imported', 'ta3lim' ); ?></a>
									<?php else : ?>
										<?php esc_html_e( 'Not yet', 'ta3lim' ); ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<button type="submit" class="button button-primary" id="ta3lim-import-start"><?php esc_html_e( 'Import the checked courses', 'ta3lim' ); ?></button>
				</p>
				<div class="ta3lim-import__progress" hidden>
					<progress max="1" value="0"></progress>
					<p class="ta3lim-import__status" role="status" aria-live="polite"></p>
				</div>
				<ul class="ta3lim-import__reports" id="ta3lim-import-reports"></ul>
			</form>
		</div>
		<?php
	}
}
