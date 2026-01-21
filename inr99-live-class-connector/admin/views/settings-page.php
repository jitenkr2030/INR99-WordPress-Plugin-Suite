<?php
/**
 * Settings Page
 *
 * Plugin settings administration page.
 *
 * @package INR99\LiveClassConnector\Admin\Views
 * @since 1.0.0
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'api';
$tabs = array(
    'api'     => __( 'API Configuration', 'inr99-live-class-connector' ),
    'display' => __( 'Display Settings', 'inr99-live-class-connector' ),
);

?>
<div class="wrap inr99-live-settings">
    <h1><?php _e( 'INR99 Live Class Settings', 'inr99-live-class-connector' ); ?></h1>

    <!-- Navigation Tabs -->
    <h2 class="nav-tab-wrapper">
        <?php foreach ( $tabs as $tab_key => $tab_name ) : ?>
            <a href="?page=<?php echo Admin\Admin_Menu::MENU_SLUG; ?>-settings&amp;tab=<?php echo $tab_key; ?>"
               class="nav-tab <?php echo ( $current_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>">
                <?php echo esc_html( $tab_name ); ?>
            </a>
        <?php endforeach; ?>
    </h2>

    <!-- API Configuration Tab -->
    <?php if ( 'api' === $current_tab ) : ?>
        <div class="inr99-live-section">
            <form method="post" action="options.php">
                <?php settings_fields( 'inr99_live_api_settings' ); ?>
                <?php do_settings_sections( 'inr99_live_api_settings' ); ?>

                <div class="inr99-live-card">
                    <h3><span class="dashicons dashicons-admin-network"></span> <?php _e( 'API Connection', 'inr99-live-class-connector' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_live_api_endpoint"><?php _e( 'API Endpoint URL', 'inr99-live-class-connector' ); ?></label>
                            </th>
                            <td>
                                <input type="url"
                                       id="inr99_live_api_endpoint"
                                       name="inr99_live_api_endpoint"
                                       value="<?php echo esc_attr( get_option( 'inr99_live_api_endpoint', 'https://api.inr99.academy/v1' ) ); ?>"
                                       class="regular-text code"
                                       placeholder="https://api.inr99.academy/v1" />
                                <p class="description">
                                    <?php _e( 'The INR99 Academy API endpoint URL.', 'inr99-live-class-connector' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="inr99_live_api_key"><?php _e( 'API Key', 'inr99-live-class-connector' ); ?></label>
                            </th>
                            <td>
                                <input type="password"
                                       id="inr99_live_api_key"
                                       name="inr99_live_api_key"
                                       value="<?php echo esc_attr( get_option( 'inr99_live_api_key', '' ) ); ?>"
                                       class="regular-text"
                                       autocomplete="off" />
                                <p class="description">
                                    <?php _e( 'Your INR99 Academy API key for authentication.', 'inr99-live-class-connector' ); ?>
                                </p>
                                <button type="button" class="button button-secondary" id="inr99-live-check-api">
                                    <?php _e( 'Test Connection', 'inr99-live-class-connector' ); ?>
                                </button>
                                <span id="api-status"></span>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="inr99-live-card">
                    <h3><span class="dashicons dashicons-database"></span> <?php _e( 'Cache Management', 'inr99-live-class-connector' ); ?></h3>
                    <p><?php _e( 'Clear cached data to force fresh data retrieval from the API.', 'inr99-live-class-connector' ); ?></p>
                    <button type="button" class="button button-secondary" id="inr99-live-clear-cache">
                        <span class="dashicons dashicons-trash"></span>
                        <?php _e( 'Clear Cache', 'inr99-live-class-connector' ); ?>
                    </button>
                    <span id="cache-status"></span>
                </div>

                <?php submit_button( __( 'Save API Settings', 'inr99-live-class-connector' ) ); ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- Display Settings Tab -->
    <?php if ( 'display' === $current_tab ) : ?>
        <div class="inr99-live-section">
            <form method="post" action="options.php">
                <?php settings_fields( 'inr99_live_display_settings' ); ?>
                <?php do_settings_sections( 'inr99_live_display_settings' ); ?>

                <div class="inr99-live-card">
                    <h3><span class="dashicons dashicons-visibility"></span> <?php _e( 'View Options', 'inr99-live-class-connector' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_live_default_view"><?php _e( 'Default View Mode', 'inr99-live-class-connector' ); ?></label>
                            </th>
                            <td>
                                <select id="inr99_live_default_view" name="inr99_live_default_view">
                                    <option value="grid" <?php selected( 'grid', get_option( 'inr99_live_default_view', 'grid' ) ); ?>>
                                        <?php _e( 'Grid View', 'inr99-live-class-connector' ); ?>
                                    </option>
                                    <option value="list" <?php selected( 'list', get_option( 'inr99_live_default_view', 'grid' ) ); ?>>
                                        <?php _e( 'List View', 'inr99-live-class-connector' ); ?>
                                    </option>
                                </select>
                                <p class="description">
                                    <?php _e( 'Default layout for displaying live sessions.', 'inr99-live-class-connector' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="inr99_live_timezone"><?php _e( 'Timezone', 'inr99-live-class-connector' ); ?></label>
                            </th>
                            <td>
                                <?php
                                $timezone = get_option( 'inr99_live_timezone', 'Asia/Kolkata' );
                                $timezones = timezone_identifiers_list();
                                ?>
                                <select id="inr99_live_timezone" name="inr99_live_timezone">
                                    <?php foreach ( $timezones as $tz ) : ?>
                                        <option value="<?php echo esc_attr( $tz ); ?>" <?php selected( $timezone, $tz ); ?>>
                                            <?php echo esc_html( $tz ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">
                                    <?php _e( 'Timezone for displaying session times.', 'inr99-live-class-connector' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="inr99-live-card">
                    <h3><span class="dashicons dashicons-format-chat"></span> <?php _e( 'Chat Settings', 'inr99-live-class-connector' ); ?></h3>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="inr99_live_enable_chat"><?php _e( 'Enable Live Chat', 'inr99-live-class-connector' ); ?></label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox"
                                           id="inr99_live_enable_chat"
                                           name="inr99_live_enable_chat"
                                           value="yes"
                                           <?php checked( 'yes', get_option( 'inr99_live_enable_chat', 'yes' ) ); ?> />
                                    <?php _e( 'Enable live chat during sessions', 'inr99-live-class-connector' ); ?>
                                </label>
                                <p class="description">
                                    <?php _e( 'Allow users to chat during live sessions.', 'inr99-live-class-connector' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php submit_button( __( 'Save Display Settings', 'inr99-live-class-connector' ) ); ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- Shortcode Help -->
    <div class="inr99-live-card">
        <h3><span class="dashicons dashicons-editor-code"></span> <?php _e( 'Available Shortcodes', 'inr99-live-class-connector' ); ?></h3>

        <div class="shortcode-help">
            <div class="shortcode-item">
                <h4><code>[inr99_live]</code></h4>
                <p><?php _e( 'Display the live class schedule grid. Users can see upcoming sessions and join live ones.', 'inr99-live-class-connector' ); ?></p>
                <p class="attributes">
                    <strong><?php _e( 'Attributes:', 'inr99-live-class-connector' ); ?></strong>
                    <code>view</code> - 'grid' or 'list' (default: from settings)
                    <code>limit</code> - Number of sessions to show (default: 10)
                </p>
            </div>

            <div class="shortcode-item">
                <h4><code>[inr99_live_join id="session_id"]</code></h4>
                <p><?php _e( 'Display a join button for a specific session. Opens the live stream when clicked.', 'inr99-live-class-connector' ); ?></p>
                <p class="attributes">
                    <strong><?php _e( 'Required Attributes:', 'inr99-live-class-connector' ); ?></strong>
                    <code>id</code> - The session ID from INR99 Academy
                </p>
            </div>

            <div class="shortcode-item">
                <h4><code>[inr99_recordings]</code></h4>
                <p><?php _e( 'Display a library of recorded sessions that users can watch on demand.', 'inr99-live-class-connector' ); ?></p>
                <p class="attributes">
                    <strong><?php _e( 'Attributes:', 'inr99-live-class-connector' ); ?></strong>
                    <code>limit</code> - Number of recordings per page (default: 12)
                    <code>category</code> - Filter by category slug
                </p>
            </div>
        </div>
    </div>
</div>

<style>
    .inr99-live-settings .nav-tab-wrapper {
        margin-bottom: 25px;
    }

    .inr99-live-section .inr99-live-card {
        background: #fff;
        border: 1px solid #e5e5e5;
        border-radius: 8px;
        padding: 25px;
        margin-bottom: 20px;
    }

    .inr99-live-section .inr99-live-card h3 {
        margin: 0 0 20px 0;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .inr99-live-section .inr99-live-card h3 .dashicons {
        color: #0073aa;
    }

    .inr99-live-section .form-table th {
        width: 200px;
        padding: 15px 10px 15px 0;
    }

    .inr99-live-section .form-table td {
        padding: 15px 10px;
    }

    .shortcode-help {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .shortcode-item {
        padding-bottom: 20px;
        border-bottom: 1px solid #e5e5e5;
    }

    .shortcode-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .shortcode-item h4 {
        margin: 0 0 10px 0;
        font-size: 16px;
    }

    .shortcode-item h4 code {
        background: #23282d;
        color: #00d1b2;
        padding: 5px 10px;
        border-radius: 4px;
    }

    .shortcode-item p {
        margin: 0 0 10px 0;
        color: #555;
    }

    .shortcode-item .attributes {
        font-size: 12px;
        color: #666;
    }

    .shortcode-item .attributes code {
        background: #f0f0f1;
        padding: 2px 6px;
        border-radius: 3px;
        margin: 0 5px;
    }
</style>
