<?php
/**
 * Checkout. Two steps, then a WooCommerce order is placed.
 */

/**
 * Posted checkout address fields.
 *
 * @return array<string, string>
 */
function thrives_checkout_posted_address() {
	return array(
		'first_name' => isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '',
		'last_name'  => isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '',
		'email'      => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'phone'      => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
		'address_1'  => isset( $_POST['address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['address_1'] ) ) : '',
		'address_2'  => isset( $_POST['address_2'] ) ? sanitize_text_field( wp_unslash( $_POST['address_2'] ) ) : '',
		'city'       => isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '',
		'state'      => isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '',
		'postcode'   => isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '',
		'country'    => isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '',
	);
}

/**
 * Leopards delivery cities as [name => name], from the Leopards Courier plugin.
 * Empty array when the API is not available (the city field then stays a text box).
 *
 * @return array<string, string>
 */
function thrives_leopards_cities() {
	static $cities = null;
	if ( null !== $cities ) {
		return $cities;
	}
	$cities = array();
	// Prefer the "Checkout City Dropdown" plugin.
	if ( function_exists( 'lcc_get_cities' ) ) {
		$cities = (array) lcc_get_cities();
		return $cities;
	}

	if ( ! class_exists( 'LCW_Operations' ) ) {
		return $cities;
	}

	$lcw  = LCW_Operations::run();
	$key  = 'lcw_cities_' . md5( $lcw->base() );
	$list = get_transient( $key );
	if ( ! is_array( $list ) ) {
		// After a failed API call, wait 10 minutes before trying again.
		if ( get_transient( 'lcw_cities_failed' ) ) {
			return $cities;
		}
		$res = $lcw->api( 'getAllCities' );
		if ( is_wp_error( $res ) ) {
			set_transient( 'lcw_cities_failed', 1, 10 * MINUTE_IN_SECONDS );
			return $cities;
		}
		$list = isset( $res['city_list'] ) ? $res['city_list'] : array();
		set_transient( $key, $list, DAY_IN_SECONDS );
	}

	foreach ( (array) $list as $c ) {
		if ( ! is_array( $c ) || empty( $c['name'] ) || empty( $c['allow_as_destination'] ) ) {
			continue;
		}
		$name = sanitize_text_field( trim( $c['name'] ) );
		if ( '' !== $name ) {
			$cities[ $name ] = $name;
		}
	}
	ksort( $cities, SORT_NATURAL | SORT_FLAG_CASE );
	return $cities;
}

/**
 * Whether a posted city is allowed (always true if the city list is unavailable).
 *
 * @param string $city City name.
 * @return bool
 */
function thrives_leopards_city_ok( $city ) {
	$cities = thrives_leopards_cities();
	return empty( $cities ) || isset( $cities[ $city ] );
}

/**
 * Push the checkout address into the WooCommerce customer and recalculate shipping.
 *
 * @param array<string, string> $address Address fields.
 * @return void
 */
function thrives_checkout_set_customer_address( $address ) {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->customer || ! WC()->cart ) {
		return;
	}

	$customer = WC()->customer;
	$country  = isset( $address['country'] ) ? (string) $address['country'] : '';
	$state    = isset( $address['state'] ) ? (string) $address['state'] : '';
	$postcode = isset( $address['postcode'] ) ? (string) $address['postcode'] : '';
	$city     = isset( $address['city'] ) ? (string) $address['city'] : '';

	$customer->set_billing_location( $country, $state, $postcode, $city );
	$customer->set_shipping_location( $country, $state, $postcode, $city );

	foreach ( array( 'first_name', 'last_name', 'address_1', 'address_2', 'phone', 'email' ) as $key ) {
		if ( ! isset( $address[ $key ] ) ) {
			continue;
		}
		$value = (string) $address[ $key ];
		$bill  = 'set_billing_' . $key;
		$ship  = 'set_shipping_' . $key;
		if ( is_callable( array( $customer, $bill ) ) ) {
			$customer->$bill( $value );
		}
		if ( 'email' !== $key && 'phone' !== $key && is_callable( array( $customer, $ship ) ) ) {
			$customer->$ship( $value );
		}
	}

	$customer->set_calculated_shipping( true );

	WC()->cart->calculate_shipping();
	thrives_checkout_ensure_shipping_method();
	WC()->cart->calculate_totals();
}

/**
 * Pick the first available rate when none is chosen yet.
 *
 * @return void
 */
function thrives_checkout_ensure_shipping_method() {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->session || ! WC()->shipping() ) {
		return;
	}

	$packages = WC()->shipping()->get_packages();
	$chosen   = WC()->session->get( 'chosen_shipping_methods' );
	if ( ! is_array( $chosen ) ) {
		$chosen = array();
	}

	$changed = false;
	foreach ( $packages as $index => $package ) {
		if ( empty( $package['rates'] ) || ! is_array( $package['rates'] ) ) {
			continue;
		}
		$current = isset( $chosen[ $index ] ) ? $chosen[ $index ] : '';
		if ( '' === $current || ! isset( $package['rates'][ $current ] ) ) {
			$chosen[ $index ] = (string) key( $package['rates'] );
			$changed          = true;
		}
	}

	if ( $changed ) {
		WC()->session->set( 'chosen_shipping_methods', $chosen );
	}
}

/**
 * Whether the cart has at least one chosen shipping rate.
 *
 * @return bool
 */
function thrives_checkout_has_shipping_rate() {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->shipping() || ! WC()->session ) {
		return false;
	}

	$packages = WC()->shipping()->get_packages();
	$chosen   = WC()->session->get( 'chosen_shipping_methods' );
	if ( ! is_array( $chosen ) ) {
		return false;
	}

	foreach ( $packages as $index => $package ) {
		if ( empty( $package['rates'] ) ) {
			continue;
		}
		$key = isset( $chosen[ $index ] ) ? $chosen[ $index ] : '';
		if ( '' !== $key && isset( $package['rates'][ $key ] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Delivery amount from WooCommerce cart shipping.
 *
 * @param WC_Cart|null $cart Cart.
 * @return float
 */
function thrives_checkout_delivery_amount( $cart = null ) {
	if ( ! $cart ) {
		$cart = function_exists( 'thrives_bag_cart' ) ? thrives_bag_cart() : null;
	}
	if ( ! $cart || ! $cart->needs_shipping() ) {
		return 0.0;
	}

	$amount = (float) $cart->get_shipping_total();
	if ( $cart->display_prices_including_tax() ) {
		$amount += (float) $cart->get_shipping_tax();
	}

	return $amount;
}

/**
 * Chosen shipping method label, or empty when unknown.
 *
 * @return string
 */
function thrives_checkout_delivery_method_label() {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->shipping() || ! WC()->session ) {
		return '';
	}

	$packages = WC()->shipping()->get_packages();
	$chosen   = WC()->session->get( 'chosen_shipping_methods' );
	if ( ! is_array( $chosen ) ) {
		return '';
	}

	$labels = array();
	foreach ( $packages as $index => $package ) {
		$key = isset( $chosen[ $index ] ) ? $chosen[ $index ] : '';
		if ( '' === $key || empty( $package['rates'][ $key ] ) ) {
			continue;
		}
		$labels[] = $package['rates'][ $key ]->get_label();
	}

	return implode( ', ', $labels );
}

/**
 * Delivery line for the review step.
 *
 * @param WC_Cart|null $cart Cart.
 * @return string
 */
function thrives_checkout_delivery_text( $cart = null ) {
	if ( ! $cart ) {
		$cart = function_exists( 'thrives_bag_cart' ) ? thrives_bag_cart() : null;
	}
	if ( ! $cart ) {
		return __( 'Calculated after address', 'hello-elementor-child' );
	}
	if ( ! $cart->needs_shipping() ) {
		return __( 'No delivery needed', 'hello-elementor-child' );
	}
	if ( method_exists( $cart, 'show_shipping' ) && ! $cart->show_shipping() ) {
		return __( 'Calculated after address', 'hello-elementor-child' );
	}
	if ( ! thrives_checkout_has_shipping_rate() ) {
		return __( 'No delivery available for this address', 'hello-elementor-child' );
	}

	$label  = thrives_checkout_delivery_method_label();
	$amount = thrives_checkout_delivery_amount( $cart );
	$money  = thrives_delivery_money( $amount );
	if ( '' === $label ) {
		return $money;
	}

	return sprintf(
		/* translators: 1: shipping method, 2: amount */
		__( '%1$s · %2$s', 'hello-elementor-child' ),
		$label,
		$money
	);
}

/**
 * Attach the chosen WooCommerce shipping rates to an order.
 *
 * @param WC_Order $order Order.
 * @return bool False when shipping is required but no rate was found.
 */
function thrives_checkout_add_shipping_to_order( $order ) {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
		return false;
	}

	if ( ! WC()->cart->needs_shipping() ) {
		return true;
	}

	if ( ! thrives_checkout_has_shipping_rate() ) {
		return false;
	}

	$packages = WC()->shipping()->get_packages();
	$chosen   = WC()->session->get( 'chosen_shipping_methods' );
	if ( ! is_array( $chosen ) ) {
		return false;
	}

	foreach ( $packages as $index => $package ) {
		$key = isset( $chosen[ $index ] ) ? $chosen[ $index ] : '';
		if ( '' === $key || empty( $package['rates'][ $key ] ) ) {
			continue;
		}

		$rate = $package['rates'][ $key ];
		$item = new WC_Order_Item_Shipping();
		$item->set_props(
			array(
				'method_title' => $rate->get_label(),
				'method_id'    => $rate->get_method_id(),
				'instance_id'  => $rate->get_instance_id(),
				'total'        => wc_format_decimal( $rate->get_cost() ),
				'taxes'        => $rate->get_taxes(),
			)
		);

		foreach ( $rate->get_meta_data() as $meta_key => $meta_value ) {
			$item->add_meta_data( $meta_key, $meta_value, true );
		}

		$order->add_item( $item );
	}

	return true;
}

/**
 * Left-pointing arrow for the return links.
 *
 * @return string
 */
function thrives_checkout_arrow_left() {
	return '<svg viewBox="0 0 14 10" width="14" height="10" aria-hidden="true" focusable="false"><path d="M14 5H2M5.8 1.2 1.8 5l4 3.8" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
}

/**
 * Payment gateways WooCommerce reports as enabled for the current cart and address.
 *
 * @return array<string, WC_Payment_Gateway> Keyed by gateway id.
 */
function thrives_checkout_payment_gateways() {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->payment_gateways() ) {
		return array();
	}

	return WC()->payment_gateways()->get_available_payment_gateways();
}

