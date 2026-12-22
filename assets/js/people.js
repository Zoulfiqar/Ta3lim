/*
 * Choosing people by their name.
 *
 * The form still sends the text box (.ta3lim-people), one username per line: this
 * script hides it, puts a search in front of it and keeps it filled.
 */
( function () {
	'use strict';

	var L = window.ta3limPeople;
	if ( ! L ) {
		return;
	}

	function el( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function button( className, text ) {
		var node = el( 'button', className, text );
		node.type = 'button';
		return node;
	}

	function setup( box, index ) {
		var names = {}; // login -> name shown.
		var wrap = el( 'div', 'ta3lim-people-picker' );
		var chosen = el( 'ul', 'ta3lim-people-picker__chosen' );
		var input = el( 'input', 'regular-text' );
		var results = el( 'ul', 'ta3lim-people-picker__results' );
		var status = el( 'p', 'description' );
		var toggle = button( 'button-link ta3lim-people-picker__toggle', L.i18n.list );
		var timer = null;
		var asked = 0;
		var asList = false;

		input.type = 'search';
		input.id = 'ta3lim-people-' + index;
		input.placeholder = L.i18n.search;
		input.autocomplete = 'off';
		status.setAttribute( 'role', 'status' );
		results.hidden = true;

		// The label of the box now names the search.
		if ( box.id ) {
			document.querySelectorAll( 'label[for="' + box.id + '"]' ).forEach( function ( label ) {
				label.htmlFor = input.id;
			} );
		}

		function logins() {
			return box.value.split( /[\r\n,;]+/ ).map( function ( line ) {
				return line.trim();
			} ).filter( Boolean );
		}

		function draw() {
			chosen.textContent = '';
			logins().forEach( function ( login ) {
				var item = el( 'li', '', names[ login ] || login );
				var remove = button( 'button-link', '×' );
				remove.setAttribute( 'aria-label', L.i18n.remove + ' ' + ( names[ login ] || login ) );
				remove.addEventListener( 'click', function () {
					box.value = logins().filter( function ( other ) {
						return other !== login;
					} ).join( '\n' );
					draw();
					input.focus();
				} );
				item.appendChild( remove );
				chosen.appendChild( item );
			} );
		}

		function clear() {
			results.textContent = '';
			results.hidden = true;
		}

		function add( login, name ) {
			names[ login ] = name || login;
			if ( logins().indexOf( login ) === -1 ) {
				box.value = logins().concat( login ).join( '\n' );
			}
			input.value = '';
			status.textContent = '';
			clear();
			draw();
			input.focus();
		}

		function show( people ) {
			clear();
			people = people.filter( function ( person ) {
				return logins().indexOf( person.login ) === -1;
			} );
			status.textContent = people.length ? '' : L.i18n.none;
			people.forEach( function ( person ) {
				var item = el( 'li' );
				var pick = button( '', '' );
				pick.appendChild( el( 'strong', '', person.name ) );
				pick.appendChild( el( 'span', '', person.email || person.login ) );
				pick.addEventListener( 'click', function () {
					add( person.login, person.name );
				} );
				item.appendChild( pick );
				results.appendChild( item );
			} );
			results.hidden = ! people.length;
		}

		function search() {
			var text = input.value.trim();
			var mine = ++asked;
			if ( text.length < 2 ) {
				clear();
				status.textContent = '';
				return;
			}
			fetch( L.url + '?action=ta3lim_people&nonce=' + encodeURIComponent( L.nonce ) + '&q=' + encodeURIComponent( text ), { credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( answer ) {
					// A slower, older answer must not replace a newer one.
					if ( mine === asked && answer && answer.success ) {
						show( answer.data );
					}
				} )
				.catch( function () {} );
		}

		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( search, 250 );
		} );
		input.addEventListener( 'keydown', function ( event ) {
			var first = results.querySelector( 'button' );
			if ( 'Enter' === event.key ) {
				// Never sends the form by mistake: Enter chooses.
				event.preventDefault();
				if ( first ) {
					first.click();
				} else if ( /^\S+@\S+\.\S+$/.test( input.value.trim() ) ) {
					clearTimeout( timer );
					asked++;
					add( input.value.trim() );
				}
			} else if ( 'ArrowDown' === event.key && first ) {
				event.preventDefault();
				first.focus();
			} else if ( 'Escape' === event.key ) {
				clear();
			}
		} );
		results.addEventListener( 'keydown', function ( event ) {
			var item = event.target.closest( 'li' );
			var next = item && ( 'ArrowDown' === event.key ? item.nextElementSibling : 'ArrowUp' === event.key ? item.previousElementSibling : null );
			if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();
				if ( next ) {
					next.firstElementChild.focus();
				} else if ( 'ArrowUp' === event.key ) {
					input.focus();
				}
			} else if ( 'Escape' === event.key ) {
				clear();
				input.focus();
			}
		} );

		function mode( list ) {
			asList = list;
			box.hidden = ! list;
			wrap.hidden = list;
			toggle.textContent = list ? L.i18n.names : L.i18n.list;
			draw();
		}
		toggle.addEventListener( 'click', function () {
			mode( ! asList );
		} );

		if ( box.form && box.dataset.required ) {
			box.form.addEventListener( 'submit', function ( event ) {
				if ( ! logins().length ) {
					event.preventDefault();
					status.textContent = L.i18n.need;
					( asList ? box : input ).focus();
				}
			} );
		}

		wrap.appendChild( chosen );
		wrap.appendChild( input );
		wrap.appendChild( results );
		wrap.appendChild( status );
		box.parentNode.insertBefore( wrap, box );
		box.parentNode.insertBefore( toggle, box.nextSibling );
		mode( false );
	}

	document.querySelectorAll( '.ta3lim-people' ).forEach( setup );
} )();
