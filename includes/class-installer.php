<?php
/**
 * Activation: database tables, roles, pages.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Installs and upgrades the plugin.
 */
class Installer {

	const DB_VERSION = '7';

	/**
	 * Runs when the plugin is activated.
	 */
	public static function activate() {
		Post_Types::register();
		self::create_tables();
		Roles::install();
		self::create_pages();
		update_option( 'ta3lim_db_version', self::DB_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * Runs when the plugin is deactivated. Data stays.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Upgrades the tables after an update of the plugin.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'ta3lim_db_version' ) === self::DB_VERSION ) {
			return;
		}
		self::create_tables();
		Roles::install();
		update_option( 'ta3lim_db_version', self::DB_VERSION );
		// New content types (assignments, announcements) need their addresses.
		flush_rewrite_rules();
		// Files handed in before 0.5.3 were in the public media library.
		Private_Files::protect_old();
		// Before 0.8.0, a course stayed completed when a step was added to it.
		Progress::sync_all();
	}

	/**
	 * Creates or updates the tables.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix . 'ta3lim_';

		dbDelta(
			"CREATE TABLE {$p}enrollments (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  enrolled_at datetime NOT NULL,
  completed_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_course (user_id,course_id),
  KEY course_id (course_id)
) $collate;
CREATE TABLE {$p}progress (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  completed_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_item (user_id,item_id),
  KEY user_course (user_id,course_id)
) $collate;
CREATE TABLE {$p}quiz_attempts (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  quiz_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'in_progress',
  questions longtext NULL,
  answers longtext NULL,
  results longtext NULL,
  score decimal(10,2) NOT NULL DEFAULT 0,
  max_score decimal(10,2) NOT NULL DEFAULT 0,
  started_at datetime NOT NULL,
  opened_at datetime DEFAULT NULL,
  finished_at datetime DEFAULT NULL,
  end_reason varchar(20) NOT NULL DEFAULT '',
  reviewed_by bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY user_quiz (user_id,quiz_id),
  KEY quiz_status (quiz_id,status)
) $collate;
CREATE TABLE {$p}certificates (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  code varchar(32) NOT NULL,
  issued_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code),
  UNIQUE KEY user_course (user_id,course_id)
) $collate;
CREATE TABLE {$p}submissions (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  assignment_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL DEFAULT 0,
  content longtext NULL,
  files text NULL,
  status varchar(20) NOT NULL DEFAULT 'submitted',
  grade decimal(10,2) DEFAULT NULL,
  feedback text NULL,
  submitted_at datetime NOT NULL,
  graded_at datetime DEFAULT NULL,
  graded_by bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY user_assignment (user_id,assignment_id),
  KEY assignment_status (assignment_id,status)
) $collate;
CREATE TABLE {$p}notifications (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  type varchar(40) NOT NULL DEFAULT '',
  message text NOT NULL,
  url varchar(500) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  read_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY user_read (user_id,read_at)
) $collate;
CREATE TABLE {$p}activity (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  item_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL DEFAULT 0,
  day date NOT NULL,
  hour tinyint(3) unsigned NOT NULL DEFAULT 0,
  seconds int(10) unsigned NOT NULL DEFAULT 0,
  visits int(10) unsigned NOT NULL DEFAULT 0,
  last_seen datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_item_slot (user_id,item_id,day,hour),
  KEY user_day (user_id,day),
  KEY course_user (course_id,user_id)
) $collate;
CREATE TABLE {$p}coaching (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  student_id bigint(20) unsigned NOT NULL,
  author_id bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(20) NOT NULL DEFAULT '',
  body text NULL,
  item_id bigint(20) unsigned NOT NULL DEFAULT 0,
  extra varchar(100) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  read_at datetime DEFAULT NULL,
  done_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY student_kind (student_id,kind)
) $collate;"
		);
	}

	/**
	 * Creates the course catalog and the dashboard pages, once.
	 */
	public static function create_pages() {
		$settings = get_option( 'ta3lim_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();
		$pages    = array(
			'courses_page'   => array( __( 'Courses', 'ta3lim' ), '[ta3lim_courses]' ),
			'dashboard_page' => array( __( 'Learning dashboard', 'ta3lim' ), '[ta3lim_dashboard]' ),
		);
		foreach ( $pages as $key => $page ) {
			$existing = isset( $settings[ $key ] ) ? get_post( (int) $settings[ $key ] ) : null;
			if ( $existing && 'trash' !== $existing->post_status ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page[0],
					'post_content' => '<!-- wp:shortcode -->' . $page[1] . '<!-- /wp:shortcode -->',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$settings[ $key ] = $id;
			}
		}
		update_option( 'ta3lim_settings', wp_parse_args( $settings, ta3lim_default_settings() ) );
	}
}
