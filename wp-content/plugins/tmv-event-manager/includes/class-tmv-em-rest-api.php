<?php

if (!defined('ABSPATH')) {
	exit;
}


/* ===========================================================================================
   TMV EM REST API
----------------------------------------------------------------------------------------------
   Exposes REST endpoints used by calendar, archive, and container/contained event research
=========================================================================================== */

final class TMV_EM_REST_API {

	private const CACHE_VERSION_OPTION = 'tmv_em_public_rest_cache_version'; /* Option holding the global version of the public REST cache */
	private const CACHE_DURATION       = 15 * MINUTE_IN_SECONDS;             /* Lifetime of each cached public response */

	private const MAX_FILTER_MATCH_IDS			= 2000;	/* Upper bound on the IDs collected to narrow a filtered query */
	private const MAX_CALENDAR_EVENTS 			= 1000; /* Upper bound on the events returned in one calendar window */
	public const ARCHIVE_PER_PAGE               = 20;   /* Fixed archive page size: a free value would multiply the cached variants */
	private const MAX_FILTER_SLUGS              = 20;   /* Upper bound on the terms accepted in one filter parameter */
	private const MAX_FILTER_PARAMETER_LENGTH   = 500;  /* Upper bound on the raw length of one filter parameter */
	private const MAX_DATETIME_PARAMETER_LENGTH = 40;   /* Upper bound on the raw length of a start or end parameter */

	/* RFC 3339 datetime, as FullCalendar sends it: 2026-12-01T00:00:00+01:00 */
	private const RFC3339_PATTERN = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/';

	private const CALENDAR_PAST_DAYS   = 180; /* Days before today covered by the calendar; older events go to the archive */
	private const CALENDAR_FUTURE_DAYS = 365; /* Days after today covered by the calendar */

	/* Public filter parameter => taxonomy it queries */
	private const TAXONOMY_FILTER_PARAMETERS = [
		'institution'   => TMV_EM_Event_Types::TAX_INSTITUTION,
		'format'        => TMV_EM_Event_Types::TAX_FORMAT,
		'research_area' => TMV_EM_Event_Types::TAX_RESEARCH_AREA,
		'event_type'    => TMV_EM_Event_Types::TAX_EVENT_TYPE,
	];


	/* INVALIDATE EVERY CACHED PUBLIC REST RESPONSE */
	/* NOTE: Incrementing the global version makes every previously generated key obsolete at once,
	   which avoids looking up and deleting the individual transients one by one */
	public static function invalidate_public_cache(): void {
		update_option(self::CACHE_VERSION_OPTION, self::get_cache_version() + 1, false);
	}


	/* RETURN THE CURRENT PUBLIC REST CACHE VERSION */
	private static function get_cache_version(): int {
		return max(1, absint(get_option(self::CACHE_VERSION_OPTION, 1)));
	}


	/* BUILD A DETERMINISTIC REST CACHE KEY */
	private static function get_cache_key(string $endpoint, array $parameters): string {
		ksort($parameters); /* The same filters must produce the same key whatever their order */

		/* The plugin version is part of the key, so an update never serves stale payloads */
		return 'tmv_em_rest_' . md5(wp_json_encode([
				'plugin'     => TMV_EM_VERSION,
				'version'    => self::get_cache_version(),
				'endpoint'   => $endpoint,
				'parameters' => $parameters,
		]));
	}


	/* RETURN THE ACTIVE TAXONOMY FILTERS, FOR USE AS CACHE KEY COMPONENTS */
	private static function get_filter_cache_parameters(WP_REST_Request $request): array {
		$parameters = [];

		foreach (array_keys(self::TAXONOMY_FILTER_PARAMETERS) as $parameter) {
			$parameters[$parameter] = self::get_slug_list_parameter($request, $parameter);
		}

		return $parameters;
	}


