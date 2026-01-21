<?php
/**
 * INR99 LMS - Shortcode: Instructor Profile
 * [inr99_instructor id="123"]
 */

namespace INR99\LMSConnector\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Shortcode_Instructor
 * 
 * Displays instructor profile and their courses
 */
class Shortcode_Instructor {

    /**
     * API Client instance
     */
    private $api_client;

    /**
     * Cache Manager instance
     */
    private $cache_manager;

    /**
     * Constructor
     */
    public function __construct($api_client, $cache_manager) {
        $this->api_client = $api_client;
        $this->cache_manager = $cache_manager;
    }

    /**
     * Initialize shortcode
     */
    public function init() {
        add_shortcode('inr99_instructor', [$this, 'render_shortcode']);
    }

    /**
     * Render the instructor shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts([
            'id' => null,
            'layout' => 'default', // default, compact, detailed
            'show_courses' => 'true',
            'show_bio' => 'true',
            'course_limit' => 6,
        ], $atts);

        // Validate instructor ID
        $instructor_id = intval($atts['id']);
        if (empty($instructor_id)) {
            return '<div class="inr99-error">' . esc_html__('Instructor ID is required', 'inr99-lms-connector') . '</div>';
        }

        // Get instructor data
        $instructor_data = $this->get_instructor_data($instructor_id);

        if (is_wp_error($instructor_data)) {
            return '<div class="inr99-error">' . esc_html($instructor_data->get_error_message()) . '</div>';
        }

        // Get instructor courses
        $courses = [];
        if ($atts['show_courses'] === 'true') {
            $courses = $this->get_instructor_courses($instructor_id, $atts['course_limit']);
        }

        // Render based on layout
        return $this->render_layout($instructor_data, $courses, $atts);
    }

    /**
     * Get instructor data from API
     *
     * @param int $instructor_id Instructor ID
     * @return array|\WP_Error
     */
    private function get_instructor_data($instructor_id) {
        $cache_key = 'inr99_instructor_' . $instructor_id;
        $cached = $this->cache_manager->get($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $response = $this->api_client->get("/instructors/{$instructor_id}");

        if (is_wp_error($response)) {
            return $response;
        }

        $this->cache_manager->set($cache_key, $response, HOUR_IN_SECONDS);
        return $response;
    }

    /**
     * Get instructor courses from API
     *
     * @param int $instructor_id Instructor ID
     * @param int $limit Number of courses to fetch
     * @return array
     */
    private function get_instructor_courses($instructor_id, $limit) {
        $cache_key = 'inr99_instructor_courses_' . $instructor_id . '_' . $limit;
        $cached = $this->cache_manager->get($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        $response = $this->api_client->get("/instructors/{$instructor_id}/courses", [
            'limit' => $limit,
            'status' => 'published'
        ]);

        $courses = is_wp_error($response) ? [] : $response;
        $this->cache_manager->set($cache_key, $courses, HOUR_IN_SECONDS);

        return $courses;
    }

    /**
     * Render instructor based on layout
     *
     * @param array $instructor Instructor data
     * @param array $courses Courses array
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    private function render_layout($instructor, $courses, $atts) {
        ob_start();

        switch ($atts['layout']) {
            case 'compact':
                $this->render_compact_layout($instructor, $courses, $atts);
                break;
            case 'detailed':
                $this->render_detailed_layout($instructor, $courses, $atts);
                break;
            default:
                $this->render_default_layout($instructor, $courses, $atts);
                break;
        }

        return ob_get_clean();
    }

    /**
     * Render default layout
     */
    private function render_default_layout($instructor, $courses, $atts) {
        ?>
        <div class="inr99-instructor inr99-instructor-default">
            <div class="inr99-instructor-header">
                <?php if (!empty($instructor['avatar'])): ?>
                    <img src="<?php echo esc_url($instructor['avatar']); ?>" 
                         alt="<?php echo esc_attr($instructor['name'] ?? 'Instructor'); ?>"
                         class="inr99-instructor-avatar">
                <?php endif; ?>
                
                <div class="inr99-instructor-info">
                    <h3 class="inr99-instructor-name"><?php echo esc_html($instructor['name'] ?? ''); ?></h3>
                    <?php if (!empty($instructor['title'])): ?>
                        <p class="inr99-instructor-title"><?php echo esc_html($instructor['title']); ?></p>
                    <?php endif; ?>
                    
                    <div class="inr99-instructor-stats">
                        <?php if (!empty($instructor['total_students'])): ?>
                            <span class="inr99-stat">
                                <strong><?php echo esc_html(number_format_i18n($instructor['total_students'])); ?></strong>
                                <?php esc_html_e('Students', 'inr99-lms-connector'); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($instructor['total_courses'])): ?>
                            <span class="inr99-stat">
                                <strong><?php echo esc_html(number_format_i18n($instructor['total_courses'])); ?></strong>
                                <?php esc_html_e('Courses', 'inr99-lms-connector'); ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($instructor['rating'])): ?>
                            <span class="inr99-stat">
                                <strong><?php echo esc_html(number_format($instructor['rating'], 1)); ?></strong>
                                <?php esc_html_e('Rating', 'inr99-lms-connector'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($atts['show_bio'] === 'true' && !empty($instructor['bio'])): ?>
                <div class="inr99-instructor-bio">
                    <?php echo wp_kses_post($instructor['bio']); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($courses) && $atts['show_courses'] === 'true'): ?>
                <div class="inr99-instructor-courses">
                    <h4><?php esc_html_e('Courses by this Instructor', 'inr99-lms-connector'); ?></h4>
                    <div class="inr99-courses-grid">
                        <?php foreach ($courses as $course): ?>
                            <?php $this->render_course_card($course); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render compact layout
     */
    private function render_compact_layout($instructor, $courses, $atts) {
        ?>
        <div class="inr99-instructor inr99-instructor-compact">
            <div class="inr99-instructor-minimal">
                <?php if (!empty($instructor['avatar'])): ?>
                    <img src="<?php echo esc_url($instructor['avatar']); ?>" 
                         alt="<?php echo esc_attr($instructor['name'] ?? 'Instructor'); ?>"
                         class="inr99-instructor-avatar-small">
                <?php endif; ?>
                
                <div class="inr99-instructor-basic">
                    <h4 class="inr99-instructor-name"><?php echo esc_html($instructor['name'] ?? ''); ?></h4>
                    <?php if (!empty($instructor['total_students'])): ?>
                        <span class="inr99-students-count">
                            <?php echo esc_html(sprintf(__('%d Students', 'inr99-lms-connector'), $instructor['total_students'])); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render detailed layout
     */
    private function render_detailed_layout($instructor, $courses, $atts) {
        ?>
        <div class="inr99-instructor inr99-instructor-detailed">
            <div class="inr99-instructor-profile">
                <div class="inr99-instructor-image-wrapper">
                    <?php if (!empty($instructor['avatar'])): ?>
                        <img src="<?php echo esc_url($instructor['avatar']); ?>" 
                             alt="<?php echo esc_attr($instructor['name'] ?? 'Instructor'); ?>"
                             class="inr99-instructor-avatar-large">
                    <?php endif; ?>
                </div>
                
                <div class="inr99-instructor-details">
                    <h2 class="inr99-instructor-name"><?php echo esc_html($instructor['name'] ?? ''); ?></h2>
                    
                    <?php if (!empty($instructor['title'])): ?>
                        <p class="inr99-instructor-title"><?php echo esc_html($instructor['title']); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($instructor['social_links'])): ?>
                        <div class="inr99-instructor-social">
                            <?php foreach ($instructor['social_links'] as $platform => $url): ?>
                                <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener" 
                                   class="inr99-social-<?php echo esc_attr($platform); ?>">
                                    <?php echo esc_html(ucfirst($platform)); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="inr99-instructor-stats-grid">
                        <?php if (!empty($instructor['total_students'])): ?>
                            <div class="inr99-stat-box">
                                <span class="inr99-stat-number"><?php echo esc_html(number_format_i18n($instructor['total_students'])); ?></span>
                                <span class="inr99-stat-label"><?php esc_html_e('Students', 'inr99-lms-connector'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($instructor['total_courses'])): ?>
                            <div class="inr99-stat-box">
                                <span class="inr99-stat-number"><?php echo esc_html(number_format_i18n($instructor['total_courses'])); ?></span>
                                <span class="inr99-stat-label"><?php esc_html_e('Courses', 'inr99-lms-connector'); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($instructor['rating'])): ?>
                            <div class="inr99-stat-box">
                                <span class="inr99-stat-number"><?php echo esc_html(number_format($instructor['rating'], 1)); ?></span>
                                <span class="inr99-stat-label"><?php esc_html_e('Rating', 'inr99-lms-connector'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($atts['show_bio'] === 'true' && !empty($instructor['bio'])): ?>
                        <div class="inr99-instructor-bio">
                            <h4><?php esc_html_e('About', 'inr99-lms-connector'); ?></h4>
                            <?php echo wp_kses_post($instructor['bio']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($courses) && $atts['show_courses'] === 'true'): ?>
                <div class="inr99-instructor-courses-section">
                    <h3><?php esc_html_e('Courses by', 'inr99-lms-connector'); ?> <?php echo esc_html($instructor['name'] ?? ''); ?></h3>
                    <div class="inr99-courses-grid inr99-courses-grid-large">
                        <?php foreach ($courses as $course): ?>
                            <?php $this->render_course_card($course, 'large'); ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render course card
     *
     * @param array $course Course data
     * @param string $size Card size (normal/large)
     */
    private function render_course_card($course, $size = 'normal') {
        $card_class = 'inr99-course-card';
        $image_size = 'inr99-course-thumbnail';
        
        if ($size === 'large') {
            $card_class .= ' inr99-course-card-large';
            $image_size .= '-large';
        }

        $price_html = '';
        if (isset($course['is_free']) && $course['is_free']) {
            $price_html = '<span class="inr99-price-free">' . esc_html__('Free', 'inr99-lms-connector') . '</span>';
        } elseif (isset($course['price']) && $course['price'] > 0) {
            $price_html = '<span class="inr99-price">' . esc_html($this->format_price($course['price'])) . '</span>';
        }

        ?>
        <div class="<?php echo esc_attr($card_class); ?>">
            <a href="<?php echo esc_url($course['permalink'] ?? '#'); ?>" class="inr99-course-link">
                <?php if (!empty($course['thumbnail'])): ?>
                    <div class="inr99-course-image">
                        <img src="<?php echo esc_url($course['thumbnail']); ?>" 
                             alt="<?php echo esc_attr($course['title'] ?? 'Course'); ?>">
                        <?php echo $price_html; ?>
                    </div>
                <?php endif; ?>
                
                <div class="inr99-course-content">
                    <h4 class="inr99-course-title"><?php echo esc_html($course['title'] ?? ''); ?></h4>
                    
                    <?php if (!empty($course['excerpt'])): ?>
                        <p class="inr99-course-excerpt"><?php echo esc_html(wp_trim_words($course['excerpt'], 15)); ?></p>
                    <?php endif; ?>
                    
                    <div class="inr99-course-meta">
                        <?php if (!empty($course['duration'])): ?>
                            <span class="inr99-course-duration"><?php echo esc_html($this->format_duration($course['duration'])); ?></span>
                        <?php endif; ?>
                        
                        <?php if (!empty($course['students_count'])): ?>
                            <span class="inr99-course-students">
                                <?php echo esc_html(sprintf(__('%d students', 'inr99-lms-connector'), $course['students_count'])); ?>
                            </span>
                        <?php endif; ?>
                        
                        <?php if (!empty($course['rating'])): ?>
                            <span class="inr99-course-rating">
                                <span class="inr99-rating-stars"><?php echo $this->get_star_rating($course['rating']); ?></span>
                                <span class="inr99-rating-value"><?php echo esc_html(number_format($course['rating'], 1)); ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        </div>
        <?php
    }

    /**
     * Format price with currency
     *
     * @param float $price Price amount
     * @return string Formatted price
     */
    private function format_price($price) {
        $currency_symbol = get_option('inr99_currency_symbol', '₹');
        return $currency_symbol . number_format(floatval($price), 2);
    }

    /**
     * Format duration in human readable format
     *
     * @param string $duration Duration string
     * @return string Formatted duration
     */
    private function format_duration($duration) {
        // Assume duration is in minutes
        $minutes = intval($duration);
        
        if ($minutes < 60) {
            return sprintf(_n('%d min', '%d min', $minutes, 'inr99-lms-connector'), $minutes);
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

    /**
     * Get star rating HTML
     *
     * @param float $rating Rating value
     * @return string Star HTML
     */
    private function get_star_rating($rating) {
        $full_stars = floor($rating);
        $half_star = ($rating - $full_stars) >= 0.5 ? 1 : 0;
        $empty_stars = 5 - $full_stars - $half_star;

        $stars = str_repeat('★', $full_stars);
        if ($half_star) {
            $stars .= '½';
        }
        $stars .= str_repeat('☆', $empty_stars);

        return $stars;
    }
}
