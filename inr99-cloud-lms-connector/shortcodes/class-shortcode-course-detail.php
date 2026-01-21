<?php
/**
 * INR99 Course Detail Shortcode
 * 
 * @package INR99LMS
 * @subpackage Shortcodes
 */

namespace INR99LMS\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Shortcode_Course_Detail {
    
    const SHORTCODE = 'inr99_course';
    
    /**
     * Render the course detail shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public static function render($atts) {
        $atts = shortcode_atts([
            'id' => 0,
            'show_enroll' => 'true',
            'show_syllabus' => 'true',
        ], $atts);
        
        // Get course ID from attribute or query param
        $course_id = intval($atts['id']);
        if (!$course_id) {
            $course_id = intval($_GET['course_id'] ?? 0);
        }
        
        if (!$course_id) {
            return '<p class="inr99-lms-error">' . __('No course specified', 'inr99-lms') . '</p>';
        }
        
        // Get course data from API
        $api_client = inr99_lms_api();
        $course = $api_client->get_course_detail($course_id);
        
        if (is_wp_error($course)) {
            return '<p class="inr99-lms-error">' . esc_html($course->get_error_message()) . '</p>';
        }
        
        wp_enqueue_style('inr99-lms-course-detail');
        
        ob_start();
        ?>
        <div class="inr99-lms-course-detail">
            <div class="course-header">
                <div class="course-thumbnail">
                    <img src="<?php echo esc_url(inr99_lms_get_course_thumbnail($course)); ?>" 
                         alt="<?php echo esc_attr($course['title']); ?>">
                </div>
                
                <div class="course-info">
                    <?php if (!empty($course['category'])): ?>
                        <span class="course-category"><?php echo esc_html($course['category']); ?></span>
                    <?php endif; ?>
                    
                    <h1 class="course-title"><?php echo esc_html($course['title']); ?></h1>
                    
                    <?php if (!empty($course['instructor'])): ?>
                        <p class="course-instructor">
                            <?php _e('By', 'inr99-lms'); ?> 
                            <strong><?php echo esc_html($course['instructor']['name']); ?></strong>
                        </p>
                    <?php endif; ?>
                    
                    <div class="course-meta">
                        <?php if (!empty($course['duration'])): ?>
                            <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="12 6 12 12 16 14"/>
                                </svg>
                                <?php echo esc_html(inr99_lms_format_duration($course['duration'])); ?>
                            </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($course['lessons_count'])): ?>
                            <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                </svg>
                                <?php echo esc_html($course['lessons_count']); ?> <?php _e('Lessons', 'inr99-lms'); ?>
                            </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($course['students_count'])): ?>
                            <span class="meta-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                <?php echo esc_html(number_format($course['students_count'])); ?> <?php _e('Students', 'inr99-lms'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($atts['show_enroll'] === 'true'): ?>
                        <div class="course-enroll">
                            <?php self::render_enroll_section($course); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="course-body">
                <div class="course-description">
                    <h2><?php _e('About This Course', 'inr99-lms'); ?></h2>
                    <?php echo wp_kses_post($course['description'] ?? ''); ?>
                </div>
                
                <?php if ($atts['show_syllabus'] === 'true' && !empty($course['syllabus'])): ?>
                <div class="course-syllabus">
                    <h2><?php _e('Course Content', 'inr99-lms'); ?></h2>
                    <div class="syllabus-modules">
                        <?php foreach ($course['syllabus'] as $module): ?>
                            <div class="module">
                                <h3 class="module-title"><?php echo esc_html($module['title']); ?></h3>
                                <ul class="module-lessons">
                                    <?php foreach ($module['lessons'] ?? [] as $lesson): ?>
                                        <li class="lesson-item">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polygon points="5 3 19 12 5 21 5 3"/>
                                            </svg>
                                            <span class="lesson-title"><?php echo esc_html($lesson['title']); ?></span>
                                            <?php if (!empty($lesson['duration'])): ?>
                                                <span class="lesson-duration"><?php echo esc_html(inr99_lms_format_duration($lesson['duration'])); ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render enrollment section
     * 
     * @param array $course Course data
     */
    private static function render_enroll_section($course) {
        $is_enrolled = false;
        $has_access = false;
        
        if (is_user_logged_in()) {
            // Check enrollment status
            $enrolled_courses = get_user_meta(get_current_user_id(), 'inr99_enrolled_courses', true);
            $is_enrolled = is_array($enrolled_courses) && in_array($course['id'], $enrolled_courses);
            
            // Check subscription access
            $has_access = inr99_lms_has_subscription();
        }
        
        $price = $course['price'] ?? 0;
        $is_free = $price == 0;
        
        ob_start();
        ?>
        <div class="enroll-section">
            <?php if ($is_enrolled): ?>
                <a href="#" class="btn-continue">
                    <?php _e('Continue Learning', 'inr99-lms'); ?>
                </a>
            <?php elseif ($is_free): ?>
                <button type="button" class="btn-enroll free" data-course-id="<?php echo esc_attr($course['id']); ?>">
                    <?php _e('Enroll for Free', 'inr99-lms'); ?>
                </button>
            <?php elseif (!$has_access): ?>
                <div class="price-box">
                    <span class="price"><?php echo esc_html(inr99_lms_format_price($price)); ?></span>
                </div>
                <a href="#" class="btn-enroll" data-course-id="<?php echo esc_attr($course['id']); ?>">
                    <?php _e('Enroll Now', 'inr99-lms'); ?>
                </a>
                <p class="enroll-note"><?php _e('or subscribe to access all courses', 'inr99-lms'); ?></p>
            <?php else: ?>
                <button type="button" class="btn-enroll" data-course-id="<?php echo esc_attr($course['id']); ?>">
                    <?php _e('Enroll Now', 'inr99-lms'); ?>
                </button>
            <?php endif; ?>
        </div>
        <?php
        echo ob_get_clean();
    }
}
