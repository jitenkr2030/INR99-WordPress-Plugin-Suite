# INR99 Live Class Connector

Run live classes and show recordings on WordPress using INR99 live infrastructure.

## Description

INR99 Live Class Connector is a powerful WordPress plugin that seamlessly integrates your INR99 live class platform with your WordPress website. Display upcoming live sessions, allow users to join live classes directly from your site, and showcase recorded sessions in a beautiful gallery layout.

### Key Features

- **Live Schedule Display**: Show upcoming live classes in an attractive, responsive schedule view
- **One-Click Join Sessions**: Allow users to join live sessions directly from your WordPress site
- **Recordings Gallery**: Display recorded sessions with filtering, sorting, and pagination
- **User Authentication**: Seamless integration with INR99 user authentication system
- **Responsive Design**: Looks great on all devices, from desktop to mobile
- **AJAX Functionality**: Smooth, fast user experience without page reloads
- **Shortcode System**: Easy to embed using simple WordPress shortcodes

### Available Shortcodes

| Shortcode | Description |
|-----------|-------------|
| `[inr99_live]` | Display the live class schedule with upcoming sessions |
| `[inr99_live_join id="123"]` | Show join interface for a specific live session |
| `[inr99_recordings]` | Display a gallery of recorded sessions |

## Installation

### Minimum Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- INR99 Academy account with live class features enabled

### Installation Steps

1. Download the plugin files and upload them to your WordPress plugins directory, or install via the WordPress plugin repository
2. Activate the plugin through the WordPress Plugins page
3. Navigate to Settings > INR99 Live Class to configure your API credentials
4. Enter your INR99 API endpoint URL and authentication details
5. Use the shortcodes to display live classes on any page or post

### Configuration

After activation, go to **Settings > INR99 Live Class** to configure:

- **API Endpoint**: Your INR99 API endpoint URL (e.g., `https://api.inr99.academy/v1`)
- **API Key**: Your authentication API key for INR99
- **Default View**: Choose between grid or list layout for recordings
- **Timezone**: Set the timezone for displaying session times
- **Enable Chat**: Toggle live chat functionality during sessions

## Shortcode Usage

### Live Schedule Shortcode

Display upcoming live class sessions:

```
[inr99_live show_past="no" limit="10" columns="1"]
```

**Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `show_past` | string | `no` | Whether to show past sessions (`yes` or `no`) |
| `limit` | int | `10` | Number of sessions to display |
| `columns` | int | `1` | Number of columns for session display |
| `show_filter` | string | `yes` | Show date navigation filter (`yes` or `no`) |
| `show_join` | string | `yes` | Show join button for live sessions (`yes` or `no`) |

### Join Live Session Shortcode

Display a join interface for a specific live session:

```
[inr99_live_join id="123" show_info="yes" button_text="Join Now"]
```

**Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `id` | int | Required | The ID of the live session to join |
| `show_info` | string | `yes` | Show session information (`yes` or `no`) |
| `button_text` | string | `Join Live Session` | Custom text for the join button |
| `embed` | string | `no` | Embed the live player directly (`yes` or `no`) |
| `width` | string | `100%` | Width of embedded player (when embed="yes") |
| `height` | string | `600px` | Height of embedded player (when embed="yes") |

### Recordings Gallery Shortcode

Display a gallery of recorded sessions:

```
[inr99_recordings limit="12" layout="grid" columns="3"]
```

**Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `limit` | int | `12` | Number of recordings per page |
| `offset` | int | `0` | Starting offset for pagination |
| `course_id` | int | Empty | Filter by specific course ID |
| `instructor` | string | Empty | Filter by instructor name |
| `category` | string | Empty | Filter by category |
| `search` | string | Empty | Search keyword for filtering |
| `orderby` | string | `date` | Sort field (`date`, `views`, `title`, `duration`) |
| `order` | string | `DESC` | Sort direction (`ASC` or `DESC`) |
| `layout` | string | `grid` | Layout type (`grid` or `list`) |
| `columns` | int | `3` | Number of columns in grid layout |
| `show_pagination` | string | `yes` | Show pagination controls (`yes` or `no`) |
| `show_filters` | string | `yes` | Show filter controls (`yes` or `no`) |
| `show_search` | string | `yes` | Show search input (`yes` or `no`) |
| `thumbnail` | string | `yes` | Show recording thumbnails (`yes` or `no`) |
| `duration` | string | `yes` | Show duration badges (`yes` or `no`) |
| `views` | string | `yes` | Show view counts (`yes` or `no`) |
| `date` | string | `yes` | Show recording dates (`yes` or `no`) |
| `pagination_type` | string | `load_more` | Pagination type (`load_more`, `numbered`, `infinite_scroll`) |

## API Integration

### Required API Endpoints

The plugin communicates with the following INR99 API endpoints:

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/public/live/schedule` | GET | Fetch live session schedule |
| `/api/public/live/sessions/{id}` | GET | Get details of a specific session |
| `/api/public/live/join` | POST | Join a live session |
| `/api/public/live/recordings` | GET | Fetch list of recorded sessions |
| `/api/public/live/reminder` | POST | Save reminder preferences |

### Authentication

The plugin uses API key authentication with the INR99 backend. Configure your credentials in the plugin settings page. The API key should have sufficient permissions to access live class endpoints.

## Frequently Asked Questions

### How do I find the session ID for the join shortcode?

Session IDs are available from your INR99 Academy dashboard. When viewing your live sessions list, each session will have a unique ID that can be used with the `[inr99_live_join]` shortcode.

### Can I display sessions from a specific course only?

Yes, use the `course_id` parameter with the `[inr99_recordings]` shortcode to filter recordings by course:

```
[inr99_recordings course_id="45"]
```

### Are the recordings automatically updated?

Yes, the plugin automatically fetches the latest recordings from your INR99 account. You can use the built-in pagination or enable infinite scroll for automatic loading of additional recordings.

### Is the plugin compatible with page builders?

Yes, the plugin works with all popular WordPress page builders including Elementor, Divi, Gutenberg, and Beaver Builder. Simply use the shortcodes in any text or shortcode block.

### Can I customize the appearance?

The plugin includes a comprehensive CSS file that can be overridden with custom styles. You can add your own CSS to your theme or child theme to customize colors, fonts, and layouts.

## Support

If you need help with the plugin or have questions:

- Documentation: [https://docs.inr99.academy/live-class](https://docs.inr99.academy/live-class)
- Support Forum: [https://inr99.academy/support](https://inr99.academy/support)
- Email: support@inr99.academy

## Changelog

### 1.0.0
- Initial release
- Live schedule display functionality
- Session join interface
- Recordings gallery with filtering and pagination
- Responsive design
- AJAX functionality for smooth user experience

## License

This plugin is licensed under the GPL v2 or later. You are free to modify and distribute it under the terms of the license.

## Privacy Policy

This plugin connects to the INR99 Academy API to fetch and display live class information. The data transmitted includes:

- User authentication tokens (stored securely)
- Session queries (limited to necessary parameters)
- No personal data is stored on the WordPress site

For more information about INR99's privacy practices, please review their [Privacy Policy](https://inr99.academy/privacy).
