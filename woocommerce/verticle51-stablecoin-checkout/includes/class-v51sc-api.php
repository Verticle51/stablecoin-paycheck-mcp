<?php
/**
 * Minimal client for the Verticle51 PayCheck API.
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTTP client. Uses the paid endpoints with an API key, or the free /preview endpoint without one.
 */
class V51SC_API {

	const DEFAULT_BASE = 'https://paycheck-api-2rrb.onrender.com';

	/**
	 * API key (sk_live_...), may be empty.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Constructor.
	 *
	 * @param string $api_key API key.
	 */
	public function __construct( $api_key ) {
		$this->api_key = trim( (string) $api_key );
	}

	/**
	 * Base URL (filterable for testing / self-hosting).
	 *
	 * @return string
	 */
	public static function base_url() {
		return untrailingslashit( apply_filters( 'v51sc_api_base_url', self::DEFAULT_BASE ) );
	}

	/**
	 * Verify a payment.
	 *
	 * @param array $params chain, to, amount, token, since, reference, tolerance.
	 * @return array|WP_Error Decoded response.
	 */
	public function verify_payment( array $params ) {
		return $this->call( '/v1/payment/verify', 'verify', $params );
	}

	/**
	 * Validate an address.
	 *
	 * @param string $address Address.
	 * @param string $network Network hint, e.g. TRC20.
	 * @return array|WP_Error
	 */
	public function check_address( $address, $network ) {
		return $this->call(
			'/v1/address/check',
			'address',
			array(
				'address' => $address,
				'network' => $network,
			)
		);
	}

	/**
	 * Whether a key is configured.
	 *
	 * @return bool
	 */
	public function has_key() {
		return '' !== $this->api_key;
	}

	/**
	 * Perform a call.
	 *
	 * @param string $path         Paid endpoint path.
	 * @param string $preview_name Preview alias.
	 * @param array  $params       Parameters.
	 * @return array|WP_Error
	 */
	private function call( $path, $preview_name, array $params ) {
		$params  = array_filter(
			$params,
			function ( $v ) {
				return null !== $v && '' !== $v;
			}
		);
		$headers = array(
			'Accept'     => 'application/json',
			'User-Agent' => 'verticle51-stablecoin-checkout-woocommerce/' . V51SC_VERSION . '; ' . home_url(),
		);
		if ( $this->has_key() ) {
			$headers['Authorization'] = 'Bearer ' . $this->api_key;
			$response                 = wp_remote_get(
				add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $params ) ), self::base_url() . $path ),
				array(
					'timeout' => 15,
					'headers' => $headers,
				)
			);
		} else {
			$headers['Content-Type'] = 'application/json';
			$response                = wp_remote_post(
				self::base_url() . '/preview',
				array(
					'timeout' => 15,
					'headers' => $headers,
					'body'    => wp_json_encode(
						array(
							'endpoint' => $preview_name,
							'input'    => $params,
						)
					),
				)
			);
		}
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $body ) ) {
			$message = is_array( $body ) ? ( $body['message'] ?? ( $body['detail'] ?? ( $body['error'] ?? '' ) ) ) : '';
			if ( is_array( $message ) ) {
				$message = wp_json_encode( $message );
			}
			return new WP_Error( 'v51sc_http_' . $code, sprintf( 'HTTP %d %s', $code, (string) $message ), array( 'status' => $code ) );
		}
		return $body;
	}
}
