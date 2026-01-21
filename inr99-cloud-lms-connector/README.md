# INR99 Cloud LMS Connector

Integrates your WordPress site with the INR99 Learning Management System, enabling course synchronization, single sign-on authentication, progress tracking, and a complete frontend experience for learners and instructors.

## Description

The INR99 Cloud LMS Connector transforms your WordPress site into a powerful learning management frontend. This plugin synchronizes courses, lessons, and progress data from the INR99 cloud platform while providing native WordPress interfaces for displaying and interacting with that content. The result is a seamless learning experience where users can access courses, track progress, and view certificates without leaving your WordPress site.

Unlike standalone LMS solutions that require extensive configuration and maintenance, this connector leverages the INR99 cloud platform's robust infrastructure while maintaining WordPress's flexibility and familiar administration interface. Course creators manage content in INR99, while WordPress handles the frontend display, user authentication, and integration with your existing WordPress ecosystem including membership plugins, theme frameworks, and marketing tools.

The plugin includes comprehensive Gutenberg block support for the WordPress block editor, enabling drag-and-drop course content creation. Ten distinct shortcodes provide flexibility for displaying courses in various layouts across your site. The integration respects WordPress user roles while extending them with LMS-specific capabilities for instructors and administrators.

## Key Features

The Cloud LMS Connector provides extensive functionality spanning authentication, content synchronization, progress tracking, and frontend display. Understanding these capabilities helps you plan your LMS implementation and leverage the plugin's full potential.

**Single Sign-On Authentication**: The plugin implements a secure authentication bridge between WordPress and the INR99 platform. When users log in through WordPress, they automatically receive INR99 session tokens. This eliminates the need for separate login credentials and creates a unified experience across platforms. The SSO implementation handles session synchronization, token refreshment, and secure logout across both systems.

**Course Synchronization**: Courses created in the INR99 platform are automatically synchronized to WordPress, creating course pages, lesson listings, and progress tracking data. The sync process runs on a configurable schedule, typically every hour, ensuring that new courses and content updates appear on your WordPress site without manual intervention. You can also trigger manual synchronization through the admin interface when immediate updates are needed.

**Progress Tracking and Resume Capability**: The plugin tracks student progress at the lesson level, recording completion status, quiz scores, and time spent. Students see their progress indicators on course pages and can resume exactly where they left off in their next visit. Progress data synchronizes bidirectionally, so progress made on WordPress appears in the INR99 platform and vice versa.

**Certificate Generation and Display**: Upon course completion, students receive certificates that are verifiable through both the INR99 platform and your WordPress site. The certificate block and shortcode display earned certificates with verification details, enabling credential display as a portfolio element or proof of completion.

**Instructor Dashboard**: Course instructors access a dedicated dashboard showing their course statistics, student enrollments, and performance metrics. The instructor role is automatically created and assigned based on INR99 platform roles, ensuring proper access controls without manual role management.

**Gutenberg Block Integration**: Four custom Gutenberg blocks provide native WordPress block editor support for LMS content. The Courses block displays course listings with filtering options. The Login Form block adds a styled login form to any page. The Certificate block displays individual certificates with verification links. The Instructor block shows instructor profiles and their course offerings.

**Frontend Shortcodes**: Ten shortcodes provide flexible content display options for classic editor users and template customization. These shortcodes cover courses, dashboards, progress tracking, certificates, and user registration, enabling placement of LMS content in pages, posts, and widget areas throughout your site.

## Installation

The installation process follows standard WordPress plugin installation procedures with additional configuration steps to establish the connection with your INR99 platform.

### Method 1: WordPress Admin Upload

Navigate to Plugins > Add New in your WordPress admin dashboard. Click the "Upload Plugin" button and select the downloaded ZIP file containing the inr99-cloud-lms-connector directory. After uploading, click "Activate Plugin" to enable the plugin. Activation triggers the initial setup process including database table creation and default option values.

### Method 2: Manual Installation via FTP

Upload the entire inr99-cloud-lms-connector folder to your WordPress installation's wp-content/plugins/ directory using FTP or your hosting file manager. After the upload completes, navigate to Plugins in your WordPress admin and activate "INR99 Cloud LMS Connector" from the list of installed plugins.

### Method 3: Git/Development Installation

For development environments or version control workflows, clone or download the plugin repository to your wp-content/plugins/ directory. The plugin uses no external dependencies beyond WordPress core, so no package installation is required. Ensure the plugin directory is named exactly "inr99-cloud-lms-connector" for proper file path resolution.

## Configuration

After activation, access the plugin settings through INR99 LMS > Settings in your WordPress admin menu. The configuration process involves establishing API connectivity and configuring synchronization options.

### API Connection Setup

The INR99 API credentials establish the authenticated connection between your WordPress site and the INR99 platform. Obtain these credentials from your INR99 account dashboard under the Developer or API section. You will receive an API key and secret pair that authorizes your site to access platform resources.

In the WordPress admin, navigate to INR99 LMS > Settings > API Configuration. Enter your API key in the designated field and your API secret in the corresponding field. Select your INR99 server region from the dropdown if applicable. Click "Save API Settings" to test the connection. A successful connection displays a confirmation message with your site registration details.

