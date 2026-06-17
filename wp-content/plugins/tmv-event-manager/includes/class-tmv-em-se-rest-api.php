<?php

if (!defined('ABSPATH')) {
	exit;
}

class TMV_EM_SE_REST_API {

	/* Register hooks */
	public static function init() {
		add_action('rest_api_init', array(__CLASS__, 'register_routes'));
	}

	/* Register REST routes */
	public static function register_routes() {
		register_rest_route(
			'v1',
			'/events/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array(__CLASS__, 'get_single_event'),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ($param) {
							return absint($param) > 0;
						},
					),
				),
			)
		);
	}

	/* Return one published event as JSON */
	public static function get_single_event($request) {
		$event_id = absint($request['id']);

		$post = get_post($event_id);

		if (!$post || 'tmv_event' !== $post->post_type) {
			return new WP_Error(
				'tmv_event_not_found',
				__('Event not found.', 'tmv-event-manager'),
				array('status' => 404)
			);
		}

		if ('publish' !== $post->post_status) {
			return new WP_Error(
				'tmv_event_not_public',
				__('Event not available.', 'tmv-event-manager'),
				array('status' => 404)
			);
		}

		$data = self::prepare_event_data($post);

		return rest_ensure_response($data);
	}

	/* Prepare public event data */
	private static function prepare_event_data($post) {
		$event_id = $post->ID;

		$start = self::get_meta($event_id, 'tmv_datetime_start');
		$end   = self::get_meta($event_id, 'tmv_datetime_end');

		$abstract = self::get_meta($event_id, 'tmv_abstract');

		if ('' === $abstract) {
			$abstract = $post->post_content;
		}

		return array(
			'id'          => $event_id,
			'slug'        => $post->post_name,
			'title'       => get_the_title($event_id),
			'url'         => get_permalink($event_id),

			'published_at' => get_post_time('c', true, $event_id),
			'updated_at'  => get_post_modified_time('c', true, $event_id),

			'start'       => self::format_datetime($start),
			'end'         => self::format_datetime($end),
			'allDay'      => self::is_all_day_event($start, $end),

			'abstract' => wp_kses_post($abstract),

			'institutions'   => self::get_terms_data($event_id, 'tmv_institution'),
			'event_types'    => self::get_terms_data($event_id, 'tmv_event_type'),
			'format'         => self::get_terms_data($event_id, 'tmv_format'),
			'research_areas' => self::get_terms_data($event_id, 'tmv_research_area'),

			'speakers'   => self::get_people($event_id, 'tmv_speakers'),
			'organizers' => self::get_people($event_id, 'tmv_organizers'),

			'venue'      => self::get_venue_data($event_id),
			'online'     => self::get_online_data($event_id),

            'contact_email' => sanitize_email(self::get_meta($event_id, 'tmv_contact_email')),
            'notes'         => wp_kses_post(self::get_meta($event_id, 'tmv_notes')),
		);
	}

	/* Get scalar post meta */
	private static function get_meta($post_id, $key) {
		$value = get_post_meta($post_id, $key, true);

		if (is_array($value) || is_object($value)) {
			return '';
		}

		return trim((string) $value);
	}

	/* Return taxonomy terms in public format */
	private static function get_terms_data($post_id, $taxonomy) {
		$terms = get_the_terms($post_id, $taxonomy);

		if (empty($terms) || is_wp_error($terms)) {
			return array();
		}

		return array_values(array_map(
			function ($term) {
				return array(
					'id'   => (int) $term->term_id,
					'name' => $term->name,
					'slug' => $term->slug,
				);
			},
			$terms
		));
	}

	/* Return speakers or organizers */
	private static function get_people($post_id, $key) {
		$people = get_post_meta($post_id, $key, true);

		if (!is_array($people)) {
			return array();
		}

		$people = array_filter($people, array(__CLASS__, 'is_not_empty_person'));

		return array_values(array_map(
			function ($person) {
				return array(
					'first_name'  => self::get_array_value($person, 'first_name'),
					'last_name'   => self::get_array_value($person, 'last_name'),
					'affiliation' => self::get_array_value($person, 'affiliation'),
					'email'       => sanitize_email(self::get_array_value($person, 'email')),
					'website'     => esc_url_raw(self::get_array_value($person, 'website')),
				);
			},
			$people
		));
	}

	/* Check whether a person row contains relevant data */
	private static function is_not_empty_person($person) {
		if (!is_array($person)) {
			return false;
		}

		$first_name  = self::get_array_value($person, 'first_name');
		$last_name   = self::get_array_value($person, 'last_name');

		return '' !== $first_name || '' !== $last_name;
	}

	/* Return venue data */
	private static function get_venue_data($post_id) {
		return array(
			'name'     => self::get_meta($post_id, 'tmv_venue_name'),
			'building' => self::get_meta($post_id, 'tmv_venue_building'),
			'room'     => self::get_meta($post_id, 'tmv_venue_room'),
			'address'  => self::get_meta($post_id, 'tmv_venue_address'),
			'url'      => esc_url_raw(self::get_meta($post_id, 'tmv_venue_url')),
		);
	}

	/* Return online access data */
	private static function get_online_data($post_id) {
		return array(
			'platform' => self::get_meta($post_id, 'tmv_online_platform'),
			'url'      => esc_url_raw(self::get_meta($post_id, 'tmv_online_url')),
			'notes'    => wp_kses_post(self::get_meta($post_id, 'tmv_online_notes')),
		);
	}

	/* Format datetime as ISO 8601, when possible */
	private static function format_datetime($value) {
		if ('' === $value) {
			return null;
		}

		$timestamp = strtotime($value);

		if (!$timestamp) {
			return $value;
		}

		return wp_date('c', $timestamp);
	}

	/* Detect all-day events */
	private static function is_all_day_event($start, $end) {
		$combined = trim($start . ' ' . $end);

		if ('' === $combined) {
			return false;
		}

		return !preg_match('/\d{1,2}:\d{2}/', $combined);
	}

	/* Safely read array value */
	private static function get_array_value($array, $key) {
		if (!is_array($array) || !isset($array[$key])) {
			return '';
		}

		return trim((string) $array[$key]);
	}
}
