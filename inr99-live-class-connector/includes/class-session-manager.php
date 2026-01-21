<?php
/**
 * Session Manager
 *
 * Handles individual session operations like joining and tracking.
 *
 * @package INR99\LiveClassConnector\Includes
 * @since 1.0.0
 */

namespace INR99\LiveClassConnector;

use WP_Error;

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Session Manager Class
 *
 * Handles session joining, chat integration, and user tracking.
 *
 * @package INR99\LiveClassConnector\Includes
 * @since 1.0.0
 */
class Session_Manager {

    /**
     * Singleton instance of this class.
     *
     * @var Session_Manager|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * API client instance.
     *
     * @var API_Client
     * @since 1.0.0
     */
    private $api_client;

    /**
     * Chat enabled setting.
     *
     * @var bool
     * @since 1.0.0
     */
    private $chat_enabled;

    /**
     * Get singleton instance of this class.
     *
     * @return Session_Manager The singleton instance.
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
     * Initializes the session manager.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->api_client   = API_Client::get_instance();
        $this->chat_enabled = ( 'yes' === get_option( 'inr99_live_enable_chat', 'yes' ) );
    }

    /**
     * Join a live session.
     *
     * @param string $session_id Session ID.
     * @param int $user_id WordPress user ID.
     * @return array|WP_Error Join data or error.
     * @since 1.0.0
     */
    public function join_session( $session_id, $user_id ) {
        // Check if user is logged in.
        if ( ! is_user_logged_in() ) {
            return new WP_Error(
                'not_logged_in',
                __( 'You must be logged in to join live sessions', 'inr99-live-class-connector' )
            );
        }

        // Check if session exists and is live.
        $session = $this->api_client->get_session( $session_id );

        if ( is_wp_error( $session ) ) {
            return $session;
        }

        if ( empty( $session ) ) {
            return new WP_Error(
                'session_not_found',
                __( 'Session not found', 'inr99-live-class-connector' )
            );
        }

        // Check if session is still active.
        $now = current_time( 'timestamp' );
        $start_time = strtotime( $session['start_time'] ?? 0 );
        $end_time = strtotime( $session['end_time'] ?? 0 );

        if ( $now < $start_time ) {
            return new WP_Error(
                'session_not_started',
                __( 'This session has not started yet', 'inr99-live-class-connector' )
            );
        }

        if ( $now > $end_time && $end_time > 0 ) {
            return new WP_Error(
                'session_ended',
                __( 'This session has already ended', 'inr99-live-class-connector' )
            );
        }

        // Join session via API.
        $join_data = $this->api_client->join_session( $session_id, $user_id );

        if ( is_wp_error( $join_data ) ) {
            return $join_data;
        }

        // Add chat configuration if enabled.
        if ( $this->chat_enabled && isset( $join_data['chat'] ) ) {
            $join_data['chat_enabled'] = true;
            $join_data['chat_config'] = $this->get_chat_config( $session_id, $user_id );
        } else {
            $join_data['chat_enabled'] = false;
        }

        return $join_data;
    }

    /**
     * Get chat configuration for a session.
     *
     * @param string $session_id Session ID.
     * @param int $user_id User ID.
     * @return array Chat configuration.
     * @since 1.0.0
     */
    private function get_chat_config( $session_id, $user_id ) {
        $user = get_userdata( $user_id );

        return array(
            'session_id' => $session_id,
            'user_id'    => $user_id,
            'user_name'  => $user->display_name ?? 'Guest',
            'user_email' => $user->user_email ?? '',
            'websocket_url' => apply_filters( 'inr99_live_chat_websocket_url', 'wss://chat.inr99.academy' ),
            'room'       => 'session_' . $session_id,
        );
    }

    /**
     * Get session stream URL.
     *
     * @param string $session_id Session ID.
     * @param int $user_id User ID.
     * @return string|WP_Error Stream URL or error.
     * @since 1.0.0
     */
    public function get_stream_url( $session_id, $user_id ) {
        $join_data = $this->join_session( $session_id, $user_id );

        if ( is_wp_error( $join_data ) ) {
            return $join_data;
        }

        if ( empty( $join_data['stream_url'] ) ) {
            return new WP_Error(
                'no_stream',
                __( 'Stream URL not available', 'inr99-live-class-connector' )
            );
        }

        return $join_data['stream_url'];
    }

