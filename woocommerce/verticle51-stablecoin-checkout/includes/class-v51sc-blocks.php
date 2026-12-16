<?php
/**
 * Block checkout integration.
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Registers the payment method with the Cart & Checkout blocks.
 */
final class V51SC_Blocks extends AbstractPaymentMethodType {

	/**
	 * Payment method name (matches the gateway id).
	 *
	 * @var string
	 */
	protected $name = V51SC_GATEWAY_ID;

	/**
	 * Gateway.
	 *
	 * @var V51SC_Gateway|null
	 */
	private $gateway;

	/**
	 * Load settings.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_' . V51SC_GATEWAY_ID . '_settings', array() );
		$gateways       = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$this->gateway  = isset( $gateways[ V51SC_GATEWAY_ID ] ) ? $gateways[ V51SC_GATEWAY_ID ] : null;
	}

	/**
	 * Active when the gateway is available.
	 *
	 * @return bool
	 */
	public function is_active() {
		return $this->gateway && $this->gateway->is_available();
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		wp_register_script(
			'v51sc-blocks',
			V51SC_URL . 'assets/js/blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
			V51SC_VERSION,
			true
		);
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'v51sc-blocks', 'verticle51-stablecoin-checkout', V51SC_DIR . 'languages' );
		}
		return array( 'v51sc-blocks' );
	}

	/**
	 * Data passed to the script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		$options = array();
		if ( $this->gateway ) {
			foreach ( $this->gateway->get_payment_options() as $value => $label ) {
				$options[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
		}
		return array(
			'title'       => $this->get_setting( 'title', __( 'Pay with USDT or USDC', 'verticle51-stablecoin-checkout' ) ),
			'description' => $this->get_setting( 'description', '' ),
			'options'     => $options,
			'selectLabel' => __( 'Pay with', 'verticle51-stablecoin-checkout' ),
			'supports'    => $this->gateway ? array_filter( $this->gateway->supports, array( $this->gateway, 'supports' ) ) : array( 'products' ),
		);
	}
}
