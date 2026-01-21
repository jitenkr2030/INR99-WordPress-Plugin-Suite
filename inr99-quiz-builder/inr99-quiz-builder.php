<?php
/**
 * INR99 Quiz Builder
 *
 * Create and manage interactive quizzes using INR99 Academy API
 *
 * @package INR99\QuizBuilder
 * @author INR99 Technologies
 * @license GPL v2 or later
 * @version 1.0.0
 *
 * Text Domain: inr99-quiz-builder
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin version.
define( 'INR99_QUIZ_BUILDER_VERSION', '1.0.0' );

// Plugin paths.
define( 'INR99_QUIZ_BUILDER_FILE', __FILE__ );
define( 'INR99_QUIZ_BUILDER_PATH', plugin_dir_path( __FILE__ ) );
define( 'INR99_QUIZ_BUILDER_URL', plugin_dir_url( __FILE__ ) );
define( 'INR99_QUIZ_BUILDER_BASENAME', plugin_basename( __FILE__ ) );

// Admin paths.
define( 'INR99_QUIZ_BUILDER_ADMIN_PATH', INR99_QUIZ_BUILDER_PATH . 'admin/' );
define( 'INR99_QUIZ_BUILDER_ADMIN_URL', INR99_QUIZ_BUILDER_URL . 'admin/' );

// Includes paths.
define( 'INR99_QUIZ_BUILDER_INCLUDES_PATH', INR99_QUIZ_BUILDER_PATH . 'includes/' );

// Shortcodes paths.
define( 'INR99_QUIZ_BUILDER_SHORTCODES_PATH', INR99_QUIZ_BUILDER_PATH . 'shortcodes/' );

// Assets paths.
define( 'INR99_QUIZ_BUILDER_ASSETS_PATH', INR99_QUIZ_BUILDER_PATH . 'assets/' );
define( 'INR99_QUIZ_BUILDER_ASSETS_URL', INR99_QUIZ_BUILDER_URL . 'assets/' );

/**
 * Main Plugin Class
 *
 * Initializes the INR99 Quiz Builder plugin.
 *
 * @package INR99\QuizBuilder
 * @since 1.0.0
 */
class INR99_Quiz_Builder {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_Quiz_Builder|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_Quiz_Builder The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     *
     * Initializes the plugin by loading dependencies and setting up hooks.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load plugin dependencies.
     *
     * Includes all necessary class files and initializes managers.
     *
     * @return void
     * @since 1.0.0
     */
    private function load_dependencies() {
        // Load includes.
        require_once INR99_QUIZ_BUILDER_INCLUDES_PATH . 'class-api-client.php';
        require_once INR99_QUIZ_BUILDER_INCLUDES_PATH . 'class-quiz-manager.php';
        require_once INR99_QUIZ_BUILDER_INCLUDES_PATH . 'class-attempt-tracker.php';
        require_once INR99_QUIZ_BUILDER_INCLUDES_PATH . 'class-certificate-generator.php';
        require_once INR99_QUIZ_BUILDER_INCLUDES_PATH . 'index.php';

        // Load admin.
        if ( is_admin() ) {
            require_once INR99_QUIZ_BUILDER_ADMIN_PATH . 'class-admin-menu.php';
            require_once INR99_QUIZ_BUILDER_ADMIN_PATH . 'class-analytics-widget.php';
            require_once INR99_QUIZ_BUILDER_ADMIN_PATH . 'index.php';
        }

        // Load shortcodes.
        require_once INR99_QUIZ_BUILDER_SHORTCODES_PATH . 'class-shortcode-quiz.php';
        require_once INR99_QUIZ_BUILDER_SHORTCODES_PATH . 'class-shortcode-quiz-list.php';
        require_once INR99_QUIZ_BUILDER_SHORTCODES_PATH . 'class-shortcode-results.php';
        require_once INR99_QUIZ_BUILDER_SHORTCODES_PATH . 'class-shortcode-leaderboard.php';
        require_once INR99_QUIZ_BUILDER_SHORTCODES_PATH . 'index.php';
    }

