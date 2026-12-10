// @ts-check
const { defineConfig } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: __dirname,
	timeout: 60000,
	retries: process.env.CI ? 1 : 0,
	reporter: [ [ 'list' ], [ 'html', { outputFolder: 'playwright-report', open: 'never' } ] ],
	use: {
		baseURL: process.env.WP_BASE_URL || 'http://localhost:8888',
		viewport: { width: 1366, height: 900 },
		trace: 'retain-on-failure',
	},
} );
