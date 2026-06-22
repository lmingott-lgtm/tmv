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

		foreach ($people as $person) {
			$person = self::normalize_person($person);

			if (!self::is_empty_person($person)) {
				$normalized[] = $person;
			}
		}

		return $normalized;
	}

	/* Sanitize a speakers or organizers group before saving */
	public static function sanitize_people_group(
		mixed $people
	): array {
		if (!is_array($people)) {
			return [];
		}

		$sanitized = [];

		foreach ($people as $person) {
			if (!is_array($person)) {
				continue;
			}

			$person = [
				'first_name' => sanitize_text_field(
					$person['first_name'] ?? ''
				),

				'last_name' => sanitize_text_field(
					$person['last_name'] ?? ''
				),

				'affiliation' => sanitize_text_field(
					$person['affiliation'] ?? ''
				),

				'email' => TMV_EM_Event_Types::sanitize_optional_email(
					(string) ($person['email'] ?? '')
				),

				'website' => TMV_EM_Event_Types::sanitize_public_url(
					(string) ($person['website'] ?? '')
				),
			];

			if (!self::is_empty_person($person)) {
				$sanitized[] = $person;
			}
		}

		return $sanitized;
	}

	/* A person is empty only when all public fields are empty */
	public static function is_empty_person(
		mixed $person
	): bool {
		if (!is_array($person)) {
			return true;
		}

		foreach (self::PERSON_FIELDS as $field) {
			if (
				self::get_array_value(
					$person,
					$field
				) !== ''
			) {
				return false;
			}
		}

		return true;
	}

	/* Check whether every submitted person has both first and last name */
	public static function validate_people_group(
		mixed $people
	): bool {
		if (!is_array($people)) {
			return true;
		}
	
		foreach ($people as $person) {
			if (!is_array($person)) {
				return false;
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
		mixed $person
	): array {
		if (!is_array($person)) {
			return [];
		}

		return [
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
