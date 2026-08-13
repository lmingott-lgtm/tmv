<?php
if (!defined('ABSPATH')) {
	exit;
}

require_once TMV_EM_PATH . 'templates/person-links.php';
?>

<!-- ==============================
   TEMPLATE: SINGLE-EVENT PAGES
=============================== -->

<?php
get_header();

if (have_posts()) :
	while (have_posts()) :
		the_post();

		$event = TMV_EM_Event_Data::get(get_the_ID());

		if (empty($event)) {
			continue;
		}

		$event_type = $event['event_types'][0]['name'] ?? '';
		$event_type_slug = $event['event_types'][0]['slug'] ?? '';

		$is_single_event = TMV_EM_Event_Relationships::is_single_event_type($event_type_slug);
		$is_container_event = TMV_EM_Event_Relationships::is_container_event_type($event_type_slug);

		$container_event = $is_single_event ? TMV_EM_Public_Templates::get_public_container_event((int) $event['id']) : [];
		$contained_events = $is_container_event ? TMV_EM_Public_Templates::get_public_contained_events( (int) $event['id']) : [];

		/* NOTE: This day-by-day expansion mirrors groupContainedEventsByDate() in assets/js/event-modal.js.
		   Any change to the grouping, ordering, or first/last-day rules must be applied to both */
		$contained_events_by_date = [];

		foreach ($contained_events as $contained_event) {
			$contained_occurrences = is_array($contained_event['occurrences'] ?? null) ? $contained_event['occurrences'] : [];

			foreach ($contained_occurrences as $contained_occurrence) {
				$start_raw = (string) ($contained_occurrence['start'] ?? '');
				$end_raw   = (string) ($contained_occurrence['end'] ?? '');

				if ($start_raw === '') {
					continue;
				}

				$first_date_key = TMV_EM_Event_Datetime::utc_to_local($start_raw, 'Y-m-d');
				$last_date_key  = $end_raw !== '' ? TMV_EM_Event_Datetime::utc_to_local($end_raw, 'Y-m-d') : $first_date_key;

				if ($first_date_key === '') {
					continue;
				}

				if ($last_date_key === '' || $last_date_key < $first_date_key) {
					$last_date_key = $first_date_key;
				}

				$current_date = DateTimeImmutable::createFromFormat('!Y-m-d', $first_date_key);
				$last_date    = DateTimeImmutable::createFromFormat('!Y-m-d', $last_date_key);

				if (!$current_date instanceof DateTimeImmutable || !$last_date instanceof DateTimeImmutable) {
					continue;
				}

				$total_days = (int) $current_date->diff($last_date)->days + 1;
				$day_number = 0;

				/* One row per day covered by the occurrence */
				while ($current_date <= $last_date && $day_number < 366) {
					$day_number++;

					$date_key = $current_date->format('Y-m-d');

					$contained_events_by_date[$date_key][] = [
						'event'        => $contained_event,
						'occurrence'   => $contained_occurrence,
						'is_first_day' => $day_number === 1,
						'is_last_day'  => $day_number === $total_days,
						'sort_key'     => $day_number === 1 ? $start_raw : $date_key . ' 00:00:00',
					];

					$current_date = $current_date->modify('+1 day');
				}
			}
		}

		/* Order the events of each day chronologically */
		foreach ($contained_events_by_date as $date_key => $date_events) {
			usort($date_events, static function (array $first, array $second): int {
				return strcmp((string) $first['sort_key'], (string) $second['sort_key']);
			});

			$contained_events_by_date[$date_key] = $date_events;
		}

		ksort($contained_events_by_date);

		$institutions      = wp_list_pluck($event['institutions'], 'name');
		$research_areas    = wp_list_pluck($event['research_areas'], 'name');
		$event_occurrences = is_array($event['occurrences'] ?? null) ? $event['occurrences'] : [];

		$has_venue_fields  = $event['has_venue'];
		$has_online_fields = $event['has_online'];

		$venue_name_display = $event['venue']['full_name'] ?? '';
		$venue_building     = $event['venue']['building'] ?? '';
		$venue_room         = $event['venue']['room'] ?? '';
		$venue_address      = $event['venue']['address'] ?? '';
		$venue_notes        = $event['venue']['notes'] ?? '';

		$online_platform = $event['online']['platform'] ?? '';

		$online_url_display = (string) ($event['online']['url'] ?? '');

		$abstract      = $event['abstract'] ?? '';
		$notes         = $event['notes'] ?? '';
		$contact_email = $event['contact_email'] ?? '';
		$speakers      = $event['speakers'] ?? [];
		$organizers    = $event['organizers'] ?? [];

		$event_id = (int) $event['id'];

		$user_owns_event = is_user_logged_in()
			&& current_user_can('edit_posts')
			&& (int) get_post_field('post_author', $event_id) === get_current_user_id();
		?>

		<main class="tmv-se-wrapper">

			<!------ EDITORIAL PREVIEW NOTICE ------>
			<?php if (TMV_EM_Public_Templates::event_is_preview_only((int) $event['id'])) :?>
				<div class="tmv-notice tmv-notice--warning">
					<?php esc_html_e('Preview: this event is not publicly visible.', 'tmv-event-manager');?>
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
						aria-label="<?php echo esc_attr__('Edit event', 'tmv-event-manager');?>"
						data-tooltip="<?php echo esc_attr__('Edit', 'tmv-event-manager');?>"
					>
						<svg
							aria-hidden="true"
							viewBox="0 0 24 24"
							width="20"
							height="20"
						>
							<path
								d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"
							></path>
							<path
								d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"
							></path>
						</svg>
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
					<?php esc_html_e('This event is part of ', 'tmv-event-manager');?>
					<a href="<?php echo esc_url($container_event['url']);?>">
						<?php echo esc_html($container_event['title']);?>
					</a>
				</div>
			<?php endif;?>

			<!------ COLUMNS ------>
			<div class="tmv-se-columns">

				<!---- LEFT COLUMN ---->
				<div class="tmv-se-column-left">

					<!-- Occurrences -->
					<div class="tmv-occurrences">
		
						<?php foreach ($event_occurrences as $event_occurrence) :?>
							<?php
							$occurrence_start_raw = (string) ($event_occurrence['start'] ?? '');
							$occurrence_end_raw   = (string) ($event_occurrence['end'] ?? '');
					
							if ($occurrence_start_raw === '' || $occurrence_end_raw === '') {
								continue;
							}
					
							$occurrence_start = TMV_EM_Event_Datetime::for_display($occurrence_start_raw);
							$occurrence_end   = TMV_EM_Event_Datetime::for_display($occurrence_end_raw);
					
							$occurrence_date_start = $occurrence_start['date'] ?? '';
							$occurrence_date_end   = $occurrence_end['date'] ?? '';
							$occurrence_time_start = $occurrence_start['time'] ?? '';
							$occurrence_time_end   = $occurrence_end['time'] ?? '';
					
							$occurrence_is_multi_day = TMV_EM_Event_Datetime::is_multi_day($occurrence_start_raw, $occurrence_end_raw);
							$occurrence_has_time = TMV_EM_Event_Datetime::has_time($occurrence_start_raw, $occurrence_end_raw);
							?>

							<!-- Single occurrence -->
							<div class="tmv-occurrence">

								<!-- Occurrence dates -->
								<?php if ($occurrence_date_start !== '') :?>
									<div class="tmv-heading-large">
										<?php echo esc_html($occurrence_date_start);
										if ($occurrence_is_multi_day && $occurrence_date_end !== '') {
											echo esc_html(sprintf(__(' to %s', 'tmv-event-manager'), $occurrence_date_end));
										}?>
									</div>
								<?php endif;?>

								<!-- Occurrence times -->
								<?php if ($occurrence_has_time) :?>
									<div class="tmv-heading">
										<?php echo esc_html(sprintf(__('from %s', 'tmv-event-manager'), $occurrence_time_start));
										if ($occurrence_time_end !== '' && $occurrence_time_end !== $occurrence_time_start) {
											echo esc_html(sprintf(__(' to %s', 'tmv-event-manager'), $occurrence_time_end));
										}?>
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

							<!-- Venue notes  -->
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
					<?php if ($has_online_fields && ($online_platform !== '' || $online_url_display !== '')) :?>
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
										<?php echo $online_platform !== ''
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
								aria-label="<?php echo esc_attr__('Send an e-mail to the event contact', 'tmv-event-manager');?>"
								title="<?php echo esc_attr__('Send an e-mail to the event contact', 'tmv-event-manager');?>"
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
					<?php if (!empty($speakers)) : ?>
						<h3><?php esc_html_e('Speakers', 'tmv-event-manager');?></h3>
						<div class="tmv-se-speakers">
							<?php foreach ($speakers as $speaker) :
								$speaker_name = TMV_EM_Event_Data::get_person_name($speaker);
			
								$presence_date_start = $speaker['presence_date_start'] ?? '';
								$presence_date_end   = $speaker['presence_date_end'] ?? '';
								
								$presence_start_label = '';
								$presence_end_label   = '';
								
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
								
								$speaker_presence = '';
								
								if ($presence_start_label !== '' && $presence_end_label !== '') {
									$speaker_presence = sprintf(__('In Trieste from %1$s until %2$s', 'tmv-event-manager'), $presence_start_label, $presence_end_label);
									
								} elseif ($presence_start_label !== '') {
									$speaker_presence = sprintf(__('In Trieste from %s', 'tmv-event-manager'), $presence_start_label);
									
								} elseif ($presence_end_label !== '') {
									$speaker_presence = sprintf(__('In Trieste until %s', 'tmv-event-manager'), $presence_end_label);
								}?>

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
			<?php if (!empty($contained_events)) : ?>
				<h3><?php esc_html_e('Events', 'tmv-event-manager');?></h3>

				<!---- CONTAINED EVENTS LIST ---->
				<div class="tmv-wrapper tmv-wrapper--small">
					<?php foreach ($contained_events_by_date as $contained_date_key => $date_events) :
						$contained_date_object = DateTimeImmutable::createFromFormat('!Y-m-d',$contained_date_key);
						$contained_date_label = $contained_date_object ? wp_date('l, j F Y', $contained_date_object->getTimestamp()) : $contained_date_key;?>

						<!-- Day -->
						<div class="tmv-wrapper-header">
							<?php echo esc_html($contained_date_label);?>
						</div>

						<!-- Event list -->
						<div class="tmv-contained-events">
							<?php foreach ($date_events as $contained_event_item) :
								$contained_event = $contained_event_item['event'] ?? [];
								$contained_occurrence = $contained_event_item['occurrence'] ?? [];
								
								if (empty($contained_event) || empty($contained_occurrence)) {
									continue;
								}

								$contained_start_raw = (string) ($contained_occurrence['start'] ?? '');
								$contained_end_raw = (string) ($contained_occurrence['end'] ?? '');
								
								$contained_start = TMV_EM_Event_Datetime::for_display($contained_start_raw);
								$contained_end = TMV_EM_Event_Datetime::for_display($contained_end_raw);
								
								$contained_time_start = $contained_start['time'] ?? '';
								$contained_time_end = $contained_end['time'] ?? '';

								$contained_has_time = TMV_EM_Event_Datetime::has_time($contained_start_raw, $contained_end_raw);

								$is_first_day = !empty($contained_event_item['is_first_day']);
								$is_last_day  = !empty($contained_event_item['is_last_day']);

								$contained_time_label = '';

								if ($contained_has_time) {
									if ($is_first_day && $is_last_day) {
										$contained_time_label = $contained_time_start;

										if ($contained_time_end !== '' && $contained_time_end !== $contained_time_start) {
											$contained_time_label .= '–' . $contained_time_end;
										}

									} elseif ($is_first_day) {
										$contained_time_label = sprintf(__('from %s', 'tmv-event-manager'), $contained_time_start);

									} elseif ($is_last_day) {
										$contained_time_label = sprintf(__('until %s', 'tmv-event-manager'), $contained_time_end);
									}
								}
						
								$contained_event_type = $contained_event['event_types'][0]['name'] ?? '';
								$contained_format = $contained_event['format'][0]['name'] ?? '';
								$contained_venue = !empty($contained_event['has_venue']) ? ($contained_event['venue']['full_name'] ?? '') : '';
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
												<?php echo esc_html($contained_event_type); ?>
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
					<?php foreach ($organizers as $organizer) :
						$organizer_name = TMV_EM_Event_Data::get_person_name($organizer);?>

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

							<?php tmv_em_render_person_links($organizer, $organizer_name);?>
				
						</div>

					<?php endforeach;?>
				</div>
			<?php endif;?>
			
		</main>

	<?php endwhile;
endif;

get_footer();
