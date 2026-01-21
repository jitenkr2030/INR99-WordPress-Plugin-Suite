<?php
/**
 * INR99 Plans Shortcode
 * 
 * @package INR99LMS
 * @subpackage Shortcodes
 */

namespace INR99LMS\Shortcodes;

if (!defined('ABSPATH')) {
    exit;
}

class INR99_Shortcode_Plans {
    
    const SHORTCODE = 'inr99_plans';
    
    /**
     * Render the subscription plans
     * 
     * @param array $atts Shortcode attributes
     * @return string
     */
    public static function render($atts) {
        $atts = shortcode_atts([
            'layout' => 'grid',
            'featured' => '',
            'columns' => 3,
        ], $atts);
        
        wp_enqueue_style('inr99-lms-plans');
        wp_enqueue_script('inr99-lms-plans');
        
        // Get plans from API
        $api_client = inr99_lms_api();
        $plans = $api_client->get_plans();
        
        if (is_wp_error($plans)) {
            return '<div class="inr99-lms-error">' . esc_html($plans->get_error_message()) . '</div>';
        }
        
        ob_start();
        ?>
        <div class="inr99-lms-plans-container">
            <div class="inr99-lms-plans inr99-lms-columns-<?php echo esc_attr($atts['columns']); ?>">
                <?php foreach ($plans as $plan): ?>
                    <?php 
                    $is_featured = $atts['featured'] === $plan['id'];
                    self::render_plan_card($plan, $is_featured);
                    ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render individual plan card
     */
    private static function render_plan_card($plan, $is_featured) {
        $price = $plan['price_monthly'] ?? 0;
        $is_free = $price == 0;
        $features = $plan['features'] ?? [];
        $cta_text = $plan['cta_text'] ?? __('Get Started', 'inr99-lms');
        $cta_url = $plan['checkout_url'] ?? '#';
        
        ?>
        <article class="plan-card <?php echo esc_attr($plan['tier']); ?> <?php echo $is_featured ? 'featured' : ''; ?>" 
                 data-plan-id="<?php echo esc_attr($plan['id']); ?>">
            
            <?php if ($is_featured): ?>
            <div class="featured-badge"><?php _e('Most Popular', 'inr99-lms'); ?></div>
            <?php endif; ?>
            
            <div class="plan-header">
                <h3 class="plan-name"><?php echo esc_html($plan['name']); ?></h3>
                <div class="plan-description">
                    <?php echo wp_kses_post($plan['description'] ?? ''); ?>
                </div>
            </div>
            
            <div class="plan-pricing">
                <?php if ($is_free): ?>
                    <div class="price-display">
                        <span class="price"><?php _e('Free', 'inr99-lms'); ?></span>
                    </div>
                <?php else: ?>
                    <div class="price-display">
                        <span class="current-price">
                            <span class="currency">₹</span>
                            <span class="amount"><?php echo esc_html(number_format($price, 0)); ?></span>
                            <span class="period">/<?php _e('month', 'inr99-lms'); ?></span>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="plan-features">
                <ul>
                    <?php foreach ($features as $feature): ?>
                        <li class="<?php echo $feature['included'] ? 'included' : 'excluded'; ?>">
                            <span class="feature-icon">
                                <?php if ($feature['included']): ?>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                <?php else: ?>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <line x1="18" y1="6" x2="6" y2="18"/>
                                        <line x1="6" y1="6" x2="18" y2="18"/>
                                    </svg>
                                <?php endif; ?>
                            </span>
                            <span class="feature-text"><?php echo esc_html($feature['text']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="plan-cta">
                <a href="<?php echo esc_url($cta_url); ?>" class="plan-btn default">
                    <?php echo esc_html($cta_text); ?>
                </a>
            </div>
        </article>
        <?php
    }
}
