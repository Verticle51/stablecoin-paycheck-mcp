<?php
/**
 * Remove plugin options on uninstall. Order data (notes, payment meta) is kept for your records.
 *
 * @package Verticle51StablecoinCheckout
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'woocommerce_v51sc_stablecoin_settings' );
delete_option( 'v51sc_last_error' );
wp_clear_scheduled_hook( 'v51sc_check_open_orders' );
