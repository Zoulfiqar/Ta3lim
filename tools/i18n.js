#!/usr/bin/env node
/*
 * Checks the translations: every string of the PHP code must be in
 * languages/ta3lim-fr_FR.l10n.php, and nothing unused may stay there.
 *
 *   node tools/i18n.js           check (exit code 1 on a problem)
 *   node tools/i18n.js --list    print the strings of the code
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );

const root = path.join( __dirname, '..' );

function phpFiles( dir ) {
	return fs.readdirSync( dir, { withFileTypes: true } ).flatMap( ( entry ) => {
		const full = path.join( dir, entry.name );
		if ( entry.isDirectory() ) {
			return [ 'languages', 'node_modules', 'vendor', '.git' ].includes( entry.name ) ? [] : phpFiles( full );
		}
		return entry.name.endsWith( '.php' ) ? [ full ] : [];
	} );
}

// A PHP single-quoted string: 'it\'s'.
const str = "'((?:[^'\\\\]|\\\\.)*)'";
const unquote = ( s ) => s.replace( /\\(['\\])/g, '$1' );

function codeStrings() {
	const found = new Set();
	const single = new RegExp( '\\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\\(\\s*' + str + '\\s*,\\s*\'ta3lim\'', 'g' );
	const plural = new RegExp( '\\b_n\\(\\s*' + str + '\\s*,\\s*' + str + '\\s*,[^;]*?\'ta3lim\'', 'g' );
	const doubleQuoted = /\b__\(\s*"((?:[^"\\]|\\.)*)"\s*,\s*'ta3lim'/g;
	for ( const file of phpFiles( root ) ) {
		const code = fs.readFileSync( file, 'utf8' );
		let m;
		while ( ( m = single.exec( code ) ) ) {
			found.add( unquote( m[ 1 ] ) );
		}
		while ( ( m = plural.exec( code ) ) ) {
			found.add( unquote( m[ 1 ] ) + '\u0000' + unquote( m[ 2 ] ) );
		}
		while ( ( m = doubleQuoted.exec( code ) ) ) {
			found.add( m[ 1 ].replace( /\\n/g, '\n' ).replace( /\\\$/g, '$' ).replace( /\\"/g, '"' ) );
		}
	}
	return found;
}

function translatedKeys() {
	const file = path.join( root, 'languages', 'ta3lim-fr_FR.l10n.php' );
	const code = fs.readFileSync( file, 'utf8' );
	const keys = new Set();
	// Keys are double-quoted so that \0 (plural separator) and \n work.
	const entry = /^\s*"((?:[^"\\]|\\.)*)"\s*=>/gm;
	let m;
	while ( ( m = entry.exec( code ) ) ) {
		keys.add( m[ 1 ].replace( /\\0/g, '\u0000' ).replace( /\\n/g, '\n' ).replace( /\\\$/g, '$' ).replace( /\\"/g, '"' ).replace( /\\\\/g, '\\' ) );
	}
	return keys;
}

const inCode = codeStrings();
if ( process.argv.includes( '--list' ) ) {
	[ ...inCode ].sort().forEach( ( s ) => console.log( JSON.stringify( s ) ) );
	process.exit( 0 );
}

const done = translatedKeys();
const missing = [ ...inCode ].filter( ( s ) => ! done.has( s ) );
const unused = [ ...done ].filter( ( s ) => ! inCode.has( s ) );
missing.forEach( ( s ) => console.log( 'missing: ' + JSON.stringify( s ) ) );
unused.forEach( ( s ) => console.log( 'unused:  ' + JSON.stringify( s ) ) );
console.log( `${ inCode.size } strings, ${ missing.length } missing, ${ unused.length } unused.` );
process.exit( missing.length || unused.length ? 1 : 0 );
