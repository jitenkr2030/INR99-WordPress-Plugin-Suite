<?php
/**
 * INR99 Webhook Handler
 * 
 * Processes incoming webhooks from INR99 Academy backend.
 * Handles subscription updates, course completions, and other events.
 * 
 * @package INR99LMS
 * @subpackage Includes
 */

namespace INR99LMS\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Webhook_Handler {
    
    /**
     * API Client instance
     * 
     * @var INR99_API_Client
     */
    private $api_client;
    
    /**
     * Webhook secret from settings
     */
    private $webhook_secret;
    
    /**
     * Constructor
     * 
     * @param INR99_API_Client $api_client
     */
    public function __construct(INR99_API_Client $api_client) {
        $this->api_client = $api_client;
        $this->webhook_secret = get_option('inr99_lms_webhook_secret', '');
    }
    
    /**
     * Process incoming webhook
     */
    public function process_webhook() {
        // Verify request method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            wp_send_json_error(['message' => 'Method not allowed'], 405);
        }
        
        // Get raw input
        $raw_input = file_get_contents('php://input');
        $signature = $_SERVER['HTTP_X_INR99_SIGNATURE'] ?? '';
        
        // Validate signature
        if (!$this->validate_signature($raw_input, $signature)) {
            wp_send_json_error(['message' => 'Invalid signature'], 401);
        }
        
        // Parse webhook payload
        $payload = json_decode($raw_input, true);
        
        if (!$payload || !isset($payload['event'])) {
            wp_send_json_error(['message' => 'Invalid payload'], 400);
        }
        
        // Process event
        $result = $this->handle_event($payload);
        
