<?php
/**
 * INR99 Live Class Connector
 *
 * Shortcode: Recordings Gallery
 *
 * Handles the [inr99_recordings] shortcode for displaying recorded live sessions
 *
 * @package INR99\LiveClassConnector\Shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Recordings Shortcode
 *
 * Provides functionality to display a gallery of recorded sessions
 *
 * @since 1.0.0
 */
class INR99_Shortcode_Recordings {

    /**
     * API Client Instance
     *
     * @var INR99_API_Client
     */
    private $api_client;

    /**
     * Constructor
     *
     * Initialize the shortcode and register with WordPress
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->api_client = INR99_API_Client::get_instance();
        add_shortcode('inr99_recordings', array($this, 'render_shortcode'));
    }

    /**
     * Render the [inr99_recordings] shortcode
     *
     * Handles the display of recorded sessions gallery
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output for the shortcode
     * @since 1.0.0
     */
    public function render_shortcode($atts) {
        // Extract and normalize attributes
        $atts = shortcode_atts(
            array(
                'limit'          => 12,
                'offset'         => 0,
                'course_id'      => '',
                'instructor'     => '',
                'category'       => '',
                'search'         => '',
                'tag'            => '',
                'orderby'        => 'date',
                'order'          => 'DESC',
                'layout'         => 'grid',
                'columns'        => 3,
                'show_pagination'=> 'yes',
                'show_filters'   => 'yes',
                'show_search'    => 'yes',
                'thumbnail'      => 'yes',
                'duration'       => 'yes',
                'views'          => 'yes',
                'date'           => 'yes',
                'description'    => 'no',
                'play_button'    => 'yes',
                'title'          => 'yes',
                'pagination_type'=> 'load_more',
            ),
            $atts,
            'inr99_recordings'
        );

        // Set up data attributes for AJAX
        $container_attrs = array(
            'data-limit'         => intval($atts['limit']),
            'data-offset'        => intval($atts['offset']),
            'data-orderby'       => sanitize_text_field($atts['orderby']),
            'data-order'         => sanitize_text_field($atts['order']),
            'data-layout'        => sanitize_text_field($atts['layout']),
            'data-columns'       => intval($atts['columns']),
            'data-pagination'    => sanitize_text_field($atts['pagination_type']),
            'data-nonce'         => wp_create_nonce('inr99_recordings_nonce'),
        );

        // Fetch recordings from API
        $recordings = $this->get_recordings($atts);

        if (is_wp_error($recordings)) {
            return $this->render_error($recordings->get_error_message());
        }

        // Start output
        ob_start();

        echo '<div class="inr99-recordings-wrapper" ' . $this->build_data_attributes($container_attrs) . '>';

        // Render filters if enabled
        if ('yes' === $atts['show_filters']) {
            echo $this->render_filters($atts);
        }

        // Render the recordings list
        echo '<div class="inr99-recordings-list inr99-layout-' . esc_attr($atts['layout']) . ' inr99-columns-' . intval($atts['columns']) . '">';

        if (!empty($recordings['items']) && is_array($recordings['items'])) {
            foreach ($recordings['items'] as $recording) {
                echo $this->render_recording_card($recording, $atts);
            }
        } else {
            echo $this->render_empty_state();
        }

        echo '</div>';

        // Render pagination if enabled
        if ('yes' === $atts['show_pagination']) {
            $total = isset($recordings['total']) ? intval($recordings['total']) : 0;
            echo $this->render_pagination($total, $atts);
        }

        echo '</div>';

        return ob_get_clean();
    }

