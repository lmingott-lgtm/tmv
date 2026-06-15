<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $abstract = get_post_meta(get_the_ID(), 'tmv_abstract', true);
        $contact_email = get_post_meta(get_the_ID(), 'tmv_contact_email', true);
        $notes = get_post_meta(get_the_ID(), 'tmv_notes', true);

        $institutions = get_the_terms(get_the_ID(), 'tmv_institution');

        $datetime_start = get_post_meta(get_the_ID(), 'tmv_datetime_start', true);
        $datetime_end   = get_post_meta(get_the_ID(), 'tmv_datetime_end', true);
        
        ?>

        <main class="tmv-single-event">

            <!-- Title -->
            <h1><?php the_title(); ?></h1>

            <!-- Dates and times -->
            <?php if (!empty($datetime_start) && !is_wp_error($datetime_start)) : ?>
                <div class="tmv-event-datetime">
                    <?php
                    echo wpautop(wp_kses_post($datetime_start));
                    if (!empty($datetime_end) && !is_wp_error($datetime_end)) :
                        echo esc_html('-');
                        echo wpautop(wp_kses_post($datetime_end));
                    endif; ?>
                </div>
            <?php endif; ?>
            

            <!-- Organizing Institutions -->
            <?php if (!empty($institutions) && !is_wp_error($institutions)) : ?>
                <div class="tmv-event-institutions">
                    <?php
                    echo esc_html(
                        implode(
                            ' &#183; ',
                            wp_list_pluck($institutions, 'name')
                        )
                    );
                    ?>
                </div>
            <?php endif; ?>

            <!-- Abstract -->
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
