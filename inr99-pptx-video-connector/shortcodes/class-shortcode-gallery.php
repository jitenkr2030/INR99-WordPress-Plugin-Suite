<?php
/**
 * Gallery Shortcode Handler
 *
 * Handles the [inr99_pptx_gallery] shortcode for displaying user's video gallery.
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
 * Gallery Shortcode Class
 *
 * Renders a gallery of user's converted videos with filtering and pagination.
 *
 * @package INR99\PPTXConverter\Shortcodes
 * @since 1.0.0
 */
class Shortcode_Gallery {

    /**
     * Singleton instance of this class.
     *
     * @var Shortcode_Gallery|null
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
     * @return Shortcode_Gallery The singleton instance.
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
        add_shortcode( 'inr99_pptx_gallery', array( $this, 'render_shortcode' ) );
        add_action( 'wp_ajax_inr99_pptx_refresh_status', array( $this, 'handle_ajax_refresh_status' ) );
        add_action( 'wp_ajax_nopriv_inr99_pptx_refresh_status', array( $this, 'handle_ajax_refresh_status' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue frontend assets for the gallery.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_assets() {
        // Only enqueue if shortcode is used on the page.
        global $post;
        if ( ! $post || ! has_shortcode( $post->post_content, 'inr99_pptx_gallery' ) ) {
            return;
        }

        wp_enqueue_style(
            'inr99-pptx-frontend-css',
            plugins_url( 'shortcodes/assets/css/frontend.css', INR99_PPTX_CONVERTER_FILE ),
            array(),
            INR99_PPTX_CONVERTER_VERSION
        );

        wp_enqueue_script(
            'inr99-pptx-frontend-js',
            plugins_url( 'shortcodes/assets/js/frontend.js', INR99_PPTX_CONVERTER_FILE ),
            array( 'jquery' ),
            INR99_PPTX_CONVERTER_VERSION,
            true
        );

        wp_localize_script(
            'inr99-pptx-frontend-js',
            'inr99PptxFrontend',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'inr99_pptx_gallery_nonce' ),
            )
        );
    }

    /**
     * Render the gallery shortcode.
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
            'limit'         => 12,
            'show_status'   => 'true',
            'show_download' => 'true',
            'show_delete'   => 'false',
            'columns'       => 3,
            'orderby'       => 'created_at',
            'order'         => 'DESC',
        );

        $atts = shortcode_atts( $defaults, $atts );

        // Get pagination parameters.
        $paged = get_query_var( 'paged' ) ? absint( get_query_var( 'paged' ) ) : 1;
        if ( isset( $_GET['gallery_paged'] ) ) {
            $paged = absint( $_GET['gallery_paged'] );
        }

        // Get filter parameters.
        $status_filter = isset( $_GET['gallery_status'] ) ? sanitize_key( $_GET['gallery_status'] ) : 'all';

        // Get user's jobs.
        $args = array(
            'user_id'  => get_current_user_id(),
            'status'   => ( 'all' !== $status_filter ) ? $status_filter : '',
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
        <div class="inr99-pptx-gallery-wrapper">
            <div class="gallery-header">
                <h3 class="gallery-title"><?php _e( 'My Videos', 'inr99-pptx-converter' ); ?></h3>
                <p class="gallery-description"><?php _e( 'View and download your converted videos.', 'inr99-pptx-converter' ); ?></p>
            </div>

            <!-- Status Filter Tabs -->
            <div class="gallery-filter-tabs">
                <a href="?gallery_status=all" class="filter-tab <?php echo ( 'all' === $status_filter ) ? 'active' : ''; ?>">
                    <?php _e( 'All', 'inr99-pptx-converter' ); ?>
                </a>
                <a href="?gallery_status=completed" class="filter-tab <?php echo ( 'completed' === $status_filter ) ? 'active' : ''; ?>">
                    <?php _e( 'Completed', 'inr99-pptx-converter' ); ?>
                </a>
                <a href="?gallery_status=processing" class="filter-tab <?php echo ( 'processing' === $status_filter ) ? 'active' : ''; ?>">
                    <?php _e( 'Processing', 'inr99-pptx-converter' ); ?>
                </a>
                <a href="?gallery_status=pending" class="filter-tab <?php echo ( 'pending' === $status_filter ) ? 'active' : ''; ?>">
                    <?php _e( 'Pending', 'inr99-pptx-converter' ); ?>
                </a>
                <a href="?gallery_status=failed" class="filter-tab <?php echo ( 'failed' === $status_filter ) ? 'active' : ''; ?>">
                    <?php _e( 'Failed', 'inr99-pptx-converter' ); ?>
                </a>
            </div>

            <!-- Gallery Grid -->
            <?php if ( empty( $jobs ) ) : ?>
                <div class="gallery-empty">
                    <span class="dashicons dashicons-video-alt3"></span>
                    <h4><?php _e( 'No videos yet', 'inr99-pptx-converter' ); ?></h4>
                    <p><?php _e( 'Upload your first PowerPoint file to see it here.', 'inr99-pptx-converter' ); ?></p>
                    <a href="#" class="button button-primary upload-link">
                        <?php _e( 'Upload PPTX', 'inr99-pptx-converter' ); ?>
                    </a>
                </div>
            <?php else : ?>
                <div class="gallery-grid" style="--columns: <?php echo esc_attr( $atts['columns'] ); ?>;">
                    <?php foreach ( $jobs as $job ) : ?>
                        <div class="gallery-item" data-job-id="<?php echo esc_attr( $job->id ); ?>">
                            <div class="item-thumbnail">
                                <?php if ( 'completed' === $job->status && ! empty( $job->video_url ) ) : ?>
                                    <div class="video-preview">
                                        <span class="play-icon dashicons dashicons-play-alt"></span>
                                    </div>
                                    <span class="quality-badge"><?php echo esc_html( $job->quality ); ?></span>
                                <?php elseif ( 'processing' === $job->status ) : ?>
                                    <div class="processing-preview">
                                        <span class="spinner"></span>
                                        <span class="progress-text"><?php printf( __( '%d%%', 'inr99-pptx-converter' ), $job->progress ); ?></span>
                                    </div>
                                <?php elseif ( 'failed' === $job->status ) : ?>
                                    <div class="failed-preview">
                                        <span class="dashicons dashicons-dismiss"></span>
                                    </div>
                                <?php else : ?>
                                    <div class="pending-preview">
                                        <span class="dashicons dashicons-clock"></span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="item-info">
                                <h4 class="item-title" title="<?php echo esc_attr( $job->original_filename ); ?>">
                                    <?php echo esc_html( wp_trim_words( $job->original_filename, 20, '...' ) ); ?>
                                </h4>

                                <?php if ( 'true' === $atts['show_status'] ) : ?>
                                    <span class="item-status status-<?php echo esc_attr( $job->status ); ?>">
                                        <?php echo esc_html( ucfirst( $job->status ) ); ?>
                                        <?php if ( 'processing' === $job->status ) : ?>
                                            (<?php echo esc_html( $job->progress ); ?>%)
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>

                                <span class="item-date">
                                    <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $job->created_at ) ) ); ?>
                                </span>
                            </div>

                            <div class="item-actions">
                                <?php if ( 'completed' === $job->status && ! empty( $job->video_url ) ) : ?>
                                    <?php if ( 'true' === $atts['show_download'] ) : ?>
                                        <a href="<?php echo esc_url( $job->video_url ); ?>"
                                           target="_blank"
                                           class="button button-primary button-small"
                                           download>
                                            <span class="dashicons dashicons-download"></span>
                                            <?php _e( 'Download', 'inr99-pptx-converter' ); ?>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url( $job->video_url ); ?>"
                                       target="_blank"
                                       class="button button-secondary button-small">
                                        <span class="dashicons dashicons-play"></span>
                                        <?php _e( 'Watch', 'inr99-pptx-converter' ); ?>
                                    </a>
                                <?php elseif ( 'failed' === $job->status ) : ?>
                                    <button type="button"
                                            class="button button-secondary button-small retry-btn"
                                            data-job-id="<?php echo esc_attr( $job->id ); ?>">
                                        <span class="dashicons dashicons-update"></span>
                                        <?php _e( 'Retry', 'inr99-pptx-converter' ); ?>
                                    </button>
                                <?php endif; ?>

                                <?php if ( 'true' === $atts['show_delete'] ) : ?>
                                    <button type="button"
                                            class="button button-link-delete button-small delete-btn"
                                            data-job-id="<?php echo esc_attr( $job->id ); ?>">
                                        <span class="dashicons dashicons-trash"></span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ( $total_pages > 1 ) : ?>
                    <div class="gallery-pagination">
                        <?php
                        $pagination_args = array(
                            'base'   => add_query_arg( 'gallery_paged', '%#%' ),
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
        <div class="inr99-pptx-gallery-wrapper">
            <div class="inr99-pptx-login-required">
                <span class="dashicons dashicons-lock"></span>
                <h3><?php _e( 'Login Required', 'inr99-pptx-converter' ); ?></h3>
                <p><?php _e( 'You must be logged in to view your video gallery.', 'inr99-pptx-converter' ); ?></p>
                <?php
                wp_login_form( array(
                    'redirect' => get_permalink(),
                    'form_id'  => 'inr99-pptx-gallery-login-form',
                ) );
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Handle AJAX status refresh request.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_ajax_refresh_status() {
        // Verify nonce.
        if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'inr99_pptx_gallery_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'inr99-pptx-converter' ) ) );
        }

        // Check if user is logged in.
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in', 'inr99-pptx-converter' ) ) );
        }

        $job_id = absint( $_POST['job_id'] ?? 0 );

        if ( ! $job_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid job ID', 'inr99-pptx-converter' ) ) );
        }

        $job = $this->job_manager->get_job( $job_id );

        if ( ! $job || $job->user_id !== get_current_user_id() ) {
            wp_send_json_error( array( 'message' => __( 'Job not found', 'inr99-pptx-converter' ) ) );
        }

        wp_send_json_success( array(
            'status'   => $job->status,
            'progress' => $job->progress,
            'video_url' => $job->video_url ?? '',
            'error'    => $job->error_message ?? '',
        ) );
    }
}
