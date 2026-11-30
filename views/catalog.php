<?php
/**
 * Standalone, read-only catalogue. The router supplies $catalog.
 */
defined( 'ABSPATH' ) || exit;

$brand        = get_bloginfo( 'name' );
$logo_id      = (int) get_theme_mod( 'custom_logo' );
$icon_url     = get_site_icon_url( 180 );
$version      = wp_get_theme()->get( 'Version' );
$asset_base   = get_stylesheet_directory_uri() . '/assets/';
$heading      = $catalog['category_name'] ?: 'Produktkatalog';
$card_sizes   = '(min-width: 1280px) 390px, (min-width: 1080px) 31vw, (min-width: 600px) 46vw, 94vw';
$display_data = static function ( $price, $image, $name ) use ( $card_sizes ) {
	// catalog_price() supplies allowlisted WooCommerce markup for both server and client rendering.
	return array(
		'price'  => '' !== trim( $price ) ? $price : 'Pris ikke oplyst',
		'id'     => (int) ( $image['id'] ?? 0 ),
		'src'    => esc_url_raw( $image['src'] ?? '' ),
		'srcset' => $image['srcset'] ?? '',
		'sizes'  => $card_sizes,
		'alt'    => ! empty( $image['alt'] ) ? $image['alt'] : $name,
	);
};
$option_price = static function ( $html ) {
	// WooCommerce adds a spoken duplicate of each sale price or range alongside its visible amount.
	$visible = preg_replace( '~<span class="screen-reader-text">[^<]*</span>|<del\b[^>]*>.*?</del>~is', '', $html );
	return trim( html_entity_decode( wp_strip_all_tags( $visible ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
};
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-title" content="<?php echo esc_attr( $brand ); ?>">
	<meta name="theme-color" content="#f8f6f0">
	<meta name="format-detection" content="telephone=no">
	<title><?php echo esc_html( $heading . ' · ' . $brand ); ?></title>
	<?php if ( $icon_url ) : ?>
		<link rel="apple-touch-icon" href="<?php echo esc_url( $icon_url ); ?>">
	<?php endif; ?>
	<link rel="stylesheet" href="<?php echo esc_url( add_query_arg( 'ver', $version, $asset_base . 'catalog.css' ) ); ?>">
</head>
<body class="tredekoration-catalog">
	<a class="catalog-skip" href="#katalogindhold">Gå til produkterne</a>
	<header class="catalog-bar">
		<div class="catalog-bar-inner">
			<div class="catalog-brand">
				<?php if ( $logo_id ) : ?>
					<?php echo wp_get_attachment_image( $logo_id, 'medium', false, array( 'alt' => $brand, 'loading' => 'eager' ) ); ?>
				<?php else : ?>
					<?php echo esc_html( $brand ); ?>
				<?php endif; ?>
			</div>
			<nav class="catalog-nav" aria-label="Kategorier">
				<a data-catalog-link href="<?php echo esc_url( tredekoration_japandi_catalog_url() ); ?>"<?php if ( ! $catalog['category'] && ! $catalog['not_found'] ) : ?> aria-current="page"<?php endif; ?>>Alle</a>
				<?php foreach ( $catalog['categories'] as $term ) : ?>
					<a data-catalog-link href="<?php echo esc_url( tredekoration_japandi_catalog_url( $term['slug'] ) ); ?>"<?php if ( $catalog['category'] === $term['slug'] ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $term['name'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		</div>
	</header>

	<main id="katalogindhold" class="catalog-main" tabindex="-1">
		<div class="catalog-intro">
			<h1><?php echo esc_html( $heading ); ?></h1>
			<?php if ( $catalog['available'] && ! $catalog['not_found'] ) : ?>
				<p><?php echo esc_html( sprintf( '%s %s', number_format_i18n( $catalog['total'] ), 1 === (int) $catalog['total'] ? 'produkt' : 'produkter' ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( ! $catalog['available'] ) : ?>
			<p class="catalog-empty">Kataloget er midlertidigt utilgængeligt.</p>
		<?php elseif ( $catalog['not_found'] ) : ?>
			<p class="catalog-empty">Denne katalogside findes ikke. <a data-catalog-link href="<?php echo esc_url( tredekoration_japandi_catalog_url() ); ?>">Se alle produkter</a></p>
		<?php elseif ( ! $catalog['products'] ) : ?>
			<p class="catalog-empty">Der er ingen produkter at vise her.</p>
		<?php else : ?>
			<div class="catalog-products">
				<?php foreach ( $catalog['products'] as $product ) : ?>
					<?php
					$name       = $product['name'];
					$base       = $display_data( $product['price_html'], $product['image'], $name );
					$option_id  = 'variant-' . (int) $product['id'];
					$only_color = ! empty( $product['options'] );
					foreach ( $product['options'] as $option ) {
						if ( empty( $option['color'] ) || $option['color'] !== $option['label'] ) {
							$only_color = false;
							break;
						}
					}
					$choice_label = $only_color ? 'Vælg farve' : 'Vælg variant';
					$gallery      = array();
					foreach ( $product['gallery'] as $image ) {
						if ( ! empty( $image['src'] ) ) {
							$gallery[] = array(
								'id'     => (int) ( $image['id'] ?? 0 ),
								'src'    => esc_url_raw( $image['src'] ),
								'srcset' => $image['srcset'] ?? '',
								'alt'    => ! empty( $image['alt'] ) ? $image['alt'] : $name,
							);
						}
					}
					?>
					<article class="catalog-card" data-catalog-card data-product-id="<?php echo (int) $product['id']; ?>">
						<div class="catalog-frame">
							<img data-catalog-image data-attachment-id="<?php echo (int) $base['id']; ?>" <?php if ( $base['src'] ) : ?>src="<?php echo esc_url( $base['src'] ); ?>"<?php else : ?>hidden<?php endif; ?>
								<?php if ( $base['srcset'] ) : ?>srcset="<?php echo esc_attr( $base['srcset'] ); ?>" sizes="<?php echo esc_attr( $base['sizes'] ); ?>"<?php endif; ?>
								alt="<?php echo esc_attr( $base['alt'] ); ?>" decoding="async">
							<button type="button" class="catalog-zoom" data-catalog-zoom data-gallery="<?php echo esc_attr( wp_json_encode( $gallery ) ); ?>" aria-label="<?php echo esc_attr( 'Forstør billede af ' . $name ); ?>" aria-haspopup="dialog" hidden><span>Forstør</span></button>
							<span data-catalog-placeholder<?php if ( $base['src'] ) : ?> hidden<?php endif; ?>>Billede på vej</span>
						</div>
						<div class="catalog-product-info">
							<h2><?php echo esc_html( $name ); ?></h2>
							<p class="catalog-price" data-catalog-price aria-live="polite" aria-atomic="true"><?php echo $base['price']; // Sanitized WooCommerce price markup. ?></p>
							<?php if ( $product['colors'] ) : ?>
								<p class="catalog-colors"><strong><?php echo count( $product['colors'] ) > 1 ? 'Farver' : 'Farve'; ?></strong> <?php echo esc_html( implode( ', ', $product['colors'] ) ); ?></p>
							<?php endif; ?>
							<?php if ( $product['options'] ) : ?>
								<label class="screen-reader-text" for="<?php echo esc_attr( $option_id ); ?>"><?php echo esc_html( $choice_label . ' for ' . $name ); ?></label>
								<select class="catalog-options" data-catalog-options id="<?php echo esc_attr( $option_id ); ?>">
									<option value="" data-display="<?php echo esc_attr( wp_json_encode( $base ) ); ?>"><?php echo esc_html( $choice_label ); ?></option>
									<?php foreach ( $product['options'] as $index => $option ) : ?>
										<?php
										$view        = $display_data( $option['price_html'], $option['image'], $name );
										$option_text = $option['label'] . ' · ' . $option_price( $view['price'] );
										?>
										<option value="<?php echo (int) $index; ?>" data-display="<?php echo esc_attr( wp_json_encode( $view ) ); ?>"><?php echo esc_html( $option_text ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
			<?php if ( $catalog['pages'] > 1 ) : ?>
				<nav class="catalog-pagination" aria-label="Katalogsider">
					<?php if ( $catalog['page'] > 1 ) : ?>
						<a data-catalog-link rel="prev" href="<?php echo esc_url( tredekoration_japandi_catalog_url( $catalog['category'], $catalog['page'] - 1 ) ); ?>">Forrige side</a>
					<?php endif; ?>
					<span>Side <?php echo (int) $catalog['page']; ?> af <?php echo (int) $catalog['pages']; ?></span>
					<?php if ( $catalog['page'] < $catalog['pages'] ) : ?>
						<a data-catalog-link rel="next" href="<?php echo esc_url( tredekoration_japandi_catalog_url( $catalog['category'], $catalog['page'] + 1 ) ); ?>">Næste side</a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</main>
	<div class="catalog-lightbox" data-catalog-lightbox role="dialog" aria-modal="true" aria-labelledby="catalog-gallery-title" hidden>
		<div class="catalog-gallery-header">
			<h2 id="catalog-gallery-title"></h2>
			<button type="button" data-gallery-close>Luk</button>
		</div>
		<div class="catalog-gallery-frame"><img data-gallery-photo alt=""></div>
		<div class="catalog-gallery-controls" data-gallery-controls>
			<button type="button" data-gallery-prev>Forrige billede</button>
			<span data-gallery-count aria-live="polite"></span>
			<button type="button" data-gallery-next>Næste billede</button>
		</div>
	</div>
	<script src="<?php echo esc_url( add_query_arg( 'ver', $version, $asset_base . 'catalog.js' ) ); ?>"></script>
</body>
</html>
