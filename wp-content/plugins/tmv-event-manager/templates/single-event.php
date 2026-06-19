<?php
get_header();

if (have_posts()) :
    while (have_posts()) :
        the_post();

        $event_id = get_the_ID();

        /* Taxonomies */
        $event_types = TMV_EM_Public_Templates::get_terms_field(
            $event_id,
            TMV_EM_Event_Types::TAX_EVENT_TYPE
        );
        
        $institutions = TMV_EM_Public_Templates::get_terms_field(
            $event_id,
            TMV_EM_Event_Types::TAX_INSTITUTION
        );
        
        $research_areas = TMV_EM_Public_Templates::get_terms_field(
            $event_id,
            TMV_EM_Event_Types::TAX_RESEARCH_AREA
        );
        
        $format_names = TMV_EM_Public_Templates::get_terms_field(
            $event_id,
            TMV_EM_Event_Types::TAX_FORMAT
        );
        
        $format_slugs = TMV_EM_Public_Templates::get_terms_field(
            $event_id,
            TMV_EM_Event_Types::TAX_FORMAT,
            'slug'
        );

        $has_venue_fields = in_array('in-person', $format_slugs, true) || in_array('hybrid', $format_slugs, true);
        $has_online_fields = in_array('online', $format_slugs, true) || in_array('hybrid', $format_slugs, true);

        /* Date and time */
        $datetime_start_raw = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_DATETIME_START,
            true
        );
        
        $datetime_end_raw = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_DATETIME_END,
            true
        );

        $datetime_start = TMV_EM_Public_Templates::tmv_format_local_datetime($datetime_start_raw);
        $datetime_end = TMV_EM_Public_Templates::tmv_format_local_datetime($datetime_end_raw);

        $date_start = $datetime_start['date'] ?? '';
        $time_start = $datetime_start['time'] ?? '';
        $date_end = $datetime_end['date'] ?? '';
        $time_end = $datetime_end['time'] ?? '';

        $is_multi_day = !empty($date_end) && $date_end !== $date_start;
        $has_time = !empty($time_start) && !($time_start === '00:00' && $time_end === '23:59');

        /* Venue */
        $venue_name = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_VENUE_NAME,
            true
        );

        $venue_name_display = !empty($venue_name)
            ? TMV_EM_Event_Types::get_venue_label($venue_name)
            : '';
        
        $venue_building = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_VENUE_BUILDING,
            true
        );
        
        $venue_room = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_VENUE_ROOM,
            true
        );
        
        $venue_address = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_VENUE_ADDRESS,
            true
        );

        $venue_notes = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_VENUE_NOTES,
            true
        );

        /* Online */
        $online_platform = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_ONLINE_PLATFORM,
            true
        );
        
        $online_url = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_ONLINE_URL,
            true
        );
        
        $online_url_display = TMV_EM_Public_Templates::normalize_url((string) $online_url);

        /* Content */
        $abstract = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_ABSTRACT,
            true
        );
        
        $notes = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_NOTES,
            true
        );
        
        $contact_email = sanitize_email(
            get_post_meta(
                $event_id,
                TMV_EM_Event_Types::META_CONTACT_EMAIL,
                true
            )
        );

        $speakers = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_SPEAKERS,
            true
        );

        $speakers = is_array($speakers) ? $speakers : array();
        $speakers = array_values(array_filter($speakers, function ($speaker) {
            return !TMV_EM_Public_Templates::is_empty_person($speaker);
        }));

        $organizers = get_post_meta(
            $event_id,
            TMV_EM_Event_Types::META_ORGANIZERS,
            true
        );
        
        $organizers = is_array($organizers) ? $organizers : array();
        $organizers = array_values(array_filter($organizers, function ($organizer) {
            return !TMV_EM_Public_Templates::is_empty_person($organizer);
        }));

        ?>

        <main class="tmv-se-wrapper">

            <!-- Title -->
            <h1><?php echo esc_html(get_the_title()); ?></h1>

            <!-- Event Types -->
            <?php if (!empty($event_types)) : ?>
                <div class="tmv-se-badge tmv-se-badge--type">
                    <?php echo esc_html(implode(' ⋅ ', $event_types)); ?>
                </div>
            <?php endif; ?>

            <!-- Two columns -->
            <div class="tmv-se-columns">

                <!-- Left column -->
                <div class="tmv-se-column-left">

                    <!-- Dates and times -->
                    <div class="tmv-se-datetime">
                        <div class="tmv-se-date">
                            <?php if (!empty($date_start)) : ?>
                                <span class="tmv-se-date-start">
                                    <?php echo esc_html($date_start); ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($is_multi_day) : ?>
                                <span class="tmv-se-date-end">
                                    <?php echo esc_html(' to ' . $date_end); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if ($has_time) : ?>
                            <?php
                            echo esc_html('from ' . $time_start);

                            if (!empty($time_end) && $time_end !== $time_start) {
                                echo esc_html(' to ' . $time_end);
                            }
                            ?>
                        <?php endif; ?>
                    </div>

                    <!-- Venue info -->
                    <?php if ($has_venue_fields && !empty($venue_name_display)) : ?>
                        <div class="tmv-se-card tmv-se-card--pad">
                            <div class="tmv-se-card-header">
                                Venue info
                            </div>
                            <div class="tmv-bold">
                                <?php echo esc_html($venue_name_display); ?>
                            </div>
                            <?php if (!empty($venue_building)) : ?>
                                <div class="tmv-se-card-label">Building</div>
                                <div><?php echo esc_html($venue_building); ?></div>
                            <?php endif; ?>

                            <?php if (!empty($venue_room)) : ?>
                                <div class="tmv-se-card-label">Room</div>
                                <div><?php echo esc_html($venue_room); ?></div>
                            <?php endif; ?>

                            <?php if (!empty($venue_address)) : ?>
                                <div class="tmv-se-card-label">Address</div>
                                <div><?php echo esc_html($venue_address); ?></div>
                            <?php endif; ?>

                            <?php if (!empty($venue_notes)) : ?>
                                <div class="tmv-small"><?php echo wp_kses_post(wpautop($venue_notes)); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Online info -->
                    <?php if ($has_online_fields && (!empty($online_platform) || !empty($online_url_display))) : ?>
                        <div class="tmv-se-card tmv-se-card--pad">
                            <div class="tmv-se-card-header">
                                Videoconference info
                            </div>
                            <div>
                                <?php if (!empty($online_url_display)) : ?>
                                    <span>
                                        <?php esc_html_e('The event will be available', 'tmv-event-manager'); ?>
                                    </span>
                                    <a class="tmv-bold"
                                        href="<?php echo esc_url($online_url_display); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer">
                                        <?php
                                        echo !empty($online_platform)
                                            ? esc_html('on ' . $online_platform)
                                            : esc_html__('here', 'tmv-event-manager');
                                        ?>
                                    </a>
                                <?php elseif (!empty($online_platform)) : ?>
                                    <span>
                                        <?php esc_html_e('The event will be available on', 'tmv-event-manager'); ?>
                                    </span>
                                    <span class="tmv-bold">
                                        <?php echo esc_html($online_platform); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Notes -->
                    <?php if (!empty($notes)) : ?>
                        <div class="tmv-se-card tmv-se-card--pad">
                            <div class="tmv-se-card-header">
                                Notes about the event
                            </div>
                            <div class="tmv-small">
                                <?php echo wp_kses_post(wpautop($notes)); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Contact e-mail -->
                    <?php if (!empty($contact_email)) : ?>
                        <div class="tmv-se-card tmv-se-card--contact">
                            <span class="tmv-bold">
                                <?php esc_html_e('Contact email', 'tmv-event-manager'); ?>
                            </span>
                            <a class="tmv-se-icon-link"
                                href="mailto:<?php echo esc_attr($contact_email); ?>"
                                aria-label="<?php echo esc_attr__('Send an email to the event contact', 'tmv-event-manager'); ?>"
                                title="<?php echo esc_attr__('Send an email to the event contact', 'tmv-event-manager'); ?>">
                                <span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
                            </a>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- Right column -->
                <div class="tmv-se-column-right">

                    <!-- Abstract -->
                    <?php if (!empty($abstract)) : ?>
                        <div><?php echo wp_kses_post(wpautop($abstract)); ?></div>
                    <?php endif; ?>

                    <!-- Research Areas -->
                    <?php if (!empty($research_areas)) : ?>
                        <div class="tmv-se-badge-wrapper">
                            <?php foreach ($research_areas as $research_area) : ?>
                                <span class="tmv-se-badge tmv-se-badge--area">
                                    <?php echo esc_html($research_area); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Speakers -->
                    <?php if (!empty($speakers)) : ?>
                        <h2>Speakers</h2>

                        <div class="tmv-se-speakers">
                            <?php foreach ($speakers as $speaker) : ?>
                                <?php $speaker_name = TMV_EM_Public_Templates::get_person_name($speaker); ?>

                                <div class="tmv-se-card tmv-se-person">
                                    <div class="tmv-se-person-content">
                                        <?php if (!empty($speaker_name)) : ?>
                                            <span class="tmv-bold">
                                                <?php echo esc_html($speaker_name); ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if (!empty($speaker['affiliation'])) : ?>
                                            <?php if (!empty($speaker_name)) : ?>
                                                <br>
                                            <?php endif; ?>

                                            <?php echo esc_html($speaker['affiliation']); ?>
                                        <?php endif; ?>
                                    </div>

                                    <?php TMV_EM_Public_Templates::render_person_links($speaker, $speaker_name); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

            <!-- Organizer block -->
            <div class="tmv-se-bottom">

                <!-- Organizing institutions -->
                <div>
                    <h3>Organized by</h3>
                    <span class="tmv-regular">
                        <?php echo !empty($institutions) ? esc_html(implode(' ⋅ ', $institutions)) : ''; ?>
                    </span>
                </div>

                <!-- Organizers -->
                <?php if (!empty($organizers)) : ?>
                    <div class="tmv-se-organizers">
                        <?php foreach ($organizers as $organizer) : ?>
                            <?php
                            if (TMV_EM_Public_Templates::is_empty_person($organizer)) {
                                continue;
                            }
                            
                            $organizer_name = TMV_EM_Public_Templates::get_person_name($organizer);
                            ?>

                            <div class="tmv-se-card tmv-se-person tmv-small">
                                <div class="tmv-se-person-content">
                                    <?php if (!empty($organizer_name)) : ?>
                                        <span class="tmv-bold">
                                            <?php echo esc_html($organizer_name); ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($organizer['affiliation'])) : ?>
                                        <?php if (!empty($organizer_name)) : ?>
                                            <br>
                                        <?php endif; ?>

                                        <?php echo esc_html($organizer['affiliation']); ?>
                                    <?php endif; ?>
                                </div>

                                <?php TMV_EM_Public_Templates::render_person_links($organizer, $organizer_name); ?>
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
