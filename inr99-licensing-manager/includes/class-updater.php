<?php
/**
 * INR99 Licensing Manager
 *
 * Custom Updater for INR99 plugins
 *
 * @package INR99\LicensingManager
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Custom Updater
 *
 * Handles plugin updates from INR99 update server instead of WordPress.org
 *
 * @package INR99\LicensingManager
 * @since 1.0.0
 */
class INR99_LM_Updater {

    /**
     * Singleton instance of this class.
     *
     * @var INR99_LM_Updater|null
     * @since 1.0.0
     */
    private static $instance = null;

    /**
     * Registered plugins for updates.
     *
     * @var array
     * @since 1.0.0
     */
    private $registered_plugins = array();

    /**
     * Get singleton instance of this class.
     *
     * @return INR99_LM_Updater The singleton instance.
     * @since 1.0.0
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     *
     * @since 1.0.0
     */
    private function __construct() {}

    /**
     * Initialize the updater.
     *
     * @return void
     * @since 1.0.0
     */
    public function init() {
        // Hook into WordPress update system.
        add_filter('pre_set_site_transient_update_plugins', array($this, 'check_for_updates'));
        add_filter('plugins_api', array($this, 'plugins_api'), 10, 3);
        add_filter('upgrader_pre_install', array($this, 'upgrader_pre_install'), 10, 2);
        add_filter('upgrader_post_install', array($this, 'upgrader_post_install'), 10, 3);
        add_action('inr99_lm_clear_update_cache', array($this, 'clear_update_cache'));

        // Register INR99 plugins for updates.
        $this->register_inr99_plugins();
    }

    /**
     * Register INR99 plugins for updates.
     *
     * @return void
     * @since 1.0.0
     */
    private function register_inr99_plugins() {
        // Register the licensing manager itself.
        $this->register_plugin('inr99-licensing-manager', INR99_LICENSE_MANAGER_FILE, INR99_LICENSE_MANAGER_VERSION);

        // Additional INR99 plugins can be registered here.
        do_action('inr99_lm_register_plugins', $this);
    }

    /**
     * Register a plugin for updates.
     *
     * @param string $slug Plugin slug.
     * @param string $file Plugin main file path.
     * @param string $version Current version.
     * @return void
     * @since 1.0.0
     */
    public function register_plugin($slug, $file, $version) {
        $this->registered_plugins[$slug] = array(
            'file' => $file,
            'version' => $version,
        );
    }

    /**
     * Check for plugin updates.
     *
     * @param object $transient WordPress update transient.
     * @return object Modified transient.
     * @since 1.0.0
     */
    public function check_for_updates($transient) {
        // Check if we have cached data.
        $cache_key = 'inr99_update_data';
        $cached = get_transient($cache_key);

        if (false !== $cached) {
            // Merge cached data into transient.
            return $this->merge_updates($transient, $cached);
        }

        // Check if license is valid.
        if (!$this->is_license_valid()) {
            return $transient;
        }

        // Check updates for each registered plugin.
        $updates = array();
        $api_client = INR99_License_Manager::get_instance()->get_api_client();

        foreach ($this->registered_plugins as $slug => $plugin) {
            $file = $plugin['file'];
            $version = $plugin['version'];

            // Get plugin data.
            $plugin_data = $this->get_plugin_data($file);

            if (!$plugin_data) {
                continue;
            }

            // Check for updates.
            $response = $api_client->check_update($slug, $version);

            if (is_wp_error($response)) {
                continue;
            }

            if (isset($response['new_version']) && version_compare($response['new_version'], $version, '>')) {
                $updates[$slug] = array(
                    'slug' => $slug,
                    'plugin' => $file,
                    'new_version' => $response['new_version'],
                    'url' => isset($response['url']) ? $response['url'] : '',
                    'package' => isset($response['package']) ? $response['package'] : '',
                    'tested' => isset($response['tested']) ? $response['tested'] : '',
                    'requires' => isset($response['requires']) ? $response['requires'] : '',
                    'requires_php' => isset($response['requires_php']) ? $response['requires_php'] : '',
                );
            }
        }

        // Cache the updates.
        if (!empty($updates)) {
            set_transient($cache_key, $updates, 43200); // 12 hours.
        }

        // Merge into transient.
        return $this->merge_updates($transient, $updates);
    }

    /**
     * Merge updates into transient.
     *
     * @param object $transient WordPress update transient.
     * @param array $updates Updates to merge.
     * @return object Modified transient.
     * @since 1.0.0
     */
    private function merge_updates($transient, $updates) {
        if (empty($updates) || !is_array($updates)) {
            return $transient;
        }

        foreach ($updates as $slug => $update) {
            if (!isset($transient->response[$update['plugin']])) {
                $transient->response[$update['plugin']] = (object) $update;
            }
        }

        return $transient;
    }

