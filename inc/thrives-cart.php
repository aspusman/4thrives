<?php
/**
 * Cart page matching the bag layout.
 */

/**
 * Shop destination for both continue-shopping links.
 *
 * @return string
 */
function thrives_cart_shop_url() {
	$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	if ( ! $url ) {
		$url = home_url( '/' );
	}

	return apply_filters( 'woocommerce_return_to_shop_redirect', $url );
}

/**
 * Arrow used beside "Continue shopping".
 *
 * @return string
 */
function thrives_cart_arrow_up() {
	return '<svg viewBox="0 0 6 6" width="9" height="9" aria-hidden="true" focusable="false"><path d="M5.4 5.4V0.8H0.8M5.4 0.8L0.8 5.4" fill="none" stroke="currentColor" stroke-width="0.7"/></svg>';
}

/**
 * Arrow used inside the checkout button.
 *
 * @return string
 */
function thrives_cart_arrow_right() {
	return '<svg viewBox="0 0 14 10" width="14" height="10" aria-hidden="true" focusable="false"><path d="M0 5h12M8.2 1.2L12.2 5 8.2 8.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
}

/**
 * Header shared by the filled and empty bag.
 *
 * @return void
 */
function thrives_cart_head() {
	$shop = thrives_cart_shop_url();
	?>
	<div class="thrives-cart__head">
		<h1 class="thrives-cart__title"><?php esc_html_e( 'Your bag', 'hello-elementor-child' ); ?></h1>
		<a class="thrives-cart__back" href="<?php echo esc_url( $shop ); ?>">
			<?php esc_html_e( 'Continue shopping', 'hello-elementor-child' ); ?>
			<?php echo thrives_cart_arrow_up(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	</div>
	<?php
}

/**
 * Delivery amount, or a pending label when the address is still unknown.
 *
 * @param WC_Cart $cart Cart.
 * @return string
 */
function thrives_cart_delivery_text( $cart ) {
	if ( ! $cart->needs_shipping() ) {
		return thrives_delivery_money( 0 );
	}

	if ( method_exists( $cart, 'show_shipping' ) && ! $cart->show_shipping() ) {
		return __( 'Calculated at checkout', 'hello-elementor-child' );
	}

	$amount = (float) $cart->get_shipping_total();
	if ( $cart->display_prices_including_tax() ) {
		$amount += (float) $cart->get_shipping_tax();
	}

	return thrives_delivery_money( $amount );
}

/**
 * Subtotal shown above delivery.
 *
 * @param WC_Cart $cart Cart.
 * @return float
 */
function thrives_cart_subtotal_amount( $cart ) {
	$amount = (float) $cart->get_subtotal();
	if ( $cart->display_prices_including_tax() ) {
		$amount += (float) $cart->get_subtotal_tax();
	}

	return $amount;
}

/**
 * One summary row.
 *
 * @param string $label Row label.
 * @param string $value Display value.
 * @param string $extra Optional value class.
 * @return void
 */
function thrives_cart_line( $label, $value, $extra = '' ) {
	?>
	<div class="thrives-cart__line">
		<span class="thrives-cart__label"><?php echo esc_html( $label ); ?></span>
		<span class="thrives-cart__money<?php echo $extra ? ' ' . esc_attr( $extra ) : ''; ?>"><?php echo esc_html( $value ); ?></span>
	</div>
	<?php
}

/**
 * Full cart page, including the empty state.
 *
 * @return string
 */
function thrives_cart_html() {
	$cart  = thrives_bag_cart();
	$items = $cart ? $cart->get_cart() : array();
	$shop  = thrives_cart_shop_url();

	ob_start();
	?>
	<div class="thrives-cart e-con e-flex e-con-boxed e-parent">
		<div class="e-con-inner">
		<?php thrives_cart_head(); ?>
		<?php if ( empty( $items ) ) : ?>
			<p class="thrives-cart__empty"><?php esc_html_e( 'Your bag is empty.', 'hello-elementor-child' ); ?></p>
		<?php else : ?>
			<div class="thrives-cart__layout">
				<div class="thrives-cart__items">
					<?php
					foreach ( $items as $key => $item ) {
						$product = isset( $item['data'] ) ? $item['data'] : null;
						if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
							continue;
						}
						if ( ! apply_filters( 'woocommerce_cart_item_visible', true, $item, $key ) ) {
							continue;
						}

						$qty   = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
						$max   = (int) $product->get_max_purchase_quantity();
						$name  = thrives_bag_item_name( $product );
						$url   = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $item ) : '', $item, $key );
						$image = $product->get_image_id();
						if ( ! $image && $product->is_type( 'variation' ) ) {
							$parent = wc_get_product( $product->get_parent_id() );
							$image  = $parent ? $parent->get_image_id() : 0;
						}
						$variant = thrives_bag_variant_text( $product );
						$price   = thrives_bag_money( $product->get_price() );
						$class   = apply_filters( 'woocommerce_cart_item_class', 'cart_item', $item, $key );
						?>
						<article class="thrives-cart__item <?php echo esc_attr( $class ); ?>" data-key="<?php echo esc_attr( (string) $key ); ?>" data-qty="<?php echo esc_attr( (string) $qty ); ?>" data-max="<?php echo esc_attr( (string) $max ); ?>">
							<?php if ( $url ) : ?>
								<a class="thrives-cart__media" href="<?php echo esc_url( $url ); ?>">
							<?php else : ?>
								<div class="thrives-cart__media">
							<?php endif; ?>
								<?php
								if ( $image ) {
									echo wp_get_attachment_image(
										$image,
										'woocommerce_thumbnail',
										false,
										array(
											'class' => 'thrives-cart__img',
											'alt'   => $name,
										)
									);
								} elseif ( function_exists( 'wc_placeholder_img' ) ) {
									echo wc_placeholder_img( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								?>
							<?php if ( $url ) : ?>
								</a>
							<?php else : ?>
								</div>
							<?php endif; ?>
							<div class="thrives-cart__info">
								<div class="thrives-cart__row">
									<?php if ( $url ) : ?>
										<a class="thrives-cart__name" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a>
									<?php else : ?>
										<span class="thrives-cart__name"><?php echo esc_html( $name ); ?></span>
									<?php endif; ?>
									<?php if ( '' !== $price ) : ?>
										<span class="thrives-cart__price"><?php echo esc_html( $price ); ?></span>
									<?php endif; ?>
								</div>
								<?php if ( '' !== $variant ) : ?>
									<p class="thrives-cart__variant"><?php echo esc_html( $variant ); ?></p>
								<?php endif; ?>
								<?php do_action( 'woocommerce_after_cart_item_name', $item, $key ); ?>
								<div class="thrives-cart__controls">
									<div class="thrives-cart__qty">
										<button type="button" class="thrives-cart__step" data-bag-delta="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'hello-elementor-child' ); ?>" <?php disabled( $qty <= 1 ); ?>>−</button>
										<span class="thrives-cart__num"><?php echo esc_html( (string) $qty ); ?></span>
										<button type="button" class="thrives-cart__step" data-bag-delta="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'hello-elementor-child' ); ?>" <?php disabled( $max > 0 && $qty >= $max ); ?>>+</button>
									</div>
									<button type="button" class="thrives-cart__remove" data-bag-remove="1"><?php esc_html_e( 'Remove', 'hello-elementor-child' ); ?></button>
								</div>
							</div>
						</article>
						<?php
					}
					?>
				</div>
				<aside class="thrives-cart__summary" aria-labelledby="thrives-cart-summary">
					<h2 class="thrives-cart__summary-title" id="thrives-cart-summary"><?php esc_html_e( 'Bag summary', 'hello-elementor-child' ); ?></h2>
					<?php
					thrives_cart_line( __( 'Subtotal', 'hello-elementor-child' ), thrives_bag_money( thrives_cart_subtotal_amount( $cart ) ) );
					$discount = (float) $cart->get_discount_total();
					if ( $cart->display_prices_including_tax() ) {
						$discount += (float) $cart->get_discount_tax();
					}
					if ( $discount > 0 ) {
						thrives_cart_line( __( 'Discount', 'hello-elementor-child' ), '− ' . thrives_bag_money( $discount ) );
					}
					foreach ( $cart->get_fees() as $fee ) {
						$fee_amount = (float) $fee->amount;
						if ( $cart->display_prices_including_tax() ) {
							$fee_amount += (float) $fee->tax;
						}
						thrives_cart_line( $fee->name, thrives_bag_money( $fee_amount ) );
					}
					$delivery = thrives_cart_delivery_text( $cart );
					thrives_cart_line(
						__( 'Estimated delivery', 'hello-elementor-child' ),
						$delivery,
						__( 'Calculated at checkout', 'hello-elementor-child' ) === $delivery ? 'is-pending' : ''
					);
					?>
					<hr class="thrives-cart__rule">
					<?php thrives_cart_line( __( 'Estimated total', 'hello-elementor-child' ), thrives_bag_money( $cart->get_total( 'edit' ) ), 'is-total' ); ?>
					<?php if ( thrives_store_preview() ) : ?>
						<p class="thrives-cart__note"><?php esc_html_e( 'Sample prices and delivery fees. Tax treatment will be confirmed before launch.', 'hello-elementor-child' ); ?></p>
					<?php endif; ?>
					<a class="thrives-cart__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
						<?php esc_html_e( 'Continue to checkout', 'hello-elementor-child' ); ?>
						<?php echo thrives_cart_arrow_right(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<a class="thrives-cart__again" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'Continue shopping', 'hello-elementor-child' ); ?></a>
				</aside>
			</div>
		<?php endif; ?>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * The page already has its own title.
 *
 * @param bool $show Whether Hello Elementor prints the page title.
 * @return bool
 */
function thrives_cart_hide_page_title( $show ) {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return false;
	}

	return $show;
}
add_filter( 'hello_elementor_page_title', 'thrives_cart_hide_page_title' );

