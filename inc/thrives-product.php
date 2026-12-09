<?php
/**
 * Single product page for Collection 01.
 */

/**
 * Coming soon stays off the product page.
 *
 * @param bool $excluded Whether WooCommerce should skip the coming soon screen.
 * @return bool
 */
function thrives_single_bypass_coming_soon( $excluded ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		return true;
	}

	return $excluded;
}
add_filter( 'woocommerce_coming_soon_exclude', 'thrives_single_bypass_coming_soon' );

/**
 * The template draws its own title.
 *
 * @param bool $show Whether Hello Elementor prints the page title.
 * @return bool
 */
function thrives_single_hide_page_title( $show ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		return false;
	}

	return $show;
}
add_filter( 'hello_elementor_page_title', 'thrives_single_hide_page_title' );

/**
 * Use this template even when a builder would replace it.
 *
 * @param string $template Template path.
 * @return string
 */
function thrives_single_template( $template ) {
	if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
		return $template;
	}

	$custom = get_stylesheet_directory() . '/woocommerce/single-product.php';
	if ( file_exists( $custom ) ) {
		return $custom;
	}

	return $template;
}
add_filter( 'template_include', 'thrives_single_template', 99 );

/**
 * Split a three-word name so the last word sits on the second line.
 *
 * @param string $name Product name.
 * @return array{0:string,1:string}
 */
function thrives_single_title_lines( $name ) {
	$name  = trim( preg_replace( '/\s+/', ' ', (string) $name ) );
	$words = explode( ' ', $name );
	if ( count( $words ) < 3 ) {
		return array( $name, '' );
	}

	$last = array_pop( $words );
	return array( implode( ' ', $words ), $last );
}

/**
 * Terms assigned to one variation attribute, in the edit-product order.
 *
 * Prefers the Variations tab order, then the Attributes assignment order.
 *
 * @param WC_Product $product  Product.
 * @param string     $taxonomy Attribute taxonomy.
 * @return WP_Term[]
 */
function thrives_single_attribute_terms( $product, $taxonomy ) {
	$attributes = $product->get_attributes();
	if ( empty( $attributes[ $taxonomy ] ) || ! $attributes[ $taxonomy ]->get_variation() ) {
		return array();
	}

	if ( $product->is_type( 'variable' ) ) {
		$seen  = array();
		$terms = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->exists() ) {
				continue;
			}
			$attrs = $variation->get_attributes();
			$slug  = '';
			if ( isset( $attrs[ $taxonomy ] ) ) {
				$slug = (string) $attrs[ $taxonomy ];
			} elseif ( isset( $attrs[ 'attribute_' . $taxonomy ] ) ) {
				$slug = (string) $attrs[ 'attribute_' . $taxonomy ];
			}
			if ( '' === $slug || isset( $seen[ $slug ] ) ) {
				continue;
			}
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				$seen[ $slug ] = true;
				$terms[]       = $term;
			}
		}
		if ( $terms ) {
			$assigned = wp_get_object_terms(
				$product->get_id(),
				$taxonomy,
				array(
					'orderby' => 'term_order',
					'order'   => 'ASC',
				)
			);
			if ( ! is_wp_error( $assigned ) ) {
				foreach ( $assigned as $term ) {
					if ( empty( $seen[ $term->slug ] ) ) {
						$terms[] = $term;
					}
				}
			}
			return $terms;
		}
	}

	$terms = wp_get_object_terms(
		$product->get_id(),
		$taxonomy,
		array(
			'orderby' => 'term_order',
			'order'   => 'ASC',
		)
	);
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		return array_values( $terms );
	}

	$options = array();
	foreach ( (array) $attributes[ $taxonomy ]->get_options() as $option ) {
		if ( is_numeric( $option ) ) {
			$options[] = (int) $option;
		} else {
			$found = get_term_by( 'slug', (string) $option, $taxonomy );
			if ( $found && ! is_wp_error( $found ) ) {
				$options[] = (int) $found->term_id;
			}
		}
	}
	$options = array_values( array_unique( array_filter( $options ) ) );
	if ( $options ) {
		$ordered = array();
		foreach ( $options as $term_id ) {
			$term = get_term( $term_id, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				$ordered[] = $term;
			}
		}
		if ( $ordered ) {
			return $ordered;
		}
	}

	$fallback = wc_get_product_terms(
		$product->get_id(),
		$taxonomy,
		array(
			'fields'  => 'all',
			'orderby' => 'menu_order',
		)
	);

	return ( is_wp_error( $fallback ) || empty( $fallback ) ) ? array() : array_values( $fallback );
}