/**
 * Store phone number used for the [contact Number] placeholder.
 *
 * @return string
 */
function thrives_contact_phone() {
	return '+923232910708';
}

/**
 * Bank transfer instructions as HTML, with [contact Number] turned into a phone link.
 *
 * @param string $instructions Saved instructions text.
 * @param string $link_style   Optional inline style for the link (emails).
 * @return string
 */
function thrives_bacs_instructions_html( $instructions, $link_style = '' ) {
	$html  = nl2br( wp_kses_post( $instructions ) );
	$phone = thrives_contact_phone();
	$link  = '<a href="' . esc_attr( 'tel:' . $phone ) . '"' . ( '' !== $link_style ? ' style="' . esc_attr( $link_style ) . '"' : '' ) . '>' . esc_html( $phone ) . '</a>';

	return (string) preg_replace( '/\[\s*contact\s*number\s*\]/i', $link, $html );
}

/**
 * Bank account details from WooCommerce → Settings → Payments → Direct bank transfer.
 * Rendered inside the bank transfer option; shown only while that option is selected.
 *
 * @return void
 */
function thrives_checkout_bank_details_html( $wrap_class = 'thrives-checkout__bank' ) {
	$accounts = get_option( 'woocommerce_bacs_accounts', array() );
	if ( ! is_array( $accounts ) ) {
		$accounts = array();
	}

	// "Instructions" from the saved Direct bank transfer settings.
	// Read the saved option directly so it also works on the thank-you page.
	$bacs_settings = get_option( 'woocommerce_bacs_settings', array() );
	$instructions  = is_array( $bacs_settings ) && isset( $bacs_settings['instructions'] ) ? (string) $bacs_settings['instructions'] : '';

	if ( empty( $accounts ) && '' === trim( $instructions ) ) {
		return;
	}

	$fields = array(
		'account_name'   => __( 'Account name', 'hello-elementor-child' ),
		'bank_name'      => __( 'Bank', 'hello-elementor-child' ),
		'account_number' => __( 'Account number', 'hello-elementor-child' ),
		'sort_code'      => __( 'Sort code', 'hello-elementor-child' ),
		'iban'           => __( 'IBAN', 'hello-elementor-child' ),
		'bic'            => __( 'BIC / SWIFT', 'hello-elementor-child' ),
	);

	echo '<span class="' . esc_attr( $wrap_class ) . '">';
	if ( '' !== trim( $instructions ) ) {
		echo '<span class="thrives-checkout__bank-heading">' . esc_html__( 'Important Payment Instructions', 'hello-elementor-child' ) . '</span>';
		echo '<span class="thrives-checkout__bank-instructions">' . thrives_bacs_instructions_html( $instructions ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	foreach ( $accounts as $account ) {
		if ( ! is_array( $account ) ) {
			continue;
		}
		echo '<span class="thrives-checkout__bank-account">';
		foreach ( $fields as $key => $label ) {
			if ( empty( $account[ $key ] ) ) {
				continue;
			}
			echo '<span class="thrives-checkout__bank-row"><span class="thrives-checkout__bank-label">' . esc_html( $label ) . '</span><span class="thrives-checkout__bank-value">' . esc_html( $account[ $key ] ) . '</span></span>';
		}
		echo '</span>';
	}
	echo '</span>';
}

/**
 * Bank transfer instructions and accounts for the on-hold customer email.
 * Uses inline styles because email clients ignore the theme stylesheet.
 * Prints nothing unless the order is paid by Direct bank transfer.
 *
 * @param WC_Order|mixed $order Order being emailed.
 * @return void
 */
function thrives_email_bank_details( $order ) {
	if ( ! $order instanceof WC_Order || 'bacs' !== $order->get_payment_method() ) {
		return;
	}

	$accounts      = get_option( 'woocommerce_bacs_accounts', array() );
	$accounts      = is_array( $accounts ) ? $accounts : array();
	$bacs_settings = get_option( 'woocommerce_bacs_settings', array() );
	$instructions  = is_array( $bacs_settings ) && isset( $bacs_settings['instructions'] ) ? (string) $bacs_settings['instructions'] : '';

	if ( empty( $accounts ) && '' === trim( $instructions ) ) {
		return;
	}

	$fields = array(
		'account_name'   => __( 'Account name', 'hello-elementor-child' ),
		'bank_name'      => __( 'Bank', 'hello-elementor-child' ),
		'account_number' => __( 'Account number', 'hello-elementor-child' ),
		'sort_code'      => __( 'Sort code', 'hello-elementor-child' ),
		'iban'           => __( 'IBAN', 'hello-elementor-child' ),
		'bic'            => __( 'BIC / SWIFT', 'hello-elementor-child' ),
	);

	echo '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px; border:1px solid #d4d4d4;"><tr><td style="padding:18px 20px;">';
	echo '<p style="margin:0 0 10px; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:#111111;">' . esc_html__( 'Important Payment Instructions', 'hello-elementor-child' ) . '</p>';
	if ( '' !== trim( $instructions ) ) {
		echo '<p style="margin:0 0 14px; font-size:14px; line-height:165%; color:#333333;">' . thrives_bacs_instructions_html( $instructions, 'color:#111111; font-weight:700; text-decoration:underline;' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	foreach ( $accounts as $account ) {
		if ( ! is_array( $account ) ) {
			continue;
		}
		echo '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 12px;">';
		foreach ( $fields as $key => $label ) {
			if ( empty( $account[ $key ] ) ) {
				continue;
			}
			echo '<tr><td style="padding:5px 0; width:40%; font-size:13px; color:#6b6b6b;">' . esc_html( $label ) . '</td><td style="padding:5px 0; font-size:13px; font-weight:700; color:#111111;">' . esc_html( $account[ $key ] ) . '</td></tr>';
		}
		echo '</table>';
	}
	echo '</td></tr></table>';
}

/**
 * Whether this request is the checkout page itself.
 *
 * @return bool
 */
function thrives_checkout_request_is_checkout() {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return false;
	}

	if ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) {
		return false;
	}

	if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) ) {
		return false;
	}

	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return true;
	}

	if ( function_exists( 'wc_get_page_id' ) ) {
		$checkout_id = (int) wc_get_page_id( 'checkout' );
		if ( $checkout_id > 0 && (int) get_queried_object_id() === $checkout_id ) {
			return true;
		}
	}

	return false;
}

