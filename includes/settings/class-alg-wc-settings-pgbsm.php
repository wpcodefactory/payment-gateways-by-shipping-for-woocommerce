<?php
/**
 * Payment Gateways by Shipping for WooCommerce - Settings
 *
 * @version 1.7.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Payment_Gateways_by_Shipping\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Settings_PGBSM' ) ) :

	/**
	 * Alg_WC_Settings_PGBSM class.
	 *
	 * @version 1.7.0
	 * @since   1.0.0
	 */
	class Alg_WC_Settings_PGBSM extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id    = 'alg_wc_pgbsm';
			$this->label = __( 'Payment Gateways by Shipping', 'payment-gateways-by-shipping-for-woocommerce' );

			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-pgbsm-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-pgbsm-settings-general.php';

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Output.
			add_action( 'woocommerce_admin_field_alg_wc_pgbsm_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_pgbsm_card_end', array( $this, 'output_card_end' ) );
			add_action( 'woocommerce_admin_field_alg_wc_pgbsm_pro_card', array( $this, 'output_pro_card' ) );
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @return bool
		 */
		public function is_plugin_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Enqueue admin styles.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param string $hook The current admin page hook.
		 */
		public function enqueue_admin_styles( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}

			// Styles.
			wp_enqueue_style(
				'alg-wc-pgbsm-admin-settings',
				alg_wc_pgbsm()->plugin_url() . '/assets/css/alg-wc-pgbsm-admin.css',
				array(),
				alg_wc_pgbsm()->version . '.' . filemtime( dirname( __DIR__, 2 ) . '/assets/css/alg-wc-pgbsm-admin.css' ) // Caches must not serve an older file.
			);
		}

		/**
		 * Output the bar at the top of the settings: logo, name, version and links.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 */
		public function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			$this->remove_library_title();
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-pgbsm-header wpfam-woocommerce-layout__header">
				<div class="alg-wc-pgbsm-header__top">
					<img src="<?php echo esc_url( alg_wc_pgbsm()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-pgbsm-header__name">
						<h1><?php esc_html_e( 'WooCommerce Payment Gateways by Shipping Method', 'payment-gateways-by-shipping-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'payment-gateways-by-shipping-for-woocommerce' ), alg_wc_pgbsm()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-pgbsm-header__links">
						<a href="https://wpfactory.com/docs/" target="_blank"><?php esc_html_e( 'Documentation', 'payment-gateways-by-shipping-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'payment-gateways-by-shipping-for-woocommerce' ); ?></a>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output sections.
		 *
		 * There is only one section, so no list of sections is needed.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 */
		public function output_sections() {}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 */
		public function output() {
			global $current_section;

			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_pgbsm_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_pgbsm_card_end' );
				}
			}

			// Pro version.
			$pro_box = apply_filters( 'alg_wc_pgbsm_settings', $this->get_pro_box_html() );
			if ( '' !== $pro_box && '' === (string) $current_section ) {
				$fields = $this->add_pro_fields( $fields );
			}

			echo '<div class="alg-wc-pgbsm' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-pgbsm-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * Output card start.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-pgbsm-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get URL of the Pro version.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/payment-gateways-by-shipping-for-woocommerce/';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'Hide a gateway for chosen shipping methods', 'payment-gateways-by-shipping-for-woocommerce' ),
				__( 'Rules for single pickup locations', 'payment-gateways-by-shipping-for-woocommerce' ),
				__( 'Your own message when no gateway is left', 'payment-gateways-by-shipping-for-woocommerce' ),
				__( 'A fallback gateway when nothing else is left', 'payment-gateways-by-shipping-for-woocommerce' ),
			);
			return '<div class="alg-wc-pgbsm-card alg-wc-pgbsm-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'payment-gateways-by-shipping-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'payment-gateways-by-shipping-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Add fields that show what is in the Pro version. They are disabled and never saved.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param array $fields Fields.
		 *
		 * @return array
		 */
		public function add_pro_fields( $fields ) {
			$result = array();
			foreach ( $fields as $field ) {
				if ( 'title' === $field['type'] && $this->id . '__reset_options' === $field['id'] ) {
					$card_start = array_pop( $result );
					$result[]   = array(
						'type'  => 'alg_wc_pgbsm_pro_card',
						'title' => __( 'More Rules', 'payment-gateways-by-shipping-for-woocommerce' ),
						'desc'  => '',
						'rows'  => array(
							__( 'Hide for shipping methods', 'payment-gateways-by-shipping-for-woocommerce' )       => __( 'For example, hide "Direct bank transfer" for "Express delivery" and keep it for everything else.', 'payment-gateways-by-shipping-for-woocommerce' ),
							__( 'Single pickup locations', 'payment-gateways-by-shipping-for-woocommerce' )         => __( 'For example, "Cash on delivery" for pickup in Austin, not in Dallas.', 'payment-gateways-by-shipping-for-woocommerce' ),
							__( 'Message when no gateway is left', 'payment-gateways-by-shipping-for-woocommerce' ) => __( 'Tell customers what to do instead of the WooCommerce text.', 'payment-gateways-by-shipping-for-woocommerce' ),
							__( 'Fallback gateway', 'payment-gateways-by-shipping-for-woocommerce' )                => __( 'Shown when your rules hide all gateways.', 'payment-gateways-by-shipping-for-woocommerce' ),
						),
					);
					$result[]   = $card_start;
				}
				$result[] = $field;
			}
			return $result;
		}

		/**
		 * Output a card that is only in the Pro version.
		 *
		 * @version 1.7.0
		 * @since   1.7.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_card( $field ) {
			?>
			<div class="alg-wc-pgbsm-card is-pro">
				<div class="alg-wc-pgbsm-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-pgbsm-pro-badge"><?php esc_html_e( 'Pro', 'payment-gateways-by-shipping-for-woocommerce' ); ?></span></h2>
						<?php if ( '' !== $field['desc'] ) : ?>
							<p><?php echo esc_html( $field['desc'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'payment-gateways-by-shipping-for-woocommerce' ); ?></a>
				</div>
				<?php if ( ! empty( $field['rows'] ) ) : ?>
					<table class="form-table">
						<?php foreach ( $field['rows'] as $title => $desc ) : ?>
							<tr>
								<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
								<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get settings.
		 *
		 * @version 1.2.0
		 * @since   1.0.0
		 */
		public function get_settings() {
			global $current_section;
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				array(
					array(
						'title' => __( 'Reset Settings', 'payment-gateways-by-shipping-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'    => __( 'Reset section settings', 'payment-gateways-by-shipping-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'payment-gateways-by-shipping-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'payment-gateways-by-shipping-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				$switches = alg_wc_pgbsm()->get_recommended_options();
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}

				// The other list (shipping methods or instances) is not reset. If it has rules, they must work as before.
				if ( alg_wc_pgbsm()->has_rules() ) {
					array_map( 'update_option', array_keys( $switches ), $switches );
				} else {
					alg_wc_pgbsm()->set_recommended_options();
				}

				add_action( 'admin_notices', array( $this, 'admin_notice_settings_reset' ) );
			}
		}

		/**
		 * Admin notice settings reset.
		 *
		 * @version 1.5.0
		 * @since   1.1.0
		 */
		public function admin_notice_settings_reset() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'payment-gateways-by-shipping-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save settings.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function save() {
			parent::save();
			$this->maybe_reset_settings();
		}
	}

endif;

return new Alg_WC_Settings_PGBSM();
