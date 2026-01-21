<?php
/**
 * INR99 Courses Shortcode
 * 
 * Renders course listing on frontend with grid layout and filtering.
 * 
 * @package INR99LMS
 * @subpackage Shortcodes
 */

namespace INR99LMS\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Shortcode_Courses {
    
    const SHORTCODE = 'inr99_courses';
    
    /**
     * Default number of courses per page
     */
    const DEFAULT_PER_PAGE = 12;
    
    /**
     * Render the courses shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public static function render($atts) {
        $atts = shortcode_atts([
            'category' => '',
            'limit' => self::DEFAULT_PER_PAGE,
            'orderby' => 'date',
            'order' => 'DESC',
            'columns' => 3,
            'show_pagination' => 'true',
            'show_filters' => 'true',
            'template' => 'default',
        ], $atts);
        
        // Enqueue required assets
        wp_enqueue_style('inr99-lms-courses');
        wp_enqueue_script('inr99-lms-courses');
        
        // Get courses from API
        $courses = self::get_courses($atts);
        
        if (is_wp_error($courses)) {
            return self::render_error($courses);
        }
        
        // Render template
        return self::render_template($courses, $atts);
    }
    
    /**
     * Get courses from API
     * 
     * @param array $atts Shortcode attributes
     * @return array|WP_Error
     */
    private static function get_courses($atts) {
        $api_client = inr99_lms_api();
        
        $params = [
            'limit' => intval($atts['limit']),
            'offset' => max(0, intval($_GET['course_offset'] ?? 0)),
            'orderby' => sanitize_sql_orderby($atts['orderby']),
            'order' => strtoupper($atts['order']) === 'ASC' ? 'ASC' : 'DESC',
            'site_id' => get_option('inr99_lms_site_id', ''),
        ];
        
        if (!empty($atts['category'])) {
            $params['category'] = sanitize_text_field($atts['category']);
        }
        
        return $api_client->get_courses($params);
    }
    
