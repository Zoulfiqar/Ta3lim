<?php
/**
 * "Full screen" page template: the page alone, under a slim bar, without the
 * theme's header and footer. Made for the module catalogue and the paths on a phone.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the template to the page "Template" list, for classic and block themes.
 */
class App_Page {

	const SLUG = 'ta3lim-app';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'theme_page_templates', array( __CLASS__, 'register' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Is the current page using the template?
	 *
	 * @return bool
	 */
	public static function is_app() {
		return is_page() && self::SLUG === get_page_template_slug( get_queried_object_id() );
	}

	/**
	 * Lists the template.
	 *
	 * @param string[] $templates Templates.
	 * @return string[]
	 */
	public static function register( $templates ) {
		$templates[ self::SLUG ] = __( 'Ta3lim: full screen', 'ta3lim' );
		return $templates;
	}

	/**
	 * Uses our file for pages set to the template (a theme can override it in ta3lim/page-app.php).
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::is_app() ) {
			return $template;
		}
		$override = locate_template( 'ta3lim/page-app.php' );
		return $override ? $override : TA3LIM_DIR . 'templates/page-app.php';
	}

	/**
	 * Body class.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_app() ) {
			$classes[] = 'ta3lim-app';
		}
		return $classes;
	}
}
