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

		$event_types = wp_list_pluck(
			$event['event_types'],
			'name'
		);

		$institutions = wp_list_pluck(
			$event['institutions'],
			'name'
		);

		$research_areas = wp_list_pluck(
			$event['research_areas'],
			'name'
		);

		$datetime_start = TMV_EM_Event_Datetime::for_display(
			$event['datetime']['start']
		);

		$datetime_end = TMV_EM_Event_Datetime::for_display(
			$event['datetime']['end']
		);

		$date_start = $datetime_start['date'];
		$time_start = $datetime_start['time'];
		$date_end   = $datetime_end['date'];
		$time_end   = $datetime_end['time'];

		$is_multi_day = TMV_EM_Event_Datetime::is_multi_day(
			$event['datetime']['start'],
			$event['datetime']['end']
		);

		$has_time = TMV_EM_Event_Datetime::has_time(
			$event['datetime']['start'],
			$event['datetime']['end']
		);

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

			<?php if (!empty($event_types)) : ?>
				<div class="tmv-se-badge tmv-se-badge--type">
					<?php
					echo esc_html(
						implode(' ⋅ ', $event_types)
					);
					?>
				</div>
			<?php endif; ?>

			<div class="tmv-se-columns">

				<div class="tmv-se-column-left">

					<div class="tmv-se-datetime">

						<div class="tmv-se-date">

							<?php if ($date_start !== '') : ?>
								<span class="tmv-se-date-start">
									<?php
									echo esc_html($date_start);
									?>
								</span>
							<?php endif; ?>

							<?php if ($is_multi_day) : ?>
								<span class="tmv-se-date-end">
									<?php
									echo esc_html(
										' to ' . $date_end
									);
									?>
								</span>
							<?php endif; ?>

						</div>

						<?php if ($has_time) : ?>
							<?php
							echo esc_html(
								'from ' . $time_start
							);

							if (
								$time_end !== ''
								&& $time_end !== $time_start
							) {
								echo esc_html(
									' to ' . $time_end
								);
							}
							?>
						<?php endif; ?>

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
