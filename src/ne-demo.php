<?php
/**
 * Plugin Name: Nhà Êm demo look
 * Description: Brand colours and font, top bar, floating Zalo / Messenger / call buttons and "Từ …₫" prices.
 */

const NE_PHONE     = '0909 555 555';
const NE_TEL       = 'tel:0909555555';
const NE_ZALO      = 'https://zalo.me/0909555555';
const NE_MESSENGER = 'https://m.me/';

// Keep the storefront clean for showing customers; the dashboard is still at /wp-admin.
add_filter( 'show_admin_bar', '__return_false' );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'ne-font', 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap', [], null );
	wp_register_style( 'ne-demo', false, [], '1' );
	wp_enqueue_style( 'ne-demo' );
	wp_add_inline_style( 'ne-demo', <<<'CSS'
body{--ne-deep:#163a40;--ne-acc:#e6a52a;--ne-sand:#f1e7d8;--wp--preset--color--base:#fbf8f3;--wp--preset--color--contrast:#1b2325;--wp--preset--color--accent-1:#e6a52a;--wp--preset--color--accent-4:#596366;--wp--preset--color--accent-5:#f1e7d8;--wp--preset--font-family--manrope:"Be Vietnam Pro",system-ui,sans-serif;background:#fbf8f3}
body,h1,h2,h3,h4,.wp-block-navigation{font-family:"Be Vietnam Pro",system-ui,sans-serif}
h1,h2,h3{letter-spacing:-.01em}
.ne-topbar{background:var(--ne-deep);color:#e4ece8;font-size:14px;padding:8px max(16px,4vw);display:flex;flex-wrap:wrap;gap:4px 24px;justify-content:space-between}
.ne-topbar a{color:inherit}
.ne-header{padding:14px max(16px,4vw)!important;border-bottom:1px solid #e5ddd1}
.ne-header .wp-block-site-title{font-weight:700;font-size:21px}
.ne-header .wp-block-site-title a{text-decoration:none}
.home main{margin-top:0!important;padding-top:0!important}
.home .entry-content>*:first-child,.home .wp-block-post-content>*:first-child{margin-top:0!important}
.ne-hero{background:var(--ne-deep);color:#f3f1ea;padding:clamp(32px,5vw,72px) max(16px,4vw)!important}
.ne-hero h1{font-size:clamp(34px,4.6vw,54px);line-height:1.08;color:#fff;font-weight:700}
.ne-hero .ne-lead{font-size:18px;color:#cbd8d3}
.ne-hero .wp-block-button__link{background:var(--ne-acc);color:#1d1505}
.ne-hero .is-style-outline .wp-block-button__link{background:transparent;color:#fff;border:1.5px solid #fff}
.ne-perks{list-style:none;padding:0!important;display:flex;flex-wrap:wrap;gap:8px 22px;color:#cbd8d3;font-size:15px}
.ne-perks li::before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--ne-acc);margin-right:8px;vertical-align:middle}
.ne-round img{border-radius:20px}
.ne-hero>*,.ne-section>*,.ne-band>*,.ne-footer>*{max-width:min(1240px,100%)!important}
.wp-block-post-content>.ne-section{max-width:min(1240px,calc(100% - 2*max(16px,4vw)))!important}
.ne-section{padding-block:clamp(40px,6vw,72px)}
.ne-band{background:var(--ne-sand);padding:clamp(40px,6vw,72px) max(16px,4vw)!important;margin-block:0!important}
.ne-band+.ne-footer,.ne-band+*{margin-top:0}
.ne-step-n{width:44px;height:44px;border-radius:50%;background:var(--ne-deep);color:#fff;display:grid;place-items:center;font-weight:700;margin-bottom:0}
.wp-element-button,.wp-block-button__link{border-radius:999px!important;font-weight:600}
.wp-block-button__link{background:var(--ne-deep);color:#fff}
.is-style-outline .wp-block-button__link{background:transparent;color:var(--ne-deep);border:1.5px solid currentColor}
.woocommerce ul.products li.product .button,.woocommerce .single_add_to_cart_button,.wc-block-components-button:not(.is-link),.woocommerce a.checkout-button{background:var(--ne-acc)!important;color:#1d1505!important;border-radius:999px!important;font-weight:600}
.woocommerce ul.products li.product a img,.woocommerce ul.products li.product-category img{border-radius:14px;background:var(--ne-sand)}
.woocommerce ul.products li.product .price{color:var(--ne-deep);font-weight:700}
.woocommerce ul.products li.product-category h2{font-size:17px}
.woocommerce ul.products li.product-category mark{background:none;color:#596366;font-weight:400}
.ne-from{font-weight:500;opacity:.7;font-size:.85em}
.wp-block-latest-posts li{box-sizing:border-box;background:#fff;border-radius:16px;padding:16px}
.ne-footer li,.ne-footer p{overflow-wrap:anywhere}
.wp-block-latest-posts__featured-image img{border-radius:12px}
.ne-footer{background:var(--ne-deep);color:#d3ddd9;padding:48px max(16px,4vw) 16px!important;margin-top:0!important}
.ne-footer h3{color:#fff;font-size:17px}
.ne-footer a{color:#fff;text-decoration:none}
.ne-footer a:hover{text-decoration:underline}
.ne-footer ul{list-style:none;padding:0!important}
.ne-note{font-size:13px;color:#a9bbb5;border-top:1px solid #2c5158;padding-top:16px}
.ne-fab{position:fixed;right:16px;bottom:16px;z-index:999;display:flex;flex-direction:column;gap:10px}
.ne-fab a{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;color:#fff;font:700 13px/1 "Be Vietnam Pro",sans-serif;text-decoration:none;box-shadow:0 4px 14px rgba(0,0,0,.22)}
.ne-fab a:focus-visible{outline:3px solid var(--ne-acc);outline-offset:2px}
.ne-fab .z{background:#0068ff}.ne-fab .m{background:#0a7cff}.ne-fab .c{background:#1f9d55}
CSS
	);
}, 99 );

add_action( 'wp_body_open', function () {
	printf(
		'<div class="ne-topbar"><span>Giao &amp; lắp miễn phí nội thành TP.HCM</span><span>Showroom 8:00–21:00 mỗi ngày · Hotline <a href="%s">%s</a></span></div>',
		esc_attr( NE_TEL ),
		esc_html( NE_PHONE )
	);
} );

add_action( 'wp_footer', function () {
	$messenger = '<svg width="24" height="24" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 2.5C6.5 2.5 2.3 6.5 2.3 11.6c0 2.8 1.3 5.2 3.4 6.9v3.3l3.1-1.7c1 .3 2.1.4 3.2.4 5.5 0 9.7-4 9.7-9S17.5 2.5 12 2.5zm1 12.2-2.5-2.6-4.8 2.6 5.3-5.6 2.5 2.6 4.8-2.6z"/></svg>';
	$phone     = '<svg width="22" height="22" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1z"/></svg>';
	printf(
		'<nav class="ne-fab" aria-label="Tư vấn nhanh"><a class="z" href="%s" target="_blank" rel="noopener" aria-label="Nhắn Zalo">Zalo</a><a class="m" href="%s" target="_blank" rel="noopener" aria-label="Nhắn Messenger">%s</a><a class="c" href="%s" aria-label="Gọi %s">%s</a></nav>',
		esc_url( NE_ZALO ),
		esc_url( NE_MESSENGER ),
		$messenger,
		esc_attr( NE_TEL ),
		esc_attr( NE_PHONE ),
		$phone
	);
} );

// Variable products show "Từ 12.900.000₫" instead of a price range.
add_filter( 'woocommerce_variable_price_html', function ( $html, $product ) {
	$min = $product->get_variation_price( 'min', true );
	$max = $product->get_variation_price( 'max', true );
	return $min === $max ? wc_price( $min ) : '<span class="ne-from">Từ </span>' . wc_price( $min );
}, 10, 2 );
