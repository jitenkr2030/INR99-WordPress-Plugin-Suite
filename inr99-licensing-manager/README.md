# INR99 Licensing Manager

A comprehensive WordPress plugin for managing software licenses, tiered access control, and automatic updates for INR99 products. Centralizes license management across your entire plugin suite.

## Description

The INR99 Licensing Manager provides a complete licensing solution for WordPress sites running INR99 products. This plugin serves as the central hub for license key validation, tier-based feature access, automatic updates, and usage tracking across all INR99 plugins in your ecosystem.

Managing software licenses across multiple WordPress plugins creates significant complexity without a unified approach. Each plugin implementing its own licensing logic leads to duplicated code, inconsistent behavior, and maintenance challenges. The Licensing Manager eliminates these problems by providing a single, centralized system that all INR99 plugins leverage for license operations.

The plugin integrates seamlessly with WordPress, adding a settings page under Settings > INR99 Licensing where you can manage your license key and view current status. A dashboard widget provides at-a-glance license information directly on the WordPress admin dashboard. The integration with WordPress's native update system means plugin updates appear in the standard Updates page alongside all other WordPress updates.

Beyond basic license activation, the plugin enables sophisticated tier-based feature access. Different license tiers (Basic, Pro, Enterprise) unlock different feature sets across all INR99 plugins. The public `INR99_Gatekeeper` class provides a simple API for other plugins to check license status and restrict features based on the user's tier. This centralized approach ensures consistent feature enforcement across your entire plugin suite.

## Key Features

The Licensing Manager provides comprehensive functionality for license management, tier enforcement, and automatic updates.

**License Management**: Generate, validate, and manage license keys for INR99 products through a unified interface. Activate licenses with a single click, deactivate when moving sites, and view detailed license information including expiration date and activation count. The admin interface provides clear feedback on license status and any issues requiring attention.

**Tier-Based Access Control**: Support for multiple license tiers (Basic, Pro, Enterprise) with different feature sets across all INR99 products. The system enforces tier restrictions consistently, ensuring users can only access features their license supports. The Gatekeeper API makes it easy for other plugins to check tier requirements without implementing their own licensing logic.

**Automatic Updates**: Built-in update checker that integrates with the WordPress update system. Plugin updates appear in the standard WordPress Updates page and can be installed with one click. The update mechanism connects to INR99 servers to verify license validity and retrieve the correct update package for your license tier.

**Usage Tracking**: Optional anonymous telemetry helps improve INR99 products by understanding how they are used. Usage data includes plugin versions, PHP version, WordPress version, and basic site information. No personally identifiable information is collected, and tracking can be disabled at any time through the settings page.

**Multi-Site Support**: Fully compatible with WordPress Multisite installations. Network administrators can activate the plugin network-wide or per-site. License management works consistently across the network, with options for network-wide or per-site licensing depending on your subscription.

**Developer API**: The `INR99_Gatekeeper` class provides a static interface for other plugins to check license status and enforce tier restrictions. This public API eliminates the need for each plugin to implement its own license checking, ensuring consistent behavior across the entire INR99 suite.

**Dashboard Widget**: A license status widget on the WordPress dashboard provides at-a-glance information about your current license. The widget shows license tier, status (active/expired/invalid), and days until expiration if applicable.

**AJAX Interface**: All license operations use AJAX for smooth, responsive performance without page reloads. Activate, deactivate, and check status instantly while remaining on the same page.

## Requirements

Before installing the Licensing Manager, ensure your environment meets these requirements.

- WordPress 5.0 or higher
- PHP 7.4 or higher
- INR99 API credentials (available from your INR99 dashboard)

## Installation

The Licensing Manager follows standard WordPress plugin installation procedures. This plugin should typically be installed first, as other INR99 plugins depend on it for license validation.

### Method 1: WordPress Admin Upload

Navigate to Plugins > Add New in your WordPress admin dashboard. Click "Upload Plugin" and select the downloaded ZIP file containing the inr99-licensing-manager directory. After uploading, click "Activate Plugin" to enable the plugin. The activation process initializes default options and creates the necessary database entries.

### Method 2: Manual Installation

Upload the inr99-licensing-manager folder to your WordPress installation's wp-content/plugins/ directory using FTP, SSH, or your hosting file manager. Activate the plugin through the WordPress admin Plugins page. The plugin is now ready for configuration.

### Recommended Installation Order

For best results, install INR99 plugins in the following order:

