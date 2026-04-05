<?php

/**
 * Dynamic shortcode to check and adjust the Hero Title
 */
add_shortcode('destination_hero_title', function() {
    $post_id = get_queried_object_id();
    $url = $_SERVER['REQUEST_URI'];

    $travel_guide_text_override = get_field('travel_guide_hero_title_override',$post_id);
    $local_team_text_override = get_field('local_team_hero_title_override',$post_id);

    if ((strpos($url, '/guide/') !== false) && $travel_guide_text_override) {
        return $travel_guide_text_override;
    } elseif ((strpos($url, '/local-team/') !== false) && $local_team_text_override) {
        return $local_team_text_override;
    }

    return get_the_title($post_id);
});

/**
 * Set an inline style to amend the hero mage
 */
add_action( 'wp_enqueue_scripts', function() {

    // Only run on destination pages
    $path     = trim( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );
    $segments = array_values( array_filter( explode( '/', $path ) ) );

    if ( empty( $segments[0] ) || strpos( $segments[0], 'destination-' ) !== 0 ) {
        return;
    }

    $post_id = get_queried_object_id();

    if ( isset( $segments[1] ) && $segments[1] === 'guide' ) {
        $image = get_field( 'travel_guide_hero_image', $post_id );
        $url   = is_array( $image ) ? $image['url'] : $image;

    } elseif ( isset( $segments[1] ) && $segments[1] === 'local-team' ) {
        $image = get_field( 'local_team_hero_image', $post_id );
        $url   = is_array( $image ) ? $image['url'] : $image;

    } else {
        $url = get_the_post_thumbnail_url( $post_id, 'full' );
    }

    if ( ! $url ) return;

    $css = '
        .hero-destination-bg > .elementor-motion-effects-container > .elementor-motion-effects-layer {
            background-image: url(' . esc_url( $url ) . ') !important;
        }
    ';

    wp_add_inline_style( 'elementor-frontend', $css );
} );

/**
 * Get and sort languages from an ACF repeater
 * Usage: [destination_languages field="languages_repeater"]
 */
add_shortcode('destination_languages', function($atts) {
    $atts = shortcode_atts([
            'field' => 'languages',
    ], $atts);

    $dest_id = get_queried_object_id();
    $languages = get_field($atts['field'], $dest_id);

    if (empty($languages) || !is_array($languages)) {
        return '';
    }

    // Sort the array: Primary language (true) comes first
    usort($languages, function($a, $b) {
        // cast to int (true = 1, false = 0) and compare descending
        return (int)$b['is_primary_language'] - (int)$a['is_primary_language'];
    });

    // Extract the titles from the Post Objects
    $names = [];
    foreach ($languages as $row) {
        $post_obj = $row['language'];

        if ($post_obj) {
            // Get the Title of the Language Post
            $names[] = get_the_title($post_obj->ID);
        }
    }

    return implode(',', $names);
});

add_shortcode('destination_summary_highlight_title', function() {
    $dest_id = get_queried_object_id();
    if (!$dest_id) return '';

    $title = get_post_field('summary_highlights_title', $dest_id);

    // This applies the standard WP formatting (paragraphs, etc.)
    return $title?:get_the_title($dest_id);
});
/**
 * Display phrases from the Primary Language of a Destination
 * Usage: [destination_phrases]
 */
