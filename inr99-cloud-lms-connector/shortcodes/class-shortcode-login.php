<?php
/**
 * INR99 Login Shortcode
 * 
 * @package INR99LMS
 * @subpackage Shortcodes
 */

namespace INR99LMS\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Shortcode_Login {
    
    const SHORTCODE = 'inr99_login';
    
    /**
     * Render the login form
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public static function render($atts) {
        $atts = shortcode_atts([
            'redirect' => '',
            'show_register' => 'true',
            'template' => 'default',
        ], $atts);
        
        // Already logged in?
        if (is_user_logged_in()) {
            return self::render_already_logged_in($atts);
        }
        
        wp_enqueue_style('inr99-lms-auth');
        wp_enqueue_script('inr99-lms-auth');
        
        ob_start();
        ?>
        <div class="inr99-lms-auth-container inr99-lms-login-container">
            <div class="inr99-lms-auth-tabs">
                <button type="button" class="tab-btn active" data-tab="login">
                    <?php _e('Login', 'inr99-lms'); ?>
                </button>
                <?php if ($atts['show_register'] === 'true'): ?>
                    <button type="button" class="tab-btn" data-tab="register">
                        <?php _e('Register', 'inr99-lms'); ?>
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- Login Form -->
            <form id="inr99-login-form" class="inr99-lms-auth-form" method="post">
                <?php wp_nonce_field('inr99_login', 'inr99_login_nonce'); ?>
                
                <div class="form-field-group">
                    <label for="inr99_login_email">
                        <?php _e('Email Address', 'inr99-lms'); ?>
                        <span class="required">*</span>
                    </label>
                    <input type="email" 
                           id="inr99_login_email" 
                           name="email" 
                           required 
                           autocomplete="email"
                           placeholder="<?php _e('Enter your email', 'inr99-lms'); ?>">
                </div>
                
                <div class="form-field-group">
                    <label for="inr99_login_password">
                        <?php _e('Password', 'inr99-lms'); ?>
                        <span class="required">*</span>
                    </label>
                    <div class="password-input-wrapper">
                        <input type="password" 
                               id="inr99_login_password" 
                               name="password" 
                               required 
                               autocomplete="current-password"
                               placeholder="<?php _e('Enter your password', 'inr99-lms'); ?>">
                        <button type="button" class="toggle-password" aria-label="<?php _e('Show password', 'inr99-lms'); ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>
                
                <div class="form-field-group form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" value="1">
                        <?php _e('Remember me', 'inr99-lms'); ?>
                    </label>
                    <a href="<?php echo wp_lostpassword_url(); ?>" class="forgot-password-link">
                        <?php _e('Forgot password?', 'inr99-lms'); ?>
                    </a>
                </div>
                
                <div class="form-submit">
                    <button type="submit" class="submit-btn" name="inr99_login_submit">
                        <?php _e('Login to Your Account', 'inr99-lms'); ?>
                    </button>
                </div>
                
                <div class="form-message" style="display: none;"></div>
                
                <?php if ($atts['show_register'] === 'true'): ?>
                    <div class="form-footer">
                        <p>
                            <?php _e("Don't have an account?", 'inr99-lms'); ?>
                            <a href="#" class="switch-to-register">
                                <?php _e('Create one now', 'inr99-lms'); ?>
                            </a>
                        </p>
                    </div>
                <?php endif; ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render already logged in state
     * 
     * @param array $atts
     * @return string
     */
    private static function render_already_logged_in($atts) {
        $current_user = wp_get_current_user();
        $redirect_url = !empty($atts['redirect']) ? $atts['redirect'] : home_url();
        
        ob_start();
        ?>
        <div class="inr99-lms-auth-container inr99-lms-already-logged-in">
            <div class="logged-in-message">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <h3><?php _e('Welcome back!', 'inr99-lms'); ?></h3>
                <p><?php printf(__('Logged in as %s', 'inr99-lms'), '<strong>' . esc_html($current_user->display_name) . '</strong>'); ?></p>
                <div class="logged-in-actions">
                    <a href="<?php echo esc_url($redirect_url); ?>" class="btn-primary">
                        <?php _e('Continue', 'inr99-lms'); ?>
                    </a>
                    <a href="<?php echo wp_logout_url($redirect_url); ?>" class="btn-secondary">
                        <?php _e('Logout', 'inr99-lms'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
