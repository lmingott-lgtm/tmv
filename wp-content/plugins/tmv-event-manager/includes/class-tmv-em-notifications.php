<?php
if (!defined('ABSPATH')) {
	exit;
}

class TMV_EM_Notifications {

	private const META_STATUS_CHANGE_CONTEXT = '_tmv_status_change_context';
	private const CONTEXT_CRITICAL_UPDATE = 'critical_update';

	/* Register notification hooks */
	public static function init(): void {
		add_action('transition_post_status', [__CLASS__, 'handle_status_transition'], 10, 3);
		add_action('tmv_em_event_submitted', [__CLASS__, 'notify_new_event_submitted'], 10, 1);
		add_action('tmv_em_critical_update', [__CLASS__, 'notify_critical_update'], 10, 1);
		add_action('tmv_em_event_restored_from_frontend', [__CLASS__, 'notify_restored_event'], 10, 1);
		add_action('tmv_em_event_needs_correction', [__CLASS__, 'notify_event_needs_correction'], 10, 2);
		add_action('tmv_em_correction_submitted', [__CLASS__, 'notify_correction_submitted'], 10, 1);
	}

	/* Handle native WordPress post status transitions for TMV events */
	public static function handle_status_transition(string $new_status, string $old_status, WP_Post $post): void {
		if (!self::is_tmv_event($post)) {
			return;
		}

		if ($new_status === $old_status) {
			return;
		}

		if (wp_is_post_revision($post->ID) || wp_is_post_autosave($post->ID)) {
			return;
		}

		$context = get_post_meta($post->ID, self::META_STATUS_CHANGE_CONTEXT, true);

		if ($context === self::CONTEXT_CRITICAL_UPDATE) {
			return;
		}

		if ($old_status === 'new' && $new_status === 'pending') {
			return;
		}

		if ($new_status === 'publish' && $old_status !== 'publish') {
			self::notify_event_published($post);
			return;
		}

		if ($old_status === 'pending' && $new_status === 'trash') {
			self::notify_event_trashed($post);
			return;
		}

		if ($old_status === 'publish' && in_array($new_status, ['pending', 'draft', 'trash'], true)) {
			self::notify_publication_status_changed($post, $old_status, $new_status);
			return;
		}
	}

	/* Notify all Reviewers when a new event is submitted from the front-end form */
	public static function notify_new_event_submitted(int $event_id): void {
		$post = get_post($event_id);

		if (!self::is_tmv_event($post)) {
			return;
		}

		$emails = self::get_reviewer_emails();

		if (empty($emails)) {
			return;
		}

		$subject = sprintf(
			'[TMV] New event submitted: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"A new event has been submitted and is awaiting review.\n\n"
			. "Event: %s\n"
			. "Status: %s\n"
			. "Submitted by: %s\n\n"
			. "%s"
			. "Review the event here:\n%s",
			self::get_event_title($post),
			self::get_status_label($post->post_status),
			self::get_author_display_name($post),
			self::format_notes_to_reviewer($post->ID),
			self::get_admin_event_edit_url($post->ID)
		);

		self::send_email($emails, $subject, $message);
	}

	/* Notify all Reviewers when a published event is returned to pending because of critical contributor modifications */
	public static function notify_critical_update(int $event_id): void {
		$post = get_post($event_id);

		if (!self::is_tmv_event($post)) {
			return;
		}

		$emails = self::get_reviewer_emails();

		if (empty($emails)) {
			return;
		}

		$subject = sprintf(
			'[TMV] Critical event update: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"A published event has been critically modified by its owner and now requires renewed review.\n\n"
			. "Event: %s\n"
			. "Current status: %s\n"
			. "Owner: %s\n\n"
			. "%s"
			. "Review the event here:\n%s",
			self::get_event_title($post),
			self::get_status_label($post->post_status),
			self::get_author_display_name($post),
			self::format_notes_to_reviewer($post->ID),
			self::get_admin_event_edit_url($post->ID)
		);

		self::send_email($emails, $subject, $message);
	}

