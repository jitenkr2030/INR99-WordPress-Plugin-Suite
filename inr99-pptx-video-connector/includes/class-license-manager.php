<?php
/**
 * INR99 PPTX Converter - License Manager
 * 
 * Handles license verification and quota management
 */

namespace INR99\PPTX\Converter;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class License_Manager
 * 
 * Manages license keys, subscription tiers, and usage quotas
 */
class License_Manager {

    /**
     * License option name
     */
    const LICENSE_OPTION = 'inr99_pptx_license_key';

    /**
     * License status option
     */
    const STATUS_OPTION = 'inr99_pptx_license_status';

    /**
     * Free limit option
     */
    const FREE_LIMIT_OPTION = 'inr99_pptx_free_limit';

    /**
     * Monthly usage option
     */
    const USAGE_OPTION = 'inr99_pptx_monthly_usage';

    /**
     * Last usage reset option
     */
    const LAST_RESET_OPTION = 'inr99_pptx_last_usage_reset';

    /**
     * Pro plan price
     */
    const PRO_PRICE = 499;

    /**
     * Free conversions per month
     */
    const DEFAULT_FREE_LIMIT = 3;

    /**
     * API client instance
     */
    private $api_client;

    /**
     * Constructor
     */
    public function __construct($api_client = null) {
        $this->api_client = $api_client;
    }

    /**
     * Set API client
     *
     * @param Api_Client $api_client
     */
    public function set_api_client($api_client) {
        $this->api_client = $api_client;
    }

    /**
     * Get current license key
     *
     * @return string
     */
    public function get_license_key() {
        return get_option(self::LICENSE_OPTION, '');
    }

    /**
     * Get license status
     *
     * @return array
     */
    public function get_license_status() {
        $status = get_option(self::STATUS_OPTION, [
            'status' => 'free',
            'expires_at' => null,
            'plan' => 'free',
            'features' => [],
            'last_check' => 0,
        ]);

        // Check if cache expired (24 hours)
        if (time() - $status['last_check'] > 86400) {
            $this->verify_license();
            $status = get_option(self::STATUS_OPTION, $status);
        }

        return $status;
    }

    /**
     * Check if user has active pro license
     *
     * @return bool
     */
    public function is_pro() {
        $status = $this->get_license_status();
        return $status['status'] === 'active' && $status['plan'] === 'pro';
    }

    /**
     * Activate license key
     *
     * @param string $license_key License key
     * @return array|\WP_Error
     */
    public function activate_license($license_key) {
        if (empty($license_key)) {
            return new \WP_Error(
                'empty_license',
                __('License key is required', 'inr99-pptx-connector')
            );
        }

        $api_base_url = get_option('inr99_pptx_api_base_url', '');
        
        if (empty($api_base_url)) {
            return new \WP_Error(
                'api_not_configured',
                __('API not configured', 'inr99-pptx-connector')
            );
        }

        $response = wp_remote_post($api_base_url . '/api/v1/licensing/activate', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'license_key' => $license_key,
                'site_url' => home_url(),
            ]),
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        $status_code = wp_remote_retrieve_response_code($response);

        if ($status_code === 200 && isset($body['success'])) {
            update_option(self::LICENSE_OPTION, $license_key);
            update_option(self::STATUS_OPTION, [
                'status' => 'active',
                'expires_at' => $body['expires_at'] ?? null,
                'plan' => $body['plan'] ?? 'pro',
                'features' => $body['features'] ?? [],
                'last_check' => time(),
            ]);

            return [
                'success' => true,
                'message' => __('License activated successfully', 'inr99-pptx-connector'),
                'expires_at' => $body['expires_at'] ?? null,
            ];
        }

