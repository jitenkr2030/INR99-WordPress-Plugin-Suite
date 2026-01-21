<?php
/**
 * INR99 Authentication Bridge
 * 
 * Manages authentication flow between WordPress and INR99 Academy.
 * Handles user registration, login, session management, and token synchronization.
 * 
 * @package INR99LMS
 * @subpackage Includes
 */

namespace INR99LMS\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Auth_Bridge {
    
    /**
     * API Client instance
     * 
     * @var INR99_API_Client
     */
    private $api_client;
    
    /**
     * Token Manager instance
     * 
     * @var INR99_Token_Manager
     */
    private $token_manager;
    
    /**
     * Constructor
     * 
     * @param INR99_API_Client $api_client
     * @param INR99_Token_Manager $token_manager
     */
    public function __construct(INR99_API_Client $api_client, INR99_Token_Manager $token_manager) {
        $this->api_client = $api_client;
        $this->token_manager = $token_manager;
    }
    
    /**
     * Authenticate WordPress user with INR99 credentials
     * 
     * @param WP_User|WP_Error|null $user Current user or error
     * @param string $username Username or email
     * @param string $password User password
     * @return WP_User|WP_Error
     */
    public function authenticate_user($user, $username, $password) {
        // Return if already authenticated or error exists
        if ($user instanceof WP_User || $user instanceof WP_Error) {
            return $user;
        }
        
        // Check if this is an INR99 user
        if (empty($username) || empty($password)) {
            return $user;
        }
        
        // Attempt INR99 authentication
        $auth_result = $this->login($username, $password);
        
        if (is_wp_error($auth_result)) {
            return $auth_result;
        }
        
        // Check if user exists in WordPress
        $wp_user = get_user_by('email', $username);
        
        if (!$wp_user) {
            // Auto-create WordPress user if INR99 login successful
            $wp_user = $this->create_wordpress_user($auth_result['user'], $password);
            
            if (is_wp_error($wp_user)) {
                return $wp_user;
            }
        }
        
        // Store INR99 tokens
        $this->token_manager->store_tokens_for_user($wp_user->ID, $auth_result);
        
        return $wp_user;
    }
    