/**
 * One or two hex values stored on a color term.
 *
 * @param int $term_id Term ID.
 * @return array{0:string,1:string} Primary hex, optional second hex (empty when single).
 */
function thrives_single_swatches( $term_id ) {
	$first  = thrives_swatch_sanitize( get_term_meta( $term_id, 'thrives_swatch', true ) );
	$second = thrives_swatch_sanitize( get_term_meta( $term_id, 'thrives_swatch_2', true ) );
	if ( '' === $first ) {
		$first = '#111111';
	}

	return array( $first, $second );
}

/**
 * Primary hex stored on a color term.
 *
 * @param int $term_id Term ID.
 * @return string
 */
function thrives_single_swatch( $term_id ) {
	$pair = thrives_single_swatches( $term_id );
	return $pair[0];
}

/**
 * Inline CSS variables for a swatch button.
 *
 * @param int $term_id Term ID.
 * @return string
 */
function thrives_single_swatch_style( $term_id ) {
	$pair = thrives_single_swatches( $term_id );
	$css  = '--swatch: ' . $pair[0] . ';';
	if ( '' !== $pair[1] ) {
		$css .= ' --swatch-2: ' . $pair[1] . ';';
	}

	return $css;
}

/**
 * Product page markup.
 *
 * @return string
 */
