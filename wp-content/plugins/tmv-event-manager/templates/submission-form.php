<?php
if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- ===================================
     TEMPLATE: EVENT SUBMISSION FORM
==================================== -->

<?php
/* -------- OLD VALUES -------- */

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

if (empty($old_occurrences)) {
	$old_occurrences = [
		[
			'date_start'   => $old_values['tmv_date_start'] ?? '',
			'date_end'     => $old_values['tmv_date_end'] ?? '',
			'time_start'   => $old_values['tmv_time_start'] ?? '',
			'time_end'     => $old_values['tmv_time_end'] ?? '',
			'is_multi_day' => $old_values['tmv_is_multi_day'] ?? '',
			'has_time'     => $old_values['tmv_has_time'] ?? '',
		],
	];
}

/* Container event */
$old_container_event_id  = isset($old_values['tmv_container_event_id']) ? (string) $old_values['tmv_container_event_id'] : '';

$selected_container_event = [];

if ((int) $old_container_event_id > 0) {
	$selected_container_event = TMV_EM_Event_Relationships::get_event_reference((int) $old_container_event_id);
}

/* Contained events */
$old_contained_event_ids = $old_values['tmv_contained_event_ids'] ?? [];

if (!is_array($old_contained_event_ids)) {
	$old_contained_event_ids = $old_contained_event_ids !== '' ? [$old_contained_event_ids] : [];
}

$old_contained_event_ids = array_map('strval', $old_contained_event_ids);

$selected_contained_events = TMV_EM_Event_Relationships::get_event_references(array_map('absint', $old_contained_event_ids));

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

