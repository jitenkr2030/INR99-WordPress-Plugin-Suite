# INR99 White-Label Launcher

Provision and brand your INR99 learning platform directly from WordPress. Create a fully white-labeled learning experience with custom domains, branding assets, and seamless site provisioning.

## Description

The INR99 White-Label Launcher transforms your WordPress site into a branded gateway for the INR99 learning platform. This plugin handles the complete provisioning workflow, enabling you to register your platform, configure branding elements, and launch a fully customized learning environment under your own domain.

White-labeling has become essential for organizations building branded educational experiences. Rather than directing users to the generic INR99 domain, this plugin enables you to maintain complete brand consistency throughout the learning journey. Users remain on your domain from initial visit through course completion, reinforcing brand recognition and trust throughout the educational experience.

The launcher operates as both a provisioning tool and an ongoing brand management interface. Initial setup connects your WordPress site to the INR99 provisioning API and configures your branded subdomain or custom domain. After provisioning, the plugin continues managing branding assets, ensuring your logo, colors, and visual identity persist across all platform touchpoints. The wizard-based interface guides users through each step, making platform setup accessible even to those without technical expertise.

## Key Features

The White-Label Launcher provides the essential infrastructure for creating branded INR99 learning environments. These features work together to simplify provisioning and maintain brand consistency over time.

**One-Click Launch**: Deploy a complete branded learning platform in minutes through an intuitive setup wizard. The wizard guides users through each provisioning step with clear instructions and real-time feedback. No technical expertise is required to launch a professional learning platform.

**Site Provisioning Wizard**: A step-by-step wizard guides users through the entire provisioning process. The wizard collects necessary information including platform name, branding preferences, and domain configuration. Each step validates input before proceeding, preventing errors that could delay provisioning. The interface provides real-time status updates as the INR99 platform provisions your branded environment.

**Custom Branding**: Upload logos and customize colors to match your brand identity. The plugin supports PNG, JPEG, and SVG formats for logo uploads. Color customization applies your brand palette across all platform touchpoints, creating a cohesive visual experience.

**Custom Domain Support**: Configure your platform to operate under your own domain rather than an INR99 subdomain. The plugin handles DNS configuration instructions, SSL certificate provisioning, and domain verification. Both subdomains (yourbrand.inr99.com) and custom domains (learn.yourbrand.com) are supported.

**Subdomain Provisioning**: Automatic setup of your custom subdomain on the INR99 infrastructure. Simply specify your desired subdomain during the wizard, and the plugin handles all technical configuration. Your platform becomes immediately accessible at your subdomain.

**Status Tracking**: Real-time provisioning progress indicators keep users informed throughout the launch process. The status display updates automatically via AJAX polling, showing completion percentage and current step details.

**Secure Integration**: Safe API communication with INR99 backend using industry-standard authentication. The plugin leverages the Cloud LMS Connector's API client for secure credential handling and encrypted communications.

**WordPress Native**: Built following WordPress coding standards and best practices. The plugin integrates seamlessly with the WordPress admin interface and respects WordPress coding conventions.

**Multisite Compatible**: Works with WordPress Multisite installations. Each subsite can have its own white-label configuration, enabling franchise or multi-brand deployments from a single WordPress network.

## Installation

The White-Label Launcher follows standard WordPress plugin installation procedures. This plugin typically installs after the Cloud LMS Connector, as the LMS connector provides the authentication infrastructure the launcher requires.

### Minimum Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- INR99 Academy account with white-label features enabled

### Installation Steps

1. Download the plugin files and upload them to your WordPress plugins directory, or install via the WordPress plugin repository.
2. Activate the plugin through the WordPress Plugins page.
3. Navigate to Settings > INR99 White-Label to configure your API credentials.
4. Enter your INR99 API endpoint URL and authentication key.
5. Add the `[inr99_white_label]` shortcode to any page where you want the launch wizard to appear.

### Prerequisites

Before using the White-Label Launcher, ensure the INR99 Cloud LMS Connector is installed and configured with valid API credentials. The launcher requires an authenticated connection to the INR99 provisioning API, which the Cloud LMS Connector handles. Without the authentication bridge, the launcher cannot provision or manage your white-label platform.

## Configuration

After activation, access the launcher through INR99 White-Label in your WordPress admin menu. The configuration process involves connecting to the INR99 API and setting up the provisioning wizard.

### API Configuration

Configure your API credentials in the plugin settings. Navigate to Settings > INR99 White-Label to access configuration options.

| Setting | Description |
|---------|-------------|
| **API Endpoint** | Your INR99 API endpoint URL (provided by INR99) |
| **API Key** | Your authentication API key for INR99 |
| **Environment** | Choose between Production and Staging environments |

The API credentials authorize your WordPress site to communicate with the INR99 provisioning infrastructure. Obtain these credentials from your INR99 account dashboard under the Developer or API section.

### Wizard Shortcode

Place the white-label wizard on any page using the shortcode:

```
[inr99_white_label]
```

This displays the complete white-label setup wizard with all options enabled. Users visiting this page can register their institute and launch their branded platform.

## Usage

The White-Label Launcher operates through both the WordPress admin interface for configuration and a frontend shortcode for the provisioning wizard.

