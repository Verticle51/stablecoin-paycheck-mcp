<?php
/**
 * WooCommerce payment gateway.
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'ABSPATH' ) || exit;

/**
 * USDT/USDC gateway: the customer pays a unique amount to the merchant's own wallet; the order
 * completes automatically once the Verticle51 PayCheck API confirms an exact on-chain match.
 */
class V51SC_Gateway extends WC_Payment_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = V51SC_GATEWAY_ID;
		$this->icon               = '';
		$this->has_fields         = true;
		$this->method_title       = __( 'Verticle51 Stablecoin Checkout (USDT / USDC)', 'verticle51-stablecoin-checkout' );
		$this->method_description = __( 'Accept USDT and USDC directly to your own wallet on Tron, Ethereum, Base, BSC, Polygon, Arbitrum or Solana. Each order gets a unique amount; the order is marked paid automatically once that exact payment is confirmed on-chain. Funds never pass through this plugin or any third party.', 'verticle51-stablecoin-checkout' );
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email_instructions' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
	}

	/**
	 * Settings fields.
	 */
	public function init_form_fields() {
		$fields = array(
			'enabled'        => array(
				'title'   => __( 'Enable/Disable', 'verticle51-stablecoin-checkout' ),
				'type'    => 'checkbox',
				'label'   => __( 'Accept USDT / USDC payments', 'verticle51-stablecoin-checkout' ),
				'default' => 'no',
			),
			'title'          => array(
				'title'   => __( 'Title', 'verticle51-stablecoin-checkout' ),
				'type'    => 'text',
				'default' => __( 'Pay with USDT or USDC', 'verticle51-stablecoin-checkout' ),
			),
			'description'    => array(
				'title'   => __( 'Description', 'verticle51-stablecoin-checkout' ),
				'type'    => 'textarea',
				'default' => __( 'Pay from any wallet or exchange. Your order is confirmed automatically as soon as the payment arrives.', 'verticle51-stablecoin-checkout' ),
			),
			'api_key'        => array(
				'title'       => __( 'API key', 'verticle51-stablecoin-checkout' ),
				'type'        => 'password',
				'description' => sprintf(
					/* translators: %s: pricing URL */
					__( 'Your Verticle51 Stablecoin Checkout key (sk_live_...). Get one at %s. Without a key the plugin runs in trial mode on the free preview, which allows only a few checks per day: fine for testing, not for a live store.', 'verticle51-stablecoin-checkout' ),
					'<a href="https://paycheck-api-2rrb.onrender.com/#pricing" target="_blank" rel="noopener noreferrer">paycheck-api-2rrb.onrender.com</a>'
				),
				'default'     => '',
			),
			'tokens'         => array(
				'title'   => __( 'Accepted tokens', 'verticle51-stablecoin-checkout' ),
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'options' => array(
					'USDT' => 'USDT',
					'USDC' => 'USDC',
				),
				'default' => array( 'USDT', 'USDC' ),
			),
			'wallets_title'  => array(
				'title'       => __( 'Your receiving wallets', 'verticle51-stablecoin-checkout' ),
				'type'        => 'title',
				'description' => __( 'Fill in only the networks you want to accept. Payments go straight to these addresses. Use a wallet you control; avoid exchange deposit addresses that require a memo.', 'verticle51-stablecoin-checkout' ),
			),
		);
		foreach ( V51SC_Networks::all() as $id => $net ) {
			$fields[ 'wallet_' . $id ] = array(
				/* translators: %s: network name */
				'title'       => sprintf( __( '%s address', 'verticle51-stablecoin-checkout' ), $net['label'] ),
				'type'        => 'text',
				/* translators: %s: comma-separated token symbols */
				'description' => sprintf( __( 'Tokens: %s', 'verticle51-stablecoin-checkout' ), implode( ', ', $net['tokens'] ) ),
				'default'     => '',
			);
		}
		$fields['expiry_minutes'] = array(
			'title'             => __( 'Payment window (minutes)', 'verticle51-stablecoin-checkout' ),
			'type'              => 'number',
			'description'       => __( 'Unpaid orders are cancelled after this time. Payments that still arrive within 24 hours are detected and the order is restored automatically.', 'verticle51-stablecoin-checkout' ),
			'default'           => '60',
			'custom_attributes' => array(
				'min'  => '15',
				'max'  => '1440',
				'step' => '5',
			),
		);
		$this->form_fields        = $fields;
	}

	/**
	 * Accepted chain/token options: key => label.
	 *
	 * @return array<string,string>
	 */
	public function get_payment_options() {
		$tokens  = (array) $this->get_option( 'tokens', array( 'USDT', 'USDC' ) );
		$options = array();
		foreach ( V51SC_Networks::all() as $id => $net ) {
			if ( '' === trim( (string) $this->get_option( 'wallet_' . $id ) ) ) {
				continue;
			}
			foreach ( $net['tokens'] as $token ) {
				if ( in_array( $token, $tokens, true ) ) {
					$options[ V51SC_Networks::key( $id, $token ) ] = V51SC_Networks::option_label( $id, $token );
				}
			}
		}
		return $options;
	}

	/**
	 * Only available for USD stores with at least one wallet configured.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() ) {
			return false;
		}
		if ( 'USD' !== get_woocommerce_currency() ) {
			return false;
		}
		return ! empty( $this->get_payment_options() );
	}

	/**
	 * Classic checkout fields: pick a token + network.
	 */
	public function payment_fields() {
		if ( $this->description ) {
			echo wp_kses_post( wpautop( wptexturize( $this->description ) ) );
		}
		$options = $this->get_payment_options();
		echo '<p class="form-row form-row-wide"><label for="v51sc_payment_option">' . esc_html__( 'Pay with', 'verticle51-stablecoin-checkout' ) . ' <span class="required">*</span></label>';
		echo '<select id="v51sc_payment_option" name="v51sc_payment_option">';
		foreach ( $options as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
	}

	/**
	 * Validate the selected option.
	 *
	 * @return bool
	 */
	public function validate_fields() {
		$key = $this->posted_option();
		if ( ! $key ) {
			wc_add_notice( __( 'Please choose which stablecoin and network you will pay with.', 'verticle51-stablecoin-checkout' ), 'error' );
			return false;
		}
		return true;
	}

	/**
	 * Selected option from the classic or block checkout, validated against the allowed list.
	 *
	 * @return string|null
	 */
	private function posted_option() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce before calling the gateway.
		$key = isset( $_POST['v51sc_payment_option'] ) ? sanitize_text_field( wp_unslash( $_POST['v51sc_payment_option'] ) ) : '';
		if ( '' === $key ) {
			$options = $this->get_payment_options();
			if ( 1 === count( $options ) ) {
				$key = (string) key( $options );
			}
		}
		return array_key_exists( $key, $this->get_payment_options() ) ? $key : null;
	}

	/**
	 * Create the payment request for an order.
	 *
	 * @param int $order_id Order id.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$key   = $this->posted_option();
		if ( ! $order || ! $key ) {
			wc_add_notice( __( 'Please choose which stablecoin and network you will pay with.', 'verticle51-stablecoin-checkout' ), 'error' );
			return array( 'result' => 'failure' );
		}
		list( $network, $token ) = V51SC_Networks::parse( $key );
		$wallet                  = trim( (string) $this->get_option( 'wallet_' . $network ) );
		$amount                  = self::unique_amount( (float) $order->get_total(), $network, $wallet );
		$expiry                  = max( 15, min( 1440, (int) $this->get_option( 'expiry_minutes', 60 ) ) );
		$now                     = time();

		$order->update_meta_data( '_v51sc_network', $network );
		$order->update_meta_data( '_v51sc_token', $token );
		$order->update_meta_data( '_v51sc_wallet', $wallet );
		$order->update_meta_data( '_v51sc_amount', $amount );
		$order->update_meta_data( '_v51sc_since', $now - 5 * MINUTE_IN_SECONDS );
		$order->update_meta_data( '_v51sc_expires', $now + $expiry * MINUTE_IN_SECONDS );
		$order->update_status(
			'on-hold',
			/* translators: 1: amount, 2: token, 3: network, 4: address */
			sprintf( __( 'Awaiting %1$s %2$s on %3$s to %4$s.', 'verticle51-stablecoin-checkout' ), $amount, $token, V51SC_Networks::all()[ $network ]['label'], $wallet )
		);
		$order->save();

		wc_maybe_reduce_stock_levels( $order_id );
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Order total plus a unique 6-decimal suffix (0.000001–0.009999) so each open order on the same
	 * wallet has a distinct amount and can be matched exactly.
	 *
	 * @param float  $total   Order total.
	 * @param string $network Network id.
	 * @param string $wallet  Receiving wallet.
	 * @return string Amount with 6 decimals.
	 */
	public static function unique_amount( $total, $network, $wallet ) {
		$base_micro = (int) round( $total * 100 ) * 10000; // Cents → micro-units.
		for ( $i = 0; $i < 25; $i++ ) {
			$candidate = self::format_micro( $base_micro + wp_rand( 1, 9999 ) );
			$clash     = wc_get_orders(
				array(
					'limit'          => 1,
					'return'         => 'ids',
					'payment_method' => V51SC_GATEWAY_ID,
					'status'         => array( 'on-hold', 'pending' ),
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'   => '_v51sc_amount',
							'value' => $candidate,
						),
						array(
							'key'   => '_v51sc_wallet',
							'value' => $wallet,
						),
					),
				)
			);
			if ( empty( $clash ) ) {
				return $candidate;
			}
		}
		return $candidate;
	}

	/**
	 * Format micro-units (1e-6) as a decimal string.
	 *
	 * @param int $micro Micro-units.
	 * @return string
	 */
	public static function format_micro( $micro ) {
		return intdiv( $micro, 1000000 ) . '.' . str_pad( (string) ( $micro % 1000000 ), 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Payment instructions + live status on the thank-you page.
	 *
	 * @param int $order_id Order id.
	 */
	public function thankyou_page( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_payment_method() !== $this->id ) {
			return;
		}
		wp_enqueue_style( 'v51sc', V51SC_URL . 'assets/css/v51sc.css', array(), V51SC_VERSION );
		wp_enqueue_script( 'v51sc-thankyou', V51SC_URL . 'assets/js/thankyou.js', array(), V51SC_VERSION, true );
		wp_localize_script(
			'v51sc-thankyou',
			'v51scThankyou',
			array(
				'statusUrl' => esc_url_raw( rest_url( 'v51sc/v1/status' ) ),
				'orderId'   => $order->get_id(),
				'orderKey'  => $order->get_order_key(),
				'interval'  => 20000,
				'i18n'      => array(
					'copied' => __( 'Copied', 'verticle51-stablecoin-checkout' ),
				),
			)
		);
		echo self::instructions_html( $order, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	}

	/**
	 * Instructions block (also used in emails).
	 *
	 * @param WC_Order $order    Order.
	 * @param bool     $with_ui  Include copy buttons and live status.
	 * @return string
	 */
	public static function instructions_html( $order, $with_ui ) {
		$network = (string) $order->get_meta( '_v51sc_network' );
		$nets    = V51SC_Networks::all();
		if ( ! isset( $nets[ $network ] ) ) {
			return '';
		}
		$amount  = (string) $order->get_meta( '_v51sc_amount' );
		$token   = (string) $order->get_meta( '_v51sc_token' );
		$wallet  = (string) $order->get_meta( '_v51sc_wallet' );
		$expires = (int) $order->get_meta( '_v51sc_expires' );
		$paid    = $order->is_paid();

		$copy = function ( $value ) use ( $with_ui ) {
			return $with_ui ? ' <button type="button" class="v51sc-copy" data-copy="' . esc_attr( $value ) . '">' . esc_html__( 'Copy', 'verticle51-stablecoin-checkout' ) . '</button>' : '';
		};

		$html  = '<section class="v51sc-box" id="v51sc-box">';
		$html .= '<h2>' . esc_html__( 'Complete your payment', 'verticle51-stablecoin-checkout' ) . '</h2>';
		if ( $paid ) {
			$html .= '<p class="v51sc-status v51sc-status-paid">' . esc_html__( 'Payment received. Thank you!', 'verticle51-stablecoin-checkout' ) . '</p></section>';
			return $html;
		}
		$html .= '<table class="v51sc-table"><tbody>';
		$html .= '<tr><th>' . esc_html__( 'Send exactly', 'verticle51-stablecoin-checkout' ) . '</th><td><strong class="v51sc-amount">' . esc_html( $amount . ' ' . $token ) . '</strong>' . $copy( $amount ) . '</td></tr>';
		$html .= '<tr><th>' . esc_html__( 'Network', 'verticle51-stablecoin-checkout' ) . '</th><td>' . esc_html( $nets[ $network ]['label'] ) . '</td></tr>';
		$html .= '<tr><th>' . esc_html__( 'To address', 'verticle51-stablecoin-checkout' ) . '</th><td><code class="v51sc-address">' . esc_html( $wallet ) . '</code>' . $copy( $wallet ) . '</td></tr>';
		if ( $expires ) {
			$html .= '<tr><th>' . esc_html__( 'Pay before', 'verticle51-stablecoin-checkout' ) . '</th><td>' . esc_html( wp_date( get_option( 'time_format' ), $expires ) ) . '</td></tr>';
		}
		$html .= '</tbody></table>';
		$html .= '<p class="v51sc-note">' . esc_html(
			sprintf(
				/* translators: 1: token, 2: network */
				__( 'Send the exact amount, including the last digits: they identify your order. Only send %1$s on %2$s; other tokens or networks cannot be detected. If you pay from an exchange, make sure the withdrawal fee is not taken out of the amount.', 'verticle51-stablecoin-checkout' ),
				$token,
				$nets[ $network ]['label']
			)
		) . '</p>';
		if ( $with_ui ) {
			$html .= '<p class="v51sc-status" id="v51sc-status" role="status" aria-live="polite">' . esc_html__( 'Waiting for your payment… this page updates automatically.', 'verticle51-stablecoin-checkout' ) . '</p>';
		}
		$html .= '</section>';
		return $html;
	}

	/**
	 * Add instructions to the on-hold customer email.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Admin email.
	 * @param bool     $plain_text    Plain text.
	 */
	public function email_instructions( $order, $sent_to_admin, $plain_text = false ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order || $order->get_payment_method() !== $this->id || ! $order->has_status( 'on-hold' ) ) {
			return;
		}
		if ( $plain_text ) {
			$nets = V51SC_Networks::all();
			$net  = (string) $order->get_meta( '_v51sc_network' );
			echo esc_html__( 'Complete your payment', 'verticle51-stablecoin-checkout' ) . "\n";
			echo esc_html__( 'Send exactly', 'verticle51-stablecoin-checkout' ) . ': ' . esc_html( $order->get_meta( '_v51sc_amount' ) . ' ' . $order->get_meta( '_v51sc_token' ) ) . "\n";
			echo esc_html__( 'Network', 'verticle51-stablecoin-checkout' ) . ': ' . esc_html( isset( $nets[ $net ] ) ? $nets[ $net ]['label'] : $net ) . "\n";
			echo esc_html__( 'To address', 'verticle51-stablecoin-checkout' ) . ': ' . esc_html( $order->get_meta( '_v51sc_wallet' ) ) . "\n\n";
			return;
		}
		echo self::instructions_html( $order, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	}

	/**
	 * Save settings, then sanity-check wallet addresses with the API.
	 *
	 * @return bool
	 */
	public function process_admin_options() {
		$saved = parent::process_admin_options();
		$api   = new V51SC_API( $this->get_option( 'api_key' ) );
		foreach ( V51SC_Networks::all() as $id => $net ) {
			$wallet = trim( (string) $this->get_option( 'wallet_' . $id ) );
			if ( '' === $wallet ) {
				continue;
			}
			$res = $api->check_address( $wallet, $net['hint'] );
			if ( is_wp_error( $res ) ) {
				continue; // Never block saving because the check service is unreachable.
			}
			if ( empty( $res['valid'] ) || ( isset( $res['valid_for_network'] ) && false === $res['valid_for_network'] ) ) {
				WC_Admin_Settings::add_error(
					/* translators: 1: network name, 2: details */
					sprintf( __( 'The %1$s address looks wrong: %2$s', 'verticle51-stablecoin-checkout' ), $net['label'], implode( ' ', (array) ( $res['warnings'] ?? array( __( 'invalid address', 'verticle51-stablecoin-checkout' ) ) ) ) )
				);
			} elseif ( ! empty( $res['requires_memo'] ) ) {
				/* translators: %s: network name */
				WC_Admin_Settings::add_error( sprintf( __( 'The %s address needs a memo/tag, which customers cannot add automatically. Use a personal wallet address instead.', 'verticle51-stablecoin-checkout' ), $net['label'] ) );
			} elseif ( ! empty( $res['sanctioned'] ) ) {
				/* translators: %s: network name */
				WC_Admin_Settings::add_error( sprintf( __( 'The %s address is on the OFAC sanctions list.', 'verticle51-stablecoin-checkout' ), $net['label'] ) );
			}
		}
		return $saved;
	}

	/**
	 * Admin notices: trial mode, last API error.
	 */
	public function admin_notices() {
		if ( 'yes' !== $this->enabled || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$settings = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . $this->id );
		if ( 'USD' !== get_woocommerce_currency() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Verticle51 Stablecoin Checkout is enabled but hidden at checkout: your store currency must be USD.', 'verticle51-stablecoin-checkout' ) . '</p></div>';
		}
		if ( '' === trim( (string) $this->get_option( 'api_key' ) ) ) {
			echo '<div class="notice notice-warning"><p>' . wp_kses_post(
				sprintf(
					/* translators: %s: settings URL */
					__( 'Verticle51 Stablecoin Checkout is in <strong>trial mode</strong> (no API key): only a few payment checks per day are possible. <a href="%s">Add your API key</a> before going live.', 'verticle51-stablecoin-checkout' ),
					esc_url( $settings )
				)
			) . '</p></div>';
		}
		$err = get_option( 'v51sc_last_error' );
		if ( is_array( $err ) && ! empty( $err['time'] ) && time() - (int) $err['time'] < DAY_IN_SECONDS ) {
			echo '<div class="notice notice-error"><p>' . esc_html(
				sprintf(
					/* translators: 1: error message */
					__( 'Verticle51 Stablecoin Checkout could not reach the payment-check service: %1$s', 'verticle51-stablecoin-checkout' ),
					(string) $err['message']
				)
			) . '</p></div>';
		}
	}
}
