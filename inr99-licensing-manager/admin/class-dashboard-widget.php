<?php
/**
 * INR99 Licensing Manager
 *
 * Dashboard Widget
 *
 * @package INR99\LicensingManager
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Licensing Dashboard Widget
 *
 * Displays license status on the WordPress dashboard
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_LM_Dashboard_Widget {

    /**
     * Constructor
     *
     * Initializes the dashboard widget and registers hooks.
     *
     * @since 1.0.0
     */
    public function __construct() {
        add_action('wp_dashboard_setup', array($this, 'register_dashboard_widget'));
    }

    /**
     * Register dashboard widget.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_dashboard_widget() {
        wp_add_dashboard_widget(
            'inr99_license_dashboard',
            __('INR99 License Status', 'inr99-licensing-manager'),
            array($this, 'render_dashboard_widget')
        );
    }

    /**
     * Render dashboard widget.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_dashboard_widget() {
        $license_status = get_option('inr99_license_status', 'inactive');
        $plan_tier = get_option('inr99_plan_tier', 'free');
        $license_expires = get_option('inr99_license_expires', '');
        $license_activated = get_option('inr99_license_activated', '');

        $settings_url = admin_url('admin.php?page=inr99-licensing-settings');
        $upgrade_url = 'https://inr99.academy/pricing';

        ?>
        <div class="inr99-lm-dashboard-widget">
            <?php if ($license_status === 'valid') : ?>
                <div class="inr99-lm-dw-status inr99-lm-dw-status-active">
                    <div class="inr99-lm-dw-icon">
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="currentColor">
                            <path d="M16 2C8.28 2 2 8.28 2 16s6.28 14 14 14 14-6.28 14-14S23.72 2 16 2zm-2 21l-6-6 1.41-1.41L14 19.17l8.59-8.59L24 12l-10 11z"/>
                        </svg>
                    </div>
                    <div class="inr99-lm-dw-info">
                        <h4><?php esc_html_e('License Active', 'inr99-licensing-manager'); ?></h4>
                        <p>
                            <span class="inr99-lm-dw-tier"><?php echo esc_html(ucfirst($plan_tier)); ?></span>
                            <?php if (!empty($license_expires)) : ?>
                                <span class="inr99-lm-dw-expires">
                                    <?php
                                    $expiry_time = strtotime($license_expires);
                                    $days_left = ceil(($expiry_time - current_time('timestamp')) / DAY_IN_SECONDS);

                                    if ($days_left <= 7 && $days_left > 0) {
                                        printf(
                                            /* translators: %d is number of days */
                                            _n('Expires in %d day', 'Expires in %d days', $days_left, 'inr99-licensing-manager'),
                                            $days_left
                                        );
                                    } else {
                                        echo esc_html(date_i18n(get_option('date_format'), $expiry_time));
                                    }
                                    ?>
                                </span>
                            <?php else : ?>
                                <span class="inr99-lm-dw-expires"><?php esc_html_e('Lifetime', 'inr99-licensing-manager'); ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            <?php else : ?>
                <div class="inr99-lm-dw-status inr99-lm-dw-status-inactive">
                    <div class="inr99-lm-dw-icon">
                        <svg width="32" height="32" viewBox="0 0 32 32" fill="currentColor">
                            <path d="M16 2C8.28 2 2 8.28 2 16s6.28 14 14 14 14-6.28 14-14S23.72 2 16 2zm1 21h-2v-2h2v2zm0-4h-2V9h2v10z"/>
                        </svg>
                    </div>
                    <div class="inr99-lm-dw-info">
                        <h4><?php esc_html_e('License Inactive', 'inr99-licensing-manager'); ?></h4>
                        <p><?php esc_html_e('Activate your license to access premium features and updates.', 'inr99-licensing-manager'); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="inr99-lm-dw-actions">
                <a href="<?php echo esc_url($settings_url); ?>" class="button button-secondary button-small">
                    <?php esc_html_e('Manage License', 'inr99-licensing-manager'); ?>
                </a>
                <?php if ($license_status !== 'valid') : ?>
                    <a href="<?php echo esc_url($upgrade_url); ?>" class="button button-primary button-small" target="_blank">
                        <?php esc_html_e('Get License', 'inr99-licensing-manager'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
