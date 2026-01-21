<?php
/**
 * INR99 API Client
 * 
 * Handles all HTTP communication with the INR99 Academy backend.
 * Implements authentication, request signing, error handling, and caching.
 * 
 * @package INR99LMS
 * @subpackage Includes
 */

namespace INR99LMS\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_API_Client {
    
    /**
     * API base URL
     */
    const API_BASE = INR99_LMS_API_BASE_URL;
    
    /**
     * API version
     */
    const API_VERSION = 'v1';
    
    /**
     * Token manager instance
     * 
     * @var INR99_Token_Manager
     */
    private $token_manager;
    
    /**
     * Cache manager instance
     * 
     * @var INR99_Cache_Manager
     */
    private $cache_manager;
    
    /**
     * Request timeout in seconds
     */
    private $timeout = 30;
    
    /**
     * Maximum retry attempts
     */
    private $max_retries = 3;
    
    /**
     * Constructor
     * 
     * @param INR99_Token_Manager $token_manager
     */
    public function __construct(INR99_Token_Manager $token_manager) {
        $this->token_manager = $token_manager;
        $this->cache_manager = new INR99_Cache_Manager();
    }
    
    /**
     * Make authenticated GET request
     * 
     * @param string $endpoint API endpoint
     * @param array $params Query parameters
     * @param bool $use_cache Whether to use cache
     * @return array|WP_Error
     */
    public function get($endpoint, $params = [], $use_cache = true) {
        $cache_key = $this->generate_cache_key('get', $endpoint, $params);
        
        if ($use_cache) {
            $cached = $this->cache_manager->get($cache_key);
            if ($cached !== false) {
                return $cached;
            }
        }
        
        $response = $this->request('GET', $endpoint, ['query' => $params]);
        
        if (!is_wp_error($response) && $use_cache) {
            $ttl = $this->get_cache_ttl($endpoint);
            $this->cache_manager->set($cache_key, $response, $ttl);
        }
        
        return $response;
    }
    
    /**
     * Make authenticated POST request
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request body data
     * @return array|WP_Error
     */
    public function post($endpoint, $data = []) {
        return $this->request('POST', $endpoint, ['body' => $data]);
    }
    
    /**
     * Make authenticated PUT request
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request body data
     * @return array|WP_Error
     */
    public function put($endpoint, $data = []) {
        return $this->request('PUT', $endpoint, ['body' => $data]);
    }
    
    /**
     * Make authenticated DELETE request
     * 
     * @param string $endpoint API endpoint
     * @return array|WP_Error
     */
    public function delete($endpoint) {
        return $this->request('DELETE', $endpoint);
    }
    
