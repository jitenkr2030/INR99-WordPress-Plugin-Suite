<?php
/**
 * INR99 Live Class Connector
 *
 * Shortcode: Join Live Session
 *
 * Handles the [inr99_live_join id=] shortcode for joining live class sessions
 *
 * @package INR99\LiveClassConnector\Shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * INR99 Live Class Join Shortcode
 *
 * Provides functionality to join a live class session by ID
 *
 * @since 1.0.0
 */
class INR99_Shortcode_Join {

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
        add_shortcode('inr99_live_join', array($this, 'render_shortcode'));
    }

    /**
     * Render the [inr99_live_join] shortcode
     *
     * Handles the display of live session join interface
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output for the shortcode
     * @since 1.0.0
     */
    public function render_shortcode($atts) {
        // Extract and normalize attributes
        $atts = shortcode_atts(
            array(
                'id'          => 0,
                'show_info'   => 'yes',
                'button_text' => __('Join Live Session', 'inr99-live-class-connector'),
                'embed'       => 'no',
                'width'       => '100%',
                'height'      => '600px',
            ),
            $atts,
            'inr99_live_join'
        );

        // Validate session ID
        $session_id = intval($atts['id']);
        if (empty($session_id)) {
            return $this->render_error(__('Please provide a valid session ID.', 'inr99-live-class-connector'));
        }

        // Check if user is logged in
        if (!is_user_logged_in()) {
            return $this->render_login_prompt();
        }

        // Fetch session details from API
        $session_data = $this->get_session_details($session_id);

        if (is_wp_error($session_data)) {
            return $this->render_error($session_data->get_error_message());
        }

        // Render based on session status
        return $this->render_session_interface($session_data, $atts);
    }

    /**
     * Get session details from the API
     *
     * @param int $session_id The session ID to fetch
     * @return array|WP_Error Session data or error
     * @since 1.0.0
     */
    private function get_session_details($session_id) {
        $endpoint = '/api/public/live/sessions/' . $session_id;
        $response = $this->api_client->get($endpoint);

        if (is_wp_error($response)) {
            return $response;
        }

        return $response;
    }

    /**
     * Render the session interface based on status
     *
     * @param array $session_data Session information
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_session_interface($session_data, $atts) {
        $status = isset($session_data['status']) ? $session_data['status'] : 'unknown';
        $show_info = ('yes' === $atts['show_info']);

        ob_start();

        // Container wrapper
        echo '<div class="inr99-live-join-container" data-session-id="' . esc_attr($session_data['id'] ?? 0) . '">';

        // Show session information if enabled
        if ($show_info) {
            echo $this->render_session_info($session_data);
        }

        // Render based on status
        switch ($status) {
            case 'live':
                echo $this->render_live_interface($session_data, $atts);
                break;

            case 'upcoming':
                echo $this->render_upcoming_interface($session_data);
                break;

            case 'ended':
                echo $this->render_ended_interface($session_data);
                break;

            default:
                echo $this->render_error(__('Session status is unavailable.', 'inr99-live-class-connector'));
                break;
        }

        // Close container
        echo '</div>';

        return ob_get_clean();
    }

    /**
     * Render session information block
     *
     * @param array $session_data Session information
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_session_info($session_data) {
        $title       = isset($session_data['title']) ? esc_html($session_data['title']) : __('Live Session', 'inr99-live-class-connector');
        $instructor  = isset($session_data['instructor']) ? esc_html($session_data['instructor']) : '';
        $start_time  = isset($session_data['start_time']) ? $this->format_datetime($session_data['start_time']) : '';
        $description = isset($session_data['description']) ? wp_kses_post($session_data['description']) : '';

        $html = '<div class="inr99-session-info">';
        $html .= '<h3 class="inr99-session-title">' . $title . '</h3>';

        if (!empty($instructor)) {
            $html .= '<p class="inr99-session-instructor"><strong>' . __('Instructor:', 'inr99-live-class-connector') . '</strong> ' . $instructor . '</p>';
        }

        if (!empty($start_time)) {
            $html .= '<p class="inr99-session-time"><strong>' . __('Scheduled for:', 'inr99-live-class-connector') . '</strong> ' . $start_time . '</p>';
        }

        if (!empty($description)) {
            $html .= '<div class="inr99-session-description">' . $description . '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Render the live session interface
     *
     * @param array $session_data Session information
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_live_interface($session_data, $atts) {
        $embed_mode    = ('yes' === $atts['embed']);
        $button_text   = $atts['button_text'];
        $width         = $atts['width'];
        $height        = $atts['height'];
        $join_url      = isset($session_data['join_url']) ? esc_url($session_data['join_url']) : '';
        $embed_url     = isset($session_data['embed_url']) ? esc_url($session_data['embed_url']) : '';
        $participants  = isset($session_data['participant_count']) ? intval($session_data['participant_count']) : 0;
        $is_premium    = isset($session_data['is_premium']) ? (bool) $session_data['is_premium'] : false;

        $html = '<div class="inr99-live-interface">';

        // Check if user has access to premium content
        if ($is_premium && !$this->user_has_access()) {
            $html .= $this->render_upgrade_prompt();
        } else {
            if ($embed_mode && !empty($embed_url)) {
                // Render embedded player
                $html .= '<div class="inr99-live-embed">';
                $html .= '<iframe src="' . $embed_url . '" ';
                $html .= 'width="' . esc_attr($width) . '" ';
                $html .= 'height="' . esc_attr($height) . '" ';
                $html .= 'frameborder="0" allowfullscreen allow="camera; microphone; display-capture"></iframe>';
                $html .= '</div>';
            } elseif (!empty($join_url)) {
                // Render join button
                $html .= '<div class="inr99-join-action">';
                $html .= '<a href="' . $join_url . '" target="_blank" class="inr99-join-button">';
                $html .= esc_html($button_text);
                $html .= '</a>';
                $html .= '</div>';
            }

            // Show participant count
            if ($participants > 0) {
                $html .= '<p class="inr99-participant-count">';
                $html .= sprintf(
                    /* translators: %d is the number of participants */
                    _n('%d participant is currently online', '%d participants are currently online', $participants, 'inr99-live-class-connector'),
                    $participants
                );
                $html .= '</p>';
            }

            // Add chat embed if available
            if (isset($session_data['chat_url']) && !empty($session_data['chat_url'])) {
                $html .= $this->render_chat_embed($session_data['chat_url']);
            }
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Render upcoming session interface
     *
     * @param array $session_data Session information
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_upcoming_interface($session_data) {
        $start_time = isset($session_data['start_time']) ? $session_data['start_time'] : '';
        $is_registered = isset($session_data['is_registered']) ? (bool) $session_data['is_registered'] : false;
        $register_url = isset($session_data['register_url']) ? esc_url($session_data['register_url']) : '';

        $html = '<div class="inr99-upcoming-interface">';

        if ($start_time) {
            $html .= '<p class="inr99-session-starts">';
            $html .= '<strong>' . __('Session starts in:', 'inr99-live-class-connector') . '</strong> ';
            $html .= '<span class="inr99-countdown" data-start-time="' . esc_attr($start_time) . '">';
            $html .= $this->format_countdown($start_time);
            $html .= '</span>';
            $html .= '</p>';
        }

        if ($is_registered) {
            $html .= '<div class="inr99-registered-badge">';
            $html .= '<span class="inr99-badge-text">' . __('You are registered for this session', 'inr99-live-class-connector') . '</span>';
            $html .= '</div>';
        } elseif (!empty($register_url)) {
            $html .= '<div class="inr99-register-action">';
            $html .= '<a href="' . $register_url . '" class="inr99-register-button">';
            $html .= esc_html__('Register for Session', 'inr99-live-class-connector');
            $html .= '</a>';
            $html .= '</div>';
        }

        // Add reminder settings if user is registered
        if ($is_registered) {
            $html .= $this->render_reminder_settings($session_data['id']);
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Render ended session interface
     *
     * @param array $session_data Session information
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_ended_interface($session_data) {
        $has_recording = isset($session_data['has_recording']) ? (bool) $session_data['has_recording'] : false;
        $recording_url = isset($session_data['recording_url']) ? esc_url($session_data['recording_url']) : '';
        $duration      = isset($session_data['duration']) ? $session_data['duration'] : '';

        $html = '<div class="inr99-ended-interface">';

        if ($has_recording && !empty($recording_url)) {
            $html .= '<p class="inr99-recording-available">';
            $html .= esc_html__('This session has ended. A recording is available.', 'inr99-live-class-connector');
            $html .= '</p>';

            $html .= '<div class="inr99-recording-action">';
            $html .= '<a href="' . $recording_url . '" class="inr99-watch-recording-button" target="_blank">';
            $html .= esc_html__('Watch Recording', 'inr99-live-class-connector');
            $html .= '</a>';
            $html .= '</div>';

            if (!empty($duration)) {
                $html .= '<p class="inr99-recording-duration">';
                $html .= sprintf(
                    /* translators: %s is the duration string */
                    __('Duration: %s', 'inr99-live-class-connector'),
                    esc_html($duration)
                );
                $html .= '</p>';
            }
        } else {
            $html .= '<p class="inr99-no-recording">';
            $html .= esc_html__('This session has ended and no recording is available.', 'inr99-live-class-connector');
            $html .= '</p>';
        }

        // Show session summary if available
        if (isset($session_data['summary']) && !empty($session_data['summary'])) {
            $html .= '<div class="inr99-session-summary">';
            $html .= '<h4>' . esc_html__('Session Summary', 'inr99-live-class-connector') . '</h4>';
            $html .= '<div class="inr99-summary-content">' . wp_kses_post($session_data['summary']) . '</div>';
            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Render chat embed
     *
     * @param string $chat_url Chat room URL
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_chat_embed($chat_url) {
        $html = '<div class="inr99-chat-embed">';
        $html .= '<h4>' . esc_html__('Live Chat', 'inr99-live-class-connector') . '</h4>';
        $html .= '<iframe src="' . esc_url($chat_url) . '" width="100%" height="400" frameborder="0"></iframe>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Render reminder settings for registered users
     *
     * @param int $session_id Session ID
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_reminder_settings($session_id) {
        $html = '<div class="inr99-reminder-settings">';
        $html .= '<h4>' . esc_html__('Reminder Settings', 'inr99-live-class-connector') . '</h4>';
        $html .= '<form class="inr99-reminder-form" data-session-id="' . esc_attr($session_id) . '">';

        // Email reminder option
        $html .= '<label class="inr99-reminder-option">';
        $html .= '<input type="checkbox" name="email_reminder" value="1" checked>';
        $html .= ' ' . esc_html__('Email reminder 15 minutes before', 'inr99-live-class-connector');
        $html .= '</label>';

        // Browser notification option
        $html .= '<label class="inr99-reminder-option">';
        $html .= '<input type="checkbox" name="browser_reminder" value="1">';
        $html .= ' ' . esc_html__('Browser notification', 'inr99-live-class-connector');
        $html .= '</label>';

        $html .= '<button type="submit" class="inr99-save-reminder-button">';
        $html .= esc_html__('Save Preferences', 'inr99-live-class-connector');
        $html .= '</button>';

        $html .= '</form>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Render login prompt for non-logged-in users
     *
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_login_prompt() {
        $login_url = wp_login_url(get_permalink());
        $register_url = wp_registration_url();

        $html = '<div class="inr99-login-prompt">';
        $html .= '<p>' . esc_html__('Please log in to join this live session.', 'inr99-live-class-connector') . '</p>';
        $html .= '<div class="inr99-auth-buttons">';
        $html .= '<a href="' . esc_url($login_url) . '" class="inr99-login-button">';
        $html .= esc_html__('Log In', 'inr99-live-class-connector');
        $html .= '</a>';
        $html .= '<a href="' . esc_url($register_url) . '" class="inr99-register-prompt-button">';
        $html .= esc_html__('Register', 'inr99-live-class-connector');
        $html .= '</a>';
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Render upgrade prompt for premium content
     *
     * @return string HTML output
     * @since 1.0.0
     */
    private function render_upgrade_prompt() {
        $upgrade_url = isset($GLOBALS['inr99_live_class_connector']) ?
            $GLOBALS['inr99_live_class_connector']->get_upgrade_url() : '#';

        $html = '<div class="inr99-upgrade-prompt">';
        $html .= '<div class="inr99-upgrade-content">';
        $html .= '<h4>' . esc_html__('Premium Content', 'inr99-live-class-connector') . '</h4>';
        $html .= '<p>' . esc_html__('This is a premium live session. Upgrade your membership to join.', 'inr99-live-class-connector') . '</p>';
        $html .= '<a href="' . esc_url($upgrade_url) . '" class="inr99-upgrade-button">';
        $html .= esc_html__('Upgrade Now', 'inr99-live-class-connector');
        $html .= '</a>';
        $html .= '</div>';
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
        $html = '<div class="inr99-error-message">';
        $html .= '<p>' . esc_html($message) . '</p>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Check if user has access to premium content
     *
     * @return bool True if user has access
     * @since 1.0.0
     */
    private function user_has_access() {
        // Check via API for user subscription status
        $endpoint = '/api/public/user/subscription';
        $response = $this->api_client->get($endpoint);

        if (is_wp_error($response)) {
            return false;
        }

        $status = isset($response['status']) ? $response['status'] : '';
        $is_active = isset($response['is_active']) ? (bool) $response['is_active'] : false;

        return ($status === 'active' && $is_active);
    }

    /**
     * Format datetime for display
     *
     * @param string $datetime Datetime string
     * @return string Formatted datetime
     * @since 1.0.0
     */
    private function format_datetime($datetime) {
        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return $datetime;
        }

        $format = get_option('date_format') . ' ' . get_option('time_format');
        return date_i18n($format, $timestamp);
    }

    /**
     * Format countdown display
     *
     * @param string $start_time Session start time
     * @return string Countdown string
     * @since 1.0.0
     */
    private function format_countdown($start_time) {
        $now = current_time('timestamp');
        $start = strtotime($start_time);

        if ($start === false || $now >= $start) {
            return __('Starting soon', 'inr99-live-class-connector');
        }

        $diff = $start - $now;

        $days = floor($diff / DAY_IN_SECONDS);
        $hours = floor(($diff % DAY_IN_SECONDS) / HOUR_IN_SECONDS);
        $minutes = floor(($diff % HOUR_IN_SECONDS) / MINUTE_IN_SECONDS);
        $seconds = floor(($diff % MINUTE_IN_SECONDS));

        if ($days > 0) {
            return sprintf(
                /* translators: %1$d days, %2$d hours, %3$d minutes */
                __('%1$d days, %2$d hours, %3$d minutes', 'inr99-live-class-connector'),
                $days, $hours, $minutes
            );
        } elseif ($hours > 0) {
            return sprintf(
                /* translators: %1$d hours, %2$d minutes */
                __('%1$d hours, %2$d minutes', 'inr99-live-class-connector'),
                $hours, $minutes
            );
        } elseif ($minutes > 0) {
            return sprintf(
                /* translators: %d minutes */
                _n('%d minute', '%d minutes', $minutes, 'inr99-live-class-connector'),
                $minutes
            );
        } else {
            return sprintf(
                /* translators: %d seconds */
                _n('%d second', '%d seconds', $seconds, 'inr99-live-class-connector'),
                $seconds
            );
        }
    }
}
