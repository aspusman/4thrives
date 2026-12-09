<?php
/**
 * Product customization: name (and number) printed on jerseys and jackets.
 *
 * - Jerseys: Name + Number. Jackets: Name only. Set per product under
 *   Product data > General > Customization (Auto picks by product title).
 * - Optional for the customer. Name: 12 letters max. Number: 0-99.
 * - Optional extra charge per product, added only when something is filled in.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'THRIVES_PERSONAL_NAME_MAX', 12 );
define( 'THRIVES_PERSONAL_META_NAME', 'Print name' );
define( 'THRIVES_PERSONAL_META_NUMBER', 'Print number' );
define( 'THRIVES_PERSONAL_META_FEE', 'Customization fee' );

/**
 * Parent product for a product, variation, or ID.
 *
 * @param WC_Product|int $product Product or ID.
 * @return WC_Product|null
 */
function thrives_personal_parent( $product ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	if ( is_numeric( $product ) ) {
		$product = wc_get_product( (int) $product );
	}
	if ( ! $product instanceof WC_Product ) {
		return null;
	}
	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		if ( $parent ) {
			return $parent;
		}
	}
	return $product;
}

/**
 * Which fields a product offers: none, name, or name_number.
 *
 * @param WC_Product|int $product Product or ID.
 * @return string
 */
function thrives_personal_mode( $product ) {
	$product = thrives_personal_parent( $product );
	if ( ! $product ) {
		return 'none';
	}

	$mode = (string) $product->get_meta( '_thrives_personal_mode', true );
	if ( in_array( $mode, array( 'none', 'name', 'name_number' ), true ) ) {
		return $mode;
	}

	// Auto: decide from the product title.
	$title = strtolower( $product->get_name() );
	if ( false !== strpos( $title, 'jersey' ) ) {
		return 'name_number';
	}
	if ( false !== strpos( $title, 'jacket' ) ) {
		return 'name';
	}
	return 'none';
}

/**
 * Extra charge for customizing this product.
 *
 * @param WC_Product|int $product Product or ID.
 * @return float
 */
function thrives_personal_fee( $product ) {
	$product = thrives_personal_parent( $product );
	if ( ! $product ) {
		return 0.0;
	}
	return max( 0.0, (float) $product->get_meta( '_thrives_personal_fee', true ) );
}

/**
 * Money text for the fee.
 *
 * @param float $amount Amount.
 * @return string
 */
function thrives_personal_money( $amount ) {
	if ( function_exists( 'thrives_bag_money' ) ) {
		return thrives_bag_money( $amount );
	}
	return wp_strip_all_tags( wc_price( $amount ) );
}

/**
 * Letters, spaces, dots, apostrophes and hyphens. Uppercase, 12 max.
 *
 * @param string $value Raw value.
 * @return string
 */
function thrives_personal_clean_name( $value ) {
	$value = sanitize_text_field( wp_unslash( (string) $value ) );
	$value = preg_replace( "/[^\\p{L} .'-]/u", '', $value );
	$value = trim( preg_replace( '/\s+/', ' ', (string) $value ) );
	if ( function_exists( 'mb_strtoupper' ) ) {
		$value = mb_strtoupper( $value, 'UTF-8' );
		return trim( mb_substr( $value, 0, THRIVES_PERSONAL_NAME_MAX, 'UTF-8' ) );
	}
	return trim( substr( strtoupper( $value ), 0, THRIVES_PERSONAL_NAME_MAX ) );
}

/**
 * Digits only, 0-99.
 *
 * @param string $value Raw value.
 * @return string
 */
function thrives_personal_clean_number( $value ) {
	$value = preg_replace( '/\D/', '', (string) wp_unslash( $value ) );
	return substr( (string) $value, 0, 2 );
}

/**
 * "Name: HAMZA · No. 10".
 *
 * @param array $data Array with name / number.
 * @return string
 */
function thrives_personal_text( $data ) {
	$parts = array();
	if ( ! empty( $data['name'] ) ) {
		/* translators: %s: name printed on the product */
		$parts[] = sprintf( __( 'Name: %s', 'hello-elementor-child' ), $data['name'] );
	}
	if ( isset( $data['number'] ) && '' !== (string) $data['number'] ) {
		/* translators: %s: number printed on the product */
		$parts[] = sprintf( __( 'No. %s', 'hello-elementor-child' ), $data['number'] );
	}
	return implode( ' · ', $parts );
}

