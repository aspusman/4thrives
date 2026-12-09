<?php
/**
 * Temporary catalog seed.
 * Visit /?thrives_seed=collection01 while logged in as a shop manager.
 * Running it again updates the same four products instead of duplicating them.
 */

/**
 * The seed URL is present.
 *
 * @return bool
 */
function thrives_seed_requested() {
	if ( ! isset( $_GET['thrives_seed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}

	return 'collection01' === sanitize_key( wp_unslash( $_GET['thrives_seed'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * Let the seed URL through the coming soon screen.
 *
 * @param bool $excluded Whether WooCommerce should skip the coming soon screen.
 * @return bool
 */
function thrives_seed_bypass_coming_soon( $excluded ) {
	if ( thrives_seed_requested() ) {
		return true;
	}

	return $excluded;
}
add_filter( 'woocommerce_coming_soon_exclude', 'thrives_seed_bypass_coming_soon' );

/**
 * Create or update Collection 01.
 */
function thrives_seed_run() {
	if ( ! thrives_seed_requested() ) {
		return;
	}

	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}

	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You need a shop manager account to add the collection.', 'hello-elementor-child' ), '', array( 'response' => 403 ) );
	}

	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Variable' ) ) {
		wp_die( esc_html__( 'WooCommerce needs to be active before the collection can be added.', 'hello-elementor-child' ) );
	}

	$color_tax = thrives_seed_attribute( 'color', __( 'Color', 'hello-elementor-child' ) );
	$size_tax  = thrives_seed_attribute( 'size', __( 'Size', 'hello-elementor-child' ) );
	if ( is_wp_error( $color_tax ) || is_wp_error( $size_tax ) ) {
		$error = is_wp_error( $color_tax ) ? $color_tax : $size_tax;
		wp_die( esc_html( $error->get_error_message() ) );
	}

	$sizes = array();
	foreach ( array( 's' => 'S', 'm' => 'M', 'l' => 'L', 'xl' => 'XL', '2xl' => '2XL' ) as $slug => $label ) {
		$term_id = thrives_seed_term( $size_tax, $label, $slug, '' );
		if ( is_wp_error( $term_id ) ) {
			wp_die( esc_html( $term_id->get_error_message() ) );
		}
		$sizes[] = array(
			'id'   => $term_id,
			'slug' => $slug,
		);
	}

	$delivery = 'Shipping starts when the store launches. Until then, nothing leaves the studio, and this preview does not place an order.';
	$concept  = 'Product photography and specifications are concept-only.';
	$catalog  = array(
		array(
			'sku'    => '4T-JERSEY',
			'name'   => '4T Competition Jersey',
			'titles' => array( '4T Competition Jersey', 'Competition Jersey' ),
			'price'  => '4990',
			'image'  => 'jersey.jpg',
			'order'  => 1,
			'kicker' => 'Collection 01 / Jerseys',
			'cats'   => array( 'new-drop' => 'New Drop', 'apparel' => 'Apparel', 'gaming' => 'Gaming' ),
			'short'  => 'A competition-inspired black and red jersey, reimagined from the team\'s on-stage look. A statement of allegiance, in and out of the game.',
			'colors' => array(
				array( 'slug' => 'black-red', 'name' => 'Black / Red', 'hex' => '#00B0AE' ),
				array( 'slug' => 'red', 'name' => 'Red', 'hex' => '#D30B2F' ),
				array( 'slug' => 'stone', 'name' => 'Stone', 'hex' => '#C7C4BF' ),
			),
			'sizes'  => true,
		),
		array(
			'sku'    => '4T-HOODIE',
			'name'   => '4T Essential Hoodie',
			'titles' => array( '4T Essential Hoodie', 'Essential Hoodie' ),
			'price'  => '7490',
			'image'  => 'hoodie.jpg',
			'order'  => 2,
			'kicker' => 'Collection 01 / Hoodies',
			'cats'   => array( 'new-drop' => 'New Drop', 'apparel' => 'Apparel' ),
			'short'  => 'A black and teal hoodie from the same collection, with the wordmark across the chest.',
			'colors' => array(
				array( 'slug' => 'black', 'name' => 'Black', 'hex' => '#111111' ),
				array( 'slug' => 'teal', 'name' => 'Teal', 'hex' => '#00B0AE' ),
				array( 'slug' => 'stone', 'name' => 'Stone', 'hex' => '#C7C4BF' ),
			),
			'sizes'  => true,
		),
		array(
			'sku'    => '4T-TEE',
			'name'   => '4T Wordmark Tee',
			'titles' => array( '4T Wordmark Tee', 'Wordmark Tee' ),
			'price'  => '3490',
			'image'  => 'tee.jpg',
			'order'  => 3,
			'kicker' => 'Collection 01 / Tees',
			'cats'   => array( 'new-drop' => 'New Drop', 'apparel' => 'Apparel' ),
			'short'  => 'A white wordmark tee with the teal stage graphic and a small red bar.',
			'colors' => array(
				array( 'slug' => 'warm-white', 'name' => 'Warm White', 'hex' => '#F3F1EE' ),
				array( 'slug' => 'black', 'name' => 'Black', 'hex' => '#111111' ),
				array( 'slug' => 'teal', 'name' => 'Teal', 'hex' => '#00B0AE' ),
			),
			'sizes'  => true,
		),
		array(
			'sku'    => '4T-BOTTLE',
			'name'   => '4T Bottle',
			'titles' => array( '4T Bottle' ),
			'price'  => '3490',
			'image'  => 'bottle.jpg',
			'order'  => 4,
			'kicker' => 'Collection 01 / Accessories',
			'cats'   => array( 'new-drop' => 'New Drop', 'accessories' => 'Accessories' ),
			'short'  => 'A black bottle with the teal mark, for the same collection.',
			'colors' => array(
				array( 'slug' => 'black', 'name' => 'Black', 'hex' => '#111111' ),
				array( 'slug' => 'teal', 'name' => 'Teal', 'hex' => '#00B0AE' ),
			),
			'sizes'  => false,
		),
	);

	$rows = array();
	foreach ( $catalog as $item ) {
		$colors = array();
		foreach ( $item['colors'] as $color ) {
			$term_id = thrives_seed_term( $color_tax, $color['name'], $color['slug'], $color['hex'] );
			if ( is_wp_error( $term_id ) ) {
				wp_die( esc_html( $term_id->get_error_message() ) );
			}
			$colors[] = array(
				'id'   => $term_id,
				'slug' => $color['slug'],
			);
		}

		$existing = thrives_seed_find( $item['sku'], $item['titles'] );
		if ( $existing ) {
			wp_set_object_terms( $existing, 'variable', 'product_type' );
			clean_post_cache( $existing );
			wc_delete_product_transients( $existing );
			$product = new WC_Product_Variable( $existing );
		} else {
			$product = new WC_Product_Variable();
		}

		$product->set_name( $item['name'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_short_description( $item['short'] );
		$product->set_description( $item['short'] . ' ' . $concept );
		$product->set_menu_order( (int) $item['order'] );
		$product->set_manage_stock( false );
		$product->set_stock_status( 'instock' );
		$product->set_sold_individually( false );
		try {
			$product->set_sku( $item['sku'] );
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			unset( $e );
		}

		$image_id = thrives_seed_image( $item['image'] );
		if ( $image_id ) {
			$product->set_image_id( $image_id );
		}

		$product_id = $product->save();
		update_post_meta( $product_id, '_thrives_badge', 'Concept / 01' );
		update_post_meta( $product_id, '_thrives_kicker', $item['kicker'] );
		update_post_meta( $product_id, '_thrives_design', $item['short'] . ' ' . $concept );
		update_post_meta( $product_id, '_thrives_delivery', $delivery );

		$cat_ids = array();
		foreach ( $item['cats'] as $slug => $label ) {
			$cat_id = thrives_seed_category( $label, $slug );
			if ( ! is_wp_error( $cat_id ) ) {
				$cat_ids[] = $cat_id;
			}
		}
		if ( $cat_ids ) {
			wp_set_object_terms( $product_id, $cat_ids, 'product_cat' );
		}

		$count = thrives_seed_variations( $product_id, $item['price'], $colors, $item['sizes'] ? $sizes : array() );
		$rows[] = array(
			'name'   => $item['name'],
			'action' => $existing ? __( 'Updated', 'hello-elementor-child' ) : __( 'Added', 'hello-elementor-child' ),
			'count'  => $count,
			'url'    => get_permalink( $product_id ),
			'image'  => (bool) $image_id,
		);
	}

	$shop = function_exists( 'thrives_cart_shop_url' ) ? thrives_cart_shop_url() : home_url( '/' );
	nocache_headers();
	status_header( 200 );
	header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Collection added</title>';
	echo '<style>body{margin:40px;font-family:Roboto,sans-serif;color:#111}a{color:#111}li{margin:8px 0}</style>';
	echo '</head><body><h1>Collection 01 is ready</h1><ul>';
	foreach ( $rows as $row ) {
		echo '<li>' . esc_html( $row['action'] ) . ' <a href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['name'] ) . '</a>';
		echo ' — ' . esc_html( sprintf( /* translators: %d: variation count */ _n( '%d variation', '%d variations', $row['count'], 'hello-elementor-child' ), $row['count'] ) );
		if ( ! $row['image'] ) {
			echo ' — ' . esc_html__( 'photo missing', 'hello-elementor-child' );
		}
		echo '</li>';
	}
	echo '</ul><p><a href="' . esc_url( $shop ) . '">' . esc_html__( 'Open the shop', 'hello-elementor-child' ) . '</a></p></body></html>';
	exit;
}
add_action( 'template_redirect', 'thrives_seed_run', 1 );

/**
 * Global attribute, registered on this request when WooCommerce has not yet.
 *
 * @param string $slug  Attribute slug without the pa_ prefix.
 * @param string $label Attribute label.
 * @return string|WP_Error Taxonomy name.
 */
function thrives_seed_attribute( $slug, $label ) {
	$id = wc_attribute_taxonomy_id_by_name( $slug );
	if ( ! $id ) {
		$id = wc_create_attribute(
			array(
				'name'         => $label,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			)
		);
		delete_transient( 'wc_attribute_taxonomies' );
	}

	if ( is_wp_error( $id ) ) {
		return $id;
	}

	$taxonomy = wc_attribute_taxonomy_name( $slug );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'hierarchical' => false,
				'label'        => $label,
				'public'       => false,
				'show_ui'      => false,
				'query_var'    => true,
				'rewrite'      => false,
			)
		);
	}

	return $taxonomy;
}

/**
 * Attribute or category term.
 *
 * @param string $taxonomy Taxonomy name.
 * @param string $name     Term name.
 * @param string $slug     Term slug.
 * @param string $hex      Swatch color, or empty.
 * @return int|WP_Error
 */
function thrives_seed_term( $taxonomy, $name, $slug, $hex ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term && ! is_wp_error( $term ) ) {
		$term_id = (int) $term->term_id;
	} else {
		$created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $created ) ) {
			return $created;
		}
		$term_id = (int) $created['term_id'];
	}

	if ( '' !== $hex ) {
		update_term_meta( $term_id, 'thrives_swatch', $hex );
	}

	return $term_id;
}

