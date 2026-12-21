<?php
/**
 * Plugin Name:       VibePay for WooCommerce — 即刻收买断收款
 * Plugin URI:        https://github.com/jbuildtheweb/vibepay-for-woocommerce
 * Description:       支付宝即刻收（Vibe Pay DIRECT）买断收款网关：免营业执照，固定一口价商品托管购买页收款，按订单确认权益，自动复查到账。由 JBuildWeb 开源维护。
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            JBuildWeb
 * Author URI:        https://jbuildweb.com
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       vibepay-for-woocommerce
 * Requires Plugins:  woocommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'VIBEPAY_WC_VERSION', '1.0.0' );
define( 'VIBEPAY_WC_PATH', plugin_dir_path( __FILE__ ) );
define( 'VIBEPAY_WC_MAIN_FILE', __FILE__ );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once VIBEPAY_WC_PATH . 'includes/class-gateway.php';
	require_once VIBEPAY_WC_PATH . 'includes/class-blocks.php';

	add_filter( 'woocommerce_payment_gateways', function ( $gateways ) {
		$gateways[] = 'VibePay_WC_NowPayDirect_Gateway';
		return $gateways;
	} );
} );
