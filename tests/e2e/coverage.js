/**
 * External dependencies
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );

const specs = path.join( __dirname, 'specs' );
const journeys = fs.readFileSync(
	path.join( __dirname, 'journeys.md' ),
	'utf8'
);

const titled = fs
	.readdirSync( specs, { recursive: true } )
	.filter( ( file ) => /^\d.*\.spec\.js$/.test( file ) )
	.flatMap( ( file ) => [
		...fs
			.readFileSync( path.join( specs, file ), 'utf8' )
			.matchAll( /['"`](J\d+) \|/g ),
	] )
	.map( ( match ) => match[ 1 ] );

const missing = [ ...journeys.matchAll( /^- \*\*(J\d+)\*\*/gm ) ]
	.map( ( match ) => match[ 1 ] )
	.filter( ( id ) => ! titled.includes( id ) );

if ( missing.length ) {
	console.log( `${ missing.length } journeys have no test:` );
	console.log( missing.join( ' ' ) );
	process.exitCode = 1;
} else {
	console.log( 'Every journey has a test.' );
}
