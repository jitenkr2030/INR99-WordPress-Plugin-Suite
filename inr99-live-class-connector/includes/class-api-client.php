<?php
/**
 * API Client
 *
 * Handles all communication with the INR99 Academy API for live class operations.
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
 * API Client Class
 *
 * Manages API communication for live schedule, session joining, and recordings.
 *
 * @package INR99\LiveClassConnector\Includes
 * @since 1.0.0
 */
class API_Client {

    /**
     * Singleton instance of this class.
     *
     * @var API_Client|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * API endpoint.
     *
     * @var string
     * @since 1.0.0
     */
    private $api_endpoint;

    /**
     * API key.
     *
     * @var string
     * @since 1.0.0
     */
    private $api_key;

    /**
     * Cache timeout in seconds (1 hour).
     *
     * @var int
     * @since 1.0.0
     */
    private $cache_timeout = 3600;

    /**
     * Get singleton instance of this class.
     *
     * @return API_Client The singleton instance.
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
     * Initializes the API client with stored credentials.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->api_endpoint = get_option( 'inr99_live_api_endpoint', 'https://api.inr99.academy/v1' );
        $this->api_key = get_option( 'inr99_live_api_key', '' );
    }

    /**
     * Check if API is configured.
     *
     * @return bool True if API key is set.
     * @since 1.0.0
     */
    public function is_configured() {
        return ! empty( $this->api_key );
    }

    /**
     * Make API request.
     *
     * @param string $endpoint API endpoint path.
     * @param string $method HTTP method (GET, POST, etc.).
     * @param array $args Additional arguments.
     * @return array|WP_Error Response array or error.
     * @since 1.0.0
     */
    private function request( $endpoint, $method = 'GET', $args = array() ) {
        if ( ! $this->is_configured() ) {
            return new WP_Error(
                'api_not_configured',
                __( 'API key is not configured', 'inr99-live-class-connector' )
            );
        }

        $url = trailingslashit( $this->api_endpoint ) . ltrim( $endpoint, '/' );

        $defaults = array(
            'method'  => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ),
            'timeout' => 30,
        );

        $args = wp_parse_args( $args, $defaults );

        if ( 'GET' === $method && ! empty( $args['body'] ) ) {
            $url = add_query_arg( $args['body'], $url );
            unset( $args['body'] );
        }

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_Error(
                'invalid_json',
                __( 'Invalid JSON response from API', 'inr99-live-class-connector' )
            );
        }

        $status_code = wp_remote_retrieve_response_code( $response );

        if ( $status_code >= 400 ) {
            $message = $data['message'] ?? __( 'API request failed', 'inr99-live-class-connector' );
            return new WP_Error( 'api_error_' . $status_code, $message );
        }

        return $data;
    }

    /**
     * Get live schedule.
     *
     * @param array $args Query arguments.
     * @return array|WP_Error Schedule data or error.
     * @since 1.0.0
     */
    public function get_schedule( $args = array() ) {
        $cache_key = 'inr99_live_schedule_' . md5( serialize( $args ) );
        $cached = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $defaults = array(
            'status'   => 'upcoming',
            'limit'    => 20,
            'offset'   => 0,
            'category' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        $endpoint = 'api/public/live/schedule';
        $response = $this->request( $endpoint, 'GET', array( 'body' => $args ) );

        if ( ! is_wp_error( $response ) ) {
            set_transient( $cache_key, $response, $this->cache_timeout );
        }

        return $response;
    }

    /**
     * Get live session details.
     *
     * @param string $session_id Session ID.
     * @return array|WP_Error Session data or error.
     * @since 1.0.0
     */
    public function get_session( $session_id ) {
        $cache_key = 'inr99_live_session_' . $session_id;
        $cached = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $endpoint = 'api/public/live/session/' . urlencode( $session_id );
        $response = $this->request( $endpoint, 'GET' );

        if ( ! is_wp_error( $response ) ) {
            set_transient( $cache_key, $response, $this->cache_timeout * 2 );
        }

        return $response;
    }

    /**
     * Join live session.
     *
     * @param string $session_id Session ID.
     * @param int $user_id WordPress user ID.
     * @return array|WP_Error Join data with stream URL or error.
     * @since 1.0.0
     */
    public function join_session( $session_id, $user_id ) {
        $endpoint = 'api/public/live/join';

        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return new WP_Error(
                'invalid_user',
                __( 'Invalid user', 'inr99-live-class-connector' )
            );
        }

        $args = array(
            'body' => array(
                'session_id' => $session_id,
                'user_id'    => $user_id,
                'email'      => $user->user_email,
                'name'       => $user->display_name,
            ),
        );

        return $this->request( $endpoint, 'POST', $args );
    }

    /**
     * Get recordings.
     *
     * @param array $args Query arguments.
     * @return array|WP_Error Recordings data or error.
     * @since 1.0.0
     */
    public function get_recordings( $args = array() ) {
        $cache_key = 'inr99_live_recordings_' . md5( serialize( $args ) );
        $cached = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $defaults = array(
            'limit'   => 20,
            'offset'  => 0,
            'session' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        $endpoint = 'api/public/live/recordings';
        $response = $this->request( $endpoint, 'GET', array( 'body' => $args ) );

        if ( ! is_wp_error( $response ) ) {
            set_transient( $cache_key, $response, $this->cache_timeout );
        }

        return $response;
    }

    /**
     * Get recording details.
     *
     * @param string $recording_id Recording ID.
     * @return array|WP_Error Recording data or error.
     * @since 1.0.0
     */
    public function get_recording( $recording_id ) {
        $cache_key = 'inr99_live_recording_' . $recording_id;
        $cached = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $endpoint = 'api/public/live/recording/' . urlencode( $recording_id );
        $response = $this->request( $endpoint, 'GET' );

        if ( ! is_wp_error( $response ) ) {
            set_transient( $cache_key, $response, $this->cache_timeout * 2 );
        }

        return $response;
    }

    /**
     * Get session categories.
     *
     * @return array|WP_Error Categories data or error.
     * @since 1.0.0
     */
    public function get_categories() {
        $cached = get_transient( 'inr99_live_categories' );

        if ( false !== $cached ) {
            return $cached;
        }

        $endpoint = 'api/public/live/categories';
        $response = $this->request( $endpoint, 'GET' );

        if ( ! is_wp_error( $response ) ) {
            set_transient( 'inr99_live_categories', $response, $this->cache_timeout * 6 );
        }

        return $response;
    }

    /**
     * Check API status.
     *
     * @return array Status information.
     * @since 1.0.0
     */
    public function check_api_status() {
        if ( ! $this->is_configured() ) {
            return array(
                'status'  => 'disconnected',
                'message' => __( 'API key not configured', 'inr99-live-class-connector' ),
            );
        }

        $response = $this->request( 'api/health', 'GET' );

        if ( is_wp_error( $response ) ) {
            return array(
                'status'  => 'error',
                'message' => $response->get_error_message(),
            );
        }

        return array(
            'status'  => 'connected',
            'message' => __( 'API is connected', 'inr99-live-class-connector' ),
        );
    }

    /**
     * Invalidate all cache.
     *
     * @return void
     * @since 1.0.0
     */
    public function clear_cache() {
        global $wpdb;

        $wpdb->delete(
            $wpdb->options,
            array( 'option_name' => array( '_transient_inr99_live_schedule', '_transient_inr99_live_recordings' ) )
        );

        delete_transient( 'inr99_live_schedule' );
        delete_transient( 'inr99_live_recordings' );
        delete_transient( 'inr99_live_categories' );
    }
}
