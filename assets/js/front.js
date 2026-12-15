/* Ta3lim front end: quiz timer, confirmation, and one question per screen.
 * Everything works without it: the whole form is then shown and sent at once. */
( function () {
	'use strict';

	var i18n = window.ta3lim || {};
	var form = document.querySelector( '.ta3lim-quiz' );
	if ( ! form ) {
		return;
	}

	var sent = false;
	var stepped = form.hasAttribute( 'data-ta3lim-steps' ) ? setUpSteps() : null;

	form.addEventListener( 'submit', function ( event ) {
		if ( sent ) {
			return;
		}
		// Step by step, only the end screen sends the quiz (Enter in a field goes to the next question).
		if ( stepped && ! stepped.atEnd() ) {
			event.preventDefault();
			stepped.next();
			return;
		}
		if ( ! stepped && form.querySelector( '[data-ta3lim-confirm]' ) && i18n.confirm && ! window.confirm( i18n.confirm ) ) {
			event.preventDefault();
			return;
		}
		sent = true;
		if ( stepped ) {
			stepped.forget();
		}
	} );

	startTimer();

	/**
	 * One question per screen, with a progress bar. The answers and the step are
	 * kept in the browser, so a reload brings the student back where they were.
	 */
	function setUpSteps() {
		var questions = Array.prototype.slice.call( form.querySelectorAll( '[data-ta3lim-question]' ) );
		var progress = form.querySelector( '[data-ta3lim-progress]' );
		var label = form.querySelector( '[data-ta3lim-step-label]' );
		var bar = form.querySelector( '[data-ta3lim-step-bar]' );
		var nextBox = form.querySelector( '[data-ta3lim-next-box]' );
		var nextButton = form.querySelector( '[data-ta3lim-next]' );
		var done = form.querySelector( '[data-ta3lim-done]' );
		var plain = form.querySelector( '[data-ta3lim-plain]' );
		var key = 'ta3lim-quiz-' + form.getAttribute( 'data-attempt' );
		var total = questions.length;
		var current = 0;

		if ( ! total || ! progress || ! nextButton || ! done ) {
			return null;
		}

		form.classList.add( 'is-stepped' );
		progress.hidden = false;
		nextBox.hidden = false;
		if ( plain ) {
			plain.hidden = true;
		}

		cleanOld();
		var saved = read();
		if ( saved ) {
			restore( saved.values || [] );
			current = Math.max( 0, Math.min( total, parseInt( saved.step, 10 ) || 0 ) );
			// Never past a question left without an answer.
			for ( var q = 0; q < current; q++ ) {
				if ( ! answered( questions[ q ] ) ) {
					current = q;
					break;
				}
			}
		}
		show( current, false );

		form.addEventListener( 'input', onChange );
		form.addEventListener( 'change', onChange );
		nextButton.addEventListener( 'click', next );

		function onChange() {
			if ( current < total ) {
				nextButton.disabled = ! answered( questions[ current ] );
			}
			save();
		}

		function next() {
			if ( current < total && answered( questions[ current ] ) ) {
				show( current + 1, true );
				save();
			}
		}

		function show( index, moveFocus ) {
			current = index;
			var end = current >= total;
			questions.forEach( function ( fieldset, i ) {
				fieldset.hidden = i !== current;
			} );
			progress.hidden = end;
			nextBox.hidden = end;
			done.hidden = ! end;
			if ( ! end ) {
				label.textContent = ( i18n.step || '%1$d / %2$d' ).replace( '%1$d', current + 1 ).replace( '%2$d', total );
				bar.style.width = ( ( current + 1 ) * 100 / total ) + '%';
				nextButton.disabled = ! answered( questions[ current ] );
			}
			if ( moveFocus ) {
				var target = end ? done : questions[ current ];
				// The new question slides in; on the end screen the check draws itself.
				target.classList.remove( 'is-entering' );
				void target.offsetWidth;
				target.classList.add( 'is-entering' );
				if ( ! end ) {
					target.setAttribute( 'tabindex', '-1' );
				}
				target.focus( { preventScroll: true } );
				form.scrollIntoView( { block: 'start', behavior: reducedMotion() ? 'auto' : 'smooth' } );
			}
		}

		// An answer is given when every field of the question has one.
		function answered( fieldset ) {
			var choices = fieldset.querySelectorAll( 'input[type="radio"], input[type="checkbox"]' );
			if ( choices.length ) {
				return Array.prototype.some.call( choices, function ( input ) {
					return input.checked;
				} );
			}
			var fields = fieldset.querySelectorAll( 'select, textarea, input[type="text"]' );
			return fields.length > 0 && Array.prototype.every.call( fields, function ( field ) {
				return '' !== field.value.trim();
			} );
		}

		function fields() {
			return Array.prototype.filter.call( form.elements, function ( field ) {
				return field.name && 0 === field.name.indexOf( 'answers[' );
			} );
		}

		function save() {
			var values = [];
			fields().forEach( function ( field ) {
				if ( ( 'radio' === field.type || 'checkbox' === field.type ) && ! field.checked ) {
					return;
				}
				values.push( [ field.name, field.value ] );
			} );
			try {
				window.localStorage.setItem( key, JSON.stringify( { step: current, values: values, at: Date.now() } ) );
			} catch ( e ) {
				// Private browsing or a full storage: the quiz still works, without the resume.
			}
		}

		function restore( values ) {
			fields().forEach( function ( field ) {
				var mine = values.filter( function ( pair ) {
					return pair[ 0 ] === field.name;
				} );
				if ( 'radio' === field.type || 'checkbox' === field.type ) {
					field.checked = mine.some( function ( pair ) {
						return pair[ 1 ] === field.value;
					} );
				} else if ( mine.length ) {
					field.value = mine[ 0 ][ 1 ];
				}
			} );
		}

		function read() {
			try {
				return JSON.parse( window.localStorage.getItem( key ) || 'null' );
			} catch ( e ) {
				return null;
			}
		}

		// Answers of quizzes left unfinished more than two weeks ago are dropped.
		function cleanOld() {
			try {
				var limit = Date.now() - 14 * 24 * 3600 * 1000;
				for ( var i = window.localStorage.length - 1; i >= 0; i-- ) {
					var name = window.localStorage.key( i );
					if ( name && 0 === name.indexOf( 'ta3lim-quiz-' ) && name !== key ) {
						var item = JSON.parse( window.localStorage.getItem( name ) || '{}' );
						if ( ! item.at || item.at < limit ) {
							window.localStorage.removeItem( name );
						}
					}
				}
			} catch ( e ) {
				// Nothing to clean.
			}
		}

		return {
			atEnd: function () {
				return current >= total;
			},
			next: next,
			forget: function () {
				try {
					window.localStorage.removeItem( key );
				} catch ( e ) {
					// Nothing stored.
				}
			},
		};
	}

	function reducedMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	/**
	 * Sends the answers given so far to the server, so that a quiz ended by
	 * the server (closed tab, lost connection) is graded with them.
	 */
	function startSaving() {
		var url = form.getAttribute( 'data-save' );
		if ( ! url || ! window.fetch || ! window.FormData ) {
			return;
		}
		var timer = null;
		var last = '';

		function send() {
			timer = null;
			if ( sent ) {
				return;
			}
			var data = new FormData( form );
			data.set( 'action', 'ta3lim_quiz_save' );
			var parts = [];
			data.forEach( function ( value, name ) {
				if ( 0 === name.indexOf( 'answers[' ) ) {
					parts.push( name + '=' + value );
				}
			} );
			var now = parts.join( '&' );
			if ( now === last ) {
				return;
			}
			last = now;
			window.fetch( url, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true } ).catch( function () {
				last = '';
			} );
		}

		function later() {
			if ( ! timer ) {
				timer = window.setTimeout( send, 1500 );
			}
		}

		form.addEventListener( 'change', later );
		form.addEventListener( 'input', later );
		document.addEventListener( 'visibilitychange', function () {
			if ( 'hidden' === document.visibilityState ) {
				send();
			}
		} );
	}

	function startTimer() {
		var deadline = parseInt( form.getAttribute( 'data-deadline' ), 10 ) || 0;
		var output = form.querySelector( '[data-ta3lim-timer]' );
		if ( ! deadline || ! output ) {
			return;
		}
		startSaving();

		// The server and the browser clocks may differ: count from the server time.
		var skew = ( parseInt( form.getAttribute( 'data-now' ), 10 ) || 0 ) * 1000 - Date.now();
		var limit = parseInt( form.getAttribute( 'data-limit' ), 10 ) || 0;
		var box = output.closest( '.ta3lim-timer' ) || output.parentNode;
		var bar = box.querySelector( '[data-ta3lim-timer-bar]' );
		var say = box.querySelector( '[data-ta3lim-timer-say]' );
		var told = {};

		function pad( n ) {
			return n < 10 ? '0' + n : String( n );
		}

		// Screen readers hear the time only at a few moments, not every second.
		function announce( key, text ) {
			if ( say && text && ! told[ key ] ) {
				told[ key ] = true;
				say.textContent = text;
			}
		}

		function tick() {
			var left = Math.max( 0, Math.round( ( deadline * 1000 - ( Date.now() + skew ) ) / 1000 ) );
			var h = Math.floor( left / 3600 );
			var m = Math.floor( ( left % 3600 ) / 60 );
			var s = left % 60;
			var share = limit ? left / limit : 1;
			output.textContent = ( h ? h + ':' + pad( m ) : pad( m ) ) + ':' + pad( s );
			box.classList.toggle( 'is-low', share <= 0.25 && left > 60 );
			box.classList.toggle( 'is-urgent', left <= 60 );
			if ( bar ) {
				bar.style.width = Math.max( 0, Math.min( 100, share * 100 ) ) + '%';
			}
			if ( share <= 0.25 && left > 60 ) {
				announce( 'low', i18n.lowTime );
			}
			if ( left <= 60 && left > 0 ) {
				announce( 'last', i18n.lastMinute );
			}
			if ( left <= 0 && ! sent ) {
				sent = true;
				if ( i18n.timeUp ) {
					output.textContent = i18n.timeUp;
				}
				if ( stepped ) {
					stepped.forget();
				}
				HTMLFormElement.prototype.submit.call( form );
				return;
			}
			window.setTimeout( tick, 1000 );
		}
		tick();
	}
}() );

