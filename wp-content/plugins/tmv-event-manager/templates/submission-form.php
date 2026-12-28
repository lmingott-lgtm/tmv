<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ===================================
     TEMPLATE: EVENT SUBMISSION FORM
==================================== -->

<?php

/* OLD VALUES (I.E. ALREADY FILLED FOR A PREVIOUS SUBMIT) */
$old_values = isset($old_values) && is_array($old_values) ? $old_values : [];

/* Institution */
$old_institution_values = $old_values['tmv_institutions'] ?? [];

if (!is_array($old_institution_values)) {
	$old_institution_values = $old_institution_values !== '' ? [$old_institution_values] : [];
}

/* Event Type */
$old_event_type_value = isset($old_values['tmv_event_type']) ? (string) $old_values['tmv_event_type'] : '';

/* Occurrences */
$old_occurrences = $old_values['tmv_occurrences'] ?? [];

if (!is_array($old_occurrences)) {
	$old_occurrences = [];
}

/* NOTE: The form always shows at least one occurrence block */
if (empty($old_occurrences)) {
	$old_occurrences = [TMV_EM_Event_Datetime::get_empty_occurrence_row()];
}

/* Container event */
$old_container_event_id		= isset($old_values['tmv_container_event_id']) ? (string) $old_values['tmv_container_event_id'] : '';
$selected_container_event	= [];

if ((int) $old_container_event_id > 0) {
	$selected_container_event = TMV_EM_Event_Relationships::get_event_reference((int) $old_container_event_id);
}

/* Contained events */
$old_contained_event_ids = $old_values['tmv_contained_event_ids'] ?? [];

if (!is_array($old_contained_event_ids)) {
	$old_contained_event_ids = $old_contained_event_ids !== '' ? [$old_contained_event_ids] : [];
}

$old_contained_event_ids	= array_map('strval', $old_contained_event_ids);
$selected_contained_events	= TMV_EM_Event_Relationships::get_event_references(array_map('absint', $old_contained_event_ids));

/* Speakers */
$old_speakers = $old_values['tmv_speakers'] ?? [];

if (!is_array($old_speakers)) {
	$old_speakers = [];
}

/* Organizers */
$old_organizers = $old_values['tmv_organizers'] ?? [];

if (!is_array($old_organizers)) {
	$old_organizers = [];
}

/* Research Area */
$old_research_area_values = $old_values['tmv_research_areas'] ?? [];

if (!is_array($old_research_area_values)) {
	$old_research_area_values = $old_research_area_values !== '' ? [$old_research_area_values] : [];
}
?>


