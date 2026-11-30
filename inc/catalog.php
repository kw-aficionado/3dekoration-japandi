<?php
/**
 * Standalone customer catalogue. The route also works immediately after a theme update.
 */

defined( 'ABSPATH' ) || exit;

function tredekoration_japandi_catalog_url( $category = '' ) {
	global $wp_rewrite;

	$args = array();
	if ( $wp_rewrite->using_permalinks() ) {
		$url = home_url( '/' . user_trailingslashit( $wp_rewrite->root . 'katalog' ) );
	} else {
		$url = home_url( '/' );
		$args['tredekoration_katalog'] = '1';
	}
	if ( '' !== $category ) {
		$args['kategori'] = $category;
	}
	return add_query_arg( $args, $url );
}

function tredekoration_japandi_route_catalog() {
	global $wp;

	$pretty_paths = array( 'katalog', 'index.php/katalog' );
	$is_fallback  = '' === $wp->request && '1' === ( $_GET['tredekoration_katalog'] ?? '' );
	if ( ! $is_fallback && ! in_array( $wp->request, $pretty_paths, true ) ) {
		return;
	}
	// This virtual URL has no page record. Skip canonical guessing, while letting
	// storefront access controls and other template_redirect callbacks run first.
	remove_action( 'template_redirect', 'redirect_canonical' );
	add_action( 'template_redirect', 'tredekoration_japandi_render_catalog', 100 );
}
add_action( 'template_redirect', 'tredekoration_japandi_route_catalog', 0 );

function tredekoration_japandi_render_catalog() {
	require_once __DIR__ . '/catalog-data.php';

	$raw_category = wp_unslash( $_GET['kategori'] ?? '' );
	$category     = is_string( $raw_category ) ? sanitize_title( $raw_category ) : '';
	$available    = function_exists( 'wc_get_product' )
		&& ( 'yes' !== get_option( 'woocommerce_coming_soon' ) || current_user_can( 'manage_woocommerce' ) );
	$categories   = $available ? \Tredekoration\Japandi\Catalog\catalog_categories() : array();
	$by_slug      = array_column( $categories, null, 'slug' );
	$selected     = $by_slug[ $category ] ?? null;
	$not_found    = '' !== $raw_category && ! $selected;
	$products     = $available && ! $not_found ? \Tredekoration\Japandi\Catalog\catalog_products( $selected['id'] ?? 0 ) : array();
	$catalog      = array(
		'available'     => $available,
		'not_found'     => $not_found,
		'category'      => $category,
		'category_name' => $selected['name'] ?? '',
		'categories'    => $categories,
		'products'      => $products,
		'total'         => count( $products ),
	);

	$status = 200;
	if ( ! $available ) {
		$status = 503;
	} elseif ( $catalog['not_found'] ) {
		$status = 404;
	}
	status_header( $status );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	header( 'X-Robots-Tag: noindex, nofollow' );
	if ( 'HEAD' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		require dirname( __DIR__ ) . '/views/catalog.php';
	}
	exit;
}
