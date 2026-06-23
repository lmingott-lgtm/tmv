<?php

if (!defined('ABSPATH')) {
	exit;
}

class TMV_EM_REST_API {

	/* Register hooks */
	public static function init() {
		add_action(
			'rest_api_init',
			[__CLASS__, 'register_routes']
		);
	}

	/* Register REST routes */
	public static function register_routes() {
		register_rest_route(
			'v1',
			'/events',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [
					__CLASS__,
					'get_events',
				],

				'permission_callback' => '__return_true',

				'args' => [
					'start' => [
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => [
							__CLASS__,
							'validate_datetime_parameter',
						],
					],
		
					'end' => [
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => [
							__CLASS__,
							'validate_datetime_parameter',
						],
					],

					'institution' => [
						'required'          => false,
						'sanitize_callback' => [
							__CLASS__,
							'sanitize_slug_list',
						],
					],

					'format' => [
						'required'          => false,
						'sanitize_callback' => [
							__CLASS__,
							'sanitize_slug_list',
						],
					],

					'research_area' => [
						'required'          => false,
						'sanitize_callback' => [
							__CLASS__,
							'sanitize_slug_list',
						],
					],

					'event_type' => [
						'required'          => false,
						'sanitize_callback' => [
							__CLASS__,
							'sanitize_slug_list',
						],
					],
				],
			]
		);

