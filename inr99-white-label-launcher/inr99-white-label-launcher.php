<?php
/**
 * INR99 White-Label Launcher
 *
 * Launch full branded learning platform from WordPress with one click
 *
 * @package INR99\WhiteLabelLauncher
 * @author INR99 Technologies
 * @license GPL v2 or later
 * @version 1.0.0
 *
 * Text Domain: inr99-white-label-launcher
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Plugin version.
define('INR99_WHITE_LABEL_VERSION', '1.0.0');

// Plugin paths.
define('INR99_WHITE_LABEL_FILE', __FILE__);
define('INR99_WHITE_LABEL_PATH', plugin_dir_path(__FILE__));
define('INR99_WHITE_LABEL_URL', plugin_dir_url(__FILE__));
define('INR99_WHITE_LABEL_BASENAME', plugin_basename(__FILE__));

// Admin paths.
define('INR99_WHITE_LABEL_ADMIN_PATH', INR99_WHITE_LABEL_PATH . 'admin/');
define('INR99_WHITE_LABEL_ADMIN_URL', INR99_WHITE_LABEL_URL . 'admin/');

// Includes paths.
define('INR99_WHITE_LABEL_INCLUDES_PATH', INR99_WHITE_LABEL_PATH . 'includes/');

// Shortcodes paths.
define('INR99_WHITE_LABEL_SHORTCODES_PATH', INR99_WHITE_LABEL_PATH . 'shortcodes/');

// Assets paths.
define('INR99_WHITE_LABEL_ASSETS_PATH', INR99_WHITE_LABEL_PATH . 'assets/');
define('INR99_WHITE_LABEL_ASSETS_URL', INR99_WHITE_LABEL_URL . 'assets/');

/**
 * Main Plugin Class
 *
 * Initializes the INR99 White-Label Launcher plugin.
 *
 * @package INR99\WhiteLabelLauncher
 * @since 1.0.0
 */
class INR99_White_Label_Launcher {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_White_Label_Launcher|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * API Client Instance.
     *
     * @var INR99_WL_API_Client|null
     * @since 1.0.0
     */
    private $api_client = null;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_White_Label_Launcher The singleton instance.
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
        require_once INR99_WHITE_LABEL_INCLUDES_PATH . 'class-api-client.php';
        require_once INR99_WHITE_LABEL_INCLUDES_PATH . 'index.php';

        // Load admin.
        if (is_admin()) {
            require_once INR99_WHITE_LABEL_ADMIN_PATH . 'class-admin-settings.php';
            require_once INR99_WHITE_LABEL_ADMIN_PATH . 'index.php';
        }

        // Load shortcodes.
        require_once INR99_WHITE_LABEL_SHORTCODES_PATH . 'class-shortcode-launcher.php';
        require_once INR99_WHITE_LABEL_SHORTCODES_PATH . 'index.php';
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

        // AJAX handlers.
        add_action('wp_ajax_inr99_wl_register', array($this, 'ajax_register_institute'));
        add_action('wp_ajax_nopriv_inr99_wl_register', array($this, 'ajax_register_institute'));
        add_action('wp_ajax_inr99_wl_check_status', array($this, 'ajax_check_status'));
        add_action('wp_ajax_nopriv_inr99_wl_check_status', array($this, 'ajax_check_status'));
        add_action('wp_ajax_inr99_wl_update_branding', array($this, 'ajax_update_branding'));
        add_action('wp_ajax_nopriv_inr99_wl_update_branding', array($this, 'ajax_update_branding'));
        add_action('wp_ajax_inr99_wl_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_inr99_wl_reset_registration', array($this, 'ajax_reset_registration'));

        // Add settings link on plugins page.
        add_filter('plugin_action_links_' . INR99_WHITE_LABEL_BASENAME, array($this, 'add_settings_link'));

