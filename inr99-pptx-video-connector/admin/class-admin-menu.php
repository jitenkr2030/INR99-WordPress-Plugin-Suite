<?php
/**
 * Admin Menu Handler
 *
 * Handles the creation and management of admin menu items and settings pages
 * for the INR99 PPTX to Video Converter plugin.
 *
 * @package INR99\PPTXConverter\Admin
 * @since 1.0.0
 */

namespace INR99\PPTXConverter\Admin;

use INR99\PPTXConverter\License_Manager;
use INR99\PPTXConverter\Job_Manager;

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Menu Class
 *
 * Manages all admin menu functionality including top-level menu creation,
 * submenu pages, settings registration, and admin asset enqueuing.
 *
 * @package INR99\PPTXConverter\Admin
 * @since 1.0.0
 */
class Admin_Menu {

    /**
     * The unique identifier for this plugin's admin functionality.
     *
     * @var string
     * @since 1.0.0
     */
    const MENU_SLUG = 'inr99-pptx-converter';

    /**
     * The capability required to access admin pages.
     *
     * @var string
     * @since 1.0.0
     */
    const REQUIRED_CAPABILITY = 'manage_options';

    /**
     * The slug name for the parent menu item.
     *
     * @var string
     * @since 1.0.0
     */
    const PARENT_MENU_SLUG = 'inr99-pptx-converter';

    /**
     * Singleton instance of this class.
     *
     * @var Admin_Menu|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * License Manager instance.
     *
     * @var License_Manager
     * @since 1.0.0
     */
    private $license_manager;

    /**
     * Job Manager instance.
     *
     * @var Job_Manager
     * @since 1.0.0
     */
    private $job_manager;

    /**
     * Constructor
     *
     * Initializes the admin menu handler and retrieves manager instances.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->license_manager = License_Manager::get_instance();
        $this->job_manager     = Job_Manager::get_instance();
    }

    /**
     * Get singleton instance of this class.
     *
     * @return Admin_Menu The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize the admin menu hooks.
     *
     * Sets up WordPress admin hooks for menu creation, settings registration,
     * and asset enqueuing.
     *
     * @return void
     * @since 1.0.0
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'add_admin_menus' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_ajax_inr99_pptx_check_license', array( $this, 'ajax_check_license' ) );
        add_action( 'wp_ajax_inr99_pptx_clear_jobs', array( $this, 'ajax_clear_jobs' ) );
        add_action( 'wp_ajax_inr99_pptx_reset_quota', array( $this, 'ajax_reset_quota' ) );
    }

    /**
     * Add admin menus and submenus.
     *
     * Creates the top-level menu item and all submenu pages for the plugin
     * in the WordPress admin dashboard.
     *
     * @return void
     * @since 1.0.0
     */
    public function add_admin_menus() {
        // Add top-level menu item.
        add_menu_page(
            __( 'INR99 PPTX Converter', 'inr99-pptx-converter' ),
            __( 'PPTX Converter', 'inr99-pptx-converter' ),
            self::REQUIRED_CAPABILITY,
            self::PARENT_MENU_SLUG,
            array( $this, 'render_dashboard_page' ),
            'dashicons-video-alt3',
            30
        );

        // Add Dashboard submenu page (same as parent).
        add_submenu_page(
            self::PARENT_MENU_SLUG,
            __( 'Dashboard - INR99 PPTX Converter', 'inr99-pptx-converter' ),
            __( 'Dashboard', 'inr99-pptx-converter' ),
            self::REQUIRED_CAPABILITY,
            self::PARENT_MENU_SLUG,
            array( $this, 'render_dashboard_page' )
        );

        // Add Settings submenu page.
        add_submenu_page(
            self::PARENT_MENU_SLUG,
            __( 'Settings - INR99 PPTX Converter', 'inr99-pptx-converter' ),
            __( 'Settings', 'inr99-pptx-converter' ),
            self::REQUIRED_CAPABILITY,
            self::PARENT_MENU_SLUG . '-settings',
            array( $this, 'render_settings_page' )
        );

        // Add Jobs submenu page.
        add_submenu_page(
            self::PARENT_MENU_SLUG,
            __( 'Job History - INR99 PPTX Converter', 'inr99-pptx-converter' ),
            __( 'Job History', 'inr99-pptx-converter' ),
            self::REQUIRED_CAPABILITY,
            self::PARENT_MENU_SLUG . '-jobs',
            array( $this, 'render_jobs_page' )
        );
    }

