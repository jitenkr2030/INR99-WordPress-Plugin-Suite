# INR99 LMS Connector

A powerful WordPress plugin that seamlessly integrates INR99 Academy LMS with your WordPress website. Display courses, manage user authentication, track progress, and handle certificates without leaving WordPress.

## Features

### Course Management
- Display courses in beautiful grid or list layouts
- Filter courses by category, instructor, or price
- Featured and recent courses showcase
- Course search functionality
- Wishlist support

### User Authentication
- Seamless login/registration integration
- Single Sign-On (SSO) support
- Session synchronization between WordPress and INR99
- JWT token management
- Social login support (Google, Facebook, etc.)

### Learning Progress
- Interactive progress tracking
- Course completion percentages
- Visual progress indicators (bars, circles)
- Time spent tracking
- Module-wise progress breakdown

### Certificates
- Display earned certificates
- Certificate preview modal
- Download certificates (PDF)
- Certificate verification

### Subscription Plans
- Beautiful pricing tables
- Plan comparison features
- Subscription management UI
- Payment integration ready

### Content Display
- Instructor profiles
- Student dashboards
- Course categories
- Featured courses widget

### Technical Features
- REST API integration
- Webhook support for real-time updates
- Caching for improved performance
- Custom CSS support
- Responsive design
- RTL language support
- SEO-friendly URLs

### WordPress Integration
- Gutenberg blocks for content editing
- Shortcodes for flexible content placement
- Widget support for sidebars
- Admin settings page
- Debug logging

## Installation

### Minimum Requirements
- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Installation Steps

1. **Download the Plugin**
   - Download the `inr99-cloud-lms-connector.zip` file from your purchase or download page
   - Or install directly from WordPress.org if available

2. **Upload to WordPress**
   - Go to `Plugins > Add New > Upload Plugin`
   - Click `Choose File` and select `inr99-cloud-lms-connector.zip`
   - Click `Install Now`

3. **Activate the Plugin**
   - Click `Activate Plugin` after installation

4. **Configure Settings**
   - Go to `INR99 LMS > Settings`
   - Enter your INR99 Academy API credentials
   - Configure display options and features
   - Save settings

### Getting API Credentials

1. Log in to your INR99 Academy admin panel
2. Navigate to `Settings > API`
3. Generate API Key and API Secret
4. Copy the Site ID from your dashboard
5. Enter these credentials in the WordPress plugin settings

## Shortcodes

### Course Display

```
[inr99_courses]
[inr99_courses layout="grid" limit="12" category="5""]
[in sort="popularr99_course id="123"]
[inr99_course id="123" layout="detailed"]
```

### User Authentication

```
[inr99_login]
[inr99_login redirect="/dashboard" show_register="true"]
[inr99_register]
[inr99_register plan="premium"]
```

### Dashboard & Progress

```
[inr99_dashboard]
[inr99_dashboard show_courses="true" show_certificates="true"]
[inr99_progress course_id="123"]
[inr99_progress layout="circular"]
[inr99_certificates]
```

### Subscription Plans

```
[inr99_plans]
[inr99_plans layout="cards" featured="true"]
```

### Instructor & Content

```
[inr99_instructor id="5"]
[inr99_instructor layout="detailed" show_courses="true"]
```

### Other

```
[inr99_categories]
[inr99_search_placeholder="Search courses..."]
```

## Gutenberg Blocks

The plugin includes several Gutenberg blocks for the block editor:

1. **Course Grid** - Display courses in a customizable grid
2. **Login Form** - Add login forms anywhere
3. **Certificate Viewer** - Display certificates or certificate previews

Access blocks through the WordPress block inserter under the "INR99 LMS" category.

## Widgets

Available widgets for your sidebars:

1. **INR99 Login Widget** - Display login form in sidebar
2. **Featured Courses** - Showcase featured courses
3. **Course Categories** - List course categories
4. **Instructor Profile** - Display instructor info
5. **Student Stats** - Show student progress summary

## Webhooks

Configure webhooks in your INR99 Academy dashboard to receive real-time updates:

**Webhook URL:** `https://yourdomain.com/wp-json/inr99-lms/v1/webhook`

### Supported Events
- `course.created` - New course created
- `course.updated` - Course information updated
- `course.published` - Course published
- `course.unpublished` - Course unpublished
- `enrollment.created` - New enrollment
- `progress.updated` - Progress updated
- `certificate.issued` - Certificate issued
- `subscription.created` - New subscription
- `subscription.cancelled` - Subscription cancelled

## API Endpoints

The plugin exposes the following REST API endpoints:

### Public Endpoints
- `GET /wp-json/inr99-lms/v1/courses` - List all courses
- `GET /wp-json/inr99-lms/v1/courses/{id}` - Get single course
- `GET /wp-json/inr99-lms/v1/categories` - List categories
- `GET /wp-json/inr99-lms/v1/instructors` - List instructors

### Protected Endpoints
- `GET /wp-json/inr99-lms/v1/user` - Get current user
- `GET /wp-json/inr99-lms/v1/user/courses` - Get user's courses
- `GET /wp-json/inr99-lms/v1/user/progress` - Get progress
- `GET /wp-json/inr99-lms/v1/user/certificates` - Get certificates
- `POST /wp-json/inr99-lms/v1/webhook` - Webhook handler