        return new \WP_Error(
            'activation_failed',
            $body['message'] ?? __('License activation failed', 'inr99-pptx-connector')
        );
    }

    /**
     * Deactivate license key
     *
     * @return array|\WP_Error
     */
    public function deactivate_license() {
        $license_key = $this->get_license_key();
        
        if (empty($license_key)) {
            return new \WP_Error(
                'no_license',
                __('No license key to deactivate', 'inr99-pptx-connector')
            );
        }

        $api_base_url = get_option('inr99_pptx_api_base_url', '');
        
        $response = wp_remote_post($api_base_url . '/api/v1/licensing/deactivate', [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'license_key' => $license_key,
                'site_url' => home_url(),
            ]),
            'timeout' => 30,
        ]);

        $status_code = wp_remote_retrieve_response_code($response);

        if ($status_code === 200) {
            delete_option(self::LICENSE_OPTION);
            update_option(self::STATUS_OPTION, [
                'status' => 'free',
                'expires_at' => null,
                'plan' => 'free',
                'features' => [],
                'last_check' => time(),
            ]);

            return [
                'success' => true,
                'message' => __('License deactivated', 'inr99-pptx-connector'),
            ];
        }

        return new \WP_Error(
            'deactivation_failed',
            __('Failed to deactivate license', 'inr99-pptx-connector')
        );
    }

    /**
     * Verify license with server
     */
    public function verify_license() {
        $license_key = $this->get_license_key();
        
        if (empty($license_key)) {
            update_option(self::STATUS_OPTION, [
                'status' => 'free',
                'expires_at' => null,
                'plan' => 'free',
                'features' => [],
                'last_check' => time(),
            ]);
            return;
        }

        $api_base_url = get_option('inr99_pptx_api_base_url', '');
        
        $response = wp_remote_get($api_base_url . '/api/v1/licensing/status?key=' . $license_key, [
            'timeout' => 30,
        ]);

        $status_code = wp_remote_retrieve_response_code($response);

        if ($status_code === 200) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            
            update_option(self::STATUS_OPTION, [
                'status' => $body['status'] ?? 'unknown',
                'expires_at' => $body['expires_at'] ?? null,
                'plan' => $body['plan'] ?? 'free',
                'features' => $body['features'] ?? [],
                'last_check' => time(),
            ]);
        } else {
            // On error, keep existing status but update check time
            $status = get_option(self::STATUS_OPTION, []);
            $status['last_check'] = time();
            update_option(self::STATUS_OPTION, $status);
        }
    }

    /**
     * Get free limit
     *
     * @return int
     */
    public function get_free_limit() {
        return intval(get_option(self::FREE_LIMIT_OPTION, self::DEFAULT_FREE_LIMIT));
    }

    /**
     * Get current monthly usage
     *
     * @param int $user_id User ID
     * @return int
     */
    public function get_monthly_usage($user_id = null) {
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }

        if (!$user_id) {
            return 0;
        }

        $usage = get_user_meta($user_id, 'inr99_pptx_monthly_usage', true);
        return intval($usage ?: 0);
    }

    /**
     * Increment monthly usage
     *
     * @param int $user_id User ID
     * @return int New usage count
     */
    public function increment_usage($user_id = null) {
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }

        $current = $this->get_monthly_usage($user_id);
        $new_count = $current + 1;
        
        update_user_meta($user_id, 'inr99_pptx_monthly_usage', $new_count);
        
        // Also update site-wide counter for admin tracking
        $site_usage = intval(get_option(self::USAGE_OPTION, 0) + 1);
        update_option(self::USAGE_OPTION, $site_usage);

        return $new_count;
    }

    /**
     * Check if user can make conversion (quota check)
     *
     * @param int $user_id User ID
     * @return array|\WP_Error
     */
    public function check_quota($user_id = null) {
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }

        // Pro users have unlimited quota
        if ($this->is_pro()) {
            return [
                'allowed' => true,
                'remaining' => -1,
                'limit' => -1,
                'used' => $this->get_monthly_usage($user_id),
                'tier' => 'pro',
            ];
        }

        $limit = $this->get_free_limit();
        $used = $this->get_monthly_usage($user_id);
        $remaining = max(0, $limit - $used);

        return [
            'allowed' => $remaining > 0,
            'remaining' => $remaining,
            'limit' => $limit,
            'used' => $used,
            'tier' => 'free',
        ];
    }

    /**
     * Validate quota before conversion
     *
     * @param int $user_id User ID
     * @return bool|\WP_Error
     */
    public function validate_quota($user_id = null) {
        $quota = $this->check_quota($user_id);

        if (is_wp_error($quota)) {
            return $quota;
        }

        if (!$quota['allowed']) {
            return new \WP_Error(
                'quota_exceeded',
                sprintf(
                    __('Monthly limit reached. You have used all %d free conversions. Upgrade to Pro for unlimited conversions.', 'inr99-pptx-connector'),
                    $quota['limit']
                ),
                [
                    'tier' => 'free',
                    'limit' => $quota['limit'],
                    'used' => $quota['used'],
                ]
            );
        }

        return true;
    }

    /**
     * Get pricing info for display
     *
     * @return array
     */
    public function get_pricing_info() {
        return [
            'free' => [
                'name' => __('Free', 'inr99-pptx-connector'),
                'price' => 0,
                'conversions' => $this->get_free_limit(),
                'period' => __('per month', 'inr99-pptx-connector'),
                'features' => [
                    __('Limited conversions', 'inr99-pptx-connector'),
                    __('Standard quality', 'inr99-pptx-connector'),
                    __('Basic support', 'inr99-pptx-connector'),
                ],
            ],
            'pro' => [
                'name' => __('Pro', 'inr99-pptx-connector'),
                'price' => self::PRO_PRICE,
                'currency' => '₹',
                'conversions' => __('Unlimited', 'inr99-pptx-connector'),
                'period' => __('per month', 'inr99-pptx-connector'),
                'features' => [
                    __('Unlimited conversions', 'inr99-pptx-connector'),
                    __('HD quality', 'inr99-pptx-connector'),
                    __('Voiceover feature', 'inr99-pptx-connector'),
                    __('Background music', 'inr99-pptx-connector'),
                    __('Priority support', 'inr99-pptx-connector'),
                ],
                'cta' => __('Upgrade Now', 'inr99-pptx-connector'),
            ],
        ];
    }

    /**
     * Reset usage for a user
     *
     * @param int $user_id User ID
     */
    public function reset_usage($user_id = null) {
        if (null === $user_id) {
            $user_id = get_current_user_id();
        }

        update_user_meta($user_id, 'inr99_pptx_monthly_usage', 0);
    }

    /**
     * Reset all users usage (cron job)
     */
    public function reset_all_usage() {
        global $wpdb;
        
        // Reset all user meta
        $wpdb->delete($wpdb->usermeta, ['meta_key' => 'inr99_pptx_monthly_usage']);
        
        // Reset site-wide counter
        update_option(self::USAGE_OPTION, 0);
        update_option(self::LAST_RESET_OPTION, current_time('mysql'));
    }

    /**
     * Get site-wide usage stats
     *
     * @return array
     */
    public function get_site_usage_stats() {
        $last_reset = get_option(self::LAST_RESET_OPTION, current_time('mysql'));
        
        return [
            'total_conversions' => intval(get_option(self::USAGE_OPTION, 0)),
            'last_reset' => $last_reset,
            'active_licenses' => $this->count_active_licenses(),
        ];
    }

    /**
     * Count active licenses (for admin stats)
     *
     * @return int
     */
    private function count_active_licenses() {
        // This would normally query the licensing API
        // For now, return placeholder
        return 0;
    }
}
