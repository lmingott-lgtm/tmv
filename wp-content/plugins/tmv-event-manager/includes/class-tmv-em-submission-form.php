<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ================================================================
   TMV EM SUBMISSION FORM
-------------------------------------------------------------------
   Manages the front-end form to create, edit, and submit events
================================================================ */


final class TMV_EM_Submission_Form {
	const NONCE_ACTION = 'tmv_public_event_form_submit';
	const SHORTCODE = 'tmv_event_submission_form';
	const OLD_VALUES_TRANSIENT_PREFIX = 'tmv_submission_form_old_';
	const RELATIONSHIP_DATETIME_ERROR_TRANSIENT_PREFIX = 'tmv_submission_relationship_datetime_error_';

	/* Registra gli hook necessari alla classe. */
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
			wp_die(__('You are not allowed to access this page.', 'tmv-event-manager'));
		}

		$edit_event_id = self::get_edit_event_id_from_request();
		$is_edit_mode = $edit_event_id > 0;
	
		$event_types = self::get_terms_safe(TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$institutions = self::get_terms_safe(TMV_EM_Event_Types::TAX_INSTITUTION);
		$formats = self::get_terms_safe(TMV_EM_Event_Types::TAX_FORMAT);
		$research_areas = self::get_terms_safe(TMV_EM_Event_Types::TAX_RESEARCH_AREA);
	
		$message = '';
		$status = '';
		$old_values = $is_edit_mode ? self::get_event_values_for_form($edit_event_id) : [];

		$correction_warning = [];

		if ($is_edit_mode) {
			$editorial_flag = (string) get_post_meta($edit_event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);
			$review_note = trim((string) get_post_meta($edit_event_id, TMV_EM_Admin_Event_Editor::META_REVIEW_NOTE, true));
		
			if ($editorial_flag === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION && $review_note !== '') {
				$correction_warning = [
					'review_note' => $review_note,
				];
			}
		}
	
		if (isset($_GET['tmv_form_status'])) {
			$status = sanitize_text_field(wp_unslash($_GET['tmv_form_status']));
		
			if ($status === 'success') {
				$message = sprintf(
					'<div class="tmv-notice tmv-notice--success">%s</div>',
					esc_html__('Event submitted successfully.', 'tmv-event-manager')
				);
				self::delete_old_values();
				
			} elseif ($status === 'updated') {
				$message = sprintf(
					'<div class="tmv-notice tmv-notice--success">%s</div>',
					esc_html__('Event updated successfully.', 'tmv-event-manager')
				);
				self::delete_old_values();
				
			} elseif ($status === 'updated_pending_review') {
				$message = sprintf(
					'<div class="tmv-notice tmv-notice--warning">%s</div>',
					esc_html__('Event updated successfully. Because critical information was changed, the event has been removed from publication and sent back to pending review.', 'tmv-event-manager')
				);
				self::delete_old_values();
				
			} elseif ($status === 'missing_field') {
				$message = sprintf(
					'<div class="tmv-notice tmv-notice--error">%s</div>',
					esc_html__('Please check that all required fields are completed correctly.', 'tmv-event-manager')
				);
				$old_values = self::get_old_values();
				self::delete_old_values();
				
			} elseif ($status === 'relationship_datetime_error') {
				$incompatible_events =
					self::get_relationship_datetime_error();
			
				$event_titles = [];
			
				foreach ($incompatible_events as $event) {
					if (!is_array($event)) {
						continue;
					}
			
					$title = isset($event['title']) ? trim((string) $event['title']) : '';
			
					if ($title !== '') {
						$event_titles[] = $title;
					}
				}
			
				if (count($event_titles) === 1) {
					$message = sprintf(
						'<div class="tmv-form-notice tmv-form-error">'
						. esc_html__('The selected dates and times are incompatible with the associated event: %s. ', 'tmv-event-manager')
						. esc_html__('Modify the occurrences or remove the incompatible relationships.', 'tmv-event-manager')
						. '</div>',
						esc_html($event_titles[0])
					);
			
				} elseif (count($event_titles) > 1) {
					$message = sprintf(
						'<div class="tmv-form-notice tmv-form-error">'
						. esc_html__('The selected dates and times are incompatible with the following contained events: %s. ', 'tmv-event-manager')
						. esc_html__('Modify the container occurrences or remove the incompatible events.', 'tmv-event-manager')
						. '</div>',
						esc_html(implode(', ', $event_titles))
					);
			
				} else {
					$message =
						'<div class="tmv-form-notice tmv-form-error">'
						. esc_html__('The selected dates and times are incompatible with one or more associated events. ', 'tmv-event-manager')
						. esc_html__('Modify the occurrences or remove the incompatible relationships.', 'tmv-event-manager')
						. '</div>';
				}
			
				$old_values = self::get_old_values();
				self::delete_old_values();
				self::delete_relationship_datetime_error();
				
			} elseif ($status === 'error') {
				$message = '<div class="tmv-form-notice tmv-form-error">'
					. esc_html__('There was an error while submitting the event.', 'tmv-event-manager')
					. '</div>';
				$old_values = self::get_old_values();
				self::delete_old_values();
			}
		}
	
		ob_start();
	
		$template_path = TMV_EM_PATH . 'templates/submission-form.php';
	
		if (!file_exists($template_path)) {
			return '<div class="tmv-form-notice tmv-form-error">' . esc_html__('Form template not found.', 'tmv-event-manager') . '</div>';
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

		if (!empty($_POST['tmv_honeypot'])) {
			wp_die(__('Spam detected', 'tmv-event-manager'));
		}

		if (empty($_POST['tmv_public_event_form_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tmv_public_event_form_nonce'])), self::NONCE_ACTION)
		) {
			self::redirect_with_status('error');
		}

		$edit_event_id = isset($_POST['tmv_event_id']) ? absint(wp_unslash($_POST['tmv_event_id'])) : 0;
		$is_edit_mode = $edit_event_id > 0;
		
		if ($is_edit_mode && !self::current_user_can_edit_frontend_event($edit_event_id)) {
			self::redirect_with_status('error');
		}

		/* Title, Abstract, Contact E-mail, Notes */
		$title = isset($_POST['tmv_title']) ? sanitize_text_field(wp_unslash($_POST['tmv_title'])) : '';
		$abstract = isset($_POST['tmv_abstract']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_abstract'])) : '';
		
		$raw_contact_email = isset($_POST['tmv_contact_email']) ? trim((string) wp_unslash($_POST['tmv_contact_email'])) : '';
		$contact_email = TMV_EM_Event_Types::sanitize_optional_email($raw_contact_email);
		
		if ($raw_contact_email !== '' && $contact_email === '') {
			self::redirect_with_status('error', true);
		}

		$notes = isset($_POST['tmv_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_notes'])) : '';
		$notes_to_reviewer = isset($_POST['tmv_notes_to_reviewer']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_notes_to_reviewer'])) : '';

		/* Event occurrences */
		$raw_occurrences = isset($_POST['tmv_occurrences']) && is_array($_POST['tmv_occurrences']) ? wp_unslash($_POST['tmv_occurrences']) : [];
		$occurrences = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);

		/* Event Type and container/contained events */
		$event_type_id = self::get_posted_single_term_id('tmv_event_type', TMV_EM_Event_Types::TAX_EVENT_TYPE);

		$container_event_id = isset($_POST['tmv_container_event_id']) && !is_array($_POST['tmv_container_event_id'])
			? absint(wp_unslash($_POST['tmv_container_event_id']))
			: 0;

		$contained_event_ids = isset($_POST['tmv_contained_event_ids']) && is_array($_POST['tmv_contained_event_ids'])
				? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids'])))))
				: [];

		/* Institutions */
		$institution_ids = self::get_posted_term_ids('tmv_institutions', TMV_EM_Event_Types::TAX_INSTITUTION);

		/* Format */
		$format_id = self::get_posted_single_term_id('tmv_format', TMV_EM_Event_Types::TAX_FORMAT);
		$format_slug = '';

		if ($format_id > 0) {
			$format_term = get_term($format_id, TMV_EM_Event_Types::TAX_FORMAT);
		
			if ($format_term && !is_wp_error($format_term)) {
				$format_slug = $format_term->slug;
			}
		}

		/* Research areas */
		$research_area_ids = self::get_posted_term_ids('tmv_research_areas', TMV_EM_Event_Types::TAX_RESEARCH_AREA);

		/* Venue fields */
		$has_venue_fields = in_array($format_slug, ['in-person', 'hybrid'], true);
		
		$venue_name = isset($_POST['tmv_venue_name']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_name'])) : '';
		$venue_choice = $venue_name;
		
		$venue_custom_name = isset($_POST['tmv_venue_custom_name']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_custom_name'])) : '';
		
		$venue_building = isset($_POST['tmv_venue_building']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_building'])) : '';
		$venue_room = isset($_POST['tmv_venue_room']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_room'])) : '';
		
		$venue_address = isset($_POST['tmv_venue_address']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_address'])) : '';
		$venue_notes = isset($_POST['tmv_venue_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_venue_notes'])) : '';
		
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
		
		$venue_name		= $venue_values['venue_name'];
		$venue_building	= $venue_values['venue_building'];
		$venue_room		= $venue_values['venue_room'];
		$venue_address	= $venue_values['venue_address'];
		$venue_notes	= $venue_values['venue_notes'];

		/* Online fields */
		$has_online_fields = in_array($format_slug, ['online', 'hybrid'], true);
		
		$online_platform = isset($_POST['tmv_online_platform']) ? sanitize_text_field(wp_unslash($_POST['tmv_online_platform'])) : '';
		
		$raw_online_url = isset($_POST['tmv_online_url']) ? trim((string) wp_unslash($_POST['tmv_online_url'])) : '';
		$online_url = TMV_EM_Event_Types::sanitize_public_url($raw_online_url);
		
		if ($has_online_fields && $raw_online_url !== '' && $online_url === '') {
			self::redirect_with_status('error', true);
		}
		
		$online_notes = isset($_POST['tmv_online_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_online_notes'])) : '';
		
		if (!$has_online_fields) {
			$online_platform = '';
			$online_url = '';
			$online_notes = '';
		}

		/* Speakers and Organizers */
		$raw_speakers = isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers']) ? wp_unslash($_POST['tmv_speakers']) : [];
		$raw_organizers = isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers']) ? wp_unslash($_POST['tmv_organizers']) : [];
		
		if (!TMV_EM_Event_Data::validate_people_group($raw_speakers, true) || !TMV_EM_Event_Data::validate_people_group($raw_organizers)) {
			self::redirect_with_status('missing_field', true);
		}
		
		$speakers = TMV_EM_Event_Data::sanitize_people_group($raw_speakers, true);
		$organizers = TMV_EM_Event_Data::sanitize_people_group($raw_organizers, false);

		if ($title === '' || $event_type_id <= 0 || empty($institution_ids) || $format_id <= 0 || $format_slug === '' || empty($occurrences)) {
			self::redirect_with_status('missing_field', true);
		}

		$event_type_term = get_term($event_type_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);

		if (!$event_type_term instanceof WP_Term || is_wp_error($event_type_term)) {
			self::redirect_with_status('missing_field', true);
		}

		$event_type_slug = $event_type_term->slug;

		$is_single_event = TMV_EM_Event_Relationships::is_single_event_type($event_type_slug);
		$is_container_event = TMV_EM_Event_Relationships::is_container_event_type($event_type_slug);

		if (!$is_single_event && !$is_container_event) {
			self::redirect_with_status('error', true);
		}

		if ($is_single_event
			&& $container_event_id > 0
			&& !TMV_EM_Event_Relationships::container_is_valid_for_single_type($container_event_id, $event_type_slug, $edit_event_id)
		) {
			self::redirect_with_status('error', true);
		}

		if ($is_container_event
			&& !TMV_EM_Event_Relationships::contained_events_are_valid_for_container_type($contained_event_ids, $event_type_slug, $edit_event_id, get_current_user_id())
		) {
			self::redirect_with_status('error', true);
		}

		if ($is_single_event
			&& $container_event_id > 0
			&& !TMV_EM_Event_Datetime::occurrences_fit_container($occurrences, $container_event_id)
		) {
			self::store_relationship_datetime_error([
				[
					'id'    => $container_event_id,
					'title' => get_the_title($container_event_id),
				],
			]);
		
			self::redirect_with_status('relationship_datetime_error', true);
		}

		if ($is_container_event) {
			$incompatible_contained_events = TMV_EM_Event_Datetime::get_occurrence_incompatible_contained_events($occurrences, $contained_event_ids);

			if (!empty($incompatible_contained_events)) {
				self::store_relationship_datetime_error($incompatible_contained_events);
				self::redirect_with_status('relationship_datetime_error', true);
			}
		}

		$requires_review = false;

		$critical_update_context_marked = false;
		
		if ($is_edit_mode) {
			$requires_review = self::requires_pending_review_after_critical_update(
				$edit_event_id,
				[
					'title'              => $title,
					'occurrences'		 => $occurrences,
					'event_type_id'      => $event_type_id,
					'institution_ids'    => $institution_ids,
					'format_id'			 => $format_id,
					'venue_choice'       => $venue_choice,
					'venue_custom_name'  => $venue_custom_name,
				]
			);
		
			$new_status = $requires_review ? 'pending' : (string) get_post_status($edit_event_id);
		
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

		TMV_EM_Event_Relationships::save_event_relationships((int) $post_id, $event_type_slug, $container_event_id, $contained_event_ids);

		update_post_meta($post_id, TMV_EM_Event_Types::META_ABSTRACT, $abstract);
		update_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, $contact_email);
		update_post_meta($post_id, TMV_EM_Event_Types::META_NOTES, $notes);
		
		TMV_EM_Event_Datetime::save_event_occurrences((int) $post_id, $occurrences);
		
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
			wp_die(__('You are not allowed to edit this event.', 'tmv-event-manager'));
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

		$stored_venue_name = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME, true);

		$is_known_venue = self::is_known_venue_slug($stored_venue_name);
		
		$form_venue_name = $is_known_venue ? $stored_venue_name : 'other';
		$form_venue_custom_name = $is_known_venue ? '' : $stored_venue_name;
	
		return [
			'tmv_title'             => get_the_title($event_id),
			'tmv_abstract'          => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_ABSTRACT, true),
			'tmv_contact_email'     => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, true),
			'tmv_notes'             => (string) get_post_meta($event_id, TMV_EM_Event_Types::META_NOTES, true),
			'tmv_occurrences' 		=> TMV_EM_Event_Datetime::get_occurrences_for_form($event_id),
	
			'tmv_event_type' 		 => self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE),
			'tmv_container_event_id' => (string) absint(get_post_meta($event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true)),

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
	
		$old_occurrences = TMV_EM_Event_Datetime::get_event_occurrences($event_id);
		$new_occurrences = isset($new_values['occurrences']) && is_array($new_values['occurrences']) ? $new_values['occurrences'] : [];
		
		if (!TMV_EM_Event_Datetime::occurrences_are_equal($old_occurrences, $new_occurrences)) {
			return true;
		}
	
		$old_event_type_id = (int) self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$new_event_type_id = isset($new_values['event_type_id']) ? (int) $new_values['event_type_id'] : 0;
		
		if ($old_event_type_id !== $new_event_type_id) {
			return true;
		}
	
		$old_institution_ids = self::normalize_term_id_list(self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_INSTITUTION));
		$new_institution_ids = self::normalize_term_id_list($new_values['institution_ids']);
	
		if ($old_institution_ids !== $new_institution_ids) {
			return true;
		}
	
		$old_format_ids = self::normalize_term_id_list(self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_FORMAT));
		$new_format_ids = self::normalize_term_id_list([(int) $new_values['format_id']]);
	
		if ($old_format_ids !== $new_format_ids) {
			return true;
		}
	
		$old_venue_name = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME, true);
		
		$old_venue_choice = self::is_known_venue_slug($old_venue_name) ? $old_venue_name : 'other';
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
	
		return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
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
	
		$term_ids = self::validate_term_values_for_taxonomy([$value], $taxonomy);
	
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
	
		$values = array_map('sanitize_text_field', wp_unslash($_POST[$field_name]));
	
		return self::validate_term_values_for_taxonomy($values, $taxonomy);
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
			'tmv_container_event_id',
			'tmv_contact_email',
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
	
		$array_fields = ['tmv_institutions', 'tmv_research_areas', 'tmv_contained_event_ids'];
	
		foreach ($array_fields as $field) {
			if (isset($_POST[$field]) && is_array($_POST[$field])) {
				$old_values[$field] = array_map('sanitize_text_field', wp_unslash($_POST[$field]));
			}
		}
	
		$checkbox_fields = [
		];
	
		foreach ($checkbox_fields as $field) {
			$old_values[$field] = !empty($_POST[$field]) ? '1' : '';
		}

		if (isset($_POST['tmv_occurrences']) && is_array($_POST['tmv_occurrences'])) {
			$old_occurrences = [];
		
			foreach (wp_unslash($_POST['tmv_occurrences']) as $raw_occurrence) {
				if (!is_array($raw_occurrence)) {
					continue;
				}
		
				$old_occurrences[] = [
					'date_start'	=> sanitize_text_field((string) ($raw_occurrence['date_start'] ?? '')),
					'date_end'		=> sanitize_text_field((string) ($raw_occurrence['date_end'] ?? '')),
					'time_start'	=> sanitize_text_field((string) ($raw_occurrence['time_start'] ?? '')),
					'time_end'		=> sanitize_text_field((string) ($raw_occurrence['time_end']?? '')),
					'is_multi_day'	=> !empty($raw_occurrence['is_multi_day']) ? '1' : '',
					'has_time'		=> !empty($raw_occurrence['has_time']) ? '1': '',
				];
			}
		
			$old_values['tmv_occurrences'] = $old_occurrences;
		}
	
		if (isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers'])) {
			$old_values['tmv_speakers'] = TMV_EM_Event_Data::sanitize_people_group(wp_unslash($_POST['tmv_speakers']), true);
		}
	
		if (isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers'])) {
			$old_values['tmv_organizers'] = TMV_EM_Event_Data::sanitize_people_group(wp_unslash($_POST['tmv_organizers']), false);
		}
	
		set_transient(self::get_old_values_transient_key(), $old_values, 10 * MINUTE_IN_SECONDS);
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

	/* Get the user-specific transient key used to store relationship datetime errors */
	private static function get_relationship_datetime_error_transient_key(): string {
		return self::RELATIONSHIP_DATETIME_ERROR_TRANSIENT_PREFIX . get_current_user_id();
	}
	
	/* Store contained events that are incompatible with the submitted container occurrences */
	private static function store_relationship_datetime_error(array $incompatible_events): void {
		if (!is_user_logged_in()) {
			return;
		}
	
		$sanitized_events = [];
	
		foreach ($incompatible_events as $event) {
			if (!is_array($event)) {
				continue;
			}
	
			$event_id = isset($event['id']) ? absint($event['id']) : 0;
	
			if ($event_id <= 0) {
				continue;
			}
	
			$sanitized_events[] = [
				'id'    => $event_id,
				'title' => isset($event['title']) ? sanitize_text_field((string) $event['title']) : get_the_title($event_id),
			];
		}
	
		set_transient(self::get_relationship_datetime_error_transient_key(), $sanitized_events, 10 * MINUTE_IN_SECONDS);
	}
	
	/* Retrieve stored relationship datetime errors */
	private static function get_relationship_datetime_error(): array {
		if (!is_user_logged_in()) {
			return [];
		}
	
		$errors = get_transient(
			self::get_relationship_datetime_error_transient_key()
		);
	
		return is_array($errors) ? $errors : [];
	}
	
	/* Delete stored relationship datetime errors */
	private static function delete_relationship_datetime_error(): void {
		if (!is_user_logged_in()) {
			return;
		}
	
		delete_transient(self::get_relationship_datetime_error_transient_key());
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
		if ($preserve_values && in_array($status, ['missing_field', 'error', 'relationship_datetime_error'], true)) {
			self::store_old_values();
		}
	
		$redirect_url = isset($_POST['_wp_http_referer']) ? wp_unslash($_POST['_wp_http_referer']) : '';
	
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
		$redirect_url = add_query_arg('tmv_form_status', $status, $redirect_url);
	
		wp_safe_redirect($redirect_url);
		exit;
	}

	/* Enqueue CSS and JS scripts for submission form */
	public static function enqueue_assets(): void {
		$shared_css_file = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$css_file        = TMV_EM_PATH . 'assets/css/submission-form.css';
	
		$shared_js_file = TMV_EM_PATH . 'assets/js/tmv-em-event-ui-shared.js';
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
			TMV_EM_URL . 'assets/js/tmv-em-event-ui-shared.js',
			[],
			file_exists($shared_js_file) ? filemtime($shared_js_file) : false,
			true
		);

		wp_localize_script('tmv-em-event-ui-shared', 'tmvEventUIL10n',
			[
				'singleDayLastMinuteError'	=> __('For a single-day occurrence, start time cannot be 23:59.', 'tmv-event-manager'),
				'removeEvent'				=> __('Remove event', 'tmv-event-manager'),
				'suggestionsError'			=> __('Event suggestions could not be loaded.', 'tmv-event-manager'),
				'characters'				=> __('characters', 'tmv-event-manager'),
			]
		);
	
		wp_enqueue_script(
			'tmv-em-submission-form',
			TMV_EM_URL . 'assets/js/submission-form.js',
			['tmv-em-event-ui-shared'],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);

		wp_localize_script('tmv-em-submission-form', 'tmvSubmissionFormL10n',
			[
				'singleRelationshipError'		=> __('Every occurrence of the single event must take place entirely within one occurrence of the selected container event.', 'tmv-event-manager'),
				'containerRelationshipError'	=> __('Every occurrence of each selected contained event must take place entirely within one occurrence of the container event.', 'tmv-event-manager'),
				'institutionRequired'			=> __('Please select at least one organizing institution.', 'tmv-event-manager'),
				'presenceDateError'				=> __('The final presence date cannot be earlier than the initial presence date.', 'tmv-event-manager'),
				'selectBuilding'				=> __('Select building', 'tmv-event-manager'),
				'selectRoom'					=> __('Select room', 'tmv-event-manager'),
			]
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
	
		$term = get_term_by('slug', $venue_name, TMV_EM_Event_Types::TAX_INSTITUTION);
	
		return $term instanceof WP_Term;
	}

}
