<?php

if (!defined('ABSPATH')) {
	exit;
}

/* =====================================================================================================
   TMV EM EVENT RELATIONSHIPS
--------------------------------------------------------------------------------------------------------
   Manages associations between single and container events and the corresponding compatibility rules
===================================================================================================== */

final class TMV_EM_Event_Relationships {

	/* Define which single-event types can be contained by each container-event type */
	private const EVENT_TYPE_ASSOCIATIONS = [
		'conference' => [
			'colloquium',
			'seminar',
			'talk-session',
			'tutorial',
		],

		'course' => [
			'exam',
			'lecture',
			'tutorial',
		],

		'school' => [
			'colloquium',
			'lecture',
			'tutorial',
		],

		'seminar-series' => [
			'seminar',
		],

		'symposium' => [
			'colloquium',
			'seminar',
			'talk-session',
		],

		'workshop' => [
			'lecture',
			'talk-session',
			'tutorial',
		],
	];

	/* Define the non-public statuses available to an event owner */
	private const OWN_NON_PUBLIC_STATUSES = [
		'pending',
		'draft',
	];

	/* Define all statuses that must remain visible to relationship-management methods */
	private const RELATIONSHIP_STATUSES = [
		'publish',
		'pending',
		'draft',
		'trash',
	];

	/* Cache the container/contained lookups for the duration of the request */
	private static array $contained_event_ids_cache = [];

	/* Rows read from the database before ranking narrows them down to the requested limit */
	private const MAX_CANDIDATE_QUERY_RESULTS = 100;

	/* Register the hooks owned by this class */
	public static function init(): void {
		add_action('tmv_em_container_association_rejected', [__CLASS__, 'log_rejected_container_association'], 10, 3);
		add_action('before_delete_post', [__CLASS__, 'release_relationships_before_deletion'], 10, 1);
	}
	
	/* Record a rejected container association in the debug log */
	public static function log_rejected_container_association(int $single_event_id, int $container_event_id, string $reason): void {
		if (!defined('WP_DEBUG') || !WP_DEBUG) {
			return;
		}
	
		error_log(sprintf(
			'[TMV EM] Container association rejected: event #%d into container #%d (%s)',
			$single_event_id,
			$container_event_id,
			$reason
		));
	}

	/* Return all configured single-event type slugs */
	public static function get_single_event_type_slugs(): array {
		static $single_event_types = null;

		if ($single_event_types !== null) {
			return $single_event_types;
		}

		$single_event_types = [];

		foreach (self::EVENT_TYPE_ASSOCIATIONS as $allowed_single_types) {
			$single_event_types = array_merge($single_event_types, $allowed_single_types);
		}

		$single_event_types = array_values(array_unique($single_event_types));

		return $single_event_types;
	}

	/* Check whether an Event Type slug identifies a single event */
	public static function is_single_event_type(string $event_type_slug): bool {
		return in_array(sanitize_title($event_type_slug), self::get_single_event_type_slugs(), true);
	}

	/* Check whether an Event Type slug identifies a container event */
	public static function is_container_event_type(string $event_type_slug): bool {
		return array_key_exists(sanitize_title($event_type_slug), self::EVENT_TYPE_ASSOCIATIONS);
	}

	/* Return the single-event types allowed inside one container type */
	public static function get_allowed_single_types_for_container(string $container_type_slug): array {
		$container_type_slug = sanitize_title($container_type_slug);

		return self::EVENT_TYPE_ASSOCIATIONS[$container_type_slug] ?? [];
	}

	/* Return the container-event types allowed for one single type */
	public static function get_allowed_container_types_for_single(string $single_type_slug): array {
		$single_type_slug = sanitize_title($single_type_slug);

		$allowed_container_types = [];

		foreach (self::EVENT_TYPE_ASSOCIATIONS as $container_type_slug => $allowed_single_types) {
			if (in_array($single_type_slug, $allowed_single_types, true)) {
				$allowed_container_types[] = $container_type_slug;
			}
		}

		return $allowed_container_types;
	}

