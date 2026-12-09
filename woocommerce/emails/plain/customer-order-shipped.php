<?php
/**
 * Customer order shipped email, plain text (4Thrives Walee).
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

echo esc_html__( 'Your order has left our studio and is on its way to you. Delivery timing depends on your city.', 'hello-elementor-child' ) . "\n\n";

$thrives_tracking = thrives_shipped_tracking( $order );
if ( $thrives_tracking ) {
	/* translators: %s: Leopards tracking number */
	echo sprintf( esc_html__( 'Leopards tracking number: %s', 'hello-elementor-child' ), $thrives_tracking['cn'] ) . "\n";
	if ( '' !== $thrives_tracking['url'] ) {
		/* translators: %s: tracking page link */
		echo sprintf( esc_html__( 'Track your parcel: %s', 'hello-elementor-child' ), $thrives_tracking['url'] ) . "\n";
	}
	echo "\n";
}

echo "****************************************************\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_strip_all_tags( wptexturize( $additional_content ) ) . "\n\n";
}

echo "\n----------------------------------------\n\n";
echo wp_kses_post( wptexturize( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ), $email ) ) );