    /**
     * Get session chat embed code.
     *
     * @param string $session_id Session ID.
     * @param int $user_id User ID.
     * @return string HTML embed code.
     * @since 1.0.0
     */
    public function get_chat_embed( $session_id, $user_id ) {
        if ( ! $this->chat_enabled ) {
            return '';
        }

        $config = $this->get_chat_config( $session_id, $user_id );

        ob_start();

        ?>
        <div class="inr99-live-chat-embed" data-config='<?php echo wp_json_encode( $config ); ?>'>
            <div class="chat-header">
                <h4><?php _e( 'Live Chat', 'inr99-live-class-connector' ); ?></h4>
                <button type="button" class="chat-toggle">
                    <span class="dashicons dashicons-arrow-up-alt2"></span>
                </button>
            </div>
            <div class="chat-messages">
                <div class="chat-loading">
                    <span class="spinner"></span>
                    <?php _e( 'Loading chat...', 'inr99-live-class-connector' ); ?>
                </div>
            </div>
            <div class="chat-input-area">
                <input type="text"
                       class="chat-input"
                       placeholder="<?php esc_attr_e( 'Type a message...', 'inr99-live-class-connector' ); ?>"
                       disabled />
                <button type="button" class="chat-send" disabled>
                    <span class="dashicons dashicons-send"></span>
                </button>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Track session attendance.
     *
     * @param string $session_id Session ID.
     * @param int $user_id User ID.
     * @param string $action Action (join/leave).
     * @return bool Success.
     * @since 1.0.0
     */
    public function track_attendance( $session_id, $user_id, $action = 'join' ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'inr99_live_attendance';

        $data = array(
            'session_id' => $session_id,
            'user_id'    => $user_id,
            'action'     => $action,
            'timestamp'  => current_time( 'mysql' ),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        );

        $format = array( '%s', '%d', '%s', '%s', '%s' );

        return $wpdb->insert( $table_name, $data, $format );
    }

    /**
     * Get attendance count for a session.
     *
     * @param string $session_id Session ID.
     * @return int Attendance count.
     * @since 1.0.0
     */
    public function get_attendance_count( $session_id ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'inr99_live_attendance';

        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM {$table_name} WHERE session_id = %s AND action = 'join'",
            $session_id
        ) );

        return absint( $count );
    }

    /**
     * Render live stream player.
     *
     * @param string $stream_url Stream URL.
     * @param array $options Player options.
     * @return string HTML output.
     * @since 1.0.0
     */
    public function render_player( $stream_url, $options = array() ) {
        $defaults = array(
            'width'       => '100%',
            'height'      => '500px',
            'autoplay'    => true,
            'controls'    => true,
            'muted'       => false,
        );

        $options = wp_parse_args( $options, $defaults );

        ob_start();

        ?>
        <div class="inr99-live-player-container" style="width: <?php echo esc_attr( $options['width'] ); ?>;">
            <div class="inr99-live-player-wrapper" style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                <video class="inr99-live-player"
                       controls="<?php echo $options['controls'] ? 'true' : 'false'; ?>"
                       autoplay="<?php echo $options['autoplay'] ? 'true' : 'false'; ?>"
                       muted="<?php echo $options['muted'] ? 'true' : 'false'; ?>"
                       style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                       poster="">
                    <source src="<?php echo esc_url( $stream_url ); ?>" type="application/x-mpegURL" />
                    <?php _e( 'Your browser does not support video playback.', 'inr99-live-class-connector' ); ?>
                </video>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render session full view.
     *
     * @param string $session_id Session ID.
     * @param int $user_id User ID.
     * @return string HTML output.
     * @since 1.0.0
     */
    public function render_session_view( $session_id, $user_id ) {
        $session = $this->api_client->get_session( $session_id );

        if ( is_wp_error( $session ) || empty( $session ) ) {
            return '<div class="inr99-live-error">';
            return '<p>' . __( 'Session not found', 'inr99-live-class-connector' ) . '</p>';
            return '</div>';
        }

        // Join session to get stream URL.
        $join_data = $this->join_session( $session_id, $user_id );

        if ( is_wp_error( $join_data ) ) {
            $error_message = $join_data->get_error_message();
            return '<div class="inr99-live-error">';
            return '<p>' . esc_html( $error_message ) . '</p>';
            return '</div>';
        }

        ob_start();

        ?>
        <div class="inr99-live-session-view">
            <div class="session-header">
                <h2 class="session-title"><?php echo esc_html( $session['title'] ); ?></h2>
                <div class="session-meta">
                    <?php if ( ! empty( $session['instructor'] ) ) : ?>
                        <span class="instructor"><?php echo esc_html( $session['instructor'] ); ?></span>
                    <?php endif; ?>
                    <span class="viewer-count">
                        <span class="dashicons dashicons-visibility"></span>
                        <?php echo esc_html( $this->get_attendance_count( $session_id ) ); ?> <?php _e( 'watching', 'inr99-live-class-connector' ); ?>
                    </span>
                </div>
            </div>

            <div class="session-main">
                <div class="video-area">
                    <?php if ( ! empty( $join_data['stream_url'] ) ) : ?>
                        <?php echo $this->render_player( $join_data['stream_url'] ); ?>
                    <?php else : ?>
                        <div class="no-stream">
                            <span class="dashicons dashicons-video-alt3"></span>
                            <p><?php _e( 'Stream not available', 'inr99-live-class-connector' ); ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ( $this->chat_enabled && ! empty( $join_data['chat_enabled'] ) ) : ?>
                    <div class="chat-area">
                        <?php echo $this->get_chat_embed( $session_id, $user_id ); ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $session['description'] ) ) : ?>
                <div class="session-description">
                    <h3><?php _e( 'About this session', 'inr99-live-class-connector' ); ?></h3>
                    <p><?php echo esc_html( $session['description'] ); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php

        return ob_get_clean();
    }
}
