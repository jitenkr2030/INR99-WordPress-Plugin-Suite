<?php
/**
 * INR99 Cache Manager
 * 
 * Handles caching of API responses using WordPress transients.
 * Implements smart cache invalidation and TTL management.
 * 
 * @package INR99LMS
 * @subpackage Includes
 */

namespace INR99LMS\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Cache_Manager {
    
    /**
     * Cache prefix for all transients
     */
    const CACHE_PREFIX = 'inr99_lms_';
    
    /**
     * Default cache TTL in seconds (5 minutes)
     */
    const DEFAULT_TTL = 300;
    
    /**
     * Long cache TTL in seconds (1 hour)
     */
    const LONG_TTL = 3600;
    
    /**
     * Get cached data
     * 
     * @param string $key Cache key
     * @return mixed Cached data or false
     */
    public function get($key) {
        $transient_key = $this->get_transient_key($key);
        return get_transient($transient_key);
    }
    
    /**
     * Set cached data
     * 
     * @param string $key Cache key
     * @param mixed $data Data to cache
     * @param int $ttl Time to live in seconds
     * @return bool
     */
    public function set($key, $data, $ttl = self::DEFAULT_TTL) {
        $transient_key = $this->get_transient_key($key);
        return set_transient($transient_key, $data, $ttl);
    }
    
    /**
     * Delete cached data
     * 
     * @param string $key Cache key
     * @return bool
     */
    public function delete($key) {
        $transient_key = $this->get_transient_key($key);
        return delete_transient($transient_key);
    }
    
    /**
     * Clear all INR99 LMS cache
     * 
     * @return int Number of transients deleted
     */
    public function clear_all_cache() {
        global $wpdb;
        
        $pattern = self::CACHE_PREFIX . '%';
        $count = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $pattern
        ));
        
        return $count;
    }
    
    /**
     * Invalidate cache for a specific endpoint pattern
     * 
     * @param string $pattern Endpoint pattern to invalidate
     * @return int
     */
    public function invalidate_pattern($pattern) {
        global $wpdb;
        
        $search_pattern = self::CACHE_PREFIX . '%' . $pattern . '%';
        $count = $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $search_pattern
        ));
        
        return $count;
    }
    
    /**
     * Invalidate user-specific cache when data changes
     * 
     * @param int $user_id User ID
     * @return void
     */
    public function invalidate_user_cache($user_id) {
        $this->delete('dashboard_' . $user_id);
    }
    
    /**
     * Invalidate course cache when course data changes
     * 
     * @param int|null $course_id Specific course ID or null for all
     * @return int
     */
    public function invalidate_course_cache($course_id = null) {
        if ($course_id) {
            return $this->invalidate_pattern('course_' . $course_id);
        }
        return $this->invalidate_pattern('courses');
    }
    
    /**
     * Invalidate plan cache when plans change
     * 
     * @return int
     */
    public function invalidate_plan_cache() {
        return $this->invalidate_pattern('plans');
    }
    
    /**
     * Invalidate live schedule cache
     * 
     * @return int
     */
    public function invalidate_live_cache() {
        return $this->invalidate_pattern('live_schedule');
    }
    
    /**
     * Get cache statistics
     * 
     * @return array
     */
    public function get_stats() {
        global $wpdb;
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
            self::CACHE_PREFIX . '%'
        ));
        
        return [
            'total_cached_items' => intval($count),
            'cache_prefix' => self::CACHE_PREFIX,
        ];
    }
    
    /**
     * Build full transient key
     * 
     * @param string $key Cache key
     * @return string
     */
    private function get_transient_key($key) {
        // Sanitize key to remove special characters
        $key = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);
        return self::CACHE_PREFIX . $key;
    }
    
    /**
     * Get appropriate TTL based on endpoint type
     * 
     * @param string $endpoint API endpoint
     * @return int
     */
    public function get_ttl_for_endpoint($endpoint) {
        // User-specific data gets short TTL
        if (strpos($endpoint, 'dashboard') !== false || 
            strpos($endpoint, 'progress') !== false) {
            return 60; // 1 minute
        }
        
        // Public data gets longer TTL
        if (strpos($endpoint, 'courses') !== false || 
            strpos($endpoint, 'plans') !== false) {
            return self::LONG_TTL; // 1 hour
        }
        
        // Live data gets medium TTL
        if (strpos($endpoint, 'live') !== false) {
            return 300; // 5 minutes
        }
        
        return self::DEFAULT_TTL;
    }
}
