/* Ta3lim: files attached to a lesson or an assignment, chosen in the media library. */
( function ( $ ) {
	'use strict';

	var cfg = window.ta3limFiles || {};

	$( '.ta3lim-files-box' ).each( function () {
		var box = $( this );
		var list = box.find( '.ta3lim-files-box__list' );
		var field = box.find( '.ta3lim-files-box__ids' );
		var frame = null;

		function ids() {
			return list.children( 'li' ).map( function () {
				return String( $( this ).data( 'id' ) );
			} ).get();
		}

		function sync() {
			field.val( ids().join( ',' ) );
			var data = window.wp && window.wp.data;
			var editor = data && data.dispatch && data.dispatch( 'core/editor' );
			if ( editor && editor.editPost ) {
				editor.editPost( { ta3lim_changed: Date.now() } );
			}
		}

		function row( id, name ) {
			var item = $( '<li>' ).attr( 'data-id', id );
			item.append( $( '<span>' ).text( name ) );
			item.append( $( '<button type="button" class="button-link ta3lim-files-box__remove">' ).text( cfg.remove ) );
			return item;
		}

		list.on( 'click', '.ta3lim-files-box__remove', function () {
			$( this ).closest( 'li' ).remove();
			sync();
		} );

		box.find( '.ta3lim-files-box__add' ).on( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( { title: cfg.title, button: { text: cfg.button }, multiple: true } );
				frame.on( 'select', function () {
					var have = ids();
					frame.state().get( 'selection' ).each( function ( attachment ) {
						var id = String( attachment.get( 'id' ) );
						if ( have.indexOf( id ) === -1 ) {
							list.append( row( id, attachment.get( 'title' ) || attachment.get( 'filename' ) ) );
						}
					} );
					sync();
				} );
			}
			frame.open();
		} );
	} );
}( window.jQuery ) );
