<?php
/**
 * Customer order shipped email (4Thrives Walee).
 *
 * Sent when the order is set to Shipped from the dashboard.
 * Built from the customer-processing-order template so the layout matches.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-order-shipped.php.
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
<p style="margin:0 0 14px; font-size:15px; line-height:165%; color:#333333;"><?php esc_html_e( 'Your order has left our studio and is on its way to you. Delivery timing depends on your city.', 'hello-elementor-child' ); ?></p>
<p style="margin:0 0 14px; font-size:15px; line-height:165%; color:#333333;"><?php esc_html_e( 'Here’s what’s in your order:', 'hello-elementor-child' ); ?></p>
</div>

<?php
/*$thrives_cn       = $order->get_meta( 'leopards-courier-settings-tracking_no' );
$thrives_tracking = $thrives_cn ? array(
	'cn'  => $thrives_cn,
	'url' => '',
) : false;*/

$thrives_tracking = function_exists( 'thrives_shipped_tracking' ) ? thrives_shipped_tracking( $order ) : null;

if ( $thrives_tracking ) :
	?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px; border:1px solid #d4d4d4;">
	<tr>
		<td style="padding:16px 18px;">
			<p style="margin:0 0 6px; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:#6b6b6b;"><?php esc_html_e( 'Leopards tracking number', 'hello-elementor-child' ); ?></p>
			<p style="margin:0; font-size:18px; font-weight:700; color:#111111;"><?php echo esc_html( $thrives_tracking['cn'] ); ?></p>
			<?php if ( '' !== $thrives_tracking['url'] ) : ?>
				<p style="margin:10px 0 0; font-size:14px;"><a href="<?php echo esc_url( $thrives_tracking['url'] ); ?>" style="color:#111111; font-weight:700;"><?php esc_html_e( 'Track your parcel', 'hello-elementor-child' ); ?></a></p>
			<?php endif; ?>
		</td>
	</tr>
</table>
<?php endif; ?>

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