# INR99 Live Class Connector

Run live classes and show recordings on WordPress using INR99 live infrastructure. Display upcoming sessions, enable one-click joining, and showcase recordings in an attractive gallery layout.

## Description

The INR99 Live Class Connector integrates your WordPress site with the INR99 live class platform, enabling seamless delivery of real-time educational sessions. This plugin handles the complete lifecycle of live class management, from displaying upcoming schedules to embedding join interfaces and archiving recordings for on-demand access.

Live online education has become essential for modern learning platforms, and this connector bridges the gap between your WordPress frontend and the robust INR99 live streaming infrastructure. Students can view upcoming sessions, receive reminders, and join classes directly from your website without navigating to external platforms. After sessions conclude, recordings automatically become available in a searchable, filterable gallery, extending the value of each session indefinitely.

The plugin emphasizes user experience with responsive design that adapts to desktop, tablet, and mobile devices. AJAX functionality provides smooth, fast interactions without page reloads, while the shortcode system offers maximum flexibility for placement and customization. Whether you run individual webinar sessions, recurring class meetings, or full course schedules, the Live Class Connector provides the tools to manage and display them professionally.

## Key Features

The Live Class Connector provides comprehensive functionality for managing live educational content through WordPress. These features work together to create a complete live learning experience for students and streamlined management for instructors.

**Live Schedule Display**: Present upcoming sessions in an attractive, responsive schedule view that students can easily browse. The schedule shows session titles, times, instructors, and available actions. Date navigation allows students to filter by upcoming days, past sessions, or specific date ranges. The display updates automatically as sessions are added, modified, or completed on the INR99 platform.

**One-Click Join Sessions**: Allow users to join live sessions directly from your WordPress site. The join interface handles authentication with the INR99 platform and either launches the session in a new window or embeds the live player directly on the page. This eliminates friction in the learning experience and keeps students focused on your WordPress site throughout their educational journey.

**Recordings Gallery**: After sessions conclude, recordings automatically appear in a gallery view that supports filtering, sorting, and pagination. Students can search recordings by title, filter by course or instructor, and browse by date. Each recording card shows duration, view count, and the date it was recorded, helping students find relevant content quickly.

**User Authentication Integration**: The plugin integrates seamlessly with the INR99 user authentication system, automatically handling session tokens and permissions. Users who are logged into WordPress through the Cloud LMS Connector can join sessions and access recordings without additional authentication. The system respects INR99 access controls, ensuring only authorized users can join restricted sessions.

**AJAX-Powered Interface**: All frontend interactions use AJAX for smooth, responsive user experience. Students can browse the schedule, filter recordings, and load additional pages without full page refreshes. This creates a modern, app-like feel that keeps students engaged with your content.

**Comprehensive Shortcode System**: Three distinct shortcodes cover all primary use cases. The schedule shortcode displays upcoming sessions with customizable filters. The join shortcode provides a dedicated interface for joining specific sessions. The recordings shortcode creates a full gallery with extensive customization options.

## Installation

Installing the Live Class Connector follows standard WordPress plugin procedures. The plugin integrates with the Cloud LMS Connector but can function independently for sites that only need live class features.

### Method 1: WordPress Admin Upload

Navigate to Plugins > Add New in your WordPress admin dashboard. Click "Upload Plugin" and select the downloaded ZIP file containing the inr99-live-class-connector directory. After uploading, click "Activate Plugin" to enable the plugin. The activation process initializes default options and registers the plugin's custom rewrite rules.

### Method 2: Manual Installation

Upload the inr99-live-class-connector folder to your WordPress installation's wp-content/plugins/ directory using FTP, SSH, or your hosting file manager. After the upload completes, activate the plugin through the WordPress admin Plugins page. The plugin requires no additional setup beyond activation for basic functionality.

### Dependencies

For full functionality, install the INR99 Cloud LMS Connector alongside this plugin. The Cloud LMS Connector handles user authentication, and the Live Class Connector leverages that infrastructure for session access. The Live Class Connector can operate independently but will prompt users to authenticate through INR99 if the authentication bridge is not available.

## Configuration

After activation, access the plugin settings through INR99 Live > Settings in your WordPress admin menu. Configuration involves connecting to the INR99 API and customizing display preferences.

### API Configuration