    /**
     * Render error message
     * 
     * @param WP_Error $error
     * @return string
     */
    private static function render_error($error) {
        ob_start();
        ?>
        <div class="inr99-lms-error">
            <p><?php echo esc_html($error->get_error_message()); ?></p>
            <?php if (current_user_can('manage_options')): ?>
                <p class="debug-info">
                    <?php printf(
                        __('Error code: %s', 'inr99-lms'),
                        esc_html($error->get_error_code())
                    ); ?>
                </p>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render course template
     * 
     * @param array $courses Course data
     * @param array $atts Shortcode attributes
     * @return string
     */
    private static function render_template($courses, $atts) {
        $columns = min(6, max(1, intval($atts['columns'])));
        $wrapper_class = 'inr99-lms-courses inr99-lms-courses-grid inr99-lms-columns-' . $columns;
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($wrapper_class); ?>">
            <?php if ($atts['show_filters'] === 'true'): ?>
                <?php self::render_filters(); ?>
            <?php endif; ?>
            
            <div class="inr99-lms-courses-container" data-orderby="<?php echo esc_attr($atts['orderby']); ?>">
                <?php if (empty($courses['data'])): ?>
                    <div class="inr99-lms-no-courses">
                        <p><?php _e('No courses available at the moment.', 'inr99-lms'); ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($courses['data'] as $course): ?>
                        <?php self::render_course_card($course); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <?php if ($atts['show_pagination'] === 'true' && !empty($courses['total'])): ?>
                <?php self::render_pagination($courses, $atts); ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render course card
     * 
     * @param array $course Course data
     */
    private static function render_course_card($course) {
        $thumbnail = inr99_lms_get_course_thumbnail($course);
        $price = $course['price'] ?? 0;
        $is_free = $price == 0;
        
        ?>
        <article class="inr99-lms-course-card">
            <div class="course-thumbnail">
                <a href="<?php echo esc_url(self::get_course_url($course)); ?>">
                    <img src="<?php echo esc_url($thumbnail); ?>" 
                         alt="<?php echo esc_attr($course['title'] ?? __('Course thumbnail', 'inr99-lms')); ?>"
                         loading="lazy" />
                    <?php if ($is_free): ?>
                        <span class="course-badge free"><?php _e('FREE', 'inr99-lms'); ?></span>
                    <?php elseif (!empty($course['discount_price'])): ?>
                        <span class="course-badge sale"><?php _e('SALE', 'inr99-lms'); ?></span>
                    <?php endif; ?>
                </a>
            </div>
            
            <div class="course-content">
                <?php if (!empty($course['category'])): ?>
                    <span class="course-category"><?php echo esc_html($course['category']); ?></span>
                <?php endif; ?>
                
                <h3 class="course-title">
                    <a href="<?php echo esc_url(self::get_course_url($course)); ?>">
                        <?php echo esc_html($course['title'] ?? __('Untitled Course', 'inr99-lms')); ?>
                    </a>
                </h3>
                
                <div class="course-meta">
                    <?php if (!empty($course['duration'])): ?>
                        <span class="course-duration">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            <?php echo esc_html(inr99_lms_format_duration($course['duration'])); ?>
                        </span>
                    <?php endif; ?>
                    
                    <?php if (!empty($course['lessons_count'])): ?>
                        <span class="course-lessons">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                            </svg>
                            <?php echo esc_html($course['lessons_count']); ?> <?php _e('lessons', 'inr99-lms'); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="course-footer">
                    <div class="course-price">
                        <?php if ($is_free): ?>
                            <span class="price"><?php _e('Free', 'inr99-lms'); ?></span>
                        <?php else: ?>
                            <span class="price"><?php echo esc_html(inr99_lms_format_price($price)); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <a href="<?php echo esc_url(self::get_course_url($course)); ?>" class="course-button">
                        <?php _e('View Course', 'inr99-lms'); ?>
                    </a>
                </div>
            </div>
        </article>
        <?php
    }
    
    /**
     * Render course filters
     */
    private static function render_filters() {
        ob_start();
        ?>
        <div class="inr99-lms-filters">
            <div class="filter-search">
                <input type="text" id="course-search" 
                       placeholder="<?php _e('Search courses...', 'inr99-lms'); ?>" />
            </div>
            
            <div class="filter-categories">
                <select id="course-category">
                    <option value=""><?php _e('All Categories', 'inr99-lms'); ?></option>
                </select>
            </div>
            
            <div class="filter-sort">
                <select id="course-sort">
                    <option value="date-desc"><?php _e('Newest First', 'inr99-lms'); ?></option>
                    <option value="date-asc"><?php _e('Oldest First', 'inr99-lms'); ?></option>
                    <option value="price-asc"><?php _e('Price: Low to High', 'inr99-lms'); ?></option>
                    <option value="price-desc"><?php _e('Price: High to Low', 'inr99-lms'); ?></option>
                </select>
            </div>
        </div>
        <?php
        echo ob_get_clean();
    }
    
    /**
     * Render pagination
     * 
     * @param array $courses Course data
     * @param array $atts Shortcode attributes
     */
    private static function render_pagination($courses, $atts) {
        $current_page = max(1, intval($_GET['course_offset'] ?? 0) / intval($atts['limit'])) + 1;
        $total_pages = ceil($courses['total'] / intval($atts['limit']));
        
        if ($total_pages <= 1) {
            return;
        }
        
        ob_start();
        ?>
        <nav class="inr99-lms-pagination" role="navigation">
            <?php if ($current_page > 1): ?>
                <a href="<?php echo esc_url(self::get_pagination_url($current_page - 1)); ?>" 
                   class="prev page-numbers">
                    &larr; <?php _e('Previous', 'inr99-lms'); ?>
                </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i === $current_page): ?>
                    <span class="page-numbers current"><?php echo esc_html($i); ?></span>
                <?php else: ?>
                    <a href="<?php echo esc_url(self::get_pagination_url($i)); ?>" 
                       class="page-numbers"><?php echo esc_html($i); ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($current_page < $total_pages): ?>
                <a href="<?php echo esc_url(self::get_pagination_url($current_page + 1)); ?>" 
                   class="next page-numbers">
                    <?php _e('Next', 'inr99-lms'); ?> &rarr;
                </a>
            <?php endif; ?>
        </nav>
        <?php
        echo ob_get_clean();
    }
    
    /**
     * Get course detail URL
     * 
     * @param array $course Course data
     * @return string
     */
    private static function get_course_url($course) {
        // Check if custom course page is set
        $course_page = get_option('inr99_lms_course_page', '');
        
        if (!empty($course_page)) {
            return add_query_arg('course_id', $course['id'], get_permalink($course_page));
        }
        
        // Use shortcode with ID
        return add_query_arg('course_id', $course['id']);
    }
    
    /**
     * Get pagination URL
     * 
     * @param int $page Page number
     * @return string
     */
    private static function get_pagination_url($page) {
        $offset = ($page - 1) * intval($_GET['limit'] ?? self::DEFAULT_PER_PAGE);
        return add_query_arg('course_offset', $offset);
    }
}
