<?php
/**
 * INR99 White-Label Launcher
 *
 * Shortcode: Launcher Wizard
 *
 * Handles the [inr99_white_label] shortcode for the white-label setup wizard
 *
 * @package INR99\WhiteLabelLauncher\Shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 White-Label Launcher Shortcode
 *
 * Provides the white-label setup wizard functionality
 *
 * @package INR99\WhiteLabelLauncher\Shortcodes
 * @since 1.0.0
 */
class INR99_WL_Shortcode_Launcher {

    /**
     * Plugin instance.
     *
     * @var INR99_White_Label_Launcher|null
     * @since 1.0.0
     */
    private $plugin = null;

    /**
     * Constructor
     *
     * Initialize the shortcode and register with WordPress
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->plugin = $GLOBALS['inr99_white_label_launcher'] ?? null;
        add_shortcode('inr99_white_label', array($this, 'render_shortcode'));
    }

    /**
     * Render the [inr99_white_label] shortcode
     *
     * Handles the display of the white-label setup wizard
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output for the shortcode.
     * @since 1.0.0
     */
    public function render_shortcode($atts) {
        // Check if API is configured.
        $api_endpoint = get_option('inr99_wl_api_endpoint', '');
        $api_key = get_option('inr99_wl_api_key', '');

        if (empty($api_endpoint) || empty($api_key)) {
            return $this->render_not_configured();
        }

        // Get current status.
        $institute_id = get_option('inr99_wl_institute_id', '');
        $status = get_option('inr99_wl_provisioning_status', 'none');
        $dashboard_url = get_option('inr99_wl_dashboard_url', '');

        // If institute is registered and active, show dashboard link.
        if (!empty($institute_id) && $status === 'active' && !empty($dashboard_url)) {
            return $this->render_success_state($dashboard_url);
        }

        // If institute is registered but still provisioning, show status.
        if (!empty($institute_id) && $status === 'provisioning') {
            return $this->render_provisioning_state($institute_id);
        }

        // If registration failed, show error with option to retry.
        if (!empty($institute_id) && $status === 'failed') {
            return $this->render_failed_state();
        }

        // Otherwise, show registration form.
        return $this->render_registration_form();
    }

