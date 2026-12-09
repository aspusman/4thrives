<?php
/**
 * Customer order confirmed email (4Thrives Walee).
 *
 * Sent when the agent sets the order to Confirmed after the customer confirms by phone.
 * Built from the customer-processing-order template so the layout matches.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-order-confirmed.php.
 *
 * @package WooCommerce\Templates\Emails
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<div class="email-introduction" style="padding-bottom:20px;">
<p style="margin:0 0 14px; font-size:17px; font-weight:700; color:#111111;">
<?php
if ( ! empty( $order->get_billing_first_name() ) ) {
	/* translators: %s: Customer first name */
	printf( esc_html__( 'Hi %s,', 'hello-elementor-child' ), esc_html( $order->get_billing_first_name() ) );
} else {
	esc_html_e( 'Hi there,', 'hello-elementor-child' );
}
?>
</p>
<p style="margin:0 0 14px; font-size:15px; line-height:165%; color:#333333;"><?php esc_html_e( 'Thanks for confirming your order with our team. Your order is now confirmed and we’re getting it ready for you.', 'hello-elementor-child' ); ?></p>
<p style="margin:0 0 14px; font-size:15px; line-height:165%; color:#333333;"><?php esc_html_e( 'We’ll send you another email as soon as it’s on its way. Here’s what you ordered:', 'hello-elementor-child' ); ?></p>
</div>

<?php
wc_get_template(
	'emails/tw-order-glance.php',
	array(
		'order'         => $order,
		'sent_to_admin' => $sent_to_admin,
		'email'         => $email,
	)
);
?>

<?php

/*
 * @hooked WC_Emails::order_details() Shows the order details table.
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data.
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 * @hooked WC_Emails::email_address() Shows email address
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

/**
 * Show user-defined additional content - this is set in each email's settings.
 */
if ( $additional_content ) {
	echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo '</td></tr></table>';
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
