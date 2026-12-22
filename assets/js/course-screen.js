/*
 * The course editor opens with the lessons in sight. The block editor of WordPress
 * folds the boxes away at the bottom, and the curriculum is one of them.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.data || ! wp.domReady ) {
		return;
	}
	wp.domReady( function () {
		var preferences = wp.data.dispatch( 'core/preferences' );
		if ( preferences && preferences.set ) {
			preferences.set( 'core/edit-post', 'metaBoxesMainIsOpen', true );
			// Half of a common screen: the description above, the lessons below. A height chosen by hand is kept.
			preferences.setDefaults( 'core/edit-post', { metaBoxesMainOpenHeight: Math.round( window.innerHeight * 0.55 ) } );
		}
	} );
} )( window.wp );
