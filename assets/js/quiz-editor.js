/* Ta3lim question editor. */
( function () {
	'use strict';

	var root = document.getElementById( 'ta3lim-questions-editor' );
	var field = document.getElementById( 'ta3lim-questions-data' );
	if ( ! root || ! field || ! window.ta3limQuiz ) {
		return;
	}
	var types = window.ta3limQuiz.types;
	var t = window.ta3limQuiz.i18n;
	var questions = JSON.parse( field.value || '[]' );
	var uid = 0;

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( 'text' === key ) {
				node.textContent = attrs[ key ];
			} else if ( 0 === key.indexOf( 'on' ) ) {
				node.addEventListener( key.slice( 2 ), attrs[ key ] );
			} else {
				node.setAttribute( key, attrs[ key ] );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( child );
			}
		} );
		return node;
	}

	function newId() {
		return 'q' + Date.now().toString( 36 ) + ( uid++ ).toString( 36 );
	}

	function save() {
		field.value = JSON.stringify( questions );
	}

	function input( value, attrs, onChange ) {
		var node = el( attrs.multiline ? 'textarea' : 'input', attrs.multiline ? { rows: attrs.rows || 3, class: 'widefat', placeholder: attrs.placeholder || '' } : { type: attrs.type || 'text', class: attrs.class || 'widefat', placeholder: attrs.placeholder || '' } );
		if ( attrs.label ) {
			node.setAttribute( 'aria-label', attrs.label );
		}
		if ( attrs.min !== undefined ) {
			node.setAttribute( 'min', attrs.min );
			node.setAttribute( 'step', '0.5' );
		}
		node.value = value === undefined || value === null ? '' : value;
		node.addEventListener( 'input', function () {
			onChange( node.value );
			save();
		} );
		return node;
	}

	// A button that picks an image in the media library, with its preview.
	function imagePicker( holder ) {
		var box = el( 'span', { class: 'ta3lim-q-image' } );
		function draw() {
			box.textContent = '';
			if ( holder.image ) {
				var img = el( 'img', { alt: '', width: '48', height: '48' } );
				box.appendChild( img );
				if ( window.wp && wp.media ) {
					var attachment = wp.media.attachment( holder.image );
					attachment.fetch().then( function () {
						var sizes = attachment.get( 'sizes' ) || {};
						img.src = ( sizes.thumbnail || sizes.full || {} ).url || attachment.get( 'url' ) || '';
					} );
				}
				box.appendChild( el( 'button', { type: 'button', class: 'ta3lim-icon-button is-danger', title: t.removeImage, 'aria-label': t.removeImage, text: '×', onclick: function () {
					delete holder.image;
					save();
					draw();
				} } ) );
			} else {
				box.appendChild( el( 'button', { type: 'button', class: 'button button-small', text: t.image, onclick: function () {
					if ( ! window.wp || ! wp.media ) {
						return;
					}
					var frame = wp.media( { title: t.chooseImage, library: { type: 'image' }, multiple: false } );
					frame.on( 'select', function () {
						holder.image = frame.state().get( 'selection' ).first().get( 'id' );
						save();
						draw();
					} );
					frame.open();
				} } ) );
			}
		}
		draw();
		return box;
	}

	function normalise( q ) {
		q.answers = q.answers || [];
		q.accepted = q.accepted || [];
		q.pairs = q.pairs || [];
		q.items = q.items || [];
		if ( 'matching' === q.type ) {
			while ( q.pairs.length < 2 ) {
				q.pairs.push( { left: '', right: '' } );
			}
		} else if ( 'ordering' === q.type ) {
			while ( q.items.length < 3 ) {
				q.items.push( '' );
			}
		}
		if ( 'true_false' === q.type ) {
			var marked = q.answers.some( function ( a ) {
				return a.correct;
			} );
			var trueRight = marked ? !! q.answers[ 0 ].correct : true;
			q.answers = [ { text: 'True', correct: trueRight }, { text: 'False', correct: ! trueRight } ];
		} else if ( ( 'single' === q.type || 'multiple' === q.type ) && q.answers.length < 2 ) {
			while ( q.answers.length < 2 ) {
				q.answers.push( { text: '', correct: false } );
			}
		}
		if ( 'single' === q.type ) {
			var found = false;
			q.answers.forEach( function ( a ) {
				a.correct = !! a.correct && ! found;
				found = found || a.correct;
			} );
		}
		return q;
	}

	function answersBlock( q, qi ) {
		var box = el( 'div', { class: 'ta3lim-q-answers' } );
		if ( 'single' === q.type || 'multiple' === q.type ) {
			box.appendChild( el( 'p', { class: 'ta3lim-q-label', text: t.answers } ) );
			q.answers.forEach( function ( a, ai ) {
				var mark = el( 'input', { type: 'single' === q.type ? 'radio' : 'checkbox', name: 'ta3lim-right-' + qi, 'aria-label': t.answer + ' ' + ( ai + 1 ) } );
				mark.checked = !! a.correct;
				mark.addEventListener( 'change', function () {
					if ( 'single' === q.type ) {
						q.answers.forEach( function ( other ) {
							other.correct = false;
						} );
					}
					a.correct = mark.checked;
					save();
				} );
				box.appendChild( el( 'div', { class: 'ta3lim-q-answer' }, [
					mark,
					input( a.text, { label: t.answer + ' ' + ( ai + 1 ), placeholder: t.answer + ' ' + ( ai + 1 ) }, function ( v ) {
						a.text = v;
					} ),
					imagePicker( a ),
					el( 'button', { type: 'button', class: 'ta3lim-icon-button is-danger', 'aria-label': t.remove, title: t.remove, text: '×', onclick: function () {
						q.answers.splice( ai, 1 );
						render();
					} } )
				] ) );
			} );
			box.appendChild( el( 'button', { type: 'button', class: 'button button-small', text: '+ ' + t.addAnswer, onclick: function () {
				q.answers.push( { text: '', correct: false } );
				render();
				var fields = root.querySelectorAll( '.ta3lim-question-box' )[ qi ].querySelectorAll( '.ta3lim-q-answer input[type="text"]' );
				if ( fields.length ) {
					fields[ fields.length - 1 ].focus();
				}
			} } ) );
		} else if ( 'true_false' === q.type ) {
			[ [ true, t.trueRight ], [ false, t.falseRight ] ].forEach( function ( pair ) {
				var radio = el( 'input', { type: 'radio', name: 'ta3lim-tf-' + qi } );
				radio.checked = q.answers[ 0 ].correct === pair[ 0 ];
				radio.addEventListener( 'change', function () {
					q.answers[ 0 ].correct = pair[ 0 ];
					q.answers[ 1 ].correct = ! pair[ 0 ];
					save();
				} );
				box.appendChild( el( 'label', { class: 'ta3lim-q-tf' }, [ radio, document.createTextNode( ' ' + pair[ 1 ] ) ] ) );
			} );
		} else if ( 'matching' === q.type ) {
			box.appendChild( el( 'p', { class: 'ta3lim-q-label', text: t.pairs } ) );
			q.pairs.forEach( function ( pair, pi ) {
				box.appendChild( el( 'div', { class: 'ta3lim-q-answer ta3lim-q-pair' }, [
					input( pair.left, { label: t.item + ' ' + ( pi + 1 ), placeholder: t.item + ' ' + ( pi + 1 ) }, function ( v ) {
						pair.left = v;
					} ),
					imagePicker( pair ),
					el( 'span', { class: 'ta3lim-q-arrow', 'aria-hidden': 'true', text: '→' } ),
					input( pair.right, { label: t.match + ' ' + ( pi + 1 ), placeholder: t.match + ' ' + ( pi + 1 ) }, function ( v ) {
						pair.right = v;
					} ),
					el( 'button', { type: 'button', class: 'ta3lim-icon-button is-danger', 'aria-label': t.remove, title: t.remove, text: '×', onclick: function () {
						q.pairs.splice( pi, 1 );
						render();
					} } )
				] ) );
			} );
			box.appendChild( el( 'button', { type: 'button', class: 'button button-small', text: '+ ' + t.addPair, onclick: function () {
				q.pairs.push( { left: '', right: '' } );
				render();
			} } ) );
		} else if ( 'ordering' === q.type ) {
			box.appendChild( el( 'p', { class: 'ta3lim-q-label', text: t.items } ) );
			q.items.forEach( function ( item, ii ) {
				box.appendChild( el( 'div', { class: 'ta3lim-q-answer' }, [
					el( 'span', { class: 'ta3lim-q-place', text: ( ii + 1 ) + '.' } ),
					input( item, { label: t.item + ' ' + ( ii + 1 ), placeholder: t.item + ' ' + ( ii + 1 ) }, function ( v ) {
						q.items[ ii ] = v;
					} ),
					el( 'button', { type: 'button', class: 'ta3lim-icon-button is-danger', 'aria-label': t.remove, title: t.remove, text: '×', onclick: function () {
						q.items.splice( ii, 1 );
						render();
					} } )
				] ) );
			} );
			box.appendChild( el( 'button', { type: 'button', class: 'button button-small', text: '+ ' + t.addItem, onclick: function () {
				q.items.push( '' );
				render();
			} } ) );
		} else if ( 'short' === q.type ) {
			box.appendChild( el( 'p', { class: 'ta3lim-q-label', text: t.accepted } ) );
			box.appendChild( input( q.accepted.join( '\n' ), { multiline: true, label: t.accepted }, function ( v ) {
				q.accepted = v.split( '\n' );
			} ) );
		} else {
			box.appendChild( el( 'p', { class: 'description', text: t.openHelp } ) );
		}
		return box;
	}

	function questionBox( q, qi ) {
		normalise( q );
		var type = el( 'select', { 'aria-label': t.type } );
		Object.keys( types ).forEach( function ( key ) {
			var option = el( 'option', { value: key, text: types[ key ] } );
			option.selected = key === q.type;
			type.appendChild( option );
		} );
		type.addEventListener( 'change', function () {
			q.type = type.value;
			if ( 'true_false' === q.type || 'single' === q.type ) {
				normalise( q );
			}
			render();
		} );

		var points = input( q.points, { type: 'number', class: 'small-text', min: 0, label: t.points }, function ( v ) {
			q.points = parseFloat( v ) || 0;
		} );

		return el( 'div', { class: 'ta3lim-question-box' }, [
			el( 'div', { class: 'ta3lim-q-head' }, [
				el( 'strong', { text: t.question + ' ' + ( qi + 1 ) } ),
				type,
				el( 'label', { class: 'ta3lim-q-points' }, [ document.createTextNode( t.points + ' ' ), points ] ),
				el( 'span', { class: 'ta3lim-q-tools' }, [
					el( 'button', { type: 'button', class: 'ta3lim-icon-button', title: t.up, 'aria-label': t.up, text: '↑', onclick: function () {
						if ( qi > 0 ) {
							questions.splice( qi - 1, 0, questions.splice( qi, 1 )[ 0 ] );
							render();
						}
					} } ),
					el( 'button', { type: 'button', class: 'ta3lim-icon-button', title: t.down, 'aria-label': t.down, text: '↓', onclick: function () {
						if ( qi < questions.length - 1 ) {
							questions.splice( qi + 1, 0, questions.splice( qi, 1 )[ 0 ] );
							render();
						}
					} } ),
					el( 'button', { type: 'button', class: 'ta3lim-icon-button', title: t.duplicate, 'aria-label': t.duplicate, text: '⧉', onclick: function () {
						var copy = JSON.parse( JSON.stringify( q ) );
						copy.id = newId();
						questions.splice( qi + 1, 0, copy );
						render();
					} } ),
					el( 'button', { type: 'button', class: 'ta3lim-icon-button is-danger', title: t.remove, 'aria-label': t.remove, text: '×', onclick: function () {
						if ( window.confirm( t.confirm ) ) {
							questions.splice( qi, 1 );
							render();
						}
					} } )
				] )
			] ),
			input( q.text, { multiline: true, rows: 2, label: t.text, placeholder: t.text }, function ( v ) {
				q.text = v;
			} ),
			answersBlock( q, qi ),
			input( q.explanation, { label: t.explanation, placeholder: t.explanation }, function ( v ) {
				q.explanation = v;
			} )
		] );
	}

	function render() {
		root.textContent = '';
		if ( ! questions.length ) {
			root.appendChild( el( 'p', { class: 'description', text: t.none } ) );
		}
		questions.forEach( function ( q, qi ) {
			root.appendChild( questionBox( q, qi ) );
		} );
		save();
	}

	document.getElementById( 'ta3lim-add-question' ).addEventListener( 'click', function () {
		questions.push( { id: newId(), type: 'single', text: '', points: 1, explanation: '', answers: [], accepted: [], pairs: [], items: [] } );
		render();
		var boxes = root.querySelectorAll( '.ta3lim-question-box textarea' );
		if ( boxes.length ) {
			boxes[ boxes.length - 1 ].focus();
		}
	} );

	// Export and import: a JSON file that another Ta3lim site can read.
	var addButton = document.getElementById( 'ta3lim-add-question' );
	var tools = el( 'span', { class: 'ta3lim-q-io' } );
	var picker = el( 'input', { type: 'file', accept: '.json,application/json', hidden: 'hidden' } );
	tools.appendChild( el( 'button', { type: 'button', class: 'button', text: t.export, onclick: function () {
		var title = document.getElementById( 'title' );
		var data = { format: 'ta3lim-quiz', version: 1, title: title ? title.value : '', questions: questions };
		var link = el( 'a', { href: URL.createObjectURL( new Blob( [ JSON.stringify( data, null, 2 ) ], { type: 'application/json' } ) ), download: ( data.title || 'quiz' ).replace( /[^\w\-]+/g, '-' ).toLowerCase() + '.json' } );
		document.body.appendChild( link );
		link.click();
		link.remove();
	} } ) );
	tools.appendChild( el( 'button', { type: 'button', class: 'button', text: t.import, onclick: function () {
		picker.click();
	} } ) );
	tools.appendChild( picker );
	picker.addEventListener( 'change', function () {
		var file = picker.files && picker.files[ 0 ];
		picker.value = '';
		if ( ! file ) {
			return;
		}
		file.text().then( function ( text ) {
			var data = JSON.parse( text );
			if ( ! data || 'ta3lim-quiz' !== data.format || ! Array.isArray( data.questions ) ) {
				throw new Error( 'format' );
			}
			data.questions.slice( 0, 200 ).forEach( function ( q ) {
				if ( q && 'object' === typeof q && types[ q.type ] ) {
					q.id = newId();
					q.answers = Array.isArray( q.answers ) ? q.answers : [];
					q.accepted = Array.isArray( q.accepted ) ? q.accepted : [];
					q.pairs = Array.isArray( q.pairs ) ? q.pairs : [];
					q.items = Array.isArray( q.items ) ? q.items : [];
					questions.push( q );
				}
			} );
			render();
			window.alert( t.imported );
		} ).catch( function () {
			window.alert( t.badFile );
		} );
	} );
	addButton.parentNode.insertBefore( tools, addButton.nextSibling );

	render();
}() );
