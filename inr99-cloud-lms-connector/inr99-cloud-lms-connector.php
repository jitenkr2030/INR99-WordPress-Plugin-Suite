<?php
/**
 * INR99 Cloud LMS Connector
 *
 * @wordpress-plugin
 * Plugin Name:       INR99 Cloud LMS Connector
 * Plugin URI:        https://inr99.com/lms-connector
 * Description:       Connect your WordPress site to INR99 Academy LMS. Display courses, manage students, and handle subscriptions.
 * Version:           1.0.0
 * Author:            INR99 Academy
 * Author URI:        https://inr99.com
 * Text Domain:       inr99-lms
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires PHP:      7.4
 * Requires WP:       5.8
 * Network:           true
 */

// Prevent direct access to the file
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants for version and paths
define('INR99_LMS_VERSION', '1.0.0');
define('INR99_LMS_PLUGIN_FILE', __FILE__);
define('INR99_LMS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('INR99_LMS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('INR99_LMS_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('INR99_LMS_API_BASE_URL', 'https://api.inr99.com/v1');

// Autoloader for plugin classes
spl_autoload_register(function ($class) {
    $prefixes = [
        'INR99LMS\\Admin\\' => INR99_LMS_PLUGIN_DIR . 'admin/',
        'INR99LMS\\Includes\\' => INR99_LMS_PLUGIN_DIR . 'includes/',
        'INR99LMS\\Shortcodes\\' => INR99_LMS_PLUGIN_DIR . 'shortcodes/',
    ];
    
    foreach ($prefixes as $prefix => $base_dir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        
        $relative_class = substr($class, $len);
        $file = $base_dir . 'class-' . strtolower(str_replace('\\', '-', $relative_class)) . '.php';
        
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Initialize the main plugin class
add_action('plugins_loaded', function() {
    INR99LMS\Includes\INR99_LMS_Core::get_instance()->init();
});

// Activation hook for database setup and default options
register_activation_hook(__FILE__, function() {
    INR99LMS\Includes\INR99_LMS_Core::get_instance()->activate();
});

// Deactivation hook for cleanup operations
register_deactivation_hook(__FILE__, function() {
    INR99LMS\Includes\INR99_LMS_Core::get_instance()->deactivate();
});

// Uninstall hook for complete cleanup
if (defined('ABSPATH') && file_exists(__DIR__ . '/uninstall.php')) {
    register_uninstall_hook(__FILE__, ['INR99LMS\Includes\INR99_LMS_Core', 'uninstall']);
}
