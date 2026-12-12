/* Ta3lim front end: quiz timer and confirmation. Everything works without it. */
( function () {
	'use strict';

	var i18n = window.ta3lim || {};
	var form = document.querySelector( '.ta3lim-quiz' );
	if ( ! form ) {
		return;
	}

	var sent = false;
	var confirmButton = form.querySelector( '[data-ta3lim-confirm]' );
	if ( confirmButton && i18n.confirm ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! sent && ! window.confirm( i18n.confirm ) ) {
				event.preventDefault();
				return;
			}
			sent = true;
		} );
	}

	var deadline = parseInt( form.getAttribute( 'data-deadline' ), 10 ) || 0;
	var output = form.querySelector( '[data-ta3lim-timer]' );
	if ( ! deadline || ! output ) {
		return;
	}

	// The server and the browser clocks may differ: count from the server time.
	var skew = ( parseInt( form.getAttribute( 'data-now' ), 10 ) || 0 ) * 1000 - Date.now();
	var box = output.parentNode;

	function pad( n ) {
		return n < 10 ? '0' + n : String( n );
	}

	function tick() {
		var left = Math.max( 0, Math.round( ( deadline * 1000 - ( Date.now() + skew ) ) / 1000 ) );
		var h = Math.floor( left / 3600 );
		var m = Math.floor( ( left % 3600 ) / 60 );
		var s = left % 60;
		output.textContent = ( h ? h + ':' + pad( m ) : pad( m ) ) + ':' + pad( s );
		box.classList.toggle( 'is-urgent', left <= 60 );
		if ( left <= 0 && ! sent ) {
			sent = true;
			if ( i18n.timeUp ) {
				output.textContent = i18n.timeUp;
			}
			HTMLFormElement.prototype.submit.call( form );
			return;
		}
		window.setTimeout( tick, 1000 );
	}
	tick();
}() );
