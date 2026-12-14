<?php
/**
 * Remove plugin options on uninstall. Order data (notes, payment meta) is kept for your records.
 *
 * @package StablecoinPaymentCheck
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'woocommerce_stablecoin_paycheck_settings' );
delete_option( 'spc_last_error' );
wp_clear_scheduled_hook( 'spc_check_open_orders' );