	/* REGISTER THE ROUTES AND EVERY HOOK THAT INVALIDATES THE PUBLIC CACHE */
	public static function init(): void {
		add_action('rest_api_init', [__CLASS__, 'register_routes']);

		add_action('save_post_' . TMV_EM_Event_Types::CPT, [__CLASS__, 'invalidate_public_cache'], 99); /* Late, so every meta is already saved */
		add_action('trashed_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('untrashed_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('before_delete_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('set_object_terms', [__CLASS__, 'maybe_invalidate_taxonomy_cache'], 10, 6);
	}


	/* INVALIDATE THE PUBLIC REST CACHE WHEN AN EVENT IS TRASHED, RESTORED, OR ABOUT TO BE DELETED */
	public static function maybe_invalidate_public_cache(int $post_id): void {
		if (get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}

		self::invalidate_public_cache();
	}


	/* INVALIDATE THE PUBLIC REST CACHE WHEN THE PUBLIC TAXONOMY ASSIGNMENTS OF AN EVENT CHANGE */
	public static function maybe_invalidate_taxonomy_cache(int $object_id, array|string $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids): void {
		if (get_post_type($object_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}

		/* Only the four taxonomies exposed to the public filters affect the cached responses */
		if (!in_array($taxonomy,
			[
				TMV_EM_Event_Types::TAX_EVENT_TYPE,
				TMV_EM_Event_Types::TAX_INSTITUTION,
				TMV_EM_Event_Types::TAX_FORMAT,
				TMV_EM_Event_Types::TAX_RESEARCH_AREA,
			], true)
		) {
			return;
		}

		self::invalidate_public_cache();
	}


	/* RETURN THE SHARED TAXONOMY FILTER ARGUMENTS USED BY THE PUBLIC ROUTES */
	private static function get_taxonomy_route_args(): array {
		$taxonomy_args = [];

		foreach (array_keys(self::TAXONOMY_FILTER_PARAMETERS) as $parameter) {
			$taxonomy_args[$parameter] = [
				'required'          => false,
				'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
			];
		}

		return $taxonomy_args;
	}


	/* REGISTER THE THREE REST ROUTES OF THE PLUGIN */
	public static function register_routes(): void {

		/* Event Calendar: open to everyone, filtered by date range and taxonomies */
		register_rest_route(
			'v1',
			'/events',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [__CLASS__, 'get_events'],

				'permission_callback' => '__return_true',

				'args' => array_merge(
					[
						'start' => [
							'required'          => false,
							'sanitize_callback' => 'sanitize_text_field',
							'validate_callback' => [__CLASS__, 'validate_datetime_parameter'],
						],

						'end' => [
							'required'          => false,
							'sanitize_callback' => 'sanitize_text_field',
							'validate_callback' => [__CLASS__, 'validate_datetime_parameter'],
						],
					],
					self::get_taxonomy_route_args()
				),
			]
		);

		/* Event Archive: open to everyone, paginated server-side */
		register_rest_route(
			'v1',
			'/archive',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [__CLASS__, 'get_archive_events'],

				'permission_callback' => '__return_true',

				'args' => array_merge(
					[
						'page' => [
							'required'          => false,
							'default'           => 1,
							'sanitize_callback' => 'absint',
							'validate_callback' => static function ($param): bool {
								return absint($param) > 0;
							},
						],

						'per_page' => [
							'required'          => false,
							'default'           => 20,
							'sanitize_callback' => 'absint',
							'validate_callback' => static function ($param): bool {
								$value = absint($param);

								return $value >= 1 && $value <= 100;
							},
						],
					],
					self::get_taxonomy_route_args()
				),
			]
		);

		/* Event relationship autocomplete: reserved to authenticated editors, never cached */
		register_rest_route(
			'v1',
			'/event-relationship-candidates',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [__CLASS__, 'get_event_relationship_candidates'],

				'permission_callback' => static function (): bool {
					return current_user_can('edit_tmv_events');
				},

				'args' => [
					'search' => [
						'required'          => false,
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					],

					'role' => [
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',

						'validate_callback' => static function (mixed $value): bool {
							return in_array($value, ['container', 'contained'], true);
						},
					],

					'event_type' => [
						'required'          => true,
						'sanitize_callback' => 'sanitize_title',
					],

					'current_event_id' => [
						'required'          => false,
						'default'           => 0,
						'sanitize_callback' => 'absint',
					],
				],
			]
		);

	}


