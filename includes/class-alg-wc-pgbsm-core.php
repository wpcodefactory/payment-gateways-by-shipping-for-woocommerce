<?php
/**
 * Payment Gateways by Shipping for WooCommerce - Core Class
 *
 * @version 1.7.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Payment_Gateways_by_Shipping
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_PGBSM_Core' ) ) :

	/**
	 * Alg_WC_PGBSM_Core class.
	 *
	 * @version 1.7.0
	 * @since   1.0.0
	 */
	class Alg_WC_PGBSM_Core {

		/**
		 * Use shipping instance.
		 *
		 * @version 1.5.0
		 * @since   1.5.0
		 *
		 * @var bool
		 */
		public $use_shipping_instance;

		/**
		 * Messages that were logged in this request.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @var array
		 */
		protected $logged = array();

		/**
		 * Constructor.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->use_shipping_instance = ( 'yes' === get_option( 'alg_wc_pgbsm_use_shipping_instance', 'no' ) );

			add_filter(
				'woocommerce_available_payment_gateways',
				array( $this, 'available_payment_gateways' ),
				PHP_INT_MAX,
				1
			);

			add_action(
				'woocommerce_before_calculate_totals',
				array( $this, 'maybe_reset_chosen_payment_method' ),
				1,
				0
			);
		}

		/**
		 * Maybe reset chosen payment method.
		 *
		 * @version 1.7.0
		 * @since   1.3.0
		 *
		 * @todo (dev) Test with https://wpfactory.com/blog/how-to-add-cart-fees-in-woocommerce-with-php/.
		 * @todo (dev) `woocommerce_cart_calculate_fees` instead of `woocommerce_before_calculate_totals`?
		 * @todo (dev) `wc_smart_cod_fee`: `return ( ! in_array( 'cod', array_keys( WC()->payment_gateways->get_available_payment_gateways() ) ) ? 0 : $fee )`?
		 */
		public function maybe_reset_chosen_payment_method() {
			if (
				'yes' !== get_option( 'alg_wc_pgbsm_reset_payment_method_on_totals', 'no' ) ||
				! WC()->session // No customer, e.g., totals are calculated by a cron job.
			) {
				return;
			}

			// phpcs:disable WordPress.Security.NonceVerification.Missing
			$chosen_payment_method = (string) WC()->session->get( 'chosen_payment_method' );
			if (
				'' !== $chosen_payment_method ||
				isset( $_POST['payment_method'] )
			) {
				$available_gateways = WC()->payment_gateways->get_available_payment_gateways();
				$available_gateways = array_keys( $available_gateways );
				if (
					isset( $_POST['payment_method'] ) &&
					! in_array( $_POST['payment_method'], $available_gateways, true )
				) {
					$_POST['payment_method'] = '';
				}
				if (
					'' !== $chosen_payment_method &&
					! in_array( $chosen_payment_method, $available_gateways, true )
				) {
					WC()->session->set( 'chosen_payment_method', '' );
				}
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}

		/**
		 * Available payment gateways.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 *
		 * @param array $available_gateways Array of available payment gateways.
		 *
		 * @return array Modified array of available payment gateways.
		 *
		 * @todo (dev) Optionally `maybe_reset_chosen_payment_method()` right after `unset()`?
		 */
		public function available_payment_gateways( $available_gateways ) {
			$all_gateways = $available_gateways;
			foreach ( $available_gateways as $key => $gateway ) {
				$enable_for_methods = get_option(
					'alg_wc_pgbsm_enable_' . ( $this->use_shipping_instance ? 'instance_' : '' ) . $key,
					''
				);
				if (
					! empty( $enable_for_methods ) &&
					! $this->check_if_enabled_for_methods( $key, $enable_for_methods )
				) {
					$this->log_hidden_gateway( $gateway, $enable_for_methods );
					unset( $available_gateways[ $key ] );
				}
			}

			/**
			 * Filters the gateways that are left by the shipping rules.
			 *
			 * @since 1.7.0
			 *
			 * @param array             $available_gateways Gateways that are left.
			 * @param array             $all_gateways       Gateways before the shipping rules.
			 * @param Alg_WC_PGBSM_Core $core               Core object.
			 */
			return apply_filters( 'alg_wc_pgbsm_available_payment_gateways', $available_gateways, $all_gateways, $this );
		}

		/**
		 * Get the order that is being paid on the "Pay for order" page.
		 *
		 * WooCommerce AJAX requests work with the cart, so the order is ignored there.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @return WC_Order|false
		 */
		public function get_order_pay_order() {
			if ( ! is_wc_endpoint_url( 'order-pay' ) ) {
				return false;
			}
			$wc_ajax_action = get_query_var( 'wc-ajax' );
			if ( $wc_ajax_action && doing_action( 'wc_ajax_' . $wc_ajax_action ) ) {
				return false;
			}
			$order = wc_get_order( absint( get_query_var( 'order-pay' ) ) );
			return ( is_a( $order, 'WC_Order' ) ? $order : false );
		}

		/**
		 * Get the shipping methods that are chosen now: in the order that is being paid, or in the cart.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @return array|null Array of methods, each with "id", "method_id", "instance_id", "title" and "location"; one per package.
		 *                    Empty array if nothing is chosen yet. Null if no shipping is needed.
		 */
		public function get_chosen_methods() {
			// Order.
			$order = $this->get_order_pay_order();
			if ( $order ) {
				$methods = array();
				foreach ( $order->get_shipping_methods() as $item ) {
					$methods[] = array(
						'id'          => $item->get_method_id() . ':' . $item->get_instance_id(),
						'method_id'   => $item->get_method_id(),
						'instance_id' => (string) $item->get_instance_id(),
						'title'       => $item->get_name(),
						'location'    => (string) $item->get_meta( 'pickup_location' ),
					);
				}
				return ( ! empty( $methods ) ? $methods : null );
			}

			// Cart.
			$needs_shipping = ( WC()->cart && WC()->cart->needs_shipping() );
			if ( ! apply_filters( 'woocommerce_cart_needs_shipping', $needs_shipping ) || ! WC()->session ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				return null;
			}

			$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
			$packages = WC()->shipping()->get_packages();

			// Choices for packages that are not in the cart any more.
			$chosen_for_packages = array_intersect_key( $chosen, $packages );
			if ( ! empty( $chosen_for_packages ) ) {
				$chosen = $chosen_for_packages;
			}

			$methods = array();
			foreach ( $chosen as $package_key => $id ) {
				$id   = (string) $id;
				$rate = ( isset( $packages[ $package_key ]['rates'][ $id ] ) ? $packages[ $package_key ]['rates'][ $id ] : false );
				if ( '' === $id ) {
					$methods[] = array(
						'id'          => '',
						'method_id'   => '',
						'instance_id' => '',
						'title'       => '',
						'location'    => '',
					);
					continue;
				}
				$meta      = ( $rate ? $rate->get_meta_data() : array() );
				$methods[] = array(
					'id'          => $id,
					'method_id'   => ( $rate ? (string) $rate->get_method_id() : $this->get_method_id_from_rate_id( $id ) ),
					'instance_id' => ( $rate && $rate->get_instance_id() ? (string) $rate->get_instance_id() : $this->get_instance_id_from_rate_id( $id ) ),
					'title'       => ( $rate ? $rate->get_label() : '' ),
					'location'    => ( isset( $meta['pickup_location'] ) ? (string) $meta['pickup_location'] : '' ),
				);
			}
			return $methods;
		}

		/**
		 * Get method ID from rate ID, e.g., "flat_rate" from "flat_rate:1".
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param string $rate_id Rate ID.
		 *
		 * @return string
		 */
		public function get_method_id_from_rate_id( $rate_id ) {
			$result = '';
			foreach ( array_keys( WC()->shipping()->get_shipping_methods() ) as $method_id ) {
				if ( 0 === strpos( $rate_id, (string) $method_id ) && strlen( $method_id ) > strlen( $result ) ) {
					$result = (string) $method_id;
				}
			}
			return ( '' !== $result ? $result : strtok( $rate_id, ':' ) );
		}

		/**
		 * Get instance ID from rate ID, e.g., "1" from "flat_rate:1".
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param string $rate_id Rate ID.
		 *
		 * @return string Empty string if there is no instance ID.
		 */
		public function get_instance_id_from_rate_id( $rate_id ) {
			/**
			 * Table Rate Shipping for WooCommerce by WebFactory.
			 *
			 * @see https://wordpress.org/plugins/woocommerce-easy-table-rate-shipping/
			 */
			$parts = ( 0 === strpos( $rate_id, 'jem_table_rate_' ) ? array_slice( explode( '_', $rate_id ), 2 ) : explode( ':', $rate_id ) );
			return ( isset( $parts[1] ) && is_numeric( $parts[1] ) ? $parts[1] : '' );
		}

		/**
		 * Is the chosen shipping method in the list from the settings.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param array $method One of the methods from `get_chosen_methods()`.
		 * @param array $list   List from the settings.
		 *
		 * @return bool
		 */
		public function is_method_in_list( $method, $list ) {
			$result = false;
			$list   = array_map( 'strval', (array) $list );
			if ( '' !== $method['id'] ) {
				if ( 'pickup_location' === $method['method_id'] ) {
					// Its number is the number of the location, not of a shipping instance.
					$result = in_array( 'pickup_location', $list, true );
				} elseif ( $this->use_shipping_instance ) {
					$result = ( '' !== $method['instance_id'] && in_array( $method['instance_id'], $list, true ) );
				} else {
					$result = ( in_array( $method['method_id'], $list, true ) || in_array( $method['id'], $list, true ) );
				}
			}

			/**
			 * Filters whether the chosen shipping method is in the list from the settings.
			 *
			 * @since 1.7.0
			 *
			 * @param bool  $result Is in the list.
			 * @param array $method Chosen shipping method.
			 * @param array $list   List from the settings.
			 */
			return (bool) apply_filters( 'alg_wc_pgbsm_is_method_in_list', $result, $method, $list );
		}

		/**
		 * Check if enabled for methods.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 *
		 * @param string $gateway_key        The payment gateway key.
		 * @param array  $enable_for_methods The enabled shipping methods for the gateway.
		 *
		 * @see https://woocommerce.github.io/code-reference/classes/WC-Gateway-COD.html#method_is_available
		 *
		 * @todo (dev) Cache result?
		 */
		public function check_if_enabled_for_methods( $gateway_key, $enable_for_methods ) {
			if ( empty( $enable_for_methods ) ) {
				return true;
			}
			$option = ( $this->get_order_pay_order() ? 'alg_wc_pgbsm_order_pay' : 'alg_wc_pgbsm_improved_matching' );
			if ( 'yes' === get_option( $option, 'no' ) ) {
				return $this->check_chosen_methods( $enable_for_methods );
			}
			return $this->check_first_chosen_method( $enable_for_methods );
		}

		/**
		 * Check all chosen methods: each package must be shipped by a method from the list.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param array $enable_for_methods The enabled shipping methods for the gateway.
		 *
		 * @return bool
		 */
		public function check_chosen_methods( $enable_for_methods ) {
			$methods = $this->get_chosen_methods();
			if ( null === $methods ) {
				return true;
			}
			foreach ( $methods as $method ) {
				if ( ! $this->is_method_in_list( $method, $enable_for_methods ) ) {
					return false;
				}
			}
			return ! empty( $methods );
		}

		/**
		 * Check the only chosen method. This is how the rules worked before v1.7.0, stores that were set up then keep it.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param array $enable_for_methods The enabled shipping methods for the gateway.
		 *
		 * @return bool
		 */
		protected function check_first_chosen_method( $enable_for_methods ) {
			$order          = null;
			$needs_shipping = false;

			// Test if shipping is needed first.
			if ( WC()->cart && WC()->cart->needs_shipping() ) {
				$needs_shipping = true;
			} elseif ( is_page( wc_get_page_id( 'checkout' ) ) && 0 < get_query_var( 'order-pay' ) ) {
				$order_id = absint( get_query_var( 'order-pay' ) );
				$order    = wc_get_order( $order_id );

				// Test if order needs shipping.
				if ( $order ) {
					foreach ( $order->get_items() as $item ) {
						$_product = $item->get_product();
						if ( $_product && $_product->needs_shipping() ) {
							$needs_shipping = true;
							break;
						}
					}
				}
			}

			$needs_shipping = apply_filters( 'woocommerce_cart_needs_shipping', $needs_shipping ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

			if ( ! $needs_shipping ) {
				return true;
			}

			// Order.
			if ( is_object( $order ) ) {
				$check_method = (string) $order->get_shipping_method();
			} else {
				if ( ! WC()->session ) {
					return true; // No customer, so nothing to check.
				}

				// Only apply if all packages are being shipped via chosen methods.
				$chosen_shipping_methods = array_unique( (array) WC()->session->get( 'chosen_shipping_methods', array() ) );
				$check_method            = ( 1 === count( $chosen_shipping_methods ) ? (string) reset( $chosen_shipping_methods ) : '' );
			}
			if ( '' === $check_method ) {
				return false;
			}

			// All pickup locations, or (in Pro) one of them. It could not be selected before v1.7.0 when using shipping instances.
			if ( 0 === strpos( $check_method, 'pickup_location:' ) ) {
				foreach ( (array) $this->get_chosen_methods() as $method ) {
					if ( $check_method === $method['id'] && $this->is_method_in_list( $method, $enable_for_methods ) ) {
						return true;
					}
				}
			}

			// Shipping method instance.
			if ( $this->use_shipping_instance ) {
				$parts = (
					0 === strpos( $check_method, 'jem_table_rate_' ) ?
					array( '', $this->get_instance_id_from_rate_id( $check_method ) ) :
					explode( ':', $check_method, 2 )
				);
				return ( isset( $parts[1] ) && is_numeric( $parts[1] ) && in_array( $parts[1], (array) $enable_for_methods, true ) );
			}

			// Shipping method.
			foreach ( (array) $enable_for_methods as $method_id ) {
				if ( 0 === strpos( $check_method, (string) $method_id ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Log hidden gateway.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param WC_Payment_Gateway $gateway Gateway.
		 * @param array              $list    List from the settings.
		 * @param bool               $is_hide Is it a "hide for" list.
		 */
		public function log_hidden_gateway( $gateway, $list, $is_hide = false ) {
			if ( 'yes' !== get_option( 'alg_wc_pgbsm_log_hidden', 'no' ) ) {
				return;
			}

			$chosen = array();
			foreach ( (array) $this->get_chosen_methods() as $method ) {
				if ( '' !== $method['id'] ) {
					$chosen[] = trim( wp_strip_all_tags( $method['title'] ) . ' (' . $method['id'] . ')' );
				}
			}
			$chosen = ( ! empty( $chosen ) ? implode( ', ', $chosen ) : __( 'nothing yet', 'payment-gateways-by-shipping-for-woocommerce' ) );

			$message = sprintf(
				(
					$is_hide ?
					/* Translators: %1$s: Gateway title, %2$s: List of shipping methods, %3$s: Chosen shipping method. */
					__( '%1$s was hidden. It is hidden for these shipping methods: %2$s. The customer has chosen: %3$s.', 'payment-gateways-by-shipping-for-woocommerce' ) :
					/* Translators: %1$s: Gateway title, %2$s: List of shipping methods, %3$s: Chosen shipping method. */
					__( '%1$s was hidden. It is shown only for these shipping methods: %2$s. The customer has chosen: %3$s.', 'payment-gateways-by-shipping-for-woocommerce' )
				),
				wp_strip_all_tags( $gateway->get_title() ) . " ({$gateway->id})",
				implode( ', ', (array) $list ),
				$chosen
			);

			if ( ! in_array( $message, $this->logged, true ) ) {
				$this->logged[] = $message;
				wc_get_logger()->info( $message, array( 'source' => 'payment-gateways-by-shipping' ) );
			}
		}
	}

endif;

return new Alg_WC_PGBSM_Core();
