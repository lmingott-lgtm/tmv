<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $event_types = get_the_terms(get_the_ID(), 'tmv_event_type');

        /* Left column */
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

        $format = get_the_terms(get_the_ID(), 'tmv_format');

        $has_venue_fields = $format === 'in-person' || $format === 'hybrid';
        $has_online_fields = $format === 'online' || $format === 'hybrid';

        $venue_name = get_post_meta(get_the_ID(), 'tmv_venue_name', true);
        $venue_building = get_post_meta(get_the_ID(), 'tmv_venue_building', true);
        $venue_room = get_post_meta(get_the_ID(), 'tmv_venue_room', true);
        $venue_address = get_post_meta(get_the_ID(), 'tmv_venue_address', true);
        $venue_notes = get_post_meta(get_the_ID(), 'tmv_venue_notes', true);

        $online_platform = get_post_meta(get_the_ID(), 'tmv_online_platform', true);
        $online_url = get_post_meta(get_the_ID(), 'tmv_online_url', true);

        $contact_email = get_post_meta(get_the_ID(), 'tmv_contact_email', true);
        $notes = get_post_meta(get_the_ID(), 'tmv_notes', true);

        /* Right column */
        $abstract = get_post_meta(get_the_ID(), 'tmv_abstract', true);
        $research_areas = get_the_terms(get_the_ID(), 'tmv_research_area');
        $speakers = get_post_meta(get_the_ID(), 'tmv_speakers', true);

        /* Bottom */
        $institutions = get_the_terms(get_the_ID(), 'tmv_institution');
        $organizers = get_post_meta(get_the_ID(), 'tmv_organizers', true);
        
        ?>

        <main class="tmv-single-event">

            <section style="margin:2rem 0;padding:1rem;background:#f5f5f5;border:1px solid #ccc;">
                <h2>TMV Debug</h2>
            
                <pre style="white-space:pre-wrap;font-size:13px;">
            <?php
            echo esc_html(print_r([
                'event_types' => $event_types,
            
                'datetime_start_raw' => $datetime_start_raw,
                'datetime_end_raw'   => $datetime_end_raw,
                'date_start'         => $date_start,
                'time_start'         => $time_start,
                'date_end'           => $date_end,
                'time_end'           => $time_end,
                'is_multi_day'       => $is_multi_day,
                'has_time'           => $has_time,
            
                'format'            => $format,
                'has_venue_fields'  => $has_venue_fields,
                'has_online_fields' => $has_online_fields,
            
                'venue_name'     => $venue_name,
                'venue_building' => $venue_building,
                'venue_room'     => $venue_room,
                'venue_address'  => $venue_address,
                'venue_notes'    => $venue_notes,
            
                'online_platform' => $online_platform,
                'online_url'      => $online_url,
            
                'contact_email' => $contact_email,
                'notes'         => $notes,
            
                'abstract'       => $abstract,
                'research_areas' => $research_areas,
                'speakers'       => $speakers,
            
                'institutions' => $institutions,
                'organizers'   => $organizers,
            ], true));
            ?>
                </pre>
            </section>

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
