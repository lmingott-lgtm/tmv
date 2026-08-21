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
	const SHORTCODE = 'tmv_my_events';
	const PAGE_URL = '/my-events/';
	const ACTION_QUERY_VAR = 'tmv_my_events_action';
	const STATUS_QUERY_VAR = 'tmv_my_events_status';

	/* Upper bound on the events listed on the My Events page */
	private const MAX_LISTED_EVENTS = 500;

	/* Register all the necessary hooks */
	public static function init(): void {
	    add_action('init', [__CLASS__, 'register_shortcode']);
	    add_action('template_redirect', [__CLASS__, 'handle_action'], 10);
	}
	
	/* Register the My Events shortcode */
	public static function register_shortcode(): void {
	    add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
	}

	/* Render My Events through shortcode */
	/* NOTE: Access is enforced by TMV_EM_Plugin::enforce_protected_page_access() on template_redirect,
	   before any output: redirects and wp_die() must never be issued from inside a shortcode */
	public static function render_shortcode(): string {
		if (!current_user_can('edit_posts')) {
			return '<div class="tmv-notice tmv-notice--error">'
				. esc_html__('You are not allowed to access this page.', 'tmv-event-manager')
				. '</div>';
		}

		self::enqueue_assets();

		$grouped_events = self::get_grouped_user_events();

		$active_events	= $grouped_events['active'];
		$past_events	= $grouped_events['past'];
		$trashed_events = $grouped_events['deleted'];

		$notice = '';

		if (isset($_GET[self::STATUS_QUERY_VAR]) && sanitize_key(wp_unslash($_GET[self::STATUS_QUERY_VAR])) === 'denied') {
			$notice = '<div class="tmv-notice tmv-notice--error">'
				. esc_html__('You are not allowed to manage this event.', 'tmv-event-manager')
				. '</div>';
		}

		return TMV_EM_Plugin::render_template('my-events.php', compact(
			'notice',
			'active_events',
			'past_events',
			'trashed_events'
		));
	}

	/* Enqueue CSS */
	private static function enqueue_assets(): void {
		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-my-events', 'assets/css/my-events.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_script('tmv-em-my-events', 'assets/js/my-events.js');

		wp_localize_script('tmv-em-my-events', 'tmvMyEventsL10n',
			[
				'deleteConfirmation' => __('Are you sure you want to delete this event?', 'tmv-event-manager'),
			]
		);
	}

	/* Return the current user's events grouped by container */
	private static function get_grouped_user_events(): array {
		$groups = [
			'active'  => [],
			'past'    => [],
			'deleted' => [],
		];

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

		$owned_posts = [];
		$container_event_ids = [];
		$contained_by_container = [];
		$external_container_ids = [];

		foreach ($owned_events as $owned_event) {
			$owned_posts[$owned_event->ID] = $owned_event;

			$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($owned_event->ID);
			$container_event_ids[$owned_event->ID] = $container_event_id;

			if ($container_event_id <= 0) {
				continue;
			}

			$contained_by_container[$container_event_id][] = $owned_event->ID;

			if (!isset($owned_posts[$container_event_id])) {
				$external_container_ids[$container_event_id] = true;
			}
		}

		if ($external_container_ids !== []) {
			_prime_post_caches(array_keys($external_container_ids));
		}

		$processed_event_ids = [];

		foreach ($owned_events as $owned_event) {
			if (isset($processed_event_ids[$owned_event->ID])) {
				continue;
			}

			$container_event_id = $container_event_ids[$owned_event->ID];
			$group_parent = $container_event_id > 0 ? get_post($container_event_id) : $owned_event;
			
			if (!$group_parent instanceof WP_Post || $group_parent->post_type !== TMV_EM_Event_Types::CPT) {
				$group_parent = $owned_event;
			}

			$children = [];

			foreach ($contained_by_container[$group_parent->ID] ?? [] as $child_event_id) {
				$child_summary = self::get_occurrence_summary((int) $child_event_id);
				$child_row = self::prepare_event_row($owned_posts[$child_event_id], true, $child_summary);

				$child_row['sort'] = [
					'start' => $child_summary['start'],
					'end'   => $child_summary['end'],
					'title' => $child_row['title'],
				];

				$children[] = $child_row;

				$processed_event_ids[$child_event_id] = true;
			}

			$parent_summary = self::get_occurrence_summary((int) $group_parent->ID);
			$parent_row = self::prepare_event_row($group_parent, false, $parent_summary);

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

		self::sort_by_date_and_title($groups['active'], true);
		self::sort_by_date_and_title($groups['past'], false);
		self::sort_by_date_and_title($groups['deleted'], false);

		return $groups;
	}

	/* Prepare one event row for the My Events template */
	private static function prepare_event_row(WP_Post $post, bool $is_contained, array $occurrence_summary): array {
		$event_id = (int) $post->ID;

		$is_publicly_accessible = TMV_EM_Event_Types::event_is_publicly_accessible($event_id);

		return [
			'id'           => $event_id,
			'title'        => get_the_title($post),
			'status'       => (string) $post->post_status,
			'dates'        => $occurrence_summary['dates'],
			'view_url'     => self::get_event_view_url($post, $is_publicly_accessible),
			'is_preview'   => !$is_publicly_accessible,
			'edit_url'     => self::get_edit_url($event_id),
			'trash_url'    => self::get_action_url('trash', $event_id),
			'restore_url'  => self::get_action_url('restore', $event_id),
			'is_contained' => $is_contained,
			'is_owned'     => (int) $post->post_author === get_current_user_id(),
			'flag_label'   => self::get_frontend_editorial_flag_label($event_id),
		];
	}

	/* Determine the My Events section of one event group */
	private static function get_group_section(WP_Post $group_parent, array $date_range): string {
		if ($group_parent->post_status === 'trash') {
			return 'deleted';
		}

		$end_date = (string) ($date_range['end'] ?? '');

		if ($end_date !== '' && $end_date < current_time('Y-m-d')) {
			return 'past';
		}

		return 'active';
	}

	/* Return the formatted occurrence dates and the overall date range of one event, in one pass */
	private static function get_occurrence_summary(int $event_id): array {
		$formatted_dates = [];
		$start_dates = [];
		$end_dates = [];

		foreach (TMV_EM_Event_Datetime::get_event_occurrences($event_id) as $occurrence) {
			$start_raw = (string) ($occurrence['start'] ?? '');
			$end_raw = (string) ($occurrence['end'] ?? '');

			$start_date = TMV_EM_Event_Datetime::get_date_parts($start_raw);

			if ($start_date === null) {
				continue;
			}

			$end_date = TMV_EM_Event_Datetime::get_date_parts($end_raw);

			$formatted_dates[] = ($end_date === null || $start_date['full'] === $end_date['full'])
				? $start_date['full']
				: self::format_date_range($start_date, $end_date);

			$start_dates[] = $start_date['year'] . '-' . $start_date['month'] . '-' . $start_date['day'];

			if ($end_date !== null) {
				$end_dates[] = $end_date['year'] . '-' . $end_date['month'] . '-' . $end_date['day'];
			}
		}

		return [
			'dates' => $formatted_dates,
			'start' => $start_dates === [] ? '' : min($start_dates),
			'end'   => $end_dates === [] ? '' : max($end_dates),
		];
	}

	/* Sort one table by event dates and title */
	private static function sort_by_date_and_title(array &$groups, bool $ascending): void {
		usort(
			$groups,
			static function (array $first, array $second) use ($ascending): int {
				$first_sort  = $first['sort'];
				$second_sort = $second['sort'];

				if (($first_sort['start'] === '') !== ($second_sort['start'] === '')) {
					return $first_sort['start'] === '' ? 1 : -1;
				}

				$comparison = [$first_sort['start'], $first_sort['end']] <=> [$second_sort['start'], $second_sort['end']];

				if ($comparison !== 0) {
					return $ascending ? $comparison : -$comparison;
				}

				return strnatcasecmp($first_sort['title'], $second_sort['title']);
			}
		);
	}

	/* Handle trash and restore actions */
	/* NOTE: Runs on template_redirect, before any output, so that wp_safe_redirect() can send its header */
	public static function handle_action(): void {
		if (!is_user_logged_in()) {
			return;
		}

		if (empty($_GET[self::ACTION_QUERY_VAR]) || empty($_GET['event_id'])) {
			return;
		}

		$action = sanitize_key(wp_unslash($_GET[self::ACTION_QUERY_VAR]));
		$event_id = absint(wp_unslash($_GET['event_id']));

		if (!$event_id || !in_array($action, ['trash', 'restore'], true)) {
			return;
		}

		check_admin_referer(self::get_nonce_action($action, $event_id));

		$redirect_url = remove_query_arg([self::ACTION_QUERY_VAR, 'event_id', '_wpnonce']);

		if (!self::current_user_owns_event($event_id)) {
			wp_safe_redirect(add_query_arg(self::STATUS_QUERY_VAR, 'denied', $redirect_url));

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

	/* Check whether the current user owns the selected event */
	private static function current_user_owns_event(int $event_id): bool {
		$post = get_post($event_id);

		return (
			$post instanceof WP_Post
			&& $post->post_type === TMV_EM_Event_Types::CPT
			&& (int) $post->post_author === get_current_user_id()
		);
	}

	/* Restore a trashed event from My Events and flag it for editorial attention */
	private static function restore_event(int $event_id): void {
		$post = get_post($event_id);

		if (!$post || $post->post_status !== 'trash') {
			return;
		}

		wp_untrash_post($event_id);
		
		$result = wp_update_post([
			'ID'          => $event_id,
			'post_status' => 'pending',
		], true);

		if (is_wp_error($result)) {
			return;
		}

		update_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_RESTORED);

		TMV_EM_Event_Data::invalidate_event($event_id);
		
		do_action('tmv_em_event_restored_from_frontend', (int) $event_id);
	}

	/* Return a readable front-end editorial flag label for the event owner */
	/* NOTE: Only "needs correction" is exposed to the event owner, deliberately. The other editorial
	   flags describe consequences of the owner's own actions and would add noise, not information */
	private static function get_frontend_editorial_flag_label(int $event_id): string {
		$flag = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);
	
		if ($flag === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return __('Corrections requested', 'tmv-event-manager');
		}
	
		return '';
	}
		
	/* Format a date range compactly */
	private static function format_date_range(array $start, array $end): string {
		if ($start['year'] !== $end['year']) {
			return $start['full'] . '–' . $end['full'];
		}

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

		return sprintf(
			'%s–%s/%s/%s',
			$start['day'],
			$end['day'],
			$end['month'],
			$end['year']
		);
	}

	/* Build the public or preview URL for an event */
	private static function get_event_view_url(WP_Post $post, bool $is_publicly_accessible): string {
		if ($is_publicly_accessible) {
			return (string) get_permalink($post);
		}

		$preview_url = get_preview_post_link($post);

		return is_string($preview_url) ? $preview_url : '';
	}

	/* Build the front-end edit URL */
	public static function get_edit_url(int $event_id): string {
		return add_query_arg('tmv_event_id', $event_id, home_url(TMV_EM_Submission_Form::PAGE_URL));
	}

	/* Build a nonce-protected action URL */
	private static function get_action_url(string $action, int $event_id): string {
		$url = add_query_arg([
			self::ACTION_QUERY_VAR => $action,
			'event_id'             => $event_id,
		]);

		return wp_nonce_url($url, self::get_nonce_action($action, $event_id));
	}

	/* Build the nonce action name */
	private static function get_nonce_action(string $action, int $event_id): string {
		return 'tmv_my_events_' . $action . '_' . $event_id;
	}
}
