<?php
/**
 * Cart page.
 *
 * @package Hello_Elementor_Child
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );

if ( function_exists( 'thrives_cart_html' ) ) {
	echo thrives_cart_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

do_action( 'woocommerce_after_cart' );
