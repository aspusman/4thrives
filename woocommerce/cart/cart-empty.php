<?php
/**
 * Empty cart page.
 *
 * @package Hello_Elementor_Child
 */

defined( 'ABSPATH' ) || exit;

remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );

do_action( 'woocommerce_cart_is_empty' );

if ( function_exists( 'thrives_cart_html' ) ) {
	echo thrives_cart_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
