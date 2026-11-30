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

function kiosk_expect_listing( $xpath, $expected ) {
	$cards = kiosk_products( $xpath );
	$count = count( $expected );
	$label = $count . ( 1 === $count ? ' produkt' : ' produkter' );
	kiosk_expect( count( $cards ) === $count && ! array_diff( $expected, array_keys( $cards ) ), 'One response must contain exactly the expected public products.' );
	kiosk_expect( $xpath->query( '//main//p[normalize-space(.)="' . $label . '"]' )->length === 1, 'The displayed product count must match the complete list.' );
	kiosk_expect( 0 === $xpath->query( '//nav[@aria-label="Katalogsider"] | //a[contains(@href,"katalogside=") or @rel="next" or @rel="prev"]' )->length, 'The complete list must not have pagination controls.' );
	return $cards;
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

$basket_names = array( 'Katalog Enkel', 'Katalog Variant' );
$figure_names = array( 'Katalog Model', 'Katalog Gruppe' );
for ( $i = 1; $i <= 43; ++$i ) {
	$figure_names[] = sprintf( 'Figur %02d', $i );
}
$catalog      = kiosk_page( '/katalog/' );
$basket       = kiosk_page( '/katalog/?kategori=test-kurve' );
$figure_page  = kiosk_page( '/katalog/?kategori=test-figurer' );
$all_products = kiosk_expect_listing( $catalog, array_merge( $basket_names, $figure_names ) );
$cards        = kiosk_expect_listing( $basket, $basket_names );
$figures      = kiosk_expect_listing( $figure_page, $figure_names );

// Photos beyond the initial viewport must work with JavaScript disabled as well.
foreach ( $figures as $title => $card ) {
	if ( 0 === strpos( $title, 'Figur ' ) ) {
		$visible_photo = './/img[@data-catalog-image and @src and not(@hidden)] | .//noscript//img[@src and not(@hidden)]';
		$image         = $figure_page->query( $visible_photo, $card )->item( 0 );
		kiosk_expect( $image && strpos( $image->getAttribute( 'src' ), 'katalog-sand' ) !== false && $image->getAttribute( 'alt' ) !== '', "Missing server-rendered photo for $title." );
	}
}

$alternate_urls = array(
	'/katalog/?katalogside=2' => $all_products,
	'/katalog/?kategori=test-kurve&katalogside=2' => $cards,
	'/katalog/?kategori=test-figurer&katalogside=2' => $figures,
	'/?tredekoration_katalog=1&kategori=test-kurve' => $cards,
	'/?tredekoration_katalog=1&kategori=test-figurer&katalogside=42' => $figures,
);
foreach ( $alternate_urls as $url => $canonical ) {
	$titles = array_keys( $canonical );
	$listed = kiosk_expect_listing( kiosk_page( $url ), $titles );
	kiosk_expect( array_keys( $listed ) === $titles, "Product order changed on $url." );
}
kiosk_expect( $basket->query( '//nav//a[contains(@href,"test-figurer")]' )->length > 0, 'Catalog lacks real category links.' );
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
foreach ( array( $catalog, $figure_page, $basket ) as $page ) {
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
kiosk_expect( strpos( $figures['Katalog Gruppe']->textContent, 'Katalog Model' ) !== false, 'Grouped product should list its model.' );
$ordinary = kiosk_page( '/product/katalog-enkel/' );
kiosk_expect( ! kiosk_products( $ordinary ) && $ordinary->query( '//form[.//*[@name="add-to-cart"] or contains(@action,"add-to-cart")] | //button[contains(@class,"add_to_cart")]' )->length > 0, 'Storefront product page lost its normal purchasing interface.' );
foreach ( array( '/katalog/?kategori=does-not-exist', '/katalog/?kategori=does-not-exist&katalogside=2' ) as $path ) {
	$headers = get_headers( KIOSK_TEST_BASE . $path );
	kiosk_expect( is_array( $headers ) && strpos( $headers[0], '404' ) !== false, 'Unknown category must return HTTP 404.' );
}
echo "Catalog HTTP integration checks passed.\n";
