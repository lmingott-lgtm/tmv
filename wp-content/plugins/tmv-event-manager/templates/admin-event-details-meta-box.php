<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- =====================================================
     TEMPLATE: EVENT DETAILS BOX IN ADMIN EVENT EDITOR
====================================================== -->

<div>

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
				aria-label="<?php esc_attr_e('Add speaker', 'tmv-event-manager');?>"
			></button>

		</div>

		<!---- SPEAKER BLOCK ---->
		<?php $speaker_rows = is_array($details['speakers'] ?? null) ? $details['speakers'] : [];?>
		<div
			id="tmv-admin-speakers-container"
			class="tmv-admin-section-container"
		>
			<?php foreach ($speaker_rows as $index => $person) :?>
				<?php tmv_em_render_person_fields([
					'context'	=> 'admin',
					'type'		=> 'speaker',
					'index'		=> $index,
					'person'	=> $person,
				]);?>
			<?php endforeach;?>
		</div>

	</section>

	<!------ OCCURRENCES ------>
	<?php $occurrences = (isset($details['occurrences']) && is_array($details['occurrences'])) ? $details['occurrences'] : [];?>

	<fieldset class="tmv-admin-section">

		<!---- HEADER (HEADING + EXPLANATION + ADD BUTTON) ---->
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
				aria-label="<?php esc_attr_e('Add occurrence', 'tmv-event-manager');?>"
			></button>

		</div>

		<!---- OCCURRENCE BLOCK ---->
		<div
			id="tmv-admin-occurrences-container"
			class="tmv-admin-section-container"
		>
			<?php foreach ($occurrences as $index => $occurrence) :?>
				<?php tmv_em_render_occurrence_fields([
					'context'		=> 'admin',
					'index'			=> $index,
					'occurrence'	=> $occurrence,
				]);?>
			<?php endforeach;?>
		</div>

	</fieldset>

	<!------ VENUE INFORMATION ------>
	<!-- NOTE: Revealed by JavaScript only for in-person and hybrid events -->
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
						<?php esc_html_e('Venue Name*', 'tmv-event-manager');?>
					</label>

					<!-- Dropdown menu -->
					<select
						id="tmv_venue_name_admin"
						name="tmv_venue_name_admin"
						class="tmv-admin-input"
					>

						<!-- Placeholder -->
						<option value="" disabled hidden <?php selected(empty($details['venue_name']));?>>
							<?php esc_html_e('Select Venue', 'tmv-event-manager');?>
						</option>

						<!-- Valid options -->
						<?php foreach ($details['institution_terms'] as $venue_term) :?>
							<?php if (!TMV_EM_Event_Types::is_known_venue_slug($venue_term->slug)) {
								continue;
							}?>
							<option
								value="<?php echo esc_attr($venue_term->slug);?>"
								<?php selected($details['venue_name'], $venue_term->slug);?>
							><?php echo esc_html($venue_term->name);?>
							</option>
						<?php endforeach;?>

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
			<!-- NOTE: The two dropdowns are populated by JavaScript from the venue configuration
			     data printed at the bottom of this template -->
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

				<!-- Room -->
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
			<!-- NOTE: Revealed by JavaScript only when "Other" is the selected venue -->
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
							<?php esc_html_e('Specify Venue*', 'tmv-event-manager');?>
						</label>

						<!-- Input box -->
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
							<?php esc_html_e('Notes about the Venue', 'tmv-event-manager');?>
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
	<!-- NOTE: Revealed by JavaScript only for hybrid and online events -->
	<section
		id="tmv-admin-online-fields"
		class="tmv-admin-section"
	>

		<!---- HEADING ---->
		<p class="tmv-admin-heading">
			<?php esc_html_e('Videoconference information', 'tmv-event-manager');?>
		</p>

		<!---- VIDEOCONFERENCE BLOCK ---->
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
						<?php esc_html_e('Videoconference Platform', 'tmv-event-manager');?>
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
						<?php esc_html_e('Notes about the Videoconference', 'tmv-event-manager');?>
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
				aria-label="<?php esc_attr_e('Add organizer', 'tmv-event-manager');?>"
			></button>

		</div>

		<!---- ORGANIZER BLOCK ---->
		<?php $organizer_rows = is_array($details['organizers'] ?? null) ? $details['organizers'] : [];?>
		<div
			id="tmv-admin-organizers-container"
			class="tmv-admin-section-container"
		>
			<?php foreach ($organizer_rows as $index => $person) :?>
				<?php tmv_em_render_person_fields([
					'context'	=> 'admin',
					'type'		=> 'organizer',
					'index'		=> $index,
					'person'	=> $person,
				]);?>
			<?php endforeach;?>
		</div>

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
					placeholder="name@example.com"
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


<!------ TEMPLATE: SPEAKER BLOCK ------>
<template id="tmv-admin-speaker-template">
	<?php tmv_em_render_person_fields([
		'context'	=> 'admin',
		'type'		=> 'speaker',
		'index'		=> '__INDEX__',
	]);?>
</template>

<!------ TEMPLATE: OCCURRENCE BLOCK ------>
<template id="tmv-admin-occurrence-template">
	<?php tmv_em_render_occurrence_fields([
		'context'	=> 'admin',
		'index'		=> '__INDEX__',
	]);?>
</template>

<!------ TEMPLATE: ORGANIZER BLOCK ------>
<template id="tmv-admin-organizer-template">
	<?php tmv_em_render_person_fields([
		'context'	=> 'admin',
		'type'		=> 'organizer',
		'index'		=> '__INDEX__',
	]);?>
</template>


<!------ SCRIPT: VENUE CONFIGURATION DATA ------>
<script
	type="application/json"
	id="tmv_admin_venue_data"
>
	<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data());?>
</script>
