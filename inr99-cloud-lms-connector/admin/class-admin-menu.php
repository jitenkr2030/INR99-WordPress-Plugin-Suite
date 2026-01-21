<?php
/**
 * INR99 LMS Connector - Admin Menu Handler
 * 
 * Handles all admin menu registrations and page routing
 */

namespace INR99\LMSConnector\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Admin_Menu
 * 
 * Manages admin menu items and page registration
 */
class Admin_Menu {

    /**
     * Settings page slug
     */
    const PAGE_SLUG = 'inr99-lms-settings';

    /**
     * Menu slug for courses sync
     */
    const SYNC_PAGE_SLUG = 'inr99-lms-sync';

    /**
     * Menu slug for logs
     */
    const LOGS_PAGE_SLUG = 'inr99-lms-logs';

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'register_menus']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Register admin menus
     */
    public function register_menus() {
        // Main menu item with settings
        add_menu_page(
            __('INR99 LMS', 'inr99-lms-connector'),
            __('INR99 LMS', 'inr99-lms-connector'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_settings_page'],
            'dashicons-inr99-lms-icon',
            30
        );

        // Settings submenu
        add_submenu_page(
            self::PAGE_SLUG,
            __('Settings', 'inr99-lms-connector'),
            __('Settings', 'inr99-lms-connector'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_settings_page']
        );

        // Sync courses submenu
        add_submenu_page(
            self::PAGE_SLUG,
            __('Sync Courses', 'inr99-lms-connector'),
            __('Sync Courses', 'inr99-lms-connector'),
            'manage_options',
            self::SYNC_PAGE_SLUG,
            [$this, 'render_sync_page']
        );

        // Logs submenu
        add_submenu_page(
            self::PAGE_SLUG,
            __('Debug Logs', 'inr99-lms-connector'),
            __('Debug Logs', 'inr99-lms-connector'),
            'manage_options',
            self::LOGS_PAGE_SLUG,
            [$this, 'render_logs_page']
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        // Register main settings
        register_setting('inr99_lms_settings_group', 'inr99_api_base_url');
        register_setting('inr99_lms_settings_group', 'inr99_api_key');
        register_setting('inr99_lms_settings_group', 'inr99_api_secret');
        register_setting('inr99_lms_settings_group', 'inr99_site_id');
        
        // Display settings
        register_setting('inr99_lms_settings_group', 'inr99_courses_page_id');
        register_setting('inr99_lms_settings_group', 'inr99_currency_symbol');
        register_setting('inr99_lms_settings_group', 'inr99_date_format');
        
        // Feature toggles
        register_setting('inr99_lms_settings_group', 'inr99_enable_sso');
        register_setting('inr99_lms_settings_group', 'inr99_enable_webhooks');
        register_setting('inr99_lms_settings_group', 'inr99_enable_caching');
        register_setting('inr99_lms_settings_group', 'inr99_cache_duration');
        
        // Branding settings
        register_setting('inr99_lms_settings_group', 'inr99_brand_name');
        register_setting('inr99_lms_settings_group', 'inr99_primary_color');
        register_setting('inr99_lms_settings_group', 'inr99_secondary_color');
    }

    /**
     * Render the main settings page
     */
    public function render_settings_page() {
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Get active tab
        $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'general';
        
        ?>
        <div class="wrap inr99-admin-wrap">
            <h1 class="inr99-admin-title">
                <?php esc_html_e('INR99 LMS Connector', 'inr99-lms-connector'); ?>
                <span class="version"><?php echo esc_html(INR99_LMS_VERSION); ?></span>
            </h1>
            
            <?php $this->render_navigation_tabs($active_tab); ?>
            
            <form method="post" action="options.php" class="inr99-settings-form">
                <?php settings_fields('inr99_lms_settings_group'); ?>
                
                <div class="inr99-settings-container">
                    <?php
                    switch ($active_tab) {
                        case 'general':
                            $this->render_general_settings();
                            break;
                        case 'display':
                            $this->render_display_settings();
                            break;
                        case 'features':
                            $this->render_feature_settings();
                            break;
                        case 'branding':
                            $this->render_branding_settings();
                            break;
                        case 'api':
                            $this->render_api_status();
                            break;
                        default:
                            $this->render_general_settings();
                            break;
                    }
                    ?>
                </div>
                
                <?php submit_button(__('Save Settings', 'inr99-lms-connector')); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render navigation tabs
     *
     * @param string $active_tab Current active tab
     */
    private function render_navigation_tabs($active_tab) {
        $tabs = [
            'general' => __('General', 'inr99-lms-connector'),
            'display' => __('Display', 'inr99-lms-connector'),
            'features' => __('Features', 'inr99-lms-connector'),
            'branding' => __('Branding', 'inr99-lms-connector'),
            'api' => __('API Status', 'inr99-lms-connector'),
        ];
        
        ?>
        <nav class="inr99-nav-tabs">
            <?php foreach ($tabs as $tab => $label): ?>
                <a href="?page=<?php echo self::PAGE_SLUG; ?>&tab=<?php echo esc_attr($tab); ?>" 
                   class="inr99-nav-tab <?php echo $active_tab === $tab ? 'active' : ''; ?>">
                    <?php echo esc_html($label); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php
    }

    /**
     * Render general settings
     */
    private function render_general_settings() {
        ?>
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('API Configuration', 'inr99-lms-connector'); ?></h2>
            <p class="description"><?php esc_html_e('Enter your INR99 Academy API credentials to connect your WordPress site.', 'inr99-lms-connector'); ?></p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="inr99_api_base_url"><?php esc_html_e('API Base URL', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="url" id="inr99_api_base_url" name="inr99_api_base_url" 
                               value="<?php echo esc_attr(get_option('inr99_api_base_url', '')); ?>"
                               class="regular-text" placeholder="https://api.inr99.com/v1">
                        <p class="description"><?php esc_html_e('The base URL for the INR99 API.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="inr99_api_key"><?php esc_html_e('API Key', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="inr99_api_key" name="inr99_api_key" 
                               value="<?php echo esc_attr(get_option('inr99_api_key', '')); ?>"
                               class="regular-text">
                        <p class="description"><?php esc_html_e('Your INR99 API key for authentication.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="inr99_api_secret"><?php esc_html_e('API Secret', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="password" id="inr99_api_secret" name="inr99_api_secret" 
                               value="<?php echo esc_attr(get_option('inr99_api_secret', '')); ?>"
                               class="regular-text">
                        <p class="description"><?php esc_html_e('Your INR99 API secret for request signing.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="inr99_site_id"><?php esc_html_e('Site ID', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="inr99_site_id" name="inr99_site_id" 
                               value="<?php echo esc_attr(get_option('inr99_site_id', '')); ?>"
                               class="regular-text">
                        <p class="description"><?php esc_html_e('Your unique site identifier from INR99.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Page Configuration', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="inr99_courses_page_id"><?php esc_html_e('Courses Page', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <?php
                        wp_dropdown_pages([
                            'name' => 'inr99_courses_page_id',
                            'selected' => get_option('inr99_courses_page_id', 0),
                            'show_option_none' => __('Select a page', 'inr99-lms-connector'),
                            'option_none_value' => 0,
                        ]);
                        ?>
                        <p class="description"><?php esc_html_e('The page where courses will be listed.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Render display settings
     */
    private function render_display_settings() {
        ?>
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Currency & Display', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="inr99_currency_symbol"><?php esc_html_e('Currency Symbol', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="inr99_currency_symbol" name="inr99_currency_symbol" 
                               value="<?php echo esc_attr(get_option('inr99_currency_symbol', '₹')); ?>"
                               class="regular-text" placeholder="₹">
                        <p class="description"><?php esc_html_e('Currency symbol to display for course prices.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="inr99_date_format"><?php esc_html_e('Date Format', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <select id="inr99_date_format" name="inr99_date_format">
                            <option value="default" <?php selected(get_option('inr99_date_format', 'default'), 'default'); ?>>
                                <?php esc_html_e('WordPress Default', 'inr99-lms-connector'); ?>
                            </option>
                            <option value="d/m/Y" <?php selected(get_option('inr99_date_format'), 'd/m/Y'); ?>>
                                DD/MM/YYYY
                            </option>
                            <option value="m/d/Y" <?php selected(get_option('inr99_date_format'), 'm/d/Y'); ?>>
                                MM/DD/YYYY
                            </option>
                            <option value="Y-m-d" <?php selected(get_option('inr99_date_format'), 'Y-m-d'); ?>>
                                YYYY-MM-DD
                            </option>
                        </select>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Course Display Options', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Default Layout', 'inr99-lms-connector'); ?></th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text"><?php esc_html_e('Default Course Layout', 'inr99-lms-connector'); ?></legend>
                            <label>
                                <input type="radio" name="inr99_default_layout" value="grid" 
                                       <?php checked(get_option('inr99_default_layout', 'grid'), 'grid'); ?>>
                                <?php esc_html_e('Grid View', 'inr99-lms-connector'); ?>
                            </label><br>
                            <label>
                                <input type="radio" name="inr99_default_layout" value="list" 
                                       <?php checked(get_option('inr99_default_layout'), 'list'); ?>>
                                <?php esc_html_e('List View', 'inr99-lms-connector'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Course Card Fields', 'inr99-lms-connector'); ?></th>
                    <td>
                        <fieldset>
                            <label>
                                <input type="checkbox" name="inr99_show_instructor" value="1" 
                                       <?php checked(get_option('inr99_show_instructor', 1), 1); ?>>
                                <?php esc_html_e('Show Instructor Name', 'inr99-lms-connector'); ?>
                            </label><br>
                            <label>
                                <input type="checkbox" name="inr99_show_rating" value="1" 
                                       <?php checked(get_option('inr99_show_rating', 1), 1); ?>>
                                <?php esc_html_e('Show Course Rating', 'inr99-lms-connector'); ?>
                            </label><br>
                            <label>
                                <input type="checkbox" name="inr99_show_students" value="1" 
                                       <?php checked(get_option('inr99_show_students', 1), 1); ?>>
                                <?php esc_html_e('Show Students Count', 'inr99-lms-connector'); ?>
                            </label><br>
                            <label>
                                <input type="checkbox" name="inr99_show_duration" value="1" 
                                       <?php checked(get_option('inr99_show_duration', 1), 1); ?>>
                                <?php esc_html_e('Show Course Duration', 'inr99-lms-connector'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Render feature settings
     */
    private function render_feature_settings() {
        ?>
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Feature Toggles', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Single Sign-On (SSO)', 'inr99-lms-connector'); ?></th>
                    <td>
                        <label class="inr99-toggle">
                            <input type="checkbox" name="inr99_enable_sso" value="1" 
                                   <?php checked(get_option('inr99_enable_sso', 1), 1); ?>>
                            <span class="inr99-toggle-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('Enable automatic login when users access INR99 content.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Webhooks', 'inr99-lms-connector'); ?></th>
                    <td>
                        <label class="inr99-toggle">
                            <input type="checkbox" name="inr99_enable_webhooks" value="1" 
                                   <?php checked(get_option('inr99_enable_webhooks', 1), 1); ?>>
                            <span class="inr99-toggle-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('Enable webhook handlers for real-time updates from INR99.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Caching', 'inr99-lms-connector'); ?></th>
                    <td>
                        <label class="inr99-toggle">
                            <input type="checkbox" name="inr99_enable_caching" value="1" 
                                   <?php checked(get_option('inr99_enable_caching', 1), 1); ?>>
                            <span class="inr99-toggle-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('Enable API response caching for better performance.', 'inr99-lms-connector'); ?></p>
                        
                        <div class="inr99-sub-setting" style="margin-top: 10px;">
                            <label for="inr99_cache_duration"><?php esc_html_e('Cache Duration (seconds)', 'inr99-lms-connector'); ?></label>
                            <input type="number" id="inr99_cache_duration" name="inr99_cache_duration" 
                                   value="<?php echo esc_attr(get_option('inr99_cache_duration', 3600)); ?>"
                                   min="60" max="86400" step="60">
                        </div>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Sync Options', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Auto-sync Courses', 'inr99-lms-connector'); ?></th>
                    <td>
                        <label class="inr99-toggle">
                            <input type="checkbox" name="inr99_auto_sync" value="1" 
                                   <?php checked(get_option('inr99_auto_sync', 0), 1); ?>>
                            <span class="inr99-toggle-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('Automatically sync course data when webhooks are received.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Sync Instructors', 'inr99-lms-connector'); ?></th>
                    <td>
                        <label class="inr99-toggle">
                            <input type="checkbox" name="inr99_sync_instructors" value="1" 
                                   <?php checked(get_option('inr99_sync_instructors', 1), 1); ?>>
                            <span class="inr99-toggle-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e('Sync instructor profiles along with courses.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Render branding settings
     */
    private function render_branding_settings() {
        $primary_color = get_option('inr99_primary_color', '#2563eb');
        $secondary_color = get_option('inr99_secondary_color', '#1e40af');
        
        ?>
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Brand Customization', 'inr99-lms-connector'); ?></h2>
            <p class="description"><?php esc_html_e('Customize the appearance of INR99 elements on your site.', 'inr99-lms-connector'); ?></p>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="inr99_brand_name"><?php esc_html_e('Brand Name', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="inr99_brand_name" name="inr99_brand_name" 
                               value="<?php echo esc_attr(get_option('inr99_brand_name', 'INR99 Academy')); ?>"
                               class="regular-text">
                        <p class="description"><?php esc_html_e('Brand name displayed in login/register forms.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="inr99_primary_color"><?php esc_html_e('Primary Color', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="color" id="inr99_primary_color" name="inr99_primary_color" 
                               value="<?php echo esc_attr($primary_color); ?>">
                        <span class="color-value"><?php echo esc_html($primary_color); ?></span>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="inr99_secondary_color"><?php esc_html_e('Secondary Color', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <input type="color" id="inr99_secondary_color" name="inr99_secondary_color" 
                               value="<?php echo esc_attr($secondary_color); ?>">
                        <span class="color-value"><?php echo esc_html($secondary_color); ?></span>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Custom CSS', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="inr99_custom_css"><?php esc_html_e('Additional CSS', 'inr99-lms-connector'); ?></label>
                    </th>
                    <td>
                        <textarea id="inr99_custom_css" name="inr99_custom_css" rows="10" class="large-text code"><?php echo esc_textarea(get_option('inr99_custom_css', '')); ?></textarea>
                        <p class="description"><?php esc_html_e('Add custom CSS to override or extend plugin styles.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Render API status section
     */
    private function render_api_status() {
        ?>
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('API Connection Status', 'inr99-lms-connector'); ?></h2>
            <div id="inr99-api-status">
                <?php $this->check_api_status(); ?>
            </div>
        </div>
        
        <div class="inr99-settings-section">
            <h2><?php esc_html_e('Quick Actions', 'inr99-lms-connector'); ?></h2>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Clear Cache', 'inr99-lms-connector'); ?></th>
                    <td>
                        <button type="button" id="inr99-clear-cache" class="button button-secondary">
                            <?php esc_html_e('Clear All Cached Data', 'inr99-lms-connector'); ?>
                        </button>
                        <p class="description"><?php esc_html_e('Clear all cached API responses.', 'inr99-lms-connector'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Test Connection', 'inr99-lms-connector'); ?></th>
                    <td>
                        <button type="button" id="inr99-test-connection" class="button button-secondary">
                            <?php esc_html_e('Test API Connection', 'inr99-lms-connector'); ?>
                        </button>
                        <span id="inr99-connection-result"></span>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * Check and display API status
     */
    private function check_api_status() {
        $api_base_url = get_option('inr99_api_base_url', '');
        $api_key = get_option('inr99_api_key', '');
        
        if (empty($api_base_url) || empty($api_key)) {
            echo '<div class="inr99-status inr99-status-warning">';
            echo '<span class="inr99-status-icon">⚠️</span>';
            echo '<div class="inr99-status-info">';
            echo '<h4>' . esc_html__('API Not Configured', 'inr99-lms-connector') . '</h4>';
            echo '<p>' . esc_html__('Please configure your API credentials to connect to INR99.', 'inr99-lms-connector') . '</p>';
            echo '</div>';
            echo '</div>';
            return;
        }
        
        echo '<div class="inr99-status inr99-status-success">';
        echo '<span class="inr99-status-icon">✓</span>';
        echo '<div class="inr99-status-info">';
        echo '<h4>' . esc_html__('API Configured', 'inr99-lms-connector') . '</h4>';
        echo '<p>' . esc_html__('API credentials are configured.', 'inr99-lms-connector') . '</p>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render sync page
     */
    public function render_sync_page() {
        ?>
        <div class="wrap inr99-admin-wrap">
            <h1><?php esc_html_e('Sync Courses', 'inr99-lms-connector'); ?></h1>
            
            <div class="inr99-sync-container">
                <div class="inr99-sync-info">
                    <h2><?php esc_html_e('Manual Course Sync', 'inr99-lms-connector'); ?></h2>
                    <p><?php esc_html_e('Manually sync courses from INR99 to update your WordPress site.', 'inr99-lms-connector'); ?></p>
                </div>
                
                <div class="inr99-sync-actions">
                    <button type="button" id="inr99-sync-courses" class="button button-primary button-large">
                        <?php esc_html_e('Sync All Courses', 'inr99-lms-connector'); ?>
                    </button>
                    <button type="button" id="inr99-sync-instructors" class="button button-secondary button-large">
                        <?php esc_html_e('Sync Instructors', 'inr99-lms-connector'); ?>
                    </button>
                </div>
                
                <div id="inr99-sync-progress" class="inr99-sync-progress" style="display: none;">
                    <div class="inr99-progress-bar">
                        <div class="inr99-progress-fill" style="width: 0%"></div>
                    </div>
                    <p class="inr99-progress-text"><?php esc_html_e('Syncing...', 'inr99-lms-connector'); ?></p>
                </div>
                
                <div id="inr99-sync-log" class="inr99-sync-log" style="display: none;">
                    <h3><?php esc_html_e('Sync Log', 'inr99-lms-connector'); ?></h3>
                    <ul id="inr99-sync-log-list"></ul>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render logs page
     */
    public function render_logs_page() {
        $logs_dir = INR99_LMS_PLUGIN_DIR . 'logs';
        $log_file = $logs_dir . '/debug.log';
        
        $logs = [];
        if (file_exists($log_file)) {
            $logs = array_slice(file($log_file), -100); // Last 100 lines
            $logs = array_reverse($logs);
        }
        
        ?>
        <div class="wrap inr99-admin-wrap">
            <h1><?php esc_html_e('Debug Logs', 'inr99-lms-connector'); ?></h1>
            
            <div class="inr99-logs-container">
                <div class="inr99-logs-header">
                    <button type="button" id="inr99-clear-logs" class="button button-secondary">
                        <?php esc_html_e('Clear Logs', 'inr99-lms-connector'); ?>
                    </button>
                    <button type="button" id="inr99-refresh-logs" class="button button-secondary">
                        <?php esc_html_e('Refresh', 'inr99-lms-connector'); ?>
                    </button>
                </div>
                
                <div class="inr99-logs-content">
                    <?php if (empty($logs)): ?>
                        <p class="inr99-no-logs"><?php esc_html_e('No logs available.', 'inr99-lms-connector'); ?></p>
                    <?php else: ?>
                        <table class="inr99-logs-table widefat">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Date', 'inr99-lms-connector'); ?></th>
                                    <th><?php esc_html_e('Type', 'inr99-lms-connector'); ?></th>
                                    <th><?php esc_html_e('Message', 'inr99-lms-connector'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <?php
                                    $log = trim($log);
                                    if (empty($log)) continue;
                                    
                                    // Parse log line
                                    preg_match('/\[(.*?)\] (.*?): (.*)/', $log, $matches);
                                    if ($matches) {
                                        $date = $matches[1];
                                        $type = $matches[2];
                                        $message = $matches[3];
                                        $type_class = strtolower($type);
                                    } else {
                                        $date = date_i18n('Y-m-d H:i:s');
                                        $type = 'INFO';
                                        $message = $log;
                                        $type_class = 'info';
                                    }
                                    ?>
                                    <tr class="inr99-log-row inr99-log-<?php echo esc_attr($type_class); ?>">
                                        <td><?php echo esc_html($date); ?></td>
                                        <td><span class="inr99-log-type"><?php echo esc_html($type); ?></span></td>
                                        <td><?php echo esc_html($message); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
