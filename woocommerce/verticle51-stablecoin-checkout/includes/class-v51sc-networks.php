<?php
/**
 * Supported networks and tokens.
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'ABSPATH' ) || exit;

/**
 * Static network catalogue (mirrors the Verticle51 PayCheck API).
 */
class V51SC_Networks {

	/**
	 * Network id => label, address network hint, tokens, explorer.
	 *
	 * @return array
	 */
	public static function all() {
		return array(
			'tron'     => array(
				'label'    => 'Tron (TRC20)',
				'hint'     => 'TRC20',
				'tokens'   => array( 'USDT' ),
				'explorer' => 'https://tronscan.org/#/transaction/',
			),
			'ethereum' => array(
				'label'    => 'Ethereum (ERC20)',
				'hint'     => 'ERC20',
				'tokens'   => array( 'USDT', 'USDC' ),
				'explorer' => 'https://etherscan.io/tx/',
			),
			'base'     => array(
				'label'    => 'Base',
				'hint'     => 'BASE',
				'tokens'   => array( 'USDC', 'USDT' ),
				'explorer' => 'https://basescan.org/tx/',
			),
			'bsc'      => array(
				'label'    => 'BNB Smart Chain (BEP20)',
				'hint'     => 'BEP20',
				'tokens'   => array( 'USDT', 'USDC' ),
				'explorer' => 'https://bscscan.com/tx/',
			),
			'polygon'  => array(
				'label'    => 'Polygon',
				'hint'     => 'POLYGON',
				'tokens'   => array( 'USDT', 'USDC' ),
				'explorer' => 'https://polygonscan.com/tx/',
			),
			'arbitrum' => array(
				'label'    => 'Arbitrum One',
				'hint'     => 'ARBITRUM',
				'tokens'   => array( 'USDT', 'USDC' ),
				'explorer' => 'https://arbiscan.io/tx/',
			),
			'solana'   => array(
				'label'    => 'Solana',
				'hint'     => 'SOL',
				'tokens'   => array( 'USDC', 'USDT' ),
				'explorer' => 'https://solscan.io/tx/',
			),
		);
	}

	/**
	 * Option key such as "tron:USDT".
	 *
	 * @param string $network Network id.
	 * @param string $token   Token symbol.
	 * @return string
	 */
	public static function key( $network, $token ) {
		return $network . ':' . $token;
	}

	/**
	 * Split an option key.
	 *
	 * @param string $key Option key.
	 * @return array{0:string,1:string}|null
	 */
	public static function parse( $key ) {
		$parts = explode( ':', (string) $key );
		if ( 2 !== count( $parts ) ) {
			return null;
		}
		$all = self::all();
		if ( ! isset( $all[ $parts[0] ] ) || ! in_array( $parts[1], $all[ $parts[0] ]['tokens'], true ) ) {
			return null;
		}
		return array( $parts[0], $parts[1] );
	}

	/**
	 * Human label, e.g. "USDT on Tron (TRC20)".
	 *
	 * @param string $network Network id.
	 * @param string $token   Token symbol.
	 * @return string
	 */
	public static function option_label( $network, $token ) {
		$all = self::all();
		/* translators: 1: token symbol (USDT/USDC), 2: network name */
		return sprintf( __( '%1$s on %2$s', 'verticle51-stablecoin-checkout' ), $token, $all[ $network ]['label'] );
	}
}
