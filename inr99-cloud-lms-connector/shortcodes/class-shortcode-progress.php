<?php
/**
 * INR99 LMS - Shortcode: User Progress
 * [inr99_progress course_id="123"]
 */

namespace INR99\LMSConnector\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Shortcode_Progress
 * 
 * Displays user's learning progress for courses
 */
class Shortcode_Progress {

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
        add_shortcode('inr99_progress', [$this, 'render_shortcode']);
    }

    /**
     * Render the progress shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts([
            'course_id' => null,
            'user_id' => null,
            'layout' => 'default', // default, compact, detailed, circular
            'show_lessons' => 'true',
            'show_quizzes' => 'true',
            'show_assignments' => 'true',
            'show_time' => 'true',
        ], $atts);

        // Check if user is logged in
        if (!$this->auth_bridge->is_logged_in()) {
            return $this->render_login_required();
        }

        // Determine which user to show progress for
        $target_user_id = !empty($atts['user_id']) ? intval($atts['user_id']) : null;
        $current_user = $this->auth_bridge->get_current_user();
        
        if (!$current_user) {
            return $this->render_login_required();
        }

        // If course_id is specified, show progress for specific course
        if (!empty($atts['course_id'])) {
            $progress = $this->get_course_progress($current_user['id'], intval($atts['course_id']));
            
            if (is_wp_error($progress)) {
                return '<div class="inr99-error">' . esc_html($progress->get_error_message()) . '</div>';
            }
            
            if (empty($progress)) {
                return $this->render_not_enrolled();
            }
            
            return $this->render_course_progress($progress, $atts);
        }

        // Show all courses progress
        $all_progress = $this->get_all_courses_progress($current_user['id']);

        if (is_wp_error($all_progress)) {
            return '<div class="inr99-error">' . esc_html($all_progress->get_error_message()) . '</div>';
        }

        if (empty($all_progress)) {
            return $this->render_not_enrolled();
        }

        return $this->render_all_courses_progress($all_progress, $atts);
    }

    /**
     * Render login required message
     */
    private function render_login_required() {
        ob_start();
        ?>
        <div class="inr99-progress-login-required">
            <div class="inr99-login-prompt">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <h3><?php esc_html_e('Login Required', 'inr99-lms-connector'); ?></h3>
                <p><?php esc_html_e('Please login to view your learning progress.', 'inr99-lms-connector'); ?></p>
                <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="inr99-btn inr99-btn-primary">
                    <?php esc_html_e('Login Now', 'inr99-lms-connector'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render not enrolled message
     */
    private function render_not_enrolled() {
        ob_start();
        ?>
        <div class="inr99-progress-not-enrolled">
            <div class="inr99-empty-state">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <h3><?php esc_html_e('No Enrolled Courses', 'inr99-lms-connector'); ?></h3>
                <p><?php esc_html_e('You are not enrolled in any course yet.', 'inr99-lms-connector'); ?></p>
                <a href="<?php echo esc_url(get_permalink(get_option('inr99_courses_page_id'))); ?>" class="inr99-btn inr99-btn-secondary">
                    <?php esc_html_e('Browse Courses', 'inr99-lms-connector'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get progress for specific course
     *
     * @param int $user_id User ID
     * @param int $course_id Course ID
     * @return array|\WP_Error
     */
    private function get_course_progress($user_id, $course_id) {
        $cache_key = 'inr99_progress_' . $user_id . '_' . $course_id;
        $cached = $this->cache_manager->get($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $response = $this->api_client->get("/users/{$user_id}/courses/{$course_id}/progress");

        if (is_wp_error($response)) {
            return $response;
        }

        $this->cache_manager->set($cache_key, $response, MINUTE_IN_SECONDS);
        return $response;
    }

    /**
     * Get progress for all courses
     *
     * @param int $user_id User ID
     * @return array|\WP_Error
     */
    private function get_all_courses_progress($user_id) {
        $cache_key = 'inr99_all_progress_' . $user_id;
        $cached = $this->cache_manager->get($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $response = $this->api_client->get("/users/{$user_id}/progress");

        if (is_wp_error($response)) {
            return $response;
        }

        $this->cache_manager->set($cache_key, $response, MINUTE_IN_SECONDS);
        return $response;
    }

    /**
     * Render progress for single course
     *
     * @param array $progress Progress data
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_course_progress($progress, $atts) {
        $layout = $atts['layout'];
        
        switch ($layout) {
            case 'circular':
                return $this->render_circular_progress($progress, $atts);
            case 'compact':
                return $this->render_compact_progress($progress, $atts);
            case 'detailed':
                return $this->render_detailed_progress($progress, $atts);
            default:
                return $this->render_default_progress($progress, $atts);
        }
    }

    /**
     * Render default progress layout
     */
    private function render_default_progress($progress, $atts) {
        $percentage = intval($progress['percentage'] ?? 0);
        $lessons_completed = intval($progress['lessons_completed'] ?? 0);
        $total_lessons = intval($progress['total_lessons'] ?? 0);
        $status = $progress['status'] ?? 'in_progress';
        
        ?>
        <div class="inr99-progress inr99-progress-default">
            <div class="inr99-progress-header">
                <h3><?php echo esc_html($progress['course_title'] ?? __('Course Progress', 'inr99-lms-connector')); ?></h3>
                <span class="inr99-progress-status inr99-status-<?php echo esc_attr($status); ?>">
                    <?php echo esc_html(ucfirst(str_replace('_', ' ', $status))); ?>
                </span>
            </div>
            
            <div class="inr99-progress-bar-container">
                <div class="inr99-progress-bar" style="width: <?php echo esc_attr($percentage); ?>%">
                    <span class="inr99-progress-percentage"><?php echo esc_html($percentage); ?>%</span>
                </div>
            </div>
            
            <div class="inr99-progress-stats">
                <div class="inr99-stat-item">
                    <span class="inr99-stat-value"><?php echo esc_html($lessons_completed); ?></span>
                    <span class="inr99-stat-label"><?php esc_html_e('Completed', 'inr99-lms-connector'); ?></span>
                </div>
                <div class="inr99-stat-item">
                    <span class="inr99-stat-value"><?php echo esc_html($total_lessons - $lessons_completed); ?></span>
                    <span class="inr99-stat-label"><?php esc_html_e('Remaining', 'inr99-lms-connector'); ?></span>
                </div>
                <div class="inr99-stat-item">
                    <span class="inr99-stat-value"><?php echo esc_html($total_lessons); ?></span>
                    <span class="inr99-stat-label"><?php esc_html_e('Total Lessons', 'inr99-lms-connector'); ?></span>
                </div>
            </div>
            
            <?php if ($atts['show_time'] === 'true' && !empty($progress['time_spent'])): ?>
                <div class="inr99-progress-time">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <span><?php echo esc_html(sprintf(__('Time Spent: %s', 'inr99-lms-connector'), $this->format_time($progress['time_spent']))); ?></span>
                </div>
            <?php endif; ?>
            
            <a href="<?php echo esc_url($progress['continue_url'] ?? '#'); ?>" class="inr99-btn inr99-btn-primary inr99-btn-block">
                <?php if ($percentage >= 100): ?>
                    <?php esc_html_e('Review Course', 'inr99-lms-connector'); ?>
                <?php else: ?>
                    <?php esc_html_e('Continue Learning', 'inr99-lms-connector'); ?>
                <?php endif; ?>
            </a>
        </div>
        <?php
    }

    /**
     * Render compact progress layout
     */
    private function render_compact_progress($progress, $atts) {
        $percentage = intval($progress['percentage'] ?? 0);
        
        ?>
        <div class="inr99-progress inr99-progress-compact">
            <div class="inr99-progress-minimal">
                <div class="inr99-progress-info">
                    <h4><?php echo esc_html($progress['course_title'] ?? ''); ?></h4>
                    <span class="inr99-progress-text"><?php echo esc_html($percentage); ?>% <?php esc_html_e('Complete', 'inr99-lms-connector'); ?></span>
                </div>
                <div class="inr99-progress-bar-mini">
                    <div class="inr99-progress-fill" style="width: <?php echo esc_attr($percentage); ?>%"></div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render detailed progress layout
     */
    private function render_detailed_progress($progress, $atts) {
        $percentage = intval($progress['percentage'] ?? 0);
        $course_data = $progress['course'] ?? [];
        $modules = $progress['modules'] ?? [];
        
        ?>
        <div class="inr99-progress inr99-progress-detailed">
            <div class="inr99-progress-overview">
                <div class="inr99-progress-circle">
                    <svg viewBox="0 0 36 36" class="inr99-circular-chart">
                        <path class="inr99-circle-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                        <path class="inr99-circle" stroke-dasharray="<?php echo esc_attr($percentage . ', 100'); ?>" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                        <text x="18" y="20.35" class="inr99-percentage"><?php echo esc_html($percentage); ?>%</text>
                    </svg>
                </div>
                
                <div class="inr99-progress-details">
                    <h3><?php echo esc_html($progress['course_title'] ?? ''); ?></h3>
                    <p><?php echo esc_html($progress['course_description'] ?? ''); ?></p>
                    
                    <div class="inr99-progress-metrics">
                        <div class="inr99-metric">
                            <span class="inr99-metric-value"><?php echo esc_html($progress['lessons_completed'] ?? 0); ?></span>
                            <span class="inr99-metric-label"><?php esc_html_e('Lessons Completed', 'inr99-lms-connector'); ?></span>
                        </div>
                        <div class="inr99-metric">
                            <span class="inr99-metric-value"><?php echo esc_html($progress['quizzes_passed'] ?? 0); ?></span>
                            <span class="inr99-metric-label"><?php esc_html_e('Quizzes Passed', 'inr99-lms-connector'); ?></span>
                        </div>
                        <div class="inr99-metric">
                            <span class="inr99-metric-value"><?php echo esc_html($progress['assignments_completed'] ?? 0); ?></span>
                            <span class="inr99-metric-label"><?php esc_html_e('Assignments Done', 'inr99-lms-connector'); ?></span>
                        </div>
                    </div>
                    
                    <?php if ($atts['show_time'] === 'true' && !empty($progress['time_spent'])): ?>
                        <div class="inr99-time-spent">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <span><?php echo esc_html(sprintf(__('Total Time: %s', 'inr99-lms-connector'), $this->format_time($progress['time_spent']))); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($atts['show_lessons'] === 'true' && !empty($modules)): ?>
                <div class="inr99-modules-progress">
                    <h4><?php esc_html_e('Modules Progress', 'inr99-lms-connector'); ?></h4>
                    <?php foreach ($modules as $module): ?>
                        <div class="inr99-module-progress">
                            <div class="inr99-module-header">
                                <span class="inr99-module-title"><?php echo esc_html($module['title'] ?? ''); ?></span>
                                <span class="inr99-module-percentage"><?php echo esc_html($module['percentage'] ?? 0); ?>%</span>
                            </div>
                            <div class="inr99-module-bar">
                                <div class="inr99-module-fill" style="width: <?php echo esc_attr($module['percentage'] ?? 0); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <a href="<?php echo esc_url($progress['continue_url'] ?? '#'); ?>" class="inr99-btn inr99-btn-primary">
                <?php esc_html_e('Continue Learning', 'inr99-lms-connector'); ?>
            </a>
        </div>
        <?php
    }

    /**
     * Render circular progress layout
     */
    private function render_circular_progress($progress, $atts) {
        $percentage = intval($progress['percentage'] ?? 0);
        
        ?>
        <div class="inr99-progress inr99-progress-circular">
            <div class="inr99-circular-container">
                <svg viewBox="0 0 120 120" class="inr99-circular-chart">
                    <circle class="inr99-circular-bg" cx="60" cy="60" r="54"/>
                    <circle class="inr99-circular-fill" cx="60" cy="60" r="54"
                            stroke-dasharray="<?php echo esc_attr(339.292 * $percentage / 100); ?> 339.292"
                            transform="rotate(-90 60 60)"/>
                </svg>
                <div class="inr99-circular-content">
                    <span class="inr99-circular-value"><?php echo esc_html($percentage); ?>%</span>
                    <span class="inr99-circular-label"><?php esc_html_e('Complete', 'inr99-lms-connector'); ?></span>
                </div>
            </div>
            <div class="inr99-circular-info">
                <h3><?php echo esc_html($progress['course_title'] ?? ''); ?></h3>
                <p><?php echo esc_html(sprintf(__('%d of %d lessons completed', 'inr99-lms-connector'), 
                    $progress['lessons_completed'] ?? 0, 
                    $progress['total_lessons'] ?? 0)); ?></p>
            </div>
        </div>
        <?php
    }

    /**
     * Render all courses progress
     */
    private function render_all_courses_progress($all_progress, $atts) {
        $completed = array_filter($all_progress, function($p) {
            return ($p['percentage'] ?? 0) >= 100;
        });
        
        $in_progress = array_filter($all_progress, function($p) {
            return ($p['percentage'] ?? 0) < 100;
        });
        
        ?>
        <div class="inr99-progress-all">
            <div class="inr99-progress-summary">
                <div class="inr99-summary-card">
                    <span class="inr99-summary-value"><?php echo count($all_progress); ?></span>
                    <span class="inr99-summary-label"><?php esc_html_e('Enrolled Courses', 'inr99-lms-connector'); ?></span>
                </div>
                <div class="inr99-summary-card">
                    <span class="inr99-summary-value"><?php echo count($completed); ?></span>
                    <span class="inr99-summary-label"><?php esc_html_e('Completed', 'inr99-lms-connector'); ?></span>
                </div>
                <div class="inr99-summary-card">
                    <span class="inr99-summary-value"><?php echo count($in_progress); ?></span>
                    <span class="inr99-summary-label"><?php esc_html_e('In Progress', 'inr99-lms-connector'); ?></span>
                </div>
            </div>
            
            <div class="inr99-courses-progress-list">
                <?php foreach ($all_progress as $progress): ?>
                    <div class="inr99-course-progress-item">
                        <div class="inr99-course-info">
                            <h4><?php echo esc_html($progress['course_title'] ?? ''); ?></h4>
                            <span class="inr99-course-status"><?php echo esc_html($progress['status'] ?? ''); ?></span>
                        </div>
                        <div class="inr99-course-bar">
                            <div class="inr99-course-progress-fill" style="width: <?php echo esc_attr($progress['percentage'] ?? 0); ?>%"></div>
                        </div>
                        <div class="inr99-course-percentage"><?php echo esc_html($progress['percentage'] ?? 0); ?>%</div>
                        <a href="<?php echo esc_url($progress['course_url'] ?? '#'); ?>" class="inr99-btn inr99-btn-sm">
                            <?php esc_html_e('View', 'inr99-lms-connector'); ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Format time spent
     *
     * @param string $time Time string (e.g., "3600" for seconds or "1h 30m")
     * @return string Formatted time
     */
    private function format_time($time) {
        if (is_numeric($time)) {
            // Assume seconds
            $seconds = intval($time);
            
            if ($seconds < 60) {
                return sprintf(_n('%d second', '%d seconds', $seconds, 'inr99-lms-connector'), $seconds);
            }
            
            $minutes = floor($seconds / 60);
            if ($minutes < 60) {
                return sprintf(_n('%d minute', '%d minutes', $minutes, 'inr99-lms-connector'), $minutes);
            }
            
            $hours = floor($minutes / 60);
            $remaining_minutes = $minutes % 60;
            
            if ($remaining_minutes === 0) {
                return sprintf(_n('%d hour', '%d hours', $hours, 'inr99-lms-connector'), $hours);
            }
            
            return sprintf(
                __('%1$d h %2$d min', 'inr99-lms-connector'),
                $hours,
                $remaining_minutes
            );
        }
        
        return $time;
    }
}
