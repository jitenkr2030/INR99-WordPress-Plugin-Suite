<?php
/**
 * INR99 Register Shortcode
 * 
 * @package INR99LMS
 * @subpackage Shortcodes
 */

namespace INR99LMS\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Shortcode_Register {
    
    const SHORTCODE = 'inr99_register';
    
    /**
     * Render the registration form
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public static function render($atts) {
        $atts = shortcode_atts([
            'show_login' => 'true',
            'require_phone' => 'false',
            'terms_page' => '',
        ], $atts);
        
        if (is_user_logged_in()) {
            return self::render_already_logged_in();
        }
        
        wp_enqueue_style('inr99-lms-auth');
        wp_enqueue_script('inr99-lms-auth');
        
        ob_start();
        ?>
        <div class="inr99-lms-auth-container inr99-lms-register-container">
            <div class="inr99-lms-auth-tabs">
                <?php if ($atts['show_login'] === 'true'): ?>
                    <button type="button" class="tab-btn" data-tab="login">
                        <?php _e('Login', 'inr99-lms'); ?>
                    </button>
                <?php endif; ?>
                <button type="button" class="tab-btn active" data-tab="register">
                    <?php _e('Create Account', 'inr99-lms'); ?>
                </button>
            </div>
            
            <form id="inr99-register-form" class="inr99-lms-auth-form" method="post">
                <?php wp_nonce_field('inr99_register', 'inr99_register_nonce'); ?>
                
                <div class="form-field-group">
                    <label for="inr99_reg_name">
                        <?php _e('Full Name', 'inr99-lms'); ?>
                        <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="inr99_reg_name" 
                           name="name" 
                           required 
                           autocomplete="name"
                           placeholder="<?php _e('Enter your full name', 'inr99-lms'); ?>">
                </div>
                
                <div class="form-field-group">
                    <label for="inr99_reg_email">
                        <?php _e('Email Address', 'inr99-lms'); ?>
                        <span class="required">*</span>
                    </label>
                    <input type="email" 
                           id="inr99_reg_email" 
                           name="email" 
                           required 
                           autocomplete="email"
                           placeholder="<?php _e('Enter your email', 'inr99-lms'); ?>">
                </div>
                
                <div class="form-field-group">
                    <label for="inr99_reg_password">
                        <?php _e('Password', 'inr99-lms'); ?>
                        <span class="required">*</span>
                    </label>
                    <div class="password-input-wrapper">
                        <input type="password" 
                               id="inr99_reg_password" 
                               name="password" 
                               required 
                               autocomplete="new-password"
                               minlength="8"
                               placeholder="<?php _e('Create a password (min 8 characters)', 'inr99-lms'); ?>">
                        <button type="button" class="toggle-password" aria-label="<?php _e('Show password', 'inr99-lms'); ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill" style="width: 0%"></div>
                        </div>
                        <span class="strength-text"><?php _e('Password strength', 'inr99-lms'); ?></span>
                    </div>
                </div>
                
                <div class="form-field-group">
                    <label for="inr99_reg_password_confirm">
                        <?php _e('Confirm Password', 'inr99-lms'); ?>
                        <span class="required">*</span>
                    </label>
                    <input type="password" 
                           id="inr99_reg_password_confirm" 
                           name="password_confirm" 
                           required 
                           autocomplete="new-password"
                           placeholder="<?php _e('Confirm your password', 'inr99-lms'); ?>">
                </div>
                
                <div class="form-submit">
                    <button type="submit" class="submit-btn" name="inr99_register_submit">
                        <?php _e('Create My Account', 'inr99-lms'); ?>
                    </button>
                </div>
                
                <div class="form-message" style="display: none;"></div>
                
                <?php if ($atts['show_login'] === 'true'): ?>
                    <div class="form-footer">
                        <p>
                            <?php _e('Already have an account?', 'inr99-lms'); ?>
                            <a href="#" class="switch-to-login">
                                <?php _e('Login here', 'inr99-lms'); ?>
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
     */
    private static function render_already_logged_in() {
        ob_start();
        ?>
        <div class="inr99-lms-auth-container inr99-lms-already-logged-in">
            <div class="logged-in-message">
                <h3><?php _e('You are already logged in', 'inr99-lms'); ?></h3>
                <p><?php _e('Your account has been created successfully.', 'inr99-lms'); ?></p>
                <a href="<?php echo esc_url(home_url()); ?>" class="btn-primary">
                    <?php _e('Go to Homepage', 'inr99-lms'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
