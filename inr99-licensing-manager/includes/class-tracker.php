<?php
/**
 * INR99 Licensing Manager
 *
 * Usage Tracker for telemetry and revenue attribution
 *
 * @package INR99\LicensingManager
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Usage Tracker
 *
 * Collects and sends usage telemetry to INR99 server
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_LM_Tracker {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_LM_Tracker|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Whether tracking is enabled.
     *
     * @var bool
     * @since 1.0.0
     */
    private $tracking_enabled = true;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_LM_Tracker The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     *
     * @since 1.0.0
     */
    private function __construct() {
        // Check if tracking is disabled.
        $this->tracking_enabled = apply_filters('inr99_lm_tracking_enabled', true);
    }

    /**
     * Send telemetry data.
     *
     * @return bool|WP_Error True on success, error otherwise.
     * @since 1.0.0
     */
    public function send_telemetry() {
        if (!$this->tracking_enabled) {
            return true;
        }

        $data = $this->collect_telemetry_data();

        $api_client = INR99_License_Manager::get_instance()->get_api_client();
        $response = $api_client->send_usage($data);

        if (is_wp_error($response)) {
            return $response;
        }

        // Update last sent timestamp.
        update_option('inr99_last_telemetry_sent', current_time('mysql'));

        return true;
    }

    /**
     * Collect telemetry data.
     *
     * @return array Telemetry data.
     * @since 1.0.0
     */
    private function collect_telemetry_data() {
        global $inr99_license_manager;

        $data = array();

        // Core data.
        $data['wp_version'] = get_bloginfo('version');
        $data['php_version'] = PHP_VERSION;
        $data['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? '';
        $data['site_url'] = get_site_url();
        $data['site_language'] = get_bloginfo('language');

        // Instance and license data.
        $data['instance_id'] = $this->get_instance_id();
        $data['tier'] = get_option('inr99_plan_tier', 'free');

        // Plugin data.
        $data['inr99_plugins'] = $this->get_inr99_plugins();
        $data['total_plugins'] = $this->get_plugin_count();
        $data['active_plugins'] = $this->get_active_plugin_count();

        // Theme data.
        $data['theme'] = get_template();
        $data['theme_version'] = wp_get_theme()->get('Version');

        // Database data.
        $data['database_size'] = $this->get_database_size();

        // Site configuration.
        $data['multisite'] = is_multisite();
        $data['users_count'] = $this->get_users_count();
        $data['posts_count'] = $this->get_posts_count();

        // Timestamps.
        $data['collected_at'] = current_time('mysql');

        return apply_filters('inr99_lm_telemetry_data', $data);
    }

    /**
     * Get instance ID.
     *
     * @return string Instance ID.
     * @since 1.0.0
     */
    private function get_instance_id() {
        global $inr99_license_manager;

        if (isset($inr99_license_manager) && method_exists($inr99_license_manager, 'get_instance_id')) {
            return $inr99_license_manager->get_instance_id();
        }

        $instance_id = get_option('inr99_instance_id', '');

        if (empty($instance_id)) {
            $instance_id = $this->generate_instance_id();
            update_option('inr99_instance_id', $instance_id);
        }

        return $instance_id;
    }

    /**
     * Generate unique instance ID.
     *
     * @return string UUID-style ID.
     * @since 1.0.0
     */
    private function generate_instance_id() {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    /**
     * Get list of installed INR99 plugins.
     *
     * @return array List of INR99 plugins with version info.
     * @since 1.0.0
     */
    private function get_inr99_plugins() {
        $inr99_plugins = array();

        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $all_plugins = get_plugins();

        foreach ($all_plugins as $file => $plugin_data) {
            // Check if it's an INR99 plugin.
            $author = isset($plugin_data['Author']) ? $plugin_data['Author'] : '';
            $author_uri = isset($plugin_data['AuthorURI']) ? $plugin_data['AuthorURI'] : '';

            if (stripos($author, 'INR99') !== false ||
                stripos($author_uri, 'inr99') !== false ||
                stripos($file, 'inr99') !== false) {

                $inr99_plugins[] = array(
                    'name' => isset($plugin_data['Name']) ? $plugin_data['Name'] : '',
                    'slug' => dirname($file),
                    'version' => isset($plugin_data['Version']) ? $plugin_data['Version'] : '',
                    'active' => is_plugin_active($file),
                );
            }
        }

        return $inr99_plugins;
    }

    /**
     * Get total plugin count.
     *
     * @return int Total plugin count.
     * @since 1.0.0
     */
    private function get_plugin_count() {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();

        return count($plugins);
    }

    /**
     * Get active plugin count.
     *
     * @return int Active plugin count.
     * @since 1.0.0
     */
    private function get_active_plugin_count() {
        $active_plugins = get_option('active_plugins', array());

        return count($active_plugins);
    }

    /**
     * Get database size.
     *
     * @return string Database size in bytes.
     * @since 1.0.0
     */
    private function get_database_size() {
        global $wpdb;

        $size = 0;

        // Get table sizes.
        $tables = $wpdb->get_results('SHOW TABLE STATUS', ARRAY_A);

        if ($tables) {
            foreach ($tables as $table) {
                if (isset($table['Data_length'])) {
                    $size += intval($table['Data_length']);
                }
                if (isset($table['Index_length'])) {
                    $size += intval($table['Index_length']);
                }
            }
        }

        return $size;
    }

    /**
     * Get users count.
     *
     * @return int Users count.
     * @since 1.0.0
     */
    private function get_users_count() {
        global $wpdb;

        return $wpdb->get_var("SELECT COUNT(*) FROM $wpdb->users");
    }

    /**
     * Get posts count.
     *
     * @return int Posts count.
     * @since 1.0.0
     */
    private function get_posts_count() {
        global $wpdb;

        return $wpdb->get_var("SELECT COUNT(*) FROM $wpdb->posts WHERE post_status = 'publish'");
    }

    /**
     * Get last telemetry sent time.
     *
     * @return string|null Last sent time or null.
     * @since 1.0.0
     */
    public function get_last_sent() {
        return get_option('inr99_last_telemetry_sent', null);
    }

    /**
     * Check if tracking is enabled.
     *
     * @return bool True if enabled.
     * @since 1.0.0
     */
    public function is_tracking_enabled() {
        return $this->tracking_enabled;
    }

    /**
     * Enable/disable tracking.
     *
     * @param bool $enable Whether to enable tracking.
     * @return void
     * @since 1.0.0
     */
    public function set_tracking_enabled($enable) {
        $this->tracking_enabled = (bool) $enable;
    }

    /**
     * Send test telemetry (for debugging).
     *
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function send_test_telemetry() {
        if (!$this->tracking_enabled) {
            return new WP_Error('tracking_disabled', __('Tracking is disabled.', 'inr99-licensing-manager'));
        }

        $data = $this->collect_telemetry_data();
        $data['test'] = true;

        $api_client = INR99_License_Manager::get_instance()->get_api_client();

        return $api_client->send_usage($data);
    }
}