    /**
     * Get recordings from the API
     *
     * @param array $atts Shortcode attributes
     * @return array|WP_Error Recordings data or error
     * @since 1.0.0
     */
    private function get_recordings($atts) {
        $endpoint = '/api/public/live/recordings';
        $args = array(
            'limit'   => intval($atts['limit']),
            'offset'  => intval($atts['offset']),
            'orderby' => sanitize_text_field($atts['orderby']),
            'order'   => sanitize_text_field($atts['order']),
        );

        // Add optional filters
        if (!empty($atts['course_id'])) {
            $args['course_id'] = intval($atts['course_id']);
        }

        if (!empty($atts['instructor'])) {
            $args['instructor'] = sanitize_text_field($atts['instructor']);
        }

        if (!empty($atts['category'])) {
            $args['category'] = sanitize_text_field($atts['category']);
        }

        if (!empty($atts['tag'])) {
            $args['tag'] = sanitize_text_field($atts['tag']);
        }

        if (!empty($atts['search'])) {
            $args['search'] = sanitize_text_field($atts['search']);
        }

        $response = $this->api_client->get($endpoint, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        // Ensure we have the expected data structure
        if (!isset($response['items'])) {
            $response['items'] = array();
        }

        return $response;
    }

    /**
     * Render filters section
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_filters($atts) {
        $html = '<div class="inr99-recordings-filters">';

        // Search input
        if ('yes' === $atts['show_search']) {
            $html .= '<div class="inr99-filter-group inr99-filter-search">';
            $html .= '<input type="text" class="inr99-recordings-search-input" placeholder="' . esc_attr__('Search recordings...', 'inr99-live-class-connector') . '">';
            $html .= '<button type="button" class="inr99-recordings-search-btn">';
            $html .= '<span class="inr99-search-icon"></span>';
            $html .= '</button>';
            $html .= '</div>';
        }

        // Category filter dropdown
        $html .= '<div class="inr99-filter-group inr99-filter-category">';
        $html .= '<select class="inr99-recordings-category-filter">';
        $html .= '<option value="">' . esc_html__('All Categories', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="webinar">' . esc_html__('Webinars', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="workshop">' . esc_html__('Workshops', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="course">' . esc_html__('Course Sessions', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="conference">' . esc_html__('Conferences', 'inr99-live-class-connector') . '</option>';
        $html .= '</select>';
        $html .= '</div>';

        // Sort dropdown
        $html .= '<div class="inr99-filter-group inr99-filter-sort">';
        $html .= '<select class="inr99-recordings-sort-filter">';
        $html .= '<option value="date_desc">' . esc_html__('Newest First', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="date_asc">' . esc_html__('Oldest First', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="views_desc">' . esc_html__('Most Viewed', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="duration_desc">' . esc_html__('Longest', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="duration_asc">' . esc_html__('Shortest', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="title_asc">' . esc_html__('Title (A-Z)', 'inr99-live-class-connector') . '</option>';
        $html .= '<option value="title_desc">' . esc_html__('Title (Z-A)', 'inr99-live-class-connector') . '</option>';
        $html .= '</select>';
        $html .= '</div>';

        // Layout toggle buttons
        $html .= '<div class="inr99-filter-group inr99-filter-layout">';
        $html .= '<button type="button" class="inr99-layout-toggle inr99-layout-grid active" data-layout="grid" title="' . esc_attr__('Grid View', 'inr99-live-class-connector') . '">';
        $html .= '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><rect x="0" y="0" width="7" height="7"/><rect x="9" y="0" width="7" height="7"/><rect x="0" y="9" width="7" height="7"/><rect x="9" y="9" width="7" height="7"/></svg>';
        $html .= '</button>';
        $html .= '<button type="button" class="inr99-layout-toggle inr99-layout-list" data-layout="list" title="' . esc_attr__('List View', 'inr99-live-class-connector') . '">';
        $html .= '<svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><rect x="0" y="1" width="16" height="3"/><rect x="0" y="6" width="16" height="3"/><rect x="0" y="11" width="16" height="3"/></svg>';
        $html .= '</button>';
        $html .= '</div>';

        $html .= '</div>';

        return $html;
    }

    /**
     * Render individual recording card
     *
     * @param array $recording Recording data
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_recording_card($recording, $atts) {
        $recording_id = isset($recording['id']) ? intval($recording['id']) : 0;
        $title = isset($recording['title']) ? esc_html($recording['title']) : __('Untitled Recording', 'inr99-live-class-connector');
        $description = isset($recording['description']) ? wp_trim_words(wp_kses_post($recording['description']), 20) : '';
        $thumbnail_url = isset($recording['thumbnail_url']) ? esc_url($recording['thumbnail_url']) : '';
        $duration = isset($recording['duration']) ? $recording['duration'] : '';
        $view_count = isset($recording['view_count']) ? intval($recording['view_count']) : 0;
        $date = isset($recording['date']) ? $recording['date'] : '';
        $play_url = isset($recording['play_url']) ? esc_url($recording['play_url']) : '#';
        $is_premium = isset($recording['is_premium']) ? (bool) $recording['is_premium'] : false;
        $category = isset($recording['category']) ? esc_html($recording['category']) : '';
        $instructor = isset($recording['instructor']) ? esc_html($recording['instructor']) : '';

        $html = '<article class="inr99-recording-card" data-recording-id="' . $recording_id . '">';
        $html .= '<div class="inr99-recording-thumbnail-wrapper">';

        if (!empty($thumbnail_url)) {
            $html .= '<img src="' . $thumbnail_url . '" alt="' . $title . '" class="inr99-recording-thumbnail" loading="lazy">';
        } else {
            $html .= '<div class="inr99-recording-thumbnail-placeholder">';
            $html .= '<svg width="48" height="48" viewBox="0 0 48 48" fill="currentColor">';
            $html .= '<path d="M24 4C12.95 4 4 12.95 4 24s8.95 20 20 20 20-8.95 20-20S35.05 4 24 4zm-4 29V15l14 9-14 9z"/>';
            $html .= '</svg>';
            $html .= '</div>';
        }

        // Play button overlay
        if ('yes' === $atts['play_button']) {
            $html .= '<a href="' . $play_url . '" class="inr99-play-overlay" target="_blank" aria-label="' . esc_attr__('Play recording', 'inr99-live-class-connector') . '">';
            $html .= '<div class="inr99-play-button">';
            $html .= '<svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">';
            $html .= '<polygon points="5,3 19,12 5,21"/>';
            $html .= '</svg>';
            $html .= '</div>';
            $html .= '</a>';
        }

        // Premium badge
        if ($is_premium) {
            $html .= '<span class="inr99-recording-badge inr99-badge-premium">';
            $html .= esc_html__('Premium', 'inr99-live-class-connector');
            $html .= '</span>';
        }

        // Duration badge
        if ('yes' === $atts['duration'] && !empty($duration)) {
            $html .= '<span class="inr99-recording-badge inr99-badge-duration">';
            $html .= esc_html($duration);
            $html .= '</span>';
        }

        $html .= '</div>'; // End thumbnail wrapper

        $html .= '<div class="inr99-recording-content">';

        // Category tag
        if (!empty($category)) {
            $html .= '<span class="inr99-recording-category">' . $category . '</span>';
        }

        // Title
        if ('yes' === $atts['title']) {
            $html .= '<h3 class="inr99-recording-title">';
            $html .= '<a href="' . $play_url . '" target="_blank">' . $title . '</a>';
            $html .= '</h3>';
        }

        // Description
        if ('yes' === $atts['description'] && !empty($description)) {
            $html .= '<p class="inr99-recording-description">' . $description . '</p>';
        }

        // Meta information
        $html .= '<div class="inr99-recording-meta">';

        // Date
        if ('yes' === $atts['date'] && !empty($date)) {
            $formatted_date = $this->format_date($date);
            $html .= '<span class="inr99-recording-date">';
            $html .= '<svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">';
            $html .= '<path d="M12 2h-1V1h-2v1H5V1H3v1H2c-1.1 0-2 .9-2 2v9c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 11H2V7h10v6z"/>';
            $html .= '</svg>';
            $html .= esc_html($formatted_date);
            $html .= '</span>';
        }

        // View count
        if ('yes' === $atts['views']) {
            $html .= '<span class="inr99-recording-views">';
            $html .= '<svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">';
            $html .= '<path d="M7 4.5C4.57 4.5 2.5 6.57 2.5 9S4.57 13.5 7 13.5 11.5 11.43 11.5 9 9.43 4.5 7 4.5zm0 7C5.57 4.5 4 6.07 4 8s1.57 3.5 3 3.5 3-1.57 3-3.5-1.57-3.5-3-3.5z"/>';
            $html .= '</svg>';
            $html .= sprintf(
                _n('%d view', '%d views', $view_count, 'inr99-live-class-connector'),
                $view_count
            );
            $html .= '</span>';
        }

        // Instructor
        if (!empty($instructor)) {
            $html .= '<span class="inr99-recording-instructor">';
            $html .= '<svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">';
            $html .= '<path d="M7 7.5c1.66 0 3-1.34 3-3S8.66 1.5 7 1.5 4 2.84 4 4.5 5.34 7.5 7 7.5zm0 1c-2.33 0-7 1.17-7 3.5V14h14v-2c0-2.33-4.67-3.5-7-3.5z"/>';
            $html .= '</svg>';
            $html .= esc_html($instructor);
            $html .= '</span>';
        }

        $html .= '</div>'; // End meta

        $html .= '</div>'; // End content
        $html .= '</article>'; // End card

        return $html;
    }

    /**
     * Render pagination controls
     *
     * @param int $total Total number of recordings
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_pagination($total, $atts) {
        $limit = intval($atts['limit']);
        $offset = intval($atts['offset']);
        $current_page = ($offset / $limit) + 1;
        $total_pages = ceil($total / $limit);
        $pagination_type = sanitize_text_field($atts['pagination_type']);

        if ($total_pages <= 1) {
            return '';
        }

        $html = '<div class="inr99-recordings-pagination">';

        if ('load_more' === $pagination_type) {
            // Load more button
            if ($offset + $limit < $total) {
                $html .= '<button type="button" class="inr99-load-more-btn" data-offset="' . ($offset + $limit) . '">';
                $html .= esc_html__('Load More Recordings', 'inr99-live-class-connector');
                $html .= '<span class="inr99-loading-spinner"></span>';
                $html .= '</button>';
            }
        } elseif ('infinite_scroll' === $pagination_type) {
            // Infinite scroll trigger element
            $html .= '<div class="inr99-infinite-scroll-trigger" data-offset="' . ($offset + $limit) . '" data-total="' . $total . '"></div>';
        } else {
            // Standard numbered pagination
            $html .= '<nav class="inr99-pagination-nav" aria-label="' . esc_attr__('Recordings navigation', 'inr99-live-class-connector') . '">';
            $html .= '<ul class="inr99-pagination-list">';

            // Previous button
            if ($current_page > 1) {
                $prev_offset = $offset - $limit;
                $html .= '<li class="inr99-pagination-item inr99-pagination-prev">';
                $html .= '<button type="button" class="inr99-pagination-link" data-offset="' . $prev_offset . '">';
                $html .= esc_html__('Previous', 'inr99-live-class-connector');
                $html .= '</button>';
                $html .= '</li>';
            }

            // Page numbers
            $start_page = max(1, $current_page - 2);
            $end_page = min($total_pages, $current_page + 2);

            if ($start_page > 1) {
                $html .= '<li class="inr99-pagination-item">';
                $html .= '<button type="button" class="inr99-pagination-link" data-offset="0">1</button>';
                $html .= '</li>';
                if ($start_page > 2) {
                    $html .= '<li class="inr99-pagination-ellipsis">...</li>';
                }
            }

            for ($i = $start_page; $i <= $end_page; $i++) {
                $page_offset = ($i - 1) * $limit;
                $is_current = ($i === $current_page);

                $html .= '<li class="inr99-pagination-item' . ($is_current ? ' inr99-pagination-current' : '') . '">';
                if ($is_current) {
                    $html .= '<span class="inr99-pagination-link inr99-pagination-current">' . $i . '</span>';
                } else {
                    $html .= '<button type="button" class="inr99-pagination-link" data-offset="' . $page_offset . '">' . $i . '</button>';
                }
                $html .= '</li>';
            }

            if ($end_page < $total_pages) {
                if ($end_page < $total_pages - 1) {
                    $html .= '<li class="inr99-pagination-ellipsis">...</li>';
                }
                $last_offset = ($total_pages - 1) * $limit;
                $html .= '<li class="inr99-pagination-item">';
                $html .= '<button type="button" class="inr99-pagination-link" data-offset="' . $last_offset . '">' . $total_pages . '</button>';
                $html .= '</li>';
            }

            // Next button
            if ($current_page < $total_pages) {
                $next_offset = $offset + $limit;
                $html .= '<li class="inr99-pagination-item inr99-pagination-next">';
                $html .= '<button type="button" class="inr99-pagination-link" data-offset="' . $next_offset . '">';
                $html .= esc_html__('Next', 'inr99-live-class-connector');
                $html .= '</button>';
                $html .= '</li>';
            }

            $html .= '</ul>';
            $html .= '</nav>';
        }

        // Results count
        $html .= '<p class="inr99-pagination-info">';
        $start_num = $offset + 1;
        $end_num = min($offset + $limit, $total);
        $html .= sprintf(
            /* translators: %1$d is the start number, %2$d is the end number, %3$d is the total */
            __('Showing %1$d-%2$d of %3$d recordings', 'inr99-live-class-connector'),
            $start_num, $end_num, $total
        );
        $html .= '</p>';

