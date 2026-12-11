<?php
/**
 * Remove the plugin's option and cached API responses.
 *
 * @package BudapestTransitDelays
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'btdelays_settings' );

global $wpdb;
// Cache keys are hashed, so they can only be found by prefix.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_btdelays_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_btdelays_' ) . '%'
	)
);
