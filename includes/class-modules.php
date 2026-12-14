<?php
/**
 * Module catalogue, [ta3lim_modules]: one card per path, with the student's progress.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * A module is a course category shown as a path (see Path). The catalogue
 * lists the top categories, or the children of one, each with its state for
 * the student: start, continue, done, or soon when it has no course yet.
 */
class Modules {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_shortcode( 'ta3lim_modules', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The modules with their state for a user.
	 *
	 * @param \WP_Term[] $terms   Categories.
	 * @param int        $user_id User (0 for a visitor).
	 * @return array[] term, url, total, done, percent, state (start, continue, done, soon),
	 *                 next (course or null), step (item, kind, position, total in the next course, or null).
	 */
	public static function cards( $terms, $user_id ) {
		$cards = array();
		foreach ( $terms as $term ) {
			$steps   = Path::steps( $term->term_id, $user_id );
			$total   = count( $steps );
			$done    = 0;
			$next    = null;
			$started = false;
			foreach ( $steps as $step ) {
				if ( 'done' === $step['state'] ) {
					++$done;
					$started = true;
					continue;
				}
				if ( $step['percent'] > 0 ) {
					$started = true;
				}
				if ( ! $next && in_array( $step['state'], array( 'current', 'open' ), true ) ) {
					$next = $step['course'];
				}
			}
			if ( ! $total ) {
				$state = 'soon';
			} elseif ( $done === $total ) {
				$state = 'done';
			} elseif ( $started ) {
				$state = 'continue';
			} else {
				$state = 'start';
			}
			// Where the student stands in the next course: lesson 2 of 3, or its quiz.
			$step = null;
			if ( 'continue' === $state && $next && $user_id ) {
				$item    = Progress::next_item( $user_id, $next->ID );
				$lessons = array_values(
					array_filter(
						ta3lim_course_items( $next->ID ),
						static function ( $id ) {
							return 'lesson' === ta3lim_item_kind( $id );
						}
					)
				);
				$at      = array_search( (int) $item, array_map( 'intval', $lessons ), true );
				$step    = array(
					'item'     => (int) $item,
					'kind'     => $item ? ta3lim_item_kind( $item ) : '',
					'position' => false === $at ? 0 : $at + 1,
					'total'    => count( $lessons ),
				);
			}
			$cards[] = array(
				'term'    => $term,
				'step'    => $step,
				'url'     => Path::url( $term ),
				'total'   => $total,
				'done'    => $done,
				// The share of courses completed, as on the path ("2 of 7 courses completed").
				'percent' => $total ? (int) round( $done * 100 / $total ) : 0,
				'state'   => $state,
				'next'    => $next,
			);
		}
		// The modules that cannot open yet go last.
		$cards = array_merge(
			array_values( wp_list_filter( $cards, array( 'state' => 'soon' ), 'NOT' ) ),
			array_values( wp_list_filter( $cards, array( 'state' => 'soon' ) ) )
		);
		/**
		 * The cards of the module catalogue.
		 *
		 * @param array[] $cards   Cards.
		 * @param int     $user_id User.
		 */
		return apply_filters( 'ta3lim_modules', $cards, $user_id );
	}

	/**
	 * [ta3lim_modules parent="slug" include="slug,slug"]: the module catalogue.
	 *
	 * @param array $atts Attributes: parent (the category whose children are the
	 *                    modules, top categories by default), include (only these),
	 *                    resume ("no" to leave the module in progress in the list).
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts   = shortcode_atts(
			array(
				'parent'  => '',
				'include' => '',
				'resume'  => 'yes',
			),
			$atts,
			'ta3lim_modules'
		);
		$parent = 0;
		if ( '' !== $atts['parent'] ) {
			$term   = is_numeric( $atts['parent'] ) ? get_term( (int) $atts['parent'], 'ta3lim_course_cat' ) : get_term_by( 'slug', sanitize_title( $atts['parent'] ), 'ta3lim_course_cat' );
			$parent = $term && ! is_wp_error( $term ) ? (int) $term->term_id : -1;
		}
		$query = array(
			'taxonomy'   => 'ta3lim_course_cat',
			'hide_empty' => false,
			'orderby'    => 'name', // For another order, list them: include="a,b,c".
		);
		if ( '' !== $atts['include'] ) {
			$query['slug']    = array_map( 'sanitize_title', array_filter( array_map( 'trim', explode( ',', $atts['include'] ) ) ) );
			$query['orderby'] = 'slug__in';
		} else {
			$query['parent'] = max( 0, $parent );
		}
		$terms = -1 === $parent ? array() : get_terms( $query );
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
		wp_enqueue_style( 'ta3lim' );
		wp_enqueue_script( 'ta3lim' );
		$user_id    = get_current_user_id();
		$restricted = Programs::only();
		$preview    = array();
		if ( $restricted ) {
			// Only the student's own modules reach the page. Staff see them all,
			// the others marked as a preview.
			$mine = $user_id ? Programs::modules_of_user( $user_id ) : array();
			if ( Programs::sees_all( $user_id ) ) {
				foreach ( $terms as $term ) {
					if ( ! in_array( (int) $term->term_id, $mine, true ) ) {
						$preview[] = (int) $term->term_id;
					}
				}
			} else {
				/**
				 * Whether a module with no course yet stays in view for every logged-in
				 * student, as "coming soon". It opens nothing, so it gives nothing away.
				 *
				 * @param bool $show Show it (no by default).
				 */
				$soon_for_all = $user_id && apply_filters( 'ta3lim_modules_soon_for_all', false );
				$terms        = array_values(
					array_filter(
						$terms,
						static function ( $term ) use ( $mine, $soon_for_all ) {
							return in_array( (int) $term->term_id, $mine, true ) || ( $soon_for_all && ! Path::courses( $term->term_id ) );
						}
					)
				);
			}
		}
		$cards = self::cards( $terms, $user_id );
		foreach ( $cards as $i => $card ) {
			$cards[ $i ]['preview'] = in_array( (int) $card['term']->term_id, $preview, true );
		}
		$resume = null;
		// The module in progress comes first, in its own large card.
		if ( 'no' !== $atts['resume'] ) {
			foreach ( $cards as $i => $card ) {
				if ( 'continue' === $card['state'] && '' !== $card['url'] && empty( $card['preview'] ) ) {
					$resume = $card;
					unset( $cards[ $i ] );
					break;
				}
			}
		}
		return ta3lim_template(
			'modules',
			array(
				'resume'     => $resume,
				'cards'      => array_values( $cards ),
				'restricted' => $restricted,
			)
		);
	}
}
