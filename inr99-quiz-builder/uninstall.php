<?php
/**
 * Uninstall Handler
 *
 * Cleanup tasks when the plugin is deleted from WordPress.
 *
 * @package INR99\QuizBuilder
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) && ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Check if this is the correct plugin.
if ( INR99_QUIZ_BUILDER_BASENAME !== WP_UNINSTALL_PLUGIN ) {
    exit;
}

// Check if user wants to keep data.
$keep_data = get_option( 'inr99_quiz_keep_data_on_uninstall', false );

if ( ! $keep_data ) {
    global $wpdb;

    // Drop custom tables.
    $tables = array(
        $wpdb->prefix . 'inr99_quiz_attempts',
        $wpdb->prefix . 'inr99_quiz_results',
        $wpdb->prefix . 'inr99_quiz_questions',
    );

    foreach ( $tables as $table ) {
        $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
    }

    // Delete options.
    $options = array(
        'inr99_quiz_api_endpoint',
        'inr99_quiz_api_key',
        'inr99_quiz_default_time_limit',
        'inr99_quiz_passing_score',
        'inr99_quiz_max_attempts',
        'inr99_quiz_show_answers',
        'inr99_quiz_enable_timer',
        'inr99_quiz_keep_data_on_uninstall',
        'inr99_quiz_certificate_template',
        'inr99_quiz_last_cleanup',
    );

    foreach ( $options as $option ) {
        delete_option( $option );
    }

    // Delete transients.
    delete_transient( 'inr99_quizzes_list' );
    delete_transient( 'inr99_quiz_categories' );
}
