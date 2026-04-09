<?php

add_filter('acf/load_value', function($value, $post_id, $field) {
    // Exit if we are in the admin dashboard
    if (is_admin()) {
        return $value;
    }

    // Use the value from the sub-page if it exists
    if (!empty($value)) {
        return $value;
    }

    // Get the parent ID of the current page
    $parent_id = wp_get_post_parent_id($post_id);

    if ($parent_id) {
        $parent_post = get_post($parent_id);

        // continue if the parent slug is 'about-us'
        if ($parent_post && $parent_post->post_name === 'about-us') {

            // Try to pull the field from the parent
            $parent_value = get_field($field['name'], $parent_id);

            if (!empty($parent_value)) {
                return $parent_value;
            }
        }
    }

    return $value;
}, 10, 3);

/**
 * Display About Us Figures from ACF Repeater
 * Usage: [about_us_figures repeater={repeater field name}]
 */
add_shortcode('about_us_figures', function($atts) {

    $atts = shortcode_atts([
        'repeater' => 'who_we_are_figures',
    ], $atts);
    $repeater_field = $atts['repeater'];

    $page_id = get_queried_object_id();
    $parent_id = wp_get_post_parent_id($page_id);

    if ($parent_id) {
        $parent_post = get_post($parent_id);

        if ($parent_post && $parent_post->post_name === 'about-us') {
            // This is a child of about us, so continue to process the shortcode
            $figures = get_field($repeater_field,$parent_id);

            if (empty($figures) || !is_array($figures)) return '';

            $output = '<div class="figures-wrapper">';
            $output .= '    <ul class="figures">';

            foreach ($figures as $row) {
                $value = $row['value'];
                $text  = $row['text'];

                $output .= "        <li class=\"figure\"><strong>${value}</strong> ${text}</li>";
            }

            $output .= '    </ul>';
            $output .= '</div>';

            return $output;
        }
    }

    return '';
});