        $html .= '</div>';

        return $html;
    }

    /**
     * Render empty state
     *
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_empty_state() {
        $html = '<div class="inr99-empty-state">';
        $html .= '<div class="inr99-empty-icon">';
        $html .= '<svg width="64" height="64" viewBox="0 0 64 64" fill="currentColor">';
        $html .= '<path d="M32 4C16.536 4 4 16.536 4 32s12.536 28 28 28 28-12.536 28-28S47.464 4 32 4zm-6 40V20l22 12-22 12z"/>';
        $html .= '</svg>';
        $html .= '</div>';
        $html .= '<h3 class="inr99-empty-title">' . esc_html__('No Recordings Found', 'inr99-live-class-connector') . '</h3>';
        $html .= '<p class="inr99-empty-message">' . esc_html__('There are no recordings available matching your criteria. Try adjusting your filters or check back later.', 'inr99-live-class-connector') . '</p>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Render error message
     *
     * @param string $message Error message to display
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_error($message) {
        $html = '<div class="inr99-error-container">';
        $html .= '<div class="inr99-error-icon">';
        $html .= '<svg width="32" height="32" viewBox="0 0 32 32" fill="currentColor">';
        $html .= '<path d="M16 2C8.28 2 2 8.28 2 16s6.28 14 14 14 14-6.28 14-14S23.72 2 16 2zm1 21h-2v-2h2v2zm0-4h-2V9h2v10z"/>';
        $html .= '</svg>';
        $html .= '</div>';
        $html .= '<p class="inr99-error-message">' . esc_html($message) . '</p>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Format date for display
     *
     * @param string $date Date string from API
     * @return string Formatted date
     * @since 1.0.0
     */
    private function format_date($date) {
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return $date;
        }

        return date_i18n(get_option('date_format'), $timestamp);
    }

    /**
     * Build data attributes string
     *
     * @param array $attrs Data attributes
     * @return string HTML attribute string
     * @since 1.0.0
     */
    private function build_data_attributes($attrs) {
        $output = '';

        foreach ($attrs as $key => $value) {
            $attr_name = str_replace('_', '-', $key);
            $output .= ' data-' . $attr_name . '="' . esc_attr($value) . '"';
        }

        return $output;
    }
}
