/* Ta3lim certificate editor: image pickers and live preview. */
( function () {
	'use strict';

	var form = document.getElementById( 'ta3lim-cert-form' );
	var frame = document.getElementById( 'ta3lim-cert-frame' );
	var settings = window.ta3limCertificate;
	if ( ! form || ! frame || ! settings ) {
		return;
	}
	var box = frame.parentNode;
	var timer = null;
	var asked = 0;

	// The sheet is drawn at its real size (A4 at 96 dpi), then scaled to fit.
	function fit() {
		var portrait = form.querySelector( 'input[name="design[orientation]"]:checked' );
		portrait = portrait && 'portrait' === portrait.value;
		var width = portrait ? 794 : 1123;
		var height = portrait ? 1123 : 794;
		var scale = Math.min( 1, box.clientWidth / width );
		frame.style.width = width + 'px';
		frame.style.height = height + 'px';
		frame.style.transform = 'scale(' + scale + ')';
		box.style.height = Math.ceil( height * scale ) + 'px';
	}

	function refresh() {
		var data = new FormData( form );
		var mine = ++asked;
		data.set( 'action', 'ta3lim_certificate_preview' );
		data.set( '_ta3lim_nonce', document.getElementById( 'ta3lim-cert-preview-nonce' ).value );
		fetch( settings.preview, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.text();
			} )
			.then( function ( html ) {
				// Only the answer to the latest change is shown.
				if ( mine === asked ) {
					frame.srcdoc = html;
					fit();
				}
			} );
	}

	function later() {
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, 350 );
	}

	form.addEventListener( 'input', later );
	form.addEventListener( 'change', later );
	window.addEventListener( 'resize', fit );

	Array.prototype.forEach.call( form.querySelectorAll( '.ta3lim-cert-image' ), function ( field ) {
		var input = field.querySelector( 'input[type="hidden"]' );
		var img = field.querySelector( 'img' );
		var clear = field.querySelector( '.ta3lim-cert-image__clear' );
		var media = null;
		field.querySelector( '.ta3lim-cert-image__pick' ).addEventListener( 'click', function () {
			if ( ! window.wp || ! wp.media ) {
				return;
			}
			if ( ! media ) {
				media = wp.media( { title: settings.choose, button: { text: settings.use }, library: { type: 'image' }, multiple: false } );
				media.on( 'select', function () {
					var picked = media.state().get( 'selection' ).first().toJSON();
					var sizes = picked.sizes || {};
					input.value = picked.id;
					img.src = ( sizes.thumbnail || sizes.full || picked ).url;
					img.hidden = false;
					clear.hidden = false;
					refresh();
				} );
			}
			media.open();
		} );
		clear.addEventListener( 'click', function () {
			input.value = '0';
			img.hidden = true;
			img.removeAttribute( 'src' );
			clear.hidden = true;
			refresh();
		} );
	} );

	fit();
	refresh();
}() );