        if ($result) {
            wp_send_json_success(['message' => 'Webhook processed']);
        } else {
            wp_send_json_error(['message' => 'Webhook processing failed'], 500);
        }
    }
    
    /**
     * Validate webhook signature
     * 
     * @param string $payload Raw payload
     * @param string $signature Provided signature
     * @return bool
     */
    private function validate_signature($payload, $signature) {
        if (empty($this->webhook_secret)) {
            // Log warning if no secret configured
            error_log('[INR99 LMS] Webhook secret not configured');
            return false;
        }
        
        // Compute expected signature
        $expected = hash_hmac('sha256', $payload, $this->webhook_secret);
        
        // Use timing-safe comparison
        return hash_equals($expected, $signature);
    }
    
    /**
     * Handle webhook event
     * 
     * @param array $payload Webhook payload
     * @return bool
     */
    private function handle_event($payload) {
        $event_type = $payload['event'];
        $event_data = $payload['data'] ?? [];
        
        // Log event for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[INR99 LMS Webhook] Event: ' . $event_type . ' - ' . print_r($event_data, true));
        }
        
        // Process based on event type
        switch ($event_type) {
            case 'subscription.activated':
                return $this->handle_subscription_activated($event_data);
                
            case 'subscription.expired':
                return $this->handle_subscription_expired($event_data);
                
            case 'subscription.cancelled':
                return $this->handle_subscription_cancelled($event_data);
                
            case 'course.completed':
                return $this->handle_course_completed($event_data);
                
            case 'lesson.completed':
                return $this->handle_lesson_completed($event_data);
                
            case 'live.session.started':
                return $this->handle_live_session_started($event_data);
                
            case 'live.session.ended':
                return $this->handle_live_session_ended($event_data);
                
            case 'pptx.conversion.completed':
                return $this->handle_pptx_completed($event_data);
                
            case 'user.updated':
                return $this->handle_user_updated($event_data);
                
            case 'license.activated':
                return $this->handle_license_activated($event_data);
                
            case 'license.expired':
                return $this->handle_license_expired($event_data);
                
            default:
                // Log unknown event type
                error_log('[INR99 LMS] Unknown webhook event: ' . $event_type);
                return true; // Return true to acknowledge receipt
        }
    }
    
    /**
     * Handle subscription activated event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_subscription_activated($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        update_user_meta($user_id, 'inr99_subscription_status', 'active');
        update_user_meta($user_id, 'inr99_subscription_plan', $data['plan_id'] ?? '');
        update_user_meta($user_id, 'inr99_subscription_expires', $data['expires_at'] ?? '');
        
        // Trigger action for other plugins
        do_action('inr99_lms_subscription_activated', $user_id, $data);
        
        return true;
    }
    
    /**
     * Handle subscription expired event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_subscription_expired($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        update_user_meta($user_id, 'inr99_subscription_status', 'expired');
        update_user_meta($user_id, 'inr99_subscription_plan', '');
        
        // Clear cache
        $cache_manager = new INR99_Cache_Manager();
        $cache_manager->invalidate_user_cache($user_id);
        
        // Trigger action for other plugins
        do_action('inr99_lms_subscription_expired', $user_id, $data);
        
        return true;
    }
    
    /**
     * Handle subscription cancelled event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_subscription_cancelled($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        update_user_meta($user_id, 'inr99_subscription_status', 'cancelled');
        
        // Trigger action for other plugins
        do_action('inr99_lms_subscription_cancelled', $user_id, $data);
        
        return true;
    }
    
    /**
     * Handle course completed event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_course_completed($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        // Store completion data
        $completed_courses = get_user_meta($user_id, 'inr99_completed_courses', true);
        $completed_courses = $completed_courses ?: [];
        
        $completed_courses[$data['course_id']] = [
            'completed_at' => $data['completed_at'] ?? current_time('mysql'),
            'score' => $data['score'] ?? null,
            'certificate_id' => $data['certificate_id'] ?? null,
        ];
        
        update_user_meta($user_id, 'inr99_completed_courses', $completed_courses);
        
        // Clear cache
        $cache_manager = new INR99_Cache_Manager();
        $cache_manager->invalidate_user_cache($user_id);
        
        // Trigger action for other plugins
        do_action('inr99_lms_course_completed', $user_id, $data);
        
        return true;
    }
    
    /**
     * Handle lesson completed event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_lesson_completed($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        // Store progress data
        $progress = get_user_meta($user_id, 'inr99_lesson_progress', true);
        $progress = $progress ?: [];
        
        $progress[$data['lesson_id']] = [
            'course_id' => $data['course_id'] ?? null,
            'completed_at' => $data['completed_at'] ?? current_time('mysql'),
            'watch_time' => $data['watch_time'] ?? null,
        ];
        
        update_user_meta($user_id, 'inr99_lesson_progress', $progress);
        
        // Clear cache
        $cache_manager = new INR99_Cache_Manager();
        $cache_manager->invalidate_user_cache($user_id);
        
        // Trigger action for other plugins
        do_action('inr99_lms_lesson_completed', $user_id, $data);
        
        return true;
    }
    
    /**
     * Handle live session started event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_live_session_started($data) {
        do_action('inr99_lms_live_session_started', $data);
        return true;
    }
    
    /**
     * Handle live session ended event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_live_session_ended($data) {
        // Clear live cache
        $cache_manager = new INR99_Cache_Manager();
        $cache_manager->invalidate_live_cache();
        
        do_action('inr99_lms_live_session_ended', $data);
        return true;
    }
    
    /**
     * Handle PPTX conversion completed event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_pptx_completed($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        // Store conversion result
        $conversions = get_user_meta($user_id, 'inr99_pptx_conversions', true);
        $conversions = $conversions ?: [];
        
        $conversions[$data['job_id']] = [
            'status' => 'completed',
            'completed_at' => current_time('mysql'),
            'video_url' => $data['video_url'] ?? null,
            'audio_url' => $data['audio_url'] ?? null,
        ];
        
        update_user_meta($user_id, 'inr99_pptx_conversions', $conversions);
        
        // Notify user
        do_action('inr99_lms_pptx_completed', $user_id, $data);
        
        return true;
    }
    
    /**
     * Handle user updated event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_user_updated($data) {
        $user_id = $this->find_wordpress_user($data['user_id']);
        
        if (!$user_id) {
            return false;
        }
        
        // Update WordPress user if email changed
        if (isset($data['email'])) {
            wp_update_user([
                'ID' => $user_id,
                'user_email' => $data['email'],
            ]);
        }
        
        if (isset($data['name'])) {
            wp_update_user([
                'ID' => $user_id,
                'display_name' => $data['name'],
            ]);
        }
        
        return true;
    }
    
    /**
     * Handle license activated event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_license_activated($data) {
        update_option('inr99_lms_license_status', 'active');
        update_option('inr99_lms_license_expires', $data['expires_at'] ?? '');
        update_option('inr99_lms_license_tier', $data['tier'] ?? 'free');
        
        do_action('inr99_lms_license_activated', $data);
        return true;
    }
    
    /**
     * Handle license expired event
     * 
     * @param array $data Event data
     * @return bool
     */
    private function handle_license_expired($data) {
        update_option('inr99_lms_license_status', 'expired');
        update_option('inr99_lms_license_tier', 'free');
        
        // Downgrade functionality based on tier
        do_action('inr99_lms_license_expired', $data);
        return true;
    }
    
    /**
     * Find WordPress user by INR99 user ID
     * 
     * @param string $inr99_user_id INR99 user ID
     * @return int|false
     */
    private function find_wordpress_user($inr99_user_id) {
        // Query users by INR99 user ID meta
        $users = get_users([
            'meta_key' => 'inr99_user_id',
            'meta_value' => $inr99_user_id,
            'number' => 1,
        ]);
        
        if (!empty($users)) {
            return $users[0]->ID;
        }
        
        // Fallback: try to find by email if provided in event
        return false;
    }
}