    /**
     * Login to INR99 and get tokens
     * 
     * @param string $email User email
     * @param string $password User password
     * @return array|WP_Error
     */
    public function login($email, $password) {
        $response = $this->api_client->post('public/login', [
            'email' => sanitize_email($email),
            'password' => $password,
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (!isset($response['access_token']) || !isset($response['user'])) {
            return new WP_Error('invalid_response', __('Invalid login response', 'inr99-lms'));
        }
        
        return $response;
    }
    
    /**
     * Register new user with INR99
     * 
     * @param array $user_data User registration data
     * @return array|WP_Error
     */
    public function register($user_data) {
        $required_fields = ['email', 'password', 'name'];
        
        foreach ($required_fields as $field) {
            if (empty($user_data[$field])) {
                return new WP_Error('missing_field', sprintf(__('Missing required field: %s', 'inr99-lms'), $field));
            }
        }
        
        $payload = [
            'email' => sanitize_email($user_data['email']),
            'password' => $user_data['password'],
            'name' => sanitize_text_field($user_data['name']),
            'phone' => sanitize_text_field($user_data['phone'] ?? ''),
            'site_id' => get_option('inr99_lms_site_id', ''),
        ];
        
        $response = $this->api_client->post('public/register', $payload);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        if (!isset($response['access_token']) || !isset($response['user'])) {
            return new WP_Error('invalid_response', __('Invalid registration response', 'inr99-lms'));
        }
        
        return $response;
    }
    
    /**
     * Create WordPress user from INR99 user data
     * 
     * @param array $inr99_user INR99 user data
     * @param string $password User password for WordPress account
     * @return WP_User|WP_Error
     */
    private function create_wordpress_user($inr99_user, $password) {
        $email = sanitize_email($inr99_user['email']);
        $name = sanitize_text_field($inr99_user['name']);
        
        // Generate username from email or name
        $username = sanitize_user(current(explode('@', $email)));
        
        // Ensure unique username
        $base_username = $username;
        $counter = 1;
        while (username_exists($username)) {
            $username = $base_username . $counter;
            $counter++;
        }
        
        $user_data = [
            'user_login' => $username,
            'user_email' => $email,
            'user_pass' => $password,
            'display_name' => $name,
            'first_name' => sanitize_text_field($inr99_user['first_name'] ?? ''),
            'last_name' => sanitize_text_field($inr99_user['last_name'] ?? ''),
        ];
        
        $user_id = wp_insert_user($user_data);
        
        if (is_wp_error($user_id)) {
            return $user_id;
        }
        
        // Store INR99 user ID
        update_user_meta($user_id, 'inr99_user_id', $inr99_user['id']);
        
        // Add default role
        $user = new WP_User($user_id);
        $user->set_role(get_option('default_role', 'subscriber'));
        
        return $user;
    }
    
    /**
     * Handle WordPress logout
     * Clear INR99 tokens and redirect
     */
    public function handle_logout() {
        $user_id = get_current_user_id();
        $this->token_manager->clear_tokens_for_user($user_id);
        
        // Optionally notify INR99 about logout
        $this->api_client->post('public/logout', [
            'user_id' => $this->token_manager->get_inr99_user_id($user_id),
        ]);
    }
    
    /**
     * Check if user is authenticated for REST API
     * 
     * @return bool
     */
    public function check_rest_authentication() {
        return is_user_logged_in();
    }
    
    /**
     * Get INR99 user ID for WordPress user
     * 
     * @param int|null $user_id WordPress user ID (null for current user)
     * @return string|false
     */
    public function get_inr99_user_id($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        $inr99_user_id = get_user_meta($user_id, 'inr99_user_id', true);
        
        if (!$inr99_user_id) {
            // Sync with INR99 to get user ID
            $inr99_user_id = $this->sync_user_data($user_id);
        }
        
        return $inr99_user_id;
    }
    
    /**
     * Sync user data from INR99
     * 
     * @param int $user_id WordPress user ID
     * @return string|false
     */
    private function sync_user_data($user_id) {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }
        
        $response = $this->api_client->get('public/user/by-email', [
            'email' => $user->user_email,
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
        
        if (!is_wp_error($response) && isset($response['id'])) {
            update_user_meta($user_id, 'inr99_user_id', $response['id']);
            return $response['id'];
        }
        
        return false;
    }
    
    /**
     * Check if current user has active subscription
     * 
     * @param int|null $user_id WordPress user ID
     * @return bool
     */
    public function has_active_subscription($user_id = null) {
        $inr99_user_id = $this->get_inr99_user_id($user_id);
        if (!$inr99_user_id) {
            return false;
        }
        
        $response = $this->api_client->get('public/subscription/status', [
            'user_id' => $inr99_user_id,
        ]);
        
        return !is_wp_error($response) && $response['active'] ?? false;
    }
    
    /**
     * Get user subscription details
     * 
     * @param int|null $user_id WordPress user ID
     * @return array|false
     */
    public function get_subscription_details($user_id = null) {
        $inr99_user_id = $this->get_inr99_user_id($user_id);
        if (!$inr99_user_id) {
            return false;
        }
        
        return $this->api_client->get('public/subscription/details', [
            'user_id' => $inr99_user_id,
        ]);
    }
    
    /**
     * Request password reset from INR99
     * 
     * @param string $email User email
     * @return array|WP_Error
     */
    public function request_password_reset($email) {
        return $this->api_client->post('public/password/reset', [
            'email' => sanitize_email($email),
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
    }
    
    /**
     * Reset password with token
     * 
     * @param string $token Reset token
     * @param string $new_password New password
     * @return array|WP_Error
     */
    public function reset_password($token, $new_password) {
        return $this->api_client->post('public/password/reset/confirm', [
            'token' => sanitize_text_field($token),
            'password' => $new_password,
        ]);
    }
}
