# INR99 PPTX to Video Converter

A powerful WordPress plugin that allows users to convert PowerPoint presentations (PPTX/PPT) into professional videos using the INR99 Academy API.

## Description

INR99 PPTX to Video Converter integrates seamlessly with your WordPress site, enabling users to upload PowerPoint presentations and convert them into high-quality videos. The plugin handles the entire conversion process through the INR99 Academy API, providing users with downloadable video files in various quality options.

### Key Features

- **Easy Upload**: Simple drag-and-drop interface for PPTX file uploads
- **Multiple Quality Options**: Choose from 720p, 1080p, 1440p, and 2160p video quality
- **User Dashboard**: Comprehensive admin interface for managing conversions
- **Job History**: Track all conversion jobs with detailed status information
- **Usage Quotas**: Configure monthly limits for free users
- **Pro Licensing**: Unlock unlimited conversions with a Pro license
- **Responsive Design**: Works perfectly on all devices
- **AJAX Processing**: Real-time progress updates without page reloads

## Installation

### Minimum Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher

### Automatic Installation

1. Log in to your WordPress dashboard
2. Navigate to Plugins > Add New
3. Search for "INR99 PPTX Converter"
4. Click "Install Now" and activate the plugin

### Manual Installation

1. Download the plugin ZIP file
2. Navigate to Plugins > Add New
3. Click "Upload Plugin"
4. Choose the downloaded ZIP file
5. Click "Install Now" and activate the plugin

### Manual File Installation

1. Extract the ZIP file to your WordPress plugins directory
2. Upload the `inr99-pptx-video-connector` folder to `/wp-content/plugins/`
3. Activate the plugin from the WordPress admin plugins page

## Configuration

### API Setup

1. Log in to your INR99 Academy account at [inr99.academy](https://inr99.academy)
2. Navigate to your account dashboard
3. Generate an API key from the API section
4. In WordPress admin, go to INR99 PPTX Converter > Settings > API Configuration
5. Enter your API key and save settings

### License Setup

1. Purchase a Pro license from INR99 Academy
2. Go to INR99 PPTX Converter > Settings > License
3. Enter your license key and email address
4. Click "Check License" to validate

### Usage Quotas

1. Navigate to INR99 PPTX Converter > Settings > Usage Quotas
2. Set the monthly upload quota for free users (default: 10)
3. Save settings

## Usage

### Shortcodes

#### Upload Form

Display the PPTX upload form on any page or post:

```
[inr99_pptx_upload]
```

**Attributes:**
- `quality` - Default video quality (default: 1080p)
- `show_quality` - Show quality dropdown (default: true)
- `button_text` - Custom button text

**Example:**
```
[inr99_pptx_upload quality="1080p" show_quality="true" button_text="Convert My Presentation"]
```

#### Video Gallery

Display user's converted videos:

```
[inr99_pptx_gallery]
```

**Attributes:**
- `limit` - Number of videos per page (default: 12)
- `show_status` - Show job status (default: true)
- `show_download` - Show download button (default: true)
- `columns` - Number of gallery columns (default: 3)

**Example:**
```
[inr99_pptx_gallery limit="12" columns="3" show_download="true"]
```

#### Job History

Display conversion history table:

```
[inr99_pptx_history]
```

**Attributes:**
- `limit` - Number of entries per page (default: 20)
- `show_quality` - Show video quality (default: true)
- `show_status` - Show status column (default: true)
- `show_download` - Show download link (default: true)
- `show_date` - Show date column (default: true)

**Example:**
```
[inr99_pptx_history limit="20" show_quality="true" show_download="true"]
```

## Admin Interface

### Dashboard

The dashboard provides an overview of:
- License status
- Monthly usage statistics
- Completed conversions today
- Jobs currently processing
- Recent conversion jobs

### Settings

Configure the plugin through the settings pages:
- **API Configuration**: Set API endpoint and key
- **License**: Manage Pro license
- **Usage Quotas**: Set monthly limits
- **General Settings**: Configure default quality and auto-deletion

### Job History

View and manage all conversion jobs:
- Filter by status (Pending, Processing, Completed, Failed)
- Search by filename or job ID
- Retry failed jobs
- Delete old jobs
- View detailed job information

## Video Quality Options

| Quality | Resolution | Recommended For | License Required |
|---------|------------|-----------------|------------------|
| 720p    | 1280x720   | Social media, web | Free |
| 1080p   | 1920x1080  | YouTube, presentations | Free |
| 1440p   | 2560x1440  | High-quality display | Pro |
| 2160p   | 3840x2160  | 4K displays | Pro |

## API Integration

The plugin communicates with the INR99 Academy API for video conversion:

- **API Endpoint**: https://api.inr99.academy/v1
- **Authentication**: API key
- **File Formats**: PPTX, PPT
- **Maximum File Size**: 50MB
- **Processing Time**: Depends on file size and complexity

## Frequently Asked Questions

### Can I use this plugin without an API key?

No, the plugin requires a valid API key from INR99 Academy to process conversions.

### Is there a free tier?

Yes, the free tier includes 10 conversions per month with up to 1080p quality.

### How long does conversion take?

Conversion time depends on the complexity of your presentation and the chosen quality. Most presentations convert within 2-5 minutes.

### Can I convert password-protected PPTX files?

No, password-protected files cannot be converted. Please remove password protection before uploading.

### Where are the converted videos stored?

Converted videos are hosted on the INR99 Academy servers. The links are provided to users after conversion.

### What happens to videos after conversion?

By default, videos are automatically deleted after 24 hours. You can adjust this in Settings > General Settings.

## Support

### Documentation

Full documentation is available at: https://docs.inr99.academy/pptx-converter

### Support Forum

Get help from the community: https://inr99.academy/support

### Contact

For direct support: https://inr99.academy/contact

## Changelog

### 1.0.0
- Initial release
- PPTX to video conversion functionality
- Admin dashboard and settings
- User gallery and history
- AJAX-based progress tracking
- Multi-quality support (720p-4K)
- Usage quota management
- Pro licensing system

## License

This plugin is licensed under the GPL v2 or later.

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with this program; if not, write to the Free Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.

## Credits

Developed by [INR99 Academy](https://inr99.academy)

---

**Note**: This plugin requires an active INR99 Academy account and API key to function. Visit [inr99.academy](https://inr99.academy) to create an account and get your API credentials.
