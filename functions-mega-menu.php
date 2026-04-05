<?php

/**
 * Shortcode for the Continent Navigation List
 * Usage: [mega_menu_continents]
 */
add_shortcode('mega_menu_continents', function() {
    $continents = get_terms([
        'taxonomy'   => 'continent',
        'hide_empty' => false,
    ]);

    if (empty($continents)) return '';

    $output = '<ul id="continent-selector" class="elementor-icon-list-items">';

    foreach ($continents as $continent) {
        $output .= sprintf(
            '<li class="continent-nav-item elementor-icon-list-item" data-slug="%s">
                <span class="elementor-icon-list-text">%s</span>
            </li>',
            esc_attr($continent->slug),
            esc_html($continent->name)
        );
    }

    $output .= '</ul>';
    return $output;
});

/**
 * 2. Shortcode for the Destination Sub-Lists
 * Usage: [mega_menu_destinations]
 */
add_shortcode('mega_menu_destinations', function() {
    $continents = get_terms([
        'taxonomy'   => 'continent',
        'hide_empty' => true,
    ]);

    $output = '<div id="mega-menu-destinations-wrapper">';

    foreach ($continents as $continent) {
        $query = new WP_Query([
            'post_type'      => 'destination',
            'posts_per_page' => -1,
            'meta_query'     => [['key' => 'is_mega_menu_item', 'value' => '1', 'compare' => '==']],
            'tax_query'      => [['taxonomy' => 'continent', 'field' => 'slug', 'terms' => $continent->slug]]
        ]);

        $output .= sprintf(
            '<ul class="destinations-sub-list elementor-icon-list-items" data-continent="%s" style="display:none;">',
            esc_attr($continent->slug)
        );

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $output .= sprintf(
                    '<li class="elementor-icon-list-item"><a href="%s"><span class="elementor-icon-list-text">%s</span></a></li>',
                    get_permalink(),
                    get_the_title()
                );
            }
        }
        $output .= '</ul>';
        wp_reset_postdata();
    }

    $output .= '</div>';
    return $output;
});

/**
 * Shortcode to generate dynamic destination lists grouped by continent
 * Usage: Place [mega_menu_destinations] in an Elementor HTML or Shortcode widget
 */
add_shortcode('mega_menu_destinations', function() {
    $continents = get_terms([
        'taxonomy'   => 'continent', // Ensure this matches your taxonomy slug
        'hide_empty' => true,
    ]);

    if (empty($continents)) return '';

    $output = '<div id="mega-menu-destinations-wrapper">';

    foreach ($continents as $continent) {
        $args = [
            'post_type'      => 'destination',
            'posts_per_page' => -1,
            'meta_query'     => [
                [
                    'key'     => 'is_mega_menu_item',
                    'value'   => '1',
                    'compare' => '=='
                ]
            ],
            'tax_query' => [
                [
                    'taxonomy' => 'continent',
                    'field'    => 'slug',
                    'terms'    => $continent->slug,
                ]
            ]
        ];

        $query = new WP_Query($args);

        // We create a hidden list for every continent
        $output .= sprintf(
            '<ul class="destinations-sub-list elementor-icon-list-items" data-continent="%s" style="display:none;">',
            esc_attr($continent->slug)
        );

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $output .= '<li class="elementor-icon-list-item">';
                $output .= sprintf('<a href="%s"><span class="elementor-icon-list-text">%s</span></a>', get_permalink(), get_the_title());
                $output .= '</li>';
            }
        } else {
            $output .= '<li class="elementor-icon-list-item">No destinations found</li>';
        }

        $output .= '</ul>';
        wp_reset_postdata();
    }

    $output .= '</div>';
    return $output;
});