/* Motion: what changed since the last visit (a step just done, a step just
 * opened), and the quiz score counted up. Only classes are added: the look and
 * the movement stay in the CSS, which a theme can change. */
( function () {
	'use strict';

	var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	var tracked = document.querySelectorAll( '[data-ta3lim-track]' );
	if ( tracked.length ) {
		var seen = {};
		try {
			seen = JSON.parse( window.localStorage.getItem( 'ta3lim-seen' ) || '{}' ) || {};
		} catch ( e ) {
			seen = {};
		}
		Array.prototype.forEach.call( tracked, function ( element ) {
			var key = element.getAttribute( 'data-ta3lim-track' );
			var state = element.getAttribute( 'data-state' );
			var before = seen[ key ];
			if ( before && before !== state ) {
				if ( 'done' === state ) {
					element.classList.add( 'is-just-done' );
				} else if ( 'locked' === before ) {
					element.classList.add( 'is-just-opened' );
				}
			}
			delete seen[ key ];
			seen[ key ] = state;
		} );
		// The most recent 400 steps are enough.
		var keys = Object.keys( seen );
		keys.slice( 0, Math.max( 0, keys.length - 400 ) ).forEach( function ( key ) {
			delete seen[ key ];
		} );
		try {
			window.localStorage.setItem( 'ta3lim-seen', JSON.stringify( seen ) );
		} catch ( e ) {
			// Private browsing: no "just done" animation, nothing else changes.
		}
	}

	var score = document.querySelector( '[data-ta3lim-count]' );
	if ( score && ! reduced && window.requestAnimationFrame ) {
		var target = parseInt( score.getAttribute( 'data-ta3lim-count' ), 10 ) || 0;
		var text = score.textContent;
		var at = text.search( /\d/ );
		if ( target > 0 && at >= 0 ) {
			var head = text.slice( 0, at );
			var tail = text.slice( at ).replace( /^\d+/, '' );
			var start = 0;
			var step = function ( now ) {
				start = start || now;
				var t = Math.min( 1, ( now - start ) / 800 );
				var eased = 1 - Math.pow( 1 - t, 3 );
				score.textContent = head + Math.round( target * eased ) + tail;
				if ( t < 1 ) {
					window.requestAnimationFrame( step );
				}
			};
			score.textContent = head + '0' + tail;
			window.requestAnimationFrame( step );
		}
	}
}() );