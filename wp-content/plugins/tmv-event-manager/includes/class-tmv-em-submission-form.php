<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Submission_Form {
	const NONCE_ACTION = 'tmv_public_event_form_submit';
	const SHORTCODE = 'tmv_event_submission_form';
	const OLD_VALUES_TRANSIENT_PREFIX = 'tmv_submission_form_old_';

	public static function init(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
		add_action('init', [__CLASS__, 'handle_form_submission']);
	}

	/* Render Event Submission Form through shortcode */
	public static function render_shortcode(): string {
		self::enqueue_assets();
	
		if (!is_user_logged_in()) {
			auth_redirect();
		}
	
		if (!current_user_can('edit_posts')) {
			wp_die('You are not allowed to access this page.');
		}

		$edit_event_id = self::get_edit_event_id_from_request();
		$is_edit_mode = $edit_event_id > 0;
	
		$event_types = self::get_terms_safe(TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$institutions = self::get_terms_safe(TMV_EM_Event_Types::TAX_INSTITUTION);
		$formats = self::get_terms_safe(TMV_EM_Event_Types::TAX_FORMAT);
		$research_areas = self::get_terms_safe(TMV_EM_Event_Types::TAX_RESEARCH_AREA);

		$relationship_candidates = self::get_relationship_candidates($edit_event_id);
	
		$message = '';
		$status = '';
		$old_values = $is_edit_mode ? self::get_event_values_for_form($edit_event_id) : [];

		$correction_warning = [];

		if ($is_edit_mode) {
			$editorial_flag = (string) get_post_meta(
				$edit_event_id,
				TMV_EM_Event_Types::META_EDITORIAL_FLAG,
				true
			);
		
			$review_note = trim((string) get_post_meta(
				$edit_event_id,
				TMV_EM_Admin_Event_Editor::META_REVIEW_NOTE,
				true
			));
		
			if (
				$editorial_flag === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION
				&& $review_note !== ''
			) {
				$correction_warning = [
					'review_note' => $review_note,
				];
			}
		}
	
		if (isset($_GET['tmv_form_status'])) {
			$status = sanitize_text_field(wp_unslash($_GET['tmv_form_status']));
		
			if ($status === 'success') {
				$message = '<div class="tmv-form-notice tmv-form-success">Event submitted successfully.</div>';
				self::delete_old_values();
			} elseif ($status === 'updated') {
				$message = '<div class="tmv-form-notice tmv-form-success">Event updated successfully.</div>';
				self::delete_old_values();
			} elseif ($status === 'updated_pending_review') {
				$message = '<div class="tmv-form-notice tmv-form-warning">Event updated successfully. Because critical information was changed, the event has been removed from publication and sent back to pending review.</div>';
				self::delete_old_values();
			} elseif ($status === 'missing_field') {
				$message = '<div class="tmv-form-notice tmv-form-error">Please check that all required fields are completed correctly.</div>';
				$old_values = self::get_old_values();
				self::delete_old_values();
			} elseif ($status === 'error') {
				$message = '<div class="tmv-form-notice tmv-form-error">There was an error while submitting the event.</div>';
				$old_values = self::get_old_values();
				self::delete_old_values();
			}
		}
	
		$value_start = $old_values['tmv_date_start'] ?? '';
		$value_end = $old_values['tmv_date_end'] ?? '';
	
		ob_start();
	
		$template_path = TMV_EM_PATH . 'templates/submission-form.php';
	
		if (!file_exists($template_path)) {
			return '<div class="tmv-form-notice tmv-form-error">Form template not found.</div>';
		}
	
		include $template_path;
	
		return ob_get_clean();
	}

	/* Collect and store data submitted through the form */
	public static function handle_form_submission(): void {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}

		if (empty($_POST['tmv_public_event_form_submitted'])) {
			return;
		}

		if (!is_user_logged_in() || !current_user_can('edit_posts')) {
			self::redirect_with_status('error');
		}

		if (!empty($_POST['tmv_hp_field'])) {
			wp_die('Spam detected');
		}

		if (
			empty($_POST['tmv_public_event_form_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_public_event_form_nonce'])),
				self::NONCE_ACTION
			)
		) {
			self::redirect_with_status('error');
		}

		$edit_event_id = isset($_POST['tmv_event_id'])
			? absint(wp_unslash($_POST['tmv_event_id']))
			: 0;
		
		$is_edit_mode = $edit_event_id > 0;
		
		if ($is_edit_mode && !self::current_user_can_edit_frontend_event($edit_event_id)) {
			self::redirect_with_status('error');
		}

		/* Title, Abstract, Contact E-mail, Notes */
		$title = isset($_POST['tmv_title'])
			? sanitize_text_field(wp_unslash($_POST['tmv_title']))
			: '';

		$abstract = isset($_POST['tmv_abstract'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_abstract']))
			: '';

		$raw_contact_email = isset($_POST['tmv_contact_email'])
			? trim((string) wp_unslash($_POST['tmv_contact_email']))
			: '';
		
		$contact_email = TMV_EM_Event_Types::sanitize_optional_email($raw_contact_email);
		
		if ($raw_contact_email !== '' && $contact_email === '') {
			self::redirect_with_status('error', true);
		}

		$notes = isset($_POST['tmv_notes'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_notes']))
			: '';

		$notes_to_reviewer = isset($_POST['tmv_notes_to_reviewer'])
			? sanitize_textarea_field(
				wp_unslash($_POST['tmv_notes_to_reviewer']))
			: '';

		/* Dates and times */
		$date_start = isset($_POST['tmv_date_start'])
			? sanitize_text_field(wp_unslash($_POST['tmv_date_start']))
			: '';

		$date_end = isset($_POST['tmv_date_end'])
			? sanitize_text_field(wp_unslash($_POST['tmv_date_end']))
			: '';

		$time_start = isset($_POST['tmv_time_start'])
			? sanitize_text_field(wp_unslash($_POST['tmv_time_start']))
			: '';

		$time_end = isset($_POST['tmv_time_end'])
			? sanitize_text_field(wp_unslash($_POST['tmv_time_end']))
			: '';

		$is_multi_day = !empty($_POST['tmv_is_multi_day']);
		$has_time = !empty($_POST['tmv_has_time']);

		if ($is_multi_day && $date_end === '') {
			self::redirect_with_status('missing_field', true);
		}
		
		$datetime_start_input = self::build_datetime_local_input(
			$date_start,
			$has_time ? $time_start : '00:00'
		);

		$datetime_end_input = self::build_datetime_local_input(
			$is_multi_day ? $date_end : $date_start,
			$has_time ? $time_end : '23:59'
		);

		/* Event type and container/contained events */
		$event_type_id = self::get_posted_single_term_id(
			'tmv_event_type',
			TMV_EM_Event_Types::TAX_EVENT_TYPE
		);

		$container_event_id = isset($_POST['tmv_container_event_id'])
			&& !is_array($_POST['tmv_container_event_id'])
				? absint(
					wp_unslash($_POST['tmv_container_event_id'])
				)
				: 0;

		$contained_event_ids = isset($_POST['tmv_contained_event_ids'])
			&& is_array($_POST['tmv_contained_event_ids'])
				? array_values(
					array_unique(
						array_filter(
							array_map(
								'absint',
								wp_unslash(
									$_POST['tmv_contained_event_ids']
								)
							)
						)
					)
				)
				: [];

		/* Institutions */
		$institution_ids = self::get_posted_term_ids(
			'tmv_institutions',
			TMV_EM_Event_Types::TAX_INSTITUTION
		);

		/* Format */
		$format_id = self::get_posted_single_term_id(
			'tmv_format',
			TMV_EM_Event_Types::TAX_FORMAT
		);

		$format_slug = '';

		if ($format_id > 0) {
			$format_term = get_term(
				$format_id,
				TMV_EM_Event_Types::TAX_FORMAT
			);
		
			if ($format_term && !is_wp_error($format_term)) {
				$format_slug = $format_term->slug;
			}
		}

		/* Research areas */
		$research_area_ids = self::get_posted_term_ids(
			'tmv_research_areas',
			TMV_EM_Event_Types::TAX_RESEARCH_AREA
		);

		/* Venue fields */
		$has_venue_fields = in_array($format_slug, ['in-person', 'hybrid'], true);
		
		$venue_name = isset($_POST['tmv_venue_name'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_name']))
			: '';
		
		$venue_choice = $venue_name;
		
		$venue_custom_name = isset($_POST['tmv_venue_custom_name'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_custom_name']))
			: '';
		
		$venue_building = isset($_POST['tmv_venue_building'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_building']))
			: '';
		
		$venue_room = isset($_POST['tmv_venue_room'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_room']))
			: '';
		
		$venue_address = isset($_POST['tmv_venue_address'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_address']))
			: '';
		
		$venue_notes = isset($_POST['tmv_venue_notes'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_venue_notes']))
			: '';
		
		$venue_validation = TMV_EM_Event_Types::validate_venue_fields(
			[
				'venue_name'        => $venue_name,
				'venue_custom_name' => $venue_custom_name,
				'venue_building'    => $venue_building,
				'venue_room'        => $venue_room,
				'venue_address'     => $venue_address,
				'venue_notes'       => $venue_notes,
			],
			$has_venue_fields
		);
		
		if (!empty($venue_validation['errors'])) {
			self::redirect_with_status('missing_field', true);
		}
		
		$venue_values = $venue_validation['values'];
		
		$venue_name = $venue_values['venue_name'];
		$venue_building = $venue_values['venue_building'];
		$venue_room = $venue_values['venue_room'];
		$venue_address = $venue_values['venue_address'];
		$venue_notes = $venue_values['venue_notes'];

		/* Online fields */
		$has_online_fields = in_array($format_slug, ['online', 'hybrid'], true);
		
		$online_platform = isset($_POST['tmv_online_platform'])
			? sanitize_text_field(wp_unslash($_POST['tmv_online_platform']))
			: '';
		
		$raw_online_url = isset($_POST['tmv_online_url'])
			? trim((string) wp_unslash($_POST['tmv_online_url']))
			: '';
		
		$online_url = TMV_EM_Event_Types::sanitize_public_url($raw_online_url);
		
		if ($has_online_fields && $raw_online_url !== '' && $online_url === '') {
			self::redirect_with_status('error', true);
		}
		
		$online_notes = isset($_POST['tmv_online_notes'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_online_notes']))
			: '';
		
		if (!$has_online_fields) {
			$online_platform = '';
			$online_url = '';
			$online_notes = '';
		}

		/* Speakers and Organizers */
		$raw_speakers = isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers'])
			? wp_unslash($_POST['tmv_speakers'])
			: [];
		
		$raw_organizers = isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers'])
			? wp_unslash($_POST['tmv_organizers'])
			: [];
		
		if (
			!TMV_EM_Event_Data::validate_people_group($raw_speakers, true) ||
			!TMV_EM_Event_Data::validate_people_group($raw_organizers)
		) {
			self::redirect_with_status('missing_field', true);
		}
		
		$speakers = TMV_EM_Event_Data::sanitize_people_group($raw_speakers, true);
		$organizers = TMV_EM_Event_Data::sanitize_people_group($raw_organizers);

		if (
			$title === '' ||
			$event_type_id <= 0 ||
			empty($institution_ids) ||
			$format_id <= 0 ||
			$format_slug === '' ||
			$date_start === '' ||
			$datetime_start_input === '' ||
			$datetime_end_input === ''
		) {
			self::redirect_with_status('missing_field', true);
		}

		$event_type_term = get_term(
			$event_type_id,
			TMV_EM_Event_Types::TAX_EVENT_TYPE
		);

		if (
			!$event_type_term instanceof WP_Term
			|| is_wp_error($event_type_term)
		) {
			self::redirect_with_status('missing_field', true);
		}

		$event_type_slug = $event_type_term->slug;

		$is_single_event = TMV_EM_Event_Relationships::is_single_event_type(
			$event_type_slug
		);

		$is_container_event = TMV_EM_Event_Relationships::is_container_event_type(
			$event_type_slug
		);

		if (!$is_single_event && !$is_container_event) {
			self::redirect_with_status('error', true);
		}

		if (
			$is_single_event
			&& $container_event_id > 0
			&& !self::submitted_container_is_valid(
				$container_event_id,
				$event_type_slug,
				$edit_event_id
			)
		) {
			self::redirect_with_status('error', true);
		}

		if (
			$is_container_event
			&& !self::submitted_contained_events_are_valid(
				$contained_event_ids,
				$event_type_slug,
				$edit_event_id
			)
		) {
			self::redirect_with_status('error', true);
		}

		if ($is_multi_day && $date_end === '') {
			self::redirect_with_status('missing_field', true);
		}

		if ($has_time && ($time_start === '' || $time_end === '')) {
			self::redirect_with_status('missing_field', true);
		}

		$datetime_start_utc = TMV_EM_Event_Datetime::local_to_utc_mysql($datetime_start_input);
		$datetime_end_utc = TMV_EM_Event_Datetime::local_to_utc_mysql($datetime_end_input);

		if ($datetime_start_utc === '' || $datetime_end_utc === '') {
			self::redirect_with_status('missing_field', true);
		}

		if (strtotime($datetime_end_utc) <= strtotime($datetime_start_utc)) {
			self::redirect_with_status('error', true);
		}

		$requires_review = false;

		$critical_update_context_marked = false;
		
		if ($is_edit_mode) {
			$requires_review = self::requires_pending_review_after_critical_update(
				$edit_event_id,
				[
					'title'              => $title,
					'date_start'         => $date_start,
					'date_end'           => $is_multi_day ? $date_end : $date_start,
					'event_type_id'      => $event_type_id,
					'institution_ids'    => $institution_ids,
					'format_id'			 => $format_id,
					'venue_choice'       => $venue_choice,
					'venue_custom_name'  => $venue_custom_name,
				]
			);
		
			$new_status = $requires_review
				? 'pending'
				: (string) get_post_status($edit_event_id);
		
			if ($new_status === '') {
				$new_status = 'pending';
			}
		
			$post_data = [
				'ID'         => $edit_event_id,
				'post_title' => $title,
			];
		
			if ($requires_review) {
				$post_data['post_status'] = 'pending';
		
				if (class_exists('TMV_EM_Notifications')) {
					TMV_EM_Notifications::mark_critical_update_context($edit_event_id);
					$critical_update_context_marked = true;
				}
			}
		
			$post_id = wp_update_post($post_data, true);
		
			if ($critical_update_context_marked && class_exists('TMV_EM_Notifications')) {
				TMV_EM_Notifications::clear_status_change_context($edit_event_id);
			}
		
		} else {
			$post_id = wp_insert_post([
				'post_type'   => TMV_EM_Event_Types::CPT,
				'post_status' => 'pending',
				'post_title'  => $title,
				'post_author' => get_current_user_id(),
			], true);
		
			if (!is_wp_error($post_id) && $post_id) {
				TMV_EM_Event_Types::force_event_slug((int) $post_id, $title);
			}
		}

		if (is_wp_error($post_id) || !$post_id) {
			self::redirect_with_status('error', true);
		}

		wp_set_post_terms($post_id, [$event_type_id], TMV_EM_Event_Types::TAX_EVENT_TYPE, false);
		wp_set_post_terms($post_id, $institution_ids, TMV_EM_Event_Types::TAX_INSTITUTION, false);
		wp_set_post_terms($post_id, [$format_id], TMV_EM_Event_Types::TAX_FORMAT, false);
		wp_set_post_terms($post_id, $research_area_ids, TMV_EM_Event_Types::TAX_RESEARCH_AREA, false);

		self::save_event_relationships(
			(int) $post_id,
			$event_type_slug,
			$container_event_id,
			$contained_event_ids
		);

		update_post_meta($post_id, TMV_EM_Event_Types::META_ABSTRACT, $abstract);
		update_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, $contact_email);
		update_post_meta($post_id, TMV_EM_Event_Types::META_NOTES, $notes);
		
		update_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START, $datetime_start_utc);
		update_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END, $datetime_end_utc);
		
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, $venue_name);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING, $venue_building);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM, $venue_room);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS, $venue_address);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NOTES, $venue_notes);

		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM, $online_platform);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL, $online_url);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES, $online_notes);

		update_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, $speakers);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, $organizers);

		update_post_meta($post_id, TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER, $notes_to_reviewer);

		if (!$is_edit_mode) {
			do_action('tmv_em_event_submitted', (int) $post_id);
		}
		
		if ($is_edit_mode && $requires_review) {
			update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_CRITICAL_UPDATE);
		
			do_action('tmv_em_critical_update', (int) $post_id);
		
			self::redirect_with_status('updated_pending_review');
		}
		
		if ($is_edit_mode) {
			self::maybe_mark_correction_submitted_after_contributor_update((int) $post_id);
		}
		
		self::redirect_with_status($is_edit_mode ? 'updated' : 'success');
	}

	/* Retrieve all taxonomy terms */
	private static function get_terms_safe(string $taxonomy): array {
		$terms = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		]);

		return is_wp_error($terms) ? [] : $terms;
	}

	/* Retrieve the event ID from the edit URL and validate front-end edit access */
	private static function get_edit_event_id_from_request(): int {
		if (empty($_GET['tmv_event_id'])) {
			return 0;
		}
	
		$event_id = absint(wp_unslash($_GET['tmv_event_id']));
	
		if ($event_id <= 0) {
			return 0;
		}
	
		if (!self::current_user_can_edit_frontend_event($event_id)) {
			wp_die('You are not allowed to edit this event.');
		}
	
		return $event_id;
	}
	
	/* Check whether the current user can edit the selected event from the front end */
	private static function current_user_can_edit_frontend_event(int $event_id): bool {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post) {
			return false;
		}
	
		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return false;
		}
	
		if ($post->post_status === 'trash') {
			return false;
		}
	
		if ((int) $post->post_author === get_current_user_id()) {
			return true;
		}
	
		return current_user_can('edit_others_posts');
	}
	
	/* Convert an existing event into form values used by the submission template */
	private static function get_event_values_for_form(int $event_id): array {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post) {
			return [];
		}

		$datetime_start_raw = (string) get_post_meta(
		    $event_id,
		    TMV_EM_Event_Types::META_DATETIME_START,
		    true
		);
		
		$datetime_end_raw = (string) get_post_meta(
		    $event_id,
		    TMV_EM_Event_Types::META_DATETIME_END,
		    true
		);
	
		$datetime_start = TMV_EM_Event_Datetime::for_form(
			$datetime_start_raw
		);
		
		$datetime_end = TMV_EM_Event_Datetime::for_form(
			$datetime_end_raw
		);
	
		$is_multi_day = TMV_EM_Event_Datetime::is_multi_day(
			$datetime_start_raw,
			$datetime_end_raw
		);
		
		$has_time = TMV_EM_Event_Datetime::has_time(
			$datetime_start_raw,
			$datetime_end_raw
		);

		$stored_venue_name = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME, true);

		$is_known_venue = self::is_known_venue_slug($stored_venue_name);
		
		$form_venue_name = $is_known_venue ? $stored_venue_name : 'other';
		$form_venue_custom_name = $is_known_venue ? '' : $stored_venue_name;
	
		return [
			'tmv_title'             => get_the_title($event_id),
			'tmv_abstract'          => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_ABSTRACT, true),
			'tmv_contact_email'     => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, true),
			'tmv_notes'             => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_NOTES, true),
	
			'tmv_date_start'        => $datetime_start['date'],
			'tmv_time_start'        => $datetime_start['time'],
			'tmv_date_end'          => $datetime_end['date'],
			'tmv_time_end'          => $datetime_end['time'],
			'tmv_is_multi_day'      => $is_multi_day ? '1' : '',
			'tmv_has_time'          => $has_time ? '1' : '',
	
			'tmv_event_type' 		=> self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE),
			'tmv_container_event_id' => (string) absint(
				get_post_meta(
					$event_id,
					TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
					true
				)
			),

			'tmv_contained_event_ids' => array_map(
				static function (array $related_event): string {
					return (string) ($related_event['id'] ?? '');
				},
				TMV_EM_Event_Relationships::get_contained_events($event_id)
			),
		
			'tmv_institutions'      => self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_INSTITUTION),
			'tmv_format'            => self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_FORMAT),
			'tmv_research_areas'    => self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_RESEARCH_AREA),
	
			'tmv_venue_name'        => $form_venue_name,
			'tmv_venue_custom_name' => $form_venue_custom_name,
			'tmv_venue_building'    => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_BUILDING, true),
			'tmv_venue_room'        => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_ROOM, true),
			'tmv_venue_address'     => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_ADDRESS, true),
			'tmv_venue_notes'       => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_NOTES, true),
	
			'tmv_online_platform'   => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM, true),
			'tmv_online_url'        => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_ONLINE_URL, true),
			'tmv_online_notes'      => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_ONLINE_NOTES, true),
	
			'tmv_speakers'          => self::get_array_post_meta($event_id, TMV_EM_Event_Types::META_SPEAKERS),
			'tmv_organizers'        => self::get_array_post_meta($event_id, TMV_EM_Event_Types::META_ORGANIZERS),

			'tmv_notes_to_reviewer' => (string) get_post_meta($event_id, TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER, true),
		];
	}

	/* Return all existing events that can potentially participate in a single/container relationship */
	private static function get_relationship_candidates(
		int $current_event_id = 0
	): array {
		$excluded_event_ids = $current_event_id > 0
			? [$current_event_id]
			: [];
		
		$published_event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post__not_in'   => $excluded_event_ids,
		]);
		
		$own_non_public_event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => [
				'pending',
				'draft',
				'future',
				'private',
			],
			'author'          => get_current_user_id(),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post__not_in'   => $excluded_event_ids,
		]);
		
		$event_ids = array_values(
			array_unique(
				array_merge(
					$published_event_ids,
					$own_non_public_event_ids
				)
			)
		);

		$containers = [];
		$single_events = [];

		foreach ($event_ids as $event_id) {
			$event_id = absint($event_id);

			$event_type = TMV_EM_Event_Relationships::get_event_type_term(
				$event_id
			);

			if (!$event_type instanceof WP_Term) {
				continue;
			}

			$event_data = [
				'id' => $event_id,
				'title' => get_the_title($event_id),
				'event_type_name' => $event_type->name,
				'event_type_slug' => $event_type->slug,
				'container_event_id' => absint(
					get_post_meta(
						$event_id,
						TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						true
					)
				),
			];

			if (
				TMV_EM_Event_Relationships::is_container_event_type(
					$event_type->slug
				)
			) {
				$containers[] = $event_data;
				continue;
			}

			if (
				TMV_EM_Event_Relationships::is_single_event_type(
					$event_type->slug
				)
			) {
				$single_events[] = $event_data;
			}
		}

		usort(
			$containers,
			static function (array $first, array $second): int {
				return strcasecmp(
					$first['title'],
					$second['title']
				);
			}
		);
	
		usort(
			$single_events,
			static function (array $first, array $second): int {
				return strcasecmp(
					$first['title'],
					$second['title']
				);
			}
		);

		return [
			'containers' => $containers,
			'single_events' => $single_events,
		];
	}

	/* Validate a container selected for a submitted single event */
	private static function submitted_container_is_valid(
		int $container_event_id,
		string $single_type_slug,
		int $current_event_id = 0
	): bool {
		if (
			$container_event_id <= 0
			|| $container_event_id === $current_event_id
			|| get_post_type($container_event_id)
				!== TMV_EM_Event_Types::CPT
		) {
			return false;
		}

		$container_type_slug = TMV_EM_Event_Relationships::get_event_type_slug(
			$container_event_id
		);

		return TMV_EM_Event_Relationships::is_valid_event_type_association(
			$single_type_slug,
			$container_type_slug
		);
	}

	/* Validate all single events submitted for one container event */
	private static function submitted_contained_events_are_valid(
		array $single_event_ids,
		string $container_type_slug,
		int $current_event_id = 0
	): bool {
		foreach ($single_event_ids as $single_event_id) {
			$single_event_id = absint($single_event_id);

			if (
				$single_event_id <= 0
				|| $single_event_id === $current_event_id
				|| get_post_type($single_event_id)
					!== TMV_EM_Event_Types::CPT
			) {
				return false;
			}

			$single_type_slug = TMV_EM_Event_Relationships::get_event_type_slug(
				$single_event_id
			);

			if (
				!TMV_EM_Event_Relationships::is_valid_event_type_association(
					$single_type_slug,
					$container_type_slug
				)
			) {
				return false;
			}
		}

		return true;
	}

	/* Save the relationship of either a single event or a container event */
	private static function save_event_relationships(
		int $event_id,
		string $event_type_slug,
		int $container_event_id,
		array $contained_event_ids
	): void {
		if (
			TMV_EM_Event_Relationships::is_single_event_type(
				$event_type_slug
			)
		) {
			self::remove_all_contained_events($event_id);

			if ($container_event_id > 0) {
				TMV_EM_Event_Relationships::set_container_event(
					$event_id,
					$container_event_id
				);
			} else {
				TMV_EM_Event_Relationships::remove_container_event(
					$event_id
				);
			}

			return;
		}

		TMV_EM_Event_Relationships::remove_container_event($event_id);

		if (
			TMV_EM_Event_Relationships::is_container_event_type(
				$event_type_slug
			)
		) {
			self::synchronize_contained_events(
				$event_id,
				$contained_event_ids
			);
		}
	}

	/* Synchronize all children selected for one container event */
	private static function synchronize_contained_events(
		int $container_event_id,
		array $selected_single_event_ids
	): void {
		$selected_single_event_ids = array_values(
			array_unique(
				array_map(
					'absint',
					$selected_single_event_ids
				)
			)
		);

		$current_single_events = TMV_EM_Event_Relationships::get_contained_events(
			$container_event_id
		);

		$current_single_event_ids = array_map(
			static function (array $event): int {
				return absint($event['id'] ?? 0);
			},
			$current_single_events
		);

		foreach ($current_single_event_ids as $single_event_id) {
			if (
				!in_array(
					$single_event_id,
					$selected_single_event_ids,
					true
				)
			) {
				TMV_EM_Event_Relationships::remove_container_event(
					$single_event_id
				);
			}
		}

		foreach ($selected_single_event_ids as $single_event_id) {
			TMV_EM_Event_Relationships::set_container_event(
				$single_event_id,
				$container_event_id
			);
		}
	}

	/* Remove every child currently associated with one event */
	private static function remove_all_contained_events(
		int $event_id
	): void {
		$contained_events = TMV_EM_Event_Relationships::get_contained_events(
			$event_id
		);

		foreach ($contained_events as $contained_event) {
			$single_event_id = absint(
				$contained_event['id'] ?? 0
			);

			if ($single_event_id > 0) {
				TMV_EM_Event_Relationships::remove_container_event(
					$single_event_id
				);
			}
		}
	}
	
	/* Return assigned taxonomy term IDs for a post */
	private static function get_post_term_ids(int $event_id, string $taxonomy): array {
		$terms = wp_get_post_terms($event_id, $taxonomy, [
			'fields' => 'ids',
		]);
	
		if (is_wp_error($terms)) {
			return [];
		}
	
		return array_map('strval', $terms);
	}
	
	/* Return the first assigned taxonomy term ID for a post */
	private static function get_single_post_term_id(int $event_id, string $taxonomy): string {
		$term_ids = self::get_post_term_ids($event_id, $taxonomy);
	
		return $term_ids[0] ?? '';
	}
	
	/* Return array post meta safely */
	private static function get_array_post_meta(int $event_id, string $meta_key): array {
		$value = get_post_meta($event_id, $meta_key, true);
	
		return is_array($value) ? $value : [];
	}

	/* Check whether a published event edited by its Contributor needs renewed review */
	private static function requires_pending_review_after_critical_update(int $event_id, array $new_values): bool {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post) {
			return false;
		}
	
		if ($post->post_status !== 'publish') {
			return false;
		}
	
		if ((int) $post->post_author !== get_current_user_id()) {
			return false;
		}
	
		if (current_user_can('edit_others_posts')) {
			return false;
		}
	
		$old_title = get_the_title($event_id);
	
		if (!self::strings_are_relevantly_similar($old_title, (string) $new_values['title'])) {
			return true;
		}
	
		$old_datetime_start = TMV_EM_Event_Datetime::for_form(
			(string) get_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_START, true)
		);
		
		$old_datetime_end = TMV_EM_Event_Datetime::for_form(
			(string) get_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_END, true)
		);
		
		$old_date_start = $old_datetime_start['date'];
		$old_date_end = $old_datetime_end['date'] !== ''
			? $old_datetime_end['date']
			: $old_date_start;
		
		$new_date_start = (string) $new_values['date_start'];
		$new_date_end = (string) $new_values['date_end'];
		
		if ($old_date_start !== $new_date_start) {
			return true;
		}
		
		if ($old_date_end !== $new_date_end) {
			return true;
		}
	
		$old_event_type_id = (int) self::get_single_post_term_id(
			$event_id,
			TMV_EM_Event_Types::TAX_EVENT_TYPE
		);
		
		$new_event_type_id = isset($new_values['event_type_id'])
			? (int) $new_values['event_type_id']
			: 0;
		
		if ($old_event_type_id !== $new_event_type_id) {
			return true;
		}
	
		$old_institution_ids = self::normalize_term_id_list(
			self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_INSTITUTION)
		);
	
		$new_institution_ids = self::normalize_term_id_list($new_values['institution_ids']);
	
		if ($old_institution_ids !== $new_institution_ids) {
			return true;
		}
	
		$old_format_ids = self::normalize_term_id_list(
			self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_FORMAT)
		);
	
		$new_format_ids = self::normalize_term_id_list([(int) $new_values['format_id']]);
	
		if ($old_format_ids !== $new_format_ids) {
			return true;
		}
	
		$old_venue_name = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME, true);
		
		$old_venue_choice = self::is_known_venue_slug($old_venue_name)
			? $old_venue_name
			: 'other';
		
		$new_venue_choice = (string) $new_values['venue_choice'];
		
		if ($old_venue_choice !== $new_venue_choice) {
			return true;
		}
		
		if ($new_venue_choice === 'other') {
			$old_venue_custom_name = $old_venue_name;
			$new_venue_custom_name = (string) $new_values['venue_custom_name'];
		
			if (!self::strings_are_relevantly_similar($old_venue_custom_name, $new_venue_custom_name)) {
				return true;
			}
		}
	
		return false;
	}

	/* Normalize term ID lists before comparing them */
	private static function normalize_term_id_list(array $ids): array {
		$ids = array_map('absint', $ids);
		$ids = array_filter($ids);
		$ids = array_values(array_unique($ids));
	
		sort($ids, SORT_NUMERIC);
	
		return $ids;
	}
	
	/* Compare two strings using a 90% similarity threshold */
	private static function strings_are_relevantly_similar(string $old_value, string $new_value): bool {
		$old_value = self::normalize_comparable_string($old_value);
		$new_value = self::normalize_comparable_string($new_value);
	
		if ($old_value === $new_value) {
			return true;
		}
	
		if ($old_value === '' || $new_value === '') {
			return false;
		}
	
		similar_text($old_value, $new_value, $percentage);
	
		return $percentage >= 90;
	}

	/* Normalize strings before similarity checks */
	private static function normalize_comparable_string(string $value): string {
		$value = wp_strip_all_tags($value);
		$value = html_entity_decode($value, ENT_QUOTES, get_bloginfo('charset'));
		$value = trim(preg_replace('/\s+/', ' ', $value));
	
		return function_exists('mb_strtolower')
			? mb_strtolower($value)
			: strtolower($value);
	}

	/* Match a submitted single taxonomy term value with the corresponding term ID */
	private static function get_posted_single_term_id(string $field_name, string $taxonomy): int {
		if (!isset($_POST[$field_name]) || is_array($_POST[$field_name])) {
			return 0;
		}
	
		$value = sanitize_text_field(wp_unslash($_POST[$field_name]));
	
		if ($value === '') {
			return 0;
		}
	
		$term_ids = self::validate_term_values_for_taxonomy(
			[$value],
			$taxonomy
		);
	
		if (empty($term_ids)) {
			return 0;
		}
	
		return (int) $term_ids[0];
	}

	/* Match submitted taxonomy terms with corresponding IDs (multi-select) */
	private static function get_posted_term_ids(string $field_name, string $taxonomy): array {
		if (!isset($_POST[$field_name]) || !is_array($_POST[$field_name])) {
			return [];
		}
	
		$values = array_map(
			'sanitize_text_field',
			wp_unslash($_POST[$field_name])
		);
	
		return self::validate_term_values_for_taxonomy(
			$values,
			$taxonomy
		);
	}

	/* Get the user-specific transient key used to store temporary form values */
	private static function get_old_values_transient_key(): string {
		return self::OLD_VALUES_TRANSIENT_PREFIX . get_current_user_id();
	}

	/* Store sanitized submitted form values temporarily for repopulation after validation errors */
	private static function store_old_values(): void {
		if (!is_user_logged_in()) {
			return;
		}
	
		$old_values = [];
	
		$text_fields = [
			'tmv_title',
			'tmv_event_type',
			'tmv_contact_email',
			'tmv_date_start',
			'tmv_date_end',
			'tmv_time_start',
			'tmv_time_end',
			'tmv_format',
			'tmv_venue_name',
			'tmv_venue_custom_name',
			'tmv_venue_building',
			'tmv_venue_room',
			'tmv_venue_address',
			'tmv_online_platform',
			'tmv_online_url',
		];
	
		foreach ($text_fields as $field) {
			if (isset($_POST[$field]) && !is_array($_POST[$field])) {
				$old_values[$field] = sanitize_text_field(wp_unslash($_POST[$field]));
			}
		}
	
		$textarea_fields = [
			'tmv_abstract',
			'tmv_notes',
			'tmv_venue_notes',
			'tmv_online_notes',
			'tmv_notes_to_reviewer',
		];
	
		foreach ($textarea_fields as $field) {
			if (isset($_POST[$field]) && !is_array($_POST[$field])) {
				$old_values[$field] = sanitize_textarea_field(wp_unslash($_POST[$field]));
			}
		}
	
		$array_fields = [
			'tmv_institutions',
			'tmv_research_areas',
		];
	
		foreach ($array_fields as $field) {
			if (isset($_POST[$field]) && is_array($_POST[$field])) {
				$old_values[$field] = array_map(
					'sanitize_text_field',
					wp_unslash($_POST[$field])
				);
			}
		}
	
		$checkbox_fields = [
			'tmv_is_multi_day',
			'tmv_has_time',
		];
	
		foreach ($checkbox_fields as $field) {
			$old_values[$field] = !empty($_POST[$field]) ? '1' : '';
		}
	
		if (isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers'])) {
			$old_values['tmv_speakers'] = TMV_EM_Event_Data::sanitize_people_group(
				wp_unslash($_POST['tmv_speakers']),
				true
			);
		}
	
		if (isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers'])) {
			$old_values['tmv_organizers'] = TMV_EM_Event_Data::sanitize_people_group(
				wp_unslash($_POST['tmv_organizers'])
			);
		}
	
		set_transient(
			self::get_old_values_transient_key(),
			$old_values,
			10 * MINUTE_IN_SECONDS
		);
	}
	
	/* Retrieve temporarily stored form values for the current user */
	private static function get_old_values(): array {
		if (!is_user_logged_in()) {
			return [];
		}
		$old_values = get_transient(self::get_old_values_transient_key());
		return is_array($old_values) ? $old_values : [];
	}

	/* Delete temporarily stored form values for the current user */
	private static function delete_old_values(): void {
		if (!is_user_logged_in()) {
			return;
		}
		delete_transient(self::get_old_values_transient_key());
	}

	/* Mark an event as resubmitted when the Contributor updates it after corrections were requested */
	private static function maybe_mark_correction_submitted_after_contributor_update(int $post_id): void {
		$flag = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);
	
		if ($flag !== TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return;
		}
	
		$post = get_post($post_id);
	
		if (!$post instanceof WP_Post) {
			return;
		}
	
		if ((int) $post->post_author !== get_current_user_id()) {
			return;
		}
	
		if (current_user_can('edit_others_posts')) {
			return;
		}
	
		update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_CORRECTION_SUBMITTED);
	
		do_action('tmv_em_correction_submitted', (int) $post_id);
	}

	/* Redirect after submit */
	private static function redirect_with_status(string $status, bool $preserve_values = false): void {
		if ($preserve_values && in_array($status, ['missing_field', 'error'], true)) {
			self::store_old_values();
		}
	
		$redirect_url = isset($_POST['_wp_http_referer'])
			? wp_unslash($_POST['_wp_http_referer'])
			: '';
	
		if (!$redirect_url) {
			$redirect_url = wp_get_referer();
		}
	
		if (!$redirect_url) {
			$redirect_url = get_permalink();
		}
	
		if (!$redirect_url) {
			$redirect_url = home_url('/');
		}
	
		$redirect_url = remove_query_arg('tmv_form_status', $redirect_url);
		
		$redirect_url = add_query_arg(
			'tmv_form_status',
			$status,
			$redirect_url
		);
	
		wp_safe_redirect($redirect_url);
		exit;
	}

	/* Enqueue CSS and JS scripts for submission form */
	public static function enqueue_assets(): void {
		$shared_css_file = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$css_file        = TMV_EM_PATH . 'assets/css/submission-form.css';
	
		$shared_js_file = TMV_EM_PATH . 'assets/js/tmv-event-ui-shared.js';
		$js_file        = TMV_EM_PATH . 'assets/js/submission-form.js';
	
		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file) ? filemtime($shared_css_file) : false
		);
	
		wp_enqueue_style(
			'tmv-em-submission-form',
			TMV_EM_URL . 'assets/css/submission-form.css',
			['tmv-em-shared'],
			file_exists($css_file) ? filemtime($css_file) : false
		);
	
		wp_enqueue_script(
			'tmv-em-event-ui-shared',
			TMV_EM_URL . 'assets/js/tmv-event-ui-shared.js',
			[],
			file_exists($shared_js_file) ? filemtime($shared_js_file) : false,
			true
		);
	
		wp_enqueue_script(
			'tmv-em-submission-form',
			TMV_EM_URL . 'assets/js/submission-form.js',
			['tmv-em-event-ui-shared'],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}

	/* Build datetime from date and time fields */
	public static function build_datetime_local_input(string $date, string $time): string {
		$date = trim($date);
		$time = trim($time);
	
		if ($date === '') {
			return '';
		}
	
		if ($time === '') {
			$time = '00:00';
		}
	
		$date_object = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
		$date_errors = DateTimeImmutable::getLastErrors();
	
		if (
			!$date_object ||
			($date_errors !== false && ($date_errors['warning_count'] > 0 || $date_errors['error_count'] > 0)) ||
			$date_object->format('Y-m-d') !== $date
		) {
			return '';
		}
	
		$time_object = DateTimeImmutable::createFromFormat('!H:i', $time);
		$time_errors = DateTimeImmutable::getLastErrors();
	
		if (
			!$time_object ||
			($time_errors !== false && ($time_errors['warning_count'] > 0 || $time_errors['error_count'] > 0)) ||
			$time_object->format('H:i') !== $time
		) {
			return '';
		}
	
		return $date . 'T' . $time;
	}

	/* Validate taxonomy terms */
	private static function validate_term_values_for_taxonomy(array $values, string $taxonomy): array {
		$valid_term_ids = [];

		foreach ($values as $value) {
			$value = is_string($value) ? trim($value) : '';

			if ($value === '') {
				continue;
			}

			if (ctype_digit($value)) {
				$term = get_term((int) $value, $taxonomy);
			} else {
				$term = get_term_by('slug', sanitize_title($value), $taxonomy);
			}

			if ($term instanceof WP_Term && !is_wp_error($term)) {
				$valid_term_ids[] = (int) $term->term_id;
			}
		}

		return array_values(array_unique($valid_term_ids));
	}

	/* Check whether a stored venue name matches one of the known institution venue slugs */
	private static function is_known_venue_slug(string $venue_name): bool {
		if ($venue_name === '') {
			return false;
		}
	
		$term = get_term_by(
			'slug',
			$venue_name,
			TMV_EM_Event_Types::TAX_INSTITUTION
		);
	
		return $term instanceof WP_Term;
	}

}
