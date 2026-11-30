<?php
/** Read-only WooCommerce data for the public kiosk catalogue. */
namespace Tredekoration\Japandi\Catalog;

defined( 'ABSPATH' ) || exit;

function catalog_categories() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'name' ) );
	$items = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$items[] = array( 'id' => (int) $term->term_id, 'name' => catalog_text( $term->name ), 'slug' => $term->slug );
		}
	}
	return $items;
}

function catalog_text( $value ) {
	return html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

function catalog_image( $attachment_id ) {
	static $images = array();
	$attachment_id = (int) $attachment_id;
	if ( isset( $images[ $attachment_id ] ) ) {
		return $images[ $attachment_id ];
	}

	// These APIs retain responsive sizes and the shop's existing CDN filters.
	$source = $attachment_id ? wp_get_attachment_image_src( $attachment_id, 'large' ) : false;
	$image  = array(
		'id'     => $source ? $attachment_id : 0,
		'mime'   => $source ? (string) get_post_mime_type( $attachment_id ) : '',
		'src'    => $source ? $source[0] : wc_placeholder_img_src( 'woocommerce_single' ),
		'width'  => $source ? $source[1] : 0,
		'height' => $source ? $source[2] : 0,
		'srcset' => $source ? (string) wp_get_attachment_image_srcset( $attachment_id, 'large' ) : '',
		'sizes'  => $source ? (string) wp_get_attachment_image_sizes( $attachment_id, 'large' ) : '',
		'alt'    => $source ? catalog_text( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) : '',
	);
	$images[ $attachment_id ] = $image;
	return $image;
}

function catalog_price( $product ) {
	// Keep WooCommerce's tax, discounts, currency, price ranges and screen-reader labels.
	// Pricing extensions may also return store links. The kiosk only needs their formatted price.
	return wp_kses(
		$product->get_price_html(),
		array(
			'span'  => array( 'class' => true, 'aria-hidden' => true ),
			'bdi'   => array(),
			'del'   => array( 'aria-hidden' => true ),
			'ins'   => array( 'aria-hidden' => true ),
			'small' => array( 'class' => true ),
			'sup'   => array(),
		)
	);
}

/** Get real storefront labels for both local product attributes and taxonomy-backed attributes. */
function catalog_attributes( $product ) {
	$result = array();
	foreach ( $product->get_attributes() as $key => $attribute ) {
		$label  = catalog_text( wc_attribute_label( $attribute->get_name(), $product ) );
		$values = array();
		if ( $attribute->is_taxonomy() ) {
			// get_the_terms reads the product's primed term cache. In particular it never
			// creates terms when an old product contains a stale attribute option.
			$terms = get_the_terms( $product->get_id(), $attribute->get_name() );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$values[ $term->slug ] = catalog_text( $term->name );
			}
		} else {
			foreach ( $attribute->get_options() as $value ) {
				$values[ $value ] = catalog_text( $value );
			}
		}
		$color_names = array( 'farve', 'farver', 'color', 'colour', 'colors', 'colours' );
		$result[ $key ] = array(
			'label'     => $label,
			'values'    => $values,
			'is_color'  => in_array( sanitize_title( $label ), $color_names, true ) || in_array( preg_replace( '/^pa_/', '', $key ), $color_names, true ),
			'variation' => $attribute->get_variation(),
			'visible'   => $attribute->get_visible(),
		);
	}
	return $result;
}

function catalog_fixed_colors( $attributes ) {
	$colors = array();
	foreach ( $attributes as $attribute ) {
		if ( $attribute['is_color'] && $attribute['visible'] && ! $attribute['variation'] ) {
			$colors = array_merge( $colors, array_values( $attribute['values'] ) );
		}
	}
	return array_values( array_unique( $colors ) );
}

function catalog_variation_options( $variation, $attributes, $image, &$colors ) {
	$selection = $variation->get_attributes();
	$pieces    = array();
	$row_colors = array( '' );
	foreach ( $attributes as $key => $attribute ) {
		if ( ! $attribute['variation'] ) {
			continue;
		}
		$raw   = $selection[ $key ] ?? '';
		// WooCommerce's empty variation attribute matches every value on that axis.
		$names = '' === $raw ? array_values( $attribute['values'] ) : array( $attribute['values'][ $raw ] ?? catalog_text( $raw ) );
		if ( $attribute['is_color'] && $names ) {
			$colors = array_merge( $colors, $names );
			$row_colors = $names;
		} elseif ( $names ) {
			$pieces[] = $attribute['label'] . ': ' . implode( ' / ', $names );
		}
	}

	$price = catalog_price( $variation );
	$rows  = array();
	foreach ( $row_colors as $color ) {
		$label = $pieces;
		if ( '' !== $color ) {
			array_unshift( $label, $color );
		}
		$rows[] = array(
			'label'      => $label ? implode( ' · ', $label ) : catalog_text( $variation->get_name() ),
			'color'      => $color,
			'price_html' => $price,
			'image'      => $image,
		);
	}
	return $rows;
}

