<?php
get_header();

echo '<div style="background:red;color:white;padding:20px;font-size:24px;">TEMPLATE TMV CARICATO</div>';

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $abstract = get_post_meta(get_the_ID(), 'tmv_abstract', true);
        ?>

        <main class="tmv-single-event">
            <h1><?php the_title(); ?></h1>
            <pre>
            <?php print_r(get_post_meta(get_the_ID())); ?>
            </pre>
            <p>Abstract raw: <?php echo esc_html($abstract); ?></p>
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