The plugin validates API credentials on save and displays any connection errors. Common issues include incorrect credentials, network connectivity problems, or API access not being enabled for your INR99 account. Contact INR99 support if you continue experiencing connection issues after verifying your credentials.

### Synchronization Settings

The synchronization settings control how and when course data flows between platforms. Access these settings through INR99 LMS > Settings > Synchronization. The primary settings include the sync interval, which determines how frequently automatic synchronization runs, and the sync behavior options.

The sync interval defaults to hourly but can be adjusted to twice daily, daily, or manual-only depending on how frequently you update course content. More frequent synchronization provides faster updates but increases API usage. For most sites, the default hourly interval balances responsiveness with resource efficiency.

Enable or disable specific sync types including course metadata, lesson content, user enrollments, and progress data. Disabling sync types you do not use reduces API calls and synchronization time. For example, if instructors manage progress exclusively in WordPress, you might disable inbound progress sync to prevent overwrites.

### User Role Mapping

The plugin creates custom WordPress roles for LMS functionality and maps platform roles to WordPress capabilities. Access role settings through INR99 LMS > Settings > User Roles to review and modify the mappings if needed.

The default mapping assigns the INR99 Instructor role to WordPress users with the Editor role or higher, granting instructor dashboard access. Students receive the Subscriber role by default, providing standard WordPress commenting and content access capabilities without administrative privileges. These mappings can be adjusted to support more complex role hierarchies or integration with membership plugins.

## Usage

The plugin provides multiple interfaces for displaying LMS content on your WordPress site. Choose the interface that best fits your site's editor, theme, and content strategy.

### Shortcodes

Shortcodes provide the most flexible content placement option, working in the classic editor, block editor (as a Shortcode block), theme templates, and widget areas. Each shortcode accepts parameters for customization and returns rendered HTML suitable for your site's theme.

**Course Listing Shortcode**: The `[inr99_courses]` shortcode displays a grid or list of available courses. Parameters include `category` to filter by course category, `limit` to control the number displayed, `columns` for grid layout (1-4), `orderby` for sorting (date, title, popularity), and `order` for sort direction. Example: `[inr99_courses category="programming" limit="12" columns="3"]` displays three-column grid of programming courses.

**Course Detail Shortcode**: The `[inr99_course_detail]` shortcode displays detailed information about a specific course including description, lesson listing, and enrollment status. The required `id` parameter specifies the course. Example: `[inr99_course_detail id="42"]` displays the course with ID 42.

**User Dashboard Shortcode**: The `[inr99_dashboard]` shortcode displays the logged-in user's learning dashboard showing enrolled courses, progress indicators, and recent activity. This shortcode requires user authentication and displays a login prompt for visitors. No parameters required.

**Progress Display Shortcode**: The `[inr99_progress]` shortcode shows detailed progress information for a specific course or the user's overall progress. Parameters include `course_id` for specific course progress or `overall` for aggregate progress. Example: `[inr99_progress course_id="42"]` shows progress in course 42.

**Certificate Display Shortcode**: The `[inr99_certificates]` shortcode lists all certificates earned by the logged-in user with download links and verification details. No parameters required. Use `[inr99_certificates limit="10"]` to limit display to recent certificates.

**Instructor Profile Shortcode**: The `[inr99_instructor]` shortcode displays an instructor's profile including bio, profile image, and their course offerings. Parameters include `id` for the instructor's user ID. Example: `[inr99_instructor id="5"]` displays instructor user 5's profile.

**Login Form Shortcode**: The `[inr99_login]` shortcode displays a styled login form with optional redirect. Parameters include `redirect` for the post-login destination URL. Example: `[inr99_login redirect="/dashboard"]` redirects to /dashboard after login.

**Registration Form Shortcode**: The `[inr99_register]` shortcode displays a user registration form integrated with INR99. Parameters include `role` for default WordPress role assignment. Example: `[inr99_register role="student"]` assigns the student role to new registrations.

**Subscription Plans Shortcode**: The `[inr99_plans]` shortcode displays available subscription or pricing plans from the INR99 platform. Parameters include `featured` to highlight a specific plan by ID. Example: `[inr99_plans featured="pro"]` highlights the Pro plan.

### Gutenberg Blocks

Four custom blocks provide native block editor integration for LMS content. Access these blocks through the WordPress block inserter under the INR99 LMS category.

The Courses block offers the most flexible course listing interface with live preview, category filtering, and layout controls. Configure block settings in the sidebar including display options, sorting, and pagination. The block renders server-side, ensuring consistent styling and fast initial load.

The Login Form block provides a styled login form with optional registration link and redirect configuration. Use this block on dedicated login pages or in sidebars where user authentication access is needed.

The Certificate block displays a single certificate with verification details. Configure the certificate to display using either the certificate ID or the current user's certificate for a specific course. This block is useful for showcasing achievements on About or landing pages.

The Instructor block displays instructor profiles with bio, image, and course listings. Configure which instructor to display or enable dynamic selection based on course context.

