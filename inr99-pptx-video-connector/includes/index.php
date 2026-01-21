<?php
/**
 * Includes Index
 *
 * Initializes all core handler classes for the INR99 PPTX to Video Converter plugin.
 *
 * @package INR99\PPTXConverter\Includes
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize all core classes.
 *
 * Registers and initializes all core handler classes for the plugin.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_pptx_init_includes() {
    // Include class files.
    require_once INR99_PPTX_CONVERTER_PATH . 'includes/class-api-client.php';
    require_once INR99_PPTX_CONVERTER_PATH . 'includes/class-license-manager.php';
    require_once INR99_PPTX_CONVERTER_PATH . 'includes/class-job-manager.php';
    require_once INR99_PPTX_CONVERTER_PATH . 'includes/class-upload-handler.php';

    // Initialize classes.
    API_Client::get_instance();
    License_Manager::get_instance();
    Job_Manager::get_instance();
    Upload_Handler::get_instance();
}

// Initialize includes on WordPress init hook with priority 5 (before shortcodes).
add_action( 'init', 'inr99_pptx_init_includes', 5 );
