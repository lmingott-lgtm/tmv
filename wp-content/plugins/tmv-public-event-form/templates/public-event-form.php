<?php
/* Public Event Form Template */
?>

<div class="tmv-public-event-form-wrapper">
	<?php echo wp_kses_post($message); ?>

	<form method="post" class="tmv-public-event-form">
		<?php wp_nonce_field(self::NONCE_ACTION, 'tmv_public_event_form_nonce'); ?>

		<!-- Anti-spam field -->
		<input
			type="text"
			name="tmv_hp_field"
			value=""
			autocomplete="off"
			style="position:absolute; left:-9999px;"
		>

		<input type="hidden" name="tmv_public_event_form_submitted" value="1">

		<!-- Title -->
		<p style="margin-bottom:20px;">
			<label for="tmv_title"><strong>Title*</strong></label><br>
			<input
				type="text"
				id="tmv_title"
				name="tmv_title"
				required
				maxlength="255"
				style="width: 100%;"
			>
		</p>

		<!-- Institution and format -->
		<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:20px;">
			<div style="flex:1;">
				<fieldset style="width:100%;">
					<legend style="margin:0;"><strong>Institutions*</strong></legend>
					<?php foreach ($institutions as $index => $institution) : ?>
						<label style="display:block;">
							<input
								type="checkbox"
								name="tmv_institutions[]"
								value="<?php echo esc_attr($institution->term_id); ?>"
								<?php echo $index === 0 ? 'required' : ''; ?>
							>
							<?php echo esc_html($institution->name); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
			</div>

			<div style="flex:1;">
				<div style="margin:0;">
					<label for="tmv_format"><strong>Format</strong>*</label><br>
					<select style="width:100%;"
						id="tmv_format"
						name="tmv_format"
						required
					>
						<option value="" selected disabled>Select format</option>
						<?php foreach ($formats as $format) : ?>
							<option value="<?php echo esc_attr($format->term_id); ?>">
							<?php echo esc_html($format->name); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>
		
		<!-- Description -->
		<p style="margin-bottom:20px;">
			<label for="tmv_description"><strong>Description</strong></label><br>
			<textarea
				id="tmv_description"
				name="tmv_description"
				rows="8"
				maxlength="5000"
				style="width:100%; box-sizing:border-box;"
			></textarea>
		</p>

		<!-- Date and time -->
		<div class="tmv-flex-row" style="display:flex; gap:20px;">
			<div style="flex:1;">
				<label for="tmv_datetime_start"><strong>Start date and time</strong>*</label><br>
				<input
					type="datetime-local"
					id="tmv_datetime_start"
					name="tmv_datetime_start"
					value="<?php echo esc_attr($value_start); ?>"
					required
					style="width: 100%;"
				>
			</div>
			<div style="flex:1;">
				<label for="tmv_datetime_end"><strong>End date and time</strong>*</label><br>
				<input
					type="datetime-local"
					id="tmv_datetime_end"
					name="tmv_datetime_end"
					value="<?php echo esc_attr($value_end); ?>"
					required
					style="width: 100%;"
				>
			</div>
		</div>
		<p style="margin-bottom:20px;"><small>Please enter the event time in the Trieste local timezone.</small></p>

		<!-- Modality -->
		<fieldset style="margin-bottom:20px;">
			<legend style="margin:0;"><strong>Modality</strong>*</legend>
			<?php foreach ($modalities as $index => $modality) : ?>
				<label style="display:block;">
					<input
						type="radio"
						name="tmv_modality"
						value="<?php echo esc_attr($modality->slug); ?>"
						<?php echo $index === 0 ? 'required' : ''; ?>
					>
					<?php echo esc_html($modality->name); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<!-- Venue fields -->
		<div id="tmv_venue_fields">
			<!-- Venue name -->
			<div style="margin-bottom:20px;">
				<label for="tmv_venue_name"><strong>Venue name</strong>*</label><br>
				<input
					type="text"
					id="tmv_venue_name"
					name="tmv_venue_name"
					style="width: 100%;"
				>
			</div>
			<!-- Venue building and room -->
			<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:20px;">
				<div style="flex:1;">
					<label for="tmv_venue_building"><strong>Building</strong></label><br>
					<input
						type="text"
						id="tmv_venue_building"
						name="tmv_venue_building"
						style="width: 100%;"
					>
				</div>
				<div style="flex:1;">
					<label for="tmv_venue_room"><strong>Room</strong></label><br>
					<input
						type="text"
						id="tmv_venue_room"
						name="tmv_venue_room"
						style="width: 100%;"
					>
				</div>
			</div>
			<!-- Venue address and URL -->
			<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:40px;">
				<div style="flex:1;">
					<label for="tmv_venue_address"><strong>Address</strong></label><br>
					<input
						type="text"
						id="tmv_venue_address"
						name="tmv_venue_address"
						style="width: 100%;"
					>
				</div>
				<div style="flex:1;">
					<label for="tmv_venue_url"><strong>Google Maps URL</strong></label><br>
					<input
						type="url"
						id="tmv_venue_url"
						name="tmv_venue_url"
						placeholder="https://example.org"
						style="width: 100%;"
					>
				</div>
			</div>
		</div>

		<!-- Online fields -->
		<div id="tmv_online_fields">
			<!-- Venue building and room -->
			<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:20px;">
				<div style="flex:1;">
					<label for="tmv_online_platform"><strong>Videoconference platform</strong></label><br>
					<input
						type="text"
						id="tmv_online_platform"
						name="tmv_online_platform"
						style="width: 100%;"
					>
				</div>
				<div style="flex:1;">
					<label for="tmv_online_url"><strong>Videoconference URL</strong></label><br>
					<input
						type="url"
						id="tmv_online_url"
						name="tmv_online_url"
						placeholder="https://example.org"
						style="width: 100%;"
					>
				</div>
			</div>
			<!-- Online notes -->
			<div style="margin-bottom:40px;">
				<label for="tmv_online_notes"><strong>Notes about the videoconference</strong></label><br>
				<textarea
					id="tmv_online_notes"
					name="tmv_online_notes"
					rows="6"
					maxlength="3000"
					style="width:100%; box-sizing:border-box;"
				></textarea>
			</div>
		</div>
			
		<!-- Topics -->
		<fieldset id="tmv_topics_fieldset" style="margin-bottom:40px;">
			<legend style="margin:0;"><strong>Topics</strong></legend>
		
			<?php
			$all_topics = get_terms([
				'taxonomy'   => TMV_PEF_Post_Types::TAX_TOPIC,
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			]);
		
			$parent_topics = [];
			$child_topics_by_parent = [];
		
			if (!is_wp_error($all_topics) && !empty($all_topics)) {
				foreach ($all_topics as $topic) {
					if ((int) $topic->parent === 0) {
						$parent_topics[$topic->term_id] = $topic;
					} else {
						$child_topics_by_parent[$topic->parent][] = $topic;
					}
				}
			}
			?>
		
			<?php if (!empty($parent_topics)) : ?>
				<?php foreach ($parent_topics as $parent_topic) : ?>
					<?php $child_topics = $child_topics_by_parent[$parent_topic->term_id] ?? []; ?>
		
					<div class="tmv-topic-row" style="display:grid;">
						<div class="tmv-topic-parent" style="min-width:220px;">
							<label style="display:block;">
								<input
									type="checkbox"
									class="tmv-parent-topic-checkbox"
									name="tmv_parent_topics[]"
									value="<?php echo esc_attr($parent_topic->term_id); ?>"
									data-child-target="tmv-child-topics-<?php echo esc_attr($parent_topic->term_id); ?>"
								>
								<?php echo esc_html($parent_topic->name); ?>
							</label>
						</div>
		
						<div
							id="tmv-child-topics-<?php echo esc_attr($parent_topic->term_id); ?>"
							class="tmv-child-topics"
							style="display:none; flex:1; gap:8px; flex-wrap:wrap; margin-top:10px; margin-bottom:20px; margin-left:26px;"
						>
							<?php foreach ($child_topics as $child_topic) : ?>
								<input
									type="checkbox"
									id="tmv_child_topic_<?php echo esc_attr($child_topic->term_id); ?>"
									name="tmv_topics[]"
									value="<?php echo esc_attr($child_topic->term_id); ?>"
									class="tmv-child-topic-input"
									style="display:none;"
								>
								<label
									for="tmv_child_topic_<?php echo esc_attr($child_topic->term_id); ?>"
									class="tmv-child-topic-button"
								>
									<?php echo esc_html($child_topic->name); ?>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</fieldset>

		<!-- Speakers -->
		<template id="tmv-speaker-template">
			<div class="tmv-speaker-block">
				<!-- Remove button -->
				<div class="tmv-flex-row" style="display:flex; justify-content:flex-end;">
					<button type="button" class="tmv-remove-speaker" aria-label="Remove speaker">−</button>
				</div>
		
				<!-- First and last name -->
				<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
					<div style="flex:1;">
						<label for="tmv_speakers___INDEX___first_name"><strong>First name</strong></label><br>
						<input
							type="text"
							id="tmv_speakers___INDEX___first_name"
							name="tmv_speakers[__INDEX__][first_name]"
							style="width:100%; box-sizing:border-box;"
						>
					</div>
					<div style="flex:1;">
						<label for="tmv_speakers___INDEX___last_name"><strong>Last name</strong></label><br>
						<input
							type="text"
							id="tmv_speakers___INDEX___last_name"
							name="tmv_speakers[__INDEX__][last_name]"
							style="width:100%; box-sizing:border-box;"
						>
					</div>
				</div>
		
				<!-- Affiliation and e-mail -->
				<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
					<div style="flex:1;">
						<label for="tmv_speakers___INDEX___affiliation"><strong>Affiliation</strong></label><br>
						<input
							type="text"
							id="tmv_speakers___INDEX___affiliation"
							name="tmv_speakers[__INDEX__][affiliation]"
							style="width:100%; box-sizing:border-box;"
						>
					</div>
					<div style="flex:1;">
						<label for="tmv_speakers___INDEX___email"><strong>E-mail address</strong></label><br>
						<input
							type="email"
							id="tmv_speakers___INDEX___email"
							name="tmv_speakers[__INDEX__][email]"
							style="width:100%; box-sizing:border-box;"
							placeholder="name@example.com"
						>
					</div>
				</div>
			</div>
		</template>

		<!-- Organizers -->
		<template id="tmv-organizer-template">
			<div class="tmv-organizer-block">
				<!-- Remove button -->
				<div class="tmv-flex-row" style="display:flex; justify-content:flex-end;">
					<button type="button" class="tmv-remove-organizer" aria-label="Remove organizer">−</button>
				</div>
		
				<!-- First and last name -->
				<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
					<div style="flex:1;">
						<label for="tmv_organizers___INDEX___first_name"><strong>First name</strong></label><br>
						<input
							type="text"
							id="tmv_organizers___INDEX___first_name"
							name="tmv_organizers[__INDEX__][first_name]"
							style="width:100%; box-sizing:border-box;"
						>
					</div>
					<div style="flex:1;">
						<label for="tmv_organizers___INDEX___last_name"><strong>Last name</strong></label><br>
						<input
							type="text"
							id="tmv_organizers___INDEX___last_name"
							name="tmv_organizers[__INDEX__][last_name]"
							style="width:100%; box-sizing:border-box;"
						>
					</div>
				</div>
		
				<!-- Affiliation and e-mail -->
				<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
					<div style="flex:1;">
						<label for="tmv_organizers___INDEX___affiliation"><strong>Affiliation</strong></label><br>
						<input
							type="text"
							id="tmv_organizers___INDEX___affiliation"
							name="tmv_organizers[__INDEX__][affiliation]"
							style="width:100%; box-sizing:border-box;"
						>
					</div>
					<div style="flex:1;">
						<label for="tmv_organizers___INDEX___email"><strong>E-mail address</strong></label><br>
						<input
							type="email"
							id="tmv_organizers___INDEX___email"
							name="tmv_organizers[__INDEX__][email]"
							style="width:100%; box-sizing:border-box;"
							placeholder="name@example.com"
						>
					</div>
				</div>
			</div>
		</template>

		<!-- Contact email -->
		<p style="margin-bottom:20px;">
			<label for="tmv_contact_email"><strong>Contact E-mail</strong></label><br>
			<input
				type="email"
				id="tmv_contact_email"
				name="tmv_contact_email"
				maxlength="320"
				placeholder="name@example.com"
				style="width:100%;"
			>
		</p>

		<!-- Language -->
		<fieldset style="margin-bottom:40px;">
			<legend style="margin:0;"><strong>Language</strong></legend>
			<?php foreach ($languages as $language) : ?>
				<label style="display:block;">
				<input
					type="radio"
					name="tmv_language"
					value="<?php echo esc_attr($language->term_id); ?>"
				>
				<?php echo esc_html($language->name); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<!-- Submit button -->
		<p>
			<input type="submit" value="Submit Event">
		</p>
	</form>