<div class="tmv-form-wrapper">
	<?php echo wp_kses_post($message); ?>

	<!------ REVIEW NOTE ------>
	<?php if (!empty($correction_warning['review_note'])) : ?>
		<div
			class="tmv-notice tmv-notice--warning"
			role="alert"
		>
			<p><?php echo esc_html_e('A Reviewer has requested some changes before this event can be published.<br>Please review the following note and update the event accordingly.', 'tmv-event-manager');?></p>

			<!-- Note text -->
			<div class="tmv-notice__note">
				<?php echo wp_kses_post(wpautop($correction_warning['review_note']));?>
			</div>
		</div>

	<?php endif; ?>

	<!------ FORM ------>
	<form
		method="post"
		class="tmv-form tmv-wrapper tmv-wrapper--large"
		action="<?php echo esc_url(remove_query_arg('tmv_form_status')); ?>"
	>
		
		<!---- NONCE ---->
		<?php wp_nonce_field(self::NONCE_ACTION, 'tmv_public_event_form_nonce'); ?>

		<!---- ANTI-SPAM FIELDS ---->

		<!-- Honeypot field -->
		<input
			type="text"
			name="tmv_honeypot"
			value=""
			autocomplete="off"
			class="tmv-form-honeypot"
		>
		
		<input
			type="hidden"
			name="tmv_public_event_form_submitted"
			value="1"
		>
		
		<input
			type="hidden"
			name="tmv_event_id"
			value="<?php echo esc_attr($edit_event_id ?? 0);?>"
		>

		<!---- EVENT TITLE ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_title"
				class="tmv-heading-large"
			>
				<?php echo esc_html_e('Title*', 'tmv-event-manager');?>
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
				data-tmv-counter-for="tmv_title">
				<?php echo esc_html_e('0 / 250 characters', 'tmv-event-manager');?>
			</p>
			
		</div>

		<!---- ABSTRACT ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_abstract"
				class="tmv-heading-large"
			>
				<?php echo esc_html_e('Abstract', 'tmv-event-manager');?>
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
				<?php echo esc_html_e('0 / 5000 characters', 'tmv-event-manager');?>
			</p>
			
		</div>

		<!---- SPEAKERS ---->
		<fieldset
			id="tmv-speakers-fieldset"
			class="tmv-form-field">

			<!-- Legend with ADD button -->
			<legend class="tmv-form-legend-button">

				<!-- Legend -->
				<span class="tmv-heading-large"><?php echo esc_html_e('Speakers', 'tmv-event-manager');?></span>

				<!-- ADD button -->
				<button
					type="button"
					id="tmv-add-speaker"
					class="tmv-button tmv-button--small tmv-button--add"
					aria-label="<?php echo esc_attr__('Add speaker', 'tmv-event-manager');?>"
					data-tooltip="<?php echo esc_attr__('Add', 'tmv-event-manager');?>"
				>
					+
				</button>
				
			</legend>

			<!-- Speaker block -->
			<div id="tmv-speakers-container">
				<?php foreach ($old_speakers as $index => $speaker) :?>
					<div class="tmv-form-input-block">

						<!-- Speaker number + REMOVE button  -->
						<div class="tmv-form-input-block-header">

							<!-- Speaker number  -->
							<span class="tmv-heading-large">
								<span><?php echo esc_html_e('Speaker ', 'tmv-event-manager');?></span>
								<span class="tmv-item-number"></span>
							</span>

							<!-- REMOVE button -->
							<button
								type="button"
								class="tmv-button tmv-button--small tmv-button--remove"
								aria-label="<?php echo esc_attr__('Remove speaker', 'tmv-event-manager');?>"
								data-tooltip="<?php echo esc_attr__('Remove', 'tmv-event-manager');?>"
							>
								−
							</button>
							
						</div>

						<!-- First and Last Name -->
						<div class="tmv-flex-row">

							<!-- First Name -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_first_name"
									class="tmv-heading"
								>
									<?php echo esc_html_e('First Name*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_first_name"
									class="tmv-form-input tmv-form-input--full"
									type="text"
									name="tmv_speakers[<?php echo esc_attr($index);?>][first_name]"
									value="<?php echo esc_attr($speaker['first_name'] ?? '');?>"
									required
								>
	
							</div>

							<!-- Last Name -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_last_name"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Last Name*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_last_name"
									class="tmv-form-input tmv-form-input--full"
									type="text"
									name="tmv_speakers[<?php echo esc_attr($index);?>][last_name]"
									value="<?php echo esc_attr($speaker['last_name'] ?? '');?>"
									required
								>
	
							</div>
							
						</div>

						<!-- Affiliation and E-mail -->
						<div class="tmv-flex-row">

							<!-- Affiliation -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_affiliation"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Affiliation', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_affiliation"
									class="tmv-form-input tmv-form-input--full"
									type="text"
									name="tmv_speakers[<?php echo esc_attr($index);?>][affiliation]"
									value="<?php echo esc_attr($speaker['affiliation'] ?? '');?>"
								>
	
							</div>

							<!-- E-mail -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_email"
									class="tmv-heading"
								>
									<?php echo esc_html_e('E-mail', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_email"
									class="tmv-form-input tmv-form-input--full"
									type="email"
									name="tmv_speakers[<?php echo esc_attr($index);?>][email]"
									placeholder="name@example.com"
									value="<?php echo esc_attr($speaker['email'] ?? '');?>"
								>
	
							</div>
							
						</div>

						<!-- Personal website -->
						<div class="tmv-flex-row">
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_website"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Personal Website', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_website"
									class="tmv-form-input tmv-form-input--full"
									type="url"
									name="tmv_speakers[<?php echo esc_attr($index);?>][website]"
									placeholder="https://example.com"
									value="<?php echo esc_attr($speaker['website'] ?? '');?>"
								>
	
							</div>
						</div>
						
						<!-- In Trieste from/until -->
						<div class="tmv-flex-row">

							<!-- In Trieste from -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_start"
									class="tmv-heading"
								>
									<?php echo esc_html_e('In Trieste from', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_start"
									class="tmv-form-input tmv-form-input--full"
									type="date"
									name="tmv_speakers[<?php echo esc_attr($index);?>][presence_date_start]"
									value="<?php echo esc_attr($speaker['presence_date_start'] ?? '');?>"
								>
	
							</div>

							<!-- In Trieste until -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_end"
									class="tmv-heading"
								>
									<?php echo esc_html_e('In Trieste until', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_end"
									class="tmv-form-input tmv-form-input--full"
									type="date"
									name="tmv_speakers[<?php echo esc_attr($index);?>][presence_date_end]"
									value="<?php echo esc_attr($speaker['presence_date_end'] ?? '');?>"
								>
	
							</div>
							
						</div>
						
					</div>
				<?php endforeach; ?>
			</div>
			
		</fieldset>

		<!---- INSTITUTIONS AND EVENT TYPE ---->
		<div class="tmv-form-field tmv-flex-row">
			
			<!-- Institutions -->
			<div class="tmv-flex-col">
				<fieldset class="tmv-form-input--full">

					<!-- Legend -->
					<legend class="tmv-heading-large">
						<?php echo esc_html_e('Organizing Institutions*', 'tmv-event-manager');?>
					</legend>

					<!-- Options -->
					<div class="tmv-options">
						<?php foreach ($institutions as $institution) : ?>
							<label class="tmv-option">
								<input
									type="checkbox"
									name="tmv_institutions[]"
									value="<?php echo esc_attr($institution->term_id);?>"
									data-slug="<?php echo esc_attr($institution->slug);?>"
									<?php checked(in_array((string) $institution->term_id, array_map('strval', $old_institution_values), true));?>
								>
								<?php echo esc_html($institution->name); ?>
							</label>
						<?php endforeach; ?>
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
					<?php echo esc_html_e('Event Type*', 'tmv-event-manager');?>
				</label>

				<!-- Dropdown menu -->
				<select
					id="tmv_event_type"
					name="tmv_event_type"
					class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
					required
				>
					<!-- Placeholder -->
					<option value="" selected disabled hidden>
						<?php echo esc_html_e('Select and event type', 'tmv-event-manager');?>
					</option>

					<!-- Valid options -->
					<?php if (!is_wp_error($event_types)) : ?>
						<?php foreach ($event_types as $event_type) : ?>
							<option
								value="<?php echo esc_attr($event_type->term_id);?>"
								data-event-type-slug="<?php echo esc_attr($event_type->slug); ?>"
								data-event-role="<?php echo esc_attr(
									TMV_EM_Event_Relationships::is_single_event_type($event_type->slug)
											? 'single'
											: ( TMV_EM_Event_Relationships::is_container_event_type($event_type->slug) ? 'container' : '')
								);?>"
								<?php selected($old_event_type_value, (string) $event_type->term_id);?>
							>
								<?php echo esc_html($event_type->name);?>
							</option>
						<?php endforeach; ?>
					<?php endif; ?>

				</select>
				
			</div>
			
		</div>

		<!---- CONTAINER EVENT ---->
		<div
			id="tmv-single-event-relationship"
			class="tmv-form-field tmv-hidden"
		>

			<!-- Label -->
			<label
				for="tmv_container_event_search"
				class="tmv-heading-large"
			>
				<?php echo esc_html_e('Container Event', 'tmv-event-manager');?>
			</label>

			<!-- Explanation -->
			<div class="tmv-explanation tmv-text-small">
				<?php echo esc_html_e('Start typing and select one compatible container event.', 'tmv-event-manager');?>
			</div>

			<!-- Autocomplete block -->
			<div
				id="tmv-container-event-autocomplete"
				class="tmv-form-autocomplete"
			>

				<!-- Autocomplete input box -->
				<input
					type="text"
					id="tmv_container_event_search"
					class="tmv-form-input tmv-form-input--full tmv-autocomplete-input"
					placeholder="Start typing an event title"
					autocomplete="off"
					aria-autocomplete="list"
					aria-controls="tmv-container-event-results"
					aria-expanded="false"
				>

				<!-- Autocomplete results -->
				<div
					id="tmv-container-event-results"
					class="tmv-autocomplete-results tmv-hidden"
					role="listbox"
				></div>

				<!-- Autocomplete selected events -->
				<div
					id="tmv-container-event-selected"
					class="tmv-autocomplete-selected"
				></div>

				<!-- Autocomplete hidden inputs -->
				<div
					id="tmv-container-event-hidden-inputs"
					class="tmv-autocomplete-hidden-inputs"
				></div>
				
			</div>
			
		</div>

		<!---- CONTAINED EVENTS ---->
		<div
			id="tmv-container-event-relationship"
			class="tmv-form-field tmv-hidden"
		>
			<fieldset>

				<!-- Label -->
				<legend class="tmv-heading-large">
					<?php echo esc_html_e('Contained Events', 'tmv-event-manager');?>
				</legend>

				<!-- Explanation -->
				<div class="tmv-explanation tmv-text-small">
					<?php echo esc_html_e('Start typing and select one or more compatible single events.', 'tmv-event-manager');?>
				</div>

				<!-- Autocomplete block -->
				<div
					id="tmv-contained-events-autocomplete"
					class="tmv-form-autocomplete"
				>

					<!-- Autocomplete input box -->
					<input
						type="text"
						id="tmv_contained_events_search"
						class="tmv-form-input tmv-form-input--full tmv-autocomplete-input"
						placeholder="Start typing an event title"
						autocomplete="off"
						aria-autocomplete="list"
						aria-controls="tmv-contained-events-results"
						aria-expanded="false"
					>

					<!-- Autocomplete results -->
					<div
						id="tmv-contained-events-results"
						class="tmv-autocomplete-results tmv-hidden"
						role="listbox"
					></div>

					<!-- Autocomplete selected events -->
					<div
						id="tmv-contained-events-selected"
						class="tmv-autocomplete-selected"
					></div>

					<!-- Autocomplete hidden inputs -->
					<div id="tmv-contained-events-hidden-inputs"></div>
					
				</div>
		
				<p
					id="tmv-no-compatible-contained-events"
					class="tmv-hidden"
				>
					<?php echo esc_html_e('No compatible single events are currently available.', 'tmv-event-manager');?>
				</p>
				
			</fieldset>
		</div>

		<!---- OCCURRENCES ---->
		<fieldset
			id="tmv-occurrences-fieldset"
			class="tmv-form-field"
		>


			<!-- Legend with ADD button -->
			<legend class="tmv-form-legend-button">

				<!-- Legend -->
				<span class="tmv-heading-large">
					<?php echo esc_html_e('Dates and Times*', 'tmv-event-manager');?>
				</span>

				<!-- ADD button -->
				<button
					type="button"
					id="tmv-add-occurrence"
					class="tmv-button tmv-button--small tmv-button--add"
					aria-label="<?php echo esc_attr__('Add occurrence', 'tmv-event-manager');?>"
					data-tooltip="<?php echo esc_attr__('Add', 'tmv-event-manager');?>"
				>
					+
				</button>
				
			</legend>

			<!-- Explanation -->
			<p class="tmv-explanation tmv-text-small">
				<?php echo esc_html_e('Add a separate occurrence for each distinct date or date range.', 'tmv-event-manager');?>
			</p>

			<!-- Occurrences container -->
			<div id="tmv-occurrences-container">
				<?php foreach ($old_occurrences as $index => $occurrence) :?>

					<!-- Single occurrence block -->
					<div class="tmv-form-input-block">

						<!-- Occurrence number + REMOVE button  -->
						<div class="tmv-form-input-block-header">

							<!-- Occurrence number  -->
							<span class="tmv-heading-large">
								<span><?php echo esc_html_e('Occurrence ', 'tmv-event-manager');?></span>
								<span class="tmv-item-number"></span>
							</span>

							<!-- REMOVE button -->
							<button
								type="button"
								class="tmv-button tmv-button--small tmv-button--remove"
								aria-label="<?php echo esc_attr__('Remove occurrence', 'tmv-event-manager');?>"
								data-tooltip="<?php echo esc_attr__('Remove', 'tmv-event-manager');?>"
							>
								−
							</button>
							
						</div>

						<!-- Start & End Date -->
						<div class="tmv-flex-row">

							<!-- Start Date -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_occurrence_<?php echo esc_attr($index);?>_date_start"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Start Date*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									type="date"
									id="tmv_occurrence_<?php echo esc_attr($index);?>_date_start"
									name="tmv_occurrences[<?php echo esc_attr($index);?>][date_start]"
									class="tmv-form-input tmv-form-input--full"
									value="<?php echo esc_attr($occurrence['date_start'] ?? '');?>"
									required
								>
	
							</div>

							<!-- End Date -->
							<div
								class="tmv-flex-col tmv-hidden"
								data-tmv-occurrence-end-date
							>

								<!-- Label -->
								<label
									for="tmv_occurrence_<?php echo esc_attr($index);?>_date_end"
									class="tmv-heading"
								>
									<?php echo esc_html_e('End Date*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									type="date"
									id="tmv_occurrence_<?php echo esc_attr($index);?>_date_end"
									name="tmv_occurrences[<?php echo esc_attr($index);?>][date_end]"
									class="tmv-form-input tmv-form-input--full"
									value="<?php echo esc_attr($occurrence['date_end'] ?? '');?>"
								>
	
							</div>
							
						</div>

						<!-- Start & End Time -->
						<div
							class="tmv-flex-row tmv-hidden"
							data-tmv-occurrence-time-block
						>

							<!-- Start Time -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_occurrence_<?php echo esc_attr($index);?>_time_start"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Start Time*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									type="time"
									id="tmv_occurrence_<?php echo esc_attr($index);?>_time_start"
									name="tmv_occurrences[<?php echo esc_attr($index);?>][time_start]"
									class="tmv-form-input tmv-form-input--full"
									value="<?php echo esc_attr($occurrence['time_start'] ?? '');?>"
								>
	
							</div>

							<!-- End Time -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_occurrence_<?php echo esc_attr($index);?>_time_end"
									class="tmv-heading"
								>
									<?php echo esc_html_e('End Time*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									type="time"
									id="tmv_occurrence_<?php echo esc_attr($index);?>_time_end"
									name="tmv_occurrences[<?php echo esc_attr($index);?>][time_end]"
									class="tmv-form-input tmv-form-input--full"
									value="<?php echo esc_attr($occurrence['time_end'] ?? '');?>"
								>
	
							</div>
							
						</div>

						<!-- Occurrence options -->
						<fieldset class="tmv-options">

							<!-- Multi-day occurrence -->
							<label class="tmv-option">
								<input
									type="checkbox"
									name="tmv_occurrences[<?php echo esc_attr($index);?>][is_multi_day]"
									value="1"
									class="tmv-occurrence-multi-day"
									<?php checked(!empty($occurrence['is_multi_day']));?>
								>
								<?php echo esc_html_e('Multi-day occurrence', 'tmv-event-manager');?>
							</label>

							<!-- Specify time -->
							<label class="tmv-option">
								<input
									type="checkbox"
									name="tmv_occurrences[<?php echo esc_attr($index);?>][has_time]"
									value="1"
									class="tmv-occurrence-has-time"
									<?php checked(!empty($occurrence['has_time']));?>
								>
								<?php echo esc_html_e('Specify time', 'tmv-event-manager');?>
							</label>
							
						</fieldset>
						
					</div>
				
				<?php endforeach; ?>
			</div>
			
		</fieldset>

		<!---- FORMAT ---->
		<fieldset class="tmv-form-field tmv-options">

			<!-- Legend -->
			<legend class="tmv-heading-large">
				<?php echo esc_html_e('Format*', 'tmv-event-manager');?>
			</legend>

			<!-- Radio buttons -->
			<?php foreach ($formats as $format) : ?>
				<label class="tmv-option">
					<input
						type="radio"
						name="tmv_format"
						id="tmv_format_<?php echo esc_attr($format->slug);?>"
						value="<?php echo esc_attr($format->term_id);?>"
						data-slug="<?php echo esc_attr($format->slug);?>"
						required
						<?php checked((string) ($old_values['tmv_format'] ?? ''), (string) $format->term_id); ?>
					>
					<?php echo esc_html($format->name);?>
				</label>
			<?php endforeach;?>

		</fieldset>

		<!---- VENUE INFORMATION ---->
		<fieldset
			id="tmv_venue_fields"
			class="tmv-form-field tmv-hidden"
		>

			<!-- Legend -->
			<legend class="tmv-heading-large">
				<?php echo esc_html_e('Venue information', 'tmv-event-manager');?>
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
							<?php echo esc_html_e('Venue name*', 'tmv-event-manager');?>
						</label>
	
						<!-- Dropdown menu -->
						<select
							id="tmv_venue_name"
							class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
							name="tmv_venue_name"
						>
	
							<!-- Placeholder -->
							<option value="" selected disabled hidden>
								<?php echo esc_html_e('Select venue', 'tmv-event-manager');?>
							</option>
	
							<!-- Pre-established options -->
							<?php $venue_terms = get_terms([
								'taxonomy'   => 'tmv_institution',
								'hide_empty' => false,
							]);
							if (!is_wp_error($venue_terms)) :
								foreach ($venue_terms as $venue_term) :?>
									<option
										value="<?php echo esc_attr($venue_term->slug);?>"
										data-term-id="<?php echo esc_attr($venue_term->term_id);?>"
										<?php selected((string) ($old_values['tmv_venue_name'] ?? ''), (string) $venue_term->slug);?>
									>
										<?php echo esc_html($venue_term->name);?>
									</option>
								<?php endforeach;
							endif;?>
	
							<!-- 'Other' option -->
							<option
								value="other"
								<?php selected((string) ($old_values['tmv_venue_name'] ?? ''), 'other');?>
							>
								<?php echo esc_html_e('Other', 'tmv-event-manager');?>
							</option>
							
						</select>
						
					</div>
				</div>

				<!-- Building & Room -->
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
								<?php echo esc_html_e('Building', 'tmv-event-manager');?>
							</label>

							<!-- Dropdown menu -->
							<select
								id="tmv_venue_building"
								class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
								name="tmv_venue_building"
								data-old-value="<?php echo esc_attr($old_values['tmv_venue_building'] ?? '');?>"
							>
								<option value="" selected disabled hidden>
									<?php echo esc_html_e('Select building', 'tmv-event-manager');?>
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
								<?php echo esc_html_e('Room', 'tmv-event-manager');?>
							</label>

							<!-- Dropdown menu -->
							<select
								id="tmv_venue_room"
								class="tmv-form-input tmv-form-input--full tmv-form-input--dropdown"
								name="tmv_venue_room"
								data-old-value="<?php echo esc_attr($old_values['tmv_venue_room'] ?? '');?>"
							>
								<option value="" selected disabled hidden>
									<?php echo esc_html_e('Select room', 'tmv-event-manager');?>
								</option>
							</select>
							
						</div>
						
					</div>
				</div>

				<!-- Specify Venue, Address & Notes -->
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
								<?php echo esc_html_e('Specify venue*', 'tmv-event-manager');?>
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
								<?php echo esc_html_e('Address', 'tmv-event-manager');?>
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
								<?php echo esc_html_e('Notes about the venue', 'tmv-event-manager');?>
							</label>
	
							<!-- Input box -->
							<textarea
								id="tmv_venue_notes"
								class="tmv-form-input tmv-form-input--large"
								name="tmv_venue_notes"
								rows="4"
								maxlength="3000"
							><?php echo esc_textarea($old_values['tmv_venue_notes'] ?? ''); ?></textarea>
							
							<!-- Character counter -->
							<p
								class="tmv-form-counter"
								data-tmv-counter-for="tmv_venue_notes"
							>
								<?php echo esc_html_e('0 / 3000 characters', 'tmv-event-manager');?>
							</p>
							
						</div>
					</div>
					
				</div>
				
			</div>
			
		</fieldset>

		<!---- VIDEOCONFERENCE INFORMATION ---->
		<fieldset
			id="tmv_online_fields"
			class="tmv-form-field tmv-hidden"
		>

			<!-- Legend -->
			<legend class="tmv-heading-large">
				<?php echo esc_html_e('Videoconference information', 'tmv-event-manager');?>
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
							<?php echo esc_html_e('Videoconference platform', 'tmv-event-manager');?>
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
							<?php echo esc_html_e('Videoconference URL', 'tmv-event-manager');?>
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
							<?php echo esc_html_e('If inserted here, the videoconference URL will be publicly accessible.<br>', 'tmv-event-manager');?>
							<?php echo esc_html_e('If you want it to be visible only in e-mail reminders for the corresponding event, please leave this field empty and insert the videoconference URL in <strong><em>Notes about the videoconference</em></strong>.', 'tmv-event-manager');?>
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
							<?php echo esc_html_e('Notes about the videoconference', 'tmv-event-manager');?>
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
								<?php echo esc_html_e('These notes will not appear on the public view of the TMV, but only in e-mail reminders for the corresponding event.', 'tmv-event-manager');?>
							</div>

							<p
								class="tmv-form-counter"
								data-tmv-counter-for="tmv_online_notes"
							>
								<?php echo esc_html_e('0 / 3000 characters', 'tmv-event-manager');?>
							</p>
							
						</div>
						
					</div>
				</div>

			</div>
			
		</fieldset>

		<!---- ORGANIZERS ---->
		<fieldset
			id="tmv-organizers-fieldset"
			class="tmv-form-field">

			<!-- Legend with ADD button -->
			<legend class="tmv-form-legend-button">

				<!-- Legend -->
				<span class="tmv-heading-large">
					<?php echo esc_html_e('Organizers', 'tmv-event-manager');?>
				</span>

				<!-- ADD button -->
				<button
					type="button"
					id="tmv-add-organizer"
					class="tmv-button tmv-button--small tmv-button--add"
					aria-label="<?php echo esc_attr__('Add organizer', 'tmv-event-manager');?>"
					data-tooltip="<?php echo esc_attr__('Add', 'tmv-event-manager');?>"
				>
					+
				</button>
				
			</legend>

			<!-- Organizer block -->
			<div id="tmv-organizers-container">
				<?php foreach ($old_organizers as $index => $organizer) :?>
					<div class="tmv-form-input-block">

						<!-- Organizer number + REMOVE button  -->
						<div class="tmv-form-input-block-header">

							<!-- Organizer number  -->
							<span class="tmv-heading-large">
								<span><?php echo esc_html_e('Organizer ', 'tmv-event-manager');?></span>
								<span class="tmv-item-number"></span>
							</span>

							<!-- REMOVE button -->
							<button
								type="button"
								class="tmv-button tmv-button--small tmv-button--remove"
								aria-label="<?php echo esc_attr__('Remove speaker', 'tmv-event-manager');?>"
								data-tooltip="<?php echo esc_attr__('Remove', 'tmv-event-manager');?>"
							>
								−
							</button>
							
						</div>

						<!-- First and Last Name -->
						<div class="tmv-flex-row">

							<!-- First Name -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_organizer_<?php echo esc_attr($index);?>_first_name"
									class="tmv-heading"
								>
									<?php echo esc_html_e('First Name*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_organizer_<?php echo esc_attr($index);?>_first_name"
									class="tmv-form-input tmv-form-input--full"
									type="text"
									name="tmv_organizers[<?php echo esc_attr($index);?>][first_name]"
									value="<?php echo esc_attr($organizer['first_name'] ?? '');?>"
									required
								>
	
							</div>

							<!-- Last Name -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_organizer_<?php echo esc_attr($index);?>_last_name"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Last Name*', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_organizer_<?php echo esc_attr($index);?>_last_name"
									class="tmv-form-input tmv-form-input--full"
									type="text"
									name="tmv_organizers[<?php echo esc_attr($index);?>][last_name]"
									value="<?php echo esc_attr($organizer['last_name'] ?? '');?>"
									required
								>
	
							</div>
							
						</div>

						<!-- Affiliation and E-mail -->
						<div class="tmv-flex-row">

							<!-- Affiliation -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_organizer_<?php echo esc_attr($index);?>_affiliation"
									class="tmv-heading"
								>
									<?php echo esc_html_e('Affiliation', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_organizer_<?php echo esc_attr($index);?>_affiliation"
									class="tmv-form-input tmv-form-input--full"
									type="text"
									name="tmv_organizers[<?php echo esc_attr($index);?>][affiliation]"
									value="<?php echo esc_attr($organizer['affiliation'] ?? '');?>"
								>
	
							</div>

							<!-- E-mail -->
							<div class="tmv-flex-col">

								<!-- Label -->
								<label
									for="tmv_organizer_<?php echo esc_attr($index);?>_email"
									class="tmv-heading"
								>
									<?php echo esc_html_e('E-mail', 'tmv-event-manager');?>
								</label>

								<!-- Input box -->
								<input
									id="tmv_organizer_<?php echo esc_attr($index);?>_email"
									class="tmv-form-input tmv-form-input--full"
									type="email"
									name="tmv_organizers[<?php echo esc_attr($index);?>][email]"
									placeholder="name@example.com"
									value="<?php echo esc_attr($organizer['email'] ?? '');?>"
								>
	
							</div>
							
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			
		</fieldset>

		<!---- RESEARCH AREAS ---->
		<div class="tmv-form-field">
			<fieldset class="tmv-form-input--full">

				<!-- Legend -->
				<legend class="tmv-heading-large">
					<?php echo esc_html_e('Research Areas', 'tmv-event-manager');?>
				</legend>

				<!-- Options -->
				<div class="tmv-options">
					<?php foreach ($research_areas as $research_area) : ?>
						<label class="tmv-option">
							<input
								type="checkbox"
								name="tmv_research_areas[]"
								value="<?php echo esc_attr($research_area->term_id);?>"
								data-slug="<?php echo esc_attr($research_area->slug);?>"
								<?php checked(in_array((string) $research_area->term_id, array_map('strval', $old_research_area_values), true));?>
							>
							<?php echo esc_html($research_area->name); ?>
						</label>
					<?php endforeach; ?>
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
				<?php echo esc_html_e('Contact E-mail', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="email"
				id="tmv_contact_email"
				name="tmv_contact_email"
				maxlength="250"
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
				<?php echo esc_html_e('General notes about the event', 'tmv-event-manager');?>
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
				<?php echo esc_html_e('0 / 5000 characters', 'tmv-event-manager');?>
			</p>
			
		</div>

		<!---- NOTES TO REVIEWER ---->
		<div class="tmv-form-field">

			<!-- Label -->
			<label
				for="tmv_notes_to_reviewer"
				class="tmv-heading-large"
			>
				<?php echo esc_html_e('Editorial Notes to Reviewers', 'tmv-event-manager');?>
			</label>

			<!-- Explanation -->
			<p class="tmv-explanation tmv-text-small">
				<?php echo esc_html_e('Use this field to provide information that may be useful during the review process.', 'tmv-event-manager');?>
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
					<?php echo esc_html_e('These notes will be visible only to the editorial team and will not be published.', 'tmv-event-manager');?>
				</div>

				<p
					class="tmv-form-counter"
					data-tmv-counter-for="tmv_notes_to_reviewer"
				>
					<?php echo esc_html_e('0 / 2000 characters', 'tmv-event-manager');?>
				</p>
				
			</div>
			
		</div>

		<!---- SUBMIT BUTTON ---->
		<div class="tmv-form-actions">
			<input
				type="submit"
				class="tmv-button tmv-button--large"
				value="<?php echo esc_attr(!empty($is_edit_mode) ? esc_html_e('Update Event', 'tmv-event-manager') : esc_html_e('Submit Event', 'tmv-event-manager'));?>
			>
		</div>
		
	</form>
</div>


<!------ TEMPLATE: SPEAKER BLOCK ------>
<template id="tmv-speaker-template">
	<div class="tmv-form-input-block">

		<!-- Speaker number + REMOVE button  -->
		<div class="tmv-form-input-block-header">

			<!-- Speaker number  -->
			<span class="tmv-heading-large">
				<span><?php echo esc_html_e('Speaker ', 'tmv-event-manager');?></span>
				<span class="tmv-item-number"></span>
			</span>

			<!-- REMOVE button -->
			<button
				type="button"
				class="tmv-button tmv-button--small tmv-button--remove"
				aria-label="<?php echo esc_attr__('Remove speaker', 'tmv-event-manager');?>"
				data-tooltip="<?php echo esc_attr__('Remove', 'tmv-event-manager');?>"
			>
				−
			</button>
			
		</div>

		<!-- First and Last Name -->
		<div class="tmv-flex-row">

			<!-- First Name -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___first_name"
					class="tmv-heading"
				>
					<?php echo esc_html_e('First Name*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___first_name"
					class="tmv-form-input tmv-form-input--full"
					type="text"
					name="tmv_speakers[__INDEX__][first_name]"
					required
				>

			</div>

			<!-- Last Name -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___last_name"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Last Name*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___last_name"
					class="tmv-form-input tmv-form-input--full"
					type="text"
					name="tmv_speakers[__INDEX__][last_name]"
					required
				>

			</div>
			
		</div>

		<!-- Affiliation and E-mail -->
		<div class="tmv-flex-row">

			<!-- Affiliation -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___affiliation"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Affiliation', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___affiliation"
					class="tmv-form-input tmv-form-input--full"
					type="text"
					name="tmv_speakers[__INDEX__][affiliation]"
				>

			</div>

			<!-- E-mail -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___email"
					class="tmv-heading"
				>
					<?php echo esc_html_e('E-mail', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___email"
					class="tmv-form-input tmv-form-input--full"
					type="email"
					name="tmv_speakers[__INDEX__][email]"
					placeholder="name@example.com"
				>

			</div>
			
		</div>

		<!-- Personal website -->
		<div class="tmv-flex-row">
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___website"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Personal Website', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___website"
					class="tmv-form-input tmv-form-input--full"
					type="url"
					name="tmv_speakers[__INDEX__][website]"
					placeholder="https://example.com"
				>

			</div>
		</div>
		
		<!-- In Trieste from/until -->
		<div class="tmv-flex-row">

			<!-- In Trieste from -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___presence_date_start"
					class="tmv-heading"
				>
					<?php echo esc_html_e('In Trieste from', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___presence_date_start"
					class="tmv-form-input tmv-form-input--full"
					type="date"
					name="tmv_speakers[__INDEX__][presence_date_start]"
				>

			</div>

			<!-- In Trieste until -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_speaker___INDEX___presence_date_end"
					class="tmv-heading"
				>
					<?php echo esc_html_e('In Trieste until', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_speaker___INDEX___presence_date_end"
					class="tmv-form-input tmv-form-input--full"
					type="date"
					name="tmv_speakers[__INDEX__][presence_date_end]"
				>

			</div>
			
		</div>
		
	</div>
</template>

<!------ TEMPLATE: OCCURRENCE BLOCK ------>
<template id="tmv-occurrence-template">
	<div class="tmv-form-input-block">

		<!-- Occurrence number + REMOVE button  -->
		<div class="tmv-form-input-block-header">

			<!-- Occurrence number  -->
			<span class="tmv-heading-large">
				<span><?php echo esc_html_e('Occurrence ', 'tmv-event-manager');?></span>
				<span class="tmv-item-number"></span>
			</span>

			<!-- REMOVE button -->
			<button
				type="button"
				class="tmv-button tmv-button--small tmv-button--remove"
				aria-label="<?php echo esc_attr__('Remove occurrence', 'tmv-event-manager');?>"
				data-tooltip="<?php echo esc_attr__('Remove', 'tmv-event-manager');?>"
			>
				−
			</button>
			
		</div>

		<!-- Start & End Date -->
		<div class="tmv-flex-row">

			<!-- Start Date -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_occurrence___INDEX___date_start"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Start Date*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="date"
					id="tmv_occurrence___INDEX___date_start"
					name="tmv_occurrences[__INDEX__][date_start]"
					class="tmv-form-input tmv-form-input--full"
					required
				>

			</div>

			<!-- End Date -->
			<div
				class="tmv-flex-col tmv-hidden"
				data-tmv-occurrence-end-date
			>

				<!-- Label -->
				<label
					for="tmv_occurrence___INDEX___date_end"
					class="tmv-heading"
				>
					<?php echo esc_html_e('End Date*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="date"
					id="tmv_occurrence___INDEX___date_end"
					name="tmv_occurrences[__INDEX__][date_end]"
					class="tmv-form-input tmv-form-input--full"
				>

			</div>
			
		</div>

		<!-- Start & End Time -->
		<div
			class="tmv-flex-row tmv-hidden"
			data-tmv-occurrence-time-block
		>

			<!-- Start Time -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_occurrence___INDEX___time_start"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Start Time*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="time"
					id="tmv_occurrence___INDEX___time_start"
					name="tmv_occurrences[__INDEX__][time_start]"
					class="tmv-form-input tmv-form-input--full"
				>

			</div>

			<!-- End Time -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_occurrence___INDEX___time_end"
					class="tmv-heading"
				>
					<?php echo esc_html_e('End Time*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="time"
					id="tmv_occurrence___INDEX___time_end"
					name="tmv_occurrences[__INDEX__][time_end]"
					class="tmv-form-input tmv-form-input--full"
				>

			</div>
			
		</div>

		<!-- Occurrence options -->
		<fieldset class="tmv-options">

			<!-- Multi-day occurrence -->
			<label class="tmv-option">
				<input
					type="checkbox"
					name="tmv_occurrences[__INDEX__][is_multi_day]"
					value="1"
					class="tmv-occurrence-multi-day"
				>
				<?php echo esc_html_e('Multi-day occurrence', 'tmv-event-manager');?>
			</label>

			<!-- Specify time -->
			<label class="tmv-option">
				<input
					type="checkbox"
					name="tmv_occurrences[__INDEX__][has_time]"
					value="1"
					class="tmv-occurrence-has-time"
				>
				<?php echo esc_html_e('Specify time', 'tmv-event-manager');?>
			</label>
			
		</fieldset>
		
	</div>
</template>

<!------ TEMPLATE: ORGANIZER BLOCK ------>
<template id="tmv-organizer-template">
	<div class="tmv-form-input-block">

		<!-- Organizer number + REMOVE button  -->
		<div class="tmv-form-input-block-header">

			<!-- Organizer number  -->
			<span class="tmv-heading-large">
				<?php echo esc_html_e('Organizer ', 'tmv-event-manager');?>
				<span class="tmv-item-number"></span>
			</span>

			<!-- REMOVE button -->
			<button
				type="button"
				class="tmv-button tmv-button--small tmv-button--remove"
				aria-label="<?php echo esc_attr__('Remove organizer', 'tmv-event-manager');?>"
				data-tooltip="<?php echo esc_attr__('Remove', 'tmv-event-manager');?>"
			>
				−
			</button>
			
		</div>

		<!-- First and Last Name -->
		<div class="tmv-flex-row">

			<!-- First Name -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_organizer___INDEX___first_name"
					class="tmv-heading"
				>
					<?php echo esc_html_e('First Name*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_organizer___INDEX___first_name"
					class="tmv-form-input tmv-form-input--full"
					type="text"
					name="tmv_organizers[__INDEX__][first_name]"
					required
				>

			</div>

			<!-- Last Name -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_organizer___INDEX___last_name"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Last Name*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_organizer___INDEX___last_name"
					class="tmv-form-input tmv-form-input--full"
					type="text"
					name="tmv_organizers[__INDEX__][last_name]"
					required
				>

			</div>
			
		</div>

		<!-- Affiliation and E-mail -->
		<div class="tmv-flex-row">

			<!-- Affiliation -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_organizer___INDEX___affiliation"
					class="tmv-heading"
				>
					<?php echo esc_html_e('Affiliation', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_organizer___INDEX___affiliation"
					class="tmv-form-input tmv-form-input--full"
					type="text"
					name="tmv_organizers[__INDEX__][affiliation]"
				>

			</div>

			<!-- E-mail -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_organizer___INDEX___email"
					class="tmv-heading"
				>
					<?php echo esc_html_e('E-mail', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					id="tmv_organizer___INDEX___email"
					class="tmv-form-input tmv-form-input--full"
					type="email"
					name="tmv_organizers[__INDEX__][email]"
					placeholder="name@example.com"
				>

			</div>
			
		</div>
	</div>
</template>


<!------ SCRIPT: RETRIEVE OLD EVENT DATA ------>
<script
	type="application/json"
	id="tmv_old_values_data"
>
	<?php echo wp_json_encode($old_values);?>
</script>

<!------ SCRIPT: EVENT AUTOCOMPLETE RESEARCH ------>
<script
	type="application/json"
	id="tmv-relationship-autocomplete-config"
>
	<?php echo wp_json_encode([
		'endpoint' => rest_url('v1/event-relationship-candidates'),
		'nonce' => wp_create_nonce('wp_rest'),
		'current_event_id' => absint($edit_event_id ?? 0),
		'selected_container_items' => !empty($selected_container_event) ? [$selected_container_event] : [],
		'selected_contained_items' => $selected_contained_events,
	]);?>
</script>

<!------ SCRIPT: VENUE DATA ------>
<script
	type="application/json"
	id="tmv_venue_data"
>
	<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data());?>
</script>
