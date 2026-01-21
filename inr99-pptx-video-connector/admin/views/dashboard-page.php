<?php
/**
 * Dashboard Page Template
 *
 * The main dashboard overview for the INR99 PPTX to Video Converter plugin.
 * Displays usage statistics, license status, and quick action links.
 *
 * @package INR99\PPTXConverter\Admin\Views
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get instances of managers.
$license_manager = \INR99\PPTXConverter\License_Manager::get_instance();
$job_manager     = \INR99\PPTXConverter\Job_Manager::get_instance();

// Get statistics.
$license_status   = $license_manager->get_license_status();
$is_pro           = $license_manager->is_pro_license();
$monthly_usage    = $job_manager->get_monthly_usage();
$monthly_quota    = get_option( 'inr99_pptx_monthly_quota', 10 );
$completed_today  = $job_manager->get_completed_today_count();
$processing_now   = $job_manager->get_processing_count();
$failed_month     = $job_manager->get_failed_count();
$pending_jobs     = $job_manager->get_pending_count();

// Get recent jobs.
$recent_jobs = $job_manager->get_recent_jobs( 5 );

// Usage percentage calculation.
$usage_percentage = ( $monthly_quota > 0 && ! $is_pro ) ? min( 100, round( ( $monthly_usage / $monthly_quota ) * 100 ) ) : 100;

?>
<div class="wrap inr99-pptx-dashboard">
    <h1><?php _e( 'INR99 PPTX Converter Dashboard', 'inr99-pptx-converter' ); ?></h1>

    <!-- Welcome Section -->
    <div class="inr99-pptx-welcome">
        <div class="welcome-text">
            <h2><?php _e( 'Welcome to INR99 PPTX Converter', 'inr99-pptx-converter' ); ?></h2>
            <p><?php _e( 'Transform your PowerPoint presentations into professional videos using the INR99 Academy API.', 'inr99-pptx-converter' ); ?></p>
        </div>
        <div class="welcome-actions">
            <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-settings" class="button button-primary">
                <span class="dashicons dashicons-admin-settings"></span>
                <?php _e( 'Configure Settings', 'inr99-pptx-converter' ); ?>
            </a>
            <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs" class="button button-secondary">
                <span class="dashicons dashicons-list-view"></span>
                <?php _e( 'View All Jobs', 'inr99-pptx-converter' ); ?>
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="inr99-pptx-stats-grid">
        <!-- License Status Card -->
        <div class="stat-card license <?php echo esc_attr( $license_status ); ?>">
            <div class="stat-icon">
                <span class="dashicons <?php echo ( 'valid' === $license_status ) ? 'dashicons-awards' : 'dashicons-warning'; ?>"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'License Status', 'inr99-pptx-converter' ); ?></h3>
                <p class="stat-value">
                    <?php if ( 'valid' === $license_status ) : ?>
                        <?php if ( $is_pro ) : ?>
                            <span class="status-pro"><?php _e( 'PRO', 'inr99-pptx-converter' ); ?></span>
                        <?php else : ?>
                            <span class="status-active"><?php _e( 'Active', 'inr99-pptx-converter' ); ?></span>
                        <?php endif; ?>
                    <?php elseif ( 'expired' === $license_status ) : ?>
                        <span class="status-expired"><?php _e( 'Expired', 'inr99-pptx-converter' ); ?></span>
                    <?php else : ?>
                        <span class="status-inactive"><?php _e( 'Free', 'inr99-pptx-converter' ); ?></span>
                    <?php endif; ?>
                </p>
                <p class="stat-description">
                    <?php if ( 'valid' === $license_status && $is_pro ) : ?>
                        <?php _e( 'Unlimited conversions available', 'inr99-pptx-converter' ); ?>
                    <?php elseif ( 'valid' === $license_status ) : ?>
                        <?php _e( 'Standard license active', 'inr99-pptx-converter' ); ?>
                    <?php elseif ( 'expired' === $license_status ) : ?>
                        <?php _e( 'Please renew your license', 'inr99-pptx-converter' ); ?>
                    <?php else : ?>
                        <?php printf( __( '%d conversions/month', 'inr99-pptx-converter' ), $monthly_quota ); ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Monthly Usage Card -->
        <div class="stat-card usage">
            <div class="stat-icon">
                <span class="dashicons dashicons-chart-pie"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'Monthly Usage', 'inr99-pptx-converter' ); ?></h3>
                <p class="stat-value">
                    <?php if ( $is_pro ) : ?>
                        <span class="status-unlimited"><?php _e( 'Unlimited', 'inr99-pptx-converter' ); ?></span>
                    <?php else : ?>
                        <?php echo esc_html( $monthly_usage . '/' . $monthly_quota ); ?>
                    <?php endif; ?>
                </p>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo esc_attr( $usage_percentage ); ?>%;"></div>
                </div>
                <p class="stat-description">
                    <?php if ( $is_pro ) : ?>
                        <?php _e( 'No monthly limits', 'inr99-pptx-converter' ); ?>
                    <?php else : ?>
                        <?php printf( __( '%d%% used', 'inr99-pptx-converter' ), $usage_percentage ); ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Completed Today Card -->
        <div class="stat-card completed">
            <div class="stat-icon">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'Completed Today', 'inr99-pptx-converter' ); ?></h3>
                <p class="stat-value"><?php echo esc_html( $completed_today ); ?></p>
                <p class="stat-description"><?php _e( 'Successful conversions', 'inr99-pptx-converter' ); ?></p>
            </div>
        </div>

        <!-- Processing Now Card -->
        <div class="stat-card processing">
            <div class="stat-icon">
                <span class="dashicons dashicons-update spin"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'Processing Now', 'inr99-pptx-converter' ); ?></h3>
                <p class="stat-value"><?php echo esc_html( $processing_now ); ?></p>
                <p class="stat-description"><?php _e( 'Jobs in progress', 'inr99-pptx-converter' ); ?></p>
            </div>
        </div>

        <!-- Pending Card -->
        <div class="stat-card pending">
            <div class="stat-icon">
                <span class="dashicons dashicons-clock"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'In Queue', 'inr99-pptx-converter' ); ?></h3>
                <p class="stat-value"><?php echo esc_html( $pending_jobs ); ?></p>
                <p class="stat-description"><?php _e( 'Waiting to start', 'inr99-pptx-converter' ); ?></p>
            </div>
        </div>

        <!-- Failed This Month Card -->
        <div class="stat-card failed">
            <div class="stat-icon">
                <span class="dashicons dashicons-dismiss"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'Failed This Month', 'inr99-pptx-converter' ); ?></h3>
                <p class="stat-value"><?php echo esc_html( $failed_month ); ?></p>
                <p class="stat-description"><?php _e( 'Requires attention', 'inr99-pptx-converter' ); ?></p>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="inr99-pptx-main-grid">
        <!-- Recent Jobs Section -->
        <div class="inr99-pptx-card recent-jobs">
            <div class="card-header">
                <h3><span class="dashicons dashicons-list-view"></span> <?php _e( 'Recent Jobs', 'inr99-pptx-converter' ); ?></h3>
                <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-jobs" class="view-all-link">
                    <?php _e( 'View All', 'inr99-pptx-converter' ); ?>
                </a>
            </div>

            <?php if ( empty( $recent_jobs ) ) : ?>
                <div class="empty-state">
                    <span class="dashicons dashicons-video-alt3"></span>
                    <p><?php _e( 'No conversion jobs yet.', 'inr99-pptx-converter' ); ?></p>
                    <p class="description"><?php _e( 'Upload a PPTX file to see jobs here.', 'inr99-pptx-converter' ); ?></p>
                </div>
            <?php else : ?>
                <table class="wide jobs-table">
                   fat striped <thead>
                        <tr>
                            <th><?php _e( 'ID', 'inr99-pptx-converter' ); ?></th>
                            <th><?php _e( 'File Name', 'inr99-pptx-converter' ); ?></th>
                            <th><?php _e( 'User', 'inr99-pptx-converter' ); ?></th>
                            <th><?php _e( 'Status', 'inr99-pptx-converter' ); ?></th>
                            <th><?php _e( 'Date', 'inr99-pptx-converter' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $recent_jobs as $job ) : ?>
                            <tr>
                                <td>
                                    <code>#<?php echo esc_html( $job->id ); ?></code>
                                </td>
                                <td>
                                    <span class="file-name" title="<?php echo esc_attr( $job->original_filename ); ?>">
                                        <?php echo esc_html( wp_trim_words( $job->original_filename, 15, '...' ) ); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $user = get_userdata( $job->user_id );
                                    echo $user ? esc_html( $user->display_name ) : esc_html__( 'Unknown', 'inr99-pptx-converter' );
                                    ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo esc_attr( $job->status ); ?>">
                                        <?php echo esc_html( ucfirst( $job->status ) ); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $job->created_at ) ) ); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Quick Links & Info Section -->
        <div class="inr99-pptx-sidebar">
            <!-- API Status Card -->
            <div class="inr99-pptx-card api-status">
                <h3><span class="dashicons dashicons-rest-api"></span> <?php _e( 'API Status', 'inr99-pptx-converter' ); ?></h3>

                <?php
                $api_client = \INR99\PPTXConverter\API_Client::get_instance();
                $api_status = $api_client->check_api_status();
                ?>

                <div class="api-status-indicator <?php echo esc_attr( $api_status['status'] ); ?>">
                    <span class="dashicons <?php echo ( 'connected' === $api_status['status'] ) ? 'dashicons-yes' : 'dashicons-no'; ?>"></span>
                    <span class="status-text">
                        <?php echo ( 'connected' === $api_status['status'] ) ? esc_html__( 'Connected', 'inr99-pptx-converter' ) : esc_html__( 'Not Connected', 'inr99-pptx-converter' ); ?>
                    </span>
                </div>

                <?php if ( isset( $api_status['message'] ) ) : ?>
                    <p class="api-message"><?php echo esc_html( $api_status['message'] ); ?></p>
                <?php endif; ?>

                <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-settings&tab=api" class="button button-secondary button-block">
                    <?php _e( 'Configure API', 'inr99-pptx-converter' ); ?>
                </a>
            </div>

            <!-- Quick Actions Card -->
            <div class="inr99-pptx-card quick-actions">
                <h3><span class="dashicons dashicons-admin-tools"></span> <?php _e( 'Quick Actions', 'inr99-pptx-converter' ); ?></h3>

                <div class="action-buttons">
                    <button type="button" class="button button-secondary button-block" id="inr99-pptx-clear-jobs">
                        <span class="dashicons dashicons-trash"></span>
                        <?php _e( 'Clear Completed Jobs', 'inr99-pptx-converter' ); ?>
                    </button>

                    <button type="button" class="button button-secondary button-block" id="inr99-pptx-check-license-dash">
                        <span class="dashicons dashicons-update"></span>
                        <?php _e( 'Check License Status', 'inr99-pptx-converter' ); ?>
                    </button>

                    <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-settings&tab=usage" class="button button-secondary button-block">
                        <span class="dashicons dashicons-chart-area"></span>
                        <?php _e( 'View Usage Stats', 'inr99-pptx-converter' ); ?>
                    </a>
                </div>
            </div>

            <!-- Shortcode Info Card -->
            <div class="inr99-pptx-card shortcodes">
                <h3><span class="dashicons dashicons-editor-code"></span> <?php _e( 'Shortcodes', 'inr99-pptx-converter' ); ?></h3>

                <div class="shortcode-list">
                    <div class="shortcode-item">
                        <code>[inr99_pptx_upload]</code>
                        <span class="shortcode-desc"><?php _e( 'Upload form', 'inr99-pptx-converter' ); ?></span>
                    </div>
                    <div class="shortcode-item">
                        <code>[inr99_pptx_gallery]</code>
                        <span class="shortcode-desc"><?php _e( 'Video gallery', 'inr99-pptx-converter' ); ?></span>
                    </div>
                    <div class="shortcode-item">
                        <code>[inr99_pptx_history]</code>
                        <span class="shortcode-desc"><?php _e( 'Job history', 'inr99-pptx-converter' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- Help & Support Card -->
            <div class="inr99-pptx-card help">
                <h3><span class="dashicons dashicons-sos"></span> <?php _e( 'Help & Support', 'inr99-pptx-converter' ); ?></h3>

                <div class="help-links">
                    <a href="https://docs.inr99.academy/pptx-converter" target="_blank" class="help-link">
                        <span class="dashicons dashicons-book"></span>
                        <?php _e( 'Documentation', 'inr99-pptx-converter' ); ?>
                    </a>
                    <a href="https://inr99.academy/support" target="_blank" class="help-link">
                        <span class="dashicons dashicons-email"></span>
                        <?php _e( 'Contact Support', 'inr99-pptx-converter' ); ?>
                    </a>
                    <a href="https://inr99.academy/faq" target="_blank" class="help-link">
                        <span class="dashicons dashicons-info"></span>
                        <?php _e( 'FAQ', 'inr99-pptx-converter' ); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Plugin Info Footer -->
    <div class="inr99-pptx-footer">
        <p class="version">
            <?php printf(
                __( 'INR99 PPTX Converter v%s', 'inr99-pptx-converter' ),
                INR99_PPTX_CONVERTER_VERSION
            ); ?>
            |
            <a href="https://docs.inr99.academy/pptx-converter/getting-started" target="_blank"><?php _e( 'Documentation', 'inr99-pptx-converter' ); ?></a>
            |
            <a href="https://inr99.academy/support" target="_blank"><?php _e( 'Support', 'inr99-pptx-converter' ); ?></a>
        </p>
    </div>
</div>

<style>
    /* Dashboard-specific styles */
    .inr99-pptx-dashboard .spin {
        animation: spin 2s linear infinite;
    }

    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .inr99-pptx-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }

    .stat-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 20px;
        display: flex;
        align-items: flex-start;
        gap: 15px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .stat-card.license.valid {
        border-left: 4px solid #46b450;
    }

    .stat-card.license.expired {
        border-left: 4px solid #dc3232;
    }

    .stat-card.license.inactive {
        border-left: 4px solid #ffb900;
    }

    .stat-icon {
        font-size: 24px;
        color: #666;
    }

    .stat-content h3 {
        margin: 0 0 5px 0;
        font-size: 13px;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stat-value {
        font-size: 24px;
        font-weight: 600;
        margin: 0 0 5px 0;
        color: #23282d;
    }

    .stat-description {
        font-size: 12px;
        color: #666;
        margin: 0;
    }

    .progress-bar {
        height: 6px;
        background: #e5e5e5;
        border-radius: 3px;
        overflow: hidden;
        margin: 8px 0;
    }

    .progress-fill {
        height: 100%;
        background: #0073aa;
        border-radius: 3px;
        transition: width 0.3s ease;
    }

    .status-pro {
        color: #7c3aed;
    }

    .status-unlimited {
        color: #46b450;
    }

    .status-expired {
        color: #dc3232;
    }

    .inr99-pptx-main-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
    }

    @media (max-width: 1200px) {
        .inr99-pptx-main-grid {
            grid-template-columns: 1fr;
        }
    }

    .recent-jobs .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .recent-jobs .card-header h3 {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .view-all-link {
        font-size: 13px;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #666;
    }

    .empty-state .dashicons {
        font-size: 48px;
        width: 48px;
        height: 48px;
        margin-bottom: 15px;
        color: #ddd;
    }

    .jobs-table code {
        font-size: 11px;
        background: #f1f1f1;
        padding: 2px 6px;
        border-radius: 3px;
    }

    .file-name {
        max-width: 200px;
        display: inline-block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        vertical-align: middle;
    }

    .status-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 3px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .status-badge.status-completed {
        background: #d4edda;
        color: #155724;
    }

    .status-badge.status-processing {
        background: #fff3cd;
        color: #856404;
    }

    .status-badge.status-pending {
        background: #e2e3e5;
        color: #383d41;
    }

    .status-badge.status-failed {
        background: #f8d7da;
        color: #721c24;
    }

    .inr99-pptx-sidebar {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .api-status-indicator {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 5px;
        margin-bottom: 10px;
    }

    .api-status-indicator.connected .dashicons {
        color: #46b450;
    }

    .api-status-indicator.disconnected .dashicons {
        color: #dc3232;
    }

    .api-message {
        font-size: 12px;
        color: #666;
        margin-bottom: 10px;
    }

    .action-buttons {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .shortcode-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .shortcode-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .shortcode-item code {
        font-size: 11px;
        background: #f1f1f1;
        padding: 2px 6px;
        border-radius: 3px;
    }

    .shortcode-desc {
        font-size: 12px;
        color: #666;
    }

    .help-links {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .help-link {
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: #0073aa;
    }

    .help-link:hover {
        text-decoration: underline;
    }

    .inr99-pptx-footer {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e5e5e5;
        text-align: center;
        color: #666;
    }

    .inr99-pptx-footer a {
        color: #0073aa;
    }

    .inr99-pptx-welcome {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 8px;
        padding: 30px;
        margin-bottom: 25px;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .inr99-pptx-welcome h2 {
        margin: 0 0 10px 0;
        color: #fff;
    }

    .inr99-pptx-welcome p {
        margin: 0;
        opacity: 0.9;
    }

    .welcome-actions {
        display: flex;
        gap: 10px;
    }

    .welcome-actions .button {
        background: rgba(255,255,255,0.2);
        border-color: rgba(255,255,255,0.4);
        color: #fff;
    }

    .welcome-actions .button:hover {
        background: rgba(255,255,255,0.3);
        border-color: rgba(255,255,255,0.5);
        color: #fff;
    }

    .welcome-actions .button-primary {
        background: #fff;
        color: #667eea;
        border-color: #fff;
    }

    .welcome-actions .button-primary:hover {
        background: #f0f0f1;
        color: #667eea;
    }

    .inr99-pptx-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .inr99-pptx-card h3 {
        margin: 0 0 15px 0;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .inr99-pptx-card h3 .dashicons {
        color: #0073aa;
    }

    .button-block {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
</style>
