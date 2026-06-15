<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $abstract = get_post_meta(get_the_ID(), 'tmv_abstract', true);
        $contact_email = get_post_meta(get_the_ID(), 'tmv_contact_email', true);
        $notes = get_post_meta(get_the_ID(), 'tmv_notes', true);

        $institutions = get_post_meta(get_the_ID(), 'tmv_institutions[]', true);
        $event_types = get_post_meta(get_the_ID(), 'tmv_event_types', true);
        
        ?>

        <main class="tmv-single-event">
            <h1><?php the_title(); ?></h1>
            <div>
                <?php echo wpautop(wp_kses_post($institutions)); ?>
            </div>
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
