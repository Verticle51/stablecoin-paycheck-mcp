<?php
/**
 * Plugin Name:       Verticle51 Stablecoin Checkout for USDT, USDC and WooCommerce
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
 * Text Domain:       verticle51-stablecoin-checkout
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'ABSPATH' ) || exit;

define( 'V51SC_VERSION', '1.0.0' );
define( 'V51SC_FILE', __FILE__ );
define( 'V51SC_DIR', plugin_dir_path( __FILE__ ) );
define( 'V51SC_URL', plugin_dir_url( __FILE__ ) );
define( 'V51SC_GATEWAY_ID', 'v51sc_stablecoin' );
define( 'V51SC_CRON_HOOK', 'v51sc_check_open_orders' );

// Declare compatibility with WooCommerce High-Performance Order Storage and the block checkout.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', V51SC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', V51SC_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', 'v51sc_init', 11 );

// Must be registered at load time: WooCommerce fires `woocommerce_blocks_loaded` during plugins_loaded
// (priority 10), i.e. before v51sc_init runs.
add_action( 'woocommerce_blocks_loaded', 'v51sc_register_blocks_support' );

/**
 * Boot the plugin once WooCommerce is loaded.
 */
function v51sc_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}
	require_once V51SC_DIR . 'includes/class-v51sc-networks.php';
	require_once V51SC_DIR . 'includes/class-v51sc-api.php';
	require_once V51SC_DIR . 'includes/class-v51sc-gateway.php';
	require_once V51SC_DIR . 'includes/class-v51sc-checker.php';

	add_filter(
		'woocommerce_payment_gateways',
		function ( $gateways ) {
			$gateways[] = 'V51SC_Gateway';
			return $gateways;
		}
	);

	add_action( 'rest_api_init', array( 'V51SC_Checker', 'register_routes' ) );
	add_action( V51SC_CRON_HOOK, array( 'V51SC_Checker', 'cron_sweep' ) );
	add_filter( 'cron_schedules', 'v51sc_cron_schedules' );
	add_action( 'init', 'v51sc_ensure_cron' );

	add_filter( 'plugin_action_links_' . plugin_basename( V51SC_FILE ), 'v51sc_action_links' );
}

/**
 * Register the payment method with the WooCommerce block checkout.
 */
function v51sc_register_blocks_support() {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once V51SC_DIR . 'includes/class-v51sc-blocks.php';
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( $registry ) {
			$registry->register( new V51SC_Blocks() );
		}
	);
}

/**
 * Five-minute cron schedule used to confirm payments even if the customer closed the page.
 *
 * @param array $schedules Existing schedules.
 * @return array
 */
function v51sc_cron_schedules( $schedules ) {
	$schedules['v51sc_five_minutes'] = array(
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every five minutes (Verticle51 Stablecoin Checkout)', 'verticle51-stablecoin-checkout' ),
	);
	return $schedules;
}

/**
 * Make sure the background check is scheduled.
 */
function v51sc_ensure_cron() {
	if ( ! wp_next_scheduled( V51SC_CRON_HOOK ) ) {
		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'v51sc_five_minutes', V51SC_CRON_HOOK );
	}
}

/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function v51sc_action_links( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . V51SC_GATEWAY_ID );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'verticle51-stablecoin-checkout' ) . '</a>' );
	return $links;
}

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( V51SC_CRON_HOOK );
	}
);
