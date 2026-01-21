<?php
/**
 * Shortcodes Index
 *
 * Initializes all shortcode handlers for the INR99 PPTX to Video Converter plugin.
 *
 * @package INR99\PPTXConverter\Shortcodes
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize all shortcodes.
 *
 * Registers and initializes all shortcode handler classes for the plugin.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_pptx_init_shortcodes() {
    // Include shortcode class files.
    require_once INR99_PPTX_CONVERTER_PATH . 'shortcodes/class-shortcode-upload.php';
    require_once INR99_PPTX_CONVERTER_PATH . 'shortcodes/class-shortcode-gallery.php';
    require_once INR99_PPTX_CONVERTER_PATH . 'shortcodes/class-shortcode-history.php';

    // Initialize and register each shortcode.
    Shortcodes\Shortcode_Upload::get_instance()->init();
    Shortcodes\Shortcode_Gallery::get_instance()->init();
    Shortcodes\Shortcode_History::get_instance()->init();
}

// Initialize shortcodes on WordPress init hook.
add_action( 'init', 'inr99_pptx_init_shortcodes', 10 );
