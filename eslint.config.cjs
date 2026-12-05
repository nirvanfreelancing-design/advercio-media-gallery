/**
 * ESLint flat config: @wordpress/scripts defaults plus project overrides.
 */
const globals = require( 'globals' );
const wpConfig = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...wpConfig,
	{
		ignores: [ 'dist/**', 'vendor/**', 'build/**' ],
	},
	{
		// @wordpress/* packages are provided by WordPress at runtime (webpack externals).
		files: [ 'src/**/*.js' ],
		rules: {
			'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
			'import/no-extraneous-dependencies': 'off',
		},
	},
	{
		// Classic (non-module) browser scripts loaded directly by WordPress.
		files: [ 'assets/js/**/*.js', 'admin/js/**/*.js' ],
		languageOptions: {
			sourceType: 'script',
			globals: { ...globals.browser, ...globals.jquery, module: 'readonly' },
		},
	},
	{
		files: [ 'tests/js/**/*.js' ],
		languageOptions: {
			globals: { ...globals.jest, ...globals.node, ...globals.browser },
		},
	},
];
