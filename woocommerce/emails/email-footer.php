<?php
/**
 * Email Footer — 4Thrives Walee branded version.
 *
 * Override of woocommerce/templates/emails/email-footer.php
 *
 * @package WooCommerce\Templates\Emails
 * @version 10.4.0
 */

defined( 'ABSPATH' ) || exit;

$email = $email ?? null;

$tw_heading_font = "'Arial Black', 'Helvetica Neue', Helvetica, Arial, sans-serif";
$tw_body_font    = "'Helvetica Neue', Helvetica, Arial, sans-serif";
$tw_link_style   = 'color:#ffffff; text-decoration:none; font-family:' . $tw_body_font . '; font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase;';
$tw_sep          = '<span style="color:#d30b2f; padding:0 8px;">/</span>';

$shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$tw_links  = array(
	__( 'Shop', 'woocommerce' )            => $shop_url,
	__( 'Shipping', 'woocommerce' )        => home_url( '/shipping-policy/' ),
	__( 'Returns', 'woocommerce' )         => home_url( '/refund-return-policy/' ),
	__( 'FAQs', 'woocommerce' )            => home_url( '/faqs/' ),
);
?>
																		</div>
																	</td>
																</tr>
															</table>
															<!-- End Content -->
														</td>
													</tr>
												</table>
												<!-- End Body -->
											</td>
										</tr>
									</table>
								</td>
							</tr>
							<tr>
								<td align="center" valign="top" bgcolor="#000000" style="background-color:#000000; padding:0;">
									<!-- Footer -->
									<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_footer" role="presentation" bgcolor="#000000" style="background-color:#000000;">
										<tr>
											<td height="4" bgcolor="#d30b2f" style="background-color:#d30b2f; height:4px; line-height:4px; font-size:0; padding:0;">&nbsp;</td>
										</tr>
										<tr>
											<td align="center" class="tw-pad" style="padding:36px 40px 8px; text-align:center;">
												<p style="margin:0; font-family:<?php echo $tw_heading_font; // phpcs:ignore ?>; font-size:18px; font-weight:900; line-height:130%; letter-spacing:1px; text-transform:uppercase; color:#ffffff;">
													<?php esc_html_e( 'Pakistan to the world.', 'woocommerce' ); ?><br>
													<span style="color:#d30b2f;"><?php esc_html_e( 'Thrive with us.', 'woocommerce' ); ?></span>
												</p>
											</td>
										</tr>
										<tr>
											<td align="center" style="padding:20px 24px 24px; text-align:center;">
												<?php
												$parts = array();
												foreach ( $tw_links as $label => $url ) {
													$parts[] = '<a href="' . esc_url( $url ) . '" target="_blank" style="' . esc_attr( $tw_link_style ) . '">' . esc_html( $label ) . '</a>';
												}
												echo implode( $tw_sep, $parts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												?>
											</td>
										</tr>
										<tr>
											<td valign="middle" id="credit" align="center" class="tw-pad" style="padding:20px 40px 32px; border-top:1px solid #222222; text-align:center; font-family:<?php echo $tw_body_font; // phpcs:ignore ?>; font-size:12px; line-height:160%; color:#8a8a8a;">
												<?php
												$email_footer_text = get_option( 'woocommerce_email_footer_text' );
												/** This filter is documented in woocommerce/templates/emails/email-styles.php */
												if ( apply_filters( 'woocommerce_is_email_preview', false ) ) {
													$text_transient    = get_transient( 'woocommerce_email_footer_text' );
													$email_footer_text = false !== $text_transient ? $text_transient : $email_footer_text;
												}
												echo wp_kses_post(
													wpautop(
														wptexturize(
															/** This filter is documented in woocommerce/templates/emails/email-footer.php */
															apply_filters( 'woocommerce_email_footer_text', $email_footer_text, $email )
														)
													)
												);
												?>
												<p style="margin:12px 0 0; font-size:10px; font-weight:700; letter-spacing:2.5px; text-transform:uppercase; color:#555555;">
													<?php esc_html_e( 'Built for gaming. Made for culture.', 'woocommerce' ); ?>
												</p>
											</td>
										</tr>
									</table>
									<!-- End Footer -->
								</td>
							</tr>
						</table>
					</div>
				</td>
				<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
			</tr>
		</table>
	</body>
</html>
