<?php
/**
 * Order statuses after Processing: Confirmed (agent confirmed by phone) and Shipped (set by hand).
 *
 * Flow: Processing → Confirmed (email) → Shipped (email) → Completed (existing email).
 * Both emails appear under WooCommerce → Settings → Emails.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Leopards tracking details for the shipped email.
 * The number is saved by the Leopards Courier plugin as the order meta "_lcw_cn".
 * A tracking page link is added only if a site sets the filter "thrives_courier_tracking_url".
 *
 * @param WC_Order|mixed $order Order being emailed.
 * @return array{cn: string, url: string}|null Null when no tracking number is saved.
 */
/*function thrives_shipped_tracking( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return null;
	}

	$cn = trim( (string) $order->get_meta( '_lcw_cn' ) );
	if ( '' === $cn ) {
		return null;
	}

	$url = (string) apply_filters( 'thrives_courier_tracking_url', '', $cn, $order );

	return array(
		'cn'  => $cn,
		'url' => esc_url( $url ),
	);
}*/



function thrives_shipped_tracking( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return null;
	}

	// New: CN saved by the "Leopards Courier add-on" plugin.
	// It can hold several CNs ("LE111,LE222") after a re-booking; use the latest.
	$raw = (string) $order->get_meta( 'leopards-courier-settings-tracking_no' );

	// Old orders: CN saved by the Operations plugin.
	if ( '' === trim( $raw ) ) {
		$raw = (string) $order->get_meta( '_lcw_cn' );
	}

	$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
	$cn    = $parts ? (string) end( $parts ) : '';

	if ( '' === $cn ) {
		return null;
	}

	$url = (string) apply_filters( 'thrives_courier_tracking_url', '', $cn, $order );

	return array(
		'cn'  => $cn,
		'url' => esc_url( $url ),
	);
}

/**
 * The two custom statuses, keyed the way WooCommerce stores them.
 *
 * @return array<string, string>
 */
function thrives_order_custom_statuses() {
	return array(
		'wc-confirmed' => _x( 'Confirmed', 'Order status', 'hello-elementor-child' ),
		'wc-shipped'   => _x( 'Shipped', 'Order status', 'hello-elementor-child' ),
	);
}

/**
 * Register the statuses with WordPress.
 */
