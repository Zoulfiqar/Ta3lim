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
		// After every template of the plugin is chosen, the one of a quiz being taken (99) included.
		add_filter( 'template_include', array( __CLASS__, 'own_viewport' ), 1000 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Is the current page using the template? A category address showing its
	 * path uses it too.
	 *
	 * @return bool
	 */
	public static function is_app() {
		return ( is_page() && self::SLUG === get_page_template_slug( get_queried_object_id() ) ) || Path::shows_archive() || self::is_single();
	}

	/**
	 * Is this a course, lesson, quiz or assignment shown in the full screen frame?
	 * Off by default: the theme frames them, unless the site turns this on.
	 *
	 * @return bool
	 */
	public static function is_single() {
		if ( ! is_singular( array_merge( array( 'ta3lim_course' ), ta3lim_item_types() ) ) ) {
			return false;
		}
		/**
		 * Show courses, lessons, quizzes and assignments in the full screen frame,
		 * without the theme's header, footer and page title.
		 *
		 * @param bool     $on   Default false.
		 * @param \WP_Post $post The course or step.
		 */
		return (bool) apply_filters( 'ta3lim_app_singles', false, get_queried_object() );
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
	 * Uses our file for pages set to the template, and for a category address
	 * showing its path, and for courses and their steps when the site asks for it
	 * (a theme can override them in ta3lim/page-app.php, ta3lim/path-archive.php
	 * and ta3lim/single-app.php).
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function template( $template ) {
		if ( ! self::is_app() ) {
			return $template;
		}
		if ( self::is_single() ) {
			$file = 'single-app.php';
		} elseif ( Path::shows_archive() ) {
			$file = 'path-archive.php';
		} else {
			$file = 'page-app.php';
		}
		$override = locate_template( 'ta3lim/' . $file );
		return $override ? $override : TA3LIM_DIR . 'templates/' . $file;
	}

	/**
	 * Our full screen files write their own viewport tag. With a block theme,
	 * WordPress adds a second one, which wins and turns the safe areas off.
	 *
	 * @param string $template Template file.
	 * @return string The same file.
	 */
	public static function own_viewport( $template ) {
		if ( in_array( basename( $template ), array( 'page-app.php', 'path-archive.php', 'single-app.php', 'quiz-app.php' ), true ) ) {
			remove_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );
		}
		return $template;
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
			if ( self::is_single() ) {
				$classes[] = 'ta3lim-app--single';
			}
		}
		return $classes;
	}
}
