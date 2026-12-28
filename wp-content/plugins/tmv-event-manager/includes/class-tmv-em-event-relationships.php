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

	/* Compatibility matrix: which single-event types can be contained by each container-event type */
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

	/* Non-public statuses an event owner may still select their own events in */
	private const OWN_NON_PUBLIC_STATUSES = [
		'pending',
		'draft',
	];

	/* Statuses that must remain visible to the relationship-management methods */
	private const RELATIONSHIP_STATUSES = [
		'publish',
		'pending',
		'draft',
		'trash',
	];

	private static array $contained_event_ids_cache = []; /* Per-request cache of the container/contained lookups */

	private const MAX_CANDIDATE_QUERY_RESULTS = 100; /* Rows read from the database before ranking narrows them down to the requested limit */


	/* REGISTER THE HOOKS OWNED BY THIS CLASS */
	public static function init(): void {
		add_action('tmv_em_container_association_rejected', [__CLASS__, 'log_rejected_container_association'], 10, 3);
		add_action('before_delete_post', [__CLASS__, 'release_relationships_before_deletion'], 10, 1);
	}


	/* RECORD A REJECTED CONTAINER ASSOCIATION IN THE DEBUG LOG */
	public static function log_rejected_container_association(int $single_event_id, int $container_event_id, string $reason): void {
		/* Nothing is ever written on a production site */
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


	/* RETURN ALL CONFIGURED SINGLE-EVENT TYPE SLUGS */
	public static function get_single_event_type_slugs(): array {
		static $single_event_types = null; /* Derived from the matrix once per request */

		if ($single_event_types !== null) {
			return $single_event_types;
		}

		$single_event_types = [];

		/* Collect every single type listed by any container */
		foreach (self::EVENT_TYPE_ASSOCIATIONS as $allowed_single_types) {
			$single_event_types = array_merge($single_event_types, $allowed_single_types);
		}

		$single_event_types = array_values(array_unique($single_event_types)); /* The same type appears under several containers */

		return $single_event_types;
	}


	/* CHECK WHETHER AN EVENT TYPE SLUG IDENTIFIES A SINGLE EVENT */
	public static function is_single_event_type(string $event_type_slug): bool {
		return in_array(sanitize_title($event_type_slug), self::get_single_event_type_slugs(), true);
	}


	/* CHECK WHETHER AN EVENT TYPE SLUG IDENTIFIES A CONTAINER EVENT */
	public static function is_container_event_type(string $event_type_slug): bool {
		return array_key_exists(sanitize_title($event_type_slug), self::EVENT_TYPE_ASSOCIATIONS);
	}


	/* RETURN THE SINGLE-EVENT TYPES ALLOWED INSIDE ONE CONTAINER TYPE */
	public static function get_allowed_single_types_for_container(string $container_type_slug): array {
		$container_type_slug = sanitize_title($container_type_slug);

		return self::EVENT_TYPE_ASSOCIATIONS[$container_type_slug] ?? [];
	}


	/* RETURN THE CONTAINER-EVENT TYPES ALLOWED FOR ONE SINGLE TYPE */
	public static function get_allowed_container_types_for_single(string $single_type_slug): array {
		$single_type_slug = sanitize_title($single_type_slug);

		$allowed_container_types = [];

		/* Read the compatibility matrix in the opposite direction */
		foreach (self::EVENT_TYPE_ASSOCIATIONS as $container_type_slug => $allowed_single_types) {
			if (in_array($single_type_slug, $allowed_single_types, true)) {
				$allowed_container_types[] = $container_type_slug;
			}
		}

		return $allowed_container_types;
	}


	/* CHECK WHETHER A SINGLE/CONTAINER EVENT TYPE COMBINATION IS ALLOWED */
	public static function is_valid_event_type_association(string $single_type_slug, string $container_type_slug): bool {
		return in_array(sanitize_title($single_type_slug), self::get_allowed_single_types_for_container($container_type_slug), true);
	}


	/* RETURN THE EVENT TYPE TERM ASSIGNED TO ONE EVENT */
	public static function get_event_type_term(int $event_id): ?WP_Term {
		$terms = get_the_terms($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);

		/* Each event carries exactly one Event Type: anything else is not a usable assignment */
		if (!is_array($terms) || count($terms) !== 1) {
			return null;
		}

		$term = reset($terms);

		return $term instanceof WP_Term ? $term : null;
	}


	/* RETURN THE EVENT TYPE SLUG ASSIGNED TO ONE EVENT */
	public static function get_event_type_slug(int $event_id): string {
		$term = self::get_event_type_term($event_id);

		return $term instanceof WP_Term ? $term->slug : '';
	}


	/* CHECK WHETHER ONE EVENT IS A CONTAINER EVENT */
	public static function event_is_container(int $event_id): bool {
		return $event_id > 0 && self::is_container_event_type(self::get_event_type_slug($event_id));
	}


	/* RETURN THE CONTAINER EVENT ID ASSIGNED TO ONE SINGLE EVENT, IF IT STILL EXISTS */
	public static function get_container_event_id(int $single_event_id): int {
		$container_event_id = absint(get_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true));

		/* A stale reference to a trashed or converted post is treated as no relationship at all */
		if ($container_event_id <= 0 || get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT) {
			return 0;
		}

		return $container_event_id;
	}


	/* RETURN THE IDS OF ALL SINGLE EVENTS ASSIGNED TO ONE CONTAINER */
	public static function get_contained_event_ids(int $container_event_id): array {
		if (isset(self::$contained_event_ids_cache[$container_event_id])) {
			return self::$contained_event_ids_cache[$container_event_id];
		}

		/* NOTE: The relationship metadata is the single source of truth here, not the Event Type:
		   a container converted into a single event must still be able to release its children */
		$event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => self::RELATIONSHIP_STATUSES,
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


	/* RETURN THE IDS OF ALL PUBLISHED CONTAINED EVENTS, IN CHRONOLOGICAL ORDER */
	public static function get_published_contained_event_ids(int $container_event_id): array {
		$contained_event_ids = self::get_contained_event_ids($container_event_id);

		if ($contained_event_ids === []) {
			return [];
		}

		_prime_post_caches($contained_event_ids); /* One query for every candidate, instead of one per event */

		$sort_keys = [];

		foreach ($contained_event_ids as $contained_event_id) {
			if (get_post_status($contained_event_id) !== 'publish') {
				continue;
			}

			$occurrences = TMV_EM_Event_Datetime::get_event_occurrences($contained_event_id);
			$start       = (string) ($occurrences[0]['start'] ?? '');

			/* Undated events last, then by start datetime, then alphabetically */
			$sort_keys[$contained_event_id] = [
				$start === '' ? 1 : 0,
				$start,
				mb_strtolower(get_the_title($contained_event_id)),
			];
		}

		asort($sort_keys); /* Sorts the arrays element by element, preserving the event IDs as keys */

		return array_keys($sort_keys);
	}


	/* QUERY THE CANDIDATE EVENT IDS: PUBLISHED EVENTS, PLUS THE NON-PUBLIC EVENTS OF THE USER ONLY */
	/* NOTE: Two queries instead of one, so that drafts of other users never take up rows of the cap.
	   Ordering by title keeps the cap predictable: without it WordPress falls back to publication date */
	private static function query_candidate_ids(array $allowed_type_slugs, int $current_event_id, int $user_id, string $search): array {
		$base_query = [
			'post_type'      => TMV_EM_Event_Types::CPT,
			'posts_per_page' => self::MAX_CANDIDATE_QUERY_RESULTS,
			'fields'         => 'ids',
			'post__not_in'   => $current_event_id > 0 ? [$current_event_id] : [], /* An event can never contain itself */
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'tax_query'      => [
				[
					'taxonomy' => TMV_EM_Event_Types::TAX_EVENT_TYPE,
					'field'    => 'slug',
					'terms'    => $allowed_type_slugs,
					'operator' => 'IN',
				],
			],
		];

		/* Native WordPress search: every typed word must appear in the title (events have no content) */
		if ($search !== '') {
			$base_query['s'] = $search;
		}

		$event_ids = get_posts($base_query + ['post_status' => 'publish']);

		if ($user_id > 0) {
			$own_event_ids = get_posts($base_query + [
				'post_status' => self::OWN_NON_PUBLIC_STATUSES,
				'author'      => $user_id,
			]);

			$event_ids = array_merge($event_ids, $own_event_ids);
		}

		return array_values(array_unique(array_map('absint', $event_ids)));
	}


	/* RETURN THE RELATIONSHIP CANDIDATES ALLOWED FOR THE CURRENT USER AND THE SELECTED EVENT TYPE */
	public static function get_candidates(string $role, string $event_type_slug, int $current_event_id = 0, int $user_id = 0, string $search = '', int $limit = 20): array {
		$role             = sanitize_key($role);
		$event_type_slug  = sanitize_title($event_type_slug);
		$current_event_id = absint($current_event_id);
		$user_id          = absint($user_id);
		$search           = sanitize_text_field($search);

		/* The role decides which side of the compatibility matrix is read */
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

		/* NOTE: The typed text narrows the database query, so the row cap applies to relevant events
		   only. When nothing matches, the query runs again without it: the ranking can then still
		   recover titles typed with a typo, as long as they fall within the cap */
		$event_ids = self::query_candidate_ids($allowed_type_slugs, $current_event_id, $user_id, $search);

		if ($event_ids === [] && $search !== '') {
			$event_ids = self::query_candidate_ids($allowed_type_slugs, $current_event_id, $user_id, '');
		}

		if ($event_ids === []) {
			return [];
		}

		_prime_post_caches($event_ids);

		$ranked_candidates = [];

		/* Drop the candidates the user may not select, and the ones already taken */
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

		$ranked_candidates = TMV_EM_Event_Search::rank_candidates($ranked_candidates, $search, $limit); /* Fuzzy relevance sorting */

		$candidates = [];

		/* Expand the surviving candidates into the full reference data the autocomplete needs */
		foreach ($ranked_candidates as $ranked_candidate) {
			$event_reference = self::get_event_reference((int) $ranked_candidate['id']);

			if (empty($event_reference)) {
				continue;
			}

			$candidates[] = $event_reference;
		}

		return $candidates;
	}


	/* CHECK WHETHER A CONTAINER EVENT IS VALID FOR A SINGLE EVENT TYPE */
	public static function container_is_valid_for_single_type(int $container_event_id, string $single_type_slug, int $current_event_id = 0): bool {
		if ($container_event_id <= 0 || $container_event_id === $current_event_id || get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT) {
			return false;
		}

		/* Someone else's container must be published; the current one of this event is always kept */
		$already_assigned = $current_event_id > 0 && self::get_container_event_id($current_event_id) === $container_event_id;

		if (!$already_assigned
			&& get_post_status($container_event_id) !== 'publish'
			&& !current_user_can('edit_post', $container_event_id)
		) {
			return false;
		}

		return self::is_valid_event_type_association($single_type_slug, self::get_event_type_slug($container_event_id));
	}


	/* VALIDATE ALL SINGLE EVENTS SUBMITTED FOR ONE CONTAINER EVENT TYPE */
	public static function contained_events_are_valid_for_container_type(array $single_event_ids, string $container_type_slug, int $current_event_id = 0, int $user_id = 0): bool {
		foreach ($single_event_ids as $single_event_id) {
			$single_event_id = absint($single_event_id);

			/* The candidate must be another existing event */
			if ($single_event_id <= 0 || $single_event_id === $current_event_id || get_post_type($single_event_id) !== TMV_EM_Event_Types::CPT) {
				return false;
			}

			/* An event already in this container stays valid, whatever its status: it is not a new choice */
			if ($current_event_id > 0 && self::get_container_event_id($single_event_id) === $current_event_id) {
				continue;
			}

			$post = get_post($single_event_id);

			/* The user must be allowed to select it */
			if (!$post instanceof WP_Post || !self::event_is_selectable_by_user($post, $user_id)) {
				return false;
			}

			/* The Event Type combination must be allowed */
			if (!self::is_valid_event_type_association(self::get_event_type_slug($single_event_id), $container_type_slug)) {
				return false;
			}

			$existing_container_id = self::get_container_event_id($single_event_id);

			/* An event already contained elsewhere cannot be stolen */
			if ($existing_container_id > 0 && $existing_container_id !== $current_event_id) {
				return false;
			}
		}

		return true;
	}


	/* CHECK WHETHER A CONTAINER EVENT HOLDS EVENTS OWNED BY OTHER USERS */
	public static function has_contained_events_of_other_users(int $container_event_id): bool {
		$owner_id = (int) get_post_field('post_author', $container_event_id);

		foreach (self::get_contained_event_ids($container_event_id) as $single_event_id) {
			if (get_post_status($single_event_id) !== 'trash'
				&& (int) get_post_field('post_author', $single_event_id) !== $owner_id
			) {
				return true;
			}
		}

		return false;
	}


	/* CHECK WHETHER TWO EXISTING EVENTS FORM A VALID SINGLE/CONTAINER ASSOCIATION */
	public static function events_can_be_associated(int $single_event_id, int $container_event_id): bool {
		/* Self-association is never allowed */
		if ($single_event_id <= 0 || $container_event_id <= 0 || $single_event_id === $container_event_id) {
			return false;
		}

		if (get_post_type($single_event_id) !== TMV_EM_Event_Types::CPT || get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT) {
			return false;
		}

		return self::is_valid_event_type_association(self::get_event_type_slug($single_event_id), self::get_event_type_slug($container_event_id));
	}


	/* CLEAR THE CACHED CONTAINER/CONTAINED RELATIONSHIPS */
	/* NOTE: The whole cache is dropped, not one entry: changing one relationship also changes the
	   contained list of the container the event is leaving */
	public static function clear_relationship_cache(): void {
		self::$contained_event_ids_cache = [];
	}


	/* ASSIGN ONE VALID CONTAINER EVENT TO A SINGLE EVENT */
	public static function set_container_event(int $single_event_id, int $container_event_id, bool $allow_reassignment = false): bool {
		if (!self::events_can_be_associated($single_event_id, $container_event_id)) {
			return false;
		}

		$current_container_event_id = absint(get_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true));

		/* Nothing to write when the relationship is already the requested one */
		if ($current_container_event_id === $container_event_id) {
			return true;
		}

		/* An event already contained elsewhere is only moved when reassignment is explicitly allowed */
		if ($current_container_event_id > 0 && !$allow_reassignment) {
			return false;
		}

		/* The relationship is written into the single event: the current user must be allowed to edit it */
		if (!current_user_can('edit_post', $single_event_id)) {
			return false;
		}

		$single_occurrences = TMV_EM_Event_Datetime::get_event_occurrences($single_event_id);

		/* An event with no occurrence cannot be checked against the container calendar */
		if ($single_occurrences === []) {
			return false;
		}

		/* Every occurrence must fall entirely inside one occurrence of the container */
		if (!TMV_EM_Event_Datetime::occurrences_fit_container($single_occurrences, $container_event_id)) {
			do_action('tmv_em_container_association_rejected', $single_event_id, $container_event_id, 'occurrences_do_not_fit');

			return false;
		}

		$updated = update_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, $container_event_id);

		self::clear_relationship_cache();

		return false !== $updated;
	}


	/* REMOVE THE CONTAINER ASSOCIATION FROM ONE SINGLE EVENT */
	public static function remove_container_event(int $single_event_id): void {
		delete_post_meta($single_event_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID);

		self::clear_relationship_cache();
	}


	/* SAVE ALL RELATIONSHIPS SUBMITTED FOR ONE EVENT */
	public static function save_event_relationships(int $event_id, string $event_type_slug, int $container_event_id, array $contained_event_ids): void {
		$event_id           = absint($event_id);
		$event_type_slug    = sanitize_title($event_type_slug);
		$container_event_id = absint($container_event_id);

		if ($event_id <= 0) {
			return;
		}

		self::release_incompatible_relationships($event_id, $event_type_slug); /* Drop whatever the new Event Type cannot hold */

		/* A single event holds at most one container */
		if (self::is_single_event_type($event_type_slug)) {
			if ($container_event_id > 0) {
				self::set_container_event($event_id, $container_event_id, true);
			} else {
				self::remove_container_event($event_id);
			}

			return;
		}

		/* A container event holds any number of contained events */
		if (self::is_container_event_type($event_type_slug)) {
			self::synchronize_contained_events($event_id, $contained_event_ids);
		}
	}


	/* RELEASE EVERY RELATIONSHIP ONE EVENT TYPE CANNOT HOLD */
	private static function release_incompatible_relationships(int $event_id, string $event_type_slug): void {
		if (!self::is_container_event_type($event_type_slug)) {
			self::remove_all_contained_events($event_id);
		}

		if (!self::is_single_event_type($event_type_slug)) {
			self::remove_container_event($event_id);
		}
	}


	/* RELEASE THE RELATIONSHIPS THAT NO LONGER MATCH THE STORED EVENT TYPE OF ONE EVENT */
	public static function prune_incompatible_relationships(int $event_id): void {
		$event_id = absint($event_id);

		if ($event_id <= 0) {
			return;
		}

		self::release_incompatible_relationships($event_id, self::get_event_type_slug($event_id));
	}


	/* SYNCHRONIZE ALL SINGLE EVENTS ASSOCIATED WITH ONE CONTAINER */
	public static function synchronize_contained_events(int $container_event_id, array $selected_single_event_ids): void {
		$selected_single_event_ids = array_values(array_unique(array_filter(array_map('absint', $selected_single_event_ids))));
		$current_single_event_ids  = self::get_contained_event_ids($container_event_id);

		/* Release the events that are no longer selected */
		foreach ($current_single_event_ids as $single_event_id) {
			if (!in_array($single_event_id, $selected_single_event_ids, true)) {
				self::remove_container_event($single_event_id);
			}
		}

		/* Assign the selected ones, each of them still subject to the full validation */
		foreach ($selected_single_event_ids as $single_event_id) {
			self::set_container_event($single_event_id, $container_event_id);
		}
	}


	/* REMOVE EVERY SINGLE EVENT ASSOCIATED WITH ONE CONTAINER */
	public static function remove_all_contained_events(int $container_event_id): void {
		foreach (self::get_contained_event_ids($container_event_id) as $single_event_id) {
			self::remove_container_event($single_event_id);
		}
	}


	/* RELEASE THE CONTAINED EVENTS OF AN EVENT THAT IS ABOUT TO BE PERMANENTLY DELETED */
	public static function release_relationships_before_deletion(int $post_id): void {
		$post_id = absint($post_id);

		if ($post_id <= 0 || get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}

		self::remove_all_contained_events($post_id); /* The children survive, but without a dangling reference */
	}


	/* CHECK WHETHER AN EVENT IS SELECTABLE BY THE CURRENT FRONT-END USER */
	private static function event_is_selectable_by_user(WP_Post $post, int $user_id): bool {
		/* Published events are selectable by anyone */
		if ($post->post_status === 'publish') {
			return true;
		}

		/* Everything else only by its own owner, and only in a non-public status */
		return $user_id > 0
			&& (int) $post->post_author === $user_id
			&& in_array($post->post_status, self::OWN_NON_PUBLIC_STATUSES, true);
	}


	/* CHECK WHETHER A CONTAINED EVENT CANDIDATE IS AVAILABLE TO THE CURRENT CONTAINER */
	private static function contained_candidate_is_available(int $single_event_id, int $current_container_event_id): bool {
		$assigned_container_event_id = self::get_container_event_id($single_event_id);

		/* Available when it is free, or when it already belongs to the container being edited */
		return $assigned_container_event_id <= 0
			|| ($current_container_event_id > 0 && $assigned_container_event_id === $current_container_event_id);
	}


	/* RETURN NORMALIZED REFERENCE DATA FOR ONE RELATED EVENT */
	public static function get_event_reference(int $event_id): array {
		$post = get_post($event_id);

		if (!$post instanceof WP_Post
			|| $post->post_type !== TMV_EM_Event_Types::CPT
			|| !in_array($post->post_status, self::RELATIONSHIP_STATUSES, true)) {
			return [];
		}

		$event_type = self::get_event_type_term($event_id);

		/* An event with no Event Type cannot take part in any relationship */
		if (!$event_type instanceof WP_Term) {
			return [];
		}

		return [
			'id'              => $event_id,
			'title'           => get_the_title($event_id),
			'event_type_name' => $event_type->name,

			/* Local datetimes, since the client-side validation compares them with the form fields */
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


	/* RETURN NORMALIZED REFERENCE DATA FOR MULTIPLE RELATED EVENTS */
	public static function get_event_references(array $event_ids): array {
		$event_references = [];

		foreach (array_unique(array_map('absint', $event_ids)) as $event_id) {
			if ($event_id <= 0) {
				continue;
			}

			$event_reference = self::get_event_reference($event_id);

			/* Events that cannot be referenced are silently skipped */
			if (!empty($event_reference)) {
				$event_references[] = $event_reference;
			}
		}

		return $event_references;
	}


	/* RETURN THE REFERENCE DATA OF THE PUBLISHED CONTAINER EVENT OF ONE SINGLE EVENT */
	public static function get_public_container_reference(int $single_event_id): array {
		$container_event_id = self::get_container_event_id($single_event_id);

		/* The container is exposed publicly only if it exists, is published, and is still compatible */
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


	/* RETURN THE CONFIGURATION CONSUMED BY THE RELATIONSHIP AUTOCOMPLETE JAVASCRIPT */
	/* NOTE: Shared by the submission form and the admin meta box: the endpoint, the nonce and the
	   shape of the selected items must stay identical on both sides.
	   The submission form passes false, because it rebuilds the two selections from the values it
	   has just received back from a failed submission: computing them here would expand every
	   related event, with all of its occurrences, only to have the result overwritten */
	public static function get_autocomplete_config(int $event_id, bool $include_selected_items = true): array {
		$config = [
			'endpoint'                 => rest_url('v1/event-relationship-candidates'),
			'nonce'                    => wp_create_nonce('wp_rest'),
			'current_event_id'         => $event_id,
			'selected_container_items' => [],
			'selected_contained_items' => [],
		];

		if (!$include_selected_items) {
			return $config;
		}

		/* Relationships already stored, so the field opens with its current selection */
		$container_event_id = $event_id > 0 ? self::get_container_event_id($event_id) : 0;
		$container_event    = $container_event_id > 0 ? self::get_event_reference($container_event_id) : [];

		$config['selected_container_items'] = $container_event !== [] ? [$container_event] : [];
		$config['selected_contained_items'] = self::get_event_references($event_id > 0 ? self::get_contained_event_ids($event_id) : []);

		return $config;
	}
}
