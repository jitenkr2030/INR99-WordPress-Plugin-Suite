<?php
/**
 * INR99 Token Manager
 * 
 * Manages JWT token storage, retrieval, and refresh operations.
 * Implements secure token encryption and automatic refresh logic.
 * 
 * @package INR99LMS
 * @subpackage Includes
 */

namespace INR99LMS\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Token_Manager {
    
    /**
     * Token option name prefix
     */
    const TOKEN_OPTION_PREFIX = 'inr99_lms_token_';
    
    /**
     * Refresh token option name
     */
    const REFRESH_TOKEN_OPTION = 'inr99_lms_refresh_token';
    
    /**
     * Token expiration threshold in seconds (5 minutes)
     */
    const REFRESH_THRESHOLD = 300;
    
    /**
     * Encryption key for token storage
     * 
     * @var string
     */
    private $encryption_key;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->encryption_key = $this->get_encryption_key();
    }
    
    /**
     * Get or generate encryption key for token storage
     * 
     * @return string
     */
    private function get_encryption_key() {
        $key = get_option('inr99_lms_token_encryption_key', '');
        
        if (empty($key)) {
            // Generate a random key if none exists
            $key = wp_generate_password(64, true, true);
            add_option('inr99_lms_token_encryption_key', $key);
        }
        
        return $key;
    }
    
    /**
     * Store tokens for a user
     * 
     * @param int $user_id WordPress user ID
     * @param array $tokens Token data (access_token, refresh_token, expires_in)
     */
    public function store_tokens_for_user($user_id, $tokens) {
        if (!isset($tokens['access_token']) || !isset($tokens['refresh_token'])) {
            return;
        }
        
        // Calculate actual expiration time
        $expires_at = time() + intval($tokens['expires_in'] ?? 3600);
        
        // Store encrypted tokens
        $encrypted_access = $this->encrypt($tokens['access_token']);
        $encrypted_refresh = $this->encrypt($tokens['refresh_token']);
        
        update_user_meta($user_id, 'inr99_access_token', $encrypted_access);
        update_user_meta($user_id, 'inr99_refresh_token', $encrypted_refresh);
        update_user_meta($user_id, 'inr99_token_expires', $expires_at);
    }
    
    /**
     * Get access token for a user
     * 
     * @param int|null $user_id WordPress user ID (null for current user)
     * @return string|null
     */
    public function get_access_token($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return null;
        }
        
        $encrypted = get_user_meta($user_id, 'inr99_access_token', true);
        
        if (empty($encrypted)) {
            return null;
        }
        
        $token = $this->decrypt($encrypted);
        
        if (empty($token)) {
            return null;
        }
        
        // Check if token needs refresh
        $expires_at = get_user_meta($user_id, 'inr99_token_expires', true);
        if ($expires_at && time() > ($expires_at - self::REFRESH_THRESHOLD)) {
            $this->refresh_access_token($user_id);
            $token = $this->get_access_token($user_id);
        }
        
        return $token;
    }
    
    /**
     * Get INR99 user ID for WordPress user
     * 
     * @param int|null $user_id WordPress user ID
     * @return string|false
     */
    public function get_inr99_user_id($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        return get_user_meta($user_id, 'inr99_user_id', true);
    }
    
    /**
     * Refresh access token using refresh token
     * 
     * @param int|null $user_id WordPress user ID
     * @return bool
     */
    public function refresh_access_token($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        $encrypted_refresh = get_user_meta($user_id, 'inr99_refresh_token', true);
        
        if (empty($encrypted_refresh)) {
            return false;
        }
        
        $refresh_token = $this->decrypt($encrypted_refresh);
        
        if (empty($refresh_token)) {
            return false;
        }
        
        // Make refresh request to INR99
        $api_client = new INR99_API_Client($this);
        $response = $api_client->post('public/refresh', [
            'refresh_token' => $refresh_token,
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
        
        if (is_wp_error($response) || !isset($response['access_token'])) {
            // Refresh failed, clear tokens
            $this->clear_tokens_for_user($user_id);
            return false;
        }
        
        // Store new tokens
        $this->store_tokens_for_user($user_id, $response);
        
        return true;
    }
    
    /**
     * Clear tokens for a user (logout)
     * 
     * @param int $user_id WordPress user ID
     */
    public function clear_tokens_for_user($user_id) {
        delete_user_meta($user_id, 'inr99_access_token');
        delete_user_meta($user_id, 'inr99_refresh_token');
        delete_user_meta($user_id, 'inr99_token_expires');
    }
    
    /**
     * Check if user has valid tokens
     * 
     * @param int|null $user_id WordPress user ID
     * @return bool
     */
    public function has_valid_tokens($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        $encrypted = get_user_meta($user_id, 'inr99_access_token', true);
        return !empty($encrypted);
    }
    
    /**
     * Encrypt a string using AES-256-CBC
     * 
     * @param string $data Data to encrypt
     * @return string Base64 encoded encrypted data
     */
    private function encrypt($data) {
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $this->encryption_key, 0, $iv);
        
        if ($encrypted === false) {
            return '';
        }
        
        // Combine IV and encrypted data
        $combined = $iv . $encrypted;
        return base64_encode($combined);
    }
    
    /**
     * Decrypt a string
     * 
     * @param string $data Base64 encoded encrypted data
     * @return string Decrypted data
     */
    private function decrypt($data) {
        $combined = base64_decode($data);
        
        if ($combined === false) {
            return '';
        }
        
        // Extract IV and encrypted data
        $iv = substr($combined, 0, 16);
        $encrypted = substr($combined, 16);
        
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $this->encryption_key, 0, $iv);
        
        return $decrypted ?: '';
    }
    
    /**
     * Validate token format
     * 
     * @param string $token JWT token
     * @return bool
     */
    public function validate_token_format($token) {
        $parts = explode('.', $token);
        return count($parts) === 3;
    }
    
    /**
     * Get token expiration time from JWT (without verification)
     * 
     * @param string $token JWT token
     * @return int|null Expiration timestamp or null
     */
    public function get_token_expiration($token) {
        if (!$this->validate_token_format($token)) {
            return null;
        }
        
        $payload = json_decode(base64_decode(strtr($token[1], '-_', '+/')), true);
        
        if (!$payload || !isset($payload['exp'])) {
            return null;
        }
        
        return $payload['exp'];
    }
}
