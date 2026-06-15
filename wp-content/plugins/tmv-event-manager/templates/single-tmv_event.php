<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $abstract = get_post_meta(get_the_ID(), 'tmv_description', true);
        ?>

        <main class="tmv-single-event">
            <h1><?php the_title(); ?></h1>

            <?php if (!empty($abstract)) : ?>
                <div class="tmv-event-abstract">
                    <?php echo wpautop(wp_kses_post($abstract)); ?>
                </div>
            <?php endif; ?>
        </main>

        <?php
    endwhile;
endif;

get_footer();
