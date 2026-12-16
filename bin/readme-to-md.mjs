/**
 * Writes README.md from readme.txt, so that readme.txt is the only file to edit.
 *
 * Usage: npm run readme
 */
import { readFileSync, writeFileSync } from 'node:fs';

const root = new URL( '../', import.meta.url );
const lines = readFileSync( new URL( 'readme.txt', root ), 'utf8' ).split(
	/\r?\n/
);

const markdown = [];
let inHeader = false;

for ( const line of lines ) {
	const heading = line.match( /^(={1,3})\s+(.+?)\s+\1\s*$/ );
	const field = inHeader && line.match( /^([A-Z][^:]+):\s*(.*)$/ );

	if ( heading ) {
		// "=== Name ===" is the top heading, "= Question =" is the lowest.
		const level = 4 - heading[ 1 ].length;
		markdown.push( `${ '#'.repeat( level ) } ${ heading[ 2 ] }` );
		inHeader = level === 1;

		if ( inHeader ) {
			markdown.push(
				'',
				'<!-- Generated from readme.txt by "npm run readme". Do not edit. -->',
				''
			);
		} else {
			markdown.push( '' );
		}
	} else if ( field ) {
		markdown.push( `- **${ field[ 1 ] }:** ${ field[ 2 ] }` );
	} else {
		if ( line.trim() && ! field ) {
			inHeader = false;
		}
		markdown.push( line );
	}
}

writeFileSync(
	new URL( 'README.md', root ),
	markdown
		.join( '\n' )
		.replace( /\n{3,}/g, '\n\n' )
		.trim() + '\n'
);
