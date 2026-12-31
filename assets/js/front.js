/* Ta3lim front end: quiz timer, confirmation, one question per screen, and the
 * end of the quiz when the student leaves it. Everything works without it: the
 * whole form is then shown and sent at once, and the server ends a quiz left. */
( function () {
	'use strict';

	var i18n = window.ta3lim || {};
	var form = document.querySelector( '.ta3lim-quiz' );

	// One press starts the quiz, even on a slow network.
	var once = document.querySelector( '[data-ta3lim-once]' );
	if ( once ) {
		once.addEventListener( 'submit', function () {
			window.setTimeout( function () {
				once.querySelector( 'button' ).disabled = true;
			}, 0 );
		} );
		window.addEventListener( 'pageshow', function () {
			once.querySelector( 'button' ).disabled = false;
		} );
	}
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
	} );

	forgetOld();
	startSaving();
	watchLeaving();
	startTimer();

	/**
	 * One question per screen, with a progress bar.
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

		show( current, false );

		form.addEventListener( 'input', onChange );
		form.addEventListener( 'change', onChange );
		nextButton.addEventListener( 'click', next );

		function onChange() {
			if ( current < total ) {
				nextButton.disabled = ! answered( questions[ current ] );
			}
		}

		function next() {
			if ( current < total && answered( questions[ current ] ) ) {
				show( current + 1, true );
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

		return {
			atEnd: function () {
				return current >= total;
			},
			next: next,
		};
	}

	function reducedMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	// Earlier versions kept the answers in the browser, to resume a quiz.
	function forgetOld() {
		try {
			Object.keys( window.localStorage ).forEach( function ( name ) {
				if ( 0 === name.indexOf( 'ta3lim-quiz-' ) ) {
					window.localStorage.removeItem( name );
				}
			} );
		} catch ( e ) {
			// Private browsing: nothing stored.
		}
	}

	function dataFor( action ) {
		var data = new FormData( form );
		data.set( 'action', action );
		return data;
	}

	function goToResult() {
		sent = true;
		window.location.replace( form.getAttribute( 'data-result' ) );
	}

	/**
	 * Sends the answers given so far to the server, so that a quiz ended by
	 * the server (closed tab, lost connection) is graded with them. One request
	 * at a time, so that an old one never lands after a newer one.
	 */
	function startSaving() {
		var url = form.getAttribute( 'data-save' );
		if ( ! url || ! window.fetch || ! window.FormData ) {
			return;
		}
		var timer = null;
		var busy = false;
		var again = false;
		var last = '';

		function send( always ) {
			window.clearTimeout( timer );
			if ( sent ) {
				return;
			}
			if ( busy ) {
				again = true;
				return;
			}
			var data = dataFor( 'ta3lim_quiz_save' );
			var parts = [];
			data.forEach( function ( value, name ) {
				if ( 0 === name.indexOf( 'answers[' ) ) {
					parts.push( name + '=' + value );
				}
			} );
			var now = parts.join( '&' );
			if ( now === last && true !== always ) {
				return;
			}
			last = now;
			busy = true;
			window.fetch( url, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( response ) {
				return response.json();
			} ).then( function ( answer ) {
				if ( answer && answer.closed && ! sent ) {
					goToResult();
				}
			} ).catch( function () {
				last = '';
			} ).then( function () {
				busy = false;
				if ( again ) {
					again = false;
					send();
				}
			} );
		}

		form.addEventListener( 'change', send );
		form.addEventListener( 'input', function ( event ) {
			if ( 'radio' !== event.target.type && 'checkbox' !== event.target.type ) {
				window.clearTimeout( timer );
				timer = window.setTimeout( send, 800 );
			}
		} );
		// Was the attempt already ended while this page was loading?
		window.setTimeout( function () {
			send( true );
		}, 1500 );
	}

	/**
	 * Leaving ends the quiz. What the browser lets us stop (back button, links,
	 * reload) asks first; another tab or app cannot be stopped, so the answers
	 * are handed in at once.
	 */
	function watchLeaving() {
		var box = document.querySelector( '[data-ta3lim-quit-box]' );
		var gone = document.querySelector( '[data-ta3lim-gone]' );
		var quit = document.querySelector( '[data-ta3lim-quit]' );
		var left = false;

		function ask() {
			if ( sent || ! box || box.open ) {
				return;
			}
			if ( box.showModal ) {
				box.showModal();
			} else if ( window.confirm( box.querySelector( 'h2' ).textContent + ' ' + box.querySelector( 'p' ).textContent ) ) {
				handIn();
			}
		}

		function handIn() {
			if ( sent ) {
				return;
			}
			sent = true;
			var mark = document.createElement( 'input' );
			mark.type = 'hidden';
			mark.name = 'left';
			mark.value = '1';
			form.appendChild( mark );
			HTMLFormElement.prototype.submit.call( form );
		}

		function leave() {
			if ( sent ) {
				return;
			}
			sent = true;
			left = true;
			var url = form.getAttribute( 'data-save' );
			var data = dataFor( 'ta3lim_quiz_leave' );
			if ( ! navigator.sendBeacon || ! navigator.sendBeacon( url, data ) ) {
				window.fetch( url, { method: 'POST', body: data, credentials: 'same-origin', keepalive: true } ).catch( function () {} );
			}
			// The questions are no longer there when the student comes back.
			form.hidden = true;
			if ( quit ) {
				quit.hidden = true;
			}
			if ( box && box.open ) {
				box.close();
			}
			if ( gone ) {
				gone.hidden = false;
			}
		}

		if ( quit ) {
			quit.hidden = false;
			quit.addEventListener( 'click', ask );
		}
		if ( box ) {
			box.querySelector( '[data-ta3lim-stay]' ).addEventListener( 'click', function () {
				box.close();
			} );
			box.querySelector( '[data-ta3lim-go]' ).addEventListener( 'click', handIn );
		}

		// Back button (and back gesture): one entry of ours is on the way.
		window.history.pushState( { ta3limQuiz: 1 }, '' );
		window.addEventListener( 'popstate', function () {
			if ( ! sent ) {
				window.history.pushState( { ta3limQuiz: 1 }, '' );
				ask();
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! sent && event.target.closest && event.target.closest( 'a[href]' ) ) {
				event.preventDefault();
				ask();
			}
		}, true );

		window.addEventListener( 'beforeunload', function ( event ) {
			if ( ! sent ) {
				event.preventDefault();
				event.returnValue = '';
			}
		} );
		window.addEventListener( 'pagehide', leave );
		document.addEventListener( 'visibilitychange', function () {
			if ( 'hidden' === document.visibilityState ) {
				leave();
			} else if ( left ) {
				// A moment for the answers to arrive before the result is asked for.
				window.setTimeout( goToResult, 500 );
			} else {
				stayAwake();
			}
		} );
		window.addEventListener( 'pageshow', function ( event ) {
			if ( event.persisted && sent ) {
				goToResult();
			}
		} );

		// The screen must not lock by itself while the student thinks.
		function stayAwake() {
			if ( navigator.wakeLock && ! sent ) {
				navigator.wakeLock.request( 'screen' ).catch( function () {} );
			}
		}
		stayAwake();
	}

	function startTimer() {
		var deadline = parseInt( form.getAttribute( 'data-deadline' ), 10 ) || 0;
		var output = form.querySelector( '[data-ta3lim-timer]' );
		if ( ! deadline || ! output ) {
			return;
		}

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

// On a phone the tabs are one line that scrolls: show the open one.
( function () {
	var tab = document.querySelector( '.ta3lim-tabs a[aria-current]' );
	if ( tab && tab.parentNode.scrollWidth > tab.parentNode.clientWidth ) {
		tab.parentNode.scrollLeft = tab.offsetLeft - tab.parentNode.offsetLeft - ( tab.parentNode.clientWidth - tab.offsetWidth ) / 2;
	}
}() );

// Student record: the photo is sent as soon as it is chosen.
( function () {
	'use strict';

	var field = document.querySelector( '[data-ta3lim-send]' );
	if ( ! field ) {
		return;
	}
	field.addEventListener( 'change', function () {
		if ( field.files.length ) {
			field.form.classList.add( 'is-sending' );
			field.form.submit();
		}
	} );
	// Back button: the form can be used again.
	window.addEventListener( 'pageshow', function () {
		field.form.classList.remove( 'is-sending' );
	} );
}() );