/**
 * Coming soon replaces checkout for visitors, so this template never runs.
 *
 * @param bool $excluded Whether WooCommerce should skip the coming soon screen.
 * @return bool
 */
function thrives_checkout_bypass_coming_soon( $excluded ) {
	if ( thrives_checkout_request_is_checkout() || ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) {
		return true;
	}

	return $excluded;
}
add_filter( 'woocommerce_coming_soon_exclude', 'thrives_checkout_bypass_coming_soon' );

/**
 * The page already has its own title.
 *
 * @param bool $show Whether Hello Elementor prints the page title.
 * @return bool
 */
function thrives_checkout_hide_page_title( $show ) {
	if ( thrives_checkout_request_is_checkout() || ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) {
		return false;
	}

	return $show;
}
add_filter( 'hello_elementor_page_title', 'thrives_checkout_hide_page_title' );

/**
 * Saved billing value, when the customer session has one.
 *
 * @param string $field Billing field without the billing_ prefix.
 * @return string
 */
function thrives_checkout_value( $field ) {
	if ( ! function_exists( 'WC' ) ) {
		return '';
	}

	$wc = WC();
	if ( ! $wc || ! isset( $wc->customer ) || ! $wc->customer ) {
		return '';
	}

	$method = 'get_billing_' . $field;
	if ( ! is_callable( array( $wc->customer, $method ) ) ) {
		return '';
	}

	return (string) $wc->customer->$method();
}

/**
 * Countries for the address select.
 *
 * @return array<string, string>
 */
function thrives_checkout_countries() {
	if ( function_exists( 'WC' ) ) {
		$wc = WC();
		if ( $wc && isset( $wc->countries ) && $wc->countries ) {
			$countries = $wc->countries->get_allowed_countries();
			if ( ! empty( $countries ) ) {
				return $countries;
			}
		}
	}

	return array( 'PK' => 'Pakistan' );
}

/**
 * Subtotal, discount, fees, WooCommerce delivery, and preview total.
 *
 * @param WC_Cart $cart Cart.
 * @return array<string, float|bool>
 */
function thrives_checkout_totals( $cart ) {
	$subtotal = thrives_cart_subtotal_amount( $cart );
	$discount = (float) $cart->get_discount_total();
	if ( $cart->display_prices_including_tax() ) {
		$discount += (float) $cart->get_discount_tax();
	}

	$fees = 0.0;
	foreach ( $cart->get_fees() as $fee ) {
		$fees += (float) $fee->amount;
		if ( $cart->display_prices_including_tax() ) {
			$fees += (float) $fee->tax;
		}
	}

	$pending  = $cart->needs_shipping() && method_exists( $cart, 'show_shipping' ) && ! $cart->show_shipping();
	$delivery = $pending ? 0.0 : thrives_checkout_delivery_amount( $cart );
	$total    = max( 0, $subtotal - $discount + $fees + $delivery );

	return array(
		'subtotal'         => $subtotal,
		'discount'         => $discount,
		'fees'             => $fees,
		'delivery'         => $delivery,
		'delivery_pending' => $pending,
		'total'            => $total,
	);
}

/**
 * One product row in the preview summary.
 *
 * @param string   $key  Cart item key.
 * @param array    $item Cart item.
 * @param WC_Cart  $cart Cart.
 * @return void
 */
