<?php
/**
 * INR99 Live Class Connector
 *
 * Run live classes and show recordings on WordPress using INR99 live infrastructure
 *
 * @package INR99\LiveClassConnector
 * @author INR99 Technologies
 * @license GPL v2 or later
 * @version 1.0.0
 *
 * Text Domain: inr99-live-class-connector
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Plugin version.
define('INR99_LIVE_CLASS_VERSION', '1.0.0');

// Plugin paths.
define('INR99_LIVE_CLASS_FILE', __FILE__);
define('INR99_LIVE_CLASS_PATH', plugin_dir_path(__FILE__));
define('INR99_LIVE_CLASS_URL', plugin_dir_url(__FILE__));
define('INR99_LIVE_CLASS_BASENAME', plugin_basename(__FILE__));

// Admin paths.
define('INR99_LIVE_CLASS_ADMIN_PATH', INR99_LIVE_CLASS_PATH . 'admin/');
define('INR99_LIVE_CLASS_ADMIN_URL', INR99_LIVE_CLASS_URL . 'admin/');

// Includes paths.
define('INR99_LIVE_CLASS_INCLUDES_PATH', INR99_LIVE_CLASS_PATH . 'includes/');

// Shortcodes paths.
define('INR99_LIVE_CLASS_SHORTCODES_PATH', INR99_LIVE_CLASS_PATH . 'shortcodes/');

// Assets paths.
define('INR99_LIVE_CLASS_ASSETS_PATH', INR99_LIVE_CLASS_PATH . 'assets/');
define('INR99_LIVE_CLASS_ASSETS_URL', INR99_LIVE_CLASS_URL . 'assets/');

/**
 * Main Plugin Class
 *
 * Initializes the INR99 Live Class Connector plugin.
 *
 * @package INR99\LiveClassConnector
 * @since 1.0.0
 */
