<?php
/**
 * INR99 LMS Connector - Gutenberg Blocks Init
 * 
 * Registers all INR99 Gutenberg blocks
 */

namespace INR99\LMSConnector\Blocks;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Blocks_Init
 * 
 * Manages Gutenberg block registration and enqueuing
 */
class Blocks_Init {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', [$this, 'register_blocks']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_editor_assets']);
        add_action('enqueue_block_assets', [$this, 'enqueue_block_assets']);
    }

    /**
     * Register all blocks
     */
    public function register_blocks() {
        // Register block category
        add_filter('block_categories_all', [$this, 'register_block_category'], 10, 2);

        // Register Course Grid block
        register_block_type(__DIR__ . '/courses-block');
        
        // Register Login Form block
        register_block_type(__DIR__ . '/login-form-block');
        
        // Register Certificate Viewer block
        register_block_type(__DIR__ . '/certificate-block');
    }

    /**
     * Register INR99 block category
     *
     * @param array $categories Block categories
     * @param \WP_Block_Editor_Context $editor_context Editor context
     * @return array Modified categories
     */
    public function register_block_category($categories, $editor_context) {
        $category_slugs = wp_list_pluck($categories, 'slug');

        if (!in_array('inr99-lms', $category_slugs, true)) {
            $categories = array_merge(
                [
                    [
                        'slug' => 'inr99-lms',
                        'title' => __('INR99 LMS', 'inr99-lms-connector'),
                        'icon' => 'inr99-lms-icon',
                    ],
                ],
                $categories
            );
        }

        return $categories;
    }

    /**
     * Enqueue editor assets
     */
    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'inr99-blocks-editor',
            INR99_LMS_PLUGIN_URL . 'assets/js/blocks-editor.js',
            [
                'wp-blocks',
                'wp-element',
                'wp-editor',
                'wp-components',
                'wp-i18n',
                'lodash',
            ],
            INR99_LMS_VERSION,
            true
        );

        wp_localize_script('inr99-blocks-editor', 'inr99Blocks', [
            'apiBaseUrl' => get_option('inr99_api_base_url', ''),
            'currencySymbol' => get_option('inr99_currency_symbol', '₹'),
            'brandName' => get_option('inr99_brand_name', 'INR99 Academy'),
            'strings' => [
                'selectCourse' => __('Select a course', 'inr99-lms-connector'),
                'allCourses' => __('All Courses', 'inr99-lms-connector'),
                'featured' => __('Featured', 'inr99-lms-connector'),
                'recent' => __('Recent', 'inr99-lms-connector'),
                'categories' => __('Categories', 'inr99-lms-connector'),
            ],
        ]);

        wp_enqueue_style(
            'inr99-blocks-editor',
            INR99_LMS_PLUGIN_URL . 'assets/css/blocks-editor.css',
            [],
            INR99_LMS_VERSION
        );
    }

    /**
     * Enqueue block assets (frontend + editor)
     */
    public function enqueue_block_assets() {
        wp_enqueue_style(
            'inr99-blocks',
            INR99_LMS_PLUGIN_URL . 'assets/css/blocks.css',
            [],
            INR99_LMS_VERSION
        );
    }

    /**
     * Get available courses for block controls
     *
     * @return array Courses list
     */
    public static function get_courses_for_blocks() {
        $cached = get_transient('inr99_blocks_courses_list');
        
        if ($cached !== false) {
            return $cached;
        }

        $api_client = \INR99\LMSConnector\Core\LMS_Core::get_instance()->get_api_client();
        $courses = $api_client->get('/courses', [
            'limit' => 100,
            'status' => 'published',
        ]);

        if (is_wp_error($courses)) {
            return [];
        }

        $options = [];
        foreach ($courses as $course) {
            $options[] = [
                'value' => $course['id'] ?? 0,
                'label' => $course['title'] ?? __('Untitled Course', 'inr99-lms-connector'),
            ];
        }

        set_transient('inr99_blocks_courses_list', $options, HOUR_IN_SECONDS);
        return $options;
    }

    /**
     * Get available categories for block controls
     *
     * @return array Categories list
     */
    public static function get_categories_for_blocks() {
        $cached = get_transient('inr99_blocks_categories_list');
        
        if ($cached !== false) {
            return $cached;
        }

        $api_client = \INR99\LMSConnector\Core\LMS_Core::get_instance()->get_api_client();
        $categories = $api_client->get('/categories');

        if (is_wp_error($categories)) {
            return [];
        }

        $options = [];
        foreach ($categories as $category) {
            $options[] = [
                'value' => $category['id'] ?? 0,
                'label' => $category['name'] ?? __('Untitled', 'inr99-lms-connector'),
            ];
        }

        set_transient('inr99_blocks_categories_list', $options, HOUR_IN_SECONDS);
        return $options;
    }
}