    /**
     * Handle plugins_api filter.
     *
     * @param bool|object $result Result from other filters.
     * @param string $action API action.
     * @param object $args API arguments.
     * @return object Plugin information.
     * @since 1.0.0
     */
    public function plugins_api($result, $action, $args) {
        // Only handle plugin information queries.
        if ($action !== 'plugin_information') {
            return $result;
        }

        // Check if this is an INR99 plugin.
        $slug = isset($args->slug) ? $args->slug : '';

        if (!isset($this->registered_plugins[$slug])) {
            return $result;
        }

        // Check if license is valid.
        if (!$this->is_license_valid()) {
            return $result;
        }

        // Get plugin data.
        $plugin = $this->registered_plugins[$slug];
        $plugin_data = $this->get_plugin_data($plugin['file']);

        if (!$plugin_data) {
            return $result;
        }

        // Get extended information from API.
        $api_client = INR99_License_Manager::get_instance()->get_api_client();
        $response = $api_client->check_update($slug, $plugin['version']);

        if (is_wp_error($response)) {
            return $result;
        }

        // Build plugin information object.
        $info = new stdClass();

        $info->name = isset($plugin_data['Name']) ? $plugin_data['Name'] : $slug;
        $info->slug = $slug;
        $info->version = $plugin['version'];
        $info->new_version = isset($response['new_version']) ? $response['new_version'] : $plugin['version'];
        $info->author = isset($plugin_data['Author']) ? $plugin_data['Author'] : 'INR99';
        $info->author_profile = 'https://inr99.academy';
        $info->homepage = isset($plugin_data['PluginURI']) ? $plugin_data['PluginURI'] : 'https://inr99.academy';
        $info->requires = isset($response['requires']) ? $response['requires'] : '5.0';
        $info->tested = isset($response['tested']) ? $response['tested'] : get_bloginfo('version');
        $info->requires_php = isset($response['requires_php']) ? $response['requires_php'] : '7.4';
        $info->last_updated = isset($response['last_updated']) ? $response['last_updated'] : date('Y-m-d');

        // Description and sections.
        $info->sections = array(
            'description' => isset($plugin_data['Description']) ? $plugin_data['Description'] : '',
            'changelog' => isset($response['changelog']) ? $response['changelog'] : '',
        );

        // Download link.
        $info->download_link = isset($response['package']) ? $response['package'] : '';

        return $info;
    }

    /**
     * Handle upgrader_pre_install filter.
     *
     * @param bool $result Result from other filters.
     * @param array $args Installer arguments.
     * @return bool
     * @since 1.0.0
     */
    public function upgrader_pre_install($result, $args) {
        // Check if we're updating an INR99 plugin.
        if (!isset($args['plugin'])) {
            return $result;
        }

        $plugin_file = $args['plugin'];

        // Verify license before update.
        if (!$this->is_license_valid()) {
            return new WP_Error(
                'inr99_license_invalid',
                __('License validation failed. Please activate your license to update this plugin.', 'inr99-licensing-manager')
            );
        }

        return $result;
    }

    /**
     * Handle upgrader_post_install filter.
     *
     * @param bool $result Result from other filters.
     * @param array $args Installer arguments.
     * @param array $result Installer result.
     * @return bool
     * @since 1.0.0
     */
    public function upgrader_post_install($result, $args, $result) {
        // Clear update cache after installation.
        $this->clear_update_cache();

        return $result;
    }

    /**
     * Clear update cache.
     *
     * @return void
     * @since 1.0.0
     */
    public function clear_update_cache() {
        delete_transient('inr99_update_data');
    }

    /**
     * Check if license is valid.
     *
     * @return bool True if license is valid.
     * @since 1.0.0
     */
    private function is_license_valid() {
        global $inr99_license_manager;

        if (isset($inr99_license_manager) && method_exists($inr99_license_manager, 'is_license_valid')) {
            return $inr99_license_manager->is_license_valid();
        }

        $status = get_option('inr99_license_status', '');

        return ($status === 'valid');
    }

    /**
     * Get plugin data from file header.
     *
     * @param string $file Plugin main file path.
     * @return array|false Plugin data or false.
     * @since 1.0.0
     */
    private function get_plugin_data($file) {
        if (!file_exists(WP_PLUGIN_DIR . '/' . $file)) {
            return false;
        }

        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $file, false, false);

        if (empty($plugin_data['Name'])) {
            return false;
        }

        return $plugin_data;
    }

    /**
     * Force check for updates.
     *
     * @return void
     * @since 1.0.0
     */
    public function force_check() {
        $this->clear_update_cache();
        delete_site_transient('update_plugins');
    }
}
