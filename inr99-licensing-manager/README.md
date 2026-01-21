# INR99 Licensing Manager

A comprehensive WordPress plugin for managing software licenses, tiered access control, and automatic updates for INR99 products.

## Description

The INR99 Licensing Manager provides a complete licensing solution for WordPress sites running INR99 products. It handles license key validation, tier-based feature access, automatic updates, and usage tracking.

### Key Features

- **License Management**: Generate, validate, and manage license keys for INR99 products.
- **Tier-Based Access**: Support for multiple license tiers (Basic, Pro, Enterprise) with different feature sets.
- **Automatic Updates**: Built-in update checker that integrates with WordPress update system.
- **Usage Tracking**: Optional anonymous telemetry to help improve the products.
- **Multi-Site Support**: Fully compatible with WordPress Multisite installations.
- **Developer API**: Static helper class (`INR99_Gatekeeper`) for other plugins to check license tiers.

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- INR99 API credentials (available from your INR99 dashboard)

## Installation

1. Upload the `inr99-licensing-manager` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to **Settings > INR99 Licensing** to configure the plugin.
4. Enter your API credentials and license key to activate.

## Configuration

### Getting Your API Credentials

1. Log in to your INR99 account at [https://inr99.com](https://inr99.com).
2. Navigate to the Developer or API section of your dashboard.
3. Generate an API key and secret pair for your site.

### License Tiers

The licensing system supports multiple tiers with different feature access:

| Tier | Description |
|------|-------------|
| **Basic** | Access to core features only |
| **Pro** | Access to core + premium features |
| **Enterprise** | Full access to all features including priority support |

## Usage

### Admin Settings

1. Go to **Settings > INR99 Licensing** in your WordPress admin.
2. Enter your API credentials in the respective fields.
3. Enter your license key and click "Activate License".
4. The status indicator will show the current license state.

### Developer Integration

Other INR99 plugins can use the `INR99_Gatekeeper` class to check license status and enforce tier restrictions:

```php
<?php
// Check if user has valid license
if ( INR99_Gatekeeper::has_valid_license() ) {
    // User has valid license - show premium features
    echo '<h3>Premium Content</h3>';
    // Your premium feature code here
}

// Check specific tier level
if ( INR99_Gatekeeper::has_tier( 'pro' ) ) {
    // User has Pro tier or higher
    echo '<p>You have access to Pro features!</p>';
}

// Get current tier
$tier = INR99_Gatekeeper::get_tier();
if ( 'enterprise' === $tier ) {
    // Enterprise-only features
}
```

### Shortcode Usage

Some INR99 products may provide shortcodes that respect license tiers:

```php
// Basic tier shortcode
[inr99_basic_feature]

// Pro tier shortcode (only visible to Pro/Enterprise)
[inr99_pro_feature]

// Enterprise tier shortcode
[inr99_enterprise_feature]
```

## API Endpoints

The plugin registers the following AJAX endpoints for license operations:

- `inr99_lm_activate` - Activate a license key
- `inr99_lm_deactivate` - Deactivate the current license
- `inr99_lm_check_status` - Check current license status

## Transients and Caching

The plugin uses WordPress transients to cache license data:

- `inr99_lm_license_status` - Cached license status (24 hours)
- `inr99_lm_tier_info` - Cached tier information (24 hours)
- `inr99_lm_update_info` - Cached update check data (12 hours)

## Frequently Asked Questions

### How do I find my license key?

Your license key is available in your INR99 account dashboard under the Licenses section.

### Can I transfer my license to another domain?

Yes, you can deactivate the license on your current domain and activate it on a new one. Note that there may be limits on how many times a license can be transferred.

### What happens if my license expires?

When a license expires, you will lose access to premium features. The plugin will display a notice in your admin dashboard. You can renew your license through your INR99 account.

### Does this plugin work with WordPress Multisite?

Yes, the plugin is fully compatible with WordPress Multisite. Network administrators can activate it network-wide or per-site.

### How do I enable usage tracking?

Usage tracking is disabled by default. You can enable it in **Settings > INR99 Licensing** by checking "Allow anonymous usage tracking". This helps us improve our products by understanding how they are used.

## Changelog

### 1.0.0
- Initial release
- License activation and deactivation
- Tier-based access control
- Automatic update checking
- Admin dashboard widget
- Developer API for other plugins

## Support

For support, please visit [https://inr99.com/support](https://inr99.com/support) or contact our support team.

## License

This plugin is proprietary software and requires a valid INR99 license key to operate. See our Terms of Service at [https://inr99.com/terms](https://inr99.com/terms) for more information.
