<?php
/**
 * Core Plugin Class
 * 
 * Main entry point that initializes all plugin components including API client,
 * authentication bridge, shortcodes, and admin interfaces.
 * 
 * @package INR99LMS
 * @subpackage Includes
 */

namespace INR99LMS\Includes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_LMS_Core {
    
    /**
     * Singleton instance
     * 
     * @var INR99_LMS_Core
     */
    private static $instance = null;
    
    /**
     * API Client instance
     * 
     * @var INR99_API_Client
     */
    private $api_client;
    
    /**
     * Token Manager instance
     * 
     * @var INR99_Token_Manager
     */
    private $token_manager;
    
    /**
     * Auth Bridge instance
     * 
     * @var INR99_Auth_Bridge
     */
    private $auth_bridge;
    
    /**
     * Cache Manager instance
     * 
     * @var INR99_Cache_Manager
     */
    private $cache_manager;
    
    /**
     * Webhook Handler instance
     * 
     * @var INR99_Webhook_Handler
     */
    private $webhook_handler;
    
    /**
     * Constructor - Private for singleton pattern
     */
    private function __construct() {
        $this->load_dependencies();
        $this->initialize_components();
        $this->register_hooks();
    }
    
    /**
     * Prevent cloning of singleton instance
     */
    private function __clone() {}
    
    /**
     * Prevent unserialization of singleton instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton instance");
    }
    
    /**
     * Get singleton instance
     * 
     * @return INR99_LMS_Core
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load required class files
     */
    private function load_dependencies() {
        require_once INR99_LMS_PLUGIN_DIR . 'includes/class-inr99-api-client.php';
        require_once INR99_LMS_PLUGIN_DIR . 'includes/class-inr99-token-manager.php';
        require_once INR99_LMS_PLUGIN_DIR . 'includes/class-inr99-auth-bridge.php';
        require_once INR99_LMS_PLUGIN_DIR . 'includes/class-inr99-cache-manager.php';
        require_once INR99_LMS_PLUGIN_DIR . 'includes/class-inr99-webhook-handler.php';
        require_once INR99_LMS_PLUGIN_DIR . 'includes/helpers.php';
    }
    
    /**
     * Initialize all component instances
     */
    private function initialize_components() {
        // Initialize token manager first (other components depend on it)
        $this->token_manager = new INR99_Token_Manager();
        
        // Initialize API client with token manager dependency
        $this->api_client = new INR99_API_Client($this->token_manager);
        
        // Initialize other core components
        $this->cache_manager = new INR99_Cache_Manager();
        $this->webhook_handler = new INR99_Webhook_Handler($this->api_client);
        $this->auth_bridge = new INR99_Auth_Bridge($this->api_client, $this->token_manager);
        
        // Initialize shortcodes
        $this->init_shortcodes();
        
        // Initialize Gutenberg blocks
        if (defined('WP_BLOCK_EDITOR_VERSION') || version_compare(get_bloginfo('version'), '5.8', '>=')) {
            $this->init_blocks();
        }
    }
    
    /**
     * Register all WordPress hooks
     */
    private function register_hooks() {
        // Plugin initialization
        add_action('init', [$this, 'load_textdomain']);
        add_action('wp_loaded', [$this, 'handle_webhook_requests']);
        
        // Authentication hooks
        add_action('wp_logout', [$this->auth_bridge, 'handle_logout']);
        add_filter('authenticate', [$this->auth_bridge, 'authenticate_user'], 30, 3);
        
        // Script and style enqueueing
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        
        // AJAX handlers for logged-in users
        add_action('wp_ajax_inr99_enroll_course', [$this->api_client, 'handle_ajax_enrollment']);
        add_action('wp_ajax_nopriv_inr99_enroll_course', [$this->api_client, 'handle_ajax_enrollment']);
        
        // Body class for styling
        add_filter('body_class', [$this, 'add_body_classes']);
        
        // REST API initialization
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }
    
