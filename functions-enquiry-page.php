<?php

add_shortcode('trip_summary_sidebar', function() {
    $code = isset($_GET['trip_code']) ? sanitize_text_field($_GET['trip_code']) : '';
    $trip = get_adventure_by_code($code);

    if (!$trip) return '';

    $trip_id = $trip->ID;

    // Fetch ACF Data
    $photo        = get_the_post_thumbnail_url($trip_id, 'thumbnail'); // 100x100 style
    $destination  = get_field('destination_object',$trip_id);
    $themes       = get_the_terms($trip_id, 'experience');
    $duration     = get_field('number_of_days', $trip_id);
    $level        = get_the_terms($trip_id, 'level');

    ob_start();
    ?>
    <div class="tour flat-request-tour-inner">
        <div class="main">
            <div class="photo">
                <img src="<?php echo esc_url($photo); ?>" alt="<?php echo esc_attr($trip->post_title); ?>">
            </div>
            <div class="text">
                <div class="name"><?php echo esc_html($trip->post_title); ?></div>
                <div class="destination">
                    <?php if ($destination) echo esc_html($destination->post_title); ?>
                </div>
                <div class="themes">
                    <?php if ($themes) : foreach ($themes as $theme) : ?>
                        <span class="theme"><?php echo esc_html($theme->name); ?></span>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
        <ul class="features">
            <li class="feature">
                <span class="label">Reference:</span>
                <span class="value"><?php echo esc_html($code); ?></span>
            </li>
            <?php if ($duration) : ?>
                <li class="feature">
                    <span class="label">Duration:</span>
                    <span class="value"><?php echo esc_html($duration); ?> days</span>
                </li>
            <?php endif; ?>
            <?php if ($level) : ?>
                <li class="feature">
                    <span class="label">Difficulty level:</span>
                    <span class="value"><?php echo esc_html($level[0]->name); ?></span>
                </li>
            <?php endif; ?>
        </ul>
    </div>
    <?php
    return ob_get_clean();
});