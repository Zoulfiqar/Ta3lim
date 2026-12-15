<?php
/**
 * Groups: students followed together by one or more instructors (a unit, a
 * patrol, a class). Separate from the programmes, which open courses.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * A group holds students and the instructors who follow them. An instructor
 * reads the record of the students of their groups; an administrator reads all.
 */
class Groups {

	const TYPE     = 'ta3lim_group';
	const STUDENTS = '_ta3lim_group_students';
	const TRAINERS = '_ta3lim_group_trainers';

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'boxes' ) );
			add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ), 10, 2 );
			add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
			add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}
	}

	/**
	 * The group type, kept to the people who run the school.
	 */
	public static function register() {
		$cap = 'manage_ta3lim';
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Groups', 'ta3lim' ),
					'singular_name' => __( 'Group', 'ta3lim' ),
					'add_new'       => __( 'Add group', 'ta3lim' ),
					'add_new_item'  => __( 'Add a group', 'ta3lim' ),
					'edit_item'     => __( 'Edit the group', 'ta3lim' ),
					'all_items'     => __( 'Groups', 'ta3lim' ),
					'not_found'     => __( 'No groups yet.', 'ta3lim' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'ta3lim',
				'supports'     => array( 'title' ),
				'map_meta_cap' => false,
				'capabilities' => array_fill_keys(
					array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'create_posts', 'delete_others_posts', 'delete_published_posts', 'edit_published_posts' ),
					$cap
				),
			)
		);
	}

	/**
	 * Published groups, by name.
	 *
	 * @return \WP_Post[]
	 */
	public static function all() {
		return get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
	}

	/**
	 * IDs kept in a meta field.
	 *
	 * @param int    $group_id Group.
	 * @param string $key      Meta key.
	 * @return int[]
	 */
	private static function ids( $group_id, $key ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) get_post_meta( $group_id, $key, true ) ) ) ) );
	}

	/**
	 * Students of a group.
	 *
	 * @param int $group_id Group.
	 * @return int[]
	 */
	public static function students( $group_id ) {
		return self::ids( $group_id, self::STUDENTS );
	}

	/**
	 * Instructors of a group.
	 *
	 * @param int $group_id Group.
	 * @return int[]
	 */
	public static function trainers( $group_id ) {
		return self::ids( $group_id, self::TRAINERS );
	}

	/**
	 * The groups an instructor follows (all of them for an administrator).
	 *
	 * @param int $user_id User.
	 * @return \WP_Post[]
	 */
	public static function of_trainer( $user_id ) {
		if ( ! $user_id ) {
			return array();
		}
		if ( user_can( $user_id, 'manage_ta3lim' ) ) {
			return self::all();
		}
		return array_values(
			array_filter(
				self::all(),
				static function ( $group ) use ( $user_id ) {
					return in_array( (int) $user_id, self::trainers( $group->ID ), true );
				}
			)
		);
	}

	/**
	 * The groups a student belongs to.
	 *
	 * @param int $user_id User.
	 * @return \WP_Post[]
	 */
	public static function of_student( $user_id ) {
		return array_values(
			array_filter(
				self::all(),
				static function ( $group ) use ( $user_id ) {
					return in_array( (int) $user_id, self::students( $group->ID ), true );
				}
			)
		);
	}

	/**
	 * Boxes of the group screen.
	 */
	public static function boxes() {
		add_meta_box( 'ta3lim-group-trainers', __( 'Instructors of the group', 'ta3lim' ), array( __CLASS__, 'trainers_box' ), self::TYPE, 'normal', 'high' );
		add_meta_box( 'ta3lim-group-students', __( 'Students of the group', 'ta3lim' ), array( __CLASS__, 'students_box' ), self::TYPE, 'normal', 'default' );
	}

	/**
	 * The instructors who follow the group.
	 *
	 * @param \WP_Post $post Group.
	 */
	public static function trainers_box( $post ) {
		wp_nonce_field( 'ta3lim_group', '_ta3lim_group_nonce' );
		$chosen = self::trainers( $post->ID );
		$people = get_users(
			array(
				'role__in' => array( Roles::INSTRUCTOR, 'administrator' ),
				'orderby'  => 'display_name',
				'number'   => 500,
			)
		);
		?>
		<p><?php esc_html_e( 'They read the record of each student of the group: progress, time spent, quizzes. They change nothing in the accounts or the courses.', 'ta3lim' ); ?></p>
		<?php if ( ! $people ) : ?>
			<p class="description"><?php esc_html_e( 'No instructors yet. Give the Instructor role from the user profile.', 'ta3lim' ); ?></p>
		<?php else : ?>
			<fieldset class="ta3lim-program__choices">
				<?php foreach ( $people as $person ) : ?>
					<label><input type="checkbox" name="ta3lim_group_trainers[]" value="<?php echo (int) $person->ID; ?>" <?php checked( in_array( (int) $person->ID, $chosen, true ) ); ?>> <?php echo esc_html( $person->display_name ); ?></label><br>
				<?php endforeach; ?>
			</fieldset>
		<?php endif; ?>
		<?php
	}

	/**
	 * Students: the list, and a box to add several at once.
	 *
	 * @param \WP_Post $post Group.
	 */
	public static function students_box( $post ) {
		$students = self::students( $post->ID );
		?>
		<?php if ( $students ) : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Student', 'ta3lim' ); ?></th>
						<th><?php esc_html_e( 'Remove', 'ta3lim' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $students as $user_id ) : ?>
						<?php
						$user = get_userdata( $user_id );
						if ( ! $user ) {
							continue;
						}
						?>
						<tr>
							<td><?php echo esc_html( $user->display_name ); ?> <span class="description"><?php echo esc_html( $user->user_login ); ?></span></td>
							<td><label><input type="checkbox" name="ta3lim_group_remove[]" value="<?php echo (int) $user_id; ?>"> <span class="screen-reader-text"><?php echo esc_html( $user->display_name ); ?></span></label></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p><?php esc_html_e( 'No students yet.', 'ta3lim' ); ?></p>
		<?php endif; ?>
		<p>
			<label for="ta3lim-group-add"><strong><?php esc_html_e( 'Add students', 'ta3lim' ); ?></strong></label><br>
			<textarea id="ta3lim-group-add" name="ta3lim_group_add" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'One e-mail or username per line', 'ta3lim' ); ?>"></textarea>
		</p>
		<p class="description"><?php esc_html_e( 'A group only says who follows whom: it enrolls nobody. Use the programmes to open courses.', 'ta3lim' ); ?></p>
		<?php
	}

	/**
	 * Saves the group.
	 *
	 * @param int      $post_id Group.
	 * @param \WP_Post $post    Group.
	 */
	public static function save( $post_id, $post ) {
		unset( $post );
		if ( ! isset( $_POST['_ta3lim_group_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_ta3lim_group_nonce'] ) ), 'ta3lim_group' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_ta3lim' ) ) {
			return;
		}
		$trainers = isset( $_POST['ta3lim_group_trainers'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_group_trainers'] ) ) : array();
		$trainers = array_values(
			array_filter(
				$trainers,
				static function ( $user_id ) {
					return $user_id && ( Roles::is_instructor( $user_id ) || user_can( $user_id, 'manage_ta3lim' ) );
				}
			)
		);
		update_post_meta( $post_id, self::TRAINERS, $trainers );

		$students = self::students( $post_id );
		$removed  = isset( $_POST['ta3lim_group_remove'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ta3lim_group_remove'] ) ) : array();
		$unknown  = array();
		$lines    = isset( $_POST['ta3lim_group_add'] ) ? preg_split( '/[\r\n,;]+/', sanitize_textarea_field( wp_unslash( $_POST['ta3lim_group_add'] ) ) ) : array();
		foreach ( array_filter( array_map( 'trim', $lines ), 'strlen' ) as $login ) {
			$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );
			if ( $user ) {
				$students[] = (int) $user->ID;
			} else {
				$unknown[] = $login;
			}
		}
		update_post_meta( $post_id, self::STUDENTS, array_values( array_diff( array_unique( $students ), $removed ) ) );
		if ( $unknown ) {
			set_transient( 'ta3lim_group_unknown_' . get_current_user_id(), array_slice( $unknown, 0, 50 ), MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Names that matched no account.
	 */
	public static function notice() {
		$key     = 'ta3lim_group_unknown_' . get_current_user_id();
		$unknown = get_transient( $key );
		if ( ! $unknown ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'No account found for:', 'ta3lim' ) . ' ' . esc_html( implode( ', ', (array) $unknown ) ) . '</p></div>';
	}

	/**
	 * Columns of the list.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : null;
		unset( $columns['date'] );
		$columns['ta3lim_students'] = __( 'Students', 'ta3lim' );
		$columns['ta3lim_trainers'] = __( 'Instructors', 'ta3lim' );
		if ( $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * A cell of the list.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Group.
	 */
	public static function column( $column, $post_id ) {
		if ( 'ta3lim_students' === $column ) {
			echo (int) count( self::students( $post_id ) );
		} elseif ( 'ta3lim_trainers' === $column ) {
			$names = array();
			foreach ( self::trainers( $post_id ) as $user_id ) {
				$user = get_userdata( $user_id );
				if ( $user ) {
					$names[] = $user->display_name;
				}
			}
			echo esc_html( $names ? implode( ', ', $names ) : '—' );
		}
	}
}
