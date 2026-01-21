# INR99 PPTX Video Connector

Convert PowerPoint presentations into professional videos using the INR99 Academy API. Enable users to upload PPTX files and receive high-quality video output with quality options from 720p to 4K resolution.

## Description

The INR99 PPTX Video Connector adds powerful media processing capabilities to your WordPress site. Users can upload PowerPoint presentations (PPTX and PPT formats) and convert them into professional videos through the INR99 Academy API. The plugin handles the entire conversion workflow, from file upload through processing to video delivery, providing a seamless user experience.

Video content has become essential for modern education and marketing, yet creating professional videos from presentations remains technically challenging for many content creators. This plugin solves that challenge by leveraging the INR99 cloud infrastructure to perform complex video rendering while maintaining a simple WordPress interface for users. Content creators avoid installing desktop software, learning video editing tools, or managing render times on their own computers.

The plugin serves multiple use cases across educational and business contexts. Course creators convert lesson presentations into on-demand video content that students can watch on any device. Businesses transform sales decks and marketing materials into engaging video content for social media and websites. Trainers repurpose existing presentation libraries into video courses without starting from scratch.

## Key Features

The PPTX Video Connector provides comprehensive functionality for converting presentations to video and managing the conversion workflow within WordPress.

**Easy Upload Interface**: A simple drag-and-drop interface enables users to upload PPTX files without navigating complex upload forms. The interface provides immediate feedback on file selection, validates file types and sizes, and shows upload progress in real-time. Uploaded files are securely transmitted to the INR99 API for processing.

**Multiple Quality Options**: Choose from five video quality settings to match your output requirements. Quality options include 480p for mobile and small file sizes, 720p for standard web video, 1080p for high-definition display, 1440p for high-resolution monitors, and 2160p (4K) for premium content. Higher qualities produce larger files and require longer processing time.

**User Dashboard**: A comprehensive admin interface provides users with full visibility into their conversion history. The dashboard shows current jobs with status, completed conversions with download links, and usage statistics including monthly limits. Users can monitor progress, retry failed jobs, and manage their video library.

**Job History Tracking**: Every conversion job is tracked with detailed status information. Users can filter jobs by status (pending, processing, completed, failed), search by filename or job ID, and view detailed information about each conversion. Failed jobs include error information and retry options.

**Usage Quotas**: Configure monthly upload limits for free users through the admin interface. The plugin tracks usage per user and prevents additional uploads when limits are reached. Pro users with valid licenses bypass these restrictions, enabling unlimited conversion capacity.

**Pro Licensing System**: The plugin integrates with the INR99 Licensing Manager to enforce Pro tier features. Only licensed users can access higher quality settings (1440p and 2160p) and unlimited conversions. This creates a clear value proposition for Pro subscriptions.

**AJAX Processing**: Real-time progress updates keep users informed without page refreshes. The interface polls job status during processing and automatically updates the display when conversions complete. Failed jobs include detailed error information for troubleshooting.

**Responsive Design**: The plugin interface adapts to all device sizes, from desktop monitors to mobile phones. Users can initiate conversions and monitor progress from any device, making video creation accessible in any context.

## Installation

The PPTX Video Connector follows standard WordPress plugin installation procedures. The plugin requires the INR99 Licensing Manager for full functionality, including quality tier enforcement and usage tracking.

### Minimum Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- INR99 Academy account with API access
- INR99 Licensing Manager plugin (recommended)

### Installation Steps

1. Download the plugin files and upload them to your WordPress plugins directory, or install via the WordPress plugin repository.
2. Activate the plugin through the WordPress Plugins page.
3. Navigate to INR99 PPTX > Settings to configure your API credentials.
4. Enter your INR99 API endpoint URL and authentication key.
5. Configure usage quotas and default settings.
6. Add the conversion shortcodes to pages where you want the upload interface to appear.

### Dependencies

For full functionality including license enforcement and Pro tier access, install the INR99 Licensing Manager before or alongside this plugin. Without the licensing plugin, all features are accessible but usage quotas cannot be enforced based on license tier.

## Configuration

After activation, access the plugin settings through INR99 PPTX in your WordPress admin menu. Configuration involves API setup, license integration, and usage quota settings.

### API Setup

Configure your API credentials to enable communication with the INR99 conversion infrastructure. Navigate to INR99 PPTX > Settings > API Configuration.