	/* RETURN THE RELATIONSHIP CANDIDATES FEEDING THE AUTOCOMPLETE FIELDS */
	public static function get_event_relationship_candidates(WP_REST_Request $request): WP_REST_Response {
		$role             = sanitize_key((string) $request->get_param('role'));
		$event_type_slug  = sanitize_title((string) $request->get_param('event_type'));
		$current_event_id = absint($request->get_param('current_event_id'));

		/* Contained events are linked from the container side only by Reviewers, in the back-office */
		if ($role === 'contained' && !current_user_can('edit_others_tmv_events')) {
			return new WP_REST_Response([], 200);
		}

		/* Candidates are only served to a user who may actually edit the event being edited */
		if ($current_event_id > 0
			&& get_post_type($current_event_id) === TMV_EM_Event_Types::CPT
			&& !current_user_can('edit_post', $current_event_id)
		) {
			return new WP_REST_Response(
				[
					'code' => 'tmv_relationship_event_forbidden',
					'message' => __('You are not allowed to edit this event.', 'tmv-event-manager'),
				],
				403
			);
		}

		$search = sanitize_text_field((string) $request->get_param('search'));

		$candidates = TMV_EM_Event_Relationships::get_candidates($role, $event_type_slug, $current_event_id, get_current_user_id(), $search, 20);

		return new WP_REST_Response($candidates, 200);
	}


	/* RETURN PUBLISHED EVENTS AS FULLCALENDAR-COMPATIBLE JSON */
	public static function get_events(WP_REST_Request $request): WP_REST_Response {
		$range = self::get_requested_range($request);

		/* An empty or reversed range is refused, and never cached */
		if ($range['start'] >= $range['end']) {
			return new WP_REST_Response(
				[
					'code'    => 'tmv_invalid_range',
					'message' => __('The start of the range must precede its end.', 'tmv-event-manager'),
				],
				400
			);
		}

		/* Date range and active filters together identify the cached response */
		$cache_parameters = [
			'start'         => $range['start'],
			'end'           => $range['end'],
		] + self::get_filter_cache_parameters($request);

		$cache_key       = self::get_cache_key('events', $cache_parameters);
		$cached_response = get_transient($cache_key);

		if (is_array($cached_response)) {
			return rest_ensure_response($cached_response);
		}

		/* NOTE: calendar_visibility excludes contained events as top-level entries: they are exposed
		   through their container, and through their own public page */
		$query_args = [
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => self::MAX_CALENDAR_EVENTS,
			'fields'         => 'ids',
			'no_found_rows'  => true,

			'orderby' => [
				'start_before_range_end' => 'ASC',
			],

			/* An event is in range when it starts before the range ends and ends after it starts */
			'meta_query' => [
				'relation' => 'AND',

				'start_before_range_end' => [
					'key'     => TMV_EM_Event_Types::META_DATETIME_START,
					'value'   => $range['end'],
					'compare' => '<',
					'type'    => 'DATETIME',
				],

				'end_after_range_start' => [
					'key'     => TMV_EM_Event_Types::META_DATETIME_END,
					'value'   => $range['start'],
					'compare' => '>',
					'type'    => 'DATETIME',
				],

				'calendar_visibility' => [
					'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
					'compare' => 'NOT EXISTS',
				],
			],
		];

		$filtered_ids = self::resolve_filtered_event_ids($request);

		if ($filtered_ids['has_filters']) {
			/* An active filter matching nothing yields an empty response without querying */
			if ($filtered_ids['display'] === []) {
				$response_data = [
					'event_data'  => [],
					'occurrences' => [],
				];

				set_transient($cache_key, $response_data, self::CACHE_DURATION);

				return rest_ensure_response($response_data);
			}

			$query_args['post__in'] = $filtered_ids['display'];
		}

		$query = new WP_Query($query_args);

		if ($query->posts !== []) {
			_prime_post_caches($query->posts); /* One query for every event, instead of one per event */
		}

		/* NOTE: Two parallel structures: the event data are stored once per event, while the
		   occurrences are the entries FullCalendar actually renders and reference them by ID */
		$event_data  = [];
		$occurrences = [];

		foreach ($query->posts as $event_id) {
			$event_id = (int) $event_id;

			$data = self::prepare_event_data($event_id, [], false);

			if (empty($data)) {
				continue;
			}

			/* A container matched only through its contained events shows just those events */
			$allowed_contained_event_ids = ($filtered_ids['has_filters'] && !in_array($event_id, $filtered_ids['direct'], true))
				? $filtered_ids['direct']
				: [];

			$event_data[$event_id] = [
				'id'             => $data['id'],
				'title'          => $data['title'],
				'url'            => $data['url'],

				'event_types'    => $data['event_types'],
				'format'         => $data['format'],
				'research_areas' => $data['research_areas'],

				'speakers'       => $data['speakers'],
				'venue'          => $data['venue'],
			];

			$calendar_occurrences = self::prepare_calendar_occurrences($event_id, $range, $allowed_contained_event_ids);

			foreach ($calendar_occurrences as $occurrence) {
				$occurrences[] = $occurrence;
			}
		}

		$response_data = [
			'event_data'  => $event_data,
			'occurrences' => $occurrences,
		];

		set_transient($cache_key, $response_data, self::CACHE_DURATION);

		return rest_ensure_response($response_data);
	}


