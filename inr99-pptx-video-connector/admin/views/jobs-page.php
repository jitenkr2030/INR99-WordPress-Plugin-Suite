<?php
/**
 * Jobs Page Template
 *
 * The job history page for managing and viewing all PPTX conversion jobs.
 * Includes filtering, search, and bulk actions functionality.
 *
 * @package INR99\PPTXConverter\Admin\Views
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get job manager instance.
$job_manager = \INR99\PPTXConverter\Job_Manager::get_instance();

// Handle bulk actions.
if ( isset( $_POST['inr99_pptx_bulk_action'] ) && isset( $_POST['inr99_pptx_job_ids'] ) ) {
    check_admin_referer( 'inr99_pptx_bulk_action', 'inr99_pptx_nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'Permission denied', 'inr99-pptx-converter' ) );
    }

    $action = sanitize_key( $_POST['inr99_pptx_bulk_action'] );
    $job_ids = array_map( 'absint', $_POST['inr99_pptx_job_ids'] );

    switch ( $action ) {
        case 'delete':
            foreach ( $job_ids as $job_id ) {
                $job_manager->delete_job( $job_id );
            }
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Jobs deleted successfully.', 'inr99-pptx-converter' ) . '</p></div>';
            } );
            break;

        case 'retry':
            foreach ( $job_ids as $job_id ) {
                $job_manager->retry_job( $job_id );
            }
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Jobs queued for retry.', 'inr99-pptx-converter' ) . '</p></div>';
            } );
            break;

        case 'mark_completed':
            foreach ( $job_ids as $job_id ) {
                $job_manager->update_job_status( $job_id, 'completed' );
            }
            add_action( 'admin_notices', function() {
                echo '<div class="notice notice-success"><p>' . esc_html__( 'Jobs marked as completed.', 'inr99-pptx-converter' ) . '</p></div>';
            } );
            break;
    }
}

// Get filter parameters.
$status_filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'all';
$user_filter = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( $_GET['date_from'] ) : '';
$date_to = isset( $_GET['date_to'] ) ? sanitize_text_field( $_GET['date_to'] ) : '';
$search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';

// Pagination parameters.
$paged = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
$per_page = 20;

// Get jobs based on filters.
$args = array(
    'status'    => ( 'all' !== $status_filter ) ? $status_filter : '',
    'user_id'   => $user_filter,
    'date_from' => $date_from,
    'date_to'   => $date_to,
    'search'    => $search,
    'limit'     => $per_page,
    'offset'    => ( $paged - 1 ) * $per_page,
);

$jobs = $job_manager->get_jobs( $args );
$total_jobs = $job_manager->get_jobs_count( $args );
$total_pages = ceil( $total_jobs / $per_page );

// Get all users for filter dropdown.
$users = get_users( array( 'fields' => array( 'ID', 'display_name' ), 'orderby' => 'display_name' ) );

// Status counts for filter tabs.
$status_counts = array(
    'all'       => $job_manager->get_jobs_count( array( 'status' => '' ) ),
    'pending'   => $job_manager->get_jobs_count( array( 'status' => 'pending' ) ),
    'processing'=> $job_manager->get_jobs_count( array( 'status' => 'processing' ) ),
    'completed' => $job_manager->get_jobs_count( array( 'status' => 'completed' ) ),
    'failed'    => $job_manager->get_jobs_count( array( 'status' => 'failed' ) ),
);

?>
<div class="wrap inr99-pptx-jobs">
    <h1><?php _e( 'Conversion Job History', 'inr99-pptx-converter' ); ?></h1>

    <!-- Filter Tabs -->
    <div class="inr99-pptx-filter-tabs">
        <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs" class="tab <?php echo ( 'all' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'All Jobs', 'inr99-pptx-converter' ); ?>
            <span class="count">(<?php echo esc_html( $status_counts['all'] ); ?>)</span>
        </a>
        <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs&amp;status=pending" class="tab <?php echo ( 'pending' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'Pending', 'inr99-pptx-converter' ); ?>
            <span class="count">(<?php echo esc_html( $status_counts['pending'] ); ?>)</span>
        </a>
        <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs&amp;status=processing" class="tab <?php echo ( 'processing' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'Processing', 'inr99-pptx-converter' ); ?>
            <span class="count">(<?php echo esc_html( $status_counts['processing'] ); ?>)</span>
        </a>
        <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs&amp;status=completed" class="tab <?php echo ( 'completed' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'Completed', 'inr99-pptx-converter' ); ?>
            <span class="count">(<?php echo esc_html( $status_counts['completed'] ); ?>)</span>
        </a>
        <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs&amp;status=failed" class="tab <?php echo ( 'failed' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'Failed', 'inr99-pptx-converter' ); ?>
            <span class="count">(<?php echo esc_html( $status_counts['failed'] ); ?>)</span>
        </a>
    </div>

    <!-- Filter Form -->
    <div class="inr99-pptx-filter-form">
        <form method="get" action="">
            <input type="hidden" name="page" value="<?php echo self::PARENT_MENU_SLUG; ?>-jobs" />

            <div class="filter-row">
                <!-- Search -->
                <div class="filter-group">
                    <label for="s"><?php _e( 'Search', 'inr99-pptx-converter' ); ?></label>
                    <input type="text"
                           id="s"
                           name="s"
                           value="<?php echo esc_attr( $search ); ?>"
                           placeholder="<?php esc_attr_e( 'File name or job ID...', 'inr99-pptx-converter' ); ?>"
                           class="regular-text" />
                </div>

                <!-- User Filter -->
                <div class="filter-group">
                    <label for="user_id"><?php _e( 'User', 'inr99-pptx-converter' ); ?></label>
                    <select id="user_id" name="user_id">
                        <option value="0"><?php _e( 'All Users', 'inr99-pptx-converter' ); ?></option>
                        <?php foreach ( $users as $user ) : ?>
                            <option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( $user_filter, $user->ID ); ?>>
                                <?php echo esc_html( $user->display_name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date Range -->
                <div class="filter-group">
                    <label for="date_from"><?php _e( 'From', 'inr99-pptx-converter' ); ?></label>
                    <input type="date"
                           id="date_from"
                           name="date_from"
                           value="<?php echo esc_attr( $date_from ); ?>"
                           class="regular-text" />
                </div>

                <div class="filter-group">
                    <label for="date_to"><?php _e( 'To', 'inr99-pptx-converter' ); ?></label>
                    <input type="date"
                           id="date_to"
                           name="date_to"
                           value="<?php echo esc_attr( $date_to ); ?>"
                           class="regular-text" />
                </div>

                <!-- Status (hidden if already filtered via tabs) -->
                <?php if ( 'all' !== $status_filter ) : ?>
                    <input type="hidden" name="status" value="<?php echo esc_attr( $status_filter ); ?>" />
                <?php endif; ?>

                <!-- Submit -->
                <div class="filter-group filter-actions">
                    <button type="submit" class="button button-secondary">
                        <span class="dashicons dashicons-filter"></span>
                        <?php _e( 'Filter', 'inr99-pptx-converter' ); ?>
                    </button>
                    <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs" class="button button-link">
                        <?php _e( 'Clear', 'inr99-pptx-converter' ); ?>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Bulk Actions Form -->
    <form method="post" action="" class="inr99-pptx-jobs-form">
        <?php wp_nonce_field( 'inr99_pptx_bulk_action', 'inr99_pptx_nonce' ); ?>

        <!-- Bulk Actions Bar -->
        <div class="inr99-pptx-bulk-actions">
            <div class="bulk-controls">
                <label for="bulk-action-selector" class="screen-reader-text"><?php _e( 'Select bulk action', 'inr99-pptx-converter' ); ?></label>
                <select id="bulk-action-selector" name="inr99_pptx_bulk_action">
                    <option value=""><?php _e( 'Bulk Actions', 'inr99-pptx-converter' ); ?></option>
                    <option value="retry"><?php _e( 'Retry Failed Jobs', 'inr99-pptx-converter' ); ?></option>
                    <option value="mark_completed"><?php _e( 'Mark as Completed', 'inr99-pptx-converter' ); ?></option>
                    <option value="delete"><?php _e( 'Delete', 'inr99-pptx-converter' ); ?></option>
                </select>
                <button type="submit" class="button button-secondary action">
                    <?php _e( 'Apply', 'inr99-pptx-converter' ); ?>
                </button>
            </div>

            <div class="job-count">
                <?php
                printf(
                    _n( '%d job', '%d jobs', $total_jobs, 'inr99-pptx-converter' ),
                    $total_jobs
                );
                ?>
            </div>
        </div>

        <!-- Jobs Table -->
        <?php if ( empty( $jobs ) ) : ?>
            <div class="inr99-pptx-empty-state">
                <span class="dashicons dashicons-video-alt3"></span>
                <h3><?php _e( 'No jobs found', 'inr99-pptx-converter' ); ?></h3>
                <p>
                    <?php if ( ! empty( $search ) || $user_filter || $date_from || $date_to ) : ?>
                        <?php _e( 'Try adjusting your filters to find what you\'re looking for.', 'inr99-pptx-converter' ); ?>
                    <?php else : ?>
                        <?php _e( 'Conversion jobs will appear here once users start uploading PPTX files.', 'inr99-pptx-converter' ); ?>
                    <?php endif; ?>
                </p>
            </div>
        <?php else : ?>
            <table class="widefat striped inr99-pptx-jobs-table">
                <thead>
                    <tr>
                        <th class="check-column">
                            <input type="checkbox" id="select-all" />
                        </th>
                        <th><?php _e( 'ID', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'File Name', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'User', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'Quality', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'Status', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'Progress', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'Created', 'inr99-pptx-converter' ); ?></th>
                        <th><?php _e( 'Actions', 'inr99-pptx-converter' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $jobs as $job ) : ?>
                        <tr data-job-id="<?php echo esc_attr( $job->id ); ?>">
                            <th class="check-column">
                                <input type="checkbox"
                                       name="inr99_pptx_job_ids[]"
                                       value="<?php echo esc_attr( $job->id ); ?>" />
                            </th>
                            <td>
                                <code>#<?php echo esc_html( $job->id ); ?></code>
                            </td>
                            <td class="file-info">
                                <span class="file-name" title="<?php echo esc_attr( $job->original_filename ); ?>">
                                    <?php echo esc_html( wp_trim_words( $job->original_filename, 30, '...' ) ); ?>
                                </span>
                                <?php if ( ! empty( $job->video_filename ) ) : ?>
                                    <span class="file-ext"><?php echo esc_html( pathinfo( $job->video_filename, PATHINFO_EXTENSION ) ); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="user-info">
                                <?php
                                $user = get_userdata( $job->user_id );
                                if ( $user ) {
                                    echo '<div class="user-name">' . esc_html( $user->display_name ) . '</div>';
                                    echo '<div class="user-email">' . esc_html( $user->user_email ) . '</div>';
                                } else {
                                    echo '<span class="unknown-user">' . esc_html__( 'Unknown', 'inr99-pptx-converter' ) . '</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <span class="quality-badge"><?php echo esc_html( $job->quality ); ?></span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo esc_attr( $job->status ); ?>">
                                    <?php echo esc_html( ucfirst( $job->status ) ); ?>
                                </span>
                            </td>
                            <td class="progress-cell">
                                <?php if ( 'processing' === $job->status ) : ?>
                                    <div class="progress-container">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo esc_attr( $job->progress ); ?>%;"></div>
                                        </div>
                                        <span class="progress-text"><?php echo esc_html( $job->progress ); ?>%</span>
                                    </div>
                                <?php elseif ( 'completed' === $job->status ) : ?>
                                    <span class="progress-done">
                                        <span class="dashicons dashicons-yes-alt"></span>
                                        <?php _e( 'Done', 'inr99-pptx-converter' ); ?>
                                    </span>
                                <?php elseif ( 'failed' === $job->status ) : ?>
                                    <span class="progress-failed">
                                        <span class="dashicons dashicons-dismiss"></span>
                                        <?php _e( 'Failed', 'inr99-pptx-converter' ); ?>
                                    </span>
                                <?php else : ?>
                                    <span class="progress-pending"><?php echo esc_html( $job->progress ); ?>%</span>
                                <?php endif; ?>
                            </td>
                            <td class="date-cell">
                                <div class="date-main">
                                    <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $job->created_at ) ) ); ?>
                                </div>
                                <div class="date-time">
                                    <?php echo esc_html( date_i18n( get_option( 'time_format' ), strtotime( $job->created_at ) ) ); ?>
                                </div>
                            </td>
                            <td class="actions-cell">
                                <div class="action-buttons">
                                    <?php if ( 'failed' === $job->status ) : ?>
                                        <button type="button"
                                                class="button button-secondary button-small inr99-pptx-retry-job"
                                                data-job-id="<?php echo esc_attr( $job->id ); ?>"
                                                title="<?php esc_attr_e( 'Retry', 'inr99-pptx-converter' ); ?>">
                                            <span class="dashicons dashicons-update"></span>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ( 'completed' === $job->status && ! empty( $job->video_url ) ) : ?>
                                        <a href="<?php echo esc_url( $job->video_url ); ?>"
                                           target="_blank"
                                           class="button button-primary button-small"
                                           title="<?php esc_attr_e( 'View Video', 'inr99-pptx-converter' ); ?>">
                                            <span class="dashicons dashicons-play"></span>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ( ! empty( $job->error_message ) ) : ?>
                                        <button type="button"
                                                class="button button-secondary button-small inr99-pptx-view-error"
                                                data-error="<?php echo esc_attr( $job->error_message ); ?>"
                                                title="<?php esc_attr_e( 'View Error', 'inr99-pptx-converter' ); ?>">
                                            <span class="dashicons dashicons-warning"></span>
                                        </button>
                                    <?php endif; ?>

                                    <button type="button"
                                            class="button button-secondary button-small inr99-pptx-delete-job"
                                            data-job-id="<?php echo esc_attr( $job->id ); ?>"
                                            title="<?php esc_attr_e( 'Delete', 'inr99-pptx-converter' ); ?>">
                                        <span class="dashicons dashicons-trash"></span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- Pagination -->
        <?php if ( $total_pages > 1 ) : ?>
            <div class="inr99-pptx-pagination">
                <?php
                $pagination_args = array(
                    'base'   => add_query_arg( 'paged', '%#%' ),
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
    </form>

    <!-- Error Modal Template -->
    <div id="inr99-pptx-error-modal" class="inr99-pptx-modal" style="display: none;">
        <div class="inr99-pptx-modal-content">
            <div class="inr99-pptx-modal-header">
                <h3><?php _e( 'Error Details', 'inr99-pptx-converter' ); ?></h3>
                <button type="button" class="modal-close">&times;</button>
            </div>
            <div class="inr99-pptx-modal-body">
                <pre id="inr99-pptx-error-content"></pre>
            </div>
            <div class="inr99-pptx-modal-footer">
                <button type="button" class="button button-primary modal-close">
                    <?php _e( 'Close', 'inr99-pptx-converter' ); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Jobs Page Specific Styles */
    .inr99-pptx-jobs .nav-tab-wrapper {
        margin-bottom: 20px;
    }

    .inr99-pptx-filter-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-bottom: 20px;
        border-bottom: 1px solid #c3c4c7;
    }

    .inr99-pptx-filter-tabs .tab {
        padding: 8px 16px;
        text-decoration: none;
        color: #50575e;
        border: 1px solid transparent;
        border-bottom: none;
        margin-bottom: -1px;
        font-size: 14px;
    }

    .inr99-pptx-filter-tabs .tab:hover {
        color: #2271b1;
    }

    .inr99-pptx-filter-tabs .tab.active {
        color: #2271b1;
        border-color: #c3c4c7;
        border-bottom-color: #fff;
        background: #fff;
    }

    .inr99-pptx-filter-tabs .count {
        color: #666;
        font-size: 12px;
        margin-left: 5px;
    }

    .inr99-pptx-filter-form {
        background: #f8f9fa;
        border: 1px solid #c3c4c7;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: flex-end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .filter-group label {
        font-size: 12px;
        font-weight: 600;
        color: #50575e;
    }

    .filter-group input[type="text"],
    .filter-group input[type="date"],
    .filter-group select {
        min-width: 150px;
    }

    .filter-actions {
        flex-direction: row;
        align-items: flex-end;
        padding-top: 20px;
    }

    .inr99-pptx-bulk-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .bulk-controls {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .job-count {
        color: #666;
        font-size: 14px;
    }

    .inr99-pptx-jobs-table {
        margin-bottom: 20px;
    }

    .inr99-pptx-jobs-table th {
        font-weight: 600;
    }

    .inr99-pptx-jobs-table .check-column {
        width: 40px;
        text-align: center;
    }

    .inr99-pptx-jobs-table td {
        vertical-align: middle;
    }

    .inr99-pptx-jobs-table .file-info {
        max-width: 250px;
    }

    .inr99-pptx-jobs-table .file-name {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .inr99-pptx-jobs-table .file-ext {
        display: inline-block;
        background: #e1e1e1;
        padding: 2px 6px;
        border-radius: 3px;
        font-size: 10px;
        color: #666;
        margin-top: 3px;
    }

    .inr99-pptx-jobs-table .user-info {
        min-width: 150px;
    }

    .inr99-pptx-jobs-table .user-name {
        font-weight: 500;
    }

    .inr99-pptx-jobs-table .user-email {
        font-size: 11px;
        color: #666;
    }

    .inr99-pptx-jobs-table .unknown-user {
        color: #999;
        font-style: italic;
    }

    .quality-badge {
        display: inline-block;
        padding: 3px 8px;
        background: #e1e1e1;
        border-radius: 3px;
        font-size: 12px;
        font-weight: 500;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .status-badge.status-pending {
        background: #e2e3e5;
        color: #383d41;
    }

    .status-badge.status-processing {
        background: #fff3cd;
        color: #856404;
    }

    .status-badge.status-completed {
        background: #d4edda;
        color: #155724;
    }

    .status-badge.status-failed {
        background: #f8d7da;
        color: #721c24;
    }

    .progress-cell {
        min-width: 120px;
    }

    .progress-container {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .progress-container .progress-bar {
        flex: 1;
        height: 8px;
        background: #e1e1e1;
        border-radius: 4px;
        overflow: hidden;
    }

    .progress-container .progress-fill {
        height: 100%;
        background: #0073aa;
        border-radius: 4px;
        transition: width 0.3s ease;
    }

    .progress-text {
        font-size: 12px;
        color: #666;
        min-width: 35px;
    }

    .progress-done {
        color: #46b450;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .progress-failed {
        color: #dc3232;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .date-cell {
        min-width: 100px;
    }

    .date-cell .date-main {
        font-size: 13px;
    }

    .date-cell .date-time {
        font-size: 11px;
        color: #666;
    }

    .actions-cell {
        min-width: 120px;
    }

    .action-buttons {
        display: flex;
        gap: 5px;
    }

    .button-small {
        padding: 4px 8px;
        min-height: 30px;
        font-size: 12px;
    }

    .spin {
        animation: spin 2s linear infinite;
    }

    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .inr99-pptx-pagination {
        margin-top: 20px;
    }

    .inr99-pptx-pagination .page-numbers {
        display: inline-block;
        padding: 5px 10px;
        margin: 0 2px;
        border: 1px solid #c3c4c7;
        border-radius: 3px;
        text-decoration: none;
        color: #2271b1;
    }

    .inr99-pptx-pagination .page-numbers.current {
        background: #2271b1;
        border-color: #2271b1;
        color: #fff;
    }

    .inr99-pptx-empty-state {
        text-align: center;
        padding: 60px 20px;
        background: #f8f9fa;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
    }

    .inr99-pptx-empty-state .dashicons {
        font-size: 64px;
        width: 64px;
        height: 64px;
        color: #ddd;
        margin-bottom: 20px;
    }

    .inr99-pptx-empty-state h3 {
        margin: 0 0 10px 0;
        color: #23282d;
    }

    .inr99-pptx-empty-state p {
        color: #666;
        margin: 0;
    }

    /* Modal Styles */
    .inr99-pptx-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 100000;
    }

    .inr99-pptx-modal-content {
        background: #fff;
        border-radius: 8px;
        width: 90%;
        max-width: 600px;
        max-height: 80vh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .inr99-pptx-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        border-bottom: 1px solid #e5e5e5;
        background: #f8f9fa;
    }

    .inr99-pptx-modal-header h3 {
        margin: 0;
        font-size: 18px;
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #666;
        padding: 0;
        line-height: 1;
    }

    .modal-close:hover {
        color: #23282d;
    }

    .inr99-pptx-modal-body {
        padding: 20px;
        overflow-y: auto;
        flex: 1;
    }

    .inr99-pptx-modal-body pre {
        background: #f1f1f1;
        padding: 15px;
        border-radius: 5px;
        overflow-x: auto;
        font-size: 12px;
        line-height: 1.5;
        white-space: pre-wrap;
        word-wrap: break-word;
    }

    .inr99-pptx-modal-footer {
        padding: 15px 20px;
        border-top: 1px solid #e5e5e5;
        text-align: right;
    }

    @media screen and (max-width: 782px) {
        .filter-row {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-group {
            width: 100%;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
        }

        .filter-actions {
            flex-direction: column;
        }

        .inr99-pptx-bulk-actions {
            flex-direction: column;
            gap: 10px;
            align-items: stretch;
        }

        .action-buttons {
            flex-wrap: wrap;
        }
    }
</style>
