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
		$color = isset( $input['brand_color'] ) ? sanitize_hex_color( $input['brand_color'] ) : '';
		return array(
			'courses_page'        => isset( $input['courses_page'] ) ? absint( $input['courses_page'] ) : 0,
			'dashboard_page'      => isset( $input['dashboard_page'] ) ? absint( $input['dashboard_page'] ) : 0,
			'courses_per_page'    => isset( $input['courses_per_page'] ) ? max( 1, min( 100, absint( $input['courses_per_page'] ) ) ) : 12,
			'instructor_publish'  => empty( $input['instructor_publish'] ) ? 0 : 1,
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
		$s = wp_parse_args( get_option( 'ta3lim_settings', array() ), ta3lim_default_settings() );
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'Ta3lim settings', 'ta3lim' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'ta3lim' ); ?>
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

				<h2><?php esc_html_e( 'Instructors', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Applications', 'ta3lim' ); ?></th>
						<td><label><input type="checkbox" name="ta3lim_settings[allow_applications]" value="1" <?php checked( $s['allow_applications'] ); ?>> <?php esc_html_e( 'Students can apply to teach from their dashboard', 'ta3lim' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Publishing', 'ta3lim' ); ?></th>
						<td>
							<label><input type="checkbox" name="ta3lim_settings[instructor_publish]" value="1" <?php checked( $s['instructor_publish'] ); ?>> <?php esc_html_e( 'Instructors publish their courses without review', 'ta3lim' ); ?></label>
							<p class="description"><?php esc_html_e( 'Unticked, their courses wait for an administrator in "Pending review".', 'ta3lim' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Look and certificates', 'ta3lim' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ta3lim-color"><?php esc_html_e( 'Main color', 'ta3lim' ); ?></label></th>
						<td><input type="color" id="ta3lim-color" name="ta3lim_settings[brand_color]" value="<?php echo esc_attr( $s['brand_color'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ta3lim-org"><?php esc_html_e( 'Name on certificates', 'ta3lim' ); ?></label></th>
						<td><input type="text" class="regular-text" id="ta3lim-org" name="ta3lim_settings[certificate_org]" value="<?php echo esc_attr( $s['certificate_org'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ta3lim-signer"><?php esc_html_e( 'Signature', 'ta3lim' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="ta3lim-signer" name="ta3lim_settings[certificate_signer]" value="<?php echo esc_attr( $s['certificate_signer'] ); ?>">
							<p class="description"><?php esc_html_e( 'Empty: the instructor of the course signs.', 'ta3lim' ); ?></p>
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
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
