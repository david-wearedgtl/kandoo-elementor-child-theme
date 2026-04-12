<?php

/**
 * Theme functions and definitions.
 *
 * For additional information on potential customization options,
 * read the developers' documentation:
 *
 * https://developers.elementor.com/docs/hello-elementor-theme/
 *
 * @package HelloElementorChild
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

define('KANDOO_THEME_VERSION', '1.0.0');
define('GOOGLE_MAPS_API_KEY','AIzaSyBCf0xcMwtSQ0t9G4uzTEY2rVmu1baw_rY');

/**
 * Load child theme scripts & styles.
 *
 * @return void
 */
function hello_elementor_child_scripts_styles()
{

    wp_enqueue_style(
        'hello-elementor-child-style',
        get_stylesheet_directory_uri() . '/style.css',
        [
            'hello-elementor-theme-style',
        ], 
        filemtime( get_stylesheet_directory() . '/style.css' )
    );

    wp_enqueue_script('flickity-js', 'https://unpkg.com/flickity@2/dist/flickity.pkgd.min.js', array(), '2.3.0', true);
    wp_enqueue_style('flickity-css', 'https://unpkg.com/flickity@2/dist/flickity.min.css');

}

add_action('wp_enqueue_scripts', 'hello_elementor_child_scripts_styles', 20);

add_action('acf/init', 'my_acf_init');
function my_acf_init() {
    acf_update_setting('google_api_key', GOOGLE_MAPS_API_KEY);
}

// Allow SVG Mime Types
add_filter( 'upload_mimes', function( $mimes ) {
    $mimes['svg']  = 'image/svg+xml';
    $mimes['svgz'] = 'image/svg+xml';
    return $mimes;
});

// Disable Server-Side Real-Type Check (Fixes "File cannot be processed")
add_filter( 'wp_check_filetype_and_ext', function($data, $file, $filename, $mimes) {
    $filetype = wp_check_filetype( $filename, $mimes );
    return [
        'ext'             => $filetype['ext'],
        'type'            => $filetype['type'],
        'proper_filename' => $data['proper_filename']
    ];
}, 10, 4 );

/** Permalinks for style destination-xxxx and "internal" navigation options */
/**
 * Remove the 'destination' slug from the permalink for the Destination CPT
 */
add_filter('post_type_link', function($post_link, $post) {
    if ('destination' !== $post->post_type || 'publish' !== $post->post_status) {
        return $post_link;
    }
    // Remove the CPT slug 'destination' from the link
    return str_replace('/destination/', '/', $post_link);
}, 10, 2);

/**
 * Ensure WordPress targets the correct post type now that the slug is gone
 */
add_action('pre_get_posts', function($query) {
    if (!$query->is_main_query() || !empty($query->query_vars['error']) || is_admin()) {
        return;
    }

    $name = $query->query_vars['name'] ?? ($query->query_vars['pagename'] ?? '');

    // Check if the slug starts with our desired prefix
    if (strpos($name, 'destination-') === 0) {
        $query->set('post_type', ['destination', 'page', 'post']);
    }
});

// Register 'view' so Elementor/PHP can see it
add_filter('query_vars', function($vars) {
    $vars[] = 'view';
    $vars[] = 'destination_id';
    $vars[] = 'trip_code';
    return $vars;
});

add_filter('get_the_archive_title', function ($title) {
    if (is_taxonomy_archive()) {
        $title = single_term_title('', false);
    } elseif (is_post_type_archive()) {
        $title = post_type_archive_title('', false);
    } elseif (is_author()) {
        $title = get_the_author();
    } elseif (is_category() || is_tag()) {
        $title = single_cat_title('', false);
    }
    return $title;
});

// 1. Set the Base Slug to 'trips'
add_filter('register_taxonomy_args', function($args, $taxonomy) {
    if ($taxonomy === 'experience') {
        $args['rewrite'] = [
                'slug'       => 'trips',
                'with_front' => false,
        ];
    }
    return $args;
}, 10, 2);

// 2. Inject the 'experience-' prefix into the generated Term Link
add_filter('term_link', function($url, $term, $taxonomy) {
    if ($taxonomy === 'experience') {
        // Change /trips/trekking/ to /trips/experience-trekking/
        return str_replace('/trips/' . $term->slug, '/trips/experience-' . $term->slug, $url);
    }
    return $url;
}, 10, 3);

