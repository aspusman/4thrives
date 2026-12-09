<?php
/**
 * Email Header — 4Thrives Walee branded version.
 *
 * Override of woocommerce/templates/emails/email-header.php
 *
 * @package WooCommerce\Templates\Emails
 * @version 10.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$store_name = $store_name ?? get_bloginfo( 'name', 'display' );
$email      = $email ?? null;

/** This filter is documented in woocommerce/templates/emails/email-header.php */
$header_image_url = apply_filters( 'woocommerce_email_header_image_url', home_url() );

// White PNG logo (SVGs are blocked by Gmail/Outlook). Change this URL if the logo ever changes.
$tw_logo = 'https://4thriveswalee.com/wp-content/uploads/2026/11/4thrives-walee-email-logo.png';

// Small red label shown above the big heading, based on which email is being sent.
$tw_email_id = ( is_object( $email ) && isset( $email->id ) ) ? $email->id : '';
$tw_eyebrows = array(
	'new_order'                 => __( 'New order received', 'woocommerce' ),
	'cancelled_order'           => __( 'Order cancelled', 'woocommerce' ),
	'failed_order'              => __( 'Payment failed', 'woocommerce' ),
	'customer_on_hold_order'    => __( 'Order on hold', 'woocommerce' ),
	'customer_processing_order' => __( 'Order received', 'woocommerce' ),
	'customer_order_confirmed'  => __( 'Order confirmed', 'woocommerce' ),
	'customer_order_shipped'    => __( 'On its way', 'woocommerce' ),
	'customer_completed_order'  => __( 'Order complete', 'woocommerce' ),
	'customer_refunded_order'   => __( 'Refund update', 'woocommerce' ),
	'customer_failed_order'     => __( 'Payment failed', 'woocommerce' ),
	'customer_cancelled_order'  => __( 'Order cancelled', 'woocommerce' ),
	'customer_invoice'          => __( 'Order details', 'woocommerce' ),
	'customer_note'             => __( 'A note from us', 'woocommerce' ),
	'customer_reset_password'   => __( 'Account security', 'woocommerce' ),
	'customer_new_account'      => __( 'Welcome to the squad', 'woocommerce' ),
);
$tw_eyebrow = $tw_eyebrows[ $tw_email_id ] ?? $store_name;

$tw_heading_font = "'Arial Black', 'Helvetica Neue', Helvetica, Arial, sans-serif";
$tw_body_font    = "'Helvetica Neue', Helvetica, Arial, sans-serif";
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
		<meta content="width=device-width, initial-scale=1.0" name="viewport">
		<meta name="color-scheme" content="light dark">
		<meta name="supported-color-schemes" content="light dark">
		<title><?php echo esc_html( $store_name ); ?></title>
	</head>
	<body <?php echo is_rtl() ? 'rightmargin' : 'leftmargin'; ?>="0" marginwidth="0" topmargin="0" marginheight="0" offset="0" style="margin:0; padding:0; background-color:#0d0d0d;">
		<table width="100%" id="outer_wrapper" role="presentation" bgcolor="#0d0d0d" style="background-color:#0d0d0d;">
			<tr>
				<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
				<td width="600">
					<div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
						<table border="0" cellpadding="0" cellspacing="0" width="100%" id="inner_wrapper" role="presentation" bgcolor="#ffffff">
							<!-- Brand bar -->
							<tr>
								<td align="center" valign="top" bgcolor="#000000" style="background-color:#000000; padding:0;">
									<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
										<tr>
											<td align="center" style="padding:10px 24px; border-bottom:1px solid #222222; font-family:<?php echo $tw_body_font; // phpcs:ignore ?>; font-size:10px; font-weight:700; letter-spacing:3px; text-transform:uppercase; color:#8a8a8a;">
												<?php esc_html_e( 'Gaming. Culture. Community.', 'woocommerce' ); ?>
											</td>
										</tr>
										<tr>
											<td id="template_header_image" align="center" style="padding:30px 24px 28px; text-align:center;">
												<?php
												$logo_html = '<img src="' . esc_url( $tw_logo ) . '" alt="' . esc_attr( $store_name ) . '" width="230" style="display:block; width:230px; max-width:80%; height:auto; margin:0 auto; border:0; outline:none; color:#ffffff; font-family:' . $tw_heading_font . '; font-size:20px; letter-spacing:2px;" />';
												if ( $header_image_url ) {
													echo '<a href="' . esc_url( $header_image_url ) . '" target="_blank" style="display:inline-block; text-decoration:none;">' . $logo_html . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												} else {
													echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												}
												?>
											</td>
										</tr>
									</table>
								</td>
							</tr>
							<tr>
								<td height="4" bgcolor="#d30b2f" style="background-color:#d30b2f; height:4px; line-height:4px; font-size:0; padding:0;">&nbsp;</td>
							</tr>
							<!-- End brand bar -->
							<tr>
								<td align="center" valign="top" style="padding:0;">
									<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" role="presentation">
										<tr>
											<td align="center" valign="top" style="padding:0;">
												<!-- Header -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" role="presentation" bgcolor="#111111" style="background-color:#111111;">
													<tr>
														<td id="header_wrapper" class="tw-pad" align="left" style="padding:36px 40px 34px; text-align:left;">
															<p style="margin:0 0 10px; font-family:<?php echo $tw_body_font; // phpcs:ignore ?>; font-size:11px; font-weight:700; letter-spacing:3px; text-transform:uppercase; color:#d30b2f;">
																<?php echo esc_html( $tw_eyebrow ); ?>
															</p>
															<h1 class="tw-hero-title" style="margin:0; padding:0; font-family:<?php echo $tw_heading_font; // phpcs:ignore ?>; font-size:30px; font-weight:900; line-height:115%; letter-spacing:0.5px; text-transform:uppercase; color:#ffffff; text-align:left;">
																<?php echo esc_html( $email_heading ); ?>
															</h1>
															<table border="0" cellpadding="0" cellspacing="0" role="presentation" style="margin-top:16px;">
																<tr>
																	<td width="48" height="3" bgcolor="#d30b2f" style="width:48px; height:3px; line-height:3px; font-size:0; padding:0; background-color:#d30b2f;">&nbsp;</td>
																</tr>
															</table>
														</td>
													</tr>
												</table>
												<!-- End Header -->
											</td>
										</tr>
										<tr>
											<td align="center" valign="top" style="padding:0;">
												<!-- Body -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body" role="presentation">
													<tr>
														<td valign="top" id="body_content" bgcolor="#ffffff" style="background-color:#ffffff; padding:0;">
															<!-- Content -->
															<table border="0" cellpadding="20" cellspacing="0" width="100%" role="presentation">
																<tr>
																	<td valign="top" id="body_content_inner_cell" class="tw-pad" style="padding:36px 40px 40px;">
																		<div id="body_content_inner" style="font-family:<?php echo $tw_body_font; // phpcs:ignore ?>; font-size:15px; line-height:160%; color:#1a1a1a; text-align:left;">