/**
 * Join variant text and customization text.
 *
 * @param string $variant  Variant text.
 * @param string $personal Customization text.
 * @return string
 */
function thrives_personal_join( $variant, $personal ) {
	$variant  = (string) $variant;
	$personal = (string) $personal;
	if ( '' === $personal ) {
		return $variant;
	}
	return '' === $variant ? $personal : $variant . ' · ' . $personal;
}

/* -------------------------------------------------------------------------
 * Product page fields
 * ---------------------------------------------------------------------- */

/**
 * Fields shown above "Add to bag".
 *
 * @param WC_Product $product Product.
 * @return string
 */
function thrives_personal_fields( $product ) {
	$mode = thrives_personal_mode( $product );
	if ( 'none' === $mode ) {
		return '';
	}

	$fee  = thrives_personal_fee( $product );
	$note = __( 'Standard', 'hello-elementor-child' );
	$fee_note = '';
	if ( $fee > 0 ) {
		/* translators: %s: customization fee */
		$fee_note = sprintf( __( 'Customization is an extra %s.', 'hello-elementor-child' ), thrives_personal_money( $fee ) );
	}

	ob_start();
	?>
	<style>
		.thrives-personal__choice{display:flex;flex-wrap:wrap;gap:9px;margin:0 0 12px}
		.thrives-single button.thrives-personal__opt,
		.thrives-single button.thrives-personal__opt:hover,
		.thrives-single button.thrives-personal__opt:focus,
		.thrives-single button.thrives-personal__opt:active{display:inline-flex;align-items:center;justify-content:center;height:43px;margin:0;padding:0 18px;border:1px solid #d4d4d4;border-radius:0;background:#fff;box-shadow:none;color:#111;font-family:Roboto,sans-serif;font-size:13px;font-weight:500;line-height:1;cursor:pointer}
		.thrives-single button.thrives-personal__opt.is-selected{border-color:#111;background:#111;color:#fff}
		.thrives-personal__fee{margin:0 0 10px;color:#d32f2f;font-size:12px;font-weight:500;line-height:1.5}
		.thrives-personal:not(.is-custom)::after{display:none}
		.thrives-personal__input.is-invalid input{border-color:#d32f2f}
		.thrives-personal__inputs{display:grid;grid-template-columns:minmax(0,1fr);gap:9px}
		.thrives-personal[data-mode="name_number"] .thrives-personal__inputs{grid-template-columns:minmax(0,1fr) 96px}
		.thrives-personal__input{display:flex;flex-direction:column;gap:6px;margin:0}
		.thrives-personal__input>span{color:#6b6b6b;font-size:10px;font-weight:500;letter-spacing:.12em;line-height:1.3;text-transform:uppercase}
		.thrives-single .thrives-personal__input input,
		.thrives-single .thrives-personal__input input:focus{width:100%;height:43px;margin:0;padding:0 12px;border:1px solid #d4d4d4;border-radius:0;background:#fff;box-shadow:none;outline:none;color:#111;font-family:Roboto,sans-serif;font-size:13px;font-weight:500;letter-spacing:.08em;text-transform:uppercase}
		.thrives-single .thrives-personal__input input:focus{border-color:#111}
		.thrives-personal__hint{margin:8px 0 0;color:#6b6b6b;font-size:11px;line-height:1.4}
	</style>
	<div class="thrives-single__field thrives-personal" data-mode="<?php echo esc_attr( $mode ); ?>">
		<p class="thrives-single__label">
			<?php esc_html_e( 'Customize', 'hello-elementor-child' ); ?>
			<span class="thrives-single__color-name thrives-personal__state"><?php echo esc_html( $note ); ?></span>
		</p>
		<div class="thrives-personal__choice" role="group" aria-label="<?php esc_attr_e( 'Customization', 'hello-elementor-child' ); ?>">
			<button type="button" class="thrives-personal__opt is-selected" data-personal="standard" data-label="<?php esc_attr_e( 'Standard', 'hello-elementor-child' ); ?>" aria-pressed="true"><?php esc_html_e( 'Standard', 'hello-elementor-child' ); ?></button>
			<button type="button" class="thrives-personal__opt" data-personal="custom" data-label="<?php esc_attr_e( 'Customized', 'hello-elementor-child' ); ?>" aria-pressed="false" aria-controls="thrives-personal-body" aria-expanded="false"><?php esc_html_e( 'Customized', 'hello-elementor-child' ); ?></button>
		</div>
		<div class="thrives-personal__body" id="thrives-personal-body" hidden>
		<?php if ( '' !== $fee_note ) : ?>
			<p class="thrives-personal__fee"><?php echo esc_html( $fee_note ); ?></p>
		<?php endif; ?>
		<div class="thrives-personal__inputs">
			<label class="thrives-personal__input">
				<span><?php esc_html_e( 'Name *', 'hello-elementor-child' ); ?></span>
				<input type="text" name="thrives_personal_name" maxlength="<?php echo esc_attr( THRIVES_PERSONAL_NAME_MAX ); ?>" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'YOUR NAME', 'hello-elementor-child' ); ?>" aria-required="true">
			</label>
			<?php if ( 'name_number' === $mode ) : ?>
				<label class="thrives-personal__input">
					<span><?php esc_html_e( 'Number *', 'hello-elementor-child' ); ?></span>
					<input type="text" name="thrives_personal_number" inputmode="numeric" pattern="[0-9]*" maxlength="2" autocomplete="off" placeholder="10" aria-required="true">
				</label>
			<?php endif; ?>
		</div>
		<p class="thrives-personal__hint">
			<?php
			if ( 'name_number' === $mode ) {
				/* translators: %d: max letters */
				echo esc_html( sprintf( __( 'Name up to %d letters. Number 0–99.', 'hello-elementor-child' ), THRIVES_PERSONAL_NAME_MAX ) );
			} else {
				/* translators: %d: max letters */
				echo esc_html( sprintf( __( 'Name up to %d letters.', 'hello-elementor-child' ), THRIVES_PERSONAL_NAME_MAX ) );
			}
			?>
		</p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Whether the add-to-cart request chose "Customized".
 * Requests without the toggle (older pages) count as customized when a name or number was sent.
 *
 * @return bool
 */
function thrives_personal_chosen() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart request.
	if ( isset( $_POST['thrives_personal_choice'] ) ) {
		return 'custom' === sanitize_key( wp_unslash( $_POST['thrives_personal_choice'] ) );
	}
	return ! empty( $_POST['thrives_personal_name'] ) || ! empty( $_POST['thrives_personal_number'] );
	// phpcs:enable
}

/**
 * "Customized" needs a name, and a number on jerseys.
 *
 * @param bool $passed     Validation so far.
 * @param int  $product_id Product ID.
 * @return bool
 */
function thrives_personal_validate( $passed, $product_id ) {
	if ( ! $passed || ! thrives_personal_chosen() ) {
		return $passed;
	}
	$mode = thrives_personal_mode( $product_id );
	if ( 'none' === $mode ) {
		return $passed;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart request.
	$name   = isset( $_POST['thrives_personal_name'] ) ? thrives_personal_clean_name( $_POST['thrives_personal_name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$number = isset( $_POST['thrives_personal_number'] ) ? thrives_personal_clean_number( $_POST['thrives_personal_number'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	// phpcs:enable

	if ( '' === $name ) {
		wc_add_notice( __( 'Enter the name to print.', 'hello-elementor-child' ), 'error' );
		return false;
	}
	if ( 'name_number' === $mode && '' === $number ) {
		wc_add_notice( __( 'Enter the shirt number to print.', 'hello-elementor-child' ), 'error' );
		return false;
	}
	return $passed;
}
add_filter( 'woocommerce_add_to_cart_validation', 'thrives_personal_validate', 10, 2 );

/* -------------------------------------------------------------------------
 * Cart
 * ---------------------------------------------------------------------- */

/**
 * Save the typed name / number with the cart line.
 *
 * @param array $data         Cart item data.
 * @param int   $product_id   Product ID.
 * @param int   $variation_id Variation ID.
 * @return array
 */
function thrives_personal_cart_item_data( $data, $product_id, $variation_id ) {
	unset( $variation_id );
	$mode = thrives_personal_mode( $product_id );
	if ( 'none' === $mode || ! thrives_personal_chosen() ) {
		return $data;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart request.
	$name   = isset( $_POST['thrives_personal_name'] ) ? thrives_personal_clean_name( $_POST['thrives_personal_name'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$number = ( 'name_number' === $mode && isset( $_POST['thrives_personal_number'] ) ) ? thrives_personal_clean_number( $_POST['thrives_personal_number'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	// phpcs:enable

	if ( '' === $name && '' === $number ) {
		return $data;
	}

	$data['thrives_personal'] = array(
		'name'   => $name,
		'number' => $number,
		'fee'    => thrives_personal_fee( $product_id ),
	);
	return $data;
}
add_filter( 'woocommerce_add_cart_item_data', 'thrives_personal_cart_item_data', 10, 3 );

/**
 * Add the fee to the line price and keep the text on the cart product.
 *
 * @param array $item Cart item.
 * @return array
 */
function thrives_personal_apply( $item ) {
	if ( empty( $item['thrives_personal'] ) || empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
		return $item;
	}

	$product = $item['data'];
	if ( '' !== (string) $product->get_meta( '_thrives_personal_text', true ) ) {
		return $item;
	}

	$fee = isset( $item['thrives_personal']['fee'] ) ? (float) $item['thrives_personal']['fee'] : 0.0;
	if ( $fee > 0 ) {
		$product->set_price( (float) $product->get_price() + $fee );
	}
	$product->update_meta_data( '_thrives_personal_text', thrives_personal_text( $item['thrives_personal'] ) );

	return $item;
}
add_filter( 'woocommerce_add_cart_item', 'thrives_personal_apply', 20 );

/**
 * Same when the cart is loaded from the session.
 *
 * @param array $item   Cart item.
 * @param array $values Session values.
 * @return array
 */
function thrives_personal_from_session( $item, $values ) {
	if ( isset( $values['thrives_personal'] ) ) {
		$item['thrives_personal'] = $values['thrives_personal'];
	}
	return thrives_personal_apply( $item );
}
add_filter( 'woocommerce_get_cart_item_from_session', 'thrives_personal_from_session', 20, 2 );

/**
 * Text for the bag, cart and checkout lines (used by thrives_bag_variant_text).
 *
 * @param WC_Product $product Cart product.
 * @return string
 */
function thrives_personal_product_text( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	return (string) $product->get_meta( '_thrives_personal_text', true );
}

/**
 * Standard WooCommerce cart displays.
 *
 * @param array $item_data Display rows.
 * @param array $item      Cart item.
 * @return array
 */
function thrives_personal_get_item_data( $item_data, $item ) {
	if ( empty( $item['thrives_personal'] ) ) {
		return $item_data;
	}
	if ( ! empty( $item['thrives_personal']['name'] ) ) {
		$item_data[] = array(
			'key'   => THRIVES_PERSONAL_META_NAME,
			'value' => $item['thrives_personal']['name'],
		);
	}
	if ( isset( $item['thrives_personal']['number'] ) && '' !== (string) $item['thrives_personal']['number'] ) {
		$item_data[] = array(
			'key'   => THRIVES_PERSONAL_META_NUMBER,
			'value' => $item['thrives_personal']['number'],
		);
	}
	return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'thrives_personal_get_item_data', 10, 2 );

/* -------------------------------------------------------------------------
 * Orders
 * ---------------------------------------------------------------------- */

/**
 * Write name / number onto an order line item.
 *
 * @param WC_Order_Item_Product $order_item Order line.
 * @param array                 $cart_item  Cart item.
 * @return void
 */
function thrives_personal_fill_order_item( $order_item, $cart_item ) {
	if ( ! $order_item instanceof WC_Order_Item_Product || empty( $cart_item['thrives_personal'] ) ) {
		return;
	}
	$data = $cart_item['thrives_personal'];
	if ( ! empty( $data['name'] ) ) {
		$order_item->update_meta_data( THRIVES_PERSONAL_META_NAME, $data['name'] );
	}
	if ( isset( $data['number'] ) && '' !== (string) $data['number'] ) {
		$order_item->update_meta_data( THRIVES_PERSONAL_META_NUMBER, $data['number'] );
	}
	if ( ! empty( $data['fee'] ) && (float) $data['fee'] > 0 ) {
		$order_item->update_meta_data( THRIVES_PERSONAL_META_FEE, thrives_personal_money( (float) $data['fee'] ) );
	}
}

/**
 * Theme checkout (thrives_checkout_place_order): called after $order->add_product().
 *
 * @param WC_Order $order     Order.
 * @param int      $item_id   New order item ID.
 * @param array    $cart_item Cart item.
 * @return void
 */
function thrives_personal_order_item( $order, $item_id, $cart_item ) {
	if ( ! $order instanceof WC_Order || ! $item_id || empty( $cart_item['thrives_personal'] ) ) {
		return;
	}
	$order_item = $order->get_item( $item_id );
	if ( ! $order_item instanceof WC_Order_Item_Product ) {
		return;
	}
	thrives_personal_fill_order_item( $order_item, $cart_item );
	$order_item->save();
}

/**
 * Write name / number before the order line is first saved, so the order
 * emails (sent later in the same request) always include them.
 *
 * The theme checkout sets $GLOBALS['thrives_personal_cart_item'] around
 * $order->add_product().
 *
 * @param WC_Order_Item $order_item Order line being saved.
 * @return void
 */
function thrives_personal_before_item_save( $order_item ) {
	if ( empty( $GLOBALS['thrives_personal_cart_item'] ) || ! $order_item instanceof WC_Order_Item_Product || $order_item->get_id() ) {
		return;
	}
	thrives_personal_fill_order_item( $order_item, $GLOBALS['thrives_personal_cart_item'] );
}
add_action( 'woocommerce_before_order_item_object_save', 'thrives_personal_before_item_save' );

/**
 * Standard WooCommerce checkout, just in case it is ever used.
 *
 * @param WC_Order_Item_Product $order_item Order line.
 * @param string                $key        Cart item key.
 * @param array                 $values     Cart item.
 * @return void
 */
function thrives_personal_checkout_line_item( $order_item, $key, $values ) {
	unset( $key );
	thrives_personal_fill_order_item( $order_item, $values );
}
add_action( 'woocommerce_checkout_create_order_line_item', 'thrives_personal_checkout_line_item', 10, 3 );

/**
 * Text for an order line (thank-you page).
 *
 * @param WC_Order_Item $order_item Order line.
 * @return string
 */
function thrives_personal_order_text( $order_item ) {
	if ( ! $order_item instanceof WC_Order_Item_Product ) {
		return '';
	}
	return thrives_personal_text(
		array(
			'name'   => (string) $order_item->get_meta( THRIVES_PERSONAL_META_NAME, true ),
			'number' => (string) $order_item->get_meta( THRIVES_PERSONAL_META_NUMBER, true ),
		)
	);
}

/* -------------------------------------------------------------------------
 * Admin: Product data > General
 * ---------------------------------------------------------------------- */

/**
 * Customization settings on the product edit screen.
 *
 * @return void
 */
function thrives_personal_admin_fields() {
	echo '<div class="options_group">';
	woocommerce_wp_select(
		array(
			'id'          => '_thrives_personal_mode',
			'label'       => __( 'Customization', 'hello-elementor-child' ),
			'options'     => array(
				''            => __( 'Auto (jersey: name + number, jacket: name)', 'hello-elementor-child' ),
				'none'        => __( 'Off', 'hello-elementor-child' ),
				'name'        => __( 'Name only', 'hello-elementor-child' ),
				'name_number' => __( 'Name + number', 'hello-elementor-child' ),
			),
			'desc_tip'    => true,
			'description' => __( 'Fields the customer can fill in on the product page.', 'hello-elementor-child' ),
		)
	);
	woocommerce_wp_text_input(
		array(
			'id'                => '_thrives_personal_fee',
			'label'             => __( 'Customization fee', 'hello-elementor-child' ),
			'type'              => 'number',
			'custom_attributes' => array(
				'step' => '1',
				'min'  => '0',
			),
			'desc_tip'          => true,
			'description'       => __( 'Added to the price when the customer fills in a name or number. Leave empty for free.', 'hello-elementor-child' ),
		)
	);
	echo '</div>';
}
add_action( 'woocommerce_product_options_general_product_data', 'thrives_personal_admin_fields' );

/**
 * Save the settings.
 *
 * @param WC_Product $product Product being saved.
 * @return void
 */
function thrives_personal_admin_save( $product ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product save.
	if ( isset( $_POST['_thrives_personal_mode'] ) ) {
		$mode = sanitize_key( wp_unslash( $_POST['_thrives_personal_mode'] ) );
		$mode = in_array( $mode, array( 'none', 'name', 'name_number' ), true ) ? $mode : '';
		$product->update_meta_data( '_thrives_personal_mode', $mode );
	}
	if ( isset( $_POST['_thrives_personal_fee'] ) ) {
		$fee = wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_thrives_personal_fee'] ) ) );
		$product->update_meta_data( '_thrives_personal_fee', '' === $fee ? '' : max( 0, (float) $fee ) );
	}
	// phpcs:enable
}
add_action( 'woocommerce_admin_process_product_object', 'thrives_personal_admin_save' );