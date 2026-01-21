<?php
/**
 * INR99 Licensing Manager
 *
 * API Client for communicating with INR99 licensing server
 *
 * @package INR99\LicensingManager
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Licensing API Client
 *
 * Handles all HTTP communication with the INR99 licensing server
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_LM_API_Client {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_LM_API_Client|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * API Endpoint.
     *
     * @var string
     * @since 1.0.0
     */
    private $api_endpoint = '';

    /**
     * Request timeout in seconds.
     *
     * @var int
     * @since 1.0.0
     */
    private $timeout = 30;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_LM_API_Client The singleton instance.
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
     * Initializes the API client with stored credentials.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->api_endpoint = get_option('inr99_api_endpoint', 'https://api.inr99.academy/v1');
    }

    /**
     * Set API endpoint.
     *
     * @param string $endpoint API endpoint URL.
     * @return void
     * @since 1.0.0
     */
    public function set_api_endpoint($endpoint) {
        $this->api_endpoint = trailingslashit($endpoint);
    }

    /**
     * Get API endpoint.
     *
     * @return string API endpoint URL.
     * @since 1.0.0
     */
    public function get_api_endpoint() {
        return $this->api_endpoint;
    }

    /**
     * Activate a license key.
     *
     * @param string $license_key License key to activate.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function activate_license($license_key) {
        $endpoint = $this->api_endpoint . 'api/licensing/activate';

        $body = array(
            'license_key' => $license_key,
            'site_url' => get_site_url(),
            'instance_id' => $this->get_instance_id(),
            'wp_version' => get_bloginfo('version'),
            'php_version' => PHP_VERSION,
        );

        return $this->post($endpoint, $body);
    }

    /**
     * Deactivate a license key.
     *
     * @param string $license_key License key to deactivate.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function deactivate_license($license_key) {
        $endpoint = $this->api_endpoint . 'api/licensing/deactivate';

        $body = array(
            'license_key' => $license_key,
            'site_url' => get_site_url(),
            'instance_id' => $this->get_instance_id(),
        );

        return $this->post($endpoint, $body);
    }

    /**
     * Check license status.
     *
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function check_status() {
        $license_key = get_option('inr99_master_license', '');

        if (empty($license_key)) {
            return new WP_Error('no_license', __('No license key configured.', 'inr99-licensing-manager'));
        }

        $endpoint = $this->api_endpoint . 'api/licensing/status';
        $endpoint = add_query_arg(array(
            'license_key' => $license_key,
            'site_url' => get_site_url(),
            'instance_id' => $this->get_instance_id(),
        ), $endpoint);

        return $this->get($endpoint);
    }

    /**
     * Send usage telemetry.
     *
     * @param array $data Usage data to send.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function send_usage($data = array()) {
        $endpoint = $this->api_endpoint . 'api/licensing/usage';

        $default_data = array(
            'instance_id' => $this->get_instance_id(),
            'site_url' => get_site_url(),
            'license_key' => get_option('inr99_master_license', ''),
        );

        $body = array_merge($default_data, $data);

        return $this->post($endpoint, $body);
    }

    /**
     * Check for plugin updates.
     *
     * @param string $plugin_slug Plugin slug.
     * @param string $current_version Current version.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function check_update($plugin_slug, $current_version) {
        $license_key = get_option('inr99_master_license', '');

        $endpoint = $this->api_endpoint . 'api/licensing/update';
        $endpoint = add_query_arg(array(
            'slug' => $plugin_slug,
            'version' => $current_version,
            'license_key' => $license_key,
            'site_url' => get_site_url(),
        ), $endpoint);

        return $this->get($endpoint);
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
     * Perform GET request.
     *
     * @param string $url Request URL.
     * @param array $args Additional arguments.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function get($url, $args = array()) {
        $defaults = array(
            'timeout' => $this->timeout,
            'headers' => $this->get_headers(),
        );

        $args = wp_parse_args($args, $defaults);

        $response = wp_remote_get($url, $args);

        return $this->handle_response($response);
    }

    /**
     * Perform POST request.
     *
     * @param string $url Request URL.
     * @param array $body Request body.
     * @param array $args Additional arguments.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function post($url, $body = array(), $args = array()) {
        $defaults = array(
            'timeout' => $this->timeout,
            'headers' => $this->get_headers(),
            'body' => json_encode($body),
        );

        $args = wp_parse_args($args, $defaults);

        $response = wp_remote_post($url, $args);

        return $this->handle_response($response);
    }

    /**
     * Get request headers.
     *
     * @return array Request headers.
     * @since 1.0.0
     */
    private function get_headers() {
        return array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'INR99-Licensing-Manager/' . INR99_LICENSE_MANAGER_VERSION,
        );
    }

    /**
     * Handle API response.
     *
     * @param array|WP_Error $response Response from wp_remote_* functions.
     * @return array|WP_Error Parsed response or error.
     * @since 1.0.0
     */
    private function handle_response($response) {
        if (is_wp_error($response)) {
            return new WP_Error(
                'api_error',
                $response->get_error_message()
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        // Try to parse JSON response.
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $data = array();
        }

        // Check for error status codes.
        if ($status_code >= 400) {
            $error_message = isset($data['message']) ? $data['message'] : __('An API error occurred.', 'inr99-licensing-manager');

            if (isset($data['errors']) && is_array($data['errors'])) {
                $error_message = implode('; ', array_map('implode', $data['errors']));
            }

            return new WP_Error(
                'api_error_' . $status_code,
                $error_message
            );
        }

        // Handle API-level errors in success response.
        if (isset($data['success']) && $data['success'] === false) {
            $error_message = isset($data['message']) ? $data['message'] : __('An API error occurred.', 'inr99-licensing-manager');
            return new WP_Error('api_error', $error_message);
        }

        return $data;
    }

    /**
     * Test API connection.
     *
     * @return bool|WP_Error True if connection successful, error otherwise.
     * @since 1.0.0
     */
    public function test_connection() {
        $endpoint = $this->api_endpoint . 'api/licensing/status';
        $endpoint = add_query_arg(array('test' => '1'), $endpoint);

        $response = $this->get($endpoint);

        if (is_wp_error($response)) {
            return $response;
        }

        return true;
    }
}
