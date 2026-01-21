<?php
/**
 * INR99 PPTX Converter - Job Manager
 * 
 * Handles conversion job database operations
 */

namespace INR99\PPTX\Converter;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Job_Manager
 * 
 * Manages conversion jobs in the database
 */
class Job_Manager {

    /**
     * Table name
     */
    private $table_name;

    /**
     * API client instance
     */
    private $api_client;

    /**
     * Constructor
     *
     * @param Api_Client $api_client
     */
    public function __construct($api_client) {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'inr99_pptx_jobs';
        $this->api_client = $api_client;
    }

    /**
     * Create database table
     */
    public function create_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            job_id varchar(64) NOT NULL UNIQUE,
            user_id bigint(20) NOT NULL DEFAULT 0,
            file_name varchar(255) NOT NULL,
            original_file varchar(255) NOT NULL,
            status varchar(32) NOT NULL DEFAULT 'pending',
            progress int(3) NOT NULL DEFAULT 0,
            format varchar(16) NOT NULL DEFAULT 'mp4',
            output_url varchar(512) DEFAULT NULL,
            download_url varchar(512) DEFAULT NULL,
            embed_code text DEFAULT NULL,
            thumbnail_url varchar(512) DEFAULT NULL,
            duration int(11) DEFAULT NULL,
            file_size bigint(20) DEFAULT NULL,
            error_message text DEFAULT NULL,
            options longtext DEFAULT NULL,
            api_response text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            completed_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY job_id (job_id),
            KEY user_id (user_id),
            KEY status (status),
            KEY created_at (created_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Create new job
     *
     * @param array $data Job data
     * @return int|\WP_Error
     */
    public function create_job($data) {
        global $wpdb;
        
        $job_id = $this->generate_job_id();
        
        $insert_data = [
            'job_id' => $job_id,
            'user_id' => isset($data['user_id']) ? intval($data['user_id']) : 0,
            'file_name' => sanitize_file_name($data['file_name'] ?? 'presentation'),
            'original_file' => sanitize_file_name($data['original_file'] ?? ''),
            'status' => 'pending',
            'progress' => 0,
            'format' => sanitize_text_field($data['format'] ?? 'mp4'),
            'options' => maybe_serialize($data['options'] ?? []),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ];

        $result = $wpdb->insert($this->table_name, $insert_data);

        if (false === $result) {
            return new \WP_Error(
                'db_insert_failed',
                __('Failed to create job', 'inr99-pptx-connector')
            );
        }

        return $job_id;
    }

    /**
     * Update job with API response
     *
     * @param string $job_id Job ID
     * @param array $api_response API response
     * @return bool
     */
    public function update_with_api_response($job_id, $api_response) {
        global $wpdb;
        
        return $wpdb->update(
            $this->table_name,
            [
                'api_response' => maybe_serialize($api_response),
                'updated_at' => current_time('mysql'),
            ],
            ['job_id' => $job_id]
        );
    }

    /**
     * Update job status
     *
     * @param string $job_id Job ID
     * @param string $status New status
     * @param array $additional Additional data
     * @return bool
     */
    public function update_status($job_id, $status, $additional = []) {
        global $wpdb;
        
        $update_data = array_merge([
            'status' => $status,
            'updated_at' => current_time('mysql'),
        ], $additional);

        // Set completed_at if status is completed or failed
        if (in_array($status, ['completed', 'failed'])) {
            $update_data['completed_at'] = current_time('mysql');
        }

        return $wpdb->update(
            $this->table_name,
            $update_data,
            ['job_id' => $job_id]
        );
    }

    /**
     * Get job by ID
     *
     * @param string $job_id Job ID
     * @return object|null
     */
    public function get_job($job_id) {
        global $wpdb;
        
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->table_name} WHERE job_id = %s", $job_id)
        );
    }

    /**
     * Get job status with API check
     *
     * @param string $job_id Job ID
     * @return array|\WP_Error
     */
    public function get_job_status($job_id) {
        $job = $this->get_job($job_id);
        
        if (!$job) {
            return new \WP_Error(
                'job_not_found',
                __('Job not found', 'inr99-pptx-connector')
            );
        }

        // If job is still processing, check API
        if (in_array($job->status, ['pending', 'processing'])) {
            $api_status = $this->api_client->get_job_status($job_id);
            
            if (!is_wp_error($api_status)) {
                $this->update_from_api($job_id, $api_status);
                
                // Refresh job data
                $job = $this->get_job($job_id);
            }
        }

        return [
            'job_id' => $job->job_id,
            'status' => $job->status,
            'progress' => intval($job->progress),
            'file_name' => $job->file_name,
            'format' => $job->format,
            'output_url' => $job->output_url,
            'download_url' => $job->download_url,
            'embed_code' => $job->embed_code,
            'thumbnail_url' => $job->thumbnail_url,
            'duration' => $job->duration,
            'file_size' => $job->file_size,
            'error_message' => $job->error_message,
            'created_at' => $job->created_at,
            'completed_at' => $job->completed_at,
        ];
    }

    /**
     * Update job from API response
     *
     * @param string $job_id Job ID
     * @param array $api_response API response
     */
    private function update_from_api($job_id, $api_response) {
        global $wpdb;
        
        $data = $api_response['data'] ?? [];
        $status = $data['status'] ?? 'processing';
        $progress = intval($data['progress'] ?? 0);
        
        $update_data = [
            'status' => $status,
            'progress' => $progress,
            'updated_at' => current_time('mysql'),
        ];
        
        // Map API status to our status
        $status_map = [
            'queued' => 'pending',
            'processing' => 'processing',
            'completed' => 'completed',
            'failed' => 'failed',
            'cancelled' => 'failed',
        ];
        
        if (isset($status_map[$status])) {
            $update_data['status'] = $status_map[$status];
        }
        
        // Add completion data if available
        if ($status === 'completed') {
            $update_data['output_url'] = $data['output_url'] ?? '';
            $update_data['download_url'] = $data['download_url'] ?? '';
            $update_data['embed_code'] = $this->generate_embed_code($data['output_url'] ?? '');
            $update_data['thumbnail_url'] = $data['thumbnail_url'] ?? '';
            $update_data['duration'] = $data['duration'] ?? null;
            $update_data['file_size'] = $data['file_size'] ?? null;
            $update_data['completed_at'] = current_time('mysql');
        }
        
        // Add error message if failed
        if ($status === 'failed') {
            $update_data['error_message'] = $data['error'] ?? $data['message'] ?? __('Conversion failed', 'inr99-pptx-connector');
        }
        
        $wpdb->update($this->table_name, $update_data, ['job_id' => $job_id]);
    }

    /**
     * Get jobs for user
     *
     * @param int $user_id User ID
     * @param array $args Query arguments
     * @return array
     */
    public function get_user_jobs($user_id, $args = []) {
        global $wpdb;
        
        $defaults = [
            'limit' => 10,
            'offset' => 0,
            'status' => null,
            'orderby' => 'created_at',
            'order' => 'DESC',
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        $where = $wpdb->prepare('user_id = %d', $user_id);
        
        if ($args['status']) {
            $where .= $wpdb->prepare(' AND status = %s', $args['status']);
        }
        
        $order = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        
        $sql = "SELECT * FROM {$this->table_name} WHERE {$where} ORDER BY {$order} LIMIT %d OFFSET %d";
        
        $jobs = $wpdb->get_results($wpdb->prepare($sql, $args['limit'], $args['offset']));
        
        // Get total count
        $count_sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where}";
        $total = $wpdb->get_var($count_sql);
        
        return [
            'jobs' => $jobs,
            'total' => intval($total),
            'pages' => ceil($total / $args['limit']),
        ];
    }

    /**
     * Get all jobs (for admin)
     *
     * @param array $args Query arguments
     * @return array
     */
    public function get_all_jobs($args = []) {
        global $wpdb;
        
        $defaults = [
            'limit' => 20,
            'offset' => 0,
            'status' => null,
            'user_id' => null,
            'orderby' => 'created_at',
            'order' => 'DESC',
        ];
        
        $args = wp_parse_args($args, $defaults);
        
        $where = '1=1';
        
        if ($args['status']) {
            $where .= $wpdb->prepare(' AND status = %s', $args['status']);
        }
        
        if ($args {
            $where .= $wpdb->prepare(' AND user['user_id'])_id = %d', $args['user_id']);
        }
        
        $order = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        
        $sql = "SELECT * FROM {$this->table_name} WHERE {$where} ORDER BY {$order} LIMIT %d OFFSET %d";
        
        $jobs = $wpdb->get_results($wpdb->prepare($sql, $args['limit'], $args['offset']));
        
        // Get total count
        $count_sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where}";
        $total = $wpdb->get_var($count_sql);
        
        return [
            'jobs' => $jobs,
            'total' => intval($total),
            'pages' => ceil($total / $args['limit']),
        ];
    }

    /**
     * Get pending jobs for cron processing
     *
     * @param int $limit Maximum jobs to return
     * @return array
     */
    public function get_pending_jobs($limit = 10) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE status IN ('pending', 'processing') ORDER BY created_at ASC LIMIT %d",
            $limit
        ));
    }

    /**
     * Update job status from cron
     *
     * @param int $job_id Internal job ID
     * @return bool
     */
    public function update_job_status($job_id) {
        $job = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d", $job_id));
        
        if (!$job) {
            return false;
        }
        
        $api_status = $this->api_client->get_job_status($job->job_id);
        
        if (is_wp_error($api_status)) {
            // Log error but don't update status
            return false;
        }
        
        $this->update_from_api($job->job_id, $api_status);
        
        return true;
    }

    /**
     * Delete job
     *
     * @param string $job_id Job ID
     * @return bool
     */
    public function delete_job($job_id) {
        global $wpdb;
        
        return $wpdb->delete($this->table_name, ['job_id' => $job_id]);
    }

    /**
     * Delete old completed jobs
     *
     * @param int $days_old Days to keep
     * @return int Number of deleted jobs
     */
    public function delete_old_jobs($days_old = 30) {
        global $wpdb;
        
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$this->table_name} WHERE status IN ('completed', 'failed') AND completed_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days_old
        ));
        
        return $wpdb->rows_affected;
    }

    /**
     * Get job stats
     *
     * @return array
     */
    public function get_stats() {
        global $wpdb;
        
        return [
            'total' => $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}"),
            'pending' => $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'pending'"),
            'processing' => $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'processing'"),
            'completed' => $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'completed'"),
            'failed' => $wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name} WHERE status = 'failed'"),
        ];
    }

    /**
     * Handle webhook from API
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function handle_webhook($request) {
        $body = $request->get_json_params();
        
        $job_id = $body['job_id'] ?? '';
        $status = $body['status'] ?? '';
        
        if (empty($job_id)) {
            return new \WP_REST_Response(['error' => 'Missing job_id'], 400);
        }
        
        $this->update_from_api($job_id, ['data' => $body]);
        
        return new \WP_REST_Response(['success' => true], 200);
    }

    /**
     * REST API get status
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function rest_get_status($request) {
        $job_id = $request->get_param('job_id');
        
        $status = $this->get_job_status($job_id);
        
        if (is_wp_error($status)) {
            return new \WP_REST_Response(['error' => $status->get_error_message()], 404);
        }
        
        return new \WP_REST_Response($status, 200);
    }

    /**
     * Generate unique job ID
     *
     * @return string
     */
    private function generate_job_id() {
        return 'pptx_' . uniqid() . '_' . bin2hex(random_bytes(4));
    }

    /**
     * Generate embed code for video
     *
     * @param string $video_url Video URL
     * @return string
     */
    private function generate_embed_code($video_url) {
        if (empty($video_url)) {
            return '';
        }
        
        // Get extension
        $ext = pathinfo($video_url, PATHINFO_EXTENSION);
        
        if (in_array($ext, ['mp4', 'webm', 'ogg'])) {
            return sprintf(
                '<video controls width="100%%" src="%s">Your browser does not support the video tag.</video>',
                esc_url($video_url)
            );
        }
        
        // For YouTube/Vimeo embeds
        return sprintf(
            '<iframe src="%s" width="100%%" height="400" frameborder="0" allowfullscreen></iframe>',
            esc_url($video_url)
        );
    }
}