// 3. Tell WordPress how to interpret the 'experience-' prefix in the URL
add_action('init', function() {
    add_rewrite_rule(
            '^trips/experience-([^/]+)/?$',
            'index.php?experience=$matches[1]',
            'top'
    );
});

add_action('template_redirect', function() {
    // If we are on the old taxonomy archive style
    if (is_tax('experience')) {
        $current_url = $_SERVER['REQUEST_URI'];

        // If the URL DOES NOT contain /trips/, redirect it
        if (strpos($current_url, '/trips/experience') === false) {
            $term = get_queried_object();
            $new_url = home_url('/trips/experience-' . $term->slug . '/');

            wp_redirect($new_url, 301);
            exit;
        }
    }
});

add_filter('wpseo_breadcrumb_links', function($links) {

    // --- 1. DESTINATION LOGIC (Existing) ---
    if ( is_singular('destination') ) {
        $view = get_query_var('view');
        $post_url = get_permalink();

        if ( !empty($view) ) {
            $last_index = count($links) - 1;
            $links[$last_index]['url'] = $post_url; // Make the Destination (e.g. Jordan) clickable

            if ( $view === 'guide' ) {
                $links[] = array( 'text' => 'About the destination' );
            } elseif ( $view === 'team' ) {
                $links[] = array( 'text' => 'Our local team' );
            }
        }
    }

    // --- 2. ABOUT US LOGIC (New) ---
    if ( is_page() ) {
        global $post;
        $parent_id = wp_get_post_parent_id($post->ID);

        if ($parent_id) {
            $parent_post = get_post($parent_id);

            // Only truncate for specific sub-pages of 'about-us'
            // We EXCLUDE 'sustainability' and 'our-team' so they keep their full breadcrumb
            $truncated_pages = ['who-we-are', 'our-story', 'our-trips', 'our-values'];

            if ($parent_post->post_name === 'about-us' && in_array($post->post_name, $truncated_pages)) {
                // Remove the last item (the sub-page title) so it ends at "About Us"
                array_pop($links);
            }
        }
    }

    return $links;
});

function custom_taxonomy_menu() {
    $terms = get_terms([
            'taxonomy'   => 'experience',
            'hide_empty' => false,
    ]);

    if (empty($terms) || is_wp_error($terms)) {
        return '';
    }

    ob_start();

    echo '<div class="mega-menu-grid">';
    echo '<ul class="list">';

    foreach ($terms as $term) {
        $term_ref = 'term_' . $term->term_id;

        // --- DATA FETCHING ---
        $svg        = get_field('icon_raw_svg', $term_ref);
        $icon       = get_field('icon', $term_ref);

        // Dynamic Hovertip Content (Assume these are your ACF field names)
        $tip_image  = get_field('image', $term_ref);
        $description = $term->description;

        // Create a unique ID for this specific tip
        $unique_tip_id = 'tip-' . $term->slug;
        ?>
        <li class="theme">
            <a class="link hovertip"
               href="<?php echo esc_url(get_term_link($term)); ?>"
               data-hovertip-content="#<?php echo $unique_tip_id; ?>"
               data-hovertip-touch="0">
                <?php
                if (!empty($svg)) {
                    echo $svg;
                } elseif (!empty($icon)) {
                    echo '<img src="' . esc_url($icon['url']) . '" alt="' . esc_attr($term->name) . '" />';
                }
                ?>
                <span class="experience-name"><?php echo esc_html($term->name); ?></span>
            </a>

            <div class="tip hovertip-content" id="<?php echo $unique_tip_id; ?>" data-position="bottom">
                <?php if (!empty($tip_image)): ?>
                    <div class="photo">
                        <img src="<?php echo esc_url($tip_image['url']); ?>"
                             alt="<?php echo esc_attr($tip_image['alt']); ?>"
                             title="<?php echo esc_attr($tip_image['title']); ?>">
                    </div>
                <?php endif; ?>

                <?php if (!empty($description)): ?>
                    <div class="catchline"><?php echo esc_html($description); ?></div>
                <?php endif; ?>
            </div>
        </li>
        <?php
    }

    echo '</ul>'; // Fixed: Closed ul instead of div
    echo '</div>';

    return ob_get_clean();
}
add_shortcode('custom_taxonomy_menu', 'custom_taxonomy_menu');

/**
 * Dynamically populate the ACF Select field with the PHP Timezone list
 */
