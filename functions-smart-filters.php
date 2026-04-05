<?php

add_action('wp_enqueue_scripts', function() {
    wp_enqueue_script('adventure-filter', get_stylesheet_directory_uri() . '/js/adventure-filter.js', ['jquery'], '1.0', true);

    wp_localize_script('adventure-filter', 'adventure_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'security' => wp_create_nonce('adventure_filter_nonce')
    ]);
});

/**
 * AJAX Adventure Filter
 */
add_action('wp_ajax_filter_adventures', 'custom_adventure_filter_handler');
add_action('wp_ajax_nopriv_filter_adventures', 'custom_adventure_filter_handler');

function custom_adventure_filter_handler() {
    // Security check
    check_ajax_referer('adventure_filter_nonce', 'security');

    $args = [
        'post_type'      => 'adventure',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => ['relation' => 'AND'],
    ];

    // Filter by Destination
    if (!empty($_POST['destinations'])) {
        $args['tax_query'][] = [
            'taxonomy' => 'destination',
            'field'    => 'term_id',
            'terms'    => $_POST['destinations'],
            'operator' => 'IN',
        ];
    }

    // Filter by Experience (Theme)
    if (!empty($_POST['themes'])) {
        $args['tax_query'][] = [
            'taxonomy' => 'theme', // Replace with your actual taxonomy slug
            'field'    => 'term_id',
            'terms'    => $_POST['themes'],
            'operator' => 'IN',
        ];
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        ob_start();
        while ($query->have_posts()) {
            $query->the_post();
            // Pull in your specific template item logic here
            // For now, we mimic your article structure
            ?>
            <article class="result travel-search-engine-result">
                <div class="heading">
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                </div>
                <p class="code">Trip code: <?php the_field('trip_code'); ?></p>
                <div class="price"><?php the_field('price'); ?></div>
            </article>
            <?php
        }
        $data = ob_get_clean();
        wp_send_json_success(['html' => $data, 'count' => $query->found_posts]);
    } else {
        wp_send_json_error(['message' => 'No trips found matching your criteria.']);
    }
    wp_die();
}