	/* Check whether a single/container Event Type combination is allowed */
	public static function is_valid_event_type_association(string $single_type_slug, string $container_type_slug): bool {
		return in_array(sanitize_title($single_type_slug), self::get_allowed_single_types_for_container($container_type_slug), true);
	}

	/* Return the Event Type term assigned to one event */
	public static function get_event_type_term(int $event_id): ?WP_Term {
		$terms = get_the_terms($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);

		if (!is_array($terms) || count($terms) !== 1) {
			return null;
		}

		$term = reset($terms);

		return $term instanceof WP_Term ? $term : null;
	}

	/* Return the Event Type slug assigned to one event */
	public static function get_event_type_slug(int $event_id): string {
		$term = self::get_event_type_term($event_id);

		return $term instanceof WP_Term ? $term->slug : '';
	}

	/* Check whether one event is a container event */
	public static function event_is_container(int $event_id): bool {
		return $event_id > 0 && self::is_container_event_type(self::get_event_type_slug($event_id));
	}

	/* Return the container event ID assigned to one single event, if it still exists */
	public static function get_container_event_id(int $single_event_id): int {
		$container_event_id = absint(get_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true));

		if ($container_event_id <= 0 || get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT) {
			return 0;
		}

		return $container_event_id;
	}

	/* Return the IDs of all single events assigned to one container */
	public static function get_contained_event_ids(int $container_event_id): array {
		if (isset(self::$contained_event_ids_cache[$container_event_id])) {
			return self::$contained_event_ids_cache[$container_event_id];
		}

		/* NOTE: The relationship metadata is the single source of truth here, not the Event Type:
		   a container converted into a single event must still be able to release its children */
		$event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status' 	 => self::RELATIONSHIP_STATUSES,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'meta_query'     => [
				[
					'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
					'value'   => $container_event_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				],
			],
		]);

		$event_ids = array_map('absint', $event_ids);

		self::$contained_event_ids_cache[$container_event_id] = $event_ids;

		return $event_ids;
	}

	/* Return the IDs of all published contained events, in chronological order */
	public static function get_published_contained_event_ids(int $container_event_id): array {
		$contained_event_ids = self::get_contained_event_ids($container_event_id);

		if ($contained_event_ids === []) {
			return [];
		}

		_prime_post_caches($contained_event_ids);

		$sort_keys = [];

		foreach ($contained_event_ids as $contained_event_id) {
			if (get_post_status($contained_event_id) !== 'publish') {
				continue;
			}

			$occurrences = TMV_EM_Event_Datetime::get_event_occurrences($contained_event_id);
			$start = (string) ($occurrences[0]['start'] ?? '');

			$sort_keys[$contained_event_id] = [
				$start === '' ? 1 : 0,
				$start,
				mb_strtolower(get_the_title($contained_event_id)),
			];
		}

		asort($sort_keys);

		return array_keys($sort_keys);
	}

	/* Return relationship candidates allowed for the current user and selected Event Type */
	public static function get_candidates(string $role, string $event_type_slug, int $current_event_id = 0, int $user_id = 0, string $search = '', int $limit = 20): array {
		$role				= sanitize_key($role);
		$event_type_slug	= sanitize_title($event_type_slug);
		$current_event_id	= absint($current_event_id);
		$user_id			= absint($user_id);
		$search				= sanitize_text_field($search);

		if ($role === 'container') {
			$allowed_type_slugs = self::get_allowed_container_types_for_single($event_type_slug);
		} elseif ($role === 'contained') {
			$allowed_type_slugs = self::get_allowed_single_types_for_container($event_type_slug);
		} else {
			return [];
		}

		if (empty($allowed_type_slugs)) {
			return [];
		}

		/* NOTE: One query instead of two. The condition is "published, or mine in a non-public
		   status", which WP_Query expresses natively: post_status accepts a list, and the author
		   restriction is applied only to the non-public statuses through the meta of the request.
		   Ordering by title makes the 100-row cap predictable: without it WordPress falls back to
		   publication date, and older containers would silently drop out of reach */
		$post_statuses = ['publish'];

		if ($user_id > 0) {
			$post_statuses = array_merge($post_statuses, self::OWN_NON_PUBLIC_STATUSES);
		}

		$event_ids = get_posts([
			'post_type'              => TMV_EM_Event_Types::CPT,
			'post_status'            => $post_statuses,
			'posts_per_page'         => self::MAX_CANDIDATE_QUERY_RESULTS,
			'fields'                 => 'ids',
			'post__not_in'           => $current_event_id > 0 ? [$current_event_id] : [],
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => [
				[
					'taxonomy' => TMV_EM_Event_Types::TAX_EVENT_TYPE,
					'field'    => 'slug',
					'terms'    => $allowed_type_slugs,
					'operator' => 'IN',
				],
			],
		]);

		$event_ids = array_map('absint', $event_ids);

		if ($event_ids === []) {
			return [];
		}

		_prime_post_caches($event_ids);

		$ranked_candidates = [];

		foreach ($event_ids as $event_id) {
			$post = get_post($event_id);

			if (!$post instanceof WP_Post || !self::event_is_selectable_by_user($post, $user_id)) {
				continue;
			}

			if ($role === 'contained' && !self::contained_candidate_is_available($event_id, $current_event_id)) {
				continue;
			}

			$ranked_candidates[] = [
				'id'    => $event_id,
				'title' => get_the_title($event_id),
			];
		}

		$ranked_candidates = TMV_EM_Event_Search::rank_candidates($ranked_candidates, $search, $limit);

		$candidates = [];

		foreach ($ranked_candidates as $ranked_candidate) {
			$event_reference = self::get_event_reference((int) $ranked_candidate['id']);

			if (empty($event_reference)) {
				continue;
			}

			$candidates[] = $event_reference;
		}

		return $candidates;
	}

	/* Check whether a container event is valid for a single Event Type */
	public static function container_is_valid_for_single_type(int $container_event_id, string $single_type_slug, int $current_event_id = 0): bool {
		if ($container_event_id <= 0 || $container_event_id === $current_event_id || get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT) {
			return false;
		}

		return self::is_valid_event_type_association($single_type_slug, self::get_event_type_slug($container_event_id));
	}

	/* Validate all single events submitted for one container Event Type */
	public static function contained_events_are_valid_for_container_type(array $single_event_ids, string $container_type_slug, int $current_event_id = 0, int $user_id = 0): bool {
		foreach ($single_event_ids as $single_event_id) {
			$single_event_id = absint($single_event_id);

			if ($single_event_id <= 0 || $single_event_id === $current_event_id || get_post_type($single_event_id) !== TMV_EM_Event_Types::CPT) {
				return false;
			}

			$post = get_post($single_event_id);

			if (!$post instanceof WP_Post || !self::event_is_selectable_by_user($post, $user_id)) {
				return false;
			}

			if (!self::is_valid_event_type_association(self::get_event_type_slug($single_event_id), $container_type_slug)) {
				return false;
			}

			$existing_container_id = self::get_container_event_id($single_event_id);

			if ($existing_container_id > 0 && $existing_container_id !== $current_event_id) {
				return false;
			}
		}

		return true;
	}

	/* Check whether two existing events form a valid single/container association */
	public static function events_can_be_associated(int $single_event_id, int $container_event_id): bool {
		if ($single_event_id <= 0 || $container_event_id <= 0 || $single_event_id === $container_event_id) {
			return false;
		}

		if (get_post_type($single_event_id) !== TMV_EM_Event_Types::CPT || get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT) {
			return false;
		}

		return self::is_valid_event_type_association(self::get_event_type_slug($single_event_id), self::get_event_type_slug($container_event_id));
	}

	/* Clear the cached container/contained relationships */
	public static function clear_relationship_cache(): void {
		self::$contained_event_ids_cache = [];
	}

	/* Assign one valid container event to a single event */
	public static function set_container_event(int $single_event_id, int $container_event_id, bool $allow_reassignment = false): bool {
		if (!self::events_can_be_associated($single_event_id, $container_event_id)) {
			return false;
		}
	
		$current_container_event_id = absint(get_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true));
	
		if ($current_container_event_id === $container_event_id) {
			return true;
		}
	
		if ($current_container_event_id > 0 && !$allow_reassignment) {
			return false;
		}
	
		$single_occurrences = TMV_EM_Event_Datetime::get_event_occurrences($single_event_id);
	
		if ($single_occurrences === []) {
			return false;
		}
	
		if (!TMV_EM_Event_Datetime::occurrences_fit_container($single_occurrences, $container_event_id)) {
			do_action('tmv_em_container_association_rejected', $single_event_id, $container_event_id, 'occurrences_do_not_fit');

			return false;
		}

		$updated = update_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, $container_event_id);

		self::clear_relationship_cache();
	
		return false !== $updated;
	}
	
	/* Remove the container association from one single event */
	public static function remove_container_event(int $single_event_id): void {
		delete_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID); 
		
		self::clear_relationship_cache();
	}

	/* Save all relationships submitted for one event */
	public static function save_event_relationships(int $event_id, string $event_type_slug, int $container_event_id, array $contained_event_ids): void {
		$event_id = absint($event_id);
	
		$event_type_slug = sanitize_title($event_type_slug);
	
		$container_event_id = absint($container_event_id);
	
		if ($event_id <= 0) {
			return;
		}
	
		self::release_incompatible_relationships($event_id, $event_type_slug);

		if (self::is_single_event_type($event_type_slug)) {
			if ($container_event_id > 0) {
				self::set_container_event($event_id, $container_event_id, true);
			} else {
				self::remove_container_event($event_id);
			}

			return;
		}

		if (self::is_container_event_type($event_type_slug)) {
			self::synchronize_contained_events($event_id, $contained_event_ids);
		}
	}

	/* Release every relationship one Event Type cannot hold */
	private static function release_incompatible_relationships(int $event_id, string $event_type_slug): void {
		if (!self::is_container_event_type($event_type_slug)) {
			self::remove_all_contained_events($event_id);
		}

		if (!self::is_single_event_type($event_type_slug)) {
			self::remove_container_event($event_id);
		}
	}

	/* Release the relationships that no longer match the stored Event Type of one event */
	public static function prune_incompatible_relationships(int $event_id): void {
		$event_id = absint($event_id);

		if ($event_id <= 0) {
			return;
		}

		self::release_incompatible_relationships($event_id, self::get_event_type_slug($event_id));
	}

	/* Synchronize all single events associated with one container */
	public static function synchronize_contained_events(int $container_event_id, array $selected_single_event_ids): void {
		$selected_single_event_ids = array_values(array_unique(array_filter(array_map('absint', $selected_single_event_ids))));
		$current_single_event_ids = self::get_contained_event_ids($container_event_id);

		foreach ($current_single_event_ids as $single_event_id) {
			if (!in_array($single_event_id, $selected_single_event_ids, true)) {
				self::remove_container_event($single_event_id);
			}
		}

		foreach ($selected_single_event_ids as $single_event_id) {
			self::set_container_event($single_event_id, $container_event_id);
		}
	}

	/* Remove every single event associated with one container */
	public static function remove_all_contained_events(int $container_event_id): void {
		foreach (self::get_contained_event_ids($container_event_id) as $single_event_id) {
			self::remove_container_event($single_event_id);
		}
	}

	/* Release the contained events of an event that is about to be permanently deleted */
	public static function release_relationships_before_deletion(int $post_id): void {
		$post_id = absint($post_id);

		if ($post_id <= 0 || get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}

		self::remove_all_contained_events($post_id);
	}

	/* Check whether an event is selectable by the current front-end user */
	private static function event_is_selectable_by_user(WP_Post $post, int $user_id): bool {
		if ($post->post_status === 'publish') {
			return true;
		}

		return $user_id > 0
			&& (int) $post->post_author === $user_id
			&& in_array($post->post_status, self::OWN_NON_PUBLIC_STATUSES, true);
	}

	/* Check whether a contained event candidate is available to the current container */
	private static function contained_candidate_is_available(int $single_event_id, int $current_container_event_id): bool {
		$assigned_container_event_id = self::get_container_event_id($single_event_id);

		return $assigned_container_event_id <= 0
			|| ($current_container_event_id > 0 && $assigned_container_event_id === $current_container_event_id);
	}

	/* Return normalized reference data for one related event */
	public static function get_event_reference(int $event_id): array {
		$post = get_post($event_id);

		if (!$post instanceof WP_Post
			|| $post->post_type !== TMV_EM_Event_Types::CPT
			|| !in_array($post->post_status, self::RELATIONSHIP_STATUSES, true)) {
			return [];
		}

		$event_type = self::get_event_type_term($event_id);

		if (!$event_type instanceof WP_Term) {
			return [];
		}

		return [
			'id'              => $event_id,
			'title'           => get_the_title($event_id),
			'event_type_name' => $event_type->name,

			'occurrences' => array_map(
				static function (array $occurrence): array {
					return [
						'start' => TMV_EM_Event_Datetime::utc_to_datetime_local((string) ($occurrence['start'] ?? '')),
						'end'   => TMV_EM_Event_Datetime::utc_to_datetime_local((string) ($occurrence['end'] ?? '')),
					];
				},
				TMV_EM_Event_Datetime::get_event_occurrences($event_id)
			),
		];
	}
	
	/* Return normalized reference data for multiple related events */
	public static function get_event_references(array $event_ids): array {
		$event_references = [];
	
		foreach (array_unique(array_map('absint', $event_ids)) as $event_id) {
			if ($event_id <= 0) {
				continue;
			}
	
			$event_reference = self::get_event_reference($event_id);
	
			if (!empty($event_reference)) {
				$event_references[] = $event_reference;
			}
		}
	
		return $event_references;
	}

	/* Return the reference data of the published container event of one single event */
	public static function get_public_container_reference(int $single_event_id): array {
		$container_event_id = self::get_container_event_id($single_event_id);

		if ($container_event_id <= 0
			|| get_post_status($container_event_id) !== 'publish'
			|| !self::events_can_be_associated($single_event_id, $container_event_id)
		) {
			return [];
		}

		return [
			'id'    => $container_event_id,
			'title' => get_the_title($container_event_id),
			'url'   => get_permalink($container_event_id),
		];
	}

	/* Return the configuration consumed by the relationship autocomplete JavaScript */
	/* NOTE: Shared by the submission form and the admin meta box: the endpoint, the nonce and the
	   shape of the selected items must stay identical on both sides */
	public static function get_autocomplete_config(int $event_id): array {
		$container_event_id = $event_id > 0 ? self::get_container_event_id($event_id) : 0;
		$container_event = $container_event_id > 0 ? self::get_event_reference($container_event_id) : [];

		return [
			'endpoint'                 => rest_url('v1/event-relationship-candidates'),
			'nonce'                    => wp_create_nonce('wp_rest'),
			'current_event_id'         => $event_id,
			'selected_container_items' => $container_event !== [] ? [$container_event] : [],
			'selected_contained_items' => self::get_event_references($event_id > 0 ? self::get_contained_event_ids($event_id) : []),
		];
	}
}
