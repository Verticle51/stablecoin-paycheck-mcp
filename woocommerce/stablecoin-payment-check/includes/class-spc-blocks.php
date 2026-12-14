<?php
/**
 * Block checkout integration.
 *
 * @package StablecoinPaymentCheck
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Registers the payment method with the Cart & Checkout blocks.
 */
final class SPC_Blocks extends AbstractPaymentMethodType {

	/**
	 * Payment method name (matches the gateway id).
	 *
	 * @var string
	 */
	protected $name = SPC_GATEWAY_ID;

	/**
	 * Gateway.
	 *
	 * @var SPC_Gateway|null
	 */
	private $gateway;

	/**
	 * Load settings.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_' . SPC_GATEWAY_ID . '_settings', array() );
		$gateways       = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		$this->gateway  = isset( $gateways[ SPC_GATEWAY_ID ] ) ? $gateways[ SPC_GATEWAY_ID ] : null;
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
			'spc-blocks',
			SPC_URL . 'assets/js/blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
			SPC_VERSION,
			true
		);
		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'spc-blocks', 'stablecoin-payment-check', SPC_DIR . 'languages' );
		}
		return array( 'spc-blocks' );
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
			'title'       => $this->get_setting( 'title', __( 'Pay with USDT or USDC', 'stablecoin-payment-check' ) ),
			'description' => $this->get_setting( 'description', '' ),
			'options'     => $options,
			'selectLabel' => __( 'Pay with', 'stablecoin-payment-check' ),
			'supports'    => $this->gateway ? array_filter( $this->gateway->supports, array( $this->gateway, 'supports' ) ) : array( 'products' ),
		);
	}
}