The plugin requires API credentials to communicate with the INR99 live class infrastructure. Obtain these credentials from your INR99 account dashboard under the API or Developer section. You will receive an API endpoint URL, key, and secret that authorize your site to access live class data.

In the WordPress admin, navigate to INR99 Live > Settings > API Configuration. Enter your API endpoint URL in the designated field, typically formatted as `https://api.inr99.academy/v1` or similar. Enter your API key and secret in the corresponding fields. Select your server region if prompted. Click "Save & Test" to verify the connection. Successful testing displays a confirmation message with your site registration status.

### Display Settings

The display settings control how live class content appears on your site. Access these settings through INR99 Live > Settings > Display. Options include default timezone for session times, date format preferences, and default view layouts.

The timezone setting ensures session times display correctly for your audience. The plugin attempts to detect your WordPress timezone but allows manual override if needed. All session times convert from the INR99 platform's native timezone to the selected display timezone.

Layout options control the default appearance of schedule and recording displays. Choose between grid and list views, set default column counts, and configure which metadata elements appear in each card. These defaults apply when users view content, but shortcode parameters can override these settings for specific instances.

### Reminder Settings

Configure how session reminders are handled through INR99 Live > Settings > Reminders. The plugin supports browser-based notifications and email reminders for upcoming sessions.

Browser notifications require user permission and can be enabled or disabled per user through their account settings. Email reminders are configured at the admin level, with options for how far in advance reminders are sent and which sessions trigger notifications.

## Usage

The plugin provides three shortcodes for displaying live class content on your WordPress site. Each shortcode supports parameters for customization and works with both the classic editor and block editor.

### Live Schedule Shortcode

The `[inr99_live]` shortcode displays upcoming live class sessions with a comprehensive interface. This shortcode is ideal for dedicated schedule pages or sections highlighting upcoming sessions.

```
[inr99_live show_past="no" limit="10" columns="1" show_filter="yes" show_join="yes"]
```

**Parameters**:

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `show_past` | string | `no` | Whether to show past sessions (`yes` or `no`) |
| `limit` | int | `10` | Number of sessions to display per page |
| `columns` | int | `1` | Number of columns for session display |
| `show_filter` | string | `yes` | Show date navigation filter |
| `show_join` | string | `yes` | Show join button for live sessions |
| `category` | string | empty | Filter by specific category ID |
| `instructor` | int | empty | Filter by specific instructor ID |

**Example Usage**:

Display upcoming sessions in a two-column grid, limited to 12 sessions:

```
[inr99_live limit="12" columns="2" show_filter="yes"]
```

### Join Session Shortcode

The `[inr99_live_join]` shortcode displays a join interface for a specific live session. This shortcode is useful on dedicated session pages or when embedding the player within course content.

```
[inr99_live_join id="123" show_info="yes" button_text="Join Now" embed="no" width="100%" height="600px"]
```

**Parameters**:

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `id` | int | Required | The ID of the live session to join |
| `show_info` | string | `yes` | Show session information above the join interface |
| `button_text` | string | `Join Live Session` | Custom text for the join button |
| `embed` | string | `no` | Embed the live player directly (`yes` or `no`) |
| `width` | string | `100%` | Width of embedded player |
| `height` | string | `600px` | Height of embedded player |

**Example Usage**:

Embed a specific session directly on the page:

```
[inr99_live_join id="456" embed="yes" width="100%" height="700px"]
```

### Recordings Gallery Shortcode

The `[inr99_recordings]` shortcode displays a gallery of recorded sessions with extensive filtering and sorting options. This shortcode provides the primary interface for accessing on-demand content.

```
[inr99_recordings limit="12" layout="grid" columns="3" show_pagination="yes" show_filters="yes"]
```

**Parameters**:

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `limit` | int | `12` | Number of recordings per page |
| `offset` | int | `0` | Starting offset for pagination |
| `course_id` | int | empty | Filter by specific course ID |
| `instructor` | string | empty | Filter by instructor name or ID |
| `category` | string | empty | Filter by category slug or ID |
| `search` | string | empty | Search keyword for filtering |
| `orderby` | string | `date` | Sort field (`date`, `views`, `title`, `duration`) |
| `order` | string | `DESC` | Sort direction (`ASC` or `DESC`) |
| `layout` | string | `grid` | Layout type (`grid` or `list`) |
| `columns` | int | `3` | Number of columns in grid layout |
| `show_pagination` | string | `yes` | Show pagination controls |
| `show_filters` | string | `yes` | Show filter controls |
| `show_search` | string | `yes` | Show search input |
| `thumbnail` | string | `yes` | Show recording thumbnails |
| `duration` | string | `yes` | Show duration badges |
| `views` | string | `yes` | Show view counts |
| `date` | string | `yes` | Show recording dates |
| `pagination_type` | string | `load_more` | Pagination type (`load_more`, `numbered`, `infinite_scroll`) |