1. Log in to your INR99 Academy account at inr99.academy.
2. Navigate to your account dashboard or API section.
3. Generate an API key from the API settings.
4. In WordPress admin, go to INR99 PPTX > Settings > API Configuration.
5. Enter your API key and save settings.

The API endpoint is typically pre-configured but can be adjusted if your INR99 account uses a regional server.

### License Setup

For license enforcement and Pro feature access, configure the INR99 Licensing Manager integration. Navigate to INR99 PPTX > Settings > License.

1. Ensure the INR99 Licensing Manager is installed and activated.
2. Navigate to INR99 PPTX > Settings > License in your WordPress admin.
3. License settings are inherited from the Licensing Manager plugin.
4. Verify license status to ensure Pro features are available.

### Usage Quotas

Configure monthly upload limits for free users through INR99 PPTX > Settings > Usage Quotas.

| Setting | Description | Default |
|---------|-------------|---------|
| **Monthly Quota** | Number of conversions allowed per month for free users | 10 |
| **Enforce Quotas** | Whether to enforce monthly limits | Enabled |
| **Reset Day** | Day of month when quotas reset | 1 |

Pro users with valid licenses bypass these quotas regardless of settings.

## Usage

The plugin provides three shortcodes for displaying conversion interfaces on your WordPress site. Each shortcode supports parameters for customization.

### Upload Form Shortcode

Display the PPTX upload form on any page or post:

```
[inr99_pptx_upload]
```

**Attributes**:

| Attribute | Type | Default | Description |
|-----------|------|---------|-------------|
| `quality` | string | `1080p` | Default video quality |
| `show_quality` | bool | `true` | Show quality dropdown |
| `button_text` | string | `Convert Presentation` | Custom button text |

**Example**:

```
[inr99_pptx_upload quality="1080p" show_quality="true" button_text="Convert My Presentation"]
```

### Video Gallery Shortcode

Display the user's converted videos:

```
[inr99_pptx_gallery]
```

**Attributes**:

| Attribute | Type | Default | Description |
|-----------|------|---------|-------------|
| `limit` | int | `12` | Number of videos per page |
| `show_status` | bool | `true` | Show job status |
| `show_download` | bool | `true` | Show download button |
| `columns` | int | `3` | Number of gallery columns |

**Example**:

```
[inr99_pptx_gallery limit="12" columns="3" show_download="true"]
```

### Job History Shortcode

Display the conversion history table:

```
[inr99_pptx_history]
```

**Attributes**:

| Attribute | Type | Default | Description |
|-----------|------|---------|-------------|
| `limit` | int | `20` | Number of entries per page |
| `show_quality` | bool | `true` | Show video quality column |
| `show_status` | bool | `true` | Show status column |
| `show_download` | bool | `true` | Show download link column |
| `show_date` | bool | `true` | Show date column |

**Example**:

```
[inr99_pptx_history limit="20" show_quality="true" show_download="true"]
```

## Video Quality Options

The plugin supports five quality levels, each suited to different use cases and license requirements.

| Quality | Resolution | Recommended For | License Required |
|---------|------------|-----------------|------------------|
| 480p | 854x480 | Mobile viewing, small file size | Free |
| 720p | 1280x720 | Standard web video | Free |
| 1080p | 1920x1080 | YouTube, presentations | Free |
| 1440p | 2560x1440 | High-quality display | Pro |
| 2160p (4K) | 3840x2160 | Premium content, large displays | Pro |

Pro licenses unlock access to 1440p and 2160p quality options. Free users are limited to 1080p and below.

## Admin Interface

The admin interface provides comprehensive management capabilities for the plugin.

### Dashboard

The main dashboard provides an overview of:

- License status (for Pro feature access)
- Monthly usage statistics
- Completed conversions today
- Jobs currently processing
- Recent conversion jobs with status

### Settings

Configure the plugin through the settings pages:

- **API Configuration**: Set API endpoint and key
- **License**: Manage Pro license connection
- **Usage Quotas**: Set monthly limits for free users
- **General Settings**: Configure default quality and auto-deletion

### Job History

View and manage all conversion jobs:

- Filter by status (Pending, Processing, Completed, Failed)
- Search by filename or job ID
- Retry failed jobs
- Delete old jobs
- View detailed job information

## API Integration

