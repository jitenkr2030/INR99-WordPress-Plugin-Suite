<?php
/**
 * Admin Index
 *
 * Initializes admin functionality.
 *
 * @package INR99\LiveClassConnector\Admin
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize admin functionality.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_live_init_admin() {
    require_once INR99_LIVE_CLASS_ADMIN_PATH . 'class-admin-menu.php';
    Admin\Admin_Menu::get_instance()->init();
}

add_action( 'admin_init', 'inr99_live_init_admin', 10 );
