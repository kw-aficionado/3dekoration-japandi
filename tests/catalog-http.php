<?php
/** Run against a local Playground server booted with catalog-blueprint.json. */
if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
define( 'KIOSK_TEST_BASE', 'http://127.0.0.1:' . (int) ( $argv[1] ?? 9413 ) );

function kiosk_expect( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function kiosk_page( $path ) {
	$html = file_get_contents( KIOSK_TEST_BASE . $path );
	kiosk_expect( is_string( $html ), "Cannot load $path." );
	$document = new DOMDocument();
	$document->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET );
	return new DOMXPath( $document );
}

function kiosk_products( $xpath ) {
	$products = array();
	foreach ( $xpath->query( '//article[@data-catalog-card]' ) as $card ) {
		$title = trim( $xpath->evaluate( 'string(.//h2)', $card ) );
		kiosk_expect( $title !== '' && ! isset( $products[ $title ] ), 'A card lacks a unique product title.' );
		$products[ $title ] = $card;
	}
	return $products;
}

// Playground starts listening before the fresh site's blueprint has finished.
$deadline = time() + 150;
$context = stream_context_create( array( 'http' => array( 'timeout' => 3 ) ) );
do {
	$product_page = @file_get_contents( KIOSK_TEST_BASE . '/product/katalog-enkel/', false, $context );
	if ( is_string( $product_page ) && strpos( $product_page, 'Katalog Enkel' ) !== false ) {
		break;
	}
	sleep( 1 );
} while ( time() < $deadline );
kiosk_expect( is_string( $product_page ) && strpos( $product_page, 'Katalog Enkel' ) !== false, 'WooCommerce fixtures did not start.' );

$first    = kiosk_page( '/katalog/' );
$second   = kiosk_page( '/katalog/?katalogside=2' );
$firsts   = array_keys( kiosk_products( $first ) );
$seconds  = array_keys( kiosk_products( $second ) );
kiosk_expect( count( $firsts ) === 8 && count( $seconds ) === 4 && ! array_intersect( $firsts, $seconds ), 'Pagination must show 12 unique public catalog products on two pages.' );
$expected = array( 'Katalog Enkel', 'Katalog Variant', 'Katalog Model', 'Katalog Gruppe' );
for ( $i = 1; $i <= 8; ++$i ) {
	$expected[] = sprintf( 'Figur %02d', $i );
}
kiosk_expect( ! array_diff( $expected, array_merge( $firsts, $seconds ) ), 'Catalog includes an unexpected or private product.' );

$basket = kiosk_page( '/katalog/?kategori=test-kurve' );
$cards  = kiosk_products( $basket );
kiosk_expect( count( $cards ) === 2 && isset( $cards['Katalog Enkel'], $cards['Katalog Variant'] ), 'Category filter must show exactly the two basket products.' );
$fallback = kiosk_page( '/?tredekoration_katalog=1&kategori=test-kurve' );
kiosk_expect( array_keys( kiosk_products( $fallback ) ) === array_keys( $cards ), 'Query-string route and pretty URL differ.' );
kiosk_expect( $basket->query( '//nav//a[contains(@href,"test-figurer")]' )->length > 0, 'Catalog lacks real category links.' );
kiosk_expect( $first->query( '//a[contains(@href,"katalogside=2")]' )->length > 0, 'Catalog lacks an ordinary pagination link.' );
$simple = $cards['Katalog Enkel'];
$image  = $basket->query( './/img[@data-catalog-image]', $simple )->item( 0 );
kiosk_expect( $image && strpos( $image->getAttribute( 'src' ), 'katalog-sand' ) !== false && $image->getAttribute( 'alt' ) !== '', 'Main product image and alt text should exist before JavaScript.' );
kiosk_expect( strpos( $basket->evaluate( 'string(.//*[@data-catalog-price])', $simple ), '42,00' ) !== false, 'The simple product must show the live WooCommerce price.' );
$variable = $cards['Katalog Variant'];
$options  = $basket->evaluate( 'string(.//select[@data-catalog-options])', $variable );
kiosk_expect( strpos( $options, 'Sand' ) !== false && strpos( $options, 'Salvie' ) !== false, 'The variation names must be available in the server HTML.' );
$sage = $basket->query( './/option[contains(.,"Salvie")]', $variable )->item( 0 );
$sage_view = json_decode( $sage->getAttribute( 'data-display' ), true );
kiosk_expect( strpos( $sage->textContent, '159,00' ) !== false && strpos( $sage_view['src'], 'katalog-salvie' ) !== false, 'Variation must pair its current price with its own image.' );
$sand = $basket->query( './/option[contains(.,"Sand")]', $variable )->item( 0 );
$sand_view = json_decode( $sand->getAttribute( 'data-display' ), true );
kiosk_expect( strpos( $sand->textContent, '170,00' ) !== false && strpos( $sand_view['src'], 'katalog-sand' ) !== false, 'A variation without a photo should inherit its parent photo.' );
foreach ( array( $first, $second, $basket, $fallback ) as $page ) {
	// Real fixture cards include both a gallery attachment and a selectable variation.
	$image_controls = 'self::a[@href] or self::button or self::summary or @role="button" or @role="link" or @aria-haspopup="dialog" or @onclick or @ontouchend or @usemap';
	$clickable_images = '//img[@data-catalog-image]/ancestor-or-self::*[' . $image_controls . ']';
	$overlay_controls = '//img[@data-catalog-image]/parent::*//*[' . $image_controls . ']';
	kiosk_expect(
		0 === $page->query( $clickable_images . ' | ' . $overlay_controls . ' | //*[@data-catalog-zoom or @data-catalog-lightbox]' )->length,
		'A catalog product image has a link, enlargement control, or detail viewer.'
	);
	kiosk_expect( 0 === $page->query( '//a[contains(@href,"add-to-cart") or contains(@href,"/cart") or contains(@href,"/checkout") or contains(@href,"/product/")] | //button[@name="add-to-cart"]' )->length, 'Kiosk exposes an ordinary product or purchasing link.' );
}
$figures = array_merge( kiosk_products( kiosk_page( '/katalog/?kategori=test-figurer' ) ), kiosk_products( kiosk_page( '/katalog/?kategori=test-figurer&katalogside=2' ) ) );
kiosk_expect( count( $figures ) === 10 && isset( $figures['Katalog Gruppe'] ) && strpos( $figures['Katalog Gruppe']->textContent, 'Katalog Model' ) !== false, 'Grouped product should list its model.' );
$ordinary = kiosk_page( '/product/katalog-enkel/' );
kiosk_expect( ! kiosk_products( $ordinary ) && $ordinary->query( '//form[.//*[@name="add-to-cart"] or contains(@action,"add-to-cart")] | //button[contains(@class,"add_to_cart")]' )->length > 0, 'Storefront product page lost its normal purchasing interface.' );
foreach ( array( '/katalog/?kategori=does-not-exist', '/katalog/?katalogside=abc', '/katalog/?katalogside=42' ) as $path ) {
	$headers = get_headers( KIOSK_TEST_BASE . $path );
	kiosk_expect( is_array( $headers ) && strpos( $headers[0], '404' ) !== false, 'Unknown category or page must return HTTP 404.' );
}
echo "Catalog HTTP integration checks passed.\n";