	/* RETURN THE CONTAINED EVENTS OVERLAPPING ONE CONTAINER OCCURRENCE */
	private static function filter_contained_events_for_occurrence(array $contained_events, string $container_start, string $container_end): array {
		$matching_events = [];

		foreach ($contained_events as $contained_event) {
			$matching_occurrences = [];

			/* Only the occurrences overlapping this container occurrence are kept */
			foreach ($contained_event['occurrences'] as $contained_occurrence) {
				if (TMV_EM_Event_Datetime::ranges_overlap(
					(string) $contained_occurrence['start'],
					(string) $contained_occurrence['end'],
					$container_start,
					$container_end
				)) {
					$matching_occurrences[] = $contained_occurrence;
				}
			}

			/* An event with no overlapping occurrence does not belong to this container occurrence */
			if ($matching_occurrences !== []) {
				$matching_events[] = self::serialize_contained_event($contained_event, $matching_occurrences);
			}
		}

		return $matching_events;
	}


	/* RETURN THE CALENDAR OCCURRENCES OF ONE EVENT, EACH WITH ITS OWN CONTAINED EVENTS */
	private static function prepare_calendar_occurrences(int $event_id, array $range, array $allowed_contained_event_ids = []): array {
		$is_container = TMV_EM_Event_Relationships::event_is_container($event_id);

		$contained_events = $is_container ? TMV_EM_Event_Data::get_published_contained_events($event_id) : [];

		/* Restrict the contained events to the ones the active filters matched */
		if ($contained_events !== [] && $allowed_contained_event_ids !== []) {
			$contained_events = array_values(array_filter(
				$contained_events,
				static function (array $contained_event) use ($allowed_contained_event_ids): bool {
					return in_array((int) $contained_event['id'], $allowed_contained_event_ids, true);
				}
			));
		}

		$calendar_occurrences = [];

		foreach (TMV_EM_Event_Datetime::get_event_occurrences($event_id) as $occurrence_index => $occurrence) {
			$start = (string) $occurrence['start'];
			$end   = (string) $occurrence['end'];

			/* Occurrences outside the requested window are not rendered */
			if (!TMV_EM_Event_Datetime::ranges_overlap($start, $end, $range['start'], $range['end'])) {
				continue;
			}

			$all_day = !$occurrence['has_time']; /* A date-only occurrence is rendered as an all-day entry */

			$calendar_occurrences[] = [
				'id'               => $event_id . '-occurrence-' . $occurrence_index, /* Unique per occurrence, as FullCalendar requires */
				'event_id'         => $event_id,
				'occurrence_index' => (int) $occurrence_index,
				'start'            => TMV_EM_Event_Datetime::for_calendar_start($start, $all_day),
				'end'              => TMV_EM_Event_Datetime::for_calendar_end($end, $all_day),
				'allDay'           => $all_day,
				'contained_events' => $contained_events === [] ? [] : self::filter_contained_events_for_occurrence($contained_events, $start, $end),
			];
		}

		return $calendar_occurrences;
	}