function thrives_checkout_item( $key, $item, $cart ) {
	$product = isset( $item['data'] ) ? $item['data'] : null;
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}

	if ( ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $item, $key ) ) {
		return;
	}

	$qty   = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
	$name  = thrives_bag_item_name( $product );
	$url   = $product->is_visible() ? $product->get_permalink( $item ) : '';
	$image = $product->get_image_id();
	if ( ! $image && $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		$image  = $parent ? $parent->get_image_id() : 0;
	}

	$line = isset( $item['line_subtotal'] ) ? (float) $item['line_subtotal'] : ( (float) $product->get_price() * $qty );
	if ( $cart->display_prices_including_tax() && isset( $item['line_subtotal_tax'] ) ) {
		$line += (float) $item['line_subtotal_tax'];
	}

	$variant = thrives_bag_variant_text( $product );
	?>
	<article class="thrives-checkout__item">
		<?php if ( $url ) : ?>
			<a class="thrives-checkout__media" href="<?php echo esc_url( $url ); ?>">
		<?php else : ?>
			<div class="thrives-checkout__media">
		<?php endif; ?>
			<?php
			if ( $image ) {
				echo wp_get_attachment_image(
					$image,
					'woocommerce_thumbnail',
					false,
					array(
						'class' => 'thrives-checkout__img',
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
		<div class="thrives-checkout__info">
			<div class="thrives-checkout__row">
				<?php if ( $url ) : ?>
					<a class="thrives-checkout__name" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a>
				<?php else : ?>
					<span class="thrives-checkout__name"><?php echo esc_html( $name ); ?></span>
				<?php endif; ?>
				<span class="thrives-checkout__price"><?php echo esc_html( thrives_bag_money( $line ) ); ?></span>
			</div>
			<?php if ( '' !== $variant ) : ?>
				<p class="thrives-checkout__variant"><?php echo esc_html( $variant ); ?></p>
			<?php endif; ?>
			<p class="thrives-checkout__qty"><?php echo esc_html( sprintf( /* translators: %d: quantity */ __( 'Qty: %d', 'hello-elementor-child' ), $qty ) ); ?></p>
		</div>
	</article>
	<?php
}

/**
 * Order summary card.
 *
 * @return string
 */
function thrives_checkout_summary_html() {
	$cart  = thrives_bag_cart();
	$items = $cart ? $cart->get_cart() : array();

	ob_start();
	?>
	<aside class="thrives-checkout__summary" aria-labelledby="thrives-checkout-summary">
		<h2 class="thrives-checkout__summary-title" id="thrives-checkout-summary"><?php echo esc_html( thrives_store_preview() ? __( 'Your preview', 'hello-elementor-child' ) : __( 'Order summary', 'hello-elementor-child' ) ); ?></h2>
		<?php if ( $cart && ! empty( $items ) ) : ?>
			<div class="thrives-checkout__items">
				<?php
				foreach ( $items as $key => $item ) {
					thrives_checkout_item( $key, $item, $cart );
				}
				?>
			</div>
			<?php
			$totals = thrives_checkout_totals( $cart );
			?>
			<div class="thrives-checkout__totals">
				<div class="thrives-checkout__line">
					<span><?php esc_html_e( 'Subtotal', 'hello-elementor-child' ); ?></span>
					<span><?php echo esc_html( thrives_bag_money( $totals['subtotal'] ) ); ?></span>
				</div>
				<?php if ( $totals['discount'] > 0 ) : ?>
					<div class="thrives-checkout__line">
						<span><?php esc_html_e( 'Discount', 'hello-elementor-child' ); ?></span>
						<span><?php echo esc_html( '− ' . thrives_bag_money( $totals['discount'] ) ); ?></span>
					</div>
				<?php endif; ?>
				<?php foreach ( $cart->get_fees() as $fee ) : ?>
					<?php
					$fee_amount = (float) $fee->amount;
					if ( $cart->display_prices_including_tax() ) {
						$fee_amount += (float) $fee->tax;
					}
					?>
					<div class="thrives-checkout__line">
						<span><?php echo esc_html( $fee->name ); ?></span>
						<span><?php echo esc_html( thrives_bag_money( $fee_amount ) ); ?></span>
					</div>
				<?php endforeach; ?>
				<div class="thrives-checkout__line">
					<span><?php esc_html_e( 'Delivery', 'hello-elementor-child' ); ?></span>
					<span><?php echo esc_html( ! empty( $totals['delivery_pending'] ) ? __( 'Calculated after address', 'hello-elementor-child' ) : thrives_delivery_money( $totals['delivery'] ) ); ?></span>
				</div>
				<hr class="thrives-checkout__rule">
				<div class="thrives-checkout__line is-total">
					<span><?php echo esc_html( thrives_store_preview() ? __( 'Preview total', 'hello-elementor-child' ) : __( 'Order total', 'hello-elementor-child' ) ); ?></span>
					<span><?php echo esc_html( thrives_bag_money( $totals['total'] ) ); ?></span>
				</div>
			</div>
		<?php endif; ?>
		<p class="thrives-checkout__note"><?php esc_html_e( 'Delivery is calculated from your WooCommerce shipping rates once the address is entered.', 'hello-elementor-child' ); ?></p>
		<?php
		$code_label = thrives_store_preview()
			? __( 'Preview code', 'hello-elementor-child' )
			: __( 'Coupon code', 'hello-elementor-child' );
		$code_toggle = thrives_store_preview()
			? __( 'Have a preview code?', 'hello-elementor-child' )
			: __( 'Have a coupon code?', 'hello-elementor-child' );
		?>
		<div class="thrives-checkout__code">
			<button type="button" class="thrives-checkout__code-toggle"><?php echo esc_html( $code_toggle ); ?></button>
			<form class="thrives-checkout__code-form" hidden>
				<label class="screen-reader-text" for="thrives-preview-code"><?php echo esc_html( $code_label ); ?></label>
				<input id="thrives-preview-code" type="text" name="preview_code" autocomplete="off" placeholder="<?php echo esc_attr( $code_label ); ?>">
				<button type="submit"><?php esc_html_e( 'Apply', 'hello-elementor-child' ); ?></button>
				<p class="thrives-checkout__code-msg" role="status"></p>
			</form>
		</div>
	</aside>
	<?php
	return trim( ob_get_clean() );
}

/**
 * One labeled control.
 *
 * @param string $id          Input id.
 * @param string $label       Visible label.
 * @param string $control     Input or select markup.
 * @param string $class       Extra field class.
 * @return void
 */
function thrives_checkout_field( $id, $label, $control, $class = '' ) {
	?>
	<div class="thrives-checkout__field<?php echo $class ? ' ' . esc_attr( $class ) : ''; ?>">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php echo $control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<span class="thrives-checkout__error"></span>
	</div>
	<?php
}

/**
 * Order on the thank-you endpoint, when the key matches.
 *
 * @return WC_Order|null
 */
function thrives_thanks_order() {
	if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() || ! function_exists( 'wc_get_order' ) ) {
		return null;
	}

	global $wp;
	$order_id = isset( $wp->query_vars['order-received'] ) ? absint( $wp->query_vars['order-received'] ) : 0;
	$order    = $order_id ? wc_get_order( $order_id ) : false;
	if ( ! $order instanceof WC_Order ) {
		return null;
	}

	$key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
	if ( '' === $key || ! hash_equals( $order->get_order_key(), $key ) ) {
		return null;
	}

	return $order;
}

/**
 * Real confirmation lines for one order.
 *
 * @param WC_Order|null $order Placed order.
 * @return array<string, string>
 */
function thrives_thanks_details( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return array(
			'kicker' => '',
			'note'   => __( 'We could not find that order.', 'hello-elementor-child' ),
			'meta'   => '',
		);
	}

	$count = (int) $order->get_item_count();
	$meta  = sprintf(
		/* translators: 1: item count, 2: order total */
		_n( '%1$d item · Total %2$s', '%1$d items · Total %2$s', $count, 'hello-elementor-child' ),
		$count,
		thrives_bag_money( $order->get_total() )
	);

	if ( 'cod' === $order->get_payment_method() ) {
		$note = __( 'Your order is placed. Payment is collected on delivery.', 'hello-elementor-child' );
	} elseif ( 'bacs' === $order->get_payment_method() ) {
		$note = __( 'Your order is placed. Please transfer the total to the bank account below and quote your order number as the reference.', 'hello-elementor-child' );
	} else {
		$note = sprintf(
			/* translators: %s: payment method */
			__( 'Your order is placed. Payment: %s.', 'hello-elementor-child' ),
			$order->get_payment_method_title()
		);
	}

	return array(
		'kicker' => sprintf(
			/* translators: %s: order number */
			__( 'Order %s', 'hello-elementor-child' ),
			$order->get_order_number()
		),
		'note'   => $note,
		'meta'   => $meta,
	);
}

/**
 * One labeled fact on the confirmation.
 *
 * @param string $label Visible label.
 * @param string $value Escaped or trusted HTML.
 * @return void
 */
function thrives_thanks_fact( $label, $value ) {
	if ( '' === trim( wp_strip_all_tags( $value ) ) ) {
		return;
	}
	?>
	<div>
		<dt><?php echo esc_html( $label ); ?></dt>
		<dd><?php echo esc_html( $value ); ?></dd>
	</div>
	<?php
}

/**
 * Plain order lines in the centered confirmation. No summary card.
 *
 * @param WC_Order $order Placed order.
 * @return void
 */
function thrives_thanks_sheet( $order ) {
	$incl     = $order->get_prices_include_tax();
	$created  = $order->get_date_created();
	$placed   = $created ? wc_format_datetime( $created ) : '';
	$address  = $order->get_formatted_shipping_address();
	if ( ! $address ) {
		$address = $order->get_formatted_billing_address();
	}
	$address  = preg_replace( '/<br\s*\/?>/i', ', ', (string) $address );
	$address  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $address ) ) );
	$discount = (float) $order->get_discount_total();
	$shipping = (float) $order->get_shipping_total();
	if ( $incl ) {
		$discount += (float) $order->get_discount_tax();
		$shipping += (float) $order->get_shipping_tax();
	}
	?>
	<dl class="thrives-thanks__lines">
		<?php
		thrives_thanks_fact( __( 'Placed', 'hello-elementor-child' ), $placed );
		thrives_thanks_fact( __( 'Email', 'hello-elementor-child' ), $order->get_billing_email() );
		thrives_thanks_fact( __( 'Phone', 'hello-elementor-child' ), $order->get_billing_phone() );
		thrives_thanks_fact( __( 'Payment', 'hello-elementor-child' ), $order->get_payment_method_title() );
		thrives_thanks_fact( __( 'Ship to', 'hello-elementor-child' ), $address );
		if ( $order->get_customer_note() ) {
			thrives_thanks_fact( __( 'Note', 'hello-elementor-child' ), $order->get_customer_note() );
		}
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$name    = $product ? thrives_bag_item_name( $product ) : $item->get_name();
			$variant = $product ? thrives_bag_variant_text( $product ) : '';
			if ( function_exists( 'thrives_personal_order_text' ) ) {
				$variant = thrives_personal_join( $variant, thrives_personal_order_text( $item ) );
			}
			$qty     = max( 1, (int) $item->get_quantity() );
			$line    = (float) $order->get_line_subtotal( $item, $incl );
			$detail  = sprintf(
				/* translators: 1: quantity, 2: line price */
				__( 'Qty %1$d · %2$s', 'hello-elementor-child' ),
				$qty,
				thrives_bag_money( $line )
			);
			if ( '' !== $variant ) {
				$detail = $variant . ' · ' . $detail;
			}
			thrives_thanks_fact( $name, $detail );
		}
		if ( $discount > 0 ) {
			thrives_thanks_fact( __( 'Discount', 'hello-elementor-child' ), '− ' . thrives_bag_money( $discount ) );
		}
		foreach ( $order->get_fees() as $fee ) {
			$fee_amount = (float) $fee->get_total();
			if ( $incl ) {
				$fee_amount += (float) $fee->get_total_tax();
			}
			thrives_thanks_fact( $fee->get_name(), thrives_bag_money( $fee_amount ) );
		}
		if ( $shipping > 0 || ! empty( $order->get_shipping_methods() ) ) {
			thrives_thanks_fact( __( 'Delivery', 'hello-elementor-child' ), thrives_delivery_money( $shipping ) );
		}
		if ( ! $incl && (float) $order->get_total_tax() > 0 ) {
			thrives_thanks_fact( __( 'Tax', 'hello-elementor-child' ), thrives_bag_money( $order->get_total_tax() ) );
		}
		?>
	</dl>
	<?php
}

