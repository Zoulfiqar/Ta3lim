<?php
/**
 * Bootstrap: wires every part of the plugin.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get (and start) the plugin.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		add_action( 'init', array( 'Ta3lim\\Post_Types', 'register' ) );
		add_action( 'init', array( 'Ta3lim\\Installer', 'maybe_upgrade' ), 20 );

		Roles::hooks();
		Avatar::hooks();
		Post_Types::hooks();
		Actions::hooks();
		Exam::hooks();
		Frontend::hooks();
		Shortcodes::hooks();
		Certificate::hooks();
		Quiz_Copy::hooks();
		Rest::hooks();
		Notifications::hooks();
		Reviews::hooks();
		Discussions::hooks();
		Announcements::hooks();
		Wishlist::hooks();
		Instructors::hooks();
		Drip::hooks();
		Assignments::hooks();
		Live::hooks();
		Path::hooks();
		Progress::hooks();
		Reel::hooks();
		Modules::hooks();
		App_Page::hooks();
		Programs::hooks();
		Groups::hooks();
		Activity::hooks();
		Students::hooks();
		Coaching::hooks();
		Private_Files::hooks();
		Privacy::hooks();

		if ( is_admin() ) {
			Admin\Admin::hooks();
			Admin\Menu::hooks();
			Admin\People::hooks();
			Admin\Course_Builder::hooks();
			Admin\Quiz_Editor::hooks();
			Admin\Pages::hooks();
			Admin\Settings::hooks();
			Admin\Import::hooks();
			Admin\Certificates::hooks();
		}
		Updater::hooks();

		do_action( 'ta3lim_loaded' );
	}

	/**
	 * Translations (languages/ta3lim-<locale>.l10n.php).
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'ta3lim', false, dirname( plugin_basename( TA3LIM_FILE ) ) . '/languages' );
	}
}
