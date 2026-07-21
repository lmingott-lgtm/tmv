<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<?php if (
	current_user_can('edit_others_posts')
	&& trim($details['notes_to_reviewer'] ?? '') !== ''
) : ?>

	<div class="notice notice-warning inline">
		<p><strong>Notes for Reviewers</strong></p>
		<div>
			<?php
			echo nl2br(
				esc_html($details['notes_to_reviewer'])
			);
			?>
		</div>
		<p><em>This note was provided by the Contributor and is not publicly visible.</em></p>
	</div>

<?php endif; ?>

<div class="tmv-admin-details-box">

	<!-- Editorial review -->
	<div class="tmv-admin-editorial-review-section">
		<p class="tmv-admin-section-heading">
			<strong>Editorial Review</strong>
		</p>

		<p class="tmv-admin-field">
			<label for="tmv_review_note" class="tmv-admin-field-label">
				<strong>Review note to contributor</strong>
			</label>
			<textarea
				id="tmv_review_note"
				name="tmv_review_note"
				rows="5"
				class="tmv-admin-control"
				placeholder="Explain what needs to be corrected before publication."
			><?php echo esc_textarea($details['review_note'] ?? ''); ?></textarea>
		</p>

		<p class="tmv-admin-field">
			<label class="tmv-admin-option-label">
				<input
					type="checkbox"
					name="tmv_request_corrections"
					value="1"
				>
				Request corrections from contributor
			</label>
		</p>

		<?php if (($details['editorial_flag'] ?? '') === 'needs_correction') : ?>
			<p class="description">
				<strong>Current editorial flag:</strong> Needs correction
			</p>
		<?php endif; ?>

		<?php if (!empty($details['review_note_by']) || !empty($details['review_note_at'])) : ?>
			<p class="description">
				Last review note:
				<?php if (!empty($details['review_note_by'])) : ?>
					by <?php echo esc_html($details['review_note_by']); ?>
				<?php endif; ?>
				<?php if (!empty($details['review_note_at'])) : ?>
					on <?php echo esc_html($details['review_note_at']); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<p class="description">
			If corrections are requested, the event will remain in Pending Review and the contributor will receive this note by email.
		</p>

		<hr>
	</div>
	
	<!-- Occurrences -->
	<?php $occurrences = isset($details['occurrences'])
		&& is_array($details['occurrences'])
			? $details['occurrences']
			: [];
	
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
	} ?>

	<input
		type="hidden"
		name="tmv_original_occurrences_admin"
		value="<?php
			echo esc_attr(
				wp_json_encode(
					TMV_EM_Event_Datetime::
						get_event_occurrences(
							get_the_ID()
						)
				)
			);
		?>"
	>
	
	<fieldset
		id="tmv-occurrences-fieldset"
		class="tmv-field-large"
	>
		<legend class="tmv-legend-inline">
			<strong>Dates and times*</strong>
		
			<button
				type="button"
				id="tmv-admin-add-occurrence"
				aria-label="Add occurrence"
			>+</button>
		</legend>
		
		<p class="tmv-field-description">
			Add a separate occurrence for each distinct date or date range.
		</p>
		
		<div id="tmv-admin-occurrences-container">
			<?php foreach ($occurrences as $index => $occurrence) : ?>
				<div class="tmv-admin-occurrence-block">
					<div class="tmv-flex-end">
						<button
							type="button"
							class="tmv-admin-remove-occurrence"
							aria-label="Remove occurrence"
						>−</button>
					</div>
		
					<p class="tmv-occurrence-heading">
						<strong>
							Occurrence
							<span class="tmv-occurrence-number">
								<?php echo esc_html($index + 1); ?>
							</span>
						</strong>
					</p>
		
					<div class="tmv-flex-row tmv-person-row">
						<div class="tmv-flex-col">
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_start"
								class="tmv-label-block"
							>
								<strong>Start date*</strong>
							</label>
		
							<input
								type="date"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_start"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][date_start]"
								class="tmv-input-full tmv-occurrence-start-date"
								value="<?php echo esc_attr($occurrence['date_start'] ?? ''); ?>"
								required
							>
						</div>
		
						<div
							class="tmv-flex-col tmv-occurrence-end-date-block tmv-admin-hidden"
						>
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_end"
								class="tmv-label-block"
							>
								<strong>End date*</strong>
							</label>
		
							<input
								type="date"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_end"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][date_end]"
								class="tmv-input-full tmv-occurrence-end-date"
								value="<?php echo esc_attr($occurrence['date_end'] ?? ''); ?>"
							>
						</div>
					</div>
		
					<div
						class="tmv-flex-row tmv-person-row tmv-occurrence-time-block tmv-admin-hidden"
					>
						<div class="tmv-flex-col">
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_start"
								class="tmv-label-block"
							>
								<strong>Start time*</strong>
							</label>
		
							<input
								type="time"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_start"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][time_start]"
								class="tmv-input-full tmv-occurrence-start-time"
								value="<?php echo esc_attr($occurrence['time_start'] ?? ''); ?>"
							>
						</div>
		
						<div class="tmv-flex-col">
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_end"
								class="tmv-label-block"
							>
								<strong>End time*</strong>
							</label>
		
							<input
								type="time"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_end"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][time_end]"
								class="tmv-input-full tmv-occurrence-end-time"
								value="<?php echo esc_attr($occurrence['time_end'] ?? ''); ?>"
							>
						</div>
					</div>
		
					<fieldset class="tmv-date-time-options">
						<label class="tmv-label-block">
							<input
								type="checkbox"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][is_multi_day]"
								value="1"
								class="tmv-occurrence-multi-day"
								<?php checked(!empty($occurrence['is_multi_day'])); ?>
							>
							Multi-day occurrence
						</label>
		
						<label class="tmv-label-block">
							<input
								type="checkbox"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][has_time]"
								value="1"
								class="tmv-occurrence-has-time"
								<?php checked(!empty($occurrence['has_time'])); ?>
							>
							Specify time
						</label>
					</fieldset>
				</div>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<template id="tmv-admin-occurrence-template">
		<div class="tmv-admin-occurrence-block">
			<div class="tmv-flex-end">
				<button
					type="button"
					class="tmv-admin-remove-occurrence"
					aria-label="Remove occurrence"
				>−</button>
			</div>
	
			<p class="tmv-occurrence-heading">
				<strong>
					Occurrence
					<span class="tmv-occurrence-number"></span>
				</strong>
			</p>
	
			<div class="tmv-flex-row tmv-person-row">
				<div class="tmv-flex-col">
					<label
						for="tmv_occurrence_admin___INDEX___date_start"
						class="tmv-label-block"
					>
						<strong>Start date*</strong>
					</label>
	
					<input
						type="date"
						id="tmv_occurrence_admin___INDEX___date_start"
						name="tmv_occurrences_admin[__INDEX__][date_start]"
						class="tmv-input-full tmv-occurrence-start-date"
						required
					>
				</div>
	
				<div
					class="tmv-flex-col tmv-occurrence-end-date-block tmv-admin-hidden"
				>
					<label
						for="tmv_occurrence_admin___INDEX___date_end"
						class="tmv-label-block"
					>
						<strong>End date*</strong>
					</label>
	
					<input
						type="date"
						id="tmv_occurrence_admin___INDEX___date_end"
						name="tmv_occurrences_admin[__INDEX__][date_end]"
						class="tmv-input-full tmv-occurrence-end-date"
					>
				</div>
			</div>
	
			<div
				class="tmv-flex-row tmv-person-row tmv-occurrence-time-block tmv-admin-hidden"
			>
				<div class="tmv-flex-col">
					<label
						for="tmv_occurrence_admin___INDEX___time_start"
						class="tmv-label-block"
					>
						<strong>Start time*</strong>
					</label>
	
					<input
						type="time"
						id="tmv_occurrence_admin___INDEX___time_start"
						name="tmv_occurrences_admin[__INDEX__][time_start]"
						class="tmv-input-full tmv-occurrence-start-time"
					>
				</div>
	
				<div class="tmv-flex-col">
					<label
						for="tmv_occurrence_admin___INDEX___time_end"
						class="tmv-label-block"
					>
						<strong>End time*</strong>
					</label>
	
					<input
						type="time"
						id="tmv_occurrence_admin___INDEX___time_end"
						name="tmv_occurrences_admin[__INDEX__][time_end]"
						class="tmv-input-full tmv-occurrence-end-time"
					>
				</div>
			</div>
	
			<fieldset class="tmv-date-time-options">
				<label class="tmv-label-block">
					<input
						type="checkbox"
						name="tmv_occurrences_admin[__INDEX__][is_multi_day]"
						value="1"
						class="tmv-occurrence-multi-day"
					>
					Multi-day occurrence
				</label>
	
				<label class="tmv-label-block">
					<input
						type="checkbox"
						name="tmv_occurrences_admin[__INDEX__][has_time]"
						value="1"
						class="tmv-occurrence-has-time"
					>
					Specify time
				</label>
			</fieldset>
		</div>
	</template>

  	<!-- Abstract -->
	<p class="tmv-admin-field">
		<label for="tmv_abstract_admin" class="tmv-admin-field-label">
			<strong>Abstract</strong>
		</label>
		<textarea
			id="tmv_abstract_admin"
			name="tmv_abstract_admin"
			rows="6"
			class="tmv-admin-control"
		><?php echo esc_textarea($details['abstract']); ?></textarea>
	</p>

  	<!-- Contact e-mail -->
	<p class="tmv-admin-field">
		<label for="tmv_contact_email_admin" class="tmv-admin-field-label">
			<strong>Contact e-mail</strong>
		</label>
		<input
			type="email"
			id="tmv_contact_email_admin"
			name="tmv_contact_email_admin"
			value="<?php echo esc_attr($details['contact_email']); ?>"
			class="tmv-admin-control"
		>
	</p>

	<!-- Notes -->
	<p class="tmv-admin-field">
		<label for="tmv_notes_admin" class="tmv-admin-field-label">
			<strong>Notes</strong>
		</label>
		<textarea
			id="tmv_notes_admin"
			name="tmv_notes_admin"
			rows="6"
			class="tmv-admin-control"
		><?php echo esc_textarea($details['notes']); ?></textarea>
	</p>

	<!-- Venue section -->
	<script type="application/json" id="tmv_admin_venue_data">
		<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data()); ?>
	</script>
	
	<div id="tmv-admin-venue-fields">
		<hr>
	
		<p class="tmv-admin-section-heading"><strong>Venue</strong></p>
	
		<p class="tmv-admin-field">
			<label for="tmv_venue_name_admin">Venue name</label>
			<select
				id="tmv_venue_name_admin"
				name="tmv_venue_name_admin"
				class="tmv-admin-control"
			>
				<option value="" disabled>Select venue</option>
	
				<?php
				$venue_terms = get_terms([
					'taxonomy'   => TMV_EM_Event_Types::TAX_INSTITUTION,
					'hide_empty' => false,
				]);
				?>
	
				<?php if (!is_wp_error($venue_terms)) : ?>
					<?php foreach ($venue_terms as $venue_term) : ?>
						<option
							value="<?php echo esc_attr($venue_term->slug); ?>"
							<?php selected($details['venue_name'], $venue_term->slug); ?>
						>
							<?php echo esc_html($venue_term->name); ?>
						</option>
					<?php endforeach; ?>
				<?php endif; ?>
	
				<option value="other" <?php selected($details['venue_is_other'], true); ?>>
					Other
				</option>
			</select>
		</p>
	
		<div id="tmv-admin-known-venue-fields" class="tmv-admin-hidden">
			<div class="tmv-admin-flex-row">
				<p class="tmv-admin-field tmv-admin-flex-col">
					<label for="tmv_venue_building_admin">Building</label>
					<select
						id="tmv_venue_building_admin"
						name="tmv_venue_building_admin"
						class="tmv-admin-control"
						data-current-value="<?php echo esc_attr($details['venue_building']); ?>"
					>
						<option value="" disabled selected>Select building</option>
					</select>
				</p>
	
				<p class="tmv-admin-field tmv-admin-flex-col">
					<label for="tmv_venue_room_admin">Room</label>
					<select
						id="tmv_venue_room_admin"
						name="tmv_venue_room_admin"
						class="tmv-admin-control"
						data-current-value="<?php echo esc_attr($details['venue_room']); ?>"
					>
						<option value="" disabled selected>Select room</option>
					</select>
				</p>
			</div>
		</div>
	
		<div id="tmv-admin-other-venue-fields" class="tmv-admin-hidden">
			<p class="tmv-admin-field">
				<label for="tmv_venue_custom_name_admin">Specify venue</label>
				<input
					type="text"
					id="tmv_venue_custom_name_admin"
					name="tmv_venue_custom_name_admin"
					value="<?php echo esc_attr($details['venue_custom_name']); ?>"
					class="tmv-admin-control"
				>
			</p>
	
			<p class="tmv-admin-field">
				<label for="tmv_venue_address_admin">Address</label>
				<input
					type="text"
					id="tmv_venue_address_admin"
					name="tmv_venue_address_admin"
					value="<?php echo esc_attr($details['venue_address']); ?>"
					class="tmv-admin-control"
				>
			</p>
	
			<p class="tmv-admin-field">
				<label for="tmv_venue_notes_admin">Venue notes</label>
				<textarea
					id="tmv_venue_notes_admin"
					name="tmv_venue_notes_admin"
					rows="4"
					class="tmv-admin-control"
				><?php echo esc_textarea($details['venue_notes']); ?></textarea>
			</p>
		</div>
	</div>

  	<!-- Online section -->
	<div id="tmv-admin-online-fields">
		<hr>
	
		<p class="tmv-admin-section-heading"><strong>Online</strong></p>
	
		<p class="tmv-admin-field">
			<label for="tmv_online_platform_admin">Videoconference platform</label>
			<input type="text" id="tmv_online_platform_admin" name="tmv_online_platform_admin" value="<?php echo esc_attr($details['online_platform']); ?>" class="tmv-admin-control">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_online_url_admin">Videoconference URL</label>
			<input type="url" id="tmv_online_url_admin" name="tmv_online_url_admin" value="<?php echo esc_attr($details['online_url']); ?>" class="tmv-admin-control">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_online_notes_admin">Notes about the videoconference</label>
			<textarea id="tmv_online_notes_admin" name="tmv_online_notes_admin" rows="4" class="tmv-admin-control"><?php echo esc_textarea($details['online_notes']); ?></textarea>
		</p>
	</div>

	<?php
	require_once TMV_EM_PATH . 'templates/admin-event-person-fields.php';
	?>
	
	<!-- Speakers -->
	<div class="tmv-admin-section-divider">
		<hr>
		<div class="tmv-admin-section-heading-row">
			<p class="tmv-admin-section-heading"><strong>Speakers</strong></p>
			<button type="button" class="button" id="tmv-admin-add-speaker">+</button>
		</div>
	</div>
	
	<?php
	$speaker_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows(
		$details['speakers'] ?? [],
		5,
		true
	);
	?>
	
	<div id="tmv-admin-speakers-container">
		<?php foreach ($speaker_rows as $index => $person) : ?>
			<?php tmv_em_render_single_person_fields('speaker', $index, $person); ?>
		<?php endforeach; ?>
	</div>
	
	<template id="tmv-admin-speaker-template">
		<?php
		tmv_em_render_single_person_fields(
			'speaker',
			'__INDEX__',
			[
				'first_name'  => '',
				'last_name'   => '',
				'affiliation' => '',
				'email'       => '',
				'website'     => '',
			]
		);
		?>
	</template>
	
	<!-- Organizers -->
	<div class="tmv-admin-section-divider">
		<hr>
		<div class="tmv-admin-section-heading-row">
			<p class="tmv-admin-section-heading"><strong>Organizers</strong></p>
			<button type="button" class="button" id="tmv-admin-add-organizer">+</button>
		</div>
	</div>
	
	<?php
	$organizer_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows(
		$details['organizers'] ?? [],
		5
	);
	?>
	
	<div id="tmv-admin-organizers-container">
		<?php foreach ($organizer_rows as $index => $person) : ?>
			<?php tmv_em_render_single_person_fields('organizer', $index, $person); ?>
		<?php endforeach; ?>
	</div>
	
	<template id="tmv-admin-organizer-template">
		<?php
		tmv_em_render_single_person_fields(
			'organizer',
			'__INDEX__',
			[
				'first_name'  => '',
				'last_name'   => '',
				'affiliation' => '',
				'email'       => '',
				'website'     => '',
			]
		);
		?>
	</template>

</div>
