<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- Notes provided to reviewers -->
<?php if (
	current_user_can('edit_others_posts')
	&& trim($details['notes_to_reviewer'] ?? '') !== ''
) : ?>
	<div class="notice notice-warning inline">
		<p>
			<strong>Notes for Reviewers</strong>
		</p>

		<div>
			<?php
			echo nl2br(
				esc_html($details['notes_to_reviewer'])
			);
			?>
		</div>

		<p>
			<em>
				This note was provided by the Contributor and is not publicly visible.
			</em>
		</p>
	</div>
<?php endif; ?>

<div class="tmv-admin-details-box">

	<!-- Editorial review -->
	<section class="tmv-admin-section">
		<p class="tmv-admin-section-title">
			<strong>Editorial Review</strong>
		</p>

		<!-- Review note -->
		<p class="tmv-admin-field">
			<label
				for="tmv_review_note"
				class="tmv-admin-label"
			>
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

		<!-- Correction request -->
		<p class="tmv-admin-field">
			<label class="tmv-admin-option">
				<input
					type="checkbox"
					name="tmv_request_corrections"
					value="1"
				>
				<span>Request corrections from contributor</span>
			</label>
		</p>

		<!-- Current editorial status -->
		<?php if (($details['editorial_flag'] ?? '') === 'needs_correction') : ?>
			<p class="description">
				<strong>Current editorial flag:</strong>
				Needs correction
			</p>
		<?php endif; ?>

		<!-- Previous review information -->
		<?php if (
			!empty($details['review_note_by'])
			|| !empty($details['review_note_at'])
		) : ?>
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

		<!-- Editorial workflow description -->
		<p class="description">
			If corrections are requested, the event will remain in Pending Review and
			the contributor will receive this note by email.
		</p>
	</section>

	<!-- Event occurrences -->
	<?php
	$occurrences = (
		isset($details['occurrences'])
		&& is_array($details['occurrences'])
	)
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
	}
	?>

	<!-- Original occurrence data -->
	<input
		type="hidden"
		name="tmv_original_occurrences_admin"
		value="<?php
			echo esc_attr(
				wp_json_encode(
					TMV_EM_Event_Datetime::get_event_occurrences(
						get_the_ID()
					)
				)
			);
		?>"
	>

	<!-- Occurrences editor -->
	<fieldset
		id="tmv-occurrences-fieldset"
		class="tmv-admin-section tmv-admin-section--divided"
	>
		<legend>
			<strong>Dates and times*</strong>
		</legend>

		<!-- Occurrences section controls -->
		<div class="tmv-admin-section-header">
			<p class="tmv-admin-description">
				Add a separate occurrence for each distinct date or date range.
			</p>

			<button
				type="button"
				id="tmv-admin-add-occurrence"
				class="button"
				aria-label="Add occurrence"
			>+</button>
		</div>

		<!-- Existing occurrences -->
		<div id="tmv-admin-occurrences-container">
			<?php foreach ($occurrences as $index => $occurrence) : ?>
				<div class="tmv-admin-occurrence">

					<!-- Occurrence header -->
					<div class="tmv-admin-occurrence-header">
						<p class="tmv-admin-occurrence-title">
							<strong>
								Occurrence
								<span class="tmv-occurrence-number">
									<?php echo esc_html($index + 1); ?>
								</span>
							</strong>
						</p>

						<button
							type="button"
							class="button tmv-admin-remove-occurrence"
							aria-label="Remove occurrence"
						>−</button>
					</div>

					<!-- Occurrence dates -->
					<div class="tmv-admin-occurrence-fields">

						<!-- Start date -->
						<div class="tmv-admin-occurrence-field">
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_start"
								class="tmv-admin-label"
							>
								<strong>Start date*</strong>
							</label>

							<input
								type="date"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_start"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][date_start]"
								class="tmv-admin-control tmv-occurrence-start-date"
								value="<?php echo esc_attr($occurrence['date_start'] ?? ''); ?>"
								required
							>
						</div>

						<!-- End date -->
						<div
							class="
								tmv-admin-occurrence-field
								tmv-occurrence-end-date-block
								tmv-admin-hidden
							"
						>
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_end"
								class="tmv-admin-label"
							>
								<strong>End date*</strong>
							</label>

							<input
								type="date"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_date_end"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][date_end]"
								class="tmv-admin-control tmv-occurrence-end-date"
								value="<?php echo esc_attr($occurrence['date_end'] ?? ''); ?>"
							>
						</div>
					</div>

					<!-- Occurrence times -->
					<div
						class="
							tmv-admin-occurrence-fields
							tmv-occurrence-time-block
							tmv-admin-hidden
						"
					>

						<!-- Start time -->
						<div class="tmv-admin-occurrence-field">
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_start"
								class="tmv-admin-label"
							>
								<strong>Start time*</strong>
							</label>

							<input
								type="time"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_start"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][time_start]"
								class="tmv-admin-control tmv-occurrence-start-time"
								value="<?php echo esc_attr($occurrence['time_start'] ?? ''); ?>"
							>
						</div>

						<!-- End time -->
						<div class="tmv-admin-occurrence-field">
							<label
								for="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_end"
								class="tmv-admin-label"
							>
								<strong>End time*</strong>
							</label>

							<input
								type="time"
								id="tmv_occurrence_admin_<?php echo esc_attr($index); ?>_time_end"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][time_end]"
								class="tmv-admin-control tmv-occurrence-end-time"
								value="<?php echo esc_attr($occurrence['time_end'] ?? ''); ?>"
							>
						</div>
					</div>

					<!-- Occurrence options -->
					<fieldset class="tmv-admin-occurrence-options">

						<!-- Multi-day option -->
						<label class="tmv-admin-option">
							<input
								type="checkbox"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][is_multi_day]"
								value="1"
								class="tmv-occurrence-multi-day"
								<?php checked(!empty($occurrence['is_multi_day'])); ?>
							>
							<span>Multi-day occurrence</span>
						</label>

						<!-- Time option -->
						<label class="tmv-admin-option">
							<input
								type="checkbox"
								name="tmv_occurrences_admin[<?php echo esc_attr($index); ?>][has_time]"
								value="1"
								class="tmv-occurrence-has-time"
								<?php checked(!empty($occurrence['has_time'])); ?>
							>
							<span>Specify time</span>
						</label>
					</fieldset>
				</div>
			<?php endforeach; ?>
		</div>
	</fieldset>

	<!-- New occurrence template -->
	<template id="tmv-admin-occurrence-template">
		<div class="tmv-admin-occurrence">

			<!-- Occurrence header -->
			<div class="tmv-admin-occurrence-header">
				<p class="tmv-admin-occurrence-title">
					<strong>
						Occurrence
						<span class="tmv-occurrence-number"></span>
					</strong>
				</p>

				<button
					type="button"
					class="button tmv-admin-remove-occurrence"
					aria-label="Remove occurrence"
				>−</button>
			</div>

			<!-- Occurrence dates -->
			<div class="tmv-admin-occurrence-fields">

				<!-- Start date -->
				<div class="tmv-admin-occurrence-field">
					<label
						for="tmv_occurrence_admin___INDEX___date_start"
						class="tmv-admin-label"
					>
						<strong>Start date*</strong>
					</label>

					<input
						type="date"
						id="tmv_occurrence_admin___INDEX___date_start"
						name="tmv_occurrences_admin[__INDEX__][date_start]"
						class="tmv-admin-control tmv-occurrence-start-date"
						required
					>
				</div>

				<!-- End date -->
				<div
					class="
						tmv-admin-occurrence-field
						tmv-occurrence-end-date-block
						tmv-admin-hidden
					"
				>
					<label
						for="tmv_occurrence_admin___INDEX___date_end"
						class="tmv-admin-label"
					>
						<strong>End date*</strong>
					</label>

					<input
						type="date"
						id="tmv_occurrence_admin___INDEX___date_end"
						name="tmv_occurrences_admin[__INDEX__][date_end]"
						class="tmv-admin-control tmv-occurrence-end-date"
					>
				</div>
			</div>

			<!-- Occurrence times -->
			<div
				class="
					tmv-admin-occurrence-fields
					tmv-occurrence-time-block
					tmv-admin-hidden
				"
			>

				<!-- Start time -->
				<div class="tmv-admin-occurrence-field">
					<label
						for="tmv_occurrence_admin___INDEX___time_start"
						class="tmv-admin-label"
					>
						<strong>Start time*</strong>
					</label>

					<input
						type="time"
						id="tmv_occurrence_admin___INDEX___time_start"
						name="tmv_occurrences_admin[__INDEX__][time_start]"
						class="tmv-admin-control tmv-occurrence-start-time"
					>
				</div>

				<!-- End time -->
				<div class="tmv-admin-occurrence-field">
					<label
						for="tmv_occurrence_admin___INDEX___time_end"
						class="tmv-admin-label"
					>
						<strong>End time*</strong>
					</label>

					<input
						type="time"
						id="tmv_occurrence_admin___INDEX___time_end"
						name="tmv_occurrences_admin[__INDEX__][time_end]"
						class="tmv-admin-control tmv-occurrence-end-time"
					>
				</div>
			</div>

			<!-- Occurrence options -->
			<fieldset class="tmv-admin-occurrence-options">

				<!-- Multi-day option -->
				<label class="tmv-admin-option">
					<input
						type="checkbox"
						name="tmv_occurrences_admin[__INDEX__][is_multi_day]"
						value="1"
						class="tmv-occurrence-multi-day"
					>
					<span>Multi-day occurrence</span>
				</label>

				<!-- Time option -->
				<label class="tmv-admin-option">
					<input
						type="checkbox"
						name="tmv_occurrences_admin[__INDEX__][has_time]"
						value="1"
						class="tmv-occurrence-has-time"
					>
					<span>Specify time</span>
				</label>
			</fieldset>
		</div>
	</template>

	<!-- Abstract -->
	<p class="tmv-admin-field">
		<label
			for="tmv_abstract_admin"
			class="tmv-admin-label"
		>
			<strong>Abstract</strong>
		</label>

		<textarea
			id="tmv_abstract_admin"
			name="tmv_abstract_admin"
			rows="6"
			class="tmv-admin-control"
		><?php echo esc_textarea($details['abstract']); ?></textarea>
	</p>

	<!-- Contact email -->
	<p class="tmv-admin-field">
		<label
			for="tmv_contact_email_admin"
			class="tmv-admin-label"
		>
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

	<!-- Public notes -->
	<p class="tmv-admin-field">
		<label
			for="tmv_notes_admin"
			class="tmv-admin-label"
		>
			<strong>Notes</strong>
		</label>

		<textarea
			id="tmv_notes_admin"
			name="tmv_notes_admin"
			rows="6"
			class="tmv-admin-control"
		><?php echo esc_textarea($details['notes']); ?></textarea>
	</p>

	<!-- Venue configuration data -->
	<script
		type="application/json"
		id="tmv_admin_venue_data"
	>
		<?php echo wp_json_encode(TMV_EM_Event_Types::get_venue_data()); ?>
	</script>

	<!-- Venue fields -->
	<section
		id="tmv-admin-venue-fields"
		class="tmv-admin-section tmv-admin-section--divided"
	>
		<p class="tmv-admin-section-title">
			<strong>Venue</strong>
		</p>

		<!-- Venue name -->
		<p class="tmv-admin-field">
			<label
				for="tmv_venue_name_admin"
				class="tmv-admin-label"
			>
				Venue name
			</label>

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
							<?php selected(
								$details['venue_name'],
								$venue_term->slug
							); ?>
						>
							<?php echo esc_html($venue_term->name); ?>
						</option>
					<?php endforeach; ?>
				<?php endif; ?>

				<option
					value="other"
					<?php selected($details['venue_is_other'], true); ?>
				>
					Other
				</option>
			</select>
		</p>

		<!-- Known venue fields -->
		<div
			id="tmv-admin-known-venue-fields"
			class="tmv-admin-hidden"
		>
			<div class="tmv-admin-row">

				<!-- Venue building -->
				<p class="tmv-admin-field tmv-admin-column">
					<label
						for="tmv_venue_building_admin"
						class="tmv-admin-label"
					>
						Building
					</label>

					<select
						id="tmv_venue_building_admin"
						name="tmv_venue_building_admin"
						class="tmv-admin-control"
						data-current-value="<?php
							echo esc_attr($details['venue_building']);
						?>"
					>
						<option value="" disabled selected>
							Select building
						</option>
					</select>
				</p>

				<!-- Venue room -->
				<p class="tmv-admin-field tmv-admin-column">
					<label
						for="tmv_venue_room_admin"
						class="tmv-admin-label"
					>
						Room
					</label>

					<select
						id="tmv_venue_room_admin"
						name="tmv_venue_room_admin"
						class="tmv-admin-control"
						data-current-value="<?php
							echo esc_attr($details['venue_room']);
						?>"
					>
						<option value="" disabled selected>
							Select room
						</option>
					</select>
				</p>
			</div>
		</div>

		<!-- Custom venue fields -->
		<div
			id="tmv-admin-other-venue-fields"
			class="tmv-admin-hidden"
		>

			<!-- Custom venue name -->
			<p class="tmv-admin-field">
				<label
					for="tmv_venue_custom_name_admin"
					class="tmv-admin-label"
				>
					Specify venue
				</label>

				<input
					type="text"
					id="tmv_venue_custom_name_admin"
					name="tmv_venue_custom_name_admin"
					value="<?php
						echo esc_attr($details['venue_custom_name']);
					?>"
					class="tmv-admin-control"
				>
			</p>

			<!-- Custom venue address -->
			<p class="tmv-admin-field">
				<label
					for="tmv_venue_address_admin"
					class="tmv-admin-label"
				>
					Address
				</label>

				<input
					type="text"
					id="tmv_venue_address_admin"
					name="tmv_venue_address_admin"
					value="<?php
						echo esc_attr($details['venue_address']);
					?>"
					class="tmv-admin-control"
				>
			</p>

			<!-- Custom venue notes -->
			<p class="tmv-admin-field">
				<label
					for="tmv_venue_notes_admin"
					class="tmv-admin-label"
				>
					Venue notes
				</label>

				<textarea
					id="tmv_venue_notes_admin"
					name="tmv_venue_notes_admin"
					rows="4"
					class="tmv-admin-control"
				><?php echo esc_textarea($details['venue_notes']); ?></textarea>
			</p>
		</div>
	</section>

	<!-- Online fields -->
	<section
		id="tmv-admin-online-fields"
		class="tmv-admin-section tmv-admin-section--divided"
	>
		<p class="tmv-admin-section-title">
			<strong>Online</strong>
		</p>

		<!-- Videoconference platform -->
		<p class="tmv-admin-field">
			<label
				for="tmv_online_platform_admin"
				class="tmv-admin-label"
			>
				Videoconference platform
			</label>

			<input
				type="text"
				id="tmv_online_platform_admin"
				name="tmv_online_platform_admin"
				value="<?php echo esc_attr($details['online_platform']); ?>"
				class="tmv-admin-control"
			>
		</p>

		<!-- Videoconference URL -->
		<p class="tmv-admin-field">
			<label
				for="tmv_online_url_admin"
				class="tmv-admin-label"
			>
				Videoconference URL
			</label>

			<input
				type="url"
				id="tmv_online_url_admin"
				name="tmv_online_url_admin"
				value="<?php echo esc_attr($details['online_url']); ?>"
				class="tmv-admin-control"
			>
		</p>

		<!-- Videoconference notes -->
		<p class="tmv-admin-field">
			<label
				for="tmv_online_notes_admin"
				class="tmv-admin-label"
			>
				Notes about the videoconference
			</label>

			<textarea
				id="tmv_online_notes_admin"
				name="tmv_online_notes_admin"
				rows="4"
				class="tmv-admin-control"
			><?php echo esc_textarea($details['online_notes']); ?></textarea>
		</p>
	</section>

	<!-- Person field renderer -->
	<?php
	require_once TMV_EM_PATH . 'templates/admin-event-person-fields.php';
	?>

	<!-- Speakers -->
	<section class="tmv-admin-section tmv-admin-section--divided">

		<!-- Speakers section header -->
		<div class="tmv-admin-section-header">
			<p class="tmv-admin-section-title">
				<strong>Speakers</strong>
			</p>

			<button
				type="button"
				class="button"
				id="tmv-admin-add-speaker"
			>+</button>
		</div>

		<!-- Speaker rows preparation -->
		<?php
		$speaker_rows =
			TMV_EM_Admin_Event_Editor::get_people_group_rows(
				$details['speakers'] ?? [],
				5,
				true
			);
		?>

		<!-- Existing speakers -->
		<div id="tmv-admin-speakers-container">
			<?php foreach ($speaker_rows as $index => $person) : ?>
				<?php
				tmv_em_render_single_person_fields(
					'speaker',
					$index,
					$person
				);
				?>
			<?php endforeach; ?>
		</div>

		<!-- New speaker template -->
		<template id="tmv-admin-speaker-template">
			<?php
			tmv_em_render_single_person_fields(
				'speaker',
				'__INDEX__',
				[
					'first_name'         => '',
					'last_name'          => '',
					'affiliation'        => '',
					'email'              => '',
					'website'            => '',
					'presence_date_start' => '',
					'presence_date_end'   => '',
				]
			);
			?>
		</template>
	</section>

	<!-- Organizers -->
	<section class="tmv-admin-section tmv-admin-section--divided">

		<!-- Organizers section header -->
		<div class="tmv-admin-section-header">
			<p class="tmv-admin-section-title">
				<strong>Organizers</strong>
			</p>

			<button
				type="button"
				class="button"
				id="tmv-admin-add-organizer"
			>+</button>
		</div>

		<!-- Organizer rows preparation -->
		<?php
		$organizer_rows =
			TMV_EM_Admin_Event_Editor::get_people_group_rows(
				$details['organizers'] ?? [],
				5
			);
		?>

		<!-- Existing organizers -->
		<div id="tmv-admin-organizers-container">
			<?php foreach ($organizer_rows as $index => $person) : ?>
				<?php
				tmv_em_render_single_person_fields(
					'organizer',
					$index,
					$person
				);
				?>
			<?php endforeach; ?>
		</div>

		<!-- New organizer template -->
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
	</section>

</div>