	/* Notify all Reviewers when a trashed event is restored from the front-end */
	public static function notify_restored_event(int $event_id): void {
		$post = get_post($event_id);

		if (!self::is_tmv_event($post)) {
			return;
		}

		$emails = self::get_reviewer_emails();

		if (empty($emails)) {
			return;
		}

		$subject = sprintf(
			'[TMV] Restored event requires review: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"A previously trashed event has been restored from the front-end interface.\n\n"
			. "Event: %s\n"
			. "Current status: %s\n"
			. "Owner: %s\n\n"
			. "%s"
			. "Review the event here:\n%s",
			self::get_event_title($post),
			self::get_status_label($post->post_status),
			self::get_author_display_name($post),
			self::format_notes_to_reviewer($post->ID),
			self::get_admin_event_edit_url($post->ID)
		);

		self::send_email($emails, $subject, $message);
	}

	/* Notify the event owner when corrections are requested by a Reviewer */
	public static function notify_event_needs_correction(int $event_id, string $review_note = ''): void {
		$post = get_post($event_id);

		if (!self::is_tmv_event($post)) {
			return;
		}

		$email = self::get_event_owner_email($post);

		if (!$email) {
			return;
		}

		$subject = sprintf(
			'[TMV] Corrections requested: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"The editorial review of your event has not been completed successfully yet. The event remains in Pending Review and requires corrections before it can be published.\n\nEvent: %s\nCurrent status: %s\n\n%sYou can edit your event here:\n%s",
			self::get_event_title($post),
			self::get_status_label($post->post_status),
			self::format_review_note($review_note),
			self::get_frontend_my_events_url()
		);

		self::send_email($email, $subject, $message);
	}

	/* Notify all Reviewers when a Contributor updates an event after corrections were requested */
	public static function notify_correction_submitted(int $event_id): void {
		$post = get_post($event_id);
	
		if (!self::is_tmv_event($post)) {
			return;
		}
	
		$emails = self::get_reviewer_emails();
	
		if (empty($emails)) {
			return;
		}
	
		$subject = sprintf(
			'[TMV] Correction submitted: %s',
			self::get_event_title($post)
		);
	
		$message = sprintf(
			"A contributor has updated an event after corrections were requested. The event is now ready for renewed editorial review.\n\n"
			. "Event: %s\n"
			. "Current status: %s\n"
			. "Owner: %s\n\n"
			. "%s"
			. "Review the event here:\n%s",
			self::get_event_title($post),
			self::get_status_label($post->post_status),
			self::get_author_display_name($post),
			self::format_notes_to_reviewer($post->ID),
			self::get_admin_event_edit_url($post->ID)
		);
	
		self::send_email($emails, $subject, $message);
	}

	/* Notify the event owner when the event is published */
	private static function notify_event_published(WP_Post $post): void {
		$email = self::get_event_owner_email($post);

		if (!$email) {
			return;
		}

		$subject = sprintf(
			'[TMV] Event published: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"Your event has been published on Trieste Math Village.\n\n"
			. "Event: %s\n"
			. "Status: %s\n\n"
			. "View the event here:\n%s",
			self::get_event_title($post),
			self::get_status_label($post->post_status),
			get_permalink($post)
		);

		self::send_email($email, $subject, $message);
	}

	/* Notify the event owner when a pending event is moved to trash by a Reviewer */
	private static function notify_event_trashed(WP_Post $post): void {
		$email = self::get_event_owner_email($post);

		if (!$email) {
			return;
		}

		$subject = sprintf(
			'[TMV] Event trashed: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"Your event has been moved to trash by the editorial team.\n\n"
			. "Event: %s\n"
			. "Previous status: Pending Review\n"
			. "New status: Trash\n\n"
			. "You can review your events here:\n%s",
			self::get_event_title($post),
			self::get_frontend_my_events_url()
		);

		self::send_email($email, $subject, $message);
	}

	/* Notify the event owner when a published event is manually moved away from publication by a Reviewer */
	private static function notify_publication_status_changed(WP_Post $post, string $old_status, string $new_status): void {
		$email = self::get_event_owner_email($post);

		if (!$email) {
			return;
		}

		$subject = sprintf(
			'[TMV] Event publication status changed: %s',
			self::get_event_title($post)
		);

		$message = sprintf(
			"The publication status of your event has changed.\n\n"
			. "Event: %s\n"
			. "Previous status: %s\n"
			. "New status: %s\n\n"
			. "This usually reflects an editorial or administrative action.\n\n"
			. "You can review your events here:\n%s",
			self::get_event_title($post),
			self::get_status_label($old_status),
			self::get_status_label($new_status),
			self::get_frontend_my_events_url()
		);

		self::send_email($email, $subject, $message);
	}

