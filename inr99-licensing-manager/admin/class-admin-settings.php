<?php
/**
 * INR99 Licensing Manager
 *
 * Admin Settings Page
 *
 * @package INR99\LicensingManager
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Licensing Admin Settings
 *
 * Manages the admin interface for license management
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_LM_Admin_Settings {

    /**
     * Menu slug.
     *
     * @var string
     */
    const MENU_SLUG = 'inr99-licensing-settings';

    /**
     * Option group.
     *
     * @var string
     */
    const OPTION_GROUP = 'inr99_license_manager_options';

    /**
     * Constructor
     *
     * Initializes the admin settings and registers hooks.
     *
     * @since 1.0.0
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Add admin menu item.
     *
     * @return void
     * @since 1.0.0
     */
    public function add_admin_menu() {
        add_menu_page(
            __('INR99 Licensing', 'inr99-licensing-manager'),
            __('INR99 Licensing', 'inr99-licensing-manager'),
            'manage_options',
            self::MENU_SLUG,
            array($this, 'render_settings_page'),
            'dashicons-lock',
            25
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('License Settings', 'inr99-licensing-manager'),
            __('License', 'inr99-licensing-manager'),
            'manage_options',
            self::MENU_SLUG,
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Troubleshooting', 'inr99-licensing-manager'),
            __('Troubleshooting', 'inr99-licensing-manager'),
            'manage_options',
            'inr99-licensing-troubleshoot',
            array($this, 'render_troubleshoot_page')
        );
    }

    /**
     * Register settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_settings() {
        register_setting(self::OPTION_GROUP, 'inr99_api_endpoint');
        register_setting(self::OPTION_GROUP, 'inr99_master_license');
        register_setting(self::OPTION_GROUP, 'inr99_tracking_enabled');

        // Add settings section.
        add_settings_section(
            'inr99_lm_license_section',
            __('License Activation', 'inr99-licensing-manager'),
            array($this, 'render_license_section'),
            self::MENU_SLUG
        );

        // Add settings fields.
        add_settings_field(
            'inr99_master_license',
            __('License Key', 'inr99-licensing-manager'),
            array($this, 'render_license_key_field'),
            self::MENU_SLUG,
            'inr99_lm_license_section'
        );

        // Add API section.
        add_settings_section(
            'inr99_lm_api_section',
            __('API Configuration', 'inr99-licensing-manager'),
            array($this, 'render_api_section'),
            self::MENU_SLUG
        );

        add_settings_field(
            'inr99_api_endpoint',
            __('API Endpoint', 'inr99-licensing-manager'),
            array($this, 'render_api_endpoint_field'),
            self::MENU_SLUG,
            'inr99_lm_api_section'
        );

        // Add Privacy section.
        add_settings_section(
            'inr99_lm_privacy_section',
            __('Privacy & Telemetry', 'inr99-licensing-manager'),
            array($this, 'render_privacy_section'),
            self::MENU_SLUG
        );

        add_settings_field(
            'inr99_tracking_enabled',
            __('Usage Tracking', 'inr99-licensing-manager'),
            array($this, 'render_tracking_field'),
            self::MENU_SLUG,
            'inr99_lm_privacy_section'
        );
    }

    /**
     * Render settings page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_settings_page() {
        $license_status = get_option('inr99_license_status', 'inactive');
        $plan_tier = get_option('inr99_plan_tier', 'free');
        $license_expires = get_option('inr99_license_expires', '');
        $instance_id = get_option('inr99_instance_id', '');
        $api_endpoint = get_option('inr99_api_endpoint', 'https://api.inr99.academy/v1');

        // Get INR99 plugins.
        $inr99_plugins = $this->get_inr99_plugins();

        ?>
        <div class="wrap inr99-lm-admin-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php settings_errors('inr99_master_license'); ?>

            <div class="inr99-lm-columns">
                <div class="inr99-lm-main-column">
                    <form method="post" action="options.php">
                        <?php settings_fields(self::OPTION_GROUP); ?>

                        <!-- License Status Card -->
                        <div class="inr99-lm-card">
                            <div class="inr99-lm-card-header">
                                <h2><?php esc_html_e('License Status', 'inr99-licensing-manager'); ?></h2>
                                <span class="inr99-lm-status-badge inr99-lm-status-<?php echo esc_attr($license_status); ?>">
                                    <?php echo esc_html(ucfirst($license_status)); ?>
                                </span>
                            </div>

                            <div class="inr99-lm-card-body">
                                <?php if ($license_status === 'valid') : ?>
                                    <div class="inr99-lm-license-info">
                                        <div class="inr99-lm-info-row">
                                            <span class="inr99-lm-info-label"><?php esc_html_e('Plan:', 'inr99-licensing-manager'); ?></span>
                                            <span class="inr99-lm-info-value inr99-lm-tier-<?php echo esc_attr($plan_tier); ?>">
                                                <?php echo esc_html(ucfirst($plan_tier)); ?>
                                            </span>
                                        </div>

                                        <?php if (!empty($license_expires)) : ?>
                                        <div class="inr99-lm-info-row">
                                            <span class="inr99-lm-info-label"><?php esc_html_e('Expires:', 'inr99-licensing-manager'); ?></span>
                                            <span class="inr99-lm-info-value">
                                                <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($license_expires))); ?>
                                            </span>
                                        </div>
                                        <?php endif; ?>

                                        <div class="inr99-lm-info-row">
                                            <span class="inr99-lm-info-label"><?php esc_html_e('Instance ID:', 'inr99-licensing-manager'); ?></span>
                                            <span class="inr99-lm-info-value">
                                                <code><?php echo esc_html($instance_id); ?></code>
                                            </span>
                                        </div>
                                    </div>

                                    <button type="button" class="button button-link-delete" id="inr99-lm-deactivate">
                                        <?php esc_html_e('Deactivate License', 'inr99-licensing-manager'); ?>
                                    </button>
                                <?php else : ?>
                                    <p><?php esc_html_e('Enter your license key to activate premium features.', 'inr99-licensing-manager'); ?></p>
                                    <?php
                                    wp_nonce_field('inr99_license_manager_nonce', 'inr99_lm_nonce', false);
                                    ?>
                                    <div class="inr99-lm-license-input-wrapper">
                                        <input type="password" name="inr99_master_license" id="inr99_master_license"
                                               class="regular-text" placeholder="<?php esc_attr_e('Enter your license key', 'inr99-licensing-manager'); ?>">
                                        <button type="button" class="button button-primary" id="inr99-lm-activate">
                                            <?php esc_html_e('Activate License', 'inr99-licensing-manager'); ?>
                                        </button>
                                    </div>
                                    <p class="description">
                                        <?php printf(
                                            esc_html__('Don\'t have a license? %sPurchase one%s.', 'inr99-licensing-manager'),
                                            '<a href="https://inr99.academy/pricing" target="_blank">',
                                            '</a>'
                                        ); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- API Settings Card -->
                        <div class="inr99-lm-card">
                            <div class="inr99-lm-card-header">
                                <h2><?php esc_html_e('API Configuration', 'inr99-licensing-manager'); ?></h2>
                            </div>
                            <div class="inr99-lm-card-body">
                                <?php
                                settings_fields(self::OPTION_GROUP);
                                do_settings_sections(self::MENU_SLUG);
                                submit_button(__('Save Settings', 'inr99-licensing-manager'));
                                ?>

                                <div class="inr99-lm-connection-test">
                                    <button type="button" class="button button-secondary" id="inr99-lm-test-connection">
                                        <?php esc_html_e('Test Connection', 'inr99-licensing-manager'); ?>
                                    </button>
                                    <span id="inr99-lm-test-result"></span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="inr99-lm-sidebar">
                    <!-- Installed Plugins Card -->
                    <div class="inr99-lm-card">
                        <div class="inr99-lm-card-header">
                            <h3><?php esc_html_e('INR99 Plugins', 'inr99-licensing-manager'); ?></h3>
                        </div>
                        <div class="inr99-lm-card-body">
                            <?php if (!empty($inr99_plugins)) : ?>
                                <ul class="inr99-lm-plugin-list">
                                    <?php foreach ($inr99_plugins as $plugin) : ?>
                                        <li class="inr99-lm-plugin-item">
                                            <span class="inr99-lm-plugin-name"><?php echo esc_html($plugin['name']); ?></span>
                                            <span class="inr99-lm-plugin-version">v<?php echo esc_html($plugin['version']); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else : ?>
                                <p class="description"><?php esc_html_e('No INR99 plugins detected.', 'inr99-licensing-manager'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Resources Card -->
                    <div class="inr99-lm-card">
                        <div class="inr99-lm-card-header">
                            <h3><?php esc_html_e('Resources', 'inr99-licensing-manager'); ?></h3>
                        </div>
                        <div class="inr99-lm-card-body">
                            <ul class="inr99-lm-resource-list">
                                <li>
                                    <a href="https://docs.inr99.academy/licensing" target="_blank">
                                        <?php esc_html_e('Documentation', 'inr99-licensing-manager'); ?>
                                    </a>
                                </li>
                                <li>
                                    <a href="https://inr99.academy/my-account/licenses" target="_blank">
                                        <?php esc_html_e('Manage Licenses', 'inr99-licensing-manager'); ?>
                                    </a>
                                </li>
                                <li>
                                    <a href="https://inr99.academy/my-account/support" target="_blank">
                                        <?php esc_html_e('Get Support', 'inr99-licensing-manager'); ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render troubleshoot page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_troubleshoot_page() {
        ?>
        <div class="wrap inr99-lm-admin-wrap">
            <h1><?php esc_html_e('Troubleshooting', 'inr99-licensing-manager'); ?></h1>

            <div class="inr99-lm-card">
                <div class="inr99-lm-card-header">
                    <h2><?php esc_html_e('Debug Information', 'inr99-licensing-manager'); ?></h2>
                </div>
                <div class="inr99-lm-card-body">
                    <p><?php esc_html_e('Copy this information if you need to contact support.', 'inr99-licensing-manager'); ?></p>

                    <textarea id="inr99-lm-debug-info" class="large-text code" rows="15" readonly>
INR99 Licensing Manager Debug Information
============================================

Plugin Version: <?php echo esc_html(INR99_LICENSE_MANAGER_VERSION); ?>

WordPress Version: <?php echo esc_html(get_bloginfo('version')); ?>

PHP Version: <?php echo esc_html(PHP_VERSION); ?>

License Status: <?php echo esc_html(get_option('inr99_license_status', 'unknown')); ?>

Plan Tier: <?php echo esc_html(get_option('inr99_plan_tier', 'unknown')); ?>

License Expires: <?php echo esc_html(get_option('inr99_license_expires', 'unknown')); ?>

Instance ID: <?php echo esc_html(get_option('inr99_instance_id', 'unknown')); ?>

API Endpoint: <?php echo esc_html(get_option('inr99_api_endpoint', 'unknown')); ?>

Last Telemetry: <?php echo esc_html(get_option('inr99_last_telemetry_sent', 'never')); ?>

Site URL: <?php echo esc_html(get_site_url()); ?>

Active Plugins: <?php echo esc_html(count(get_option('active_plugins', array()))); ?>

Multisite: <?php echo esc_html(is_multisite() ? 'Yes' : 'No'); ?>

                    </textarea>

                    <button type="button" class="button" id="inr99-lm-copy-debug">
                        <?php esc_html_e('Copy to Clipboard', 'inr99-licensing-manager'); ?>
                    </button>
                </div>
            </div>

            <div class="inr99-lm-card">
                <div class="inr99-lm-card-header">
                    <h2><?php esc_html_e('Actions', 'inr99-licensing-manager'); ?></h2>
                </div>
                <div class="inr99-lm-card-body">
                    <button type="button" class="button button-secondary" id="inr99-lm-force-check">
                        <?php esc_html_e('Force Update Check', 'inr99-licensing-manager'); ?>
                    </button>

                    <button type="button" class="button button-secondary" id="inr99-lm-clear-cache">
                        <?php esc_html_e('Clear Update Cache', 'inr99-licensing-manager'); ?>
                    </button>

                    <button type="button" class="button button-link-delete" id="inr99-lm-reset-all">
                        <?php esc_html_e('Reset All Settings', 'inr99-licensing-manager'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render license section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_license_section() {
        echo '<p>' . esc_html__('Enter your license key to activate premium features and receive updates.', 'inr99-licensing-manager') . '</p>';
    }

    /**
     * Render license key field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_license_key_field() {
        $license_key = get_option('inr99_master_license', '');
        $license_status = get_option('inr99_license_status', 'inactive');

        if ($license_status === 'valid') {
            echo '<input type="password" name="inr99_master_license" value="' . esc_attr($license_key) . '" class="regular-text" readonly>';
            echo '<p class="description">' . esc_html__('License is active. Use the Deactivate button below to change licenses.', 'inr99-licensing-manager') . '</p>';
        } else {
            echo '<input type="password" name="inr99_master_license" value="' . esc_attr($license_key) . '" class="regular-text" placeholder="' . esc_attr__('Enter your license key', 'inr99-licensing-manager') . '">';
        }
    }

    /**
     * Render API section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_section() {
        echo '<p>' . esc_html__('Configure your INR99 API connection settings.', 'inr99-licensing-manager') . '</p>';
    }

    /**
     * Render API endpoint field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_endpoint_field() {
        $value = get_option('inr99_api_endpoint', 'https://api.inr99.academy/v1');
        echo '<input type="url" name="inr99_api_endpoint" value="' . esc_attr($value) . '" class="regular-text" placeholder="https://api.inr99.academy/v1">';
        echo '<p class="description">' . esc_html__('The API endpoint URL for your INR99 account.', 'inr99-licensing-manager') . '</p>';
    }

    /**
     * Render privacy section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_privacy_section() {
        echo '<p>' . esc_html__('Help us improve INR99 by sending anonymous usage data. We never collect personal information.', 'inr99-licensing-manager') . '</p>';
    }

    /**
     * Render tracking field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_tracking_field() {
        $enabled = get_option('inr99_tracking_enabled', true);
        ?>
        <label class="inr99-lm-toggle">
            <input type="checkbox" name="inr99_tracking_enabled" value="1" <?php checked(1, $enabled); ?>>
            <?php esc_html_e('Enable anonymous usage tracking', 'inr99-licensing-manager'); ?>
        </label>
        <p class="description">
            <?php esc_html_e('This helps us understand how INR99 plugins are used and improve them.', 'inr99-licensing-manager'); ?>
            <a href="https://docs.inr99.academy/privacy" target="_blank"><?php esc_html_e('Learn more', 'inr99-licensing-manager'); ?></a>
        </p>
        <?php
    }

    /**
     * Get list of installed INR99 plugins.
     *
     * @return array List of INR99 plugins.
     * @since 1.0.0
     */
    private function get_inr99_plugins() {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $all_plugins = get_plugins();
        $inr99_plugins = array();

        foreach ($all_plugins as $file => $plugin_data) {
            $author = isset($plugin_data['Author']) ? $plugin_data['Author'] : '';
            $author_uri = isset($plugin_data['AuthorURI']) ? $plugin_data['AuthorURI'] : '';

            if (stripos($author, 'INR99') !== false ||
                stripos($author_uri, 'inr99') !== false ||
                stripos($file, 'inr99') !== false) {

                $inr99_plugins[] = array(
                    'name' => isset($plugin_data['Name']) ? $plugin_data['Name'] : '',
                    'slug' => dirname($file),
                    'version' => isset($plugin_data['Version']) ? $plugin_data['Version'] : '',
                );
            }
        }

        return $inr99_plugins;
    }
}
