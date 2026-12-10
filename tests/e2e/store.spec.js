// @ts-check
const { test, expect } = require( '@playwright/test' );

test( 'home page shows hero, tiles, filter bar and products', async ( { page } ) => {
	await page.goto( '/' );
	await expect( page.locator( '.th-hero__title' ).first() ).toBeVisible();
	await expect( page.locator( '.th-tile' ) ).toHaveCount( 5 );
	await expect( page.locator( '.th-filterbar select' ).first() ).toBeVisible();
	expect( await page.locator( 'ul.products li.product' ).count() ).toBeGreaterThan( 4 );
} );

test( 'hero slideshow moves with the arrows and category tabs switch', async ( { page } ) => {
	await page.goto( '/' );
	const hero = page.locator( '[data-th-hero]' );
	await expect( hero ).toBeVisible();
	await hero.locator( '[data-th-hero-pause]' ).click();
	await hero.locator( '[data-th-hero-go="1"]' ).click();
	await expect( hero.locator( '[data-th-hero-to="1"]' ) ).toHaveAttribute( 'aria-current', 'true' );
	await expect( hero.locator( '.th-hero__slide' ).nth( 1 ) ).not.toHaveAttribute( 'aria-hidden', 'true' );

	const tabs = page.locator( '[data-th-tabs] [role="tab"]' );
	await tabs.nth( 1 ).click();
	await expect( tabs.nth( 1 ) ).toHaveAttribute( 'aria-selected', 'true' );
	await expect( page.locator( '.th-ptabs__panel:not([hidden])' ) ).toHaveCount( 1 );
	await expect( page.locator( '.th-catcard' ).first() ).toBeVisible();
} );

test( 'searching a model finds compatible parts, with live suggestions', async ( { page } ) => {
	await page.goto( '/' );
	await page.locator( '.th-header input[type=search]' ).fill( '5490' );
	await expect( page.locator( '.th-suggest a' ).first() ).toBeVisible();
	await page.locator( '.th-header input[type=search]' ).press( 'Enter' );
	await expect( page.locator( 'ul.products li.product', { hasText: 'Battery' } ).first() ).toBeVisible();
} );

test( 'filtering laptops by condition', async ( { page } ) => {
	await page.goto( '/product-category/laptops/?th_cond=new' );
	await expect( page.locator( '.th-chip', { hasText: 'New' } ) ).toBeVisible();
	const badges = await page.locator( 'ul.products li.product .th-badge--grade-a' ).count();
	expect( badges ).toBe( 0 );
} );

test( 'extended warranty is added to the cart', async ( { page } ) => {
	await page.goto( '/product/hp-elitebook-840-g6-core-i7-16gb-512gb-ssd/' );
	await expect( page.locator( '.th-eta' ) ).toBeVisible();
	await page.locator( 'input[name=th_warranty][value="6"]' ).check();
	await page.locator( '.single_add_to_cart_button' ).click();
	await page.goto( '/cart/' );
	await expect( page.getByText( /Extended warranty/ ).first() ).toBeVisible();
} );

test( 'compare bar and compare page', async ( { page } ) => {
	await page.goto( '/product-category/laptops/' );
	const boxes = page.locator( 'input[data-th-compare]' );
	await boxes.nth( 0 ).check();
	await expect( page.locator( '.th-compare-bar__in' ) ).toBeVisible();
	await boxes.nth( 1 ).check();
	await page.getByRole( 'link', { name: 'Compare now' } ).click();
	await expect( page.locator( 'table.th-compare' ) ).toBeVisible();
} );

test( 'repair booking validates, then goes to checkout with the deposit', async ( { page } ) => {
	await page.goto( '/repair-services/' );
	await page.locator( '.th-repair-form__side button[type=submit]' ).click();
	await expect( page.locator( '.th-field__err' ).first() ).toBeVisible();
	await page.fill( 'input[name=th_model]', 'Latitude 5490' );
	await page.fill( 'input[name=th_customer]', 'E2E Tester' );
	await page.fill( 'input[name=th_phone]', '0712345678' );
	await page.locator( '.th-repair-form__side button[type=submit]' ).click();
	await expect( page ).toHaveURL( /checkout/ );
	await expect( page.getByText( /Repair diagnosis deposit/ ).first() ).toBeVisible();
} );

test( 'customer Help & FAQ search filters answers', async ( { page } ) => {
	await page.goto( '/help/' );
	await page.locator( '[data-th-faq-search]' ).fill( 'pin' );
	await expect( page.locator( '#th-faq-mpesa' ) ).toBeVisible();
	await expect( page.locator( '#th-faq-returns' ) ).toBeHidden();
} );
