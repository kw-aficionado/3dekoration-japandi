<?php
/** Products and images for a fresh, disposable WooCommerce installation. */
if ( ! defined( 'TREDEKORATION_DISPOSABLE_TEST_SITE' ) || ! TREDEKORATION_DISPOSABLE_TEST_SITE || ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

function kiosk_fixture_image( $name ) {
	$source = ABSPATH . WPINC . '/images/w-logo-blue-white-bg.png';
	$upload = wp_upload_bits( $name . '.png', null, file_get_contents( $source ) );
	if ( $upload['error'] ) {
		throw new RuntimeException( $upload['error'] );
	}
	$id = wp_insert_attachment( array( 'post_title' => $name, 'post_mime_type' => 'image/png' ), $upload['file'] );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $name );
	return $id;
}

function kiosk_fixture_simple( $name, $category, $visibility = 'visible', $status = 'publish', $image_id = 0 ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_regular_price( '42' );
	$product->set_category_ids( array( $category ) );
	$product->set_catalog_visibility( $visibility );
	$product->set_status( $status );
	$product->set_image_id( $image_id );
	$product->save();
	return $product;
}

update_option( 'woocommerce_currency', 'DKK' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_price_decimal_sep', ',' );
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'permalink_structure', '/%postname%/' );
$baskets = wp_insert_term( 'Kurve', 'product_cat', array( 'slug' => 'test-kurve' ) )['term_id'];
$figures = wp_insert_term( 'Figurer', 'product_cat', array( 'slug' => 'test-figurer' ) )['term_id'];
$sand    = kiosk_fixture_image( 'katalog-sand' );
$sage    = kiosk_fixture_image( 'katalog-salvie' );
$extra   = kiosk_fixture_image( 'katalog-galleri' );

$simple = kiosk_fixture_simple( 'Katalog Enkel', $baskets );
$simple->set_image_id( $sand );
$simple->set_gallery_image_ids( array( $extra ) );
$simple->save();

$attribute = new WC_Product_Attribute();
$attribute->set_name( 'Farve' );
$attribute->set_options( array( 'Sand', 'Salvie' ) );
$attribute->set_variation( true );
$attribute->set_visible( true );
$variable = new WC_Product_Variable();
$variable->set_name( 'Katalog Variant' );
$variable->set_image_id( $sand );
$variable->set_category_ids( array( $baskets ) );
$variable->set_attributes( array( $attribute ) );
$variable->save();
foreach ( array( 'Sand' => '170', 'Salvie' => '190' ) as $color => $price ) {
	$item = new WC_Product_Variation();
	$item->set_parent_id( $variable->get_id() );
	$item->set_attributes( array( 'farve' => $color ) );
	$item->set_regular_price( $price );
	if ( 'Salvie' === $color ) {
		$item->set_sale_price( '159' );
		$item->set_image_id( $sage );
	}
	$item->save();
}
WC_Product_Variable::sync( $variable->get_id() );

$child = kiosk_fixture_simple( 'Katalog Model', $figures );
$group = new WC_Product_Grouped();
$group->set_name( 'Katalog Gruppe' );
$group->set_category_ids( array( $figures ) );
$group->set_children( array( $child->get_id() ) );
$group->save();
for ( $i = 1; $i <= 43; ++$i ) {
	kiosk_fixture_simple( sprintf( 'Figur %02d', $i ), $figures, 'visible', 'publish', $sand );
}
kiosk_fixture_simple( 'Skjult testvare', $baskets, 'hidden' );
kiosk_fixture_simple( 'Kun ved søgning', $baskets, 'search' );
kiosk_fixture_simple( 'Kladde testvare', $baskets, 'visible', 'draft' );
$protected = kiosk_fixture_simple( 'Beskyttet testvare', $baskets );
wp_update_post( array( 'ID' => $protected->get_id(), 'post_password' => 'fixture-only' ) );
wc_recount_all_terms();
flush_rewrite_rules( false );