function catalog_card( $product ) {
	$attributes = catalog_attributes( $product );
	$colors     = catalog_fixed_colors( $attributes );
	$children   = array();
	if ( $product->is_type( 'variable' ) ) {
		$children = $product->get_available_variations( 'objects' );
	} elseif ( $product->is_type( 'grouped' ) ) {
		// Grouped products often keep their published component products out of
		// archive listings. WooCommerce still displays them within the group.
		$ids = $product->get_children();
		if ( $ids ) {
			_prime_post_caches( $ids );
			$children = array_filter( array_map( 'wc_get_product', $ids ) );
		}
	}
	$hide_sold_out = 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' );
	$public = array();
	foreach ( $children as $child ) {
		$post = get_post( $child->get_id() );
		if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password || ( $hide_sold_out && ! $child->is_in_stock() ) ) {
			continue;
		}
		$public[] = $child;
	}

	$main_id = (int) $product->get_image_id();
	$gallery_ids = array_values( array_diff( $product->get_gallery_image_ids(), array( $main_id ) ) );
	$image_ids = array_merge( array( $main_id ), $gallery_ids, array_map( static function ( $child ) { return $child->get_image_id(); }, $public ) );
	_prime_post_caches( array_unique( array_filter( $image_ids ) ), false, true );

	$image = catalog_image( $main_id );
	$options = array();
	foreach ( $public as $child ) {
		$child_image = $child->get_image_id() ? catalog_image( $child->get_image_id() ) : $image;
		if ( ! $child_image['id'] && $image['id'] ) {
			$child_image = $image;
		}
		if ( $product->is_type( 'variable' ) ) {
			$options = array_merge( $options, catalog_variation_options( $child, $attributes, $child_image, $colors ) );
		} else {
			$child_colors = catalog_fixed_colors( catalog_attributes( $child ) );
			$colors = array_merge( $colors, $child_colors );
			$options[] = array(
				'label'      => catalog_text( $child->get_name() ),
				'color'      => implode( ' / ', $child_colors ),
				'price_html' => catalog_price( $child ),
				'image'      => $child_image,
			);
		}
	}

	if ( $product->is_type( 'grouped' ) && count( $public ) !== count( $children ) ) {
		// Do not leak password-protected/draft children's prices through the public
		// group's price range, even when the kiosk is opened by a logged-in editor.
		$product = clone $product;
		$product->set_children( array_map( static function ( $child ) { return $child->get_id(); }, $public ) );
	}
	return array(
		'id'         => $product->get_id(),
		'name'       => catalog_text( $product->get_name() ),
		'price_html' => catalog_price( $product ),
		'image'      => $image,
		'gallery'    => array_map( __NAMESPACE__ . '\\catalog_image', $gallery_ids ),
		'categories' => array_map( 'intval', $product->get_category_ids() ),
		'colors'     => array_values( array_unique( $colors ) ),
		'options'    => $options,
	);
}

function catalog_products( $category_id = 0, $page = 1 ) {
	$empty = array( 'products' => array(), 'pages' => 0, 'total' => 0 );
	if ( ! function_exists( 'wc_get_products' ) ) {
		return $empty;
	}
	$args = array(
		'status'       => 'publish',
		'has_password' => false,
		'visibility'   => 'catalog',
		'limit'        => 8,
		'page'         => max( 1, (int) $page ),
		'paginate'     => true,
		'orderby'      => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
	);
	if ( $category_id ) {
		$args['product_category_id'] = array( (int) $category_id );
	}
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$args['stock_status'] = array_values( array_diff( array_keys( wc_get_product_stock_status_options() ), array( 'outofstock' ) ) );
	}
	$result = wc_get_products( $args );
	$cards  = array();
	foreach ( $result->products as $product ) {
		if ( $product->is_visible() ) {
			$cards[] = catalog_card( $product );
		}
	}
	return array( 'products' => $cards, 'pages' => (int) $result->max_num_pages, 'total' => (int) $result->total );
}