	/* Mark a status change as caused by a critical update */
	public static function mark_critical_update_context(int $event_id): void {
		update_post_meta($event_id, self::META_STATUS_CHANGE_CONTEXT, self::CONTEXT_CRITICAL_UPDATE);
	}

	/* Clear the temporary status change context */
	public static function clear_status_change_context(int $event_id): void {
		delete_post_meta($event_id, self::META_STATUS_CHANGE_CONTEXT);
	}

	/* Check whether the given post is a TMV event */
	private static function is_tmv_event($post): bool {
		if (!$post instanceof WP_Post) {
			return false;
		}

		if (!class_exists('TMV_EM_Event_Types')) {
			return false;
		}

		return $post->post_type === TMV_EM_Event_Types::CPT;
	}

	/* Get all Reviewer email addresses */
	private static function get_reviewer_emails(): array {
		$users = get_users([
			'role'   => 'reviewer',
			'fields' => ['user_email'],
		]);

		$emails = [];

		foreach ($users as $user) {
			if (!empty($user->user_email) && is_email($user->user_email)) {
				$emails[] = $user->user_email;
			}
		}

		$emails = apply_filters('tmv_em_reviewer_notification_emails', $emails);

		$valid_emails = [];

		foreach ((array) $emails as $email) {
			$email = sanitize_email($email);

			if (is_email($email)) {
				$valid_emails[] = $email;
			}
		}

		return array_values(array_unique($valid_emails));
	}

	/* Get the email address of the event owner */
	private static function get_event_owner_email(WP_Post $post): string {
		$user = get_userdata((int) $post->post_author);

		if (!$user || empty($user->user_email) || !is_email($user->user_email)) {
			return '';
		}

		return $user->user_email;
	}

	/* Get the event author's display name */
	private static function get_author_display_name(WP_Post $post): string {
		$user = get_userdata((int) $post->post_author);

		if (!$user) {
			return 'Unknown user';
		}

		return $user->display_name ?: $user->user_login;
	}

	/* Get a safe event title */
	private static function get_event_title(WP_Post $post): string {
		$title = get_the_title($post);

		if (!$title) {
			return '(Untitled event)';
		}

		return wp_strip_all_tags($title);
	}

	/* Get the admin edit URL for an event */
	private static function get_admin_event_edit_url(int $event_id): string {
		return admin_url('post.php?post=' . absint($event_id) . '&action=edit');
	}

	/* Get the front-end My Events URL */
	private static function get_frontend_my_events_url(): string {
		return home_url('/my-events/');
	}

	/* Convert WordPress post status values into clearer labels */
	private static function get_status_label(string $status): string {
		$labels = [
			'publish' => 'Published',
			'pending' => 'Pending Review',
			'draft'   => 'Draft',
			'trash'   => 'Trash',
			'future'  => 'Scheduled',
			'private' => 'Private',
		];

		return $labels[$status] ?? ucfirst($status);
	}

	/* Format an optional review note for plain-text emails */
	private static function format_review_note(string $review_note): string {
		$review_note = trim(wp_strip_all_tags($review_note));

		if ($review_note === '') {
			return '';
		}

		return sprintf(
			"Reviewer note:\n%s\n\n",
			$review_note
		);
	}

	/* Format an optional note for reviewers for plain-text emails */
	private static function format_notes_to_reviewer(int $event_id): string {
		$notes = (string) get_post_meta(
			$event_id,
			TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER,
			true
		);
	
		$notes = trim(wp_strip_all_tags($notes));
	
		if ($notes === '') {
			return '';
		}
	
		return sprintf(
			"Notes to Reviewer:\n%s\n\n",
			$notes
		);
	}

	/* Send a plain-text email */
	private static function send_email($to, string $subject, string $message): bool {
		$headers = [
			'Content-Type: text/plain; charset=UTF-8',
		];

		$subject = wp_strip_all_tags($subject);
		$message = trim($message);

		return wp_mail($to, $subject, $message, $headers);
	}
}
