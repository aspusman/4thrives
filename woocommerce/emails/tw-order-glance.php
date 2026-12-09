<?php
/**
 * 4Thrives Walee — "order at a glance" card, progress tracker and button.
 *
 * Loaded from the order email templates with:
 * wc_get_template( 'emails/tw-order-glance.php', array( 'order' => $order, 'sent_to_admin' => $sent_to_admin, 'email' => $email ) );
 *
 * @package 4ThrivesWalee
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $order ) || ! is_a( $order, 'WC_Order' ) ) {
	return;
}

$sent_to_admin = ! empty( $sent_to_admin );
$tw_body_font  = "'Helvetica Neue', Helvetica, Arial, sans-serif";
$tw_head_font  = "'Arial Black', 'Helvetica Neue', Helvetica, Arial, sans-serif";
$label_style   = 'margin:0 0 4px; font-family:' . $tw_body_font . '; font-size:10px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:#8a8a8a;';
$value_style   = 'margin:0; font-family:' . $tw_body_font . '; font-size:15px; font-weight:700; line-height:140%; color:#111111;';

$date    = $order->get_date_created();
$payment = $order->get_payment_method_title();

$glance = array(
	array( __( 'Order no.', 'woocommerce' ), '#' . $order->get_order_number() ),
	array( __( 'Date', 'woocommerce' ), $date ? wc_format_datetime( $date ) : '—' ),
	array( __( 'Total', 'woocommerce' ), wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ) ),
	array( __( 'Payment', 'woocommerce' ), $payment ? $payment : '—' ),
);
?>
<!-- Order at a glance -->
<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" bgcolor="#f6f6f6" style="background-color:#f6f6f6; border-left:4px solid #d30b2f; margin:0 0 28px;">
	<?php foreach ( array_chunk( $glance, 2 ) as $row_index => $row ) : ?>
		<tr>
			<?php foreach ( $row as $col_index => $cell ) : ?>
				<td width="50%" valign="top" style="width:50%; padding:<?php echo 0 === $row_index ? '18px' : '4px'; ?> 18px <?php echo 0 === $row_index ? '10px' : '18px'; ?>; <?php echo 0 === $col_index ? '' : 'border-left:1px solid #e4e4e4;'; ?>">
					<p style="<?php echo esc_attr( $label_style ); ?>"><?php echo esc_html( $cell[0] ); ?></p>
					<p style="<?php echo esc_attr( $value_style ); ?><?php echo ( 2 === ( $row_index * 2 + $col_index ) ) ? ' color:#d30b2f;' : ''; ?>"><?php echo esc_html( $cell[1] ); ?></p>
				</td>
			<?php endforeach; ?>
		</tr>
	<?php endforeach; ?>
</table>

<?php
if ( $sent_to_admin ) :
	// Quick-contact strip for the admin.
	$phone = $order->get_billing_phone();
	$mail  = $order->get_billing_email();
	$city  = $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city();
	?>
	<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin:0 0 28px; border:1px solid #ececec;">
		<tr>
			<td style="padding:14px 18px; font-family:<?php echo $tw_body_font; // phpcs:ignore ?>; font-size:13px; line-height:170%; color:#333333;">
				<p style="<?php echo esc_attr( $label_style ); ?>"><?php esc_html_e( 'Customer', 'woocommerce' ); ?></p>
				<strong style="color:#111111; font-size:15px;"><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></strong>
				<?php if ( $city ) : ?>
					<span style="color:#8a8a8a;">&nbsp;·&nbsp;<?php echo esc_html( $city ); ?></span>
				<?php endif; ?>
				<br>
				<?php if ( $phone ) : ?>
					<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>" style="color:#d30b2f; text-decoration:none; font-weight:700;"><?php echo esc_html( $phone ); ?></a>
				<?php endif; ?>
				<?php if ( $phone && $mail ) : ?>
					<span style="color:#cccccc;">&nbsp;|&nbsp;</span>
				<?php endif; ?>
				<?php if ( $mail ) : ?>
					<a href="mailto:<?php echo esc_attr( $mail ); ?>" style="color:#d30b2f; text-decoration:none; font-weight:700;"><?php echo esc_html( $mail ); ?></a>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<?php
	$button_text = __( 'Manage this order', 'woocommerce' );
	$button_url  = $order->get_edit_order_url();
else :
	// Progress tracker for the customer.
	$status = $order->get_status();
	$steps  = array(
		__( 'Placed', 'woocommerce' ),
		'on-hold' === $status ? __( 'Payment', 'woocommerce' ) : __( 'Confirmed', 'woocommerce' ),
		__( 'Shipped', 'woocommerce' ),
		__( 'Delivered', 'woocommerce' ),
	);
	switch ( $status ) {
		case 'completed':
			$done = 4;
			break;
		case 'shipped':
			$done = 3;
			break;
		case 'confirmed':
		case 'on-hold':
			$done = 2;
			break;
		default:
			$done = 1;
	}
	?>
	<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin:0 0 30px; table-layout:fixed;">
		<tr>
			<?php foreach ( $steps as $i => $step ) : ?>
				<?php $is_done = $i < $done; ?>
				<td width="25%" valign="top" align="center" style="width:25%; padding:0 2px; text-align:center;">
					<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
						<tr>
							<td height="6" bgcolor="<?php echo $is_done ? '#d30b2f' : '#e4e4e4'; ?>" style="height:6px; line-height:6px; font-size:0; padding:0; background-color:<?php echo $is_done ? '#d30b2f' : '#e4e4e4'; ?>;">&nbsp;</td>
						</tr>
					</table>
					<p class="tw-step-label" style="margin:8px 0 0; font-family:<?php echo $tw_body_font; // phpcs:ignore ?>; font-size:10px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:<?php echo $is_done ? '#111111' : '#9a9a9a'; ?>;">
						<?php echo $is_done ? '&#10003;&nbsp;' : ''; ?><?php echo esc_html( $step ); ?>
					</p>
				</td>
			<?php endforeach; ?>
		</tr>
	</table>
	<?php
	if ( $order->get_customer_id() ) {
		$button_text = __( 'View your order', 'woocommerce' );
		$button_url  = $order->get_view_order_url();
	} else {
		$button_text = __( 'Continue shopping', 'woocommerce' );
		$button_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}
endif;
?>

<!-- Button -->
<table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 0 32px;">
	<tr>
		<td bgcolor="#d30b2f" style="background-color:#d30b2f; padding:0; border-radius:2px;">
			<a href="<?php echo esc_url( $button_url ); ?>" target="_blank" style="display:inline-block; padding:15px 30px; font-family:<?php echo $tw_head_font; // phpcs:ignore ?>; font-size:12px; font-weight:900; letter-spacing:2px; text-transform:uppercase; color:#ffffff !important; text-decoration:none;">
				<?php echo esc_html( $button_text ); ?> &rarr;
			</a>
		</td>
	</tr>
</table>
