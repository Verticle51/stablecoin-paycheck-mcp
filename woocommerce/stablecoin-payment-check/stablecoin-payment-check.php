<?php
/**
 * Plugin Name:       Stablecoin Payment Check – Accept USDT & USDC for WooCommerce
 * Plugin URI:        https://github.com/Verticle51/stablecoin-paycheck-mcp
 * Description:       Accept USDT and USDC payments straight to your own wallet (Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum, Solana). Orders are marked paid automatically once the payment is confirmed on-chain. Non-custodial: funds go directly to you.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Eron Sherman
 * Author URI:        https://paycheck-api-2rrb.onrender.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       stablecoin-payment-check
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package StablecoinPaymentCheck
 */

defined( 'ABSPATH' ) || exit;

define( 'SPC_VERSION', '1.0.0' );
define( 'SPC_FILE', __FILE__ );
define( 'SPC_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPC_URL', plugin_dir_url( __FILE__ ) );
define( 'SPC_GATEWAY_ID', 'stablecoin_paycheck' );
define( 'SPC_CRON_HOOK', 'spc_check_open_orders' );

// Declare compatibility with WooCommerce High-Performance Order Storage and the block checkout.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SPC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SPC_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', 'spc_init', 11 );

// Must be registered at load time: WooCommerce fires `woocommerce_blocks_loaded` during plugins_loaded
// (priority 10), i.e. before spc_init runs.
add_action( 'woocommerce_blocks_loaded', 'spc_register_blocks_support' );

/**
 * Boot the plugin once WooCommerce is loaded.
 */
function spc_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}
	require_once SPC_DIR . 'includes/class-spc-networks.php';
	require_once SPC_DIR . 'includes/class-spc-api.php';
	require_once SPC_DIR . 'includes/class-spc-gateway.php';
	require_once SPC_DIR . 'includes/class-spc-checker.php';

	add_filter(
		'woocommerce_payment_gateways',
		function ( $gateways ) {
			$gateways[] = 'SPC_Gateway';
			return $gateways;
		}
	);

	add_action( 'rest_api_init', array( 'SPC_Checker', 'register_routes' ) );
	add_action( SPC_CRON_HOOK, array( 'SPC_Checker', 'cron_sweep' ) );
	add_filter( 'cron_schedules', 'spc_cron_schedules' );
	add_action( 'init', 'spc_ensure_cron' );

	add_filter( 'plugin_action_links_' . plugin_basename( SPC_FILE ), 'spc_action_links' );
}

/**
 * Register the payment method with the WooCommerce block checkout.
 */
function spc_register_blocks_support() {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once SPC_DIR . 'includes/class-spc-blocks.php';
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( $registry ) {
			$registry->register( new SPC_Blocks() );
		}
	);
}

/**
 * Five-minute cron schedule used to confirm payments even if the customer closed the page.
 *
 * @param array $schedules Existing schedules.
 * @return array
 */
function spc_cron_schedules( $schedules ) {
	$schedules['spc_five_minutes'] = array(
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every five minutes (Stablecoin Payment Check)', 'stablecoin-payment-check' ),
	);
	return $schedules;
}

/**
 * Make sure the background check is scheduled.
 */
function spc_ensure_cron() {
	if ( ! wp_next_scheduled( SPC_CRON_HOOK ) ) {
		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'spc_five_minutes', SPC_CRON_HOOK );
	}
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function spc_action_links( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . SPC_GATEWAY_ID );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'stablecoin-payment-check' ) . '</a>' );
	return $links;
}

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( SPC_CRON_HOOK );
	}
);
