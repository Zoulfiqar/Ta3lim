<?php
/**
 * A group seen as a whole, and two students side by side.
 *
 * Everything here reads the same figures as the student record (Students::figures),
 * so a number never differs between the record, the board and the comparison.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Group board and comparison.
 */
class Group_Board {

	const MISSED_MIN = 2;   // A question shows on the board once this many students missed it.
	const STRONG     = 75;  // Quiz average from which a theme is a strong point.

	/**
	 * May this user open this group's board?
	 *
	 * @param int $viewer   User.
	 * @param int $group_id Group.
	 * @return bool
	 */
	public static function can_see( $viewer, $group_id ) {
		if ( ! $group_id || ! Students::can_use( $viewer ) ) {
			return false;
		}
		return in_array( (int) $group_id, array_map( 'intval', wp_list_pluck( Groups::of_trainer( $viewer ), 'ID' ) ), true );
	}

	/**
	 * The groups shown at the top of the list, without heavy figures.
	 *
	 * @param int $viewer Instructor.
	 * @return array[] id, title, url, count.
	 */
	public static function cards( $viewer ) {
		$visible = Students::visible_ids( $viewer );
		$out     = array();
		foreach ( Groups::of_trainer( $viewer ) as $group ) {
			$out[] = array(
				'id'    => (int) $group->ID,
				'title' => get_the_title( $group ),
				'url'   => Students::group_url( $group->ID ),
				'count' => count( array_intersect( Groups::students( $group->ID ), $visible ) ),
			);
		}
		return $out;
	}

	/**
	 * The students of a group the viewer may read, in the order of the list.
	 *
	 * @param int $group_id Group.
	 * @param int $viewer   Instructor.
	 * @return int[]
	 */
	private static function members( $group_id, $viewer ) {
		return array_values( array_intersect( Students::visible_ids( $viewer ), Groups::students( $group_id ) ) );
	}

	/**
	 * Mean of a list of numbers, null when empty.
	 *
	 * @param array $values Numbers (nulls are skipped).
	 * @param int   $round  Decimals.
	 * @return float|null
	 */
	public static function mean( $values, $round = 1 ) {
		$values = array_filter(
			(array) $values,
			static function ( $v ) {
				return null !== $v;
			}
		);
		return $values ? round( array_sum( $values ) / count( $values ), $round ) : null;
	}

	/**
	 * Figures of several students, and what they make together.
	 *
	 * @param int[] $ids Students.
	 * @return array rows (user_id => figures), averages, themes.
	 */
	private static function aggregate( $ids ) {
		$rows = array();
		foreach ( $ids as $user_id ) {
			if ( get_userdata( $user_id ) ) {
				$rows[ (int) $user_id ] = Students::figures( $user_id );
			}
		}

		// Themes, in the order of their modules, each with what the group did of it.
		$themes = array();
		foreach ( $rows as $f ) {
			foreach ( $f['modules'] as $module ) {
				foreach ( $module['themes'] as $theme ) {
					$id = (int) $theme['id'];
					if ( ! isset( $themes[ $id ] ) ) {
						$themes[ $id ] = array(
							'id'          => $id,
							'title'       => $theme['title'],
							'module'      => $module['title'],
							'seen'        => 0,
							'validated'   => 0,
							'in_progress' => 0,
							'not_started' => 0,
							'percents'    => array(),
							'scores'      => array(),
							'seconds'     => array(),
						);
					}
					$t = &$themes[ $id ];
					++$t['seen'];
					++$t[ $theme['status'] ];
					$t['percents'][] = $theme['percent'];
					$t['scores'][]   = $theme['average'];
					$t['seconds'][]  = $theme['seconds'];
					unset( $t );
				}
			}
		}
		foreach ( $themes as &$t ) {
			$t['percent'] = (int) round( self::mean( $t['percents'], 0 ) );
			$t['average'] = self::mean( $t['scores'] );
			$t['scored']  = count( array_filter( $t['scores'], 'is_numeric' ) );
			$t['time']    = (int) self::mean( $t['seconds'], 0 );
			unset( $t['percents'], $t['scores'], $t['seconds'] );
		}
		unset( $t );

		return array(
			'rows'     => $rows,
			'themes'   => $themes,
			'averages' => array(
				'progress'  => $rows ? (int) round( self::mean( wp_list_pluck( $rows, 'progress' ), 0 ) ) : null,
				'seconds'   => $rows ? (int) self::mean( wp_list_pluck( $rows, 'seconds' ), 0 ) : null,
				'average'   => self::mean( wp_list_pluck( $rows, 'average' ) ),
				'validated' => $rows ? self::mean( wp_list_pluck( $rows, 'validated' ) ) : null,
				'lessons'   => $rows ? self::mean( wp_list_pluck( $rows, 'lessons' ) ) : null,
				'streak'    => $rows ? self::mean( wp_list_pluck( $rows, 'streak' ) ) : null,
			),
		);
	}

