<?php

function kandoo_trip_price_shortcode() {
    $post_id = get_the_ID();
    $usd = get_field('from_price_usd', $post_id);
    $gbp = get_field('from_price_gbp', $post_id);

    $usd_fmt = $usd ? '$' . number_format($usd) : '';
    $gbp_fmt = $gbp ? '£' . number_format($gbp) : '';

    ob_start();
    ?>
    <div class="min-price">
        <span class="label">from</span>
        <div class="content">
            <span class="price price-usd"><?php echo $usd_fmt; ?></span>
            <span class="price price-gbp"><?php echo $gbp_fmt; ?></span>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('trip_price', 'kandoo_trip_price_shortcode');

function kandoo_trip_co2_block_shortcode() {
    $post_id = get_the_ID();
    $co2 = get_field('co2_emissions_kgpers', $post_id);

    ob_start();
    ?>
    <div class="co2">
        <svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg?v=1773825577#icon-co2"></use></svg>
        <a class="link" href="/measuring-carbon-emissions" data-tooltip="Click here to find out how we calculate CO2 emissions">
            <span class="label">Emissions</span>
            <span class="value"><? echo $co2; ?>kg/pers.</span>
        </a>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('trip_co2', 'kandoo_trip_co2_block_shortcode');

function kandoo_travel_tour_level_shortcode() {
    $post_id = get_the_ID();
    $terms = get_the_terms($post_id, 'level');

    if (!empty($terms) && !is_wp_error($terms)) {
        // get the first term - there should only be 1.
        $level_term = array_shift($terms);
        $term_ref = 'term_' . $level_term->term_id;

        ob_start();
        ?>
        <div class="level">
            <svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg?v=1773825577#<?php echo get_field('svg_reference_id',$term_ref) ?>"></use></svg>
            <a href="#travel-tour-level-tip" class="link hovertip"><?php echo $level_term->name; ?></a>
            <aside class="tip hovertip-content" id="travel-tour-level-tip" data-position="bottom" style="top: 40px;">
                <h3 class="heading">Activity level</h3>
                <div class="content">
                    <ul class="keypoints">
                        <?php while ( have_rows('level_abilities', $term_ref) ) : the_row();
                            $ability = get_sub_field('ability_text');
                            if ( $ability ) : ?>
                                <li><?php echo esc_html($ability); ?></li>
                            <?php endif;
                        endwhile; ?>
                    </ul>
                    <p class="summary"><?php echo $level_term->description; ?></p>
                </div>
            </aside>
        </div>


        <?php
        return ob_get_clean();
    }

    return '';

}
add_shortcode('trip_level_block', 'kandoo_travel_tour_level_shortcode');

function kandoo_trip_local_team_data($atts){

    $a = shortcode_atts(array(
            'relation_field' => 'local_team_post',
            'lookup_field'   => 'full_content_text',
            'type'           => 'text',
            'index'          => 0, // Default to first
            'filter_slug'    => '',
            'size'           => 'full',
            'excerpt_length' => false
    ), $atts);

    $post_id = get_the_ID();

    $destination = get_field('destination_object', $post_id);

    $response_value = kandoo_get_related_data([
            'relation_field' => $a['relation_field'],
            'lookup_field'   => $a['lookup_field'],
            'field_type'     => $a['field_type'],
            'index'          => $a['index'],
            'filter_type'    => $a['filter_slug'],
            'size'           => $a['size'],
            'post_id'        => $destination->ID]);

    return $a['excerpt_length']?truncate($response_value, $a['excerpt_length']):$response_value;

}
add_shortcode('trip_local_team_data', 'kandoo_trip_local_team_data');

function kandoo_trip_destination_team_link(){

    $post_id = get_the_ID();

    $destination = get_field('destination_object', $post_id);

    return kandoo_destination_local_team_link([
            'destination_post_id' => $destination->ID
    ]);

}
add_shortcode('trip_local_team_link', 'kandoo_trip_destination_team_link');

add_shortcode('trip_mosaic_gallery', function() {
    $gallery = get_field('gallery', get_the_ID());
    if (empty($gallery)) return '';

    $output = '<ul class="mosaic-grid">';

    // Define the pattern of sizes from your source
    $pattern = ['is-1x2', 'is-1x1', 'is-1x2', 'is-1x1', 'is-2x2', 'is-1x2', 'is-1x1', 'is-2x1', 'is-2x2', 'is-1x2', 'is-1x2', 'is-1x2','is-1x2'];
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

function kandoo_itinerary_shortcode() {
    if (!have_rows('itinerary_days')) {
        return '';
    }

    ob_start();
    ?>
    <ul class="stages">
        <?php while (have_rows('itinerary_days')) : the_row();
            // Fetch basic fields
            $days_text   = get_sub_field('days_text');
            $day_title   = get_sub_field('day_title');
            $day_desc    = get_sub_field('day_description');

            // Fetch metrics
            $hiking_time  = get_sub_field('hiking_time');
            $ascent       = get_sub_field('ascent');
            $descent      = get_sub_field('descent');
            $max_altitude = get_sub_field('max_altitude');

            // Fetch Multi-selects (ACF returns arrays)
            $transport   = get_sub_field('transport');
            $accommodation = get_sub_field('accommodation');
            $meals       = get_sub_field('meals_included');
            ?>
            <li class="stage travel-tour-program-stage">
                <div class="day">
                    <?php echo esc_html($days_text); ?>
                </div>

                <h3 class="heading"><?php echo esc_html($day_title); ?></h3>

                <div class="description-wrapper">
                    <?php if ($day_desc) : ?>
                        <div class="descr"><?php echo wp_kses_post($day_desc); ?></div>
                    <?php endif; ?>
    
                    <ul class="details">
                        <?php if (!empty($transport) && $transport[0] !== 'none') : ?>
                            <li class="item">Transport: <strong><?php echo esc_html(implode(' / ', (array)$transport)); ?></strong></li>
                        <?php endif; ?>
    
                        <?php if ($hiking_time && $hiking_time !== 'none') : ?>
                            <li class="item">Hiking time: <strong><?php echo esc_html($hiking_time); ?></strong></li>
                        <?php endif; ?>
    
                        <?php if ($ascent && $ascent !== 'none') : ?>
                            <li class="item">Ascent: <strong><?php echo esc_html($ascent); ?></strong></li>
                        <?php endif; ?>
    
                        <?php if ($descent && $descent !== 'none') : ?>
                            <li class="item">Descent: <strong><?php echo esc_html($descent); ?></strong></li>
                        <?php endif; ?>
    
                        <?php if ($max_altitude && $max_altitude !== 'none') : ?>
                            <li class="item">Max Altitude: <strong><?php echo esc_html($max_altitude); ?></strong></li>
                        <?php endif; ?>
    
                        <?php if ($accommodation && $accommodation !== 'none') : ?>
                            <li class="item">Accommodation: <strong><?php echo esc_html(implode(' / ', (array)$accommodation)); ?></strong></li>
                        <?php endif; ?>
    
                        <?php if (!empty($meals) && $meals[0] !== 'none')  : ?>
                            <li class="item">Meals included: <strong><?php echo esc_html(implode(' / ', (array)$meals)); ?></strong></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </li>
        <?php endwhile; ?>
    </ul>
    <?php
    return ob_get_clean();
}
add_shortcode('trip_itinerary', 'kandoo_itinerary_shortcode');

function kandoo_trip_highlights_shortcode() {
    $post_id = get_the_ID();

    $highlights =  get_field('trip_highlights_list', $post_id);
    if(!empty($highlights)) :

        ob_start();

        ?>

        <ul class="strengths trip_highlights_list">

        <?php

        foreach ($highlights as $highlight) :

        ?>
            <li><?= $highlight['highlight_item'] ?></li>
        <?php
        endforeach;

        ?>
        </ul>
        <?php

        return ob_get_clean();
    endif;

    return '';

}
add_shortcode('trip_highlights_block', 'kandoo_trip_highlights_shortcode');


function kandoo_trip_experiences_shortcode() {
    $post_id = get_the_ID();
    $terms = get_the_terms($post_id, 'experience');

    if (!empty($terms) && !is_wp_error($terms)) {

        ob_start();

        ?>
            <ul class="themes">

        <?php
            foreach ($terms as $term) :
                $term_ref = 'term_' . $term->term_id;
                $term_image = get_field('image',$term_ref);
                $term_description = $term->description;
                $term_icon_name = get_field('svg_reference_id',$term_ref);
        ?>

            <li class="theme">
                <a class="link hovertip" href="/trips/experience-<?php echo $term->slug; ?>" data-hovertip-content="#travel-tour-theme-tip-<?php echo $term->term_id; ?>" data-hovertip-touch="0">
                    <svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg?v=1773825577#<?php echo $term_icon_name; ?>"></use></svg>
                    <span class="name"><?php echo $term->name; ?></span>
                </a>
                <div class="tip hovertip-content" id="travel-tour-theme-tip-<?php echo $term->term_id; ?>" data-position="top" style="top: 350px; transform: translate(0, -100%);">
                    <div class="photo">
                        <img alt="<?php $term_image['alt']; ?>" title="<?php $term_image['title']; ?>" loading="lazy" src="<?php echo $term_image['url']; ?>" />
                    </div>
                    <div class="catchline"><? echo $term_description; ?></div>
                </div>
            </li>

        <?php endforeach; ?>

        </ul>

        <?php
        return ob_get_clean();
    }

    return '';

}
add_shortcode('trip_experiences_block', 'kandoo_trip_experiences_shortcode');

function kandoo_trip_enquire_with_code() {

    $post_id = get_the_ID();
    $destination = get_field('destination_object',$post_id);

    return '/make-an-enquiry/?destination_id='.$destination->ID.'&trip_code='.get_field('trip_code', $post_id);

}
add_shortcode('enquire_with_tripcode', 'kandoo_trip_enquire_with_code');

/** Detect if there is a trip-code query parameter and add a  */
add_action('wp_footer', function() {
    if ( isset($_GET['trip_code']) ) {
        // This acts as a "flag" for the CSS
        echo '<script id="enquiry-trip-code-trigger"></script>';

        //and add the has-tour class on the request
        echo "<script>
        jQuery(document).ready(function($) {
            // Add the class to the main Elementor section
            $('.flat-request').addClass('has-tour');
        });
        </script>";
    }
});
