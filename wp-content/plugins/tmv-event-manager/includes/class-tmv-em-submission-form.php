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

	const NONCE_ACTION                = 'tmv_public_event_form_submit';   /* Nonce action protecting every form submission */
	const SHORTCODE                   = 'tmv_event_submission_form';      /* Shortcode rendering the submission form */
	const PAGE_URL                    = '/submit-event/';                 /* Path of the page hosting the shortcode */
	const OLD_VALUES_TRANSIENT_PREFIX = 'tmv_submission_form_old_';       /* Prefix of the transient holding the values of a failed submission */

	/* Form fields repopulated after a failed submission, with the sanitizer each one needs */
	private const OLD_VALUE_FIELDS = [
		'tmv_title'               => 'text',
		'tmv_event_type'          => 'text',
		'tmv_container_event_id'  => 'text',
		'tmv_contact_email'       => 'text',
		'tmv_format'              => 'text',
		'tmv_venue_name'          => 'text',
		'tmv_venue_custom_name'   => 'text',
		'tmv_venue_building'      => 'text',
		'tmv_venue_room'          => 'text',
		'tmv_venue_address'       => 'text',
		'tmv_online_platform'     => 'text',
		'tmv_online_url'          => 'text',

		'tmv_abstract'            => 'textarea',
		'tmv_notes'               => 'textarea',
		'tmv_venue_notes'         => 'textarea',
		'tmv_online_notes'        => 'textarea',
		'tmv_notes_to_reviewer'   => 'textarea',

		'tmv_institutions'        => 'list',
		'tmv_research_areas'      => 'list',
		'tmv_contained_event_ids' => 'list',
	];


	/* REGISTER THE SHORTCODE, THE SUBMISSION HANDLER, AND THE TITLE FILTERS */
	public static function init(): void {
		add_action('init', [__CLASS__, 'register_shortcode']);
		add_action('init', [__CLASS__, 'handle_form_submission']); /* Runs before any output, so it can redirect */

		add_filter('the_title', [__CLASS__, 'filter_page_title'], 10, 2);
		add_filter('document_title_parts', [__CLASS__, 'filter_document_title'], 10, 1);
	}


	/* REGISTER THE SUBMISSION FORM SHORTCODE */
	public static function register_shortcode(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
	}


	/* RENDER THE EVENT SUBMISSION FORM THROUGH ITS SHORTCODE, IN CREATION OR EDIT MODE */
	/* NOTE: Access is enforced by TMV_EM_Plugin::enforce_protected_page_access() on template_redirect,
	   before any output: redirects must never be issued from inside a shortcode */
	public static function render_shortcode(): string {
		if (!current_user_can('edit_tmv_events')) {
			return self::get_access_denied_notice(__('You are not allowed to access this page.', 'tmv-event-manager'));
		}

		self::enqueue_assets();

		/* An event ID in the URL turns the form into the editor of that event */
		$edit_event_id = self::get_edit_event_id_from_request();
		$is_edit_mode  = $edit_event_id > 0;

		if ($is_edit_mode && !self::current_user_can_edit_frontend_event($edit_event_id)) {
			return self::get_access_denied_notice(__('You are not allowed to edit this event.', 'tmv-event-manager'));
		}

		/* Controlled vocabularies feeding the form fields */
		$event_types    = TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$institutions   = TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_INSTITUTION);
		$formats        = TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_FORMAT);
		$research_areas = TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_RESEARCH_AREA);

		$old_values = $is_edit_mode ? self::get_event_values_for_form($edit_event_id) : []; /* Prefill in edit mode */

		$correction_warning = $is_edit_mode ? self::get_correction_warning($edit_event_id) : [];

		[$status, $message, $submitted_values] = self::get_form_notice();

		/* After a failed submission the values just typed take precedence over the stored ones */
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
			'old_values',
			'correction_warning'
		));
	}


	/* RETURN A STYLED NOTICE SHOWN INSTEAD OF THE FORM WHEN ACCESS IS DENIED */
	private static function get_access_denied_notice(string $message): string {
		return sprintf(
			'<div class="tmv-notice tmv-notice--error">%s</div><p><a href="%s">%s</a></p>',
			esc_html($message),
			esc_url(home_url(TMV_EM_My_Events::PAGE_URL)),
			esc_html__('Back to My Events', 'tmv-event-manager')
		);
	}


	/* RETURN THE EVENT ID BEING EDITED ON THE CURRENT SUBMISSION-FORM PAGE, OR 0 */
	/* NOTE: Shared by the title filters: both need the same guard, and both run on hooks that fire
	   for every post title, so the check must be cheap and must never touch the loop */
	private static function get_current_page_edit_event_id(): int {
		if (!is_singular()) {
			return 0;
		}

		$post = get_post(get_queried_object_id());

		/* The page must be the one actually hosting the form */
		if (!$post instanceof WP_Post || !has_shortcode((string) $post->post_content, self::SHORTCODE)) {
			return 0;
		}

		$edit_event_id = self::get_edit_event_id_from_request();

		if ($edit_event_id <= 0 || !self::current_user_can_edit_frontend_event($edit_event_id)) {
			return 0;
		}

		return $edit_event_id;
	}


	/* REPLACE THE PAGE TITLE WHEN THE FORM IS USED TO EDIT AN EXISTING EVENT */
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


	/* REPLACE THE BROWSER TITLE WHEN THE FORM IS USED TO EDIT AN EXISTING EVENT */
	public static function filter_document_title(array $title_parts): array {
		if (self::get_current_page_edit_event_id() > 0) {
			$title_parts['title'] = __('Update Event', 'tmv-event-manager');
		}

		return $title_parts;
	}


	/* RETURN THE NOTICE TEXT MATCHING A FORM STATUS */
	private static function get_status_message(string $status, array $submitted_values = []): string {
		switch ($status) {
			case 'success':
				return __('Event submitted successfully.', 'tmv-event-manager');

			case 'updated':
				return __('Event updated successfully.', 'tmv-event-manager');

			case 'updated_pending_review':
				return __('Event updated successfully. Because critical information was changed, the event has been removed from publication and sent back to pending review.', 'tmv-event-manager');

			case 'updated_submitted_for_review':
				return __('Event updated successfully and submitted for review.', 'tmv-event-manager');

			case 'missing_field':
				return __('Please check that all required fields are completed correctly.', 'tmv-event-manager');

			case 'relationship_datetime_error':
				/* The offending event titles were stored together with the submitted values */
				return self::get_relationship_datetime_message(
					$submitted_values['tmv_incompatible_events'] ?? [],
					($submitted_values['tmv_incompatible_role'] ?? '') === 'container'
				);

			case 'invalid_url':
				return __('Please check the e-mail address and the videoconference link: one of them is not in a valid format.', 'tmv-event-manager');
		}

		return __('There was an error while submitting the event.', 'tmv-event-manager'); /* Generic fallback */
	}


	/* RETURN THE STATUS KEY, THE NOTICE MARKUP AND THE VALUES TO REPOPULATE THE FORM WITH */
	private static function get_form_notice(): array {
		if (!isset($_GET['tmv_form_status'])) {
			return ['', '', []];
		}

		$status = sanitize_key(wp_unslash($_GET['tmv_form_status']));

		/* Status carried by the redirect => visual style of its notice */
		$notice_types = [
			'success'                      => 'success',
			'updated'                      => 'success',
			'updated_submitted_for_review' => 'success',
			'updated_pending_review'       => 'warning',
			'missing_field'                => 'error',
			'invalid_url'                  => 'error',
			'relationship_datetime_error'  => 'error',
			'error'                        => 'error',
		];

		/* An unknown status is ignored rather than displayed */
		if (!isset($notice_types[$status])) {
			return ['', '', []];
		}

		$notice_type      = $notice_types[$status];
		$submitted_values = $notice_type === 'error' ? self::get_old_values() : []; /* Only a failure repopulates the form */

		self::delete_old_values(); /* Read once, then discarded */

		$message = sprintf(
			'<div class="tmv-notice tmv-notice--%s">%s</div>',
			esc_attr($notice_type),
			esc_html(self::get_status_message($status, $submitted_values))
		);

		return [$status, $message, $submitted_values];
	}


	/* RETURN THE REVIEWER NOTE TO SHOW WHEN THE EVENT IS AWAITING CORRECTIONS */
	private static function get_correction_warning(int $event_id): array {
		$editorial_flag = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		if ($editorial_flag !== TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return [];
		}

		$review_note = trim((string) get_post_meta($event_id, TMV_EM_Admin_Event_Editor::META_REVIEW_NOTE, true));

		return $review_note === '' ? [] : ['review_note' => $review_note];
	}


	/* RETURN THE NOTICE TEXT LISTING THE EVENTS INCOMPATIBLE WITH THE SUBMITTED OCCURRENCES */
	private static function get_relationship_datetime_message(array $event_titles, bool $is_container = false): string {
		/* Generic message, when none of the incompatible events has a usable title */
		if ($event_titles === []) {
			return __('The selected dates and times are incompatible with one or more associated events. Modify the occurrences or remove the incompatible relationships.', 'tmv-event-manager');
		}

		$titles = implode(', ', $event_titles);

		/* A container event lists its contained events, a single event names its container */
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


	/* COLLECT, VALIDATE, AND STORE THE DATA SUBMITTED THROUGH THE FORM */
	public static function handle_form_submission(): void {
		if (!self::submission_request_is_valid()) {
			return;
		}

		$edit_event_id = isset($_POST['tmv_event_id']) ? absint(wp_unslash($_POST['tmv_event_id'])) : 0;

		if ($edit_event_id > 0 && !self::current_user_can_edit_frontend_event($edit_event_id)) {
			self::redirect_with_status('error');
		}

		/* Three steps: read and sanitize, validate the relationships, save */
		$data = self::collect_submitted_event_data();
		
		/* A container keeps the contained events it already has: the form cannot change them */
		$data['contained_event_ids'] = $edit_event_id > 0 ? TMV_EM_Event_Relationships::get_contained_event_ids($edit_event_id) : [];

		self::validate_submitted_relationships($data, $edit_event_id);

		self::save_submitted_event($data, $edit_event_id);
	}


	/* VERIFY THAT THE CURRENT REQUEST IS A LEGITIMATE FRONT-END FORM SUBMISSION */
	private static function submission_request_is_valid(): bool {
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST['tmv_public_event_form_submitted'])) {
			return false;
		}

		/* A filled hidden field can only come from an automated submission */
		if (!empty($_POST['tmv_honeypot'])) {
			wp_die(esc_html__('Spam detected', 'tmv-event-manager'));
		}

		if (!is_user_logged_in() || !current_user_can('edit_tmv_events')) {
			self::redirect_with_status('error');
		}

		if (empty($_POST['tmv_public_event_form_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tmv_public_event_form_nonce'])), self::NONCE_ACTION)
		) {
			self::redirect_with_status('error');
		}

		return true;
	}


	/* READ, SANITIZE AND VALIDATE EVERY SUBMITTED FIELD */
	/* NOTE: Any failure redirects immediately: redirect_with_status() never returns, so the checks
	   below can be read as a sequence of preconditions */
	private static function collect_submitted_event_data(): array {
		$data = [
			'title'             => isset($_POST['tmv_title']) ? sanitize_text_field(wp_unslash($_POST['tmv_title'])) : '',
			'abstract'          => isset($_POST['tmv_abstract']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_abstract'])) : '',
			'notes'             => isset($_POST['tmv_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_notes'])) : '',
			'notes_to_reviewer' => isset($_POST['tmv_notes_to_reviewer']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_notes_to_reviewer'])) : '',
		];

		/* Contact E-mail */
		$raw_contact_email     = isset($_POST['tmv_contact_email']) ? trim((string) wp_unslash($_POST['tmv_contact_email'])) : '';
		$data['contact_email'] = sanitize_email($raw_contact_email);

		/* An address that does not survive sanitization was malformed */
		if ($raw_contact_email !== '' && $data['contact_email'] === '') {
			self::redirect_with_status('invalid_url', true);
		}

		/* Occurrences */
		$raw_occurrences   = isset($_POST['tmv_occurrences']) && is_array($_POST['tmv_occurrences']) ? wp_unslash($_POST['tmv_occurrences']) : [];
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

		/* NOTE: Contained events are never read from the request: events join a container from their
		   own form. The stored ones are filled in by handle_form_submission(), which knows the event */
		$data['contained_event_ids'] = [];

		/* Format slug: it decides whether venue and online fields apply */
		$format_term = $data['format_id'] > 0
			? get_term($data['format_id'], TMV_EM_Event_Types::TAX_FORMAT)
			: null;

		$data['format_slug'] = $format_term instanceof WP_Term ? $format_term->slug : '';

		/* Venue */
		$has_venue_fields = TMV_EM_Event_Types::format_has_venue($data['format_slug']);

		$venue_fields = TMV_EM_Event_Types::get_posted_venue_fields();

		/* Kept apart from the validated values: the critical-update check compares the raw choice */
		$data['venue_choice']      = $has_venue_fields ? $venue_fields['venue_name'] : '';
		$data['venue_custom_name'] = $has_venue_fields ? $venue_fields['venue_custom_name'] : '';

		$venue_validation = TMV_EM_Event_Types::validate_venue_fields($venue_fields, $has_venue_fields);

		if (!empty($venue_validation['errors']) || !empty($venue_validation['missing'])) {
			self::redirect_with_status('missing_field', true);
		}

		$data['venue'] = $venue_validation['values'];

		/* Online participation */
		$has_online_fields = TMV_EM_Event_Types::format_has_online($data['format_slug']);

		$raw_online_url = isset($_POST['tmv_online_url']) ? trim((string) wp_unslash($_POST['tmv_online_url'])) : '';
		$online_url     = TMV_EM_Event_Types::sanitize_public_url($raw_online_url);

		/* A link that does not survive sanitization was malformed */
		if ($has_online_fields && $raw_online_url !== '' && $online_url === '') {
			self::redirect_with_status('invalid_url', true);
		}

		/* A Format with no online part stores empty values, whatever was submitted */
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
		$raw_speakers   = isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers']) ? wp_unslash($_POST['tmv_speakers']) : [];
		$raw_organizers = isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers']) ? wp_unslash($_POST['tmv_organizers']) : [];

		/* Validated before sanitization, since sanitizing silently drops incomplete records */
		if (!TMV_EM_Event_Data::validate_people_group($raw_speakers, true)
			|| !TMV_EM_Event_Data::validate_people_group($raw_organizers, false)
		) {
			self::redirect_with_status('missing_field', true);
		}

		$data['speakers']   = TMV_EM_Event_Data::sanitize_people_group($raw_speakers, true);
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

		/* Event Type slug: it drives every relationship rule */
		$event_type_term = get_term($data['event_type_id'], TMV_EM_Event_Types::TAX_EVENT_TYPE);

		if (!$event_type_term instanceof WP_Term) {
			self::redirect_with_status('missing_field', true);
		}

		$data['event_type_slug'] = $event_type_term->slug;

		return $data;
	}


	/* VALIDATE THE SUBMITTED EVENT RELATIONSHIPS AND THEIR TEMPORAL COMPATIBILITY */
	private static function validate_submitted_relationships(array $data, int $edit_event_id): void {
		$is_single_event    = TMV_EM_Event_Relationships::is_single_event_type($data['event_type_slug']);
		$is_container_event = TMV_EM_Event_Relationships::is_container_event_type($data['event_type_slug']);

		/* Every Event Type belongs to one of the two groups */
		if (!$is_single_event && !$is_container_event) {
			self::redirect_with_status('error', true);
		}

		/* A single event may carry one container event */
		if ($is_single_event && $data['container_event_id'] > 0) {
			if (!TMV_EM_Event_Relationships::container_is_valid_for_single_type($data['container_event_id'], $data['event_type_slug'], $edit_event_id)) {
				self::redirect_with_status('error', true);
			}

			if (!TMV_EM_Event_Datetime::occurrences_fit_container($data['occurrences'], $data['container_event_id'])) {
				self::redirect_with_status('relationship_datetime_error', true, [get_the_title($data['container_event_id'])]);
			}
		}

		/* A container event may carry several contained events */
		if ($is_container_event) {
			$incompatible_contained_events = TMV_EM_Event_Datetime::get_occurrence_incompatible_contained_events($data['occurrences'], $data['contained_event_ids']);

			if ($incompatible_contained_events !== []) {
				self::redirect_with_status('relationship_datetime_error', true, wp_list_pluck($incompatible_contained_events, 'title'), true);
			}
		}
	}


	/* CREATE OR UPDATE THE EVENT AND STORE ALL ITS DATA */
	private static function save_submitted_event(array $data, int $edit_event_id): void {
		$is_edit_mode            = $edit_event_id > 0;
		$requires_review         = false;
		$resubmitted_from_draft  = false;

		if ($is_edit_mode) {
			/* A draft is put back in the review queue, exactly like a new submission */
			$resubmitted_from_draft = get_post_status($edit_event_id) === 'draft';

			/* A critical change sends the event back to review */
			$requires_review = self::requires_pending_review_after_critical_update(
				$edit_event_id,
				[
					'title'              => $data['title'],
					'occurrences'        => $data['occurrences'],
					'event_type_id'      => $data['event_type_id'],
					'institution_ids'    => $data['institution_ids'],
					'format_id'          => $data['format_id'],
					'venue_choice'       => $data['venue_choice'],
					'venue_custom_name'  => $data['venue_custom_name'],
					'container_event_id' => $data['container_event_id'],
					'online_url'         => $data['online']['url'],
					'contact_email'      => $data['contact_email'],
					'speakers'           => $data['speakers'],
				]
			);

			$post_data = [
				'ID'         => $edit_event_id,
				'post_title' => $data['title'],
			];

			$returns_to_review = $requires_review || $resubmitted_from_draft;

			if ($returns_to_review) {
				$post_data['post_status'] = 'pending';
			}

			/* NOTE: Both a critical update and a resubmitted draft send their own notification, so
			   the generic status change one is suppressed for the duration of the update only */
			$post_id = $returns_to_review
				? TMV_EM_Notifications::without_status_change_notification($edit_event_id, static function () use ($post_data) {
						return wp_update_post($post_data, true);
					}
				)
				: wp_update_post($post_data, true);

		} else {
			/* A new event is always created as pending, and owned by its submitter */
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

		/* Taxonomy assignments, each of them replacing the previous one */
		wp_set_post_terms($post_id, [$data['event_type_id']], TMV_EM_Event_Types::TAX_EVENT_TYPE, false);
		wp_set_post_terms($post_id, $data['institution_ids'], TMV_EM_Event_Types::TAX_INSTITUTION, false);
		wp_set_post_terms($post_id, [$data['format_id']], TMV_EM_Event_Types::TAX_FORMAT, false);
		wp_set_post_terms($post_id, $data['research_area_ids'], TMV_EM_Event_Types::TAX_RESEARCH_AREA, false);

		TMV_EM_Event_Datetime::save_event_occurrences($post_id, $data['occurrences']);
		TMV_EM_Event_Relationships::save_event_relationships($post_id, $data['event_type_slug'], $data['container_event_id'], $data['contained_event_ids']);

		$meta_values = [
			TMV_EM_Event_Types::META_ABSTRACT                 => $data['abstract'],
			TMV_EM_Event_Types::META_CONTACT_EMAIL            => $data['contact_email'],
			TMV_EM_Event_Types::META_NOTES                    => $data['notes'],

			TMV_EM_Event_Types::META_VENUE_NAME               => $data['venue']['venue_name'],
			TMV_EM_Event_Types::META_VENUE_BUILDING           => $data['venue']['venue_building'],
			TMV_EM_Event_Types::META_VENUE_ROOM               => $data['venue']['venue_room'],
			TMV_EM_Event_Types::META_VENUE_ADDRESS            => $data['venue']['venue_address'],
			TMV_EM_Event_Types::META_VENUE_NOTES              => $data['venue']['venue_notes'],

			TMV_EM_Event_Types::META_ONLINE_PLATFORM          => $data['online']['platform'],
			TMV_EM_Event_Types::META_ONLINE_URL               => $data['online']['url'],
			TMV_EM_Event_Types::META_ONLINE_NOTES             => $data['online']['notes'],

			TMV_EM_Event_Types::META_SPEAKERS                 => $data['speakers'],
			TMV_EM_Event_Types::META_ORGANIZERS               => $data['organizers'],

			TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER => $data['notes_to_reviewer'],
		];

		foreach ($meta_values as $meta_key => $meta_value) {
			update_post_meta($post_id, $meta_key, $meta_value);
		}

		TMV_EM_REST_API::invalidate_public_cache();

		/* A brand new event notifies the Reviewers and ends here */
		if (!$is_edit_mode) {
			do_action('tmv_em_event_submitted', $post_id);

			self::redirect_with_status('success');
		}

		/* A critical update is flagged and notified separately */
		if ($requires_review) {
			update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_CRITICAL_UPDATE);

			do_action('tmv_em_critical_update', $post_id);

			self::redirect_with_status('updated_pending_review');
		}

		/* An answer to a correction request carries its own notification, whatever the previous status */
		$correction_submitted = self::maybe_mark_correction_submitted_after_contributor_update($post_id);

		/* NOTE: A draft coming back into the queue is announced to the Reviewers, unless the
		   correction flow has already spoken for it: two messages about one save would be noise */
		if ($resubmitted_from_draft && !$correction_submitted) {
			do_action('tmv_em_draft_submitted', $post_id);
		}

		TMV_EM_Event_Data::invalidate_event($post_id);

		self::redirect_with_status($resubmitted_from_draft ? 'updated_submitted_for_review' : 'updated');
	}


	/* RETRIEVE THE EVENT ID FROM THE EDIT URL */
	private static function get_edit_event_id_from_request(): int {
		return isset($_GET['tmv_event_id']) ? absint(wp_unslash($_GET['tmv_event_id'])) : 0;
	}


	/* CHECK WHETHER THE CURRENT USER CAN EDIT THE SELECTED EVENT FROM THE FRONT END */
	private static function current_user_can_edit_frontend_event(int $event_id): bool {
		$post = get_post($event_id);

		if (!$post instanceof WP_Post) {
			return false;
		}

		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return false;
		}

		/* A trashed event must be restored from My Events before it can be edited again */
		if ($post->post_status === 'trash') {
			return false;
		}

		if ((int) $post->post_author === get_current_user_id()) {
			return true;
		}

		return current_user_can('edit_others_tmv_events'); /* Reviewers and Administrators may edit any event */
	}


	/* CONVERT AN EXISTING EVENT INTO THE FORM VALUES USED BY THE SUBMISSION TEMPLATE */
	private static function get_event_values_for_form(int $event_id): array {
		$fields = TMV_EM_Event_Data::get_editable_fields($event_id);

		/* Keys are the submitted field names, so the template can read them straight back */
		return [
			'tmv_title'               => get_the_title($event_id),
			'tmv_abstract'            => $fields['abstract'],
			'tmv_contact_email'       => $fields['contact_email'],
			'tmv_notes'               => $fields['notes'],
			'tmv_occurrences'         => $fields['occurrences'],

			'tmv_event_type'          => self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE),
			'tmv_container_event_id'  => (string) TMV_EM_Event_Relationships::get_container_event_id($event_id),
			'tmv_contained_event_ids' => array_map('strval', TMV_EM_Event_Relationships::get_contained_event_ids($event_id)),

			'tmv_institutions'        => self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_INSTITUTION),
			'tmv_format'              => self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_FORMAT),
			'tmv_research_areas'      => self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_RESEARCH_AREA),

			'tmv_venue_name'          => $fields['venue_name'],
			'tmv_venue_custom_name'   => $fields['venue_custom_name'],
			'tmv_venue_building'      => $fields['venue_building'],
			'tmv_venue_room'          => $fields['venue_room'],
			'tmv_venue_address'       => $fields['venue_address'],
			'tmv_venue_notes'         => $fields['venue_notes'],

			'tmv_online_platform'     => $fields['online_platform'],
			'tmv_online_url'          => $fields['online_url'],
			'tmv_online_notes'        => $fields['online_notes'],

			'tmv_speakers'            => $fields['speakers'],
			'tmv_organizers'          => $fields['organizers'],

			'tmv_notes_to_reviewer'   => TMV_EM_Event_Data::get_meta($event_id, TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER),
		];
	}


	/* RETURN THE ASSIGNED TAXONOMY TERM IDS OF ONE POST */
	private static function get_post_term_ids(int $event_id, string $taxonomy): array {
		$terms = wp_get_post_terms($event_id, $taxonomy, [
			'fields' => 'ids',
		]);

		if (is_wp_error($terms)) {
			return [];
		}

		return array_map('strval', $terms); /* Strings, because form values are compared as strings */
	}


	/* RETURN THE FIRST ASSIGNED TAXONOMY TERM ID OF ONE POST */
	private static function get_single_post_term_id(int $event_id, string $taxonomy): string {
		$term_ids = self::get_post_term_ids($event_id, $taxonomy);

		return $term_ids[0] ?? '';
	}


	/* CHECK WHETHER A PUBLISHED EVENT EDITED BY ITS CONTRIBUTOR NEEDS RENEWED REVIEW */
	/* NOTE: Only the fields listed in the TMV specification as critical are compared here: everything
	   else is a minor modification, and leaves the event published */
	private static function requires_pending_review_after_critical_update(int $event_id, array $new_values): bool {
		$post = get_post($event_id);

		if (!$post instanceof WP_Post) {
			return false;
		}

		/* Only a published event can be sent back to review */
		if ($post->post_status !== 'publish') {
			return false;
		}

		/* Only its own Contributor triggers the check: an editorial change is already reviewed */
		if ((int) $post->post_author !== get_current_user_id()) {
			return false;
		}

		if (current_user_can('edit_others_tmv_events')) {
			return false;
		}

		/* Title: compared loosely, so that a formatting fix does not trigger a new review cycle */
		$old_title = get_the_title($event_id);

		if (!self::strings_are_relevantly_similar($old_title, (string) $new_values['title'])) {
			return true;
		}

		/* Occurrences */
		$old_occurrences = TMV_EM_Event_Datetime::get_event_occurrences($event_id);
		$new_occurrences = isset($new_values['occurrences']) && is_array($new_values['occurrences']) ? $new_values['occurrences'] : [];

		if (!TMV_EM_Event_Datetime::occurrences_are_equal($old_occurrences, $new_occurrences)) {
			return true;
		}

		/* Event Type */
		$old_event_type_id = (int) self::get_single_post_term_id($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);
		$new_event_type_id = isset($new_values['event_type_id']) ? (int) $new_values['event_type_id'] : 0;

		if ($old_event_type_id !== $new_event_type_id) {
			return true;
		}

		/* Institutions */
		$old_institution_ids = self::normalize_term_id_list(self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_INSTITUTION));
		$new_institution_ids = self::normalize_term_id_list($new_values['institution_ids']);

		if ($old_institution_ids !== $new_institution_ids) {
			return true;
		}

		/* Format */
		$old_format_ids = self::normalize_term_id_list(self::get_post_term_ids($event_id, TMV_EM_Event_Types::TAX_FORMAT));
		$new_format_ids = self::normalize_term_id_list([(int) $new_values['format_id']]);

		if ($old_format_ids !== $new_format_ids) {
			return true;
		}

		/* Venue: the stored name is compared as the choice the form would have shown */
		$old_venue_name = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME, true);

		$old_venue_choice = TMV_EM_Event_Types::venue_is_custom($old_venue_name) ? 'other' : $old_venue_name;
		$new_venue_choice = (string) $new_values['venue_choice'];

		if ($old_venue_choice !== $new_venue_choice) {
			return true;
		}

		/* Custom venue name: compared loosely, like the title */
		if ($new_venue_choice === 'other') {
			$old_venue_custom_name = $old_venue_name;
			$new_venue_custom_name = (string) $new_values['venue_custom_name'];

			if (!self::strings_are_relevantly_similar($old_venue_custom_name, $new_venue_custom_name)) {
				return true;
			}
		}

		/* Container: joining one, or moving to another, changes what that container's page shows.
		   Leaving it does not: it is the owner's own choice, and adds nothing to anyone else's page */
		$new_container_event_id = absint($new_values['container_event_id'] ?? 0);

		if ($new_container_event_id > 0
			&& TMV_EM_Event_Relationships::is_single_event_type(TMV_EM_Event_Relationships::get_event_type_slug($event_id))
			&& TMV_EM_Event_Relationships::get_container_event_id($event_id) !== $new_container_event_id
		) {
			return true;
		}

		/* Public links: a changed address could point anywhere, so it is always reviewed again */
		if ((string) get_post_meta($event_id, TMV_EM_Event_Types::META_ONLINE_URL, true) !== (string) ($new_values['online_url'] ?? '')) {
			return true;
		}

		if ((string) get_post_meta($event_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, true) !== (string) ($new_values['contact_email'] ?? '')) {
			return true;
		}

		if (self::get_people_links(get_post_meta($event_id, TMV_EM_Event_Types::META_SPEAKERS, true)) !== self::get_people_links($new_values['speakers'] ?? [])) {
			return true;
		}

		return false; /* Minor modification: the event stays published */
	}

	
	/* RETURN THE PUBLIC LINKS OF A PEOPLE GROUP AS A SORTED LIST, TO COMPARE TWO VERSIONS OF IT */
	private static function get_people_links(mixed $people): array {
		if (!is_array($people)) {
			return [];
		}

		$links = [];

		foreach ($people as $person) {
			if (!is_array($person)) {
				continue;
			}

			foreach (['email', 'website'] as $field) {
				$value = trim((string) ($person[$field] ?? ''));

				if ($value !== '') {
					$links[] = $field . ':' . $value;
				}
			}
		}

		sort($links); /* Reordering the people must not count as a change */

		return $links;
	}


	/* NORMALIZE TERM ID LISTS BEFORE COMPARING THEM */
	private static function normalize_term_id_list(array $ids): array {
		$ids = array_map('absint', $ids);
		$ids = array_filter($ids);
		$ids = array_values(array_unique($ids));

		sort($ids, SORT_NUMERIC); /* Order must not count as a change */

		return $ids;
	}


	/* COMPARE TWO STRINGS USING A 90% SIMILARITY THRESHOLD */
	private static function strings_are_relevantly_similar(string $old_value, string $new_value): bool {
		$old_value = self::normalize_comparable_string($old_value);
		$new_value = self::normalize_comparable_string($new_value);

		if ($old_value === $new_value) {
			return true;
		}

		/* An empty side means the value was added or removed, which is a relevant change */
		if ($old_value === '' || $new_value === '') {
			return false;
		}

		similar_text($old_value, $new_value, $percentage);

		return $percentage >= 90;
	}


	/* NORMALIZE A STRING FOR RELEVANT-CHANGE COMPARISONS */
	private static function normalize_comparable_string(string $value): string {
		$value = html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES, 'UTF-8'); /* Markup and entities are not content */

		return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));
	}


	/* MATCH A SUBMITTED SINGLE TAXONOMY TERM VALUE WITH THE CORRESPONDING TERM ID */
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


	/* MATCH THE SUBMITTED TAXONOMY TERMS WITH THEIR CORRESPONDING IDS (MULTI-SELECT) */
	private static function get_posted_term_ids(string $field_name, string $taxonomy): array {
		if (!isset($_POST[$field_name]) || !is_array($_POST[$field_name])) {
			return [];
		}

		$values = array_map('sanitize_text_field', wp_unslash($_POST[$field_name]));

		return self::validate_term_values_for_taxonomy($values, $taxonomy);
	}


	/* GET THE USER-SPECIFIC TRANSIENT KEY USED TO STORE TEMPORARY FORM VALUES */
	private static function get_old_values_transient_key(): string {
		return self::OLD_VALUES_TRANSIENT_PREFIX . get_current_user_id();
	}


	/* STORE SANITIZED SUBMITTED FORM VALUES TEMPORARILY FOR REPOPULATION AFTER VALIDATION ERRORS */
	private static function store_old_values(array $incompatible_event_titles = [], bool $is_container_event = false): void {
		if (!is_user_logged_in()) {
			return;
		}

		$old_values = [];

		/* Scalar and list fields, each sanitized according to its declared type */
		foreach (self::OLD_VALUE_FIELDS as $field => $field_type) {
			if (!isset($_POST[$field])) {
				continue;
			}

			$is_list = $field_type === 'list';

			/* The submitted shape must match the declared one */
			if ($is_list !== is_array($_POST[$field])) {
				continue;
			}

			$old_values[$field] = match ($field_type) {
				'list'     => array_map('sanitize_text_field', wp_unslash($_POST[$field])),
				'textarea' => sanitize_textarea_field(wp_unslash($_POST[$field])),
				default    => sanitize_text_field(wp_unslash($_POST[$field])),
			};
		}

		/* Repeatable groups, which need their own dedicated sanitizers */
		if (isset($_POST['tmv_occurrences']) && is_array($_POST['tmv_occurrences'])) {
			$old_values['tmv_occurrences'] = self::sanitize_submitted_occurrence_rows(wp_unslash($_POST['tmv_occurrences']));
		}

		if (isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers'])) {
			$old_values['tmv_speakers'] = TMV_EM_Event_Data::sanitize_people_group(wp_unslash($_POST['tmv_speakers']), true);
		}

		if (isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers'])) {
			$old_values['tmv_organizers'] = TMV_EM_Event_Data::sanitize_people_group(wp_unslash($_POST['tmv_organizers']), false);
		}

		/* Titles of the incompatible events, needed to build the notice text */
		if ($incompatible_event_titles !== []) {
			$old_values['tmv_incompatible_events'] = array_values(array_filter(array_map('sanitize_text_field', $incompatible_event_titles)));
			$old_values['tmv_incompatible_role']   = $is_container_event ? 'container' : 'single';
		}

		set_transient(self::get_old_values_transient_key(), $old_values, 10 * MINUTE_IN_SECONDS);
	}


	/* SANITIZE SUBMITTED OCCURRENCE ROWS FOR REDISPLAY AFTER A VALIDATION ERROR */
	/* NOTE: Rows are kept exactly as typed, invalid ones included: this runs after a failed
	   submission, and its only purpose is to give the user their own input back */
	private static function sanitize_submitted_occurrence_rows(array $raw_occurrences): array {
		$empty_row       = TMV_EM_Event_Datetime::get_empty_occurrence_row(); /* Defines the fields of one row */
		$checkbox_fields = ['is_multi_day', 'has_time'];

		$occurrence_rows = [];

		foreach ($raw_occurrences as $raw_occurrence) {
			if (!is_array($raw_occurrence)) {
				continue;
			}

			$occurrence_row = [];

			/* Checkboxes become '1' or an empty string, everything else is plain text */
			foreach (array_keys($empty_row) as $field) {
				$occurrence_row[$field] = in_array($field, $checkbox_fields, true)
					? (!empty($raw_occurrence[$field]) ? '1' : '')
					: sanitize_text_field((string) ($raw_occurrence[$field] ?? ''));
			}

			$occurrence_rows[] = $occurrence_row;
		}

		return $occurrence_rows;
	}


	/* RETRIEVE THE TEMPORARILY STORED FORM VALUES OF THE CURRENT USER */
	private static function get_old_values(): array {
		if (!is_user_logged_in()) {
			return [];
		}

		$old_values = get_transient(self::get_old_values_transient_key());

		return is_array($old_values) ? $old_values : [];
	}


	/* DELETE THE TEMPORARILY STORED FORM VALUES OF THE CURRENT USER */
	private static function delete_old_values(): void {
		if (!is_user_logged_in()) {
			return;
		}

		delete_transient(self::get_old_values_transient_key());
	}


	/* MARK AN EVENT AS RESUBMITTED WHEN THE CONTRIBUTOR UPDATES IT AFTER CORRECTIONS WERE REQUESTED AND REPORT WHETHER IT DID */
	private static function maybe_mark_correction_submitted_after_contributor_update(int $post_id): bool {
		$flag = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		/* Only an event actually awaiting corrections is concerned */
		if ($flag !== TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return false;
		}

		$post = get_post($post_id);

		if (!$post instanceof WP_Post) {
			return false;
		}

		/* Only its own Contributor resubmits: an editorial change is not a correction */
		if ((int) $post->post_author !== get_current_user_id()) {
			return false;
		}

		if (current_user_can('edit_others_tmv_events')) {
			return false;
		}

		update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_CORRECTION_SUBMITTED);

		do_action('tmv_em_correction_submitted', (int) $post_id); /* Triggers the notification to the Reviewers */

		return true;
	}


	/* REDIRECT BACK TO THE FORM PAGE CARRYING THE OUTCOME OF THE SUBMISSION */
	/* NOTE: This method never returns: every caller can treat it as the end of its own execution */
	private static function redirect_with_status(string $status, bool $preserve_values = false, array $incompatible_event_titles = [], bool $is_container_event = false): void {
		/* Only a failure is worth repopulating the form for */
		if ($preserve_values && in_array($status, ['missing_field', 'error', 'invalid_url', 'relationship_datetime_error'], true)) {
			self::store_old_values($incompatible_event_titles, $is_container_event);
		}

		/* Destination, from the most reliable source to the last-resort one */
		$redirect_url = isset($_POST['_wp_http_referer']) ? esc_url_raw(wp_unslash($_POST['_wp_http_referer'])) : '';

		if (!$redirect_url) {
			$redirect_url = wp_get_referer();
		}

		if (!$redirect_url) {
			$redirect_url = get_permalink();
		}

		if (!$redirect_url) {
			$redirect_url = home_url('/');
		}

		/* Removed first, so a previous status left in the URL cannot be duplicated */
		$redirect_url = remove_query_arg('tmv_form_status', $redirect_url);
		$redirect_url = add_query_arg('tmv_form_status', $status, $redirect_url);

		wp_safe_redirect($redirect_url);
		exit;
	}


	/* ENQUEUE THE CSS AND JS ASSETS OF THE SUBMISSION FORM */
	public static function enqueue_assets(): void {
		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-submission-form', 'assets/css/submission-form.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_shared_event_ui_script(); /* Occurrences, people, venue, and autocomplete modules */

		TMV_EM_Plugin::enqueue_script('tmv-em-submission-form', 'assets/js/submission-form.js', ['tmv-em-event-ui-shared']);
	}


	/* VALIDATE SUBMITTED TAXONOMY TERM VALUES, WHICH MAY BE EITHER IDS OR SLUGS */
	private static function validate_term_values_for_taxonomy(array $values, string $taxonomy): array {
		$valid_term_ids = [];

		foreach ($values as $value) {
			$value = is_string($value) ? trim($value) : '';

			if ($value === '') {
				continue;
			}

			/* A purely numeric value is read as a term ID, anything else as a slug */
			if (ctype_digit($value)) {
				$term = get_term((int) $value, $taxonomy);
			} else {
				$term = get_term_by('slug', sanitize_title($value), $taxonomy);
			}

			/* Only terms that really exist in that taxonomy survive */
			if ($term instanceof WP_Term && !is_wp_error($term)) {
				$valid_term_ids[] = (int) $term->term_id;
			}
		}

		return array_values(array_unique($valid_term_ids));
	}
}
