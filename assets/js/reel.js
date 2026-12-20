/* Ta3lim Reel: a video lesson full screen. A tap pauses, a swipe up goes to
 * the next lesson, the end of the video completes the lesson. Works with a
 * video file, YouTube and Vimeo (their players talk through postMessage, no
 * extra script is loaded). */
( function () {
	'use strict';

	var root = document.querySelector( '[data-ta3lim-reel]' );
	if ( ! root ) {
		return;
	}

	var i18n = window.ta3limReel || {};
	var stage = root.querySelector( '[data-ta3lim-reel-stage]' );
	var media = root.querySelector( '[data-ta3lim-media]' );
	var surface = root.querySelector( '[data-ta3lim-reel-surface]' );
	var fill = root.querySelector( '[data-ta3lim-reel-fill]' );
	var soundButton = root.querySelector( '[data-ta3lim-reel-sound]' );
	var toast = root.querySelector( '[data-ta3lim-reel-toast]' );
	var hint = root.querySelector( '[data-ta3lim-reel-hint]' );
	var timeBox = root.querySelector( '[data-ta3lim-reel-time]' );
	var clock = root.querySelector( '[data-ta3lim-reel-clock]' );
	var scrub = root.querySelector( '[data-ta3lim-reel-scrub]' );
	var end = root.querySelector( '[data-ta3lim-reel-end]' );
	var dialog = root.querySelector( '[data-ta3lim-reel-dialog]' );
	var completeForm = root.querySelector( '[data-ta3lim-reel-complete]' );
	var kind = root.getAttribute( 'data-kind' );
	var lessonId = root.getAttribute( 'data-lesson' );
	var nextUrl = root.getAttribute( 'data-next' );
	var prevUrl = root.getAttribute( 'data-prev' );
	var nextOpen = '1' === root.getAttribute( 'data-next-open' );
	var done = '1' === root.getAttribute( 'data-done' );
	var enrolled = '1' === root.getAttribute( 'data-enrolled' );
	var reduced = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var timeKey = 'ta3lim-reel-time-' + lessonId;
	var playing = true;
	var userPaused = false;
	var finished = false;
	var lastSaved = 0;
	var duration = 0;
	var now = 0;
	var scrubbing = false;
	var leaving = false;

	// Out of the theme's content box, straight under <body>: nothing of the theme can frame it.
	if ( root.parentNode !== document.body ) {
		document.body.appendChild( root );
	}
	document.documentElement.classList.add( 'ta3lim-reel-open' );
	if ( reduced ) {
		root.classList.add( 'is-reduced' );
	}

	// Coming from a swipe: the new lesson slides in from where the finger went.
	var from = read( sessionStorage, 'ta3lim-reel-dir' );
	if ( from ) {
		sessionStorage.removeItem( 'ta3lim-reel-dir' );
		root.classList.add( 'is-entering-' + from );
		window.setTimeout( function () {
			root.classList.remove( 'is-entering-' + from );
		}, 500 );
	}

	// The hint shows the first two times only.
	var seen = parseInt( read( localStorage, 'ta3lim-reel-hint' ) || '0', 10 );
	if ( hint && seen < 2 && ( nextUrl || end ) ) {
		hint.hidden = false;
		write( localStorage, 'ta3lim-reel-hint', String( seen + 1 ) );
	}

	// The title fades away after 3 seconds and comes back on pause.
	window.setTimeout( function () {
		root.classList.add( 'is-quiet' );
	}, 3000 );

	/* ---------- The player ---------- */

	// Sound is on unless the student turned it off during this visit.
	var wantSound = '0' !== read( sessionStorage, 'ta3lim-reel-sound' );
	// True while the browser keeps the sound off until a first tap.
	var autoMuted = false;
	var player = makePlayer();
	setSound( wantSound );

	function makePlayer() {
		if ( 'file' === kind ) {
			media.addEventListener( 'loadedmetadata', function () {
				duration = media.duration || 0;
				showTime( 0 );
				if ( media.videoHeight > media.videoWidth ) {
					root.classList.add( 'is-vertical' );
				}
				resume();
			} );
			media.addEventListener( 'timeupdate', function () {
				progress( media.currentTime, media.duration );
			} );
			media.addEventListener( 'ended', finish );
			media.addEventListener( 'play', function () {
				setPlaying( true );
			} );
			media.addEventListener( 'pause', function () {
				setPlaying( false );
			} );
			media.muted = ! wantSound;
			var tryPlay = media.play && media.play();
			if ( tryPlay && tryPlay.catch ) {
				// Some phones refuse to start with sound before a tap. Never play silently
				// instead: wait on the big play button, and the tap starts it with its sound.
				tryPlay.catch( function () {
					setPlaying( ! media.paused );
				} );
			}
			return {
				play: function () {
					media.play();
				},
				pause: function () {
					media.pause();
				},
				mute: function ( on ) {
					media.muted = on;
				},
				seek: function ( t ) {
					media.currentTime = t;
				},
			};
		}

		var origin = 'youtube' === kind ? 'https://www.youtube-nocookie.com' : 'https://player.vimeo.com';
		function send( message ) {
			if ( media.contentWindow ) {
				media.contentWindow.postMessage( JSON.stringify( message ), origin );
			}
		}
		var heard = false;
		var readyAt = 0;
		window.addEventListener( 'message', function ( event ) {
			if ( event.source !== media.contentWindow ) {
				return;
			}
			heard = true;
			var data;
			try {
				data = 'string' === typeof event.data ? JSON.parse( event.data ) : event.data;
			} catch ( e ) {
				return;
			}
			if ( ! data ) {
				return;
			}
			if ( 'youtube' === kind ) {
				var info = data.info || {};
				if ( 'onReady' === data.event ) {
					readyAt = Date.now();
					resume();
					setSound( wantSound );
				}
				if ( 'number' === typeof info.duration && info.duration ) {
					duration = info.duration;
				}
				if ( 'number' === typeof info.currentTime ) {
					progress( info.currentTime, duration );
				}
				var state = 'onStateChange' === data.event ? data.info : info.playerState;
				if ( 0 === state ) {
					finish();
				} else if ( 1 === state ) {
					setPlaying( true );
				} else if ( 2 === state ) {
					// Paused right after the start, with sound asked: the browser refused the sound.
					if ( wantSound && ! userPaused && Date.now() - readyAt < 2500 ) {
						player.mute( true );
						autoMuted = true;
						showSound( false );
						player.play();
						return;
					}
					setPlaying( false );
				}
			} else {
				if ( 'ready' === data.event ) {
					[ 'timeupdate', 'ended', 'play', 'pause' ].forEach( function ( name ) {
						send( { method: 'addEventListener', value: name } );
					} );
					resume();
					setSound( wantSound );
				}
				if ( 'timeupdate' === data.event && data.data ) {
					duration = data.data.duration || duration;
					progress( data.data.seconds, duration );
				}
				if ( 'ended' === data.event ) {
					finish();
				}
				if ( 'play' === data.event ) {
					setPlaying( true );
				}
				if ( 'pause' === data.event ) {
					setPlaying( false );
				}
			}
		} );
		// The player may not listen yet when the frame loads: ask again until it answers.
		media.addEventListener( 'load', function () {
			var tries = 0;
			var timer = window.setInterval( function () {
				if ( heard || ++tries > 40 ) {
					window.clearInterval( timer );
					return;
				}
				if ( 'youtube' === kind ) {
					send( { event: 'listening', id: lessonId, channel: 'widget' } );
				} else {
					send( { method: 'ping' } );
				}
			}, 250 );
		} );
		return 'youtube' === kind ? {
			play: function () {
				send( { event: 'command', func: 'playVideo', args: [] } );
			},
			pause: function () {
				send( { event: 'command', func: 'pauseVideo', args: [] } );
			},
			mute: function ( on ) {
				send( { event: 'command', func: on ? 'mute' : 'unMute', args: [] } );
			},
			seek: function ( t ) {
				send( { event: 'command', func: 'seekTo', args: [ t, true ] } );
			},
		} : {
			play: function () {
				send( { method: 'play' } );
			},
			pause: function () {
				send( { method: 'pause' } );
			},
			mute: function ( on ) {
				send( { method: 'setMuted', value: on } );
				send( { method: 'setVolume', value: on ? 0 : 1 } );
			},
			seek: function ( t ) {
				send( { method: 'setCurrentTime', value: t } );
			},
		};
	}

	// Back where the student stopped, give or take 5 seconds.
	function resume() {
		var at = parseFloat( read( localStorage, timeKey ) || '0' );
		if ( at > 5 && ! done ) {
			player.seek( Math.max( 0, at - 2 ) );
		}
	}

	function progress( time, total ) {
		if ( ! total ) {
			return;
		}
		if ( fill ) {
			fill.style.transform = 'scaleX(' + Math.min( 1, time / total ) + ')';
		}
		duration = total;
		if ( ! scrubbing ) {
			showTime( time );
		}
		if ( Math.abs( time - lastSaved ) >= 5 ) {
			lastSaved = time;
			write( localStorage, timeKey, String( Math.floor( time ) ) );
		}
	}

	/* ---------- The time bar: drag or tap to go anywhere in the video ---------- */

	function minutes( seconds ) {
		var s = Math.max( 0, Math.floor( seconds ) );
		return Math.floor( s / 60 ) + ':' + ( '0' + ( s % 60 ) ).slice( -2 );
	}

	function showTime( time ) {
		now = time;
		if ( ! timeBox || ! duration || ! isFinite( duration ) ) {
			return;
		}
		timeBox.hidden = false;
		clock.textContent = minutes( time ) + ' / ' + minutes( duration );
		scrub.style.setProperty( '--at', Math.min( 1, time / duration ) );
		scrub.setAttribute( 'aria-valuemax', String( Math.floor( duration ) ) );
		scrub.setAttribute( 'aria-valuenow', String( Math.floor( time ) ) );
		scrub.setAttribute( 'aria-valuetext', minutes( time ) + ' / ' + minutes( duration ) );
	}

	// Stops just short of the end: reaching the end completes the lesson and leaves the page.
	function goTo( time ) {
		if ( ! duration || ! isFinite( duration ) ) {
			return;
		}
		time = Math.max( 0, Math.min( duration - 1, time ) );
		showTime( time );
		player.seek( time );
	}

	if ( scrub ) {
		var lastSeek = 0;
		var wasPlaying = false;
		var pointed = function ( event ) {
			var box = scrub.getBoundingClientRect();
			return Math.max( 0, Math.min( 1, ( event.clientX - box.left ) / box.width ) ) * duration;
		};
		scrub.addEventListener( 'pointerdown', function ( event ) {
			scrubbing = true;
			// Held still while the finger chooses, so that the video cannot end meanwhile.
			wasPlaying = playing;
			userPaused = true;
			player.pause();
			scrub.classList.add( 'is-held' );
			if ( scrub.setPointerCapture ) {
				scrub.setPointerCapture( event.pointerId );
			}
			showTime( pointed( event ) );
		} );
		scrub.addEventListener( 'pointermove', function ( event ) {
			if ( ! scrubbing ) {
				return;
			}
			showTime( pointed( event ) );
			// The picture follows the finger, without flooding the player.
			if ( Date.now() - lastSeek > 200 ) {
				lastSeek = Date.now();
				goTo( now );
			}
		} );
		var drop = function () {
			if ( scrubbing ) {
				scrubbing = false;
				scrub.classList.remove( 'is-held' );
				goTo( now );
				if ( wasPlaying ) {
					player.play();
				}
			}
		};
		scrub.addEventListener( 'pointerup', drop );
		scrub.addEventListener( 'pointercancel', drop );
	}

	function setPlaying( on ) {
		if ( scrubbing ) {
			return;
		}
		playing = on;
		root.classList.toggle( 'is-paused', ! on );
	}

	function setSound( on ) {
		wantSound = on;
		autoMuted = false;
		player.mute( ! on );
		showSound( on );
	}

	// The sound button shows what is heard.
	function showSound( on ) {
		if ( soundButton ) {
			soundButton.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			soundButton.setAttribute( 'aria-label', on ? ( i18n.soundOff || '' ) : ( i18n.soundOn || '' ) );
		}
	}

	/* ---------- End of a lesson ---------- */

	function finish() {
		if ( finished ) {
			return;
		}
		finished = true;
		if ( fill ) {
			fill.style.transform = 'scaleX(1)';
		}
		remove( localStorage, timeKey );
		markDone().then( function () {
			window.setTimeout( function () {
				goNext( true );
			}, 600 );
		} );
	}

	// The lesson is marked as done in the background, then the next one opens.
	function markDone() {
		if ( done || ! enrolled || ! completeForm || ! window.fetch ) {
			return Promise.resolve();
		}
		// getAttribute: the hidden field named "action" hides the form's own action property.
		return window.fetch( completeForm.getAttribute( 'action' ), {
			method: 'POST',
			body: new FormData( completeForm ),
			credentials: 'same-origin',
			redirect: 'manual',
		} ).then( function ( response ) {
			// The server answers with a redirect once the lesson is saved.
			if ( 'opaqueredirect' !== response.type && ! response.ok ) {
				return;
			}
			done = true;
			nextOpen = !! nextUrl;
			var current = root.querySelector( '.ta3lim-reel__segments .is-current' );
			if ( current ) {
				current.classList.add( 'is-done' );
			}
		} ).catch( function () {} );
	}

	/* ---------- Moving between lessons ---------- */

	function goNext( auto ) {
		if ( leaving ) {
			return;
		}
		if ( ! nextUrl ) {
			showEnd();
			return;
		}
		if ( ! nextOpen && ! done ) {
			if ( ! auto ) {
				bounce( -1 );
				say( i18n.finishFirst );
			}
			return;
		}
		leave( nextUrl, 'up' );
	}

	function goPrev() {
		if ( leaving ) {
			return;
		}
		if ( ! prevUrl ) {
			bounce( 1 );
			return;
		}
		leave( prevUrl, 'down' );
	}

	function leave( url, dir ) {
		leaving = true;
		write( sessionStorage, 'ta3lim-reel-dir', dir );
		write( sessionStorage, 'ta3lim-reel-sound', wantSound ? '1' : '0' );
		if ( reduced ) {
			window.location.href = url;
			return;
		}
		root.classList.add( 'is-leaving-' + dir );
		stage.style.transform = '';
		window.setTimeout( function () {
			window.location.href = url;
		}, 320 );
	}

	function showEnd() {
		player.pause();
		end.hidden = false;
		root.classList.add( 'is-ended' );
		end.focus();
	}

	function bounce( direction ) {
		if ( reduced ) {
			return;
		}
		stage.classList.remove( 'is-bouncing-up', 'is-bouncing-down' );
		void stage.offsetWidth;
		stage.classList.add( direction < 0 ? 'is-bouncing-up' : 'is-bouncing-down' );
	}

	var toastTimer = 0;
	function say( text ) {
		if ( ! text ) {
			return;
		}
		toast.textContent = text;
		root.classList.add( 'has-toast' );
		window.clearTimeout( toastTimer );
		toastTimer = window.setTimeout( function () {
			root.classList.remove( 'has-toast' );
		}, 2200 );
	}

	/* ---------- Touch: a tap pauses, a swipe changes lesson ---------- */

	var startY = 0;
	var startT = 0;
	var dy = 0;
	var dragging = false;

	surface.addEventListener( 'pointerdown', function ( event ) {
		dragging = true;
		startY = event.clientY;
		startT = Date.now();
		dy = 0;
		stage.style.transition = 'none';
		if ( surface.setPointerCapture ) {
			surface.setPointerCapture( event.pointerId );
		}
	} );

	surface.addEventListener( 'pointermove', function ( event ) {
		if ( ! dragging || reduced ) {
			return;
		}
		dy = event.clientY - startY;
		var blocked = ( dy < 0 && nextUrl && ! nextOpen && ! done ) || ( dy > 0 && ! prevUrl );
		var shown = blocked ? dy * 0.25 : dy;
		stage.style.transform = 'translateY(' + Math.max( -root.clientHeight, Math.min( root.clientHeight, shown ) ) + 'px)';
	} );

	function release( event ) {
		if ( ! dragging ) {
			return;
		}
		dragging = false;
		dy = event.clientY - startY;
		var time = Math.max( 1, Date.now() - startT );
		var speed = Math.abs( dy ) / time;
		stage.style.transition = '';
		var far = Math.abs( dy ) > root.clientHeight * 0.25 || ( speed > 0.6 && Math.abs( dy ) > 40 );
		if ( Math.abs( dy ) < 10 && time < 400 ) {
			stage.style.transform = '';
			toggle();
			return;
		}
		if ( far && dy < 0 ) {
			if ( nextUrl && ( nextOpen || done ) ) {
				goNext( false );
				return;
			}
			stage.style.transform = '';
			goNext( false );
			return;
		}
		if ( far && dy > 0 && prevUrl ) {
			goPrev();
			return;
		}
		// Not far enough: back in place, softly.
		stage.style.transform = '';
	}
	surface.addEventListener( 'pointerup', release );
	surface.addEventListener( 'pointercancel', release );

	// A click from the keyboard (Enter or Space on the surface) pauses too.
	surface.addEventListener( 'keydown', function ( event ) {
		if ( 'Enter' === event.key || ' ' === event.key ) {
			event.preventDefault();
			toggle();
		}
	} );

	function toggle() {
		// The first tap on a video the browser kept silent brings the sound, without pausing.
		if ( autoMuted ) {
			setSound( true );
			if ( ! playing ) {
				player.play();
			}
			return;
		}
		userPaused = true;
		if ( playing ) {
			player.pause();
			setPlaying( false );
		} else {
			player.play();
			setPlaying( true );
		}
	}

	document.addEventListener( 'keydown', function ( event ) {
		if ( dialog && dialog.open ) {
			return;
		}
		if ( 'ArrowLeft' === event.key || 'ArrowRight' === event.key ) {
			event.preventDefault();
			goTo( now + ( 'ArrowLeft' === event.key ? -5 : 5 ) );
		} else if ( 'ArrowDown' === event.key || 'PageDown' === event.key ) {
			event.preventDefault();
			goNext( false );
		} else if ( 'ArrowUp' === event.key || 'PageUp' === event.key ) {
			event.preventDefault();
			goPrev();
		}
	} );

	/* ---------- Buttons ---------- */

	root.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( 'button' );
		if ( ! button ) {
			return;
		}
		if ( button.hasAttribute( 'data-ta3lim-reel-skip' ) ) {
			goTo( now + parseInt( button.getAttribute( 'data-ta3lim-reel-skip' ), 10 ) );
		} else if ( button.hasAttribute( 'data-ta3lim-reel-sound' ) ) {
			setSound( autoMuted ? true : ! wantSound );
			if ( ! playing ) {
				player.play();
			}
			write( sessionStorage, 'ta3lim-reel-sound', wantSound ? '1' : '0' );
		} else if ( button.hasAttribute( 'data-ta3lim-reel-notes' ) && dialog ) {
			player.pause();
			setPlaying( false );
			if ( dialog.showModal ) {
				dialog.showModal();
			} else {
				dialog.setAttribute( 'open', '' );
			}
		} else if ( button.hasAttribute( 'data-ta3lim-reel-close' ) && dialog ) {
			dialog.close ? dialog.close() : dialog.removeAttribute( 'open' );
		} else if ( 'next' === button.getAttribute( 'data-ta3lim-reel-go' ) ) {
			goNext( false );
		} else if ( 'prev' === button.getAttribute( 'data-ta3lim-reel-go' ) ) {
			goPrev();
		}
	} );

	/* ---------- Storage that may be refused (private browsing) ---------- */

	function read( store, key ) {
		try {
			return store.getItem( key );
		} catch ( e ) {
			return null;
		}
	}
	function write( store, key, value ) {
		try {
			store.setItem( key, value );
		} catch ( e ) {}
	}
	function remove( store, key ) {
		try {
			store.removeItem( key );
		} catch ( e ) {}
	}
}() );
