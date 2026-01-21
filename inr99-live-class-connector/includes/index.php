<?php
/**
 * Includes Index
 *
 * Initializes all core handler classes for the INR99 Live Class Connector plugin.
 *
 * @package INR99\LiveClassConnector\Includes
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize all core classes.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_live_init_includes() {
    // Include class files.
    require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'class-api-client.php';
    require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'class-schedule-manager.php';
    require_once INR99_LIVE_CLASS_INCLUDES_PATH . 'class-session-manager.php';

    // Initialize classes.
    API_Client::get_instance();
    Schedule_Manager::get_instance();
    Session_Manager::get_instance();
}

// Initialize includes on WordPress init hook.
add_action( 'init', 'inr99_live_init_includes', 5 );

/**
 * Create database tables on activation.
 *
 * @return void
 * @since 1.0.0
 */
function inr99_live_create_tables() {
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();

    $table_attendance = $wpdb->prefix . 'inr99_live_attendance';

    $sql = "CREATE TABLE {$table_attendance} (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        session_id varchar(100) NOT NULL,
        user_id bigint(20) NOT NULL,
        action varchar(20) NOT NULL DEFAULT 'join',
        timestamp datetime NOT NULL,
        ip_address varchar(45) DEFAULT '',
        PRIMARY KEY  (id),
        KEY session_id (session_id),
        KEY user_id (user_id),
        KEY timestamp (timestamp)
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}

register_activation_hook( INR99_LIVE_CLASS_FILE, 'inr99_live_create_tables' );