/**
 * Centered confirmation. Preview copy in the design is replaced with the order.
 *
 * @param WC_Order|null $order Placed order, or null until checkout returns one.
 * @return string
 */
function thrives_thanks_markup( $order ) {
	$details = thrives_thanks_details( $order );
	$shop    = function_exists( 'thrives_cart_shop_url' ) ? thrives_cart_shop_url() : home_url( '/' );

	ob_start();
	?>
	<div class="thrives-thanks">
		<span class="thrives-thanks__mark" aria-hidden="true">
			<svg viewBox="0 0 62 62" width="62" height="62" fill="none" focusable="false">
				<path d="M25.8338 40.32C25.8338 40.06 25.7838 39.93 25.6838 39.93L24.9938 40.26C24.9938 40.12 24.9138 40.02 24.7538 39.96L24.5138 39.93C24.3537 39.93 24.1537 40 23.9138 40.14C23.8738 40.04 23.8238 39.94 23.7637 39.84C23.7038 39.74 23.6537 39.65 23.6137 39.57C23.3537 39.07 23.0938 38.52 22.8338 37.92C22.5938 37.3 22.3637 36.71 22.1437 36.15C21.9438 35.59 21.7838 35.15 21.6637 34.83C21.5837 34.57 21.4937 34.18 21.3938 33.66C21.2937 33.14 21.1937 32.48 21.0938 31.68C21.3137 31.82 21.4838 31.89 21.6038 31.89C21.7438 31.89 21.8737 31.68 21.9937 31.26C22.0538 31.34 22.1638 31.38 22.3238 31.38C22.4438 31.38 22.5338 31.34 22.5938 31.26L23.0738 30.54L23.6137 30.72H23.6438C23.6838 30.72 23.7238 30.7 23.7637 30.66C23.8038 30.62 23.8638 30.58 23.9438 30.54C24.1038 30.44 24.2238 30.39 24.3038 30.39L24.3938 30.42C24.8938 30.66 25.2138 31.1 25.3538 31.74C25.7138 33.26 26.0738 34.02 26.4338 34.02C26.7938 34.02 27.2138 33.64 27.6938 32.88C27.9338 32.5 28.1738 32.06 28.4138 31.56C28.6738 31.06 28.9338 30.5 29.1938 29.88C29.2338 30.12 29.2738 30.24 29.3138 30.24C29.4137 30.24 29.5838 29.99 29.8238 29.49C30.0838 28.99 30.4937 28.3 31.0538 27.42C31.3737 26.88 31.7738 26.27 32.2537 25.59C32.7537 24.91 33.2838 24.21 33.8438 23.49C34.4037 22.77 34.9438 22.09 35.4638 21.45C36.0038 20.81 36.4838 20.26 36.9038 19.8C37.3238 19.34 37.6338 19.04 37.8338 18.9C38.5938 18.38 39.1938 17.88 39.6338 17.4C39.6138 17.54 39.5838 17.67 39.5438 17.79C39.5238 17.89 39.5138 17.96 39.5138 18C39.5138 18.08 39.5538 18.12 39.6338 18.12L40.4738 17.7V17.82C40.4738 17.98 40.5138 18.06 40.5938 18.06C40.6538 18.06 40.7738 17.97 40.9538 17.79C41.1338 17.61 41.2338 17.48 41.2538 17.4L41.1938 17.82L42.2138 17.22L41.9738 17.76C42.2938 17.54 42.5238 17.43 42.6638 17.43C42.7438 17.43 42.8038 17.48 42.8438 17.58C42.8838 17.66 42.9038 17.74 42.9038 17.82C42.9038 17.94 42.8538 18.08 42.7538 18.24C42.6538 18.4 42.5238 18.59 42.3638 18.81C42.2438 18.97 42.0438 19.21 41.7638 19.53C41.5038 19.83 41.1038 20.28 40.5638 20.88C40.0238 21.46 39.3038 22.27 38.4038 23.31C38.1638 23.57 37.7938 24.03 37.2938 24.69C36.7938 25.33 36.2238 26.08 35.5838 26.94C34.9638 27.78 34.3438 28.63 33.7238 29.49C33.1038 30.35 32.5538 31.13 32.0738 31.83C31.5938 32.51 31.2537 33.02 31.0538 33.36L29.1938 36.51C28.7938 37.19 28.4638 37.75 28.2038 38.19C27.9438 38.61 27.7438 38.9 27.6038 39.06C27.3038 39.42 26.9738 39.74 26.6138 40.02L26.3438 39.87L26.1038 40.02L25.8338 40.32Z" fill="black" />
				<circle cx="31" cy="31" r="30.5" stroke="#111111" />
			</svg>
		</span>
		<?php if ( '' !== $details['kicker'] ) : ?>
			<p class="thrives-thanks__kicker" data-thanks="kicker"><?php echo esc_html( $details['kicker'] ); ?></p>
		<?php else : ?>
			<p class="thrives-thanks__kicker" data-thanks="kicker" hidden></p>
		<?php endif; ?>
		<h2 class="thrives-thanks__title" tabindex="-1"><?php esc_html_e( 'Looking good.', 'hello-elementor-child' ); ?></h2>
		<p class="thrives-thanks__note" data-thanks="note"><?php echo esc_html( $details['note'] ); ?></p>
		<?php if ( '' !== $details['meta'] ) : ?>
			<p class="thrives-thanks__meta" data-thanks="meta"><?php echo esc_html( $details['meta'] ); ?></p>
		<?php else : ?>
			<p class="thrives-thanks__meta" data-thanks="meta" hidden></p>
		<?php endif; ?>
		<?php
		if ( $order instanceof WC_Order ) {
			thrives_thanks_sheet( $order );
		}
		if ( $order instanceof WC_Order && 'bacs' === $order->get_payment_method() ) {
			?>
			<div class="thrives-thanks__bank">
				<p class="thrives-thanks__bank-title"><?php esc_html_e( 'Bank transfer details', 'hello-elementor-child' ); ?></p>
				<?php thrives_checkout_bank_details_html( 'thrives-thanks__bank-accounts' ); ?>
			</div>
			<?php
		}
		?>
		<a class="thrives-thanks__back" href="<?php echo esc_url( $shop ); ?>">
			<?php esc_html_e( 'Back to the collection', 'hello-elementor-child' ); ?>
			<svg viewBox="0 0 12 12" width="12" height="12" aria-hidden="true" focusable="false"><path d="M8.5 8.5V3.5H3.5M8.5 3.5 3.5 8.5" fill="none" stroke="currentColor" stroke-linecap="round" /></svg>
		</a>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * Thank-you page under the same checkout heading as the design.
 *
 * @return string
 */
function thrives_thanks_page_html() {
	$bag = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );

	ob_start();
	?>
	<div class="thrives-checkout e-con e-flex e-con-boxed e-parent" data-step="done">
		<div class="e-con-inner">
			<a class="thrives-checkout__return" href="<?php echo esc_url( $bag ); ?>">
				<?php echo thrives_checkout_arrow_left(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php esc_html_e( 'Return to bag', 'hello-elementor-child' ); ?>
			</a>
			<h1 class="thrives-checkout__title"><?php esc_html_e( 'Checkout', 'hello-elementor-child' ); ?></h1>
			<?php echo thrives_thanks_markup( thrives_thanks_order() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * Full checkout page.
 *
 * @return string
 */
function thrives_checkout_html() {
	$cart    = thrives_bag_cart();
	$items   = $cart ? $cart->get_cart() : array();
	$bag     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
	$shop    = function_exists( 'thrives_cart_shop_url' ) ? thrives_cart_shop_url() : home_url( '/' );
	$country = thrives_checkout_value( 'country' );
	if ( '' === $country ) {
		$country = 'PK';
	}

	$email = thrives_checkout_value( 'email' );
	if ( '' === $email && is_user_logged_in() ) {
		$user = wp_get_current_user();
		$email = $user ? (string) $user->user_email : '';
	}

	$delivery_text = thrives_checkout_delivery_text( $cart );

	ob_start();
	?>
	<div class="thrives-checkout e-con e-flex e-con-boxed e-parent" data-step="1" data-delivery="<?php echo esc_attr( $delivery_text ); ?>">
		<div class="e-con-inner">
		<a class="thrives-checkout__return" href="<?php echo esc_url( $bag ); ?>">
			<?php echo thrives_checkout_arrow_left(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php esc_html_e( 'Return to bag', 'hello-elementor-child' ); ?>
		</a>
		<?php if ( empty( $items ) ) : ?>
			<h1 class="thrives-checkout__title"><?php esc_html_e( 'Checkout', 'hello-elementor-child' ); ?></h1>
			<p class="thrives-checkout__empty"><?php esc_html_e( 'Your bag is empty.', 'hello-elementor-child' ); ?></p>
		<?php else : ?>
			<div class="thrives-checkout__layout">
				<div class="thrives-checkout__main">
					<h1 class="thrives-checkout__title"><?php esc_html_e( 'Checkout', 'hello-elementor-child' ); ?></h1>
					<nav class="thrives-checkout__steps" aria-label="<?php esc_attr_e( 'Checkout steps', 'hello-elementor-child' ); ?>">
						<button type="button" class="thrives-checkout__step is-active" data-checkout-step="1" aria-current="step"><?php esc_html_e( '01 / Details', 'hello-elementor-child' ); ?></button>
						<button type="button" class="thrives-checkout__step" data-checkout-step="2"><?php esc_html_e( '02 / Delivery', 'hello-elementor-child' ); ?></button>
					</nav>

					<form class="thrives-checkout__details" novalidate>
						<h2 class="thrives-checkout__section"><?php esc_html_e( 'Contact & address', 'hello-elementor-child' ); ?></h2>
						<?php
						thrives_checkout_field(
							'thrives-email',
							__( 'Email address', 'hello-elementor-child' ),
							'<input id="thrives-email" name="email" type="email" autocomplete="email" placeholder="you@example.com" value="' . esc_attr( $email ) . '" required>'
						);
						?>
						<div class="thrives-checkout__pair">
							<?php
							thrives_checkout_field(
								'thrives-first',
								__( 'First name', 'hello-elementor-child' ),
								'<input id="thrives-first" name="first_name" type="text" autocomplete="given-name" value="' . esc_attr( thrives_checkout_value( 'first_name' ) ) . '" required>'
							);
							thrives_checkout_field(
								'thrives-last',
								__( 'Last name', 'hello-elementor-child' ),
								'<input id="thrives-last" name="last_name" type="text" autocomplete="family-name" value="' . esc_attr( thrives_checkout_value( 'last_name' ) ) . '" required>'
							);
							?>
						</div>
						<?php
						thrives_checkout_field(
							'thrives-street',
							__( 'Street address', 'hello-elementor-child' ),
							'<input id="thrives-street" name="address_1" type="text" autocomplete="address-line1" value="' . esc_attr( thrives_checkout_value( 'address_1' ) ) . '" required>'
						);
						thrives_checkout_field(
							'thrives-apt',
							__( 'Apartment, suite, etc. (optional)', 'hello-elementor-child' ),
							'<input id="thrives-apt" name="address_2" type="text" autocomplete="address-line2" value="' . esc_attr( thrives_checkout_value( 'address_2' ) ) . '">'
						);
						?>
						<div class="thrives-checkout__pair">
							<?php
							$options = '';
							foreach ( thrives_checkout_countries() as $code => $label ) {
								$options .= '<option value="' . esc_attr( $code ) . '"' . selected( $country, $code, false ) . '>' . esc_html( $label ) . '</option>';
							}
							thrives_checkout_field(
								'thrives-country',
								__( 'Country', 'hello-elementor-child' ),
								'<select id="thrives-country" name="country" autocomplete="country">' . $options . '</select>',
								'is-select'
							);
							// City: Leopards delivery cities when available, otherwise a normal text box.
							$lcw_cities = thrives_leopards_cities();
							if ( $lcw_cities ) {
								$saved_city   = thrives_checkout_value( 'city' );
								$city_options = '<option value="">' . esc_html__( 'Select your city', 'hello-elementor-child' ) . '</option>';
								foreach ( $lcw_cities as $city_name ) {
									$city_options .= '<option value="' . esc_attr( $city_name ) . '"' . selected( $saved_city, $city_name, false ) . '>' . esc_html( $city_name ) . '</option>';
								}
								thrives_checkout_field(
									'thrives-city',
									__( 'City', 'hello-elementor-child' ),
									'<select id="thrives-city" name="city" autocomplete="address-level2" required>' . $city_options . '</select>',
									'is-select'
								);
							} else {
								thrives_checkout_field(
									'thrives-city',
									__( 'City', 'hello-elementor-child' ),
									'<input id="thrives-city" name="city" type="text" autocomplete="address-level2" value="' . esc_attr( thrives_checkout_value( 'city' ) ) . '" required>'
								);
							}
							?>
						</div>
						<div class="thrives-checkout__pair">
							<?php
							thrives_checkout_field(
								'thrives-postcode',
								__( 'Postal code', 'hello-elementor-child' ),
								'<input id="thrives-postcode" name="postcode" type="text" inputmode="numeric" autocomplete="postal-code" placeholder="' . esc_attr__( '5 digits', 'hello-elementor-child' ) . '" value="' . esc_attr( thrives_checkout_value( 'postcode' ) ) . '" required>'
							);
							thrives_checkout_field(
								'thrives-phone',
								__( 'Phone number', 'hello-elementor-child' ),
								'<input id="thrives-phone" name="phone" type="tel" autocomplete="tel" placeholder="03XX XXXXXXX" value="' . esc_attr( thrives_checkout_value( 'phone' ) ) . '" required>'
							);
							?>
						</div>
						<button type="submit" class="thrives-checkout__next">
							<?php esc_html_e( 'Continue to delivery', 'hello-elementor-child' ); ?>
							<?php echo thrives_cart_arrow_right(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					</form>

					<div class="thrives-checkout__review" hidden>
						<h2 class="thrives-checkout__section"><?php echo esc_html( thrives_store_preview() ? __( 'Review your preview', 'hello-elementor-child' ) : __( 'Review your order', 'hello-elementor-child' ) ); ?></h2>
						<div class="thrives-checkout__recap">
							<div class="thrives-checkout__recap-row">
								<p class="thrives-checkout__kicker"><?php esc_html_e( 'Contact', 'hello-elementor-child' ); ?></p>
								<p class="thrives-checkout__value" data-review="contact"></p>
							</div>
							<div class="thrives-checkout__recap-row">
								<p class="thrives-checkout__kicker"><?php esc_html_e( 'Deliver to', 'hello-elementor-child' ); ?></p>
								<p class="thrives-checkout__value" data-review="address"></p>
							</div>
							<div class="thrives-checkout__recap-row">
								<p class="thrives-checkout__kicker"><?php esc_html_e( 'Delivery', 'hello-elementor-child' ); ?></p>
								<p class="thrives-checkout__value" data-review="delivery"><?php echo esc_html( $delivery_text ); ?></p>
							</div>
						</div>
						<div class="thrives-checkout__pay">
							<p class="thrives-checkout__kicker"><?php esc_html_e( 'Payment', 'hello-elementor-child' ); ?></p>
							<?php
							$pay_gateways = thrives_checkout_payment_gateways();
							if ( empty( $pay_gateways ) ) :
								?>
								<p class="thrives-checkout__pay-title"><?php esc_html_e( 'No payment method is available for this address.', 'hello-elementor-child' ); ?></p>
								<?php
							else :
								$pay_first = true;
								foreach ( $pay_gateways as $pay_id => $pay_gateway ) :
									?>
									<label class="thrives-checkout__pay-option">
										<input type="radio" name="payment_method" value="<?php echo esc_attr( $pay_id ); ?>"<?php checked( $pay_first ); ?>>
										<span class="thrives-checkout__pay-title"><?php echo esc_html( $pay_gateway->get_title() ); ?></span>
										<?php if ( $pay_gateway->get_description() ) : ?>
											<span class="thrives-checkout__pay-copy"><?php echo esc_html( wp_strip_all_tags( $pay_gateway->get_description() ) ); ?></span>
										<?php endif; ?>
										<?php
										if ( 'bacs' === $pay_id ) {
											thrives_checkout_bank_details_html();
										}
										?>
									</label>
									<?php
									$pay_first = false;
								endforeach;
							endif;
							?>
						</div>
						<div class="thrives-checkout__confirm">
							<label class="thrives-checkout__promise" for="thrives-preview-confirm">
								<input id="thrives-preview-confirm" type="checkbox" name="preview_confirm">
								<span><?php esc_html_e( 'I confirm this address and want to place the order.', 'hello-elementor-child' ); ?></span>
							</label>
							<span class="thrives-checkout__error thrives-checkout__confirm-error"></span>
						</div>
						<div class="thrives-checkout__actions">
							<button type="button" class="thrives-checkout__back" data-checkout-step="1">
								<?php echo thrives_checkout_arrow_left(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php esc_html_e( 'Back to details', 'hello-elementor-child' ); ?>
							</button>
							<button type="button" class="thrives-checkout__complete">
								<?php esc_html_e( 'Place order', 'hello-elementor-child' ); ?>
								<?php echo thrives_cart_arrow_right(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>
					</div>

					<div class="thrives-checkout__done" hidden>
						<?php echo thrives_thanks_markup( null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
				<?php echo thrives_checkout_summary_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php endif; ?>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * Checkout block does not load a PHP template. Swap that block.
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Block data.
 * @return string
 */
function thrives_checkout_replace_block( $content, $block ) {
	if ( is_admin() || empty( $block['blockName'] ) || 'woocommerce/checkout' !== $block['blockName'] ) {
		return $content;
	}

	if ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) {
		return $content;
	}

	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return thrives_thanks_page_html();
	}

	if ( ! thrives_checkout_request_is_checkout() ) {
		return $content;
	}

	return thrives_checkout_html();
}
add_filter( 'render_block', 'thrives_checkout_replace_block', 10, 2 );

/**
 * Classic checkout shortcode and any other page content on checkout.
 *
 * @param string $content Page content.
 * @return string
 */
function thrives_checkout_replace_content( $content ) {
	if ( is_admin() ) {
		return $content;
	}

	if ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) {
		return $content;
	}

	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		if ( false !== strpos( $content, 'thrives-thanks' ) || ! in_the_loop() ) {
			return $content;
		}

		return thrives_thanks_page_html();
	}

	if ( ! thrives_checkout_request_is_checkout() ) {
		return $content;
	}

	if ( false !== strpos( $content, 'thrives-checkout' ) ) {
		return $content;
	}

	if ( ! in_the_loop() ) {
		return $content;
	}

	return thrives_checkout_html();
}
add_filter( 'the_content', 'thrives_checkout_replace_content', 999 );

/**
 * Step script and the preview-code request.
 *
 * @return void
 */
function thrives_checkout_assets() {
	if ( ! thrives_checkout_request_is_checkout() ) {
		return;
	}

	wp_enqueue_script(
		'thrives-checkout',
		get_stylesheet_directory_uri() . '/assets/js/thrives-checkout.js',
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);

	$preview = thrives_store_preview();
	wp_localize_script(
		'thrives-checkout',
		'thrivesCheckout',
		array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'thrives-checkout' ),
			'preview' => $preview ? 1 : 0,
			'i18n'    => array(
				'enterCode'  => $preview
					? __( 'Enter a preview code.', 'hello-elementor-child' )
					: __( 'Enter a coupon code.', 'hello-elementor-child' ),
				'badCode'    => $preview
					? __( 'That preview code could not be applied.', 'hello-elementor-child' )
					: __( 'That coupon code could not be applied.', 'hello-elementor-child' ),
				'codeApplied'=> $preview
					? __( 'Preview code applied.', 'hello-elementor-child' )
					: __( 'Coupon code applied.', 'hello-elementor-child' ),
			),
		)
	);

	// Searchable city dropdown (selectWoo ships with WooCommerce).
	if ( thrives_leopards_cities() && wp_script_is( 'selectWoo', 'registered' ) ) {
		wp_enqueue_script( 'selectWoo' );
		wp_enqueue_style( 'select2' );
		wp_add_inline_script(
			'selectWoo',
			"jQuery(function ($) {
				var city = $('#thrives-city');
				if (!city.length || city.prop('tagName') !== 'SELECT') return;
				city.selectWoo({ placeholder: 'Search your city', width: '100%' });
				// Let the theme's checkout script notice the new value.
				city.on('select2:select select2:clear', function () {
					this.dispatchEvent(new Event('input', { bubbles: true }));
					this.dispatchEvent(new Event('change', { bubbles: true }));
				});
			});"
		);
		wp_add_inline_style(
			'select2',
			'.thrives-checkout .select2-container .select2-selection--single{height:auto;min-height:44px;display:flex;align-items:center;border-radius:0}.thrives-checkout .select2-container .select2-selection__arrow{height:100%}'
		);
	}
}
add_action( 'wp_enqueue_scripts', 'thrives_checkout_assets', 30 );

/**
 * Apply a WooCommerce coupon and return the updated summary.
 *
 * @return void
 */
function thrives_checkout_apply_code() {
	check_ajax_referer( 'thrives-checkout', 'security' );

	$preview = thrives_store_preview();

	if ( ! function_exists( 'WC' ) || ! WC() ) {
		wp_send_json_error(
			array(
				'message' => $preview
					? __( 'Preview codes are not available.', 'hello-elementor-child' )
					: __( 'Coupon codes are not available.', 'hello-elementor-child' ),
			)
		);
	}

	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart ) {
		wp_send_json_error(
			array(
				'message' => $preview
					? __( 'Preview codes are not available.', 'hello-elementor-child' )
					: __( 'Coupon codes are not available.', 'hello-elementor-child' ),
			)
		);
	}

	$code = isset( $_POST['code'] ) ? wc_format_coupon_code( wp_unslash( $_POST['code'] ) ) : '';
	if ( '' === $code ) {
		wp_send_json_error(
			array(
				'message' => $preview
					? __( 'Enter a preview code.', 'hello-elementor-child' )
					: __( 'Enter a coupon code.', 'hello-elementor-child' ),
			)
		);
	}

	wc_clear_notices();
	$applied = WC()->cart->apply_coupon( $code );
	$errors  = wc_get_notices( 'error' );
	wc_clear_notices();

	if ( ! $applied ) {
		$message = $preview
			? __( 'That preview code could not be applied.', 'hello-elementor-child' )
			: __( 'That coupon code could not be applied.', 'hello-elementor-child' );
		if ( ! empty( $errors[0]['notice'] ) ) {
			$message = wp_strip_all_tags( $errors[0]['notice'] );
		}
		wp_send_json_error( array( 'message' => $message ) );
	}

	wp_send_json_success(
		array(
			'summary' => thrives_checkout_summary_html(),
			'message' => $preview
				? __( 'Preview code applied.', 'hello-elementor-child' )
				: __( 'Coupon code applied.', 'hello-elementor-child' ),
		)
	);
}
add_action( 'wp_ajax_thrives_checkout_code', 'thrives_checkout_apply_code' );
add_action( 'wp_ajax_nopriv_thrives_checkout_code', 'thrives_checkout_apply_code' );