add_filter('acf/load_field/name=destination_timezone', function( $field ) {

    // Get the official list from PHP
    $timezone_identifiers = DateTimeZone::listIdentifiers();
    $choices = array();

    // Build the array for ACF (Value => Label)
    foreach ( $timezone_identifiers as $timezone ) {
        $choices[ $timezone ] = str_replace('_', ' ', $timezone); // Prettify: 'Europe/London'
    }

    // Assign the choices to the field
    $field['choices'] = $choices;

    return $field;
});

/**
 * Shortcode to display local time for the current Destination
 * Usage: [local_time]
 */
add_shortcode('local_time', function($atts) {
    $atts = shortcode_atts([
            'type' => 'local', // 'local', 'offset', 'clock'
    ], $atts);

    // Get the timezone string from the destination
    $dest_id = get_queried_object_id();
    $timezone_string = get_field('destination_timezone', $dest_id);

    // Fallback if field is empty
    if (!$timezone_string) return '';

    try {
        $tz = new DateTimeZone($timezone_string);

        $datetime = new DateTime('now', $tz);

        if ($atts['type'] === 'offset') {
            // Get the offset in seconds and convert to hours
            $offset_seconds = $tz->getOffset($datetime);
            $hours = $offset_seconds / 3600;

            // Format as GMT +X or GMT -X
            $prefix = ($hours >= 0) ? '+' : '';
            return 'GMT ' . $prefix . $hours;
        } elseif ($atts['type'] === 'clock') {
            $full_now = $datetime->format('Y-m-d H:i:s');
            $display_time = $datetime->format('H:i:s'); // Includes seconds for the live clock

            return '<div class="time">
                <span id="travel-guide-area-practical-localtime" data-time="' . $full_now . '">' . $display_time . '</span>
            </div>';
        } else {
            // Returns local time (e.g., 14:30)
            // Change 'H:i' to 'g:i A' if you prefer 12-hour format
            return $datetime->format('H:i');
        }

    } catch (Exception $e) {
        return ''; // Return nothing if timezone string is invalid
    }
});

/**
 * Automatically format a specific ACF number field with commas
 */
add_filter('acf/format_value/name=area_in_km_squared', function($value, $post_id, $field) {
    if (is_numeric($value)) {
        return number_format((float)$value, 0, '.', ',');
    }
    return $value;
}, 10, 3);

/**
 * Shortcode: [get_related_data]
 * Attributes:
 * relation_field:  The ACF field on current post
 * lookup_field:    The field to pull from target
 * type:            'text' (default), 'image', 'url'
 * index:           0 (first), 1, 2... or 'last' - used when the relationship is to many objects
 * filter_slug:     Specific slug to find in the related list (e.g. 'caucasus')
 * size:            'thumbnail', 'medium', 'large', 'full' (default: 'full')
 */
function kandoo_get_related_data($atts) {
    $a = shortcode_atts(array(
            'relation_field' => '',
            'lookup_field'   => '',
            'type'           => 'text',
            'index'          => 0, // Default to first
            'filter_slug'    => '',
            'size'           => 'full',
            'post_id'        => get_the_ID()
    ), $atts);
    
    $related = get_field($a['relation_field'],$a['post_id']);
    if (empty($related)) return '';

    // Standardize to an Array
    $related_array = is_array($related) ? $related : array($related);

    // Identify the Target Post
    $target_post = null;

    if (!empty($a['filter_slug'])) {
        // Find by Slug (Useful if a post has 5 relations and you need a specific one)
        foreach ($related_array as $post_obj) {
            $check_id = is_object($post_obj) ? $post_obj->ID : $post_obj;
            if (get_post_field('post_name', $check_id) === $a['filter_slug']) {
                $target_post = $check_id;
                break;
            }
        }
    } else {
        // Find by Index
        if ($a['index'] === 'last') {
            $target_post = end($related_array);
        } else {
            $idx = intval($a['index']);
            $target_post = isset($related_array[$idx]) ? $related_array[$idx] : null;
        }
    }

    if (!$target_post) return '';
    $target_id = is_object($target_post) ? $target_post->ID : $target_post;

    //  Extract the Data
    $native = ['post_title', 'post_content', 'post_excerpt', 'post_name'];
    if (in_array($a['lookup_field'], $native)) {
        return get_post_field($a['lookup_field'], $target_id);
    }

    $value = get_field($a['lookup_field'], $target_id);

    // Now handle the values based on data type.
    if ($a['type'] === 'image') {
        // An ACF Image Array - use the size parameter or default get the url.
        if (is_array($value)) {
            return isset($value['sizes'][$a['size']]) ? $value['sizes'][$a['size']] : $value['url'];
        }
        // Numeric ID (explicitly requested as image)
        if (is_numeric($value)) {
            $src = wp_get_attachment_image_src($value, $a['size']);
            return $src ? $src[0] : '';
        }
    }

    return $value;
};
add_shortcode('get_related_data', 'kandoo_get_related_data');
function get_primary_experience_shortcode() {
    $post_id = get_the_ID();
    $taxonomy = 'experience';

    // 1. Try Yoast Primary
    $primary_id = get_post_meta($post_id, '_yoast_wpseo_primary_' . $taxonomy, true);

    // 2. Try Rank Math Primary
    if (!$primary_id) {
        $primary_id = get_post_meta($post_id, 'rank_math_primary_' . $taxonomy, true);
    }

    if ($primary_id) {
        $term = get_term($primary_id);
        return $term ? esc_html($term->name) : '';
    }

    // 3. Fallback to first term if no SEO plugin primary is set
    $terms = get_the_terms($post_id, $taxonomy);
    if (!empty($terms) && !is_wp_error($terms)) {
        return esc_html($terms[0]->name);
    }

    return '';
}
add_shortcode('primary_experience', 'get_primary_experience_shortcode');

