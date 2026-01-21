<?php
/**
 * INR99 White-Label Launcher
 *
 * Admin Settings Page
 *
 * Handles the admin interface for configuring the plugin
 *
 * @package INR99\WhiteLabelLauncher
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 White-Label Admin Settings
 *
 * Manages the admin interface for the white-label launcher plugin
 *
 * @package INR99\WhiteLabelLauncher
 * @since 1.0.0
 */
class INR99_WL_Admin_Settings {

    /**
     * Menu slug.
     *
     * @var string
     */
    const MENU_SLUG = 'inr99-white-label-settings';

    /**
     * Option group.
     *
     * @var string
     */
    const OPTION_GROUP = 'inr99_white_label_options';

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
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Add admin menu item.
     *
     * @return void
     * @since 1.0.0
     */
    public function add_admin_menu() {
        add_menu_page(
            __('INR99 White-Label', 'inr99-white-label-launcher'),
            __('INR99 White-Label', 'inr99-white-label-launcher'),
            'manage_options',
            self::MENU_SLUG,
            array($this, 'render_settings_page'),
            'dashicons-store',
            30
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Settings', 'inr99-white-label-launcher'),
            __('Settings', 'inr99-white-label-launcher'),
            'manage_options',
            self::MENU_SLUG,
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Status', 'inr99-white-label-launcher'),
            __('Status', 'inr99-white-label-launcher'),
            'manage_options',
            'inr99-white-label-status',
            array($this, 'render_status_page')
        );
    }

