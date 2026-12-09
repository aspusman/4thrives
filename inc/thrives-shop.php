<?php
/**
 * Shop and collection archives.
 * Banner, category pills, the shared product cards, and an FAQ.
 */

/**
 * Shop, category, and tag archives. Single products stay on their own template.
 *
 * @return bool
 */
function thrives_shop_is_archive() {
	if ( is_admin() ) {
		return false;
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		return false;
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}

	return false;
}

/**
 * Coming soon replaces the catalog for visitors.
 *
 * @param bool $excluded Whether WooCommerce should skip the coming soon screen.
 * @return bool
 */
function thrives_shop_bypass_coming_soon( $excluded ) {
	if ( thrives_shop_is_archive() ) {
		return true;
	}

	return $excluded;
}
add_filter( 'woocommerce_coming_soon_exclude', 'thrives_shop_bypass_coming_soon' );

/**
 * The archive draws its own title.
 *
 * @param bool $show Whether Hello Elementor prints the page title.
 * @return bool
 */
function thrives_shop_hide_page_title( $show ) {
	if ( thrives_shop_is_archive() ) {
		return false;
	}

	return $show;
}
add_filter( 'hello_elementor_page_title', 'thrives_shop_hide_page_title' );

/**
 * Use this archive even when a builder template would replace it.
 *
 * @param string $template Template path.
 * @return string
 */
function thrives_shop_template( $template ) {
	if ( ! thrives_shop_is_archive() ) {
		return $template;
	}

	$custom = get_stylesheet_directory() . '/woocommerce/archive-product.php';
	if ( file_exists( $custom ) ) {
		return $custom;
	}

	return $template;
}
add_filter( 'template_include', 'thrives_shop_template', 99 );

/**
 * Banner photograph: category image, then the shop page image.
 *
 * @return string
 */
function thrives_shop_banner_url() {
	$image_id = 0;

	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
		if ( $term && isset( $term->term_id ) ) {
			$image_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		}
	}

	if ( ! $image_id && function_exists( 'wc_get_page_id' ) ) {
		$shop_id = (int) wc_get_page_id( 'shop' );
		if ( $shop_id > 0 ) {
			$image_id = (int) get_post_thumbnail_id( $shop_id );
		}
	}

	$image_id = (int) apply_filters( 'thrives_shop_banner_id', $image_id );
	if ( $image_id ) {
		$url = wp_get_attachment_image_url( $image_id, 'full' );
		if ( $url ) {
			return $url;
		}
	}

	return '';
}

/**
 * Three-line collection heading.
 *
 * @return array{kicker:string,title:string,title_line:string,lead:string}
 */
function thrives_shop_heading() {
	$heading = array(
		'kicker'     => __( '4Thrives Walee / Collection 01', 'hello-elementor-child' ),
		'title'      => __( 'Wear the', 'hello-elementor-child' ),
		'title_line' => __( 'Legacy.', 'hello-elementor-child' ),
		'lead'       => __( 'Made for the squad, the supporters and everyone who thrives beyond the game.', 'hello-elementor-child' ),
	);

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();
		if ( $term && isset( $term->name ) ) {
			$heading['title']      = $term->name;
			$heading['title_line'] = '';
		}
	}

	return $heading;
}

/**
 * Filter labels from the collection bar.
 *
 * @return array<int, array{label:string,slug:string}>
 */
function thrives_shop_filters() {
	$filters = array(
		array(
			'label' => __( 'All Products', 'hello-elementor-child' ),
			'slug'  => '',
		),
		array(
			'label' => __( 'New Drop', 'hello-elementor-child' ),
			'slug'  => 'new-drop',
		),
		array(
			'label' => __( 'Apparel', 'hello-elementor-child' ),
			'slug'  => 'apparel',
		),
	);

	$filters = apply_filters( 'thrives_shop_filters', $filters );
	if ( ! is_array( $filters ) ) {
		return array();
	}

	return $filters;
}

/**
 * "1 piece" / "12 pieces" for the current archive query.
 *
 * @return string
 */
function thrives_shop_count_label() {
	global $wp_query;

	$count = ( $wp_query instanceof WP_Query ) ? (int) $wp_query->found_posts : 0;

	return sprintf(
		/* translators: %s: product count */
		_n( '%s piece', '%s pieces', $count, 'hello-elementor-child' ),
		number_format_i18n( $count )
	);
}

/**
 * Questions under the grid.
 *
 * @return array<int, array{q:string,a:string}>
 */