/**
 * Recalculate WooCommerce shipping for the entered address.
 *
 * @return void
 */
function thrives_checkout_refresh_shipping() {
	check_ajax_referer( 'thrives-checkout', 'security' );

	if ( ! function_exists( 'WC' ) || ! WC() ) {
		wp_send_json_error( array( 'message' => __( 'Checkout is not available.', 'hello-elementor-child' ) ) );
	}

	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		wp_send_json_error( array( 'message' => __( 'Your bag is empty.', 'hello-elementor-child' ) ) );
	}

	$address = thrives_checkout_posted_address();
	foreach ( array( 'address_1', 'city', 'country' ) as $required ) {
		if ( '' === trim( $address[ $required ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Check the address and try again.', 'hello-elementor-child' ) ) );
		}
	}

	if ( ! thrives_leopards_city_ok( $address['city'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Please select your city from the list.', 'hello-elementor-child' ) ) );
	}

	if ( 'PK' === $address['country'] && ! preg_match( '/^\d{5}$/', $address['postcode'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Enter a 5 digit postal code.', 'hello-elementor-child' ) ) );
	}

	thrives_checkout_set_customer_address( $address );

	if ( WC()->cart->needs_shipping() && ! thrives_checkout_has_shipping_rate() ) {
		wp_send_json_error( array( 'message' => __( 'No delivery is available for this address.', 'hello-elementor-child' ) ) );
	}

	wp_send_json_success(
		array(
			'summary'  => thrives_checkout_summary_html(),
			'delivery' => thrives_checkout_delivery_text( WC()->cart ),
		)
	);
}
add_action( 'wp_ajax_thrives_checkout_shipping', 'thrives_checkout_refresh_shipping' );
add_action( 'wp_ajax_nopriv_thrives_checkout_shipping', 'thrives_checkout_refresh_shipping' );

/**
 * Create a WooCommerce order from the bag and the checkout address.
 *
 * @return void
 */
function thrives_checkout_place_order() {
	check_ajax_referer( 'thrives-checkout', 'security' );

	if ( ! function_exists( 'WC' ) || ! WC() || ! function_exists( 'wc_create_order' ) ) {
		wp_send_json_error( array( 'message' => __( 'Checkout is not available.', 'hello-elementor-child' ) ) );
	}

	if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
		wc_load_cart();
	}

	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		wp_send_json_error( array( 'message' => __( 'Your bag is empty.', 'hello-elementor-child' ) ) );
	}

	$posted = thrives_checkout_posted_address();

	if ( ! is_email( $posted['email'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Enter an email address.', 'hello-elementor-child' ) ) );
	}

	foreach ( array( 'first_name', 'last_name', 'address_1', 'city', 'country', 'phone' ) as $required ) {
		if ( '' === trim( $posted[ $required ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Check the address and try again.', 'hello-elementor-child' ) ) );
		}
	}

	if ( ! thrives_leopards_city_ok( $posted['city'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Please select your city from the list.', 'hello-elementor-child' ) ) );
	}

	if ( 'PK' === $posted['country'] && ! preg_match( '/^\d{5}$/', $posted['postcode'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Enter a 5 digit postal code.', 'hello-elementor-child' ) ) );
	}

	$address = array(
		'first_name' => $posted['first_name'],
		'last_name'  => $posted['last_name'],
		'email'      => $posted['email'],
		'phone'      => $posted['phone'],
		'address_1'  => $posted['address_1'],
		'address_2'  => $posted['address_2'],
		'city'       => $posted['city'],
		'state'      => $posted['state'],
		'postcode'   => $posted['postcode'],
		'country'    => $posted['country'],
	);

	thrives_checkout_set_customer_address( $address );

	if ( WC()->cart->needs_shipping() && ! thrives_checkout_has_shipping_rate() ) {
		wp_send_json_error( array( 'message' => __( 'No delivery is available for this address.', 'hello-elementor-child' ) ) );
	}

	$pay_gateways = thrives_checkout_payment_gateways();
	$pay_choice   = isset( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : '';
	if ( '' === $pay_choice || ! isset( $pay_gateways[ $pay_choice ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Choose a payment method.', 'hello-elementor-child' ) ) );
	}
	$pay_gateway = $pay_gateways[ $pay_choice ];

	try {
		$order = wc_create_order(
			array(
				'customer_id' => get_current_user_id(),
			)
		);
	} catch ( Exception $e ) {
		wp_send_json_error( array( 'message' => __( 'The order was not placed.', 'hello-elementor-child' ) ) );
	}

	if ( is_wp_error( $order ) || ! $order instanceof WC_Order ) {
		wp_send_json_error( array( 'message' => __( 'The order was not placed.', 'hello-elementor-child' ) ) );
	}

	$added = 0;
	foreach ( WC()->cart->get_cart() as $item ) {
		$product = isset( $item['data'] ) ? $item['data'] : null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}

		$args = array();
		if ( ! empty( $item['variation'] ) && is_array( $item['variation'] ) ) {
			$args['variation'] = $item['variation'];
		}

		$GLOBALS['thrives_personal_cart_item'] = $item;
		$line = $order->add_product( $product, max( 1, (int) $item['quantity'] ), $args );
		unset( $GLOBALS['thrives_personal_cart_item'] );
		if ( $line && function_exists( 'thrives_personal_order_item' ) ) {
			thrives_personal_order_item( $order, $line, $item );
		}
		if ( $line ) {
			++$added;
		}
	}

	if ( ! $added ) {
		$order->delete( true );
		wp_send_json_error( array( 'message' => __( 'The order was not placed.', 'hello-elementor-child' ) ) );
	}

	foreach ( WC()->cart->get_applied_coupons() as $code ) {
		try {
			$order->apply_coupon( $code );
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			unset( $e );
		}
	}

	foreach ( WC()->cart->get_fees() as $fee ) {
		$item_fee = new WC_Order_Item_Fee();
		$item_fee->set_name( $fee->name );
		$item_fee->set_amount( (float) $fee->amount );
		$item_fee->set_total( (float) $fee->amount );
		$order->add_item( $item_fee );
	}

	if ( ! thrives_checkout_add_shipping_to_order( $order ) ) {
		$order->delete( true );
		wp_send_json_error( array( 'message' => __( 'No delivery is available for this address.', 'hello-elementor-child' ) ) );
	}

	$order->set_address( $address, 'billing' );
	$order->set_address( $address, 'shipping' );
	$order->set_payment_method( $pay_gateway );
	$order->set_payment_method_title( $pay_gateway->get_title() );
	$order->set_created_via( 'checkout' );
	$order->calculate_totals();
	/*if ( function_exists( 'tw_add_items_to_customer_note' ) ) {
		tw_add_items_to_customer_note( $order );
	}*/	

	if ( 'bacs' === $pay_choice ) {
		// Bank transfer completes here: the gateway puts the order on-hold, which sends
		// WooCommerce's emails, and the thank-you page shows the bank details.
		$order->save();
		$result = $pay_gateway->process_payment( $order->get_id() );
		if ( ! is_array( $result ) || 'success' !== ( $result['result'] ?? '' ) ) {
			wp_send_json_error( array( 'message' => __( 'The order was not placed.', 'hello-elementor-child' ) ) );
		}

		WC()->cart->empty_cart();

		$details = thrives_thanks_details( wc_get_order( $order->get_id() ) );
		wp_send_json_success(
			array(
				'order'    => $order->get_order_number(),
				'redirect' => $result['redirect'],
				'kicker'   => $details['kicker'],
				'note'     => $details['note'],
				'meta'     => $details['meta'],
			)
		);
	}

	if ( 'cod' !== $pay_choice ) {
		// Other online methods are paid on WooCommerce's own order-pay page, which runs the gateway.
		// The bag is kept until payment succeeds.
		$order->update_status( 'pending', __( 'Awaiting payment.', 'hello-elementor-child' ) );
		$order->save();

		wp_send_json_success(
			array(
				'order'    => $order->get_order_number(),
				'redirect' => $order->get_checkout_payment_url( true ),
			)
		);
	}

	$order->update_status( 'processing', __( 'Placed from checkout.', 'hello-elementor-child' ) );
	$order->save();

	WC()->cart->empty_cart();

	$details = thrives_thanks_details( $order );
	wp_send_json_success(
		array(
			'order'    => $order->get_order_number(),
			'redirect' => $order->get_checkout_order_received_url(),
			'kicker'   => $details['kicker'],
			'note'     => $details['note'],
			'meta'     => $details['meta'],
		)
	);
}
add_action( 'wp_ajax_thrives_checkout_place', 'thrives_checkout_place_order' );
add_action( 'wp_ajax_nopriv_thrives_checkout_place', 'thrives_checkout_place_order' );
