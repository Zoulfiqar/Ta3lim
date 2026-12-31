/* Ta3lim student record: ready-made words, and a question before what cannot be undone.
 * Without it, the forms still work: the words are typed by hand, and nothing asks first. */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-ta3lim-fill]' );
		if ( ! button ) {
			return;
		}
		var field = button.form && button.form.querySelector( 'textarea' );
		if ( ! field ) {
			return;
		}
		var words = button.getAttribute( 'data-ta3lim-fill' );
		field.value = field.value.trim() ? field.value.replace( /\s+$/, '' ) + '\n' + words : words;
		field.focus();
		field.setSelectionRange( field.value.length, field.value.length );
	} );

	document.addEventListener( 'submit', function ( event ) {
		var question = event.target.getAttribute && event.target.getAttribute( 'data-ta3lim-ask' );
		if ( question && ! window.confirm( question ) ) {
			event.preventDefault();
		}
	} );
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
