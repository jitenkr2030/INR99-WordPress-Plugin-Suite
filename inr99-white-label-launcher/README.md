# INR99 White-Label Launcher

Launch a full branded learning platform from WordPress with one click.

## Description

INR99 White-Label Launcher is a powerful WordPress plugin that enables training institutes, coaches, and educators to launch their own branded learning platform directly from their WordPress website. The plugin provides a seamless setup wizard that connects to the INR99 infrastructure, handling all the technical complexity of subdomain provisioning, branding customization, and platform deployment.

### Key Features

- **One-Click Launch**: Deploy a complete branded learning platform in minutes
- **Custom Branding**: Upload logos and customize colors to match your brand
- **Subdomain Provisioning**: Automatic setup of your custom subdomain
- **Status Tracking**: Real-time provisioning progress indicators
- **Secure Integration**: Safe API communication with INR99 backend
- **WordPress Native**: Built following WordPress coding standards and best practices
- **Multisite Compatible**: Works with WordPress Multisite installations

### Shortcode

```
[inr99_white_label]
```

Simply add this shortcode to any page or post to display the white-label setup wizard.

## Installation

### Minimum Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- INR99 Academy account with white-label features enabled

### Installation Steps

1. Download the plugin files and upload them to your WordPress plugins directory, or install via the WordPress plugin repository
2. Activate the plugin through the WordPress Plugins page
3. Navigate to Settings > INR99 White-Label to configure your API credentials
4. Enter your INR99 API endpoint URL and authentication key
5. Add the `[inr99_white_label]` shortcode to any page where you want the launch wizard to appear

### Configuration

After activation, go to **Settings > INR99 White-Label** to configure:

- **API Endpoint**: Your INR99 API endpoint URL (provided by INR99)
- **API Key**: Your authentication API key for INR99
- **Environment**: Choose between Production and Staging environments

Once configured, users visiting the page with the shortcode will be able to register their institute and launch their branded platform.

## Usage

### Basic Usage

Simply place the shortcode on any page:

```
[inr99_white_label]
```

This will display the complete white-label setup wizard with all options enabled.

### What Happens During Launch

The launch process involves several steps that the plugin handles automatically:

**Step 1: Registration**
The user fills in their institute information including the institute name, administrator details, and contact information. This data is sent to the INR99 backend to create the institute account.

**Step 2: Branding Customization**
The user can customize their platform branding by uploading a logo and selecting a brand color. These visual elements will be applied to the white-label platform.

**Step 3: Subdomain Setup**
The user specifies their desired subdomain (for example, "myacademy") which becomes part of their platform URL (myacademy.inr99.com).

**Step 4: Provisioning**
After submission, the plugin shows a progress indicator while the INR99 backend provisions the new platform. This typically takes a few moments.

**Step 5: Launch Complete**
Once provisioning is complete, the user receives a success message with a link to their new white-label control panel.

## API Integration

### Required API Endpoints

The plugin communicates with the following INR99 API endpoints:

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/public/white-label/register` | POST | Register a new institute with branding |
| `/api/public/white-label/status` | GET | Check provisioning status |
| `/api/public/white-label/branding` | POST | Update institute branding |

### Authentication

The plugin uses API key authentication with the INR99 backend. Configure your credentials in the plugin settings page. The API key should have sufficient permissions to access white-label endpoints.

## Frequently Asked Questions

### How long does the provisioning process take?

The provisioning process typically takes between 30 seconds and 2 minutes, depending on system load. The plugin shows real-time progress and will automatically update when the platform is ready.

### Can I change my subdomain after launching?

The subdomain is a permanent identifier for your platform and cannot be changed after provisioning. Choose your subdomain carefully during the initial setup.

### What image formats are supported for the logo?

The plugin supports PNG, JPEG, and SVG formats for logo upload. For best results, use a PNG with a transparent background or a high-quality JPEG.

### Is there a file size limit for the logo?

Yes, the maximum file size for logo uploads is 2MB. Larger files will be rejected.

### Can I use this on a WordPress Multisite?

Yes, the plugin is fully compatible with WordPress Multisite. Each subsite can have its own white-label configuration.

### What happens if provisioning fails?

If provisioning fails, the plugin will display an error message with options to retry. If the problem persists, contact INR99 support for assistance.

## Support

If you need help with the plugin or have questions:

- Documentation: [https://docs.inr99.academy/white-label](https://docs.inr99.academy/white-label)
- Support Forum: [https://inr99.academy/support](https://inr99.academy/support)
- Email: support@inr99.academy

## Changelog

### 1.0.0
- Initial release
- White-label registration functionality
- Branding customization (logo and colors)
- Subdomain provisioning
- Real-time status polling
- Admin settings interface
- Multisite compatibility

## License

This plugin is licensed under the GPL v2 or later. You are free to modify and distribute it under the terms of the license.

## Privacy Policy

This plugin connects to the INR99 Academy API to register and provision white-label platforms. The data transmitted includes:

- Institute registration information (name, email, phone)
- Branding assets (logo images, color preferences)
- Subdomain preferences

No personal data is stored on the WordPress site itself. All data is transmitted securely to the INR99 backend for processing.

For more information about INR99's privacy practices, please review their [Privacy Policy](https://inr99.academy/privacy).
