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

        $format_terms = get_the_terms(get_the_ID(), 'tmv_format');
        $format_slugs = !empty($format_terms) && !is_wp_error($format_terms)
            ? wp_list_pluck($format_terms, 'slug')
            : [];
        $format = $format_terms;
        
        $has_venue_fields = in_array('in-person', $format_slugs, true) || in_array('hybrid', $format_slugs, true);
        $has_online_fields = in_array('online', $format_slugs, true) || in_array('hybrid', $format_slugs, true);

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

            <?php
                function tmv_debug_terms($terms): array {
                    if (empty($terms) || is_wp_error($terms)) {
                        return [];
                    }
                
                    return array_map(function ($term) {
                        return [
                            'name' => $term->name,
                            'slug' => $term->slug,
                        ];
                    }, $terms);
                }
                ?>

                <section style="margin:2rem 0;padding:1rem;background:#f5f5f5;border:1px solid #ccc;">
                    <h2>TMV Debug</h2>
                
                    <pre style="white-space:pre-wrap;font-size:13px;">
                <?php
                echo esc_html(print_r([
                    'event_id' => get_the_ID(),
                    'title'    => get_the_title(),
                
                    'event_types' => tmv_debug_terms($event_types),
                
                    'datetime' => [
                        'datetime_start_raw' => $datetime_start_raw,
                        'datetime_end_raw'   => $datetime_end_raw,
                        'date_start'         => $date_start,
                        'time_start'         => $time_start,
                        'date_end'           => $date_end,
                        'time_end'           => $time_end,
                        'is_multi_day'       => $is_multi_day ? 'true' : 'false',
                        'has_time'           => $has_time ? 'true' : 'false',
                    ],
                
                    'format' => [
                        'terms'             => tmv_debug_terms($format_terms),
                        'slugs'             => $format_slugs,
                        'has_venue_fields'  => $has_venue_fields ? 'true' : 'false',
                        'has_online_fields' => $has_online_fields ? 'true' : 'false',
                    ],
                
                    'venue' => [
                        'venue_name'     => $venue_name,
                        'venue_building' => $venue_building,
                        'venue_room'     => $venue_room,
                        'venue_address'  => $venue_address,
                        'venue_notes'    => $venue_notes,
                    ],
                
                    'online' => [
                        'online_platform' => $online_platform,
                        'online_url'      => $online_url,
                    ],
                
                    'additional_info' => [
                        'contact_email' => $contact_email,
                        'notes'         => $notes,
                    ],
                
                    'content' => [
                        'abstract'       => $abstract,
                        'research_areas' => tmv_debug_terms($research_areas),
                    ],
                
                    'people' => [
                        'speakers'   => $speakers,
                        'organizers' => $organizers,
                    ],
                
                    'institutions' => tmv_debug_terms($institutions),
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
