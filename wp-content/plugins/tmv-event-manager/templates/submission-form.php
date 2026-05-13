<?php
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
			class="tmv-hp-field"
		>

		<input type="hidden" name="tmv_public_event_form_submitted" value="1">

		<!-- Title -->
		<p class="tmv-field-spacing">
			<label for="tmv_title"><strong>Title*</strong></label><br>
			<input
				type="text"
				id="tmv_title"
				name="tmv_title"
				required
				maxlength="255"
				class="tmv-input-full"
			>
		</p>

		<!-- Abstract -->
		<p class="tmv-field">
			<label for="tmv_abstract"><strong>Abstract</strong></label><br>
			<textarea
				id="tmv_abstract"
				name="tmv_abstract"
				rows="8"
				maxlength="5000"
				class="tmv-input-full"
			></textarea>
		</p>

		<!-- Speakers -->
		<fieldset id="tmv-speakers-fieldset" style="margin-bottom:20px;">
			<legend class="tmv-legend-inline">
				<strong>Speakers</strong>
				<button type="button" id="tmv-add-speaker" aria-label="Add speaker">+</button>
			</legend>
			<div id="tmv-speakers-container"></div>
					
			<!-- Appearing block -->
			<template id="tmv-speaker-template">
				<div class="tmv-speaker-block">
							
					<!-- Remove button -->
					<div class="tmv-flex-row" style="display:flex; justify-content:flex-end;">
						<button type="button" class="tmv-remove-speaker" aria-label="Remove speaker">−</button>
					</div>
							
					<!-- First and last name -->
					<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
						<div class="tmv-flex-col">
							<label for="tmv_speaker___INDEX___first_name">
								<strong>First name</strong>
							</label>
							<input
								id="tmv_speaker___INDEX___first_name"
								type="text"
								name="tmv_speakers[__INDEX__][first_name]"
								class="tmv-input-full"
							>
						</div>
						<div class="tmv-flex-col">
							<label for="tmv_speaker___INDEX___last_name">
								<strong>Last name</strong>
							</label>
							<input
								id="tmv_speaker___INDEX___last_name"
								type="text"
								name="tmv_speakers[__INDEX__][last_name]"
								class="tmv-input-full"
							>
						</div>
					</div>
							
					<!-- Affiliation and e-mail -->
					<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
						<div class="tmv-flex-col">
							<label for="tmv_speaker___INDEX___affiliation">
								<strong>Affiliation</strong>
							</label>
							<input
								id="tmv_speaker___INDEX___affiliation"
								type="text"
								name="tmv_speakers[__INDEX__][affiliation]"
								class="tmv-input-full"
							>
						</div>
						<div class="tmv-flex-col">
							<label for="tmv_speaker___INDEX___email">
								<strong>E-mail Address</strong>
							</label>
							<input
								id="tmv_speaker___INDEX___email"
								type="email"
								name="tmv_speakers[__INDEX__][email]"
								placeholder="name@example.com"
								class="tmv-input-full"
							>
						</div>
					</div>
							
					<!-- Personal website -->
					<div class="tmv-flex-row" style="display:flex; gap:20px; margin-bottom:10px;">
						<div class="tmv-flex-col">
							<label for="tmv_speaker___INDEX___website">
								<strong>Personal Website</strong>
							</label>
							<input
								id="tmv_speaker___INDEX___website"
								type="url"
								name="tmv_speakers[__INDEX__][website]"
								placeholder="https://example.com"
								class="tmv-input-full"
							>
						</div>
					</div>
							
				</div>
			</template>
		</fieldset>


		

		

		<!-- Institution and format -->
		<div class="tmv-flex-row tmv-field-spacing">
			<div class="tmv-flex-col">
				<fieldset class="tmv-fieldset-full">
					<legend class="tmv-legend-reset"><strong>Institutions*</strong></legend>
					<?php foreach ($institutions as $index => $institution) : ?>
						<label class="tmv-label-block">
							<input
								type="checkbox"
								name="tmv_institutions[]"
								value="<?php echo esc_attr($institution->term_id); ?>"
							>
							<?php echo esc_html($institution->name); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
			</div>

			<div class="tmv-flex-col">
				<div class="tmv-margin-reset">
					<label for="tmv_format"><strong>Format</strong>*</label><br>
					<select
						id="tmv_format"
						name="tmv_format"
						required
						class="tmv-input-full"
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

		<!-- Date and time -->
		<div class="tmv-flex-row">
			<div class="tmv-flex-col">
				<label for="tmv_datetime_start"><strong>Start date and time</strong>*</label><br>
				<input
					type="datetime-local"
					id="tmv_datetime_start"
					name="tmv_datetime_start"
					value="<?php echo esc_attr($value_start); ?>"
					required
					class="tmv-input-full"
				>
			</div>
			<div class="tmv-flex-col">
				<label for="tmv_datetime_end"><strong>End date and time</strong>*</label><br>
				<input
					type="datetime-local"
					id="tmv_datetime_end"
					name="tmv_datetime_end"
					value="<?php echo esc_attr($value_end); ?>"
					required
					class="tmv-input-full"
				>
			</div>
		</div>
		<p class="tmv-field-spacing"><small>Please use the Trieste local timezone.</small></p>

		<!-- Modality -->
		<fieldset class="tmv-field-spacing">
			<legend class="tmv-legend-reset"><strong>Modality</strong>*</legend>
			<?php foreach ($modalities as $index => $modality) : ?>
				<label class="tmv-label-block">
					<input
						type="radio"
						name="tmv_modality"
						id="tmv_modality_<?php echo esc_attr($modality->slug); ?>"
						value="<?php echo esc_attr($modality->term_id); ?>"
						data-slug="<?php echo esc_attr($modality->slug); ?>"
						required
					>
					<?php echo esc_html($modality->name); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<!-- Venue fields -->
		<div id="tmv_venue_fields">
			<div class="tmv-field-spacing">
				<label for="tmv_venue_name"><strong>Venue name</strong>*</label><br>
				<input
					type="text"
					id="tmv_venue_name"
					name="tmv_venue_name"
					class="tmv-input-full"
				>
			</div>

			<div class="tmv-flex-row tmv-field-spacing">
				<div class="tmv-flex-col">
					<label for="tmv_venue_building"><strong>Building</strong></label><br>
					<input
						type="text"
						id="tmv_venue_building"
						name="tmv_venue_building"
						class="tmv-input-full"
					>
				</div>
				<div class="tmv-flex-col">
					<label for="tmv_venue_room"><strong>Room</strong></label><br>
					<input
						type="text"
						id="tmv_venue_room"
						name="tmv_venue_room"
						class="tmv-input-full"
					>
				</div>
			</div>

			<div class="tmv-flex-row tmv-section-spacing">
				<div class="tmv-flex-col">
					<label for="tmv_venue_address"><strong>Address</strong></label><br>
					<input
						type="text"
						id="tmv_venue_address"
						name="tmv_venue_address"
						class="tmv-input-full"
					>
				</div>
				<div class="tmv-flex-col">
					<label for="tmv_venue_url"><strong>Google Maps URL</strong></label><br>
					<input
						type="url"
						id="tmv_venue_url"
						name="tmv_venue_url"
						placeholder="https://example.org"
						class="tmv-input-full"
					>
				</div>
			</div>
		</div>

		<!-- Online fields -->
		<div id="tmv_online_fields">
			<div class="tmv-flex-row tmv-field-spacing">
				<div class="tmv-flex-col">
					<label for="tmv_online_platform"><strong>Videoconference platform</strong></label><br>
					<input
						type="text"
						id="tmv_online_platform"
						name="tmv_online_platform"
						class="tmv-input-full"
					>
				</div>
				<div class="tmv-flex-col">
					<label for="tmv_online_url"><strong>Videoconference URL</strong></label><br>
					<input
						type="url"
						id="tmv_online_url"
						name="tmv_online_url"
						placeholder="https://example.org"
						class="tmv-input-full"
					>
				</div>
			</div>

			<div class="tmv-section-spacing">
				<label for="tmv_online_notes"><strong>Notes about the videoconference</strong></label><br>
				<textarea
					id="tmv_online_notes"
					name="tmv_online_notes"
					rows="6"
					maxlength="3000"
					class="tmv-input-full tmv-box-sizing"
				></textarea>
			</div>
		</div>
			
		<!-- Topics -->
		<fieldset id="tmv_topics_fieldset" class="tmv-section-spacing">
			<legend class="tmv-legend-reset"><strong>Topics</strong></legend>
		
			<?php if (!empty($topics_data['has_topics'])) : ?>
				<?php foreach ($topics_data['parent_topics'] as $parent_topic) : ?>
					<?php $child_topics = $topics_data['child_topics_by_parent'][$parent_topic->term_id] ?? []; ?>
		
					<div class="tmv-topic-row">
						<div class="tmv-topic-parent">
							<label class="tmv-label-block">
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
						>
							<?php foreach ($child_topics as $child_topic) : ?>
								<input
									type="checkbox"
									id="tmv_child_topic_<?php echo esc_attr($child_topic->term_id); ?>"
									name="tmv_topics[]"
									value="<?php echo esc_attr($child_topic->term_id); ?>"
									class="tmv-child-topic-input"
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
		<fieldset id="tmv-speakers-fieldset" class="tmv-field-spacing">
			<legend class="tmv-legend-inline">
				<strong>Speakers</strong>
				<button type="button" id="tmv-add-speaker" aria-label="Add speaker">+</button>
			</legend>
			<div id="tmv-speakers-container"></div>
		</fieldset>

		<template id="tmv-speaker-template">
			<div class="tmv-speaker-block">
				<div class="tmv-justify-end">
					<button type="button" class="tmv-remove-speaker" aria-label="Remove speaker">−</button>
				</div>
		
				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_speakers___INDEX___first_name"><strong>First name</strong></label><br>
						<input
							type="text"
							id="tmv_speakers___INDEX___first_name"
							name="tmv_speakers[__INDEX__][first_name]"
							class="tmv-input-full tmv-box-sizing"
						>
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_speakers___INDEX___last_name"><strong>Last name</strong></label><br>
						<input
							type="text"
							id="tmv_speakers___INDEX___last_name"
							name="tmv_speakers[__INDEX__][last_name]"
							class="tmv-input-full tmv-box-sizing"
						>
					</div>
				</div>
		
				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_speakers___INDEX___affiliation"><strong>Affiliation</strong></label><br>
						<input
							type="text"
							id="tmv_speakers___INDEX___affiliation"
							name="tmv_speakers[__INDEX__][affiliation]"
							class="tmv-input-full tmv-box-sizing"
						>
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_speakers___INDEX___email"><strong>E-mail address</strong></label><br>
						<input
							type="email"
							id="tmv_speakers___INDEX___email"
							name="tmv_speakers[__INDEX__][email]"
							class="tmv-input-full tmv-box-sizing"
							placeholder="name@example.com"
						>
					</div>
				</div>
			</div>
		</template>

		<!-- Organizers -->
		<fieldset id="tmv-organizers-fieldset" class="tmv-field-spacing">
			<legend class="tmv-legend-inline">
				<strong>Organizers</strong>
				<button type="button" id="tmv-add-organizer" aria-label="Add organizer">+</button>
			</legend>
			<div id="tmv-organizers-container"></div>
		</fieldset>

		<template id="tmv-organizer-template">
			<div class="tmv-organizer-block">
				<div class="tmv-justify-end">
					<button type="button" class="tmv-remove-organizer" aria-label="Remove organizer">−</button>
				</div>
		
				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_organizers___INDEX___first_name"><strong>First name</strong></label><br>
						<input
							type="text"
							id="tmv_organizers___INDEX___first_name"
							name="tmv_organizers[__INDEX__][first_name]"
							class="tmv-input-full tmv-box-sizing"
						>
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_organizers___INDEX___last_name"><strong>Last name</strong></label><br>
						<input
							type="text"
							id="tmv_organizers___INDEX___last_name"
							name="tmv_organizers[__INDEX__][last_name]"
							class="tmv-input-full tmv-box-sizing"
						>
					</div>
				</div>
		
				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_organizers___INDEX___affiliation"><strong>Affiliation</strong></label><br>
						<input
							type="text"
							id="tmv_organizers___INDEX___affiliation"
							name="tmv_organizers[__INDEX__][affiliation]"
							class="tmv-input-full tmv-box-sizing"
						>
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_organizers___INDEX___email"><strong>E-mail address</strong></label><br>
						<input
							type="email"
							id="tmv_organizers___INDEX___email"
							name="tmv_organizers[__INDEX__][email]"
							class="tmv-input-full tmv-box-sizing"
							placeholder="name@example.com"
						>
					</div>
				</div>
			</div>
		</template>

		<!-- Contact email -->
		<p class="tmv-field-spacing">
			<label for="tmv_contact_email"><strong>Contact E-mail</strong></label><br>
			<input
				type="email"
				id="tmv_contact_email"
				name="tmv_contact_email"
				maxlength="320"
				placeholder="name@example.com"
				class="tmv-input-full"
			>
		</p>

		<!-- Language -->
		<fieldset class="tmv-section-spacing">
			<legend class="tmv-legend-reset"><strong>Language</strong></legend>
			<?php foreach ($languages as $language) : ?>
				<label class="tmv-label-block">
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