    /**
     * Register settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_settings() {
        register_setting(self::OPTION_GROUP, 'inr99_wl_api_endpoint');
        register_setting(self::OPTION_GROUP, 'inr99_wl_api_key');
        register_setting(self::OPTION_GROUP, 'inr99_wl_environment');

        // Add settings section.
        add_settings_section(
            'inr99_wl_api_section',
            __('API Configuration', 'inr99-white-label-launcher'),
            array($this, 'render_api_section'),
            self::MENU_SLUG
        );

        // Add settings fields.
        add_settings_field(
            'inr99_wl_api_endpoint',
            __('API Endpoint', 'inr99-white-label-launcher'),
            array($this, 'render_api_endpoint_field'),
            self::MENU_SLUG,
            'inr99_wl_api_section'
        );

        add_settings_field(
            'inr99_wl_api_key',
            __('API Key', 'inr99-white-label-launcher'),
            array($this, 'render_api_key_field'),
            self::MENU_SLUG,
            'inr99_wl_api_section'
        );

        add_settings_field(
            'inr99_wl_environment',
            __('Environment', 'inr99-white-label-launcher'),
            array($this, 'render_environment_field'),
            self::MENU_SLUG,
            'inr99_wl_api_section'
        );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     * @return void
     * @since 1.0.0
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'inr99-white-label') === false) {
            return;
        }

        wp_enqueue_style(
            'inr99-white-label-admin',
            INR99_WHITE_LABEL_ADMIN_URL . 'css/admin.css',
            array(),
            INR99_WHITE_LABEL_VERSION
        );

        wp_enqueue_script(
            'inr99-white-label-admin',
            INR99_WHITE_LABEL_ADMIN_URL . 'js/admin.js',
            array('jquery'),
            INR99_WHITE_LABEL_VERSION,
            true
        );

        wp_localize_script('inr99-white-label-admin', 'inr99WLAdmin', array(
            'nonce' => wp_create_nonce('inr99_wl_admin_nonce'),
            'i18n' => array(
                'testing' => __('Testing connection...', 'inr99-white-label-launcher'),
                'success' => __('Connection successful!', 'inr99-white-label-launcher'),
                'error' => __('Connection failed:', 'inr99-white-label-launcher'),
                'confirmReset' => __('Are you sure you want to reset the registration? This cannot be undone.', 'inr99-white-label-launcher'),
            ),
        ));
    }

    /**
     * Render settings page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_settings_page() {
        ?>
        <div class="wrap inr99-wl-admin-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php
            // Show admin notices.
            settings_errors('inr99_wl_api_key');
            settings_errors('inr99_wl_api_endpoint');
            ?>

            <form method="post" action="options.php">
                <?php
                settings_fields(self::OPTION_GROUP);
                do_settings_sections(self::MENU_SLUG);
                submit_button(__('Save Settings', 'inr99-white-label-launcher'));
                ?>
            </form>

            <div class="inr99-wl-connection-test">
                <hr>
                <h2><?php esc_html_e('Connection Test', 'inr99-white-label-launcher'); ?></h2>
                <p><?php esc_html_e('Test your API connection to ensure everything is configured correctly.', 'inr99-white-label-launcher'); ?></p>
                <button type="button" class="button button-secondary" id="inr99-wl-test-connection">
                    <?php esc_html_e('Test Connection', 'inr99-white-label-launcher'); ?>
                </button>
                <span id="inr99-wl-test-result"></span>
            </div>
        </div>
        <?php
    }

    /**
     * Render status page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_status_page() {
        $institute_id = get_option('inr99_wl_institute_id', '');
        $status = get_option('inr99_wl_provisioning_status', 'none');
        $dashboard_url = get_option('inr99_wl_dashboard_url', '');
        $api_endpoint = get_option('inr99_wl_api_endpoint', '');
        $is_configured = !empty($api_endpoint);

        ?>
        <div class="wrap inr99-wl-admin-wrap">
            <h1><?php esc_html_e('White-Label Status', 'inr99-white-label-launcher'); ?></h1>

            <?php if (!$is_configured) : ?>
                <div class="notice notice-warning">
                    <p><?php esc_html_e('Please configure your API settings first.', 'inr99-white-label-launcher'); ?></p>
                </div>
            <?php else : ?>
                <div class="inr99-wl-status-cards">
                    <div class="inr99-wl-status-card">
                        <h3><?php esc_html_e('Registration Status', 'inr99-white-label-launcher'); ?></h3>
                        <div class="inr99-wl-status-value inr99-wl-status-<?php echo esc_attr($status); ?>">
                            <?php
                            $status_labels = array(
                                'none' => __('Not Registered', 'inr99-white-label-launcher'),
                                'provisioning' => __('Provisioning', 'inr99-white-label-launcher'),
                                'active' => __('Active', 'inr99-white-label-launcher'),
                                'failed' => __('Failed', 'inr99-white-label-launcher'),
                            );
                            echo esc_html($status_labels[$status] ?? __('Unknown', 'inr99-white-label-launcher'));
                            ?>
                        </div>
                    </div>

                    <?php if (!empty($institute_id)) : ?>
                        <div class="inr99-wl-status-card">
                            <h3><?php esc_html_e('Institute ID', 'inr99-white-label-launcher'); ?></h3>
                            <div class="inr99-wl-status-value">
                                <code><?php echo esc_html($institute_id); ?></code>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($dashboard_url) && $status === 'active') : ?>
                        <div class="inr99-wl-status-card">
                            <h3><?php esc_html_e('Dashboard URL', 'inr99-white-label-launcher'); ?></h3>
                            <div class="inr99-wl-status-value">
                                <a href="<?php echo esc_url($dashboard_url); ?>" target="_blank">
                                    <?php echo esc_html($dashboard_url); ?>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($status === 'active' && !empty($dashboard_url)) : ?>
                    <div class="inr99-wl-actions">
                        <a href="<?php echo esc_url($dashboard_url); ?>" class="button button-primary" target="_blank">
                            <?php esc_html_e('Open Control Panel', 'inr99-white-label-launcher'); ?>
                        </a>
                    </div>
                <?php endif; ?>

                <div class="inr99-wl-reset-section">
                    <hr>
                    <h2><?php esc_html_e('Reset Registration', 'inr99-white-label-launcher'); ?></h2>
                    <p><?php esc_html_e('Reset your white-label registration to start over. This will remove all stored institute data.', 'inr99-white-label-launcher'); ?></p>
                    <button type="button" class="button button-link-delete" id="inr99-wl-reset-registration">
                        <?php esc_html_e('Reset Registration', 'inr99-white-label-launcher'); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render API section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_section() {
        echo '<p>' . esc_html__('Enter your INR99 API credentials to enable white-label functionality.', 'inr99-white-label-launcher') . '</p>';
        echo '<p>' . sprintf(
            esc_html__('You can find your API credentials in your %sINR99 Dashboard%s.', 'inr99-white-label-launcher'),
            '<a href="https://inr99.academy/dashboard" target="_blank">',
            '</a>'
        ) . '</p>';
    }

    /**
     * Render API endpoint field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_endpoint_field() {
        $value = get_option('inr99_wl_api_endpoint', 'https://api.inr99.academy/v1');
        ?>
        <input type="url" name="inr99_wl_api_endpoint" value="<?php echo esc_attr($value); ?>" class="regular-text" placeholder="https://api.inr99.academy/v1">
        <p class="description"><?php esc_html_e('The API endpoint URL for your INR99 account.', 'inr99-white-label-launcher'); ?></p>
        <?php
    }

    /**
     * Render API key field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_key_field() {
        $value = get_option('inr99_wl_api_key', '');
        ?>
        <input type="password" name="inr99_wl_api_key" value="<?php echo esc_attr($value); ?>" class="regular-text" autocomplete="off">
        <p class="description"><?php esc_html_e('Your API key for authenticating with the INR99 backend.', 'inr99-white-label-launcher'); ?></p>
        <?php
    }

    /**
     * Render environment field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_environment_field() {
        $value = get_option('inr99_wl_environment', 'production');
        ?>
        <select name="inr99_wl_environment">
            <option value="production" <?php selected($value, 'production'); ?>>
                <?php esc_html_e('Production', 'inr99-white-label-launcher'); ?>
            </option>
            <option value="staging" <?php selected($value, 'staging'); ?>>
                <?php esc_html_e('Staging', 'inr99-white-label-launcher'); ?>
            </option>
        </select>
        <p class="description"><?php esc_html_e('Select your API environment.', 'inr99-white-label-launcher'); ?></p>
        <?php
    }
}
