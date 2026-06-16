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
        $format = '';    
        if (!empty($format_terms) && !is_wp_error($format_terms)) {
            $format = $format_terms[0]->name ?? '';
        }
        
        $has_venue_fields = in_array('in-person', $format_slugs, true) || in_array('hybrid', $format_slugs, true);
        $has_online_fields = in_array('online', $format_slugs, true) || in_array('hybrid', $format_slugs, true);

        $venue_name = get_post_meta(get_the_ID(), 'tmv_venue_name', true);
        $venue_name_display = TMV_EM_Event_Types::get_venue_label($venue_name);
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

        <!-- ------------ BEGINNING OF DEBUG SECTION ------------ -->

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
                
                    <ul style="line-height:1.6;margin:0;padding-left:1.2rem;">
                        <li><strong>Event ID:</strong> <?php echo esc_html(get_the_ID()); ?></li>
                        <li><strong>Title:</strong> <?php echo esc_html(get_the_title()); ?></li>
                
                        <li>
                            <strong>Event types:</strong>
                            <?php
                            echo !empty($event_types) && !is_wp_error($event_types)
                                ? esc_html(implode(', ', wp_list_pluck($event_types, 'name')))
                                : '—';
                            ?>
                        </li>
                
                        <li>
                            <strong>Date:</strong>
                            <?php
                            echo esc_html($date_start ?: '—');
                
                            if (!empty($date_end) && $is_multi_day) {
                                echo ' – ' . esc_html($date_end);
                            }
                            ?>
                        </li>
                
                        <li>
                            <strong>Time:</strong>
                            <?php
                            if ($has_time) {
                                echo esc_html($time_start ?: '—');
                
                                if (!empty($time_end) && $time_end !== $time_start) {
                                    echo ' – ' . esc_html($time_end);
                                }
                            } else {
                                echo '—';
                            }
                            ?>
                        </li>
                
                        <li>
                            <strong>Format:</strong>
                            <?php
                            echo !empty($format_terms) && !is_wp_error($format_terms)
                                ? esc_html(implode(', ', wp_list_pluck($format_terms, 'name')))
                                : '—';
                            ?>
                        </li>
                
                        <li><strong>Has venue fields:</strong> <?php echo $has_venue_fields ? 'yes' : 'no'; ?></li>
                        <li><strong>Has online fields:</strong> <?php echo $has_online_fields ? 'yes' : 'no'; ?></li>
                
                        <li><strong>Venue name:</strong> <?php echo esc_html($venue_name_display ?: '—'); ?></li>
                        <li><strong>Venue building:</strong> <?php echo esc_html($venue_building ?: '—'); ?></li>
                        <li><strong>Venue room:</strong> <?php echo esc_html($venue_room ?: '—'); ?></li>
                        <li><strong>Venue address:</strong> <?php echo esc_html($venue_address ?: '—'); ?></li>
                        <li><strong>Venue notes:</strong> <?php echo esc_html($venue_notes ?: '—'); ?></li>
                
                        <li><strong>Online platform:</strong> <?php echo esc_html($online_platform ?: '—'); ?></li>
                        <li><strong>Online URL:</strong> <?php echo esc_html($online_url ?: '—'); ?></li>
                
                        <li><strong>Contact email:</strong> <?php echo esc_html($contact_email ?: '—'); ?></li>
                        <li><strong>Notes:</strong> <?php echo esc_html($notes ?: '—'); ?></li>
                
                        <li><strong>Abstract:</strong> <?php echo esc_html($abstract ?: '—'); ?></li>
                
                        <li>
                            <strong>Research areas:</strong>
                            <?php
                            echo !empty($research_areas) && !is_wp_error($research_areas)
                                ? esc_html(implode(', ', wp_list_pluck($research_areas, 'name')))
                                : '—';
                            ?>
                        </li>
                
                        <li>
                            <strong>Institutions:</strong>
                            <?php
                            echo !empty($institutions) && !is_wp_error($institutions)
                                ? esc_html(implode(', ', wp_list_pluck($institutions, 'name')))
                                : '—';
                            ?>
                        </li>
                
                        <li>
                            <strong>Speakers:</strong>
                            <?php if (!empty($speakers) && is_array($speakers)) : ?>
                                <ul>
                                    <?php foreach ($speakers as $speaker) : ?>
                                        <li>
                                            <?php
                                            echo esc_html(trim(
                                                ($speaker['first_name'] ?? '') . ' ' . ($speaker['last_name'] ?? '')
                                            ));
                
                                            if (!empty($speaker['affiliation'])) {
                                                echo ' — ' . esc_html($speaker['affiliation']);
                                            }
                
                                            if (!empty($speaker['email'])) {
                                                echo ' — ' . esc_html($speaker['email']);
                                            }
                
                                            if (!empty($speaker['website'])) {
                                                echo ' — ' . esc_html($speaker['website']);
                                            }
                                            ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </li>
                
                        <li>
                            <strong>Organizers:</strong>
                            <?php if (!empty($organizers) && is_array($organizers)) : ?>
                                <ul>
                                    <?php foreach ($organizers as $organizer) : ?>
                                        <li>
                                            <?php
                                            echo esc_html(trim(
                                                ($organizer['first_name'] ?? '') . ' ' . ($organizer['last_name'] ?? '')
                                            ));
                
                                            if (!empty($organizer['affiliation'])) {
                                                echo ' — ' . esc_html($organizer['affiliation']);
                                            }
                
                                            if (!empty($organizer['email'])) {
                                                echo ' — ' . esc_html($organizer['email']);
                                            }
                
                                            if (!empty($organizer['website'])) {
                                                echo ' — ' . esc_html($organizer['website']);
                                            }
                                            ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </li>
                    </ul>
                </section>


            <!-- ------------ END OF DEBUG SECTION ------------ -->

            <!-- Title -->
            <h1><?php the_title(); ?></h1>

            <!-- Event Types -->
            <div class="tmv-event-types">
                <?php
                echo !empty($event_types) && !is_wp_error($event_types)
                    ? esc_html(implode(' ⋅ ', wp_list_pluck($event_types, 'name')))
                    : '—';
                ?>
            </div>

            <!-- Two columns -->
            <div class="tmv-columns">

                <!-- Left column -->
                <div class="tmv-left-column">

                    <!-- Dates and times -->
                    <div class="tmv-datetime tmv-se-left-space">
                        <span class="tmv-date-start">
                            <?php echo esc_html($date_start); ?>
                        </span>
                        <?php if (!empty($date_end) && $is_multi_day) : ?>
                            <span class="tmv-date-end">
                                <?php echo esc_html(' to ' . $date_end); ?>
                            </span>
                        <?php endif; ?>

                        <?php if ($has_time) { ?>
                            <br><?php echo esc_html('from ' . $time_start);
                            if (!empty($time_end) && $time_end !== $time_start) {
                                echo esc_html(' to ' . $time_end);
                            }
                        } ?>
                    </div>

                    <!-- Format, venue, online -->
                    <div class="tmv-se-wrapper tmv-se-left-space">
                        <div class="tmv-se-wrapper-header">
                            <?php echo esc_html($format . ' event'); ?>
                        </div>

                        <!-- Venue fields -->
                        <?php if(!empty($venue_name_display)) : ?>
                            <div class="tmv-se-wrapper-fields">
                                <span class="tmv-se-wrapper-bold">
                                    <?php echo esc_html($venue_name_display); ?>
                                </span><br>
                                <?php if(!empty($venue_building) && !empty($venue_room)) : ?>
                                    <span class="tmv-se-wrapper-label">Building: </span>
                                    <?php echo esc_html($venue_building); ?><br>
                                    <span class="tmv-se-wrapper-label">Room: </span>
                                    <?php echo esc_html($venue_room);
                                endif;
                                if(!empty($venue_address)) :
                                    echo esc_html($venue_address); ?>
                                <?php endif;
                                if(!empty($venue_notes)) : ?>
                                    <br><span class="tmv-se-wrapper-notes">
                                        <?php echo esc_html($venue_notes); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
        
                        <!-- Online info -->
                        <?php if(!empty($online_platform) || !empty($online_url)) : ?>
                            <div class="tmv-se-wrapper-fields">
                                <?php if(!empty($online_platform)) : ?>
                                    <span class="tmv-se-wrapper-bold">
                                        <?php echo esc_html($online_platform); ?>
                                    </span><br>
                                <?php endif; ?>
                                <?php if(!empty($online_url)) : ?>
                                    <a class="tmv-se-wrapper-link"
                                        href="<?php echo esc_url($online_url); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer">
                                        <?php echo esc_html($online_url); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                    </div>

                    <!-- Notes, contact e-mail -->
                    <?php if(!empty($contact_email) || !empty($notes)) : ?>
                        <div class="tmv-se-wrapper tmv-se-left-space">
                            <div class="tmv-se-wrapper-header">
                                Further info
                            </div>   
                            <?php if(!empty($notes)) : ?>
                                <div class="tmv-se-wrapper-fields">
                                    <span class="tmv-se-wrapper-notes">
                                        <?php echo esc_html($notes); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <?php if(!empty($contact_email)) : ?>
                                <div class="tmv-se-wrapper-fields">
                                    <a class="tmv-se-wrapper-link"
                                        href="mailto:<?php echo esc_attr($contact_email); ?>"
                                        rel="noopener noreferrer">
                                        <?php echo esc_html($contact_email); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- Right column -->
                <div class="tmv-right-column">

                    <!-- Abstract -->
                    <div class="tmv-abstract">
                        <?php echo esc_html($abstract ?: '—'); ?>
                    </div>

                    <!-- Research Areas -->
                    <div class="tmv-research-areas">
                        <?php if (!empty($research_areas) && !is_wp_error($research_areas)) : ?>
                            <?php foreach ($research_areas as $research_area) : ?>
                                <span class="tmv-research-area">
                                    <?php echo esc_html($research_area->name); ?>
                                </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Speakers -->
                    <?php if (!empty($speakers)) : ?>
                        <h2>Speakers</h2>
                        <div class="tmv-speakers">
                        <?php foreach ($speakers as $speaker) : ?>
                            <div class="tmv-se-wrapper">
                                <span class="tmv-se-wrapper-bold">
                                    <?php echo esc_html(trim(
                                        ($speaker['first_name'] ?? '') . ' ' . ($speaker['last_name'] ?? '')
                                    )); ?>
                                </span>
                                <?php if (!empty($speaker['affiliation'])) : ?>
                                    <br>
                                    <?php echo esc_html($speaker['affiliation']); ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                            
                </div>
                
            </div>

            <!-- Organizer block -->
            <div class="tmv-organizer-block">

                <!-- Organizing institutions -->
                <div class="tmv-institutions">
                    <h3>Organized by</h3>
                    <?php
                    echo !empty($institutions) && !is_wp_error($institutions)
                        ? esc_html(implode(' ⋅ ', wp_list_pluck($institutions, 'name')))
                        : '—';
                    ?>
                </div>

                <!-- Organizers -->
                <?php if (!empty($speakers)) : ?>
                    <div class="tmv-organizers">
                        <?php foreach ($organizers as $organizer) : ?>
                            <div class="tmv-se-wrapper tmv-se-wrapper--small">
                                <span class="tmv-se-wrapper-bold">
                                    <?php echo esc_html(trim(
                                        ($speaker['first_name'] ?? '') . ' ' . ($speaker['last_name'] ?? '')
                                    )); ?>
                                </span>
                                <?php if (!empty($speaker['affiliation'])) : ?>
                                    <br>
                                    <?php echo esc_html($speaker['affiliation']); ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
            </div>

        
        </main>

        <?php
    endwhile;
endif;

get_footer();
