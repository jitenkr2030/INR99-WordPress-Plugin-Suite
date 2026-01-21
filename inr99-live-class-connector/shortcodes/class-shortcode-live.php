<?php
/**
 * Live Shortcode
 *
 * Handles the [inr99_live] shortcode for displaying live class schedule.
 *
 * @package INR99\LiveClassConnector\Shortcodes
 * @since 1.0.0
 */

namespace INR99\LiveClassConnector\Shortcodes;

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Live Shortcode Class
 *
 * Renders the live class schedule with grid or list view.
 *
 * @package INR99\LiveClassConnector\Shortcodes
 * @since 1.0.0
 */
class Shortcode_Live {

    /**
     * Singleton instance of this class.
     *
     * @var Shortcode_Live|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Schedule manager instance.
     *
     * @var \INR99\LiveClassConnector\Schedule_Manager
     * @since 1.0.0
     */
    private $schedule_manager;

    /**
     * Get singleton instance.
     *
     * @return Shortcode_Live The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->schedule_manager = \INR99\LiveClassConnector\Schedule_Manager::get_instance();
    }

    /**
     * Initialize shortcode hooks.
     *
     * @return void
     * @since 1.0.0
     */
    public function init() {
        add_shortcode( 'inr99_live', array( $this, 'render_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue frontend assets.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_assets() {
        global $post;
        if ( ! $post || ! has_shortcode( $post->post_content, 'inr99_live' ) ) {
            return;
        }

        wp_enqueue_style( 'inr99-live-frontend-css', INR99_LIVE_CLASS_ASSETS_URL . 'css/frontend.css', array(), INR99_LIVE_CLASS_VERSION );
        wp_enqueue_script( 'inr99-live-frontend-js', INR99_LIVE_CLASS_ASSETS_URL . 'js/frontend.js', array( 'jquery' ), INR99_LIVE_CLASS_VERSION, true );

        wp_localize_script( 'inr99-live-frontend-js', 'inr99LiveFrontend', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'inr99_live_frontend_nonce' ),
        ) );
    }

    /**
     * Render the live shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     * @since 1.0.0
     */
    public function render_shortcode( $atts ) {
        $defaults = array(
            'view'     => get_option( 'inr99_live_default_view', 'grid' ),
            'limit'    => 10,
            'category' => '',
            'status'   => 'upcoming',
        );

        $atts = shortcode_atts( $defaults, $atts );

        // Check API configuration.
        $api_client = \INR99\LiveClassConnector\API_Client::get_instance();

        if ( ! $api_client->is_configured() ) {
            return $this->render_not_configured();
        }

        // Get schedule data.
        $schedule_data = $this->schedule_manager->get_upcoming_sessions( array(
            'limit'    => absint( $atts['limit'] ),
            'status'   => sanitize_text_field( $atts['status'] ),
            'category' => sanitize_text_field( $atts['category'] ),
        ) );

        if ( isset( $schedule_data['error'] ) ) {
            return $this->render_error( $schedule_data['error'] );
        }

        $sessions = $schedule_data['sessions'];

        ob_start();

        ?>
        <div class="inr99-live-wrapper">
            <div class="inr99-live-header">
                <h2 class="inr99-live-title"><?php _e( 'Live Classes', 'inr99-live-class-connector' ); ?></h2>
                <?php if ( ! empty( $atts['category'] ) ) : ?>
                    <span class="inr99-live-category"><?php echo esc_html( $atts['category'] ); ?></span>
                <?php endif; ?>
            </div>

            <?php if ( empty( $sessions ) ) : ?>
                <div class="inr99-live-empty">
                    <span class="dashicons dashicons-video-alt3"></span>
                    <p><?php _e( 'No live sessions scheduled at the moment.', 'inr99-live-class-connector' ); ?></p>
                    <p class="inr99-live-check-back"><?php _e( 'Check back soon for upcoming classes!', 'inr99-live-class-connector' ); ?></p>
                </div>
            <?php else : ?>
                <div class="inr99-live-schedule view-<?php echo esc_attr( $atts['view'] ); ?>">
                    <?php foreach ( $sessions as $session ) : ?>
                        <?php echo $this->render_session_card( $session, $atts['view'] ); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render a single session card.
     *
     * @param array $session Session data.
     * @param string $view View mode.
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_session_card( $session, $view = 'grid' ) {
        $status_class = 'status-' . $session['status'];
        $status_text = '';

        if ( 'live' === $session['status'] ) {
            $status_text = __( 'LIVE NOW', 'inr99-live-class-connector' );
        } elseif ( 'upcoming' === $session['status'] ) {
            $status_text = sprintf( __( 'In %s', 'inr99-live-class-connector' ), $session['time_until'] );
        } else {
            $status_text = __( 'Ended', 'inr99-live-class-connector' );
        }

        $join_url = add_query_arg( 'session', $session['id'], get_permalink() );

        ob_start();

        ?>
        <div class="inr99-live-session-card <?php echo esc_attr( $status_class ); ?>" data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
            <div class="session-thumbnail">
                <?php if ( ! empty( $session['thumbnail'] ) ) : ?>
                    <img src="<?php echo esc_url( $session['thumbnail'] ); ?>" alt="<?php echo esc_attr( $session['title'] ); ?>" loading="lazy" />
                <?php else : ?>
                    <div class="thumbnail-placeholder">
                        <span class="dashicons dashicons-video-alt3"></span>
                    </div>
                <?php endif; ?>
                <span class="session-status"><?php echo esc_html( $status_text ); ?></span>
            </div>

            <div class="session-content">
                <h3 class="session-title"><?php echo esc_html( $session['title'] ); ?></h3>

                <?php if ( ! empty( $session['instructor'] ) ) : ?>
                    <p class="session-instructor">
                        <span class="dashicons dashicons-businessman"></span>
                        <?php echo esc_html( $session['instructor'] ); ?>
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
                        <a href="<?php echo esc_url( $join_url ); ?>" class="button button-primary join-btn">
                            <span class="dashicons dashicons-video-alt2"></span>
                            <?php _e( 'Join Now', 'inr99-live-class-connector' ); ?>
                        </a>
                    <?php elseif ( 'upcoming' === $session['status'] ) : ?>
                        <button type="button" class="button button-secondary reminder-btn" data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
                            <span class="dashicons dashicons-bell"></span>
                            <?php _e( 'Set Reminder', 'inr99-live-class-connector' ); ?>
                        </button>
                    <?php else : ?>
                        <?php if ( ! empty( $session['has_recording'] ) ) : ?>
                            <a href="<?php echo esc_url( add_query_arg( 'recording', $session['id'], get_permalink() ) ); ?>" class="button button-secondary recording-btn">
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
     * Render not configured message.
     *
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_not_configured() {
        ob_start();

        ?>
        <div class="inr99-live-wrapper">
            <div class="inr99-live-not-configured">
                <span class="dashicons dashicons-warning"></span>
                <h3><?php _e( 'Live Classes Not Configured', 'inr99-live-class-connector' ); ?></h3>
                <p><?php _e( 'Please configure the INR99 Academy API settings to display live classes.', 'inr99-live-class-connector' ); ?></p>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render error message.
     *
     * @param string $error Error message.
     * @return string HTML output.
     * @since 1.0.0
     */
    private function render_error( $error ) {
        ob_start();

        ?>
        <div class="inr99-live-wrapper">
            <div class="inr99-live-error">
                <span class="dashicons dashicons-dismiss"></span>
                <h3><?php _e( 'Error Loading Live Classes', 'inr99-live-class-connector' ); ?></h3>
                <p><?php echo esc_html( $error ); ?></p>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }
}
