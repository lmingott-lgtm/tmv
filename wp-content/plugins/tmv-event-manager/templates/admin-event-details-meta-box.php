<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- =====================================================
     TEMPLATE: EVENT DETAILS BOX IN ADMIN EVENT EDITOR
====================================================== -->

<div class="tmv-admin-details-box">

	<!------ ABSTRACT ------>
	<div class="tmv-admin-section">
	
		<!-- Label -->
		<label
			for="tmv_abstract_admin"
			class="tmv-admin-label"
		>
			<?php esc_html_e('Abstract', 'tmv-event-manager');?>
		</label>

		<!-- Input box -->
		<textarea
			id="tmv_abstract_admin"
			name="tmv_abstract_admin"
			rows="6"
			maxlength="5000"
			class="tmv-admin-input"
		><?php echo esc_textarea($details['abstract']);?></textarea>
			
	</div>

	<!------ SPEAKERS ------>
	<section class="tmv-admin-section">

		<!---- HEADER (HEADING + ADD BUTTON) ---->
		<div class="tmv-admin-header">

			<!-- Heading -->
			<p class="tmv-admin-heading">
				<?php esc_html_e('Speakers', 'tmv-event-manager');?>
			</p>

			<!-- ADD button -->
			<button
				type="button"
				class="tmv-admin-button tmv-admin-button--add"
				id="tmv-admin-add-speaker"
				aria-label="<?php echo esc_attr__('Add speaker', 'tmv-event-manager');?>"
			></button>
			
		</div>

		<!---- SPEAKER BLOCK PREPARATION ---->
		<?php $speaker_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows($details['speakers'] ?? [], 5, true);?>
		<div
			id="tmv-admin-speakers-container"
			class="tmv-admin-section-container"
		>
			<?php foreach ($speaker_rows as $index => $person) :?>
				<?php TMV_EM_Admin_Event_Editor::render_single_person_fields('speaker', $index, $person);?>
			<?php endforeach;?>
		</div>

		<!---- SPEAKER TEMPLATE ---->
		<template id="tmv-admin-speaker-template">
			<?php TMV_EM_Admin_Event_Editor::render_single_person_fields('speaker','__INDEX__',
				[
					'first_name'         => '',
					'last_name'          => '',
					'affiliation'        => '',
					'email'              => '',
					'website'            => '',
					'presence_date_start' => '',
					'presence_date_end'   => '',
				]
			);?>
		</template>
		
	</section>

	<!------ OCCURRENCES PREPARATION ------>
	<?php $occurrences = (isset($details['occurrences']) && is_array($details['occurrences'])) ? $details['occurrences'] : [];

	if (empty($occurrences)) {
		$occurrences = [
			[
				'date_start'   => '',
				'date_end'     => '',
				'time_start'   => '',
				'time_end'     => '',
				'is_multi_day' => '',
				'has_time'     => '',
			],
		];
	}
	?>

	<!-- Original occurrence data -->
	<input
		type="hidden"
		name="tmv_original_occurrences_admin"
		value="<?php echo esc_attr(wp_json_encode(TMV_EM_Event_Datetime::get_event_occurrences(get_the_ID())));?>"
	>

	<!------ OCCURRENCES ------>
	<fieldset
		id="tmv-occurrences-fieldset"
		class="tmv-admin-section"
	>

		<!---- HEADER (HEADING + EXPLANATION + REMOVE BUTTON) ---->
		<div class="tmv-admin-header">

			<!-- Heading & explanation -->
			<div class="tmv-admin-heading-explained">

				<!-- Heading -->
				<p class="tmv-admin-heading">
					<?php esc_html_e('Dates and times*', 'tmv-event-manager');?>
				</p>
				
				<!-- Explanation -->
				<p class="tmv-admin-explanation">
					<?php esc_html_e('Add a separate occurrence for each distinct date or date range.', 'tmv-event-manager');?>
				</p>				

			</div>

			<!-- ADD button -->
			<button
				type="button"
				id="tmv-admin-add-occurrence"
				class="tmv-admin-button tmv-admin-button--add"
				aria-label="<?php echo esc_attr__('Add occurrence', 'tmv-event-manager');?>"
			></button>

		</div>

		<!---- OCCURRENCE BLOCK ---->
		<div
			id="tmv-admin-occurrences-container"
			class="tmv-admin-section-container"
		>
			<?php foreach ($occurrences as $index => $occurrence) :?>
				<div class="tmv-admin-input-block">

					<!---- HEADER (OCCURRENCE NUMBER + REMOVE BUTTON) ---->
					<div class="tmv-admin-header">
			
						<!-- Person number  -->
						<p class="tmv-admin-heading">
							<?php esc_html_e('Occurrence', 'tmv-event-manager');?>
							<span class="tmv-item-number"></span>
						</p>
			
						<!-- REMOVE button  -->
						<button
							type="button"
							class="tmv-admin-button tmv-admin-button--remove"
							aria-label="<?php echo esc_attr__('Remove occurrence', 'tmv-event-manager');?>"
						></button>
						
					</div>

					<!---- START/END DATE ---->
					<div class="tmv-flex-row">
			
						<!-- Start Date -->
						<div class="tmv-flex-col">
			
							<!-- Label -->
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_start"
								class="tmv-admin-label"
							>
								<?php esc_html_e('Start Date*', 'tmv-event-manager');?>
							</label>
			
							<!-- Input box -->
							<input
								type="date"
								id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_start"
								name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][date_start]"
								class="tmv-admin-input"
								value="<?php echo esc_attr($occurrence['date_start'] ?? '');?>"
								required
							>
							
						</div>
			
						<!-- End Date -->
						<div
							class="tmv-flex-col tmv-hidden"
							data-tmv-occurrence-end-date-block
						>
			
							<!-- Label -->
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_end"
								class="tmv-admin-label"
							>
								<?php esc_html_e('End Date*', 'tmv-event-manager');?>
							</label>
			
							<!-- Input box -->
							<input
								type="date"
								id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_end"
								name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][date_end]"
								class="tmv-admin-input"
								value="<?php echo esc_attr($occurrence['date_end'] ?? '');?>"
							>
							
						</div>
						
					</div>

					<!---- START/END TIME ---->
					<div
						class="tmv-flex-row tmv-hidden"
						data-tmv-occurrence-time-block
					>
			
						<!-- Start Time -->
						<div class="tmv-flex-col">
			
							<!-- Label -->
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_start"
								class="tmv-admin-label"
							>
								<?php esc_html_e('Start Time*', 'tmv-event-manager');?>
							</label>
			
							<!-- Input box -->
							<input
								type="time"
								id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_start"
								name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][time_start]"
								class="tmv-admin-input"
								value="<?php echo esc_attr($occurrence['time_start'] ?? '');?>"
							>
							
						</div>
			
						<!-- End Time -->
						<div class="tmv-flex-col">
			
							<!-- Label -->
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_end"
								class="tmv-admin-label"
							>
								<?php esc_html_e('End Time*', 'tmv-event-manager');?>
							</label>
			
							<!-- Input box -->
							<input
								type="time"
								id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_end"
								name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][time_end]"
								class="tmv-admin-input"
								value="<?php echo esc_attr($occurrence['time_end'] ?? '');?>"
							>
							
						</div>
						
					</div>

					<!-- Occurrence options -->
					<fieldset class="tmv-admin-options">

						<!-- Multi-day option -->
						<label class="tmv-admin-option">
							<input
								type="checkbox"
								name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][is_multi_day]"
								value="1"
								<?php checked(!empty($occurrence['is_multi_day']));?>
							>
							<span><?php esc_html_e('Multi-day occurrence', 'tmv-event-manager');?></span>
						</label>

						<!-- Time option -->
						<label class="tmv-admin-option">
							<input
								type="checkbox"
								name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][has_time]"
								value="1"
								<?php checked(!empty($occurrence['has_time']));?>
							>
							<span><?php esc_html_e('Specify time', 'tmv-event-manager');?></span>
						</label>
						
					</fieldset>
					
				</div>
			<?php endforeach; ?>
		</div>
		
	</fieldset>

	<!------ VENUE INFORMATION ------>
	<section
		id="tmv-admin-venue-fields"
		class="tmv-admin-section"
	>

		<!---- HEADING ---->
		<p class="tmv-admin-heading">
			<?php esc_html_e('Venue information', 'tmv-event-manager');?>
		</p>

		<!---- VENUE BLOCK ---->
		<div class="tmv-admin-input-block">

			<!-- Venue Name -->
			<div class="tmv-flex-row">
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_venue_name_admin"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Venue name', 'tmv-event-manager');?>
					</label>
	
					<!-- Dropdown menu -->
					<select
						id="tmv_venue_name_admin"
						name="tmv_venue_name_admin"
						class="tmv-admin-input"
					>
						<!-- Placeholder -->
						<option value="" disabled hidden <?php selected(empty($details['venue_name']));?>>
							<?php esc_html_e('Select venue', 'tmv-event-manager');?>
						</option>
	
						<!-- Valid options -->
						<?php $venue_terms = get_terms([
							'taxonomy'   => TMV_EM_Event_Types::TAX_INSTITUTION,
							'hide_empty' => false,
						]);?>
						<?php if (!is_wp_error($venue_terms)) :?>
							<?php foreach ($venue_terms as $venue_term) :?>
								<option
									value="<?php echo esc_attr($venue_term->slug);?>"
									<?php selected($details['venue_name'], $venue_term->slug);?>
								><?php echo esc_html($venue_term->name);?>
								</option>
							<?php endforeach;?>
						<?php endif;?>
	
						<!-- 'Other' option -->
						<option
							value="other"
							<?php selected($details['venue_is_other'], true);?>
						>
							<?php esc_html_e('Other', 'tmv-event-manager');?>
						</option>
						
					</select>

				</div>
			</div>

			<!-- Building & Room -->
			<div
				id="tmv-admin-known-venue-fields"
				class="tmv-flex-row tmv-hidden"
			>

				<!-- Building -->
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_venue_building_admin"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Building', 'tmv-event-manager');?>
					</label>

					<!-- Dropdown menu -->
					<select
						id="tmv_venue_building_admin"
						name="tmv_venue_building_admin"
						class="tmv-admin-input"
						data-current-value="<?php echo esc_attr($details['venue_building']);?>"
					>
						<!-- Placeholder -->
						<option value="" disabled selected hidden>
							<?php esc_html_e('Select building', 'tmv-event-manager');?>
						</option>
						
					</select>
					
				</div>

				<!-- Venue Room -->
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_venue_room_admin"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Room', 'tmv-event-manager');?>
					</label>

					<!-- Dropdown menu -->
					<select
						id="tmv_venue_room_admin"
						name="tmv_venue_room_admin"
						class="tmv-admin-input"
						data-current-value="<?php echo esc_attr($details['venue_room']);?>"
					>
						<!-- Placeholder -->
						<option value="" disabled selected hidden>
							<?php esc_html_e('Select room', 'tmv-event-manager');?>
						</option>
						
					</select>
					
				</div>
			</div>

			<!-- Specify Venue, Address & Notes -->
			<div
				id="tmv-admin-other-venue-fields"
				class="tmv-hidden"
			>

				<!-- Specify Venue & Address -->
				<div class="tmv-flex-row">
	
					<!-- Specify Venue -->
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_venue_custom_name_admin"
							class="tmv-admin-label"
						>
							<?php esc_html_e('Specify venue', 'tmv-event-manager');?>
						</label>

						<!--Input box -->
						<input
							type="text"
							id="tmv_venue_custom_name_admin"
							name="tmv_venue_custom_name_admin"
							value="<?php echo esc_attr($details['venue_custom_name']);?>"
							class="tmv-admin-input"
						>
						
					</div>
	
					<!-- Address -->
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_venue_address_admin"
							class="tmv-admin-label"
						>
							<?php esc_html_e('Address', 'tmv-event-manager');?>
						</label>

						<!-- Input box -->
						<input
							type="text"
							id="tmv_venue_address_admin"
							name="tmv_venue_address_admin"
							value="<?php echo esc_attr($details['venue_address']);?>"
							class="tmv-admin-input"
						>
						
					</div>

				</div>
	
				<!-- Notes about the venue -->
				<div class="tmv-flex-row">
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_venue_notes_admin"
							class="tmv-admin-label"
						>
							<?php esc_html_e('Notes about the venue', 'tmv-event-manager');?>
						</label>

						<!-- Input box -->
						<textarea
							id="tmv_venue_notes_admin"
							name="tmv_venue_notes_admin"
							rows="4"
							class="tmv-admin-input"
							maxlength="3000"
						><?php echo esc_textarea($details['venue_notes']);?></textarea>
											
					</div>
				</div>
				
			</div>

		</div>
			
	</section>

	<!------ VIDEOCONFERENCE INFORMATION ------>
	<section
		id="tmv-admin-online-fields"
		class="tmv-admin-section"
	>

		<!---- HEADING ---->
		<p class="tmv-admin-heading">
			<?php esc_html_e('Videoconference information', 'tmv-event-manager');?>
		</p>

		<!----VIDEOCONFERENCE BLOCK ---->
		<div class="tmv-admin-input-block">

			<!-- Videoconference platform & URL -->
			<div class="tmv-flex-row">

				<!-- Videoconference platform -->
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_online_platform_admin"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Videoconference platform', 'tmv-event-manager');?>
					</label>

					<!-- Input box -->
					<input
						type="text"
						id="tmv_online_platform_admin"
						name="tmv_online_platform_admin"
						value="<?php echo esc_attr($details['online_platform']);?>"
						class="tmv-admin-input"
					>
					
				</div>

				<!-- Videoconference URL -->
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_online_url_admin"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Videoconference URL', 'tmv-event-manager');?>
					</label>

					<!-- Input box -->
					<input
						type="url"
						id="tmv_online_url_admin"
						name="tmv_online_url_admin"
						value="<?php echo esc_attr($details['online_url']);?>"
						class="tmv-admin-input"
					>

				</div>

			</div>

			<!-- Notes about the videoconference -->
			<div class="tmv-flex-row">
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_online_notes_admin"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Notes about the videoconference', 'tmv-event-manager');?>
					</label>

					<!-- Input box -->
					<textarea
						id="tmv_online_notes_admin"
						name="tmv_online_notes_admin"
						rows="4"
						maxlength="3000"
						class="tmv-admin-input"
					><?php echo esc_textarea($details['online_notes']);?></textarea>

				</div>
			</div>

		</div>
				
	</section>

	<!------ ORGANIZERS ------>
	<section class="tmv-admin-section">

		<!---- HEADER (HEADING + ADD BUTTON) ---->
		<div class="tmv-admin-header">

			<!-- Heading -->
			<p class="tmv-admin-heading">
				<?php esc_html_e('Organizers', 'tmv-event-manager');?>
			</p>

			<!-- ADD button -->
			<button
				type="button"
				class="tmv-admin-button tmv-admin-button--add"
				id="tmv-admin-add-organizer"
				aria-label="<?php echo esc_attr__('Add organizer', 'tmv-event-manager');?>"
			></button>
			
		</div>

		<!---- ORGANIZER BLOCK PREPARATION ---->
		<?php $organizer_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows($details['organizers'] ?? [], 5, false);?>
		<div
			id="tmv-admin-organizers-container"
			class="tmv-admin-section-container"
		>
			<?php foreach ($organizer_rows as $index => $person) :?>
				<?php TMV_EM_Admin_Event_Editor::render_single_person_fields('organizer', $index, $person);?>
			<?php endforeach;?>
		</div>

		<!---- ORGANIZER TEMPLATE ---->
		<template id="tmv-admin-organizer-template">
			<?php TMV_EM_Admin_Event_Editor::render_single_person_fields('organizer','__INDEX__',
				[
					'first_name'         => '',
					'last_name'          => '',
					'affiliation'        => '',
					'email'              => '',
				]
			);?>
		</template>
		
	</section>

	<!------ CONTACT E-MAIL AND NOTES ------>
	<div class="tmv-admin-section">

		<!---- CONTACT E-MAIL ---->
		<div class="tmv-flex-row">
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_contact_email_admin"
					class="tmv-admin-label"
				>
					<?php esc_html_e('Contact E-mail', 'tmv-event-manager');?>
				</label>
		
				<!-- Input box -->
				<input
					type="email"
					id="tmv_contact_email_admin"
					name="tmv_contact_email_admin"
					value="<?php echo esc_attr($details['contact_email']);?>"
					class="tmv-admin-input"
				>

			</div>
		</div>

		<!---- GENERAL NOTES ABOUT THE EVENT ---->

		<div class="tmv-flex-row">
			<div class="tmv-flex-col">
	
				<!-- Label -->
				<label
					for="tmv_notes_admin"
					class="tmv-admin-label"
				>
					<?php esc_html_e('General notes about the event', 'tmv-event-manager');?>
				</label>
		
				<!-- Input box -->
				<textarea
					id="tmv_notes_admin"
					name="tmv_notes_admin"
					rows="6"
					maxlength="5000"
					class="tmv-admin-input"
				><?php echo esc_textarea($details['notes']);?></textarea>

			</div>
		</div>

	</div>

