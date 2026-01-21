<?php
/**
 * Schedule Manager
 *
 * Manages live class schedule data and display logic.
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
 * Schedule Manager Class
 *
 * Handles schedule data fetching, caching, and display preparation.
 *
 * @package INR99\LiveClassConnector\Includes
 * @since 1.0.0
 */
class Schedule_Manager {

    /**
     * Singleton instance of this class.
     *
     * @var Schedule_Manager|null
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
     * Timezone for display.
     *
     * @var string
     * @since 1.0.0
     */
    private $timezone;

    /**
     * Get singleton instance of this class.
     *
     * @return Schedule_Manager The singleton instance.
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
     * Initializes the schedule manager.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->api_client = API_Client::get_instance();
        $this->timezone = get_option( 'inr99_live_timezone', 'Asia/Kolkata' );
    }

    /**
     * Get upcoming sessions.
     *
     * @param array $args Query arguments.
     * @return array Sessions data.
     * @since 1.0.0
     */
    public function get_upcoming_sessions( $args = array() ) {
        $defaults = array(
            'limit'    => 10,
            'offset'   => 0,
            'category' => '',
        );

        $args = wp_parse_args( $args, $defaults );

        $response = $this->api_client->get_schedule( $args );

        if ( is_wp_error( $response ) ) {
            return array(
                'sessions' => array(),
                'total'    => 0,
                'error'    => $response->get_error_message(),
            );
        }

        $sessions = isset( $response['sessions'] ) ? $response['sessions'] : array();
        $total    = isset( $response['total'] ) ? absint( $response['total'] ) : count( $sessions );

        // Process sessions for display.
        foreach ( $sessions as &$session ) {
            $session = $this->process_session_for_display( $session );
        }

        return array(
            'sessions' => $sessions,
            'total'    => $total,
        );
    }

    /**
     * Get today's sessions.
     *
     * @return array Today's sessions.
     * @since 1.0.0
     */
    public function get_todays_sessions() {
        $today = wp_date( 'Y-m-d' );

        $response = $this->api_client->get_schedule( array(
            'date_from' => $today . ' 00:00:00',
            'date_to'   => $today . ' 23:59:59',
            'limit'     => 50,
        ) );

        if ( is_wp_error( $response ) ) {
            return array();
        }

        $sessions = isset( $response['sessions'] ) ? $response['sessions'] : array();

        foreach ( $sessions as &$session ) {
            $session = $this->process_session_for_display( $session );
        }

        return $sessions;
    }

    /**
     * Get session by ID.
     *
     * @param string $session_id Session ID.
     * @return array|null Session data or null.
     * @since 1.0.0
     */
    public function get_session( $session_id ) {
        $response = $this->api_client->get_session( $session_id );

        if ( is_wp_error( $response ) ) {
            return null;
        }

        return $this->process_session_for_display( $response );
    }

    /**
     * Check if session is live now.
     *
     * @param array $session Session data.
     * @return bool True if session is currently live.
     * @since 1.0.0
     */
    public function is_session_live( $session ) {
        $now = current_time( 'timestamp' );

        $start_time = isset( $session['start_time'] ) ? strtotime( $session['start_time'] ) : 0;
        $end_time   = isset( $session['end_time'] ) ? strtotime( $session['end_time'] ) : 0;

        if ( ! $start_time || ! $end_time ) {
            return false;
        }

        return ( $now >= $start_time && $now <= $end_time );
    }

    /**
     * Check if session is upcoming.
     *
     * @param array $session Session data.
     * @return bool True if session is upcoming.
     * @since 1.0.0
     */
    public function is_session_upcoming( $session ) {
        $now = current_time( 'timestamp' );

        $start_time = isset( $session['start_time'] ) ? strtotime( $session['start_time'] ) : 0;

        if ( ! $start_time ) {
            return false;
        }

        return ( $now < $start_time );
    }

