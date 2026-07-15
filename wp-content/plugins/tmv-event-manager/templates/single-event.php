<?php

get_header();

if (have_posts()) :
	while (have_posts()) :
		the_post();

		$event = TMV_EM_Event_Data::get(
			get_the_ID()
		);

		if (empty($event)) {
			continue;
		}

		$event_type = $event['event_types'][0]['name'] ?? '';

		$event_type_slug =
			$event['event_types'][0]['slug'] ?? '';

		$is_single_event =
			TMV_EM_Event_Relationships::is_single_event_type(
				$event_type_slug
			);

		$is_container_event =
			TMV_EM_Event_Relationships::is_container_event_type(
				$event_type_slug
			);

		$container_event = $is_single_event
			? TMV_EM_Public_Templates::get_public_container_event(
				(int) $event['id']
			)
			: [];

		$contained_events = $is_container_event
			? TMV_EM_Public_Templates::get_public_contained_events(
				(int) $event['id']
			)
			: [];

		$contained_events_by_date = [];
		
		foreach ($contained_events as $contained_event) {
			$contained_occurrences =
				is_array(
					$contained_event['occurrences']
						?? null
				)
					? $contained_event['occurrences']
					: [];
		
			foreach (
				$contained_occurrences
				as $contained_occurrence
			) {
				$start_raw = (string) (
					$contained_occurrence['start']
						?? ''
				);
		
				if ($start_raw === '') {
					continue;
				}
		
				$date_key =
					TMV_EM_Event_Datetime::utc_to_local(
						$start_raw,
						'Y-m-d'
					);
		
				if ($date_key === '') {
					continue;
				}
		
				$contained_events_by_date[
					$date_key
				][] = [
					'event' => $contained_event,
					'occurrence' => $contained_occurrence,
				];
			}
		}
		
		ksort($contained_events_by_date);

		$institutions = wp_list_pluck(
			$event['institutions'],
			'name'
		);

		$research_areas = wp_list_pluck(
			$event['research_areas'],
			'name'
		);

		$event_occurrences = is_array(
			$event['occurrences'] ?? null
		)
			? $event['occurrences']
			: [];

		$has_venue_fields = $event['has_venue'];
		$has_online_fields = $event['has_online'];

		$venue_name_display = $event['venue']['full_name'];
		$venue_building     = $event['venue']['building'];
		$venue_room         = $event['venue']['room'];
		$venue_address      = $event['venue']['address'];
		$venue_notes        = $event['venue']['notes'];

		$online_platform = $event['online']['platform'];

		$online_url_display =
			TMV_EM_Public_Templates::normalize_url(
				$event['online']['url']
			);

		$abstract      = $event['abstract'];
		$notes         = $event['notes'];
		$contact_email = $event['contact_email'];
		$speakers      = $event['speakers'];
		$organizers    = $event['organizers'];
		?>

		<main class="tmv-se-wrapper">

			<h1>
				<?php echo esc_html($event['title']); ?>
			</h1>

			<?php if ($event_type !== '') : ?>
				<div class="tmv-se-badge tmv-se-badge--type">
					<?php echo esc_html($event_type); ?>
				</div>
			<?php endif; ?>

			<?php if (!empty($container_event)) : ?>

				<div class="tmv-se-container-reference">

					<?php
					esc_html_e(
						'This event is part of ',
						'tmv-event-manager'
					);
					?>

					<a
						href="<?php
						echo esc_url(
							$container_event['url']
						);
						?>"
					>
						<?php
						echo esc_html(
							$container_event['title']
						);
						?>
					</a>

				</div>

			<?php endif; ?>

			<div class="tmv-se-columns">

				<div class="tmv-se-column-left">

					<div class="tmv-se-datetime">
					
						<?php foreach (
							$event_occurrences as $event_occurrence
						) : ?>
					
							<?php
							$occurrence_start_raw = (string) (
								$event_occurrence['start'] ?? ''
							);
					
							$occurrence_end_raw = (string) (
								$event_occurrence['end'] ?? ''
							);
					
							if (
								$occurrence_start_raw === ''
								|| $occurrence_end_raw === ''
							) {
								continue;
							}
					
							$occurrence_start =
								TMV_EM_Event_Datetime::for_display(
									$occurrence_start_raw
								);
					
							$occurrence_end =
								TMV_EM_Event_Datetime::for_display(
									$occurrence_end_raw
								);
					
							$occurrence_date_start =
								$occurrence_start['date'] ?? '';
					
							$occurrence_date_end =
								$occurrence_end['date'] ?? '';
					
							$occurrence_time_start =
								$occurrence_start['time'] ?? '';
					
							$occurrence_time_end =
								$occurrence_end['time'] ?? '';
					
							$occurrence_is_multi_day =
								TMV_EM_Event_Datetime::is_multi_day(
									$occurrence_start_raw,
									$occurrence_end_raw
								);
					
							$occurrence_has_time =
								TMV_EM_Event_Datetime::has_time(
									$occurrence_start_raw,
									$occurrence_end_raw
								);
							?>
					
							<div class="tmv-se-datetime-occurrence">
					
								<div class="tmv-se-date">
					
									<?php if (
										$occurrence_date_start !== ''
									) : ?>
					
										<span class="tmv-se-date-start">
											<?php
											echo esc_html(
												$occurrence_date_start
											);
											?>
										</span>
					
									<?php endif; ?>
					
									<?php if (
										$occurrence_is_multi_day
										&& $occurrence_date_end !== ''
									) : ?>
					
										<span class="tmv-se-date-end">
											<?php
											echo esc_html(
												' to '
												. $occurrence_date_end
											);
											?>
										</span>
					
									<?php endif; ?>
					
								</div>
					
								<?php if ($occurrence_has_time) : ?>
					
									<div class="tmv-se-time">
										<?php
										echo esc_html(
											'from '
											. $occurrence_time_start
										);
					
										if (
											$occurrence_time_end !== ''
											&& $occurrence_time_end
												!== $occurrence_time_start
										) {
											echo esc_html(
												' to '
												. $occurrence_time_end
											);
										}
										?>
									</div>
					
								<?php endif; ?>
					
							</div>
					
						<?php endforeach; ?>
					
					</div>

					<?php
					if (
						$has_venue_fields
						&& $venue_name_display !== ''
					) :
						?>

						<div class="tmv-se-card tmv-se-card--pad">

							<div class="tmv-se-card-header">
								Venue info
							</div>

							<div class="tmv-bold">
								<?php
								echo esc_html(
									$venue_name_display
								);
								?>
							</div>

							<?php if ($venue_building !== '') : ?>
								<div class="tmv-se-card-label">
									Building
								</div>

								<div>
									<?php
									echo esc_html(
										$venue_building
									);
									?>
								</div>
							<?php endif; ?>

							<?php if ($venue_room !== '') : ?>
								<div class="tmv-se-card-label">
									Room
								</div>

								<div>
									<?php
									echo esc_html($venue_room);
									?>
								</div>
							<?php endif; ?>

							<?php if ($venue_address !== '') : ?>
								<div class="tmv-se-card-label">
									Address
								</div>

								<div>
									<?php
									echo esc_html(
										$venue_address
									);
									?>
								</div>
							<?php endif; ?>

							<?php if ($venue_notes !== '') : ?>
								<div class="tmv-small">
									<?php
									echo wp_kses_post(
										wpautop($venue_notes)
									);
									?>
								</div>
							<?php endif; ?>

						</div>

					<?php endif; ?>

					<?php
					if (
						$has_online_fields
						&& (
							$online_platform !== ''
							|| $online_url_display !== ''
						)
					) :
						?>

						<div class="tmv-se-card tmv-se-card--pad">

							<div class="tmv-se-card-header">
								Videoconference info
							</div>

							<div>

								<?php
								if ($online_url_display !== '') :
									?>

									<span>
										<?php
										esc_html_e(
											'The event will be available',
											'tmv-event-manager'
										);
										?>
									</span>

									<a
										class="tmv-bold"
										href="<?php
										echo esc_url(
											$online_url_display
										);
										?>"
										target="_blank"
										rel="noopener noreferrer"
									>
										<?php
										echo $online_platform !== ''
											? esc_html(
												'on '
												. $online_platform
											)
											: esc_html__(
												'here',
												'tmv-event-manager'
											);
										?>
									</a>

								<?php elseif ($online_platform !== '') : ?>

									<span>
										<?php
										esc_html_e(
											'The event will be available on',
											'tmv-event-manager'
										);
										?>
									</span>

									<span class="tmv-bold">
										<?php
										echo esc_html(
											$online_platform
										);
										?>
									</span>

								<?php endif; ?>

							</div>

						</div>

					<?php endif; ?>

					<?php if ($notes !== '') : ?>

						<div class="tmv-se-card tmv-se-card--pad">

							<div class="tmv-se-card-header">
								Notes about the event
							</div>

							<div class="tmv-small">
								<?php
								echo wp_kses_post(
									wpautop($notes)
								);
								?>
							</div>

						</div>

					<?php endif; ?>

					<?php if ($contact_email !== '') : ?>

						<div class="tmv-se-card tmv-se-card--contact">

							<span class="tmv-bold">
								<?php
								esc_html_e(
									'Contact email',
									'tmv-event-manager'
								);
								?>
							</span>

							<a
								class="tmv-se-icon-link"
								href="mailto:<?php
								echo esc_attr(
									$contact_email
								);
								?>"
								aria-label="<?php
								echo esc_attr__(
									'Send an email to the event contact',
									'tmv-event-manager'
								);
								?>"
								title="<?php
								echo esc_attr__(
									'Send an email to the event contact',
									'tmv-event-manager'
								);
								?>"
							>
								<span
									class="dashicons dashicons-email-alt"
									aria-hidden="true"
								></span>
							</a>

						</div>

					<?php endif; ?>

				</div>

				<div class="tmv-se-column-right">

					<?php if ($abstract !== '') : ?>
						<div>
							<?php
							echo wp_kses_post(
								wpautop($abstract)
							);
							?>
						</div>
					<?php endif; ?>

					<?php if (!empty($research_areas)) : ?>

						<div class="tmv-se-badge-wrapper">

							<?php
							foreach (
								$research_areas as $research_area
							) :
								?>

								<span class="tmv-se-badge tmv-se-badge--area">
									<?php
									echo esc_html(
										$research_area
									);
									?>
								</span>

							<?php endforeach; ?>

						</div>

					<?php endif; ?>

					<?php if (!empty($speakers)) : ?>

						<h2>Speakers</h2>

						<div class="tmv-se-speakers">

							<?php foreach ($speakers as $speaker) : ?>

								<?php
								$speaker_name =
									TMV_EM_Event_Data::get_person_name(
										$speaker
									);
								
								$presence_parts = [];
								
								$presence_date_start =
									$speaker['presence_date_start'] ?? '';
								
								$presence_date_end =
									$speaker['presence_date_end'] ?? '';
								
								if ($presence_date_start !== '') {
									$start_date = DateTimeImmutable::createFromFormat(
										'!Y-m-d',
										$presence_date_start
									);
								
									if ($start_date) {
										$presence_parts[] =
											'from ' . $start_date->format('d/m/Y');
									}
								}
								
								if ($presence_date_end !== '') {
									$end_date = DateTimeImmutable::createFromFormat(
										'!Y-m-d',
										$presence_date_end
									);
								
									if ($end_date) {
										$presence_parts[] =
											'until ' . $end_date->format('d/m/Y');
									}
								}
								
								$speaker_presence = !empty($presence_parts)
									? 'In Trieste ' . implode(' ', $presence_parts)
									: '';
								?>

								<div class="tmv-se-card tmv-se-person">

									<div class="tmv-se-person-content">

										<?php if ($speaker_name !== '') : ?>
											<span class="tmv-bold">
												<?php
												echo esc_html(
													$speaker_name
												);
												?>
											</span>
										<?php endif; ?>

										<?php
										if (
											!empty(
												$speaker['affiliation']
											)
										) :
											?>

											<?php
											if ($speaker_name !== '') :
												?>
												<br>
											<?php endif; ?>

											<?php
											echo esc_html(
												$speaker['affiliation']
											);
											?>

										<?php endif; ?>

										<?php if ($speaker_presence !== '') : ?>

											<br>
										
											<span class="tmv-small">
												<?php
												echo esc_html(
													$speaker_presence
												);
												?>
											</span>
										
										<?php endif; ?>

									</div>

									<?php
									TMV_EM_Public_Templates::render_person_links(
										$speaker,
										$speaker_name
									);
									?>

								</div>

							<?php endforeach; ?>

						</div>

					<?php endif; ?>

				</div>

			</div>

			<?php if (!empty($contained_events)) : ?>

				<div class="tmv-se-bottom">

					<section class="tmv-se-contained-events">
	
						<h3>
							<?php
							esc_html_e(
								'Events',
								'tmv-event-manager'
							);
							?>
						</h3>
	
						<div class="tmv-se-contained-events-list">
	
							<?php foreach (
								$contained_events_by_date
								as $contained_date_key => $date_events
							) : ?>
							
								<?php
								$contained_date_object =
									DateTimeImmutable::createFromFormat(
										'!Y-m-d',
										$contained_date_key
									);
							
								$contained_date_label = $contained_date_object
									? wp_date(
										'l, j F Y',
										$contained_date_object->getTimestamp()
									)
									: $contained_date_key;
								?>
							
								<section class="tmv-se-contained-day">
							
									<div class="tmv-se-contained-day-title">
										<?php
										echo esc_html($contained_date_label);
										?>
									</div>
							
									<div class="tmv-se-contained-day-events">
							
										<?php foreach ($date_events as $contained_event_item) :
											$contained_event =
												$contained_event_item['event'] ?? [];
											
											$contained_occurrence =
												$contained_event_item['occurrence'] ?? [];
											
											if (
												empty($contained_event)
												|| empty($contained_occurrence)
											) {
												continue;
											}

											$contained_start_raw = (string) (
												$contained_occurrence['start'] ?? ''
											);
											
											$contained_end_raw = (string) (
												$contained_occurrence['end'] ?? ''
											);
											
											$contained_start =
												TMV_EM_Event_Datetime::for_display(
													$contained_start_raw
												);
											
											$contained_end =
												TMV_EM_Event_Datetime::for_display(
													$contained_end_raw
												);
											
											$contained_time_start =
												$contained_start['time'] ?? '';
											
											$contained_time_end =
												$contained_end['time'] ?? '';
											
											$contained_has_time =
												TMV_EM_Event_Datetime::has_time(
													$contained_start_raw,
													$contained_end_raw
												);
										
											$contained_event_type =
												$contained_event['event_types'][0]['name']
												?? '';
										
											$contained_format =
												$contained_event['format'][0]['name']
												?? '';
										
											$contained_venue =
												!empty($contained_event['has_venue'])
													? (
														$contained_event['venue']['full_name']
														?? ''
													)
													: '';
											?>
										
											<article class="tmv-se-contained-event">
										
												<div class="tmv-se-contained-event-datetime">
										
													<?php if ($contained_has_time) : ?>
										
														<div class="tmv-bold">
															<?php
															echo esc_html($contained_time_start);
										
															if (
																$contained_time_end !== ''
																&& $contained_time_end
																	!== $contained_time_start
															) {
																echo esc_html(
																	'–' . $contained_time_end
																);
															}
															?>
														</div>
										
													<?php endif; ?>
										
												</div>
										
												<div class="tmv-se-contained-event-content">
													
													<h4 class="tmv-se-contained-event-title">
														<?php echo esc_html($contained_event['title']); ?>
													</h4>
													
													<?php if ($contained_event_type !== '') : ?>
													
														<div class="tmv-se-contained-event-type">
															<span class="tmv-se-badge tmv-se-badge--type">
																<?php echo esc_html($contained_event_type); ?>
															</span>
														</div>
													
													<?php endif; ?>
													
													<?php if (
															$contained_format !== ''
															|| $contained_venue !== ''
														) : ?>
													
														<div class="tmv-se-contained-event-location">
													
															<?php if ($contained_format !== '') : ?>
																<span class="tmv-se-card-label"><?php
																	echo esc_html($contained_format);
																?></span>
															<?php endif; ?><?php if ($contained_venue !== '') : ?><span
																class="tmv-se-contained-event-venue"
															><?php
																echo esc_html($contained_venue);
															?></span><?php endif; ?>
													
														</div>
													
													<?php endif; ?>
													
													<div class="tmv-se-contained-event-action">
														<a
															class="tmv-se-contained-event-link"
															href="<?php echo esc_url($contained_event['url']); ?>"
															aria-label="<?php
															esc_attr_e(
																'View event',
																'tmv-event-manager'
															);
															?>"
														></a>
													</div>
										
												</div>
										
											</article>
										
										<?php endforeach; ?>
							
									</div>
							
								</section>
							
							<?php endforeach; ?>

						</div>
							
					</section>

				</div>

			<?php endif; ?>
		
			<div class="tmv-se-bottom">

				<div>

					<h3>Organized by</h3>

					<span class="tmv-regular">
						<?php
						echo !empty($institutions)
							? esc_html(
								implode(
									' ⋅ ',
									$institutions
								)
							)
							: '';
						?>
					</span>

				</div>

				<?php if (!empty($organizers)) : ?>

					<div class="tmv-se-organizers">

						<?php
						foreach ($organizers as $organizer) :
							$organizer_name =
								TMV_EM_Event_Data::get_person_name(
									$organizer
								);
							?>

							<div class="tmv-se-card tmv-se-person tmv-small">

								<div class="tmv-se-person-content">

									<?php if ($organizer_name !== '') : ?>
										<span class="tmv-bold">
											<?php
											echo esc_html(
												$organizer_name
											);
											?>
										</span>
									<?php endif; ?>

									<?php
									if (
										!empty(
											$organizer['affiliation']
										)
									) :
										?>

										<?php
										if ($organizer_name !== '') :
											?>
											<br>
										<?php endif; ?>

										<?php
										echo esc_html(
											$organizer['affiliation']
										);
										?>

									<?php endif; ?>

								</div>

								<?php
								TMV_EM_Public_Templates::render_person_links(
									$organizer,
									$organizer_name
								);
								?>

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
