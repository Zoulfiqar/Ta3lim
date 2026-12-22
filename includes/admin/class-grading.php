<?php
/**
 * Everything that waits for a grade, quizzes and assignments together.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

use Ta3lim\Assignments;
use Ta3lim\Quiz;

defined( 'ABSPATH' ) || exit;

/**
 * Ta3lim > To grade.
 */
class Grading {

	const LIMIT = 200;

	/**
	 * What waits for a grade in the courses of the current user, the oldest first.
	 *
	 * @return array[] kind (quiz or assignment), user_id, title, course_id, date (UTC), url.
	 */
	public static function waiting() {
		static $cache = array();
		$viewer = get_current_user_id();
		if ( isset( $cache[ $viewer ] ) ) {
			return $cache[ $viewer ];
		}
		$rows = array();
		$mine = Admin::my_ids( 'ta3lim_quiz' );
		$args = array(
			'status' => 'pending',
			'limit'  => self::LIMIT,
		);
		if ( null !== $mine ) {
			$args['quiz_ids'] = $mine;
		}
		foreach ( Quiz::query( $args ) as $row ) {
			$rows[] = array(
				'kind'      => 'quiz',
				'user_id'   => (int) $row->user_id,
				'title'     => get_the_title( $row->quiz_id ),
				'course_id' => ta3lim_item_course( (int) $row->quiz_id ),
				'date'      => (string) $row->finished_at,
				'url'       => admin_url( 'admin.php?page=ta3lim-attempts&attempt=' . (int) $row->id ),
			);
		}
		$mine = Admin::my_ids( 'ta3lim_assignment' );
		$args = array(
			'status' => 'submitted',
			'limit'  => self::LIMIT,
		);
		if ( null !== $mine ) {
			$args['assignment_ids'] = $mine;
		}
		foreach ( Assignments::query( $args ) as $row ) {
			$rows[] = array(
				'kind'      => 'assignment',
				'user_id'   => (int) $row->user_id,
				'title'     => get_the_title( $row->assignment_id ),
				'course_id' => (int) $row->course_id,
				'date'      => (string) $row->submitted_at,
				'url'       => admin_url( 'admin.php?page=ta3lim-assignments&submission=' . (int) $row->id ),
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return strcmp( $a['date'], $b['date'] );
			}
		);
		$cache[ $viewer ] = $rows;
		return $rows;
	}

	/**
	 * The number beside "To grade" in the menu.
	 *
	 * @return string HTML.
	 */
	public static function bubble() {
		$n = count( self::waiting() );
		return $n ? ' <span class="awaiting-mod">' . $n . '</span>' : '';
	}

	/**
	 * Links around one copy: back to the list, and on to the next one.
	 *
	 * @param string $url Address of the copy on display.
	 */
	public static function around( $url ) {
		$next = '';
		foreach ( self::waiting() as $row ) {
			if ( $row['url'] !== $url ) {
				$next = $row['url'];
				break;
			}
		}
		echo '<p class="ta3lim-around"><a href="' . esc_url( admin_url( 'admin.php?page=ta3lim-grading' ) ) . '">&larr; ' . esc_html__( 'Back to the list', 'ta3lim' ) . '</a>';
		if ( $next ) {
			echo ' <a class="button" href="' . esc_url( $next ) . '">' . esc_html__( 'Next one to grade', 'ta3lim' ) . '</a>';
		}
		echo '</p>';
	}

	/**
	 * The list.
	 */
	public static function page() {
		$rows = self::waiting();
		?>
		<div class="wrap ta3lim-admin">
			<h1><?php esc_html_e( 'To grade', 'ta3lim' ); ?></h1>
			<?php if ( ! $rows ) : ?>
				<p class="ta3lim-admin__lead"><?php esc_html_e( 'Nothing to grade: you are up to date.', 'ta3lim' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Work', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Course', 'ta3lim' ); ?></th>
							<th><?php esc_html_e( 'Handed in', 'ta3lim' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<?php $user = get_userdata( $row['user_id'] ); ?>
							<tr>
								<td><strong><?php echo esc_html( $user ? $user->display_name : '#' . $row['user_id'] ); ?></strong></td>
								<td><?php echo esc_html( $row['title'] ); ?> <span class="ta3lim-b-type is-<?php echo esc_attr( $row['kind'] ); ?>"><?php echo 'quiz' === $row['kind'] ? esc_html__( 'Quiz', 'ta3lim' ) : esc_html__( 'Assignment', 'ta3lim' ); ?></span></td>
								<td><?php echo $row['course_id'] ? esc_html( get_the_title( $row['course_id'] ) ) : '—'; ?></td>
								<td><?php echo esc_html( ta3lim_date( $row['date'] ) ); ?></td>
								<td><a class="button button-primary" href="<?php echo esc_url( $row['url'] ); ?>"><?php esc_html_e( 'Grade', 'ta3lim' ); ?></a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
