<?php
/**
 * INR99 LMS Connector - Settings Handler
 * 
 * Handles settings validation, sanitization, and AJAX operations
 */

namespace INR99\LMSConnector\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Settings_Page
 * 
 * Manages settings page functionality, validation, and AJAX handlers
 */
class Settings_Page {

    /**
     * API Client instance
     */
    private $api_client;

    /**
     * Cache Manager instance
     */
    private $cache_manager;

    /**
     * Constructor
     */
    public function __construct($api_client, $cache_manager) {
        $this->api_client = $api_client;
        $this->cache_manager = $cache_manager;
        
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // AJAX handlers
        add_action('wp_ajax_inr99_test_connection', [$this, 'ajax_test_connection']);
        add_action('wp_ajax_inr99_clear_cache', [$this, 'ajax_clear_cache']);
        add_action('wp_ajax_inr99_sync_courses', [$this, 'ajax_sync_courses']);
        add_action('wp_ajax_inr99_sync_instructors', [$this, 'ajax_sync_instructors']);
        
        // Settings validation
        add_filter('pre_update_option_inr99_api_base_url', [$this, 'validate_api_base_url'], 10, 2);
        add_filter('pre_update_option_inr99_api_key', [$this, 'sanitize_api_key'], 10, 2);
        add_filter('pre_update_option_inr99_api_secret', [$this, 'mask_api_secret'], 10, 2);
        
        // Admin enqueues
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'inr99-lms') === false) {
            return;
        }

        wp_enqueue_style(
            'inr99-admin',
            INR99_LMS_PLUGIN_URL . 'assets/css/admin.css',
            [],
            INR99_LMS_VERSION
        );

        wp_enqueue_script(
            'inr99-admin',
            INR99_LMS_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            INR99_LMS_VERSION,
            true
        );

        wp_localize_script('inr99-admin', 'inr99Admin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('inr99_admin_nonce'),
            'strings' => [
                'testing' => __('Testing connection...', 'inr99-lms-connector'),
                'success' => __('Connection successful!', 'inr99-lms-connector'),
                'error' => __('Connection failed:', 'inr99-lms-connector'),
                'syncing' => __('Syncing courses...', 'inr99-lms-connector'),
                'synced' => __('Sync complete!', 'inr99-lms-connector'),
                'clearing' => __('Clearing cache...', 'inr99-lms-connector'),
                'cleared' => __('Cache cleared!', 'inr99-lms-connector'),
            ],
        ]);
    }

    /**
     * Validate API base URL
     */
    public function validate_api_base_url($value, $old_value) {
        if (empty($value)) {
            add_settings_error(
                'inr99_api_base_url',
                'empty_api_url',
                __('API Base URL cannot be empty.', 'inr99-lms-connector')
            );
            return $old_value;
        }

        // Add protocol if missing
        if (!preg_match('~^(?:f|ht)tps?://~i', $value)) {
            $value = 'https://' . $value;
        }

        // Validate URL format
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            add_settings_error(
                'inr99_api_base_url',
                'invalid_api_url',
                __('Please enter a valid API Base URL.', 'inr99-lms-connector')
            );
            return $old_value;
        }

        return $value;
    }

    /**
     * Sanitize API key
     */
    public function sanitize_api_key($value, $old_value) {
        return sanitize_text_field($value);
    }

    /**
     * Mask API secret (don't show in UI)
     */
    public function mask_api_secret($value, $old_value) {
        // If value is same as old, don't change
        if ($value === $old_value) {
            return $old_value;
        }

        // Don't mask if empty (user wants to clear it)
        if (empty($value)) {
            return '';
        }

        return $value;
    }

    /**
     * AJAX: Test API connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('inr99_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied.', 'inr99-lms-connector')]);
        }

        $api_base_url = get_option('inr99_api_base_url', '');
        $api_key = get_option('inr99_api_key', '');
        $api_secret = get_option('inr99_api_secret', '');

        if (empty($api_base_url) || empty($api_key) || empty($api_secret)) {
            wp_send_json_error(['message' => __('API credentials not configured.', 'inr99-lms-connector')]);
        }

        // Test connection
        $response = $this->api_client->get('/health');

        if (is_wp_error($response)) {
            wp_send_json_error(['message' => $response->get_error_message()]);
        }

        wp_send_json_success([
            'message' => __('Connection successful!', 'inr99-lms-connector'),
            'data' => $response,
        ]);
    }

    /**
     * AJAX: Clear cache
     */
    public function ajax_clear_cache() {
        check_ajax_referer('inr99_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied.', 'inr99-lms-connector')]);
        }

        // Clear all transients with our prefix
        global $wpdb;
        $prefix = '_transient_inr99_';
        $prefix_like = $wpdb->esc_like('_transient_') . '%';
        
        $transients = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                $prefix_like
            )
        );

        $count = 0;
        foreach ($transients as $transient) {
            $key = str_replace('_transient_', '', $transient->option_name);
            delete_transient($key);
            $count++;
        }

        // Also clear timeout transients
        $prefix_timeout = '_transient_timeout_inr99_';
        $prefix_timeout_like = $wpdb->esc_like('_transient_timeout_') . '%';
        
        $timeout_transients = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                $prefix_timeout_like
            )
        );

        foreach ($timeout_transients as $transient) {
            $key = str_replace('_transient_timeout_inr99_', '', $transient->option_name);
            delete_transient($key);
        }

        wp_send_json_success([
            'message' => sprintf(__('Cache cleared! %d items removed.', 'inr99-lms-connector'), $count),
            'count' => $count,
        ]);
    }

    /**
     * AJAX: Sync courses
     */
    public function ajax_sync_courses() {
        check_ajax_referer('inr99_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied.', 'inr99-lms-connector')]);
        }

        // Get courses from API
        $courses = $this->api_client->get('/courses', [
            'limit' => 100,
            'status' => 'published',
        ]);

        if (is_wp_error($courses)) {
            wp_send_json_error(['message' => $courses->get_error_message()]);
        }

        // Store courses in options for later use
        $existing_courses = get_option('inr99_cached_courses', []);
        $synced_count = 0;

        foreach ($courses as $course) {
            $course_id = $course['id'] ?? 0;
            if ($course_id) {
                $existing_courses[$course_id] = [
                    'data' => $course,
                    'synced_at' => current_time('timestamp'),
                ];
                $synced_count++;
            }
        }

        update_option('inr99_cached_courses', $existing_courses);

        wp_send_json_success([
            'message' => sprintf(__('Sync complete! %d courses synchronized.', 'inr99-lms-connector'), $synced_count),
            'count' => $synced_count,
        ]);
    }

    /**
     * AJAX: Sync instructors
     */
    public function ajax_sync_instructors() {
        check_ajax_referer('inr99_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied.', 'inr99-lms-connector')]);
        }

        // Get instructors from API
        $instructors = $this->api_client->get('/instructors', [
            'limit' => 100,
        ]);

        if (is_wp_error($instructors)) {
            wp_send_json_error(['message' => $instructors->get_error_message()]);
        }

        // Store instructors
        $existing_instructors = get_option('inr99_cached_instructors', []);
        $synced_count = 0;

        foreach ($instructors as $instructor) {
            $instructor_id = $instructor['id'] ?? 0;
            if ($instructor_id) {
                $existing_instructors[$instructor_id] = [
                    'data' => $instructor,
                    'synced_at' => current_time('timestamp'),
                ];
                $synced_count++;
            }
        }

        update_option('inr99_cached_instructors', $existing_instructors);

        wp_send_json_success([
            'message' => sprintf(__('Sync complete! %d instructors synchronized.', 'inr99-lms-connector'), $synced_count),
            'count' => $synced_count,
        ]);
    }

    /**
     * Get all settings with defaults
     */
    public function get_all_settings() {
        return [
            // API Settings
            'api_base_url' => get_option('inr99_api_base_url', ''),
            'api_key' => get_option('inr99_api_key', ''),
            'api_secret' => get_option('inr99_api_secret', ''),
            'site_id' => get_option('inr99_site_id', ''),
            
            // Display Settings
            'courses_page_id' => get_option('inr99_courses_page_id', 0),
            'currency_symbol' => get_option('inr99_currency_symbol', '₹'),
            'date_format' => get_option('inr99_date_format', 'default'),
            'default_layout' => get_option('inr99_default_layout', 'grid'),
            'show_instructor' => get_option('inr99_show_instructor', 1),
            'show_rating' => get_option('inr99_show_rating', 1),
            'show_students' => get_option('inr99_show_students', 1),
            'show_duration' => get_option('inr99_show_duration', 1),
            
            // Feature Settings
            'enable_sso' => get_option('inr99_enable_sso', 1),
            'enable_webhooks' => get_option('inr99_enable_webhooks', 1),
            'enable_caching' => get_option('inr99_enable_caching', 1),
            'cache_duration' => get_option('inr99_cache_duration', 3600),
            'auto_sync' => get_option('inr99_auto_sync', 0),
            'sync_instructors' => get_option('inr99_sync_instructors', 1),
            
            // Branding Settings
            'brand_name' => get_option('inr99_brand_name', 'INR99 Academy'),
            'primary_color' => get_option('inr99_primary_color', '#2563eb'),
            'secondary_color' => get_option('inr99_secondary_color', '#1e40af'),
            'custom_css' => get_option('inr99_custom_css', ''),
        ];
    }

    /**
     * Reset all settings to defaults
     */
    public function reset_settings() {
        if (!current_user_can('manage_options')) {
            return false;
        }

        $settings = [
            'inr99_api_base_url',
            'inr99_api_key',
            'inr99_api_secret',
            'inr99_site_id',
            'inr99_courses_page_id',
            'inr99_currency_symbol',
            'inr99_date_format',
            'inr99_default_layout',
            'inr99_show_instructor',
            'inr99_show_rating',
            'inr99_show_students',
            'inr99_show_duration',
            'inr99_enable_sso',
            'inr99_enable_webhooks',
            'inr99_enable_caching',
            'inr99_cache_duration',
            'inr99_auto_sync',
            'inr99_sync_instructors',
            'inr99_brand_name',
            'inr99_primary_color',
            'inr99_secondary_color',
            'inr99_custom_css',
        ];

        foreach ($settings as $option) {
            delete_option($option);
        }

        return true;
    }

    /**
     * Export settings
     */
    public function export_settings() {
        $settings = $this->get_all_settings();
        
        // Mask sensitive data
        $settings['api_key'] = '***';
        $settings['api_secret'] = '***';
        
        return $settings;
    }

    /**
     * Import settings
     *
     * @param array $settings Settings to import
     * @return bool Success
     */
    public function import_settings($settings) {
        if (!current_user_can('manage_options')) {
            return false;
        }

        $mappings = [
            'api_base_url' => 'inr99_api_base_url',
            'api_key' => 'inr99_api_key',
            'api_secret' => 'inr99_api_secret',
            'site_id' => 'inr99_site_id',
            'courses_page_id' => 'inr99_courses_page_id',
            'currency_symbol' => 'inr99_currency_symbol',
            'date_format' => 'inr99_date_format',
            'default_layout' => 'inr99_default_layout',
            'show_instructor' => 'inr99_show_instructor',
            'show_rating' => 'inr99_show_rating',
            'show_students' => 'inr99_show_students',
            'show_duration' => 'inr99_show_duration',
            'enable_sso' => 'inr99_enable_sso',
            'enable_webhooks' => 'inr99_enable_webhooks',
            'enable_caching' => 'inr99_enable_caching',
            'cache_duration' => 'inr99_cache_duration',
            'auto_sync' => 'inr99_auto_sync',
            'sync_instructors' => 'inr99_sync_instructors',
            'brand_name' => 'inr99_brand_name',
            'primary_color' => 'inr99_primary_color',
            'secondary_color' => 'inr99_secondary_color',
            'custom_css' => 'inr99_custom_css',
        ];

        foreach ($mappings as $key => $option_name) {
            if (isset($settings[$key])) {
                update_option($option_name, $settings[$key]);
            }
        }

        return true;
    }
}
