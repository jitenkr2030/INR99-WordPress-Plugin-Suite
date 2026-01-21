<?php
/**
 * Upload Shortcode Handler
 *
 * Handles the [inr99_pptx_upload] shortcode for displaying the PPTX upload form.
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
 * Upload Shortcode Class
 *
 * Renders the PPTX file upload form with quality selection and progress tracking.
 *
 * @package INR99\PPTXConverter\Shortcodes
 * @since 1.0.0
 */
class Shortcode_Upload {

    /**
     * Singleton instance of this class.
     *
     * @var Shortcode_Upload|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Upload handler instance.
     *
     * @var \INR99\PPTXConverter\Upload_Handler
     * @since 1.0.0
     */
    private $upload_handler;

    /**
     * License manager instance.
     *
     * @var \INR99\PPTXConverter\License_Manager
     * @since 1.0.0
     */
    private $license_manager;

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
        $this->upload_handler  = \INR99\PPTXConverter\Upload_Handler::get_instance();
        $this->license_manager = \INR99\PPTXConverter\License_Manager::get_instance();
        $this->job_manager     = \INR99\PPTXConverter\Job_Manager::get_instance();
    }

    /**
     * Get singleton instance of this class.
     *
     * @return Shortcode_Upload The singleton instance.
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
        add_shortcode( 'inr99_pptx_upload', array( $this, 'render_shortcode' ) );
        add_action( 'wp_ajax_inr99_pptx_upload', array( $this, 'handle_ajax_upload' ) );
        add_action( 'wp_ajax_nopriv_inr99_pptx_upload', array( $this, 'handle_ajax_upload' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Enqueue frontend assets for the upload form.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_assets() {
        // Only enqueue if shortcode is used on the page.
        global $post;
        if ( ! $post || ! has_shortcode( $post->post_content, 'inr99_pptx_upload' ) ) {
            return;
        }

        // Enqueue CSS.
        wp_enqueue_style(
            'inr99-pptx-frontend-css',
            plugins_url( 'shortcodes/assets/css/frontend.css', INR99_PPTX_CONVERTER_FILE ),
            array(),
            INR99_PPTX_CONVERTER_VERSION
        );

        // Enqueue JavaScript.
        wp_enqueue_script(
            'inr99-pptx-frontend-js',
            plugins_url( 'shortcodes/assets/js/frontend.js', INR99_PPTX_CONVERTER_FILE ),
            array( 'jquery' ),
            INR99_PPTX_CONVERTER_VERSION,
            true
        );

        // Localize script with AJAX data.
        wp_localize_script(
            'inr99-pptx-frontend-js',
            'inr99PptxFrontend',
            array(
                'ajax_url'      => admin_url( 'admin-ajax.php' ),
                'nonce'         => wp_create_nonce( 'inr99_pptx_upload_nonce' ),
                'i18n'          => array(
                    'select_file'        => __( 'Select PPTX File', 'inr99-pptx-converter' ),
                    'upload_progress'    => __( 'Uploading: ', 'inr99-pptx-converter' ),
                    'processing'         => __( 'Processing: ', 'inr99-pptx-converter' ),
                    'complete'           => __( 'Conversion Complete!', 'inr99-pptx-converter' ),
                    'failed'             => __( 'Conversion Failed', 'inr99-pptx-converter' ),
                    'error'              => __( 'An error occurred', 'inr99-pptx-converter' ),
                    'quota_exceeded'     => __( 'Monthly quota exceeded', 'inr99-pptx-converter' ),
                    'download'           => __( 'Download Video', 'inr99-pptx-converter' ),
                    'view_gallery'       => __( 'View Gallery', 'inr99-pptx-converter' ),
                    'try_again'          => __( 'Try Again', 'inr99-pptx-converter' ),
                    'file_too_large'     => __( 'File is too large', 'inr99-pptx-converter' ),
                    'invalid_file'       => __( 'Invalid file type', 'inr99-pptx-converter' ),
                    'please_wait'        => __( 'Please wait...', 'inr99-pptx-converter' ),
                ),
            )
        );
    }

    /**
     * Render the upload shortcode.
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

        // Check if API is configured.
        if ( ! $this->upload_handler->is_api_configured() ) {
            return $this->render_api_not_configured();
        }

        // Check usage quota.
        if ( ! $this->check_usage_quota() ) {
            return $this->render_quota_exceeded();
        }

        // Merge default attributes.
        $defaults = array(
            'quality'       => get_option( 'inr99_pptx_default_quality', '1080p' ),
            'show_quality'  => 'true',
            'button_text'   => __( 'Convert to Video', 'inr99-pptx-converter' ),
            'max_size'      => 50, // MB.
        );

        $atts = shortcode_atts( $defaults, $atts );

        // Check if user has pro license.
        $is_pro = $this->license_manager->is_pro_license();
        $available_qualities = $is_pro ? array( '720p', '1080p', '1440p', '2160p' ) : array( '720p', '1080p' );

        // Start output buffering.
        ob_start();

        ?>
        <div class="inr99-pptx-upload-wrapper" id="inr99-pptx-upload-wrapper">
            <div class="inr99-pptx-upload-form">
                <div class="upload-header">
                    <h3 class="upload-title"><?php _e( 'Convert PowerPoint to Video', 'inr99-pptx-converter' ); ?></h3>
                    <p class="upload-description"><?php _e( 'Upload your PPTX file and convert it to a professional video format.', 'inr99-pptx-converter' ); ?></p>
                </div>

                <form id="inr99-pptx-upload-form" enctype="multipart/form-data">
                    <?php wp_nonce_field( 'inr99_pptx_upload', 'inr99_pptx_nonce' ); ?>

                    <!-- File Selection -->
                    <div class="upload-field file-input-container">
                        <div class="file-drop-zone" id="file-drop-zone">
                            <span class="dashicons dashicons-cloud-upload"></span>
                            <p class="drop-text"><?php _e( 'Drag & drop your PPTX file here', 'inr99-pptx-converter' ); ?></p>
                            <p class="or-text"><?php _e( 'or', 'inr99-pptx-converter' ); ?></p>
                            <label for="inr99-pptx-file-input" class="button button-secondary">
                                <?php _e( 'Browse Files', 'inr99-pptx-converter' ); ?>
                            </label>
                            <input type="file"
                                   id="inr99-pptx-file-input"
                                   name="inr99_pptx_file"
                                   accept=".pptx,.ppt"
                                   hidden />
                        </div>

                        <div class="file-preview" id="file-preview" style="display: none;">
                            <div class="file-icon">
                                <span class="dashicons dashicons-media-document"></span>
                            </div>
                            <div class="file-info">
                                <span class="file-name" id="file-name"></span>
                                <span class="file-size" id="file-size"></span>
                            </div>
                            <button type="button" class="remove-file" id="remove-file">
                                <span class="dashicons dashicons-dismiss"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Quality Selection -->
                    <?php if ( 'true' === $atts['show_quality'] ) : ?>
                        <div class="upload-field quality-selection">
                            <label for="inr99-pptx-quality"><?php _e( 'Video Quality', 'inr99-pptx-converter' ); ?></label>
                            <select id="inr99-pptx-quality" name="quality">
                                <?php foreach ( $available_qualities as $quality ) : ?>
                                    <option value="<?php echo esc_attr( $quality ); ?>" <?php selected( $atts['quality'], $quality ); ?>>
                                        <?php echo esc_html( $quality ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ( ! $is_pro ) : ?>
                                <p class="quality-note">
                                    <span class="dashicons dashicons-info"></span>
                                    <?php _e( 'Higher quality options require a Pro license.', 'inr99-pptx-converter' ); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php else : ?>
                        <input type="hidden" name="quality" value="<?php echo esc_attr( $atts['quality'] ); ?>" />
                    <?php endif; ?>

                    <!-- Usage Info -->
                    <div class="upload-field usage-info">
                        <?php $this->render_usage_bar(); ?>
                    </div>

                    <!-- Submit Button -->
                    <div class="upload-field submit-container">
                        <button type="submit" class="button button-primary button-large" id="inr99-pptx-submit">
                            <span class="button-text"><?php echo esc_html( $atts['button_text'] ); ?></span>
                            <span class="button-loader" style="display: none;">
                                <span class="spinner"></span>
                                <?php _e( 'Processing...', 'inr99-pptx-converter' ); ?>
                            </span>
                        </button>
                    </div>
                </form>

                <!-- Progress Display -->
                <div class="upload-progress" id="upload-progress" style="display: none;">
                    <div class="progress-header">
                        <span class="progress-status"><?php _e( 'Converting...', 'inr99-pptx-converter' ); ?></span>
                        <span class="progress-percent">0%</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill"></div>
                    </div>
                    <p class="progress-message"></p>
                </div>

                <!-- Result Display -->
                <div class="upload-result" id="upload-result" style="display: none;">
                    <div class="result-icon success" style="display: none;">
                        <span class="dashicons dashicons-yes-alt"></span>
                    </div>
                    <div class="result-icon error" style="display: none;">
                        <span class="dashicons dashicons-dismiss"></span>
                    </div>
                    <h4 class="result-title"></h4>
                    <p class="result-message"></p>
                    <div class="result-actions">
                        <a href="#" class="button button-primary result-download" style="display: none;">
                            <span class="dashicons dashicons-download"></span>
                            <?php _e( 'Download Video', 'inr99-pptx-converter' ); ?>
                        </a>
                        <a href="#" class="button button-secondary result-gallery">
                            <span class="dashicons dashicons-images-alt2"></span>
                            <?php _e( 'View Gallery', 'inr99-pptx-converter' ); ?>
                        </a>
                        <button type="button" class="button button-secondary result-retry" style="display: none;">
                            <span class="dashicons dashicons-update"></span>
                            <?php _e( 'Try Again', 'inr99-pptx-converter' ); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Render the usage quota bar.
     *
     * @return void
     * @since 1.0.0
     */
    private function render_usage_bar() {
        $is_pro = $this->license_manager->is_pro_license();
        $monthly_usage = $this->job_manager->get_monthly_usage();
        $monthly_quota = get_option( 'inr99_pptx_monthly_quota', 10 );

        if ( $is_pro ) :
            ?>
            <div class="usage-bar-container pro">
                <div class="usage-info">
                    <span class="usage-label"><?php _e( 'Pro License', 'inr99-pptx-converter' ); ?></span>
                    <span class="usage-badge"><?php _e( 'Unlimited', 'inr99-pptx-converter' ); ?></span>
                </div>
            </div>
            <?php
        else :
            $usage_percentage = min( 100, round( ( $monthly_usage / $monthly_quota ) * 100 ) );
            ?>
            <div class="usage-bar-container">
                <div class="usage-header">
                    <span class="usage-label"><?php _e( 'Monthly Usage', 'inr99-pptx-converter' ); ?></span>
                    <span class="usage-count"><?php printf( __( '%d/%d', 'inr99-pptx-converter' ), $monthly_usage, $monthly_quota ); ?></span>
                </div>
                <div class="usage-bar">
                    <div class="usage-fill" style="width: <?php echo esc_attr( $usage_percentage ); ?>%;"></div>
                </div>
                <?php if ( $usage_percentage >= 80 ) : ?>
                    <p class="usage-warning">
                        <span class="dashicons dashicons-warning"></span>
                        <?php _e( 'You are running low on your monthly quota.', 'inr99-pptx-converter' ); ?>
                        <a href="#" class="upgrade-link"><?php _e( 'Upgrade to Pro', 'inr99-pptx-converter' ); ?></a>
                    </p>
                <?php endif; ?>
            </div>
            <?php
        endif;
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
        <div class="inr99-pptx-upload-wrapper">
            <div class="inr99-pptx-login-required">
                <span class="dashicons dashicons-lock"></span>
                <h3><?php _e( 'Login Required', 'inr99-pptx-converter' ); ?></h3>
                <p><?php _e( 'You must be logged in to convert PowerPoint files to video.', 'inr99-pptx-converter' ); ?></p>
                <?php
                wp_login_form( array(
                    'redirect' => get_permalink(),
                    'form_id'  => 'inr99-pptx-login-form',
                ) );
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render API not configured message.
     *
     * @return string The HTML output.
     * @since 1.0.0
     */
    private function render_api_not_configured() {
        ob_start();
        ?>
        <div class="inr99-pptx-upload-wrapper">
            <div class="inr99-pptx-api-not-configured">
                <span class="dashicons dashicons-warning"></span>
                <h3><?php _e( 'Configuration Required', 'inr99-pptx-converter' ); ?></h3>
                <p><?php _e( 'The PPTX Converter is not properly configured. Please contact the site administrator.', 'inr99-pptx-converter' ); ?></p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render quota exceeded message.
     *
     * @return string The HTML output.
     * @since 1.0.0
     */
    private function render_quota_exceeded() {
        ob_start();
        ?>
        <div class="inr99-pptx-upload-wrapper">
            <div class="inr99-pptx-quota-exceeded">
                <span class="dashicons dashicons-dismiss"></span>
                <h3><?php _e( 'Quota Exceeded', 'inr99-pptx-converter' ); ?></h3>
                <p><?php _e( 'You have reached your monthly conversion limit. Please upgrade to Pro for unlimited conversions.', 'inr99-pptx-converter' ); ?></p>
                <a href="#" class="button button-primary upgrade-button">
                    <?php _e( 'Upgrade to Pro', 'inr99-pptx-converter' ); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Check if user has remaining usage quota.
     *
     * @return bool True if quota available, false otherwise.
     * @since 1.0.0
     */
    private function check_usage_quota() {
        // Pro users always have unlimited quota.
        if ( $this->license_manager->is_pro_license() ) {
            return true;
        }

        $monthly_usage = $this->job_manager->get_monthly_usage();
        $monthly_quota = get_option( 'inr99_pptx_monthly_quota', 10 );

        return $monthly_usage < $monthly_quota;
    }

    /**
     * Handle AJAX file upload request.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_ajax_upload() {
        // Verify nonce.
        if ( ! wp_verify_nonce( $_POST['inr99_pptx_nonce'] ?? '', 'inr99_pptx_upload' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed', 'inr99-pptx-converter' ) ) );
        }

        // Check if user is logged in.
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'You must be logged in to upload files', 'inr99-pptx-converter' ) ) );
        }

        // Check API configuration.
        if ( ! $this->upload_handler->is_api_configured() ) {
            wp_send_json_error( array( 'message' => __( 'API not configured', 'inr99-pptx-converter' ) ) );
        }

        // Check usage quota.
        if ( ! $this->check_usage_quota() ) {
            wp_send_json_error( array( 'message' => __( 'Monthly quota exceeded', 'inr99-pptx-converter' ) ) );
        }

        // Validate file.
        if ( empty( $_FILES['inr99_pptx_file']['name'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No file selected', 'inr99-pptx-converter' ) ) );
        }

        $file = $_FILES['inr99_pptx_file'];
        $quality = sanitize_text_field( $_POST['quality'] ?? '1080p' );

        // Validate file type.
        $allowed_extensions = array( 'pptx', 'ppt' );
        $file_extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

        if ( ! in_array( $file_extension, $allowed_extensions ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid file type. Please upload a PPTX or PPT file.', 'inr99-pptx-converter' ) ) );
        }

        // Validate file size (50MB limit).
        $max_size = 50 * 1024 * 1024; // 50MB in bytes.
        if ( $file['size'] > $max_size ) {
            wp_send_json_error( array( 'message' => __( 'File is too large. Maximum size is 50MB.', 'inr99-pptx-converter' ) ) );
        }

        // Upload file and create job.
        $result = $this->upload_handler->handle_upload( $file, $quality );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array(
            'message'  => __( 'File uploaded successfully. Conversion in progress...', 'inr99-pptx-converter' ),
            'job_id'   => $result->id,
            'job_data' => $result,
        ) );
    }
}
