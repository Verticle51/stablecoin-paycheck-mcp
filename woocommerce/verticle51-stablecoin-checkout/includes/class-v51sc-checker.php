<?php
/**
 * Payment confirmation: REST status endpoint (thank-you page) and background sweep (WP-Cron).
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks open orders against the Verticle51 PayCheck API.
 *
 * Matching rule: only an EXACT amount match (the order's unique 6-decimal amount) completes an order,
 * and a transaction can complete at most one order. Anything else is reported to the merchant as an
 * order note and never auto-accepted.
 */
class V51SC_Checker {

	const THROTTLE_SECONDS = 15;
	const LATE_WINDOW      = DAY_IN_SECONDS;

	/**
	 * REST routes.
	 */
	public static function register_routes() {
		register_rest_route(
			'v51sc/v1',
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_status' ),
				'permission_callback' => '__return_true', // Authorised by the order key below.
				'args'                => array(
					'order_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'key'      => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * GET /wp-json/v51sc/v1/status?order_id=..&key=wc_order_...
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_status( $request ) {
		$order = wc_get_order( (int) $request['order_id'] );
		if ( ! $order || ! hash_equals( $order->get_order_key(), (string) $request['key'] ) || $order->get_payment_method() !== V51SC_GATEWAY_ID ) {
			return new WP_Error( 'v51sc_not_found', 'Order not found', array( 'status' => 404 ) );
		}
		$state = self::check( $order );
		return rest_ensure_response(
			array(
				'state'   => $state,
				'paid'    => $order->is_paid(),
				'message' => self::customer_message( $state, $order ),
			)
		);
	}

	/**
	 * Short customer-facing message for a state.
	 *
	 * @param string   $state State.
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function customer_message( $state, $order ) {
		switch ( $state ) {
			case 'paid':
				return __( 'Payment received. Thank you! Your order is confirmed.', 'verticle51-stablecoin-checkout' );
			case 'confirming':
				return __( 'Payment detected. Waiting for network confirmations…', 'verticle51-stablecoin-checkout' );
			case 'mismatch':
				return __( 'We see a payment, but not for the exact amount. The store has been notified and will review it.', 'verticle51-stablecoin-checkout' );
			case 'expired':
				return __( 'This payment window has expired. If you already paid, the store will still be notified automatically.', 'verticle51-stablecoin-checkout' );
			case 'failed':
				return __( 'That transaction failed on the network. Please try again.', 'verticle51-stablecoin-checkout' );
			default:
				return __( 'Waiting for your payment… this page updates automatically.', 'verticle51-stablecoin-checkout' );
		}
	}

	/**
	 * Check one order (throttled). Returns: paid | confirming | pending | mismatch | expired | failed | error.
	 *
	 * @param WC_Order $order Order.
	 * @param bool     $force Ignore throttle.
	 * @return string
	 */
	public static function check( $order, $force = false ) {
		if ( $order->is_paid() ) {
			return 'paid';
		}
		$last = (int) $order->get_meta( '_v51sc_last_check' );
		if ( ! $force && time() - $last < self::THROTTLE_SECONDS ) {
			return (string) ( $order->get_meta( '_v51sc_last_state' ) ? $order->get_meta( '_v51sc_last_state' ) : 'pending' );
		}
		$network = (string) $order->get_meta( '_v51sc_network' );
		$amount  = (string) $order->get_meta( '_v51sc_amount' );
		$wallet  = (string) $order->get_meta( '_v51sc_wallet' );
		if ( '' === $network || '' === $amount || '' === $wallet ) {
			return 'error';
		}

		$gateway = self::gateway();
		$api     = new V51SC_API( $gateway ? $gateway->get_option( 'api_key' ) : '' );
		$res     = $api->verify_payment(
			array(
				'chain'     => $network,
				'token'     => (string) $order->get_meta( '_v51sc_token' ),
				'to'        => $wallet,
				'amount'    => $amount,
				'tolerance' => '0',
				'since'     => (string) $order->get_meta( '_v51sc_since' ),
			)
		);
		$order->update_meta_data( '_v51sc_last_check', time() );

		if ( is_wp_error( $res ) ) {
			update_option(
				'v51sc_last_error',
				array(
					'time'    => time(),
					'message' => $res->get_error_message(),
				),
				false
			);
			$order->save();
			return 'error';
		}

		$state = self::apply_result( $order, $res );
		$order->update_meta_data( '_v51sc_last_state', $state );
		$order->save();
		return $state;
	}

	/**
	 * Apply an API result to an order.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $res   API response.
	 * @return string State.
	 */
	public static function apply_result( $order, array $res ) {
		$status   = (string) ( $res['status'] ?? 'pending' );
		$tx       = isset( $res['tx_hash'] ) ? (string) $res['tx_hash'] : '';
		$expected = (string) $order->get_meta( '_v51sc_amount' );
		$received = (string) ( $res['received_amount'] ?? '' );
		$explorer = (string) ( $res['explorer_url'] ?? '' );

		// Exact match only: a unique amount maps to exactly one order.
		if ( 'paid' === $status && '' !== $tx && self::same_amount( $received, $expected ) ) {
			if ( self::tx_used_by_other_order( $tx, $order->get_id() ) ) {
				self::note_once( $order, 'dup_' . $tx, sprintf( 'Transaction %s already completed another order; not applied here.', $tx ) );
				return 'mismatch';
			}
			$order->update_meta_data( '_v51sc_tx', $tx );
			$was_cancelled = $order->has_status( 'cancelled' );
			$order->payment_complete( $tx );
			$order->add_order_note(
				sprintf(
					/* translators: 1: amount, 2: token, 3: tx link */
					__( 'Stablecoin payment confirmed: %1$s %2$s. Transaction: %3$s', 'verticle51-stablecoin-checkout' ),
					$received,
					(string) $order->get_meta( '_v51sc_token' ),
					$explorer ? $explorer : $tx
				)
			);
			if ( $was_cancelled ) {
				$order->add_order_note( __( 'Payment arrived after the payment window; the order was restored. Please check stock.', 'verticle51-stablecoin-checkout' ) );
			}
			return 'paid';
		}
		if ( 'confirming' === $status && self::same_amount( (string) ( $res['received_amount'] ?? $expected ), $expected ) ) {
			if ( '' !== $tx ) {
				/* translators: 1: tx hash, 2: confirmations, 3: required confirmations */
				self::note_once( $order, 'conf_' . $tx, sprintf( __( 'Payment detected (%1$s), waiting for confirmations (%2$s/%3$s).', 'verticle51-stablecoin-checkout' ), $tx, (string) ( $res['confirmations'] ?? '?' ), (string) ( $res['required_confirmations'] ?? '?' ) ) );
			}
			return 'confirming';
		}
		if ( 'failed' === $status ) {
			return 'failed';
		}
		if ( in_array( $status, array( 'overpaid', 'partial' ), true ) && '' !== $received && '0' !== $received ) {
			self::note_once(
				$order,
				'mm_' . $status . '_' . $received . '_' . $tx,
				sprintf(
					/* translators: 1: received amount, 2: expected amount, 3: tx */
					__( 'A transfer that does not exactly match this order was seen (received %1$s, expected %2$s, tx %3$s). It was NOT applied automatically, because it may belong to another order. Check your wallet and mark the order paid manually if it is this customer\'s payment.', 'verticle51-stablecoin-checkout' ),
					$received,
					$expected,
					$tx ? $tx : 'n/a'
				)
			);
		}
		$expires = (int) $order->get_meta( '_v51sc_expires' );
		if ( $expires && time() > $expires && $order->has_status( 'on-hold' ) ) {
			$order->update_meta_data( '_v51sc_expired', time() );
			$order->update_status( 'cancelled', __( 'No matching stablecoin payment within the payment window.', 'verticle51-stablecoin-checkout' ) );
			return 'expired';
		}
		if ( $order->has_status( 'cancelled' ) ) {
			return 'expired';
		}
		return in_array( $status, array( 'overpaid', 'partial' ), true ) ? 'mismatch' : 'pending';
	}

	/**
	 * Background sweep: open orders, plus orders we expired in the last 24 h (late payments).
	 */
	public static function cron_sweep() {
		$open = wc_get_orders(
			array(
				'limit'          => 50,
				'payment_method' => V51SC_GATEWAY_ID,
				'status'         => array( 'on-hold' ),
				'orderby'        => 'date',
				'order'          => 'ASC',
			)
		);
		$late = wc_get_orders(
			array(
				'limit'          => 25,
				'payment_method' => V51SC_GATEWAY_ID,
				'status'         => array( 'cancelled' ),
				'date_created'   => '>' . ( time() - self::LATE_WINDOW ),
				'meta_key'       => '_v51sc_expired', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare'   => 'EXISTS',
			)
		);
		foreach ( array_merge( $open, $late ) as $order ) {
			self::check( $order );
		}
	}

	/**
	 * Compare two decimal strings exactly (6-decimal precision).
	 *
	 * @param string $a A.
	 * @param string $b B.
	 * @return bool
	 */
	public static function same_amount( $a, $b ) {
		return self::to_micro( $a ) === self::to_micro( $b ) && null !== self::to_micro( $a );
	}

	/**
	 * Decimal string → integer micro-units, or null. Digits beyond 6 decimals must be zero.
	 *
	 * @param string $value Value.
	 * @return int|null
	 */
	public static function to_micro( $value ) {
		$value = trim( (string) $value );
		if ( ! preg_match( '/^(\d+)(?:\.(\d+))?$/', $value, $m ) ) {
			return null;
		}
		$frac = isset( $m[2] ) ? $m[2] : '';
		if ( strlen( $frac ) > 6 ) {
			if ( '' !== trim( substr( $frac, 6 ), '0' ) ) {
				return null;
			}
			$frac = substr( $frac, 0, 6 );
		}
		return (int) $m[1] * 1000000 + (int) str_pad( $frac, 6, '0' );
	}

	/**
	 * Is this transaction already attached to a different order?
	 *
	 * @param string $tx       Transaction hash.
	 * @param int    $order_id Current order.
	 * @return bool
	 */
	private static function tx_used_by_other_order( $tx, $order_id ) {
		$ids = wc_get_orders(
			array(
				'limit'      => 2,
				'return'     => 'ids',
				'meta_key'   => '_v51sc_tx', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $tx, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return (bool) array_diff( array_map( 'intval', $ids ), array( (int) $order_id ) );
	}

	/**
	 * Add an order note only once per key.
	 *
	 * @param WC_Order $order Order.
	 * @param string   $key   De-duplication key.
	 * @param string   $note  Note.
	 */
	private static function note_once( $order, $key, $note ) {
		$seen = (array) $order->get_meta( '_v51sc_notes' );
		$hash = md5( $key );
		if ( in_array( $hash, $seen, true ) ) {
			return;
		}
		$seen[] = $hash;
		$order->update_meta_data( '_v51sc_notes', array_slice( $seen, -50 ) );
		$order->add_order_note( $note );
	}

	/**
	 * Gateway instance.
	 *
	 * @return V51SC_Gateway|null
	 */
	private static function gateway() {
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		return isset( $gateways[ V51SC_GATEWAY_ID ] ) ? $gateways[ V51SC_GATEWAY_ID ] : null;
	}
}
