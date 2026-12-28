<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ===================================================================================
   TMV EM MY EVENTS
--------------------------------------------------------------------------------------
   Manages the front-end page "My Events" and the user's operations on their events
=================================================================================== */

final class TMV_EM_My_Events {

	public const SHORTCODE        = 'tmv_my_events';           /* Shortcode rendering the My Events page */
	public const PAGE_URL         = '/my-events/';             /* Path of the page hosting the shortcode */
	public const ACTION_QUERY_VAR = 'tmv_my_events_action';    /* Query parameter carrying the requested trash or restore action */
	public const STATUS_QUERY_VAR = 'tmv_my_events_status';    /* Query parameter carrying the outcome of the last action */

	private const MAX_LISTED_EVENTS = 500; /* Upper bound on the events listed on the My Events page */


	/* REGISTER THE SHORTCODE AND THE HANDLER OF THE TRASH AND RESTORE ACTIONS */
	public static function init(): void {
		add_action('init', [__CLASS__, 'register_shortcode']);
		add_action('template_redirect', [__CLASS__, 'handle_action'], 10);
	}


	/* REGISTER THE MY EVENTS SHORTCODE */
	public static function register_shortcode(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
	}


	/* RENDER THE MY EVENTS PAGE THROUGH ITS SHORTCODE */
	/* NOTE: Access is enforced by TMV_EM_Plugin::enforce_protected_page_access() on template_redirect,
	   before any output: redirects and wp_die() must never be issued from inside a shortcode */
	public static function render_shortcode(): string {
		if (!current_user_can('edit_tmv_events')) {
			return '<div class="tmv-notice tmv-notice--error">'
				. esc_html__('You are not allowed to access this page.', 'tmv-event-manager')
				. '</div>';
		}

		self::enqueue_assets();

		/* The three sections displayed by the template */
		$grouped_events = self::get_grouped_user_events();

		$active_events  = $grouped_events['active'];
		$past_events    = $grouped_events['past'];
		$trashed_events = $grouped_events['trashed'];

		$notice = '';

		/* Report back a refused action, as flagged by handle_action() */
		$status = isset($_GET[self::STATUS_QUERY_VAR]) ? sanitize_key(wp_unslash($_GET[self::STATUS_QUERY_VAR])) : '';

		if ($status === 'denied') {
			$notice = '<div class="tmv-notice tmv-notice--error">'
				. esc_html__('You are not allowed to manage this event.', 'tmv-event-manager')
				. '</div>';
		} elseif ($status === 'trash_blocked') {
			$notice = '<div class="tmv-notice tmv-notice--error">'
				. esc_html__('This container includes events by other users, which would disappear from the site with it. Please contact a Reviewer to remove it.', 'tmv-event-manager')
				. '</div>';
		}

		return TMV_EM_Plugin::render_template('my-events.php', compact(
			'notice',
			'active_events',
			'past_events',
			'trashed_events'
		));
	}


	/* ENQUEUE THE STYLES, THE SCRIPT, AND THE LABELS OF THE MY EVENTS PAGE */
	private static function enqueue_assets(): void {
		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-my-events', 'assets/css/my-events.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_script('tmv-em-my-events', 'assets/js/my-events.js');

		wp_localize_script('tmv-em-my-events', 'tmvMyEventsL10n',
			[
				'deleteConfirmation' => __('Are you sure you want to trash this event?', 'tmv-event-manager'),
			]
		);
	}