</div>


<script>
// Enforce start date < end date
document.addEventListener('DOMContentLoaded', function () {
	const startInput = document.getElementById('tmv_datetime_start');
	const endInput = document.getElementById('tmv_datetime_end');

	if (!startInput || !endInput) {
		return;
	}

	startInput.addEventListener('change', function () {
		endInput.min = startInput.value;

		if (endInput.value && endInput.value < startInput.value) {
			endInput.value = startInput.value;
		}
	});
});
</script>


<script>
// Display venue / online blocks for correct modalities
document.addEventListener('DOMContentLoaded', function () {
	const modalityFields = document.querySelectorAll('input[name="tmv_modality"]');
	const venueFields = document.getElementById('tmv_venue_fields');
	const onlineFields = document.getElementById('tmv_online_fields');
	const venueName = document.getElementById('tmv_venue_name');

	if (!venueFields || !onlineFields || !venueName) {
		return;
	}

	function getSelectedModality() {
		const selected = document.querySelector('input[name="tmv_modality"]:checked');
		return selected ? selected.value : '';
	}

	function clearFields(container) {
		const inputs = container.querySelectorAll('input, textarea, select');

		inputs.forEach(function (input) {
			if (input.type === 'checkbox' || input.type === 'radio') {
				input.checked = false;
			} else {
				input.value = '';
			}
		});
	}

	function toggleModalityFields() {
		const selectedValue = getSelectedModality();

		if (selectedValue === 'in-person') {
			venueFields.style.display = 'block';
			onlineFields.style.display = 'none';
			clearFields(onlineFields);
			venueName.required = true;
		} else if (selectedValue === 'online') {
			venueFields.style.display = 'none';
			onlineFields.style.display = 'block';
			clearFields(venueFields);
			venueName.required = false;
		} else if (selectedValue === 'hybrid') {
			venueFields.style.display = 'block';
			onlineFields.style.display = 'block';
			venueName.required = true;
		} else {
			venueFields.style.display = 'none';
			onlineFields.style.display = 'none';
			clearFields(venueFields);
			clearFields(onlineFields);
			venueName.required = false;
		}
	}

	modalityFields.forEach(function (field) {
		field.addEventListener('change', toggleModalityFields);
	});

	toggleModalityFields();
});
</script>

