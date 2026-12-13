<?php
/**
 * Updates from the GitHub releases.
 *
 * The plugin header says "Update URI: https://github.com/Zoulfiqar/Ta3lim",
 * so WordPress asks this class (and never wordpress.org) whether a new
 * version exists. The usual "Update now" link and the automatic updates
 * then work as for any plugin. Only the ta3lim.zip file attached to a
 * published release of the repository is ever downloaded.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * GitHub updater.
 */
class Updater {

	const REPO      = 'Zoulfiqar/Ta3lim';
	const ASSET     = 'ta3lim.zip';
	const CACHE     = 'ta3lim_release';
	const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/**
	 * Hooks.
	 */
	public static function hooks() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'details' ), 10, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'folder_name' ), 10, 4 );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_link' ), 10, 2 );
		add_action( 'admin_post_ta3lim_check_update', array( __CLASS__, 'check_now' ) );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'forget' ), 10, 0 );
	}

	/**
	 * Latest published release, cached for 12 hours.
	 *
	 * @param bool $fresh Skip the cache.
	 * @return array|null version, package, url, notes, date.
	 */
	public static function release( $fresh = false ) {
		$cached = $fresh ? false : get_site_transient( self::CACHE );
		if ( is_array( $cached ) ) {
			return $cached ? $cached : null;
		}
		$response = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);
		$data = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$info = self::parse( $data );
		// A failed check is remembered for one hour, so a GitHub outage does not slow the admin.
		set_site_transient( self::CACHE, $info ? $info : array(), $info || is_array( $data ) ? self::CACHE_TTL : HOUR_IN_SECONDS );
		return $info;
	}

	/**
	 * Keeps what we need from GitHub's answer.
	 *
	 * @param mixed $data Decoded release.
	 * @return array|null
	 */
	public static function parse( $data ) {
		if ( ! is_array( $data ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) || empty( $data['tag_name'] ) ) {
			return null;
		}
		$version = ltrim( (string) $data['tag_name'], 'vV' );
		if ( ! preg_match( '/^\d+(\.\d+){0,3}$/', $version ) ) {
			return null;
		}
		$prefix  = 'https://github.com/' . self::REPO . '/releases/download/';
		$package = '';
		foreach ( isset( $data['assets'] ) && is_array( $data['assets'] ) ? $data['assets'] : array() as $asset ) {
			$url = isset( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '';
			if ( isset( $asset['name'] ) && self::ASSET === $asset['name'] && 0 === strpos( $url, $prefix ) ) {
				$package = $url;
			}
		}
		if ( '' === $package ) {
			return null;
		}
		return array(
			'version' => $version,
			'package' => $package,
			'url'     => 'https://github.com/' . self::REPO . '/releases/tag/' . rawurlencode( (string) $data['tag_name'] ),
			'notes'   => isset( $data['body'] ) ? (string) $data['body'] : '',
			'date'    => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
		);
	}

	/**
	 * Answers WordPress's update check for our Update URI.
	 *
	 * @param array|false $update      Update found so far.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin file.
	 * @return array|false
	 */
	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( TA3LIM_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = self::release();
		if ( ! $release ) {
			return $update;
		}
		return array(
			'id'           => 'https://github.com/' . self::REPO,
			'slug'         => 'ta3lim',
			'version'      => $release['version'],
			'new_version'  => $release['version'],
			'url'          => $release['url'],
			'package'      => version_compare( $release['version'], TA3LIM_VERSION, '>' ) ? $release['package'] : '',
			'requires'     => '6.5',
			'requires_php' => '7.4',
			'icons'        => array( 'svg' => TA3LIM_URL . 'assets/img/logo.svg' ),
		);
	}

	/**
	 * The "View details" window of the plugins screen.
	 *
	 * @param false|object|array $result Result so far.
	 * @param string             $action API action.
	 * @param object             $args   Arguments.
	 * @return false|object|array
	 */
	public static function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'ta3lim' !== $args->slug ) {
			return $result;
		}
		$release = self::release();
		if ( ! $release ) {
			return $result;
		}
		$notes = esc_html( $release['notes'] );
		$notes = preg_replace( '/^#{1,6}\s*(.+)$/m', '<h4>$1</h4>', $notes );
		$notes = preg_replace( '/^[-*]\s+(.+)$/m', '<li>$1</li>', $notes );
		return (object) array(
			'name'          => 'Ta3lim',
			'slug'          => 'ta3lim',
			'version'       => $release['version'],
			'author'        => '<a href="https://github.com/' . self::REPO . '">Ta3lim</a>',
			'homepage'      => 'https://github.com/' . self::REPO,
			'requires'      => '6.5',
			'requires_php'  => '7.4',
			'last_updated'  => $release['date'],
			'download_link' => $release['package'],
			'sections'      => array(
				'changelog' => wpautop( $notes ) . '<p><a href="' . esc_url( $release['url'] ) . '">' . esc_html__( 'See this version on GitHub', 'ta3lim' ) . '</a></p>',
			),
		);
	}

	/**
	 * Makes sure the unpacked folder is named ta3lim.
	 *
	 * @param string       $source        Unpacked folder.
	 * @param string       $remote_source Parent folder.
	 * @param \WP_Upgrader $upgrader      Upgrader.
	 * @param array        $extra         Hook extra.
	 * @return string|\WP_Error
	 */
	public static function folder_name( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;
		if ( empty( $extra['plugin'] ) || plugin_basename( TA3LIM_FILE ) !== $extra['plugin'] ) {
			return $source;
		}
		$wanted = trailingslashit( $remote_source ) . dirname( plugin_basename( TA3LIM_FILE ) ) . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $wanted ) ) {
			return $source;
		}
		if ( $wp_filesystem && $wp_filesystem->move( $source, $wanted, true ) ) {
			return $wanted;
		}
		return new \WP_Error( 'ta3lim_update_folder', __( 'The update could not be unpacked.', 'ta3lim' ) );
	}

	/**
	 * "Check for updates" link under the plugin.
	 *
	 * @param string[] $links Links.
	 * @param string   $file  Plugin file.
	 * @return string[]
	 */
	public static function row_link( $links, $file ) {
		if ( plugin_basename( TA3LIM_FILE ) === $file && current_user_can( 'update_plugins' ) ) {
			$url     = wp_nonce_url( admin_url( 'admin-post.php?action=ta3lim_check_update' ), 'ta3lim_check_update' );
			$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Check for updates', 'ta3lim' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Asks GitHub right away, then back to the plugins screen.
	 */
	public static function check_now() {
		check_admin_referer( 'ta3lim_check_update' );
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'ta3lim' ), 403 );
		}
		self::release( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'plugins.php?plugin_status=all#ta3lim' ) );
		exit;
	}

	/**
	 * Forgets the cached release after an update.
	 */
	public static function forget() {
		delete_site_transient( self::CACHE );
	}
}
