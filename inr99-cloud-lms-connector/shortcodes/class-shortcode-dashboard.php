<?php
/**
 * INR99 Dashboard Shortcode
 * 
 * @package INR99LMS
 * @subpackage Shortcodes
 */

namespace INR99LMS\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Shortcode_Dashboard {
    
    const SHORTCODE = 'inr99_dashboard';
    
    /**
     * Render the student dashboard
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public static function render($atts) {
        $atts = shortcode_atts([
            'show_courses' => 'true',
            'show_progress' => 'true',
            'show_certificates' => 'true',
            'show_subscription' => 'true',
            'columns' => 2,
        ], $atts);
        
        // Check authentication
        if (!is_user_logged_in()) {
            return self::render_login_prompt();
        }
        
        wp_enqueue_style('inr99-lms-dashboard');
        wp_enqueue_script('inr99-lms-dashboard');
        
        // Get dashboard data
        $api_client = inr99_lms_api();
        $dashboard = $api_client->get_dashboard();
        
        if (is_wp_error($dashboard)) {
            return '<div class="inr99-lms-error">' . esc_html($dashboard->get_error_message()) . '</div>';
        }
        
        $user = wp_get_current_user();
        
        ob_start();
        ?>
        <div class="inr99-lms-dashboard">
            <header class="dashboard-header">
                <div class="user-greeting">
                    <h2><?php printf(__('Welcome back, %s!', 'inr99-lms'), esc_html($user->display_name)); ?></h2>
                </div>
                <div class="header-actions">
                    <a href="<?php echo esc_url(home_url('/courses')); ?>" class="btn-browse">
                        <?php _e('Browse Courses', 'inr99-lms'); ?>
                    </a>
                </div>
            </header>
            
            <?php if ($atts['show_progress'] === 'true'): ?>
            <section class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html($dashboard['enrolled_count'] ?? 0); ?></span>
                        <span class="stat-label"><?php _e('Enrolled Courses', 'inr99-lms'); ?></span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html($dashboard['completed_count'] ?? 0); ?></span>
                        <span class="stat-label"><?php _e('Completed', 'inr99-lms'); ?></span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html($dashboard['hours_watched'] ?? 0); ?></span>
                        <span class="stat-label"><?php _e('Hours Learned', 'inr99-lms'); ?></span>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="8" r="7"/>
                            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <span class="stat-value"><?php echo esc_html($dashboard['certificates_count'] ?? 0); ?></span>
                        <span class="stat-label"><?php _e('Certificates', 'inr99-lms'); ?></span>
                    </div>
                </div>
            </section>
            <?php endif; ?>
            
            <?php if ($atts['show_courses'] === 'true' && !empty($dashboard['continue_learning'])): ?>
            <section class="dashboard-section continue-learning">
                <h3 class="section-title">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="5 3 19 12 5 21 5 3"/>
                    </svg>
                    <?php _e('Continue Learning', 'inr99-lms'); ?>
                </h3>
                
                <div class="courses-grid inr99-lms-columns-<?php echo esc_attr($atts['columns']); ?>">
                    <?php foreach ($dashboard['continue_learning'] as $course): ?>
                        <?php self::render_course_progress_card($course); ?>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
            
            <?php if ($atts['show_subscription'] === 'true'): ?>
            <section class="dashboard-section subscription-status">
                <h3 class="section-title">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                    <?php _e('Your Subscription', 'inr99-lms'); ?>
                </h3>
                
                <?php if (!empty($dashboard['subscription'])): ?>
                    <div class="subscription-card">
                        <div class="plan-badge"><?php echo esc_html($dashboard['subscription']['plan_name'] ?? ''); ?></div>
                        <span class="status-badge"><?php echo esc_html(ucfirst($dashboard['subscription']['status'] ?? '')); ?></span>
                    </div>
                <?php else: ?>
                    <div class="subscription-card no-subscription">
                        <p><?php _e('No active subscription', 'inr99-lms'); ?></p>
                        <a href="#" class="btn-subscribe"><?php _e('View Plans', 'inr99-lms'); ?></a>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render course progress card
     */
    private static function render_course_progress_card($course) {
        $progress = $course['progress'] ?? 0;
        $course_url = add_query_arg('course_id', $course['id'], get_permalink());
        
        ?>
        <article class="course-progress-card">
            <div class="course-thumbnail">
                <a href="<?php echo esc_url($course_url); ?>">
                    <img src="<?php echo esc_url(inr99_lms_get_course_thumbnail($course)); ?>" alt="<?php echo esc_attr($course['title']); ?>">
                </a>
            </div>
            
            <div class="course-content">
                <h4 class="course-title">
                    <a href="<?php echo esc_url($course_url); ?>">
                        <?php echo esc_html($course['title']); ?>
                    </a>
                </h4>
                
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo esc_attr($progress); ?>%"></div>
                    </div>
                    <span class="progress-text"><?php echo esc_html($progress); ?>%</span>
                </div>
                
                <a href="<?php echo esc_url($course_url); ?>" class="continue-btn">
                    <?php _e('Continue Learning', 'inr99-lms'); ?>
                </a>
            </div>
        </article>
        <?php
    }
    
    /**
     * Render login prompt for unauthenticated users
     */
    private static function render_login_prompt() {
        ob_start();
        ?>
        <div class="inr99-lms-dashboard inr99-lms-auth-required">
            <div class="auth-prompt">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                <h3><?php _e('Login to Access Your Dashboard', 'inr99-lms'); ?></h3>
                <p><?php _e('View your enrolled courses, track progress, and manage your subscription.', 'inr99-lms'); ?></p>
                <div class="auth-buttons">
                    <a href="<?php echo wp_login_url(get_permalink()); ?>" class="btn-login">
                        <?php _e('Login', 'inr99-lms'); ?>
                    </a>
                    <?php if (get_option('users_can_register')): ?>
                        <a href="<?php echo wp_registration_url(); ?>" class="btn-register">
                            <?php _e('Create Account', 'inr99-lms'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
