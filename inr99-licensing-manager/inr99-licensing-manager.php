<?php
/**
 * INR99 Licensing & Update Manager
 *
 * Centralized license management, tier enforcement, and update server for INR99 plugins
 *
 * @package INR99\LicensingManager
 * @author INR99 Technologies
 * @license GPL v2 or later
 * @version 1.0.0
 *
 * Text Domain: inr99-licensing-manager
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Plugin version.
define('INR99_LICENSE_MANAGER_VERSION', '1.0.0');

// Plugin paths.
define('INR99_LICENSE_MANAGER_FILE', __FILE__);
define('INR99_LICENSE_MANAGER_PATH', plugin_dir_path(__FILE__));
define('INR99_LICENSE_MANAGER_URL', plugin_dir_url(__FILE__));
define('INR99_LICENSE_MANAGER_BASENAME', plugin_basename(__FILE__));

// Admin paths.
define('INR99_LICENSE_MANAGER_ADMIN_PATH', INR99_LICENSE_MANAGER_PATH . 'admin/');
define('INR99_LICENSE_MANAGER_ADMIN_URL', INR99_LICENSE_MANAGER_URL . 'admin/');

// Includes paths.
define('INR99_LICENSE_MANAGER_INCLUDES_PATH', INR99_LICENSE_MANAGER_PATH . 'includes/');

// Assets paths.
define('INR99_LICENSE_MANAGER_ASSETS_PATH', INR99_LICENSE_MANAGER_PATH . 'assets/');
define('INR99_LICENSE_MANAGER_ASSETS_URL', INR99_LICENSE_MANAGER_URL . 'assets/');

/**
 * Main Plugin Class
 *
 * Initializes the INR99 Licensing & Update Manager plugin.
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_License_Manager {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_License_Manager|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * API Client Instance.
     *
     * @var INR99_LM_API_Client|null
     * @since 1.0.0
     */
    private $api_client = null;

    /**
     * Updater Instance.
     *
     * @var INR99_LM_Updater|null
     * @since 1.0.0
     */
    private $updater = null;

    /**
     * Gatekeeper Instance.
     *
     * @var INR99_LM_Gatekeeper|null
     * @since 1.0.0
     */
    private $gatekeeper = null;

    /**
     * Tracker Instance.
     *
     * @var INR99_LM_Tracker|null
     * @since 1.0.0
     */
    private $tracker = null;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_License_Manager The singleton instance.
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
     * Initializes the plugin by loading dependencies and setting up hooks.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_instances();
        $this->init_hooks();
    }

    /**
     * Load plugin dependencies.
     *
     * Includes all necessary class files.
     *
     * @return void
     * @since 1.0.0
     */
    private function load_dependencies() {
        // Load includes.
        require_once INR99_LICENSE_MANAGER_INCLUDES_PATH . 'class-api-client.php';
        require_once INR99_LICENSE_MANAGER_INCLUDES_PATH . 'class-updater.php';
        require_once INR99_LICENSE_MANAGER_INCLUDES_PATH . 'class-gatekeeper.php';
        require_once INR99_LICENSE_MANAGER_INCLUDES_PATH . 'class-tracker.php';
        require_once INR99_LICENSE_MANAGER_INCLUDES_PATH . 'index.php';

        // Load admin.
        if (is_admin()) {
            require_once INR99_LICENSE_MANAGER_ADMIN_PATH . 'class-admin-settings.php';
            require_once INR99_LICENSE_MANAGER_ADMIN_PATH . 'class-dashboard-widget.php';
            require_once INR99_LICENSE_MANAGER_ADMIN_PATH . 'index.php';
        }
    }

    /**
     * Initialize class instances.
     *
     * @return void
     * @since 1.0.0
     */
    private function init_instances() {
        $this->api_client = INR99_LM_API_Client::get_instance();
        $this->updater = INR99_LM_Updater::get_instance();
        $this->gatekeeper = INR99_LM_Gatekeeper::get_instance();
        $this->tracker = INR99_LM_Tracker::get_instance();
    }

    /**
     * Initialize WordPress hooks.
     *
     * @return void
     * @since 1.0.0
     */
    private function init_hooks() {
        // Plugin lifecycle hooks.
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Localization.
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Frontend assets.
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

        // Admin assets.
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // AJAX handlers.
        add_action('wp_ajax_inr99_lm_activate', array($this, 'ajax_activate_license'));
        add_action('wp_ajax_inr99_lm_deactivate', array($this, 'ajax_deactivate_license'));
        add_action('wp_ajax_inr99_lm_check_status', array($this, 'ajax_check_status'));
        add_action('wp_ajax_inr99_lm_dismiss_notice', array($this, 'ajax_dismiss_notice'));

        // Add settings link on plugins page.
        add_filter('plugin_action_links_' . INR99_LICENSE_MANAGER_BASENAME, array($this, 'add_settings_link'));

        // Add meta links on plugins page.
        add_filter('plugin_row_meta', array($this, 'add_plugin_meta_links'), 10, 2);

        // Initialize gatekeeper for other plugins.
        add_action('init', array($this->gatekeeper, 'init'));
    }

    /**
     * Get API Client instance.
     *
     * @return INR99_LM_API_Client API client instance.
     * @since 1.0.0
     */
    public function get_api_client() {
        return $this->api_client;
    }

    /**
     * Get Updater instance.
     *
     * @return INR99_LM_Updater Updater instance.
     * @since 1.0.0
     */
    public function get_updater() {
        return $this->updater;
    }

    /**
     * Get Gatekeeper instance.
     *
     * @return INR99_LM_Gatekeeper Gatekeeper instance.
     * @since 1.0.0
     */
    public function get_gatekeeper() {
        return $this->gatekeeper;
    }

    /**
     * Get Tracker instance.
     *
     * @return INR99_LM_Tracker Tracker instance.
     * @since 1.0.0
     */
    public function get_tracker() {
        return $this->tracker;
    }

    /**
     * Enqueue frontend assets.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_frontend_assets() {
        // Frontend assets can be added here if needed for gatekeeper messages.
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     * @return void
     * @since 1.0.0
     */
    public function enqueue_admin_assets($hook) {
        // Only load on relevant admin pages.
        if (strpos($hook, 'inr99-licensing') === false &&
            $hook !== 'dashboard' &&
            strpos($hook, 'plugin-install') === false) {
            return;
        }

        wp_enqueue_style(
            'inr99-license-manager-admin',
            INR99_LICENSE_MANAGER_ASSETS_URL . 'css/admin.css',
            array(),
            INR99_LICENSE_MANAGER_VERSION
        );

        wp_enqueue_script(
            'inr99-license-manager-admin',
            INR99_LICENSE_MANAGER_ASSETS_URL . 'js/admin.js',
            array('jquery'),
            INR99_LICENSE_MANAGER_VERSION,
            true
        );

        wp_localize_script('inr99-license-manager-admin', 'inr99LMAdmin', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('inr99_license_manager_nonce'),
            'i18n' => array(
                'activating' => __('Activating...', 'inr99-licensing-manager'),
                'deactivating' => __('Deactivating...', 'inr99-licensing-manager'),
                'checking' => __('Checking status...', 'inr99-licensing-manager'),
                'success' => __('Success!', 'inr99-licensing-manager'),
                'error' => __('An error occurred. Please try again.', 'inr99-licensing-manager'),
                'confirmDeactivate' => __('Are you sure you want to deactivate your license? This will remove your premium features.', 'inr99-licensing-manager'),
            ),
        ));
    }

    /**
     * AJAX handler for license activation.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_activate_license() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_license_manager_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-licensing-manager')));
        }

        $license_key = isset($_POST['license_key']) ? sanitize_text_field($_POST['license_key']) : '';

        if (empty($license_key)) {
            wp_send_json_error(array('message' => __('Please enter a license key.', 'inr99-licensing-manager')));
        }

        // Activate via API.
        $response = $this->api_client->activate_license($license_key);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        // Store license data.
        update_option('inr99_master_license', $license_key);
        update_option('inr99_license_status', 'valid');
        update_option('inr99_plan_tier', isset($response['tier']) ? $response['tier'] : 'free');
        update_option('inr99_license_expires', isset($response['expires']) ? $response['expires'] : null);
        update_option('inr99_license_activated', current_time('mysql'));

        // Clear update cache.
        delete_transient('inr99_update_check');

        wp_send_json_success(array(
            'message' => __('License activated successfully!', 'inr99-licensing-manager'),
            'tier' => isset($response['tier']) ? $response['tier'] : 'free',
            'expires' => isset($response['expires']) ? $response['expires'] : null,
        ));
    }

    /**
     * AJAX handler for license deactivation.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_deactivate_license() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_license_manager_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-licensing-manager')));
        }

        $license_key = get_option('inr99_master_license', '');

        if (empty($license_key)) {
            wp_send_json_error(array('message' => __('No license to deactivate.', 'inr99-licensing-manager')));
        }

        // Deactivate via API (fire and forget).
        $this->api_client->deactivate_license($license_key);

        // Clear license data.
        delete_option('inr99_master_license');
        delete_option('inr99_license_status');
        delete_option('inr99_plan_tier');
        delete_option('inr99_license_expires');
        delete_option('inr99_license_activated');

        // Clear update cache.
        delete_transient('inr99_update_check');

        wp_send_json_success(array(
            'message' => __('License deactivated successfully.', 'inr99-licensing-manager'),
        ));
    }

    /**
     * AJAX handler for checking license status.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_check_status() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_license_manager_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-licensing-manager')));
        }

        // Check status via API.
        $response = $this->api_client->check_status();

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        // Update stored status if changed.
        if (isset($response['status'])) {
            update_option('inr99_license_status', $response['status']);
        }

        if (isset($response['tier'])) {
            update_option('inr99_plan_tier', $response['tier']);
        }

        if (isset($response['expires'])) {
            update_option('inr99_license_expires', $response['expires']);
        }

        wp_send_json_success(array(
            'status' => $response['status'] ?? 'unknown',
            'tier' => $response['tier'] ?? 'free',
            'expires' => $response['expires'] ?? null,
        ));
    }

    /**
     * AJAX handler for dismissing admin notices.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_dismiss_notice() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_license_manager_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-licensing-manager')));
        }

        $notice_id = isset($_POST['notice_id']) ? sanitize_text_field($_POST['notice_id']) : '';
        $dismiss_until = isset($_POST['dismiss_until']) ? intval($_POST['dismiss_until']) : 0;

        if (!empty($notice_id)) {
            set_transient('inr99_lm_notice_dismissed_' . $notice_id, true, $dismiss_until);
        }

        wp_send_json_success();
    }

    /**
     * Check if license is valid.
     *
     * @return bool True if license is valid.
     * @since 1.0.0
     */
    public function is_license_valid() {
        $status = get_option('inr99_license_status', '');

        // Check for expired license.
        $expires = get_option('inr99_license_expires', '');
        if (!empty($expires)) {
            $expiry_time = strtotime($expires);
            if ($expiry_time && $expiry_time < current_time('timestamp')) {
                return false;
            }
        }

        return ($status === 'valid');
    }

    /**
     * Get current plan tier.
     *
     * @return string Plan tier (free, pro, enterprise).
     * @since 1.0.0
     */
    public function get_plan_tier() {
        return get_option('inr99_plan_tier', 'free');
    }

    /**
     * Get license expiry date.
     *
     * @return string|null Expiry date or null.
     * @since 1.0.0
     */
    public function get_license_expiry() {
        return get_option('inr99_license_expires', null);
    }

    /**
     * Get instance ID.
     *
     * @return string Instance ID.
     * @since 1.0.0
     */
    public function get_instance_id() {
        $instance_id = get_option('inr99_instance_id', '');

        if (empty($instance_id)) {
            // Generate unique instance ID.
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
     * Plugin activation handler.
     *
     * @return void
     * @since 1.0.0
     */
    public function activate() {
        // Set default options.
        if (!get_option('inr99_api_endpoint')) {
            add_option('inr99_api_endpoint', 'https://api.inr99.academy/v1');
        }

        if (!get_option('inr99_license_status')) {
            add_option('inr99_license_status', 'inactive');
        }

        if (!get_option('inr99_plan_tier')) {
            add_option('inr99_plan_tier', 'free');
        }

        // Generate instance ID.
        $this->get_instance_id();

        // Schedule usage tracking.
        if (!wp_next_scheduled('inr99_lm_weekly_tracker')) {
            wp_schedule_event(current_time('timestamp') + 604800, 'weekly', 'inr99_lm_weekly_tracker');
        }

        // Schedule daily status check.
        if (!wp_next_scheduled('inr99_lm_daily_check')) {
            wp_schedule_event(current_time('timestamp') + 86400, 'daily', 'inr99_lm_daily_check');
        }
    }

    /**
     * Plugin deactivation handler.
     *
     * @return void
     * @since 1.0.0
     */
    public function deactivate() {
        // Clear scheduled hooks.
        wp_clear_scheduled_hook('inr99_lm_weekly_tracker');
        wp_clear_scheduled_hook('inr99_lm_daily_check');
    }

    /**
     * Load plugin textdomain.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain() {
        load_plugin_textdomain('inr99-licensing-manager', false, dirname(INR99_LICENSE_MANAGER_BASENAME) . '/languages');
    }

    /**
     * Add settings link on plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Modified links.
     * @since 1.0.0
     */
    public function add_settings_link($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=inr99-licensing-settings'),
            __('Settings', 'inr99-licensing-manager')
        );

        array_unshift($links, $settings_link);

        return $links;
    }

    /**
     * Add plugin meta links.
     *
     * @param array $links Existing plugin meta links.
     * @param string $file Plugin basename.
     * @return array Modified links.
     * @since 1.0.0
     */
    public function add_plugin_meta_links($links, $file) {
        if ($file === INR99_LICENSE_MANAGER_BASENAME) {
            $links[] = sprintf(
                '<a href="%s" target="_blank">%s</a>',
                'https://docs.inr99.academy/licensing',
                __('Documentation', 'inr99-licensing-manager')
            );

            $links[] = sprintf(
                '<a href="%s" target="_blank" style="color: #7c3aed; font-weight: 600;">%s</a>',
                'https://inr99.academy/pricing',
                __('Upgrade License', 'inr99-licensing-manager')
            );
        }

        return $links;
    }
}

// Initialize the plugin.
INR99_License_Manager::get_instance();

// Initialize the updater for plugin updates.
add_action('plugins_loaded', function() {
    $manager = INR99_License_Manager::get_instance();
    $manager->get_updater()->init();
});

// Schedule usage tracking.
add_action('inr99_lm_weekly_tracker', function() {
    $tracker = INR99_License_Manager::get_instance()->get_tracker();
    $tracker->send_telemetry();
});

// Schedule daily status check.
add_action('inr99_lm_daily_check', function() {
    $api_client = INR99_License_Manager::get_instance()->get_api_client();
    $response = $api_client->check_status();

    if (!is_wp_error($response) && isset($response['status'])) {
        update_option('inr99_license_status', $response['status']);
        if (isset($response['tier'])) {
            update_option('inr99_plan_tier', $response['tier']);
        }
    }
});

// Make plugin instance globally accessible.
$GLOBALS['inr99_license_manager'] = INR99_License_Manager::get_instance();
