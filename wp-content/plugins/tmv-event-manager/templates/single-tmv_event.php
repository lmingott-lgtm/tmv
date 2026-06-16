<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $abstract = get_post_meta(get_the_ID(), 'tmv_abstract', true);
        $contact_email = get_post_meta(get_the_ID(), 'tmv_contact_email', true);
        $notes = get_post_meta(get_the_ID(), 'tmv_notes', true);

        $institutions = get_the_terms(get_the_ID(), 'tmv_institution');

        $datetime_start_raw = get_post_meta(get_the_ID(), 'tmv_datetime_start', true);
        $datetime_end_raw = get_post_meta(get_the_ID(), 'tmv_datetime_end', true);
        $date_start = '';
        $time_start = '';
        $date_end   = '';
        $time_end   = '';

        /* Format date and time separately */
        if (!empty($datetime_start_raw)) {
            $datetime_start = DateTime::createFromFormat('Y-m-d H:i:s', $datetime_start_raw);
        
            if ($datetime_start instanceof DateTime) {
                $date_start = $datetime_start->format('d/m/Y');
                $time_start = $datetime_start->format('H:i');
            }
        }
        
        if (!empty($datetime_end_raw)) {
            $datetime_end = DateTime::createFromFormat('Y-m-d H:i:s', $datetime_end_raw);
        
            if ($datetime_end instanceof DateTime) {
                $date_end = $datetime_end->format('d/m/Y');
                $time_end = $datetime_end->format('H:i');
            }
        }
        
        ?>

        <main class="tmv-single-event">

            <!-- Title -->
            <h1><?php the_title(); ?></h1>

            <pre>
            datetime_start raw:
            <?php echo esc_html(get_post_meta(get_the_ID(), 'tmv_datetime_start', true)); ?>
            </pre>

            <!-- Dates and times -->
            <?php if (!empty($date_start)) : ?>
                <div class="tmv-event-datetime">
                    <span>
                        <?php echo esc_html($date_start); ?>
                    </span>
            
                    <?php if (!empty($date_end)) : ?>
                        <span>–</span>
                        <span>
                            <?php echo esc_html($date_end); ?>
                        </span>
                    <?php endif;
            
                    if (!empty($time_start) && !empty($time_end)) : ?>
                        <br><span>
                            <?php echo esc_html($time_start); ?>
                        </span>
                        <span>–</span>
                        <span>
                            <?php echo esc_html($time_end); ?>
                        </span>
                    <?php endif; ?>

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