## Configuration

### General Settings
- API Base URL
- API Key and Secret
- Site ID
- Courses Page

### Display Settings
- Currency Symbol
- Date Format
- Default Layout (Grid/List)
- Course Card Fields

### Feature Settings
- Single Sign-On (SSO)
- Webhooks
- Caching
- Auto-sync

### Branding
- Brand Name
- Primary/Secondary Colors
- Custom CSS

## Performance

### Caching
The plugin uses WordPress transients to cache API responses:
- Courses: 1 hour
- Categories: 1 hour
- User data: 5 minutes
- Progress data: 1 minute

Clear cache from `INR99 LMS > Settings > API Status`

### Optimization Tips
1. Enable caching in settings
2. Use a caching plugin
3. Optimize course thumbnail sizes
4. Enable CDN for media files
5. Use lazy loading for course images

## Customization

### Custom CSS
Add custom CSS in `Settings > Branding > Additional CSS`

Example:
```css
.inr99-course-card {
    border-radius: 12px;
}
.inr99-btn-primary {
    background: #ff6b00;
}
```

### Custom Templates
Override shortcode templates by copying files to your theme:
```
wp-content/themes/your-theme/inr99-lms/
```

### Hooks and Filters
Available hooks for developers:

```php
// Filter API base URL
add_filter('inr99_api_base_url', 'my_custom_api_url');

// Modify course data before display
add_filter('inr99_course_data', 'modify_course_data', 10, 2);

// Add custom fields to settings
add_action('inr99_settings_after_general', 'add_custom_setting');

// Modify login redirect
add_filter('inr99_login_redirect', 'custom_login_redirect');
```

## Troubleshooting

### Courses not displaying
1. Verify API credentials in Settings
2. Test API connection
3. Clear cache and sync courses
4. Check browser console for errors

### Login issues
1. Ensure SSO is enabled
2. Check CORS settings
3. Verify redirect URLs
4. Clear session cache

### Webhooks not working
1. Verify webhook URL in INR99 dashboard
2. Check Debug Logs
3. Ensure webhooks are enabled
4. Check server POST request permissions

### Slow page load
1. Enable caching
2. Increase cache duration
3. Use CDN for images
4. Optimize images

## Support

### Documentation
- [Installation Guide](#installation)
- [Shortcode Reference](#shortcodes)
- [Gutenberg Blocks](#gutenberg-blocks)
- [API Documentation](#api-endpoints)
- [Webhook Setup](#webhooks)

### Getting Help
1. Check the [FAQ](#troubleshooting)
2. Review debug logs at `INR99 LMS > Debug Logs`
3. Contact support with your error logs

### System Information
To help with support, provide:
- WordPress version
- PHP version
- Plugin version
- Error logs
- Steps to reproduce issue

## Developer Notes

### Plugin Structure
```
inr99-cloud-lms-connector/
├── inr99-cloud-lms-connector.php    # Main plugin file
├── uninstall.php                      # Cleanup on uninstall
├── includes/                          # Core classes
│   ├── class-inr99-lms-core.php      # Main orchestrator
│   ├── class-inr99-api-client.php    # API communication
│   ├── class-inr99-auth-bridge.php   # Authentication
│   ├── class-inr99-token-manager.php # Token handling
│   ├── class-inr99-cache-manager.php # Caching
│   └── class-inr99-webhook-handler.php # Webhooks
├── shortcodes/                        # Shortcode classes
│   ├── class-shortcode-login.php
│   ├── class-shortcode-register.php
│   ├── class-shortcode-courses.php
│   ├── class-shortcode-dashboard.php
│   ├── class-shortcode-plans.php
│   ├── class-shortcode-instructor.php
│   ├── class-shortcode-certificates.php
│   └── class-shortcode-progress.php
├── admin/                             # Admin pages
│   ├── class-admin-menu.php
│   ├── class-settings-page.php
│   └── views/settings-page.php
├── blocks/                            # Gutenberg blocks
│   ├── class-blocks-init.php
│   ├── courses-block/
│   ├── login-form-block/
│   └── certificate-block/
├── assets/                            # CSS and JS
│   ├── css/
│   │   ├── admin.css
│   │   ├── frontend.css
│   │   ├── blocks.css
│   │   └── blocks-editor.css
│   └── js/
│       ├── admin.js
│       ├── frontend.js
│       └── blocks-editor.js
├── languages/                         # Translation files
├── logs/                              # Debug logs
└── README.md                          # This file
```

### REST API Integration
The plugin uses JWT authentication for API requests. Tokens are automatically:
- Generated on login
- Stored securely
- Refreshed before expiration
- Invalidated on logout

### Security Features
- Nonce verification for AJAX requests
- Input sanitization
- Output escaping
- SQL injection prevention
- XSS protection
- CSRF protection
- HMAC webhook signature verification

## Changelog

### Version 1.0.0
- Initial release
- Course display with grid/list layouts
- User authentication (login/register)
- Student dashboard
- Progress tracking
- Certificate management
- Subscription plans
- Instructor profiles
- Gutenberg blocks
- Admin settings page
- Webhook support
- Caching system

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed by INR99 Technologies
- Website: https://inr99.com
- Support: support@inr99.com

---

**Thank you for choosing INR99 LMS Connector!**