The plugin communicates with the INR99 Academy API for video conversion processing.

### API Details

- **API Endpoint**: https://api.inr99.academy/v1 (or regional equivalent)
- **Authentication**: API key
- **File Formats**: PPTX, PPT
- **Maximum File Size**: 50MB
- **Processing Time**: Depends on file size and complexity, typically 2-5 minutes

### Endpoints Used

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/public/pptx/upload` | POST | Upload PPTX file for conversion |
| `/api/public/pptx/status` | GET | Check job status |
| `/api/public/pptx/download` | GET | Get download URL for completed video |
| `/api/public/pptx/usage` | GET | Get user's monthly usage statistics |

## File Structure

The plugin follows WordPress coding standards with a clear directory structure that separates concerns.

```
inr99-pptx-video-connector/
├── inr99-pptx-video-connector.php      # Main plugin bootstrap file
├── README.md                           # This documentation file
├── uninstall.php                       # Cleanup on plugin deletion
├── admin/
│   ├── class-admin-menu.php           # Admin menu registration
│   ├── index.php                      # Security file
│   ├── assets/
│   │   ├── css/
│   │   │   └── admin.css              # Admin styles
│   │   └── js/
│   │       └── admin.js               # Admin JavaScript
│   └── views/
│       ├── dashboard-page.php         # Dashboard template
│       ├── jobs-page.php              # Job management template
│       └── settings-page.php          # Settings template
├── assets/
│   ├── css/
│   └── js/
├── includes/
│   ├── class-api-client.php           # API communication
│   ├── class-job-manager.php          # Job queue management
│   ├── class-license-manager.php      # License enforcement
│   ├── class-upload-handler.php       # File upload processing
│   └── index.php                      # Security file
├── languages/
├── shortcodes/
│   ├── class-shortcode-gallery.php    # [inr99_pptx_gallery]
│   ├── class-shortcode-history.php    # [inr99_pptx_history]
│   ├── class-shortcode-upload.php     # [inr99_pptx_upload]
│   ├── index.php                      # Security file
│   └── assets/
│       ├── css/
│       │   └── frontend.css           # Frontend styles
│       └── js/
│           └── frontend.js            # Frontend JavaScript
```

## Frequently Asked Questions

**Can I use this plugin without an API key?**
No, the plugin requires a valid API key from INR99 Academy to process conversions. Visit inr99.academy to create an account and get your API credentials.

**Is there a free tier?**
Yes, the free tier includes 10 conversions per month with up to 1080p quality. Pro licenses provide unlimited conversions with access to 4K quality.

**How long does conversion take?**
Conversion time depends on the complexity of your presentation and the chosen quality. Most presentations convert within 2-5 minutes. The interface shows real-time progress during processing.

**Can I convert password-protected PPTX files?**
No, password-protected files cannot be converted. Please remove password protection before uploading.

**Where are the converted videos stored?**
Converted videos are hosted on the INR99 Academy servers. The download links are provided to users after conversion. Videos can be downloaded and hosted on your own servers if needed.

**What happens to videos after conversion?**
By default, videos remain available on the INR99 servers indefinitely. Configure auto-deletion settings in the admin interface to automatically remove old videos and free up storage.

**What file formats are supported?**
The plugin supports PPTX (PowerPoint 2007 and later) and PPT (PowerPoint 97-2003) formats.

**What is the maximum file size?**
The maximum upload size is 50MB. Larger presentations should be optimized or split into multiple files.

## Changelog

### 1.0.0
- Initial release
- PPTX to video conversion functionality
- Admin dashboard and settings
- User gallery and history
- AJAX-based progress tracking
- Multi-quality support (480p to 4K)
- Usage quota management
- Pro licensing system integration

## License

This plugin requires a valid INR99 license for full functionality. The licensing is managed through the INR99 Licensing Manager plugin, which handles license validation and tier enforcement. Pro features including 4K quality and unlimited conversions require a Pro license.

## Privacy Policy

This plugin connects to the INR99 Academy API for video conversion. The data transmitted includes:

- File uploads (PPTX/PPT files)
- User authentication tokens
- Job metadata (filenames, quality settings, timestamps)

No personal data is stored on the WordPress site beyond standard WordPress user data. Uploaded files and converted videos are stored on INR99 servers according to their privacy policy. For more information, please review the INR99 Privacy Policy.
