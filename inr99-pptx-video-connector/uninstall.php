<?php
/**
 * INR99 PPTX to Video Converter - Uninstaller
 * 
 * Cleans up plugin data when uninstalled
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
delete_option('inr99_pptx_api_base_url');
delete_option('inr99_pptx_api_key');
delete_option('inr99_pptx_api_secret');
delete_option('inr99_pptx_license_key');
delete_option('inr99_pptx_license_status');
delete_option('inr99_pptx_free_limit');
delete_option('inr99_pptx_monthly_usage');
delete_option('inr99_pptx_last_usage_reset');
delete_option('inr99_pptx_version');

// Delete user meta for usage tracking
global $wpdb;
$wpdb->delete($wpdb->usermeta, ['meta_key' => 'inr99_pptx_monthly_usage']);

// Drop jobs table
global $wpdb;
$table_name = $wpdb->prefix . 'inr99_pptx_jobs';
$wpdb->query("DROP TABLE IF EXISTS {$table_name}");

// Delete any transients
delete_transient('inr99_pptx_license_status');
delete_transient('inr99_pptx_api_health');

// Clear scheduled events
wp_clear_scheduled_hook('inr99_pptx_status_check');
wp_clear_scheduled_hook('inr99_pptx_monthly_reset');
wp_clear_scheduled_hook('inr99_pptx_verify_license');

// Log uninstall
error_log('INR99 PPTX to Video Converter: Plugin data cleaned up successfully');