function thrives_single_html() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}

	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product ) {
		return '';
	}

	thrives_product_ensure_detail_meta( $product->get_id() );

	$home  = home_url( '/' );
	$shop  = function_exists( 'thrives_cart_shop_url' ) ? thrives_cart_shop_url() : $home;
	$name  = $product->get_name();
	$lines = thrives_single_title_lines( $name );
	$kicker = get_post_meta( $product->get_id(), '_thrives_kicker', true );
	if ( ! is_string( $kicker ) || '' === trim( $kicker ) ) {
		$kicker = 'Collection 01';
	}

	$excerpt  = thrives_product_under_price_text( $product );
	$design   = thrives_product_design_text( $product );
	$delivery = thrives_product_delivery_text( $product );
	$chart    = thrives_product_size_chart( $product );

	$colors    = $product->is_type( 'variable' ) ? thrives_single_attribute_terms( $product, 'pa_color' ) : array();
	$sizes     = $product->is_type( 'variable' ) ? thrives_single_attribute_terms( $product, 'pa_size' ) : array();
	$image_ids = array();
	if ( $product->get_image_id() ) {
		$image_ids[] = (int) $product->get_image_id();
	}
	foreach ( $product->get_gallery_image_ids() as $gallery_id ) {
		$gallery_id = (int) $gallery_id;
		if ( $gallery_id && ! in_array( $gallery_id, $image_ids, true ) ) {
			$image_ids[] = $gallery_id;
		}
	}

	$personal_fee = ( function_exists( 'thrives_personal_mode' ) && 'none' !== thrives_personal_mode( $product ) ) ? thrives_personal_fee( $product ) : 0.0;
	$money        = static function ( $amount, $extra ) {
		if ( '' === $amount || null === $amount || ! function_exists( 'thrives_bag_money' ) ) {
			return '';
		}
		return thrives_bag_money( (float) $amount + $extra );
	};

	$variations = array();
	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->exists() || 'publish' !== $variation->get_status() ) {
				continue;
			}
			$attrs        = $variation->get_attributes();
			$color_slug   = '';
			$size_slug    = '';
			if ( isset( $attrs['pa_color'] ) ) {
				$color_slug = (string) $attrs['pa_color'];
			} elseif ( isset( $attrs['attribute_pa_color'] ) ) {
				$color_slug = (string) $attrs['attribute_pa_color'];
			}
			if ( isset( $attrs['pa_size'] ) ) {
				$size_slug = (string) $attrs['pa_size'];
			} elseif ( isset( $attrs['attribute_pa_size'] ) ) {
				$size_slug = (string) $attrs['attribute_pa_size'];
			}
			$variations[] = array(
				'id'    => $variation->get_id(),
				'color' => $color_slug,
				'size'  => $size_slug,
				'price'       => $money( $variation->get_price(), 0.0 ),
				'priceCustom' => $money( $variation->get_price(), $personal_fee ),
			);
		}
	}

	$price = function_exists( 'thrives_products_price_text' ) ? thrives_products_price_text( $product ) : '';
	$payload = array(
		'productId'  => $product->get_id(),
		'variable'   => $product->is_type( 'variable' ),
		'needsSize'  => ! empty( $sizes ),
		'variations' => $variations,
		'personalFee'=> $personal_fee > 0,
		'basePrice'  => $product->is_type( 'variable' ) ? '' : $money( $product->get_price(), 0.0 ),
		'baseCustom' => $product->is_type( 'variable' ) ? '' : $money( $product->get_price(), $personal_fee ),
	);

	ob_start();
	?>
	<div class="thrives-single e-con e-flex e-con-boxed e-parent">
		<div class="e-con-inner">
			<nav class="thrives-single__crumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'hello-elementor-child' ); ?>">
				<a class="thrives-single__crumb-link" href="<?php echo esc_url( $home ); ?>"><?php esc_html_e( 'Home', 'hello-elementor-child' ); ?></a>
				<span aria-hidden="true">/</span>
				<a class="thrives-single__crumb-link" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Shop', 'hello-elementor-child' ); ?></a>
				<span aria-hidden="true">/</span>
				<span><?php echo esc_html( $name ); ?></span>
			</nav>

			<div class="thrives-single__layout">
				<div class="thrives-single__gallery">
					<div class="thrives-single__stage">
						<?php if ( $image_ids ) : ?>
							<?php foreach ( $image_ids as $index => $image_id ) : ?>
								<div class="thrives-single__slide" <?php echo $index ? 'hidden' : ''; ?>>
									<?php
									echo wp_get_attachment_image(
										$image_id,
										'large',
										false,
										array(
											'class' => 'thrives-single__img',
											'alt'   => $name,
										)
									);
									?>
								</div>
							<?php endforeach; ?>
						<?php elseif ( function_exists( 'wc_placeholder_img' ) ) : ?>
							<div class="thrives-single__slide">
								<?php echo wc_placeholder_img( 'large', array( 'class' => 'thrives-single__img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endif; ?>
						<?php if ( count( $image_ids ) > 1 ) : ?>
							<button type="button" class="thrives-single__arrow thrives-single__arrow--prev" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous image', 'hello-elementor-child' ); ?>">
								<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M10.2 2.2L4.4 8l5.8 5.8 1.2-1.2L6.8 8l4.6-4.6-1.2-1.2Z" fill="currentColor"/></svg>
							</button>
							<button type="button" class="thrives-single__arrow thrives-single__arrow--next" data-dir="1" aria-label="<?php esc_attr_e( 'Next image', 'hello-elementor-child' ); ?>">
								<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5.8 2.2L11.6 8l-5.8 5.8-1.2-1.2L9.2 8 4.6 3.4l1.2-1.2Z" fill="currentColor"/></svg>
							</button>
							<div class="thrives-single__dots">
								<?php foreach ( $image_ids as $index => $image_id ) : ?>
									<button type="button" class="thrives-single__dot<?php echo $index ? '' : ' is-selected'; ?>" data-index="<?php echo esc_attr( (string) $index ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image number */ __( 'Show image %d', 'hello-elementor-child' ), $index + 1 ) ); ?>"></button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
					<?php if ( count( $image_ids ) > 1 ) : ?>
						<div class="thrives-single__thumbs">
							<?php foreach ( $image_ids as $index => $image_id ) : ?>
								<button type="button" class="thrives-single__thumb<?php echo $index ? '' : ' is-selected'; ?>" data-index="<?php echo esc_attr( (string) $index ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image number */ __( 'Show image %d', 'hello-elementor-child' ), $index + 1 ) ); ?>">
									<?php
									echo wp_get_attachment_image(
										$image_id,
										'thumbnail',
										false,
										array(
											'alt' => '',
										)
									);
									?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="thrives-single__buy">
					<p class="thrives-single__kicker"><?php echo esc_html( $kicker ); ?></p>
					<h1 class="thrives-single__title">
						<?php echo esc_html( $lines[0] ); ?>
						<?php if ( '' !== $lines[1] ) : ?>
							<br><?php echo esc_html( $lines[1] ); ?>
						<?php endif; ?>
					</h1>
					<?php if ( '' !== $price ) : ?>
						<p class="thrives-single__price">
							<span class="thrives-single__price-value"><?php echo esc_html( $price ); ?></span>
							<span class="thrives-single__price-label"><?php esc_html_e( 'price', 'hello-elementor-child' ); ?></span>
						</p>
					<?php endif; ?>
					<?php if ( '' !== $excerpt ) : ?>
						<p class="thrives-single__excerpt"><?php echo esc_html( $excerpt ); ?></p>
					<?php endif; ?>

					<?php if ( $colors ) : ?>
						<div class="thrives-single__field">
							<p class="thrives-single__label">
								<?php esc_html_e( 'Color:', 'hello-elementor-child' ); ?>
								<span class="thrives-single__color-name"><?php echo esc_html( $colors[0]->name ); ?></span>
							</p>
							<div class="thrives-single__swatches">
								<?php foreach ( $colors as $index => $color ) : ?>
									<?php
									$pair     = thrives_single_swatches( $color->term_id );
									$swatch_c = 'thrives-single__swatch';
									$swatch_c .= $index ? '' : ' is-selected';
									$swatch_c .= '' !== $pair[1] ? ' is-duo' : '';
									?>
									<button type="button" class="<?php echo esc_attr( $swatch_c ); ?>" style="<?php echo esc_attr( thrives_single_swatch_style( $color->term_id ) ); ?>" data-color="<?php echo esc_attr( $color->slug ); ?>" data-label="<?php echo esc_attr( $color->name ); ?>" aria-label="<?php echo esc_attr( $color->name ); ?>" aria-pressed="<?php echo $index ? 'false' : 'true'; ?>"></button>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( $sizes ) : ?>
						<div class="thrives-single__field">
							<p class="thrives-single__label"><?php esc_html_e( 'Select size', 'hello-elementor-child' ); ?></p>
							<div class="thrives-single__sizes">
								<?php foreach ( $sizes as $size ) : ?>
									<button type="button" class="thrives-single__size" data-size="<?php echo esc_attr( $size->slug ); ?>" aria-pressed="false"><?php echo esc_html( $size->name ); ?></button>
								<?php endforeach; ?>
							</div>
							<?php if ( $chart ) : ?>
								<button type="button" class="thrives-single__chart" aria-expanded="false" aria-controls="thrives-size-chart"><?php esc_html_e( 'Size Chart', 'hello-elementor-child' ); ?></button>
								<div id="thrives-size-chart" class="thrives-single__chart-panel" hidden>
									<?php echo $chart; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php echo function_exists( 'thrives_personal_fields' ) ? thrives_personal_fields( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<div class="thrives-single__actions">
						<div class="thrives-single__qty">
							<button type="button" class="thrives-single__qty-btn" data-qty="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'hello-elementor-child' ); ?>">−</button>
							<span class="thrives-single__qty-value">1</span>
							<button type="button" class="thrives-single__qty-btn" data-qty="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'hello-elementor-child' ); ?>">+</button>
						</div>
						<button type="button" class="thrives-single__add"><?php echo esc_html( thrives_store_preview() ? __( 'Add to preview bag', 'hello-elementor-child' ) : __( 'Add to bag', 'hello-elementor-child' ) ); ?></button>
					</div>
					<?php if ( thrives_store_preview() ) : ?>
						<p class="thrives-single__note"><?php esc_html_e( 'Store preview. No purchase or reservation is made.', 'hello-elementor-child' ); ?></p>
					<?php endif; ?>
					<p class="thrives-single__notice" aria-live="polite"></p>

					<div class="thrives-single__details">
						<?php if ( '' !== trim( (string) $design ) ) : ?>
							<details class="thrives-single__item" open>
								<summary class="thrives-single__summary"><?php esc_html_e( 'Design details', 'hello-elementor-child' ); ?></summary>
								<p class="thrives-single__answer"><?php echo esc_html( $design ); ?></p>
							</details>
						<?php endif; ?>
						<details class="thrives-single__item">
							<summary class="thrives-single__summary"><?php esc_html_e( 'Delivery & returns', 'hello-elementor-child' ); ?></summary>
							<p class="thrives-single__answer"><?php echo esc_html( $delivery ); ?></p>
						</details>
					</div>
				</div>
			</div>

			<?php
			$related = thrives_single_related( $product->get_id() );
			if ( '' !== $related ) :
				?>
				<section class="thrives-single__related">
					<div class="thrives-single__related-head">
						<h2 class="thrives-single__related-title"><?php esc_html_e( 'Complete the look', 'hello-elementor-child' ); ?></h2>
						<a class="thrives-single__view" href="<?php echo esc_url( $shop ); ?>">
							<?php esc_html_e( 'View all', 'hello-elementor-child' ); ?>
							<svg viewBox="0 0 14 10" width="14" height="10" aria-hidden="true" focusable="false"><path d="M0 4.2H11.2L8.1 1.1L9.2 0L14 4.8L9.2 9.6L8.1 8.5L11.2 5.4H0V4.2Z" fill="currentColor"/></svg>
						</a>
					</div>
					<?php echo $related; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</section>
			<?php endif; ?>
		</div>
		<script type="application/json" id="thrives-single-data"><?php echo wp_json_encode( $payload ); ?></script>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Other products in the collection.
 *
 * @param int $product_id Current product.
 * @return string
 */
function thrives_single_related( $product_id ) {
	if ( ! function_exists( 'thrives_product_card' ) ) {
		return '';
	}

	$query = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => 4,
			'post__not_in'        => array( (int) $product_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			'orderby'             => 'menu_order',
			'order'               => 'ASC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	if ( ! $query->have_posts() ) {
		return '';
	}

	ob_start();
	echo '<div class="thrives-products">';
	foreach ( $query->posts as $found ) {
		$related = wc_get_product( $found );
		if ( $related ) {
			echo thrives_product_card( $related ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
	echo '</div>';
	wp_reset_postdata();

	return ob_get_clean();
}

/**
 * Line under the price on the product page.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_product_under_price_text( $product ) {
	return trim( wp_strip_all_tags( $product->get_description() ) );
}

/**
 * Default Delivery & returns copy.
 *
 * @return string
 */
function thrives_product_delivery_default() {
	if ( thrives_store_preview() ) {
		return __( 'Shipping starts when the store launches. Until then, nothing leaves the studio, and this preview does not place an order.', 'hello-elementor-child' );
	}

	return __( 'Orders ship after payment is confirmed. Delivery timing depends on your city and the rates shown at checkout.', 'hello-elementor-child' );
}

/**
 * Design details accordion text.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_product_design_text( $product ) {
	$design = get_post_meta( $product->get_id(), '_thrives_design', true );
	if ( is_string( $design ) && '' !== trim( $design ) ) {
		return trim( $design );
	}

	return trim( wp_strip_all_tags( $product->get_short_description() ) );
}

/**
 * Delivery & returns accordion text.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_product_delivery_text( $product ) {
	$delivery = get_post_meta( $product->get_id(), '_thrives_delivery', true );
	if ( is_string( $delivery ) && '' !== trim( $delivery ) ) {
		return trim( $delivery );
	}

	return thrives_product_delivery_default();
}

/**
 * Size chart markup for the product page, or empty when unset.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_product_size_chart( $product ) {
	$type     = get_post_meta( $product->get_id(), '_thrives_size_chart_type', true );
	$image_id = (int) get_post_meta( $product->get_id(), '_thrives_size_chart_image', true );
	$content  = get_post_meta( $product->get_id(), '_thrives_size_chart_content', true );

	if ( 'image' !== $type && 'content' !== $type ) {
		if ( $image_id ) {
			$type = 'image';
		} elseif ( is_string( $content ) && '' !== trim( $content ) ) {
			$type = 'content';
		} else {
			$type = 'content';
			$content = __( 'S through 2XL. Measurements are published when the store launches.', 'hello-elementor-child' );
		}
	}

	if ( 'image' === $type && $image_id ) {
		$image = wp_get_attachment_image(
			$image_id,
			'large',
			false,
			array(
				'class' => 'thrives-single__chart-img',
				'alt'   => __( 'Size chart', 'hello-elementor-child' ),
			)
		);
		return $image ? $image : '';
	}

	if ( 'content' === $type && is_string( $content ) && '' !== trim( $content ) ) {
		return '<div class="thrives-single__chart-note">' . wp_kses_post( wpautop( $content ) ) . '</div>';
	}

	return '';
}

/**
 * Write Design / Delivery meta from current product data when still empty.
 *
 * @param int $product_id Product ID.
 * @return void
 */
function thrives_product_ensure_detail_meta( $product_id ) {
	$product_id = (int) $product_id;
	if ( $product_id < 1 || ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return;
	}

	$design = get_post_meta( $product_id, '_thrives_design', true );
	if ( ! is_string( $design ) || '' === trim( $design ) ) {
		$from = trim( wp_strip_all_tags( $product->get_short_description() ) );
		if ( '' !== $from ) {
			update_post_meta( $product_id, '_thrives_design', $from );
		}
	}

	$delivery = get_post_meta( $product_id, '_thrives_delivery', true );
	if ( ! is_string( $delivery ) || '' === trim( $delivery ) ) {
		update_post_meta( $product_id, '_thrives_delivery', thrives_product_delivery_default() );
	}
}

/**
 * Product editor tab for the under-price line note and accordion fields.
 *
 * @param array<string, array<string, mixed>> $tabs Tabs.
 * @return array<string, array<string, mixed>>
 */
function thrives_product_data_tabs( $tabs ) {
	$tabs['thrives_details'] = array(
		'label'    => __( '4Thrives details', 'hello-elementor-child' ),
		'target'   => 'thrives_details_data',
		'class'    => array(),
		'priority' => 21,
	);

	return $tabs;
}
add_filter( 'woocommerce_product_data_tabs', 'thrives_product_data_tabs' );

/**
 * Kicker, Design details, Delivery, and Size chart fields on the product editor.
 *
 * @return void
 */
function thrives_product_data_panels() {
	global $post;
	if ( ! $post || ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	thrives_product_ensure_detail_meta( $post->ID );
	$product  = wc_get_product( $post->ID );
	$kicker   = get_post_meta( $post->ID, '_thrives_kicker', true );
	$design   = $product ? thrives_product_design_text( $product ) : '';
	$delivery = $product ? thrives_product_delivery_text( $product ) : thrives_product_delivery_default();
	$chart_type = get_post_meta( $post->ID, '_thrives_size_chart_type', true );
	if ( 'image' !== $chart_type && 'content' !== $chart_type ) {
		$chart_type = 'content';
	}
	$chart_image   = (int) get_post_meta( $post->ID, '_thrives_size_chart_image', true );
	$chart_content = get_post_meta( $post->ID, '_thrives_size_chart_content', true );
	if ( ! is_string( $chart_content ) || '' === trim( $chart_content ) ) {
		$chart_content = __( 'S through 2XL. Measurements are published when the store launches.', 'hello-elementor-child' );
	}
	?>
	<div id="thrives_details_data" class="panel woocommerce_options_panel hidden">
		<div class="options_group">
			<?php
			woocommerce_wp_text_input(
				array(
					'id'          => '_thrives_kicker',
					'label'       => __( 'Kicker', 'hello-elementor-child' ),
					'description' => __( 'Small label above the product title. Leave empty to show "Collection 01".', 'hello-elementor-child' ),
					'desc_tip'    => true,
					'placeholder' => 'Collection 01',
					'value'       => is_string( $kicker ) ? $kicker : '',
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => '_thrives_design',
					'label'       => __( 'Design details', 'hello-elementor-child' ),
					'description' => __( 'Accordion copy on the product page.', 'hello-elementor-child' ),
					'desc_tip'    => true,
					'value'       => $design,
					'rows'        => 4,
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => '_thrives_delivery',
					'label'       => __( 'Delivery & returns', 'hello-elementor-child' ),
					'description' => __( 'Accordion copy on the product page.', 'hello-elementor-child' ),
					'desc_tip'    => true,
					'value'       => $delivery,
					'rows'        => 4,
				)
			);
			?>
		</div>
		<div class="options_group thrives-size-chart-fields">
			<?php
			woocommerce_wp_select(
				array(
					'id'          => '_thrives_size_chart_type',
					'label'       => __( 'Size chart', 'hello-elementor-child' ),
					'description' => __( 'Shown under size options on the product page.', 'hello-elementor-child' ),
					'desc_tip'    => true,
					'value'       => $chart_type,
					'options'     => array(
						'content' => __( 'Text content', 'hello-elementor-child' ),
						'image'   => __( 'Image', 'hello-elementor-child' ),
					),
				)
			);
			woocommerce_wp_textarea_input(
				array(
					'id'                => '_thrives_size_chart_content',
					'label'             => __( 'Size chart content', 'hello-elementor-child' ),
					'value'             => $chart_content,
					'rows'              => 4,
					'wrapper_class'     => 'thrives-size-chart-content-field',
				)
			);
			?>
			<p class="form-field thrives-size-chart-image-field">
				<label for="_thrives_size_chart_image"><?php esc_html_e( 'Size chart image', 'hello-elementor-child' ); ?></label>
				<input type="hidden" name="_thrives_size_chart_image" id="_thrives_size_chart_image" value="<?php echo esc_attr( (string) $chart_image ); ?>">
				<span class="thrives-size-chart-preview" style="display:inline-block;margin:0 8px 8px 0;vertical-align:middle;">
					<?php
					if ( $chart_image ) {
						echo wp_get_attachment_image( $chart_image, 'thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</span>
				<button type="button" class="button thrives-size-chart-upload"><?php esc_html_e( 'Upload image', 'hello-elementor-child' ); ?></button>
				<button type="button" class="button thrives-size-chart-clear"<?php echo $chart_image ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Remove', 'hello-elementor-child' ); ?></button>
			</p>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_product_data_panels', 'thrives_product_data_panels' );

/**
 * Media picker for the size chart image field.
 *
 * @param string $hook_suffix Current admin page.
 * @return void
 */
function thrives_product_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_add_inline_script(
		'jquery',
		"jQuery(function($){
			function syncChartType(){
				var type = $('#_thrives_size_chart_type').val();
				$('.thrives-size-chart-content-field').toggle(type === 'content');
				$('.thrives-size-chart-image-field').toggle(type === 'image');
			}
			$(document.body).on('change', '#_thrives_size_chart_type', syncChartType);
			syncChartType();
			var frame;
			$(document.body).on('click', '.thrives-size-chart-upload', function(e){
				e.preventDefault();
				if (frame) { frame.open(); return; }
				frame = wp.media({ title: 'Size chart image', button: { text: 'Use image' }, multiple: false });
				frame.on('select', function(){
					var attachment = frame.state().get('selection').first().toJSON();
					$('#_thrives_size_chart_image').val(attachment.id);
					var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
					$('.thrives-size-chart-preview').html('<img src=\"'+url+'\" alt=\"\" style=\"max-width:80px;height:auto\" />');
					$('.thrives-size-chart-clear').show();
				});
				frame.open();
			});
			$(document.body).on('click', '.thrives-size-chart-clear', function(e){
				e.preventDefault();
				$('#_thrives_size_chart_image').val('');
				$('.thrives-size-chart-preview').empty();
				$(this).hide();
			});
		});"
	);
}
add_action( 'admin_enqueue_scripts', 'thrives_product_admin_assets' );

/**
 * Save Kicker, Design details, Delivery & returns, and Size chart.
 *
 * @param int $product_id Product ID.
 * @return void
 */
function thrives_product_data_save( $product_id ) {
	if ( isset( $_POST['_thrives_kicker'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$kicker = sanitize_text_field( wp_unslash( $_POST['_thrives_kicker'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $product_id, '_thrives_kicker', $kicker );
	}
	if ( isset( $_POST['_thrives_design'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$design = sanitize_textarea_field( wp_unslash( $_POST['_thrives_design'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $product_id, '_thrives_design', $design );
	}
	if ( isset( $_POST['_thrives_delivery'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$delivery = sanitize_textarea_field( wp_unslash( $_POST['_thrives_delivery'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $product_id, '_thrives_delivery', $delivery );
	}
	if ( isset( $_POST['_thrives_size_chart_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$type = sanitize_key( wp_unslash( $_POST['_thrives_size_chart_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $product_id, '_thrives_size_chart_type', in_array( $type, array( 'image', 'content' ), true ) ? $type : 'content' );
	}
	if ( isset( $_POST['_thrives_size_chart_content'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$content = wp_kses_post( wp_unslash( $_POST['_thrives_size_chart_content'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $product_id, '_thrives_size_chart_content', $content );
	}
	if ( isset( $_POST['_thrives_size_chart_image'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $product_id, '_thrives_size_chart_image', absint( wp_unslash( $_POST['_thrives_size_chart_image'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
}
add_action( 'woocommerce_process_product_meta', 'thrives_product_data_save' );

/**
 * Color attribute taxonomy used by the product swatches.
 *
 * @return string
 */
function thrives_swatch_taxonomy() {
	return 'pa_color';
}

/**
 * Normalize a pasted hex to #RRGGBB, or empty when invalid.
 *
 * @param string $value Raw value.
 * @return string
 */
function thrives_swatch_sanitize( $value ) {
	$value = strtoupper( ltrim( trim( (string) $value ), '#' ) );
	if ( preg_match( '/^[0-9A-F]{6}$/', $value ) ) {
		return '#' . $value;
	}
	if ( preg_match( '/^([0-9A-F])([0-9A-F])([0-9A-F])$/', $value, $parts ) ) {
		return '#' . $parts[1] . $parts[1] . $parts[2] . $parts[2] . $parts[3] . $parts[3];
	}

	return '';
}

/**
 * Term screens for Color get a hex field.
 *
 * @return void
 */
function thrives_swatch_admin_hooks() {
	$tax = thrives_swatch_taxonomy();
	if ( ! taxonomy_exists( $tax ) ) {
		return;
	}

	add_action( $tax . '_add_form_fields', 'thrives_swatch_add_field' );
	add_action( $tax . '_edit_form_fields', 'thrives_swatch_edit_field', 10, 1 );
	add_action( 'created_' . $tax, 'thrives_swatch_save' );
	add_action( 'edited_' . $tax, 'thrives_swatch_save' );
	add_filter( 'manage_edit-' . $tax . '_columns', 'thrives_swatch_columns' );
	add_filter( 'manage_' . $tax . '_custom_column', 'thrives_swatch_column_content', 10, 3 );
	add_action( 'admin_enqueue_scripts', 'thrives_swatch_admin_assets' );
}
add_action( 'admin_init', 'thrives_swatch_admin_hooks' );

/**
 * Color picker on the Color screens.
 *
 * @param string $hook_suffix Current admin page.
 * @return void
 */
function thrives_swatch_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true ) ) {
		return;
	}

	$tax = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $tax !== thrives_swatch_taxonomy() ) {
		return;
	}

	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script(
		'wp-color-picker',
		"jQuery(function($){ $('.thrives-swatch-picker').wpColorPicker(); });"
	);
}

/**
 * Field when adding a Color term.
 *
 * @return void
 */
function thrives_swatch_add_field() {
	?>
	<div class="form-field term-thrives-swatch-wrap">
		<label for="thrives_swatch"><?php esc_html_e( 'Swatch color', 'hello-elementor-child' ); ?></label>
		<input type="text" name="thrives_swatch" id="thrives_swatch" class="thrives-swatch-picker" value="#111111" data-default-color="#111111">
		<p><?php esc_html_e( 'Primary hex for the product color swatch, for example #00B0AE.', 'hello-elementor-child' ); ?></p>
	</div>
	<div class="form-field term-thrives-swatch-2-wrap">
		<label for="thrives_swatch_2"><?php esc_html_e( 'Second swatch color (optional)', 'hello-elementor-child' ); ?></label>
		<input type="text" name="thrives_swatch_2" id="thrives_swatch_2" class="thrives-swatch-picker" value="" data-default-color="">
		<p><?php esc_html_e( 'Add a second hex to show a split two-tone swatch on the product page.', 'hello-elementor-child' ); ?></p>
	</div>
	<?php
}

/**
 * Field when editing a Color term.
 *
 * @param WP_Term $term Term.
 * @return void
 */
function thrives_swatch_edit_field( $term ) {
	$pair = thrives_single_swatches( $term->term_id );
	?>
	<tr class="form-field term-thrives-swatch-wrap">
		<th scope="row"><label for="thrives_swatch"><?php esc_html_e( 'Swatch color', 'hello-elementor-child' ); ?></label></th>
		<td>
			<input type="text" name="thrives_swatch" id="thrives_swatch" class="thrives-swatch-picker" value="<?php echo esc_attr( $pair[0] ); ?>" data-default-color="#111111">
			<p class="description"><?php esc_html_e( 'Primary hex for the product color swatch, for example #00B0AE.', 'hello-elementor-child' ); ?></p>
		</td>
	</tr>
	<tr class="form-field term-thrives-swatch-2-wrap">
		<th scope="row"><label for="thrives_swatch_2"><?php esc_html_e( 'Second swatch color (optional)', 'hello-elementor-child' ); ?></label></th>
		<td>
			<input type="text" name="thrives_swatch_2" id="thrives_swatch_2" class="thrives-swatch-picker" value="<?php echo esc_attr( $pair[1] ); ?>" data-default-color="">
			<p class="description"><?php esc_html_e( 'Add a second hex to show a split two-tone swatch on the product page.', 'hello-elementor-child' ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Save the hex values on create/edit.
 *
 * @param int $term_id Term ID.
 * @return void
 */
function thrives_swatch_save( $term_id ) {
	if ( ! current_user_can( 'manage_product_terms' ) && ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	if ( isset( $_POST['thrives_swatch'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$hex = thrives_swatch_sanitize( wp_unslash( $_POST['thrives_swatch'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $hex ) {
			delete_term_meta( $term_id, 'thrives_swatch' );
		} else {
			update_term_meta( $term_id, 'thrives_swatch', $hex );
		}
	}

	if ( isset( $_POST['thrives_swatch_2'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$hex2 = thrives_swatch_sanitize( wp_unslash( $_POST['thrives_swatch_2'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $hex2 ) {
			delete_term_meta( $term_id, 'thrives_swatch_2' );
		} else {
			update_term_meta( $term_id, 'thrives_swatch_2', $hex2 );
		}
	}
}

/**
 * Swatch column on the Color list.
 *
 * @param array<string, string> $columns Columns.
 * @return array<string, string>
 */
function thrives_swatch_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'name' === $key ) {
			$out['thrives_swatch'] = __( 'Swatch', 'hello-elementor-child' );
		}
	}

	return $out;
}

/**
 * Swatch preview in the Color list.
 *
 * @param string $content Column HTML.
 * @param string $column  Column key.
 * @param int    $term_id Term ID.
 * @return string
 */
function thrives_swatch_column_content( $content, $column, $term_id ) {
	if ( 'thrives_swatch' !== $column ) {
		return $content;
	}

	$pair  = thrives_single_swatches( (int) $term_id );
	$bg    = '' !== $pair[1]
		? 'linear-gradient(135deg, ' . $pair[0] . ' 50%, ' . $pair[1] . ' 50%)'
		: $pair[0];
	$label = '' !== $pair[1] ? $pair[0] . ' / ' . $pair[1] : $pair[0];

	return '<span style="display:inline-block;width:22px;height:22px;border:1px solid #c3c4c7;border-radius:50%;background:' . esc_attr( $bg ) . ';vertical-align:middle;" title="' . esc_attr( $label ) . '"></span> <code>' . esc_html( $label ) . '</code>';
}