<script>
// Display child topics when the corresponding parent topic is checked
document.addEventListener('DOMContentLoaded', function () {
	const parentCheckboxes = document.querySelectorAll('.tmv-parent-topic-checkbox');

	parentCheckboxes.forEach(function (checkbox) {
		function toggleChildTopics() {
			const targetId = checkbox.getAttribute('data-child-target');
			const childContainer = document.getElementById(targetId);

			if (!childContainer) {
				return;
			}

			if (checkbox.checked) {
				childContainer.style.display = 'flex';
			} else {
				childContainer.style.display = 'none';

				const childInputs = childContainer.querySelectorAll('.tmv-child-topic-input');
				childInputs.forEach(function (input) {
					input.checked = false;
				});
			}
		}

		checkbox.addEventListener('change', toggleChildTopics);
		toggleChildTopics();
	});
});
</script>

<script>
// Display Speaker block when Add Speaker is clicked
document.addEventListener('DOMContentLoaded', function () {
	const container = document.getElementById('tmv-speakers-container');
	const addButton = document.getElementById('tmv-add-speaker');
	const template = document.getElementById('tmv-speaker-template');
	const maxSpeakers = 5;

	if (!container || !addButton || !template) {
		return;
	}

	function updateAddButtonState() {
		const count = container.querySelectorAll('.tmv-speaker-block').length;

		if (count >= maxSpeakers) {
			addButton.style.display = 'none';
		} else {
			addButton.style.display = '';
		}
	}

	function addSpeakerBlock() {
		const count = container.querySelectorAll('.tmv-speaker-block').length;

		if (count >= maxSpeakers) {
			return;
		}

		const html = template.innerHTML.replace(/__INDEX__/g, count);
		container.insertAdjacentHTML('afterbegin', html);
		updateAddButtonState();
	}

	addButton.addEventListener('click', addSpeakerBlock);

	container.addEventListener('click', function (event) {
		if (event.target.classList.contains('tmv-remove-speaker')) {
			const block = event.target.closest('.tmv-speaker-block');
			if (block) {
				block.remove();
				updateAddButtonState();
			}
		}
	});

	addSpeakerBlock();
	updateAddButtonState();
});
</script>