/**
 * Product category, created when the shop filter slug does not exist yet.
 *
 * @param string $name Category name.
 * @param string $slug Category slug.
 * @return int|WP_Error
 */
function thrives_seed_category( $name, $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term && ! is_wp_error( $term ) ) {
		return (int) $term->term_id;
	}

	$created = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
	if ( is_wp_error( $created ) ) {
		return $created;
	}

	return (int) $created['term_id'];
}

/**
 * Find a product by SKU, then by an older title.
 *
 * @param string   $sku    Stock keeping unit.
 * @param string[] $titles Titles that should be reused.
 * @return int
 */
function thrives_seed_find( $sku, $titles ) {
	$by_sku = wc_get_product_id_by_sku( $sku );
	if ( $by_sku ) {
		return (int) $by_sku;
	}

	global $wpdb;
	foreach ( $titles as $title ) {
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status NOT IN ('trash','auto-draft') AND post_title = %s LIMIT 1",
				$title
			)
		);
		if ( $found ) {
			return (int) $found;
		}
	}

	return 0;
}

/**
 * Upload a catalog photo once and reuse it on later visits.
 *
 * @param string $filename File inside assets/catalog.
 * @return int Attachment ID, or 0.
 */
function thrives_seed_image( $filename ) {
	$path = get_stylesheet_directory() . '/assets/catalog/' . $filename;
	if ( ! file_exists( $path ) ) {
		return 0;
	}

	$size     = (int) filesize( $path );
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_thrives_catalog', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $filename, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	if ( $existing ) {
		$attachment_id = (int) $existing[0];
		if ( (int) get_post_meta( $attachment_id, '_thrives_catalog_size', true ) === $size ) {
			return $attachment_id;
		}
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$upload = wp_upload_bits( $filename, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$filetype = wp_check_filetype( $filename );
	$attached = wp_insert_attachment(
		array(
			'post_mime_type' => $filetype['type'],
			'post_title'     => sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ),
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( ! $attached || is_wp_error( $attached ) ) {
		return 0;
	}

	$meta = wp_generate_attachment_metadata( $attached, $upload['file'] );
	wp_update_attachment_metadata( $attached, $meta );
	update_post_meta( $attached, '_thrives_catalog', $filename );
	update_post_meta( $attached, '_thrives_catalog_size', $size );

	return (int) $attached;
}

/**
 * Replace variations so a second visit does not stack duplicates.
 *
 * @param int   $product_id Parent product.
 * @param string $price     Regular price.
 * @param array $colors     Color terms.
 * @param array $sizes      Size terms. Empty for a color-only product.
 * @return int Variation count.
 */
function thrives_seed_variations( $product_id, $price, $colors, $sizes ) {
	$parent = wc_get_product( $product_id );
	if ( $parent ) {
		foreach ( $parent->get_children() as $child_id ) {
			wp_delete_post( (int) $child_id, true );
		}
	}

	$attributes = array();
	$color_attr = new WC_Product_Attribute();
	$color_attr->set_id( (int) wc_attribute_taxonomy_id_by_name( 'color' ) );
	$color_attr->set_name( 'pa_color' );
	$color_attr->set_options( array_map( 'intval', wp_list_pluck( $colors, 'id' ) ) );
	$color_attr->set_position( 0 );
	$color_attr->set_visible( true );
	$color_attr->set_variation( true );
	$attributes[] = $color_attr;

	if ( $sizes ) {
		$size_attr = new WC_Product_Attribute();
		$size_attr->set_id( (int) wc_attribute_taxonomy_id_by_name( 'size' ) );
		$size_attr->set_name( 'pa_size' );
		$size_attr->set_options( array_map( 'intval', wp_list_pluck( $sizes, 'id' ) ) );
		$size_attr->set_position( 1 );
		$size_attr->set_visible( true );
		$size_attr->set_variation( true );
		$attributes[] = $size_attr;
	}

	$product = new WC_Product_Variable( $product_id );
	$product->set_attributes( $attributes );
	$product->save();

	$size_rows = $sizes ? $sizes : array( array( 'slug' => '' ) );
	$count     = 0;
	foreach ( $colors as $color ) {
		foreach ( $size_rows as $size ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $product_id );
			$attrs = array( 'pa_color' => $color['slug'] );
			if ( '' !== $size['slug'] ) {
				$attrs['pa_size'] = $size['slug'];
			}
			$variation->set_attributes( $attrs );
			$variation->set_regular_price( $price );
			$variation->set_price( $price );
			$variation->set_status( 'publish' );
			$variation->set_manage_stock( false );
			$variation->set_stock_status( 'instock' );
			$variation->save();
			++$count;
		}
	}

	WC_Product_Variable::sync( $product_id );
	wc_delete_product_transients( $product_id );
	$store = WC_Data_Store::load( 'product' );
	if ( is_object( $store ) && is_callable( array( $store, 'update_lookup_table' ) ) ) {
		$store->update_lookup_table( $product_id );
	}

	return $count;
}