### Admin Interface

The admin interface provides configuration and status monitoring. Access features through the Settings > INR99 White-Label menu in your WordPress admin sidebar.

**API Settings**: Configure API endpoint, authentication key, and environment selection. These settings enable communication with the INR99 provisioning infrastructure.

**Status Display**: View current provisioning status and platform details. The status section shows whether a platform is already provisioned and provides links to manage existing configurations.

### Frontend Wizard

The `[inr99_white_label]` shortcode displays the complete provisioning wizard. Users completing the wizard go through several steps:

**Step 1: Registration**: Users fill in their institute information including the institute name, administrator details, and contact information. This data is sent to the INR99 backend to create the institute account.

**Step 2: Branding Customization**: Users customize their platform branding by uploading a logo and selecting a brand color. These visual elements apply to the white-label platform. The plugin supports PNG, JPEG, and SVG formats for logo upload, with a maximum file size of 2MB.

**Step 3: Subdomain Setup**: Users specify their desired subdomain, for example "myacademy," which becomes part of their platform URL at myacademy.inr99.com. The subdomain is checked for availability before proceeding.

**Step 4: Provisioning**: After submission, the plugin shows a progress indicator while the INR99 backend provisions the new platform. Real-time status updates display progress through the provisioning stages.

**Step 5: Launch Complete**: Once provisioning is complete, users receive a success message with a link to their new white-label control panel. The platform is immediately accessible at the configured subdomain or custom domain.

## API Integration

The plugin communicates with the INR99 provisioning API to create and manage white-label platforms. Understanding this integration helps with troubleshooting and advanced configuration.

### Required API Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/public/white-label/register` | POST | Register a new institute with branding |
| `/api/public/white-label/status` | GET | Check provisioning status |
| `/api/public/white-label/branding` | POST | Update institute branding |
| `/api/public/white-label/domain` | POST | Configure custom domain settings |

### Authentication

The plugin uses API key authentication with the INR99 backend. Configure your credentials in the plugin settings page. The API key should have sufficient permissions to access white-label endpoints. When the Cloud LMS Connector is active, authentication tokens are shared between plugins.

## File Structure

The plugin follows WordPress coding standards with a focused directory structure optimized for the provisioning workflow.

```
inr99-white-label-launcher/
├── inr99-white-label-launcher.php      # Main plugin bootstrap file
├── README.md                           # This documentation file
├── uninstall.php                       # Cleanup on plugin deletion
├── admin/
│   ├── class-admin-settings.php       # Admin settings interface
│   └── index.php                      # Security file
├── assets/
│   ├── css/
│   │   ├── admin.css                  # Admin interface styles
│   │   └── frontend.css               # Frontend wizard styles
│   └── js/
│       ├── admin.js                   # Admin JavaScript functionality
│       └── frontend.js                # Wizard JavaScript functionality
├── includes/
│   └── class-api-client.php           # API communication
├── languages/
│   └── index.php                      # Translation files
└── shortcodes/
    └── class-shortcode-launcher.php   # [inr99_white_label] shortcode
```

## Frequently Asked Questions

**How long does the provisioning process take?**
The provisioning process typically takes between 30 seconds and 2 minutes, depending on system load. The plugin shows real-time progress and automatically updates when the platform is ready.

**Can I change my subdomain after launching?**
The subdomain is a permanent identifier for your platform and cannot be changed after provisioning. Choose your subdomain carefully during the initial setup. Custom domains, however, can be modified through the admin interface.

**What image formats are supported for the logo?**
The plugin supports PNG, JPEG, and SVG formats for logo upload. For best results, use a PNG with a transparent background or a high-quality JPEG. The maximum file size for logo uploads is 2MB.

**Can I use this on a WordPress Multisite?**
Yes, the plugin is fully compatible with WordPress Multisite. Each subsite can have its own white-label configuration, enabling franchise or multi-brand deployments from a single WordPress network.

**What happens if provisioning fails?**
If provisioning fails, the plugin displays an error message with options to retry. Common failure causes include network connectivity issues, invalid API credentials, or subdomain unavailability. If problems persist, contact INR99 support for assistance.

**Do I need the Cloud LMS Connector to use this plugin?**
Yes, the White-Label Launcher requires the Cloud LMS Connector for API authentication. Install and configure the Cloud LMS Connector first, then install the White-Label Launcher.

## Changelog

### 1.0.0
- Initial release
- White-label registration functionality
- Branding customization (logo and colors)
- Subdomain provisioning
- Real-time status polling
- Admin settings interface
- Multisite compatibility
- AJAX-powered wizard interface

## License

This plugin requires a valid INR99 license for white-label platform operation. The licensing is managed through the INR99 Licensing Manager plugin, which handles license validation and tier enforcement. White-label features require an appropriate license tier from INR99.

## Privacy Policy

This plugin connects to the INR99 Academy API to register and provision white-label platforms. The data transmitted includes:

- Institute registration information (name, email, phone)
- Branding assets (logo images, color preferences)
- Subdomain preferences

No personal data is stored on the WordPress site itself. All data is transmitted securely to the INR99 backend for processing. For more information about INR99's privacy practices, please review their Privacy Policy.
