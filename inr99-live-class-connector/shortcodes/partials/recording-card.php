<?php
/**
 * INR99 Live Class Connector
 *
 * Recording Card Partial
 *
 * This template is used to render individual recording cards in the recordings gallery.
 *
 * @package INR99\LiveClassConnector\Shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

// Ensure $recording and $atts variables are available
if (!isset($recording) || !is_array($recording)) {
    return;
}

// Set default attributes if not provided
$atts = isset($atts) && is_array($atts) ? $atts : array(
    'thumbnail'   => 'yes',
    'duration'    => 'yes',
    'views'       => 'yes',
    'date'        => 'yes',
    'title'       => 'yes',
    'description' => 'no',
    'play_button' => 'yes',
);

// Extract recording data
$recording_id = isset($recording['id']) ? intval($recording['id']) : 0;
$title = isset($recording['title']) ? esc_html($recording['title']) : __('Untitled Recording', 'inr99-live-class-connector');
$description = isset($recording['description']) ? wp_trim_words(wp_kses_post($recording['description']), 20) : '';
$thumbnail_url = isset($recording['thumbnail_url']) ? esc_url($recording['thumbnail_url']) : '';
$duration = isset($recording['duration']) ? $recording['duration'] : '';
$view_count = isset($recording['view_count']) ? intval($recording['view_count']) : 0;
$date = isset($recording['date']) ? $recording['date'] : '';
$play_url = isset($recording['play_url']) ? esc_url($recording['play_url']) : '#';
$is_premium = isset($recording['is_premium']) ? (bool) $recording['is_premium'] : false;
$category = isset($recording['category']) ? esc_html($recording['category']) : '';
$instructor = isset($recording['instructor']) ? esc_html($recording['instructor']) : '';

?>
<article class="inr99-recording-card" data-recording-id="<?php echo $recording_id; ?>">
    <div class="inr99-recording-thumbnail-wrapper">

        <?php if (!empty($thumbnail_url)) : ?>
            <img src="<?php echo $thumbnail_url; ?>" alt="<?php echo $title; ?>" class="inr99-recording-thumbnail" loading="lazy">
        <?php else : ?>
            <div class="inr99-recording-thumbnail-placeholder">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="currentColor">
                    <path d="M24 4C12.95 4 4 12.95 4 24s8.95 20 20 20 20-8.95 20-20S35.05 4 24 4zm-4 29V15l14 9-14 9z"/>
                </svg>
            </div>
        <?php endif; ?>

        <?php if ('yes' === $atts['play_button']) : ?>
            <a href="<?php echo $play_url; ?>" class="inr99-play-overlay" target="_blank" aria-label="<?php esc_attr_e('Play recording', 'inr99-live-class-connector'); ?>">
                <div class="inr99-play-button">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                        <polygon points="5,3 19,12 5,21"/>
                    </svg>
                </div>
            </a>
        <?php endif; ?>

        <?php if ($is_premium) : ?>
            <span class="inr99-recording-badge inr99-badge-premium">
                <?php esc_html_e('Premium', 'inr99-live-class-connector'); ?>
            </span>
        <?php endif; ?>

        <?php if ('yes' === $atts['duration'] && !empty($duration)) : ?>
            <span class="inr99-recording-badge inr99-badge-duration">
                <?php echo esc_html($duration); ?>
            </span>
        <?php endif; ?>

    </div>

    <div class="inr99-recording-content">

        <?php if (!empty($category)) : ?>
            <span class="inr99-recording-category"><?php echo $category; ?></span>
        <?php endif; ?>

        <?php if ('yes' === $atts['title']) : ?>
            <h3 class="inr99-recording-title">
                <a href="<?php echo $play_url; ?>" target="_blank"><?php echo $title; ?></a>
            </h3>
        <?php endif; ?>

        <?php if ('yes' === $atts['description'] && !empty($description)) : ?>
            <p class="inr99-recording-description"><?php echo $description; ?></p>
        <?php endif; ?>

        <div class="inr99-recording-meta">

            <?php if ('yes' === $atts['date'] && !empty($date)) : ?>
                <span class="inr99-recording-date">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                        <path d="M12 2h-1V1h-2v1H5V1H3v1H2c-1.1 0-2 .9-2 2v9c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 11H2V7h10v6z"/>
                    </svg>
                    <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($date))); ?>
                </span>
            <?php endif; ?>

            <?php if ('yes' === $atts['views']) : ?>
                <span class="inr99-recording-views">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                        <path d="M7 4.5C4.57 4.5 2.5 6.57 2.5 9S4.57 13.5 7 13.5 11.5 11.43 11.5 9 9.43 4.5 7 4.5zm0 7C5.57 4.5 4 6.07 4 8s1.57 3.5 3 3.5 3-1.57 3-3.5-1.57-3.5-3-3.5z"/>
                    </svg>
                    <?php
                    printf(
                        _n('%d view', '%d views', $view_count, 'inr99-live-class-connector'),
                        $view_count
                    );
                    ?>
                </span>
            <?php endif; ?>

            <?php if (!empty($instructor)) : ?>
                <span class="inr99-recording-instructor">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
                        <path d="M7 7.5c1.66 0 3-1.34 3-3S8.66 1.5 7 1.5 4 2.84 4 4.5 5.34 7.5 7 7.5zm0 1c-2.33 0-7 1.17-7 3.5V14h14v-2c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                    <?php echo $instructor; ?>
                </span>
            <?php endif; ?>

        </div>

    </div>
</article>
