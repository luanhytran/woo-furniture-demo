<?php
// Step 1 of the demo setup: store settings. Runs before any image is imported so
// WooCommerce registers its 4:3 thumbnail size on the next request.
require_once '/wordpress/wp-load.php';

$options = [
	'blogname'                     => 'Nhà Êm',
	'blogdescription'              => 'Nội thất cho căn hộ Việt',
	'timezone_string'              => 'Asia/Ho_Chi_Minh',
	'date_format'                  => 'd/m/Y',
	'woocommerce_currency'         => 'VND',
	'woocommerce_currency_pos'     => 'right',
	'woocommerce_price_thousand_sep' => '.',
	'woocommerce_price_decimal_sep'  => ',',
	'woocommerce_price_num_decimals' => 0,
	'woocommerce_default_country'  => 'VN',
	'woocommerce_store_address'    => '123 Đường Mẫu, Phường 4',
	'woocommerce_store_city'       => 'TP. Hồ Chí Minh',
	'woocommerce_allowed_countries' => 'specific',
	'woocommerce_specific_allowed_countries' => [ 'VN' ],
	'woocommerce_ship_to_countries' => '',
	'woocommerce_calc_taxes'       => 'no',
	'woocommerce_enable_reviews'   => 'no',
	'woocommerce_enable_ajax_add_to_cart' => 'yes',
	'woocommerce_coming_soon'      => 'no',
	'woocommerce_store_pages_only' => 'no',
	'woocommerce_task_list_hidden' => 'yes',
	'woocommerce_task_list_complete' => 'yes',
	'woocommerce_show_marketplace_suggestions' => 'no',
	'woocommerce_allow_tracking'   => 'no',
	'woocommerce_onboarding_profile' => [ 'skipped' => true ],
	'woocommerce_thumbnail_cropping' => 'custom',
	'woocommerce_thumbnail_cropping_custom_width'  => '4',
	'woocommerce_thumbnail_cropping_custom_height' => '3',
	'woocommerce_permalinks'       => [
		'product_base'           => '/san-pham',
		'category_base'          => 'danh-muc',
		'tag_base'               => 'the-san-pham',
		'attribute_base'         => '',
		'use_verbose_page_rules' => false,
	],
	'woocommerce_cod_settings'     => [
		'enabled'            => 'yes',
		'title'              => 'Thanh toán khi nhận hàng',
		'description'        => 'Trả tiền mặt hoặc chuyển khoản khi thợ giao và lắp xong.',
		'instructions'       => 'Nhân viên sẽ gọi để hẹn giờ giao hàng.',
		'enable_for_methods' => [],
		'enable_for_virtual' => 'yes',
	],
	'woocommerce_gateway_order'    => [ 'cod' => 0, 'bacs' => 1 ],
	'woocommerce_bacs_settings'    => [
		'enabled'         => 'yes',
		'title'           => 'Chuyển khoản ngân hàng',
		'description'     => 'Chuyển khoản theo thông tin tài khoản trong email xác nhận đơn.',
		'instructions'    => 'Ghi mã đơn hàng trong nội dung chuyển khoản.',
		'account_details' => '',
	],
	'woocommerce_bacs_accounts'    => [ [
		'account_name'   => 'NHA EM (TAI KHOAN MAU)',
		'account_number' => '0000 0000 0000',
		'bank_name'      => 'Ngân hàng mẫu',
		'sort_code'      => '',
		'iban'           => '',
		'bic'            => '',
	] ],
];
foreach ( $options as $key => $value ) {
	update_option( $key, $value );
}

// The header template part (setup-content.php) places the mini-cart and account
// icons itself. Turn off WooCommerce's automatic insertion, which only runs on some
// Playground builds, so the icons are always there exactly once.
update_option( 'woocommerce_hooked_blocks_version', 'no' );

// Pretty Vietnamese URLs; rules are rebuilt on the next request with the new bases.
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
delete_option( 'rewrite_rules' );

// Free delivery and installation everywhere in Vietnam (demo).
$zone = new WC_Shipping_Zone();
$zone->set_zone_name( 'Việt Nam' );
$zone->add_location( 'VN', 'country' );
$zone->save();
$instance = $zone->add_shipping_method( 'free_shipping' );
update_option( "woocommerce_free_shipping_{$instance}_settings", [
	'title'            => 'Giao & lắp miễn phí',
	'requires'         => '',
	'min_amount'       => '0',
	'ignore_discounts' => 'no',
] );

// Remove WordPress sample content.
wp_delete_post( 1, true );
wp_delete_post( 2, true );
wp_delete_post( 3, true );
