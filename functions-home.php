<?php

add_shortcode('kandoo_why_us_grid', function() {

    $rows = get_field('why_kandoo_items');
    if (empty($rows)) return '';

    ob_start();
    ?>
    <div class="flat-why-us-slider">
        <div class="main-carousel">
            <?php foreach ($rows as $row) :
                $image = $row['image'];
                $title = $row['title'];
                $desc  = $row['text'];
                ?>
                <div class="carousel-cell">
                    <div class="why-card">
                        <div class="photo">
                            <?php if ($image) : ?>
                                <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="content">
                            <h3 class="name"><?php echo esc_html($title); ?></h3>
                            <div class="text"><?php echo wp_kses_post($desc); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            // init Flickity
            var $whySlider = $('.flat-why-us-slider .main-carousel').flickity({
                    cellAlign: 'left',
                    contain: true,
                    groupCells: 2,
                    pageDots: false,
                    prevNextButtons: false,
                    wrapAround: false,
                    imagesLoaded: true
                });

            var flkty = $whySlider.data('flickity');
            var $prevBtn = $('.action-why-prev');
            var $nextBtn = $('.action-why-next');

            function updateButtons() {
                // Handle Previous Button
                if (flkty.selectedIndex === 0) {
                    $prevBtn.addClass('is-disabled').attr('disabled', true);
                } else {
                    $prevBtn.removeClass('is-disabled').attr('disabled', false);
                }

                // Handle Next Button
                if (flkty.selectedIndex === flkty.slides.length - 1) {
                    $nextBtn.addClass('is-disabled').attr('disabled', true);
                } else {
                    $nextBtn.removeClass('is-disabled').attr('disabled', false);
                }
            }

            // Hook into the 'select' event
            $whySlider.on('select.flickity', function() {
                updateButtons();
            });

            // Initial button check on page load
            updateButtons();

            // Handle clicks on internal arrows
            $(document).on('click', '.action-why-prev', function() {
                $whySlider.flickity('previous');
            });

            $(document).on('click', '.action-why-next', function() {
                $whySlider.flickity('next');
            });


        });
    </script>
    <?php
    return ob_get_clean();
});