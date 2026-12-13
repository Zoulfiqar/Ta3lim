<?php
/**
 * Look of the certificates: one design for the whole site, edited in
 * Ta3lim > Certificate, with a live preview.
 *
 * Texts may hold placeholders: {student}, {course}, {date}, {duration},
 * {instructor}, {org} and {code}.
 *
 * @package Ta3lim
 */

namespace Ta3lim;

defined( 'ABSPATH' ) || exit;

/**
 * Certificate design.
 */
class Certificate_Design {

	const OPTION = 'ta3lim_certificate';

	/**
	 * Layouts.
	 *
	 * @return string[]
	 */
	public static function layouts() {
		return array(
			'classic' => __( 'Classic: double frame, centered', 'ta3lim' ),
			'modern'  => __( 'Modern: colored band, aligned left', 'ta3lim' ),
			'simple'  => __( 'Simple: no frame, lots of white', 'ta3lim' ),
		);
	}

	/**
	 * Font families (fonts of the reader's computer: nothing is downloaded).
	 *
	 * @return array[] key => label, CSS stack.
	 */
	public static function fonts() {
		return array(
			'serif'  => array( __( 'Serif', 'ta3lim' ), 'Georgia, "Times New Roman", serif' ),
			'sans'   => array( __( 'Sans serif', 'ta3lim' ), 'system-ui, "Segoe UI", Roboto, Arial, sans-serif' ),
			'script' => array( __( 'Handwriting', 'ta3lim' ), '"Segoe Script", "Brush Script MT", "Snell Roundhand", "URW Chancery L", cursive' ),
		);
	}

	/**
	 * Default design. The organisation and the signer come from the settings
	 * of version 0.2, so that nothing is lost on update.
	 *
	 * @return array
	 */
	public static function defaults() {
		$brand = sanitize_hex_color( ta3lim_option( 'brand_color' ) );
		return array(
			'layout'       => 'classic',
			'orientation'  => 'landscape',
			'background'   => 0,
			'frame'        => 1,
			'logo'         => 0,
			'signature'    => 0,
			'org'          => (string) ta3lim_option( 'certificate_org' ),
			'signer'       => (string) ta3lim_option( 'certificate_signer' ),
			'signer_title' => '',
			'title'        => '',
			'intro'        => '',
			'body'         => '',
			'footer'       => '',
			'accent'       => $brand ? $brand : '#2547B5',
			'ink'          => '#1f2328',
			'paper'        => '#fffdf8',
			'font'         => 'serif',
			'name_font'    => 'serif',
		);
	}

	/**
	 * Saved design, completed with the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Cleans a design sent by the editor (already unslashed).
	 *
	 * @param mixed $input Raw design.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$d     = self::defaults();
		$text  = static function ( $key ) use ( $input ) {
			return isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
		};
		$long  = static function ( $key ) use ( $input ) {
			return isset( $input[ $key ] ) ? sanitize_textarea_field( (string) $input[ $key ] ) : '';
		};
		$color = static function ( $key ) use ( $input, $d ) {
			$value = isset( $input[ $key ] ) ? sanitize_hex_color( (string) $input[ $key ] ) : '';
			return $value ? $value : $d[ $key ];
		};
		$pick  = static function ( $key, $allowed ) use ( $input, $d ) {
			return isset( $input[ $key ] ) && in_array( $input[ $key ], $allowed, true ) ? $input[ $key ] : $d[ $key ];
		};
		$image = static function ( $key ) use ( $input ) {
			return Quiz::clean_image( isset( $input[ $key ] ) ? $input[ $key ] : 0 );
		};
		return array(
			'layout'       => $pick( 'layout', array_keys( self::layouts() ) ),
			'orientation'  => $pick( 'orientation', array( 'landscape', 'portrait' ) ),
			'background'   => $image( 'background' ),
			'frame'        => empty( $input['frame'] ) ? 0 : 1,
			'logo'         => $image( 'logo' ),
			'signature'    => $image( 'signature' ),
			'org'          => $text( 'org' ),
			'signer'       => $text( 'signer' ),
			'signer_title' => $text( 'signer_title' ),
			'title'        => $text( 'title' ),
			'intro'        => $long( 'intro' ),
			'body'         => $long( 'body' ),
			'footer'       => $long( 'footer' ),
			'accent'       => $color( 'accent' ),
			'ink'          => $color( 'ink' ),
			'paper'        => $color( 'paper' ),
			'font'         => $pick( 'font', array_keys( self::fonts() ) ),
			'name_font'    => $pick( 'name_font', array_keys( self::fonts() ) ),
		);
	}

	/**
	 * Texts used when a field is left empty.
	 *
	 * @return string[]
	 */
	public static function default_texts() {
		return array(
			'title'  => __( 'Certificate of completion', 'ta3lim' ),
			'intro'  => __( 'This certifies that', 'ta3lim' ),
			'body'   => __( 'has successfully completed the course', 'ta3lim' ),
			'footer' => '',
		);
	}

	/**
	 * Everything the template needs, for a design and the facts of one certificate.
	 *
	 * @param array $design Design.
	 * @param array $facts  student, course, date, duration, instructor, code, url, signer (course override).
	 * @return array
	 */
	public static function build( $design, $facts ) {
		$org   = '' !== $design['org'] ? $design['org'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$swap  = array(
			'{student}'    => $facts['student'],
			'{course}'     => $facts['course'],
			'{date}'       => $facts['date'],
			'{duration}'   => $facts['duration'],
			'{instructor}' => $facts['instructor'],
			'{org}'        => $org,
			'{code}'       => $facts['code'],
		);
		$texts = array();
		foreach ( self::default_texts() as $key => $fallback ) {
			$texts[ $key ] = strtr( '' !== $design[ $key ] ? $design[ $key ] : $fallback, $swap );
		}
		$fonts  = self::fonts();
		$signer = ! empty( $facts['signer'] ) ? $facts['signer'] : ( '' !== $design['signer'] ? $design['signer'] : $facts['instructor'] );
		$url    = static function ( $id, $size ) {
			$src = $id ? wp_get_attachment_image_url( $id, $size ) : '';
			return $src ? $src : '';
		};
		return array_merge(
			$facts,
			array(
				'design'       => $design,
				'org'          => $org,
				'texts'        => $texts,
				'signer'       => $signer,
				'signer_title' => $design['signer_title'],
				'font'         => $fonts[ $design['font'] ][1],
				'name_font'    => $fonts[ $design['name_font'] ][1],
				'background'   => $url( $design['background'], 'full' ),
				'logo'         => $url( $design['logo'], 'medium' ),
				'signature'    => $url( $design['signature'], 'medium' ),
				'color'        => $design['accent'],
			)
		);
	}

	/**
	 * Facts of a made-up certificate, for the preview.
	 *
	 * @return array
	 */
	public static function sample_facts() {
		$user = wp_get_current_user();
		return array(
			'student'    => 'Amina Benali',
			'course'     => __( 'Introduction to Arabic calligraphy', 'ta3lim' ),
			'date'       => wp_date( get_option( 'date_format' ) ),
			'duration'   => ta3lim_duration( 270 ),
			'instructor' => $user->exists() ? $user->display_name : '',
			'code'       => 'AB12-CD34-EF56',
			'url'        => add_query_arg( 'ta3lim_certificate', 'AB12-CD34-EF56', home_url( '/' ) ),
			'signer'     => '',
			'issued_at'  => current_time( 'mysql', true ),
		);
	}
}
