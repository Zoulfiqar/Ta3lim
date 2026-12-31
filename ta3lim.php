<?php
/**
 * Plugin Name:       Ta3lim
 * Plugin URI:        https://github.com/Zoulfiqar/Ta3lim
 * Description:       Free and open-source learning management system: courses, lessons, quizzes, progress tracking, dashboards and certificates.
 * Version:           0.8.10
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Ta3lim contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ta3lim
 * Domain Path:       /languages
 * Update URI:        https://github.com/Zoulfiqar/Ta3lim
 *
 * @package Ta3lim
 */

defined( 'ABSPATH' ) || exit;

define( 'TA3LIM_VERSION', '0.8.10' );
define( 'TA3LIM_FILE', __FILE__ );
define( 'TA3LIM_DIR', plugin_dir_path( __FILE__ ) );
define( 'TA3LIM_URL', plugin_dir_url( __FILE__ ) );

require_once TA3LIM_DIR . 'includes/functions.php';

/*
 * Autoloader: Ta3lim\Course_Builder -> includes/class-course-builder.php,
 * Ta3lim\Admin\Pages -> includes/admin/class-pages.php.
 */
spl_autoload_register(
	static function ( $class ) {
		if ( 0 !== strpos( $class, 'Ta3lim\\' ) ) {
			return;
		}
		$parts = explode( '\\', substr( $class, 7 ) );
		$name  = array_pop( $parts );
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = TA3LIM_DIR . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'Ta3lim\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Ta3lim\\Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Ta3lim\\Plugin', 'instance' ) );
