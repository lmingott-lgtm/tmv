<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ===========================================================================================
   TMV EM REST API
----------------------------------------------------------------------------------------------
   Exposes REST endpoints used by calendar, archive, and container/contained event research
=========================================================================================== */

class TMV_EM_REST_API {

	private const CACHE_VERSION_OPTION = 'tmv_em_public_rest_cache_version';
	private const CACHE_DURATION = 15 * MINUTE_IN_SECONDS;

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
				'version'    => self::get_cache_version(),
				'endpoint'   => $endpoint,
				'parameters' => $parameters,
		]));
	}

	/* Register hooks */
	public static function init(): void {
		add_action('rest_api_init', [__CLASS__, 'register_routes']);
		add_action('save_post_' . TMV_EM_Event_Types::CPT, [__CLASS__, 'invalidate_public_cache']);
		add_action('trashed_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('untrashed_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('deleted_post', [__CLASS__, 'maybe_invalidate_public_cache']);
		add_action('set_object_terms', [__CLASS__, 'maybe_invalidate_taxonomy_cache'], 10, 6);
	}

	/* Invalidate the public REST cache when an event is trashed, restored, or permanently deleted */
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

				'args' => [
					'start' => [
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => [__CLASS__,'validate_datetime_parameter'],
					],
		
					'end' => [
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => [__CLASS__, 'validate_datetime_parameter'],
					],

					'institution' => [
						'required'          => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],

					'format' => [
						'required'          => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],

					'research_area' => [
						'required'          => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],

					'event_type' => [
						'required'          => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],
				],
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
		
				'args' => [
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
		
					'institution' => [
						'required' => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],
		
					'format' => [
						'required' => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],
		
					'research_area' => [
						'required' => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],
		
					'event_type' => [
						'required' => false,
						'sanitize_callback' => [__CLASS__, 'sanitize_slug_list'],
					],
				],
			]
		);

		/* Event-specific pages */
		register_rest_route(
			'v1',
			'/events/(?P<id>\d+)',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [__CLASS__, 'get_single_event'],

				'permission_callback' => '__return_true',

				'args' => [
					'id' => [
						'required' => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => static function ($param): bool {
							return absint($param) > 0;
						},
					],
				],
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

		$candidates = TMV_EM_Event_Relationships::get_candidates($role, $event_type_slug, $current_event_id, get_current_user_id(), $search);
		$candidates = TMV_EM_Event_Search::rank_candidates($candidates, $search, 20);

		return new WP_REST_Response($candidates, 200);
	}

	/* Return published events as FullCalendar-compatible JSON */
	public static function get_events(WP_REST_Request $request): WP_REST_Response {
		$range = self::get_requested_range($request);
		
		$cache_parameters = [
			'start' => $range['start'],
			'end'   => $range['end'],
			'event_type'	=> self::get_slug_list_parameter($request, 'event_type'),
			'institution'	=> self::get_slug_list_parameter($request, 'institution'),
			'format'		=> self::get_slug_list_parameter($request, 'format'),
			'research_area' => self::get_slug_list_parameter($request, 'research_area'),
		];
		
		$cache_key = self::get_cache_key('events', $cache_parameters);
		$cached_response = get_transient($cache_key);
		
		if (is_array($cached_response)) {
			return rest_ensure_response($cached_response);
		}
	
		$query_args = [
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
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
	
				[
					'relation' => 'OR',
	
					[
						'key'     => TMV_EM_Event_Types::META_DATETIME_END,
						'value'   => $range['start'],
						'compare' => '>',
						'type'    => 'DATETIME',
					],
	
					[
						'relation' => 'AND',
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_END,
							'value'   => '',
							'compare' => '=',
						],
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_START,
							'value'   => $range['start'],
							'compare' => '>=',
							'type'    => 'DATETIME',
						],
					],
	
					[
						'relation' => 'AND',
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_END,
							'compare' => 'NOT EXISTS',
						],
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_START,
							'value'   => $range['start'],
							'compare' => '>=',
							'type'    => 'DATETIME',
						],
					],
				],

				'calendar_visibility' => [
					'relation' => 'OR',

					[
						'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'compare' => 'NOT EXISTS',
					],

					[
						'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'value'   => '',
						'compare' => '=',
					],

					[
						'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'value'   => 0,
						'compare' => '=',
						'type'    => 'NUMERIC',
					],
				],
			],
		];

		$tax_query = self::build_tax_query($request);
		
		if (!empty($tax_query)) {
			$query_args['tax_query'] = $tax_query;
		}
		
		$query = new WP_Query($query_args);
	
		$event_data = [];
		$occurrences = [];
	
		foreach ($query->posts as $post) {
			$event_id = (int) $post->ID;
		
			$data = self::prepare_event_data($event_id);
		
			if (empty($data)) {
				continue;
			}
		
			$event_data[$event_id] = [
				'id'	=> $data['id'],
				'slug'	=> $data['slug'],
				'title'	=> $data['title'],
				'url'	=> $data['url'],
				
				'published_at'	=> $data['published_at'] ?? '',
				'updated_at'	=> $data['updated_at'] ?? '',

				'abstract' => $data['abstract'] ?? '',
		
				'institutions' => $data['institutions'],
				'event_types'  => $data['event_types'],
				
				'event_relationships' => [
					'container' => $data['event_relationships']['container'] ?? [],
				],
		
				'format'			=> $data['format'],
				'research_areas'	=> $data['research_areas'],
				
				'speakers'		=> $data['speakers'],
				'organizers'	=> $data['organizers'],
		
				'venue'		=> $data['venue'],
				'online'	=> $data['online'],
		
				'contact_email'	=> $data['contact_email'],
				'notes'			=> $data['notes'],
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

	/* Return contained events overlapping one container occurrence */
	private static function prepare_public_contained_events_for_occurrence(int $container_event_id, string $container_start, string $container_end): array {
	    $contained_event_ids = TMV_EM_Event_Relationships::get_contained_event_ids($container_event_id);
	    $contained_events = [];
	
	    foreach ($contained_event_ids as $contained_event_id) {
	        $contained_event_id = absint($contained_event_id);
	
	        if ($contained_event_id <= 0 || get_post_status($contained_event_id) !== 'publish') {
	            continue;
	        }
	
	        $contained_event = TMV_EM_Event_Data::get($contained_event_id);
	
	        if (empty($contained_event)) {
	            continue;
	        }
	
	        $matching_occurrences = [];
	
	        foreach ($contained_event['occurrences'] ?? [] as $contained_occurrence) {
	            $contained_start = (string) ($contained_occurrence['start'] ?? '');
	            $contained_end = (string) ($contained_occurrence['end'] ?? '');
	
	            if ($contained_start === '' || $contained_end === '') {
	                continue;
	            }
	
	            if (!TMV_EM_Event_Datetime::ranges_overlap($contained_start, $contained_end, $container_start, $container_end)) {
	                continue;
	            }
	
	            $matching_occurrences[] = $contained_occurrence;
	        }
	
	        if (empty($matching_occurrences)) {
	            continue;
	        }
	
	        $contained_events[] = [
	            'id'			=> (int) $contained_event['id'],
	            'title'			=> (string) ($contained_event['title'] ?? ''),
	            'url'			=> (string) ($contained_event['url'] ?? ''),
	            'occurrences'	=> self::serialize_occurrences($matching_occurrences),
	            'event_types'	=> $contained_event['event_types'] ?? [],
	            'format'		=> $contained_event['format'] ?? [],
	            'speakers'		=> $contained_event['speakers'] ?? [],
	            'venue'			=> self::serialize_venue($contained_event['venue'] ?? []),
	        ];
	    }
	
	    return $contained_events;
	}
	
	/* Return the calendar occurrences of one event */
	private static function prepare_calendar_occurrences(int $event_id, array $range): array {
		$event = TMV_EM_Event_Data::get($event_id);
	
		if (empty($event)) {
			return [];
		}
	
		$event_occurrences = $event['occurrences'] ?? [];
		$calendar_occurrences = [];
	
		foreach ($event_occurrences as $occurrence_index => $occurrence) {
			if (!is_array($occurrence)) {
				continue;
			}
	
			$start = (string) ($occurrence['start'] ?? '');
			$end = (string) ($occurrence['end'] ?? '');
	
			if ($start === '' || $end === '') {
				continue;
			}
	
			if (!TMV_EM_Event_Datetime::ranges_overlap($start, $end, $range['start'], $range['end'])) {
				continue;
			}
	
			$has_time = array_key_exists('has_time', $occurrence) ? (bool) $occurrence['has_time'] : TMV_EM_Event_Datetime::has_time($start, $end);
			$all_day = !$has_time;
	
			$contained_events = self::prepare_public_contained_events_for_occurrence($event_id, $start, $end);
	
			$calendar_occurrences[] = [
				'id'				=> $event_id . '-occurrence-' . $occurrence_index,
				'event_id'			=> $event_id,
				'occurrence_index'	=> (int) $occurrence_index,
				'start'				=> TMV_EM_Event_Datetime::for_calendar_start($start, $all_day),
				'end'				=> TMV_EM_Event_Datetime::for_calendar_end($end, $all_day),
				'allDay'			=> $all_day,
				'contained_events'	=> $contained_events,
			];
		}
	
		return $calendar_occurrences;
	}

	/* Return the archive cutoff as a UTC MySQL datetime */
	private static function get_archive_cutoff(): string {
		$today = new DateTimeImmutable('today', wp_timezone());
	
		return TMV_EM_Event_Datetime::local_to_utc_mysql(
			$today
				->modify('-180 days')
				->format('Y-m-d\TH:i')
		);
	}

	/* Check whether the archive request contains taxonomy filters */
	private static function archive_has_filters(WP_REST_Request $request): bool {
		foreach (['institution', 'format', 'research_area', 'event_type'] as $parameter) {
			if (!empty(self::get_slug_list_parameter($request, $parameter))) {
				return true;
			}
		}

		return false;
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
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => $tax_query,
		]);

		return array_values(array_unique(array_filter(array_map('absint', $event_ids))));
	}

	/* Return visible archive IDs matching directly or through one of their contained events */
	private static function get_archive_display_match_ids(WP_REST_Request $request): array {
		$direct_match_ids = self::get_archive_filter_match_ids($request);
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

		return array_values(array_unique(array_filter(array_map('absint', $display_match_ids))));
	}

	/* Return paginated archived events */
	public static function get_archive_events(WP_REST_Request $request): WP_REST_Response {
		$page = max(1, absint($request->get_param('page')));
		$per_page = min(100, max(1, absint($request->get_param('per_page'))));
		
		$cache_parameters = [
			'page'     => $page,
			'per_page' => $per_page,
			'event_type'	=> self::get_slug_list_parameter($request, 'event_type'),
			'institution'	=> self::get_slug_list_parameter($request, 'institution'),
			'format'		=> self::get_slug_list_parameter($request, 'format'),
			'research_area' => self::get_slug_list_parameter($request, 'research_area'),
		];
		
		$cache_key = self::get_cache_key('archive', $cache_parameters);
		
		$cached_response = get_transient($cache_key);
		
		if (is_array($cached_response)) {
			return new WP_REST_Response($cached_response, 200);
		}
	
		$cutoff = self::get_archive_cutoff();

		$has_filters = self::archive_has_filters($request);

		$display_match_ids = $has_filters ? self::get_archive_display_match_ids($request) : [];
	
		$query_args = [
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'fields'         => 'ids',
	
			'orderby' => [
				'archive_start' => 'DESC',
			],
	
			'meta_query' => [
				'relation' => 'AND',
	
				'archive_start' => [
					'key'     => TMV_EM_Event_Types::META_DATETIME_START,
					'compare' => 'EXISTS',
					'type'    => 'DATETIME',
				],
	
				[
					'relation' => 'OR',
	
					[
						'key'     => TMV_EM_Event_Types::META_DATETIME_END,
						'value'   => $cutoff,
						'compare' => '<',
						'type'    => 'DATETIME',
					],
	
					[
						'relation' => 'AND',
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_END,
							'value'   => '',
							'compare' => '=',
						],
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_START,
							'value'   => $cutoff,
							'compare' => '<',
							'type'    => 'DATETIME',
						],
					],
	
					[
						'relation' => 'AND',
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_END,
							'compare' => 'NOT EXISTS',
						],
	
						[
							'key'     => TMV_EM_Event_Types::META_DATETIME_START,
							'value'   => $cutoff,
							'compare' => '<',
							'type'    => 'DATETIME',
						],
					],
				],

				'archive_visibility' => [
					'relation' => 'OR',
				
					[
						'key'     =>
							TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'compare' => 'NOT EXISTS',
					],
				
					[
						'key'     =>
							TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'value'   => '',
						'compare' => '=',
					],
				
					[
						'key'     =>
							TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
						'value'   => 0,
						'compare' => '=',
						'type'    => 'NUMERIC',
					],
				],
			],
		];

		if ($has_filters) {
			if (empty($display_match_ids)) {
				return new WP_REST_Response(
					[
						'events' => [],

						'pagination' => [
							'page'        => $page,
							'per_page'    => $per_page,
							'total'       => 0,
							'total_pages' => 0,
						],
					],
					200
				);
			}

			$query_args['post__in'] = $display_match_ids;
		}
	
		$query = new WP_Query($query_args);
	
		$events = [];

		$direct_filter_match_ids = $has_filters ? self::get_archive_filter_match_ids($request) : [];
	
		foreach ($query->posts as $event_id) {
			$event_id = (int) $event_id;
			$allowed_contained_event_ids = [];
		
			if ($has_filters && !in_array($event_id, $direct_filter_match_ids, true)) {
				$allowed_contained_event_ids = $direct_filter_match_ids;
			}
		
			$data = self::prepare_event_data($event_id, $allowed_contained_event_ids);
		
			if (empty($data)) {
				continue;
			}
		
			$events[] = $data;
		}
	
		$response_data = [
			'events' => $events,
		
			'pagination' => [
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
			],
		];
		
		set_transient($cache_key, $response_data, self::CACHE_DURATION);
		
		return new WP_REST_Response($response_data, 200);
	}

	/* Build the public event taxonomy query */
	private static function build_tax_query(WP_REST_Request $request): array {
		$taxonomy_parameters = [
			'institution'	=> TMV_EM_Event_Types::TAX_INSTITUTION,
			'format'		=> TMV_EM_Event_Types::TAX_FORMAT,
			'research_area'	=> TMV_EM_Event_Types::TAX_RESEARCH_AREA,
			'event_type'	=> TMV_EM_Event_Types::TAX_EVENT_TYPE,
		];
	
		$tax_query = [
			'relation' => 'AND',
		];
	
		foreach ($taxonomy_parameters as $parameter => $taxonomy) {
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

	/* Check whether an event can be exposed publicly */
	private static function event_is_publicly_accessible(int $event_id): bool {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post
			|| $post->post_type !== TMV_EM_Event_Types::CPT
			|| $post->post_status !== 'publish'
		) {
			return false;
		}
	
		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);
	
		if ($container_event_id <= 0) {
			return true;
		}
	
		return get_post_status($container_event_id) === 'publish';
	}

	/* Return one publicly accessible event as JSON */
	public static function get_single_event(WP_REST_Request $request): WP_REST_Response|WP_Error {
		$event_id = absint($request->get_param('id'));
	
		if ($event_id <= 0 || !self::event_is_publicly_accessible($event_id)) {
			return new WP_Error(
				'tmv_event_not_public',
				__('Event not available.', 'tmv-event-manager'),
				[
					'status' => 404,
				]
			);
		}
	
		$data = self::prepare_event_data($event_id, [], true);
	
		if (empty($data)) {
			return new WP_Error(
				'tmv_event_not_found',
				__('Event not found.', 'tmv-event-manager'),
				[
					'status' => 404,
				]
			);
		}
	
		return rest_ensure_response($data);
	}

	/* Return published contained events for the public REST response */
	private static function prepare_public_contained_events(int $container_event_id, array $allowed_contained_event_ids = []): array {
		if ($container_event_id <= 0 || !TMV_EM_Event_Relationships::event_is_container($container_event_id)) {
			return [];
		}

		$contained_event_ids = TMV_EM_Event_Relationships::get_contained_event_ids($container_event_id);
		$contained_events = [];

		foreach ($contained_event_ids as $contained_event_id) {
			$contained_event_id = absint($contained_event_id);

			if ($contained_event_id <= 0 || get_post_status($contained_event_id) !== 'publish') {
				continue;
			}

			if (!empty($allowed_contained_event_ids) && !in_array($contained_event_id, $allowed_contained_event_ids, true)
			) {
				continue;
			}

			$contained_event = TMV_EM_Event_Data::get($contained_event_id);

			if (empty($contained_event)) {
				continue;
			}

			$occurrences = $contained_event['occurrences'] ?? [];
			$first_occurrence = $occurrences[0] ?? [];
			$sort_start = (string) ($first_occurrence['start'] ?? '');
			
			if ($sort_start === '') {
				continue;
			}

			$contained_events[] = [
				'id'			=> (int) $contained_event['id'],
				'title'			=> (string) ($contained_event['title'] ?? ''),
				'url'			=> (string) ($contained_event['url'] ?? ''),
				'occurrences'	=> self::serialize_occurrences($contained_event['occurrences'] ?? []),
				'_sort_start'	=> $sort_start,
				'event_types'	=> $contained_event['event_types'] ?? [],
				'format'		=> $contained_event['format'] ?? [],
				'speakers'		=> $contained_event['speakers'] ?? [],
				'venue'			=> self::serialize_venue($contained_event['venue'] ?? []),
			];
		}

		usort(
			$contained_events,
			static function (array $first_event, array $second_event): int {
				$start_comparison = strcmp((string) ($first_event['_sort_start'] ?? ''), (string) ( $second_event['_sort_start'] ?? ''));

				if ($start_comparison !== 0) {
					return $start_comparison;
				}

				return strcasecmp((string) ($first_event['title'] ?? ''), (string) ($second_event['title'] ?? ''));
			}
		);

		foreach ($contained_events as &$contained_event) {
			unset($contained_event['_sort_start']);
		}
		
		unset($contained_event);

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
	private static function prepare_event_data(int $event_id, array $allowed_contained_event_ids = [], bool $check_public_access = false): array {
		if ($check_public_access && !self::event_is_publicly_accessible($event_id)) {
			return [];
		}
		
		$event = TMV_EM_Event_Data::get($event_id);

		if (empty($event)) {
			return [];
		}

		$start = $event['datetime']['start'];
		$end   = $event['datetime']['end'];

		$all_day = TMV_EM_Event_Datetime::is_all_day($start, $end);

		return [
			'id'           => $event['id'],
			'slug'         => $event['slug'],
			'title'        => $event['title'],
			'url'          => $event['url'],
			'published_at' => $event['published_at'],
			'updated_at'   => $event['updated_at'],

			'occurrences'  => self::serialize_occurrences($event['occurrences'] ?? []),
			'abstract'	   => wp_kses_post($event['abstract']),
			'institutions' => $event['institutions'],
			'event_types'  => $event['event_types'],

			'event_relationships' => [

				'container' => (
					!empty($event['event_relationships']['container']['id'])
					&& get_post_status(absint($event['event_relationships']['container']['id'])) === 'publish'
				) ? $event['event_relationships']['container'] : [],
			
				'contained_events' => self::prepare_public_contained_events($event_id, $allowed_contained_event_ids),
			],

			'format' 		 => $event['format'],
			'research_areas' => $event['research_areas'],
			
			'speakers'		 => $event['speakers'],
			'organizers'	 => $event['organizers'],

			'venue'			 => self::serialize_venue($event['venue']),
			'online' 		 => [
				'platform' => $event['online']['platform'],
				'url'      => $event['online']['url'],
				'notes' => wp_kses_post($event['online']['notes']),
			],

			'contact_email' => $event['contact_email'],
			'notes' => wp_kses_post($event['notes']),
		];
	}

	/* Resolve the requested range and enforce calendar limits */
	private static function get_requested_range(WP_REST_Request $request): array {
		$today = new DateTimeImmutable('today', wp_timezone());
	
		$minimum_start_local = $today
			->modify('-180 days')
			->format('Y-m-d\TH:i');
	
		$maximum_end_local = $today
			->modify('+365 days')
			->format('Y-m-d\TH:i');
	
		$minimum_start = TMV_EM_Event_Datetime::local_to_utc_mysql($minimum_start_local);
		$maximum_end = TMV_EM_Event_Datetime::local_to_utc_mysql($maximum_end_local);
	
		$requested_start = $request->get_param('start');
		$requested_end   = $request->get_param('end');
	
		$start = TMV_EM_Event_Datetime::local_to_utc_mysql(
			is_string($requested_start)
			&& trim($requested_start) !== '' ? $requested_start : $minimum_start_local
		);
	
		$end = TMV_EM_Event_Datetime::local_to_utc_mysql(
			is_string($requested_end)
			&& trim($requested_end) !== '' ? $requested_end : $maximum_end_local
		);
	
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
	
		$slugs = array_filter(array_map('sanitize_title', explode(',', $value)));
	
		return implode(',', array_unique($slugs));
	}
	
	/* Return a REST parameter as an array of term slugs */
	private static function get_slug_list_parameter(WP_REST_Request $request, string $parameter): array {
		$value = $request->get_param($parameter);
	
		if (!is_string($value) || trim($value) === '') {
			return [];
		}
	
		return array_values(array_filter(array_map('sanitize_title', explode(',', $value))));
	}

	/* Validate an optional datetime parameter */
	public static function validate_datetime_parameter(mixed $value): bool {
		if ($value === null || $value === '') {
			return true;
		}
	
		if (!is_string($value)) {
			return false;
		}
	
		return TMV_EM_Event_Datetime::local_to_utc_mysql($value) !== '';
	}

	/* Preserve the existing public venue response structure */
	private static function serialize_venue(array $venue): array {
		return [
			'slug'		=> (string) ($venue['slug'] ?? ''),
			'name'		=> (string) ($venue['name'] ?? ''),
			'full_name' => (string) ($venue['full_name'] ?? ''),
			'building'	=> (string) ($venue['building'] ?? ''),
			'room'		=> (string) ($venue['room'] ?? ''),
			'address'	=> (string) ($venue['address'] ?? ''),
			'notes'		=> (string) ($venue['notes'] ?? ''),
		];
	}
}
