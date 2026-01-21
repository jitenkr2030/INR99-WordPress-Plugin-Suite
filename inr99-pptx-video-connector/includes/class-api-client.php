<?php
/**
 * INR99 PPTX Converter - API Client
 * 
 * Handles all API communication with INR99 conversion service
 */

namespace INR99\PPTX\Converter;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Api_Client
 * 
 * Manages API requests to INR99 conversion service
 */
class Api_Client {

    /**
     * API base URL
     */
    private $api_base_url;

    /**
     * API key
     */
    private $api_key;

    /**
     * API secret for signatures
     */
    private $api_secret;

    /**
     * Request timeout in seconds
     */
    private $timeout = 60;

    /**
     * Constructor
     */
    public function __construct() {
        $this->api_base_url = get_option('inr99_pptx_api_base_url', '');
        $this->api_key = get_option('inr99_pptx_api_key', '');
        $this->api_secret = get_option('inr99_pptx_api_secret', '');
    }

    /**
     * Configure API credentials
     *
     * @param string $base_url API base URL
     * @param string $key API key
     * @param string $secret API secret
     */
    public function configure($base_url, $key, $secret = '') {
        $this->api_base_url = trailingslashit($base_url);
        $this->api_key = $key;
        $this->api_secret = $secret;
    }

    /**
     * Make API request
     *
     * @param string $endpoint API endpoint
     * @param string $method HTTP method
     * @param array $args Additional arguments
     * @param array $files Files to upload
     * @return array|\WP_Error
     */
    public function request($endpoint, $method = 'GET', $args = [], $files = []) {
        if (empty($this->api_base_url) || empty($this->api_key)) {
            return new \WP_Error(
                'api_not_configured',
                __('API credentials not configured', 'inr99-pptx-connector')
            );
        }

        $url = $this->api_base_url . ltrim($endpoint, '/');
        
        $headers = [
            'Authorization' => 'Bearer ' . $this->api_key,
            'Accept' => 'application/json',
            'User-Agent' => 'INR99-PPTX-Connector/' . INR99_PPTX_VERSION,
        ];

        $request_args = [
            'method' => $method,
            'headers' => $headers,
            'timeout' => $this->timeout,
            'sslverify' => true,
        ];

        if (!empty($files)) {
            return $this->multipart_request($url, $headers, $args, $files);
        }

        if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $request_args['body'] = $args;
        } else {
            $url = add_query_arg($args, $url);
        }

        $response = wp_remote_request($url, $request_args);

        if (is_wp_error($response)) {
            return new \WP_Error(
                'api_request_failed',
                $response->get_error_message()
            );
        }

