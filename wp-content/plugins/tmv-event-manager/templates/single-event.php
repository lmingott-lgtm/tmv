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
        $datetime_start = TMV_EM_Public_Templates::tmv_format_local_datetime($datetime_start_raw);
        $datetime_end = TMV_EM_Public_Templates::tmv_format_local_datetime($datetime_end_raw);
        
        $date_start = $datetime_start['date'];
        $time_start = $datetime_start['time'];
        $date_end   = $datetime_end['date'];
        $time_end   = $datetime_end['time'];

        $is_multi_day = !empty($date_end) && $date_end !== $date_start;
        $has_time = !empty($time_start) && !($time_start === '00:00' && $time_end === '23:59');
        
        ?>

        <main class="tmv-single-event">

            <!-- Title -->
            <h1><?php the_title(); ?></h1>

            <!-- Dates and times -->
            <?php if (!empty($date_start)) : ?>
                <div class="tmv-event-datetime">
            
                    <div class="tmv-event-datetime-row">
                        <span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
            
                        <span>
                            <?php echo esc_html($date_start); ?>
            
                            <?php if ($is_multi_day) : ?>
                                <?php echo ' – ' . esc_html($date_end); ?>
                            <?php endif; ?>
                        </span>
                    </div>
            
                    <?php if ($has_time) : ?>
                        <div class="tmv-event-datetime-row">
                            <span class="dashicons dashicons-clock" aria-hidden="true"></span>
            
                            <span>
                                <?php echo esc_html($time_start); ?>
            
                                <?php if (!empty($time_end) && $time_end !== $time_start) : ?>
                                    <?php echo ' – ' . esc_html($time_end); ?>
                                <?php endif; ?>
                            </span>
                        </div>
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
