<?php
/**
 * INR99 Licensing Manager
 *
 * Gatekeeper for tier enforcement and feature access control
 *
 * @package INR99\LicensingManager
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Gatekeeper
 *
 * Provides tier enforcement utilities for other INR99 plugins
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_LM_Gatekeeper {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_LM_Gatekeeper|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Tier hierarchy.
     *
     * @var array
     * @since 1.0.0
     */
    private $tier_hierarchy = array(
        'free' => 0,
        'pro' => 1,
        'enterprise' => 2,
    );

    /**
     * Cached tier level.
     *
     * @var int|null
     * @since 1.0.0
     */
    private $cached_tier_level = null;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_LM_Gatekeeper The singleton instance.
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
     * @since 1.0.0
     */
    private function __construct() {}

    /**
     * Initialize the gatekeeper.
     *
     * @return void
     * @since 1.0.0
     */
    public function init() {
        // Add admin notices for tier restrictions if needed.
        add_action('admin_notices', array($this, 'maybe_show_upgrade_notice'));
    }

    /**
     * Check if current site has access to a specific tier.
     *
     * @param string $required_tier Required tier ('free', 'pro', 'enterprise').
     * @return bool True if access is granted.
     * @since 1.0.0
     */
    public function has_access($required_tier = 'pro') {
        $current_tier = $this->get_current_tier();
        $required_level = $this->get_tier_level($required_tier);
        $current_level = $this->get_tier_level($current_tier);

        return ($current_level >= $required_level);
    }

    /**
     * Check if current site has at least Pro tier.
     *
     * @return bool True if Pro or Enterprise.
     * @since 1.0.0
     */
    public function is_pro() {
        return $this->has_access('pro');
    }

    /**
     * Check if current site has Enterprise tier.
     *
     * @return bool True if Enterprise.
     * @since 1.0.0
     */
    public function is_enterprise() {
        return $this->has_access('enterprise');
    }

    /**
     * Check if license is valid and active.
     *
     * @return bool True if license is valid.
     * @since 1.0.0
     */
    public function is_license_valid() {
        global $inr99_license_manager;

        if (isset($inr99_license_manager) && method_exists($inr99_license_manager, 'is_license_valid')) {
            return $inr99_license_manager->is_license_valid();
        }

        $status = get_option('inr99_license_status', '');

        return ($status === 'valid');
    }

    /**
     * Get current plan tier.
     *
     * @return string Current tier ('free', 'pro', 'enterprise').
     * @since 1.0.0
     */
    public function get_current_tier() {
        global $inr99_license_manager;

        if (isset($inr99_license_manager) && method_exists($inr99_license_manager, 'get_plan_tier')) {
            return $inr99_license_manager->get_plan_tier();
        }

        return get_option('inr99_plan_tier', 'free');
    }

    /**
     * Get tier level for comparison.
     *
     * @param string $tier Tier name.
     * @return int Tier level.
     * @since 1.0.0
     */
    public function get_tier_level($tier) {
        $tier = strtolower($tier);

        if (isset($this->tier_hierarchy[$tier])) {
            return $this->tier_hierarchy[$tier];
        }

        return 0;
    }

    /**
     * Get license expiry date.
     *
     * @return string|null Expiry date or null.
     * @since 1.0.0
     */
    public function get_license_expiry() {
        global $inr99_license_manager;

        if (isset($inr99_license_manager) && method_exists($inr99_license_manager, 'get_license_expiry')) {
            return $inr99_license_manager->get_license_expiry();
        }

        return get_option('inr99_license_expires', null);
    }

    /**
     * Check if license is expiring soon (within 7 days).
     *
     * @return bool True if expiring soon.
     * @since 1.0.0
     */
    public function is_expiring_soon() {
        $expiry = $this->get_license_expiry();

        if (empty($expiry)) {
            return false;
        }

        $expiry_time = strtotime($expiry);
        $warning_time = current_time('timestamp') + (7 * DAY_IN_SECONDS);

        return ($expiry_time <= $warning_time);
    }

    /**
     * Get remaining days until license expires.
     *
     * @return int|false Days remaining or false if not expiring.
     * @since 1.0.0
     */
    public function get_remaining_days() {
        $expiry = $this->get_license_expiry();

        if (empty($expiry)) {
            return false;
        }

        $expiry_time = strtotime($expiry);
        $now = current_time('timestamp');
        $diff = $expiry_time - $now;

        if ($diff <= 0) {
            return 0;
        }

        return ceil($diff / DAY_IN_SECONDS);
    }

    /**
     * Render upgrade required message.
     *
     * @param string $required_tier Required tier name.
     * @param string $feature Feature name (optional).
     * @return string HTML message.
     * @since 1.0.0
     */
    public function render_upgrade_message($required_tier = 'Pro', $feature = '') {
        $current_tier = $this->get_current_tier();
        $tier_label = ucfirst(strtolower($current_tier));

        $feature_text = !empty($feature) ? sprintf(
            __('The "%s" feature requires %s tier.', 'inr99-licensing-manager'),
            $feature,
            $required_tier
        ) : sprintf(
            __('This feature requires %s tier.', 'inr99-licensing-manager'),
            $required_tier
        );

        $upgrade_url = 'https://inr99.academy/pricing';

        ob_start();

        ?>
        <div class="inr99-lm-upgrade-notice">
            <div class="inr99-lm-upgrade-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="inr99-lm-upgrade-content">
                <h4><?php esc_html_e('Upgrade Required', 'inr99-licensing-manager'); ?></h4>
                <p>
                    <?php echo esc_html($feature_text); ?>
                    <?php printf(
                        /* translators: %1$s is current tier, %2$s is upgrade URL */
                        __('Your current plan is %1$s. Upgrade to unlock this feature.', 'inr99-licensing-manager'),
                        $tier_label,
                        '<a href="' . esc_url($upgrade_url) . '" target="_blank">' . esc_html__('Upgrade Now', 'inr99-licensing-manager') . '</a>'
                    ); ?>
                </p>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render license expired message.
     *
     * @return string HTML message.
     * @since 1.0.0
     */
    public function render_expired_message() {
        $renew_url = 'https://inr99.academy/my-account/licenses';

        ob_start();

        ?>
        <div class="inr99-lm-expired-notice">
            <div class="inr99-lm-expired-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
            </div>
            <div class="inr99-lm-expired-content">
                <h4><?php esc_html_e('License Expired', 'inr99-licensing-manager'); ?></h4>
                <p>
                    <?php esc_html_e('Your license has expired. Please renew to continue using premium features.', 'inr99-licensing-manager'); ?>
                    <?php printf(
                        '<a href="%s" target="_blank">%s</a>',
                        esc_url($renew_url),
                        esc_html__('Renew License', 'inr99-licensing-manager')
                    ); ?>
                </p>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Maybe show upgrade notice in admin.
     *
     * @return void
     * @since 1.0.0
     */
    public function maybe_show_upgrade_notice() {
        // Only show on relevant pages.
        $screen = get_current_screen();

        if (!$screen || $screen->base !== 'dashboard') {
            return;
        }

        // Check if license is expired.
        if ($this->is_expired()) {
            echo '<div class="notice notice-error is-dismissible inr99-lm-notice">';
            echo $this->render_expired_message();
            echo '</div>';
            return;
        }

        // Check if expiring soon.
        if ($this->is_expiring_soon()) {
            $days = $this->get_remaining_days();
            echo '<div class="notice notice-warning is-dismissible inr99-lm-notice">';
            echo '<p>';
            printf(
                /* translators: %d is number of days */
                _n(
                    'Your INR99 license expires in %d day.',
                    'Your INR99 license expires in %d days.',
                    $days,
                    'inr99-licensing-manager'
                ),
                $days
            );
            printf(
                ' <a href="%s" target="_blank">%s</a>',
                'https://inr99.academy/my-account/licenses',
                esc_html__('Renew Now', 'inr99-licensing-manager')
            );
            echo '</p>';
            echo '</div>';
        }
    }

    /**
     * Check if license is expired.
     *
     * @return bool True if expired.
     * @since 1.0.0
     */
    public function is_expired() {
        $expiry = $this->get_license_expiry();

        if (empty($expiry)) {
            return false;
        }

        $expiry_time = strtotime($expiry);

        return ($expiry_time && $expiry_time < current_time('timestamp'));
    }

    /**
     * Get instance ID for revenue attribution.
     *
     * @return string Instance ID.
     * @since 1.0.0
     */
    public function get_instance_id() {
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
}