        return $this->parse_response($response);
    }

    /**
     * Make multipart request for file uploads
     *
     * @param string $url Full URL
     * @param array $headers Headers
     * @param array $fields Form fields
     * @param array $files Files to upload
     * @return array|\WP_Error
     */
    private function multipart_request($url, $headers, $fields, $files) {
        $boundary = wp_generate_password(24, false);
        $headers['Content-Type'] = 'multipart/form-data; boundary=' . $boundary;
        
        $body = '';
        
        // Add regular fields
        foreach ($fields as $name => $value) {
            $body .= '--' . $boundary . "\r\n";
            $body .= 'Content-Disposition: form-data; name="' . $name . '"' . "\r\n\r\n";
            $body .= $value . "\r\n";
        }
        
        // Add files
        foreach ($files as $name => $file) {
            if (!file_exists($file['path'])) {
                continue;
            }
            
            $body .= '--' . $boundary . "\r\n";
            $body .= 'Content-Disposition: form-data; name="' . $name . '"; filename="' . $file['name'] . '"' . "\r\n";
            $body .= 'Content-Type: ' . $file['type'] . "\r\n\r\n";
            $body .= file_get_contents($file['path']) . "\r\n";
        }
        
        $body .= '--' . $boundary . '--';
        
        $request_args = [
            'method' => 'POST',
            'headers' => $headers,
            'body' => $body,
            'timeout' => $this->timeout,
            'sslverify' => true,
        ];
        
        $response = wp_remote_post($url, $request_args);
        
        if (is_wp_error($response)) {
            return new \WP_Error(
                'upload_failed',
                $response->get_error_message()
            );
        }
        
        return $this->parse_response($response);
    }

    /**
     * Parse API response
     *
     * @param array $response WordPress HTTP response
     * @return array|\WP_Error
     */
    private function parse_response($response) {
        $body = wp_remote_retrieve_body($response);
        $status_code = wp_remote_retrieve_response_code($response);
        
        $data = json_decode($body, true);
        
        if ($status_code >= 200 && $status_code < 300) {
            return [
                'success' => true,
                'status_code' => $status_code,
                'data' => $data,
            ];
        }
        
        $error_message = __('API request failed', 'inr99-pptx-connector');
        
        if (is_array($data) && isset($data['message'])) {
            $error_message = $data['message'];
        } elseif (is_array($data) && isset($data['error'])) {
            $error_message = $data['error'];
        }
        
        return new \WP_Error(
            'api_error_' . $status_code,
            $error_message,
            [
                'status_code' => $status_code,
                'response' => $data,
            ]
        );
    }

    /**
     * Start conversion job
     *
     * @param string $file_path Path to PPTX file
     * @param array $options Conversion options
     * @return array|\WP_Error
     */
    public function start_conversion($file_path, $options = []) {
        $defaults = [
            'format' => 'mp4',
            'quality' => 'high',
            'fps' => 30,
            'slide_duration' => 5,
            'voiceover' => false,
            'voice' => 'en-US',
            'background_music' => false,
        ];
        
        $options = wp_parse_args($options, $defaults);
        
        $files = [
            'file' => [
                'path' => $file_path,
                'name' => basename($file_path),
                'type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            ],
        ];
        
        $fields = [
            'format' => $options['format'],
            'quality' => $options['quality'],
            'fps' => $options['fps'],
            'slide_duration' => $options['slide_duration'],
            'voiceover' => $options['voiceover'] ? 'true' : 'false',
            'voice' => $options['voice'],
            'background_music' => $options['background_music'] ? 'true' : 'false',
            'callback_url' => rest_url('inr99-pptx/v1/webhook'),
        ];
        
        return $this->request('/api/v1/convert', 'POST', $fields, $files);
    }

    /**
     * Get conversion job status
     *
     * @param string $job_id Job ID from API
     * @return array|\WP_Error
     */
    public function get_job_status($job_id) {
        return $this->request("/api/v1/convert/status/{$job_id}", 'GET');
    }

    /**
     * Get conversion result/download URL
     *
     * @param string $job_id Job ID from API
     * @return array|\WP_Error
     */
    public function get_job_result($job_id) {
        return $this->request("/api/v1/convert/result/{$job_id}", 'GET');
    }

    /**
     * Cancel conversion job
     *
     * @param string $job_id Job ID from API
     * @return array|\WP_Error
     */
    public function cancel_job($job_id) {
        return $this->request("/api/v1/convert/{$job_id}", 'DELETE');
    }

    /**
     * Get conversion credits/usage
     *
     * @return array|\WP_Error
     */
    public function get_usage() {
        return $this->request('/api/v1/user/usage', 'GET');
    }

    /**
     * Health check
     *
     * @return array|\WP_Error
     */
    public function health_check() {
        return $this->request('/api/v1/health', 'GET');
    }

    /**
     * Verify API credentials
     *
     * @return bool
     */
    public function verify_credentials() {
        $response = $this->health_check();
        return !is_wp_error($response);
    }

    /**
     * Get supported formats
     *
     * @return array|\WP_Error
     */
    public function get_supported_formats() {
        return $this->request('/api/v1/convert/formats', 'GET');
    }

    /**
     * Get available voices for voiceover
     *
     * @return array|\WP_Error
     */
    public function get_available_voices() {
        return $this->request('/api/v1/convert/voices', 'GET');
    }

    /**
     * Set request timeout
     *
     * @param int $seconds Timeout in seconds
     */
    public function set_timeout($seconds) {
        $this->timeout = max(30, intval($seconds));
    }
}
