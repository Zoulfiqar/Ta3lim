<?php
/**
 * Who an instructor follows: every student, some groups, or a few students.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * The choice is made for each instructor, on Ta3lim > Instructors. The groups
 * stay kept by the groups themselves (Groups::TRAINERS), so that both screens
 * always say the same thing.
 */
class Follow {

	const ALL      = '_ta3lim_follows_all'; // User meta: '1' when the instructor follows every student.
	const STUDENTS = '_ta3lim_follows';     // User meta: students followed one by one.

	/**
	 * Does this instructor follow every student, the future ones included?
	 *
	 * @param int $user_id Instructor.
	 * @return bool
	 */
	public static function all( $user_id ) {
		return $user_id && '1' === get_user_meta( $user_id, self::ALL, true ) && Roles::is_instructor( $user_id );
	}

	/**
	 * The students followed one by one, besides the groups.
	 *
	 * @param int $user_id Instructor.
	 * @return int[]
	 */
	public static function students( $user_id ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) get_user_meta( $user_id, self::STUDENTS, true ) ) ) ) );
	}

	/**
	 * Records the choice.
	 *
	 * @param int   $user_id  Instructor.
	 * @param bool  $all      Every student.
	 * @param int[] $groups   Groups followed.
	 * @param int[] $students Students followed one by one.
	 */
	public static function save( $user_id, $all, $groups, $students ) {
		$user_id = (int) $user_id;
		if ( $all ) {
			update_user_meta( $user_id, self::ALL, '1' );
		} else {
			delete_user_meta( $user_id, self::ALL );
		}
		update_user_meta( $user_id, self::STUDENTS, array_values( array_diff( array_unique( array_map( 'absint', $students ) ), array( 0, $user_id ) ) ) );
		foreach ( Groups::all() as $group ) {
			$trainers = array_diff( Groups::trainers( $group->ID ), array( $user_id ) );
			if ( in_array( (int) $group->ID, array_map( 'intval', $groups ), true ) ) {
				$trainers[] = $user_id;
			}
			update_post_meta( $group->ID, Groups::TRAINERS, array_values( $trainers ) );
		}
	}

	/**
	 * Takes a person out of the students followed one by one.
	 *
	 * @param int $user_id Student.
	 * @return int How many lists changed.
	 */
	public static function forget( $user_id ) {
		$changed = 0;
		foreach ( get_users( array( 'meta_key' => self::STUDENTS, 'fields' => 'ID' ) ) as $trainer ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$list = self::students( $trainer );
			if ( in_array( (int) $user_id, $list, true ) ) {
				update_user_meta( $trainer, self::STUDENTS, array_values( array_diff( $list, array( (int) $user_id ) ) ) );
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * The choice in a few words: "All the students", "Scouts, 2 students"…
	 *
	 * @param int $user_id Instructor.
	 * @return string
	 */
	public static function words( $user_id ) {
		if ( self::all( $user_id ) ) {
			return __( 'All the students', 'ta3lim' );
		}
		$parts = wp_list_pluck( Groups::of_trainer( $user_id ), 'post_title' );
		$count = count( self::students( $user_id ) );
		if ( $count ) {
			/* translators: %d: number of students */
			$parts[] = sprintf( _n( '%d student', '%d students', $count, 'ta3lim' ), $count );
		}
		return $parts ? implode( ', ', $parts ) : __( 'Nobody yet', 'ta3lim' );
	}

	/**
	 * The form of one instructor.
	 *
	 * @param int $user_id Instructor.
	 */
	public static function form( $user_id ) {
		$all      = self::all( $user_id );
		$groups   = Groups::all();
		$students = array_filter( array_map( 'get_userdata', self::students( $user_id ) ) );
		$id       = 'ta3lim-follow-' . (int) $user_id;
		?>
		<strong><?php echo esc_html( self::words( $user_id ) ); ?></strong>
		<details>
			<summary><?php esc_html_e( 'Choose the students', 'ta3lim' ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ta3lim-follow">
				<?php echo ta3lim_nonce_field( 'ta3lim_follow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="hidden" name="action" value="ta3lim_follow">
				<input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
				<p><label><input type="radio" name="follow" value="all" <?php checked( $all ); ?>> <strong><?php esc_html_e( 'All the students', 'ta3lim' ); ?></strong></label><br>
				<span class="description"><?php esc_html_e( 'Those who arrive later too.', 'ta3lim' ); ?></span></p>
				<p><label><input type="radio" name="follow" value="some" <?php checked( ! $all ); ?>> <strong><?php esc_html_e( 'Only some groups or some students', 'ta3lim' ); ?></strong></label></p>
				<fieldset class="ta3lim-follow__some">
					<legend><?php esc_html_e( 'Groups', 'ta3lim' ); ?></legend>
					<?php if ( ! $groups ) : ?>
						<p class="description"><?php esc_html_e( 'No groups yet.', 'ta3lim' ); ?></p>
					<?php endif; ?>
					<?php foreach ( $groups as $group ) : ?>
						<label><input type="checkbox" name="groups[]" value="<?php echo (int) $group->ID; ?>" <?php checked( in_array( (int) $user_id, Groups::trainers( $group->ID ), true ) ); ?>> <?php echo esc_html( get_the_title( $group ) ); ?></label><br>
					<?php endforeach; ?>
				</fieldset>
				<fieldset class="ta3lim-follow__some">
					<legend><?php esc_html_e( 'Students', 'ta3lim' ); ?></legend>
					<?php foreach ( $students as $student ) : ?>
						<label><input type="checkbox" name="keep[]" value="<?php echo (int) $student->ID; ?>" checked> <?php echo esc_html( $student->display_name ); ?></label><br>
					<?php endforeach; ?>
					<p><label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Add students', 'ta3lim' ); ?></label></p>
					<?php Admin\People::field( 'add', $id ); ?>
				</fieldset>
				<p><button class="button button-primary"><?php esc_html_e( 'Save', 'ta3lim' ); ?></button></p>
			</form>
		</details>
		<?php
	}
}