        // Add meta links on plugins page.
        add_filter('plugin_row_meta', array($this, 'add_plugin_meta_links'), 10, 2);
    }

    /**
     * Get API Client instance.
     *
     * @return INR99_WL_API_Client API client instance.
     * @since 1.0.0
     */
    public function get_api_client() {
        if (null === $this->api_client) {
            $this->api_client = INR99_WL_API_Client::get_instance();
        }
        return $this->api_client;
    }

    /**
     * Enqueue frontend assets.
     *
     * Registers and enqueues CSS and JavaScript for frontend display.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_frontend_assets() {
        // Only enqueue if shortcode is present.
        if (!has_shortcode(get_post()->post_content, 'inr99_white_label')) {
            return;
        }

        // Register and enqueue frontend CSS.
        wp_register_style(
            'inr99-white-label-launcher',
            INR99_WHITE_LABEL_ASSETS_URL . 'css/frontend.css',
            array(),
            INR99_WHITE_LABEL_VERSION
        );
        wp_enqueue_style('inr99-white-label-launcher');

        // Register and enqueue frontend JavaScript.
        wp_register_script(
            'inr99-white-label-launcher',
            INR99_WHITE_LABEL_ASSETS_URL . 'js/frontend.js',
            array('jquery'),
            INR99_WHITE_LABEL_VERSION,
            true
        );

        // Localize script with AJAX URL and other data.
        wp_localize_script('inr99-white-label-launcher', 'inr99WL', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('inr99_white_label_nonce'),
            'i18n' => array(
                'loading' => __('Loading...', 'inr99-white-label-launcher'),
                'submitting' => __('Submitting...', 'inr99-white-label-launcher'),
                'success' => __('Success!', 'inr99-white-label-launcher'),
                'error' => __('An error occurred. Please try again.', 'inr99-white-label-launcher'),
                'invalidEmail' => __('Please enter a valid email address.', 'inr99-white-label-launcher'),
                'requiredField' => __('This field is required.', 'inr99-white-label-launcher'),
                'provisioningText' => __('Provisioning your white-label academy... This may take a few moments.', 'inr99-white-label-launcher'),
            ),
        ));

        wp_enqueue_script('inr99-white-label-launcher');
    }

    /**
     * AJAX handler for institute registration.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_register_institute() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_white_label_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-white-label-launcher')));
        }

        // Validate required fields.
        $institute_name = isset($_POST['institute_name']) ? sanitize_text_field($_POST['institute_name']) : '';
        $admin_name = isset($_POST['admin_name']) ? sanitize_text_field($_POST['admin_name']) : '';
        $admin_email = isset($_POST['admin_email']) ? sanitize_email($_POST['admin_email']) : '';
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        $brand_color = isset($_POST['brand_color']) ? sanitize_hex_color($_POST['brand_color']) : '#4f46e5';
        $subdomain = isset($_POST['subdomain']) ? sanitize_text_field($_POST['subdomain']) : '';
        $logo_data = isset($_POST['logo_data']) ? $_POST['logo_data'] : '';

        $errors = array();

        if (empty($institute_name)) {
            $errors['institute_name'] = __('Institute name is required.', 'inr99-white-label-launcher');
        }

        if (empty($admin_name)) {
            $errors['admin_name'] = __('Admin name is required.', 'inr99-white-label-launcher');
        }

        if (empty($admin_email) || !is_email($admin_email)) {
            $errors['admin_email'] = __('Please enter a valid email address.', 'inr99-white-label-launcher');
        }

        if (empty($phone)) {
            $errors['phone'] = __('Phone number is required.', 'inr99-white-label-launcher');
        }

        if (empty($subdomain)) {
            $errors['subdomain'] = __('Subdomain is required.', 'inr99-white-label-launcher');
        } elseif (!preg_match('/^[a-z0-9-]+$/', $subdomain)) {
            $errors['subdomain'] = __('Subdomain can only contain lowercase letters, numbers, and hyphens.', 'inr99-white-label-launcher');
        }

        if (!empty($errors)) {
            wp_send_json_error(array('message' => __('Validation failed.', 'inr99-white-label-launcher'), 'errors' => $errors));
        }

        // Prepare branding data.
        $branding = array(
            'color' => $brand_color,
            'subdomain' => $subdomain,
        );

        // Add logo if provided.
        if (!empty($logo_data) && strpos($logo_data, 'data:image') === 0) {
            $branding['logo_base64'] = $logo_data;
        }

        // Prepare registration data.
        $registration_data = array(
            'institute_name' => $institute_name,
            'admin_name' => $admin_name,
            'admin_email' => $admin_email,
            'phone' => $phone,
            'branding' => $branding,
        );

        // Register via API.
        $api_client = $this->get_api_client();
        $response = $api_client->register_institute($registration_data);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        // Store institute ID and status.
        if (isset($response['institute_id'])) {
            update_option('inr99_wl_institute_id', $response['institute_id']);
        }

        if (isset($response['status'])) {
            update_option('inr99_wl_provisioning_status', $response['status']);
        }

        if (isset($response['dashboard_url'])) {
            update_option('inr99_wl_dashboard_url', $response['dashboard_url']);
        }

        wp_send_json_success(array(
            'message' => __('Registration successful!', 'inr99-white-label-launcher'),
            'institute_id' => $response['institute_id'] ?? null,
            'status' => $response['status'] ?? 'provisioning',
        ));
    }

    /**
     * AJAX handler for checking provisioning status.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_check_status() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_white_label_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-white-label-launcher')));
        }

        $institute_id = get_option('inr99_wl_institute_id', '');

        if (empty($institute_id)) {
            wp_send_json_error(array('message' => __('No institute registered.', 'inr99-white-label-launcher')));
        }

        // Check status via API.
        $api_client = $this->get_api_client();
        $response = $api_client->check_status($institute_id);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        // Update stored status.
        if (isset($response['status'])) {
            update_option('inr99_wl_provisioning_status', $response['status']);
        }

        if (isset($response['dashboard_url'])) {
            update_option('inr99_wl_dashboard_url', $response['dashboard_url']);
        }

        wp_send_json_success(array(
            'status' => $response['status'] ?? 'unknown',
            'dashboard_url' => $response['dashboard_url'] ?? '',
            'message' => $response['message'] ?? '',
        ));
    }

    /**
     * AJAX handler for updating branding.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_update_branding() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_white_label_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-white-label-launcher')));
        }

        $institute_id = get_option('inr99_wl_institute_id', '');

        if (empty($institute_id)) {
            wp_send_json_error(array('message' => __('No institute registered.', 'inr99-white-label-launcher')));
        }

        // Validate and prepare data.
        $brand_color = isset($_POST['brand_color']) ? sanitize_hex_color($_POST['brand_color']) : '';
        $subdomain = isset($_POST['subdomain']) ? sanitize_text_field($_POST['subdomain']) : '';
        $logo_data = isset($_POST['logo_data']) ? $_POST['logo_data'] : '';

        $branding = array();

        if (!empty($brand_color)) {
            $branding['color'] = $brand_color;
        }

        if (!empty($subdomain)) {
            $branding['subdomain'] = $subdomain;
        }

        if (!empty($logo_data) && strpos($logo_data, 'data:image') === 0) {
            $branding['logo_base64'] = $logo_data;
        }

        if (empty($branding)) {
            wp_send_json_error(array('message' => __('No branding data provided.', 'inr99-white-label-launcher')));
        }

        // Update branding via API.
        $api_client = $this->get_api_client();
        $response = $api_client->update_branding($institute_id, $branding);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        wp_send_json_success(array(
            'message' => __('Branding updated successfully!', 'inr99-white-label-launcher'),
        ));
    }

    /**
     * AJAX handler for testing API connection.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_test_connection() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_white_label_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-white-label-launcher')));
        }

        // Check user capabilities.
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'inr99-white-label-launcher')));
        }

        $api_client = $this->get_api_client();
        $result = $api_client->test_connection();

        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Connection successful!', 'inr99-white-label-launcher')));
    }

    /**
     * AJAX handler for resetting registration.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_reset_registration() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_white_label_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-white-label-launcher')));
        }

        // Check user capabilities.
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', 'inr99-white-label-launcher')));
        }

        // Reset registration.
        $this->reset_registration();

        wp_send_json_success(array('message' => __('Registration reset successfully.', 'inr99-white-label-launcher')));
    }

    /**
     * Check if institute is registered and active.
     *
     * @return bool True if institute is registered and active.
     * @since 1.0.0
     */
    public function is_institute_active() {
        $status = get_option('inr99_wl_provisioning_status', '');
        return ($status === 'active');
    }

    /**
     * Get institute ID.
     *
     * @return string Institute ID or empty string.
     * @since 1.0.0
     */
    public function get_institute_id() {
        return get_option('inr99_wl_institute_id', '');
    }

    /**
     * Get dashboard URL.
     *
     * @return string Dashboard URL or empty string.
     * @since 1.0.0
     */
    public function get_dashboard_url() {
        return get_option('inr99_wl_dashboard_url', '');
    }

    /**
     * Get provisioning status.
     *
     * @return string Status string.
     * @since 1.0.0
     */
    public function get_provisioning_status() {
        return get_option('inr99_wl_provisioning_status', 'none');
    }

    /**
     * Reset all plugin options (for testing or re-registration).
     *
     * @return void
     * @since 1.0.0
     */
    public function reset_registration() {
        delete_option('inr99_wl_institute_id');
        delete_option('inr99_wl_provisioning_status');
        delete_option('inr99_wl_dashboard_url');
    }

    /**
     * Plugin activation handler.
     *
     * @return void
     * @since 1.0.0
     */
    public function activate() {
        // Set default options.
        if (!get_option('inr99_wl_api_endpoint')) {
            add_option('inr99_wl_api_endpoint', 'https://api.inr99.academy/v1');
        }

        if (!get_option('inr99_wl_provisioning_status')) {
            add_option('inr99_wl_provisioning_status', 'none');
        }
    }

    /**
     * Plugin deactivation handler.
     *
     * @return void
     * @since 1.0.0
     */
    public function deactivate() {
        // Cleanup if needed.
    }

    /**
     * Load plugin textdomain.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain() {
        load_plugin_textdomain('inr99-white-label-launcher', false, dirname(INR99_WHITE_LABEL_BASENAME) . '/languages');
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
            admin_url('admin.php?page=inr99-white-label-settings'),
            __('Settings', 'inr99-white-label-launcher')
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
        if ($file === INR99_WHITE_LABEL_BASENAME) {
            $links[] = sprintf(
                '<a href="%s" target="_blank">%s</a>',
                'https://docs.inr99.academy/white-label',
                __('Documentation', 'inr99-white-label-launcher')
            );

            $links[] = sprintf(
                '<a href="%s" target="_blank" style="color: #7c3aed; font-weight: 600;">%s</a>',
                'https://inr99.academy/pricing',
                __('Upgrade to Pro', 'inr99-white-label-launcher')
            );
        }

        return $links;
    }
}

// Initialize the plugin.
INR99_White_Label_Launcher::get_instance();
