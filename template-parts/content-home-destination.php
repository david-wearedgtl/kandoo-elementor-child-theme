<?php
/**
 * Template part for displaying a single destination slide in the Home Slider
 */
$post_id = get_the_ID();

// ACF Fields
$bg_image       = get_the_post_thumbnail_url($post_id, 'full');
$enquiry_id     = get_field('enquiry_id', $post_id);

$agency_text  = get_field('full_content_text',get_field('local_team_post',$post_id));
$local_team_url = get_permalink($post_id) . 'local-team/';
$destination_name = get_the_title();
?>

<div class="destination-slide flat-home-destinations-destination">
    <div class="photo" data-parallax="body">
        <img src="<?php echo esc_url($bg_image); ?>" alt="<?php echo esc_attr($destination_name); ?>" loading="lazy">
    </div>

    <div class="destination">
        <h2 class="name"><?php echo esc_html($destination_name); ?></h2>
        <div class="goto">
            <a class="link" href="<?php the_permalink(); ?>">Discover now</a>
        </div>

        <div class="actions flat-home-destinations-actions">
            <a class="action action-prev-home" href="javascript:void(0)">
                <svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg?v=1773825577#icon-fleche-gauche"></use></svg>
            </a>
            <a class="action action-next-home" href="javascript:void(0)">
                <svg class="icon"><use xlink:href="/wp-content/img/svg/icons.svg?v=1773825577#icon-fleche-droite"></use></svg>
            </a>
        </div>
    </div>

    <div class="expert has-agency">
        <div class="presentation">
            <p class="contact">Contact<br>our UK team</p>
            <div class="quote">
                <a class="link" href="/make-an-enquiry?destination=<?php echo esc_attr($enquiry_id); ?>">Enquire now</a>
            </div>
        </div>

        <div class="agency">
            <div class="heading">Our local team</div>
            <div class="intro">
                <?php echo wp_trim_words($agency_text, 35, '...'); ?>
            </div>
            <a class="link" href="<?php echo esc_url($local_team_url); ?>">Learn more</a>
        </div>
    </div>
</div>