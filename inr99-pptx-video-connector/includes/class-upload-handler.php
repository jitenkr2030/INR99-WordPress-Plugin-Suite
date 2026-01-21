<?php
/**
 * INR99 PPTX Converter - Upload Handler
 * 
 * Handles file uploads and initiates conversion
 */

namespace INR99\PPTX\Converter;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Upload_Handler
 * 
 * Manages file uploads and conversion initiation
 */
class Upload_Handler {

    /**
     * Allowed MIME types for PPTX
     */
    const ALLOWED_MIME_TYPES = [
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.ms-powerpoint',
        'application/octet-stream',
    ];

    /**
     * Maximum file size in bytes (50MB)
     */
    const MAX_FILE_SIZE = 52428800;

    /**
     * API client instance
     */
    private $api_client;

    /**
     * Job manager instance
     */
    private $job_manager;

    /**
     * License manager instance
     */
    private $license_manager;

    /**
     * Constructor
     *
     * @param Api_Client $api_client
     * @param Job_Manager $job_manager
     * @param License_Manager $license_manager
     */
    public function __construct($api_client, $job_manager, $license_manager) {
        $this->api_client = $api_client;
        $this->job_manager = $job_manager;
        $this->license_manager = $license_manager;
    }

    /**
     * Handle AJAX upload request
     *
     * @return array|\WP_Error
     */
    public function handle_ajax_request() {
        // Verify nonce is checked in calling function
        
        $user_id = get_current_user_id();
        
        // Check if user is logged in (optional based on settings)
        if (!$user_id && !get_option('inr99_pptx_allow_guest', false)) {
            return new \WP_Error(
                'not_logged_in',
                __('Please login to convert presentations', 'inr99-pptx-connector')
            );
        }
        
        // Check quota
        $quota_validation = $this->license_manager->validate_quota($user_id);
        
        if (is_wp_error($quota_validation)) {
            return $quota_validation;
        }
        
        // Check file upload
        if (empty($_FILES['pptx_file'])) {
            return new \WP_Error(
                'no_file',
                __('Please select a PPTX file to upload', 'inr99-pptx-connector')
            );
        }
        
        $file = $_FILES['pptx_file'];
        
        // Validate file
        $validation = $this->validate_file($file);
        
        if (is_wp_error($validation)) {
            return $validation;
        }
        
        // Get conversion options
        $options = $this->get_conversion_options();
        
        // Save file temporarily
        $temp_path = $this->save_temp_file($file);
        
        if (is_wp_error($temp_path)) {
            return $temp_path;
        }
        
        // Create job in database
        $job_id = $this->job_manager->create_job([
            'user_id' => $user_id,
            'file_name' => sanitize_file_name($file['name']),
            'original_file' => $file['name'],
            'format' => $options['format'],
            'options' => $options,
        ]);
        
        if (is_wp_error($job_id)) {
            @unlink($temp_path);
            return $job_id;
        }
        
        // Start conversion with API
        $conversion_result = $this->start_conversion($job_id, $temp_path, $options);
        
        if (is_wp_error($conversion_result)) {
            $this->job_manager->update_status($job_id, 'failed', [
                'error_message' => $conversion_result->get_error_message(),
            ]);
            @unlink($temp_path);
            return $conversion_result;
        }
        
        // Update job with API response
        $this->job_manager->update_with_api_response($job_id, $conversion_result);
        
        // Increment usage
        if ($user_id) {
            $this->license_manager->increment_usage($user_id);
        }
        
        // Clean up temp file
        @unlink($temp_path);
        
        // Get updated job status
        $job_status = $this->job_manager->get_job_status($job_id);
        
        return [
            'job_id' => $job_id,
            'status' => $job_status['status'],
            'message' => __('Conversion started successfully', 'inr99-pptx-connector'),
            'file_name' => sanitize_file_name($file['name']),
        ];
    }

