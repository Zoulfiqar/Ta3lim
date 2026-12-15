/* Ta3lim: active time on a lesson, quiz or assignment.
 * Every 15 s, one beat is sent while the page is in front and the student did
 * something in the last 60 s (scroll, tap, key). A video or sound that plays, or
 * a video frame the student clicked into, keeps the page active up to 30 min. */
( function () {
	'use strict';

	var conf = window.ta3limActivity;
	if ( ! conf || ! conf.url || ! window.fetch ) {
		return;
	}
	var IDLE = 60 * 1000;         // No sign of life for 60 s: pause.
	var WATCH = 30 * 60 * 1000;   // A playing video counts, but not for more than 30 min without a touch.
	var last = Date.now();

	function touched() {
		last = Date.now();
	}
	[ 'scroll', 'pointerdown', 'touchstart', 'keydown', 'wheel', 'input' ].forEach( function ( type ) {
		window.addEventListener( type, touched, { passive: true, capture: true } );
	} );

	function playing() {
		var media = document.querySelectorAll( 'video, audio' );
		for ( var i = 0; i < media.length; i++ ) {
			if ( ! media[ i ].paused && ! media[ i ].ended ) {
				return true;
			}
		}
		// A click into an embedded player (YouTube, Vimeo) moves the focus into its frame.
		var active = document.activeElement;
		return !! active && 'IFRAME' === active.tagName;
	}

	function active() {
		if ( 'visible' !== document.visibilityState ) {
			return false;
		}
		var quiet = Date.now() - last;
		return quiet < IDLE || ( quiet < WATCH && playing() );
	}

	function send( start ) {
		fetch( conf.url, {
			method: 'POST',
			credentials: 'same-origin',
			keepalive: true,
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': conf.nonce },
			body: JSON.stringify( { item: conf.item, start: !! start } )
		} ).catch( function () {} );
	}

	send( true );
	setInterval( function () {
		if ( active() ) {
			send( false );
		}
	}, ( conf.beat || 15 ) * 1000 );
}() );