function get_trip_level_icon_shortcode($atts) {

    $a = shortcode_atts(array(
            'field' => 'icon'
    ), $atts);

    $post_id = get_the_ID();
    $taxonomy = 'level';

    $terms = get_the_terms($post_id, $taxonomy);
    if (!empty($terms) && !is_wp_error($terms)) {

        switch ($a['field']) {
            case 'icon':
                $level_svg_id = get_field('svg_reference_id','term_'.$terms[0]->term_id);
                return '<svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg?v=1773825577#'.$level_svg_id.'"></use></svg>';
                break;
            case 'name':
                return $terms[0]->name;
                break;
        }
    }

    return '';
}
add_shortcode('trip_level_icon', 'get_trip_level_icon_shortcode');

function kandoo_home_destinations_slider() {
    $args = array(
            'post_type'      => 'destination',
            'post_status'        => 'publish',
            'posts_per_page' => 12,
            'orderby'        => 'menu_order',
            'order'          => 'ASC'
    );

    $query = new WP_Query($args);
    if (!$query->have_posts()) return '';

    ob_start(); // Start output buffering
    ?>
    <div class="flat-home-destinations">
        <div class="home-destination-flickity-slider">
            <?php
            while ($query->have_posts()) : $query->the_post();
                // Load the template file for each post
                get_template_part('template-parts/content', 'home-destination');
            endwhile;
            ?>
        </div>
    </div>
    <?php
    wp_reset_postdata();
    return ob_get_clean(); // Return the buffered content
}
add_shortcode('home_destination_slider', 'kandoo_home_destinations_slider');

