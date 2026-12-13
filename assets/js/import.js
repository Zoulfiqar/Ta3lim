/* Ta3lim: imports Tutor courses one request at a time, with a progress bar. */
( function () {
	'use strict';

	var form = document.getElementById( 'ta3lim-import-form' );
	if ( ! form || ! window.fetch || ! window.ta3limImport ) {
		return;
	}
	var cfg = window.ta3limImport;
	var all = document.getElementById( 'ta3lim-import-all' );
	var button = document.getElementById( 'ta3lim-import-start' );
	var box = form.querySelector( '.ta3lim-import__progress' );
	var bar = box.querySelector( 'progress' );
	var status = box.querySelector( '.ta3lim-import__status' );
	var list = document.getElementById( 'ta3lim-import-reports' );

	function boxes() {
		return Array.prototype.slice.call( form.querySelectorAll( 'input[name="courses[]"]' ) );
	}

	if ( all ) {
		all.addEventListener( 'change', function () {
			boxes().forEach( function ( b ) {
				b.checked = all.checked;
			} );
		} );
	}

	function format( text, a, b ) {
		return text.replace( '%1$d', a ).replace( '%2$d', b );
	}

	function item( parts ) {
		var li = document.createElement( 'li' );
		parts.forEach( function ( p ) {
			li.appendChild( p );
		} );
		list.appendChild( li );
		return li;
	}

	function text( value, tag ) {
		var el = document.createElement( tag || 'span' );
		el.textContent = value;
		return el;
	}

	function report( row, data ) {
		var title = document.createElement( 'strong' );
		var link = document.createElement( 'a' );
		link.href = data.link;
		link.textContent = data.title;
		title.appendChild( link );
		var li = item( [ title, text( ' : ' + data.summary ) ] );
		if ( data.notes && data.notes.length ) {
			var ul = document.createElement( 'ul' );
			data.notes.forEach( function ( n ) {
				ul.appendChild( text( n, 'li' ) );
			} );
			li.appendChild( ul );
		}
		var cell = row && row.querySelector( '.ta3lim-import__state' );
		if ( cell ) {
			cell.textContent = '';
			var open = document.createElement( 'a' );
			open.href = data.link;
			open.textContent = cfg.i18n.open;
			cell.appendChild( open );
		}
	}

	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		var ids = boxes().filter( function ( b ) {
			return b.checked;
		} ).map( function ( b ) {
			return b.value;
		} );
		if ( ! ids.length ) {
			window.alert( cfg.i18n.none );
			return;
		}
		button.disabled = true;
		box.hidden = false;
		bar.max = ids.length;
		bar.value = 0;
		list.textContent = '';

		var i = 0;
		function next() {
			if ( i >= ids.length ) {
				status.textContent = cfg.i18n.done;
				button.disabled = false;
				return;
			}
			status.textContent = format( cfg.i18n.running, i + 1, ids.length );
			var body = new FormData();
			body.append( 'action', 'ta3lim_import_tutor' );
			body.append( 'nonce', cfg.nonce );
			body.append( 'course', ids[ i ] );
			var row = form.querySelector( 'tr[data-course="' + ids[ i ] + '"]' );
			fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( json ) {
					if ( json && json.success ) {
						report( row, json.data );
					} else {
						item( [ text( cfg.i18n.failed + ' ' + ( row ? row.cells[ 1 ].textContent : ids[ i ] ) + ( json && json.data ? ' (' + json.data + ')' : '' ) ) ] ).className = 'ta3lim-import__error';
					}
				} )
				.catch( function () {
					item( [ text( cfg.i18n.failed + ' ' + ( row ? row.cells[ 1 ].textContent : ids[ i ] ) ) ] ).className = 'ta3lim-import__error';
				} )
				.then( function () {
					i++;
					bar.value = i;
					next();
				} );
		}
		next();
	} );
}() );
