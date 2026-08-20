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
	const PAGE_URL = '/submit-event/';
	const OLD_VALUES_TRANSIENT_PREFIX = 'tmv_submission_form_old_';

	/* Form fields repopulated after a failed submission, with the sanitizer each one needs */
	private const OLD_VALUE_FIELDS = [
		'tmv_title'					=> 'text',
		'tmv_event_type'			=> 'text',
		'tmv_container_event_id'	=> 'text',
		'tmv_contact_email'			=> 'text',
		'tmv_format'				=> 'text',
		'tmv_venue_name'			=> 'text',
		'tmv_venue_custom_name'		=> 'text',
		'tmv_venue_building'		=> 'text',
		'tmv_venue_room'			=> 'text',
		'tmv_venue_address'			=> 'text',
		'tmv_online_platform'		=> 'text',
		'tmv_online_url'			=> 'text',

		'tmv_abstract'				=> 'textarea',
		'tmv_notes'					=> 'textarea',
		'tmv_venue_notes'			=> 'textarea',
		'tmv_online_notes'			=> 'textarea',
		'tmv_notes_to_reviewer'		=> 'textarea',

		'tmv_institutions'			=> 'list',
		'tmv_research_areas'		=> 'list',
		'tmv_contained_event_ids'	=> 'list',
	];

	/* Register hooks */
	public static function init(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
		
		add_action('init', [__CLASS__, 'handle_form_submission']);
		
		add_filter('the_title', [__CLASS__, 'filter_page_title'], 10, 2);
		add_filter('document_title_parts', [__CLASS__, 'filter_document_title'], 10, 1);
	}

	/* Render Event Submission Form through shortcode */
	/* NOTE: Access is enforced by TMV_EM_Plugin::enforce_protected_page_access() on template_redirect,
	   before any output: redirects must never be issued from inside a shortcode */
	public static function render_shortcode(): string {
		if (!current_user_can('edit_posts')) {
			return self::get_access_denied_notice(__('You are not allowed to access this page.', 'tmv-event-manager'));
		}

		self::enqueue_assets();

		$edit_event_id = self::get_edit_event_id_from_request();
		$is_edit_mode = $edit_event_id > 0;

		if ($is_edit_mode && !self::current_user_can_edit_frontend_event($edit_event_id)) {
			return self::get_access_denied_notice(__('You are not allowed to edit this event.', 'tmv-event-manager'));
		}
	
		$event_types	= TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$institutions	= TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_INSTITUTION);
		$formats		= TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_FORMAT);
		$research_areas	= TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_RESEARCH_AREA);
	
		$message = '';
		$status = '';
		$old_values = $is_edit_mode ? self::get_event_values_for_form($edit_event_id) : [];

		$correction_warning = $is_edit_mode ? self::get_correction_warning($edit_event_id) : [];
	
		[$status, $message, $submitted_values] = self::get_form_notice();

		if ($submitted_values !== []) {
			$old_values = $submitted_values;
		}
	
		return TMV_EM_Plugin::render_template('submission-form.php', compact(
			'edit_event_id',
			'is_edit_mode',
			'event_types',
			'institutions',
			'formats',
			'research_areas',
			'message',
			'status',
			'old_values',
			'correction_warning'
		));
	}

	/* Return a styled notice shown instead of the form when access is denied */
	private static function get_access_denied_notice(string $message): string {
		return sprintf(
			'<div class="tmv-notice tmv-notice--error">%s</div><p><a href="%s">%s</a></p>',
			esc_html($message),
			esc_url(home_url(TMV_EM_My_Events::PAGE_URL)),
			esc_html__('Back to My Events', 'tmv-event-manager')
		);
	}

	/* Return the event ID being edited on the current submission-form page, or 0 */
	/* NOTE: Shared by the title filters: both need the same guard, and both run on hooks that fire
	   for every post title, so the check must be cheap and must never touch the loop */
	private static function get_current_page_edit_event_id(): int {
		if (!is_singular()) {
			return 0;
		}

		$post = get_post(get_queried_object_id());

		if (!$post instanceof WP_Post || !has_shortcode((string) $post->post_content, self::SHORTCODE)) {
			return 0;
		}

		$edit_event_id = self::get_edit_event_id_from_request();

		if ($edit_event_id <= 0 || !self::current_user_can_edit_frontend_event($edit_event_id)) {
			return 0;
		}

		return $edit_event_id;
	}

	/* Replace the page title when the form is used to edit an existing event */
	/* NOTE: the_title() fires for every post title on the page, so the queried-object check below
	   is what prevents the replacement from leaking into menus, widgets, and related-post lists */
	public static function filter_page_title(mixed $title, mixed $post = 0): string {
		$title = is_string($title) ? $title : '';

		$post_id = $post instanceof WP_Post ? (int) $post->ID : (int) $post;

		if ($post_id <= 0 || $post_id !== get_queried_object_id()) {
			return $title;
		}

		return self::get_current_page_edit_event_id() > 0
			? __('Update Event', 'tmv-event-manager')
			: $title;
	}

	/* Replace the browser title when the form is used to edit an existing event */
	public static function filter_document_title(array $title_parts): array {
		if (self::get_current_page_edit_event_id() > 0) {
			$title_parts['title'] = __('Update Event', 'tmv-event-manager');
		}

		return $title_parts;
	}

	/* Return the notice text matching a form status */
	private static function get_status_message(string $status, array $submitted_values = []): string {
		switch ($status) {
			case 'success':
				return __('Event submitted successfully.', 'tmv-event-manager');

			case 'updated':
				return __('Event updated successfully.', 'tmv-event-manager');

			case 'updated_pending_review':
				return __('Event updated successfully. Because critical information was changed, the event has been removed from publication and sent back to pending review.', 'tmv-event-manager');

			case 'missing_field':
				return __('Please check that all required fields are completed correctly.', 'tmv-event-manager');

			case 'relationship_datetime_error':
				return self::get_relationship_datetime_message(
					$submitted_values['tmv_incompatible_events'] ?? [],
					($submitted_values['tmv_incompatible_role'] ?? '') === 'container'
				);

			case 'invalid_url':
				return __('Please check the e-mail address and the videoconference link: one of them is not in a valid format.', 'tmv-event-manager');
		}

		return __('There was an error while submitting the event.', 'tmv-event-manager');
	}

	/* Return the status key, the notice markup and the values to repopulate the form with */
	private static function get_form_notice(): array {
		if (!isset($_GET['tmv_form_status'])) {
			return ['', '', []];
		}

		$status = sanitize_key(wp_unslash($_GET['tmv_form_status']));

		$notice_types = [
			'success'                     => 'success',
			'updated'                     => 'success',
			'updated_pending_review'      => 'warning',
			'missing_field'               => 'error',
			'invalid_url'                 => 'error',
			'relationship_datetime_error' => 'error',
			'error'                       => 'error',
		];

		if (!isset($notice_types[$status])) {
			return ['', '', []];
		}

		$notice_type = $notice_types[$status];
		$submitted_values = $notice_type === 'error' ? self::get_old_values() : [];

		self::delete_old_values();

		$message = sprintf(
			'<div class="tmv-notice tmv-notice--%s">%s</div>',
			esc_attr($notice_type),
			esc_html(self::get_status_message($status, $submitted_values))
		);

		return [$status, $message, $submitted_values];
	}

	/* Return the Reviewer note to show when the event is awaiting corrections */
	private static function get_correction_warning(int $event_id): array {
		$editorial_flag = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		if ($editorial_flag !== TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return [];
		}

		$review_note = trim((string) get_post_meta($event_id, TMV_EM_Admin_Event_Editor::META_REVIEW_NOTE, true));

		return $review_note === '' ? [] : ['review_note' => $review_note];
	}

	/* Return the notice text listing the events incompatible with the submitted occurrences */
	private static function get_relationship_datetime_message(array $event_titles, bool $is_container = false): string {
		if ($event_titles === []) {
			return __('The selected dates and times are incompatible with one or more associated events. Modify the occurrences or remove the incompatible relationships.', 'tmv-event-manager');
		}

		$titles = implode(', ', $event_titles);

		if ($is_container) {
			return sprintf(
				/* translators: %s: comma-separated list of contained event titles */
				__('The selected dates and times are incompatible with the following contained events: %s. Modify the container occurrences or remove the incompatible events.', 'tmv-event-manager'),
				$titles
			);
		}

		return sprintf(
			/* translators: %s: title of the container event */
			__('The selected dates and times are incompatible with the associated event: %s. Modify the occurrences or remove the incompatible relationships.', 'tmv-event-manager'),
			$titles
		);
	}

	/* Collect and store data submitted through the form */
	public static function handle_form_submission(): void {
		if (!self::submission_request_is_valid()) {
			return;
		}

		$edit_event_id = isset($_POST['tmv_event_id']) ? absint(wp_unslash($_POST['tmv_event_id'])) : 0;

		if ($edit_event_id > 0 && !self::current_user_can_edit_frontend_event($edit_event_id)) {
			self::redirect_with_status('error');
		}

		$data = self::collect_submitted_event_data();

		self::validate_submitted_relationships($data, $edit_event_id);

		self::save_submitted_event($data, $edit_event_id);
	}

	/* Verify that the current request is a legitimate front-end form submission */
	private static function submission_request_is_valid(): bool {
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST['tmv_public_event_form_submitted'])) {
			return false;
		}

		if (!empty($_POST['tmv_honeypot'])) {
			wp_die(__('Spam detected', 'tmv-event-manager'));
		}

		if (!is_user_logged_in() || !current_user_can('edit_posts')) {
			self::redirect_with_status('error');
		}

		if (empty($_POST['tmv_public_event_form_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tmv_public_event_form_nonce'])), self::NONCE_ACTION)
		) {
			self::redirect_with_status('error');
		}

		return true;
	}

	/* Read, sanitize and validate every submitted field */
	private static function collect_submitted_event_data(): array {
		$data = [
			'title'             => isset($_POST['tmv_title']) ? sanitize_text_field(wp_unslash($_POST['tmv_title'])) : '',
			'abstract'          => isset($_POST['tmv_abstract']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_abstract'])) : '',
			'notes'             => isset($_POST['tmv_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_notes'])) : '',
			'notes_to_reviewer' => isset($_POST['tmv_notes_to_reviewer']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_notes_to_reviewer'])) : '',
		];

		/* Contact E-mail */
		$raw_contact_email = isset($_POST['tmv_contact_email']) ? trim((string) wp_unslash($_POST['tmv_contact_email'])) : '';
		$data['contact_email'] = sanitize_email($raw_contact_email);

		if ($raw_contact_email !== '' && $data['contact_email'] === '') {
			self::redirect_with_status('invalid_url', true);
		}

		/* Occurrences */
		$raw_occurrences = isset($_POST['tmv_occurrences']) && is_array($_POST['tmv_occurrences']) ? wp_unslash($_POST['tmv_occurrences']) : [];
		$occurrence_result = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);

		if ($occurrence_result['errors'] !== [] || $occurrence_result['missing'] !== []) {
			self::redirect_with_status('missing_field', true);
		}

		$data['occurrences'] = $occurrence_result['occurrences'];

		/* Taxonomies and relationships */
		$data['event_type_id']     = self::get_posted_single_term_id('tmv_event_type', TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$data['institution_ids']   = self::get_posted_term_ids('tmv_institutions', TMV_EM_Event_Types::TAX_INSTITUTION);
		$data['research_area_ids'] = self::get_posted_term_ids('tmv_research_areas', TMV_EM_Event_Types::TAX_RESEARCH_AREA);
		$data['format_id']         = self::get_posted_single_term_id('tmv_format', TMV_EM_Event_Types::TAX_FORMAT);

		$data['container_event_id'] = isset($_POST['tmv_container_event_id']) && !is_array($_POST['tmv_container_event_id'])
			? absint(wp_unslash($_POST['tmv_container_event_id']))
			: 0;

		$data['contained_event_ids'] = isset($_POST['tmv_contained_event_ids']) && is_array($_POST['tmv_contained_event_ids'])
			? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids'])))))
			: [];

		/* Format slug */
		$format_term = $data['format_id'] > 0
			? get_term($data['format_id'], TMV_EM_Event_Types::TAX_FORMAT)
			: null;

		$data['format_slug'] = $format_term instanceof WP_Term ? $format_term->slug : '';

		/* Venue */
		$has_venue_fields = TMV_EM_Event_Types::format_has_venue($data['format_slug']);

		$venue_fields = TMV_EM_Event_Types::get_posted_venue_fields();

		$data['venue_choice'] = $has_venue_fields ? $venue_fields['venue_name'] : '';
		$data['venue_custom_name'] = $has_venue_fields ? $venue_fields['venue_custom_name'] : '';

		$venue_validation = TMV_EM_Event_Types::validate_venue_fields($venue_fields, $has_venue_fields);

		if (!empty($venue_validation['errors']) || !empty($venue_validation['missing'])) {
			self::redirect_with_status('missing_field', true);
		}

		$data['venue'] = $venue_validation['values'];

		/* Online participation */
		$has_online_fields = TMV_EM_Event_Types::format_has_online($data['format_slug']);

		$raw_online_url = isset($_POST['tmv_online_url']) ? trim((string) wp_unslash($_POST['tmv_online_url'])) : '';
		$online_url = TMV_EM_Event_Types::sanitize_public_url($raw_online_url);

		if ($has_online_fields && $raw_online_url !== '' && $online_url === '') {
			self::redirect_with_status('invalid_url', true);
		}

		$data['online'] = $has_online_fields
			? [
				'platform' => isset($_POST['tmv_online_platform']) ? sanitize_text_field(wp_unslash($_POST['tmv_online_platform'])) : '',
				'url'      => $online_url,
				'notes'    => isset($_POST['tmv_online_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_online_notes'])) : '',
			]
			: [
				'platform' => '',
				'url'      => '',
				'notes'    => '',
			];

		/* Speakers and organizers */
		$raw_speakers = isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers']) ? wp_unslash($_POST['tmv_speakers']) : [];
		$raw_organizers = isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers']) ? wp_unslash($_POST['tmv_organizers']) : [];

		if (!TMV_EM_Event_Data::validate_people_group($raw_speakers, true)
			|| !TMV_EM_Event_Data::validate_people_group($raw_organizers, false)
		) {
			self::redirect_with_status('missing_field', true);
		}

		$data['speakers'] = TMV_EM_Event_Data::sanitize_people_group($raw_speakers, true);
		$data['organizers'] = TMV_EM_Event_Data::sanitize_people_group($raw_organizers, false);

		/* Mandatory fields */
		if ($data['title'] === ''
			|| $data['event_type_id'] <= 0
			|| $data['institution_ids'] === []
			|| $data['format_id'] <= 0
			|| $data['format_slug'] === ''
			|| $data['occurrences'] === []
		) {
			self::redirect_with_status('missing_field', true);
		}

		/* Event Type slug */
		$event_type_term = get_term($data['event_type_id'], TMV_EM_Event_Types::TAX_EVENT_TYPE);

		if (!$event_type_term instanceof WP_Term) {
			self::redirect_with_status('missing_field', true);
		}

		$data['event_type_slug'] = $event_type_term->slug;

		return $data;
	}

	/* Return the status key of the first validation failure, or an empty string when data is valid */
	private static function get_submission_validation_error(array $data): string {
		if ($data['title'] === '' || $data['institution_ids'] === [] || $data['format_id'] <= 0) {
			return 'missing_field';
		}

		if ($data['event_type_id'] <= 0) {
			return 'missing_field';
		}

		if (!TMV_EM_Event_Data::validate_people_group($data['speakers'] ?? [], true)) {
			return 'missing_field';
		}

		if (!TMV_EM_Event_Data::validate_people_group($data['organizers'] ?? [], false)) {
			return 'missing_field';
		}

		return '';
	}

	/* Validate the submitted event relationships and their temporal compatibility */
	private static function validate_submitted_relationships(array $data, int $edit_event_id): void {
		$is_single_event = TMV_EM_Event_Relationships::is_single_event_type($data['event_type_slug']);
		$is_container_event = TMV_EM_Event_Relationships::is_container_event_type($data['event_type_slug']);

		if (!$is_single_event && !$is_container_event) {
			self::redirect_with_status('error', true);
		}

		if ($is_single_event && $data['container_event_id'] > 0) {
			if (!TMV_EM_Event_Relationships::container_is_valid_for_single_type($data['container_event_id'], $data['event_type_slug'], $edit_event_id)) {
				self::redirect_with_status('error', true);
			}

			if (!TMV_EM_Event_Datetime::occurrences_fit_container($data['occurrences'], $data['container_event_id'])) {
				self::redirect_with_status('relationship_datetime_error', true, [get_the_title($data['container_event_id'])]);
			}
		}

		if ($is_container_event) {
			if (!TMV_EM_Event_Relationships::contained_events_are_valid_for_container_type($data['contained_event_ids'], $data['event_type_slug'], $edit_event_id, get_current_user_id())) {
				self::redirect_with_status('error', true);
			}

			$incompatible_contained_events = TMV_EM_Event_Datetime::get_occurrence_incompatible_contained_events($data['occurrences'], $data['contained_event_ids']);

			if ($incompatible_contained_events !== []) {
				self::redirect_with_status('relationship_datetime_error', true, wp_list_pluck($incompatible_contained_events, 'title'));
			}
		}
	}

	/* Create or update the event and store all its data */
	private static function save_submitted_event(array $data, int $edit_event_id): void {
		$is_edit_mode = $edit_event_id > 0;
		$requires_review = false;

		if ($is_edit_mode) {
			$requires_review = self::requires_pending_review_after_critical_update(
				$edit_event_id,
				[
					'title'             => $data['title'],
					'occurrences'       => $data['occurrences'],
					'event_type_id'     => $data['event_type_id'],
					'institution_ids'   => $data['institution_ids'],
					'format_id'         => $data['format_id'],
					'venue_choice'      => $data['venue_choice'],
					'venue_custom_name' => $data['venue_custom_name'],
				]
			);

			$post_data = [
				'ID'         => $edit_event_id,
				'post_title' => $data['title'],
			];

			if ($requires_review) {
				$post_data['post_status'] = 'pending';
			}

			/* NOTE: A critical update sends its own notification, so the generic status change one
			   is suppressed for the duration of the update only */
			$post_id = $requires_review
				? TMV_EM_Notifications::without_status_change_notification($edit_event_id, static function () use ($post_data) {
						return wp_update_post($post_data, true);
					}
				)
				: wp_update_post($post_data, true);

		} else {
			$post_id = wp_insert_post([
				'post_type'   => TMV_EM_Event_Types::CPT,
				'post_status' => 'pending',
				'post_title'  => $data['title'],
				'post_author' => get_current_user_id(),
			], true);
		}

		if (is_wp_error($post_id) || !$post_id) {
			self::redirect_with_status('error', true);
		}

		$post_id = (int) $post_id;

		wp_set_post_terms($post_id, [$data['event_type_id']], TMV_EM_Event_Types::TAX_EVENT_TYPE, false);
		wp_set_post_terms($post_id, $data['institution_ids'], TMV_EM_Event_Types::TAX_INSTITUTION, false);
		wp_set_post_terms($post_id, [$data['format_id']], TMV_EM_Event_Types::TAX_FORMAT, false);
		wp_set_post_terms($post_id, $data['research_area_ids'], TMV_EM_Event_Types::TAX_RESEARCH_AREA, false);

		TMV_EM_Event_Datetime::save_event_occurrences($post_id, $data['occurrences']);
		TMV_EM_Event_Relationships::save_event_relationships($post_id, $data['event_type_slug'], $data['container_event_id'], $data['contained_event_ids']);

		$meta_values = [
			TMV_EM_Event_Types::META_ABSTRACT			=> $data['abstract'],
			TMV_EM_Event_Types::META_CONTACT_EMAIL		=> $data['contact_email'],
			TMV_EM_Event_Types::META_NOTES				=> $data['notes'],

			TMV_EM_Event_Types::META_VENUE_NAME			=> $data['venue']['venue_name'],
			TMV_EM_Event_Types::META_VENUE_BUILDING		=> $data['venue']['venue_building'],
			TMV_EM_Event_Types::META_VENUE_ROOM			=> $data['venue']['venue_room'],
			TMV_EM_Event_Types::META_VENUE_ADDRESS		=> $data['venue']['venue_address'],
			TMV_EM_Event_Types::META_VENUE_NOTES		=> $data['venue']['venue_notes'],

			TMV_EM_Event_Types::META_ONLINE_PLATFORM	=> $data['online']['platform'],
			TMV_EM_Event_Types::META_ONLINE_URL			=> $data['online']['url'],
			TMV_EM_Event_Types::META_ONLINE_NOTES		=> $data['online']['notes'],

			TMV_EM_Event_Types::META_SPEAKERS			=> $data['speakers'],
			TMV_EM_Event_Types::META_ORGANIZERS			=> $data['organizers'],

			TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER => $data['notes_to_reviewer'],
		];

		foreach ($meta_values as $meta_key => $meta_value) {
			update_post_meta($post_id, $meta_key, $meta_value);
		}

		TMV_EM_REST_API::invalidate_public_cache();

		if (!$is_edit_mode) {
			do_action('tmv_em_event_submitted', $post_id);

			self::redirect_with_status('success');
		}

		if ($requires_review) {
			update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_CRITICAL_UPDATE);

			do_action('tmv_em_critical_update', $post_id);

			self::redirect_with_status('updated_pending_review');
		}

		self::maybe_mark_correction_submitted_after_contributor_update($post_id);

		TMV_EM_Event_Data::invalidate_event($event_id);

		self::redirect_with_status('updated');
	}

	/* Retrieve the event ID from the edit URL */
	private static function get_edit_event_id_from_request(): int {
		return isset($_GET['tmv_event_id']) ? absint(wp_unslash($_GET['tmv_event_id'])) : 0;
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
		$fields = TMV_EM_Event_Data::get_editable_fields($event_id);

		return [
			'tmv_title'					=> get_the_title($event_id),
			'tmv_abstract'				=> $fields['abstract'],
			'tmv_contact_email'			=> $fields['contact_email'],
			'tmv_notes'					=> $fields['notes'],
			'tmv_occurrences'			=> $fields['occurrences'],

			'tmv_event_type'			=> self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE),
			'tmv_container_event_id'	=> (string) TMV_EM_Event_Relationships::get_container_event_id($event_id),
			'tmv_contained_event_ids'	=> array_map('strval', TMV_EM_Event_Relationships::get_contained_event_ids($event_id)),

			'tmv_institutions'			=> self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_INSTITUTION),
			'tmv_format'				=> self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_FORMAT),
			'tmv_research_areas'		=> self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_RESEARCH_AREA),

			'tmv_venue_name'			=> $fields['venue_name'],
			'tmv_venue_custom_name'		=> $fields['venue_custom_name'],
			'tmv_venue_building'		=> $fields['venue_building'],
			'tmv_venue_room'			=> $fields['venue_room'],
			'tmv_venue_address'			=> $fields['venue_address'],
			'tmv_venue_notes'			=> $fields['venue_notes'],

			'tmv_online_platform'		=> $fields['online_platform'],
			'tmv_online_url'			=> $fields['online_url'],
			'tmv_online_notes'			=> $fields['online_notes'],

			'tmv_speakers'				=> $fields['speakers'],
			'tmv_organizers'			=> $fields['organizers'],

			'tmv_notes_to_reviewer'		=> $fields['notes_to_reviewer'],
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
		
		$old_venue_choice = TMV_EM_Event_Types::venue_is_custom($old_venue_name) ? 'other' : $old_venue_name;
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

	/* Normalize a string for relevant-change comparisons */
	private static function normalize_comparable_string(string $value): string {
		$value = html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES, 'UTF-8');

		return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));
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
	private static function store_old_values(array $incompatible_event_titles = [], bool $is_container_event = false): void {
		if (!is_user_logged_in()) {
			return;
		}
	
		$old_values = [];

		foreach (self::OLD_VALUE_FIELDS as $field => $field_type) {
			if (!isset($_POST[$field])) {
				continue;
			}

			$is_list = $field_type === 'list';

			if ($is_list !== is_array($_POST[$field])) {
				continue;
			}

			$old_values[$field] = match ($field_type) {
				'list'     => array_map('sanitize_text_field', wp_unslash($_POST[$field])),
				'textarea' => sanitize_textarea_field(wp_unslash($_POST[$field])),
				default    => sanitize_text_field(wp_unslash($_POST[$field])),
			};
		}

		if (isset($_POST['tmv_occurrences']) && is_array($_POST['tmv_occurrences'])) {
			$old_values['tmv_occurrences'] = self::sanitize_submitted_occurrence_rows(wp_unslash($_POST['tmv_occurrences']));
		}
	
		if (isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers'])) {
			$old_values['tmv_speakers'] = TMV_EM_Event_Data::sanitize_people_group(wp_unslash($_POST['tmv_speakers']), true);
		}
	
		if (isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers'])) {
			$old_values['tmv_organizers'] = TMV_EM_Event_Data::sanitize_people_group(wp_unslash($_POST['tmv_organizers']), false);
		}

		if ($incompatible_event_titles !== []) {
			$old_values['tmv_incompatible_events'] = array_values(array_filter(array_map('sanitize_text_field', $incompatible_event_titles)));
			$old_values['tmv_incompatible_role'] = $is_container_event ? 'container' : 'single';
		}
	
		set_transient(self::get_old_values_transient_key(), $old_values, 10 * MINUTE_IN_SECONDS);
	}

	/* Sanitize submitted occurrence rows for redisplay after a validation error */
	private static function sanitize_submitted_occurrence_rows(array $raw_occurrences): array {
		$empty_row = TMV_EM_Event_Datetime::get_empty_occurrence_row();
		$checkbox_fields = ['is_multi_day', 'has_time'];

		$occurrence_rows = [];

		foreach ($raw_occurrences as $raw_occurrence) {
			if (!is_array($raw_occurrence)) {
				continue;
			}

			$occurrence_row = [];

			foreach (array_keys($empty_row) as $field) {
				$occurrence_row[$field] = in_array($field, $checkbox_fields, true)
					? (!empty($raw_occurrence[$field]) ? '1' : '')
					: sanitize_text_field((string) ($raw_occurrence[$field] ?? ''));
			}

			$occurrence_rows[] = $occurrence_row;
		}

		return $occurrence_rows;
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
	private static function redirect_with_status(string $status, bool $preserve_values = false, array $incompatible_event_titles = []): void {
		if ($preserve_values && in_array($status, ['missing_field', 'error', 'relationship_datetime_error'], true)) {
			self::store_old_values($incompatible_event_titles);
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
		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-submission-form', 'assets/css/submission-form.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_shared_event_ui_script();
	
		TMV_EM_Plugin::enqueue_script('tmv-em-submission-form', 'assets/js/submission-form.js', ['tmv-em-event-ui-shared']);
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
}
