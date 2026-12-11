<?php
// Step 2 of the demo setup: categories, variable products, pages, blog posts,
// menu, home page and footer. Reads images + products.json from /demo-assets.
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
wp_set_current_user( 1 );

const NE_ASSETS = '/demo-assets/';
$data = json_decode( file_get_contents( NE_ASSETS . 'products.json' ), true );
if ( ! $data ) {
	throw new Exception( 'products.json not found in ' . NE_ASSETS );
}
$fab = $data['fabrics'];

function ne_img( $file, $title ) {
	static $cache = [];
	if ( isset( $cache[ $file ] ) ) {
		return $cache[ $file ];
	}
	$up = wp_upload_bits( $file, null, file_get_contents( NE_ASSETS . $file ) );
	if ( ! empty( $up['error'] ) ) {
		throw new Exception( "Upload of $file failed: " . $up['error'] );
	}
	$id = wp_insert_attachment( [
		'post_mime_type' => 'image/png',
		'post_title'     => $title,
		'post_status'    => 'inherit',
	], $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $cache[ $file ] = $id;
}

function ne_page( $title, $slug, $content, $template = '' ) {
	$id = wp_insert_post( [
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
	] );
	if ( $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return $id;
}

// Block markup helpers.
function b_p( $html, $class = '' ) {
	return $class
		? "<!-- wp:paragraph {\"className\":\"$class\"} -->\n<p class=\"$class\">$html</p>\n<!-- /wp:paragraph -->\n"
		: "<!-- wp:paragraph -->\n<p>$html</p>\n<!-- /wp:paragraph -->\n";
}
function b_h( $text, $level = 2 ) {
	$attr = 2 === $level ? '' : " {\"level\":$level}";
	return "<!-- wp:heading$attr -->\n<h$level class=\"wp-block-heading\">$text</h$level>\n<!-- /wp:heading -->\n";
}
function b_list( $items, $class = '' ) {
	$li = implode( '', array_map( fn( $i ) => "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->\n", $items ) );
	$a  = $class ? " {\"className\":\"$class\"}" : '';
	$c  = $class ? " $class" : '';
	return "<!-- wp:list$a -->\n<ul class=\"wp-block-list$c\">$li</ul>\n<!-- /wp:list -->\n";
}
function b_btns( $buttons ) {
	$out = '';
	foreach ( $buttons as [ $label, $url, $outline ] ) {
		$out .= $outline
			? "<!-- wp:button {\"className\":\"is-style-outline\"} -->\n<div class=\"wp-block-button is-style-outline\"><a class=\"wp-block-button__link wp-element-button\" href=\"$url\">$label</a></div>\n<!-- /wp:button -->\n"
			: "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"$url\">$label</a></div>\n<!-- /wp:button -->\n";
	}
	return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">$out</div>\n<!-- /wp:buttons -->\n";
}
function b_img( $id, $alt, $class = 'ne-round' ) {
	$url = wp_get_attachment_image_url( $id, 'large' );
	return "<!-- wp:image {\"id\":$id,\"sizeSlug\":\"large\",\"className\":\"$class\"} -->\n<figure class=\"wp-block-image size-large $class\"><img src=\"$url\" alt=\"$alt\" class=\"wp-image-$id\"/></figure>\n<!-- /wp:image -->\n";
}
function b_cols( $cols, $align = 'wide', $center = true ) {
	$va  = $center ? '{"verticalAlignment":"center"}' : '';
	$out = '';
	foreach ( $cols as $c ) {
		$out .= $center
			? "<!-- wp:column $va -->\n<div class=\"wp-block-column is-vertically-aligned-center\">$c</div>\n<!-- /wp:column -->\n"
			: "<!-- wp:column -->\n<div class=\"wp-block-column\">$c</div>\n<!-- /wp:column -->\n";
	}
	$attrs = $center ? "{\"verticalAlignment\":\"center\",\"align\":\"$align\"}" : "{\"align\":\"$align\"}";
	$cls   = $center ? " are-vertically-aligned-center" : '';
	return "<!-- wp:columns $attrs -->\n<div class=\"wp-block-columns align$align$cls\">$out</div>\n<!-- /wp:columns -->\n";
}
function b_group( $inner, $class, $align = 'full' ) {
	return "<!-- wp:group {\"align\":\"$align\",\"className\":\"$class\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group align$align $class\">$inner</div>\n<!-- /wp:group -->\n";
}
function b_sc( $shortcode ) {
	return "<!-- wp:shortcode -->\n$shortcode\n<!-- /wp:shortcode -->\n";
}

// ---- Categories ----
$cat = [];
foreach ( $data['categories'] as $i => $c ) {
	$t   = term_exists( $c['slug'], 'product_cat' ) ?: wp_insert_term( $c['name'], 'product_cat', [ 'slug' => $c['slug'] ] );
	$tid = (int) ( is_array( $t ) ? $t['term_id'] : $t );
	update_term_meta( $tid, 'thumbnail_id', ne_img( $c['image'], $c['name'] ) );
	update_term_meta( $tid, 'order', $i );
	$cat[ $c['slug'] ] = $tid;
}

// ---- Variable products: size × colour, each colour with its own photo ----
foreach ( $data['products'] as $p ) {
	$imgs = [];
	foreach ( $p['colours'] as $f ) {
		$imgs[ $f ] = ne_img( $p['images'][ $f ], $p['name'] . ' – ' . $fab[ $f ][0] );
	}
	$sizes = array_column( $p['sizes'], 0 );
	$specs = '<ul><li>Kích thước: ' . implode( ', ', $sizes ) . '</li><li>Màu: '
		. implode( ', ', array_map( fn( $f ) => $fab[ $f ][0], $p['colours'] ) )
		. '</li><li>Bảo hành khung 5 năm</li><li>Giao &amp; lắp miễn phí nội thành TP.HCM</li></ul>';

	$prod = new WC_Product_Variable();
	$prod->set_name( $p['name'] );
	$prod->set_slug( $p['slug'] );
	$prod->set_status( 'publish' );
	$prod->set_short_description( $p['description'] );
	$prod->set_description( '<p>' . $p['description'] . '</p>' . $specs );
	$prod->set_category_ids( [ $cat[ $p['category'] ] ] );
	$prod->set_featured( $p['featured'] );
	$prod->set_image_id( reset( $imgs ) );
	$prod->set_gallery_image_ids( array_slice( array_values( $imgs ), 1 ) );

	$size = new WC_Product_Attribute();
	$size->set_name( 'Kích thước' );
	$size->set_options( $sizes );
	$size->set_position( 0 );
	$size->set_visible( true );
	$size->set_variation( true );
	$colour = new WC_Product_Attribute();
	$colour->set_name( 'Màu' );
	$colour->set_options( array_map( fn( $f ) => $fab[ $f ][0], $p['colours'] ) );
	$colour->set_position( 1 );
	$colour->set_visible( true );
	$colour->set_variation( true );
	$prod->set_attributes( [ $size, $colour ] );
	$prod->set_default_attributes( [ 'kich-thuoc' => $sizes[0], 'mau' => $fab[ $p['colours'][0] ][0] ] );
	$pid = $prod->save();

	foreach ( $p['sizes'] as [ $label, $price ] ) {
		foreach ( $p['colours'] as $f ) {
			$v = new WC_Product_Variation();
			$v->set_parent_id( $pid );
			$v->set_attributes( [ 'kich-thuoc' => $label, 'mau' => $fab[ $f ][0] ] );
			$v->set_regular_price( (string) $price );
			$v->set_image_id( $imgs[ $f ] );
			$v->set_stock_status( 'instock' );
			$v->save();
		}
	}
	WC_Product_Variable::sync( $pid );
}

// ---- WooCommerce pages: Vietnamese titles and slugs ----
foreach ( [
	'shop'      => [ 'Sản phẩm', 'cua-hang' ],
	'cart'      => [ 'Giỏ hàng', 'gio-hang' ],
	'checkout'  => [ 'Thanh toán', 'thanh-toan' ],
	'myaccount' => [ 'Tài khoản', 'tai-khoan' ],
] as $key => [ $title, $slug ] ) {
	$id = wc_get_page_id( $key );
	if ( $id > 0 ) {
		wp_update_post( [ 'ID' => $id, 'post_title' => $title, 'post_name' => $slug ] );
	}
}

$phone   = '0909 555 555';
$zalo    = 'https://zalo.me/0909555555';
$hero    = ne_img( $data['hero'], 'Phòng khách với sofa băng màu xám rêu' );
$front   = ne_img( $data['showroom'], 'Mặt tiền showroom Nhà Êm' );
$address = '123 Đường Mẫu, Phường 4, Quận 3, TP.HCM';

// ---- Content pages ----
$showroom_id = ne_page( 'Showroom', 'showroom',
	b_cols( [
		b_img( $front, 'Mặt tiền showroom Nhà Êm' ),
		b_h( 'Ghé showroom, ngồi thử từng mẫu' )
		. b_list( [ "<strong>Địa chỉ:</strong> $address", '<strong>Giờ mở cửa:</strong> 8:00–21:00, thứ Hai đến Chủ nhật', "<strong>Hotline / Zalo:</strong> $phone" ] )
		. b_p( 'Mang danh sách sản phẩm bạn thích đến showroom để sờ vải, ngồi thử và xem màu thật trước khi đặt.' )
		. b_btns( [ [ 'Nhắn Zalo', $zalo, false ] ] ),
	] )
);
ne_page( 'Giới thiệu', 'gioi-thieu',
	b_p( 'Nhà Êm làm nội thất cho căn hộ Việt: sofa, giường, tủ và kệ vừa với phòng khách 20m² và phòng ngủ 12m².' )
	. b_p( 'Mỗi mẫu có nhiều kích thước và màu vải. Bạn chọn online, ghé showroom ngồi thử, rồi chúng tôi giao và lắp tận nhà.' )
	. b_list( [ 'Giao &amp; lắp miễn phí nội thành TP.HCM', 'Đổi màu vải theo ý', 'Bảo hành khung 5 năm' ] )
);
$policies = [];
foreach ( [
	[ 'Chính sách bảo hành', 'bao-hanh', 'Khung gỗ được bảo hành 5 năm, nệm mút 2 năm, vải bọc 1 năm kể từ ngày giao. Liên hệ hotline để được kiểm tra tận nhà.' ],
	[ 'Đổi trả', 'doi-tra', 'Đổi sang mẫu khác trong 7 ngày nếu sản phẩm còn nguyên vẹn. Sản phẩm may đo theo kích thước riêng không áp dụng đổi trả.' ],
	[ 'Giao hàng & lắp đặt', 'giao-hang', 'Miễn phí giao và lắp trong nội thành TP.HCM. Tỉnh thành khác: phí giao được báo qua điện thoại trước khi xác nhận đơn.' ],
] as [ $t, $s, $body ] ) {
	$policies[] = [ $t, get_permalink( ne_page( $t, $s, b_p( $body ) ) ) ];
}
$contact_id = ne_page( 'Liên hệ', 'lien-he',
	b_list( [ "Hotline / Zalo: $phone", 'Email: xinchao@nhaem.demo', "Showroom: $address", 'Giờ mở cửa: 8:00–21:00 mỗi ngày' ] )
	. b_btns( [ [ 'Nhắn Zalo', $zalo, false ] ] )
);

// ---- Blog: buying guides ----
$blog_id = ne_page( 'Cẩm nang', 'cam-nang', '' );
foreach ( [
	[ 'Chọn sofa cho phòng khách 20m²', 'cat-sofa.png', 'Đo lối đi trước khi chọn: chừa ít nhất 60cm giữa sofa và bàn trà để đi lại thoải mái. Phòng 20m² hợp sofa băng 1m8–2m1; sofa góc chỉ nên dùng khi phòng dài trên 4m.' ],
	[ 'Vải nào hợp nhà có mèo?', 'cat-armchair.png', 'Vải dệt chặt sợi và da công nghệ ít bị cào xước, ít bám lông hơn vải bố dệt thô. Chọn màu trung tính như be cát hoặc xám rêu để lông thú cưng khó thấy.' ],
	[ 'Giường 1m4, 1m6 hay 1m8?', 'cat-giuong.png', '1m4 hợp phòng nhỏ hoặc một người, 1m6 là cỡ phổ biến nhất cho hai người, 1m8 dành cho phòng ngủ chính từ 14m² trở lên.' ],
] as [ $title, $img, $body ] ) {
	$post = wp_insert_post( [ 'post_status' => 'publish', 'post_title' => $title, 'post_content' => b_p( $body ), 'post_excerpt' => $body ] );
	set_post_thumbnail( $post, ne_img( $img, $title ) );
}

// ---- Home page ----
$shop     = get_permalink( wc_get_page_id( 'shop' ) );
$showroom = get_permalink( $showroom_id );
$home     =
	b_group(
		b_cols( [
			b_h( 'Nội thất êm, vừa với căn hộ của bạn', 1 )
			. b_p( 'Sofa, giường, tủ và kệ cho căn hộ Việt. Chọn mẫu online, ghé showroom ngồi thử, rồi chúng tôi giao và lắp tận nhà.', 'ne-lead' )
			. b_btns( [ [ 'Xem sản phẩm', $shop, false ], [ 'Ghé showroom', $showroom, true ] ] )
			. b_list( [ 'Giao &amp; lắp miễn phí nội thành', 'Đổi màu vải theo ý', 'Bảo hành khung 5 năm' ], 'ne-perks' ),
			b_img( $hero, 'Phòng khách với sofa băng màu xám rêu, gối cam và đèn cây' ),
		] ),
		'ne-hero'
	)
	. b_group( b_h( 'Chọn theo món đồ' ) . b_sc( '[product_categories number="8" columns="4" parent="0" hide_empty="1" orderby="menu_order"]' ), 'ne-section', 'wide' )
	. b_group( b_h( 'Mẫu nổi bật' ) . b_sc( '[featured_products limit="8" columns="4"]' ) . b_btns( [ [ 'Xem tất cả sản phẩm', $shop, true ] ] ), 'ne-section', 'wide' )
	. b_group(
		b_h( 'Mua nội thất ở Nhà Êm' )
		. b_cols( [
			b_p( '1', 'ne-step-n' ) . b_h( 'Chọn mẫu online', 3 ) . b_p( 'Lọc theo món đồ, chọn kích thước và màu vải, xem giá ngay.' ),
			b_p( '2', 'ne-step-n' ) . b_h( 'Ngồi thử ở showroom', 3 ) . b_p( 'Mang danh sách đến showroom, sờ vải và ngồi thử trước khi quyết.' ),
			b_p( '3', 'ne-step-n' ) . b_h( 'Giao và lắp tận nhà', 3 ) . b_p( 'Miễn phí trong nội thành TP.HCM. Lắp đặt xong mới thanh toán.' ),
		], 'wide', false ),
		'ne-band'
	)
	. b_group(
		b_cols( [
			b_img( $front, 'Mặt tiền showroom Nhà Êm' ),
			b_h( 'Ghé showroom, ngồi thử từng mẫu' )
			. b_list( [ "<strong>Địa chỉ:</strong> $address", '<strong>Giờ mở cửa:</strong> 8:00–21:00 mỗi ngày', "<strong>Hotline / Zalo:</strong> $phone" ] )
			. b_btns( [ [ 'Nhắn Zalo', $zalo, false ], [ 'Thông tin showroom', $showroom, true ] ] ),
		] ),
		'ne-section', 'wide'
	)
	. b_group(
		b_h( 'Cẩm nang chọn nội thất' )
		. "<!-- wp:latest-posts {\"postsToShow\":3,\"displayPostContent\":true,\"excerptLength\":24,\"displayFeaturedImage\":true,\"featuredImageSizeSlug\":\"medium_large\",\"postLayout\":\"grid\",\"columns\":3} /-->\n",
		'ne-band'
	);
$home_id = ne_page( 'Trang chủ', 'trang-chu', $home, 'page-no-title' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_option( 'page_for_posts', $blog_id );

// ---- Header menu (the theme's navigation block uses the newest menu) ----
$sub = '';
foreach ( $data['categories'] as $c ) {
	$sub .= '<!-- wp:navigation-link {"label":"' . $c['name'] . '","url":"' . get_term_link( $cat[ $c['slug'] ] ) . '","kind":"custom"} /-->';
}
$link = fn( $label, $url ) => '<!-- wp:navigation-link {"label":"' . $label . '","url":"' . $url . '","kind":"custom"} /-->';
wp_insert_post( [
	'post_type'    => 'wp_navigation',
	'post_status'  => 'publish',
	'post_title'   => 'Menu chính',
	'post_content' => '<!-- wp:navigation-submenu {"label":"Sản phẩm","url":"' . $shop . '","kind":"custom"} -->' . $sub . '<!-- /wp:navigation-submenu -->'
		. $link( 'Sofa', get_term_link( $cat['sofa'] ) )
		. $link( 'Giường', get_term_link( $cat['giuong'] ) )
		. $link( 'Showroom', $showroom )
		. $link( 'Cẩm nang', get_permalink( $blog_id ) )
		. $link( 'Liên hệ', get_permalink( $contact_id ) ),
] );

// ---- Header template part: logo, menu, account and cart icons ----
$header = '<!-- wp:group {"align":"full","className":"ne-header","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull ne-header"><!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignwide"><!-- wp:site-title {"level":0} /-->
<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"right"}} -->
<div class="wp-block-group"><!-- wp:navigation {"overlayBackgroundColor":"base","overlayTextColor":"contrast","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} /-->
<!-- wp:woocommerce/customer-account {"displayStyle":"icon_only","iconStyle":"line","iconClass":"wc-block-customer-account__account-icon"} /-->
<!-- wp:woocommerce/mini-cart /--></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->';
$hp = wp_insert_post( [
	'post_type'    => 'wp_template_part',
	'post_status'  => 'publish',
	'post_name'    => 'header',
	'post_title'   => 'Header',
	'post_content' => $header,
] );
wp_set_object_terms( $hp, get_stylesheet(), 'wp_theme' );
wp_set_object_terms( $hp, 'header', 'wp_template_part_area' );

// ---- Footer template part ----
$footer_links = fn( $pairs ) => b_list( array_map( fn( $x ) => "<a href=\"{$x[1]}\">{$x[0]}</a>", $pairs ) );
$footer = b_group(
	b_cols( [
		b_h( 'Nhà Êm', 3 ) . b_p( 'Nội thất cho căn hộ Việt: sofa, giường, tủ, kệ và đèn.' ),
		b_h( 'Sản phẩm', 3 ) . $footer_links( array_map( fn( $c ) => [ $c['name'], get_term_link( $cat[ $c['slug'] ] ) ], array_slice( $data['categories'], 0, 6 ) ) ),
		b_h( 'Hỗ trợ', 3 ) . $footer_links( $policies ),
		b_h( 'Liên hệ', 3 ) . b_list( [ $address, "Hotline / Zalo: $phone", 'xinchao@nhaem.demo' ] ),
	], 'wide', false )
	. b_p( 'Website demo: tên cửa hàng, sản phẩm, giá, địa chỉ và số điện thoại đều là dữ liệu mẫu.', 'ne-note' ),
	'ne-footer'
);
$tp = wp_insert_post( [
	'post_type'    => 'wp_template_part',
	'post_status'  => 'publish',
	'post_name'    => 'footer',
	'post_title'   => 'Footer',
	'post_content' => $footer,
] );
wp_set_object_terms( $tp, get_stylesheet(), 'wp_theme' );
wp_set_object_terms( $tp, 'footer', 'wp_template_part_area' );

wc_delete_product_transients();
delete_option( 'rewrite_rules' );
echo "Nhà Êm demo ready: " . count( $data['products'] ) . " products.\n";
