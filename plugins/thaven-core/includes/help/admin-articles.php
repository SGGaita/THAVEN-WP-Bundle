<?php
/**
 * Help Center articles for store staff (THAVEN › Help) and the contextual Help tabs.
 *
 * Bodies are HTML. Tokens replaced at render time:
 *   {url:dashboard} {url:settings} {url:settings:SECTION} {url:setup} {url:demo} {url:board} {url:repairs}
 *   {url:products} {url:new} {url:categories} {url:attributes} {url:orders} {url:wc} {url:shipping}
 *   {url:payments} {url:customize} {url:menus} {url:pages} {url:plugins} {url:docs} {url:home}
 *   {help:ARTICLE_ID} link to another article.  {store} the site name.
 *
 * Change or add articles with the `thaven_help_articles` filter.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

$g_start  = __( 'Getting started', 'thaven-core' );
$g_prod   = __( 'Products & catalogue', 'thaven-core' );
$g_sell   = __( 'Selling & delivery', 'thaven-core' );
$g_repair = __( 'Repairs', 'thaven-core' );
$g_design = __( 'Design & pages', 'thaven-core' );
$g_more   = __( 'Troubleshooting', 'thaven-core' );

return array(

	array(
		'id'       => 'welcome',
		'group'    => $g_start,
		'title'    => __( 'Welcome to THAVEN', 'thaven-core' ),
		'summary'  => __( 'What the theme and plugin do, and where everything lives.', 'thaven-core' ),
		'screens'  => array( 'toplevel_page_thaven' ),
		'keywords' => 'overview start intro theme plugin menu',
		'body'     => __(
			'<p>THAVEN is a WooCommerce template for electronics stores (laptops, spare parts, accessories and repairs) by <a href="https://ascensiondynamics.co/" target="_blank" rel="noopener">Ascension Dynamics</a>. It has two parts:</p>
<ul>
<li><strong>THAVEN theme</strong>: the look of the site. Header with model and part-number search, footer, shop and product layouts, colours and logo (in the Customizer).</li>
<li><strong>THAVEN Core plugin</strong>: the store features. Condition grades, specifications, compatible models, WhatsApp ordering, compare, wishlist, extended warranty, delivery countdown, order tracking, repair bookings, Elementor widgets, this dashboard, the setup wizard and demo content.</li>
</ul>
<p>Everything THAVEN adds is under the <strong>THAVEN</strong> menu on the left: <a href="{url:dashboard}">Dashboard</a>, <a href="{url:repairs}">Repair jobs</a>, <a href="{url:board}">Repair board</a>, <a href="{url:settings}">Settings</a>, <a href="{url:setup}">Setup wizard</a>, <a href="{url:demo}">Demo content</a> and this Help Center. Products and orders stay in the normal WooCommerce menus.</p>
<p>New site? Run the {help:setup}, then {help:demo}.</p>
<p class="th-help__tip">Look for the <strong>Help</strong> button at the top right of THAVEN screens, the product editor and the orders screen. It shows tips for that screen.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'setup',
		'group'    => $g_start,
		'title'    => __( 'Setup wizard', 'thaven-core' ),
		'summary'  => __( 'Store details, currency, payments, delivery zones and demo content in six steps.', 'thaven-core' ),
		'screens'  => array( 'thaven_page_thaven-setup' ),
		'keywords' => 'wizard install configure client new store currency tax shipping zones',
		'body'     => __(
			'<p>The <a href="{url:setup}">Setup wizard</a> is the fastest way to configure THAVEN for a new store or client.</p>
<ol>
<li><strong>Store details</strong>: name, address, country and WhatsApp number.</li>
<li><strong>Currency & tax</strong>: shop currency (KES by default), and whether prices include VAT.</li>
<li><strong>Payments</strong>: which payment methods are on, with links to set them up. See {help:payments}.</li>
<li><strong>Delivery zones</strong>: creates WooCommerce shipping zones for same-day delivery, countrywide courier and store pickup, with your fees.</li>
<li><strong>Demo content</strong>: imports the TechHaven sample catalogue and pages (optional).</li>
<li><strong>Done</strong>: links to your store and next steps.</li>
</ol>
<p>You can run the wizard again at any time; it updates what it created instead of making duplicates.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'demo',
		'group'    => $g_start,
		'title'    => __( 'Import or remove the demo content', 'thaven-core' ),
		'summary'  => __( 'A working store in one click: 57 products, categories, pages and menus.', 'thaven-core' ),
		'screens'  => array( 'thaven_page_thaven-demo' ),
		'keywords' => 'demo import sample techhaven remove delete products pages',
		'body'     => __(
			'<p>Go to <a href="{url:demo}">THAVEN › Demo content</a> and click <strong>Import demo content</strong>. It adds:</p>
<ul>
<li>57 sample products: 26 laptops (new and ex-UK), 20 spare parts and 11 accessories, each with pictures, specifications, condition grades and compatible models.</li>
<li>Categories (Laptops, Spare Parts, Accessories and their sub-categories) and the Brand, Processor, RAM and Storage attributes used by the filters.</li>
<li>Pages: Home, Repair Services, Compare, Wishlist, Help & FAQ and Deals, plus the main and footer menus. Home becomes your front page.</li>
<li>If Elementor is active, the Home page is built with THAVEN Elementor widgets so you can edit it visually.</li>
</ul>
<p><strong>Remove demo content</strong> deletes only the demo products and the demo pages. Your own products, orders and pages are never touched.</p>',
			'thaven-core'
		),
	),

	array(
		'id'       => 'products',
		'group'    => $g_prod,
		'title'    => __( 'Product details: condition, specs and compatibility', 'thaven-core' ),
		'summary'  => __( 'The THAVEN tab in the product editor and where each field shows.', 'thaven-core' ),
		'screens'  => array( 'product', 'edit-product' ),
		'keywords' => 'condition grade ex-uk new refurbished specifications specs compatible fits model warranty tab',
		'body'     => __(
			'<p>Open any product and choose the <strong>THAVEN</strong> tab in the Product data box.</p>
<ul>
<li><strong>Condition grade</strong>: New, Ex-UK Grade A, Ex-UK Grade B or Refurbished. Shows as a badge on product cards, is explained on the product page, and powers the Condition filter.</li>
<li><strong>Model</strong> (laptops): e.g. <code>Latitude 5490</code>. The product page then lists <em>Spare parts for this laptop</em>: every part whose "Compatible with" list contains that model.</li>
<li><strong>Offer extended warranty</strong>: shows +6 and +12 month options above Add to Cart. Prices are set in {help:warranty}.</li>
<li><strong>Specifications</strong>: one per line, as <code>Label: value</code> (e.g. <code>RAM: 16GB DDR4</code>). Shown in the Specifications tab and on the Compare page.</li>
<li><strong>Compatible with</strong> (parts and accessories): one model per line. Searching a model finds the parts that fit it.</li>
</ul>
<p>Also set a <strong>SKU</strong> (part number) in the Inventory tab: customers can search by it. Turn on <strong>Manage stock</strong> so "Only 2 left" and "Out of stock" badges show.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'filters',
		'group'    => $g_prod,
		'title'    => __( 'Categories, attributes and shop filters', 'thaven-core' ),
		'summary'  => __( 'How Brand, Processor, RAM, Storage and Condition filters work.', 'thaven-core' ),
		'screens'  => array( 'edit-product_cat', 'product_page_product_attributes' ),
		'keywords' => 'filter brand processor ram storage attribute category sidebar filter bar',
		'body'     => __(
			'<p>The shop sidebar and the home page filter bar use WooCommerce <a href="{url:attributes}">product attributes</a>:</p>
<ul>
<li><strong>Brand</strong> (<code>pa_brand</code>), <strong>Processor</strong> (<code>pa_processor</code>), <strong>RAM</strong> (<code>pa_ram</code>) and <strong>Storage</strong> (<code>pa_storage</code>). The demo creates them; you can also add them yourself under Products › Attributes using exactly these names.</li>
<li>On each product, add the attribute in the <strong>Attributes</strong> tab and pick its value.</li>
<li><strong>Condition</strong> comes from the THAVEN tab ({help:products}).</li>
</ul>
<p>Only values used by at least one product appear in the filters. Filters show as removable chips above the results, and the filtered address can be shared.</p>
<p>Use <a href="{url:categories}">categories</a> for what a product is (Laptops › Ex-UK, Spare Parts › Batteries) and attributes for its specs.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'search',
		'group'    => $g_prod,
		'title'    => __( 'Model and part-number search', 'thaven-core' ),
		'summary'  => __( 'What the header search looks in, and how live suggestions work.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'search sku part number model suggestions live',
		'body'     => __(
			'<p>The search box in the header looks in product names and descriptions as usual, and also in:</p>
<ul><li>SKUs (part numbers), e.g. <code>GJKNX</code></li><li>Compatible models, e.g. <code>5490</code> finds batteries, screens and keyboards that fit a Latitude 5490</li><li>Specification values, e.g. <code>i7</code></li></ul>
<p>After two letters, up to six suggestions appear with picture and price. If nothing matches, shoppers are offered a WhatsApp chat so you can source the part for them.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'compare-wishlist',
		'group'    => $g_prod,
		'title'    => __( 'Compare and wishlist', 'thaven-core' ),
		'summary'  => __( 'How shoppers compare laptops and save products.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'compare wishlist heart favourites save',
		'body'     => __(
			'<p><strong>Compare</strong>: products with at least three specifications get a Compare tick box. A bar appears at the bottom of the page; <em>Compare now</em> opens the Compare page (a page containing <code>[thaven_compare]</code>, set in <a href="{url:settings:catalog}">Settings</a>). Up to 4 products by default; rows that differ are highlighted.</p>
<p><strong>Wishlist</strong>: the heart on cards and product pages. Signed-in customers find it in My account › Wishlist; guests can use a page containing <code>[thaven_wishlist]</code>. A guest\'s wishlist moves into their account when they sign in.</p>',
			'thaven-core'
		),
	),

	array(
		'id'       => 'whatsapp',
		'group'    => $g_sell,
		'title'    => __( 'WhatsApp ordering', 'thaven-core' ),
		'summary'  => __( 'Buttons with ready-made messages, the floating chat button and click counts.', 'thaven-core' ),
		'screens'  => array( 'thaven_page_thaven-settings' ),
		'keywords' => 'whatsapp chat number message button floating clicks',
		'body'     => __(
			'<ol><li>Enter your number in <a href="{url:settings:whatsapp}">THAVEN › Settings › WhatsApp</a> in international format, e.g. <code>+254 712 000 000</code>.</li>
<li>Product cards and pages get a green <strong>WhatsApp</strong> button. It opens WhatsApp with a message naming the product, its price and its link.</li>
<li>The floating button appears in the corner of every page (you can turn it off).</li></ol>
<p>Every click is counted. The <a href="{url:dashboard}">Dashboard</a> shows clicks for the last 30 days and the most-asked-about products, so you can see what people are interested in even when they order by chat.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'payments',
		'group'    => $g_sell,
		'title'    => __( 'Payments: M-Pesa, card and PayPal', 'thaven-core' ),
		'summary'  => __( 'Which payment plugins to use and how they appear at checkout.', 'thaven-core' ),
		'screens'  => array( 'woocommerce_page_wc-settings' ),
		'keywords' => 'payment mpesa m-pesa stk daraja card stripe paypal gateway cash',
		'body'     => __(
			'<p>THAVEN has M-Pesa built in and works with any other WooCommerce payment plugin, styled to match. Turn methods on in <a href="{url:payments}">WooCommerce › Settings › Payments</a>.</p>
<ul>
<li><strong>M-Pesa (built in)</strong>: in <a href="{url:payments}">Payments</a>, open <em>M-Pesa (THAVEN)</em>. The shopper gets a prompt on their phone, enters their PIN, and the order moves to <em>Processing</em> with the M-Pesa receipt code saved. See {help:mpesa-setup}.</li>
<li><strong>Card</strong>: WooPayments or Stripe. Card details are entered in fields hosted by the payment provider, so they never touch your server.</li>
<li><strong>PayPal</strong>: the official PayPal Payments plugin, useful for international buyers.</li>
<li><strong>Cash on pickup</strong>: WooCommerce\'s "Cash on delivery" method, renamed.</li>
</ul>
<p>A diagnosis deposit for repairs is paid the same way, through normal checkout.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'mpesa-setup',
		'group'    => $g_sell,
		'title'    => __( 'Setting up M-Pesa (STK Push)', 'thaven-core' ),
		'summary'  => __( 'Demo, sandbox and live modes, Daraja keys, and what shoppers see.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'mpesa m-pesa stk push daraja paybill till shortcode passkey consumer key secret sandbox live demo callback receipt',
		'body'     => __(
			'<p>Go to <a href="{url:payments}">WooCommerce › Settings › Payments › M-Pesa (THAVEN)</a>.</p>
<ol>
<li><strong>Demo</strong> needs nothing: no money moves and the payment is approved after a few seconds. On a live site only store managers see it at checkout, so customers never get a pretend payment.</li>
<li><strong>Sandbox</strong>: create an app on <a href="https://developer.safaricom.co.ke/" target="_blank" rel="noopener">developer.safaricom.co.ke</a> with "Lipa na M-Pesa Sandbox", then paste its consumer key and secret. Short code 174379 and the sandbox passkey are filled in. Prompts go to your phone, but no real money moves.</li>
<li><strong>Live</strong>: after Safaricom approves your app ("Go Live"), enter your Paybill (or store number and Till for Buy Goods), the live consumer key and secret, and the passkey Safaricom emails you.</li>
</ol>
<p><strong>What shoppers see</strong>: after <em>Place order</em>, a "Check your phone" screen with a countdown (60 seconds by default). When M-Pesa confirms, the order moves to <em>Processing</em>, the receipt code is saved and shown, and stock is reduced. If time runs out or the payment is cancelled, they can send the prompt again (up to 5 times) or pay another way; the order is kept.</p>
<p><strong>Confirmation</strong>: M-Pesa calls the callback address shown in the settings. When it cannot reach your site (for example a site on your own computer), the waiting screen asks M-Pesa for the result instead; the order is still confirmed, and the receipt code is added if the callback arrives later.</p>
<p>The phone number must be a Kenyan mobile (07XX, 01XX or +254), and the store currency must be Kenyan shilling.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'delivery',
		'group'    => $g_sell,
		'title'    => __( 'Delivery zones and the same-day countdown', 'thaven-core' ),
		'summary'  => __( 'Same-day, courier and pickup options, and the countdown on product pages.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'delivery shipping zone same-day countdown cut-off courier pickup fee',
		'body'     => __(
			'<p><strong>Delivery options at checkout</strong> are WooCommerce shipping zones. The {help:setup} creates three: Same-day (your city), Countrywide courier and Pickup in store. Change fees in <a href="{url:shipping}">WooCommerce › Settings › Shipping</a> or in the wizard.</p>
<p><strong>The countdown</strong> on product pages ("Order within 2h 10m for same-day delivery in Nairobi") uses the cut-off time in <a href="{url:settings:delivery}">Settings › Delivery estimate</a> and your site time zone. After the cut-off, and on Sundays, it says next-day delivery instead.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'warranty',
		'group'    => $g_sell,
		'title'    => __( 'Extended warranty', 'thaven-core' ),
		'summary'  => __( 'Offer +6 and +12 months at checkout and see it on orders.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'warranty extended guarantee months percent price',
		'body'     => __(
			'<p>Set the standard warranty and the extension prices (as a percentage of the item price) in <a href="{url:settings:warranty}">Settings › Warranty</a>. Then tick <strong>Offer extended warranty</strong> on each product ({help:products}).</p>
<p>The choice is added to the item price, shown in the cart and saved on the order line (e.g. "Extended warranty: +6 months (12 months total)"), so your team can see it on the order and on invoices.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'orders',
		'group'    => $g_sell,
		'title'    => __( 'Order tracking for customers', 'thaven-core' ),
		'summary'  => __( 'Packed and Out for delivery statuses, the rider field, and what customers see.', 'thaven-core' ),
		'screens'  => array( 'woocommerce_page_wc-orders', 'edit-shop_order', 'shop_order' ),
		'keywords' => 'order status packed out for delivery rider tracking timeline notify sms email',
		'body'     => __(
			'<p>THAVEN adds two order statuses between Processing and Completed: <strong>Packed</strong> and <strong>Out for delivery</strong>. Customers see a timeline (Placed → Paid → Packed → Out for delivery → Delivered) on the thank-you page and in My account › Orders.</p>
<ol><li>Open an order in <a href="{url:orders}">WooCommerce › Orders</a>.</li>
<li>Optional: enter the rider\'s name and phone in the <strong>Delivery rider</strong> box.</li>
<li>Change the status and click <strong>Update</strong>. Packed and Out for delivery send the customer a short note by email. Completed sends WooCommerce\'s normal "order complete" email.</li></ol>
<p>You can also change many orders at once with the bulk actions on the orders list.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'dashboard',
		'group'    => $g_sell,
		'title'    => __( 'The THAVEN dashboard', 'thaven-core' ),
		'summary'  => __( 'What each number on the dashboard means.', 'thaven-core' ),
		'screens'  => array( 'toplevel_page_thaven' ),
		'keywords' => 'dashboard sales today kpi low stock repairs chart payment mix',
		'body'     => __(
			'<ul><li><strong>Sales today</strong>: paid orders created today, compared with yesterday.</li>
<li><strong>Orders to fulfil</strong>: Processing and Packed orders.</li>
<li><strong>Low stock</strong>: products at or below the low-stock level in Settings.</li>
<li><strong>Open repairs</strong>: repair jobs that are not collected or cancelled.</li>
<li><strong>Sales, last 14 days</strong> and <strong>Payment methods</strong> (this month).</li>
<li><strong>WhatsApp enquiries</strong>: clicks on WhatsApp buttons in the last 30 days.</li></ul>
<p>Click a number to open the matching list.</p>',
			'thaven-core'
		),
	),

	array(
		'id'       => 'repairs',
		'group'    => $g_repair,
		'title'    => __( 'Repair bookings', 'thaven-core' ),
		'summary'  => __( 'The booking form, the deposit, quotes and customer updates.', 'thaven-core' ),
		'screens'  => array( 'edit-thaven_repair', 'thaven_repair' ),
		'keywords' => 'repair booking deposit quote approve status ready email customer',
		'body'     => __(
			'<p>Customers book on your Repair Services page (any page with <code>[thaven_repair_form]</code>, set in <a href="{url:settings:repairs}">Settings › Repairs</a>):</p>
<ol><li>They enter the device, model, fault, drop-off or pickup, and their contact details.</li>
<li>If a <strong>diagnosis deposit</strong> is set, it is added to the cart and paid at checkout like any order. The job shows "Deposit paid" once the order is paid.</li>
<li>You get an email, and the job appears in <a href="{url:repairs}">Repair jobs</a> and on the <a href="{url:board}">Repair board</a>.</li></ol>
<p>On the job: set a <strong>Quote</strong> (the customer gets an email and an Approve button in My account › Repairs), add a <strong>Note to customer</strong>, and change the <strong>Status</strong>. "Ready for collection" emails the customer.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'board',
		'group'    => $g_repair,
		'title'    => __( 'The repair board', 'thaven-core' ),
		'summary'  => __( 'Move jobs through Received, Diagnosing, Repairing, Ready and Collected.', 'thaven-core' ),
		'screens'  => array( 'thaven_page_thaven-repair-board' ),
		'keywords' => 'board kanban columns move status technician',
		'body'     => __(
			'<p>The <a href="{url:board}">Repair board</a> shows every open job in a column per status. Use the arrow buttons to move a job forward or back, or open it to edit details and the quote. Moving a job to <strong>Ready</strong> emails the customer.</p>',
			'thaven-core'
		),
	),

	array(
		'id'       => 'theme-options',
		'group'    => $g_design,
		'title'    => __( 'Logo, colours, header and footer', 'thaven-core' ),
		'summary'  => __( 'Re-brand the store in the Customizer with a live preview.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'customizer logo colour color brand header footer style preset rebrand client',
		'body'     => __(
			'<p>Go to <a href="{url:customize}">Appearance › Customize › THAVEN Theme Options</a>. Changes preview live; click <strong>Publish</strong> to save.</p>
<ul><li><strong>Style preset</strong>: TechHaven Light, Midnight Tech, Retail Red or Teal Market sets all colours at once.</li>
<li><strong>Colours</strong>: primary (buttons and links), header band (hero and filter bar), WhatsApp green, and accent.</li>
<li><strong>Header</strong>: top bar message, show or hide the account, WhatsApp and cart icons.</li>
<li><strong>Footer</strong>: trust badges, about text, opening hours and copyright line.</li>
<li>Your logo is in <em>Site Identity</em>.</li></ul>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'hero-slides',
		'group'    => $g_design,
		'title'    => __( 'Hero slides: the home page banner', 'thaven-core' ),
		'summary'  => __( 'Add slides, choose a layout and picture, set the height and the slideshow speed.', 'thaven-core' ),
		'screens'  => array( 'thaven_page_thaven-hero' ),
		'keywords' => 'hero banner slider slideshow carousel slide height autoplay background picture promo offer label',
		'body'     => __(
			'<p>Go to <a href="{url:hero}">THAVEN › Hero slides</a>. One slide shows as a still banner; two or more become a slideshow that visitors can swipe, with arrows, dots and a pause button.</p>
<ul>
<li><strong>Height</strong>: Compact (340px), Medium (440px), Tall (560px), Full screen, or Custom. Phones get their own height; leave it empty to fit the text.</li>
<li><strong>Autoplay</strong>: moves on every few seconds, pauses while a visitor points at or taps the banner, and never runs for visitors who ask their device for reduced motion.</li>
<li><strong>Layout</strong>: <em>Text left, picture right</em> suits product cut-outs or illustrations (a transparent PNG about 900 × 500 px). <em>Picture fills the background</em> suits a wide photo (at least 1920 × 800 px); the text side is darkened so the words stay readable.</li>
<li><strong>Promo extras</strong>: a small label above the title, an offer line (for example "From KSh 2,500") and a background colour per slide.</li>
<li><strong>Links</strong>: a full address, a path such as <code>/deals/</code>, or <code>{cat:chargers}</code> for a product category.</li>
<li>Use the arrows to reorder slides, <em>Duplicate</em> to start from a copy, and untick <em>Show this slide</em> to hide one without deleting it.</li>
</ul>
<p>The <code>[thaven_hero]</code> shortcode and the THAVEN Hero Elementor widget show these slides. To show a one-off banner instead, set the widget\'s <em>Content</em> to <em>Single banner</em>, or give the shortcode a <code>title</code>.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'home',
		'group'    => $g_design,
		'title'    => __( 'Building the home page with shortcodes', 'thaven-core' ),
		'summary'  => __( 'Every home page section is a shortcode you can place on any page.', 'thaven-core' ),
		'screens'  => array( 'page', 'edit-page' ),
		'keywords' => 'home page shortcode hero tiles filter bar products trust brands repair category grid tabs rows chargers',
		'body'     => __(
			'<p>Add these in a <em>Shortcode</em> block (or the Elementor widgets of the same name, see {help:elementor}):</p>
<ul>
<li><code>[thaven_hero]</code>: the banner or slideshow from {help:hero-slides}.</li>
<li><code>[thaven_category_tiles categories="ex-uk-laptops,new-laptops,batteries,screens,keyboards"]</code></li>
<li><code>[thaven_filter_bar category="laptops"]</code>: Brand, Processor, RAM and Condition.</li>
<li><code>[thaven_products type="sale" limit="4" title="Featured Deals" link_text="See all"]</code>. Types: featured, sale, best_selling, top_rated, recent, category (with <code>category="slug"</code>), ids.</li>
<li><code>[thaven_category_grid categories="chargers,batteries,screens"]</code>: picture cards for categories (the category image, or its best seller\'s picture).</li>
<li><code>[thaven_product_tabs categories="screens,keyboards,memory"]</code>: one section with a tab per category.</li>
<li><code>[thaven_category_rows categories="chargers,batteries"]</code>: a product row per category, each with an "All …" link.</li>
<li><code>[thaven_trust]</code>, <code>[thaven_brands]</code>, <code>[thaven_repair_cta]</code></li>
<li><code>[thaven_repair_form]</code>, <code>[thaven_compare]</code>, <code>[thaven_wishlist]</code>, <code>[thaven_help]</code>, <code>[thaven_whatsapp]</code>, <code>[thaven_search]</code>, <code>[thaven_shop_filters]</code></li>
</ul>
<p>The <a href="{url:docs}" target="_blank" rel="noopener">documentation</a> lists every option.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'elementor',
		'group'    => $g_design,
		'title'    => __( 'Using Elementor', 'thaven-core' ),
		'summary'  => __( 'THAVEN widgets, full-width pages and Theme Builder headers.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'elementor widgets page builder theme builder header footer canvas full width',
		'body'     => __(
			'<p>THAVEN works with Elementor (free or Pro). Install it from <a href="{url:plugins}">Plugins › Add New</a>.</p>
<ul>
<li>In the Elementor panel, the <strong>THAVEN</strong> category has a widget for each section: Hero, Category Tiles, Category Grid, Product Tabs, Category Rows, Spec Filter Bar, Products, Trust Badges, Brands, Repair Services, Repair Booking Form, Compare, Wishlist, Help & FAQ, WhatsApp Button and Product Search.</li>
<li>For edge-to-edge designs, set the page template to <strong>THAVEN Full Width</strong> (keeps the header and footer) or <strong>Elementor Canvas</strong> (blank).</li>
<li>With Elementor Pro, Theme Builder headers, footers, product and archive templates replace THAVEN\'s automatically.</li>
<li>Colours from the Customizer apply inside widgets too, so the store stays consistent.</li>
</ul>
<p>Widget output is the same as the matching shortcode, so you can switch between them freely.</p>',
			'thaven-core'
		),
	),
	array(
		'id'       => 'help-page',
		'group'    => $g_design,
		'title'    => __( 'Customer Help & FAQ page', 'thaven-core' ),
		'summary'  => __( 'Answers for shoppers about M-Pesa, delivery, warranty and repairs.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'faq help customers questions answers page',
		'body'     => __(
			'<p>The <code>[thaven_help]</code> shortcode (and the Help & FAQ Elementor widget) shows searchable answers about ordering, M-Pesa and card payments, delivery, warranty, returns, repairs and accounts. The demo adds it to a <em>Help & FAQ</em> page linked from the footer.</p>
<p>To change the questions, use the <code>thaven_help_articles</code> filter with context <code>faq</code> (see the documentation), or replace the page content with your own.</p>',
			'thaven-core'
		),
	),

	array(
		'id'       => 'troubleshooting',
		'group'    => $g_more,
		'title'    => __( 'Troubleshooting', 'thaven-core' ),
		'summary'  => __( 'Fixes for the most common problems.', 'thaven-core' ),
		'screens'  => array(),
		'keywords' => 'problem 404 not found endpoint wishlist repairs cache permalinks broken styles',
		'body'     => __(
			'<ul>
<li><strong>My account › Repairs or Wishlist shows "Page not found"</strong>: go to Settings › Permalinks and click Save to refresh the links.</li>
<li><strong>Filters show no options</strong>: products need the Brand/Processor/RAM/Storage attributes ({help:filters}).</li>
<li><strong>WhatsApp buttons are missing</strong>: check the number in {help:whatsapp}.</li>
<li><strong>Changes do not show</strong>: clear any caching plugin and your browser cache.</li>
<li><strong>Compare or wishlist does not stick</strong>: a caching plugin may be caching pages for everyone; exclude the <code>thaven_compare</code> and <code>thaven_wishlist</code> cookies.</li>
</ul>
<p>The System status box on the right of this Help Center checks the most important settings.</p>',
			'thaven-core'
		),
	),
);