**Example Usage**:

Display recordings from a specific course with filtering enabled:

```
[inr99_recordings course_id="42" limit="24" columns="4" show_filters="yes"]
```

## API Integration

The plugin communicates with the INR99 API to retrieve session data, handle authentication, and process recording information. Understanding the API integration helps with troubleshooting and advanced customization.

### Required API Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/public/live/schedule` | GET | Fetch live session schedule |
| `/api/public/live/sessions/{id}` | GET | Get details of a specific session |
| `/api/public/live/join` | POST | Generate join URL or embed code |
| `/api/public/live/recordings` | GET | Fetch list of recorded sessions |
| `/api/public/live/reminder` | POST | Save reminder preferences |

### Authentication

The plugin uses API key authentication with the INR99 backend. Configure credentials in the plugin settings page. The API key should have sufficient permissions to access live class endpoints. When the Cloud LMS Connector is active, authentication tokens are shared between plugins, providing seamless access for logged-in users.

## File Structure

The plugin follows WordPress coding standards with a clear directory structure that separates concerns and facilitates maintenance.

```
inr99-live-class-connector/
├── inr99-live-class-connector.php      # Main plugin bootstrap file
├── README.md                           # This documentation file
├── uninstall.php                       # Cleanup on plugin deletion
├── admin/
│   ├── class-admin-menu.php           # Admin menu registration
│   ├── index.php                      # Security file
│   └── views/
│       ├── dashboard-page.php         # Dashboard overview template
│       ├── schedule-page.php          # Schedule management template
│       └── settings-page.php          # Settings page template
├── assets/
│   ├── frontend.css                   # Public-facing styles
│   └── frontend.js                    # Public JavaScript functionality
├── includes/
│   ├── class-api-client.php           # API communication
│   ├── class-schedule-manager.php     # Schedule data handling
│   ├── class-session-manager.php      # Session data handling
│   └── index.php                      # Security file
├── languages/
│   └── index.php                      # Translation files
└── shortcodes/
    ├── class-shortcode-join.php       # [inr99_live_join] shortcode
    ├── class-shortcode-live.php       # [inr99_live] shortcode
    ├── class-shortcode-recordings.php # [inr99_recordings] shortcode
    ├── index.php                      # Security file
    └── partials/
        ├── index.php                  # Security file
        └── recording-card.php         # Recording card template
```

## Frequently Asked Questions

**How do I find the session ID for the join shortcode?**
Session IDs are available from your INR99 Academy dashboard. When viewing your live sessions list, each session has a unique ID displayed in the admin interface. Alternatively, the schedule shortcode can display session IDs for reference.

**Can I display sessions from a specific course only?**
Yes, use the `course_id` parameter with the recordings shortcode to filter by course. The schedule shortcode also supports filtering by category or instructor, which often corresponds to course groupings.

**Are recordings automatically updated?**
Yes, the plugin automatically fetches the latest recordings from your INR99 account based on the configured sync schedule. Use the built-in pagination or enable infinite scroll for automatic loading of additional recordings.

**Is the plugin compatible with page builders?**
Yes, the plugin works with Elementor, Divi, Gutenberg, Beaver Builder, and other popular page builders. Simply use the shortcodes in any text or shortcode block provided by your page builder.

**Can I customize the appearance?**
The plugin includes comprehensive CSS that can be overridden with custom styles. Add CSS to your theme's stylesheet or the WordPress Customizer to modify colors, fonts, layouts, and spacing.

## Changelog

### 1.0.0
- Initial release
- Live schedule display functionality
- Session join interface with embed support
- Recordings gallery with filtering and pagination
- Responsive design for all devices
- AJAX functionality for smooth user experience
- Admin settings and configuration
- API integration for INR99 live class platform

## License

This plugin requires a valid INR99 license for full functionality. The licensing is managed through the INR99 Licensing Manager plugin, which handles license validation and tier enforcement.