    /**
     * Render not configured message.
     *
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_not_configured() {
        $settings_url = admin_url('admin.php?page=inr99-white-label-settings');

        $html = '<div class="inr99-wl-container inr99-wl-not-configured">';
        $html .= '<div class="inr99-wl-notice inr99-wl-notice-warning">';
        $html .= '<h3>' . esc_html__('Configuration Required', 'inr99-white-label-launcher') . '</h3>';
        $html .= '<p>' . esc_html__('Please configure your API settings before using the white-label launcher.', 'inr99-white-label-launcher') . '</p>';
        $html .= '<a href="' . esc_url($settings_url) . '" class="button button-primary">';
        $html .= esc_html__('Go to Settings', 'inr99-white-label-launcher');
        $html .= '</a>';
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Render registration form.
     *
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_registration_form() {
        ob_start();

        ?>
        <div class="inr99-wl-container">
            <div class="inr99-wl-header">
                <h2><?php esc_html_e('Launch Your Branded Academy', 'inr99-white-label-launcher'); ?></h2>
                <p><?php esc_html_e('Create your own branded learning platform in minutes.', 'inr99-white-label-launcher'); ?></p>
            </div>

            <form id="inr99-wl-registration-form" class="inr99-wl-form">
                <?php wp_nonce_field('inr99_white_label_nonce', 'inr99_wl_nonce'); ?>

                <div class="inr99-wl-form-section">
                    <h3><?php esc_html_e('Institute Information', 'inr99-white-label-launcher'); ?></h3>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-institute-name">
                            <?php esc_html_e('Institute Name', 'inr99-white-label-launcher'); ?>
                            <span class="inr99-wl-required">*</span>
                        </label>
                        <input type="text" id="inr99-wl-institute-name" name="institute_name" required
                               placeholder="<?php esc_attr_e('Enter your institute name', 'inr99-white-label-launcher'); ?>">
                        <span class="inr99-wl-error" data-field="institute_name"></span>
                    </div>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-admin-name">
                            <?php esc_html_e('Admin Name', 'inr99-white-label-launcher'); ?>
                            <span class="inr99-wl-required">*</span>
                        </label>
                        <input type="text" id="inr99-wl-admin-name" name="admin_name" required
                               placeholder="<?php esc_attr_e('Enter administrator name', 'inr99-white-label-launcher'); ?>">
                        <span class="inr99-wl-error" data-field="admin_name"></span>
                    </div>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-admin-email">
                            <?php esc_html_e('Admin Email', 'inr99-white-label-launcher'); ?>
                            <span class="inr99-wl-required">*</span>
                        </label>
                        <input type="email" id="inr99-wl-admin-email" name="admin_email" required
                               placeholder="<?php esc_attr_e('Enter administrator email', 'inr99-white-label-launcher'); ?>">
                        <span class="inr99-wl-error" data-field="admin_email"></span>
                    </div>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-phone">
                            <?php esc_html_e('Phone Number', 'inr99-white-label-launcher'); ?>
                            <span class="inr99-wl-required">*</span>
                        </label>
                        <input type="tel" id="inr99-wl-phone" name="phone" required
                               placeholder="<?php esc_attr_e('Enter phone number', 'inr99-white-label-launcher'); ?>">
                        <span class="inr99-wl-error" data-field="phone"></span>
                    </div>
                </div>

                <div class="inr99-wl-form-section">
                    <h3><?php esc_html_e('Customize Branding', 'inr99-white-label-launcher'); ?></h3>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-subdomain">
                            <?php esc_html_e('Subdomain', 'inr99-white-label-launcher'); ?>
                            <span class="inr99-wl-required">*</span>
                        </label>
                        <div class="inr99-wl-subdomain-wrapper">
                            <input type="text" id="inr99-wl-subdomain" name="subdomain" required
                                   placeholder="<?php esc_attr_e('youracademy', 'inr99-white-label-launcher'); ?>"
                                   pattern="[a-z0-9-]+" title="<?php esc_attr_e('Lowercase letters, numbers, and hyphens only', 'inr99-white-label-launcher'); ?>">
                            <span class="inr99-wl-subdomain-suffix">.inr99.com</span>
                        </div>
                        <span class="inr99-wl-error" data-field="subdomain"></span>
                    </div>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-brand-color">
                            <?php esc_html_e('Brand Color', 'inr99-white-label-launcher'); ?>
                        </label>
                        <div class="inr99-wl-color-wrapper">
                            <input type="color" id="inr99-wl-brand-color" name="brand_color" value="#4f46e5">
                            <input type="text" id="inr99-wl-brand-color-text" name="brand_color_text" value="#4f46e5" class="regular-text">
                        </div>
                    </div>

                    <div class="inr99-wl-form-row">
                        <label for="inr99-wl-logo">
                            <?php esc_html_e('Logo', 'inr99-white-label-launcher'); ?>
                        </label>
                        <div class="inr99-wl-logo-upload">
                            <input type="file" id="inr99-wl-logo" name="logo" accept="image/png,image/jpeg,image/svg+xml">
                            <input type="hidden" id="inr99-wl-logo-data" name="logo_data" value="">
                            <div class="inr99-wl-logo-preview" id="inr99-wl-logo-preview">
                                <span class="inr99-wl-logo-placeholder">
                                    <svg width="48" height="48" viewBox="0 0 48 48" fill="currentColor">
                                        <path d="M24 4C12.95 4 4 12.95 4 24s8.95 20 20 20 20-8.95 20-20S35.05 4 24 4zm0 30c-5.52 0-10-4.48-10-10s4.48-10 10-10 10 4.48 10 10-4.48 10-10 10zm0-18c-4.41 0-8 3.59-8 8s3.59 8 8 8 8-3.59 8-8-3.59-8-8-8z"/>
                                    </svg>
                                    <span><?php esc_html_e('Upload logo (PNG, JPG, SVG)', 'inr99-white-label-launcher'); ?></span>
                                </span>
                            </div>
                            <button type="button" class="button button-secondary inr99-wl-remove-logo" style="display:none;">
                                <?php esc_html_e('Remove', 'inr99-white-label-launcher'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="inr99-wl-form-actions">
                    <button type="submit" class="button button-primary button-large" id="inr99-wl-submit">
                        <?php esc_html_e('Launch Platform', 'inr99-white-label-launcher'); ?>
                    </button>
                </div>

                <div class="inr99-wl-message" id="inr99-wl-message"></div>
            </form>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render provisioning state.
     *
     * @param string $institute_id Institute ID.
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_provisioning_state($institute_id) {
        ob_start();

        ?>
        <div class="inr99-wl-container">
            <div class="inr99-wl-header">
                <h2><?php esc_html_e('Setting Up Your Academy', 'inr99-white-label-launcher'); ?></h2>
                <p><?php esc_html_e('Your white-label academy is being provisioned.', 'inr99-white-label-launcher'); ?></p>
            </div>

            <div class="inr99-wl-provisioning" id="inr99-wl-provisioning" data-institute-id="<?php echo esc_attr($institute_id); ?>">
                <div class="inr99-wl-progress">
                    <div class="inr99-wl-progress-bar">
                        <div class="inr99-wl-progress-fill"></div>
                    </div>
                    <div class="inr99-wl-progress-text">
                        <span class="inr99-wl-progress-message"><?php esc_html_e('Provisioning your white-label academy... This may take a few moments.', 'inr99-white-label-launcher'); ?></span>
                    </div>
                </div>
                <div class="inr99-wl-spinner">
                    <div class="inr99-wl-spinner-circle"></div>
                </div>
            </div>

            <div class="inr99-wl-message" id="inr99-wl-message"></div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render success state.
     *
     * @param string $dashboard_url Dashboard URL.
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_success_state($dashboard_url) {
        ob_start();

        ?>
        <div class="inr99-wl-container">
            <div class="inr99-wl-success">
                <div class="inr99-wl-success-icon">
                    <svg width="64" height="64" viewBox="0 0 64 64" fill="currentColor">
                        <path d="M32 4C16.536 4 4 16.536 4 32s12.536 28 28 28 28-12.536 28-28S47.464 4 32 4zm-4 42L14 32l4.24-4.24 9.76 9.76 18.24-18.24L46 32l-18 14z"/>
                    </svg>
                </div>

                <h2><?php esc_html_e('Your Academy is Live!', 'inr99-white-label-launcher'); ?></h2>
                <p><?php esc_html_e('Congratulations! Your white-label academy has been successfully provisioned.', 'inr99-white-label-launcher'); ?></p>

                <div class="inr99-wl-dashboard-link">
                    <a href="<?php echo esc_url($dashboard_url); ?>" class="button button-primary button-large" target="_blank">
                        <?php esc_html_e('Go to Control Panel', 'inr99-white-label-launcher'); ?>
                    </a>
                </div>

                <div class="inr99-wl-additional-info">
                    <p class="inr99-wl-url">
                        <strong><?php esc_html_e('Your Academy URL:', 'inr99-white-label-launcher'); ?></strong>
                        <a href="<?php echo esc_url($dashboard_url); ?>" target="_blank">
                            <?php echo esc_html(parse_url($dashboard_url, PHP_URL_HOST)); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render failed state.
     *
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_failed_state() {
        ob_start();

        $reset_url = add_query_arg(array(
            'action' => 'inr99_wl_reset_registration',
            'nonce' => wp_create_nonce('inr99_wl_reset_nonce'),
        ), admin_url('admin-ajax.php'));

        ?>
        <div class="inr99-wl-container">
            <div class="inr99-wl-header">
                <h2><?php esc_html_e('Registration Failed', 'inr99-white-label-launcher'); ?></h2>
                <p><?php esc_html_e('There was a problem setting up your white-label academy.', 'inr99-white-label-launcher'); ?></p>
            </div>

            <div class="inr99-wl-failed">
                <div class="inr99-wl-failed-icon">
                    <svg width="48" height="48" viewBox="0 0 48 48" fill="currentColor">
                        <path d="M24 4C12.96 4 4 12.96 4 24s8.96 20 20 20 20-8.96 20-20S35.04 4 24 4zm4 29h-8v-8h8v8zm0-12h-8V13h8v8z"/>
                    </svg>
                </div>

                <p><?php esc_html_e('Please try again or contact support if the problem persists.', 'inr99-white-label-launcher'); ?></p>

                <div class="inr99-wl-form-actions">
                    <a href="<?php echo esc_url($reset_url); ?>" class="button button-secondary">
                        <?php esc_html_e('Try Again', 'inr99-white-label-launcher'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}
