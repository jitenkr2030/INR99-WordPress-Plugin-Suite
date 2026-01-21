<div class="inr99-admin-container">
    <div class="inr99-admin-header">
        <div class="inr99-logo">
            <svg width="40" height="40" viewBox="0 0 40 40" fill="none">
                <rect width="40" height="40" rx="8" fill="#2563eb"/>
                <path d="M12 28V12h6l4 8 4-8h6v16h-5v-9l-3.5 7h-4L16 19v9h-4z" fill="white"/>
            </svg>
        </div>
        <div class="inr99-header-content">
            <h1><?php esc_html_e('INR99 LMS Connector', 'inr99-lms-connector'); ?></h1>
            <p class="version"><?php printf(__('Version %s', 'inr99-lms-connector'), INR99_LMS_VERSION); ?></p>
        </div>
    </div>

    <div class="inr99-admin-content">
        <div class="inr99-sidebar">
            <nav class="inr99-nav">
                <a href="#overview" class="inr99-nav-item active">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <?php esc_html_e('Overview', 'inr99-lms-connector'); ?>
                </a>
                <a href="#shortcodes" class="inr99-nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="16 18 22 12 16 6"/>
                        <polyline points="8 6 2 12 8 18"/>
                    </svg>
                    <?php esc_html_e('Shortcodes', 'inr99-lms-connector'); ?>
                </a>
                <a href="#widgets" class="inr99-nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="8" height="8"/>
                        <rect x="13" y="3" width="8" height="8"/>
                        <rect x="3" y="13" width="8" height="8"/>
                        <rect x="13" y="13" width="8" height="8"/>
                    </svg>
                    <?php esc_html_e('Widgets', 'inr99-lms-connector'); ?>
                </a>
                <a href="#gutenberg" class="inr99-nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <line x1="3" y1="9" x2="21" y2="9"/>
                        <line x1="9" y1="21" x2="9" y2="9"/>
                    </svg>
                    <?php esc_html_e('Gutenberg Blocks', 'inr99-lms-connector'); ?>
                </a>
                <a href="#webhooks" class="inr99-nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/>
                        <path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
                    </svg>
                    <?php esc_html_e('Webhooks', 'inr99-lms-connector'); ?>
                </a>
                <a href="#troubleshooting" class="inr99-nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <?php esc_html_e('Troubleshooting', 'inr99-lms-connector'); ?>
                </a>
            </nav>
            
            <div class="inr99-support">
                <h4><?php esc_html_e('Need Help?', 'inr99-lms-connector'); ?></h4>
                <p><?php esc_html_e('Check our documentation or contact support.', 'inr99-lms-connector'); ?></p>
                <a href="#" class="button button-secondary"><?php esc_html_e('View Documentation', 'inr99-lms-connector'); ?></a>
            </div>
        </div>

        <div class="inr99-main">
            <!-- Overview Section -->
            <section id="overview" class="inr99-section">
                <h2><?php esc_html_e('Plugin Overview', 'inr99-lms-connector'); ?></h2>
                <p><?php esc_html_e('The INR99 LMS Connector plugin allows you to seamlessly integrate your INR99 Academy courses into your WordPress website. Display courses, manage user authentication, and track progress without leaving WordPress.', 'inr99-lms-connector'); ?></p>
                
                <div class="inr99-stats">
                    <div class="inr99-stat-card">
                        <span class="stat-number"><?php echo $this->get_course_count(); ?></span>
                        <span class="stat-label"><?php esc_html_e('Courses', 'inr99-lms-connector'); ?></span>
                    </div>
                    <div class="inr99-stat-card">
                        <span class="stat-number"><?php echo $this->get_instructor_count(); ?></span>
                        <span class="stat-label"><?php esc_html_e('Instructors', 'inr99-lms-connector'); ?></span>
                    </div>
                    <div class="inr99-stat-card">
                        <span class="stat-number"><?php echo $this->get_student_count(); ?></span>
                        <span class="stat-label"><?php esc_html_e('Active Students', 'inr99-lms-connector'); ?></span>
                    </div>
                </div>
                
                <div class="inr99-quick-links">
                    <a href="?page=<?php echo Admin_Menu::PAGE_SLUG; ?>&tab=general" class="inr99-quick-link">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>
                        </svg>
                        <span><?php esc_html_e('Settings', 'inr99-lms-connector'); ?></span>
                    </a>
                    <a href="?page=<?php echo Admin_Menu::SYNC_PAGE_SLUG; ?>" class="inr99-quick-link">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="23 4 23 10 17 10"/>
                            <polyline points="1 20 1 14 7 14"/>
                            <path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/>
                        </svg>
                        <span><?php esc_html_e('Sync Courses', 'inr99-lms-connector'); ?></span>
                    </a>
                    <a href="#" class="inr99-quick-link" id="inr99-clear-cache-btn">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 12a9 9 0 11-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                            <path d="M21 3v5h-5"/>
                        </svg>
                        <span><?php esc_html_e('Clear Cache', 'inr99-lms-connector'); ?></span>
                    </a>
                </div>
            </section>

            <!-- Shortcodes Section -->
            <section id="shortcodes" class="inr99-section">
                <h2><?php esc_html_e('Available Shortcodes', 'inr99-lms-connector'); ?></h2>
                <p><?php esc_html_e('Use these shortcodes to display INR99 LMS content on your WordPress pages.', 'inr99-lms-connector'); ?></p>
                
                <div class="inr99-shortcode-list">
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_courses]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_courses]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display a grid or list of all available courses.', 'inr99-lms-connector'); ?></p>
                        <div class="inr99-shortcode-attrs">
                            <strong><?php esc_html_e('Attributes:', 'inr99-lms-connector'); ?></strong>
                            <code>layout</code>, <code>limit</code>, <code>category</code>, <code>sort</code>
                        </div>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_course id="123"]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_course id=&quot;123&quot;]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display detailed information for a specific course.', 'inr99-lms-connector'); ?></p>
                        <div class="inr99-shortcode-attrs">
                            <strong><?php esc_html_e('Attributes:', 'inr99-lms-connector'); ?></strong>
                            <code>id</code> (required), <code>layout</code>
                        </div>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_login]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_login]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display a login form for INR99 Academy.', 'inr99-lms-connector'); ?></p>
                        <div class="inr99-shortcode-attrs">
                            <strong><?php esc_html_e('Attributes:', 'inr99-lms-connector'); ?></strong>
                            <code>redirect</code>, <code>show_register</code>
                        </div>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_register]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_register]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display a registration form for new students.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_dashboard]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_dashboard]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display student dashboard with enrolled courses and progress.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_plans]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_plans]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display subscription plans and pricing options.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_instructor id="123"]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_instructor id=&quot;123&quot;]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display instructor profile and their courses.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_certificates]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_certificates]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display user\'s earned certificates.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-shortcode-item">
                        <div class="inr99-shortcode-header">
                            <code>[inr99_progress course_id="123"]</code>
                            <button class="button button-small copy-shortcode" data-shortcode="[inr99_progress course_id=&quot;123&quot;]">
                                <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                            </button>
                        </div>
                        <p><?php esc_html_e('Display user\'s learning progress for a course.', 'inr99-lms-connector'); ?></p>
                    </div>
                </div>
            </section>

            <!-- Widgets Section -->
            <section id="widgets" class="inr99-section">
                <h2><?php esc_html_e('Available Widgets', 'inr99-lms-connector'); ?></h2>
                <p><?php esc_html_e('Use WordPress widgets to display INR99 LMS content in your sidebar.', 'inr99-lms-connector'); ?></p>
                
                <div class="inr99-widget-list">
                    <div class="inr99-widget-item">
                        <h4><?php esc_html_e('INR99 Login Widget', 'inr99-lms-connector'); ?></h4>
                        <p><?php esc_html_e('Display a login form in your sidebar. Shows user info when logged in.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-widget-item">
                        <h4><?php esc_html_e('INR99 Featured Courses', 'inr99-lms-connector'); ?></h4>
                        <p><?php esc_html_e('Display a featured course or courses in your sidebar.', 'inr99-lms-connector'); ?></p>
                    </div>
                    
                    <div class="inr99-widget-item">
                        <h4><?php esc_html_e('INR99 Course Categories', 'inr99-lms-connector'); ?></h4>
                        <p><?php esc_html_e('Display a list of course categories.', 'inr99-lms-connector'); ?></p>
                    </div>
                </div>
                
                <p class="instruction">
                    <a href="<?php echo admin_url('widgets.php'); ?>"><?php esc_html_e('Go to Widgets', 'inr99-lms-connector'); ?></a> 
                    <?php esc_html_e('to add INR99 widgets to your sidebar.', 'inr99-lms-connector'); ?>
                </p>
            </section>

            <!-- Gutenberg Blocks Section -->
            <section id="gutenberg" class="inr99-section">
                <h2><?php esc_html_e('Gutenberg Blocks', 'inr99-lms-connector'); ?></h2>
                <p><?php esc_html_e('Use Gutenberg blocks to create rich content with INR99 LMS.', 'inr99-lms-connector'); ?></p>
                
                <div class="inr99-block-list">
                    <div class="inr99-block-item">
                        <div class="inr99-block-icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M4 19.5A2.5 2.5 0 016.5 17H20"/>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>
                            </svg>
                        </div>
                        <div class="inr99-block-info">
                            <h4><?php esc_html_e('Course Grid', 'inr99-lms-connector'); ?></h4>
                            <p><?php esc_html_e('Display courses in a customizable grid layout.', 'inr99-lms-connector'); ?></p>
                        </div>
                        <span class="inr99-block-status inr99-status-available"><?php esc_html_e('Available', 'inr99-lms-connector'); ?></span>
                    </div>
                    
                    <div class="inr99-block-item">
                        <div class="inr99-block-icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                            </svg>
                        </div>
                        <div class="inr99-block-info">
                            <h4><?php esc_html_e('Login Form', 'inr99-lms-connector'); ?></h4>
                            <p><?php esc_html_e('Add a login form anywhere on your site.', 'inr99-lms-connector'); ?></p>
                        </div>
                        <span class="inr99-block-status inr99-status-available"><?php esc_html_e('Available', 'inr99-lms-connector'); ?></span>
                    </div>
                    
                    <div class="inr99-block-item">
                        <div class="inr99-block-icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="12" cy="8" r="7"/>
                                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>
                            </svg>
                        </div>
                        <div class="inr99-block-info">
                            <h4><?php esc_html_e('Certificate Viewer', 'inr99-lms-connector'); ?></h4>
                            <p><?php esc_html_e('Display user certificates or certificate preview.', 'inr99-lms-connector'); ?></p>
                        </div>
                        <span class="inr99-block-status inr99-status-available"><?php esc_html_e('Available', 'inr99-lms-connector'); ?></span>
                    </div>
                </div>
                
                <p class="instruction">
                    <a href="<?php echo admin_url('site-editor.php'); ?>"><?php esc_html_e('Go to Site Editor', 'inr99-lms-connector'); ?></a> 
                    <?php esc_html_e('or use the block inserter to add INR99 blocks.', 'inr99-lms-connector'); ?>
                </p>
            </section>

            <!-- Webhooks Section -->
            <section id="webhooks" class="inr99-section">
                <h2><?php esc_html_e('Webhook Configuration', 'inr99-lms-connector'); ?></h2>
                <p><?php esc_html_e('Configure webhooks on your INR99 Academy dashboard to receive real-time updates.', 'inr99-lms-connector'); ?></p>
                
                <div class="inr99-webhook-info">
                    <h4><?php esc_html_e('Webhook URL', 'inr99-lms-connector'); ?></h4>
                    <div class="inr99-webhook-url">
                        <code><?php echo esc_url(rest_url('inr99-lms/v1/webhook')); ?></code>
                        <button class="button button-small copy-webhook-url" data-url="<?php echo esc_url(rest_url('inr99-lms/v1/webhook')); ?>">
                            <?php esc_html_e('Copy', 'inr99-lms-connector'); ?>
                        </button>
                    </div>
                    <p class="description"><?php esc_html_e('Add this URL to your INR99 Academy webhook settings.', 'inr99-lms-connector'); ?></p>
                </div>
                
                <div class="inr99-webhook-events">
                    <h4><?php esc_html_e('Supported Events', 'inr99-lms-connector'); ?></h4>
                    <ul>
                        <li><code>course.created</code> - <?php esc_html_e('Triggered when a new course is created', 'inr99-lms-connector'); ?></li>
                        <li><code>course.updated</code> - <?php esc_html_e('Triggered when a course is updated', 'inr99-lms-connector'); ?></li>
                        <li><code>course.published</code> - <?php esc_html_e('Triggered when a course is published', 'inr99-lms-connector'); ?></li>
                        <li><code>course.unpublished</code> - <?php esc_html_e('Triggered when a course is unpublished', 'inr99-lms-connector'); ?></li>
                        <li><code>enrollment.created</code> - <?php esc_html_e('Triggered when a user enrolls in a course', 'inr99-lms-connector'); ?></li>
                        <li><code>progress.updated</code> - <?php esc_html_e('Triggered when user progress is updated', 'inr99-lms-connector'); ?></li>
                        <li><code>certificate.issued</code> - <?php esc_html_e('Triggered when a certificate is issued', 'inr99-lms-connector'); ?></li>
                        <li><code>subscription.created</code> - <?php esc_html_e('Triggered when a subscription is created', 'inr99-lms-connector'); ?></li>
                        <li><code>subscription.cancelled</code> - <?php esc_html_e('Triggered when a subscription is cancelled', 'inr99-lms-connector'); ?></li>
                    </ul>
                </div>
                
                <div class="inr99-webhook-security">
                    <h4><?php esc_html_e('Security', 'inr99-lms-connector'); ?></h4>
                    <p><?php esc_html_e('Webhooks are verified using HMAC signature validation. The secret key is your API Secret configured in the General settings.', 'inr99-lms-connector'); ?></p>
                </div>
            </section>

            <!-- Troubleshooting Section -->
            <section id="troubleshooting" class="inr99-section">
                <h2><?php esc_html_e('Troubleshooting', 'inr99-lms-connector'); ?></h2>
                
                <div class="inr99-troubleshoot-list">
                    <div class="inr99-troubleshoot-item">
                        <details>
                            <summary><?php esc_html_e('Courses not displaying', 'inr99-lms-connector'); ?></summary>
                            <div class="inr99-troubleshoot-content">
                                <ol>
                                    <li><?php esc_html_e('Verify API credentials in Settings > General', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Test API connection using the "Test Connection" button', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Clear cache and try syncing courses again', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Check browser console for JavaScript errors', 'inr99-lms-connector'); ?></li>
                                </ol>
                            </div>
                        </details>
                    </div>
                    
                    <div class="inr99-troubleshoot-item">
                        <details>
                            <summary><?php esc_html_e('Login not working', 'inr99-lms-connector'); ?></summary>
                            <div class="inr99-troubleshoot-content">
                                <ol>
                                    <li><?php esc_html_e('Ensure SSO is enabled in Settings > Features', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Check that CORS settings allow your domain', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Verify redirect URLs are correctly configured', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Clear session cache and try again', 'inr99-lms-connector'); ?></li>
                                </ol>
                            </div>
                        </details>
                    </div>
                    
                    <div class="inr99-troubleshoot-item">
                        <details>
                            <summary><?php esc_html_e('Webhooks not receiving', 'inr99-lms-connector'); ?></summary>
                            <div class="inr99-troubleshoot-content">
                                <ol>
                                    <li><?php esc_html_e('Verify webhook URL is correctly configured in INR99 dashboard', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Check Debug Logs for webhook delivery attempts', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Ensure webhooks are enabled in Settings > Features', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Verify server allows incoming POST requests', 'inr99-lms-connector'); ?></li>
                                </ol>
                            </div>
                        </details>
                    </div>
                    
                    <div class="inr99-troubleshoot-item">
                        <details>
                            <summary><?php esc_html_e('Slow page load', 'inr99-lms-connector'); ?></summary>
                            <div class="inr99-troubleshoot-content">
                                <ol>
                                    <li><?php esc_html_e('Enable caching in Settings > Features', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Increase cache duration for less frequent updates', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Use CDN for course thumbnails', 'inr99-lms-connector'); ?></li>
                                    <li><?php esc_html_e('Optimize images before uploading to INR99', 'inr99-lms-connector'); ?></li>
                                </ol>
                            </div>
                        </details>
                    </div>
                </div>
                
                <div class="inr99-system-info">
                    <h4><?php esc_html_e('System Information', 'inr99-lms-connector'); ?></h4>
                    <table class="widefat">
                        <tr>
                            <td><?php esc_html_e('WordPress Version', 'inr99-lms-connector'); ?></td>
                            <td><?php echo esc_html(get_bloginfo('version')); ?></td>
                        </tr>
                        <tr>
                            <td><?php esc_html_e('PHP Version', 'inr99-lms-connector'); ?></td>
                            <td><?php echo esc_html(PHP_VERSION); ?></td>
                        </tr>
                        <tr>
                            <td><?php esc_html_e('Plugin Version', 'inr99-lms-connector'); ?></td>
                            <td><?php echo esc_html(INR99_LMS_VERSION); ?></td>
                        </tr>
                        <tr>
                            <td><?php esc_html_e('API Base URL', 'inr99-lms-connector'); ?></td>
                            <td><?php echo esc_html(get_option('inr99_api_base_url', 'Not configured')); ?></td>
                        </tr>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Copy shortcode buttons
    $('.copy-shortcode').on('click', function() {
        var shortcode = $(this).data('shortcode');
        navigator.clipboard.writeText(shortcode).then(function() {
            $(this).text('<?php esc_html_e('Copied!', 'inr99-lms-connector'); ?>');
            setTimeout(function() {
                $(this).text('<?php esc_html_e('Copy', 'inr99-lms-connector'); ?>');
            }.bind(this), 2000);
        }.bind(this));
    });
    
    // Copy webhook URL
    $('.copy-webhook-url').on('click', function() {
        var url = $(this).data('url');
        navigator.clipboard.writeText(url).then(function() {
            $(this).text('<?php esc_html_e('Copied!', 'inr99-lms-connector'); ?>');
            setTimeout(function() {
                $(this).text('<?php esc_html_e('Copy', 'inr99-lms-connector'); ?>');
            }.bind(this), 2000);
        }.bind(this));
    });
    
    // Clear cache
    $('#inr99-clear-cache-btn').on('click', function() {
        if (confirm('<?php esc_html_e('Are you sure you want to clear all cached data?', 'inr99-lms-connector'); ?>')) {
            $.ajax({
                url: inr99Admin.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'inr99_clear_cache',
                    nonce: inr99Admin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        alert(inr99Admin.strings.cleared + ' ' + response.data.count + ' items.');
                    } else {
                        alert(inr99Admin.strings.error + ' ' + response.data.message);
                    }
                },
                error: function() {
                    alert('<?php esc_html_e('An error occurred. Please try again.', 'inr99-lms-connector'); ?>');
                }
            });
        }
    });
    
    // Navigation smooth scroll
    $('.inr99-nav-item').on('click', function(e) {
        var target = $(this).attr('href');
        if (target.startsWith('#')) {
            e.preventDefault();
            var $target = $(target);
            if ($target.length) {
                $('html, body').animate({
                    scrollTop: $target.offset().top - 100
                }, 500);
                
                $('.inr99-nav-item').removeClass('active');
                $(this).addClass('active');
            }
        }
    });
    
    // Update active nav on scroll
    $(window).on('scroll', function() {
        var scrollPos = $(window).scrollTop() + 150;
        
        $('.inr99-section').each(function() {
            var top = $(this).offset().top;
            var bottom = top + $(this).outerHeight();
            
            if (scrollPos >= top && scrollPos < bottom) {
                var id = $(this).attr('id');
                $('.inr99-nav-item').removeClass('active');
                $('.inr99-nav-item[href="#' + id + '"]').addClass('active');
            }
        });
    });
});
</script>