add_shortcode('destination_phrases', function() {
    $dest_id = get_queried_object_id();
    $languages = get_field('languages', $dest_id); // The repeater on Destination

    if (empty($languages) || !is_array($languages)) return '';


    // 1. Find the Primary Language row
    $primary_lang_obj = null;
    foreach ($languages as $lang_row) {
        if ($lang_row['is_primary_language'] === true) {
            $primary_lang_obj = $lang_row['language']; // The Language Post Object
            break;
        }
    }

    // Fallback: If no primary is set, just take the first one in the list
    if (!$primary_lang_obj) {
        $primary_lang_obj = $languages[0]['language'];
    }

    if (!$primary_lang_obj) return '';

    // 2. Fetch the "phrases" repeater from the Language Post
    $phrases = get_field('phrases', $primary_lang_obj->ID);

    if (empty($phrases) || !is_array($phrases)) return '';

    // 3. Build the <ul> structure matching the original site
    $output = '<ul class="phrase-list">';

    foreach ($phrases as $row) {
        $phrase = $row['phrase_text'];
        $translation = $row['translation_text'];

        $output .= '<li>';
        $output .= '<b>' . esc_html($phrase) . '</b> - ' . esc_html($translation);
        $output .= '<br></li>';
    }

    $output .= '</ul>';

    return $output;
});

/**
 * Display Destination Seasons from ACF Repeater
 * Usage: [destination_seasons]
 */
add_shortcode('destination_seasons', function() {
    $dest_id = get_queried_object_id();
    $seasons = get_field('seasons', $dest_id); // Name of your repeater field

    if (empty($seasons) || !is_array($seasons)) return '';

    $output = '<ul class="seasons">';

    foreach ($seasons as $row) {
        $img     = $row['image']; // ACF Image Array
        $title   = esc_html($row['title']);
        $descr   = wp_kses_post($row['text_content']); // Allows basic HTML like <br> or <b>

        // Handle Image URL from Array
        $img_url = '';
        if (is_array($img)) {
            // Using 'large' or a 540x360 crop if you have one defined
            $img_url = !empty($img['sizes']['large']) ? $img['sizes']['large'] : $img['url'];
        } else {
            $img_url = $img;
        }

        $output .= '<li class="season travel-guide-area-period-season">';
        $output .= '    <div class="photo"><img src="' . esc_url($img_url) . '" alt="' . $title . '"></div>';
        $output .= '    <h3 class="heading">' . $title . '</h3>';
        $output .= '    <div class="descr">' . $descr . '</div>';
        $output .= '</li>';
    }

    $output .= '</ul>';

    return $output;
});

/**
 * Display Climate and Temperature tables from ACF Repeater
 * Usage: [destination_climate]
 */
add_shortcode('destination_climate', function() {
    $dest_id = get_queried_object_id();
    // Assuming 'temparatures_and_climate' is your repeater name
    $climate_data = get_field('temparatures_and_climate', $dest_id);

    if (empty($climate_data) || !is_array($climate_data)) return '';

    $output = '<ul class="list climate-list">';

    foreach ($climate_data as $row) {
        $location = esc_html($row['location_title']);

        $table_html = isset($row['html_table_content']) ? $row['html_table_content'] : '';

        $output .= '<li class="location travel-guide-area-period-location">';
        $output .= '    <h3 class="heading">' . $location . '</h3>';
        $output .= '    <div class="table-wrapper">' . $table_html . '</div>';
        $output .= '</li>';
    }

    $output .= '</ul>';

    return $output;
});

/**
 * Display Destination Holidays and Festivities from ACF Repeater
 * Usage: [destination_holidays]
 */
add_shortcode('destination_holidays', function() {
    $dest_id = get_queried_object_id();
    $holidays = get_field('holidays_and_festivities', $dest_id);

    if (empty($holidays) || !is_array($holidays)) return '';

    $output = '<div class="holidays">';
    $output .= '    <h2 class="heading">Holidays and festivities</h2>';
    $output .= '    <ul class="list">';

    foreach ($holidays as $row) {
        $title   = esc_html($row['title']);
        $period  = esc_html($row['month_season_label']);
        $descr   = wp_kses_post($row['description']);

        $output .= '        <li class="holiday travel-guide-area-period-holiday">';
        $output .= '            <h3 class="heading">' . $title . '</h3>';
        $output .= '            <div class="period">' . $period . '</div>';
        $output .= '            <div class="descr">' . $descr . '</div>';
        $output .= '        </li>';
    }

    $output .= '    </ul>';
    $output .= '</div>';

    return $output;
});