<script>
// Display Organizer block when Add Organizer is clicked
document.addEventListener('DOMContentLoaded', function () {
	const container = document.getElementById('tmv-organizers-container');
	const addButton = document.getElementById('tmv-add-organizer');
	const template = document.getElementById('tmv-organizer-template');
	const maxOrganizers = 5;

	if (!container || !addButton || !template) {
		return;
	}

	function updateAddButtonState() {
		const count = container.querySelectorAll('.tmv-organizer-block').length;

		if (count >= maxOrganizers) {
			addButton.style.display = 'none';
		} else {
			addButton.style.display = '';
		}
	}

	function addOrganizerBlock() {
		const count = container.querySelectorAll('.tmv-organizer-block').length;

		if (count >= maxOrganizers) {
			return;
		}

		const html = template.innerHTML.replace(/__INDEX__/g, count);
		container.insertAdjacentHTML('afterbegin', html);
		updateAddButtonState();
	}

	addOrganizerBlock();
	addButton.addEventListener('click', addOrganizerBlock);

	container.addEventListener('click', function (event) {
		if (event.target.classList.contains('tmv-remove-organizer')) {
			const block = event.target.closest('.tmv-organizer-block');
			if (block) {
				block.remove();
				updateAddButtonState();
			}
		}
	});

	updateAddButtonState();
});
</script>