### PHP Integration

For theme developers and advanced customization, the plugin provides PHP functions and filters for programmatic content generation.

Retrieve the API client instance for direct API access using `INR99_LMS_Core::get_api_client()`. This returns the ApiClient object with methods for all INR99 API endpoints. Always check authentication status before making API calls using `$client->is_authenticated()`.

Check user capabilities using standard WordPress functions combined with LMS-specific roles. Use `current_user_can('instructor')` to check for instructor privileges or `current_user_can('edit_courses')` for content management access. The plugin adds these capabilities to appropriate roles during initialization.

Modify shortcode output using WordPress filters. The `inr99_courses_shortcode_output` filter receives the rendered HTML and shortcode attributes, enabling content modification before output. Example: Add custom CSS classes or inject tracking pixels.

## File Structure

Understanding the plugin's file organization helps locate specific functionality and navigate the codebase during development or troubleshooting.

```
inr99-cloud-lms-connector/
├── inr99-cloud-lms-connector.php      # Main plugin bootstrap file
├── README.md                           # This documentation file
├── LICENSE                             # Plugin license (proprietary)
├── admin/
│   ├── class-admin-menu.php           # Admin menu registration and management
│   ├── class-settings-page.php        # Settings page rendering and processing
│   └── views/
│       ├── settings-page.php          # API and sync settings template
│       ├── dashboard-page.php         # Admin dashboard template
│       └── schedule-page.php          # Schedule management template
├── assets/
│   ├── css/
│   │   ├── admin.css                  # Admin area styles
│   │   ├── blocks-editor.css          # Gutenberg block editor styles
│   │   ├── blocks.css                 # Block frontend styles
│   │   └── frontend.css               # Public-facing styles
│   ├── images/
│   │   └── (plugin icons and graphics)
│   └── js/
│       ├── admin.js                   # Admin JavaScript functionality
│       └── frontend.js                # Frontend JavaScript functionality
├── blocks/
│   ├── class-blocks-init.php          # Block registration and initialization
│   ├── certificate-block/             # Certificate display block
│   │   ├── block.json                 # Block metadata
│   │   ├── editor.css                 # Block editor styles
│   │   ├── index.js                   # Block registration
│   │   └── style.css                  # Block frontend styles
│   ├── courses-block/                 # Course listing block
│   │   ├── block.json
│   │   └── index.js
│   └── login-form-block/              # Login form block
│       ├── block.json
│       ├── editor.css
│       ├── index.js
│       └── style.css
├── includes/
│   ├── class-inr99-api-client.php     # API communication and authentication
│   ├── class-inr99-auth-bridge.php    # SSO authentication handling
│   ├── class-inr99-cache-manager.php  # Transient and object caching
│   ├── class-inr99-lms-core.php       # Core LMS functionality
│   ├── class-inr99-token-manager.php  # OAuth token handling
│   ├── class-inr99-webhook-handler.php # Incoming webhook processing
│   └── helpers.php                    # Utility functions
├── languages/
│   └── (translation files)
└── shortcodes/
    ├── class-shortcode-certificates.php    # [inr99_certificates]
    ├── class-shortcode-course-detail.php   # [inr99_course_detail]
    ├── class-shortcode-courses.php         # [inr99_courses]
    ├── class-shortcode-dashboard.php       # [inr99_dashboard]
    ├── class-shortcode-instructor.php      # [inr99_instructor]
    ├── class-shortcode-login.php           # [inr99_login]
    ├── class-shortcode-plans.php           # [inr99_plans]
    ├── class-shortcode-progress.php        # [inr99_progress]
    └── class-shortcode-register.php        # [inr99_register]
```

## Frequently Asked Questions

**How do users create accounts?**
Users can register through the `[inr99_register]` shortcode, which creates both a WordPress account and INR99 platform account. Alternatively, WordPress native registration can be enabled, and the plugin automatically creates the corresponding INR99 account on first login.

**Can existing WordPress users access LMS content?**
Yes, existing WordPress users can access LMS features. The plugin creates INR99 accounts for existing users on their first LMS access. Enrollments are managed through the INR99 platform but can be triggered through the WordPress admin.

**How does progress synchronization work?**
Progress synchronizes bidirectionally on the configured schedule. Changes made in either platform eventually appear in the other. For real-time synchronization, use the webhook handler to receive instant progress updates from INR99.

**Are courses indexed for WordPress search?**
Yes, course content syncs to WordPress posts of a custom post type, making courses searchable through standard WordPress search. The custom post type name is `inr99_course`.

**Can I restrict access based on WordPress user roles?**
The plugin respects WordPress capability checks for administrative functions, but content access is primarily controlled through INR99 enrollments. You can combine with membership plugins for additional access control layers.

## Changelog

### 1.0.0
- Initial release
- Core LMS integration with API client
- Single sign-on authentication bridge
- Course synchronization with scheduling
- Progress tracking and resume functionality
- Certificate generation and display
- Instructor dashboard with analytics
- Gutenberg blocks (Courses, Login, Certificate, Instructor)
- Frontend shortcodes (10 total)
- Admin settings and configuration
