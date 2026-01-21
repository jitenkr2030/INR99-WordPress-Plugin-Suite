<?php
/**
 * Schedule Page
 *
 * Live class schedule administration page.
 *
 * @package INR99\LiveClassConnector\Admin\Views
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$schedule_manager = \INR99\LiveClassConnector\Schedule_Manager::get_instance();
$api_client = \INR99\LiveClassConnector\API_Client::get_instance();

// Get filter parameters.
$status_filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : 'upcoming';
$category_filter = isset( $_GET['category'] ) ? sanitize_key( $_GET['category'] ) : '';

// Get schedule data.
$schedule_data = $schedule_manager->get_upcoming_sessions( array(
    'status'   => $status_filter,
    'limit'    => 20,
    'category' => $category_filter,
) );

$sessions = $schedule_data['sessions'];
$categories = $schedule_manager->get_categories();

?>
<div class="wrap inr99-live-schedule-page">
    <h1><?php _e( 'Live Class Schedule', 'inr99-live-class-connector' ); ?></h1>

    <!-- Filter Tabs -->
    <div class="inr99-live-filter-tabs">
        <a href="?page=<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-schedule" class="tab <?php echo ( 'upcoming' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'Upcoming', 'inr99-live-class-connector' ); ?>
        </a>
        <a href="?page=<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-schedule&amp;status=all" class="tab <?php echo ( 'all' === $status_filter ) ? 'active' : ''; ?>">
            <?php _e( 'All Sessions', 'inr99-live-class-connector' ); ?>
        </a>
    </div>

    <!-- Category Filter -->
    <div class="inr99-live-category-filter">
        <form method="get" action="">
            <input type="hidden" name="page" value="<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-schedule" />
            <input type="hidden" name="status" value="<?php echo esc_attr( $status_filter ); ?>" />
            <label for="category"><?php _e( 'Category:', 'inr99-live-class-connector' ); ?></label>
            <select name="category" id="category" onchange="this.form.submit()">
                <option value=""><?php _e( 'All Categories', 'inr99-live-class-connector' ); ?></option>
                <?php foreach ( $categories as $category ) : ?>
                    <option value="<?php echo esc_attr( $category['slug'] ); ?>" <?php selected( $category_filter, $category['slug'] ); ?>>
                        <?php echo esc_html( $category['name'] ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Schedule Grid -->
    <?php if ( empty( $sessions ) ) : ?>
        <div class="inr99-live-empty-state">
            <span class="dashicons dashicons-video-alt3"></span>
            <h3><?php _e( 'No sessions found', 'inr99-live-class-connector' ); ?></h3>
            <p><?php _e( 'There are no live sessions matching your criteria.', 'inr99-live-class-connector' ); ?></p>
        </div>
    <?php else : ?>
        <div class="inr99-live-schedule-grid">
            <?php foreach ( $sessions as $session ) : ?>
                <div class="inr99-live-session-card <?php echo esc_attr( 'status-' . $session['status'] ); ?>">
                    <div class="session-thumbnail">
                        <?php if ( ! empty( $session['thumbnail'] ) ) : ?>
                            <img src="<?php echo esc_url( $session['thumbnail'] ); ?>" alt="<?php echo esc_attr( $session['title'] ); ?>" />
                        <?php else : ?>
                            <div class="thumbnail-placeholder">
                                <span class="dashicons dashicons-video-alt3"></span>
                            </div>
                        <?php endif; ?>
                        <span class="session-status-badge">
                            <?php
                            if ( 'live' === $session['status'] ) {
                                _e( 'LIVE NOW', 'inr99-live-class-connector' );
                            } else {
                                echo esc_html( $session['time_until'] );
                            }
                            ?>
                        </span>
                    </div>

                    <div class="session-content">
                        <h3 class="session-title"><?php echo esc_html( $session['title'] ); ?></h3>

                        <?php if ( ! empty( $session['instructor'] ) ) : ?>
                            <p class="session-instructor">
                                <span class="label"><?php _e( 'Instructor:', 'inr99-live-class-connector' ); ?></span>
                                <span class="value"><?php echo esc_html( $session['instructor'] ); ?></span>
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
                                <a href="#" class="button button-primary join-btn" data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
                                    <span class="dashicons dashicons-video-alt2"></span>
                                    <?php _e( 'Join Now', 'inr99-live-class-connector' ); ?>
                                </a>
                            <?php elseif ( 'upcoming' === $session['status'] ) : ?>
                                <button type="button" class="button button-secondary reminder-btn" data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
                                    <span class="dashicons dashicons-bell"></span>
                                    <?php _e( 'Set Reminder', 'inr99-live-class-connector' ); ?>
                                </button>
                            <?php endif; ?>

                            <button type="button" class="button button-link view-details-btn" data-session-id="<?php echo esc_attr( $session['id'] ); ?>">
                                <?php _e( 'View Details', 'inr99-live-class-connector' ); ?>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Shortcode Reference -->
    <div class="inr99-live-card shortcode-reference">
        <h3><span class="dashicons dashicons-editor-code"></span> <?php _e( 'Embed on Your Site', 'inr99-live-class-connector' ); ?></h3>

        <div class="shortcode-examples">
            <div class="example">
                <h4><?php _e( 'Full Schedule', 'inr99-live-class-connector' ); ?></h4>
                <code>[inr99_live view="grid" limit="20"]</code>
            </div>

            <div class="example">
                <h4><?php _e( 'Specific Category', 'inr99-live-class-connector' ); ?></h4>
                <code>[inr99_live category="programming"]</code>
            </div>

            <div class="example">
                <h4><?php _e( 'Recordings Library', 'inr99-live-class-connector' ); ?></h4>
                <code>[inr99_recordings limit="12"]</code>
            </div>
        </div>
    </div>
</div>

<style>
    .inr99-live-schedule-page .inr99-live-filter-tabs {
        display: flex;
        gap: 5px;
        margin-bottom: 20px;
        border-bottom: 1px solid #c3c4c7;
    }

    .inr99-live-schedule-page .tab {
        padding: 8px 16px;
        text-decoration: none;
        color: #50575e;
        border: 1px solid transparent;
        border-bottom: none;
        margin-bottom: -1px;
    }

    .inr99-live-schedule-page .tab:hover {
        color: #2271b1;
    }

    .inr99-live-schedule-page .tab.active {
        color: #2271b1;
        border-color: #c3c4c7;
        border-bottom-color: #fff;
        background: #fff;
    }

    .inr99-live-category-filter {
        margin-bottom: 25px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .inr99-live-category-filter label {
        margin-right: 10px;
        font-weight: 500;
    }

    .inr99-live-category-filter select {
        min-width: 200px;
    }

    .inr99-live-schedule-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
        margin-bottom: 30px;
    }

    .inr99-live-session-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .inr99-live-session-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .inr99-live-session-card.status-live {
        border-top: 3px solid #dc3232;
    }

    .inr99-live-session-card.status-upcoming {
        border-top: 3px solid #0073aa;
    }

    .inr99-live-session-card.status-ended {
        border-top: 3px solid #ccc;
    }

    .session-thumbnail {
        position: relative;
        aspect-ratio: 16/9;
        background: #f0f0f0;
        overflow: hidden;
    }

    .session-thumbnail img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .thumbnail-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .thumbnail-placeholder .dashicons {
        font-size: 48px;
        width: 48px;
        height: 48px;
        color: rgba(255, 255, 255, 0.7);
    }

    .session-status-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .status-live .session-status-badge {
        background: #dc3232;
        color: #fff;
        animation: pulse 2s infinite;
    }

    .status-upcoming .session-status-badge {
        background: #0073aa;
        color: #fff;
    }

    .session-content {
        padding: 20px;
    }

    .session-title {
        margin: 0 0 15px 0;
        font-size: 18px;
        line-height: 1.4;
    }

    .session-instructor,
    .session-time,
    .session-category {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 8px 0;
        font-size: 13px;
        color: #555;
    }

    .session-instructor .label,
    .session-category .dashicons {
        color: #888;
    }

    .session-actions {
        display: flex;
        gap: 10px;
        margin-top: 15px;
        flex-wrap: wrap;
    }

    .inr99-live-empty-state {
        text-align: center;
        padding: 60px 20px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .inr99-live-empty-state .dashicons {
        font-size: 64px;
        width: 64px;
        height: 64px;
        color: #ddd;
        margin-bottom: 20px;
    }

    .inr99-live-empty-state h3 {
        margin: 0 0 10px 0;
    }

    .inr99-live-empty-state p {
        color: #666;
        margin: 0;
    }

    .inr99-live-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 25px;
    }

    .inr99-live-card h3 {
        margin: 0 0 20px 0;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .inr99-live-card h3 .dashicons {
        color: #0073aa;
    }

    .shortcode-examples {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }

    .shortcode-examples .example {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }

    .shortcode-examples .example h4 {
        margin: 0 0 10px 0;
        font-size: 14px;
    }

    .shortcode-examples .example code {
        display: block;
        background: #23282d;
        color: #00d1b2;
        padding: 10px;
        border-radius: 4px;
        font-size: 13px;
        word-break: break-all;
    }

    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }

    @media (max-width: 768px) {
        .inr99-live-schedule-grid {
            grid-template-columns: 1fr;
        }

        .session-actions {
            flex-direction: column;
        }

        .session-actions .button {
            width: 100%;
            justify-content: center;
        }
    }
</style>
