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
	const ACTION_QUERY_VAR = 'tmv_my_events_action';

	/* Register all the necessary hooks */
	public static function init(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
	}

	/* Render My Events through shortcode */
	public static function render_shortcode(): string {
		if (!is_user_logged_in()) {
			auth_redirect();
		}

		if (!current_user_can('edit_posts')) {
			wp_die(__('You are not allowed to access this page.', 'tmv-event-manager'));
		}

		self::enqueue_assets();
		self::handle_action();

		$grouped_events = self::get_grouped_user_events();

		$active_events = $grouped_events['active'];
		$trashed_events = $grouped_events['deleted'];

		ob_start();

		$template_path = TMV_EM_PATH . 'templates/my-events.php';

		if (file_exists($template_path)) {
			require $template_path;
		} else {
			echo '<p>' . esc_html__('My Events template not found.', 'tmv-event-manager') . '</p>';
		}

		wp_reset_postdata();

		return ob_get_clean();
	}

	/* Enqueue CSS */
	private static function enqueue_assets(): void {
		$shared_css_file = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$css_file        = TMV_EM_PATH . 'assets/css/my-events.css';
	
		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file) ? filemtime($shared_css_file) : false
		);
	
		wp_enqueue_style(
			'tmv-em-my-events',
			TMV_EM_URL . 'assets/css/my-events.css',
			['tmv-em-shared'],
			file_exists($css_file) ? filemtime($css_file) : false
		);
	}

	/* Return the current user's events grouped by container */
	private static function get_grouped_user_events(): array {
		$user_id = get_current_user_id();
	
		$owned_event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => [
				'draft',
				'pending',
				'publish',
				'trash',
			],
			'author'         => $user_id,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
		]);
	
		$groups = [
			'active'  => [],
			'deleted' => [],
		];
	
		$contained_by_container = [];
	
		foreach ($owned_event_ids as $owned_event_id) {
			$owned_event_id = absint($owned_event_id);
	
			if ($owned_event_id <= 0) {
				continue;
			}
	
			$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($owned_event_id);
	
			if ($container_event_id <= 0) {
				continue;
			}
	
			if (!isset($contained_by_container[$container_event_id])) {
				$contained_by_container[$container_event_id] = [];
			}
	
			$contained_by_container[$container_event_id][] = $owned_event_id;
		}
	
		$processed_event_ids = [];
		$processed_container_ids = [];
	
		foreach ($owned_event_ids as $owned_event_id) {
			$owned_event_id = absint($owned_event_id);
	
			if ($owned_event_id <= 0 || isset($processed_event_ids[$owned_event_id])) {
				continue;
			}
	
			$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($owned_event_id);
			$group_parent_id = $container_event_id > 0 ? $container_event_id : $owned_event_id;
	
			if (isset($processed_container_ids[$group_parent_id])) {
				$processed_event_ids[$owned_event_id] = true;
				continue;
			}
	
			$group_parent = get_post($group_parent_id);
	
			if (!$group_parent instanceof WP_Post || $group_parent->post_type !== TMV_EM_Event_Types::CPT) {
				$group_parent_id = $owned_event_id;
				$group_parent = get_post($owned_event_id);
			}
	
			if (!$group_parent instanceof WP_Post) {
				continue;
			}
	
			$child_event_ids = $contained_by_container[$group_parent_id] ?? [];
	
			$children = [];
	
			foreach ($child_event_ids as $child_event_id) {
				$child_event_id = absint($child_event_id);
	
				if ($child_event_id <= 0) {
					continue;
				}
	
				$child_post = get_post($child_event_id);
	
				if (!$child_post instanceof WP_Post || $child_post->post_type !== TMV_EM_Event_Types::CPT) {
					continue;
				}
	
				$children[] = self::prepare_event_row($child_event_id, true);
	
				$processed_event_ids[$child_event_id] = true;
			}
	
			$group = [
				'parent' => self::prepare_event_row($group_parent_id, false),
				'children' => $children,
			];
	
			$section = $group_parent->post_status === 'trash' ? 'deleted' : 'active';
	
			$groups[$section][] = $group;
	
			$processed_event_ids[$group_parent_id] = true;
			$processed_container_ids[$group_parent_id] = true;
		}
	
		return $groups;
	}

	/* Prepare one event row for the My Events template */
	private static function prepare_event_row(int $event_id, bool $is_contained): array {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post) {
			return [];
		}

		$is_publicly_accessible = self::event_is_publicly_accessible($event_id);
	
		return [
			'id'           => $event_id,
			'title'        => get_the_title($event_id),
			'status'       => (string) $post->post_status,
			'date'         => self::get_event_date($event_id),
			'view_url'     => self::get_event_view_url($event_id),
			'is_preview'   => !$is_publicly_accessible,
			'edit_url'     => self::get_edit_url($event_id),
			'trash_url'    => self::get_trash_url($event_id),
			'restore_url'  => self::get_restore_url($event_id),
			'is_contained' => $is_contained,
			'is_owned'     => (int) $post->post_author === get_current_user_id(),
			'flag_label'   => self::get_frontend_editorial_flag_label($event_id),
		];
	}

	/* Check whether an event is publicly accessible */
	private static function event_is_publicly_accessible(int $event_id): bool {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post || $post->post_type !== TMV_EM_Event_Types::CPT || $post->post_status !== 'publish') {
			return false;
		}
	
		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);
	
		if ($container_event_id > 0 && get_post_status($container_event_id) !== 'publish') {
			return false;
		}
	
		return true;
	}

	/* Handle trash and restore actions */
	private static function handle_action(): void {
		if (empty($_GET[self::ACTION_QUERY_VAR]) || empty($_GET['event_id'])) {
			return;
		}

		$action = sanitize_key(wp_unslash($_GET[self::ACTION_QUERY_VAR]));
		$event_id = absint(wp_unslash($_GET['event_id']));

		if (!$event_id || !in_array($action, ['trash', 'restore'], true)) {
			return;
		}

		check_admin_referer(self::get_nonce_action($action, $event_id));

		if (!self::current_user_owns_event($event_id)) {
			wp_die(__('You are not allowed to manage this event.', 'tmv-event-manager'));
		}

		if ($action === 'trash') {
			self::trash_event($event_id);
		}

		if ($action === 'restore') {
			self::restore_event($event_id);
		}

		wp_safe_redirect(remove_query_arg([self::ACTION_QUERY_VAR, 'event_id', '_wpnonce']));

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

	/* Move an event to trash */
	private static function trash_event(int $event_id): void {
		$post = get_post($event_id);

		if (!$post || $post->post_status === 'trash') {
			return;
		}

		wp_trash_post($event_id);
	}

	/* Restore a trashed event from My Events and flag it for editorial attention */
	private static function restore_event(int $event_id): void {
		$post = get_post($event_id);

		if (!$post || $post->post_status !== 'trash') {
			return;
		}

		wp_untrash_post($event_id);
		
		$title = (string) get_post_field('post_title', $event_id, 'raw');
		
		$result = wp_update_post([
			'ID'          => $event_id,
			'post_status' => 'pending',
		], true);
		
		if (!is_wp_error($result) && $result) {
			TMV_EM_Event_Types::force_event_slug($event_id, $title);
		}

		if (is_wp_error($result)) {
			return;
		}

		update_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_RESTORED);
		do_action('tmv_em_event_restored_from_frontend', (int) $event_id);
	}

	/* Return a readable label for the event status */
	public static function get_status_label(string $status): string {
		$labels = [
			'draft'   => __('Draft', 'tmv-event-manager'),
			'pending' => __('Pending Review', 'tmv-event-manager'),
			'publish' => __('Published', 'tmv-event-manager'),
			'trash'   => __('Deleted', 'tmv-event-manager'),
		];

		return $labels[$status] ?? '—';
	}

	/* Return a readable front-end editorial flag label for the event owner */
	public static function get_frontend_editorial_flag_label(int $event_id): string {
		$flag = (string) get_post_meta($event_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);
	
		if ($flag === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) {
			return __('Corrections requested', 'tmv-event-manager');
		}
	
		return '';
	}

	/* Return the full front-end status label, including owner-relevant editorial flags */
	public static function get_frontend_status_label(int $event_id): string {
		$status = (string) get_post_status($event_id);
		$status_label = self::get_status_label($status);
		$flag_label = self::get_frontend_editorial_flag_label($event_id);
	
		if ($flag_label === '') {
			return $status_label;
		}
	
		return $status_label . ' — ' . $flag_label;
	}

	/* Return all event occurrence dates */
	public static function get_event_date(int $event_id): string {
		$occurrences = TMV_EM_Event_Datetime::get_event_occurrences($event_id);
	
		if (empty($occurrences)) {
			return '—';
		}
	
		$formatted_occurrences = [];
	
		foreach ($occurrences as $occurrence) {
			if (!is_array($occurrence)) {
				continue;
			}
	
			$start = (string) ($occurrence['start'] ?? '');
			$end = (string) ($occurrence['end'] ?? '');
	
			if ($start === '') {
				continue;
			}
	
			$start_date = TMV_EM_Event_Datetime::get_date_parts($start);
			$end_date = $end !== '' ? TMV_EM_Event_Datetime::get_date_parts($end) : null;
	
			if (!$start_date) {
				continue;
			}
	
			if (!$end_date || $start_date['full'] === $end_date['full']) {
				$formatted_occurrences[] = $start_date['full'];
	
				continue;
			}
	
			$formatted_occurrences[] = self::format_date_range($start_date, $end_date);
		}
	
		if (empty($formatted_occurrences)) {
			return '—';
		}
	
		return implode(',<br>', $formatted_occurrences);
	}
		
	/* Format a date range compactly */
	private static function format_date_range(array $start, array $end): string {
		$separator = '<span class="tmv-me-dates-separator">–</span>';
	
		if ($start['year'] !== $end['year']) {
			return $start['full'] . $separator . $end['full'];
		}
	
		if ($start['month'] !== $end['month']) {
			return sprintf(
				'%s/%s%s%s/%s/%s',
				$start['day'],
				$start['month'],
				$separator,
				$end['day'],
				$end['month'],
				$end['year']
			);
		}
	
		return sprintf(
			'%s%s%s/%s/%s',
			$start['day'],
			$separator,
			$end['day'],
			$end['month'],
			$end['year']
		);
	}

	/* Build the public or preview URL for an event */
	public static function get_event_view_url(int $event_id): string {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post || $post->post_type !== TMV_EM_Event_Types::CPT) {
			return '';
		}
	
		if (self::event_is_publicly_accessible($event_id)) {
			return (string) get_permalink($event_id);
		}
	
		$preview_url = get_preview_post_link($post);
	
		return is_string($preview_url) ? $preview_url : '';
	}

	/* Build the front-end edit URL */
	public static function get_edit_url(int $event_id): string {
		return add_query_arg('tmv_event_id', $event_id, home_url(TMV_EM_Auth::REDIRECT_URL));
	}

	/* Build a nonce-protected trash URL */
	public static function get_trash_url(int $event_id): string {
		return self::get_action_url('trash', $event_id);
	}

	/* Build a nonce-protected restore URL */
	public static function get_restore_url(int $event_id): string {
		return self::get_action_url('restore', $event_id);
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
