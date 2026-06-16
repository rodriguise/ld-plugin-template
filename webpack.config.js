const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

/**
 * Add an entry for every block under src/blocks/<name>/index.js.
 * Built files land in src/build/<name>/ and are referenced from each
 * block.json via "file:../../build/<name>/index.js".
 */
module.exports = {
	...defaultConfig,
	entry: {
		'example/index': path.resolve( __dirname, 'src/blocks/example/index.js' ),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( __dirname, 'src/build' ),
	},
};
