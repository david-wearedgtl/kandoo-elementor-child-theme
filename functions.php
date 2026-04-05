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
        KANDOO_THEME_VERSION
    );

    if (is_singular('destination')) {
        wp_enqueue_script('flickity-js', 'https://unpkg.com/flickity@2/dist/flickity.pkgd.min.js', array(), '2.3.0', true);
        wp_enqueue_style('flickity-css', 'https://unpkg.com/flickity@2/dist/flickity.min.css');

    }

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

add_filter( 'wpseo_breadcrumb_links', function( $links ) {
    // Only target our Custom Post Type
    if ( is_singular( 'destination' ) ) {
        $view = get_query_var( 'view' );
        $post_title = get_the_title();
        $post_url = get_permalink();

        // 1. If we are on a sub-view (About or Team), 
        // we must change the existing "Jordan" item from a 'text' item to a 'link'
        if ( !empty($view) ) {
            // The last item in the current $links array is usually the current post title
            $last_index = count($links) - 1;
            $links[$last_index]['url'] = $post_url; // Make Jordan clickable

            // 2. Append the specific tab label
            if ( $view === 'guide' ) {
                $links[] = array( 'text' => 'About the destination' );
            } elseif ( $view === 'team' ) {
                $links[] = array( 'text' => 'Our local team' );
            }
        }
        // If no view is set (Our Trips), Yoast naturally ends at "Jordan"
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

/** Includes */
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