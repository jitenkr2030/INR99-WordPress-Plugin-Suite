<?php
/**
 * INR99 LMS Helper Functions
 * 
 * Utility functions for common operations throughout the plugin.
 * 
 * @package INR99LMS
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get INR99 LMS core instance
 * 
 * @return INR99LMS\Includes\INR99_LMS_Core
 */
function inr99_lms() {
    return INR99LMS\Includes\INR99_LMS_Core::get_instance();
}

/**
 * Get INR99 API client instance
 * 
 * @return INR99LMS\Includes\INR99_API_Client
 */
function inr99_lms_api() {
    return inr99_lms()->get_api_client();
}

/**
 * Get INR99 auth bridge instance
 * 
 * @return INR99LMS\Includes\INR99_Auth_Bridge
 */
function inr99_lms_auth() {
    return inr99_lms()->get_auth_bridge();
}

/**
 * Check if user is logged in to INR99
 * 
 * @return bool
 */
function inr99_lms_is_logged_in() {
    return is_user_logged_in() && inr99_lms()->get_token_manager()->has_valid_tokens();
}

/**
 * Get current INR99 user ID
 * 
 * @return string|false
 */
function inr99_lms_get_current_user_id() {
    return inr99_lms()->get_token_manager()->get_inr99_user_id();
}

/**
 * Check if user has active subscription
 * 
 * @param int|null $user_id WordPress user ID
 * @return bool
 */
function inr99_lms_has_subscription($user_id = null) {
    return inr99_lms_auth()->has_active_subscription($user_id);
}

/**
 * Format currency amount
 * 
 * @param float $amount Amount in rupees
 * @return string Formatted amount
 */
function inr99_lms_format_price($amount) {
    return '₹' . number_format(floatval($amount), 0, '.', ',');
}

/**
 * Format duration from seconds
 * 
 * @param int $seconds Duration in seconds
 * @return string Formatted duration
 */
function inr99_lms_format_duration($seconds) {
    if ($seconds < 60) {
        return sprintf(_n('%d second', '%d seconds', $seconds, 'inr99-lms'), $seconds);
    }
    
    $hours = intval($seconds / 3600);
    $minutes = intval(($seconds % 3600) / 60);
    
    if ($hours > 0) {
        return sprintf(
            _n('%d hour', '%d hours', $hours, 'inr99-lms') . ' ' . 
            _n('%d minute', '%d minutes', $minutes, 'inr99-lms'),
            $hours,
            $minutes
        );
    }
    
    return sprintf(_n('%d minute', '%d minutes', $minutes, 'inr99-lms'), $minutes);
}

/**
 * Format date for display
 * 
 * @param string $date_string Date string
 * @param string $format Date format
 * @return string Formatted date
 */
function inr99_lms_format_date($date_string, $format = '') {
    if (empty($format)) {
        $format = get_option('date_format') . ' ' . get_option('time_format');
    }
    
    $date = date_create_from_format('Y-m-d H:i:s', $date_string);
    if ($date) {
        return $date->format($format);
    }
    
    return $date_string;
}

/**
 * Get course thumbnail URL with fallback
 * 
 * @param array $course Course data
 * @param string $size Thumbnail size
 * @return string Thumbnail URL
 */
function inr99_lms_get_course_thumbnail($course, $size = 'medium') {
    // Check for thumbnail in course data
    if (isset($course['thumbnail'])) {
        return $course['thumbnail'];
    }
    
    // Return placeholder if no thumbnail
    return plugins_url('assets/images/course-placeholder.jpg', inr99_lms()->get_plugin_file());
}

/**
 * Sanitize API response data
 * 
 * @param array $data Response data
 * @return array Sanitized data
 */
function inr99_lms_sanitize_response($data) {
    return array_map(function($value) {
        if (is_array($value)) {
            return inr99_lms_sanitize_response($value);
        }
        if (is_string($value)) {
            return sanitize_text_field($value);
        }
        return $value;
    }, $data);
}

/**
 * Check if plugin is properly configured
 * 
 * @return bool
 */
function inr99_lms_is_configured() {
    $api_key = get_option('inr99_lms_api_key', '');
    $site_id = get_option('inr99_lms_site_id', '');
    
    return !empty($api_key) && !empty($site_id);
}

/**
 * Get plugin setting with default
 * 
 * @param string $option Option name
 * @param mixed $default Default value
 * @return mixed
 */
function inr99_lms_get_setting($option, $default = '') {
    $value = get_option('inr99_lms_' . $option, $default);
    
    // Allow filtering
    return apply_filters('inr99_lms_setting_' . $option, $value);
}

/**
 * Generate random string for IDs
 * 
 * @param int $length String length
 * @return string
 */
function inr99_lms_generate_id($length = 10) {
    return wp_generate_password($length, false);
}

/**
 * Log debug information
 * 
 * @param string $message Log message
 * @param array $context Additional context
 */
function inr99_lms_log($message, $context = []) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        $log_data = ['message' => $message, 'context' => $context];
        error_log('[INR99 LMS] ' . print_r($log_data, true));
    }
    
    do_action('inr99_lms_log', $message, $context);
}

/**
 * Get user IP address
 * 
 * @return string
 */
function inr99_lms_get_user_ip() {
    $ip = '';
    
    if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    return sanitize_text_field($ip);
}

/**
 * Check if request is AJAX
 * 
 * @return bool
 */
function inr99_lms_is_ajax() {
    return defined('DOING_AJAX') && DOING_AJAX;
}

/**
 * Get plugin asset URL
 * 
 * @param string $path Asset path relative to assets folder
 * @return string
 */
function inr99_lms_asset_url($path) {
    return plugins_url('assets/' . ltrim($path, '/'), inr99_lms()->get_plugin_file());
}

/**
 * Check if current user can access INR99 content
 * 
 * @return bool
 */
function inr99_lms_user_can_access() {
    if (!is_user_logged_in()) {
        return false;
    }
    
    // Check subscription status
    $status = get_user_meta(get_current_user_id(), 'inr99_subscription_status', true);
    
    // Allow access if subscribed or no subscription required
    return $status === 'active' || empty($status);
}

/**
 * Redirect with nonce verification
 * 
 * @param string $location Redirect URL
 * @param int $status HTTP status code
 */
function inr99_lms_redirect($location, $status = 302) {
    wp_redirect(add_query_arg('_wpnonce', wp_create_nonce('inr99_lms_redirect'), $location), $status);
    exit;
}
