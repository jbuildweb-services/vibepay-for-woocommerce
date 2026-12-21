<?php
/**
 * WooCommerce Blocks 结账兼容：把即刻收网关注册为 Block 支付方式。
 */
defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {

	class VibePay_WC_Blocks_Method extends Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {

		protected $name = 'vibepay_wc_nowpaydirect';

		public function initialize() {
			$this->settings = get_option( 'woocommerce_vibepay_wc_nowpaydirect_settings', [] );
		}

		public function is_active() {
			return ! empty( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
		}

		public function get_payment_method_script_handles() {
			$handle = 'vibepay-wc-blocks';
			if ( ! wp_script_is( $handle, 'registered' ) ) {
				wp_register_script(
					$handle,
					plugin_dir_url( VIBEPAY_WC_MAIN_FILE ) . 'assets/blocks.js',
					[ 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ],
					VIBEPAY_WC_VERSION,
					true
				);
			}
			return [ $handle ];
		}

		public function get_payment_method_data() {
			return [
				'title'       => $this->settings['title'] ?? '',
				'description' => $this->settings['description'] ?? '',
			];
		}
	}

	add_action( 'woocommerce_blocks_payment_method_type_registration', function ( $registry ) {
		if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}
		$registry->register( new VibePay_WC_Blocks_Method() );
	} );

} // end class_exists guard