add_action(
	'init',
	function () {
		register_post_status(
			'wc-confirmed',
			array(
				'label'                     => _x( 'Confirmed', 'Order status', 'hello-elementor-child' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop( 'Confirmed <span class="count">(%s)</span>', 'Confirmed <span class="count">(%s)</span>', 'hello-elementor-child' ),
			)
		);

		register_post_status(
			'wc-shipped',
			array(
				'label'                     => _x( 'Shipped', 'Order status', 'hello-elementor-child' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop( 'Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>', 'hello-elementor-child' ),
			)
		);
	}
);

/**
 * Show the statuses in the order status dropdown, bulk actions and filters.
 * They sit straight after Processing.
 */
add_filter(
	'wc_order_statuses',
	function ( $statuses ) {
		$custom = thrives_order_custom_statuses();
		$out    = array();
		foreach ( $statuses as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'wc-processing' === $key ) {
				$out += $custom;
			}
		}
		$out += $custom;

		return $out;
	}
);

/**
 * Confirmed and Shipped orders are paid orders for reporting, like Processing.
 * Keys here have no "wc-" prefix.
 */
add_filter(
	'woocommerce_order_is_paid_statuses',
	function ( $statuses ) {
		return array_values( array_unique( array_merge( $statuses, array( 'confirmed', 'shipped' ) ) ) );
	}
);

add_filter(
	'woocommerce_reports_order_statuses',
	function ( $statuses ) {
		return array_values( array_unique( array_merge( $statuses, array( 'confirmed', 'shipped' ) ) ) );
	}
);

/*
 * Email classes. WC_Email is needed at load time for the classes to extend it.
 */
if ( ! class_exists( 'WC_Email' ) && defined( 'WC_ABSPATH' ) ) {
	require_once WC_ABSPATH . 'includes/emails/class-wc-email.php';
}

if ( class_exists( 'WC_Email' ) ) {

	/**
	 * Shared behaviour for the status emails: send on status change, use the theme templates.
	 */
	abstract class Thrives_Email_Order_Status_Base extends WC_Email {

		/**
		 * Order status (without "wc-") that sends this email.
		 *
		 * @var string
		 */
		protected $trigger_status = '';

		public function __construct() {
			$this->customer_email = true;
			$this->placeholders   = array(
				'{order_date}'   => '',
				'{order_number}' => '',
			);

			add_action( 'woocommerce_order_status_' . $this->trigger_status, array( $this, 'trigger' ), 10, 2 );

			parent::__construct();
		}

		/**
		 * Send the email when the order reaches this status.
		 *
		 * @param int           $order_id Order ID.
		 * @param WC_Order|bool $order    Order, if WooCommerce already loaded it.
		 */
		public function trigger( $order_id, $order = false ) {
			$this->setup_locale();

			if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
				$order = wc_get_order( $order_id );
			}

			if ( is_a( $order, 'WC_Order' ) ) {
				$this->object                         = $order;
				$this->recipient                      = $order->get_billing_email();
				$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
				$this->placeholders['{order_number}'] = $order->get_order_number();
			}

			if ( $this->is_enabled() && $this->get_recipient() ) {
				$this->send(
					$this->get_recipient(),
					$this->get_subject(),
					$this->get_content(),
					$this->get_headers(),
					$this->get_attachments()
				);
			}

			$this->restore_locale();
		}

		public function get_content_html() {
			return wc_get_template_html(
				$this->template_html,
				array(
					'order'              => $this->object,
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'sent_to_admin'      => false,
					'plain_text'         => false,
					'email'              => $this,
				)
			);
		}

		public function get_content_plain() {
			return wc_get_template_html(
				$this->template_plain,
				array(
					'order'              => $this->object,
					'email_heading'      => $this->get_heading(),
					'additional_content' => $this->get_additional_content(),
					'sent_to_admin'      => false,
					'plain_text'         => true,
					'email'              => $this,
				)
			);
		}
	}

	/**
	 * Agent confirmed the order by phone.
	 */
	class Thrives_Email_Order_Confirmed extends Thrives_Email_Order_Status_Base {

		protected $trigger_status = 'confirmed';

		public function __construct() {
			$this->id             = 'customer_order_confirmed';
			$this->title          = __( 'Order confirmed', 'hello-elementor-child' );
			$this->description    = __( 'Sent to the customer when the order is set to Confirmed after the agent calls to confirm it.', 'hello-elementor-child' );
			$this->template_html  = 'emails/customer-order-confirmed.php';
			$this->template_plain = 'emails/plain/customer-order-confirmed.php';

			parent::__construct();
		}

		public function get_default_subject() {
			return __( 'Your order {order_number} is confirmed', 'hello-elementor-child' );
		}

		public function get_default_heading() {
			return __( 'Your order is confirmed', 'hello-elementor-child' );
		}
	}

	/**
	 * Order has left the studio.
	 */
	class Thrives_Email_Order_Shipped extends Thrives_Email_Order_Status_Base {

		protected $trigger_status = 'shipped';

		public function __construct() {
			$this->id             = 'customer_order_shipped';
			$this->title          = __( 'Order shipped', 'hello-elementor-child' );
			$this->description    = __( 'Sent to the customer when the order is set to Shipped from the dashboard.', 'hello-elementor-child' );
			$this->template_html  = 'emails/customer-order-shipped.php';
			$this->template_plain = 'emails/plain/customer-order-shipped.php';

			parent::__construct();
		}

		public function get_default_subject() {
			return __( 'Your order {order_number} is on its way', 'hello-elementor-child' );
		}

		public function get_default_heading() {
			return __( 'It’s on its way', 'hello-elementor-child' );
		}
	}

	/**
	 * Register both emails so they show under WooCommerce → Settings → Emails.
	 */
	add_filter(
		'woocommerce_email_classes',
		function ( $emails ) {
			$emails['Thrives_Email_Order_Confirmed'] = new Thrives_Email_Order_Confirmed();
			$emails['Thrives_Email_Order_Shipped']   = new Thrives_Email_Order_Shipped();

			return $emails;
		}
	);
}