<!------ FORM WRAPPER ------>
<div class="tmv-form-wrapper">

	<!------ INTRODUCTION ------>
	<!-- NOTE: Shown only when submitting a new event, not when editing an existing one -->
	<?php if (!$is_edit_mode) :?>
		<p><?php echo wp_kses_post(__(
			'Fill in the following <strong>event submission</strong> form to submit new events to be uploaded to the TMV public pages.',
			'tmv-event-manager'
		));?></p>

		<p><?php echo wp_kses_post(__(
			'All the information submitted through this form will be publicly visible if not stated otherwise.<br>Fields marked with * are <strong>mandatory</strong>.',
			'tmv-event-manager'
		));?></p>

		<p><?php echo wp_kses_post(sprintf(
			/* translators: %s: URL of the "My Events" page */
			__(
				'<em>Do you need to view, edit, trash, or restore an event you have already submitted? Go on <a href="%s">My Events</a>.</em>',
				'tmv-event-manager'
			),
			esc_url(home_url(TMV_EM_My_Events::PAGE_URL))
		));?></p>
	<?php endif;?>

	<!------ NOTICE ------>
	<?php echo wp_kses_post($message);?>

	<!------ REVIEW NOTE ------>
	<!-- NOTE: Shown only when a Reviewer has requested corrections on this event -->
	<?php if (!empty($correction_warning['review_note'])) :?>
		<div
			class="tmv-notice tmv-notice--warning"
			role="alert"
		>
			<p><?php echo wp_kses_post(__(
				'A Reviewer has requested some changes before this event can be published.<br>Please review the following note and update the event accordingly.',
				'tmv-event-manager'
			));?></p>

			<!-- Note text -->
			<div class="tmv-notice-note">
				<?php echo wp_kses_post(wpautop($correction_warning['review_note']));?>
			</div>

		</div>
	<?php endif;?>

	<!------ FORM ------>
	<form
		method="post"
		class="tmv-form tmv-wrapper tmv-wrapper--large"
		action="<?php echo esc_url(remove_query_arg('tmv_form_status'));?>"
	>

		<!---- NONCE ---->
		<?php wp_nonce_field(TMV_EM_Submission_Form::NONCE_ACTION, 'tmv_public_event_form_nonce');?>

		<!---- ANTI-SPAM FIELDS ---->

		<!-- Honeypot field -->
		<!-- NOTE: Hidden by CSS: a filled value means the submission comes from a bot -->
		<input
			type="text"
			name="tmv_honeypot"
			value=""
			autocomplete="off"
			class="tmv-form-honeypot"
			tabindex="-1"
			aria-hidden="true"
		>

		<!-- Submission marker -->
		<input
			type="hidden"
			name="tmv_public_event_form_submitted"
			value="1"
		>

		<!---- FORM CONTEXT ---->

		<!-- Event being updated, or 0 when submitting a new event -->
		<input
			type="hidden"
			name="tmv_event_id"
			value="<?php echo esc_attr($edit_event_id);?>"
		>

		<!---- EVENT TITLE ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_title"
				class="tmv-heading-large"
			>
				<?php esc_html_e('Title*', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="text"
				id="tmv_title"
				name="tmv_title"
				required
				maxlength="250"
				class="tmv-form-input tmv-form-input--full"
				value="<?php echo esc_attr($old_values['tmv_title'] ?? '');?>"
			>

			<!-- Character counter -->
			<p
				class="tmv-form-counter"
				data-tmv-counter-for="tmv_title"
			>
				<?php esc_html_e('0 / 250 characters', 'tmv-event-manager');?>
			</p>

		</div>

		<!---- ABSTRACT ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_abstract"
				class="tmv-heading-large"
			>
				<?php esc_html_e('Abstract', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<textarea
				id="tmv_abstract"
				name="tmv_abstract"
				rows="8"
				maxlength="5000"
				class="tmv-form-input tmv-form-input--large"
			><?php echo esc_textarea($old_values['tmv_abstract'] ?? '');?></textarea>

			<!-- Character counter -->
			<p
				class="tmv-form-counter"
				data-tmv-counter-for="tmv_abstract"
			>
				<?php esc_html_e('0 / 5000 characters', 'tmv-event-manager');?>
			</p>

		</div>

		<!---- SPEAKERS ---->
		<fieldset class="tmv-form-field">

			<!-- Legend with ADD button -->
			<legend class="tmv-form-legend-button">

				<!-- Legend -->
				<span class="tmv-heading-large">
					<?php esc_html_e('Speakers', 'tmv-event-manager');?>
				</span>

				<!-- ADD button -->
				<button
					type="button"
					id="tmv-add-speaker"
					class="tmv-button tmv-button--small tmv-button--add"
					aria-label="<?php esc_attr_e('Add speaker', 'tmv-event-manager');?>"
					data-tooltip="<?php esc_attr_e('Add', 'tmv-event-manager');?>"
				></button>

			</legend>

			<!-- Speaker block -->
			<div id="tmv-speakers-container">
				<?php foreach ($old_speakers as $index => $speaker) :?>
					<?php tmv_em_render_person_fields([
						'context'	=> 'form',
						'type'		=> 'speaker',
						'index'		=> $index,
						'person'	=> $speaker,
					]);?>
				<?php endforeach;?>
			</div>

		</fieldset>

		<!---- INSTITUTIONS AND EVENT TYPE ---->
		<div class="tmv-form-field tmv-flex-row">

			<!-- Institutions -->
			<div class="tmv-flex-col">
				<fieldset class="tmv-form-input--full">

					<!-- Legend -->
					<legend class="tmv-heading-large">
						<?php esc_html_e('Organizing Institutions*', 'tmv-event-manager');?>
					</legend>

					<!-- Options -->
					<div class="tmv-options">
						<?php foreach ($institutions as $institution) :?>
							<label class="tmv-option">
								<input
									type="checkbox"
									name="tmv_institutions[]"
									value="<?php echo esc_attr($institution->term_id);?>"
									data-slug="<?php echo esc_attr($institution->slug);?>"
									<?php checked(in_array((string) $institution->term_id, array_map('strval', $old_institution_values), true));?>
								>
								<?php echo esc_html($institution->name);?>
							</label>
						<?php endforeach;?>
					</div>

				</fieldset>
			</div>

			<!-- Event Type -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_event_type"
					class="tmv-heading-large"
				>
					<?php esc_html_e('Event Type*', 'tmv-event-manager');?>
				</label>

				<!-- Dropdown menu -->
				<!-- NOTE: data-event-role tells the JavaScript which relationship field to reveal -->
				<select
					id="tmv_event_type"
					name="tmv_event_type"
					class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
					required
				>

					<!-- Placeholder -->
					<option value="" selected disabled hidden>
						<?php esc_html_e('Select an event type', 'tmv-event-manager');?>
					</option>

					<!-- Valid options -->
					<?php foreach ($event_types as $event_type) :?>
						<option
							value="<?php echo esc_attr($event_type->term_id);?>"
							data-slug="<?php echo esc_attr($event_type->slug);?>"
							data-event-role="<?php echo esc_attr(
								TMV_EM_Event_Relationships::is_single_event_type($event_type->slug)
									? 'single'
									: (TMV_EM_Event_Relationships::is_container_event_type($event_type->slug) ? 'container' : '')
							);?>"
							<?php selected($old_event_type_value, (string) $event_type->term_id);?>
						>
							<?php echo esc_html($event_type->name);?>
						</option>
					<?php endforeach;?>

				</select>

			</div>

		</div>

		<!---- CONTAINER EVENT ---->
		<!-- NOTE: Revealed by JavaScript only when a single-event type is selected -->
		<div
			id="tmv-single-event-relationship"
			class="tmv-form-field tmv-hidden"
		>

			<!-- Autocomplete block -->
			<?php tmv_em_render_autocomplete_field([
				'context'			=> 'form',
				'role'				=> 'container',
				'label_tag'			=> 'label',
				'root_id'			=> 'tmv-container-event-autocomplete',
				'input_id'			=> 'tmv_container_event_search',
				'results_id'		=> 'tmv-container-event-results',
				'selected_id'		=> 'tmv-container-event-selected',
				'hidden_inputs_id'	=> 'tmv-container-event-hidden-inputs',
			]);?>

		</div>

		<!---- CONTAINED EVENTS ---->
		<!-- NOTE: Revealed by JavaScript only when a container-event type is selected -->
		<div
			id="tmv-container-event-relationship"
			class="tmv-form-field tmv-hidden"
		>
			<!-- NOTE: Events join a container from their own form: here they are only listed -->
			<?php
			$contained_event_titles = [];

			foreach ($edit_event_id > 0 ? TMV_EM_Event_Relationships::get_contained_event_ids(absint($edit_event_id)) : [] as $contained_event_id) {
				if (get_post_status($contained_event_id) !== 'trash') {
					$contained_event_titles[] = get_the_title($contained_event_id);
				}
			}
			?>

			<!-- Label -->
			<p class="tmv-heading-large"><?php esc_html_e('Contained Events', 'tmv-event-manager');?></p>

			<!-- Current contained events -->
			<?php if ($contained_event_titles !== []) :?>
				<ul>
					<?php foreach ($contained_event_titles as $contained_event_title) :?>
						<li><?php echo esc_html($contained_event_title);?></li>
					<?php endforeach;?>
				</ul>
			<?php else :?>
				<p class="tmv-explanation tmv-text-small"><?php esc_html_e('No events are part of this container yet.', 'tmv-event-manager');?></p>
			<?php endif;?>

			<!-- Explanation -->
			<p class="tmv-explanation tmv-text-small">
				<?php esc_html_e('Events join this container from their own form, by selecting it as their Container Event. To include events by other users, ask their owners or contact a Reviewer.', 'tmv-event-manager');?>
			</p>
		</div>

		<!---- OCCURRENCES ---->
		<fieldset class="tmv-form-field">

			<!-- Legend with ADD button -->
			<legend class="tmv-form-legend-button">

				<!-- Legend -->
				<span class="tmv-heading-large">
					<?php esc_html_e('Dates and Times*', 'tmv-event-manager');?>
				</span>

				<!-- ADD button -->
				<button
					type="button"
					id="tmv-add-occurrence"
					class="tmv-button tmv-button--small tmv-button--add"
					aria-label="<?php esc_attr_e('Add occurrence', 'tmv-event-manager');?>"
					data-tooltip="<?php esc_attr_e('Add', 'tmv-event-manager');?>"
				></button>

			</legend>

			<!-- Explanation -->
			<p class="tmv-explanation tmv-text-small">
				<?php esc_html_e('Add a separate occurrence for each distinct date or date range.', 'tmv-event-manager');?>
			</p>

			<!-- Occurrences block -->
			<div id="tmv-occurrences-container">
				<?php foreach ($old_occurrences as $index => $occurrence) :?>
					<?php tmv_em_render_occurrence_fields([
						'context'		=> 'form',
						'index'			=> $index,
						'occurrence'	=> $occurrence,
					]);?>
				<?php endforeach;?>
			</div>

		</fieldset>

		<!---- FORMAT ---->
		<fieldset class="tmv-form-field tmv-options">

			<!-- Legend -->
			<legend class="tmv-heading-large">
				<?php esc_html_e('Format*', 'tmv-event-manager');?>
			</legend>

			<!-- Radio buttons -->
			<?php foreach ($formats as $format) :?>
				<label class="tmv-option">
					<input
						type="radio"
						name="tmv_format"
						id="tmv_format_<?php echo esc_attr($format->slug);?>"
						value="<?php echo esc_attr($format->term_id);?>"
						data-slug="<?php echo esc_attr($format->slug);?>"
						required
						<?php checked((string) ($old_values['tmv_format'] ?? ''), (string) $format->term_id);?>
					>
					<?php echo esc_html($format->name);?>
				</label>
			<?php endforeach;?>

		</fieldset>

		<!---- VENUE INFORMATION ---->
		<!-- NOTE: Revealed by JavaScript only for in-person and hybrid events -->
		<fieldset
			id="tmv_venue_fields"
			class="tmv-form-field tmv-hidden"
		>

			<!-- Legend -->
			<legend class="tmv-heading-large">
				<?php esc_html_e('Venue information', 'tmv-event-manager');?>
			</legend>

			<!-- Venue block -->
			<div class="tmv-form-input-block">

				<!-- Venue Name -->
				<div class="tmv-flex-row">
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_venue_name"
							class="tmv-heading"
						>
							<?php esc_html_e('Venue Name*', 'tmv-event-manager');?>
						</label>

						<!-- Dropdown menu -->
						<select
							id="tmv_venue_name"
							class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
							name="tmv_venue_name"
						>

							<!-- Placeholder -->
							<option value="" selected disabled hidden>
								<?php esc_html_e('Select Venue', 'tmv-event-manager');?>
							</option>

							<!-- Pre-established options -->
							<?php foreach ($institutions as $venue_term) :?>
								<?php if (!TMV_EM_Event_Types::is_known_venue_slug($venue_term->slug)) {
									continue;
								}?>
								<option
									value="<?php echo esc_attr($venue_term->slug);?>"
									<?php selected((string) ($old_values['tmv_venue_name'] ?? ''), (string) $venue_term->slug);?>
								>
									<?php echo esc_html($venue_term->name);?>
								</option>
							<?php endforeach;?>

							<!-- 'Other' option -->
							<option
								value="other"
								<?php selected((string) ($old_values['tmv_venue_name'] ?? ''), 'other');?>
							>
								<?php esc_html_e('Other', 'tmv-event-manager');?>
							</option>

						</select>

					</div>
				</div>

				<!-- Building & Room -->
				<!-- NOTE: The two dropdowns are populated by JavaScript from the venue data
				     printed at the bottom of this template -->
				<div
					id="tmv_known_venue_fields"
					class="tmv-hidden"
				>
					<div class="tmv-flex-row">

						<!-- Building -->
						<div class="tmv-flex-col">

							<!-- Label -->
							<label
								for="tmv_venue_building"
								class="tmv-heading"
							>
								<?php esc_html_e('Building', 'tmv-event-manager');?>
							</label>

							<!-- Dropdown menu -->
							<select
								id="tmv_venue_building"
								class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
								name="tmv_venue_building"
								data-current-value="<?php echo esc_attr($old_values['tmv_venue_building'] ?? '');?>"
							>

								<!-- Placeholder -->
								<option value="" selected disabled hidden>
									<?php esc_html_e('Select building', 'tmv-event-manager');?>
								</option>

							</select>

						</div>

						<!-- Room -->
						<div class="tmv-flex-col">

							<!-- Label -->
							<label
								for="tmv_venue_room"
								class="tmv-heading"
							>
								<?php esc_html_e('Room', 'tmv-event-manager');?>
							</label>

							<!-- Dropdown menu -->
							<select
								id="tmv_venue_room"
								class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
								name="tmv_venue_room"
								data-current-value="<?php echo esc_attr($old_values['tmv_venue_room'] ?? '');?>"
							>

								<!-- Placeholder -->
								<option value="" selected disabled hidden>
									<?php esc_html_e('Select room', 'tmv-event-manager');?>
								</option>

							</select>

						</div>

					</div>
				</div>

				<!-- Specify Venue, Address & Notes -->
				<!-- NOTE: Revealed by JavaScript only when "Other" is the selected venue -->
				<div
					id="tmv_other_venue_fields"
					class="tmv-hidden"
				>

					<!-- Specify Venue & Address -->
					<div class="tmv-flex-row">

						<!-- Specify Venue -->
						<div class="tmv-flex-col">

							<!-- Label -->
							<label
								for="tmv_venue_custom_name"
								class="tmv-heading"
							>
								<?php esc_html_e('Specify Venue*', 'tmv-event-manager');?>
							</label>

							<!-- Input box -->
							<input
								type="text"
								id="tmv_venue_custom_name"
								class="tmv-form-input tmv-form-input--full"
								name="tmv_venue_custom_name"
								value="<?php echo esc_attr($old_values['tmv_venue_custom_name'] ?? '');?>"
							>

						</div>

						<!-- Address -->
						<div class="tmv-flex-col">

							<!-- Label -->
							<label
								for="tmv_venue_address"
								class="tmv-heading"
							>
								<?php esc_html_e('Address', 'tmv-event-manager');?>
							</label>

							<!-- Input box -->
							<input
								type="text"
								id="tmv_venue_address"
								class="tmv-form-input tmv-form-input--full"
								name="tmv_venue_address"
								value="<?php echo esc_attr($old_values['tmv_venue_address'] ?? '');?>"
							>

						</div>

					</div>

					<!-- Venue notes -->
					<div class="tmv-flex-row">
						<div class="tmv-flex-col">

							<!-- Label -->
							<label
								for="tmv_venue_notes"
								class="tmv-heading"
							>
								<?php esc_html_e('Notes about the Venue', 'tmv-event-manager');?>
							</label>

							<!-- Input box -->
							<textarea
								id="tmv_venue_notes"
								class="tmv-form-input tmv-form-input--large"
								name="tmv_venue_notes"
								rows="4"
								maxlength="3000"
							><?php echo esc_textarea($old_values['tmv_venue_notes'] ?? '');?></textarea>

							<!-- Character counter -->
							<p
								class="tmv-form-counter"
								data-tmv-counter-for="tmv_venue_notes"
							>
								<?php esc_html_e('0 / 3000 characters', 'tmv-event-manager');?>
							</p>

						</div>
					</div>

				</div>

			</div>

		</fieldset>

		<!---- VIDEOCONFERENCE INFORMATION ---->
		<!-- NOTE: Revealed by JavaScript only for hybrid and online events -->
		<fieldset
			id="tmv_online_fields"
			class="tmv-form-field tmv-hidden"
		>

			<!-- Legend -->
			<legend class="tmv-heading-large">
				<?php esc_html_e('Videoconference information', 'tmv-event-manager');?>
			</legend>

			<!-- Videoconference block -->
			<div class="tmv-form-input-block">

				<!-- Videoconference platform & URL -->
				<div class="tmv-flex-row">

					<!-- Videoconference platform -->
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_online_platform"
							class="tmv-heading"
						>
							<?php esc_html_e('Videoconference Platform', 'tmv-event-manager');?>
						</label>

						<!-- Input box -->
						<input
							type="text"
							id="tmv_online_platform"
							class="tmv-form-input tmv-form-input--full"
							name="tmv_online_platform"
							value="<?php echo esc_attr($old_values['tmv_online_platform'] ?? '');?>"
						>

					</div>

					<!-- Videoconference URL -->
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_online_url"
							class="tmv-heading"
						>
							<?php esc_html_e('Videoconference URL', 'tmv-event-manager');?>
						</label>

						<!-- Input box -->
						<input
							type="url"
							id="tmv_online_url"
							class="tmv-form-input tmv-form-input--full"
							name="tmv_online_url"
							placeholder="https://example.org"
							value="<?php echo esc_attr($old_values['tmv_online_url'] ?? '');?>"
						>

						<!-- Notes -->
						<div class="tmv-notes">
							<?php echo wp_kses_post(__(
								'If inserted here, the videoconference URL will be publicly accessible.<br>',
								'tmv-event-manager'
							));?>
							<?php echo wp_kses_post(__(
								'If you want it to be visible only in e-mail reminders for the corresponding event, please leave this field empty and insert the videoconference URL in <strong><em>Notes about the videoconference</em></strong>.',
								'tmv-event-manager'
							));?>
						</div>

					</div>

				</div>

				<!-- Videoconference notes -->
				<div class="tmv-flex-row">
					<div class="tmv-flex-col">

						<!-- Label -->
						<label
							for="tmv_online_notes"
							class="tmv-heading"
						>
							<?php esc_html_e('Notes about the Videoconference', 'tmv-event-manager');?>
						</label>

						<!-- Input box -->
						<textarea
							id="tmv_online_notes"
							class="tmv-form-input tmv-form-input--large"
							name="tmv_online_notes"
							rows="6"
							maxlength="3000"
						><?php echo esc_textarea($old_values['tmv_online_notes'] ?? '');?></textarea>

						<!-- Notes and character counter -->
						<div class="tmv-form-footer">

							<!-- Notes -->
							<div class="tmv-notes">
								<?php esc_html_e('These notes will not appear on the public view of the TMV, but only in e-mail reminders for the corresponding event.', 'tmv-event-manager');?>
							</div>

							<!-- Character counter -->
							<p
								class="tmv-form-counter"
								data-tmv-counter-for="tmv_online_notes"
							>
								<?php esc_html_e('0 / 3000 characters', 'tmv-event-manager');?>
							</p>

						</div>

					</div>
				</div>

			</div>

		</fieldset>

		<!---- ORGANIZERS ---->
		<fieldset class="tmv-form-field">

			<!-- Legend with ADD button -->
			<legend class="tmv-form-legend-button">

				<!-- Legend -->
				<span class="tmv-heading-large">
					<?php esc_html_e('Organizers', 'tmv-event-manager');?>
				</span>

				<!-- ADD button -->
				<button
					type="button"
					id="tmv-add-organizer"
					class="tmv-button tmv-button--small tmv-button--add"
					aria-label="<?php esc_attr_e('Add organizer', 'tmv-event-manager');?>"
					data-tooltip="<?php esc_attr_e('Add', 'tmv-event-manager');?>"
				></button>

			</legend>

			<!-- Organizer block -->
			<div id="tmv-organizers-container">
				<?php foreach ($old_organizers as $index => $organizer) :?>
					<?php tmv_em_render_person_fields([
						'context'	=> 'form',
						'type'		=> 'organizer',
						'index'		=> $index,
						'person'	=> $organizer,
					]);?>
				<?php endforeach;?>
			</div>

		</fieldset>

		<!---- RESEARCH AREAS ---->
		<div class="tmv-form-field">
			<fieldset class="tmv-form-input--full">

				<!-- Legend -->
				<legend class="tmv-heading-large">
					<?php esc_html_e('Research Areas', 'tmv-event-manager');?>
				</legend>

				<!-- Options -->
				<div class="tmv-options">
					<?php foreach ($research_areas as $research_area) :?>
						<label class="tmv-option">
							<input
								type="checkbox"
								name="tmv_research_areas[]"
								value="<?php echo esc_attr($research_area->term_id);?>"
								data-slug="<?php echo esc_attr($research_area->slug);?>"
								<?php checked(in_array((string) $research_area->term_id, array_map('strval', $old_research_area_values), true));?>
							>
							<?php echo esc_html($research_area->name);?>
						</label>
					<?php endforeach;?>
				</div>

			</fieldset>
		</div>

		<!---- CONTACT E-MAIL ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_contact_email"
				class="tmv-heading-large"
			>
				<?php esc_html_e('Contact E-mail', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="email"
				id="tmv_contact_email"
				name="tmv_contact_email"
				placeholder="name@example.com"
				class="tmv-form-input tmv-form-input--full"
				value="<?php echo esc_attr($old_values['tmv_contact_email'] ?? '');?>"
			>

		</div>

		<!---- GENERAL NOTES ABOUT THE EVENT ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_notes"
				class="tmv-heading-large"
			>
				<?php esc_html_e('General notes about the event', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<textarea
				id="tmv_notes"
				name="tmv_notes"
				rows="8"
				maxlength="5000"
				class="tmv-form-input tmv-form-input--large"
			><?php echo esc_textarea($old_values['tmv_notes'] ?? '');?></textarea>

			<!-- Character counter -->
			<p
				class="tmv-form-counter"
				data-tmv-counter-for="tmv_notes"
			>
				<?php esc_html_e('0 / 5000 characters', 'tmv-event-manager');?>
			</p>

		</div>

		<!---- NOTES TO REVIEWER ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_notes_to_reviewer"
				class="tmv-heading-large"
			>
				<?php esc_html_e('Editorial notes to Reviewers', 'tmv-event-manager');?>
			</label>

			<!-- Explanation -->
			<p class="tmv-explanation tmv-text-small">
				<?php esc_html_e('Use this field to provide information that may be useful during the review process.', 'tmv-event-manager');?>
			</p>

			<!-- Input box -->
			<textarea
				id="tmv_notes_to_reviewer"
				name="tmv_notes_to_reviewer"
				rows="8"
				maxlength="2000"
				class="tmv-form-input tmv-form-input--large"
			><?php echo esc_textarea($old_values['tmv_notes_to_reviewer'] ?? '');?></textarea>

			<!-- Notes and character counter -->
			<div class="tmv-form-footer">

				<!-- Notes -->
				<div class="tmv-notes">
					<?php esc_html_e('These notes will be visible only to the editorial team and will not be published.', 'tmv-event-manager');?>
					<?php esc_html_e('They stay attached to the event until you change or delete them. If you are resubmitting an event, please replace any note that no longer applies.', 'tmv-event-manager');?>
				</div>

				<!-- Character counter -->
				<p
					class="tmv-form-counter"
					data-tmv-counter-for="tmv_notes_to_reviewer"
				>
					<?php esc_html_e('0 / 2000 characters', 'tmv-event-manager');?>
				</p>

			</div>

		</div>

		<!---- SUBMIT BUTTON ---->
		<div class="tmv-form-actions">
			<input
				type="submit"
				class="tmv-button tmv-button--large"
				value="<?php echo esc_attr($is_edit_mode ? __('Update Event', 'tmv-event-manager') : __('Submit Event', 'tmv-event-manager'));?>"
			>
		</div>

	</form>
</div>


<!------ TEMPLATE: SPEAKER BLOCK ------>
<template id="tmv-speaker-template">
	<?php tmv_em_render_person_fields([
		'context'	=> 'form',
		'type'		=> 'speaker',
		'index'		=> '__INDEX__',
	]);?>
</template>

<!------ TEMPLATE: OCCURRENCE BLOCK ------>
<template id="tmv-occurrence-template">
	<?php tmv_em_render_occurrence_fields([
		'context'	=> 'form',
		'index'		=> '__INDEX__',
	]);?>
</template>

<!------ TEMPLATE: ORGANIZER BLOCK ------>
<template id="tmv-organizer-template">
	<?php tmv_em_render_person_fields([
		'context'	=> 'form',
		'type'		=> 'organizer',
		'index'		=> '__INDEX__',
	]);?>
</template>


<!------ SCRIPT: EVENT AUTOCOMPLETE CONFIGURATION ------>
<?php

/* NOTE: The already selected relationships travel with the configuration, so that the
   JavaScript can restore them when the form is reloaded after a failed submit */
$autocomplete_config = TMV_EM_Event_Relationships::get_autocomplete_config(absint($edit_event_id), false);

$autocomplete_config['selected_container_items'] = $selected_container_event !== [] ? [$selected_container_event] : [];
$autocomplete_config['selected_contained_items'] = $selected_contained_events;
?>
<script
	type="application/json"
	id="tmv-relationship-autocomplete-config"
>
	<?php echo wp_json_encode($autocomplete_config);?>
</script>

<!------ SCRIPT: VENUE CONFIGURATION DATA ------>
<script
	type="application/json"
	id="tmv_venue_data"
>
	<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data());?>
</script>