    /**
     * Get session status.
     *
     * @param array $session Session data.
     * @return string Status (live, upcoming, ended).
     * @since 1.0.0
     */
    public function get_session_status( $session ) {
        if ( $this->is_session_live( $session ) ) {
            return 'live';
        }

        if ( $this->is_session_upcoming( $session ) ) {
            return 'upcoming';
        }

        return 'ended';
    }

    /**
     * Format session time for display.
     *
     * @param array $session Session data.
     * @return string Formatted time string.
     * @since 1.0.0
     */
    public function format_session_time( $session ) {
        $start_time = isset( $session['start_time'] ) ? $session['start_time'] : '';
        $end_time   = isset( $session['end_time'] ) ? $session['end_time'] : '';

        if ( empty( $start_time ) ) {
            return '';
        }

        $timezone = $this->timezone;

        $start = wp_date( get_option( 'date_format' ), strtotime( $start_time ), new \DateTimeZone( $timezone ) );
        $start_time_formatted = wp_date( get_option( 'time_format' ), strtotime( $start_time ), new \DateTimeZone( $timezone ) );

        if ( ! empty( $end_time ) ) {
            $end_time_formatted = wp_date( get_option( 'time_format' ), strtotime( $end_time ), new \DateTimeZone( $timezone ) );
            return sprintf( '%s, %s - %s', $start, $start_time_formatted, $end_time_formatted );
        }

        return sprintf( '%s, %s', $start, $start_time_formatted );
    }

    /**
     * Get time until session starts.
     *
     * @param array $session Session data.
     * @return string Human readable time difference.
     * @since 1.0.0
     */
    public function get_time_until( $session ) {
        $start_time = isset( $session['start_time'] ) ? $session['start_time'] : '';

        if ( empty( $start_time ) ) {
            return '';
        }

        $now = current_time( 'timestamp' );
        $start = strtotime( $start_time );

        $diff = $start - $now;

        if ( $diff < 0 ) {
            return __( 'Started', 'inr99-live-class-connector' );
        }

        if ( $diff < 3600 ) {
            $minutes = round( $diff / 60 );
            return sprintf( _n( '%d minute', '%d minutes', $minutes, 'inr99-live-class-connector' ), $minutes );
        }

        if ( $diff < 86400 ) {
            $hours = round( $diff / 3600 );
            return sprintf( _n( '%d hour', '%d hours', $hours, 'inr99-live-class-connector' ), $hours );
        }

        $days = round( $diff / 86400 );
        return sprintf( _n( '%d day', '%d days', $days, 'inr99-live-class-connector' ), $days );
    }

    /**
     * Get categories.
     *
     * @return array Categories list.
     * @since 1.0.0
     */
    public function get_categories() {
        $response = $this->api_client->get_categories();

        if ( is_wp_error( $response ) ) {
            return array();
        }

        return isset( $response['categories'] ) ? $response['categories'] : array();
    }

    /**
     * Process session data for frontend display.
     *
     * @param array $session Raw session data.
     * @return array Processed session data.
     * @since 1.0.0
     */
    private function process_session_for_display( $session ) {
        // Add formatted time.
        $session['formatted_time'] = $this->format_session_time( $session );

        // Add status.
        $session['status'] = $this->get_session_status( $session );

        // Add time until.
        $session['time_until'] = $this->get_time_until( $session );

        // Add is_live flag.
        $session['is_live'] = ( 'live' === $session['status'] );

        // Add localized date.
        if ( isset( $session['start_time'] ) ) {
            $session['local_date'] = wp_date(
                get_option( 'date_format' ),
                strtotime( $session['start_time'] ),
                new \DateTimeZone( $this->timezone )
            );
        }

        // Add localized time.
        if ( isset( $session['start_time'] ) ) {
            $session['local_time'] = wp_date(
                get_option( 'time_format' ),
                strtotime( $session['start_time'] ),
                new \DateTimeZone( $this->timezone )
            );
        }

        return $session;
    }

