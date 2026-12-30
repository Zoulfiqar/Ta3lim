<?php
/**
 * Settings screen.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Ta3lim > Settings.
 */
class Settings {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter(
			'option_page_capability_ta3lim',
			static function () {
				return 'manage_ta3lim';
			}
		);
	}

	/**
	 * Registers the option.
	 */
	public static function register() {
		register_setting(
			'ta3lim',
			'ta3lim_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => ta3lim_default_settings(),
			)
		);
	}

	/**
	 * Cleans the submitted settings.
	 *
	 * @param mixed $input Raw.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$color  = isset( $input['brand_color'] ) ? sanitize_hex_color( $input['brand_color'] ) : '';
		$hide   = isset( $input['hide_blocks'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $input['hide_blocks'] ), array_keys( ta3lim_course_blocks() ) ) ) : array();
		$emails = array();
		foreach ( array_keys( ta3lim_email_events() ) as $event ) {
			$emails[ $event ] = empty( $input['emails'][ $event ] ) ? 0 : 1;
		}
		$method = isset( $input['quiz_grade_method'] ) ? sanitize_key( $input['quiz_grade_method'] ) : 'highest';
		return array(
			'login_to_view'       => empty( $input['login_to_view'] ) ? 0 : 1,
			'course_reset'        => empty( $input['course_reset'] ) ? 0 : 1,
			'programs_only'       => empty( $input['programs_only'] ) ? 0 : 1,
			'hide_blocks'         => $hide,
			'reviews'             => empty( $input['reviews'] ) ? 0 : 1,
			'reviews_moderation'  => empty( $input['reviews_moderation'] ) ? 0 : 1,
			'discussions'         => empty( $input['discussions'] ) ? 0 : 1,
			'wishlist'            => empty( $input['wishlist'] ) ? 0 : 1,
			'quiz_grade_method'   => in_array( $method, array( 'highest', 'average', 'first', 'last' ), true ) ? $method : 'highest',
			'quiz_time_up'        => isset( $input['quiz_time_up'] ) && 'abandon' === $input['quiz_time_up'] ? 'abandon' : 'submit',
			'assignment_max_mb'   => isset( $input['assignment_max_mb'] ) ? max( 1, min( 512, absint( $input['assignment_max_mb'] ) ) ) : 10,
			'emails'              => $emails,
			'courses_page'        => isset( $input['courses_page'] ) ? absint( $input['courses_page'] ) : 0,
			'dashboard_page'      => isset( $input['dashboard_page'] ) ? absint( $input['dashboard_page'] ) : 0,
			'courses_per_page'    => isset( $input['courses_per_page'] ) ? max( 1, min( 100, absint( $input['courses_per_page'] ) ) ) : 12,
			'instructor_publish'  => empty( $input['instructor_publish'] ) ? 0 : 1,
			'instructors_read'    => empty( $input['instructors_read'] ) ? 0 : 1,
			'allow_applications'  => empty( $input['allow_applications'] ) ? 0 : 1,
			'brand_color'         => $color ? $color : '#2547B5',
			'certificate_org'     => isset( $input['certificate_org'] ) ? sanitize_text_field( $input['certificate_org'] ) : '',
			'certificate_signer'  => isset( $input['certificate_signer'] ) ? sanitize_text_field( $input['certificate_signer'] ) : '',
			'delete_on_uninstall' => empty( $input['delete_on_uninstall'] ) ? 0 : 1,
		);
	}

	/**
	 * The page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_ta3lim' ) ) {
			return;
		}
		wp_enqueue_script( 'ta3lim-settings', TA3LIM_URL . 'assets/js/settings.js', array(), TA3LIM_VERSION, true );
		$sections = array(
			'general'     => __( 'General', 'ta3lim' ),
			'courses'     => __( 'Courses', 'ta3lim' ),
			'quizzes'     => __( 'Quizzes and assignments', 'ta3lim' ),
			'emails'      => __( 'E-mails', 'ta3lim' ),
			'instructors' => __( 'Instructors', 'ta3lim' ),
		);
		$s = wp_parse_args( get_option( 'ta3lim_settings', array() ), ta3lim_default_settings() );
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Ta3lim settings', 'ta3lim' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php" class="ta3lim-settings">
				<?php settings_fields( 'ta3lim' ); ?>
				<ul class="subsubsub ta3lim-settings__nav">
					<?php foreach ( $sections as $key => $label ) : ?>
						<li><a href="#" data-show="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
				<div data-section="general">
				<h2><?php esc_html_e( 'Pages', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ta3lim-courses-page"><?php esc_html_e( 'Course catalog', 'ta3lim' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'ta3lim_settings[courses_page]',
									'id'                => 'ta3lim-courses-page',
									'selected'          => (int) $s['courses_page'],
									'show_option_none'  => esc_html__( '— Choose a page —', 'ta3lim' ),
									'option_none_value' => 0,
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'The page with the [ta3lim_courses] shortcode.', 'ta3lim' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ta3lim-dashboard-page"><?php esc_html_e( 'Learning dashboard', 'ta3lim' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'ta3lim_settings[dashboard_page]',
									'id'                => 'ta3lim-dashboard-page',
									'selected'          => (int) $s['dashboard_page'],
									'show_option_none'  => esc_html__( '— Choose a page —', 'ta3lim' ),
									'option_none_value' => 0,
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'The page with the [ta3lim_dashboard] shortcode.', 'ta3lim' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ta3lim-per-page"><?php esc_html_e( 'Courses per page', 'ta3lim' ); ?></label></th>
						<td><input type="number" min="1" max="100" class="small-text" id="ta3lim-per-page" name="ta3lim_settings[courses_per_page]" value="<?php echo (int) $s['courses_per_page']; ?>"></td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Look and certificates', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ta3lim-color"><?php esc_html_e( 'Main color', 'ta3lim' ); ?></label></th>
						<td><input type="color" id="ta3lim-color" name="ta3lim_settings[brand_color]" value="<?php echo esc_attr( $s['brand_color'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Certificates', 'ta3lim' ); ?></th>
						<td>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=ta3lim-certificate' ) ); ?>"><?php esc_html_e( 'Design the certificate', 'ta3lim' ); ?></a>
							<?php // Kept from 0.2: the certificate editor reads them until its first save. ?>
							<input type="hidden" name="ta3lim_settings[certificate_org]" value="<?php echo esc_attr( $s['certificate_org'] ); ?>">
							<input type="hidden" name="ta3lim_settings[certificate_signer]" value="<?php echo esc_attr( $s['certificate_signer'] ); ?>">
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Uninstall', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Data', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Delete all courses, progress and certificates when the plugin is deleted', 'ta3lim' ); ?></label></td>
					</tr>
				</table>
				</div>
				<div data-section="courses">
				<h2><?php esc_html_e( 'Courses', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Visitors', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[login_to_view]" value="1" <?php checked( $s['login_to_view'] ); ?>> <?php esc_html_e( 'Only logged-in people can see the courses', 'ta3lim' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Enrollment', 'ta3lim' ); ?></th>
						<td>
							<label><input type="checkbox" name="ta3lim_settings[programs_only]" value="1" <?php checked( $s['programs_only'] ); ?>> <?php esc_html_e( 'Students follow only the programmes you assign them', 'ta3lim' ); ?></label>
							<p class="description">
								<?php esc_html_e( 'The “Enroll” button disappears: students are enrolled in the courses of their programmes as these open. Build the programmes in Ta3lim > Students > Programmes.', 'ta3lim' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Start over', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[course_reset]" value="1" <?php checked( $s['course_reset'] ); ?>> <?php esc_html_e( 'Students can clear their progress and start a course again', 'ta3lim' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Hide on the course page', 'ta3lim' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( ta3lim_course_blocks() as $key => $label ) : ?>
									<label><input type="checkbox" name="ta3lim_settings[hide_blocks][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $s['hide_blocks'], true ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Community', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Reviews', 'ta3lim' ); ?></th>
						<td>
							<label><input type="checkbox" name="ta3lim_settings[reviews]" value="1" <?php checked( $s['reviews'] ); ?>> <?php esc_html_e( 'Students can rate the courses they follow', 'ta3lim' ); ?></label><br>
							<label><input type="checkbox" name="ta3lim_settings[reviews_moderation]" value="1" <?php checked( $s['reviews_moderation'] ); ?>> <?php esc_html_e( 'Reviews wait for approval in Comments', 'ta3lim' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Questions and answers', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[discussions]" value="1" <?php checked( $s['discussions'] ); ?>> <?php esc_html_e( 'Students can ask questions under the course and its lessons', 'ta3lim' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Wishlist', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[wishlist]" value="1" <?php checked( $s['wishlist'] ); ?>> <?php esc_html_e( 'Students can keep courses for later', 'ta3lim' ); ?></label></td>
					</tr>
				</table>
				</div>
				<div data-section="quizzes">
				<h2><?php esc_html_e( 'Quizzes and assignments', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ta3lim-grade-method"><?php esc_html_e( 'Grade of a quiz taken several times', 'ta3lim' ); ?></label></th>
						<td>
							<select id="ta3lim-grade-method" name="ta3lim_settings[quiz_grade_method]">
								<?php
								$methods = array(
									'highest' => __( 'Best attempt', 'ta3lim' ),
									'average' => __( 'Average of the attempts', 'ta3lim' ),
									'first'   => __( 'First attempt', 'ta3lim' ),
									'last'    => __( 'Last attempt', 'ta3lim' ),
								);
								foreach ( $methods as $key => $label ) {
									echo '<option value="' . esc_attr( $key ) . '" ' . selected( $s['quiz_grade_method'], $key, false ) . '>' . esc_html( $label ) . '</option>';
								}
								?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'When the time is up', 'ta3lim' ); ?></th>
						<td>
							<label><input type="radio" name="ta3lim_settings[quiz_time_up]" value="submit" <?php checked( $s['quiz_time_up'], 'submit' ); ?>> <?php esc_html_e( 'The answers given so far are graded', 'ta3lim' ); ?></label><br>
							<label><input type="radio" name="ta3lim_settings[quiz_time_up]" value="abandon" <?php checked( $s['quiz_time_up'], 'abandon' ); ?>> <?php esc_html_e( 'The attempt counts as failed', 'ta3lim' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ta3lim-max-mb"><?php esc_html_e( 'Largest file for an assignment', 'ta3lim' ); ?></label></th>
						<td>
							<input type="number" min="1" max="512" class="small-text" id="ta3lim-max-mb" name="ta3lim_settings[assignment_max_mb]" value="<?php echo (int) $s['assignment_max_mb']; ?>"> <?php esc_html_e( 'MB', 'ta3lim' ); ?>
							<p class="description">
								<?php
								/* translators: %s: size */
								echo esc_html( sprintf( __( 'Your server accepts up to %s per file.', 'ta3lim' ), size_format( wp_max_upload_size() ) ) );
								?>
							</p>
						</td>
					</tr>
				</table>
				</div>
				<div data-section="emails">
				<h2><?php esc_html_e( 'E-mails', 'ta3lim' ); ?></h2>
				<p><?php esc_html_e( 'Notifications always appear in the dashboard. Choose which ones are also sent by e-mail.', 'ta3lim' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Send an e-mail when', 'ta3lim' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( ta3lim_email_events() as $key => $label ) : ?>
									<label><input type="checkbox" name="ta3lim_settings[emails][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! isset( $s['emails'][ $key ] ) || ! empty( $s['emails'][ $key ] ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>
				</div>
				<div data-section="instructors">
				<h2><?php esc_html_e( 'Instructors', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Applications', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[allow_applications]" value="1" <?php checked( $s['allow_applications'] ); ?>> <?php esc_html_e( 'Students can apply to teach from their dashboard', 'ta3lim' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Reading', 'ta3lim' ); ?></th>
						<td>
							<label><input type="checkbox" name="ta3lim_settings[instructors_read]" value="1" <?php checked( $s['instructors_read'] ); ?>> <?php esc_html_e( 'Every instructor reads all the lessons, those of the other courses too', 'ta3lim' ); ?></label>
							<p class="description"><?php esc_html_e( 'They only edit their own courses, and the quizzes stay for the students. The students of each instructor are chosen in Ta3lim > Instructors.', 'ta3lim' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Publishing', 'ta3lim' ); ?></th>
						<td>
							<label><input type="checkbox" name="ta3lim_settings[instructor_publish]" value="1" <?php checked( $s['instructor_publish'] ); ?>> <?php esc_html_e( 'Instructors publish their courses without review', 'ta3lim' ); ?></label>
							<p class="description"><?php esc_html_e( 'Unticked, their courses wait for an administrator in "Pending review".', 'ta3lim' ); ?></p>
						</td>
					</tr>
				</table>
				</div>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