add_shortcode('adventure_filters', function() {
    // Fetch real terms from your taxonomies
    $continents = get_terms(['taxonomy' => 'continent', 'hide_empty' => true]);
    $destinations = get_posts([
        'post_type' => 'destination',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    $themes = get_terms(['taxonomy' => 'experience', 'hide_empty' => true]);
    $levels = get_terms(['taxonomy' => 'level', 'hide_empty' => true]);
    $regions = get_terms(['taxonomy' => 'region', 'hide_empty' => true]);

    ob_start(); ?>

    <section class="travel-search-engine has-form" id="travel-search-engine">

        <form class="form travel-search-engine-form" id="travel-search-engine-form">

            <div class="filter is-special">
                <ul class="list">
                    <li class="item">
                        <label>
                            <input type="checkbox" name="special[]" value="guaranteed">
                            Guaranteed departures
                        </label>
                        <a class="link hovertip" href="#search-engine-form-special-guaranteed-tip">
                            <svg class="icon"><use xlink:href="#icon-info2"></use></svg>
                        </a>
                        <aside class="tip hovertip-content" id="search-engine-form-special-guaranteed-tip">
                            <div class="heading">Guaranteed departures</div>
                            <div class="content">Regardless of the number of participants, you are sure to go.</div>
                        </aside>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="special[]" value="lastminute">
                            Last minute
                        </label>
                        <a class="link hovertip" href="#search-engine-form-special-lastminute-tip">
                            <svg class="icon"><use xlink:href="#icon-info2"></use></svg>
                        </a>
                        <aside class="tip hovertip-content" id="search-engine-form-special-lastminute-tip">
                            <div class="heading">Last minute</div>
                            <div class="content">Our trips departing in the next couple of months.</div>
                        </aside>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="special[]" value="discount">
                            Discounted trips
                        </label>
                        <a class="link hovertip" href="#search-engine-form-special-discount-tip">
                            <svg class="icon"><use xlink:href="#icon-info2"></use></svg>
                        </a>
                        <aside class="tip hovertip-content" id="search-engine-form-special-discount-tip">
                            <div class="heading">Discounted trips</div>
                            <div class="content">Enjoy even better value for money on these reduced price trips.</div>
                        </aside>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="special[]" value="exceptional">
                            Exceptional experiences
                        </label>
                        <a class="link hovertip" href="#search-engine-form-special-exceptional-tip">
                            <svg class="icon"><use xlink:href="#icon-info2"></use></svg>
                        </a>
                        <aside class="tip hovertip-content" id="search-engine-form-special-exceptional-tip">
                            <div class="heading">Exceptional experiences</div>
                            <div class="content">Unique trips with very few departures, a dedicated guide and an exceptional programme.</div>
                        </aside>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="special[]" value="new">
                            New trips
                        </label>
                        <a class="link hovertip" href="#search-engine-form-special-new-tip">
                            <svg class="icon"><use xlink:href="#icon-info2"></use></svg>
                        </a>
                        <aside class="tip hovertip-content" id="search-engine-form-special-new-tip">
                            <div class="heading">New trips</div>
                            <div class="content">Our latest trips created: new routes and/or places, original elements...</div>
                        </aside>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="special[]" value="bestseller">
                            Bestsellers
                        </label>
                        <a class="link hovertip" href="#search-engine-form-special-bestseller-tip">
                            <svg class="icon"><use xlink:href="#icon-info2"></use></svg>
                        </a>
                        <aside class="tip hovertip-content" id="search-engine-form-special-bestseller-tip">
                            <div class="heading">Bestsellers</div>
                            <div class="content">Our most popular trips with our customers.</div>
                        </aside>
                    </li>
                </ul>
            </div>

            <div class="filter is-month">
                <div class="front-components-x-month xmonth" tabindex="0" aria-hidden="true"><div class="main has-label"><input type="hidden" name="months" value=""><span class="label">Departure month</span><span class="value">Whenever</span></div><div class="selector"><div class="calendar"><div class="row"><div class="month " data-month="1"><span class="label">January</span></div><div class="month " data-month="2"><span class="label">February</span></div><div class="month " data-month="3"><span class="label">March</span></div></div><div class="row"><div class="month " data-month="4"><span class="label">April</span></div><div class="month " data-month="5"><span class="label">May</span></div><div class="month " data-month="6"><span class="label">June</span></div></div><div class="row"><div class="month " data-month="7"><span class="label">July</span></div><div class="month " data-month="8"><span class="label">August</span></div><div class="month " data-month="9"><span class="label">September</span></div></div><div class="row"><div class="month " data-month="10"><span class="label">October</span></div><div class="month " data-month="11"><span class="label">November</span></div><div class="month " data-month="12"><span class="label">December</span></div></div></div></div></div>
            </div>

            <div class="filter is-destination">
                <p class="filter-title">Destination</p>
                <ul class="list">
                    <?php foreach ($continents as $term) : ?>
                        <li class="item continent-item">
                            <label>
                                <input type="checkbox" name="dest_filter[]" value="tax_<?php echo $term->term_id; ?>">
                                <strong><?php echo esc_html($term->name); ?></strong>
                            </label>
                        </li>
                    <?php endforeach; ?>

                    <?php foreach ($destinations as $dest) : ?>
                        <li class="item destination-item">
                            <label>
                                <input type="checkbox" name="dest_filter[]" value="post_<?php echo $dest->ID; ?>">
                                <?php echo esc_html($dest->post_title); ?>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="filter is-duration">
                <p class="filter-title">Duration</p>
                <ul class="list">
                    <li class="item">
                        <label>
                            <input type="checkbox" name="duration[]" value="1-4">
                            1 to 4 days
                        </label>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="duration[]" value="5-8">
                            5 to 8 days
                        </label>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="duration[]" value="9-15">
                            9 to 15 days
                        </label>
                    </li>
                    <li class="item">
                        <label>
                            <input type="checkbox" name="duration[]" value="16">
                            16 days and more
                        </label>
                    </li>
                </ul>
            </div>

            <div class="filter is-level">
                <p class="filter-title">Level</p>
                <ul class="list">
                    <?php foreach ($levels as $index => $term) : ?>
                        <li class="item">
                            <label>
                                <input type="checkbox" name="experiences[]" value="<?php echo $term->term_id; ?>">
                                <?php echo ($index+1)?>: <?php echo esc_html($term->name); ?>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="filter is-theme">
                <p class="filter-title">Experience</p>
                <ul class="list">
                    <?php foreach ($themes as $term) : ?>
                        <li class="item">
                            <label>
                                <input type="checkbox" name="experiences[]" value="<?php echo $term->term_id; ?>">
                                <?php echo esc_html($term->name); ?>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="filter is-theme">
                <p class="filter-title">Region</p>
                <ul class="list">
                    <?php foreach ($regions as $term) : ?>
                        <li class="item">
                            <label>
                                <input type="checkbox" name="regions[]" value="<?php echo $term->term_id; ?>">
                                <?php echo esc_html($term->name); ?>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="reset">
                <a class="link action-reset" href="javascript:void(0)">Reset filters</a>
            </div>
        </form>
    </section>
    <?php
    return ob_get_clean();
});

add_action( 'elementor/query/trip-loop-filter-query', function( $query ) {
    // Get the filters from the URL (passed by our AJAX script)
    $dest_filters = isset($_GET['dest_filter']) ? $_GET['dest_filter'] : [];
    $theme_filters = isset($_GET['experiences']) ? $_GET['experiences'] : [];

    if ( !empty($dest_filters) ) {
        $tax_ids = [];
        $post_ids = [];

        foreach ( (array)$dest_filters as $val ) {
            if ( strpos($val, 'tax_') === 0 ) {
                $tax_ids[] = str_replace('tax_', '', $val);
            } elseif ( strpos($val, 'post_') === 0 ) {
                $post_ids[] = str_replace('post_', '', $val);
            }
        }

        if ( !empty($tax_ids) ) {
            $query->set( 'tax_query', [[
                    'taxonomy' => 'continent',
                    'field'    => 'term_id',
                    'terms'    => $tax_ids,
            ]]);
        }

        if ( !empty($post_ids) ) {
            $query->set( 'meta_query', [[
                    'key'     => 'destination',
                    'value'   => $post_ids,
                    'compare' => 'IN',
            ]]);
        }
    }

    // Add Theme/Experience filter logic here similarly...
});

/**
 * Universal Shortcode to pull data from an ACF Post Object
 * Usage: [related_data field="destination" get="title"]
 * Usage: [related_data field="destination" get="permalink"]
 * Usage: [related_data field="destination" get="acf" acf_key="capital_city"]
 */
add_shortcode('related_post_data', function($atts) {
    $atts = shortcode_atts([
            'field'   => 'destination',
            'get'     => 'title',
            'acf_key' => '',            // Only used if get="acf"
    ], $atts);

    // Get the related post (handle if ACF returns Object or ID)
    $related = get_field($atts['field']);
    if (!$related) return '';

    $related_id = (is_object($related)) ? $related->ID : $related;

    switch ($atts['get']) {
        case 'permalink':
        case 'url':
            return get_permalink($related_id);

        case 'content':
            return apply_filters('the_content', get_post_field('post_content', $related_id));

        case 'excerpt':
            return get_the_excerpt($related_id);

        case 'acf':
            if (!empty($atts['acf_key'])) {
                return get_field($atts['acf_key'], $related_id);
            }
            return '';

        case 'title':
        default:
            return get_the_title($related_id);
    }
});

/**
 * Shortcode to output Adventure Strengths from an ACF Repeater
 * Usage: [adventure_list field="strengths" sub_field="strength_text"]
 */
add_shortcode('adventure_strength_list', function($atts) {
    $atts = shortcode_atts([
            'field'     => 'trip_highlights_list',
            'sub_field' => 'highlight_item',
    ], $atts);

    // Ensure we are inside a loop or have the ID
    $post_id = get_the_ID();

    if ( have_rows($atts['field'], $post_id) ) {
        $output = '<ul class="' . esc_attr($atts['field']) . '-list">';

        while ( have_rows($atts['field'], $post_id) ) {
            the_row();
            $text = get_sub_field($atts['sub_field']);
            if ( $text ) {
                $output .= '<li>' . esc_html($text) . '</li>';
            }
        }

        $output .= '</ul>';
        return $output;
    }

    return ''; // Return nothing if no rows exist
});

/**
 * Get the Icon for the Yoast Primary Term
 * Usage: [adventure_term_icon taxonomy="theme" type="id"]
 * Usage: [adventure_term_icon taxonomy="theme" type="raw"]
 */
add_shortcode('adventure_experience', function($atts) {
    $atts = shortcode_atts(['taxonomy' => 'experience'], $atts);

    $post_id  = get_the_ID();
    $taxonomy = $atts['taxonomy'];

    // 1. Get Yoast Primary Term ID
    $term_id = get_post_meta($post_id, '_yoast_wpseo_primary_' . $taxonomy, true);

    // 2. Fallback to first term
    if (!$term_id) {
        $terms = get_the_terms($post_id, $taxonomy);
        if (!empty($terms) && !is_wp_error($terms)) {
            $term_id = $terms[0]->term_id;
        }
    }

    if (!$term_id) return '';

    $term = get_term($term_id);
    $selector = $taxonomy . '_' . $term_id;

    // 3. Get ACF Data from Term
    $icon_id = get_field('icon', $selector); // e.g., "icon-trek"
    $raw_svg = get_field('icon_raw_svg', $selector); // e.g., <svg>...</svg>

    ob_start(); ?>
    <div class="experience-wrapper">
        <?php if ( !empty($raw_svg) ) : ?>
            <div class="experience-icon raw-svg"><?php echo $raw_svg; ?></div>
        <?php elseif ( !empty($icon_id) ) : ?>
            <svg class="icon"><use xlink:href="/front/svg/icons.svg#<?php echo esc_attr($icon_id); ?>"></use></svg>
        <?php endif; ?>

        <span class="name"><?php echo esc_html($term->name); ?></span>
    </div>
    <?php
    return ob_get_clean();
});

/**
 * Get the Level Icon and Name together using Yoast Primary logic
 * Usage: [adventure_level]
 */
add_shortcode('adventure_level', function() {
    $post_id  = get_the_ID();
    $taxonomy = 'level'; // Ensure this matches your Level taxonomy slug

    // 1. Get Yoast Primary Term ID
    $term_id = get_post_meta($post_id, '_yoast_wpseo_primary_' . $taxonomy, true);

    // 2. Fallback to first assigned term
    if (!$term_id) {
        $terms = get_the_terms($post_id, $taxonomy);
        if (!empty($terms) && !is_wp_error($terms)) {
            $term_id = $terms[0]->term_id;
        }
    }

    if (!$term_id) return '';

    $term = get_term($term_id);
    $selector = $taxonomy . '_' . $term_id;

    // 3. Get the Raw SVG from ACF on the Term
    $raw_svg = get_field('icon_raw_svg', $selector);

    ob_start(); ?>
    <div class="level-wrapper">
        <?php if ( !empty($raw_svg) ) : ?>
            <div class="level-icon"><?php echo $raw_svg; ?></div>
        <?php endif; ?>

        <span class="label"><?php echo esc_html($term->name); ?></span>
    </div>
    <?php
    return ob_get_clean();
});