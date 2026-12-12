<?php
/**
 * Runs when the plugin is deleted. Data is only removed if the site owner asked for it
 * (Ta3lim > Settings > Uninstall).
 *
 * @package Ta3lim
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$ta3lim_settings = get_option( 'ta3lim_settings', array() );
if ( empty( $ta3lim_settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;

$ta3lim_posts = get_posts(
	array(
		'post_type'      => array( 'ta3lim_course', 'ta3lim_lesson', 'ta3lim_quiz' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $ta3lim_posts as $ta3lim_id ) {
	wp_delete_post( $ta3lim_id, true );
}

foreach ( array( 'enrollments', 'progress', 'quiz_attempts', 'certificates' ) as $ta3lim_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ta3lim_{$ta3lim_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

foreach ( array( 'ta3lim_course_cat', 'ta3lim_course_tag' ) as $ta3lim_tax ) {
	$ta3lim_terms = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $ta3lim_tax ) );
	foreach ( $ta3lim_terms as $ta3lim_term ) {
		$wpdb->delete( $wpdb->term_taxonomy, array( 'term_id' => $ta3lim_term, 'taxonomy' => $ta3lim_tax ) );
		$wpdb->delete( $wpdb->terms, array( 'term_id' => $ta3lim_term ) );
	}
}

foreach ( array( 'courses_page', 'dashboard_page' ) as $ta3lim_key ) {
	if ( ! empty( $ta3lim_settings[ $ta3lim_key ] ) ) {
		wp_delete_post( (int) $ta3lim_settings[ $ta3lim_key ], true );
	}
}

$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '\_ta3lim\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

remove_role( 'ta3lim_instructor' );
$ta3lim_admin = get_role( 'administrator' );
if ( $ta3lim_admin ) {
	foreach ( array( 'edit_ta3lim_courses', 'edit_others_ta3lim_courses', 'edit_private_ta3lim_courses', 'edit_published_ta3lim_courses', 'publish_ta3lim_courses', 'read_private_ta3lim_courses', 'delete_ta3lim_courses', 'delete_others_ta3lim_courses', 'delete_private_ta3lim_courses', 'delete_published_ta3lim_courses', 'manage_ta3lim' ) as $ta3lim_cap ) {
		$ta3lim_admin->remove_cap( $ta3lim_cap );
	}
}

delete_option( 'ta3lim_settings' );
delete_option( 'ta3lim_db_version' );
