<?php
/**
 * Choosing students by their name, wherever a list of people is asked for.
 *
 * @package Ta3lim
 */

namespace Ta3lim\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * The field is a text box with one e-mail or username per line. The script
 * (assets/js/people.js) puts a search by name in front of it; without the script
 * the box stays usable as it is.
 */
class People {

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_action( 'wp_ajax_ta3lim_people', array( __CLASS__, 'search' ) );
	}

	/**
	 * The field.
	 *
	 * @param string $name     Field name.
	 * @param string $id       Field ID.
	 * @param bool   $required Must it be filled?
	 */
	public static function field( $name, $id, $required = false ) {
		self::script();
		?>
		<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4" class="large-text ta3lim-people" <?php echo $required ? 'data-required="1"' : ''; ?> placeholder="<?php esc_attr_e( 'One e-mail or username per line', 'ta3lim' ); ?>"></textarea>
		<?php
	}

	/**
	 * The script of the field.
	 */
	private static function script() {
		if ( wp_script_is( 'ta3lim-people' ) ) {
			return;
		}
		wp_enqueue_script( 'ta3lim-people', TA3LIM_URL . 'assets/js/people.js', array(), TA3LIM_VERSION, true );
		wp_localize_script(
			'ta3lim-people',
			'ta3limPeople',
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'ta3lim_people' ),
				'i18n'  => array(
					'search' => __( 'Type a name', 'ta3lim' ),
					'none'   => __( 'Nobody by that name. You can type a full e-mail address, then press Enter.', 'ta3lim' ),
					'remove' => __( 'Remove', 'ta3lim' ),
					'list'   => __( 'Paste a list', 'ta3lim' ),
					'names'  => __( 'Search by name', 'ta3lim' ),
					'need'   => __( 'Choose at least one person.', 'ta3lim' ),
				),
			)
		);
	}

	/**
	 * The people whose name, username or e-mail holds the text.
	 *
	 * An administrator searches every account. An instructor finds only the students
	 * they already follow: the others are added by their exact e-mail.
	 *
	 * @param string $text   Text typed.
	 * @param int    $viewer Who searches.
	 * @return array[] login, name, email ('' for an instructor).
	 */
	public static function find( $text, $viewer ) {
		$text = trim( $text );
		if ( strlen( $text ) < 2 ) {
			return array();
		}
		$all  = user_can( $viewer, 'manage_ta3lim' );
		$args = array(
			'search'         => '*' . str_replace( '*', '', $text ) . '*',
			'search_columns' => $all ? array( 'user_login', 'user_email', 'display_name', 'user_nicename' ) : array( 'user_login', 'display_name' ),
			'orderby'        => 'display_name',
			'number'         => 20,
		);
		if ( ! $all ) {
			$ids = \Ta3lim\Enrollment::student_ids( \Ta3lim\Instructors::course_ids( $viewer ) );
			$ids = array_unique( array_merge( $ids, \Ta3lim\Students::visible_ids( $viewer ) ) );
			if ( ! $ids ) {
				return array();
			}
			$args['include'] = $ids;
		}
		$found = array();
		foreach ( get_users( $args ) as $user ) {
			$found[] = array(
				'login' => $user->user_login,
				'name'  => $user->display_name,
				'email' => $all ? $user->user_email : '',
			);
		}
		return $found;
	}

	/**
	 * Answers the search of the field.
	 */
	public static function search() {
		check_ajax_referer( 'ta3lim_people', 'nonce' );
		if ( ! current_user_can( 'edit_ta3lim_courses' ) ) {
			wp_send_json_error( null, 403 );
		}
		$text = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		wp_send_json_success( self::find( $text, get_current_user_id() ) );
	}

	/**
	 * The accounts named in the field.
	 *
	 * @param string $text One e-mail or username per line (commas work too).
	 * @return array[] ids (int[]) and unknown (string[]).
	 */
	public static function read( $text ) {
		$ids     = array();
		$unknown = array();
		foreach ( array_filter( array_map( 'trim', preg_split( '/[\r\n,;]+/', $text ) ), 'strlen' ) as $login ) {
			$user = is_email( $login ) ? get_user_by( 'email', $login ) : false;
			// A username may look like an e-mail.
			$user = $user ? $user : get_user_by( 'login', $login );
			if ( $user ) {
				$ids[] = (int) $user->ID;
			} else {
				$unknown[] = $login;
			}
		}
		return array(
			'ids'     => array_values( array_unique( $ids ) ),
			'unknown' => $unknown,
		);
	}
}
