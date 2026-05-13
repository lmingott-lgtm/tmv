<?php
?>

<div class="tmv-public-event-form-wrapper">
	<?php echo wp_kses_post($message); ?>

	<form method="post" class="tmv-public-event-form">
		<?php wp_nonce_field(self::NONCE_ACTION, 'tmv_public_event_form_nonce'); ?>

		<!-- Anti-spam field -->
		<input type="text" name="tmv_hp_field" value="" autocomplete="off" class="tmv-hp-field">
		<input type="hidden" name="tmv_public_event_form_submitted" value="1">
		<input type="hidden" id="tmv_datetime_start" name="tmv_datetime_start" value="<?php echo esc_attr($value_start); ?>">
		<input type="hidden" id="tmv_datetime_end" name="tmv_datetime_end" value="<?php echo esc_attr($value_end); ?>">

		<!-- Title -->
		<p class="tmv-field">
			<label for="tmv_title"><strong>Title*</strong></label><br>
			<input type="text" id="tmv_title" name="tmv_title" required maxlength="255" class="tmv-input-full">
		</p>

		<!-- Abstract -->
		<p class="tmv-field">
			<label for="tmv_description"><strong>Abstract</strong></label><br>
			<textarea id="tmv_description" name="tmv_description" rows="8" maxlength="5000" class="tmv-input-full"></textarea>
		</p>

		<!-- Speakers -->
		<fieldset id="tmv-speakers-fieldset" class="tmv-field">
			<legend class="tmv-legend-inline">
				<strong>Speakers</strong>
				<button type="button" id="tmv-add-speaker" aria-label="Add speaker">+</button>
			</legend>
			<div id="tmv-speakers-container"></div>
		</fieldset>

		<template id="tmv-speaker-template">
			<div class="tmv-speaker-block">
				<div class="tmv-flex-end">
					<button type="button" class="tmv-remove-speaker" aria-label="Remove speaker">−</button>
				</div>

				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_speaker___INDEX___first_name"><strong>First name</strong></label>
						<input id="tmv_speaker___INDEX___first_name" class="tmv-input-full" type="text" name="tmv_speakers[__INDEX__][first_name]">
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_speaker___INDEX___last_name"><strong>Last name</strong></label>
						<input id="tmv_speaker___INDEX___last_name" class="tmv-input-full" type="text" name="tmv_speakers[__INDEX__][last_name]">
					</div>
				</div>

				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_speaker___INDEX___affiliation"><strong>Affiliation</strong></label>
						<input id="tmv_speaker___INDEX___affiliation" class="tmv-input-full" type="text" name="tmv_speakers[__INDEX__][affiliation]">
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_speaker___INDEX___email"><strong>E-mail Address</strong></label>
						<input id="tmv_speaker___INDEX___email" class="tmv-input-full" type="email" name="tmv_speakers[__INDEX__][email]" placeholder="name@example.com">
					</div>
				</div>

				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_speaker___INDEX___website"><strong>Personal Website</strong></label>
						<input id="tmv_speaker___INDEX___website" class="tmv-input-full" type="url" name="tmv_speakers[__INDEX__][website]" placeholder="https://example.com">
					</div>
				</div>
			</div>
		</template>

		<div class="tmv-flex-row tmv-field">
			<!-- Organizing Institutions -->
			<div class="tmv-flex-col">
				<fieldset class="tmv-input-full">
					<legend class="tmv-legend-reset"><strong>Organizing Institutions*</strong></legend>
					<?php foreach ($institutions as $institution) : ?>
						<label class="tmv-label-block">
							<input
								type="checkbox"
								name="tmv_institutions[]"
								value="<?php echo esc_attr($institution->term_id); ?>"
								data-slug="<?php echo esc_attr($institution->slug); ?>"
							>
							<?php echo esc_html($institution->name); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
			</div>

			<!-- Format -->
			<?php
			$formats = get_terms([
				'taxonomy'   => 'tmv_format',
				'hide_empty' => false,
			]);
			
			$format_data = [];
			
			if (!is_wp_error($formats)) {
				foreach ($formats as $format) {
					$format_data[] = [
						'value' => $format->slug,
						'label' => $format->name,
					];
				}
			}
			?>
			
			<div class="tmv-flex-col">
				<label for="tmv_format_input"><strong>Format</strong>*</label><br>
				<div class="tmv-tag-input-wrapper" data-formats='<?php echo esc_attr(wp_json_encode(array_map(static function ($format) { return ['value' => (string) $format->term_id, 'slug' => $format->slug, 'label' => $format->name]; }, $formats))); ?>'>
					<div id="tmv_format_chips" class="tmv-format-chips"></div>
					<input type="text" id="tmv_format_input" class="tmv-input-full" autocomplete="off" placeholder="Start typing a format...">
					<div id="tmv_format_suggestions" class="tmv-format-suggestions"></div>
				</div>
				<div id="tmv_format_hidden_fields"></div>
				<p id="tmv_format_message" class="tmv-format-message"></p>
				<script type="application/json" id="tmv_format_data">
					<?php echo wp_json_encode($format_data); ?>
				</script>
			</div>
		</div>

		<!-- Date and time -->
		<div class="tmv-date-time-section tmv-field-large">
			<div class="tmv-flex-row tmv-person-row">
				<div class="tmv-flex-col">
					<label for="tmv_date_start"><strong>Start date*</strong></label><br>
					<input type="date" id="tmv_date_start" class="tmv-input-full" name="tmv_date_start" required>
				</div>
				<div id="tmv_end_date_block" class="tmv-flex-col tmv-hidden">
					<label for="tmv_date_end"><strong>End date*</strong></label><br>
					<input type="date" id="tmv_date_end" class="tmv-input-full" name="tmv_date_end">
				</div>
			</div>

			<div id="tmv_time_block" class="tmv-flex-row tmv-person-row tmv-hidden">
				<div class="tmv-flex-col">
					<label for="tmv_time_start"><strong>Start time*</strong></label><br>
					<input type="time" id="tmv_time_start" class="tmv-input-full" name="tmv_time_start">
				</div>
				<div class="tmv-flex-col">
					<label for="tmv_time_end"><strong>End time*</strong></label><br>
					<input type="time" id="tmv_time_end" class="tmv-input-full" name="tmv_time_end">
				</div>
			</div>

			<fieldset class="tmv-date-time-options">
				<label class="tmv-label-block"><input type="checkbox" id="tmv_is_multi_day" name="tmv_is_multi_day" value="1"> Multi-day event</label>
				<label class="tmv-label-block"><input type="checkbox" id="tmv_has_time" name="tmv_has_time" value="1"> Specify time</label>
			</fieldset>
		</div>

		<!-- Modality -->
		<fieldset class="tmv-field">
			<legend class="tmv-legend-reset"><strong>Modality</strong>*</legend>
			<?php foreach ($modalities as $modality) : ?>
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
		<script type="application/json" id="tmv_venue_data">
			<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data()); ?>
		</script>
		
		<div id="tmv_venue_fields" class="tmv-hidden">
			<div class="tmv-field">
				<label for="tmv_venue_name"><strong>Venue name*</strong></label><br>
				<select id="tmv_venue_name" class="tmv-input-full" name="tmv_venue_name">
					<option value="" selected disabled>Select venue</option>
					<?php
					$venue_terms = get_terms([
						'taxonomy'   => 'tmv_institution',
						'hide_empty' => false,
					]);
					if (!is_wp_error($venue_terms)) :
						foreach ($venue_terms as $venue_term) :
							?>
							<option
								value="<?php echo esc_attr($venue_term->slug); ?>"
								data-term-id="<?php echo esc_attr($venue_term->term_id); ?>"
							>
								<?php echo esc_html($venue_term->name); ?>
							</option>
							<?php
						endforeach;
					endif;
					?>
					<option value="other">Other</option>
				</select>
			</div>

			<div id="tmv_known_venue_fields" class="tmv-hidden">
				<div class="tmv-flex-row tmv-field">
					<div class="tmv-flex-col">
						<label for="tmv_venue_building"><strong>Building</strong></label><br>
						<select id="tmv_venue_building" class="tmv-input-full" name="tmv_venue_building"><option value="" selected disabled>Select building</option></select>
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_venue_room"><strong>Room</strong></label><br>
						<select id="tmv_venue_room" class="tmv-input-full" name="tmv_venue_room"><option value="" selected disabled>Select room</option></select>
					</div>
				</div>
			</div>

			<div id="tmv_other_venue_fields" class="tmv-hidden">
				<div class="tmv-field">
					<label for="tmv_venue_custom_name"><strong>Specify venue*</strong></label><br>
					<input type="text" id="tmv_venue_custom_name" class="tmv-input-full" name="tmv_venue_custom_name">
				</div>
				<div class="tmv-field">
					<label for="tmv_venue_address"><strong>Address</strong></label><br>
					<input type="text" id="tmv_venue_address" class="tmv-input-full" name="tmv_venue_address">
				</div>
				<div class="tmv-field-large">
					<label for="tmv_venue_notes"><strong>Venue notes</strong></label><br>
					<textarea id="tmv_venue_notes" class="tmv-input-full" name="tmv_venue_notes" rows="4" maxlength="3000"></textarea>
				</div>
			</div>
		</div>

		<!-- Online fields -->
		<div id="tmv_online_fields" class="tmv-hidden">
			<div class="tmv-flex-row tmv-field">
				<div class="tmv-flex-col">
					<label for="tmv_online_platform"><strong>Videoconference platform</strong></label><br>
					<input type="text" id="tmv_online_platform" class="tmv-input-full" name="tmv_online_platform">
				</div>
				<div class="tmv-flex-col">
					<label for="tmv_online_url"><strong>Videoconference URL</strong></label><br>
					<input type="url" id="tmv_online_url" class="tmv-input-full" name="tmv_online_url" placeholder="https://example.org">
				</div>
			</div>

			<div class="tmv-field-large">
				<label for="tmv_online_notes"><strong>Notes about the videoconference</strong></label><br>
				<textarea id="tmv_online_notes" class="tmv-input-full" name="tmv_online_notes" rows="6" maxlength="3000"></textarea>
			</div>
		</div>

		<!-- Organizers -->
		<fieldset id="tmv-organizers-fieldset" class="tmv-field">
			<legend class="tmv-legend-inline">
				<strong>Organizers</strong>
				<button type="button" id="tmv-add-organizer" aria-label="Add organizer">+</button>
			</legend>
			<div id="tmv-organizers-container"></div>
		</fieldset>

		<template id="tmv-organizer-template">
			<div class="tmv-organizer-block">
				<div class="tmv-flex-end">
					<button type="button" class="tmv-remove-organizer" aria-label="Remove organizer">−</button>
				</div>

				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_organizer___INDEX___first_name"><strong>First name</strong></label>
						<input id="tmv_organizer___INDEX___first_name" class="tmv-input-full" type="text" name="tmv_organizers[__INDEX__][first_name]">
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_organizer___INDEX___last_name"><strong>Last name</strong></label>
						<input id="tmv_organizer___INDEX___last_name" class="tmv-input-full" type="text" name="tmv_organizers[__INDEX__][last_name]">
					</div>
				</div>

				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_organizer___INDEX___affiliation"><strong>Affiliation</strong></label>
						<input id="tmv_organizer___INDEX___affiliation" class="tmv-input-full" type="text" name="tmv_organizers[__INDEX__][affiliation]">
					</div>
					<div class="tmv-flex-col">
						<label for="tmv_organizer___INDEX___email"><strong>E-mail Address</strong></label>
						<input id="tmv_organizer___INDEX___email" class="tmv-input-full" type="email" name="tmv_organizers[__INDEX__][email]" placeholder="name@example.com">
					</div>
				</div>

				<div class="tmv-flex-row tmv-person-row">
					<div class="tmv-flex-col">
						<label for="tmv_organizer___INDEX___website"><strong>Personal Website</strong></label>
						<input id="tmv_organizer___INDEX___website" class="tmv-input-full" type="url" name="tmv_organizers[__INDEX__][website]" placeholder="https://example.com">
					</div>
				</div>
			</div>
		</template>

		<!-- Research Areas / Topics -->
		<fieldset id="tmv_topics_fieldset" class="tmv-field-large tmv-input-full">
			<legend class="tmv-legend-reset"><strong>Research Areas</strong></legend>
			<?php if (!empty($topics_data['has_topics'])) : ?>
				<?php foreach ($topics_data['parent_topics'] as $parent_topic) : ?>
					<?php $child_topics = $topics_data['child_topics_by_parent'][$parent_topic->term_id] ?? []; ?>
					<div class="tmv-topic-row">
						<div class="tmv-topic-parent">
							<label class="tmv-label-block">
								<input type="checkbox" class="tmv-parent-topic-checkbox" name="tmv_parent_topics[]" value="<?php echo esc_attr($parent_topic->term_id); ?>" data-child-target="tmv-child-topics-<?php echo esc_attr($parent_topic->term_id); ?>">
								<?php echo esc_html($parent_topic->name); ?>
							</label>
						</div>
						<div id="tmv-child-topics-<?php echo esc_attr($parent_topic->term_id); ?>" class="tmv-child-topics">
							<?php foreach ($child_topics as $child_topic) : ?>
								<input type="checkbox" id="tmv_child_topic_<?php echo esc_attr($child_topic->term_id); ?>" name="tmv_topics[]" value="<?php echo esc_attr($child_topic->term_id); ?>" class="tmv-child-topic-input">
								<label for="tmv_child_topic_<?php echo esc_attr($child_topic->term_id); ?>" class="tmv-child-topic-button"><?php echo esc_html($child_topic->name); ?></label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</fieldset>

		<!-- Contact email -->
		<p class="tmv-field">
			<label for="tmv_contact_email"><strong>Contact E-mail</strong></label><br>
			<input type="email" id="tmv_contact_email" name="tmv_contact_email" maxlength="320" placeholder="name@example.com" class="tmv-input-full">
		</p>

		<!-- Notes -->
		<p class="tmv-field">
			<label for="tmv_notes"><strong>Notes</strong></label><br>
			<textarea id="tmv_notes" class="tmv-input-full" name="tmv_notes" rows="8" maxlength="5000"></textarea>
		</p>

		<p><input type="submit" value="Submit Event"></p>
	</form>
</div>
