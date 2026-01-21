<?php
/**
 * Admin Menu Handler
 *
 * Handles admin menu creation and settings management.
 *
 * @package INR99\LiveClassConnector\Admin
 * @since 1.0.0
 */

namespace INR99\LiveClassConnector\Admin;

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Menu Class
 *
 * Manages all admin menu functionality for the plugin.
 *
 * @package INR99\LiveClassConnector\Admin
 * @since 1.0.0
 */
class Admin_Menu {

    /**
     * Singleton instance of this class.
     *
     * @var Admin_Menu|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Menu slug.
     *
     * @var string
     * @since 1.0.0
     */
    const MENU_SLUG = 'inr99-live-class';

    /**
     * Required capability.
     *
     * @var string
     * @since 1.0.0
     */
    const REQUIRED_CAPABILITY = 'manage_options';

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
     * Constructor
     *
     * Initializes the admin menu handler.
     *
     * @since 1.0.0
     */
    private function __construct() {}

    /**
     * Initialize admin hooks.
     *
     * @return void
     * @since 1.0.0
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'add_admin_menus' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_inr99_live_check_api', array( $this, 'ajax_check_api' ) );
        add_action( 'wp_ajax_inr99_live_clear_cache', array( $this, 'ajax_clear_cache' ) );
    }

    /**
     * Add admin menus.
     *
     * @return void
     * @since 1.0.0
     */
    public function add_admin_menus() {
        add_menu_page(
            __( 'INR99 Live Classes', 'inr99-live-class-connector' ),
            __( 'Live Classes', 'inr99-live-class-connector' ),
            self::REQUIRED_CAPABILITY,
            self::MENU_SLUG,
            array( $this, 'render_dashboard_page' ),
            'dashicons-video-alt3',
            30
        );

        add_submenu_page(
            self::MENU_SLUG,
            __( 'Dashboard - INR99 Live Classes', 'inr99-live-class-connector' ),
            __( 'Dashboard', 'inr99-live-class-connector' ),
            self::REQUIRED_CAPABILITY,
            self::MENU_SLUG,
            array( $this, 'render_dashboard_page' )
        );

        add_submenu_page(
            self::MENU_SLUG,
            __( 'Schedule - INR99 Live Classes', 'inr99-live-class-connector' ),
            __( 'Schedule', 'inr99-live-class-connector' ),
            self::REQUIRED_CAPABILITY,
            self::MENU_SLUG . '-schedule',
            array( $this, 'render_schedule_page' )
        );

        add_submenu_page(
            self::MENU_SLUG,
            __( 'Settings - INR99 Live Classes', 'inr99-live-class-connector' ),
            __( 'Settings', 'inr99-live-class-connector' ),
            self::REQUIRED_CAPABILITY,
            self::MENU_SLUG . '-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Register settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_settings() {
        // API Settings.
        register_setting( 'inr99_live_api_settings', 'inr99_live_api_endpoint' );
        register_setting( 'inr99_live_api_settings', 'inr99_live_api_key' );

        // Display Settings.
        register_setting( 'inr99_live_display_settings', 'inr99_live_default_view' );
        register_setting( 'inr99_live_display_settings', 'inr99_live_timezone' );
        register_setting( 'inr99_live_display_settings', 'inr99_live_show_recordings' );
        register_setting( 'inr99_live_display_settings', 'inr99_live_enable_chat' );

        // API Section.
        add_settings_section( 'inr99_live_api_section', __( 'API Configuration', 'inr99-live-class-connector' ), array( $this, 'render_api_section_callback' ), 'inr99_live_api_settings' );
        add_settings_field( 'inr99_live_api_endpoint', __( 'API Endpoint', 'inr99-live-class-connector' ), array( $this, 'render_api_endpoint_field' ), 'inr99_live_api_settings', 'inr99_live_api_section' );
        add_settings_field( 'inr99_live_api_key', __( 'API Key', 'inr99-live-class-connector' ), array( $this, 'render_api_key_field' ), 'inr99_live_api_settings', 'inr99_live_api_section' );

        // Display Section.
        add_settings_section( 'inr99_live_display_section', __( 'Display Settings', 'inr99-live-class-connector' ), array( $this, 'render_display_section_callback' ), 'inr99_live_display_settings' );
        add_settings_field( 'inr99_live_default_view', __( 'Default View', 'inr99-live-class-connector' ), array( $this, 'render_default_view_field' ), 'inr99_live_display_settings', 'inr99_live_display_section' );
        add_settings_field( 'inr99_live_timezone', __( 'Timezone', 'inr99-live-class-connector' ), array( $this, 'render_timezone_field' ), 'inr99_live_display_settings', 'inr99_live_display_section' );
        add_settings_field( 'inr99_live_enable_chat', __( 'Enable Chat', 'inr99-live-class-connector' ), array( $this, 'render_enable_chat_field' ), 'inr99_live_display_settings', 'inr99_live_display_section' );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     * @return void
     * @since 1.0.0
     */
    public function enqueue_assets( $hook ) {
        if ( false === strpos( $hook, 'inr99-live-class' ) ) {
            return;
        }

        wp_enqueue_style( 'inr99-live-admin-css', INR99_LIVE_CLASS_ADMIN_URL . 'assets/css/admin.css', array(), INR99_LIVE_CLASS_VERSION );
        wp_enqueue_script( 'inr99-live-admin-js', INR99_LIVE_CLASS_ADMIN_URL . 'assets/js/admin.js', array( 'jquery' ), INR99_LIVE_CLASS_VERSION, true );

        wp_localize_script( 'inr99-live-admin-js', 'inr99LiveAdmin', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'inr99_live_admin_nonce' ),
            'i18n'     => array(
                'checking_api'    => __( 'Checking API...', 'inr99-live-class-connector' ),
                'api_connected'   => __( 'API Connected', 'inr99-live-class-connector' ),
                'api_error'       => __( 'API Error', 'inr99-live-class-connector' ),
                'cache_cleared'   => __( 'Cache Cleared', 'inr99-live-class-connector' ),
            ),
        ) );
    }