	/* RETURN THE EVENTS OF THE CURRENT USER, GROUPED BY CONTAINER AND SPLIT INTO ACTIVE, PAST, AND TRASHED */
	private static function get_grouped_user_events(): array {
		$groups = [
			'active'  => [],
			'past'    => [],
			'trashed' => [],
		];

		/* Every event owned by the current user, whatever its lifecycle status */
		$owned_events = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => [
				'draft',
				'pending',
				'publish',
				'trash',
			],
			'author'         => get_current_user_id(),
			'posts_per_page' => self::MAX_LISTED_EVENTS,
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
		]);

		if ($owned_events === []) {
			return $groups;
		}

		$owned_posts            = [];
		$container_event_ids    = [];
		$contained_by_container = [];
		$external_container_ids = [];

		/* First pass: index the owned events and map each of them to its container */
		foreach ($owned_events as $owned_event) {
			$owned_posts[$owned_event->ID] = $owned_event;

			$container_event_id                    = TMV_EM_Event_Relationships::get_container_event_id($owned_event->ID);
			$container_event_ids[$owned_event->ID] = $container_event_id;

			if ($container_event_id <= 0) {
				continue;
			}

			$contained_by_container[$container_event_id][] = $owned_event->ID;

			/* A container owned by somebody else is still displayed, so it must be loaded too */
			if (!isset($owned_posts[$container_event_id])) {
				$external_container_ids[$container_event_id] = true;
			}
		}

		/* Load every external container in one query instead of one per event */
		if ($external_container_ids !== []) {
			_prime_post_caches(array_keys($external_container_ids));
		}

		$processed_event_ids = [];

		/* Second pass: build one group per container, or per standalone event */
		foreach ($owned_events as $owned_event) {
			if (isset($processed_event_ids[$owned_event->ID])) {
				continue;
			}

			$container_event_id = $container_event_ids[$owned_event->ID];
			$group_parent       = $container_event_id > 0 ? get_post($container_event_id) : $owned_event;

			/* A missing or invalid container leaves the event as the head of its own group */
			if (!$group_parent instanceof WP_Post || $group_parent->post_type !== TMV_EM_Event_Types::CPT) {
				$group_parent = $owned_event;
			}

			$children = [];

			/* Rows of the events contained in this group */
			foreach ($contained_by_container[$group_parent->ID] ?? [] as $child_event_id) {
				$child_summary = self::get_occurrence_summary((int) $child_event_id);
				$child_row     = self::prepare_event_row($owned_posts[$child_event_id], true, $child_summary);

				$child_row['sort'] = [
					'start' => $child_summary['start'],
					'end'   => $child_summary['end'],
					'title' => $child_row['title'],
				];

				$children[] = $child_row;

				$processed_event_ids[$child_event_id] = true;
			}

			/* Row of the group head */
			$parent_summary = self::get_occurrence_summary((int) $group_parent->ID);
			$parent_row     = self::prepare_event_row($group_parent, false, $parent_summary);

			/* The whole group follows the section of its head, whatever the status of its children */
			$section = self::get_group_section($group_parent, $parent_summary);

			self::sort_by_date_and_title($children, $section === 'active');

			$groups[$section][] = [
				'parent'   => $parent_row,
				'children' => $children,

				'sort' => [
					'start' => $parent_summary['start'],
					'end'   => $parent_summary['end'],
					'title' => $parent_row['title'],
				],
			];

			$processed_event_ids[$group_parent->ID] = true;
		}

		/* Upcoming events first in the active section, most recent first in the other two */
		self::sort_by_date_and_title($groups['active'], true);
		self::sort_by_date_and_title($groups['past'], false);
		self::sort_by_date_and_title($groups['trashed'], false);

		return $groups;
	}


	/* PREPARE ONE EVENT ROW FOR THE MY EVENTS TEMPLATE */
	private static function prepare_event_row(WP_Post $post, bool $is_contained, array $occurrence_summary): array {
		$event_id = (int) $post->ID;

		$is_owned = (int) $post->post_author === get_current_user_id();

		$is_publicly_accessible = TMV_EM_Event_Types::event_is_publicly_accessible($event_id); /* Drives the View link and the preview badge */

		return [
			'id'           => $event_id,
			'title'        => get_the_title($post),
			'status'       => (string) $post->post_status,
			'dates'        => $occurrence_summary['dates'],
			'view_url'     => self::get_event_view_url($post, $is_publicly_accessible, $is_owned),
			'is_preview'   => $is_owned && !$is_publicly_accessible, /* Only the author is offered a private preview */
			'edit_url'     => $is_owned ? self::get_edit_url($event_id) : '',
			'trash_url'    => $is_owned ? self::get_action_url('trash', $event_id) : '',
			'restore_url'  => $is_owned ? self::get_action_url('restore', $event_id) : '',
			'is_contained' => $is_contained,
			'is_owned'     => $is_owned,

			/* NOTE: An editorial flag belongs to the exchange between a Reviewer and the event author.
			   A container listed for context only must not disclose it to anybody else */
			'flag_label'   => $is_owned ? self::get_frontend_editorial_flag_label($event_id) : '',
		];
	}


	/* DETERMINE THE MY EVENTS SECTION OF ONE EVENT GROUP */
	private static function get_group_section(WP_Post $group_parent, array $date_range): string {
		if ($group_parent->post_status === 'trash') {
			return 'trashed';
		}

		$end_date = (string) ($date_range['end'] ?? '');

		/* An event whose last occurrence is over belongs to the past section */
		if ($end_date !== '' && $end_date < current_time('Y-m-d')) {
			return 'past';
		}

		return 'active'; /* Undated events stay active, since nothing proves they are over */
	}


	/* RETURN THE FORMATTED OCCURRENCE DATES AND THE OVERALL DATE RANGE OF ONE EVENT, IN ONE PASS */
	private static function get_occurrence_summary(int $event_id): array {
		$formatted_dates = [];
		$start_dates     = [];
		$end_dates       = [];

		foreach (TMV_EM_Event_Datetime::get_event_occurrences($event_id) as $occurrence) {
			$start_raw = (string) ($occurrence['start'] ?? '');
			$end_raw   = (string) ($occurrence['end'] ?? '');

			$start_date = TMV_EM_Event_Datetime::get_date_parts($start_raw);

			/* An occurrence without a readable start date cannot be displayed nor sorted */
			if ($start_date === null) {
				continue;
			}

			$end_date = TMV_EM_Event_Datetime::get_date_parts($end_raw);

			/* Single-day occurrences show one date, multi-day ones a compact range */
			$formatted_dates[] = ($end_date === null || $start_date['full'] === $end_date['full'])
				? $start_date['full']
				: self::format_date_range($start_date, $end_date);

			/* Sortable keys, collected apart from the displayed labels */
			$start_dates[] = $start_date['year'] . '-' . $start_date['month'] . '-' . $start_date['day'];

			if ($end_date !== null) {
				$end_dates[] = $end_date['year'] . '-' . $end_date['month'] . '-' . $end_date['day'];
			}
		}

		return [
			'dates' => $formatted_dates,
			'start' => $start_dates === [] ? '' : min($start_dates), /* Earliest start across every occurrence */
			'end'   => $end_dates === [] ? '' : max($end_dates),     /* Latest end across every occurrence */
		];
	}


	/* SORT ONE TABLE BY EVENT DATES AND TITLE */
	private static function sort_by_date_and_title(array &$groups, bool $ascending): void {
		usort(
			$groups,
			static function (array $first, array $second) use ($ascending): int {
				$first_sort  = $first['sort'];
				$second_sort = $second['sort'];

				/* Undated events are always pushed to the bottom, whatever the sort direction */
				if (($first_sort['start'] === '') !== ($second_sort['start'] === '')) {
					return $first_sort['start'] === '' ? 1 : -1;
				}

				$comparison = [$first_sort['start'], $first_sort['end']] <=> [$second_sort['start'], $second_sort['end']];

				if ($comparison !== 0) {
					return $ascending ? $comparison : -$comparison;
				}

				return strnatcasecmp($first_sort['title'], $second_sort['title']); /* Same dates: alphabetical tie-breaker */
			}
		);
	}


	/* HANDLE THE TRASH AND RESTORE ACTIONS REQUESTED FROM THE MY EVENTS PAGE */
	/* NOTE: Runs on template_redirect, before any output, so that wp_safe_redirect() can send its header */
	public static function handle_action(): void {
		if (!is_user_logged_in()) {
			return;
		}

		if (empty($_GET[self::ACTION_QUERY_VAR]) || empty($_GET['event_id'])) {
			return;
		}

		$action   = sanitize_key(wp_unslash($_GET[self::ACTION_QUERY_VAR]));
		$event_id = absint(wp_unslash($_GET['event_id']));

		if (!$event_id || !in_array($action, ['trash', 'restore'], true)) {
			return;
		}

		check_admin_referer(self::get_nonce_action($action, $event_id)); /* Reject any request that does not carry a valid nonce */

		$redirect_url = remove_query_arg([self::ACTION_QUERY_VAR, 'event_id', '_wpnonce']); /* Clean URL to come back to */

		/* Nobody may act on an event they do not own */
		if (!self::current_user_owns_event($event_id)) {
			wp_safe_redirect(add_query_arg(self::STATUS_QUERY_VAR, 'denied', $redirect_url));

			exit;
		}

		/* Trashing a container would hide the events of other users it holds: only a Reviewer may do it */
		if ($action === 'trash' && TMV_EM_Event_Relationships::has_contained_events_of_other_users($event_id)) {
			wp_safe_redirect(add_query_arg(self::STATUS_QUERY_VAR, 'trash_blocked', $redirect_url));

			exit;
		}

		if ($action === 'trash') {
			wp_trash_post($event_id);
		}

		if ($action === 'restore') {
			self::restore_event($event_id);
		}

		wp_safe_redirect($redirect_url);

		exit;
	}


	/* CHECK WHETHER THE CURRENT USER OWNS THE SELECTED EVENT */
	private static function current_user_owns_event(int $event_id): bool {
		$post = get_post($event_id);

		return (
			$post instanceof WP_Post
			&& $post->post_type === TMV_EM_Event_Types::CPT
			&& (int) $post->post_author === get_current_user_id()
		);
	}


	/* RESTORE A TRASHED EVENT FROM MY EVENTS AND FLAG IT FOR EDITORIAL ATTENTION */
	private static function restore_event(int $event_id): void {
		$post = get_post($event_id);

		if (!$post || $post->post_status !== 'trash') {
			return;
		}

		wp_untrash_post($event_id);

		/* A restored event always goes back to review, never straight back to publication */
		$result = wp_update_post([
			'ID'          => $event_id,
			'post_status' => 'pending',
		], true);

		if (is_wp_error($result)) {
			return;
		}

		update_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_RESTORED);

		TMV_EM_Event_Data::invalidate_event($event_id); /* The event has just changed, drop the per-request caches */

		do_action('tmv_em_event_restored_from_frontend', (int) $event_id); /* Triggers the notification to the Reviewers */
	}


	/* RETURN A READABLE FRONT-END EDITORIAL FLAG LABEL FOR THE EVENT OWNER */
	/* NOTE: Only "needs correction" is exposed to the event owner, deliberately. The other editorial
	   flags describe consequences of the owner's own actions and would add noise, not information */
	private static function get_frontend_editorial_flag_label(int $event_id): string {
		$flag = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		if ($flag === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return __('Corrections requested', 'tmv-event-manager');
		}

		return '';
	}


	/* FORMAT A DATE RANGE COMPACTLY, REPEATING ONLY THE PARTS THAT ACTUALLY CHANGE */
	private static function format_date_range(array $start, array $end): string {
		/* Different years: both dates are written in full */
		if ($start['year'] !== $end['year']) {
			return $start['full'] . '–' . $end['full'];
		}

		/* Same year, different months: the year is written once */
		if ($start['month'] !== $end['month']) {
			return sprintf(
				'%s/%s–%s/%s/%s',
				$start['day'],
				$start['month'],
				$end['day'],
				$end['month'],
				$end['year']
			);
		}

		/* Same month: only the days change */
		return sprintf(
			'%s–%s/%s/%s',
			$start['day'],
			$end['day'],
			$end['month'],
			$end['year']
		);
	}


	/* BUILD THE PUBLIC OR PREVIEW URL FOR AN EVENT */
	private static function get_event_view_url(WP_Post $post, bool $is_publicly_accessible, bool $is_owned): string {
		/* A trashed event has no page to open, not even for its author */
		if ($post->post_status === 'trash') {
			return '';
		}

		if ($is_publicly_accessible) {
			return (string) get_permalink($post);
		}

		/* NOTE: A preview is only reachable by the author and the editorial team, so linking it for
		   anybody else would send them to a "not found" page. No URL means no link at all */
		if (!$is_owned) {
			return '';
		}

		$preview_url = get_preview_post_link($post); /* Events not yet public are only reachable as a preview */

		return is_string($preview_url) ? $preview_url : '';
	}


	/* BUILD THE FRONT-END EDIT URL, WHICH REOPENS THE SUBMISSION FORM ON ONE EXISTING EVENT */
	public static function get_edit_url(int $event_id): string {
		return add_query_arg('tmv_event_id', $event_id, home_url(TMV_EM_Submission_Form::PAGE_URL));
	}


	/* BUILD A NONCE-PROTECTED ACTION URL */
	private static function get_action_url(string $action, int $event_id): string {
		$url = add_query_arg([
			self::ACTION_QUERY_VAR => $action,
			'event_id'             => $event_id,
		]);

		return wp_nonce_url($url, self::get_nonce_action($action, $event_id));
	}


	/* BUILD THE NONCE ACTION NAME, WHICH IS UNIQUE PER ACTION AND PER EVENT */
	private static function get_nonce_action(string $action, int $event_id): string {
		return 'tmv_my_events_' . $action . '_' . $event_id;
	}
}