	/* RETURN THE MOMENT SEPARATING THE CALENDAR FROM THE ARCHIVE */
	private static function get_calendar_archive_boundary(): string {
		return self::get_range_boundary(-self::CALENDAR_PAST_DAYS);
	}


	/* RETURN A CALENDAR RANGE BOUNDARY AS A UTC MYSQL DATETIME */
	private static function get_range_boundary(int $day_offset): string {
		$boundary = (new DateTimeImmutable('today', wp_timezone()))->modify($day_offset . ' days'); /* Midnight, in the site timezone */

		return TMV_EM_Event_Datetime::local_to_utc_mysql($boundary->format('Y-m-d\TH:i'));
	}


	/* RETURN THE PUBLISHED EVENT IDS MATCHING ONE ALREADY BUILT TAXONOMY QUERY */
	private static function get_filter_match_ids(array $tax_query): array {
		if ($tax_query === []) {
			return [];
		}

		$event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => self::MAX_FILTER_MATCH_IDS,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'tax_query'      => $tax_query,
		]);

		return array_map('absint', $event_ids);
	}


	/* RESOLVE THE ACTIVE FILTERS INTO THE EVENT IDS THE PUBLIC VIEWS MAY DISPLAY */
	/* NOTE: "direct" holds the events the filters matched, "display" the ones actually shown: a
	   contained event is replaced by its container, which is where its information is exposed */
	private static function resolve_filtered_event_ids(WP_REST_Request $request): array {
		$tax_query = self::build_tax_query($request);

		if ($tax_query === []) {
			return [
				'has_filters' => false,
				'direct'      => [],
				'display'     => [],
			];
		}

		$direct_match_ids = self::get_filter_match_ids($tax_query);

		return [
			'has_filters' => true,
			'direct'      => $direct_match_ids,
			'display'     => self::get_archive_display_match_ids($direct_match_ids),
		];
	}


	/* RETURN THE VISIBLE ARCHIVE IDS MATCHING DIRECTLY OR THROUGH ONE OF THEIR CONTAINED EVENTS */
	private static function get_archive_display_match_ids(array $direct_match_ids): array {
		$display_match_ids = [];

		foreach ($direct_match_ids as $event_id) {
			$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);

			/* A contained event is displayed through its container, and only if that is published */
			if ($container_event_id > 0) {
				if (get_post_status($container_event_id) === 'publish') {
					$display_match_ids[] = $container_event_id;
				}

				continue;
			}

			$display_match_ids[] = $event_id;
		}

		return array_values(array_unique($display_match_ids)); /* Several contained events may share one container */
	}


	/* RETURN THE PAGINATED ARCHIVED EVENTS */
	public static function get_archive_events(WP_REST_Request $request): WP_REST_Response {
		$page     = max(1, absint($request->get_param('page')));
		$per_page = self::ARCHIVE_PER_PAGE; /* The requested value is ignored: a free page size would multiply the cached variants */

		/* Pagination and active filters together identify the cached response */
		$cache_parameters = [
			'page'     => $page,
			'per_page' => $per_page,
		] + self::get_filter_cache_parameters($request);

		$cache_key = self::get_cache_key('archive', $cache_parameters);

		$cached_response = get_transient($cache_key);

		if (is_array($cached_response)) {
			return new WP_REST_Response($cached_response, 200);
		}

		$filtered_ids = self::resolve_filtered_event_ids($request);

		$events      = [];
		$total       = 0;
		$total_pages = 0;

		/* An active filter matching nothing yields an empty page without querying */
		if (!$filtered_ids['has_filters'] || $filtered_ids['display'] !== []) {
			$cutoff = self::get_calendar_archive_boundary();

			/* Archived events ended before the cutoff and are not contained in another event */
			$query_args = [
				'post_type'      => TMV_EM_Event_Types::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => $per_page,
				'paged'          => $page,
				'fields'         => 'ids',

				/* Most recent archived occurrences first */
				'orderby' => [
					'archive_start' => 'DESC',
					'archive_end'   => 'DESC',
					'title'         => 'ASC',
				],

				'meta_query' => [
					'relation' => 'AND',

					'archive_start' => [
						'key'     => TMV_EM_Event_Types::META_DATETIME_START,
						'compare' => 'EXISTS',
						'type'    => 'DATETIME',
					],

					'archive_end' => [
						'key'     => TMV_EM_Event_Types::META_DATETIME_END,
						'value'   => $cutoff,
						'compare' => '<=',
						'type'    => 'DATETIME',
					],

					'archive_visibility' => [
						'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'compare' => 'NOT EXISTS',
					],
				],
			];

			if ($filtered_ids['has_filters']) {
				$query_args['post__in'] = $filtered_ids['display'];
			}

			$query = new WP_Query($query_args);

			if ($query->posts !== []) {
				_prime_post_caches($query->posts);
			}

			foreach ($query->posts as $event_id) {
				$event_id = (int) $event_id;

				/* A container matched only through its contained events shows just those events */
				$allowed_contained_event_ids = ($filtered_ids['has_filters'] && !in_array($event_id, $filtered_ids['direct'], true))
					? $filtered_ids['direct']
					: [];

				$data = self::prepare_event_data($event_id, $allowed_contained_event_ids);

				if ($data !== []) {
					$events[] = $data;
				}
			}

			$total       = (int) $query->found_posts;
			$total_pages = (int) $query->max_num_pages;
		}

		$response_data = [
			'events' => $events,

			'pagination' => [
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => $total,
				'total_pages' => $total_pages,
			],
		];

		/* Pages past the last one are answered, but never cached */
		if ($page <= max(1, $total_pages)) {
			set_transient($cache_key, $response_data, self::CACHE_DURATION);
		}

		return new WP_REST_Response($response_data, 200);
	}


	/* BUILD THE PUBLIC EVENT TAXONOMY QUERY FROM THE ACTIVE FILTERS */
	private static function build_tax_query(WP_REST_Request $request): array {
		$tax_query = [
			'relation' => 'AND', /* Filters on different taxonomies narrow each other */
		];

		foreach (self::TAXONOMY_FILTER_PARAMETERS as $parameter => $taxonomy) {
			$slugs = self::get_slug_list_parameter($request, $parameter);

			if (empty($slugs)) {
				continue;
			}

			/* Several values of the same taxonomy widen the result instead */
			$tax_query[] = [
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $slugs,
				'operator' => 'IN',
			];
		}

		return count($tax_query) > 1 ? $tax_query : []; /* Only the relation key means no active filter */
	}


	/* SERIALIZE ONE PUBLISHED CONTAINED EVENT FOR THE PUBLIC REST RESPONSES */
	/* NOTE: The occurrences are passed in rather than read from the event, because the calendar exposes
	   only those overlapping the current container occurrence, while the archive exposes them all */
	private static function serialize_contained_event(array $contained_event, array $occurrences): array {
		return [
			'id'          => (int) $contained_event['id'],
			'title'       => (string) $contained_event['title'],
			'url'         => (string) $contained_event['url'],
			'occurrences' => self::serialize_occurrences($occurrences),
			'event_types' => $contained_event['event_types'],
			'format'      => $contained_event['format'],
			'venue'       => self::serialize_venue($contained_event['venue']),
		];
	}


	/* RETURN THE PUBLISHED CONTAINED EVENTS FOR THE PUBLIC REST RESPONSE */
	private static function prepare_public_contained_events(int $container_event_id, array $allowed_contained_event_ids = []): array {
		$contained_events = [];

		foreach (TMV_EM_Event_Data::get_published_contained_events($container_event_id) as $contained_event) {
			/* An empty allow-list means no filter is active, and every contained event is exposed */
			if ($allowed_contained_event_ids !== [] && !in_array((int) $contained_event['id'], $allowed_contained_event_ids, true)) {
				continue;
			}

			$contained_events[] = self::serialize_contained_event($contained_event, $contained_event['occurrences']);
		}

		return $contained_events;
	}


	/* SERIALIZE EVENT OCCURRENCES FOR THE PUBLIC REST RESPONSES */
	private static function serialize_occurrences(array $occurrences): array {
		$serialized_occurrences = [];

		foreach ($occurrences as $occurrence) {
			if (!is_array($occurrence)) {
				continue;
			}

			$start = (string) ($occurrence['start'] ?? '');
			$end   = (string) ($occurrence['end'] ?? '');

			if ($start === '' || $end === '') {
				continue;
			}

			/* The two flags are recomputed only when they were not stored */
			$is_multi_day = array_key_exists('is_multi_day', $occurrence) ? (bool) $occurrence['is_multi_day'] : TMV_EM_Event_Datetime::is_multi_day($start, $end);
			$has_time     = array_key_exists('has_time', $occurrence) ? (bool) $occurrence['has_time'] : TMV_EM_Event_Datetime::has_time($start, $end);

			$all_day = !$has_time; /* "allDay" is the FullCalendar wording for a date-only occurrence */

			$serialized_occurrences[] = [
				'start'        => TMV_EM_Event_Datetime::for_calendar_start($start, $all_day),
				'end'          => TMV_EM_Event_Datetime::for_calendar_end($end, $all_day),
				'is_multi_day' => $is_multi_day,
				'has_time'     => $has_time,
				'allDay'       => $all_day,
			];
		}

		return $serialized_occurrences;
	}


	/* SERIALIZE THE NORMALIZED EVENT DATA FOR THE PUBLIC API */
	private static function prepare_event_data(int $event_id, array $allowed_contained_event_ids = [], bool $include_contained_events = true): array {
		$event = TMV_EM_Event_Data::get($event_id);

		if (empty($event)) {
			return [];
		}

		return [
			'id'    => $event['id'],
			'title' => $event['title'],
			'url'   => $event['url'],

			'occurrences' => self::serialize_occurrences($event['occurrences']),

			'event_types'    => $event['event_types'],
			'format'         => $event['format'],
			'research_areas' => $event['research_areas'],

			'speakers' => self::serialize_speakers($event['speakers']),
			'venue'    => self::serialize_venue($event['venue']),

			/* The calendar attaches the contained events to each occurrence instead, and opts out here */
			'event_relationships' => [
				'contained_events' => $include_contained_events
					? self::prepare_public_contained_events($event_id, $allowed_contained_event_ids)
					: [],
			],
		];
	}


	/* RESOLVE THE REQUESTED RANGE AND ENFORCE THE CALENDAR LIMITS */
	private static function get_requested_range(WP_REST_Request $request): array {
		$minimum_start = self::get_calendar_archive_boundary();
		$maximum_end   = self::get_range_boundary(self::CALENDAR_FUTURE_DAYS);

		$requested_start = $request->get_param('start');
		$requested_end   = $request->get_param('end');

		$start = is_string($requested_start) && trim($requested_start) !== ''
			? TMV_EM_Event_Datetime::iso_to_utc_mysql($requested_start)
			: '';

		$end = is_string($requested_end) && trim($requested_end) !== ''
			? TMV_EM_Event_Datetime::iso_to_utc_mysql($requested_end)
			: '';

		/* Snapped to whole months in the site timezone, so that the possible cache keys stay few */
		if ($start !== '') {
			$start = self::snap_to_month_boundary($start, false);
		}

		if ($end !== '') {
			$end = self::snap_to_month_boundary($end, true);
		}

		/* A missing or out-of-bounds request falls back to the allowed boundary */
		if ($start === '' || $start < $minimum_start) {
			$start = $minimum_start;
		}

		if ($end === '' || $end > $maximum_end) {
			$end = $maximum_end;
		}

		return [
			'start' => $start,
			'end'   => $end,
		];
	}

	
	/* MOVE A UTC MYSQL DATETIME TO THE START OF ITS MONTH, OR TO THE START OF THE NEXT ONE, IN THE SITE TIMEZONE */
	private static function snap_to_month_boundary(string $utc_mysql, bool $round_up): string {
		$utc      = new DateTimeZone('UTC');
		$datetime = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc_mysql, $utc);

		if (!$datetime instanceof DateTimeImmutable) {
			return $utc_mysql;
		}

		$local       = $datetime->setTimezone(wp_timezone());
		$month_start = $local->modify('first day of this month')->setTime(0, 0);

		/* The end of a range is rounded up, unless it already sits on a month boundary */
		if ($round_up && $month_start < $local) {
			$month_start = $month_start->modify('first day of next month');
		}

		return $month_start->setTimezone($utc)->format('Y-m-d H:i:s');
	}


	/* SANITIZE A COMMA-SEPARATED LIST OF TERM SLUGS, WITHIN THE LENGTH AND COUNT LIMITS */
	public static function sanitize_slug_list(mixed $value): string {
		if (!is_string($value) || strlen($value) > self::MAX_FILTER_PARAMETER_LENGTH) {
			return '';
		}

		$slugs = array_filter(
			array_map('sanitize_title', explode(',', $value)),
			static function (string $slug): bool {
				return $slug !== '';
			}
		);

		$slugs = array_slice(array_values(array_unique($slugs)), 0, self::MAX_FILTER_SLUGS);

		sort($slugs); /* The same filters in another order must produce the same cache key */

		return implode(',', $slugs);
	}


	/* RETURN A REST PARAMETER AS AN ARRAY OF EXISTING TERM SLUGS */
	/* NOTE: Unknown slugs are dropped, so that invented values can never create new cache entries */
	private static function get_slug_list_parameter(WP_REST_Request $request, string $parameter): array {
		$value    = self::sanitize_slug_list($request->get_param($parameter));
		$taxonomy = self::TAXONOMY_FILTER_PARAMETERS[$parameter] ?? '';

		if ($value === '' || $taxonomy === '') {
			return [];
		}

		$slugs          = explode(',', $value);
		$existing_slugs = get_terms([
			'taxonomy'   => $taxonomy,
			'slug'       => $slugs,
			'fields'     => 'slugs',
			'hide_empty' => false,
		]);

		if (is_wp_error($existing_slugs)) {
			return [];
		}

		return array_values(array_intersect($slugs, $existing_slugs)); /* Keeps the sorted order */
	}


	/* VALIDATE AN OPTIONAL DATETIME PARAMETER */
	public static function validate_datetime_parameter(mixed $value): bool {
		/* An absent parameter is legitimate: the range then falls back to its default boundaries */
		if ($value === null || $value === '') {
			return true;
		}

		/* Only the strict format FullCalendar sends is accepted, nothing looser */
		if (!is_string($value)
			|| strlen($value) > self::MAX_DATETIME_PARAMETER_LENGTH
			|| preg_match(self::RFC3339_PATTERN, $value) !== 1
		) {
			return false;
		}

		return TMV_EM_Event_Datetime::iso_to_utc_mysql($value) !== ''; /* Valid when it can be converted */
	}


	/* SERIALIZE THE SPEAKERS FOR THE PUBLIC API, KEEPING ONLY THE FIELDS MEANT TO BE PUBLIC */
	/* NOTE: An explicit list of allowed fields, rather than removing the private ones: a field added
	   to the speaker records in the future stays out of the API until it is listed here on purpose */
	private static function serialize_speakers(mixed $speakers): array {
		if (!is_array($speakers)) {
			return [];
		}

		$public_speakers = [];

		foreach ($speakers as $speaker) {
			if (!is_array($speaker)) {
				continue;
			}

			$public_speakers[] = [
				'first_name'  => (string) ($speaker['first_name'] ?? ''),
				'last_name'   => (string) ($speaker['last_name'] ?? ''),
				'affiliation' => (string) ($speaker['affiliation'] ?? ''),
				'website'     => (string) ($speaker['website'] ?? ''),
			];
		}

		return $public_speakers;
	}


	/* SERIALIZE THE VENUE FIELDS CONSUMED BY THE PUBLIC FRONT-END */
	/* NOTE: Dynamic views intentionally use the short institution label; the full
	   institution name is used only on the single-event page */
	private static function serialize_venue(array $venue): array {
		return [
			'name'     => (string) ($venue['name'] ?? ''),
			'building' => (string) ($venue['building'] ?? ''),
			'room'     => (string) ($venue['room'] ?? ''),
			'address'  => (string) ($venue['address'] ?? ''),
		];
	}
}