    /**
     * Render dashboard page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_dashboard_page() {
        require_once INR99_LIVE_CLASS_ADMIN_PATH . 'views/dashboard-page.php';
    }

    /**
     * Render schedule page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_schedule_page() {
        require_once INR99_LIVE_CLASS_ADMIN_PATH . 'views/schedule-page.php';
    }

    /**
     * Render settings page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_settings_page() {
        require_once INR99_LIVE_CLASS_ADMIN_PATH . 'views/settings-page.php';
    }

    /**
     * Render API section callback.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_section_callback() {
        echo '<p>' . esc_html__( 'Configure connection to INR99 Academy API.', 'inr99-live-class-connector' ) . '</p>';
    }

    /**
     * Render display section callback.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_display_section_callback() {
        echo '<p>' . esc_html__( 'Configure how live classes are displayed on your site.', 'inr99-live-class-connector' ) . '</p>';
    }

    /**
     * Render API endpoint field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_endpoint_field() {
        $endpoint = get_option( 'inr99_live_api_endpoint', 'https://api.inr99.academy/v1' );
        echo '<input type="url" name="inr99_live_api_endpoint" value="' . esc_attr( $endpoint ) . '" class="regular-text" />';
    }

    /**
     * Render API key field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_api_key_field() {
        $api_key = get_option( 'inr99_live_api_key', '' );
        echo '<input type="password" name="inr99_live_api_key" value="' . esc_attr( $api_key ) . '" class="regular-text" autocomplete="off" />';
        echo ' <button type="button" class="button button-secondary" id="inr99-live-check-api">' . esc_html__( 'Test Connection', 'inr99-live-class-connector' ) . '</button>';
        echo ' <span id="api-status"></span>';
    }

    /**
     * Render default view field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_default_view_field() {
        $view = get_option( 'inr99_live_default_view', 'grid' );
        echo '<select name="inr99_live_default_view">';
        echo '<option value="grid" ' . selected( 'grid', $view, false ) . '>' . esc_html__( 'Grid View', 'inr99-live-class-connector' ) . '</option>';
        echo '<option value="list" ' . selected( 'list', $view, false ) . '>' . esc_html__( 'List View', 'inr99-live-class-connector' ) . '</option>';
        echo '</select>';
    }

    /**
     * Render timezone field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_timezone_field() {
        $timezone = get_option( 'inr99_live_timezone', 'Asia/Kolkata' );
        $timezones = timezone_identifiers_list();
        echo '<select name="inr99_live_timezone">';
        foreach ( $timezones as $tz ) {
            echo '<option value="' . esc_attr( $tz ) . '" ' . selected( $timezone, $tz, false ) . '>' . esc_html( $tz ) . '</option>';
        }
        echo '</select>';
    }

    /**
     * Render enable chat field.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_enable_chat_field() {
        $enabled = get_option( 'inr99_live_enable_chat', 'yes' );
        echo '<label><input type="checkbox" name="inr99_live_enable_chat" value="yes" ' . checked( 'yes', $enabled, false ) . ' /> ' . esc_html__( 'Enable live chat during sessions', 'inr99-live-class-connector' ) . '</label>';
    }

    /**
     * AJAX handler for checking API status.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_check_api() {
        check_ajax_referer( 'inr99_live_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::REQUIRED_CAPABILITY ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied', 'inr99-live-class-connector' ) ) );
        }

        $api_client = \INR99\LiveClassConnector\API_Client::get_instance();
        $status = $api_client->check_api_status();

        if ( 'connected' === $status['status'] ) {
            wp_send_json_success( $status );
        } else {
            wp_send_json_error( $status );
        }
    }

    /**
     * AJAX handler for clearing cache.
     *
     * @return void
     * @since 1.0.0
     */
    public function ajax_clear_cache() {
        check_ajax_referer( 'inr99_live_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::REQUIRED_CAPABILITY ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied', 'inr99-live-class-connector' ) ) );
        }

        $api_client = \INR99\LiveClassConnector\API_Client::get_instance();
        $api_client->clear_cache();

        wp_send_json_success( array( 'message' => __( 'Cache cleared successfully', 'inr99-live-class-connector' ) ) );
    }
}