    /**
     * Initialize WordPress hooks.
     *
     * Registers all necessary WordPress action and filter hooks.
     *
     * @return void
     * @since 1.0.0
     */
    private function init_hooks() {
        // Plugin lifecycle hooks.
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        // Localization.
        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

        // Add settings link on plugins page.
        add_filter( 'plugin_action_links_' . INR99_QUIZ_BUILDER_BASENAME, array( $this, 'add_settings_link' ) );

        // Add upgrade link on plugins page.
        add_filter( 'plugin_row_meta', array( $this, 'add_plugin_meta_links' ), 10, 2 );
    }

    /**
     * Plugin activation handler.
     *
     * Runs setup tasks when the plugin is activated.
     *
     * @return void
     * @since 1.0.0
     */
    public function activate() {
        // Create database tables.
        $quiz_manager = \INR99\QuizBuilder\Quiz_Manager::get_instance();
        $quiz_manager->create_tables();

        // Set default options.
        if ( ! get_option( 'inr99_quiz_api_endpoint' ) ) {
            add_option( 'inr99_quiz_api_endpoint', 'https://api.inr99.academy/v1' );
        }

        if ( ! get_option( 'inr99_quiz_default_time_limit' ) ) {
            add_option( 'inr99_quiz_default_time_limit', 30 ); // 30 minutes
        }

        if ( ! get_option( 'inr99_quiz_passing_score' ) ) {
            add_option( 'inr99_quiz_passing_score', 70 ); // 70%
        }

        if ( ! get_option( 'inr99_quiz_max_attempts' ) ) {
            add_option( 'inr99_quiz_max_attempts', 3 );
        }

        if ( ! get_option( 'inr99_quiz_show_answers' ) ) {
            add_option( 'inr99_quiz_show_answers', 'after_complete' );
        }

        if ( ! get_option( 'inr99_quiz_enable_timer' ) ) {
            add_option( 'inr99_quiz_enable_timer', 'yes' );
        }

        // Schedule cron jobs.
        if ( ! wp_next_scheduled( 'inr99_quiz_cleanup' ) ) {
            wp_schedule_event( current_time( 'timestamp' ) + 3600, 'hourly', 'inr99_quiz_cleanup' );
        }
    }

    /**
     * Plugin deactivation handler.
     *
     * Cleanup tasks when the plugin is deactivated.
     *
     * @return void
     * @since 1.0.0
     */
    public function deactivate() {
        // Clear scheduled events.
        wp_clear_scheduled_hook( 'inr99_quiz_cleanup' );
    }

    /**
     * Load plugin textdomain for translations.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'inr99-quiz-builder', false, dirname( INR99_QUIZ_BUILDER_BASENAME ) . '/languages' );
    }

    /**
     * Add settings link on plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Modified links with settings link added.
     * @since 1.0.0
     */
    public function add_settings_link( $links ) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'admin.php?page=inr99-quiz-builder-settings' ),
            __( 'Settings', 'inr99-quiz-builder' )
        );

        array_unshift( $links, $settings_link );

        return $links;
    }

    /**
     * Add plugin meta links.
     *
     * Adds documentation and upgrade links to plugin metadata.
     *
     * @param array $links Existing plugin meta links.
     * @param string $file Plugin basename.
     * @return array Modified links with meta links added.
     * @since 1.0.0
     */
    public function add_plugin_meta_links( $links, $file ) {
        if ( $file === INR99_QUIZ_BUILDER_BASENAME ) {
            $links[] = sprintf(
                '<a href="%s" target="_blank">%s</a>',
                'https://docs.inr99.academy/quiz-builder',
                __( 'Documentation', 'inr99-quiz-builder' )
            );

            $links[] = sprintf(
                '<a href="%s" target="_blank" style="color: #7c3aed; font-weight: 600;">%s</a>',
                'https://inr99.academy/pricing',
                __( 'Upgrade to Pro', 'inr99-quiz-builder' )
            );
        }

        return $links;
    }
}

// Initialize the plugin.
INR99_Quiz_Builder::get_instance();