class INR99_Live_Class_Connector {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_Live_Class_Connector|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_Live_Class_Connector The singleton instance.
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
     * Initializes the plugin by loading dependencies and setting up hooks.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
        $this->init_shortcodes();
    }

    /**
     * Load plugin dependencies.
     *
     * Includes all necessary class files.
     *
     * @return void
     * @since 1.0.0
     */
    private function load_dependencies() {
        // Load includes.
        require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'class-api-client.php';
        require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'class-schedule-manager.php';
        require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'class-session-manager.php';
        require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'index.php';

        // Load admin.
        if (is_admin()) {
            require_once INR99_LIVE_CLASS_ADMIN_PATH . 'class-admin-menu.php';
            require_once INR99_LIVE_CLASS_ADMIN_PATH . 'index.php';
        }

        // Load shortcodes.
        require_once INR99_LIVE_CLASS_SHORTCODES_PATH . 'class-shortcode-live.php';
        require_once INR99_LIVE_CLASS_SHORTCODES_PATH . 'class-shortcode-join.php';
        require_once INR99_LIVE_CLASS_SHORTCODES_PATH . 'class-shortcode-recordings.php';
        require_once INR99_LIVE_CLASS_SHORTCODES_PATH . 'index.php';
    }

    /**
     * Initialize shortcodes.
     *
     * Instantiates shortcode classes to register them with WordPress.
     *
     * @return void
     * @since 1.0.0
     */
    private function init_shortcodes() {
        new INR99_Shortcode_Live();
        new INR99_Shortcode_Join();
        new INR99_Shortcode_Recordings();
    }

    /**
     * Initialize WordPress hooks.
     *
     * @return void
     * @since 1.0.0
     */
    private function init_hooks() {
        // Plugin lifecycle hooks.
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Localization.
        add_action('plugins_loaded', array($this, 'load_textdomain'));

        // Frontend assets.
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

        // AJAX handlers.
        add_action('wp_ajax_inr99_load_recordings', array($this, 'ajax_load_recordings'));
        add_action('wp_ajax_nopriv_inr99_load_recordings', array($this, 'ajax_load_recordings'));
        add_action('wp_ajax_inr99_save_reminder', array($this, 'ajax_save_reminder'));
        add_action('wp_ajax_nopriv_inr99_save_reminder', array($this, 'ajax_save_reminder'));
        add_action('wp_ajax_inr99_get_session_details', array($this, 'ajax_get_session_details'));
        add_action('wp_ajax_nopriv_inr99_get_session_details', array($this, 'ajax_get_session_details'));

        // Add settings link on plugins page.
        add_filter('plugin_action_links_' . INR99_LIVE_CLASS_BASENAME, array($this, 'add_settings_link'));

        // Add meta links on plugins page.
        add_filter('plugin_row_meta', array($this, 'add_plugin_meta_links'), 10, 2);
    }

    /**
     * Enqueue frontend assets.
     *
     * Registers and enqueues CSS and JavaScript for frontend display.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_frontend_assets() {
        // Register and enqueue frontend CSS.
        wp_register_style(
            'inr99-live-class-connector',
            INR99_LIVE_CLASS_ASSETS_URL . 'frontend.css',
            array(),
            INR99_LIVE_CLASS_VERSION
        );
        wp_enqueue_style('inr99-live-class-connector');

        // Register and enqueue frontend JavaScript.
        wp_register_script(
            'inr99-live-class-connector',
            INR99_LIVE_CLASS_ASSETS_URL . 'frontend.js',
            array('jquery'),
            INR99_LIVE_CLASS_VERSION,
            true
        );

        // Localize script with AJAX URL and other data.
        wp_localize_script('inr99-live-class-connector', 'inr99Frontend', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('inr99_live_class_nonce'),
            'i18n' => array(
                'loading' => __('Loading...', 'inr99-live-class-connector'),
                'loadMore' => __('Load More Recordings', 'inr99-live-class-connector'),
                'noRecordings' => __('No recordings found', 'inr99-live-class-connector'),
                'error' => __('An error occurred. Please try again.', 'inr99-live-class-connector'),
            ),
        ));

        wp_enqueue_script('inr99-live-class-connector');
    }

    /**
     * AJAX handler for loading recordings.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_load_recordings() {
        // Verify nonce.
        if (!isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'inr99_live_class_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-live-class-connector')));
        }

        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 12;
        $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
        $orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'date';
        $order = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';
        $search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
        $category = isset($_GET['category']) ? sanitize_text_field($_GET['category']) : '';

        // Build query arguments.
        $args = array(
            'limit' => $limit,
            'offset' => $offset,
            'orderby' => $orderby,
            'order' => $order,
        );

        if (!empty($search)) {
            $args['search'] = $search;
        }

        if (!empty($category)) {
            $args['category'] = $category;
        }

        // Fetch recordings from API.
        $api_client = INR99_API_Client::get_instance();
        $response = $api_client->get('/api/public/live/recordings', $args);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        // Render recordings HTML.
        ob_start();
        $atts = array(
            'limit' => $limit,
            'offset' => $offset,
            'orderby' => $orderby,
            'order' => $order,
            'show_filters' => 'no',
            'show_pagination' => 'no',
        );

        if (!empty($response['items']) && is_array($response['items'])) {
            foreach ($response['items'] as $recording) {
                include INR99_LIVE_CLASS_SHORTCODES_PATH . 'partials/recording-card.php';
            }
        } else {
            echo '<div class="inr99-empty-state">';
            echo '<div class="inr99-empty-icon">';
            echo '<svg width="64" height="64" viewBox="0 0 64 64" fill="currentColor">';
            echo '<path d="M32 4C16.536 4 4 16.536 4 32s12.536 28 28 28 28-12.536 28-28S47.464 4 32 4zm-6 40V20l22 12-22 12z"/>';
            echo '</svg>';
            echo '</div>';
            echo '<h3 class="inr99-empty-title">' . esc_html__('No Recordings Found', 'inr99-live-class-connector') . '</h3>';
            echo '<p class="inr99-empty-message">' . esc_html__('There are no recordings available matching your criteria.', 'inr99-live-class-connector') . '</p>';
            echo '</div>';
        }

        $html = ob_get_clean();

        // Render pagination HTML.
        ob_start();
        $total = isset($response['total']) ? intval($response['total']) : 0;
        $pagination_type = 'load_more';

        if ($total > $limit) {
            $next_offset = $offset + $limit;

            if ('load_more' === $pagination_type) {
                if ($next_offset < $total) {
                    echo '<button type="button" class="inr99-load-more-btn" data-offset="' . $next_offset . '">';
                    echo esc_html__('Load More Recordings', 'inr99-live-class-connector');
                    echo '<span class="inr99-loading-spinner"></span>';
                    echo '</button>';
                }
            }

            echo '<p class="inr99-pagination-info">';
            $start_num = $offset + 1;
            $end_num = min($offset + $limit, $total);
            echo sprintf(
                __('Showing %1$d-%2$d of %3$d recordings', 'inr99-live-class-connector'),
                $start_num, $end_num, $total
            );
            echo '</p>';
        }

        $pagination = ob_get_clean();

        wp_send_json_success(array(
            'html' => $html,
            'pagination' => $pagination,
            'total' => $total,
        ));
    }

    /**
     * AJAX handler for saving reminder settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_save_reminder() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_live_class_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-live-class-connector')));
        }

        // Check if user is logged in.
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('You must be logged in to set reminders.', 'inr99-live-class-connector')));
        }

        $session_id = isset($_POST['session_id']) ? intval($_POST['session_id']) : 0;
        $email_reminder = isset($_POST['email_reminder']) ? intval($_POST['email_reminder']) : 0;
        $browser_reminder = isset($_POST['browser_reminder']) ? intval($_POST['browser_reminder']) : 0;

        if (empty($session_id)) {
            wp_send_json_error(array('message' => __('Invalid session ID.', 'inr99-live-class-connector')));
        }

        // Save reminder settings via API.
        $api_client = INR99_API_Client::get_instance();
        $response = $api_client->post('/api/public/live/reminder', array(
            'session_id' => $session_id,
            'email_reminder' => $email_reminder,
            'browser_reminder' => $browser_reminder,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Reminder settings saved successfully.', 'inr99-live-class-connector')));
    }

    /**
     * AJAX handler for getting session details.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_get_session_details() {
        // Verify nonce.
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'inr99_live_class_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'inr99-live-class-connector')));
        }

        $session_id = isset($_POST['session_id']) ? intval($_POST['session_id']) : 0;

        if (empty($session_id)) {
            wp_send_json_error(array('message' => __('Invalid session ID.', 'inr99-live-class-connector')));
        }

        // Fetch session details from API.
        $api_client = INR99_API_Client::get_instance();
        $response = $api_client->get('/api/public/live/sessions/' . $session_id);

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
        }

        wp_send_json_success($response);
    }

    /**
     * Get upgrade URL.
     *
     * Returns the URL for upgrading to premium features.
     *
     * @return string Upgrade URL.
     * @since 1.0.0
     */
    public function get_upgrade_url() {
        $settings = get_option('inr99_live_settings', array());
        $default_url = 'https://inr99.academy/pricing';

        if (isset($settings['upgrade_url']) && !empty($settings['upgrade_url'])) {
            return $settings['upgrade_url'];
        }

        return $default_url;
    }

    /**
     * Plugin activation handler.
     *
     * @return void
     * @since 1.0.0
     */
    public function activate() {
        // Set default options.
        if (!get_option('inr99_live_api_endpoint')) {
            add_option('inr99_live_api_endpoint', 'https://api.inr99.academy/v1');
        }

        if (!get_option('inr99_live_default_view')) {
            add_option('inr99_live_default_view', 'grid');
        }

        if (!get_option('inr99_live_show_recordings')) {
            add_option('inr99_live_show_recordings', 'yes');
        }

        if (!get_option('inr99_live_enable_chat')) {
            add_option('inr99_live_enable_chat', 'yes');
        }

        if (!get_option('inr99_live_timezone')) {
            add_option('inr99_live_timezone', 'Asia/Kolkata');
        }

        // Schedule cron for schedule sync.
        if (!wp_next_scheduled('inr99_live_sync_schedule')) {
            wp_schedule_event(current_time('timestamp') + 1800, 'hourly', 'inr99_live_sync_schedule');
        }
    }

    /**
     * Plugin deactivation handler.
     *
     * @return void
     * @since 1.0.0
     */
    public function deactivate() {
        wp_clear_scheduled_hook('inr99_live_sync_schedule');
    }

    /**
     * Load plugin textdomain.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain() {
        load_plugin_textdomain('inr99-live-class-connector', false, dirname(INR99_LIVE_CLASS_BASENAME) . '/languages');
    }

    /**
     * Add settings link on plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Modified links.
     * @since 1.0.0
     */
    public function add_settings_link($links) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=inr99-live-class-settings'),
            __('Settings', 'inr99-live-class-connector')
        );

        array_unshift($links, $settings_link);

        return $links;
    }

    /**
     * Add plugin meta links.
     *
     * @param array $links Existing plugin meta links.
     * @param string $file Plugin basename.
     * @return array Modified links.
     * @since 1.0.0
     */
    public function add_plugin_meta_links($links, $file) {
        if ($file === INR99_LIVE_CLASS_BASENAME) {
            $links[] = sprintf(
                '<a href="%s" target="_blank">%s</a>',
                'https://docs.inr99.academy/live-class',
                __('Documentation', 'inr99-live-class-connector')
            );

            $links[] = sprintf(
                '<a href="%s" target="_blank" style="color: #7c3aed; font-weight: 600;">%s</a>',
                'https://inr99.academy/pricing',
                __('Upgrade to Pro', 'inr99-live-class-connector')
            );
        }

        return $links;
    }
}

// Initialize the plugin.
INR99_Live_Class_Connector::get_instance();

// Make the plugin instance available globally for use in shortcodes.
$GLOBALS['inr99_live_class_connector'] = INR99_Live_Class_Connector::get_instance();
