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

        $tmv_se_normalize_url = function ($url) {
            $url = trim((string) $url);
        
            if ($url === '') {
                return '';
            }
        
            if (!preg_match('#^https?://#i', $url)) {
                $url = 'https://' . $url;
            }
        
            return $url;
        };
        
        $tmv_se_render_person_links = function ($person, $person_name) use ($tmv_se_normalize_url) {
            $email = !empty($person['email']) ? sanitize_email($person['email']) : '';
            $website = !empty($person['website']) ? $tmv_se_normalize_url($person['website']) : '';
        
            if (empty($email) && empty($website)) {
                return;
            }
            ?>
        
            <div class="tmv-se-person-links">
                <?php if (!empty($email)) : ?>
                    <a class="tmv-se-icon-link"
                        href="mailto:<?php echo esc_attr($email); ?>"
                        aria-label="<?php echo esc_attr('Email ' . $person_name); ?>"
                        title="<?php echo esc_attr('Email ' . $person_name); ?>">
                        <span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
                    </a>
                <?php endif; ?>
        
                <?php if (!empty($website)) : ?>
                    <a class="tmv-se-icon-link"
                        href="<?php echo esc_url($website); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="<?php echo esc_attr('Website of ' . $person_name); ?>"
                        title="<?php echo esc_attr('Website of ' . $person_name); ?>">
                        <span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
                    </a>
                <?php endif; ?>
            </div>
        
            <?php
        };
        
        ?>

        <main class="tmv-single-event">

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

                    <!-- Venue fields -->
                    <?php if(!empty($venue_name_display)) : ?>
                        <div class="tmv-se-wrapper tmv-se-left-space">
                            <div class="tmv-se-wrapper-header">
                                Venue info
                            </div>
                            <div class="tmv-se-wrapper-fields">
                                <span class="tmv-se-wrapper-bold">
                                    <?php echo esc_html($venue_name_display); ?>
                                </span><br>
                                <?php if(!empty($venue_building) && !empty($venue_room)) : ?>
                                    <div class="tmv-se-wrapper-label">Building</div>
                                    <?php echo esc_html($venue_building); ?>
                                    <div class="tmv-se-wrapper-label">Room</div>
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
                        </div>
                    <?php endif; ?>
                    
                    <!-- Online info -->
                    <?php if(!empty($online_platform) || !empty($online_url)) : ?>
                        <div class="tmv-se-wrapper tmv-se-left-space">
                            <div class="tmv-se-wrapper-header">
                                Videoconference info
                            </div>
                            <div class="tmv-se-wrapper-fields">
                                <?php if(!empty($online_url)) : ?>
                                    <a class="tmv-se-wrapper-link tmv-se-wrapper-bold"
                                        href="<?php echo esc_url($online_url); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label="Open videoconference link">
                                        <?php echo !empty($online_platform) ? esc_html($online_platform) : esc_html__('Videoconference link', 'tmv-event-manager'); ?>
                                    </a>
                                <?php elseif(!empty($online_platform)) : ?>
                                    <span class="tmv-se-wrapper-bold">
                                        <?php echo esc_html($online_platform); ?>
                                    </span>
                                <?php endif; ?>


                                
                                <?php if(!empty($online_platform)) : ?>
                                    <span>
                                        The event will be available on 
                                    </span>
                                    <span class="tmv-se-wrapper-bold">
                                        <?php echo esc_html($online_platform); ?>
                                    </span>
                                    <span>.</span>
                                <?php endif; ?>
                                <?php if(!empty($online_url)) : ?>
                                    <div class="tmv-se-videoconference-link">
                                        <span>
                                            Access here:
                                        </span>
                                        <a class="tmv-se-icon-link"
                                            href="<?php echo esc_url($online_url); ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label="Open videoconference link"
                                            title="Open videoconference link">
                                            <span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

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
                            <?php $speaker_name = trim(
                                ($speaker['first_name'] ?? '') . ' ' . ($speaker['last_name'] ?? '')
                            ); ?>
                            <div class="tmv-se-wrapper tmv-se-person">
                                <div class="tmv-se-person-content">
                                    <span class="tmv-se-wrapper-bold">
                                        <?php echo esc_html($speaker_name); ?>
                                    </span>
                            
                                    <?php if (!empty($speaker['affiliation'])) : ?>
                                        <br>
                                        <?php echo esc_html($speaker['affiliation']); ?>
                                    <?php endif; ?>
                                </div>
                            
                                <?php $tmv_se_render_person_links($speaker, $speaker_name); ?>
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
                <?php if (!empty($organizers)) : ?>
                    <div class="tmv-organizers">
                        <?php foreach ($organizers as $organizer) : ?>
                            <?php
                            $organizer_name = trim(
                                ($organizer['first_name'] ?? '') . ' ' . ($organizer['last_name'] ?? '')
                            );
                            ?>
                
                            <div class="tmv-se-wrapper tmv-se-wrapper--small tmv-se-person">
                                <div class="tmv-se-person-content">
                                    <span class="tmv-se-wrapper-bold">
                                        <?php echo esc_html($organizer_name); ?>
                                    </span>
                
                                    <?php if (!empty($organizer['affiliation'])) : ?>
                                        <br>
                                        <?php echo esc_html($organizer['affiliation']); ?>
                                    <?php endif; ?>
                                </div>
                
                                <?php $tmv_se_render_person_links($organizer, $organizer_name); ?>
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