/**
 * Whether this request is the WooCommerce cart page.
 *
 * @return bool
 */
function thrives_cart_request_is_cart() {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return true;
	}

	if ( function_exists( 'wc_get_page_id' ) ) {
		$cart_id = (int) wc_get_page_id( 'cart' );
		if ( $cart_id > 0 && (int) get_queried_object_id() === $cart_id ) {
			return true;
		}
	}

	return false;
}

/**
 * Coming soon replaces the cart for visitors, so the bag template never runs.
 *
 * @param bool $excluded Whether WooCommerce should skip the coming soon screen.
 * @return bool
 */
function thrives_cart_bypass_coming_soon( $excluded ) {
	if ( thrives_cart_request_is_cart() ) {
		return true;
	}

	return $excluded;
}
add_filter( 'woocommerce_coming_soon_exclude', 'thrives_cart_bypass_coming_soon' );

/**
 * The Cart block does not load woocommerce/cart/cart.php. Swap that block.
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Block data.
 * @return string
 */
function thrives_cart_replace_block( $content, $block ) {
	if ( is_admin() || empty( $block['blockName'] ) || 'woocommerce/cart' !== $block['blockName'] ) {
		return $content;
	}

	if ( ! thrives_cart_request_is_cart() ) {
		return $content;
	}

	return thrives_cart_html();
}
add_filter( 'render_block', 'thrives_cart_replace_block', 10, 2 );

/**
 * Classic cart shortcode and any other page content on the cart page.
 *
 * @param string $content Page content.
 * @return string
 */
function thrives_cart_replace_content( $content ) {
	if ( is_admin() || ! thrives_cart_request_is_cart() ) {
		return $content;
	}

	if ( false !== strpos( $content, 'thrives-cart' ) ) {
		return $content;
	}

	if ( ! in_the_loop() ) {
		return $content;
	}

	return thrives_cart_html();
}
add_filter( 'the_content', 'thrives_cart_replace_content', 999 );