1. **INR99 Licensing Manager** - Install first as the foundation
2. **INR99 Cloud LMS Connector** - Core LMS integration
3. **INR99 Live Class Connector** - Live class features
4. **INR99 White-Label Launcher** - Branding features
5. **INR99 PPTX Video Connector** - Media conversion features

This order ensures each plugin has access to the licensing system when activated.

## Configuration

After activation, access the plugin settings through Settings > INR99 Licensing in your WordPress admin menu. Configuration involves entering your API credentials and activating your license key.

### Getting Your API Credentials

1. Log in to your INR99 account at https://inr99.com.
2. Navigate to the Developer or API section of your dashboard.
3. Generate an API key and secret pair for your site.
4. Copy the credentials for use in the plugin settings.

### License Activation

1. In WordPress admin, go to Settings > INR99 Licensing.
2. Enter your API key and API secret in the respective fields.
3. Enter your license key in the License Key field.
4. Click "Activate License" to validate your license.
5. The status indicator will update to show your current license state.

The plugin validates your license against the INR99 servers and caches the result for efficient subsequent checks. License status is cached for 24 hours by default, reducing API calls and improving performance.

### License Tiers

The licensing system supports multiple tiers with different feature access:

| Tier | Description |
|------|-------------|
| **Basic** | Access to core features only. Limited API access, no automatic updates. |
| **Pro** | Access to core plus premium features. Automatic updates enabled. High-quality video conversion. |
| **Enterprise** | Full access to all features including priority support. Multiple activations allowed. Custom development access. |

Each INR99 plugin may implement different features per tier. Refer to individual plugin documentation for specific tier requirements.

## Usage

The Licensing Manager provides both admin interface controls and developer APIs for license management.

### Admin Settings

1. Go to Settings > INR99 Licensing in your WordPress admin.
2. Enter your API credentials in the respective fields.
3. Enter your license key and click "Activate License".
4. The status indicator shows the current license state including tier and expiration.
5. Use "Deactivate License" to release the license for use on another site.

The status display shows:
- License validity (Valid/Invalid/Expired)
- Current tier (Basic/Pro/Enterprise)
- Expiration date or "Lifetime" for perpetual licenses
- Number of activations used

### Dashboard Widget

The plugin adds a license status widget to the WordPress dashboard. This widget provides a quick overview of your license without navigating to the settings page. The widget updates automatically and shows any issues requiring attention.

### Developer Integration

Other INR99 plugins use the `INR99_Gatekeeper` class to check license status and enforce tier restrictions. This static class provides simple methods for license verification.

**Basic License Check**:

```php
<?php
// Check if user has valid license
if ( INR99_Gatekeeper::has_valid_license() ) {
    // User has valid license - show premium features
    echo '<h3>Premium Content</h3>';
    // Your premium feature code here
}
```

**Tier Check**:

```php
<?php
// Check specific tier level
if ( INR99_Gatekeeper::has_tier( 'pro' ) ) {
    // User has Pro tier or higher
    echo '<p>You have access to Pro features!</p>';
}

// Check for Enterprise tier only
if ( INR99_Gatekeeper::has_tier( 'enterprise' ) ) {
    // Enterprise-only functionality
    echo '<p>Priority support enabled</p>';
}
```

**Get Current Tier**:

```php
<?php
// Get current tier
$tier = INR99_Gatekeeper::get_tier();
if ( 'enterprise' === $tier ) {
    // Enterprise-only features
}
```

**Check Feature Access**:

```php
<?php
// Check if a specific feature is available
if ( INR99_Gatekeeper::can_access( 'video_4k' ) ) {
    // Allow 4K video quality selection
}
```

### AJAX Endpoints

The plugin registers the following AJAX endpoints for license operations:

| Action | Purpose | Parameters |
|--------|---------|------------|
| `inr99_lm_activate` | Activate a license key | `license_key` |
| `inr99_lm_deactivate` | Deactivate the current license | None |
| `inr99_lm_check_status` | Check current license status | None |
| `inr99_lm_refresh` | Force license refresh from server | None |

These endpoints are used by the admin interface and can be called programmatically if needed.

## Automatic Updates

The plugin integrates with WordPress's native update system, enabling automatic plugin updates for licensed products.

### Update Mechanism

When WordPress checks for updates, the plugin intercepts the request and communicates with INR99 servers. The update server verifies the site's license status and returns appropriate update information. If a valid license exists, update packages are made available through the standard WordPress update flow.

### Update Frequency

WordPress checks for updates every 12 hours by default. This interval is configurable through the WordPress heartbeat settings. Updates can be manually checked by visiting the Updates page and clicking "Check Again."

