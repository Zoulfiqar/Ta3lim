/* Ta3lim curriculum builder: topics, lessons, quizzes and assignments, drag and drop. */
( function () {
	'use strict';

	var root = document.getElementById( 'ta3lim-builder' );
	var field = document.getElementById( 'ta3lim-curriculum-data' );
	if ( ! root || ! field || ! window.ta3limBuilder ) {
		return;
	}
	var cfg = window.ta3limBuilder;
	var t = cfg.i18n;
	var courseId = parseInt( root.getAttribute( 'data-course' ), 10 );
	var info = JSON.parse( root.getAttribute( 'data-items' ) || '{}' );
	var topics = JSON.parse( field.value || '[]' );
	var dragged = null;
	var labels = { lesson: t.lesson, quiz: t.quiz, assignment: t.assignment };
	var titles = { lesson: t.lessonTitle, quiz: t.quizTitle, assignment: t.assignmentTitle };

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

	var first = true;
	function save() {
		field.value = JSON.stringify( topics );
		// In the block editor, tell it the post changed so "Update" saves the meta boxes.
		if ( ! first ) {
			markDirty();
		}
		first = false;
	}

	function markDirty() {
		var data = window.wp && window.wp.data;
		var editor = data && data.dispatch && data.dispatch( 'core/editor' );
		if ( editor && editor.editPost ) {
			editor.editPost( { ta3lim_changed: Date.now() } );
		}
	}

	function move( list, from, to ) {
		if ( to < 0 || to >= list.length ) {
			return;
		}
		list.splice( to, 0, list.splice( from, 1 )[ 0 ] );
		render();
	}

	function iconButton( label, symbol, handler, extra ) {
		return el( 'button', { type: 'button', class: 'ta3lim-icon-button ' + ( extra || '' ), title: label, 'aria-label': label, text: symbol, onclick: handler } );
	}

	function inCurriculum( id ) {
		return topics.some( function ( topic ) {
			return topic.items.some( function ( item ) {
				return item.id === id;
			} );
		} );
	}

	// Shows a small inline form in place of the "Add" buttons of a topic.
	function askTitle( type, topicIndex, actions ) {
		var field = el( 'input', { type: 'text', class: 'ta3lim-b-new-title', 'aria-label': titles[ type ], placeholder: titles[ type ] } );
		var ok = el( 'button', { type: 'button', class: 'button button-primary', text: t.create } );
		var cancel = el( 'button', { type: 'button', class: 'button-link', text: t.cancel, onclick: render } );
		function submit() {
			if ( ! field.value.trim() ) {
				field.focus();
				return;
			}
			ok.disabled = true;
			create( type, topicIndex, field.value.trim() );
		}
		ok.addEventListener( 'click', submit );
		field.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				submit();
			} else if ( 'Escape' === event.key ) {
				render();
			}
		} );
		actions.textContent = '';
		actions.appendChild( field );
		actions.appendChild( ok );
		actions.appendChild( cancel );
		field.focus();
	}

	function create( type, topicIndex, title ) {
		window.fetch( cfg.rest, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify( { course_id: courseId, type: type, title: title } )
		} ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( response.status );
			}
			return response.json();
		} ).then( function ( item ) {
			info[ item.id ] = { title: item.title, type: item.type, status: item.status, edit: item.edit };
			topics[ topicIndex ].items.push( { id: item.id } );
			render();
		} ).catch( function () {
			window.alert( t.error );
			render();
		} );
	}

	function itemRow( topic, topicIndex, index ) {
		var item = topic.items[ index ];
		var data = info[ item.id ] || { title: '#' + item.id, type: 'lesson', status: '', edit: '' };
		var row = el( 'li', { class: 'ta3lim-b-item', draggable: 'true' }, [
			el( 'span', { class: 'ta3lim-b-handle', 'aria-hidden': 'true', text: '⋮⋮' } ),
			el( 'span', { class: 'ta3lim-b-type is-' + data.type, text: labels[ data.type ] || t.lesson } ),
			data.edit ? el( 'a', { href: data.edit, class: 'ta3lim-b-title', text: data.title } ) : el( 'span', { class: 'ta3lim-b-title', text: data.title } ),
			'publish' !== data.status ? el( 'span', { class: 'ta3lim-b-status', text: t.draft } ) : null,
			iconButton( t.up, '↑', function () {
				move( topic.items, index, index - 1 );
			} ),
			iconButton( t.down, '↓', function () {
				move( topic.items, index, index + 1 );
			} ),
			iconButton( t.remove, '×', function () {
				topic.items.splice( index, 1 );
				render();
			}, 'is-danger' )
		] );
		row.addEventListener( 'dragstart', function ( event ) {
			dragged = { topic: topicIndex, index: index };
			row.classList.add( 'is-dragging' );
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData( 'text/plain', String( item.id ) );
		} );
		row.addEventListener( 'dragend', function () {
			row.classList.remove( 'is-dragging' );
			dragged = null;
		} );
		row.addEventListener( 'dragover', function ( event ) {
			if ( dragged ) {
				event.preventDefault();
			}
		} );
		row.addEventListener( 'drop', function ( event ) {
			if ( ! dragged ) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			var moved = topics[ dragged.topic ].items.splice( dragged.index, 1 )[ 0 ];
			var target = index;
			if ( dragged.topic === topicIndex && dragged.index < index ) {
				target = index - 1;
			}
			var box = row.getBoundingClientRect();
			if ( event.clientY > box.top + box.height / 2 ) {
				target += 1;
			}
			topics[ topicIndex ].items.splice( target, 0, moved );
			dragged = null;
			render();
		} );
		return row;
	}

	function topicBox( topic, topicIndex ) {
		var list = el( 'ol', { class: 'ta3lim-b-items' } );
		topic.items.forEach( function ( item, index ) {
			list.appendChild( itemRow( topic, topicIndex, index ) );
		} );
		if ( ! topic.items.length ) {
			list.appendChild( el( 'li', { class: 'ta3lim-b-empty', text: t.empty } ) );
		}
		list.addEventListener( 'dragover', function ( event ) {
			if ( dragged ) {
				event.preventDefault();
				list.classList.add( 'is-over' );
			}
		} );
		list.addEventListener( 'dragleave', function () {
			list.classList.remove( 'is-over' );
		} );
		list.addEventListener( 'drop', function ( event ) {
			if ( ! dragged ) {
				return;
			}
			event.preventDefault();
			var moved = topics[ dragged.topic ].items.splice( dragged.index, 1 )[ 0 ];
			topics[ topicIndex ].items.push( moved );
			dragged = null;
			render();
		} );

		var title = el( 'input', { type: 'text', class: 'ta3lim-b-topic-title', placeholder: t.topicTitle, 'aria-label': t.topicTitle } );
		title.value = topic.title || '';
		title.addEventListener( 'input', function () {
			topic.title = title.value;
			save();
		} );
		var summary = el( 'input', { type: 'text', class: 'ta3lim-b-topic-summary', placeholder: t.summary, 'aria-label': t.summary } );
		summary.value = topic.summary || '';
		summary.addEventListener( 'input', function () {
			topic.summary = summary.value;
			save();
		} );

		var actions = el( 'div', { class: 'ta3lim-b-actions' } );
		actions.appendChild( el( 'button', { type: 'button', class: 'button', text: '+ ' + t.addLesson, onclick: function () {
			askTitle( 'lesson', topicIndex, actions );
		} } ) );
		actions.appendChild( el( 'button', { type: 'button', class: 'button', text: '+ ' + t.addQuiz, onclick: function () {
			askTitle( 'quiz', topicIndex, actions );
		} } ) );
		actions.appendChild( el( 'button', { type: 'button', class: 'button', text: '+ ' + t.addAssignment, onclick: function () {
			askTitle( 'assignment', topicIndex, actions );
		} } ) );

		return el( 'div', { class: 'ta3lim-b-topic' }, [
			el( 'div', { class: 'ta3lim-b-topic-head' }, [
				el( 'span', { class: 'ta3lim-b-topic-number', text: String( topicIndex + 1 ) } ),
				title,
				iconButton( t.up, '↑', function () {
					move( topics, topicIndex, topicIndex - 1 );
				} ),
				iconButton( t.down, '↓', function () {
					move( topics, topicIndex, topicIndex + 1 );
				} ),
				iconButton( t.removeTopic, '×', function () {
					if ( window.confirm( t.confirmTopic ) ) {
						topics.splice( topicIndex, 1 );
						render();
					}
				}, 'is-danger' )
			] ),
			summary,
			list,
			actions
		] );
	}

	function looseItems() {
		var loose = Object.keys( info ).map( Number ).filter( function ( id ) {
			return ! inCurriculum( id );
		} );
		if ( ! loose.length ) {
			return null;
		}
		var list = el( 'ul', { class: 'ta3lim-b-loose' } );
		loose.forEach( function ( id ) {
			list.appendChild( el( 'li', {}, [
				el( 'span', { class: 'ta3lim-b-type is-' + info[ id ].type, text: labels[ info[ id ].type ] || t.lesson } ),
				el( 'span', { text: info[ id ].title } ),
				el( 'button', { type: 'button', class: 'button button-small', text: t.add, onclick: function () {
					if ( ! topics.length ) {
						topics.push( { title: t.newTopic, summary: '', items: [] } );
					}
					topics[ topics.length - 1 ].items.push( { id: id } );
					render();
				} } )
			] ) );
		} );
		return el( 'div', { class: 'ta3lim-b-loose-box' }, [ el( 'p', { text: t.loose } ), list ] );
	}

	function render() {
		topics.forEach( function ( topic ) {
			topic.items = ( topic.items || [] ).map( function ( item ) {
				return { id: parseInt( item.id, 10 ) };
			} );
		} );
		root.textContent = '';
		topics.forEach( function ( topic, index ) {
			root.appendChild( topicBox( topic, index ) );
		} );
		var loose = looseItems();
		if ( loose ) {
			root.appendChild( loose );
		}
		save();
	}

	var addTopic = document.getElementById( 'ta3lim-add-topic' );
	if ( addTopic ) {
		addTopic.addEventListener( 'click', function () {
			topics.push( { title: t.newTopic, summary: '', items: [] } );
			render();
			var inputs = root.querySelectorAll( '.ta3lim-b-topic-title' );
			if ( inputs.length ) {
				inputs[ inputs.length - 1 ].select();
			}
		} );
	}

	render();
}() );
