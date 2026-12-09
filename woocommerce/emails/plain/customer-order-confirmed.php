<?php
/**
 * Customer order confirmed email, plain text (4Thrives Walee).
 *
 * @package WooCommerce\Templates\Emails
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo "= " . wp_strip_all_tags( $email_heading ) . " =\n\n";

/* translators: %s: Customer first name */
echo ! empty( $order->get_billing_first_name() )
	? sprintf( esc_html__( 'Hi %s,', 'hello-elementor-child' ), $order->get_billing_first_name() ) . "\n\n"
	: esc_html__( 'Hi there,', 'hello-elementor-child' ) . "\n\n";

echo esc_html__( 'Thanks for confirming your order with our team. Your order is now confirmed and we’re getting it ready for you.', 'hello-elementor-child' ) . "\n\n";

echo esc_html__( 'We’ll send you another email as soon as it’s on its way.', 'hello-elementor-child' ) . "\n\n";

echo "****************************************************\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n\n";
}

echo "\n----------------------------------------\n\n";
echo wp_kses_post( wptexturize( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ), $email ) ) );