// Use a shortcode to get post content
add_shortcode('destination_raw_content', function() {
    $dest_id = get_queried_object_id();
    if (!$dest_id) return '';

    $content = get_post_field('post_content', $dest_id);

    // This applies the standard WP formatting (paragraphs, etc.)
    return apply_filters('the_content', $content);
});

add_shortcode('destination_places_slider', function() {
    $dest_id = get_queried_object_id();
    $places  = get_field('about_the_region', $dest_id);

    if (empty($places)) return '';

    $flickity_options = '{ 
        "cellAlign": "left", 
        "contain": true, 
        "prevNextButtons": false, 
        "pageDots": false, 
        "wrapAround": false,
        "freeScroll": true,
        "selectedAttraction": 0.01,
        "friction": 0.15
    }';

    $output = '<div class="main-carousel js-flickity" data-flickity=\'' . $flickity_options . '\'>';

    foreach ($places as $row) {
        $img    = $row['location_image'];
        $title  = esc_html($row['location_title']);
        $description  = esc_html($row['location_description']);

        if ( is_array($img) ) {
            // 'large' is usually 1024px, 'full' is original. Try 'large' first.
            $img_url = $img['sizes']['large'] ? $img['sizes']['large'] : $img['url'];
        } else {
            // Fallback if ACF is set to return "Image URL" instead of "Image Array"
            $img_url = $img;
        }


        $output .= '
        <div class="carousel-cell place travel-guide-area-summary-place" style="width: 100%; margin-right: 10px;">
            <div class="photo">
                <img src="' . $img_url . '" alt="' . $title . '" loading="lazy">
            </div>
            <div class="text">
                <h3 class="heading">' . $title . '</h3>
                <p class="descr">' . $description . '</p>
            </div>
        </div>';
    }

    $output .= '</div>';
    $output .= '
    <div class="actions is-visible" aria-hidden="true">
        <a class="action action-prev is-disabled" href="javascript:void(0)"><svg class="icon"><use xlink:href="#icon-fleche-gauche"></use></svg></a>
        <a class="action action-next" href="javascript:void(0)"><svg class="icon"><use xlink:href="#icon-fleche-droite"></use></svg></a>
    </div>
    ';

    return $output;
});

add_shortcode('destination_map_slider', function() {
    $dest_id = get_queried_object_id();
    $places  = get_field('about_the_region', $dest_id);

    if (empty($places)) return '';

    // Added adaptiveHeight and imagesLoaded for the height fix we discussed
    $flickity_options = '{ 
        "cellAlign": "left", 
        "contain": true, 
        "prevNextButtons": false, 
        "pageDots": false, 
        "wrapAround": false,
        "imagesLoaded": true,
        "adaptiveHeight": true
    }';

    $output = '<div class="main-carousel js-flickity" data-flickity=\'' . $flickity_options . '\'>';

    foreach ($places as $row) {
        $img    = $row['location_image'];
        $title  = esc_html($row['location_title']);
        $description  = esc_html($row['location_description']);
        // Assumes your ACF repeater has lat/lng fields
        $map_field = $row['map_location']; // ACF Map Object
        $lat = $map_field['lat'] ?? '';
        $lng = $map_field['lng'] ?? '';

        $img_url = is_array($img) ? ($img['sizes']['large'] ?: $img['url']) : $img;

        $output .= '
        <div class="carousel-cell place travel-guide-area-summary-place" 
             data-lat="' . $lat . '" 
             data-lng="' . $lng . '" 
             style="width: 100%; margin-right: 10px;">
            <div class="photo">
                <img src="' . $img_url . '" alt="' . $title . '" loading="lazy">
            </div>
            <div class="text">
                <h3 class="heading">' . $title . '</h3>
                <p class="descr">' . $description . '</p>
            </div>
        </div>';
    }

    $output .= '</div>';
    $output .= '
    <div class="actions is-visible">
        <a class="action action-prev is-disabled" href="javascript:void(0)"><svg class="icon"><use xlink:href="#icon-fleche-gauche"></use></svg></a>
        <a class="action action-next" href="javascript:void(0)"><svg class="icon"><use xlink:href="#icon-fleche-droite"></use></svg></a>
    </div>';

    return $output;
});
add_shortcode('destination_interactive_map_data', function() {
    $dest_id = get_queried_object_id();
    $places  = get_field('about_the_region', $dest_id);

    if (empty($places)) return '<div class="map-placeholder">No map data available.</div>';

    // 1. Collect markers for JS
    $markers_data = [];
    foreach ($places as $index => $row) {
        $map_field = $row['map_location']; // Your ACF Google Map field name
        if ($map_field) {
            $markers_data[] = [
                    'lat'   => $map_field['lat'],
                    'lng'   => $map_field['lng'],
                    'title' => $row['location_title'],
                    'index' => $index
            ];
        }
    }

    // 2. Output HTML Map Container
    $output = '<div id="destination-map" style="width: 100%; height: 100%; min-height: 500px;"></div>';

    // 3. Inject the markers into JS
    $output .= '<script type="text/javascript">
        var mapMarkersData = ' . json_encode($markers_data) . ';
    </script>';

    return $output;
});

