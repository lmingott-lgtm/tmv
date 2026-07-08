<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Event_Data {

	private const PERSON_FIELDS = [
		'first_name',
		'last_name',
		'affiliation',
		'email',
		'website',
	];

	private const SPEAKER_PRESENCE_FIELDS = [
		'presence_date_start',
		'presence_date_end',
	];

	/* Return the normalized data of one event */
	public static function get(int $event_id): array {
		$post = get_post($event_id);

		if (
			!$post instanceof WP_Post
			|| $post->post_type !== TMV_EM_Event_Types::CPT
		) {
			return [];
		}

		$format_terms = self::get_terms(
			$event_id,
			TMV_EM_Event_Types::TAX_FORMAT
		);

		$format_slugs = wp_list_pluck(
			$format_terms,
			'slug'
		);

		$start = self::get_meta(
			$event_id,
			TMV_EM_Event_Types::META_DATETIME_START
		);

		$end = self::get_meta(
			$event_id,
			TMV_EM_Event_Types::META_DATETIME_END
		);

		$abstract = self::get_meta(
			$event_id,
			TMV_EM_Event_Types::META_ABSTRACT
		);

		if ($abstract === '') {
			$abstract = trim(
				(string) $post->post_content
			);
		}

		return [
			'id'    => $event_id,
			'slug'  => $post->post_name,
			'title' => get_the_title($event_id),
			'url'   => get_permalink($event_id),

			'published_at' => get_post_time(
				'c',
				true,
				$event_id
			),

			'updated_at' => get_post_modified_time(
				'c',
				true,
				$event_id
			),

			'abstract' => $abstract,

			'notes' => self::get_meta(
				$event_id,
				TMV_EM_Event_Types::META_NOTES
			),

			'contact_email' => sanitize_email(
				self::get_meta(
					$event_id,
					TMV_EM_Event_Types::META_CONTACT_EMAIL
				)
			),

			'datetime' => [
				'start' => $start,
				'end'   => $end,
			],

			'institutions' => self::get_terms(
				$event_id,
				TMV_EM_Event_Types::TAX_INSTITUTION
			),

			'event_types' => self::get_terms(
				$event_id,
				TMV_EM_Event_Types::TAX_EVENT_TYPE
			),

			'event_relationships' => [
				'container' => self::get_container_event(
					$event_id
				),
				'contained_events' => self::get_contained_events(
					$event_id
				),
			],

			'format' => $format_terms,

			'research_areas' => self::get_terms(
				$event_id,
				TMV_EM_Event_Types::TAX_RESEARCH_AREA
			),

			'has_venue' => in_array(
				'in-person',
				$format_slugs,
				true
			) || in_array(
				'hybrid',
				$format_slugs,
				true
			),

			'has_online' => in_array(
				'online',
				$format_slugs,
				true
			) || in_array(
				'hybrid',
				$format_slugs,
				true
			),

			'speakers' => self::get_people(
				$event_id,
				TMV_EM_Event_Types::META_SPEAKERS
			),

			'organizers' => self::get_people(
				$event_id,
				TMV_EM_Event_Types::META_ORGANIZERS
			),

			'venue' => self::get_venue($event_id),

			'online' => self::get_online($event_id),
		];
	}

	/* Return the container event associated with one single event */
	public static function get_container_event(
		int $event_id
	): array {
		if (!TMV_EM_Event_Relationships::event_is_single($event_id)) {
			return [];
		}

		$container_event_id = absint(
			get_post_meta(
				$event_id,
				TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
				true
			)
		);

		if (
			$container_event_id <= 0
			|| !TMV_EM_Event_Types::events_can_be_associated(
				$event_id,
				$container_event_id
			)
		) {
			return [];
		}

		return self::get_event_reference(
			$container_event_id
		);
	}

	/* Return all single events associated with one container event */
	public static function get_contained_events(
		int $event_id
	): array {
		if (!TMV_EM_Event_Relationships::event_is_container($event_id)) {
			return [];
		}

		$event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => [
				'publish',
				'pending',
				'draft',
				'future',
				'private',
			],
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => [
				[
					'key'     => TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
					'value'   => $event_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				],
			],
		]);

		$contained_events = [];

		foreach ($event_ids as $single_event_id) {
			$single_event_id = absint($single_event_id);

			if (
				!TMV_EM_Event_Relationships::events_can_be_associated(
					$single_event_id,
					$event_id
				)
			) {
				continue;
			}

			$contained_events[] = self::get_event_reference(
				$single_event_id
			);
		}

		return $contained_events;
	}

	/* Return the normalized reference data of one related event */
	private static function get_event_reference(
		int $event_id
	): array {
		$post = get_post($event_id);

		if (
			!$post instanceof WP_Post
			|| $post->post_type !== TMV_EM_Event_Types::CPT
		) {
			return [];
		}

		$event_type = TMV_EM_Event_Relationships::get_event_type_term(
			$event_id
		);

		return [
			'id' => $event_id,

			'title' => get_the_title($event_id),

			'status' => get_post_status($event_id),

			'event_type' => $event_type instanceof WP_Term
				? [
					'id'   => (int) $event_type->term_id,
					'name' => $event_type->name,
					'slug' => $event_type->slug,
				]
				: [],
		];
	}

	/* Return a scalar meta value as a trimmed string */
	public static function get_meta(
		int $post_id,
		string $key
	): string {
		$value = get_post_meta(
			$post_id,
			$key,
			true
		);

		if (is_array($value) || is_object($value)) {
			return '';
		}

		return trim((string) $value);
	}

	/* Return normalized terms */
	public static function get_terms(
		int $post_id,
		string $taxonomy
	): array {
		$terms = get_the_terms(
			$post_id,
			$taxonomy
		);

		if (empty($terms) || is_wp_error($terms)) {
			return [];
		}

		return array_values(
			array_map(
				static function (WP_Term $term): array {
					return [
						'id'   => (int) $term->term_id,
						'name' => $term->name,
						'slug' => $term->slug,
					];
				},
				$terms
			)
		);
	}

	/* Return one field from all assigned terms */
	public static function get_term_field(
		int $post_id,
		string $taxonomy,
		string $field = 'name'
	): array {
		return wp_list_pluck(
			self::get_terms($post_id, $taxonomy),
			$field
		);
	}

	/* Return normalized speakers or organizers */
	public static function get_people(
		int $post_id,
		string $key
	): array {
		$people = get_post_meta(
			$post_id,
			$key,
			true
		);

		if (!is_array($people)) {
			return [];
		}

		$normalized = [];

		$include_presence_dates = $key === TMV_EM_Event_Types::META_SPEAKERS;

		foreach ($people as $person) {
			$person = self::normalize_person(
				$person,
				$include_presence_dates
			);
			
			if (!self::is_empty_person($person, $include_presence_dates)) {
				$normalized[] = $person;
			}
		}

		return $normalized;
	}

	/* Sanitize a speakers or organizers group before saving */
	public static function sanitize_people_group(
		mixed $people,
		bool $include_presence_dates = false
	): array {
		if (!is_array($people)) {
			return [];
		}

		$sanitized = [];

		foreach ($people as $raw_person) {
			if (!is_array($raw_person)) {
				continue;
			}
		
			$person = [
				'first_name' => sanitize_text_field(
					$raw_person['first_name'] ?? ''
				),
		
				'last_name' => sanitize_text_field(
					$raw_person['last_name'] ?? ''
				),
		
				'affiliation' => sanitize_text_field(
					$raw_person['affiliation'] ?? ''
				),
		
				'email' => TMV_EM_Event_Types::sanitize_optional_email(
					(string) ($raw_person['email'] ?? '')
				),
		
				'website' => TMV_EM_Event_Types::sanitize_public_url(
					(string) ($raw_person['website'] ?? '')
				),
			];
		
			if ($include_presence_dates) {
				$person['presence_date_start'] = self::sanitize_date(
					$raw_person['presence_date_start'] ?? ''
				);
		
				$person['presence_date_end'] = self::sanitize_date(
					$raw_person['presence_date_end'] ?? ''
				);
			}
		
			if (!self::is_empty_person($person, $include_presence_dates)) {
				$sanitized[] = $person;
			}
		}

		return $sanitized;
	}

	/* Sanitizie dates */
	private static function sanitize_date(
		mixed $date
	): string {
		$date = sanitize_text_field((string) $date);
	
		return self::is_valid_date($date)
			? $date
			: '';
	}

	/* Check date format */
	private static function is_valid_date(
		string $date
	): bool {
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			return false;
		}
	
		$parsed_date = DateTimeImmutable::createFromFormat(
			'!Y-m-d',
			$date
		);
	
		return (
			$parsed_date instanceof DateTimeImmutable &&
			$parsed_date->format('Y-m-d') === $date
		);
	}

	/* A person is empty only when all public fields are empty */
	public static function is_empty_person(
		mixed $person,
		bool $include_presence_dates = false
	): bool {
		if (!is_array($person)) {
			return true;
		}
	
		$fields = self::PERSON_FIELDS;
	
		if ($include_presence_dates) {
			$fields = array_merge(
				$fields,
				self::SPEAKER_PRESENCE_FIELDS
			);
		}
	
		foreach ($fields as $field) {
			if (self::get_array_value($person, $field) !== '') {
				return false;
			}
		}
	
		return true;
	}

	/* Check whether every submitted person has both first and last name */
	public static function validate_people_group(
		mixed $people,
		bool $validate_presence_dates = false
	): bool {
		if (!is_array($people)) {
			return true;
		}
	
		foreach ($people as $person) {
			if (!is_array($person)) {
				return false;
			}
	
			if (self::is_empty_person($person, $validate_presence_dates)) {
				continue;
			}
	
			$first_name = trim(
				(string) ($person['first_name'] ?? '')
			);
	
			$last_name = trim(
				(string) ($person['last_name'] ?? '')
			);
	
			if ($first_name === '' || $last_name === '') {
				return false;
			}
	
			if (!$validate_presence_dates) {
				continue;
			}
	
			$presence_date_start = trim(
				(string) ($person['presence_date_start'] ?? '')
			);
	
			$presence_date_end = trim(
				(string) ($person['presence_date_end'] ?? '')
			);
	
			if (
				$presence_date_start !== '' &&
				!self::is_valid_date($presence_date_start)
			) {
				return false;
			}
	
			if (
				$presence_date_end !== '' &&
				!self::is_valid_date($presence_date_end)
			) {
				return false;
			}
	
			if (
				$presence_date_start !== '' &&
				$presence_date_end !== '' &&
				$presence_date_end < $presence_date_start
			) {
				return false;
			}
		}
	
		return true;
	}

	/* Build the public display name of a person */
	public static function get_person_name(
		array $person
	): string {
		return trim(
			self::get_array_value(
				$person,
				'first_name'
			)
			. ' '
			. self::get_array_value(
				$person,
				'last_name'
			)
		);
	}

	/* Normalize a person read from post meta */
	private static function normalize_person(
		mixed $person,
		bool $include_presence_dates = false
	): array {
		if (!is_array($person)) {
			return [];
		}
	
		$normalized = [
			'first_name' => self::get_array_value(
				$person,
				'first_name'
			),
	
			'last_name' => self::get_array_value(
				$person,
				'last_name'
			),
	
			'affiliation' => self::get_array_value(
				$person,
				'affiliation'
			),
	
			'email' => sanitize_email(
				self::get_array_value(
					$person,
					'email'
				)
			),
	
			'website' => esc_url_raw(
				self::get_array_value(
					$person,
					'website'
				)
			),
		];
	
		if ($include_presence_dates) {
			$normalized['presence_date_start'] = self::sanitize_date(
				self::get_array_value(
					$person,
					'presence_date_start'
				)
			);
	
			$normalized['presence_date_end'] = self::sanitize_date(
				self::get_array_value(
					$person,
					'presence_date_end'
				)
			);
		}
	
		return $normalized;
	}

	/* Return normalized venue data */
	private static function get_venue(
		int $post_id
	): array {
		$venue_slug = self::get_meta(
			$post_id,
			TMV_EM_Event_Types::META_VENUE_NAME
		);

		return [
			'slug' => $venue_slug,

			'name' => TMV_EM_Event_Types::get_venue_label(
				$venue_slug,
				true
			),

			'full_name' => TMV_EM_Event_Types::get_venue_label(
				$venue_slug
			),

			'building' => self::get_meta(
				$post_id,
				TMV_EM_Event_Types::META_VENUE_BUILDING
			),

			'room' => self::get_meta(
				$post_id,
				TMV_EM_Event_Types::META_VENUE_ROOM
			),

			'address' => self::get_meta(
				$post_id,
				TMV_EM_Event_Types::META_VENUE_ADDRESS
			),

			'notes' => self::get_meta(
				$post_id,
				TMV_EM_Event_Types::META_VENUE_NOTES
			),
		];
	}

	/* Return normalized online-event data */
	private static function get_online(
		int $post_id
	): array {
		return [
			'platform' => self::get_meta(
				$post_id,
				TMV_EM_Event_Types::META_ONLINE_PLATFORM
			),

			'url' => esc_url_raw(
				self::get_meta(
					$post_id,
					TMV_EM_Event_Types::META_ONLINE_URL
				)
			),

			'notes' => self::get_meta(
				$post_id,
				TMV_EM_Event_Types::META_ONLINE_NOTES
			),
		];
	}

	/* Read a string value from an array */
	private static function get_array_value(
		array $array,
		string $key
	): string {
		return isset($array[$key])
			? trim((string) $array[$key])
			: '';
	}
}
