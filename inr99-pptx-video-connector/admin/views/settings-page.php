<?php
/**
 * Settings Page Template
 *
 * The settings page for configuring the INR99 PPTX to Video Converter plugin.
 * This file contains the HTML form and settings interface.
 *
 * @package INR99\PPTXConverter\Admin\Views
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get current tab being viewed.
$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'api';

// Define available tabs.
$tabs = array(
    'api'     => __( 'API Configuration', 'inr99-pptx-converter' ),
    'license' => __( 'License', 'inr99-pptx-converter' ),
    'usage'   => __( 'Usage Quotas', 'inr99-pptx-converter' ),
    'general' => __( 'General Settings', 'inr99-pptx-converter' ),
);

?>
<div class="wrap inr99-pptx-settings-wrap">
    <h1><?php _e( 'INR99 PPTX Converter Settings', 'inr99-pptx-converter' ); ?></h1>

    <!-- Navigation Tabs -->
    <h2 class="nav-tab-wrapper">
        <?php foreach ( $tabs as $tab_key => $tab_name ) : ?>
            <a href="?page=<?php echo self::PARENT_MENU_SLUG; ?>-settings&amp;tab=<?php echo $tab_key; ?>"
               class="nav-tab <?php echo ( $current_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>">
                <?php echo esc_html( $tab_name ); ?>
            </a>
        <?php endforeach; ?>
    </h2>

    <!-- API Configuration Tab -->
    <?php if ( 'api' === $current_tab ) : ?>
        <div class="inr99-pptx-section">
            <div class="inr99-pptx-section-header">
                <h2><?php _e( 'API Configuration', 'inr99-pptx-converter' ); ?></h2>
                <p><?php _e( 'Configure the connection to the INR99 Academy API for PPTX conversion services.', 'inr99-pptx-converter' ); ?></p>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields( 'inr99_pptx_api_settings' ); ?>
                <?php do_settings_sections( 'inr99_pptx_api_settings' ); ?>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-admin-settings"></span> <?php _e( 'Connection Settings', 'inr99-pptx-converter' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_api_endpoint"><?php _e( 'API Endpoint URL', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <input type="url"
                                       id="inr99_pptx_api_endpoint"
                                       name="inr99_pptx_api_endpoint"
                                       value="<?php echo esc_attr( get_option( 'inr99_pptx_api_endpoint', 'https://api.inr99.academy/v1' ) ); ?>"
                                       class="regular-text code"
                                       placeholder="https://api.inr99.academy/v1" />
                                <p class="description">
                                    <?php _e( 'The base URL for the INR99 Academy API. Default: https://api.inr99.academy/v1', 'inr99-pptx-converter' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_api_key"><?php _e( 'API Key', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <input type="password"
                                       id="inr99_pptx_api_key"
                                       name="inr99_pptx_api_key"
                                       value="<?php echo esc_attr( get_option( 'inr99_pptx_api_key', '' ) ); ?>"
                                       class="regular-text"
                                       autocomplete="off" />
                                <p class="description">
                                    <?php _e( 'Your API key for authenticating requests to the INR99 Academy service. Find this in your account dashboard.', 'inr99-pptx-converter' ); ?>
                                </p>
                                <?php if ( ! empty( get_option( 'inr99_pptx_api_key', '' ) ) ) : ?>
                                    <p class="description success">
                                        <span class="dashicons dashicons-yes"></span>
                                        <?php _e( 'API key is configured', 'inr99-pptx-converter' ); ?>
                                    </p>
                                <?php else : ?>
                                    <p class="description warning">
                                        <span class="dashicons dashicons-warning"></span>
                                        <?php _e( 'API key is not set - conversions will be disabled', 'inr99-pptx-converter' ); ?>
                                    </p>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-info"></span> <?php _e( 'How to Get Your API Key', 'inr99-pptx-converter' ); ?></h3>
                    <ol>
                        <li><?php _e( 'Log in to your INR99 Academy account at <a href="https://inr99.academy" target="_blank">inr99.academy</a>', 'inr99-pptx-converter' ); ?></li>
                        <li><?php _e( 'Navigate to your Dashboard or Account Settings', 'inr99-pptx-converter' ); ?></li>
                        <li><?php _e( 'Find the API section and generate a new API key', 'inr99-pptx-converter' ); ?></li>
                        <li><?php _e( 'Copy the API key and paste it in the field above', 'inr99-pptx-converter' ); ?></li>
                    </ol>
                </div>

                <?php submit_button( __( 'Save API Settings', 'inr99-pptx-converter' ) ); ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- License Tab -->
    <?php if ( 'license' === $current_tab ) : ?>
        <div class="inr99-pptx-section">
            <div class="inr99-pptx-section-header">
                <h2><?php _e( 'License Management', 'inr99-pptx-converter' ); ?></h2>
                <p><?php _e( 'Enter your license key to unlock premium features and increase your conversion limits.', 'inr99-pptx-converter' ); ?></p>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields( 'inr99_pptx_license_settings' ); ?>
                <?php do_settings_sections( 'inr99_pptx_license_settings' ); ?>

                <!-- License Status Card -->
                <?php
                $license_manager = \INR99\PPTXConverter\License_Manager::get_instance();
                $license_status = $license_manager->get_license_status();
                $is_pro = $license_manager->is_pro_license();
                ?>

                <div class="inr99-pptx-card license-status-card <?php echo esc_attr( $license_status ); ?>">
                    <div class="license-status-indicator">
                        <span class="dashicons <?php echo ( 'valid' === $license_status ) ? 'dashicons-yes-alt' : 'dashicons-dismiss'; ?>"></span>
                    </div>
                    <div class="license-status-info">
                        <h3><?php _e( 'License Status', 'inr99-pptx-converter' ); ?></h3>
                        <p class="status-text">
                            <?php if ( 'valid' === $license_status ) : ?>
                                <span class="status-valid"><?php _e( 'Active', 'inr99-pptx-converter' ); ?></span>
                                <?php if ( $is_pro ) : ?>
                                    <span class="badge pro"><?php _e( 'PRO', 'inr99-pptx-converter' ); ?></span>
                                <?php endif; ?>
                            <?php elseif ( 'expired' === $license_status ) : ?>
                                <span class="status-expired"><?php _e( 'Expired', 'inr99-pptx-converter' ); ?></span>
                            <?php else : ?>
                                <span class="status-inactive"><?php _e( 'Not Activated', 'inr99-pptx-converter' ); ?></span>
                            <?php endif; ?>
                        </p>
                        <?php if ( 'valid' === $license_status ) : ?>
                            <?php $license_data = $license_manager->get_license_data(); ?>
                            <?php if ( $license_data && isset( $license_data['expires'] ) ) : ?>
                                <p class="expires"><?php printf( __( 'Expires: %s', 'inr99-pptx-converter' ), date_i18n( get_option( 'date_format' ), strtotime( $license_data['expires'] ) ) ); ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-admin-network"></span> <?php _e( 'License Information', 'inr99-pptx-converter' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_license_key"><?php _e( 'License Key', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <input type="password"
                                       id="inr99_pptx_license_key"
                                       name="inr99_pptx_license_key"
                                       value="<?php echo esc_attr( get_option( 'inr99_pptx_license_key', '' ) ); ?>"
                                       class="regular-text"
                                       autocomplete="off" />
                                <button type="button" class="button button-secondary" id="inr99-pptx-check-license">
                                    <?php _e( 'Check License', 'inr99-pptx-converter' ); ?>
                                </button>
                                <span id="license-check-result"></span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_license_email"><?php _e( 'License Email', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <input type="email"
                                       id="inr99_pptx_license_email"
                                       name="inr99_pptx_license_email"
                                       value="<?php echo esc_attr( get_option( 'inr99_pptx_license_email', '' ) ); ?>"
                                       class="regular-text"
                                       placeholder="your@email.com" />
                                <p class="description">
                                    <?php _e( 'The email address associated with your license key purchase.', 'inr99-pptx-converter' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="inr99-pptx-card features-card">
                    <h3><span class="dashicons dashicons-star-filled"></span> <?php _e( 'License Features', 'inr99-pptx-converter' ); ?></h3>

                    <div class="features-grid">
                        <div class="feature free">
                            <h4><?php _e( 'Free', 'inr99-pptx-converter' ); ?></h4>
                            <ul>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( '10 conversions per month', 'inr99-pptx-converter' ); ?></li>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( '720p video quality', 'inr99-pptx-converter' ); ?></li>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( 'Basic support', 'inr99-pptx-converter' ); ?></li>
                                <li class="disabled"><span class="dashicons dashicons-minus"></span> <?php _e( 'Priority processing', 'inr99-pptx-converter' ); ?></li>
                                <li class="disabled"><span class="dashicons dashicons-minus"></span> <?php _e( 'Higher quality options', 'inr99-pptx-converter' ); ?></li>
                            </ul>
                        </div>

                        <div class="feature pro">
                            <h4><?php _e( 'Pro License', 'inr99-pptx-converter' ); ?></h4>
                            <ul>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( 'Unlimited conversions', 'inr99-pptx-converter' ); ?></li>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( 'Up to 4K quality', 'inr99-pptx-converter' ); ?></li>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( 'Priority support', 'inr99-pptx-converter' ); ?></li>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( 'Faster processing', 'inr99-pptx-converter' ); ?></li>
                                <li><span class="dashicons dashicons-yes"></span> <?php _e( 'Advanced analytics', 'inr99-pptx-converter' ); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <?php submit_button( __( 'Save License Settings', 'inr99-pptx-converter' ) ); ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- Usage Quotas Tab -->
    <?php if ( 'usage' === $current_tab ) : ?>
        <div class="inr99-pptx-section">
            <div class="inr99-pptx-section-header">
                <h2><?php _e( 'Usage Quotas', 'inr99-pptx-converter' ); ?></h2>
                <p><?php _e( 'Configure monthly usage limits and view current usage statistics.', 'inr99-pptx-converter' ); ?></p>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields( 'inr99_pptx_usage_settings' ); ?>
                <?php do_settings_sections( 'inr99_pptx_usage_settings' ); ?>

                <!-- Usage Statistics Card -->
                <?php
                $job_manager = \INR99\PPTXConverter\Job_Manager::get_instance();
                $monthly_usage = $job_manager->get_monthly_usage();
                $monthly_quota = get_option( 'inr99_pptx_monthly_quota', 10 );
                $usage_percentage = ( $monthly_quota > 0 ) ? min( 100, round( ( $monthly_usage / $monthly_quota ) * 100 ) ) : 0;
                $is_pro_license = $license_manager->is_pro_license();
                $pro_unlimited = $is_pro_license && $license_manager->get_license_data() && isset( $license_manager->get_license_data()['plan'] ) && 'unlimited' === $license_manager->get_license_data()['plan'];
                ?>

                <div class="inr99-pptx-card usage-stats-card">
                    <h3><span class="dashicons dashicons-chart-area"></span> <?php _e( 'Current Monthly Usage', 'inr99-pptx-converter' ); ?></h3>

                    <div class="usage-stat">
                        <div class="usage-bar-container">
                            <div class="usage-bar" style="width: <?php echo esc_attr( $pro_unlimited ? '100' : $usage_percentage ); ?>%;">
                                <span class="usage-text">
                                    <?php if ( $pro_unlimited ) : ?>
                                        <?php _e( 'Unlimited', 'inr99-pptx-converter' ); ?>
                                    <?php else : ?>
                                        <?php printf( __( '%d of %d', 'inr99-pptx-converter' ), $monthly_usage, $monthly_quota ); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        <p class="usage-percentage">
                            <?php if ( $pro_unlimited ) : ?>
                                <span class="badge pro"><?php _e( 'PRO Unlimited', 'inr99-pptx-converter' ); ?></span>
                            <?php else : ?>
                                <?php printf( __( '%d%% used', 'inr99-pptx-converter' ), $usage_percentage ); ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="usage-breakdown">
                        <div class="stat-item">
                            <span class="stat-value"><?php echo esc_html( $job_manager->get_completed_count() ); ?></span>
                            <span class="stat-label"><?php _e( 'Completed', 'inr99-pptx-converter' ); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?php echo esc_html( $job_manager->get_processing_count() ); ?></span>
                            <span class="stat-label"><?php _e( 'Processing', 'inr99-pptx-converter' ); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?php echo esc_html( $job_manager->get_failed_count() ); ?></span>
                            <span class="stat-label"><?php _e( 'Failed', 'inr99-pptx-converter' ); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?php echo esc_html( $job_manager->get_pending_count() ); ?></span>
                            <span class="stat-label"><?php _e( 'Pending', 'inr99-pptx-converter' ); ?></span>
                        </div>
                    </div>

                    <div class="usage-actions">
                        <button type="button" class="button button-secondary" id="inr99-pptx-reset-quota">
                            <?php _e( 'Reset Monthly Counter', 'inr99-pptx-converter' ); ?>
                        </button>
                        <span id="quota-reset-result"></span>
                    </div>
                </div>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-admin-generic"></span> <?php _e( 'Quota Configuration', 'inr99-pptx-converter' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_monthly_quota"><?php _e( 'Monthly Upload Quota', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       id="inr99_pptx_monthly_quota"
                                       name="inr99_pptx_monthly_quota"
                                       value="<?php echo esc_attr( get_option( 'inr99_pptx_monthly_quota', 10 ) ); ?>"
                                       min="1"
                                       max="1000"
                                       class="small-text" />
                                <p class="description">
                                    <?php _e( 'Maximum number of PPTX conversions allowed per month for free users. Pro licenses bypass this limit.', 'inr99-pptx-converter' ); ?>
                                </p>
                                <p class="description">
                                    <?php _e( 'Note: This setting applies to non-licensed users only. Pro license holders have unlimited conversions.', 'inr99-pptx-converter' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php submit_button( __( 'Save Quota Settings', 'inr99-pptx-converter' ) ); ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- General Settings Tab -->
    <?php if ( 'general' === $current_tab ) : ?>
        <div class="inr99-pptx-section">
            <div class="inr99-pptx-section-header">
                <h2><?php _e( 'General Settings', 'inr99-pptx-converter' ); ?></h2>
                <p><?php _e( 'Configure default behavior, video quality, and cleanup settings.', 'inr99-pptx-converter' ); ?></p>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields( 'inr99_pptx_general_settings' ); ?>
                <?php do_settings_sections( 'inr99_pptx_general_settings' ); ?>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-video-alt2"></span> <?php _e( 'Video Settings', 'inr99-pptx-converter' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_default_quality"><?php _e( 'Default Video Quality', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <select id="inr99_pptx_default_quality" name="inr99_pptx_default_quality">
                                    <option value="720p" <?php selected( '720p', get_option( 'inr99_pptx_default_quality', '1080p' ) ); ?>>
                                        <?php _e( '720p (HD) - Smaller file size', 'inr99-pptx-converter' ); ?>
                                    </option>
                                    <option value="1080p" <?php selected( '1080p', get_option( 'inr99_pptx_default_quality', '1080p' ) ); ?>>
                                        <?php _e( '1080p (Full HD) - Balanced', 'inr99-pptx-converter' ); ?>
                                    </option>
                                    <option value="1440p" <?php selected( '1440p', get_option( 'inr99_pptx_default_quality', '1080p' ) ); ?>>
                                        <?php _e( '1440p (2K) - High quality', 'inr99-pptx-converter' ); ?>
                                    </option>
                                    <option value="2160p" <?php selected( '2160p', get_option( 'inr99_pptx_default_quality', '1080p' ) ); ?>>
                                        <?php _e( '2160p (4K) - Maximum quality', 'inr99-pptx-converter' ); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e( 'Default video quality for conversions. Higher quality produces larger files and takes longer to process.', 'inr99-pptx-converter' ); ?>
                                </p>
                                <?php if ( ! $license_manager->is_pro_license() ) : ?>
                                    <p class="description info">
                                        <span class="dashicons dashicons-info"></span>
                                        <?php _e( 'Higher quality options (1440p, 2160p) require a Pro license.', 'inr99-pptx-converter' ); ?>
                                    </p>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-trash"></span> <?php _e( 'Auto-Deletion Settings', 'inr99-pptx-converter' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_pptx_auto_delete_hours"><?php _e( 'Auto-delete Completed Videos', 'inr99-pptx-converter' ); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       id="inr99_pptx_auto_delete_hours"
                                       name="inr99_pptx_auto_delete_hours"
                                       value="<?php echo esc_attr( get_option( 'inr99_pptx_auto_delete_hours', 24 ) ); ?>"
                                       min="0"
                                       max="720"
                                       class="small-text" />
                                <span><?php _e( 'hours', 'inr99-pptx-converter' ); ?></span>
                                <p class="description">
                                    <?php _e( 'Set to 0 to disable auto-deletion. Videos will be deleted after this many hours from completion.', 'inr99-pptx-converter' ); ?>
                                </p>
                                <p class="description">
                                    <?php _e( 'Recommended: 24-72 hours to allow users time to download their videos.', 'inr99-pptx-converter' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="inr99-pptx-card">
                    <h3><span class="dashicons dashicons-editor-code"></span> <?php _e( 'Shortcode Defaults', 'inr99-pptx-converter' ); ?></h3>

                    <p><?php _e( 'Use these shortcodes on your site:', 'inr99-pptx-converter' ); ?></p>

                    <div class="shortcode-examples">
                        <div class="shortcode-item">
                            <code>[inr99_pptx_upload]</code>
                            <span class="shortcode-desc"><?php _e( 'PPTX upload form', 'inr99-pptx-converter' ); ?></span>
                        </div>
                        <div class="shortcode-item">
                            <code>[inr99_pptx_gallery]</code>
                            <span class="shortcode-desc"><?php _e( 'User\'s video gallery', 'inr99-pptx-converter' ); ?></span>
                        </div>
                        <div class="shortcode-item">
                            <code>[inr99_pptx_history]</code>
                            <span class="shortcode-desc"><?php _e( 'Conversion history table', 'inr99-pptx-converter' ); ?></span>
                        </div>
                    </div>

                    <h4><?php _e( 'Shortcode Attributes', 'inr99-pptx-converter' ); ?></h4>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th><?php _e( 'Shortcode', 'inr99-pptx-converter' ); ?></th>
                                <th><?php _e( 'Attribute', 'inr99-pptx-converter' ); ?></th>
                                <th><?php _e( 'Description', 'inr99-pptx-converter' ); ?></th>
                                <th><?php _e( 'Default', 'inr99-pptx-converter' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td rowspan="2"><code>inr99_pptx_upload</code></td>
                                <td><code>quality</code></td>
                                <td><?php _e( 'Default video quality', 'inr99-pptx-converter' ); ?></td>
                                <td><code>1080p</code></td>
                            </tr>
                            <tr>
                                <td><code>show_quality</code></td>
                                <td><?php _e( 'Show quality selector', 'inr99-pptx-converter' ); ?></td>
                                <td><code>true</code></td>
                            </tr>
                            <tr>
                                <td rowspan="3"><code>inr99_pptx_gallery</code></td>
                                <td><code>limit</code></td>
                                <td><?php _e( 'Items per page', 'inr99-pptx-converter' ); ?></td>
                                <td><code>12</code></td>
                            </tr>
                            <tr>
                                <td><code>show_status</code></td>
                                <td><?php _e( 'Show job status', 'inr99-pptx-converter' ); ?></td>
                                <td><code>true</code></td>
                            </tr>
                            <tr>
                                <td><code>download</code></td>
                                <td><?php _e( 'Show download button', 'inr99-pptx-converter' ); ?></td>
                                <td><code>true</code></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <?php submit_button( __( 'Save General Settings', 'inr99-pptx-converter' ) ); ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="inr99-pptx-footer">
        <p>
            <?php printf(
                __( 'INR99 PPTX Converter v%s | Need help? <a href="%s" target="_blank">Documentation</a> | <a href="%s" target="_blank">Support</a>', 'inr99-pptx-converter' ),
                INR99_PPTX_CONVERTER_VERSION,
                'https://docs.inr99.academy/pptx-converter',
                'https://inr99.academy/support'
            ); ?>
        </p>
    </div>
</div>