	/**
	 * Is this student inactive (no activity for Students::INACTIVE days)?
	 *
	 * @param array $f Figures.
	 * @return bool
	 */
	private static function inactive( $f ) {
		return null === $f['idle'] || $f['idle'] >= Students::INACTIVE;
	}

	/**
	 * Everything the group board shows.
	 *
	 * @param int $group_id Group.
	 * @param int $viewer   Instructor.
	 * @return array
	 */
	public static function board( $group_id, $viewer ) {
		$ids   = self::members( $group_id, $viewer );
		$all   = self::aggregate( $ids );
		$rows  = $all['rows'];
		$avg   = $all['averages'];
		$count = count( $rows );

		// The students, the furthest first.
		$students = array();
		$watch    = array();
		$active   = 0;
		foreach ( $rows as $user_id => $f ) {
			$user       = get_userdata( $user_id );
			$inactive   = self::inactive( $f );
			$struggling = null !== $f['average'] && $f['average'] < Students::LOW;
			$active    += $inactive ? 0 : 1;
			$one        = array(
				'id'         => $user_id,
				'user'       => $user,
				'url'        => Students::url( $user_id ),
				'progress'   => $f['progress'],
				'seconds'    => $f['seconds'],
				'average'    => $f['average'],
				'last'       => $f['last'],
				'inactive'   => $inactive,
				'struggling' => $struggling,
			);
			$students[] = $one;
			if ( $inactive || $struggling ) {
				$watch[] = $one;
			}
		}
		usort(
			$students,
			static function ( $a, $b ) {
				return $b['progress'] - $a['progress'] ? $b['progress'] - $a['progress'] : $b['seconds'] - $a['seconds'];
			}
		);

		// Questions missed by several students: what to go over together.
		$missed = array();
		$takers = array();
		foreach ( $rows as $f ) {
			foreach ( array_keys( $f['quizzes'] ) as $quiz_id ) {
				$takers[ $quiz_id ] = ( isset( $takers[ $quiz_id ] ) ? $takers[ $quiz_id ] : 0 ) + 1;
			}
			foreach ( $f['wrong'] as $key => $w ) {
				if ( ! isset( $missed[ $key ] ) ) {
					$missed[ $key ] = array(
						'quiz'     => $w['quiz'],
						'text'     => $w['text'],
						'students' => 0,
					);
				}
				++$missed[ $key ]['students'];
			}
		}
		$missed = array_values(
			array_filter(
				$missed,
				static function ( $m ) {
					return $m['students'] >= self::MISSED_MIN;
				}
			)
		);
		foreach ( $missed as &$m ) {
			$m['takers'] = isset( $takers[ $m['quiz'] ] ) ? $takers[ $m['quiz'] ] : $m['students'];
			$m['title']  = get_the_title( $m['quiz'] );
		}
		unset( $m );
		usort(
			$missed,
			static function ( $a, $b ) {
				$ra = $a['students'] / max( 1, $a['takers'] );
				$rb = $b['students'] / max( 1, $b['takers'] );
				return $ra === $rb ? $b['students'] - $a['students'] : ( $rb > $ra ? 1 : -1 );
			}
		);

		// The last 14 days: minutes of the whole group, and how many students came.
		$days  = array();
		$today = strtotime( current_time( 'Y-m-d' ) . ' 12:00 UTC' );
		for ( $i = 13; $i >= 0; $i-- ) {
			$days[ gmdate( 'Y-m-d', $today - $i * DAY_IN_SECONDS ) ] = array(
				'seconds'  => 0,
				'students' => 0,
			);
		}
		foreach ( $rows as $f ) {
			foreach ( $days as $day => $d ) {
				if ( ! empty( $f['calendar']['days'][ $day ] ) ) {
					$days[ $day ]['seconds'] += $f['calendar']['days'][ $day ];
					++$days[ $day ]['students'];
				}
			}
		}

		// Strong and weak themes of the group.
		$scored = array_filter(
			$all['themes'],
			static function ( $t ) {
				return null !== $t['average'];
			}
		);
		uasort(
			$scored,
			static function ( $a, $b ) {
				return $a['average'] === $b['average'] ? 0 : ( $a['average'] < $b['average'] ? -1 : 1 );
			}
		);
		$weak   = array_filter(
			$scored,
			static function ( $t ) {
				return $t['average'] < Students::LOW;
			}
		);
		$strong = array_reverse(
			array_filter(
				$scored,
				static function ( $t ) {
					return $t['average'] >= self::STRONG;
				}
			)
		);

		// Themes grouped by module, for the board.
		$modules = array();
		foreach ( $all['themes'] as $t ) {
			$modules[ $t['module'] ][] = $t;
		}

		return array(
			'group'       => get_post( $group_id ),
			'title'       => get_the_title( $group_id ),
			'trainers'    => array_values( array_filter( array_map( array( __CLASS__, 'name' ), Groups::trainers( $group_id ) ) ) ),
			'list_url'    => Students::url(),
			'compare_url' => Students::compare_url( 0, 0, $group_id ),
			'count'       => $count,
			'active'      => $active,
			'averages'    => $avg,
			'sentence'    => self::sentence( $count, $active, $avg['average'], $weak ),
			'students'    => $students,
			'watch'       => $watch,
			'modules'     => $modules,
			'strong'      => array_slice( $strong, 0, 4 ),
			'weak'        => array_slice( $weak, 0, 4 ),
			'missed'      => array_slice( $missed, 0, 6 ),
			'days'        => $days,
			'others'      => array_values(
				array_filter(
					self::cards( $viewer ),
					static function ( $c ) use ( $group_id ) {
						return (int) $group_id !== $c['id'];
					}
				)
			),
		);
	}