    /**
     * Validate uploaded file
     *
     * @param array $file File data from $_FILES
     * @return bool|\WP_Error
     */
    private function validate_file($file) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => __('File exceeds server upload limit', 'inr99-pptx-connector'),
                UPLOAD_ERR_FORM_SIZE => __('File exceeds form upload limit', 'inr99-pptx-connector'),
                UPLOAD_ERR_PARTIAL => __('File was only partially uploaded', 'inr99-pptx-connector'),
                UPLOAD_ERR_NO_FILE => __('No file was uploaded', 'inr99-pptx-connector'),
                UPLOAD_ERR_NO_TMP_DIR => __('Missing temporary folder', 'inr99-pptx-connector'),
                UPLOAD_ERR_CANT_WRITE => __('Failed to write file to disk', 'inr99-pptx-connector'),
                UPLOAD_ERR_EXTENSION => __('Upload stopped by extension', 'inr99-pptx-connector'),
            ];
            
            $message = $error_messages[$file['error']] ?? __('Upload failed', 'inr99-pptx-connector');
            
            return new \WP_Error('upload_error', $message);
        }
        
        // Check file size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            return new \WP_Error(
                'file_too_large',
                sprintf(
                    __('File size exceeds maximum limit of %s', 'inr99-pptx-connector'),
                    size_format(self::MAX_FILE_SIZE)
                )
            );
        }
        
        // Check file extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, ['pptx', 'ppt'])) {
            return new \WP_Error(
                'invalid_extension',
                __('Only PPTX and PPT files are allowed', 'inr99-pptx-connector')
            );
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, self::ALLOWED_MIME_TYPES)) {
            return new \WP_Error(
                'invalid_mime_type',
                __('Invalid file type', 'inr99-pptx-connector')
            );
        }
        
        return true;
    }

    /**
     * Get conversion options from request
     *
     * @return array
     */
    private function get_conversion_options() {
        $options = [
            'format' => 'mp4',
            'quality' => 'high',
            'fps' => 30,
            'slide_duration' => 5,
            'voiceover' => false,
            'voice' => 'en-US',
            'background_music' => false,
        ];
        
        // Get format from POST
        if (isset($_POST['format'])) {
            $options['format'] = sanitize_text_field($_POST['format']);
        }
        
        // Validate format
        $allowed_formats = ['mp4', 'webm', 'mov', 'audio'];
        if (!in_array($options['format'], $allowed_formats)) {
            $options['format'] = 'mp4';
        }
        
        // Get quality
        if (isset($_POST['quality'])) {
            $options['quality'] = sanitize_text_field($_POST['quality']);
        }
        
        // Get FPS
        if (isset($_POST['fps'])) {
            $options['fps'] = min(60, max(1, intval($_POST['fps'])));
        }
        
        // Get slide duration
        if (isset($_POST['slide_duration'])) {
            $options['slide_duration'] = min(30, max(1, intval($_POST['slide_duration'])));
        }
        
        // Get voiceover options
        if (isset($_POST['voiceover']) && $_POST['voiceover'] === 'true') {
            $options['voiceover'] = true;
            $options['voice'] = sanitize_text_field($_POST['voice'] ?? 'en-US');
        }
        
        // Get background music option
        if (isset($_POST['background_music']) && $_POST['background_music'] === 'true') {
            $options['background_music'] = true;
        }
        
        return $options;
    }

    /**
     * Save file to temporary location
     *
     * @param array $file File data
     * @return string|\WP_Error
     */
    private function save_temp_file($file) {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/inr99-pptx-temp';
        
        // Create temp directory if it doesn't exist
        if (!file_exists($temp_dir)) {
            wp_mkdir_p($temp_dir);
        }
        
        // Generate unique filename
        $filename = sanitize_file_name($file['name']);
        $filename = wp_unique_filename($temp_dir, $filename);
        $temp_path = $temp_dir . '/' . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $temp_path)) {
            return new \WP_Error(
                'save_failed',
                __('Failed to save uploaded file', 'inr99-pptx-connector')
            );
        }
        
        return $temp_path;
    }

    /**
     * Start conversion with API
     *
     * @param string $job_id Job ID
     * @param string $file_path Path to file
     * @param array $options Conversion options
     * @return array|\WP_Error
     */
    private function start_conversion($job_id, $file_path, $options) {
        $response = $this->api_client->start_conversion($file_path, $options);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        // Check for success
        if (!isset($response['success']) || !$response['success']) {
            return new \WP_Error(
                'conversion_failed',
                $response['message'] ?? __('Failed to start conversion', 'inr99-pptx-connector')
            );
        }
        
        return $response;
    }

    /**
     * Get upload limits
     *
     * @return array
     */
    public function get_limits() {
        return [
            'max_size' => self::MAX_FILE_SIZE,
            'max_size_formatted' => size_format(self::MAX_FILE_SIZE),
            'allowed_extensions' => ['pptx', 'ppt'],
            'allowed_mime_types' => self::ALLOWED_MIME_TYPES,
        ];
    }

    /**
     * Clean up old temp files
     *
     * @param int $older_than Hours old
     * @return int Number of files deleted
     */
    public function cleanup_temp_files($older_than = 24) {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/inr99-pptx-temp';
        
        if (!file_exists($temp_dir)) {
            return 0;
        }
        
        $files = glob($temp_dir . '/*');
        $deleted = 0;
        $cutoff = time() - ($older_than * 3600);
        
        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < $cutoff) {
                @unlink($file);
                $deleted++;
            }
        }
        
        return $deleted;
    }
}