### Update Notifications

Site administrators receive update notifications through WordPress's standard notification system. The Updates page shows available updates, and the admin toolbar displays a notification when updates are available. Email notifications for automatic updates can be configured through WordPress core settings.

## Transients and Caching

The plugin uses WordPress transients to cache license data and reduce API calls:

| Transient Name | Duration | Purpose |
|----------------|----------|---------|
| `inr99_lm_license_status` | 24 hours | Cached license status |
| `inr99_lm_tier_info` | 24 hours | Cached tier information |
| `inr99_lm_update_info` | 12 hours | Cached update check data |

Clear the cache by clicking "Refresh License Status" on the settings page or by deactivating and reactivating the plugin.

## File Structure

The plugin follows WordPress coding standards with a focused directory structure optimized for license management.

```
inr99-licensing-manager/
├── inr99-licensing-manager.php      # Main plugin bootstrap file
├── README.md                         # This documentation file
├── uninstall.php                     # Cleanup on plugin deletion
├── admin/
│   ├── class-admin-settings.php     # Settings page interface
│   ├── class-dashboard-widget.php   # Dashboard widget
│   └── index.php                    # Security file
├── assets/
│   ├── css/
│   │   ├── admin.css                # Admin interface styles
│   │   └── index.php                # Security file
│   └── js/
│       ├── admin.js                 # Admin JavaScript functionality
│       └── index.php                # Security file
└── includes/
    ├── class-api-client.php         # API communication
    ├── class-gatekeeper.php         # Public tier enforcement API
    ├── class-tracker.php            # Usage telemetry
    ├── class-updater.php            # Update system integration
    └── index.php                    # Security file
```

## Frequently Asked Questions

**How do I find my license key?**
Your license key is available in your INR99 account dashboard under the Licenses section. Log in to https://inr99.com and navigate to your account or licenses page to view and manage your keys.

**Can I transfer my license to another domain?**
Yes, you can deactivate the license on your current domain and activate it on a new one. The number of allowed activations depends on your license tier. Standard licenses allow a limited number of activations, while Enterprise licenses may allow unlimited activations.

**What happens if my license expires?**
When a license expires, you will lose access to premium features. The plugin will display a notice in your admin dashboard. You can renew your license through your INR99 account to restore full functionality.

**Does this plugin work with WordPress Multisite?**
Yes, the plugin is fully compatible with WordPress Multisite. Network administrators can activate it network-wide or per-site. License management works consistently, with options for centralized or distributed licensing.

**How do I enable usage tracking?**
Usage tracking is disabled by default. Enable it in Settings > INR99 Licensing by checking "Allow anonymous usage tracking." This helps INR99 improve products by understanding how they are used while respecting user privacy.

**Can I use this with other INR99 plugins?**
Yes, the Licensing Manager is required for all INR99 plugins. Other plugins use the Gatekeeper API to check license status and enforce tier restrictions. Install the Licensing Manager first, then add other INR99 plugins.

**How often does the license check run?**
License status is cached for 24 hours to reduce API calls. The check runs automatically when the cache expires, on plugin activation, and when manually refreshed through the settings page.

**What happens if the INR99 API is unavailable?**
The plugin uses cached license data when the API is unavailable. If no cache exists (first activation or after cache clear), license operations will fail until the API becomes available again. No features are immediately blocked during temporary API outages.

## Changelog

### 1.0.0
- Initial release
- License activation and deactivation
- Tier-based access control
- Automatic update checking
- Admin dashboard widget
- Settings page integration
- Developer API (INR99_Gatekeeper)
- Usage tracking (opt-in)
- AJAX-powered admin interface
- Multi-site compatibility

## Support

For support with the Licensing Manager or other INR99 products:

- Documentation: https://docs.inr99.com/licensing
- Support Portal: https://inr99.com/support
- Email: support@inr99.com

## License

This plugin is proprietary software and requires a valid INR99 license key to operate. See the Terms of Service at https://inr99.com/terms for more information about licensing terms and conditions.

## Privacy Policy

The plugin optionally collects anonymous usage telemetry to help improve INR99 products. Data collected includes:

- Plugin version information
- WordPress and PHP version
- Basic site information (language, timezone)
- Feature usage patterns (no personally identifiable data)

This data helps prioritize development efforts and identify compatibility issues. No personal information, user content, or site-specific data is collected. Usage tracking can be disabled at any time through the settings page.

For more information about INR99's privacy practices, please review the INR99 Privacy Policy at https://inr99.com/privacy.
