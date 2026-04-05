<?php

add_action('elementor/query/filter_trips_by_destination', function($query) {
    // Get the current URL path
    $path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $segments = explode('/', $path);

    // Find the segment starting with 'destination-'
    $destination_slug = '';
    foreach ($segments as $segment) {
        if (strpos($segment, 'destination-') === 0) {
            // Remove 'destination-' from the start of the string
            $destination_slug = str_replace('destination-', '', $segment);
            break;
        }
    }

    if (empty($destination_slug)) return;

    // Get the Destination Post ID from the slug
    $destination_post = get_page_by_path($destination_slug, OBJECT, 'destination');

    if (!$destination_post) return;

    //  Modify the Query for the ACF Post Object field
    $meta_query = $query->get('meta_query') ?: [];

    $meta_query[] = [
        'key'     => 'destination_object',
        'value'   => '"' . $destination_post->ID . '"',
        'compare' => 'LIKE',
    ];

    $query->set('meta_query', $meta_query);
});