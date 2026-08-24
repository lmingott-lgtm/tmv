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

	private const CACHE_VERSION_OPTION = 'tmv_em_public_rest_cache_version';
	private const CACHE_DURATION = 15 * MINUTE_IN_SECONDS;

	/* Upper bound on the IDs collected to narrow a filtered query */
	private const MAX_FILTER_MATCH_IDS = 2000;

	/* Upper bound on the events returned in one calendar window */
	private const MAX_CALENDAR_EVENTS = 1000;

	/* Days before and after today covered by the public calendar; older events go to the archive */
	private const CALENDAR_PAST_DAYS = 180;
	private const CALENDAR_FUTURE_DAYS = 365;
	
	/* Public filter parameter => taxonomy it queries */
	private const TAXONOMY_FILTER_PARAMETERS = [
		'institution'   => TMV_EM_Event_Types::TAX_INSTITUTION,
		'format'        => TMV_EM_Event_Types::TAX_FORMAT,
		'research_area' => TMV_EM_Event_Types::TAX_RESEARCH_AREA,
		'event_type'    => TMV_EM_Event_Types::TAX_EVENT_TYPE,
	];

	/* Invalidate every cached public REST response */
	public static function invalidate_public_cache(): void {
		update_option(self::CACHE_VERSION_OPTION, self::get_cache_version() + 1, false);
	}

	/* Return the current public REST cache version */
	private static function get_cache_version(): int {
		return max(1, absint(get_option(self::CACHE_VERSION_OPTION, 1)));
	}

	/* Build a deterministic REST cache key */
	private static function get_cache_key(string $endpoint, array $parameters): string {
		ksort($parameters);
	
		return 'tmv_em_rest_' . md5(wp_json_encode([
				'plugin'     => TMV_EM_VERSION,
				'version'    => self::get_cache_version(),
				'endpoint'   => $endpoint,
				'parameters' => $parameters,
		]));
	}

	/* Return the active taxonomy filters, for use as cache key components */
	private static function get_filter_cache_parameters(WP_REST_Request $request): array {
		$parameters = [];

		foreach (array_keys(self::TAXONOMY_FILTER_PARAMETERS) as $parameter) {
			$parameters[$parameter] = self::get_slug_list_parameter($request, $parameter);
		}

		return $parameters;
	}

	/* Register hooks */
	public static function init(): void {
		add_action('rest_api_init', [__CLASS__, 'register_routes']);
		add_action('save_post_' . TMV_EM_Event_Types::CPT, [__CLASS__, 'invalidate_public_cache'], 99);
		add_action('trashed_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('untrashed_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('before_delete_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('set_object_terms', [__CLASS__, 'maybe_invalidate_taxonomy_cache'], 10, 6);
	}

	/* Invalidate the public REST cache when an event is trashed, restored, or about to be deleted */
	public static function maybe_invalidate_public_cache(int $post_id): void {
		if (get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
		self::invalidate_public_cache();
	}

	/* Invalidate the public REST cache when the public taxonomy assignments of an event change */
	public static function maybe_invalidate_taxonomy_cache(int $object_id, array|string $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids): void {
		if (get_post_type($object_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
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

	/* Return the shared taxonomy filter arguments used by the public routes */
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

	/* Register REST routes */
	public static function register_routes(): void {

		/* Event Calendar */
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

		/* Event Archive */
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
		
		/* Event relationship autocomplete */
		register_rest_route(
			'v1',
			'/event-relationship-candidates',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [__CLASS__, 'get_event_relationship_candidates'],

				'permission_callback' => static function (): bool {
					return current_user_can('edit_posts');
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


	/* Return relationship candidates for autocomplete */
	public static function get_event_relationship_candidates(WP_REST_Request $request): WP_REST_Response {
		$role = sanitize_key((string) $request->get_param('role'));
		$event_type_slug = sanitize_title((string) $request->get_param('event_type'));
		$current_event_id = absint($request->get_param('current_event_id'));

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

	/* Return published events as FullCalendar-compatible JSON */
	public static function get_events(WP_REST_Request $request): WP_REST_Response {
		$range = self::get_requested_range($request);
		
		$cache_parameters = [
			'start'         => $range['start'],
			'end'           => $range['end'],
		] + self::get_filter_cache_parameters($request);
		
		$cache_key = self::get_cache_key('events', $cache_parameters);
		$cached_response = get_transient($cache_key);
		
		if (is_array($cached_response)) {
			return rest_ensure_response($cached_response);
		}
	
		$query_args = [
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => self::MAX_CALENDAR_EVENTS,
			'fields'         => 'ids',
			'no_found_rows'  => true,
	
			'orderby' => [
				'start_before_range_end' => 'ASC',
			],
			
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
			_prime_post_caches($query->posts);
		}
		
		$event_data = [];
		$occurrences = [];
		
		foreach ($query->posts as $event_id) {
			$event_id = (int) $event_id;
		
			$data = self::prepare_event_data($event_id, [], false);
		
			if (empty($data)) {
				continue;
			}
		
			$event_data[$event_id] = [
				'id'             => $data['id'],
				'title'          => $data['title'],
				'url'            => $data['url'],

				'event_types'    => $data['event_types'],
				'format'         => $data['format'],
				'research_areas' => $data['research_areas'],

				'speakers'       => $data['speakers'],
				'venue'	         => $data['venue'],
			];
		
			$calendar_occurrences = self::prepare_calendar_occurrences($event_id, $range);
		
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

	/* Load the published contained events of one container, ready to be filtered per occurrence */
	private static function load_published_contained_events(int $container_event_id): array {
		$contained_events = [];

		foreach (TMV_EM_Event_Relationships::get_published_contained_event_ids($container_event_id) as $contained_event_id) {
			$contained_event = TMV_EM_Event_Data::get($contained_event_id);

			if ($contained_event !== []) {
				$contained_events[] = $contained_event;
			}
		}

		return $contained_events;
	}

	/* Return the contained events overlapping one container occurrence */
	private static function filter_contained_events_for_occurrence(array $contained_events, string $container_start, string $container_end): array {
		$matching_events = [];

		foreach ($contained_events as $contained_event) {
			$matching_occurrences = [];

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

			if ($matching_occurrences !== []) {
				$matching_events[] = self::serialize_contained_event($contained_event, $matching_occurrences);
			}
		}

		return $matching_events;
	}
	
	/* Return the calendar occurrences of one event */
	private static function prepare_calendar_occurrences(int $event_id, array $range): array {
		$is_container = TMV_EM_Event_Relationships::event_is_container($event_id);

		$contained_events = $is_container ? self::load_published_contained_events($event_id) : [];

		$calendar_occurrences = [];

		foreach (TMV_EM_Event_Datetime::get_event_occurrences($event_id) as $occurrence_index => $occurrence) {
			$start = (string) $occurrence['start'];
			$end = (string) $occurrence['end'];

			if (!TMV_EM_Event_Datetime::ranges_overlap($start, $end, $range['start'], $range['end'])) {
				continue;
			}

			$all_day = !$occurrence['has_time'];

			$calendar_occurrences[] = [
				'id'				=> $event_id . '-occurrence-' . $occurrence_index,
				'event_id'			=> $event_id,
				'occurrence_index'	=> (int) $occurrence_index,
				'start'				=> TMV_EM_Event_Datetime::for_calendar_start($start, $all_day),
				'end'				=> TMV_EM_Event_Datetime::for_calendar_end($end, $all_day),
				'allDay'			=> $all_day,
				'contained_events'	=> $contained_events === [] ? [] : self::filter_contained_events_for_occurrence($contained_events, $start, $end),
			];
		}

		return $calendar_occurrences;
	}

	/* Return the moment separating the calendar from the archive */
	private static function get_calendar_archive_boundary(): string {
		return self::get_range_boundary(-self::CALENDAR_PAST_DAYS);
	}

	/* Return a calendar range boundary as a UTC MySQL datetime */
	private static function get_range_boundary(int $day_offset): string {
		$boundary = (new DateTimeImmutable('today', wp_timezone()))->modify($day_offset . ' days');

		return TMV_EM_Event_Datetime::local_to_utc_mysql($boundary->format('Y-m-d\TH:i'));
	}

	/* Return published event IDs matching the archive taxonomy filters */
	private static function get_archive_filter_match_ids(WP_REST_Request $request): array {
		$tax_query = self::build_tax_query($request);

		if (empty($tax_query)) {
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

	/* Resolve the active filters into the event IDs the public views may display */
	private static function resolve_filtered_event_ids(WP_REST_Request $request): array {
		if (self::build_tax_query($request) === []) {
			return [
				'has_filters' => false,
				'direct'      => [],
				'display'     => [],
			];
		}

		$direct_match_ids = self::get_archive_filter_match_ids($request);

		return [
			'has_filters' => true,
			'direct'      => $direct_match_ids,
			'display'     => self::get_archive_display_match_ids($direct_match_ids),
		];
	}

	/* Return visible archive IDs matching directly or through one of their contained events */
	private static function get_archive_display_match_ids(array $direct_match_ids): array {
		$display_match_ids = [];

		foreach ($direct_match_ids as $event_id) {
			$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);

			if ($container_event_id > 0) {
				if (get_post_status($container_event_id) === 'publish') {
					$display_match_ids[] = $container_event_id;
				}

				continue;
			}

			$display_match_ids[] = $event_id;
		}

		return array_values(array_unique($display_match_ids));
	}

	/* Return paginated archived events */
	public static function get_archive_events(WP_REST_Request $request): WP_REST_Response {
		$page = max(1, absint($request->get_param('page')));
		$per_page = min(100, max(1, absint($request->get_param('per_page'))));
		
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

		$events = [];
		$total = 0;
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

			$total = (int) $query->found_posts;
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

		set_transient($cache_key, $response_data, self::CACHE_DURATION);

		return new WP_REST_Response($response_data, 200);
	}

	/* Build the public event taxonomy query */
	private static function build_tax_query(WP_REST_Request $request): array {
		$tax_query = [
			'relation' => 'AND',
		];
	
		foreach (self::TAXONOMY_FILTER_PARAMETERS as $parameter => $taxonomy) {
			$slugs = self::get_slug_list_parameter($request, $parameter);
	
			if (empty($slugs)) {
				continue;
			}
	
			$tax_query[] = [
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $slugs,
				'operator' => 'IN',
			];
		}
	
		return count($tax_query) > 1 ? $tax_query : [];
	}

	/* Serialize one published contained event for the public REST responses */
	/* NOTE: The occurrences are passed in rather than read from the event, because the calendar exposes
	   only those overlapping the current container occurrence, while the archive exposes them all */
	private static function serialize_contained_event(array $contained_event, array $occurrences): array {
		return [
			'id'			=> (int) $contained_event['id'],
			'title'			=> (string) $contained_event['title'],
			'url'			=> (string) $contained_event['url'],
			'occurrences'	=> self::serialize_occurrences($occurrences),
			'event_types'	=> $contained_event['event_types'],
			'format'		=> $contained_event['format'],
			'venue'			=> self::serialize_venue($contained_event['venue']),
		];
	}

	/* Return published contained events for the public REST response */
	private static function prepare_public_contained_events(int $container_event_id, array $allowed_contained_event_ids = []): array {
		$contained_events = [];

		foreach (TMV_EM_Event_Relationships::get_published_contained_event_ids($container_event_id) as $contained_event_id) {
			if ($allowed_contained_event_ids !== [] && !in_array($contained_event_id, $allowed_contained_event_ids, true)) {
				continue;
			}

			$contained_event = TMV_EM_Event_Data::get($contained_event_id);

			if ($contained_event === []) {
				continue;
			}

			$contained_events[] = self::serialize_contained_event($contained_event, $contained_event['occurrences']);
		}

		return $contained_events;
	}

	/* Serialize event occurrences for public REST responses */
	private static function serialize_occurrences(array $occurrences): array {
		$serialized_occurrences = [];
	
		foreach ($occurrences as $occurrence_index => $occurrence) {
			if (!is_array($occurrence)) {
				continue;
			}
	
			$start = (string) ($occurrence['start'] ?? '');
			$end = (string) ($occurrence['end'] ?? '');
	
			if ($start === '' || $end === '') {
				continue;
			}
	
			$is_multi_day = array_key_exists('is_multi_day', $occurrence) ? (bool) $occurrence['is_multi_day'] : TMV_EM_Event_Datetime::is_multi_day($start, $end);
			$has_time	  = array_key_exists('has_time', $occurrence) ? (bool) $occurrence['has_time'] : TMV_EM_Event_Datetime::has_time($start, $end);
			
			$all_day = !$has_time;
			
			$serialized_occurrences[] = [
				'index'        => (int) $occurrence_index,
				'start'        => TMV_EM_Event_Datetime::for_calendar_start($start, $all_day),
				'end'          => TMV_EM_Event_Datetime::for_calendar_end($end, $all_day),
				'is_multi_day' => $is_multi_day,
				'has_time'     => $has_time,
				'allDay'       => $all_day,
			];
		}
	
		return $serialized_occurrences;
	}

	/* Serialize normalized event data for the public API */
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

			'event_types'		=> $event['event_types'],
			'format'			=> $event['format'],
			'research_areas'	=> $event['research_areas'],

			'speakers'	=> $event['speakers'],
			'venue'		=> self::serialize_venue($event['venue']),

			'event_relationships' => [
				'contained_events' => $include_contained_events
					? self::prepare_public_contained_events($event_id, $allowed_contained_event_ids)
					: [],
			],
		];
	}

	/* Resolve the requested range and enforce calendar limits */
	private static function get_requested_range(WP_REST_Request $request): array {
		$minimum_start = self::get_calendar_archive_boundary();
		$maximum_end = self::get_range_boundary(self::CALENDAR_FUTURE_DAYS);

		$requested_start = $request->get_param('start');
		$requested_end = $request->get_param('end');

		$start = is_string($requested_start) && trim($requested_start) !== ''
			? TMV_EM_Event_Datetime::iso_to_utc_mysql($requested_start)
			: '';

		$end = is_string($requested_end) && trim($requested_end) !== ''
			? TMV_EM_Event_Datetime::iso_to_utc_mysql($requested_end)
			: '';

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

	/* Sanitize a comma-separated list of term slugs */
	public static function sanitize_slug_list(mixed $value): string {
		if (!is_string($value)) {
			return '';
		}

		$slugs = array_filter(
			array_map('sanitize_title', explode(',', $value)),
			static function (string $slug): bool {
				return $slug !== '';
			}
		);

		return implode(',', array_unique($slugs));
	}
	
	/* Return a REST parameter as an array of term slugs */
	private static function get_slug_list_parameter(WP_REST_Request $request, string $parameter): array {
		$value = self::sanitize_slug_list($request->get_param($parameter));

		return $value === '' ? [] : explode(',', $value);
	}

	/* Validate an optional datetime parameter */
	public static function validate_datetime_parameter(mixed $value): bool {
		if ($value === null || $value === '') {
			return true;
		}
	
		if (!is_string($value)) {
			return false;
		}
	
		return TMV_EM_Event_Datetime::iso_to_utc_mysql($value) !== '';
	}

	/* Serialize the venue fields consumed by the public front-end */
	/* NOTE: Dynamic views intentionally use the short institution label; the full
	   institution name is used only on the single-event page */
	private static function serialize_venue(array $venue): array {
		return [
			'name'		=> (string) ($venue['name'] ?? ''),
			'building'	=> (string) ($venue['building'] ?? ''),
			'room'		=> (string) ($venue['room'] ?? ''),
			'address'	=> (string) ($venue['address'] ?? ''),
		];
	}
}