    /**
     * Plugin activation handler
     */
    public function activate() {
        // Set default options
        add_option('inr99_lms_api_key', '');
        add_option('inr99_lms_api_secret', '');
        add_option('inr99_lms_site_id', '');
        add_option('inr99_lms_license_key', '');
        add_option('inr99_lms_cache_ttl', 300);
        add_option('inr99_lms_auto_sync', 1);
        
        // Create database tables if needed
        $this->create_database_tables();
        
        // Flush rewrite rules for custom endpoints
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation handler
     */
    public function deactivate() {
        // Clear all cached data
        $this->cache_manager->clear_all_cache();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin uninstall handler
     */
    public static function uninstall() {
        // Remove all plugin options
        delete_option('inr99_lms_api_key');
        delete_option('inr99_lms_api_secret');
        delete_option('inr99_lms_site_id');
        delete_option('inr99_lms_license_key');
        delete_option('inr99_lms_cache_ttl');
        delete_option('inr99_lms_auto_sync');
        
        // Clear any transients
        delete_transient('inr99_lms_courses');
        delete_transient('inr99_lms_plans');
        
        // Remove user meta for plugin
        global $wpdb;
        $wpdb->delete($wpdb->usermeta, ['meta_key' => 'inr99_lms_user_token']);
        $wpdb->delete($wpdb->usermeta, ['meta_key' => 'inr99_lms_user_id']);
    }
    
    /**
     * Load plugin textdomain for internationalization
     */
    public function load_textdomain() {
        load_plugin_textdomain('inr99-lms', false, dirname(INR99_LMS_PLUGIN_BASENAME) . '/languages');
    }
    
    /**
     * Initialize shortcode handlers
     */
    private function init_shortcodes() {
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-login.php';
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-register.php';
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-courses.php';
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-course-detail.php';
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-dashboard.php';
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-plans.php';
        require_once INR99_LMS_PLUGIN_DIR . 'shortcodes/class-shortcode-instructor.php';
        
        add_shortcode('inr99_login', ['INR99LMS\Shortcodes\INR99_Shortcode_Login', 'render']);
        add_shortcode('inr99_register', ['INR99LMS\Shortcodes\INR99_Shortcode_Register', 'render']);
        add_shortcode('inr99_courses', ['INR99LMS\Shortcodes\INR99_Shortcode_Courses', 'render']);
        add_shortcode('inr99_course', ['INR99LMS\Shortcodes\INR99_Shortcode_Course_Detail', 'render']);
        add_shortcode('inr99_dashboard', ['INR99LMS\Shortcodes\INR99_Shortcode_Dashboard', 'render']);
        add_shortcode('inr99_plans', ['INR99LMS\Shortcodes\INR99_Shortcode_Plans', 'render']);
        add_shortcode('inr99_instructor', ['INR99LMS\Shortcodes\INR99_Shortcode_Instructor', 'render']);
    }
    
    /**
     * Initialize Gutenberg block components
     */
    private function init_blocks() {
        if (!function_exists('register_block_type')) {
            return;
        }
        
        wp_register_script(
            'inr99-lms-blocks',
            INR99_LMS_PLUGIN_URL . 'assets/js/gutenberg.js',
            ['wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n'],
            INR99_LMS_VERSION,
            true
        );
        
        wp_register_style(
            'inr99-lms-blocks-editor',
            INR99_LMS_PLUGIN_URL . 'assets/css/gutenberg.css',
            ['wp-edit-blocks'],
            INR99_LMS_VERSION
        );
        
        wp_register_style(
            'inr99-lms-blocks-frontend',
            INR99_LMS_PLUGIN_URL . 'assets/css/frontend.css',
            [],
            INR99_LMS_VERSION
        );
        
        // Register blocks if block files exist
        $block_dirs = glob(INR99_LMS_PLUGIN_DIR . 'blocks/build/*/');
        foreach ($block_dirs as $block_dir) {
            $block_name = basename(rtrim($block_dir, '/'));
            $block_path = INR99_LMS_PLUGIN_DIR . 'blocks/build/' . $block_name . '/block.json';
            
            if (file_exists($block_path)) {
                register_block_type($block_path, [
                    'editor_script' => 'inr99-lms-blocks',
                    'editor_style' => 'inr99-lms-blocks-editor',
                    'style' => 'inr99-lms-blocks-frontend',
                ]);
            }
        }
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'inr99-lms-frontend',
            INR99_LMS_PLUGIN_URL . 'assets/css/frontend.css',
            [],
            INR99_LMS_VERSION
        );
        
        wp_enqueue_script(
            'inr99-lms-frontend',
            INR99_LMS_PLUGIN_URL . 'assets/js/frontend.js',
            ['jquery'],
            INR99_LMS_VERSION,
            true
        );
        
        wp_localize_script('inr99-lms-frontend', 'inr99lms_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('inr99_lms_frontend_nonce'),
            'api_base' => INR99_LMS_API_BASE_URL,
            'site_id' => get_option('inr99_lms_site_id', ''),
        ]);
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        wp_enqueue_style(
            'inr99-lms-admin',
            INR99_LMS_PLUGIN_URL . 'assets/css/admin-style.css',
            [],
            INR99_LMS_VERSION
        );
        
        wp_enqueue_script(
            'inr99-lms-admin',
            INR99_LMS_PLUGIN_URL . 'assets/js/admin-scripts.js',
            ['jquery', 'jquery-ui-tabs'],
            INR99_LMS_VERSION,
            true
        );
        
        wp_localize_script('inr99-lms-admin', 'inr99lms_admin', [
            'nonce' => wp_create_nonce('inr99_lms_admin_nonce'),
            'api_status' => $this->api_client->check_api_health(),
        ]);
    }
    
