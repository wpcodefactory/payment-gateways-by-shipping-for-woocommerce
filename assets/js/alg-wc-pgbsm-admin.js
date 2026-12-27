/**
 * Payment Gateways by Shipping for WooCommerce - Admin JavaScript
 *
 * @version 1.7.0
 * @since   1.6.0
 *
 * @author WPFactory
 */

jQuery(document).ready(function () {
	jQuery(".alg-wc-pgbsm-select-all, .alg-wc-pgbsm-deselect-all").click(
		function (event) {
			event.preventDefault();
			jQuery(this)
				.closest("td")
				.find("select.wc-enhanced-select")
				.find("option")
				.prop("selected", jQuery(this).hasClass("alg-wc-pgbsm-select-all"))
				.end()
				.trigger("change");
		}
	);
});
