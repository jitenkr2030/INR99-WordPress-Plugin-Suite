<?php
/**
 * Uninstall Handler
 *
 * Cleanup tasks when the plugin is deleted.
 *
 * @package INR99\LiveClassConnector
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) && ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

if ( INR99_LIVE_CLASS_BASENAME !== WP_UNINSTALL_PLUGIN ) {
    exit;
}

$keep_data = get_option( 'inr99_live_keep_data_on_uninstall', false );

if ( ! $keep_data ) {
    global $wpdb;

    // Delete options.
    $options = array(
        'inr99_live_api_endpoint',
        'inr99_live_api_key',
        'inr99_live_default_view',
        'inr99_live_show_recordings',
        'inr99_live_enable_chat',
        'inr99_live_timezone',
        'inr99_live_keep_data_on_uninstall',
        'inr99_live_last_sync',
    );

    foreach ( $options as $option ) {
        delete_option( $option );
    }

    // Delete transients.
    delete_transient( 'inr99_live_schedule' );
    delete_transient( 'inr99_live_recordings' );
    delete_transient( 'inr99_live_categories' );
}
