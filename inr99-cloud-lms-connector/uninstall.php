<?php
/**
 * INR99 Cloud LMS Connector - Uninstaller
 * 
 * Cleans up all plugin data on uninstallation
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Only run if this is the correct plugin
if (plugin_basename(__FILE__) !== 'inr99-cloud-lms-connector/inr99-cloud-lms-connector.php') {
    return;
}

// Clean up all options
delete_option('inr99_lms_api_key');
delete_option('inr99_lms_api_secret');
delete_option('inr99_lms_site_id');
delete_option('inr99_lms_license_key');
delete_option('inr99_lms_license_status');
delete_option('inr99_lms_license_tier');
delete_option('inr99_lms_license_expires');
delete_option('inr99_lms_cache_ttl');
delete_option('inr99_lms_auto_sync');
delete_option('inr99_lms_webhook_secret');
delete_option('inr99_lms_course_page');
delete_option('inr99_lms_dashboard_page');
delete_option('inr99_lms_token_encryption_key');
delete_option('inr99_lms_plugin_version');

// Clean up transients
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_inr99_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_inr99_%'");

// Clean up user meta for all users
$user_ids = get_users(['fields' => 'ID']);
foreach ($user_ids as $user_id) {
    delete_user_meta($user_id, 'inr99_user_id');
    delete_user_meta($user_id, 'inr99_access_token');
    delete_user_meta($user_id, 'inr99_refresh_token');
    delete_user_meta($user_id, 'inr99_token_expires');
    delete_user_meta($user_id, 'inr99_subscription_status');
    delete_user_meta($user_id, 'inr99_subscription_plan');
    delete_user_meta($user_id, 'inr99_subscription_expires');
    delete_user_meta($user_id, 'inr99_completed_courses');
    delete_user_meta($user_id, 'inr99_lesson_progress');
    delete_user_meta($user_id, 'inr99_pptx_conversions');
}

// Drop custom database tables
global $wpdb;
$tables = [
    $wpdb->prefix . 'inr99_lms_usage',
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}

// Clear any scheduled hooks
wp_clear_scheduled_hook('inr99_lms_daily_sync');
wp_clear_scheduled_hook('inr99_license_check');

// Flush rewrite rules
flush_rewrite_rules();
