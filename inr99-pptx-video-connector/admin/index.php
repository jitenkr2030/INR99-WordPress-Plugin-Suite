<?php
/**
 * Admin Index
 *
 * Initializes all admin functionality for the INR99 PPTX to Video Converter plugin.
 *
 * @package INR99\PPTXConverter\Admin
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize admin functionality.
 *
 * Registers and initializes all admin handler classes for the plugin.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_pptx_init_admin() {
    // Include admin class files.
    require_once INR99_PPTX_CONVERTER_ADMIN_PATH . 'class-admin-menu.php';

    // Initialize admin menu.
    Admin\Admin_Menu::get_instance()->init();

    // Register activation hook for database setup.
    register_activation_hook( INR99_PPTX_CONVERTER_FILE, 'inr99_pptx_activation_callback' );
}

// Initialize admin on WordPress admin_init hook.
add_action( 'admin_init', 'inr99_pptx_init_admin', 10 );

/**
 * Activation callback.
 *
 * Runs necessary setup tasks when the plugin is activated.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_pptx_activation_callback() {
    // Ensure database tables are created.
    $job_manager = \INR99\PPTXConverter\Job_Manager::get_instance();
    $job_manager->create_table();

    // Set default options if not already set.
    if ( ! get_option( 'inr99_pptx_monthly_quota' ) ) {
        update_option( 'inr99_pptx_monthly_quota', 10 );
    }

    if ( ! get_option( 'inr99_pptx_default_quality' ) ) {
        update_option( 'inr99_pptx_default_quality', '1080p' );
    }

    if ( ! get_option( 'inr99_pptx_auto_delete_hours' ) ) {
        update_option( 'inr99_pptx_auto_delete_hours', 24 );
    }

    if ( ! get_option( 'inr99_pptx_api_endpoint' ) ) {
        update_option( 'inr99_pptx_api_endpoint', 'https://api.inr99.academy/v1' );
    }
}