add_shortcode('destination_mosaic_gallery', function() {
    $gallery = get_field('gallery', get_queried_object_id());
    if (empty($gallery)) return '';

    $output = '<ul class="mosaic-grid">';

    // Define the pattern of sizes from your source
    $pattern = ['is-2x2', 'is-1x1', 'is-1x2', 'is-1x1', 'is-1x2', 'is-2x2', 'is-1x1', 'is-1x1', 'is-1x1', 'is-1x2', 'is-2x2', 'is-1x1'];
    $i = 0;

    foreach ($gallery as $image) {
        // Get the class from the pattern, loop back to start if gallery is longer than pattern
        $size_class = $pattern[$i % count($pattern)];

        $output .= '<li class="mosaic-item ' . $size_class . '">';
        $output .= '    <a class="mosaic-link" href="' . esc_url($image['url']) . '" data-elementor-open-lightbox="yes">';
        $output .= '        <img src="' . esc_url($image['sizes']['large']) . '" alt="' . esc_attr($image['alt']) . '" loading="lazy">';
        $output .= '    </a>';
        $output .= '</li>';

        $i++;
    }

    $output .= '</ul>';
    return $output;
});

add_shortcode('destination_local_team_title', function() {
    $dest_id = get_queried_object_id();
    if (!$dest_id) return '';

    $title = get_post_field('summary_highlights_title', $dest_id);

    // This applies the standard WP formatting (paragraphs, etc.)
    return 'our team in '.get_the_title($dest_id);
});

/**
 * Code to handle Destination pages
 */
add_action('init', function() {
    // Existing endpoints
    add_rewrite_endpoint('guide', EP_PERMALINK);
    add_rewrite_endpoint('local-team', EP_PERMALINK);

});

add_filter('query_vars', function($vars) {
    $vars[] = 'guide';
    $vars[] = 'local-team';
//    $vars[] = 'section';
    return $vars;
});

add_action('generate_rewrite_rules', function($wp_rewrite) {
    $new_rules = [
        // 1. Matches: /destination/jordan/guide/summary/ (and others)
            'destination/([^/]+)/guide/([^/]+)/?$' => 'index.php?destination=$matches[1]&guide=1&section=$matches[2]',

        // 2. Matches: /destination/jordan/local-team/
            'destination/([^/]+)/local-team/?$'    => 'index.php?destination=$matches[1]&local-team=1',
    ];
    $wp_rewrite->rules = $new_rules + $wp_rewrite->rules;
});

