<?php

if (!defined('ABSPATH')) {
	exit;
}

$speaker_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows(
	is_array($details['speakers']) ? $details['speakers'] : []
);

$organizer_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows(
	is_array($details['organizers']) ? $details['organizers'] : []
);
?>

<div class="tmv-admin-details-box">

	<!-- Date and time -->
	<div class="tmv-admin-date-time-section">
	
		<div class="tmv-admin-flex-row">
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_date_start_admin" class="tmv-admin-field-label">
					<strong>Start date*</strong>
				</label>
				<input
					type="date"
					id="tmv_date_start_admin"
					name="tmv_date_start_admin"
					value="<?php echo esc_attr($details['date_start_for_input']); ?>"
					class="tmv-admin-input"
					required
				>
			</p>
	
			<p id="tmv-admin-end-date-block" class="tmv-admin-field tmv-admin-flex-col tmv-admin-hidden">
				<label for="tmv_date_end_admin" class="tmv-admin-field-label">
					<strong>End date*</strong>
				</label>
				<input
					type="date"
					id="tmv_date_end_admin"
					name="tmv_date_end_admin"
					value="<?php echo esc_attr($details['date_end_for_input']); ?>"
					class="tmv-admin-input"
				>
			</p>
		</div>
	
		<div id="tmv-admin-time-block" class="tmv-admin-flex-row tmv-admin-hidden">
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_time_start_admin" class="tmv-admin-field-label">
					<strong>Start time*</strong>
				</label>
				<input
					type="time"
					id="tmv_time_start_admin"
					name="tmv_time_start_admin"
					value="<?php echo esc_attr($details['time_start_for_input']); ?>"
					class="tmv-admin-input"
				>
			</p>
	
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_time_end_admin" class="tmv-admin-field-label">
					<strong>End time*</strong>
				</label>
				<input
					type="time"
					id="tmv_time_end_admin"
					name="tmv_time_end_admin"
					value="<?php echo esc_attr($details['time_end_for_input']); ?>"
					class="tmv-admin-input"
				>
			</p>
		</div>
	
		<fieldset class="tmv-admin-date-time-options">
			<label class="tmv-admin-option-label">
				<input
					type="checkbox"
					id="tmv_is_multi_day_admin"
					name="tmv_is_multi_day_admin"
					value="1"
					<?php checked($details['is_multi_day']); ?>
				>
				Multi-day event
			</label>
	
			<label class="tmv-admin-option-label">
				<input
					type="checkbox"
					id="tmv_has_time_admin"
					name="tmv_has_time_admin"
					value="1"
					<?php checked($details['has_time']); ?>
				>
				Specify time
			</label>
		</fieldset>
	
	</div>

  	<!-- Abstract -->
	<p class="tmv-admin-field">
		<label for="tmv_abstract_admin" class="tmv-admin-field-label">
			<strong>Abstract</strong>
		</label>
		<textarea
			id="tmv_abstract_admin"
			name="tmv_abstract_admin"
			rows="6"
			class="tmv-admin-input"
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
			class="tmv-admin-input"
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
			class="tmv-admin-input"
		><?php echo esc_textarea($details['notes']); ?></textarea>
	</p>

  	<!-- Venue section -->
	<div id="tmv-admin-venue-fields">
		<hr>
	
		<p class="tmv-admin-section-heading"><strong>Venue</strong></p>
	
		<p class="tmv-admin-field">
			<label for="tmv_venue_name_admin">Venue name</label>
			<input type="text" id="tmv_venue_name_admin" name="tmv_venue_name_admin" value="<?php echo esc_attr($details['venue_name']); ?>" class="tmv-admin-input">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_venue_building_admin">Building</label>
			<input type="text" id="tmv_venue_building_admin" name="tmv_venue_building_admin" value="<?php echo esc_attr($details['venue_building']); ?>" class="tmv-admin-input">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_venue_room_admin">Room</label>
			<input type="text" id="tmv_venue_room_admin" name="tmv_venue_room_admin" value="<?php echo esc_attr($details['venue_room']); ?>" class="tmv-admin-input">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_venue_address_admin">Address</label>
			<input type="text" id="tmv_venue_address_admin" name="tmv_venue_address_admin" value="<?php echo esc_attr($details['venue_address']); ?>" class="tmv-admin-input">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_venue_notes_admin">Notes</label>
			<textarea id="tmv_venue_notes_admin" name="tmv_venue_notes_admin" value="<?php echo esc_textarea($details['venue_notes']); ?>" class="tmv-admin-input"></textarea>
		</p>
	</div>

  	<!-- Online section -->
	<div id="tmv-admin-online-fields">
		<hr>
	
		<p class="tmv-admin-section-heading"><strong>Online</strong></p>
	
		<p class="tmv-admin-field">
			<label for="tmv_online_platform_admin">Videoconference platform</label>
			<input type="text" id="tmv_online_platform_admin" name="tmv_online_platform_admin" value="<?php echo esc_attr($details['online_platform']); ?>" class="tmv-admin-input">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_online_url_admin">Videoconference URL</label>
			<input type="url" id="tmv_online_url_admin" name="tmv_online_url_admin" value="<?php echo esc_attr($details['online_url']); ?>" class="tmv-admin-input">
		</p>
	
		<p class="tmv-admin-field">
			<label for="tmv_online_notes_admin">Online notes</label>
			<textarea id="tmv_online_notes_admin" name="tmv_online_notes_admin" rows="4" class="tmv-admin-input"><?php echo esc_textarea($details['online_notes']); ?></textarea>
		</p>
	</div>

  	<!-- Speakers -->
	<section class="tmv-admin-meta-section">
		<h3 class="tmv-admin-section-heading">Speakers</h3>
	
		<?php
		$speaker_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows(
			$details['speakers'] ?? [],
			5
		);
		?>
	
		<div id="tmv-admin-speakers-container">
			<?php foreach ($speaker_rows as $index => $person) : ?>
				<?php
				$type = 'speaker';
				require TMV_EM_PATH . 'templates/admin-event-person-fields.php';
				?>
			<?php endforeach; ?>
		</div>
	
		<p>
			<button type="button" class="button" id="tmv-admin-add-speaker">+</button>
		</p>
	
		<template id="tmv-admin-speaker-template">
			<?php
			$type = 'speaker';
			$index = '__INDEX__';
			$person = [
				'first_name'  => '',
				'last_name'   => '',
				'affiliation' => '',
				'email'       => '',
			];
			require TMV_EM_PATH . 'templates/admin-event-person-fields.php';
			?>
		</template>
	</section>

 	 <!-- Organizers -->
	<section class="tmv-admin-meta-section">
		<h3 class="tmv-admin-section-heading">Organizers</h3>
	
		<?php
		$organizer_rows = TMV_EM_Admin_Event_Editor::get_people_group_rows(
			$details['organizers'] ?? [],
			5
		);
		?>
	
		<div id="tmv-admin-organizers-container">
			<?php foreach ($organizer_rows as $index => $person) : ?>
				<?php
				$type = 'organizer';
				require TMV_EM_PATH . 'templates/admin-event-person-fields.php';
				?>
			<?php endforeach; ?>
		</div>
	
		<p>
			<button type="button" class="button" id="tmv-admin-add-organizer">+</button>
		</p>
	
		<template id="tmv-admin-organizer-template">
			<?php
			$type = 'organizer';
			$index = '__INDEX__';
			$person = [
				'first_name'  => '',
				'last_name'   => '',
				'affiliation' => '',
				'email'       => '',
			];
			require TMV_EM_PATH . 'templates/admin-event-person-fields.php';
			?>
		</template>
	</section>

</div>
