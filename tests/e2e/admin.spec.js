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

test( 'M-Pesa demo payment: check your phone, then Processing with a receipt', async ( { page } ) => {
	// Start from an empty cart with one in-stock product (earlier runs may have used up stock).
	await page.goto( '/cart/' );
	await page.waitForFunction( () => window.wcBlocksMiddlewareConfig && window.wcBlocksMiddlewareConfig.storeApiNonce );
	await page.evaluate( async () => {
		const headers = { 'Content-Type': 'application/json', Nonce: window.wcBlocksMiddlewareConfig.storeApiNonce };
		await fetch( '/wp-json/wc/store/v1/cart/items', { method: 'DELETE', headers } );
		const products = await ( await fetch( '/wp-json/wc/store/v1/products?per_page=50&type=simple' ) ).json();
		const pick = products.find( ( p ) => p.is_in_stock && p.is_purchasable && ( p.low_stock_remaining === null || p.low_stock_remaining > 1 ) );
		await fetch( '/wp-json/wc/store/v1/cart/add-item', { method: 'POST', headers, body: JSON.stringify( { id: pick.id, quantity: 1 } ) } );
	} );
	await page.goto( '/checkout/' );
	await page.waitForFunction( () => window.wcBlocksMiddlewareConfig && window.wcBlocksMiddlewareConfig.storeApiNonce );

	// Place the order through the Store API the checkout block uses (no address form typing needed).
	const result = await page.evaluate( async () => {
		// A logged-in user's saved cart can come back on page load: empty it again and add one in-stock item.
		const headers = { 'Content-Type': 'application/json', Nonce: window.wcBlocksMiddlewareConfig.storeApiNonce };
		await fetch( '/wp-json/wc/store/v1/cart/items', { method: 'DELETE', headers } );
		const products = await ( await fetch( '/wp-json/wc/store/v1/products?per_page=50&type=simple' ) ).json();
		const pick = products.find( ( p ) => p.is_in_stock && p.is_purchasable && ( p.low_stock_remaining === null || p.low_stock_remaining > 1 ) );
		await fetch( '/wp-json/wc/store/v1/cart/add-item', { method: 'POST', headers, body: JSON.stringify( { id: pick.id, quantity: 1 } ) } );
		const address = { first_name: 'Amina', last_name: 'Otieno', address_1: 'Moi Avenue', city: 'Nairobi', state: 'KE30', postcode: '', country: 'KE', phone: '0712 345 678', email: 'amina@example.com' };
		const call = ( phone ) => fetch( '/wp-json/wc/store/v1/checkout', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', Nonce: window.wcBlocksMiddlewareConfig.storeApiNonce },
			body: JSON.stringify( { billing_address: { ...address, phone }, shipping_address: address, payment_method: 'thaven_mpesa' } ),
		} ).then( async ( r ) => ( { status: r.status, body: await r.json() } ) );
		const bad = await call( '020 123 4567' );
		const good = await call( '0712 345 678' );
		return { bad, good };
	} );
	expect( result.bad.status ).toBe( 400 );
	expect( result.bad.body.message ).toContain( 'Kenyan mobile' );
	expect( result.good.status ).toBe( 200 );

	await page.goto( result.good.body.payment_result.redirect_url );
	const panel = page.locator( '[data-th-mpesa]' );
	await expect( panel.getByRole( 'heading', { name: 'Check your phone' } ) ).toBeVisible();
	await expect( panel.getByRole( 'heading', { name: 'Payment received' } ) ).toBeVisible( { timeout: 20000 } );
	await expect( panel.locator( '[data-th-mpesa-receipt]' ) ).toContainText( 'DEMO' );
} );