</div>


<!------ TEMPLATE: OCCURRENCE BLOCK ------>
<template id="tmv-admin-occurrence-template">
	<div class="tmv-admin-input-block">

		<!---- HEADER (OCCURRENCE NUMBER + REMOVE BUTTON) ---->
		<div class="tmv-admin-header">

			<!-- Person number  -->
			<p class="tmv-admin-heading">
				<?php esc_html_e('Occurrence', 'tmv-event-manager');?>
				<span class="tmv-item-number"></span>
			</p>

			<!-- REMOVE button  -->
			<button
				type="button"
				class="tmv-admin-button tmv-admin-button--remove"
				aria-label="<?php echo esc_attr__('Remove occurrence', 'tmv-event-manager');?>"
			></button>
			
		</div>

		<!---- START/END DATE ---->
		<div class="tmv-flex-row">

			<!-- Start Date -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_occurrence_admin___INDEX___date_start"
					class="tmv-admin-label"
				>
					<?php esc_html_e('Start Date*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="date"
					id="tmv_occurrence_admin___INDEX___date_start"
					name="tmv_occurrences_admin[__INDEX__][date_start]"
					class="tmv-admin-input"
					required
				>
				
			</div>

			<!-- End Date -->
			<div
				class="tmv-flex-col tmv-hidden"
				data-tmv-occurrence-end-date-block
			>

				<!-- Label -->
				<label
					for="tmv_occurrence_admin___INDEX___date_end"
					class="tmv-admin-label"
				>
					<?php esc_html_e('End Date*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="date"
					id="tmv_occurrence_admin___INDEX___date_end"
					name="tmv_occurrences_admin[__INDEX__][date_end]"
					class="tmv-admin-input"
				>
				
			</div>
			
		</div>

		<!---- START/END TIME ---->
		<div
			class="tmv-flex-row tmv-hidden"
			data-tmv-occurrence-time-block
		>

			<!-- Start Time -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_occurrence_admin___INDEX___time_start"
					class="tmv-admin-label"
				>
					<?php esc_html_e('Start Time*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="time"
					id="tmv_occurrence_admin___INDEX___time_start"
					name="tmv_occurrences_admin[__INDEX__][time_start]"
					class="tmv-admin-input"
				>
				
			</div>

			<!-- End Time -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_occurrence_admin___INDEX___time_end"
					class="tmv-admin-label"
				>
					<?php esc_html_e('End Time*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="time"
					id="tmv_occurrence_admin___INDEX___time_end"
					name="tmv_occurrences_admin[__INDEX__][time_end]"
					class="tmv-admin-input"
				>
				
			</div>
			
		</div>

		<!-- Occurrence options -->
		<fieldset class="tmv-admin-options">

			<!-- Multi-day option -->
			<label class="tmv-admin-option">
				<input
					type="checkbox"
					name="tmv_occurrences_admin[__INDEX__][is_multi_day]"
					value="1"
				>
				<span><?php esc_html_e('Multi-day occurrence', 'tmv-event-manager');?></span>
			</label>

			<!-- Time option -->
			<label class="tmv-admin-option">
				<input
					type="checkbox"
					name="tmv_occurrences_admin[__INDEX__][has_time]"
					value="1"
				>
				<span><?php esc_html_e('Specify time', 'tmv-event-manager');?></span>
			</label>
			
		</fieldset>
		
	</div>
</template>

	
<!------ SCRIPT: VENUE CONFIGURATION DATA ------>
<script
	type="application/json"
	id="tmv_admin_venue_data"
>
<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data());?>
</script>