    /**
     * Handle incoming webhook requests
     */
    public function handle_webhook_requests() {
        if (isset($_GET['inr99_webhook']) && $_GET['inr99_webhook'] === 'handler') {
            $this->webhook_handler->process_webhook();
        }
    }
    
    /**
     * Add body classes for styling
     */
    public function add_body_classes($classes) {
        $classes[] = 'inr99-lms';
        $classes[] = 'inr99-lms-' . INR99_LMS_VERSION;
        return $classes;
    }
    
    /**
     * Register REST API routes for the plugin
     */
    public function register_rest_routes() {
        register_rest_route('inr99-lms/v1', '/courses', [
            'methods' => 'GET',
            'callback' => [$this->api_client, 'rest_get_courses'],
            'permission_callback' => '__return_true',
        ]);
        
        register_rest_route('inr99-lms/v1', '/course/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this->api_client, 'rest_get_course_detail'],
            'permission_callback' => '__return_true',
        ]);
        
        register_rest_route('inr99-lms/v1', '/dashboard', [
            'methods' => 'GET',
            'callback' => [$this->api_client, 'rest_get_dashboard'],
            'permission_callback' => [$this->auth_bridge, 'check_rest_authentication'],
        ]);
        
        register_rest_route('inr99-lms/v1', '/plans', [
            'methods' => 'GET',
            'callback' => [$this->api_client, 'rest_get_plans'],
            'permission_callback' => '__return_true',
        ]);
    }
    
    /**
     * Create necessary database tables for plugin
     */
    private function create_database_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Usage tracking table
        $table_name = $wpdb->prefix . 'inr99_lms_usage';
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            action_type varchar(50) NOT NULL,
            resource_id varchar(100) DEFAULT '',
            metadata text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY action_type (action_type),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Get API client instance
     * 
     * @return INR99_API_Client
     */
    public function get_api_client() {
        return $this->api_client;
    }
    
    /**
     * Get auth bridge instance
     * 
     * @return INR99_Auth_Bridge
     */
    public function get_auth_bridge() {
        return $this->auth_bridge;
    }
    
    /**
     * Get cache manager instance
     * 
     * @return INR99_Cache_Manager
     */
    public function get_cache_manager() {
        return $this->cache_manager;
    }
    
    /**
     * Get token manager instance
     * 
     * @return INR99_Token_Manager
     */
    public function get_token_manager() {
        return $this->token_manager;
    }
}