		register_rest_route(
			'v1',
			'/events/(?P<id>\d+)',
			[
				'methods' => WP_REST_Server::READABLE,

				'callback' => [
					__CLASS__,
					'get_single_event',
				],

				'permission_callback' => '__return_true',

				'args' => [
					'id' => [
						'required' => true,

						'sanitize_callback' => 'absint',

						'validate_callback' => static function (
							$param
						): bool {
							return absint($param) > 0;
						},
					],
				],
			]
		);
	}

	/* Return published events as FullCalendar-compatible JSON */
	public static function get_events($request) {
		$range = self::get_requested_range($request);

		$institution_slugs = self::get_slug_list_parameter(
			$request,
			'institution'
		);

		$format_slugs = self::get_slug_list_parameter(
			$request,
			'format'
		);

		$research_area_slugs = self::get_slug_list_parameter(
			$request,
			'research_area'
		);

		$event_type_slugs = self::get_slug_list_parameter(
			$request,
			'event_type'
		);
	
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
	
				/*
				 * The event must either:
				 * - end on/after the requested range starts; or
				 * - have no stored end and start on/after the range starts.
				 */
				[
					'relation' => 'OR',
	
					[
						'key'     => TMV_EM_Event_Types::META_DATETIME_END,
						'value'   => $range['start'],
						'compare' => '>=',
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
	
					/*
					 * Also covers events for which the end meta does not exist.
					 */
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
			],
		];

		$tax_query = [
			'relation' => 'AND',
		];
		
		if (!empty($institution_slugs)) {
			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_INSTITUTION,
				'field'    => 'slug',
				'terms'    => $institution_slugs,
				'operator' => 'IN',
			];
		}
		
		if (!empty($format_slugs)) {
			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_FORMAT,
				'field'    => 'slug',
				'terms'    => $format_slugs,
				'operator' => 'IN',
			];
		}

		if (!empty($research_area_slugs)) {
			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_RESEARCH_AREA,
				'field'    => 'slug',
				'terms'    => $research_area_slugs,
				'operator' => 'IN',
			];
		}

		if (!empty($event_type_slugs)) {
			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_RESEARCH_AREA,
				'field'    => 'slug',
				'terms'    => $event_type_slugs,
				'operator' => 'IN',
			];
		}
		
		if (count($tax_query) > 1) {
			$query_args['tax_query'] = $tax_query;
		}
		
		$query = new WP_Query($query_args);
	
		$events = [];
	
		foreach ($query->posts as $post) {
			$data = self::prepare_event_data(
				(int) $post->ID
			);
	
			if (empty($data)) {
				continue;
			}
	
			$events[] = [
				'id'     => $data['id'],
				'title'  => $data['title'],
				'start'  => $data['start'],
				'end'    => $data['end'],
				'allDay' => $data['allDay'],
				'url'    => $data['url'],
	
				'extendedProps' => [
					'slug' => $data['slug'],
	
					'institutions' => $data['institutions'],
	
					'event_types' => $data['event_types'],
	
					'format' => $data['format'],
	
					'research_areas' => $data['research_areas'],
	
					'speakers' => $data['speakers'],
	
					'organizers' => $data['organizers'],
	
					'venue' => $data['venue'],
	
					'online' => $data['online'],
	
					'contact_email' => $data['contact_email'],
	
					'notes' => $data['notes'],
				],
			];
		}
	
		return rest_ensure_response($events);
	}

	/* Return one published event as JSON */
	public static function get_single_event($request) {
		$event_id = absint($request['id']);
		$post     = get_post($event_id);

		if (
			!$post
			|| TMV_EM_Event_Types::CPT !== $post->post_type
		) {
			return new WP_Error(
				'tmv_event_not_found',
				__('Event not found.', 'tmv-event-manager'),
				[
					'status' => 404,
				]
			);
		}

		if ('publish' !== $post->post_status) {
			return new WP_Error(
				'tmv_event_not_public',
				__('Event not available.', 'tmv-event-manager'),
				[
					'status' => 404,
				]
			);
		}

		return rest_ensure_response(
			self::prepare_event_data($event_id)
		);
	}

	/* Serialize normalized event data for the public API */
	private static function prepare_event_data(
		int $event_id
	): array {
		$event = TMV_EM_Event_Data::get($event_id);

		if (empty($event)) {
			return [];
		}

		$start = $event['datetime']['start'];
		$end   = $event['datetime']['end'];

		$all_day = TMV_EM_Event_Datetime::is_all_day(
			$start,
			$end
		);

		return [
			'id'           => $event['id'],
			'slug'         => $event['slug'],
			'title'        => $event['title'],
			'url'          => $event['url'],
			'published_at' => $event['published_at'],
			'updated_at'   => $event['updated_at'],

			'start' => TMV_EM_Event_Datetime::for_calendar_start(
				$start,
				$all_day
			),

			'end' => TMV_EM_Event_Datetime::for_calendar_end(
				$end ?: $start,
				$all_day
			),

			'allDay' => $all_day,

			'abstract' => wp_kses_post(
				$event['abstract']
			),

			'institutions' => $event['institutions'],

			'event_types' => $event['event_types'],

			'format' => $event['format'],

			'research_areas' => $event['research_areas'],

			'speakers' => $event['speakers'],

			'organizers' => $event['organizers'],

			'venue' => self::serialize_venue(
				$event['venue']
			),

			'online' => [
				'platform' => $event['online']['platform'],
				'url'      => $event['online']['url'],

				'notes' => wp_kses_post(
					$event['online']['notes']
				),
			],

			'contact_email' => $event['contact_email'],

			'notes' => wp_kses_post(
				$event['notes']
			),
		];
	}

	/* Resolve the requested range or apply the default limits */
	private static function get_requested_range(
		WP_REST_Request $request
	): array {
		$today = new DateTimeImmutable(
			'today',
			wp_timezone()
		);
	
		$default_start = $today
			->modify('-180 days')
			->format('Y-m-d H:i:s');
	
		$default_end = $today
			->modify('+365 days')
			->format('Y-m-d H:i:s');
	
		$requested_start = $request->get_param('start');
		$requested_end   = $request->get_param('end');
	
		$start = TMV_EM_Event_Datetime::local_to_utc_mysql(
			is_string($requested_start) && trim($requested_start) !== ''
				? $requested_start
				: $default_start
		);
		
		$end = TMV_EM_Event_Datetime::local_to_utc_mysql(
			is_string($requested_end) && trim($requested_end) !== ''
				? $requested_end
				: $default_end
		);
	
		if ($end <= $start) {
			$start = TMV_EM_Event_Datetime::local_to_utc_mysql(
				$default_start
			);
	
			$end = TMV_EM_Event_Datetime::local_to_utc_mysql(
				$default_end
			);
		}
	
		return [
			'start' => $start,
			'end'   => $end,
		];
	}

	/* Sanitize a comma-separated list of term slugs */
	public static function sanitize_slug_list(
		mixed $value
	): string {
		if (!is_string($value)) {
			return '';
		}
	
		$slugs = array_filter(
			array_map(
				'sanitize_title',
				explode(',', $value)
			)
		);
	
		return implode(
			',',
			array_unique($slugs)
		);
	}
	
	/* Return a REST parameter as an array of term slugs */
	private static function get_slug_list_parameter(
		WP_REST_Request $request,
		string $parameter
	): array {
		$value = $request->get_param($parameter);
	
		if (!is_string($value) || trim($value) === '') {
			return [];
		}
	
		return array_values(
			array_filter(
				array_map(
					'sanitize_title',
					explode(',', $value)
				)
			)
		);
	}

	/* Validate an optional datetime parameter */
	public static function validate_datetime_parameter(
		mixed $value
	): bool {
		if ($value === null || $value === '') {
			return true;
		}
	
		if (!is_string($value)) {
			return false;
		}
	
		return TMV_EM_Event_Datetime::local_to_utc_mysql(
			$value
		) !== '';
	}

	/* Preserve the existing public venue response structure */
	private static function serialize_venue(
		array $venue
	): array {
		return [
			'slug'     => $venue['slug'],
			'name'     => $venue['name'],
			'building' => $venue['building'],
			'room'     => $venue['room'],
			'address'  => $venue['address'],
			'notes'    => $venue['notes'],
		];
	}
}
