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
		$query = new WP_Query([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,

			'meta_key' => TMV_EM_Event_Types::META_DATETIME_START,

			'orderby' => 'meta_value',
			'order'   => 'ASC',

			'meta_query' => [
				[
					'key' => TMV_EM_Event_Types::META_DATETIME_START,

					'value' => '',

					'compare' => '!=',
				],
			],
		]);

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

					'event_types' => $data['event_types'],

					'format' => $data['format'],

					'research_areas' => $data['research_areas'],

					'speakers' => $data['speakers'],

					'venue' => $data['venue'],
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
			|| 'tmv_event' !== $post->post_type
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
