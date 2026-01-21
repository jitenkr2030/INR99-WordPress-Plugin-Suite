<?php
/**
 * INR99 PPTX to Video Converter
 *
 * Convert PowerPoint presentations to video using the INR99 Academy API
 *
 * @package INR99\PPTXConverter
 * @author INR99 Technologies
 * @license GPL v2 or later
 * @version 1.0.0
 *
 * Text Domain: inr99-pptx-converter
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin version.
define( 'INR99_PPTX_CONVERTER_VERSION', '1.0.0' );

// Plugin paths.
define( 'INR99_PPTX_CONVERTER_FILE', __FILE__ );
define( 'INR99_PPTX_CONVERTER_PATH', plugin_dir_path( __FILE__ ) );
define( 'INR99_PPTX_CONVERTER_URL', plugin_dir_url( __FILE__ ) );
define( 'INR99_PPTX_CONVERTER_BASENAME', plugin_basename( __FILE__ ) );

// Admin paths.
define( 'INR99_PPTX_CONVERTER_ADMIN_PATH', INR99_PPTX_CONVERTER_PATH . 'admin/' );
define( 'INR99_PPTX_CONVERTER_ADMIN_URL', INR99_PPTX_CONVERTER_URL . 'admin/' );

// Includes paths.
define( 'INR99_PPTX_CONVERTER_INCLUDES_PATH', INR99_PPTX_CONVERTER_PATH . 'includes/' );

// Shortcodes paths.
define( 'INR99_PPTX_CONVERTER_SHORTCODES_PATH', INR99_PPTX_CONVERTER_PATH . 'shortcodes/' );

/**
 * Main Plugin Class
 *
 * Initializes the INR99 PPTX to Video Converter plugin.
 *
 * @package INR99\PPTXConverter
 * @since 1.0.0
 */
class INR99_PPTX_Converter {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_PPTX_Converter|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_PPTX_Converter The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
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
    }

    /**
     * Load plugin dependencies.
     *
     * Includes all necessary class files and initializes managers.
     *
     * @return void
     * @since 1.0.0
     */
    private function load_dependencies() {
        // Load includes.
        require_once INR99_PPTX_CONVERTER_INCLUDES_PATH . 'index.php';

        // Load admin.
        if ( is_admin() ) {
            require_once INR99_PPTX_CONVERTER_ADMIN_PATH . 'index.php';
        }

        // Load shortcodes.
        require_once INR99_PPTX_CONVERTER_SHORTCODES_PATH . 'index.php';
    }

    /**
     * Initialize WordPress hooks.
     *
     * Registers all necessary WordPress action and filter hooks.
     *
     * @return void
     * @since 1.0.0
     */
    private function init_hooks() {
        // Plugin lifecycle hooks.
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        // Localization.
        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

        // Add settings link on plugins page.
        add_filter( 'plugin_action_links_' . INR99_PPTX_CONVERTER_BASENAME, array( $this, 'add_settings_link' ) );

        // Add upgrade link on plugins page.
        add_filter( 'plugin_row_meta', array( $this, 'add_plugin_meta_links' ), 10, 2 );
    }

    /**
     * Plugin activation handler.
     *
     * Runs setup tasks when the plugin is activated.
     *
     * @return void
     * @since 1.0.0
     */
    public function activate() {
        // Create database table for jobs.
        $job_manager = \INR99\PPTXConverter\Job_Manager::get_instance();
        $job_manager->create_table();

        // Set default options.
        if ( ! get_option( 'inr99_pptx_monthly_quota' ) ) {
            add_option( 'inr99_pptx_monthly_quota', 10 );
        }

        if ( ! get_option( 'inr99_pptx_default_quality' ) ) {
            add_option( 'inr99_pptx_default_quality', '1080p' );
        }

        if ( ! get_option( 'inr99_pptx_auto_delete_hours' ) ) {
            add_option( 'inr99_pptx_auto_delete_hours', 24 );
        }

        if ( ! get_option( 'inr99_pptx_api_endpoint' ) ) {
            add_option( 'inr99_pptx_api_endpoint', 'https://api.inr99.academy/v1' );
        }

        if ( ! get_option( 'inr99_pptx_monthly_usage' ) ) {
            add_option( 'inr99_pptx_monthly_usage', 0 );
            add_option( 'inr99_pptx_last_usage_reset', current_time( 'mysql' ) );
        }

        // Schedule cron jobs.
        if ( ! wp_next_scheduled( 'inr99_pptx_monthly_reset' ) ) {
            wp_schedule_event( strtotime( 'first day of next month' ), 'monthly', 'inr99_pptx_monthly_reset' );
        }

        if ( ! wp_next_scheduled( 'inr99_pptx_cleanup' ) ) {
            wp_schedule_event( current_time( 'timestamp' ) + 3600, 'hourly', 'inr99_pptx_cleanup' );
        }
    }

    /**
     * Plugin deactivation handler.
     *
     * Cleanup tasks when the plugin is deactivated.
     *
     * @return void
     * @since 1.0.0
     */
    public function deactivate() {
        // Clear scheduled events.
        wp_clear_scheduled_hook( 'inr99_pptx_monthly_reset' );
        wp_clear_scheduled_hook( 'inr99_pptx_cleanup' );
    }

    /**
     * Load plugin textdomain for translations.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'inr99-pptx-converter', false, dirname( INR99_PPTX_CONVERTER_BASENAME ) . '/languages' );
    }

    /**
     * Add settings link on plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Modified links with settings link added.
     * @since 1.0.0
     */
    public function add_settings_link( $links ) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'admin.php?page=inr99-pptx-converter-settings' ),
            __( 'Settings', 'inr99-pptx-converter' )
        );

        array_unshift( $links, $settings_link );

        return $links;
    }

    /**
     * Add plugin meta links.
     *
     * Adds documentation and upgrade links to plugin metadata.
     *
     * @param array $links Existing plugin meta links.
     * @param string $file Plugin basename.
     * @return array Modified links with meta links added.
     * @since 1.0.0
     */
    public function add_plugin_meta_links( $links, $file ) {
        if ( $file === INR99_PPTX_CONVERTER_BASENAME ) {
            $links[] = sprintf(
                '<a href="%s" target="_blank">%s</a>',
                'https://docs.inr99.academy/pptx-converter',
                __( 'Documentation', 'inr99-pptx-converter' )
            );

            $links[] = sprintf(
                '<a href="%s" target="_blank" style="color: #7c3aed; font-weight: 600;">%s</a>',
                'https://inr99.academy/pricing',
                __( 'Upgrade to Pro', 'inr99-pptx-converter' )
            );
        }

        return $links;
    }
}

// Initialize the plugin.
INR99_PPTX_Converter::get_instance();
