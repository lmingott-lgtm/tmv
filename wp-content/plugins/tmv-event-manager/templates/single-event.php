<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ================================
     TEMPLATE: SINGLE-EVENT PAGES
================================= -->

<?php
get_header();

if (have_posts()) :
	while (have_posts()) :
		the_post();

		$event = TMV_EM_Event_Data::get(get_the_ID());

		if (empty($event)) {
			continue;
		}

		/* Event Type (name and slug) */
		$event_type			= $event['event_types'][0]['name'] ?? '';
		$event_type_slug	= $event['event_types'][0]['slug'] ?? '';

		/* Relationship role of this event, derived from its Event Type */
		$is_single_event	= TMV_EM_Event_Relationships::is_single_event_type($event_type_slug);
		$is_container_event	= TMV_EM_Event_Relationships::is_container_event_type($event_type_slug);

		/* Container event (for single events) and contained events (for container events) */
		$container_event	= $is_single_event ? TMV_EM_Event_Relationships::get_public_container_reference((int) $event['id']) : [];
		$contained_events	= $is_container_event ? TMV_EM_Event_Data::get_published_contained_events((int) $event['id']) : [];

		/* NOTE: A published contained event stays hidden while its container is not published.
		   The reference above is empty in that case, so the container is looked up again here */
		$blocking_container_id	= $is_single_event ? TMV_EM_Event_Relationships::get_container_event_id((int) $event['id']) : 0;
		$container_holds_back	= $blocking_container_id > 0 && get_post_status($blocking_container_id) !== 'publish';

		$contained_events_by_date = TMV_EM_Event_Datetime::group_contained_events_by_date($contained_events);

		/* Institutions, Research Areas */
		$institutions	= wp_list_pluck($event['institutions'], 'name');
		$research_areas	= wp_list_pluck($event['research_areas'], 'name');

		/* Occurrences */
		$occurrences = is_array($event['occurrences'] ?? null) ? $event['occurrences'] : [];

		/* Venue fields */
		$has_venue_fields = $event['has_venue'];

		$venue_name_display	= $event['venue']['full_name'] ?? '';
		$venue_building		= $event['venue']['building'] ?? '';
		$venue_room			= $event['venue']['room'] ?? '';
		$venue_address		= $event['venue']['address'] ?? '';
		$venue_notes		= $event['venue']['notes'] ?? '';

		/* Videoconference fields */
		$has_online_fields = $event['has_online'];

		$online_platform	= $event['online']['platform'] ?? '';
		$online_url_display	= (string) ($event['online']['url'] ?? '');
		$online_notes		= $event['online']['notes'] ?? '';

		/* Speakers, Organizers */
		$speakers	= $event['speakers'] ?? [];
		$organizers	= $event['organizers'] ?? [];

		/* Abstract, Contact E-mail, General Notes */
		$abstract		= $event['abstract'] ?? '';
		$contact_email	= $event['contact_email'] ?? '';
		$notes			= $event['notes'] ?? '';

		/* Event ID */
		$event_id = (int) $event['id'];

		/* Event ownership, which enables the front-end edit shortcut */
		$user_owns_event = is_user_logged_in()
			&& current_user_can('edit_posts')
			&& (int) get_post_field('post_author', $event_id) === get_current_user_id();
		?>


		<main class="tmv-se-wrapper">

			<!------ EDITORIAL PREVIEW NOTICE ------>
			<?php if (!TMV_EM_Event_Types::event_is_publicly_accessible($event_id)) :?>
				<div class="tmv-notice tmv-notice--warning">
					<?php
					/* A published event held back by its container needs the reason spelled out: its status says otherwise */
					echo $container_holds_back && get_post_status($event_id) === 'publish'
						? esc_html__('Preview: this event is published, but it stays hidden from visitors until its container event is published too.', 'tmv-event-manager')
						: esc_html__('Preview: this event is not publicly visible.', 'tmv-event-manager');
					?>
				</div>
			<?php endif;?>

			<!------ HEADER: EVENT TITLE + EDIT BUTTON ------>
			<div class="tmv-se-header">

				<!---- EVENT TITLE ---->
				<h1><?php echo esc_html($event['title']);?></h1>

				<!---- EDIT BUTTON ---->
				<?php if ($user_owns_event) :?>
					<a
						class="tmv-se-header-action"
						href="<?php echo esc_url(TMV_EM_My_Events::get_edit_url($event_id));?>"
						aria-label="<?php esc_attr_e('Edit event', 'tmv-event-manager');?>"
						data-tooltip="<?php esc_attr_e('Edit', 'tmv-event-manager');?>"
					>
						<?php tmv_em_render_icon_edit(20);?>
					</a>
				<?php endif;?>

			</div>

			<!------ EVENT TYPE ------>
			<?php if ($event_type !== '') :?>
				<div class="tmv-badge tmv-badge--event-type">
					<?php echo esc_html($event_type);?>
				</div>
			<?php endif;?>

			<!------ CONTAINER EVENT ------>
			<?php if (!empty($container_event)) :?>
				<div class="tmv-wrapper tmv-wrapper--small tmv-se-container-event">
					<?php printf(
						/* translators: %s: link to the container event page */
						esc_html__('This event is part of %s', 'tmv-event-manager'),
						sprintf('<a href="%s">%s</a>', esc_url($container_event['url']), esc_html($container_event['title']))
					);?>
				</div>
			<?php endif;?>

			<!------ COLUMNS ------>
			<div class="tmv-se-columns">

				<!---- LEFT COLUMN ---->
				<div class="tmv-se-column-left">

					<!-- Occurrences -->
					<div class="tmv-occurrences">

						<?php foreach ($occurrences as $occurrence) :?>

							<?php
							/* Occurrence start/end datetime as read from database */
							$occurrence_start_raw	= (string) ($occurrence['start'] ?? '');
							$occurrence_end_raw		= (string) ($occurrence['end'] ?? '');

							if ($occurrence_start_raw === '' || $occurrence_end_raw === '') {
								continue;
							}

							/* Occurrence start/end datetime in front-end display */
							$occurrence_start	= TMV_EM_Event_Datetime::for_display($occurrence_start_raw);
							$occurrence_end		= TMV_EM_Event_Datetime::for_display($occurrence_end_raw);

							/* Separate dates and times */
							$occurrence_date_start	= $occurrence_start['date'] ?? '';
							$occurrence_date_end	= $occurrence_end['date'] ?? '';
							$occurrence_time_start	= $occurrence_start['time'] ?? '';
							$occurrence_time_end	= $occurrence_end['time'] ?? '';

							/* Multi-day and Specify Time checks */
							$occurrence_is_multi_day	= !empty($occurrence['is_multi_day']);
							$occurrence_has_time		= !empty($occurrence['has_time']);
							?>

							<!-- Single occurrence -->
							<div class="tmv-occurrence">

								<!-- Occurrence dates -->
								<?php if ($occurrence_date_start !== '') :?>
									<div class="tmv-heading-large">
										<?php echo esc_html(
											$occurrence_is_multi_day && $occurrence_date_end !== ''
											/* translators: 1: start date, 2: end date */
											? sprintf(__('%1$s to %2$s', 'tmv-event-manager'), $occurrence_date_start, $occurrence_date_end)
											: $occurrence_date_start
										);?>
									</div>
								<?php endif;?>

								<!-- Occurrence times -->
								<?php if ($occurrence_has_time) :?>
									<div class="tmv-heading">
										<?php echo esc_html(
											$occurrence_time_end !== '' && $occurrence_time_end !== $occurrence_time_start
											/* translators: 1: start time, 2: end time */
											? sprintf(__('from %1$s to %2$s', 'tmv-event-manager'), $occurrence_time_start, $occurrence_time_end)
											/* translators: %s: start time */
											: sprintf(__('from %s', 'tmv-event-manager'), $occurrence_time_start)
										);?>
									</div>
								<?php endif;?>

							</div>

						<?php endforeach;?>

					</div>

					<!-- Venue fields -->
					<?php if ($has_venue_fields && $venue_name_display !== '') :?>
						<div class="tmv-wrapper tmv-wrapper--small">

							<div class="tmv-wrapper-header tmv-wrapper-header--small">
								<?php esc_html_e('Venue', 'tmv-event-manager');?>
							</div>

							<!-- Venue name -->
							<div>
								<?php echo esc_html($venue_name_display);?>
							</div>

							<!-- Building -->
							<?php if ($venue_building !== '') :?>
								<div class="tmv-wrapper-header tmv-wrapper-header--small">
									<?php esc_html_e('Building', 'tmv-event-manager');?>
								</div>
								<div class="tmv-description">
									<?php echo esc_html($venue_building);?>
								</div>
							<?php endif;?>

							<!-- Room -->
							<?php if ($venue_room !== '') :?>
								<div class="tmv-wrapper-header tmv-wrapper-header--small">
									<?php esc_html_e('Room', 'tmv-event-manager');?>
								</div>
								<div class="tmv-description">
									<?php echo esc_html($venue_room);?>
								</div>
							<?php endif;?>

							<!-- Address -->
							<?php if ($venue_address !== '') :?>
								<div class="tmv-wrapper-header tmv-wrapper-header--small">
									<?php esc_html_e('Address', 'tmv-event-manager');?>
								</div>
								<div class="tmv-description">
									<?php echo esc_html($venue_address);?>
								</div>
							<?php endif;?>

							<!-- Venue notes -->
							<?php if ($venue_notes !== '') :?>
								<div class="tmv-wrapper-header tmv-wrapper-header--small">
									<?php esc_html_e('Notes', 'tmv-event-manager');?>
								</div>
								<div class="tmv-description tmv-text-small">
									<?php echo wp_kses_post(wpautop($venue_notes));?>
								</div>
							<?php endif;?>

						</div>
					<?php endif;?>

					<!-- Online fields -->
					<!-- NOTE: The owner sees the block even when the notes are its only content, so
					     that they can check what they entered -->
					<?php if ($has_online_fields && ($online_platform !== '' || $online_url_display !== '' || ($user_owns_event && $online_notes !== ''))) :?>
						<div class="tmv-wrapper tmv-wrapper--small">

							<div class="tmv-wrapper-header tmv-wrapper-header--small">
								<?php esc_html_e('Videoconference', 'tmv-event-manager');?>
							</div>

							<!-- Videoconference platform (+ URL) -->
							<div>

								<!-- Platform & URL / URL only -->
								<?php if ($online_url_display !== '') :?>
									<span class="tmv-description">
										<?php esc_html_e('The event will be available', 'tmv-event-manager');?>
									</span>
									<a
										class="tmv-highlight"
										href="<?php echo esc_url($online_url_display);?>"
										target="_blank"
										rel="noopener noreferrer"
									>
										<?php
										/* translators: %s: videoconference platform name */
										echo $online_platform !== ''
											? esc_html(sprintf(__('on %s', 'tmv-event-manager'), $online_platform))
											: esc_html__('here', 'tmv-event-manager');?>
									</a>

								<!-- Platform only -->
								<?php elseif ($online_platform !== '') :?>
									<span class="tmv-description">
										<?php esc_html_e('The event will be available on', 'tmv-event-manager');?>
									</span>
									<span class="tmv-highlight">
										<?php echo esc_html($online_platform);?>
									</span>
								<?php endif;?>

							</div>

							<!-- Videoconference notes -->
							<!-- NOTE: Never public. Shown to the event owner alone, so that they can
							     check what they entered without exposing access details -->
							<?php if ($user_owns_event && $online_notes !== '') :?>
								<div class="tmv-wrapper-header tmv-wrapper-header--small">
									<?php esc_html_e('Notes about the Videoconference', 'tmv-event-manager');?>
								</div>

								<div><?php echo wp_kses_post(wpautop($online_notes));?></div>

								<p class="tmv-description tmv-text-small">
									<?php esc_html_e('Visible to you only: these notes are not published.', 'tmv-event-manager');?>
								</p>
							<?php endif;?>

						</div>
					<?php endif;?>

					<!-- General notes about the event -->
					<?php if ($notes !== '') :?>
						<div class="tmv-wrapper tmv-wrapper--small">
							<div class="tmv-wrapper-header tmv-wrapper-header--small">
								<?php esc_html_e('Notes about the event', 'tmv-event-manager');?>
							</div>
							<div class="tmv-description tmv-text-small">
								<?php echo wp_kses_post(wpautop($notes));?>
							</div>
						</div>
					<?php endif;?>

					<!-- Contact E-mail -->
					<?php if ($contact_email !== '') :?>
						<div class="tmv-wrapper tmv-wrapper--small tmv-se-contact-email">
							<span class="tmv-highlight">
								<?php esc_html_e('Contact E-mail', 'tmv-event-manager');?>
							</span>
							<a
								class="tmv-icon"
								href="mailto:<?php echo esc_attr($contact_email);?>"
								aria-label="<?php esc_attr_e('Send an e-mail to the event contact', 'tmv-event-manager');?>"
								title="<?php esc_attr_e('Send an e-mail to the event contact', 'tmv-event-manager');?>"
							>
								<span
									class="dashicons dashicons-email-alt"
									aria-hidden="true"
								></span>
							</a>
						</div>
					<?php endif;?>

				</div>

				<!---- RIGHT COLUMN ---->
				<div class="tmv-se-column-right">

					<!-- Abstract -->
					<?php if ($abstract !== '') :?>
						<div class="tmv-description">
							<?php echo wp_kses_post(wpautop($abstract));?>
						</div>
					<?php endif;?>

					<!-- Research Areas -->
					<?php if (!empty($research_areas)) :?>
						<div class="tmv-badges">
							<?php foreach ($research_areas as $research_area) :?>
								<span class="tmv-badge tmv-badge--small tmv-badge--research-area">
									<?php echo esc_html($research_area);?>
								</span>
							<?php endforeach;?>
						</div>
					<?php endif;?>

					<!-- Speakers -->
					<?php if (!empty($speakers)) :?>
						<h3><?php esc_html_e('Speakers', 'tmv-event-manager');?></h3>

						<div class="tmv-se-speakers">
							<?php foreach ($speakers as $speaker) :?>

								<?php
								/* First and Last Name */
								$speaker_name = TMV_EM_Event_Data::get_person_name($speaker);

								/* In Trieste from/until, as stored on the speaker record */
								$presence_date_start	= $speaker['presence_date_start'] ?? '';
								$presence_date_end		= $speaker['presence_date_end'] ?? '';

								/* The same dates, reformatted for display */
								$presence_start_label	= '';
								$presence_end_label		= '';

								if ($presence_date_start !== '') {
									$start_date = DateTimeImmutable::createFromFormat('!Y-m-d', $presence_date_start);

									if ($start_date instanceof DateTimeImmutable) {
										$presence_start_label = $start_date->format('d/m/Y');
									}
								}

								if ($presence_date_end !== '') {
									$end_date = DateTimeImmutable::createFromFormat('!Y-m-d', $presence_date_end);

									if ($end_date instanceof DateTimeImmutable) {
										$presence_end_label = $end_date->format('d/m/Y');
									}
								}

								/* One-line presence label, built from whichever dates are available */
								$speaker_presence = '';

								if ($presence_start_label !== '' && $presence_end_label !== '') {
									/* translators: 1: "in Trieste from" date, 2: "in Trieste until" date */
									$speaker_presence = sprintf(__('In Trieste from %1$s until %2$s', 'tmv-event-manager'), $presence_start_label, $presence_end_label);

								} elseif ($presence_start_label !== '') {
									/* translators: %s: "in Trieste from" date */
									$speaker_presence = sprintf(__('In Trieste from %s', 'tmv-event-manager'), $presence_start_label);

								} elseif ($presence_end_label !== '') {
									/* translators: %s: "in Trieste until" date */
									$speaker_presence = sprintf(__('In Trieste until %s', 'tmv-event-manager'), $presence_end_label);
								}
								?>

								<!-- Speaker block -->
								<div class="tmv-wrapper tmv-wrapper--small tmv-se-speaker">

									<div class="tmv-se-speaker-content">

										<!-- Full Name -->
										<?php if ($speaker_name !== '') :?>
											<span class="tmv-highlight">
												<?php echo esc_html($speaker_name);?>
											</span>
										<?php endif;?>

										<!-- Affiliation -->
										<?php if (!empty($speaker['affiliation'])) :?>
											<br>
											<span class="tmv-description">
												<?php echo esc_html($speaker['affiliation']);?>
											</span>
										<?php endif;?>

									</div>

									<!-- E-mail and Website -->
									<?php tmv_em_render_person_links($speaker, $speaker_name);?>

									<!-- Presence dates -->
									<?php if ($speaker_presence !== '') :?>
										<span class="tmv-description tmv-text-small">
											<?php echo esc_html($speaker_presence);?>
										</span>
									<?php endif;?>

								</div>

							<?php endforeach;?>
						</div>
					<?php endif;?>

				</div>
			</div>

			<!------ CONTAINED EVENTS ------>
			<?php if (!empty($contained_events)) :?>
				<h3><?php esc_html_e('Events', 'tmv-event-manager');?></h3>

				<!---- CONTAINED EVENTS LIST ---->
				<div class="tmv-wrapper tmv-wrapper--small">
					<?php foreach ($contained_events_by_date as $contained_date_key => $date_events) :?>

						<?php
						/* Day heading, formatted from the "Y-m-d" grouping key */
						$contained_date_object	= DateTimeImmutable::createFromFormat('!Y-m-d', $contained_date_key);
						$contained_date_label	= $contained_date_object ? wp_date('l, j F Y', $contained_date_object->getTimestamp()) : $contained_date_key;
						?>

						<!-- Day -->
						<div class="tmv-wrapper-header">
							<?php echo esc_html($contained_date_label);?>
						</div>

						<!-- Event list -->
						<div class="tmv-contained-events">
							<?php foreach ($date_events as $contained_event_item) :?>

								<?php
								/* Contained event and the occurrence falling on this day */
								$contained_event		= $contained_event_item['event'] ?? [];
								$contained_occurrence	= $contained_event_item['occurrence'] ?? [];

								if (empty($contained_event) || empty($contained_occurrence)) {
									continue;
								}

								/* Contained occurrence start/end datetime as read from database */
								$contained_start_raw	= (string) ($contained_occurrence['start'] ?? '');
								$contained_end_raw		= (string) ($contained_occurrence['end'] ?? '');

								/* Contained occurrence start/end datetime in front-end display */
								$contained_start	= TMV_EM_Event_Datetime::for_display($contained_start_raw);
								$contained_end		= TMV_EM_Event_Datetime::for_display($contained_end_raw);

								/* Separate start/end times from the rest */
								$contained_time_start	= $contained_start['time'] ?? '';
								$contained_time_end		= $contained_end['time'] ?? '';

								$contained_has_time = !empty($contained_occurrence['has_time']);

								/* Position of this day within the contained occurrence */
								$is_first_day	= !empty($contained_event_item['is_first_day']);
								$is_last_day	= !empty($contained_event_item['is_last_day']);

								/* Time label, whose wording depends on that position */
								$contained_time_label = '';

								if ($contained_has_time) {

									/* The contained event starts and ends today */
									if ($is_first_day && $is_last_day) {
										$contained_time_label = $contained_time_start;

										if ($contained_time_end !== '' && $contained_time_end !== $contained_time_start) {
											$contained_time_label .= '–' . $contained_time_end;
										}

									/* The contained event starts today and ends in a subsequent day */
									} elseif ($is_first_day) {
										/* translators: %s: start time */
										$contained_time_label = sprintf(__('from %s', 'tmv-event-manager'), $contained_time_start);

									/* The contained event started in a previous day and ends today */
									} elseif ($is_last_day) {
										/* translators: %s: end time */
										$contained_time_label = sprintf(__('until %s', 'tmv-event-manager'), $contained_time_end);
									}
								}

								/* Contained Event Type, Format, and Venue */
								$contained_event_type	= $contained_event['event_types'][0]['name'] ?? '';
								$contained_format		= $contained_event['format'][0]['name'] ?? '';
								$contained_venue		= !empty($contained_event['has_venue']) ? ($contained_event['venue']['full_name'] ?? '') : '';
								?>

								<!-- Event -->
								<article class="tmv-contained-event">

									<!-- Start/End time -->
									<div class="tmv-highlight">
										<?php echo esc_html($contained_time_label);?>
									</div>

									<!-- Event title, type, format, venue -->
									<div class="tmv-contained-event-content">

										<!-- Event title -->
										<div class="tmv-heading-large">
											<?php echo esc_html($contained_event['title']);?>
										</div>

										<!-- Event Type -->
										<?php if ($contained_event_type !== '') :?>
											<div class="tmv-badge tmv-badge--small tmv-badge--event-type">
												<?php echo esc_html($contained_event_type);?>
											</div>
										<?php endif;?>

										<!-- Format and venue -->
										<?php if ($contained_format !== '' || $contained_venue !== '') :?>
											<div class="tmv-wrapper-badge-text">

												<!-- Format -->
												<?php if ($contained_format !== '') :?>
													<span class="tmv-badge tmv-badge--small tmv-badge--format">
														<?php echo esc_html($contained_format);?>
													</span>
												<?php endif;?>

												<!-- Venue -->
												<?php if ($contained_venue !== '') :?>
													<span class="tmv-description">
														<?php echo esc_html($contained_venue);?>
													</span>
												<?php endif;?>

											</div>
										<?php endif;?>

										<!-- Button -->
										<div class="tmv-contained-event-button">
											<a
												class="tmv-button tmv-button--small tmv-button--view"
												href="<?php echo esc_url($contained_event['url']);?>"
												aria-label="<?php esc_attr_e('View event', 'tmv-event-manager');?>"
												data-tooltip="<?php esc_attr_e('View', 'tmv-event-manager');?>"
											></a>
										</div>

									</div>
								</article>

							<?php endforeach;?>
						</div>

					<?php endforeach;?>

				</div>
			<?php endif;?>

			<!------ ORGANIZATION BLOCK ------>
			<h3><?php esc_html_e('Organized by', 'tmv-event-manager');?></h3>

			<!-- Organizing Institutions -->
			<span>
				<?php echo !empty($institutions) ? esc_html(implode(' ⋅ ', $institutions)) : '';?>
			</span>

			<!-- Organizers -->
			<?php if (!empty($organizers)) :?>
				<div class="tmv-se-organizers">
					<?php foreach ($organizers as $organizer) :?>

						<?php $organizer_name = TMV_EM_Event_Data::get_person_name($organizer);?>

						<!-- Organizer block -->
						<div class="tmv-wrapper tmv-wrapper--small tmv-se-organizer">

							<div class="tmv-se-organizer-content">

								<!-- Full Name -->
								<?php if ($organizer_name !== '') :?>
									<span class="tmv-highlight tmv-text-small">
										<?php echo esc_html($organizer_name);?>
									</span>
								<?php endif;?>

								<!-- Affiliation -->
								<?php if (!empty($organizer['affiliation'])) :?>
									<br>
									<span class="tmv-description tmv-text-small">
										<?php echo esc_html($organizer['affiliation']);?>
									</span>
								<?php endif;?>

							</div>

							<!-- E-mail and Website -->
							<?php tmv_em_render_person_links($organizer, $organizer_name);?>

						</div>

					<?php endforeach;?>
				</div>
			<?php endif;?>

		</main>

	<?php endwhile;
endif;

get_footer();
