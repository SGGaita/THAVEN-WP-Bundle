<?php
/**
 * Customer Help & FAQ ([thaven_help]).
 *
 * Bodies are HTML. {store} becomes the site name; {help:ID} links to another answer.
 * Change or add answers with the `thaven_help_articles` filter (context "faq").
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

$g_order  = __( 'Ordering', 'thaven-core' );
$g_pay    = __( 'Payment', 'thaven-core' );
$g_ship   = __( 'Delivery & pickup', 'thaven-core' );
$g_warr   = __( 'Warranty & returns', 'thaven-core' );
$g_repair = __( 'Repairs', 'thaven-core' );
$g_acct   = __( 'Your account', 'thaven-core' );

return array(
	array(
		'id'       => 'how-to-order',
		'group'    => $g_order,
		'title'    => __( 'How do I place an order?', 'thaven-core' ),
		'keywords' => 'order buy cart checkout',
		'body'     => __( '<p>Find the product (search by model or part number in the header), choose any extended warranty, and press <strong>Add to Cart</strong>. Open the cart, then <strong>Proceed to checkout</strong>. Enter your contact details, choose delivery or pickup and a payment method, and place the order. You get a confirmation by email straight away.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'whatsapp-order',
		'group'    => $g_order,
		'title'    => __( 'Can I order or ask questions on WhatsApp?', 'thaven-core' ),
		'keywords' => 'whatsapp chat question available',
		'body'     => __( '<p>Yes. Every product has a green <strong>WhatsApp</strong> button that opens a chat with the product name, price and link already written. You can also use the round chat button in the corner of every page. We usually reply within minutes during opening hours.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'conditions',
		'group'    => $g_order,
		'title'    => __( 'What do New, Ex-UK Grade A and Grade B mean?', 'thaven-core' ),
		'keywords' => 'condition grade ex-uk used refurbished new',
		'body'     => __( '<ul><li><strong>New</strong>: brand new and sealed, with the full manufacturer warranty.</li><li><strong>Ex-UK Grade A</strong>: imported from the UK with minimal signs of use and battery health of 80% or more.</li><li><strong>Ex-UK Grade B</strong>: visible cosmetic marks such as scratches or scuffs that do not affect performance.</li><li><strong>Refurbished</strong>: restored by our technicians with parts replaced where needed.</li></ul><p>Every used laptop is fully tested before sale and comes with our warranty ({help:warranty}).</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'compatibility',
		'group'    => $g_order,
		'title'    => __( 'How do I know a part fits my laptop?', 'thaven-core' ),
		'keywords' => 'fit compatible part model battery screen keyboard number',
		'body'     => __( '<p>Search for your laptop model (e.g. <em>5490</em> or <em>T480</em>) or the part number printed on the old part. Results show the parts that fit that model, and each part page has a <strong>Compatible with</strong> list. Not sure? Send us a photo of the label on WhatsApp before you buy and we will confirm.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'mpesa',
		'group'    => $g_pay,
		'title'    => __( 'How do I pay with M-Pesa?', 'thaven-core' ),
		'keywords' => 'mpesa m-pesa stk pin pay phone',
		'body'     => __( '<p>Choose <strong>M-Pesa</strong> at checkout and enter your M-Pesa phone number. When you place the order, a payment request pops up on your phone: enter your M-Pesa PIN to pay. Keep your phone unlocked and nearby. Your order is confirmed as soon as the payment arrives, and the M-Pesa receipt number is saved on your order. No prompt? Tap <strong>Send the prompt again</strong>, or choose <strong>Pay another way</strong>: your order is kept.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'card',
		'group'    => $g_pay,
		'title'    => __( 'Can I pay by card or PayPal?', 'thaven-core' ),
		'keywords' => 'card visa mastercard paypal international',
		'body'     => __( '<p>Yes. Visa and Mastercard are accepted through a secure payment provider; your card details never touch our website. International customers can also pay with PayPal where it is shown at checkout.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'payment-failed',
		'group'    => $g_pay,
		'title'    => __( "My payment didn't go through. What now?", 'thaven-core' ),
		'keywords' => 'failed timeout cancelled retry payment not received',
		'body'     => __( '<p>Your order is saved. Open the order from the confirmation email or My account › Orders and press <strong>Pay</strong> to try again, or choose another payment method. If money left your account but the order still shows unpaid, send us the M-Pesa or card receipt on WhatsApp and we will match it.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'delivery',
		'group'    => $g_ship,
		'title'    => __( 'How long does delivery take?', 'thaven-core' ),
		'keywords' => 'delivery time same-day courier county countrywide',
		'body'     => __( '<p>Same-day delivery is available in our city for orders placed before the daily cut-off; the product page shows a countdown. Countrywide courier usually takes 1–2 working days. Delivery fees are shown at checkout before you pay.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'pickup',
		'group'    => $g_ship,
		'title'    => __( 'Can I pick up my order from the shop?', 'thaven-core' ),
		'keywords' => 'pickup collect store shop free',
		'body'     => __( '<p>Yes. Choose <strong>Pickup in store</strong> at checkout. It is free, and we email you when your order is packed and ready. Bring your order number.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'tracking',
		'group'    => $g_ship,
		'title'    => __( 'How do I track my order?', 'thaven-core' ),
		'keywords' => 'track tracking status rider where is my order',
		'body'     => __( '<p>Open My account › Orders and choose the order. The progress bar shows Placed, Paid, Packed, Out for delivery and Delivered, with the rider\'s name when it is on its way. We also email you at each step.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'warranty',
		'group'    => $g_warr,
		'title'    => __( 'What warranty do I get?', 'thaven-core' ),
		'keywords' => 'warranty guarantee months cover',
		'body'     => __( '<p>Laptops and parts come with a standard warranty against faults (6 months unless the product page says otherwise), starting from delivery. It covers hardware faults, not accidental damage, liquid damage or software. Your warranty documents are in My account.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'extended-warranty',
		'group'    => $g_warr,
		'title'    => __( 'Can I extend the warranty?', 'thaven-core' ),
		'keywords' => 'extended warranty extra months',
		'body'     => __( '<p>On products that show <strong>Warranty</strong> options, choose +6 or +12 months before adding to cart. The price is shown next to each option and is added to the item.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'returns',
		'group'    => $g_warr,
		'title'    => __( 'Can I return an item?', 'thaven-core' ),
		'keywords' => 'return refund exchange wrong part',
		'body'     => __( '<p>If an item arrives faulty or is not what you ordered, contact us within 7 days and we will repair, replace or refund it. Parts must be unused and in their original packaging. Ask us on WhatsApp before buying if you are unsure a part fits.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'book-repair',
		'group'    => $g_repair,
		'title'    => __( 'How do I book a repair?', 'thaven-core' ),
		'keywords' => 'repair book fix broken screen battery',
		'body'     => __( '<p>Use the <strong>Repair Services</strong> page: tell us the device, model and fault, choose drop-off or pickup and a date, and pay the small diagnosis deposit. We check the device and send you a quote before any work starts.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'repair-deposit',
		'group'    => $g_repair,
		'title'    => __( 'What is the diagnosis deposit?', 'thaven-core' ),
		'keywords' => 'deposit diagnosis fee quote',
		'body'     => __( '<p>A small amount paid when you book, so we can reserve a technician. It is deducted from your final repair bill. If you decide not to go ahead after seeing the quote, it covers the diagnosis.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'repair-status',
		'group'    => $g_repair,
		'title'    => __( 'How do I follow my repair?', 'thaven-core' ),
		'keywords' => 'repair status ready quote approve',
		'body'     => __( '<p>Open My account › Repairs. You will see Received, Diagnosing, Repairing and Ready for collection, the technician\'s notes, and an <strong>Approve quote</strong> button when we send a price. We email you when your device is ready.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'account',
		'group'    => $g_acct,
		'title'    => __( 'Do I need an account?', 'thaven-core' ),
		'keywords' => 'account register sign in guest password',
		'body'     => __( '<p>No, you can check out as a guest. With an account you can track orders and repairs, keep a wishlist, save addresses and find warranty documents in one place.</p>', 'thaven-core' ),
	),
	array(
		'id'       => 'wishlist-compare',
		'group'    => $g_acct,
		'title'    => __( 'How do the wishlist and compare work?', 'thaven-core' ),
		'keywords' => 'wishlist heart save compare',
		'body'     => __( '<p>Tap the heart on any product to save it to your wishlist. Tick <strong>Compare</strong> on up to four laptops, then press <strong>Compare now</strong> to see their specs side by side, with the differences highlighted.</p>', 'thaven-core' ),
	),
);
