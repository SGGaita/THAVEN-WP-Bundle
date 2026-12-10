// @ts-check
const { test, expect } = require( '@playwright/test' );

test.beforeEach( async ( { page } ) => {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.WP_ADMIN_USER || 'admin' );
	await page.fill( '#user_pass', process.env.WP_ADMIN_PASS || 'password' );
	await page.click( '#wp-submit' );
} );

test( 'dashboard, repair board, settings and help center load', async ( { page } ) => {
	await page.goto( '/wp-admin/admin.php?page=thaven' );
	await expect( page.locator( '.th-kpi' ) ).toHaveCount( 4 );
	await page.goto( '/wp-admin/admin.php?page=thaven-repair-board' );
	await expect( page.locator( '.th-board__col' ) ).toHaveCount( 5 );
	await page.goto( '/wp-admin/admin.php?page=thaven-settings' );
	await expect( page.locator( '#th-whatsapp_number' ) ).toBeVisible();
	await page.goto( '/wp-admin/admin.php?page=thaven-help' );
	await page.locator( '[data-th-help-search]' ).fill( 'mpesa' );
	await expect( page.locator( '[data-th-help-item="payments"]' ) ).toBeVisible();
	await expect( page.locator( '[data-th-help-item="board"]' ) ).toBeHidden();
} );

test( 'product editor has the THAVEN tab and a contextual help tab', async ( { page } ) => {
	await page.goto( '/wp-admin/post-new.php?post_type=product' );
	await expect( page.locator( '.thaven_options a, li.thaven_tab a' ).first() ).toBeAttached();
	await expect( page.locator( '#contextual-help-link' ) ).toBeVisible();
} );

test( 'moving a repair job on the board', async ( { page } ) => {
	await page.goto( '/wp-admin/admin.php?page=thaven-repair-board' );
	// The first job that can still move forward (earlier runs may have emptied a column).
	const first = page.locator( '.th-job:has(.th-job__fwd button)' ).first();
	const ref = await first.locator( 'header b' ).innerText();
	await first.locator( '.th-job__fwd button' ).click();
	await expect( page.locator( '.notice-success' ) ).toContainText( ref );
} );
