<?php
/**
 * INR99 White-Label Launcher
 *
 * Uninstall Script
 *
 * Cleans up plugin data when plugin is deleted
 *
 * @package INR99\WhiteLabelLauncher
 */

// If uninstall not called from WordPress, exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete all plugin options.
delete_option('inr99_wl_api_endpoint');
delete_option('inr99_wl_api_key');
delete_option('inr99_wl_environment');
delete_option('inr99_wl_institute_id');
delete_option('inr99_wl_provisioning_status');
delete_option('inr99_wl_dashboard_url');

// Delete any transients.
delete_transient('inr99_wl_status_cache');