/**
 * Shortcode to get dynamic URLs for Destination Tabs and Sub-tabs
 * Usage: [dest_url path="guide/summary"]
 * Usage: [dest_url path="local-team"]
 * Usage: [dest_url] (Returns base destination URL)
 */
//add_shortcode('dest_url', function($atts) {
//    $atts = shortcode_atts([
//            'path' => '',
//    ], $atts);
//
//    $post_id = get_the_ID();
//    if (!$post_id) return '#';
//
//    $base_url = get_permalink($post_id);
//
//    // Ensure the base URL ends with a slash before appending path
//    $base_url = user_trailingslashit($base_url);
//
//    if (empty($atts['path'])) {
//        return $base_url;
//    }
//
//    // Append path and ensure it also has a trailing slash
//    return user_trailingslashit($base_url . ltrim($atts['path'], '/'));
//});
//
///**
// * Shortcode to handle the destination content switch and inner template layout.
// */
//add_shortcode('destination_content_switcher', function() {
//    $destination_id = get_queried_object_id();
//
//    $is_guide = get_query_var('guide');
//
//    $current_url = $_SERVER['REQUEST_URI'];
//    $is_team = (strpos($current_url, '/local-team') !== false);
//
//    // Use the saved template IDs for the relevant content
//    $trips_id = 252;
//    $about_id = 254;
//    $team_id  = 371;
//
//    $template_id = $trips_id; // Default
//
//    if ( $is_guide ) {
//        $template_id = $about_id;
//    } elseif ( $is_team ) {
//        $template_id = $team_id;
//    }
//
//    //Save the current post state
//    global $post;
//    $original_post = $post;
//
//    // Manually fetch the Destination post object and set it as global
//    $post = get_post($destination_id);
//
//    setup_postdata($post);
//
//    $content = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id );
//
//    // Restore the original post state to avoid breaking the rest of the page
//    $post = $original_post;
//    setup_postdata($post);
//    wp_reset_postdata();
//
//    return $content;
//});
//
///**
// * Content Switcher for "About the Destination" content
// */
//add_shortcode('destination_sub_switcher', function() {
//    $section = get_query_var('guide');
//
//    // Default to 'summary' if the URL is just /guide/ or /guide/summary/
//    if (empty($section)) $section = 'summary';
//
//    // Map the URL slugs to your 5 specific Elementor Template IDs
//    $sub_templates = [
//            'summary'               => 302,
//            'practical-information' => 333,
//            'when-to-go'            => 344,
//            'what-to-see'           => 346,
//            'faq'                   => 347
//    ];
//
//    $template_id = isset($sub_templates[$section]) ? $sub_templates[$section] : $sub_templates['summary'];
//
//    // Force context so ACF fields within these sub-templates see the Destination post
//    $destination_id = get_queried_object_id();
//    global $post;
//    $original_post = $post;
//    $post = get_post($destination_id);
//    setup_postdata($post);
//
//    $content = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($template_id);
//
//    wp_reset_postdata();
//    $post = $original_post;
//
//    return $content;
//});

/**
 * Automatically highlight the active Destination Tab based on URL
 */
add_action('wp_footer', function() {
    // Only run on destination-related pages
    if ( !is_singular('destination') && strpos($_SERVER['REQUEST_URI'], 'destination-') === false ) return;

    $current_url = $_SERVER['REQUEST_URI'];

    // Identify which tab is active
    $active_index = 1; // Default to "Our Trips"
    if (strpos($current_url, '/guide/') !== false) {
        $active_index = 2; // "About the Destination"
    } elseif (strpos($current_url, '/local-team/') !== false) {
        $active_index = 3; // "Local Team"
    }
    ?>
    <style>
        /* Target the specific tab by its position in the list */
        .destination-nav-tabs ul li:nth-child(<?php echo $active_index; ?>) {
            background-color: #ffffff !important;
        }
    </style>
    <?php
});