    /**
     * Core request method with authentication and retry logic
     * 
     * @param string $method HTTP method
     * @param string $endpoint API endpoint
     * @param array $args Additional arguments
     * @return array|WP_Error
     */
    private function request($method, $endpoint, $args = []) {
        $url = $this->build_url($endpoint);
        
        $defaults = [
            'method' => $method,
            'timeout' => $this->timeout,
            'headers' => $this->get_headers(),
            'sslverify' => true,
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        $attempt = 0;
        $last_error = null;
        
        while ($attempt < $this->max_retries) {
            $attempt++;
            
            $response = wp_remote_request($url, $args);
            
            if (is_wp_error($response)) {
                $last_error = $response;
                $this->log_error('api_request_failed', [
                    'method' => $method,
                    'endpoint' => $endpoint,
                    'error' => $response->get_error_message(),
                    'attempt' => $attempt,
                ]);
                
                // Exponential backoff
                usleep(pow(2, $attempt) * 100000);
                continue;
            }
            
            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            // Handle rate limiting
            if ($status_code === 429) {
                $retry_after = wp_remote_retrieve_header($response, 'retry-after');
                $wait_time = $retry_after ? intval($retry_after) : 60;
                sleep($wait_time);
                continue;
            }
            
            // Handle authentication errors
            if ($status_code === 401) {
                // Try to refresh token
                if ($this->token_manager->refresh_access_token()) {
                    // Retry with new token
                    $args['headers'] = $this->get_headers();
                    continue;
                }
                return new WP_Error('auth_failed', __('Session expired. Please log in again.', 'inr99-lms'));
            }
            
            // Handle other errors
            if ($status_code >= 400) {
                $error_message = isset($data['message']) ? $data['message'] : __('API request failed', 'inr99-lms');
                $error = new WP_Error('api_error', $error_message, ['status' => $status_code]);
                $this->log_error('api_http_error', [
                    'method' => $method,
                    'endpoint' => $endpoint,
                    'status' => $status_code,
                    'response' => $data,
                ]);
                return $error;
            }
            
            return $data;
        }
        
        return $last_error ?: new WP_Error('max_retries', __('Maximum retry attempts exceeded', 'inr99-lms'));
    }
    
    /**
     * Build complete API URL
     * 
     * @param string $endpoint
     * @return string
     */
    private function build_url($endpoint) {
        $endpoint = ltrim($endpoint, '/');
        return self::API_BASE . '/' . self::API_VERSION . '/' . $endpoint;
    }
    
    /**
     * Get request headers with authentication
     * 
     * @return array
     */
    private function get_headers() {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'X-Client-Version' => INR99_LMS_VERSION,
            'X-WP-Site-ID' => get_option('inr99_lms_site_id', ''),
        ];
        
        // Add authorization header if token exists
        $access_token = $this->token_manager->get_access_token();
        if ($access_token) {
            $headers['Authorization'] = 'Bearer ' . $access_token;
        } else {
            // Use API key for site-level requests
            $api_key = get_option('inr99_lms_api_key', '');
            if ($api_key) {
                $headers['X-API-Key'] = $api_key;
            }
        }
        
        return apply_filters('inr99_lms_api_headers', $headers);
    }
    
    /**
     * Generate cache key for request
     * 
     * @param string $method
     * @param string $endpoint
     * @param array $params
     * @return string
     */
    private function generate_cache_key($method, $endpoint, $params = []) {
        $site_id = get_option('inr99_lms_site_id', 'default');
        $token = $this->token_manager->get_access_token() ?: 'no-token';
        $hash = md5($method . $endpoint . serialize($params) . $token);
        return 'inr99_' . $site_id . '_' . $hash;
    }
    
    /**
     * Get cache TTL based on endpoint
     * 
     * @param string $endpoint
     * @return int
     */
    private function get_cache_ttl($endpoint) {
        $ttl_map = [
            'courses' => 900,      // 15 minutes
            'plans' => 3600,       // 1 hour
            'live/schedule' => 300, // 5 minutes
            'dashboard' => 60,     // 1 minute (user-specific)
        ];
        
        foreach ($ttl_map as $pattern => $ttl) {
            if (strpos($endpoint, $pattern) !== false) {
                return $ttl;
            }
        }
        
        return get_option('inr99_lms_cache_ttl', 300);
    }
    