function kandoo_local_team_filter_shortcode() {
    $teams = get_posts([
            'post_type'      => 'local-team',
            'post_status'         => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC'
    ]);

    if (!$teams) return '';

    ob_start(); ?>
    <div class="filter" aria-hidden="true">
        <div class="front-components-x-select xselect" tabindex="0">
            <div class="main has-icon">
                <input type="hidden" name="destination" value="">
                <svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg#icon-localisation"></use></svg>
                <span class="label">Destination</span>
                <span class="value">Anywhere</span>
            </div>

            <div class="selector" style="display:none;">
                <div class="search">
                    <input type="text" value="" placeholder="Search">
                </div>
                <ul class="options ps">
                    <li class="front-components-x-select-option" data-value="">
                        <span class="label">Anywhere</span>
                    </li>
                    <?php foreach ($teams as $team) : ?>
                        <li class="front-components-x-select-option" data-value="<?php echo esc_attr($team->post_name); ?>">
                            <span class="label"><?php echo esc_html($team->post_title); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('team_filter_dropdown', 'kandoo_local_team_filter_shortcode');

function about_us_local_team_slider() {
    $teams = get_posts([
            'post_type'      => 'local-team',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC'
    ]);

    if (!$teams) return '';

    ob_start(); ?>
    <div class="contact flat-about-area-agencies-contact has-actions">
        <div class="inner">
            <div class="word" id="flat-about-area-agencies-contact-word">
                <h3 class="heading">A word from our team</h3>
                <div class="content" id="team-word-content">
                </div>
            </div>

            <div id="flat-about-area-agencies-contact-agencies" class="agencies">
                <ul class="list team-flickity-slider">
                    <?php foreach ($teams as $team) :
                        $address = get_field('local_team_address', $team->ID);
                        $intro   = get_field('intro_text', $team->ID);
                        // Get coordinates if you have a Google Map field, or separate lat/lng fields
                        $location = get_field('map_location', $team->ID);
                        $lat = $location['lat'] ?? '';
                        $lng = $location['lng'] ?? '';
                        ?>
                        <li class="agency flat-about-area-agencies-contact-agency"
                            data-word="<?php echo esc_attr($intro); ?>"
                            data-lat="<?php echo esc_attr($lat); ?>"
                            data-lng="<?php echo esc_attr($lng); ?>">
                            <h3 class="heading"><?php echo $team->post_title; ?></h3>
                            <div class="details is-rt">
                                <?php echo wpautop($address); ?>
                            </div>
                        </li>
                    <?php endforeach;?>
                </ul>

                <div class="actions is-visible">
                    <button class="action action-prev"><svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg#icon-fleche-gauche"></use></svg></button>
                    <button class="action action-next"><svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg#icon-fleche-droite"></use></svg></button>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('about_us_local_team_slider', 'about_us_local_team_slider');

function about_us_local_team_data_slug() {

    return 'data-destination|'.get_post_field('post_name', get_the_ID());

}
add_shortcode('about_us_local_team_data_slug', 'about_us_local_team_data_slug');

/**
 * Display About Us - Our Story repeater Content
 * Usage: [about_us_our_story_content]
 */
add_shortcode('about_us_our_story_content', function() {

    $history = get_field('our_story_history_periods');

    if (empty($history) || !is_array($history)) return '';

    ?>
    <div class="periods flat-about-area-history-periods">
        <ul class="list">
    <?php

    foreach ($history as $row) :
        $image   = $row['image'];
        $title   = esc_html($row['title']);
        $descr   = wp_kses_post($row['text']);

    ?>
            <li class="period">
                <div class="photo">
                    <img alt="<?php echo $image['alt']; ?>"
                         title="<?php echo $image['title']; ?>"
                         src="<?php echo $image['url']; ?>">
                </div>
                <h3 class="heading"><?php echo $title; ?></h3>
                <div class="descr is-rt">
                    <div><?php echo $descr; ?></div>
                </div>
            </li>

    <?php endforeach;?>

        </ul>
    </div>

    <?php
});

/**
 * Display About Us - Our Values repeater Content
 * Usage: [about_us_our_values_content]
 */
add_shortcode('about_us_our_values_content', function() {

    $history = get_field('our_values_list');

    if (empty($history) || !is_array($history)) return '';

    ?>
    <div class="periods flat-about-area-values">
        <ul class="list">
            <?php

            foreach ($history as $row) :
                $image   = $row['image'];
                $title   = esc_html($row['title']);
                $descr   = wp_kses_post($row['text']);

                ?>
                <li class="period">
                    <div class="photo">
                        <img alt="<?php echo $image['alt']; ?>"
                             title="<?php echo $image['title']; ?>"
                             src="<?php echo $image['url']; ?>">
                    </div>
                    <div class="content">
                        <h3 class="heading"><?php echo $title; ?></h3>
                        <div class="descr is-rt">
                            <div><?php echo $descr; ?></div>
                        </div>
                    </div>
                </li>

            <?php endforeach;?>

        </ul>
    </div>

    <?php
});

/**
 * Display About Us - Our Trips repeater Content
 * Usage: [about_us_our_trips_content]
 */
add_shortcode('about_us_our_trips_content', function() {

    $groups = get_field('our_trips_groups');

    if (empty($groups) || !is_array($groups)) return '';

    ?>
    <div class="periods flat-about-area-groups">
        <ul class="list">
            <?php

            foreach ($groups as $row) :
                $image   = $row['image'];
                $title   = esc_html($row['title']);
                $descr   = wp_kses_post($row['text']);

                ?>
                <li class="period">
                    <div class="photo">
                        <img alt="<?php echo $image['alt']; ?>"
                             title="<?php echo $image['title']; ?>"
                             src="<?php echo $image['url']; ?>">
                    </div>
                    <div class="content">
                        <h3 class="heading"><?php echo $title; ?></h3>
                        <div class="descr is-rt">
                            <div><?php echo $descr; ?></div>
                        </div>
                    </div>
                </li>

            <?php endforeach;?>

        </ul>
    </div>

    <?php
});

/**
 * Display About Us - Our Trips Levels Content
 * Usage: [about_us_our_trips_levels]
 */
add_shortcode('about_us_our_trips_levels', function() {

    $levels = get_terms([
            'taxonomy'   => 'level', // Replace with your actual taxonomy slug
            'hide_empty' => false,
            'orderby'    => 'term_id', // Or 'meta_value_num' if you have a custom 'order' field
            'order'      => 'ASC'
    ]);

    if ( ! empty( $levels ) && ! is_wp_error( $levels ) ) :

    ?>
    <div class="levels flat-about-area-levels">
        <ul class="list">
            <?php

            foreach ( $levels as $level ) :

                $term_ref = 'term_' . $level->term_id;
                $image = get_field('icon_raw_svg', $term_ref);
                $title = $level->name;

                ?>
                <li class="level">
                    <div class="photo">
                        <?php echo $image; ?>
                    </div>
                    <div class="content">
                        <h3 class="heading"><?php echo $title; ?></h3>
                        <div class="descr is-rt">
                            <?php
                            // 3. Loop through the 'level_abilities' Repeater
                            if ( have_rows('level_abilities', $term_ref) ) : ?>
                                <ul class="ability-list">
                                    <?php while ( have_rows('level_abilities', $term_ref) ) : the_row();
                                        $ability = get_sub_field('ability_text');
                                        if ( $ability ) : ?>
                                            <li><?php echo esc_html($ability); ?></li>
                                        <?php endif;
                                    endwhile; ?>
                                </ul>
                            <?php else : ?>
                                <p>No specific abilities listed for this level.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </li>

            <?php endforeach;?>

        </ul>
    </div>

    <?php

    endif;

});

function kandoo_mosaic_shortcode() {
    if ( ! have_rows('mosaic_repeater') ) return '';

    $output = '<nav class="flat-sustainability-nav">';
    $output .= '<ul class="list">';

    while ( have_rows('mosaic_repeater') ) : the_row();

        $image     = get_sub_field('image');
        $title     = get_sub_field('title');
        $subtitle  = get_sub_field('subtitle');
        $link      = get_sub_field('link');
        $tile_size = get_sub_field('tile_size');

        $img_url = isset($image['url']) ? $image['url'] : '';
        $img_alt = isset($image['alt']) ? $image['alt'] : $title;

        // Added 'megalink' class for the CSS trigger
        $output .= '<li class="item flat-sustainability-nav-item ' . esc_attr($tile_size) . ' megalink">';

        // 1. Photo
        $output .= '  <div class="photo">';
        if ($img_url) {
            $output .= '    <img alt="' . esc_attr($img_alt) . '" src="' . esc_url($img_url) . '">';
        }
        $output .= '  </div>';

        // 2. Text Overlay
        $output .= '  <div class="text">';
        $output .= '    <h2 class="heading">' . esc_html($title) . '</h2>';
        $output .= '    <div class="catchline">' . esc_html($subtitle) . '</div>';
        $output .= '  </div>';

        // 3. THE MAGIC LINK: This spans the entire LI
        $output .= '  <a class="megalink-proxy" href="' . esc_url($link) . '" aria-label="Read more about ' . esc_attr($title) . '"></a>';

        $output .= '</li>';

    endwhile;

    $output .= '</ul>';
    $output .= '</nav>';

    return $output;
}
add_shortcode('mosaic_grid', 'kandoo_mosaic_shortcode');

function kandoo_local_team_url() {

    $local_team_id = get_the_ID();

    if ( ! $local_team_id ) {
        return '';
    }

    $destinations = get_posts([
            'post_type'      => 'destination',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_key'       => 'local_team_post',
            'meta_value'     => $local_team_id, // Simple ID lookup
            'meta_compare'   => '='
    ]);

    if ( ! empty( $destinations ) ) {

        $destination_url = get_permalink($destinations[0]->ID);

        $final_url = user_trailingslashit( rtrim($destination_url, '/') . '/local-team' );

        return esc_url($final_url);

    }

    return '';

}
add_shortcode('local_team_page_url', 'kandoo_local_team_url');