    /**
     * Render session card HTML.
     *
     * @param array $session Session data.
     * @return string HTML output.
     * @since 1.0.0
     */
    public function render_session_card( $session ) {
        ob_start();

        $status_class = 'status-' . $session['status'];
        $status_text = '';

        switch ( $session['status'] ) {
            case 'live':
                $status_text = __( 'LIVE NOW', 'inr99-live-class-connector' );
                break;
            case 'upcoming':
                $status_text = sprintf( __( 'In %s', 'inr99-live-class-connector' ), $session['time_until'] );
                break;
            default:
                $status_text = __( 'Ended', 'inr99-live-class-connector' );
        }

        ?>
        <div class="inr99-live-session-card <?php echo esc_attr( $status_class ); ?>" data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
            <?php if ( ! empty( $session['thumbnail'] ) ) : ?>
                <div class="session-thumbnail">
                    <img src="<?php echo esc_url( $session['thumbnail'] ); ?>" alt="<?php echo esc_attr( $session['title'] ); ?>" />
                    <span class="session-status-badge"><?php echo esc_html( $status_text ); ?></span>
                </div>
            <?php else : ?>
                <div class="session-thumbnail placeholder">
                    <span class="dashicons dashicons-video-alt3"></span>
                    <span class="session-status-badge"><?php echo esc_html( $status_text ); ?></span>
                </div>
            <?php endif; ?>

            <div class="session-content">
                <h3 class="session-title"><?php echo esc_html( $session['title'] ); ?></h3>

                <?php if ( ! empty( $session['instructor'] ) ) : ?>
                    <p class="session-instructor">
                        <span class="instructor-label"><?php _e( 'Instructor:', 'inr99-live-class-connector' ); ?></span>
                        <span class="instructor-name"><?php echo esc_html( $session['instructor'] ); ?></span>
                    </p>
                <?php endif; ?>

                <p class="session-time">
                    <span class="dashicons dashicons-clock"></span>
                    <?php echo esc_html( $session['formatted_time'] ); ?>
                </p>

                <?php if ( ! empty( $session['category'] ) ) : ?>
                    <p class="session-category">
                        <span class="dashicons dashicons-category"></span>
                        <?php echo esc_html( $session['category'] ); ?>
                    </p>
                <?php endif; ?>

                <div class="session-actions">
                    <?php if ( 'live' === $session['status'] ) : ?>
                        <a href="<?php echo esc_url( add_query_arg( 'session', $session['id'], get_permalink() ) ); ?>"
                           class="button button-primary join-live-btn">
                            <span class="dashicons dashicons-video-alt2"></span>
                            <?php _e( 'Join Now', 'inr99-live-class-connector' ); ?>
                        </a>
                    <?php elseif ( 'upcoming' === $session['status'] ) : ?>
                        <button type="button"
                                class="button button-secondary set-reminder-btn"
                                data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
                            <span class="dashicons dashicons-bell"></span>
                            <?php _e( 'Set Reminder', 'inr99-live-class-connector' ); ?>
                        </button>
                    <?php else : ?>
                        <?php if ( ! empty( $session['has_recording'] ) ) : ?>
                            <a href="<?php echo esc_url( add_query_arg( 'recording', $session['id'], get_permalink() ) ); ?>"
                               class="button button-secondary watch-recording-btn">
                                <span class="dashicons dashicons-controls-play"></span>
                                <?php _e( 'Watch Recording', 'inr99-live-class-connector' ); ?>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render schedule grid.
     *
     * @param array $sessions Sessions to display.
     * @param string $view View mode (grid/list).
     * @return string HTML output.
     * @since 1.0.0
     */
    public function render_schedule_grid( $sessions, $view = 'grid' ) {
        if ( empty( $sessions ) ) {
            return '<div class="inr99-live-no-sessions">';
            return '<p>' . __( 'No live sessions scheduled at the moment.', 'inr99-live-class-connector' ) . '</p>';
            return '</div>';
        }

        $view_class = ( 'list' === $view ) ? 'view-list' : 'view-grid';

        ob_start();

        ?>
        <div class="inr99-live-schedule <?php echo esc_attr( $view_class ); ?>">
            <div class="sessions-container">
                <?php foreach ( $sessions as $session ) : ?>
                    <?php echo $this->render_session_card( $session ); ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}