    /**
     * Log error for debugging
     * 
     * @param string $type
     * @param array $data
     */
    private function log_error($type, $data) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[INR99 LMS] ' . $type . ': ' . print_r($data, true));
        }
        
        do_action('inr99_lms_log_error', $type, $data);
    }
    
    /**
     * Check API health
     * 
     * @return bool
     */
    public function check_api_health() {
        $response = wp_remote_get(self::API_BASE . '/health', [
            'timeout' => 10,
            'sslverify' => false,
        ]);
        
        return !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200;
    }
    
    /**
     * Public: Get all courses
     * 
     * @param array $filters Optional filters
     * @return array
     */
    public function get_courses($filters = []) {
        $params = array_merge([
            'site_id' => get_option('inr99_lms_site_id', ''),
            'status' => 'published',
        ], $filters);
        
        return $this->get('public/courses', $params);
    }
    
    /**
     * Public: Get course details
     * 
     * @param int $course_id
     * @return array
     */
    public function get_course_detail($course_id) {
        return $this->get('public/course/' . absint($course_id), [], false);
    }
    
    /**
     * Authenticated: Get user dashboard
     * 
     * @param int $user_id WordPress user ID
     * @return array
     */
    public function get_dashboard($user_id = null) {
        $inr99_user_id = $this->token_manager->get_inr99_user_id($user_id);
        if (!$inr99_user_id) {
            return new WP_Error('not_authenticated', __('Please log in to view dashboard', 'inr99-lms'));
        }
        
        return $this->get('public/dashboard', ['user_id' => $inr99_user_id], false);
    }
    
    /**
     * Public: Get subscription plans
     * 
     * @return array
     */
    public function get_plans() {
        return $this->get('public/plans', ['site_id' => get_option('inr99_lms_site_id', '')]);
    }
    
    /**
     * Authenticated: Enroll in course
     * 
     * @param int $course_id
     * @param int $user_id WordPress user ID
     * @return array
     */
    public function enroll_course($course_id, $user_id = null) {
        $inr99_user_id = $this->token_manager->get_inr99_user_id($user_id);
        if (!$inr99_user_id) {
            return new WP_Error('not_authenticated', __('Please log in to enroll', 'inr99-lms'));
        }
        
        return $this->post('public/enroll', [
            'user_id' => $inr99_user_id,
            'course_id' => absint($course_id),
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
    }
    
    /**
     * Authenticated: Subscribe to plan
     * 
     * @param int $plan_id
     * @param string $payment_method
     * @param int $user_id
     * @return array
     */
    public function subscribe_plan($plan_id, $payment_method, $user_id = null) {
        $inr99_user_id = $this->token_manager->get_inr99_user_id($user_id);
        if (!$inr99_user_id) {
            return new WP_Error('not_authenticated', __('Please log in to subscribe', 'inr99-lms'));
        }
        
        return $this->post('public/subscribe', [
            'user_id' => $inr99_user_id,
            'plan_id' => absint($plan_id),
            'payment_method' => sanitize_text_field($payment_method),
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
    }
    
    /**
     * REST API callback: Get courses
     * 
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function rest_get_courses(WP_REST_Request $request) {
        $courses = $this->get_courses($request->get_params());
        return new WP_REST_Response($courses, 200);
    }
    
    /**
     * REST API callback: Get course detail
     * 
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function rest_get_course_detail(WP_REST_Request $request) {
        $course_id = $request->get_param('id');
        $course = $this->get_course_detail($course_id);
        
        if (is_wp_error($course)) {
            return new WP_REST_Response(['error' => $course->get_error_message()], 404);
        }
        
        return new WP_REST_Response($course, 200);
    }
    
    /**
     * REST API callback: Get user dashboard
     * 
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function rest_get_dashboard(WP_REST_Request $request) {
        $user_id = get_current_user_id();
        $dashboard = $this->get_dashboard($user_id);
        
        if (is_wp_error($dashboard)) {
            return new WP_REST_Response(['error' => $dashboard->get_error_message()], 401);
        }
        
        return new WP_REST_Response($dashboard, 200);
    }
    
    /**
     * REST API callback: Get plans
     * 
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function rest_get_plans(WP_REST_Request $request) {
        $plans = $this->get_plans();
        return new WP_REST_Response($plans, 200);
    }
    
    /**
     * AJAX handler for course enrollment
     */
    public function handle_ajax_enrollment() {
        check_ajax_referer('inr99_lms_frontend_nonce', 'nonce');
        
        $course_id = intval($_POST['course_id'] ?? 0);
        if (!$course_id) {
            wp_send_json_error(['message' => __('Invalid course ID', 'inr99-lms')]);
        }
        
        $result = $this->enroll_course($course_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }
        
        wp_send_json_success(['message' => __('Successfully enrolled', 'inr99-lms'), 'data' => $result]);
    }
}
