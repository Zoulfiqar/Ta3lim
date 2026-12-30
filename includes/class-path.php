<?php
/**
 * Learning paths: the courses of a category shown as a path, [ta3lim_path].
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * A course category can be a path: its courses in order (the course "Order"
 * field), each one done, current, open or locked for the student. A category
 * set to "in order" opens each course only once the one before is completed.
 */
class Path {

	const IN_ORDER = 'ta3lim_in_order';
	const PAGE     = 'ta3lim_path_page';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_shortcode( 'ta3lim_path', array( __CLASS__, 'shortcode' ) );
		add_filter( 'ta3lim_can_enroll', array( __CLASS__, 'check_order' ), 10, 3 );
		add_action( 'ta3lim_course_cat_add_form_fields', array( __CLASS__, 'add_field' ) );
		add_action( 'ta3lim_course_cat_edit_form_fields', array( __CLASS__, 'edit_field' ) );
		add_action( 'created_ta3lim_course_cat', array( __CLASS__, 'save_field' ) );
		add_action( 'edited_ta3lim_course_cat', array( __CLASS__, 'save_field' ) );
		// After the login wall (priority 10), which keeps its say on the category pages.
		add_action( 'template_redirect', array( __CLASS__, 'archive_redirect' ), 20 );
	}

	/**
	 * Does the category address show the path in place of the theme's list of courses?
	 *
	 * @return bool
	 */
	public static function shows_archive() {
		if ( ! is_tax( 'ta3lim_course_cat' ) ) {
			return false;
		}
		/**
		 * Show the path on the category address (true), or leave the theme's archive (false).
		 *
		 * @param bool     $show Default true.
		 * @param \WP_Term $term Category.
		 */
		return (bool) apply_filters( 'ta3lim_path_archive', true, get_queried_object() );
	}

	/**
	 * The category address leads to the page that shows its path, when there is one.
	 * Without such a page, the address shows the path itself (see App_Page::template).
	 */
	public static function archive_redirect() {
		if ( ! self::shows_archive() || is_feed() ) {
			return;
		}
		$term = get_queried_object();
		$page = self::find_page( $term );
		if ( $page ) {
			// Not 301: the page of a path can change, and browsers keep a 301 for good.
			wp_safe_redirect( get_permalink( $page ), 302 );
			exit;
		}
	}

	/**
	 * The published page holding [ta3lim_path] for this category: the one remembered,
	 * or else the first found (then remembered).
	 *
	 * @param \WP_Term $term Category.
	 * @return int Page ID, or 0.
	 */
	public static function find_page( $term ) {
		$page = (int) get_term_meta( $term->term_id, self::PAGE, true );
		if ( $page && 'publish' === get_post_status( $page ) && has_shortcode( (string) get_post_field( 'post_content', $page ), 'ta3lim_path' ) ) {
			return $page;
		}
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				's'              => 'ta3lim_path',
				'posts_per_page' => 50,
				'no_found_rows'  => true,
			)
		);
		foreach ( $pages as $candidate ) {
			if ( ! preg_match_all( '/' . get_shortcode_regex( array( 'ta3lim_path' ) ) . '/', $candidate->post_content, $found, PREG_SET_ORDER ) ) {
				continue;
			}
			foreach ( $found as $shortcode ) {
				$atts     = shortcode_parse_atts( $shortcode[3] );
				$category = is_array( $atts ) && isset( $atts['category'] ) ? (string) $atts['category'] : '';
				if ( sanitize_title( $category ) === $term->slug || ( is_numeric( $category ) && (int) $category === (int) $term->term_id ) ) {
					update_term_meta( $term->term_id, self::PAGE, (int) $candidate->ID );
					return (int) $candidate->ID;
				}
			}
		}
		if ( $page ) {
			delete_term_meta( $term->term_id, self::PAGE );
		}
		return 0;
	}

	/**
	 * Does this category open its courses one after the other?
	 *
	 * @param int $term_id Category.
	 * @return bool
	 */
	public static function in_order( $term_id ) {
		return '1' === get_term_meta( $term_id, self::IN_ORDER, true );
	}

	/**
	 * The published courses of a category, in their order.
	 *
	 * @param int $term_id Category.
	 * @return \WP_Post[]
	 */
	public static function courses( $term_id ) {
		return get_posts(
			array(
				'post_type'      => 'ta3lim_course',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
				),
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy'         => 'ta3lim_course_cat',
						'field'            => 'term_id',
						'terms'            => (int) $term_id,
						'include_children' => false,
					),
				),
			)
		);
	}

	/**
	 * Each course of the path with its state for the user.
	 *
	 * States: done, current (the next one to work on), open, locked.
	 *
	 * @param int $term_id Category.
	 * @param int $user_id User (0 for a visitor).
	 * @return array[] course, state, percent, after (the course to finish first, or null).
	 */
	public static function steps( $term_id, $user_id ) {
		$in_order = self::in_order( $term_id );
		$steps    = array();
		$current  = false;
		$previous = null;
		foreach ( self::courses( $term_id ) as $course ) {
			$row      = $user_id ? Enrollment::get( $user_id, $course->ID ) : null;
			$enrolled = $row && in_array( $row->status, array( 'active', 'completed' ), true );
			$done     = $enrolled && 'completed' === $row->status;
			$after    = null;
			if ( $done ) {
				$state = 'done';
			} else {
				$locked = false;
				$reader = ! $enrolled && ta3lim_is_reader( $course->ID, $user_id );
				if ( ! $enrolled && ! $reader ) {
					if ( $in_order && $previous && 'done' !== $previous['state'] ) {
						$locked = true;
						$after  = $previous['course'];
					} elseif ( ! self::prerequisites_met( $user_id, $course->ID ) ) {
						$locked = true;
					}
				}
				if ( $locked ) {
					$state = 'locked';
				} elseif ( $reader ) {
					// An instructor of the team opens any course: none is "the next one".
					$state = 'open';
				} else {
					$state   = $current ? 'open' : 'current';
					$current = true;
				}
			}
			$step     = array(
				'course'  => $course,
				'state'   => $state,
				'percent' => $enrolled ? (int) Progress::percent( $user_id, $course->ID ) : 0,
				'after'   => $after,
			);
			$steps[]  = $step;
			$previous = $step;
		}
		return apply_filters( 'ta3lim_path_steps', $steps, $term_id, $user_id );
	}

	/**
	 * Where a course stands in its path: the first of its categories that holds
	 * other courses, a category set to "in order" first.
	 *
	 * @param int $course_id Course.
	 * @return array|null term, position (from 1), total, url.
	 */
	public static function place( $course_id ) {
		$terms = get_the_terms( $course_id, 'ta3lim_course_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return null;
		}
		usort(
			$terms,
			static function ( $a, $b ) {
				return (int) self::in_order( $b->term_id ) - (int) self::in_order( $a->term_id );
			}
		);
		foreach ( $terms as $term ) {
			$ids = array_map( 'intval', wp_list_pluck( self::courses( $term->term_id ), 'ID' ) );
			$at  = array_search( (int) $course_id, $ids, true );
			if ( false === $at || count( $ids ) < 2 ) {
				continue;
			}
			return array(
				'term'     => $term,
				'position' => $at + 1,
				'total'    => count( $ids ),
				'url'      => self::url( $term ),
			);
		}
		return null;
	}

	/**
	 * The page that shows a path: the page holding [ta3lim_path] for this
	 * category (remembered when it is shown), or else the category archive.
	 *
	 * @param \WP_Term $term Category.
	 * @return string
	 */
	public static function url( $term ) {
		$page = (int) get_term_meta( $term->term_id, self::PAGE, true );
		if ( $page && 'publish' === get_post_status( $page ) ) {
			$url = get_permalink( $page );
		} else {
			$url = get_term_link( $term );
		}
		/**
		 * The page that shows a path.
		 *
		 * @param string   $url  Address.
		 * @param \WP_Term $term Category.
		 */
		return (string) apply_filters( 'ta3lim_path_url', is_wp_error( $url ) ? '' : $url, $term );
	}

	/**
	 * Has the user completed the courses this one requires?
	 *
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool
	 */
	private static function prerequisites_met( $user_id, $course_id ) {
		$required = array_filter( array_map( 'absint', (array) get_post_meta( $course_id, '_ta3lim_prerequisites', true ) ) );
		foreach ( $required as $required_id ) {
			$row = $user_id ? Enrollment::get( $user_id, $required_id ) : null;
			if ( ! $row || 'completed' !== $row->status ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * In a category set to "in order", a course opens once the one before is completed.
	 *
	 * @param true|string $result    Current answer.
	 * @param int         $user_id   User.
	 * @param int         $course_id Course.
	 * @return true|string
	 */
	public static function check_order( $result, $user_id, $course_id ) {
		if ( true !== $result ) {
			return $result;
		}
		$terms = get_the_terms( $course_id, 'ta3lim_course_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return $result;
		}
		foreach ( $terms as $term ) {
			if ( ! self::in_order( $term->term_id ) ) {
				continue;
			}
			$before = null;
			foreach ( self::courses( $term->term_id ) as $course ) {
				if ( (int) $course->ID === (int) $course_id ) {
					break;
				}
				$before = $course;
			}
			if ( $before ) {
				$row = Enrollment::get( $user_id, $before->ID );
				if ( ! $row || 'completed' !== $row->status ) {
					return 'prerequisites';
				}
			}
		}
		return $result;
	}

	/**
	 * The category named by the attributes of [ta3lim_path].
	 *
	 * @param array|string $atts Attributes: category (slug or ID).
	 * @return \WP_Term|null
	 */
	public static function term( $atts ) {
		$atts = shortcode_atts( array( 'category' => '' ), is_array( $atts ) ? $atts : array(), 'ta3lim_path' );
		$term = is_numeric( $atts['category'] )
			? get_term( (int) $atts['category'], 'ta3lim_course_cat' )
			: get_term_by( 'slug', sanitize_title( $atts['category'] ), 'ta3lim_course_cat' );
		return $term && ! is_wp_error( $term ) ? $term : null;
	}

	/**
	 * [ta3lim_path category="slug"]: the path of a category.
	 *
	 * @param array $atts Attributes: category (slug or ID).
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$term = self::term( $atts );
		if ( ! $term ) {
			return current_user_can( 'edit_posts' ) ? '<p class="ta3lim-notice ta3lim-notice--error">' . esc_html__( 'This path needs an existing module, for example [ta3lim_path category="my-module"].', 'ta3lim' ) . '</p>' : '';
		}
		// A module the student is not enrolled in stays out of the page.
		if ( ! Programs::can_see_module( $term->term_id, get_current_user_id() ) ) {
			return '';
		}
		wp_enqueue_style( 'ta3lim' );
		wp_enqueue_script( 'ta3lim' );
		// Remember the page that shows this path, so the module catalogue and the courses link to it.
		$page = get_queried_object();
		if ( $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && has_shortcode( $page->post_content, 'ta3lim_path' )
			&& (int) get_term_meta( $term->term_id, self::PAGE, true ) !== (int) $page->ID ) {
			update_term_meta( $term->term_id, self::PAGE, (int) $page->ID );
		}
		$steps = self::steps( $term->term_id, get_current_user_id() );
		return ta3lim_template(
			'path',
			array(
				'term'  => $term,
				'steps' => $steps,
				'done'  => count( wp_list_filter( $steps, array( 'state' => 'done' ) ) ),
			)
		);
	}

	/**
	 * The "in order" box on the new category form.
	 */
	public static function add_field() {
		?>
		<div class="form-field">
			<label><input type="checkbox" name="ta3lim_in_order" value="1"> <?php esc_html_e( 'Open the courses one after the other', 'ta3lim' ); ?></label>
			<p><?php esc_html_e( 'Each course of this module opens once the one before is completed. Set the order with the “Order” field of each course.', 'ta3lim' ); ?></p>
		</div>
		<?php
	}

	/**
	 * The "in order" box on the category edit form.
	 *
	 * @param \WP_Term $term Category.
	 */
	public static function edit_field( $term ) {
		?>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Learning path', 'ta3lim' ); ?></th>
			<td>
				<label><input type="checkbox" name="ta3lim_in_order" value="1" <?php checked( self::in_order( $term->term_id ) ); ?>> <?php esc_html_e( 'Open the courses one after the other', 'ta3lim' ); ?></label>
				<p class="description"><?php esc_html_e( 'Each course of this module opens once the one before is completed. Set the order with the “Order” field of each course.', 'ta3lim' ); ?></p>
				<p class="description">
					<?php
					/* translators: %s: shortcode */
					echo esc_html( sprintf( __( 'To show the path on a page: %s', 'ta3lim' ), '[ta3lim_path category="' . $term->slug . '"]' ) );
					?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Saves the "in order" box. WordPress has checked the nonce of the form.
	 *
	 * @param int $term_id Category.
	 */
	public static function save_field( $term_id ) {
		// Only from the two category forms: quick edit and imports leave the box alone.
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! current_user_can( 'manage_ta3lim' ) || ! in_array( $action, array( 'add-tag', 'editedtag' ), true ) ) {
			return;
		}
		update_term_meta( $term_id, self::IN_ORDER, empty( $_POST['ta3lim_in_order'] ) ? '0' : '1' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
}