function thrives_shop_faqs() {
	if ( thrives_store_preview() ) {
		$items = array(
			array(
				'q' => __( 'Is this collection available to buy?', 'hello-elementor-child' ),
				'a' => __( 'Not yet. This is a concept preview. You can add a piece to the bag and walk through checkout, but no order is placed and nothing is charged.', 'hello-elementor-child' ),
			),
			array(
				'q' => __( 'What happens when the store launches?', 'hello-elementor-child' ),
				'a' => __( 'These pieces open for real orders, and shipping starts. Until then, nothing leaves the studio.', 'hello-elementor-child' ),
			),
		);
	} else {
		$items = array(
			array(
				'q' => __( 'Is this collection available to buy?', 'hello-elementor-child' ),
				'a' => __( 'Yes. Add a piece to your bag and complete checkout to place a real order. Payment is cash on delivery unless noted otherwise.', 'hello-elementor-child' ),
			),
			array(
				'q' => __( 'How does delivery work?', 'hello-elementor-child' ),
				'a' => __( 'Delivery is calculated at checkout from your address and our WooCommerce shipping rates. Timing depends on your city.', 'hello-elementor-child' ),
			),
		);
	}

	$items = apply_filters( 'thrives_shop_faqs', $items );
	if ( ! is_array( $items ) ) {
		return array();
	}

	return $items;
}

/**
 * Full archive markup.
 *
 * @return string
 */
function thrives_shop_html() {
	$heading = thrives_shop_heading();
	$shop    = function_exists( 'thrives_cart_shop_url' ) ? thrives_cart_shop_url() : home_url( '/' );
	$current = 0;

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$queried = get_queried_object();
		if ( $queried && isset( $queried->term_id ) ) {
			$current = (int) $queried->term_id;
		}
	}

	ob_start();
	?>
	<div class="thrives-shop e-con e-flex e-con-boxed e-parent">
		<img class="thrives-shop__mark" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/thrives-shop-mark.svg' ); ?>" alt="" width="456" height="294">
		<div class="e-con-inner">
			<header class="thrives-shop__head">
				<p class="thrives-shop__kicker"><?php echo esc_html( $heading['kicker'] ); ?></p>
				<h1 class="thrives-shop__title">
					<?php echo esc_html( $heading['title'] ); ?>
					<?php if ( ! empty( $heading['title_line'] ) ) : ?>
						<br><?php echo esc_html( $heading['title_line'] ); ?>
					<?php endif; ?>
				</h1>
				<?php if ( ! empty( $heading['lead'] ) ) : ?>
					<p class="thrives-shop__lead"><?php echo esc_html( $heading['lead'] ); ?></p>
				<?php endif; ?>
			</header>
			<div class="thrives-shop__bar">
				<div class="thrives-shop__rail">
					<nav class="thrives-shop__filters" aria-label="<?php esc_attr_e( 'Collections', 'hello-elementor-child' ); ?>">
						<?php foreach ( thrives_shop_filters() as $filter ) : ?>
							<?php
							$link   = $shop;
							$active = ! $current;
							if ( '' !== $filter['slug'] ) {
								$active = false;
								$term   = get_term_by( 'slug', $filter['slug'], 'product_cat' );
								if ( ! $term ) {
									$term = get_term_by( 'name', $filter['label'], 'product_cat' );
								}
								if ( $term && ! is_wp_error( $term ) ) {
									$maybe = get_term_link( $term );
									if ( ! is_wp_error( $maybe ) ) {
										$link = $maybe;
									}
									$active = (int) $term->term_id === $current;
								}
							}
							?>
							<a class="thrives-shop__pill<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $filter['label'] ); ?></a>
						<?php endforeach; ?>
					</nav>
					<div class="thrives-shop__rail-track" hidden>
						<span class="thrives-shop__rail-thumb"></span>
					</div>
				</div>
					<p class="thrives-shop__count"><?php echo esc_html( thrives_shop_count_label() ); ?></p>
				</div>

				<?php if ( function_exists( 'woocommerce_output_all_notices' ) ) : ?>
					<?php woocommerce_output_all_notices(); ?>
				<?php endif; ?>

				<?php if ( have_posts() ) : ?>
					<div class="thrives-products">
						<?php
						while ( have_posts() ) {
							the_post();
							$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
							if ( $product && function_exists( 'thrives_product_card' ) ) {
								echo thrives_product_card( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
						}
						?>
					</div>
					<?php if ( function_exists( 'woocommerce_pagination' ) ) : ?>
						<?php woocommerce_pagination(); ?>
					<?php endif; ?>
				<?php else : ?>
					<p class="thrives-shop__empty"><?php esc_html_e( 'Nothing in this collection yet.', 'hello-elementor-child' ); ?></p>
				<?php endif; ?>

				<?php
				$faqs = thrives_shop_faqs();
				if ( $faqs ) :
					?>
					<section class="thrives-shop__faq">
						<h2 class="thrives-shop__faq-title"><?php esc_html_e( 'The collection, explained.', 'hello-elementor-child' ); ?></h2>
						<ul class="thrives-shop__faq-list">
							<?php foreach ( $faqs as $item ) : ?>
								<?php
								if ( empty( $item['q'] ) ) {
									continue;
								}
								?>
								<li>
									<?php if ( empty( $item['a'] ) ) : ?>
										<p class="thrives-shop__q"><?php echo esc_html( $item['q'] ); ?></p>
									<?php else : ?>
										<details class="thrives-shop__item">
											<summary class="thrives-shop__q"><?php echo esc_html( $item['q'] ); ?></summary>
											<p class="thrives-shop__a"><?php echo esc_html( $item['a'] ); ?></p>
										</details>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
}
