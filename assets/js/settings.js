/*
 * The settings, one subject at a time. All the fields stay in the same form, hidden
 * or not, so that saving one subject never empties the others.
 */
( function () {
	'use strict';

	var form = document.querySelector( '.ta3lim-settings' );
	if ( ! form ) {
		return;
	}
	var links = Array.prototype.slice.call( form.querySelectorAll( '.ta3lim-settings__nav a' ) );
	var sections = Array.prototype.slice.call( form.querySelectorAll( '[data-section]' ) );
	var referer = form.querySelector( 'input[name="_wp_http_referer"]' );

	function show( name ) {
		var known = links.some( function ( link ) {
			return link.dataset.show === name;
		} );
		name = known ? name : links[ 0 ].dataset.show;
		links.forEach( function ( link ) {
			var on = link.dataset.show === name;
			link.classList.toggle( 'current', on );
			if ( on ) {
				link.setAttribute( 'aria-current', 'true' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
		sections.forEach( function ( section ) {
			section.hidden = section.dataset.section !== name;
		} );
		// WordPress comes back to this address after saving.
		if ( referer ) {
			var url = new URL( referer.value, window.location.origin );
			url.searchParams.delete( 'settings-updated' );
			url.searchParams.set( 'section', name );
			referer.value = url.pathname + url.search;
		}
	}

	links.forEach( function ( link ) {
		link.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			show( link.dataset.show );
		} );
	} );

	// A field refused by the browser must be seen.
	form.addEventListener( 'invalid', function ( event ) {
		var section = event.target.closest( '[data-section]' );
		if ( section && section.hidden ) {
			show( section.dataset.section );
		}
	}, true );

	form.classList.add( 'is-ready' );
	show( new URLSearchParams( window.location.search ).get( 'section' ) );
} )();