	/**
	 * A person's name, or '' if they are gone.
	 *
	 * @param int $user_id User.
	 * @return string
	 */
	public static function name( $user_id ) {
		$user = get_userdata( $user_id );
		return $user ? $user->display_name : '';
	}

	/**
	 * The board in one sentence: "5 of 8 students active this week, quiz average 72 %, the group struggles with Taharah."
	 *
	 * @param int        $count   Students.
	 * @param int        $active  Active in the last days.
	 * @param float|null $average Quiz average.
	 * @param array      $weak    Weak themes, lowest first.
	 * @return string
	 */
	private static function sentence( $count, $active, $average, $weak ) {
		if ( ! $count ) {
			return __( 'No student in this group yet.', 'ta3lim' );
		}
		/* translators: 1: active students, 2: all students, 3: number of days */
		$parts = array( sprintf( _n( '%1$d student active out of %2$d in the last %3$d days', '%1$d students active out of %2$d in the last %3$d days', $active, 'ta3lim' ), $active, $count, Students::INACTIVE ) );
		if ( null !== $average ) {
			/* translators: %s: average in percent */
			$parts[] = sprintf( __( 'quiz average %s', 'ta3lim' ), Gradebook::format( $average ) );
		}
		if ( $weak ) {
			$first = reset( $weak );
			/* translators: %s: theme */
			$parts[] = sprintf( __( 'the group struggles with %s', 'ta3lim' ), $first['title'] );
		}
		return implode( ', ', $parts ) . '.';
	}

