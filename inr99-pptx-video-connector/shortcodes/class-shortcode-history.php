<?php
/**
 * History Shortcode Handler
 *
 * Handles the [inr99_pptx_history] shortcode for displaying conversion history.
 *
 * @package INR99\PPTXConverter\Shortcodes
 * @since 1.0.0
 */

namespace INR99\PPTXConverter\Shortcodes;

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * History Shortcode Class
 *
 * Renders a detailed table of user's conversion history.
 *
 * @package INR99\PPTXConverter\Shortcodes
 * @since 1.0.0
 */
class Shortcode_History {

    /**
     * Singleton instance of this class.
     *
     * @var Shortcode_History|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Job manager instance.
     *
     * @var \INR99\PPTXConverter\Job_Manager
     * @since 1.0.0
     */
    private $job_manager;

    /**
     * Constructor
     *
     * Initializes the shortcode handler and retrieves manager instances.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->job_manager = \INR99\PPTXConverter\Job_Manager::get_instance();
    }

    /**
     * Get singleton instance of this class.
     *
     * @return Shortcode_History The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize the shortcode hooks.
     *
     * Registers the shortcode and enqueues necessary assets.
     *
     * @return void
     * @since 1.0.0
     */
    public function init() {
        add_shortcode( 'inr99_pptx_history', array( $this, 'render_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue frontend assets for the history table.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_assets() {
        // Only enqueue if shortcode is used on the page.
        global $post;
        if ( ! $post || ! has_shortcode( $post->post_content, 'inr99_pptx_history' ) ) {
            return;
        }

        wp_enqueue_style(
            'inr99-pptx-frontend-css',
            plugins_url( 'shortcodes/assets/css/frontend.css', INR99_PPTX_CONVERTER_FILE ),
            array(),
            INR99_PPTX_CONVERTER_VERSION
        );
    }

    /**
     * Render the history shortcode.
     *
     * @param array $atts Shortcode attributes.
     * @return string The rendered HTML output.
     * @since 1.0.0
     */
    public function render_shortcode( $atts ) {
        // Check if user is logged in.
        if ( ! is_user_logged_in() ) {
            return $this->render_login_message();
        }

        // Merge default attributes.
        $defaults = array(
            'limit'         => 20,
            'show_quality'  => 'true',
            'show_status'   => 'true',
            'show_download' => 'true',
            'show_date'     => 'true',
            'orderby'       => 'created_at',
            'order'         => 'DESC',
        );

        $atts = shortcode_atts( $defaults, $atts );

        // Get pagination parameters.
        $paged = isset( $_GET['history_paged'] ) ? absint( $_GET['history_paged'] ) : 1;

        // Get user's jobs.
        $args = array(
            'user_id'  => get_current_user_id(),
            'limit'    => absint( $atts['limit'] ),
            'offset'   => ( $paged - 1 ) * absint( $atts['limit'] ),
            'orderby'  => sanitize_sql_orderby( $atts['orderby'] . ' ' . $atts['order'] ),
        );

        $jobs = $this->job_manager->get_jobs( $args );
        $total_jobs = $this->job_manager->get_jobs_count( array( 'user_id' => get_current_user_id() ) );
        $total_pages = ceil( $total_jobs / absint( $atts['limit'] ) );

        // Start output buffering.
        ob_start();

        ?>
        <div class="inr99-pptx-history-wrapper">
            <div class="history-header">
                <h3 class="history-title"><?php _e( 'Conversion History', 'inr99-pptx-converter' ); ?></h3>
                <p class="history-description"><?php _e( 'Track all your PowerPoint to video conversions.', 'inr99-pptx-converter' ); ?></p>
            </div>

            <!-- History Stats -->
            <div class="history-stats">
                <div class="stat-item">
                    <span class="stat-value"><?php echo esc_html( $total_jobs ); ?></span>
                    <span class="stat-label"><?php _e( 'Total', 'inr99-pptx-converter' ); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo esc_html( $this->job_manager->get_completed_count() ); ?></span>
                    <span class="stat-label"><?php _e( 'Completed', 'inr99-pptx-converter' ); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo esc_html( $this->job_manager->get_failed_count() ); ?></span>
                    <span class="stat-label"><?php _e( 'Failed', 'inr99-pptx-converter' ); ?></span>
                </div>
            </div>

            <!-- History Table -->
            <?php if ( empty( $jobs ) ) : ?>
                <div class="history-empty">
                    <span class="dashicons dashicons-media-document"></span>
                    <h4><?php _e( 'No conversion history', 'inr99-pptx-converter' ); ?></h4>
                    <p><?php _e( 'Your conversion history will appear here after you convert your first PowerPoint file.', 'inr99-pptx-converter' ); ?></p>
                </div>
            <?php else : ?>
                <div class="history-table-container">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th class="col-id"><?php _e( 'ID', 'inr99-pptx-converter' ); ?></th>
                                <th class="col-file"><?php _e( 'File Name', 'inr99-pptx-converter' ); ?></th>
                                <?php if ( 'true' === $atts['show_quality'] ) : ?>
                                    <th class="col-quality"><?php _e( 'Quality', 'inr99-pptx-converter' ); ?></th>
                                <?php endif; ?>
                                <?php if ( 'true' === $atts['show_status'] ) : ?>
                                    <th class="col-status"><?php _e( 'Status', 'inr99-pptx-converter' ); ?></th>
                                <?php endif; ?>
                                <?php if ( 'true' === $atts['show_download'] ) : ?>
                                    <th class="col-download"><?php _e( 'Download', 'inr99-pptx-converter' ); ?></th>
                                <?php endif; ?>
                                <?php if ( 'true' === $atts['show_date'] ) : ?>
                                    <th class="col-date"><?php _e( 'Date', 'inr99-pptx-converter' ); ?></th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $jobs as $job ) : ?>
                                <tr class="history-row status-<?php echo esc_attr( $job->status ); ?>">
                                    <td class="col-id">
                                        <span class="job-id">#<?php echo esc_html( $job->id ); ?></span>
                                    </td>
                                    <td class="col-file">
                                        <span class="file-name" title="<?php echo esc_attr( $job->original_filename ); ?>">
                                            <?php echo esc_html( wp_trim_words( $job->original_filename, 25, '...' ) ); ?>
                                        </span>
                                        <?php if ( ! empty( $job->error_message ) ) : ?>
                                            <span class="error-indicator" title="<?php echo esc_attr( $job->error_message ); ?>">
                                                <span class="dashicons dashicons-warning"></span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ( 'true' === $atts['show_quality'] ) : ?>
                                        <td class="col-quality">
                                            <span class="quality-badge"><?php echo esc_html( $job->quality ); ?></span>
                                        </td>
                                    <?php endif; ?>
                                    <?php if ( 'true' === $atts['show_status'] ) : ?>
                                        <td class="col-status">
                                            <span class="status-badge status-<?php echo esc_attr( $job->status ); ?>">
                                                <?php if ( 'processing' === $job->status ) : ?>
                                                    <span class="spinner"></span>
                                                <?php endif; ?>
                                                <?php echo esc_html( ucfirst( $job->status ) ); ?>
                                                <?php if ( 'processing' === $job->status ) : ?>
                                                    (<?php echo esc_html( $job->progress ); ?>%)
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    <?php endif; ?>
                                    <?php if ( 'true' === $atts['show_download'] ) : ?>
                                        <td class="col-download">
                                            <?php if ( 'completed' === $job->status && ! empty( $job->video_url ) ) : ?>
                                                <a href="<?php echo esc_url( $job->video_url ); ?>"
                                                   target="_blank"
                                                   class="button button-primary button-small"
                                                   download>
                                                    <span class="dashicons dashicons-download"></span>
                                                </a>
                                            <?php elseif ( 'failed' === $job->status ) : ?>
                                                <button type="button"
                                                        class="button button-secondary button-small retry-btn"
                                                        data-job-id="<?php echo esc_attr( $job->id ); ?>">
                                                    <span class="dashicons dashicons-update"></span>
                                                </button>
                                            <?php else : ?>
                                                <span class="pending-indicator">-</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <?php if ( 'true' === $atts['show_date'] ) : ?>
                                        <td class="col-date">
                                            <span class="date-text">
                                                <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $job->created_at ) ) ); ?>
                                            </span>
                                            <span class="time-text">
                                                <?php echo esc_html( date_i18n( get_option( 'time_format' ), strtotime( $job->created_at ) ) ); ?>
                                            </span>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ( $total_pages > 1 ) : ?>
                    <div class="history-pagination">
                        <?php
                        $pagination_args = array(
                            'base'   => add_query_arg( 'history_paged', '%#%' ),
                            'format' => '',
                            'current' => $paged,
                            'total'   => $total_pages,
                            'prev_text' => __( '&laquo; Previous', 'inr99-pptx-converter' ),
                            'next_text' => __( 'Next &raquo;', 'inr99-pptx-converter' ),
                        );
                        echo paginate_links( $pagination_args );
                        ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render login message for non-logged-in users.
     *
     * @return string The HTML output.
     * @since 1.0.0
     */
    private function render_login_message() {
        ob_start();
        ?>
        <div class="inr99-pptx-history-wrapper">
            <div class="inr99-pptx-login-required">
                <span class="dashicons dashicons-lock"></span>
                <h3><?php _e( 'Login Required', 'inr99-pptx-converter' ); ?></h3>
                <p><?php _e( 'You must be logged in to view your conversion history.', 'inr99-pptx-converter' ); ?></p>
                <?php
                wp_login_form( array(
                    'redirect' => get_permalink(),
                    'form_id'  => 'inr99-pptx-history-login-form',
                ) );
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
