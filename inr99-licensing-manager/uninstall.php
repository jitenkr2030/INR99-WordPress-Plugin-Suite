<?php
/**
 * INR99 Licensing Manager Uninstall
 *
 * Cleans up all plugin data when uninstalled.
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Only run if this is the correct plugin.
if ( 'inr99-licensing-manager/inr99-licensing-manager.php' !== WP_UNINSTALL_PLUGIN ) {
	return;
}

/**
 * Clean up all licensing manager data.
 *
 * Removes all options, transients, and user meta created by the plugin.
 *
 * @since 1.0.0
 */
function inr99_lm_uninstall_cleanup() {
	global $wpdb;

	// Delete all plugin options.
	$option_names = array(
		'inr99_lm_license_key',
		'inr99_lm_license_status',
		'inr99_lm_license_expires',
		'inr99_lm_license_tier',
		'inr99_lm_license_email',
		'inr99_lm_license_activations',
		'inr99_lm_last_check',
		'inr99_lm_api_key',
		'inr99_lm_api_secret',
		'inr99_lm_api_url',
		'inr99_lm_allow_tracking',
		'inr99_lm_tracking_last_send',
		'inr99_lm_settings',
		'inr99_lm_version',
		'inr99_lm_activation_redirect',
		'inr99_lm_transients_prefix',
	);

	foreach ( $option_names as $option_name ) {
		delete_option( $option_name );
		delete_site_option( $option_name );
	}

	// Delete any transients with our prefix.
	$transient_prefix = 'inr99_lm_';

	// Get all transients from options table.
	$transients = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( '_transient_' . $transient_prefix ) . '%'
		)
	);

	if ( $transients ) {
		foreach ( $transients as $transient ) {
			$transient_name = str_replace( '_transient_', '', $transient->option_name );
			delete_transient( $transient_name );
		}
	}

	// Delete network transients if multisite.
	if ( is_multisite() ) {
		$site_transients = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( '_site_transient_' . $transient_prefix ) . '%'
			)
		);

		if ( $site_transients ) {
			foreach ( $site_transients as $site_transient ) {
				$transient_name = str_replace( '_site_transient_', '', $site_transient->meta_key );
				delete_site_transient( $transient_name );
			}
		}
	}

	// Clear any cached data from object cache.
	if ( function_exists( 'wp_cache_flush' ) ) {
	 wp_cache_flush();
	}

	// Log cleanup completion for debugging (only if WP_DEBUG is on).
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( '[INR99 Licensing Manager] Plugin data cleaned up successfully.' );
	}
}

// Run the cleanup.
inr99_lm_uninstall_cleanup();
