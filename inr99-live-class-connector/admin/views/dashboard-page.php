<?php
/**
 * Dashboard Page
 *
 * Main admin dashboard for live classes.
 *
 * @package INR99\LiveClassConnector\Admin\Views
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$api_client = \INR99\LiveClassConnector\API_Client::get_instance();
$api_status = $api_client->check_api_status();
$schedule_manager = \INR99\LiveClassConnector\Schedule_Manager::get_instance();

$todays_sessions = $schedule_manager->get_todays_sessions();
$upcoming = $schedule_manager->get_upcoming_sessions( array( 'limit' => 5 ) );

?>
<div class="wrap inr99-live-dashboard">
    <h1><?php _e( 'INR99 Live Classes Dashboard', 'inr99-live-class-connector' ); ?></h1>

    <!-- API Status Card -->
    <div class="inr99-live-status-card <?php echo esc_attr( $api_status['status'] ); ?>">
        <div class="status-icon">
            <span class="dashicons <?php echo ( 'connected' === $api_status['status'] ) ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
        </div>
        <div class="status-info">
            <h3><?php _e( 'API Status', 'inr99-live-class-connector' ); ?></h3>
            <p class="status-text">
                <?php echo ( 'connected' === $api_status['status'] ) ? esc_html__( 'Connected', 'inr99-live-class-connector' ) : esc_html__( 'Not Connected', 'inr99-live-class-connector' ); ?>
            </p>
            <?php if ( isset( $api_status['message'] ) ) : ?>
                <p class="status-message"><?php echo esc_html( $api_status['message'] ); ?></p>
            <?php endif; ?>
        </div>
        <div class="status-actions">
            <a href="?page=<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-settings" class="button button-secondary">
                <?php _e( 'Configure', 'inr99-live-class-connector' ); ?>
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="inr99-live-stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-video-alt3"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( "Today's Sessions", 'inr99-live-class-connector' ); ?></h3>
                <p class="stat-value"><?php echo esc_html( count( $todays_sessions ) ); ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-calendar-alt"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'Upcoming Sessions', 'inr99-live-class-connector' ); ?></h3>
                <p class="stat-value"><?php echo esc_html( $upcoming['total'] ); ?></p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-admin-settings"></span>
            </div>
            <div class="stat-content">
                <h3><?php _e( 'Settings', 'inr99-live-class-connector' ); ?></h3>
                <p class="stat-link">
                    <a href="?page=<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-settings"><?php _e( 'Configure', 'inr99-live-class-connector' ); ?></a>
                </p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="inr99-live-main-grid">
        <!-- Today's Sessions -->
        <div class="inr99-live-card">
            <h3><span class="dashicons dashicons-clock"></span> <?php _e( "Today's Sessions", 'inr99-live-class-connector' ); ?></h3>

            <?php if ( empty( $todays_sessions ) ) : ?>
                <p class="no-sessions"><?php _e( 'No sessions scheduled for today.', 'inr99-live-class-connector' ); ?></p>
            <?php else : ?>
                <ul class="session-list">
                    <?php foreach ( $todays_sessions as $session ) : ?>
                        <li class="session-item">
                            <div class="session-info">
                                <h4><?php echo esc_html( $session['title'] ); ?></h4>
                                <p class="session-time">
                                    <?php echo esc_html( $session['formatted_time'] ); ?>
                                </p>
                            </div>
                            <div class="session-status">
                                <?php if ( $session['is_live'] ) : ?>
                                    <span class="badge live"><?php _e( 'LIVE', 'inr99-live-class-connector' ); ?></span>
                                <?php else : ?>
                                    <span class="badge upcoming"><?php echo esc_html( $session['time_until'] ); ?></span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Upcoming Sessions -->
        <div class="inr99-live-card">
            <h3><span class="dashicons dashicons-calendar-alt"></span> <?php _e( 'Upcoming Sessions', 'inr99-live-class-connector' ); ?></h3>

            <?php if ( empty( $upcoming['sessions'] ) ) : ?>
                <p class="no-sessions"><?php _e( 'No upcoming sessions.', 'inr99-live-class-connector' ); ?></p>
            <?php else : ?>
                <ul class="session-list">
                    <?php foreach ( $upcoming['sessions'] as $session ) : ?>
                        <li class="session-item">
                            <div class="session-info">
                                <h4><?php echo esc_html( $session['title'] ); ?></h4>
                                <p class="session-time">
                                    <?php echo esc_html( $session['formatted_time'] ); ?>
                                </p>
                            </div>
                            <div class="session-status">
                                <span class="badge upcoming"><?php echo esc_html( $session['time_until'] ); ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="card-footer">
                <a href="?page=<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-schedule" class="button button-secondary">
                    <?php _e( 'View Full Schedule', 'inr99-live-class-connector' ); ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Shortcode Info -->
    <div class="inr99-live-card shortcodes-card">
        <h3><span class="dashicons dashicons-editor-code"></span> <?php _e( 'Shortcodes', 'inr99-live-class-connector' ); ?></h3>

        <div class="shortcode-list">
            <div class="shortcode-item">
                <code>[inr99_live]</code>
                <span class="shortcode-desc"><?php _e( 'Display live schedule', 'inr99-live-class-connector' ); ?></span>
            </div>
            <div class="shortcode-item">
                <code>[inr99_live_join id="session_id"]</code>
                <span class="shortcode-desc"><?php _e( 'Join a specific session', 'inr99-live-class-connector' ); ?></span>
            </div>
            <div class="shortcode-item">
                <code>[inr99_recordings]</code>
                <span class="shortcode-desc"><?php _e( 'Show recordings library', 'inr99-live-class-connector' ); ?></span>
            </div>
        </div>
    </div>
</div>

<style>
    .inr99-live-dashboard .inr99-live-status-card {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 20px;
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .inr99-live-dashboard .inr99-live-status-card.connected {
        border-left: 4px solid #46b450;
    }

    .inr99-live-dashboard .inr99-live-status-card.disconnected {
        border-left: 4px solid #dc3232;
    }

    .inr99-live-dashboard .status-icon {
        font-size: 32px;
    }

    .inr99-live-dashboard .status-info {
        flex: 1;
    }

    .inr99-live-dashboard .status-info h3 {
        margin: 0 0 5px 0;
        font-size: 16px;
    }

    .inr99-live-dashboard .status-text {
        margin: 0;
        font-weight: 600;
    }

    .inr99-live-dashboard .status-message {
        margin: 5px 0 0 0;
        font-size: 12px;
        color: #666;
    }

    .inr99-live-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .inr99-live-stats-grid .stat-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .inr99-live-stats-grid .stat-icon {
        font-size: 32px;
        color: #0073aa;
    }

    .inr99-live-stats-grid .stat-content h3 {
        margin: 0;
        font-size: 13px;
        color: #666;
    }

    .inr99-live-stats-grid .stat-value {
        font-size: 28px;
        font-weight: 700;
        margin: 5px 0 0 0;
    }

    .inr99-live-main-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .inr99-live-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 20px;
    }

    .inr99-live-card h3 {
        margin: 0 0 20px 0;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .inr99-live-card h3 .dashicons {
        color: #0073aa;
    }

    .session-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .session-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #f0f0f0;
    }

    .session-item:last-child {
        border-bottom: none;
    }

    .session-info h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
    }

    .session-time {
        margin: 0;
        font-size: 12px;
        color: #666;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .badge.live {
        background: #dc3232;
        color: #fff;
    }

    .badge.upcoming {
        background: #0073aa;
        color: #fff;
    }

    .card-footer {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #f0f0f0;
        text-align: right;
    }

    .shortcodes-card .shortcode-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .shortcode-item {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .shortcode-item code {
        background: #23282d;
        color: #00d1b2;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 13px;
    }

    .shortcode-desc {
        color: #666;
        font-size: 13px;
    }

    .no-sessions {
        color: #666;
        font-style: italic;
    }

    @media (max-width: 1200px) {
        .inr99-live-main-grid {
            grid-template-columns: 1fr;
        }

        .inr99-live-stats-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
