<?php
/**
 * INR99 LMS - Shortcode: User Certificates
 * [inr99_certificates]
 */

namespace INR99\LMSConnector\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Shortcode_Certificates
 * 
 * Displays user's earned certificates and allows download/view
 */
class Shortcode_Certificates {

    /**
     * API Client instance
     */
    private $api_client;

    /**
     * Cache Manager instance
     */
    private $cache_manager;

    /**
     * Auth Bridge instance
     */
    private $auth_bridge;

    /**
     * Constructor
     */
    public function __construct($api_client, $cache_manager, $auth_bridge) {
        $this->api_client = $api_client;
        $this->cache_manager = $cache_manager;
        $this->auth_bridge = $auth_bridge;
    }

    /**
     * Initialize shortcode
     */
    public function init() {
        add_shortcode('inr99_certificates', [$this, 'render_shortcode']);
    }

    /**
     * Render the certificates shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts([
            'layout' => 'grid', // grid, list, compact
            'limit' => 12,
            'show_expired' => 'false',
            'show_download' => 'true',
            'show_preview' => 'true',
        ], $atts);

        // Check if user is logged in
        if (!$this->auth_bridge->is_logged_in()) {
            return $this->render_login_required();
        }

        // Get user certificates
        $certificates = $this->get_user_certificates($atts['limit'], $atts['show_expired'] === 'true');

        if (is_wp_error($certificates)) {
            return '<div class="inr99-error">' . esc_html($certificates->get_error_message()) . '</div>';
        }

        if (empty($certificates)) {
            return $this->render_no_certificates();
        }

        // Render based on layout
        return $this->render_layout($certificates, $atts);
    }

    /**
     * Render login required message
     */
    private function render_login_required() {
        ob_start();
        ?>
        <div class="inr99-certificates-login-required">
            <div class="inr99-login-prompt">
                <div class="inr99-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h3><?php esc_html_e('Login Required', 'inr99-lms-connector'); ?></h3>
                <p><?php esc_html_e('Please login to view your certificates.', 'inr99-lms-connector'); ?></p>
                <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="inr99-btn inr99-btn-primary">
                    <?php esc_html_e('Login Now', 'inr99-lms-connector'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render no certificates message
     */
    private function render_no_certificates() {
        ob_start();
        ?>
        <div class="inr99-certificates-empty">
            <div class="inr99-empty-state">
                <div class="inr99-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3><?php esc_html_e('No Certificates Yet', 'inr99-lms-connector'); ?></h3>
                <p><?php esc_html_e('Complete courses to earn certificates and showcase your achievements.', 'inr99-lms-connector'); ?></p>
                <a href="<?php echo esc_url(get_permalink(get_option('inr99_courses_page_id'))); ?>" class="inr99-btn inr99-btn-secondary">
                    <?php esc_html_e('Browse Courses', 'inr99-lms-connector'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get user certificates from API
     *
     * @param int $limit Number of certificates to fetch
     * @param bool $include_expired Include expired certificates
     * @return array|\WP_Error
     */
    private function get_user_certificates($limit, $include_expired = false) {
        $user = $this->auth_bridge->get_current_user();
        if (!$user || empty($user['id'])) {
            return new \WP_Error('not_logged_in', __('User not logged in', 'inr99-lms-connector'));
        }

        $cache_key = 'inr99_certificates_' . $user['id'];
        $cached = $this->cache_manager->get($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $params = ['limit' => $limit];
        if ($include_expired) {
            $params['include_expired'] = 'true';
        }

        $response = $this->api_client->get("/users/{$user['id']}/certificates", $params);

        if (is_wp_error($response)) {
            return $response;
        }

        $this->cache_manager->set($cache_key, $response, 5 * MINUTE_IN_SECONDS);
        return $response;
    }

    /**
     * Render certificates based on layout
     *
     * @param array $certificates Certificates array
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_layout($certificates, $atts) {
        ob_start();

        switch ($atts['layout']) {
            case 'list':
                $this->render_list_layout($certificates, $atts);
                break;
            case 'compact':
                $this->render_compact_layout($certificates, $atts);
                break;
            default:
                $this->render_grid_layout($certificates, $atts);
                break;
        }

        return ob_get_clean();
    }

    /**
     * Render grid layout (default)
     */
    private function render_grid_layout($certificates, $atts) {
        ?>
        <div class="inr99-certificates inr99-certificates-grid">
            <div class="inr99-certificates-header">
                <h3><?php esc_html_e('My Certificates', 'inr99-lms-connector'); ?></h3>
                <span class="inr99-count"><?php echo count($certificates); ?> <?php esc_html_e('Certificates', 'inr99-lms-connector'); ?></span>
            </div>
            
            <div class="inr99-certificates-list">
                <?php foreach ($certificates as $cert): ?>
                    <?php $this->render_certificate_card($cert, $atts); ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render list layout
     */
    private function render_list_layout($certificates, $atts) {
        ?>
        <div class="inr99-certificates inr99-certificates-list-view">
            <table class="inr99-certificates-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Certificate', 'inr99-lms-connector'); ?></th>
                        <th><?php esc_html_e('Course', 'inr99-lms-connector'); ?></th>
                        <th><?php esc_html_e('Issued Date', 'inr99-lms-connector'); ?></th>
                        <th><?php esc_html_e('Status', 'inr99-lms-connector'); ?></th>
                        <th><?php esc_html_e('Actions', 'inr99-lms-connector'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($certificates as $cert): ?>
                        <tr>
                            <td>
                                <div class="inr99-cert-title-cell">
                                    <?php if (!empty($cert['thumbnail'])): ?>
                                        <img src="<?php echo esc_url($cert['thumbnail']); ?>" alt="" class="inr99-cert-thumb">
                                    <?php endif; ?>
                                    <span><?php echo esc_html($cert['title'] ?? ''); ?></span>
                                </div>
                            </td>
                            <td><?php echo esc_html($cert['course_name'] ?? '-'); ?></td>
                            <td><?php echo esc_html($this->format_date($cert['issued_date'] ?? null)); ?></td>
                            <td>
                                <?php $this->render_status_badge($cert['status'] ?? 'valid'); ?>
                            </td>
                            <td>
                                <div class="inr99-cert-actions">
                                    <?php if ($atts['show_preview'] === 'true'): ?>
                                        <button class="inr99-btn inr99-btn-sm inr99-btn-outline view-certificate" 
                                                data-certificate-id="<?php echo esc_attr($cert['id'] ?? ''); ?>">
                                            <?php esc_html_e('View', 'inr99-lms-connector'); ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($atts['show_download'] === 'true'): ?>
                                        <a href="<?php echo esc_url($cert['download_url'] ?? '#'); ?>" 
                                           class="inr99-btn inr99-btn-sm inr99-btn-primary" 
                                           target="_blank" rel="noopener">
                                            <?php esc_html_e('Download', 'inr99-lms-connector'); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render compact layout
     */
    private function render_compact_layout($certificates, $atts) {
        ?>
        <div class="inr99-certificates inr99-certificates-compact">
            <?php foreach ($certificates as $cert): ?>
                <div class="inr99-cert-compact-item">
                    <div class="inr99-cert-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="8" r="7"/>
                            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>
                        </svg>
                    </div>
                    <div class="inr99-cert-info">
                        <h4><?php echo esc_html($cert['title'] ?? ''); ?></h4>
                        <p><?php echo esc_html($cert['course_name'] ?? ''); ?></p>
                    </div>
                    <div class="inr99-cert-actions">
                        <?php if ($atts['show_download'] === 'true'): ?>
                            <a href="<?php echo esc_url($cert['download_url'] ?? '#'); ?>" 
                               class="inr99-btn inr99-btn-icon" 
                               title="<?php esc_attr_e('Download', 'inr99-lms-connector'); ?>" target="_blank">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Render certificate card
     *
     * @param array $cert Certificate data
     * @param array $atts Shortcode attributes
     */
    private function render_certificate_card($cert, $atts) {
        $is_expired = isset($cert['status']) && $cert['status'] === 'expired';
        $expiration_date = $cert['expiration_date'] ?? null;
        
        ?>
        <div class="inr99-certificate-card <?php echo $is_expired ? 'inr99-certificate-expired' : ''; ?>">
            <div class="inr99-certificate-preview">
                <?php if (!empty($cert['thumbnail'])): ?>
                    <img src="<?php echo esc_url($cert['thumbnail']); ?>" alt="<?php echo esc_attr($cert['title'] ?? 'Certificate'); ?>">
                <?php else: ?>
                    <div class="inr99-certificate-placeholder">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="8" r="7"/>
                            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>
                        </svg>
                    </div>
                <?php endif; ?>
                
                <?php if ($is_expired): ?>
                    <div class="inr99-certificate-badge-expired">
                        <?php esc_html_e('Expired', 'inr99-lms-connector'); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="inr99-certificate-info">
                <h4 class="inr99-certificate-title"><?php echo esc_html($cert['title'] ?? ''); ?></h4>
                <p class="inr99-certificate-course"><?php echo esc_html($cert['course_name'] ?? ''); ?></p>
                
                <div class="inr99-certificate-meta">
                    <span class="inr99-cert-date">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        <?php echo esc_html($this->format_date($cert['issued_date'] ?? null)); ?>
                    </span>
                    
                    <?php if ($expiration_date): ?>
                        <span class="inr99-cert-expiry">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <?php echo esc_html(sprintf(__('Expires: %s', 'inr99-lms-connector'), $this->format_date($expiration_date))); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="inr99-certificate-actions">
                    <?php if ($atts['show_preview'] === 'true'): ?>
                        <button class="inr99-btn inr99-btn-outline inr99-btn-sm view-certificate" 
                                data-certificate-id="<?php echo esc_attr($cert['id'] ?? ''); ?>"
                                data-certificate-title="<?php echo esc_attr($cert['title'] ?? ''); ?>"
                                data-certificate-url="<?php echo esc_url($cert['preview_url'] ?? '#'); ?>">
                            <?php esc_html_e('View Certificate', 'inr99-lms-connector'); ?>
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($atts['show_download'] === 'true' && !$is_expired): ?>
                        <a href="<?php echo esc_url($cert['download_url'] ?? '#'); ?>" 
                           class="inr99-btn inr99-btn-primary inr99-btn-sm" 
                           target="_blank" rel="noopener">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px;">
                                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                            </svg>
                            <?php esc_html_e('Download PDF', 'inr99-lms-connector'); ?>
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($is_expired && !empty($cert['renew_url'])): ?>
                        <a href="<?php echo esc_url($cert['renew_url'] ?? '#'); ?>" 
                           class="inr99-btn inr99-btn-secondary inr99-btn-sm">
                            <?php esc_html_e('Renew Certificate', 'inr99-lms-connector'); ?>
                        </a>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($cert['credential_id'])): ?>
                    <div class="inr99-certificate-credential">
                        <small><?php esc_html_e('Credential ID:', 'inr99-lms-connector'); ?> <?php echo esc_html($cert['credential_id']); ?></small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render status badge
     *
     * @param string $status Certificate status
     */
    private function render_status_badge($status) {
        $badge_class = 'inr99-status-badge';
        $badge_text = ucfirst($status);
        
        switch ($status) {
            case 'valid':
                $badge_class .= ' inr99-status-valid';
                break;
            case 'expired':
                $badge_class .= ' inr99-status-expired';
                break;
            case 'revoked':
                $badge_class .= ' inr99-status-revoked';
                break;
        }
        
        echo '<span class="' . esc_attr($badge_class) . '">' . esc_html($badge_text) . '</span>';
    }

    /**
     * Format date for display
     *
     * @param string|null $date Date string
     * @return string Formatted date
     */
    private function format_date($date) {
        if (empty($date)) {
            return '-';
        }
        
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return $date;
        }
        
        return date_i18n(get_option('date_format'), $timestamp);
    }
}