    /**
     * Register plugin settings.
     *
     * Registers all settings used by the plugin with the WordPress
     * Settings API for storage in the wp_options table.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_settings() {
        // API Settings section.
        register_setting(
            'inr99_pptx_api_settings',
            'inr99_pptx_api_endpoint',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'esc_url_raw',
                'default'           => 'https://api.inr99.academy/v1',
            )
        );

        register_setting(
            'inr99_pptx_api_settings',
            'inr99_pptx_api_key',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '',
            )
        );

        // License Settings section.
        register_setting(
            'inr99_pptx_license_settings',
            'inr99_pptx_license_key',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '',
            )
        );

        register_setting(
            'inr99_pptx_license_settings',
            'inr99_pptx_license_email',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_email',
                'default'           => '',
            )
        );

        // Usage Settings section.
        register_setting(
            'inr99_pptx_usage_settings',
            'inr99_pptx_monthly_quota',
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
                'default'           => 10,
            )
        );

        // General Settings section.
        register_setting(
            'inr99_pptx_general_settings',
            'inr99_pptx_default_quality',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '1080p',
            )
        );

        register_setting(
            'inr99_pptx_general_settings',
            'inr99_pptx_auto_delete_hours',
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
                'default'           => 24,
            )
        );

        // Add settings sections.
        add_settings_section(
            'inr99_pptx_api_section',
            __( 'API Configuration', 'inr99-pptx-converter' ),
            array( $this, 'render_api_section_callback' ),
            'inr99_pptx_api_settings'
        );

        add_settings_section(
            'inr99_pptx_license_section',
            __( 'License Management', 'inr99-pptx-converter' ),
            array( $this, 'render_license_section_callback' ),
            'inr99_pptx_license_settings'
        );

        add_settings_section(
            'inr99_pptx_usage_section',
            __( 'Usage Quotas', 'inr99-pptx-converter' ),
            array( $this, 'render_usage_section_callback' ),
            'inr99_pptx_usage_settings'
        );

        add_settings_section(
            'inr99_pptx_general_section',
            __( 'General Settings', 'inr99-pptx-converter' ),
            array( $this, 'render_general_section_callback' ),
            'inr99_pptx_general_settings'
        );

        // Add settings fields for API section.
        add_settings_field(
            'inr99_pptx_api_endpoint',
            __( 'API Endpoint URL', 'inr99-pptx-converter' ),
            array( $this, 'render_api_endpoint_field' ),
            'inr99_pptx_api_settings',
            'inr99_pptx_api_section'
        );

        add_settings_field(
            'inr99_pptx_api_key',
            __( 'API Key', 'inr99-pptx-converter' ),
            array( $this, 'render_api_key_field' ),
            'inr99_pptx_api_settings',
            'inr99_pptx_api_section'
        );

        // Add settings fields for License section.
        add_settings_field(
            'inr99_pptx_license_key',
            __( 'License Key', 'inr99-pptx-converter' ),
            array( $this, 'render_license_key_field' ),
            'inr99_pptx_license_settings',
            'inr99_pptx_license_section'
        );

        add_settings_field(
            'inr99_pptx_license_email',
            __( 'License Email', 'inr99-pptx-converter' ),
            array( $this, 'render_license_email_field' ),
            'inr99_pptx_license_settings',
            'inr99_pptx_license_section'
        );

        // Add settings fields for Usage section.
        add_settings_field(
            'inr99_pptx_monthly_quota',
            __( 'Monthly Upload Quota', 'inr99-pptx-converter' ),
            array( $this, 'render_monthly_quota_field' ),
            'inr99_pptx_usage_settings',
            'inr99_pptx_usage_section'
        );

        // Add settings fields for General section.
        add_settings_field(
            'inr99_pptx_default_quality',
            __( 'Default Video Quality', 'inr99-pptx-converter' ),
            array( $this, 'render_default_quality_field' ),
            'inr99_pptx_general_settings',
            'inr99_pptx_general_section'
        );

        add_settings_field(
            'inr99_pptx_auto_delete_hours',
            __( 'Auto-delete After (hours)', 'inr99-pptx-converter' ),
            array( $this, 'render_auto_delete_field' ),
            'inr99_pptx_general_settings',
            'inr99_pptx_general_section'
        );
    }

    /**
     * Enqueue admin scripts and styles.
     *
     * Loads the necessary CSS and JavaScript files for the admin interface.
     *
     * @param string $hook The current admin page hook suffix.
     * @return void
     * @since 1.0.0
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on our plugin's admin pages.
        if ( false === strpos( $hook, 'inr99-pptx-converter' ) ) {
            return;
        }

        // Enqueue admin CSS.
        wp_enqueue_style(
            'inr99-pptx-admin-css',
            plugins_url( 'assets/css/admin.css', INR99_PPTX_CONVERTER_FILE ),
            array(),
            INR99_PPTX_CONVERTER_VERSION
        );

        // Enqueue admin JavaScript.
        wp_enqueue_script(
            'inr99-pptx-admin-js',
            plugins_url( 'assets/js/admin.js', INR99_PPTX_CONVERTER_FILE ),
            array( 'jquery' ),
            INR99_PPTX_CONVERTER_VERSION,
            true
        );

        // Localize script with AJAX data and settings.
        wp_localize_script(
            'inr99-pptx-admin-js',
            'inr99PptxAdmin',
            array(
                'ajax_url'      => admin_url( 'admin-ajax.php' ),
                'nonce'         => wp_create_nonce( 'inr99_pptx_admin_nonce' ),
                'i18n'          => array(
                    'confirm_clear_jobs'  => __( 'Are you sure you want to clear all completed jobs?', 'inr99-pptx-converter' ),
                    'confirm_reset_quota' => __( 'Are you sure you want to reset the monthly usage counter?', 'inr99-pptx-converter' ),
                    'checking_license'    => __( 'Checking license...', 'inr99-pptx-converter' ),
                    'license_valid'       => __( 'License is valid', 'inr99-pptx-converter' ),
                    'license_invalid'     => __( 'License is invalid or expired', 'inr99-pptx-converter' ),
                    'success'             => __( 'Success!', 'inr99-pptx-converter' ),
                    'error'               => __( 'An error occurred', 'inr99-pptx-converter' ),
                ),
            )
        );
    }

    /**
     * Render the dashboard page.
     *
     * Displays the main dashboard overview with usage statistics,
     * license status, and quick action links.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_dashboard_page() {
        require_once INR99_PPTX_CONVERTER_ADMIN_PATH . 'views/dashboard-page.php';
    }

    /**
     * Render the settings page.
     *
     * Displays the settings page with all configuration options.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_settings_page() {
        require_once INR99_PPTX_CONVERTER_ADMIN_PATH . 'views/settings-page.php';
    }

    /**
     * Render the jobs history page.
     *
     * Displays a table of all conversion jobs with filtering
     * and management options.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_jobs_page() {
        require_once INR99_PPTX_CONVERTER_ADMIN_PATH . 'views/jobs-page.php';
    }

    /**
     * Render API section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_section_callback() {
        echo '<p>' . esc_html__( 'Configure the connection to the INR99 Academy API. You can find your API key in your account dashboard.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render License section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_license_section_callback() {
        echo '<p>' . esc_html__( 'Enter your license key to unlock premium features and increase your monthly quota.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render Usage section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_usage_section_callback() {
        echo '<p>' . esc_html__( 'Configure usage limits for your users. Free tier allows 10 conversions per month.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render General section description.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_general_section_callback() {
        echo '<p>' . esc_html__( 'Configure default behavior for video conversions and auto-deletion settings.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render API endpoint field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_endpoint_field() {
        $endpoint = get_option( 'inr99_pptx_api_endpoint', 'https://api.inr99.academy/v1' );
        echo '<input type="url" name="inr99_pptx_api_endpoint" value="' . esc_attr( $endpoint ) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__( 'The API endpoint URL for INR99 Academy services.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render API key field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_key_field() {
        $api_key = get_option( 'inr99_pptx_api_key', '' );
        echo '<input type="password" name="inr99_pptx_api_key" value="' . esc_attr( $api_key ) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__( 'Your INR99 Academy API key for authentication.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render license key field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_license_key_field() {
        $license_key = get_option( 'inr99_pptx_license_key', '' );
        $license_status = $this->license_manager->get_license_status();
        echo '<input type="password" name="inr99_pptx_license_key" value="' . esc_attr( $license_key ) . '" class="regular-text" />';
        echo ' <button type="button" class="button button-secondary" id="inr99-pptx-check-license">' . esc_html__( 'Check License', 'inr99-pptx-converter' ) . '</button>';

        if ( 'valid' === $license_status ) {
            echo ' <span class="license-status valid"><span class="dashicons dashicons-yes-alt"></span> ' . esc_html__( 'Active', 'inr99-pptx-converter' ) . '</span>';
        } elseif ( 'invalid' === $license_status ) {
            echo ' <span class="license-status invalid"><span class="dashicons dashicons-warning"></span> ' . esc_html__( 'Invalid', 'inr99-pptx-converter' ) . '</span>';
        } else {
            echo ' <span class="license-status inactive"><span class="dashicons dashicons-minus"></span> ' . esc_html__( 'Not Activated', 'inr99-pptx-converter' ) . '</span>';
        }
    }

    /**
     * Render license email field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_license_email_field() {
        $license_email = get_option( 'inr99_pptx_license_email', '' );
        echo '<input type="email" name="inr99_pptx_license_email" value="' . esc_attr( $license_email ) . '" class="regular-text" />';
        echo '<p class="description">' . esc_html__( 'The email address associated with your license key.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render monthly quota field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_monthly_quota_field() {
        $quota = get_option( 'inr99_pptx_monthly_quota', 10 );
        echo '<input type="number" name="inr99_pptx_monthly_quota" value="' . esc_attr( $quota ) . '" min="1" max="1000" class="small-text" />';
        echo '<p class="description">' . esc_html__( 'Maximum number of PPTX conversions allowed per month for free users.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render default quality field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_default_quality_field() {
        $quality = get_option( 'inr99_pptx_default_quality', '1080p' );
        echo '<select name="inr99_pptx_default_quality">';
        echo '<option value="720p"' . selected( '720p', $quality, false ) . '>720p (HD)</option>';
        echo '<option value="1080p"' . selected( '1080p', $quality, false ) . '>1080p (Full HD)</option>';
        echo '<option value="1440p"' . selected( '1440p', $quality, false ) . '>1440p (2K)</option>';
        echo '<option value="2160p"' . selected( '2160p', $quality, false ) . '>2160p (4K)</option>';
        echo '</select>';
        echo '<p class="description">' . esc_html__( 'Default video quality for conversions.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * Render auto-delete hours field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_auto_delete_field() {
        $hours = get_option( 'inr99_pptx_auto_delete_hours', 24 );
        echo '<input type="number" name="inr99_pptx_auto_delete_hours" value="' . esc_attr( $hours ) . '" min="1" max="720" class="small-text" />';
        echo '<p class="description">' . esc_html__( 'Hours to wait before auto-deleting completed videos. Set to 0 to disable.', 'inr99-pptx-converter' ) . '</p>';
    }

    /**
     * AJAX handler for checking license status.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_check_license() {
        check_ajax_referer( 'inr99_pptx_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::REQUIRED_CAPABILITY ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied', 'inr99-pptx-converter' ) ) );
        }

        $license_key = get_option( 'inr99_pptx_license_key', '' );
        $license_email = get_option( 'inr99_pptx_license_email', '' );

        if ( empty( $license_key ) || empty( $license_email ) ) {
            wp_send_json_error( array( 'message' => __( 'Please enter both license key and email', 'inr99-pptx-converter' ) ) );
        }

        $status = $this->license_manager->check_license( $license_key, $license_email );

        if ( 'valid' === $status ) {
            wp_send_json_success( array( 'message' => __( 'License is valid', 'inr99-pptx-converter' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'License is invalid or expired', 'inr99-pptx-converter' ) ) );
        }
    }

    /**
     * AJAX handler for clearing completed jobs.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_clear_jobs() {
        check_ajax_referer( 'inr99_pptx_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::REQUIRED_CAPABILITY ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied', 'inr99-pptx-converter' ) ) );
        }

        $cleared = $this->job_manager->clear_completed_jobs();

        if ( $cleared ) {
            wp_send_json_success( array( 'message' => sprintf( __( '%d jobs cleared successfully', 'inr99-pptx-converter' ), $cleared ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'No jobs to clear', 'inr99-pptx-converter' ) ) );
        }
    }

    /**
     * AJAX handler for resetting monthly quota.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_reset_quota() {
        check_ajax_referer( 'inr99_pptx_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::REQUIRED_CAPABILITY ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied', 'inr99-pptx-converter' ) ) );
        }

        $reset = $this->job_manager->reset_monthly_usage();

        if ( $reset ) {
            wp_send_json_success( array( 'message' => __( 'Monthly usage counter reset successfully', 'inr99-pptx-converter' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Failed to reset usage counter', 'inr99-pptx-converter' ) ) );
        }
    }
}