	/* ------------------------------------------------------------------ */
	/* Two students side by side                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Everything the comparison shows. Reads a, b and group from the address.
	 *
	 * @param int $viewer Instructor.
	 * @return array
	 */
	public static function compare( $viewer ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view.
		$a     = isset( $_GET['a'] ) ? absint( $_GET['a'] ) : 0;
		$b     = isset( $_GET['b'] ) ? absint( $_GET['b'] ) : 0;
		$asked = isset( $_GET['group'] ) ? absint( $_GET['group'] ) : 0;
		// phpcs:enable
		$visible = Students::visible_ids( $viewer );
		if ( ( $a && ! in_array( $a, $visible, true ) ) || ( $b && ! in_array( $b, $visible, true ) ) ) {
			Students::refuse();
		}
		if ( $a === $b ) {
			$b = 0;
		}
		$people = array();
		foreach ( $visible as $user_id ) {
			$people[ $user_id ] = self::name( $user_id );
		}
		$out = array(
			'people'   => $people,
			'a'        => $a,
			'b'        => $b,
			'url'      => Students::compare_url(),
			'list_url' => Students::url(),
			'ready'    => $a && $b,
			'group'    => 0,
		);
		if ( ! $out['ready'] ) {
			$out['group'] = $asked && self::can_see( $viewer, $asked ) ? $asked : 0;
			return $out;
		}

		// The group to measure against: the one asked for if both are in it, else the first they share.
		$group = 0;
		foreach ( Groups::of_trainer( $viewer ) as $g ) {
			$in = Groups::students( $g->ID );
			if ( in_array( $a, $in, true ) && in_array( $b, $in, true ) ) {
				if ( (int) $g->ID === $asked || ! $group ) {
					$group = (int) $g->ID;
				}
			}
		}

		$fa = Students::figures( $a );
		$fb = Students::figures( $b );
		$fg = $group ? self::aggregate( self::members( $group, $viewer ) ) : null;
		Coaching::log_view( $a, $viewer, 'compared', $people[ $b ] );
		Coaching::log_view( $b, $viewer, 'compared', $people[ $a ] );

		$g      = $fg ? $fg['averages'] : array();
		$values = static function ( $key ) use ( $fa, $fb, $g ) {
			return array( $fa[ $key ], $fb[ $key ], isset( $g[ $key ] ) ? $g[ $key ] : null );
		};

		// Each theme either of them sees, in the order of their paths.
		$themes = array();
		foreach ( array( 'a' => $fa, 'b' => $fb ) as $side => $f ) {
			foreach ( $f['modules'] as $module ) {
				foreach ( $module['themes'] as $theme ) {
					$id = (int) $theme['id'];
					if ( ! isset( $themes[ $id ] ) ) {
						$themes[ $id ] = array(
							'title'  => $theme['title'],
							'module' => $module['title'],
							'a'      => null,
							'b'      => null,
							'group'  => $fg && isset( $fg['themes'][ $id ] ) ? $fg['themes'][ $id ] : null,
						);
					}
					$themes[ $id ][ $side ] = array(
						'status'  => $theme['status'],
						'percent' => $theme['percent'],
						'average' => $theme['average'],
						'locked'  => $theme['locked'],
					);
				}
			}
		}

		return array_merge(
			$out,
			array(
				'users'      => array( get_userdata( $a ), get_userdata( $b ) ),
				'urls'       => array( Students::url( $a ), Students::url( $b ) ),
				'group'      => $group,
				'group_name' => $group ? get_the_title( $group ) : '',
				'group_url'  => $group ? Students::group_url( $group ) : '',
				'swap_url'   => Students::compare_url( $b, $a, $group ),
				'figures'    => array(
					'progress'  => $values( 'progress' ),
					'seconds'   => $values( 'seconds' ),
					'average'   => $values( 'average' ),
					'validated' => $values( 'validated' ),
					'lessons'   => $values( 'lessons' ),
					'streak'    => $values( 'streak' ),
				),
				'last'       => array( $fa['last'], $fb['last'] ),
				'themes'     => $themes,
				'strong'     => array( $fa['strong'], $fb['strong'] ),
				'weak'       => array( $fa['weak'], $fb['weak'] ),
			)
		);
	}
}