function kandoo_home_search_form() {
    ob_start();
    ?>
    <form class="form is-ready" id="flat-home-header-form" action="<?php echo esc_url(home_url('/trips')); ?>" method="get">
        <div class="fieldset">
            <div class="filters">
                <div class="filter is-xselect is-destination">
                    <div class="front-components-x-select xselect" tabindex="0" aria-hidden="true">
                        <div class="main">
                            <input type="hidden" name="destination" value="">
                            <span class="label">Destination</span>
                            <span class="value">Choose a destination</span>
                        </div>
                        <div class="selector">
                            <div class="search">
                                <input type="text" value="" placeholder="Search">
                            </div>
                            <ul class="options ps ps--active-y">

                                <?php
                                $destinations = get_posts(['post_type' => 'destination', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
                                foreach ($destinations as $dest) {
                                    echo '<li class="front-components-x-select-option" data-value="' . $dest->ID . '"><span class="label">' . get_the_title($dest->ID) . '</span></li>';
                                }
                                ?>
                                <div class="ps__rail-x" style="left: 0px; bottom: 0px;">
                                    <div class="ps__thumb-x" tabindex="0" style="left: 0px; width: 0px;"></div>
                                </div>
                                <div class="ps__rail-y" style="top: 0px; right: 0px; height: 300px;">
                                    <div class="ps__thumb-y" tabindex="0" style="top: 0px; height: 60px;"></div>
                                </div>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="filter is-xmonth is-month">
                    <div class="front-components-x-month xmonth" tabindex="0" aria-hidden="true">
                        <div class="main has-label">
                            <input type="hidden" name="months[]" value="">
                            <span class="label">Departure month</span>
                            <span class="value">Whenever</span>
                        </div>
                        <div class="selector">
                            <div class="calendar">
                                <div class="row">
                                    <div class="month " data-month="1"><span class="label">January</span></div>
                                    <div class="month " data-month="2"><span class="label">February</span></div>
                                    <div class="month " data-month="3"><span class="label">March</span></div>
                                </div>
                                <div class="row">
                                    <div class="month " data-month="4"><span class="label">April</span></div>
                                    <div class="month " data-month="5"><span class="label">May</span></div>
                                    <div class="month " data-month="6"><span class="label">June</span></div>
                                </div>
                                <div class="row">
                                    <div class="month " data-month="7"><span class="label">July</span></div>
                                    <div class="month " data-month="8"><span class="label">August</span></div>
                                    <div class="month " data-month="9"><span class="label">September</span></div>
                                </div>
                                <div class="row">
                                    <div class="month " data-month="10"><span class="label">October</span></div>
                                    <div class="month " data-month="11"><span class="label">November</span></div>
                                    <div class="month " data-month="12"><span class="label">December</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="filter is-xselect is-theme">
                    <div class="front-components-x-select xselect" tabindex="0" aria-hidden="true">
                        <div class="main"><input type="hidden" name="theme" value="">
                            <span class="label">Experiences</span>
                            <span class="value">Whatever</span>
                        </div>
                        <div class="selector">
                            <div class="search">
                                <input type="text" value="" placeholder="Search">
                            </div>
                            <ul class="options ps">
                                <?php
                                $experiences = get_terms(['taxonomy' => 'experience', 'hide_empty' => false]);
                                foreach ($experiences as $exp) {
                                    echo '<li class="front-components-x-select-option" data-value="' . $exp->term_id . '"><span class="label">' . $exp->name . '</span></li>';
                                }
                                ?>
                                <div class="ps__rail-x" style="left: 0px; bottom: 0px;">
                                    <div class="ps__thumb-x" tabindex="0" style="left: 0px; width: 0px;"></div>
                                </div>
                                <div class="ps__rail-y" style="top: 0px; right: 0px;">
                                    <div class="ps__thumb-y" tabindex="0" style="top: 0px; height: 0px;"></div>
                                </div>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="filter is-keyword">
                    <div class="main">
                        <input type="text" name="keyword" placeholder="Enter search term" autocomplete="off">
                    </div>
                </div>
            </div>

            <button class="submit" type="submit">
                <span class="label">Search</span>
                <span class="counter trip-count-display">Calculating...</span>
            </button>
        </div>
    </form>
    <?php
    return ob_get_clean();
}
add_shortcode('home_search_form', 'kandoo_home_search_form');

add_action('wp_ajax_get_trip_count', 'ajax_get_trip_count');
add_action('wp_ajax_nopriv_get_trip_count', 'ajax_get_trip_count');

function ajax_get_trip_count() {
    $destination = isset($_POST['destination']) ? $_POST['destination'] : '';
    $theme = isset($_POST['theme']) ? $_POST['theme'] : '';

    $args = array(
            'post_type' => 'adventure', // Ensure your post type slug is 'trip'
            'posts_per_page' => -1,
            'fields' => 'ids',
    );

    // Meta Query for Destination (if stored as post meta)
    if ($destination) {
        $args['meta_query'][] = array(
                'relation' => 'AND',
                'key' => 'destination_object',
                'value' => $destination,
                'compare' => '='
        );
    }

    // Tax Query for Experience
    if ($theme && !empty($theme)) {
        $args['tax_query'][] = array(
                'relation' => 'AND',
                'taxonomy' => 'experience',
                'field'    => 'term_id',
                'terms'    => $theme,
        );
    }

    $query = new WP_Query($args);
    echo $query->found_posts . ' trips';
    wp_die();
}

/**
 * Populate the Destination select field on the enquiry form
 */
add_filter( 'elementor_pro/forms/render/item/select', function( $field, $field_index, $form ) {

    $form_settings = $form->get_settings();
    if ( 'enquiry_form' !== $form_settings['form_id'] ) {
        return $field;
    }

    //Handle Destination field
    if ( 'destination' === $field['custom_id'] ) {

        $posts = get_posts([
                'post_type' => 'destination',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'orderby' => 'title',
                'order' => 'ASC',
        ]);

        if (empty($posts)) {
            return $field;
        }

        //  Clear existing options and add the posts
        $options = [];
        $options[] = 'Select a destination|'; //empty option
        foreach ($posts as $post) {
            $options[] = $post->post_title . '|' . $post->ID;
        }

        $field['field_options'] = implode("\n", $options);

    }

    // Handle Country of Residence
    if ( 'country_of_residence' === $field['custom_id'] ) {

        $countries = [
                "Afghanistan",
                "Åland Islands",
                "Albania",
                "Algeria",
                "American Samoa",
                "Andorra",
                "Angola",
                "Anguilla",
                "Antarctica",
                "Antigua and Barbuda",
                "Argentina",
                "Armenia",
                "Aruba",
                "Australia",
                "Austria",
                "Azerbaijan",
                "Bahamas (the)",
                "Bahrain",
                "Bangladesh",
                "Barbados",
                "Belarus",
                "Belgium",
                "Belize",
                "Benin",
                "Bermuda",
                "Bhutan",
                "Bolivia (Plurinational State of)",
                "Bonaire, Sint Eustatius and Saba",
                "Bosnia and Herzegovina",
                "Botswana",
                "Bouvet Island",
                "Brazil",
                "British Indian Ocean Territory (the)",
                "Brunei Darussalam",
                "Bulgaria",
                "Burkina Faso",
                "Burundi",
                "Cabo Verde",
                "Cambodia",
                "Cameroon",
                "Canada",
                "Cayman Islands (the)",
                "Central African Republic (the)",
                "Chad",
                "Chile",
                "China",
                "Christmas Island",
                "Cocos (Keeling) Islands (the)",
                "Colombia",
                "Comoros (the)",
                "Congo (the Democratic Republic of the)",
                "Congo (the)",
                "Cook Islands (the)",
                "Costa Rica",
                "Croatia",
                "Cuba",
                "Curaçao",
                "Cyprus",
                "Czechia",
                "Côte d'Ivoire",
                "Denmark",
                "Djibouti",
                "Dominica",
                "Dominican Republic (the)",
                "Ecuador",
                "Egypt",
                "El Salvador",
                "Equatorial Guinea",
                "Eritrea",
                "Estonia",
                "Eswatini",
                "Ethiopia",
                "Falkland Islands (the) [Malvinas]",
                "Faroe Islands (the)",
                "Fiji",
                "Finland",
                "France",
                "French Guiana",
                "French Polynesia",
                "French Southern Territories (the)",
                "Gabon",
                "Gambia (the)",
                "Georgia",
                "Germany",
                "Ghana",
                "Gibraltar",
                "Greece",
                "Greenland",
                "Grenada",
                "Guadeloupe",
                "Guam",
                "Guatemala",
                "Guernsey",
                "Guinea",
                "Guinea-Bissau",
                "Guyana",
                "Haiti",
                "Heard Island and McDonald Islands",
                "Holy See (the)",
                "Honduras",
                "Hong Kong",
                "Hungary",
                "Iceland",
                "India",
                "Indonesia",
                "Iran (Islamic Republic of)",
                "Iraq",
                "Ireland",
                "Isle of Man",
                "Israel",
                "Italy",
                "Jamaica",
                "Japan",
                "Jersey",
                "Jordan",
                "Kazakhstan",
                "Kenya",
                "Kiribati",
                "Korea (the Democratic People's Republic of)",
                "Korea (the Republic of)",
                "Kuwait",
                "Kyrgyzstan",
                "Lao People's Democratic Republic (the)",
                "Latvia",
                "Lebanon",
                "Lesotho",
                "Liberia",
                "Libya",
                "Liechtenstein",
                "Lithuania",
                "Luxembourg",
                "Macao",
                "Madagascar",
                "Malawi",
                "Malaysia",
                "Maldives",
                "Mali",
                "Malta",
                "Marshall Islands (the)",
                "Martinique",
                "Mauritania",
                "Mauritius",
                "Mayotte",
                "Mexico",
                "Micronesia (Federated States of)",
                "Moldova (the Republic of)",
                "Monaco",
                "Mongolia",
                "Montenegro",
                "Montserrat",
                "Morocco",
                "Mozambique",
                "Myanmar",
                "Namibia",
                "Nauru",
                "Nepal",
                "Netherlands (the)",
                "New Caledonia",
                "New Zealand",
                "Nicaragua",
                "Niger (the)",
                "Nigeria",
                "Niue",
                "Norfolk Island",
                "Northern Mariana Islands (the)",
                "Norway",
                "Oman",
                "Pakistan",
                "Palau",
                "Palestine, State of",
                "Panama",
                "Papua New Guinea",
                "Paraguay",
                "Peru",
                "Philippines (the)",
                "Pitcairn",
                "Poland",
                "Portugal",
                "Puerto Rico",
                "Qatar",
                "Republic of North Macedonia",
                "Romania",
                "Russian Federation (the)",
                "Rwanda",
                "Réunion",
                "Saint Barthélemy",
                "Saint Helena, Ascension and Tristan da Cunha",
                "Saint Kitts and Nevis",
                "Saint Lucia",
                "Saint Martin (French part)",
                "Saint Pierre and Miquelon",
                "Saint Vincent and the Grenadines",
                "Samoa",
                "San Marino",
                "Sao Tome and Principe",
                "Saudi Arabia",
                "Senegal",
                "Serbia",
                "Seychelles",
                "Sierra Leone",
                "Singapore",
                "Sint Maarten (Dutch part)",
                "Slovakia",
                "Slovenia",
                "Solomon Islands",
                "Somalia",
                "South Africa",
                "South Georgia and the South Sandwich Islands",
                "South Sudan",
                "Spain",
                "Sri Lanka",
                "Sudan (the)",
                "Suriname",
                "Svalbard and Jan Mayen",
                "Sweden",
                "Switzerland",
                "Syrian Arab Republic",
                "Taiwan (Province of China)",
                "Tajikistan",
                "Tanzania, United Republic of",
                "Thailand",
                "Timor-Leste",
                "Togo",
                "Tokelau",
                "Tonga",
                "Trinidad and Tobago",
                "Tunisia",
                "Turkey",
                "Turkmenistan",
                "Turks and Caicos Islands (the)",
                "Tuvalu",
                "Uganda",
                "Ukraine",
                "United Arab Emirates (the)",
                "United Kingdom of Great Britain and Northern Ireland (the)",
                "United States Minor Outlying Islands (the)",
                "United States of America (the)",
                "Uruguay",
                "Uzbekistan",
                "Vanuatu",
                "Venezuela (Bolivarian Republic of)",
                "Viet Nam",
                "Virgin Islands (British)",
                "Virgin Islands (U.S.)",
                "Wallis and Futuna",
                "Western Sahara",
                "Yemen",
                "Zambia",
                "Zimbabwe"
        ];

        sort($countries); // Keeps it alphabetical

        $options = ['Select your country of residence|'];
        foreach ( $countries as $name ) {
            $options[] = $name . '|' . $name;
        }
        $field['field_options'] = implode( "\n", $options );
    }

    return $field;

}, 10, 3 );

/**
 * FAQ contetnt
 */
function kandoo_faq_shortcode() {
    // Check if the repeater field 'subjects' exists
    if (!have_rows('subjects')) {
        return '';
    }

    ob_start();
    ?>
    <div class="flat-help-faq" vocab="https://schema.org/" typeof="FAQPage">
        <?php $first_row = true;
            while (have_rows('subjects')) : the_row();
            $subject_title = get_sub_field('title');

            ?>
            <div class="section <?php echo $first_row?'is-visible':''; ?>">
                <?php $first_row = false; ?>
                <h2 class="faq-subject-heading heading" style="cursor: pointer;">
                    <?php echo esc_html($subject_title); ?>
                </h2>

                <ul class="questions">
                    <?php if (have_rows('questions')) : ?>
                        <?php while (have_rows('questions')) : the_row();
                            $question = get_sub_field('question');
                            $answer = get_sub_field('answer');
                            ?>
                            <li class="question" property="mainEntity" typeof="Question">
                                <h3 class="heading" property="name"><?php echo esc_html($question); ?></h3>
                                <div class="answer" property="acceptedAnswer" typeof="Answer">
                                    <div class="content is-rt" property="text">
                                        <?php echo wp_kses_post($answer); ?>
                                    </div>
                                </div>
                            </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        jQuery(document).ready(function($) {
            // Toggle the Subject Sections
            $('.faq-subject-heading').on('click', function() {
                $(this).parent('.section').toggleClass('is-visible');
            });

            // Toggle the Individual Questions
            $('.question .heading').on('click', function() {
                $(this).parent('.question').toggleClass('is-active');
            });
        });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('kandoo_faq', 'kandoo_faq_shortcode');

function kandoo_partner_project_content_shortcode($atts) {
    // Attributes: field="partners_repeater_name"
    $a = shortcode_atts(array(
            'field' => '',
    ), $atts);

    if (empty($a['field']) || !have_rows($a['field'])) {
        return '';
    }

    ob_start();
    ?>
        <div class="content is-rt">
            <?php
            while (have_rows($a['field'])) : the_row();
                $title    = get_sub_field('title');
                $page_url = get_sub_field('page_url');
                $logo     = get_sub_field('logo');
                $text     = get_sub_field('text');
                ?>
                <div class="repeater-item-row">

                    <div class="item-logo-col">
                        <?php if ($logo) :
                            $logo_url = is_array($logo) ? $logo['url'] : (is_numeric($logo) ? wp_get_attachment_url($logo) : $logo);
                            $logo_alt = is_array($logo) ? $logo['alt'] : '';
                            ?>
                            <div class="logo-wrapper">
                                <?php if ($page_url) : ?><a href="<?php echo esc_url($page_url); ?>"><?php endif; ?>
                                    <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($logo_alt); ?>">
                                    <?php if ($page_url) : ?></a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="item-content-col">
                        <?php if ($title) : ?>
                            <h3>
                                <?php if ($page_url) : ?><a href="<?php echo esc_url($page_url); ?>"><?php endif; ?>
                                    <b><?php echo esc_html($title); ?></b>
                                    <?php if ($page_url) : ?></a><?php endif; ?>
                            </h3>
                        <?php endif; ?>

                        <?php if ($text) : ?>
                            <div class="item-description">
                                <?php echo wp_kses_post($text); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endwhile; ?>
        </div>
    <?php
    return ob_get_clean();
}
add_shortcode('kandoo_partner_project_repeater', 'kandoo_partner_project_content_shortcode');

function kandoo_destination_local_team_link($atts){
    $a = shortcode_atts(array(
            'destination_post_id' => false
    ), $atts);

    if ($a['destination_post_id']) {
        return get_permalink($a['destination_post_id']) . 'local-team/';
    }

    return '';
}
add_shortcode('kandoo_local_team_link', 'kandoo_destination_local_team_link');
function truncate($text, $length = 100) {
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    $truncated = mb_substr($text, 0, $length);

    // Find last space safely
    $lastSpace = mb_strrpos($truncated, ' ');
    if ($lastSpace !== false) {
        $truncated = mb_substr($truncated, 0, $lastSpace);
    }

    return $truncated . '...';
}

function get_adventure_by_code($code = '') {
    if (empty($code)) return false;

    $args = [
            'post_type'      => 'adventure',
            'posts_per_page' => 1,
            'meta_query'     => [
                    [
                            'key'   => 'trip_code',
                            'value' => $code,
                            'compare' => '='
                    ]
            ]
    ];

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        return $query->posts[0];
    }

    return false;
}

/** Includes */
$home_functions_path = get_stylesheet_directory() . '/functions-home.php';
if ( file_exists( $home_functions_path ) ) {
    require_once $home_functions_path;
}

$mega_menu_functions_path = get_stylesheet_directory() . '/functions-mega-menu.php';
if ( file_exists( $mega_menu_functions_path ) ) {
    require_once $mega_menu_functions_path;
}

$query_filter_functions_path = get_stylesheet_directory() . '/functions-query-filters.php';
if ( file_exists( $query_filter_functions_path ) ) {
    require_once $query_filter_functions_path;
}

$filters_functions_path = get_stylesheet_directory() . '/functions-smart-filters.php';
if ( file_exists( $filters_functions_path ) ) {
    require_once $filters_functions_path;
}

$destinations_functions_path = get_stylesheet_directory() . '/functions-destinations.php';
if ( file_exists( $destinations_functions_path ) ) {
    require_once $destinations_functions_path;
}

$about_us_functions_path = get_stylesheet_directory() . '/functions-about-us.php';
if ( file_exists( $about_us_functions_path ) ) {
    require_once $about_us_functions_path;
}

$trip_functions_path = get_stylesheet_directory() . '/functions-trips.php';
if ( file_exists( $trip_functions_path ) ) {
    require_once $trip_functions_path;
}

$enquiry_functions_path = get_stylesheet_directory() . '/functions-enquiry-page.php';
if ( file_exists( $enquiry_functions_path ) ) {
    require_once $enquiry_functions_path;
}