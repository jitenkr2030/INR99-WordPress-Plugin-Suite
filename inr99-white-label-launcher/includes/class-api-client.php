<?php
/**
 * INR99 White-Label Launcher
 *
 * API Client for communicating with INR99 backend
 *
 * @package INR99\WhiteLabelLauncher
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 White-Label API Client
 *
 * Handles all HTTP communication with the INR99 backend API
 *
 * @package INR99\WhiteLabelLauncher
 * @since 1.0.0
 */
class INR99_WL_API_Client {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_WL_API_Client|null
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
     * API Key.
     *
     * @var string
     * @since 1.0.0
     */
    private $api_key = '';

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
     * @return INR99_WL_API_Client The singleton instance.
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
        $this->api_endpoint = get_option('inr99_wl_api_endpoint', 'https://api.inr99.academy/v1');
        $this->api_key = get_option('inr99_wl_api_key', '');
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
     * Set API key.
     *
     * @param string $key API authentication key.
     * @return void
     * @since 1.0.0
     */
    public function set_api_key($key) {
        $this->api_key = $key;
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
     * Check if API credentials are configured.
     *
     * @return bool True if API key is set.
     * @since 1.0.0
     */
    public function is_configured() {
        return !empty($this->api_key) && !empty($this->api_endpoint);
    }

    /**
     * Register a new institute.
     *
     * @param array $data Institute registration data.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function register_institute($data) {
        $endpoint = $this->api_endpoint . 'api/public/white-label/register';

        $body = array(
            'institute_name' => $data['institute_name'],
            'admin_name' => $data['admin_name'],
            'admin_email' => $data['admin_email'],
            'phone' => $data['phone'],
            'branding' => $data['branding'],
        );

        return $this->post($endpoint, $body);
    }

    /**
     * Check provisioning status.
     *
     * @param string $institute_id Institute ID.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function check_status($institute_id) {
        $endpoint = $this->api_endpoint . 'api/public/white-label/status';
        $endpoint = add_query_arg(array('id' => $institute_id), $endpoint);

        return $this->get($endpoint);
    }

    /**
     * Update institute branding.
     *
     * @param string $institute_id Institute ID.
     * @param array $branding Branding data.
     * @return array|WP_Error Response data or error.
     * @since 1.0.0
     */
    public function update_branding($institute_id, $branding) {
        $endpoint = $this->api_endpoint . 'api/public/white-label/branding';

        $body = array(
            'institute_id' => $institute_id,
            'branding' => $branding,
        );

        return $this->post($endpoint, $body);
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
            'body' => $body,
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
        $headers = array(
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        );

        if (!empty($this->api_key)) {
            $headers['Authorization'] = 'Bearer ' . $this->api_key;
        }

        return $headers;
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
            $error_message = isset($data['message']) ? $data['message'] : __('An API error occurred.', 'inr99-white-label-launcher');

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
            $error_message = isset($data['message']) ? $data['message'] : __('An API error occurred.', 'inr99-white-label-launcher');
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
        if (!$this->is_configured()) {
            return new WP_Error('not_configured', __('API credentials not configured.', 'inr99-white-label-launcher'));
        }

        $endpoint = $this->api_endpoint . 'api/public/health';
        $response = $this->get($endpoint);

        if (is_wp_error($response)) {
            return $response;
        }

        return true;
    }
}
