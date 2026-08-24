<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ==========================================================================
   TMV EM EVENT DATA
-----------------------------------------------------------------------------
   Normalizes, validates, and returns structured data associated to events
========================================================================== */

final class TMV_EM_Event_Data {

	private static array $event_cache = [];
	public const MAX_PEOPLE = 5;

	private const PERSON_FIELDS = [
		'first_name',
		'last_name',
		'affiliation',
		'email',
	];

	private const SPEAKER_FIELDS = [
		'website',
		'presence_date_start',
		'presence_date_end',
	];

	/* Return the normalized data of one event */
	public static function get(int $event_id): array {
		if (isset(self::$event_cache[$event_id])) {
			return self::$event_cache[$event_id];
		}

		$post = get_post($event_id);

		if (!$post instanceof WP_Post || $post->post_type !== TMV_EM_Event_Types::CPT) {
			self::$event_cache[$event_id] = [];
			
			return [];
		}

		$format_terms = self::get_terms($event_id, TMV_EM_Event_Types::TAX_FORMAT);
		$format_slugs = wp_list_pluck($format_terms, 'slug');

		self::$event_cache[$event_id] = [
			'id'             => $event_id,
			'title'          => get_the_title($event_id),
			'url'            => get_permalink($event_id),

			'abstract'       => self::get_meta($event_id, TMV_EM_Event_Types::META_ABSTRACT),
			'notes'          => self::get_meta($event_id, TMV_EM_Event_Types::META_NOTES),
			'contact_email'  => sanitize_email(self::get_meta($event_id, TMV_EM_Event_Types::META_CONTACT_EMAIL)),

			'occurrences'    => TMV_EM_Event_Datetime::get_event_occurrences($event_id),

			'institutions'   => self::get_terms($event_id, TMV_EM_Event_Types::TAX_INSTITUTION),
			'event_types'    => self::get_terms($event_id, TMV_EM_Event_Types::TAX_EVENT_TYPE),
			'format'         => $format_terms,
			'research_areas' => self::get_terms($event_id, TMV_EM_Event_Types::TAX_RESEARCH_AREA),

			'has_venue'      => TMV_EM_Event_Types::format_has_venue((string) ($format_slugs[0] ?? '')),
			'has_online'     => TMV_EM_Event_Types::format_has_online((string) ($format_slugs[0] ?? '')),

			'speakers'       => self::get_people($event_id, TMV_EM_Event_Types::META_SPEAKERS),
			'organizers'     => self::get_people($event_id, TMV_EM_Event_Types::META_ORGANIZERS),

			'venue'          => self::get_venue($event_id),
			'online'         => self::get_online($event_id),
		];

		return self::$event_cache[$event_id];
	}

	/* Return the normalized data of every published event contained in one container */
	public static function get_published_contained_events(int $container_event_id): array {
		$contained_events = [];

		foreach (TMV_EM_Event_Relationships::get_published_contained_event_ids($container_event_id) as $contained_event_id) {
			$contained_event = self::get((int) $contained_event_id);

			if ($contained_event !== []) {
				$contained_events[] = $contained_event;
			}
		}

		return $contained_events;
	}

	/* Return a scalar meta value as a trimmed string */
	public static function get_meta(int $post_id, string $key): string {
		$value = get_post_meta($post_id, $key, true);

		if (is_array($value) || is_object($value)) {
			return '';
		}

		return trim((string) $value);
	}

	/* Return normalized terms */
	public static function get_terms(int $post_id, string $taxonomy): array {
		$terms = get_the_terms($post_id, $taxonomy);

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

	/* Return normalized speakers or organizers */
	public static function get_people(int $post_id, string $key): array {
		return self::sanitize_people_group(get_post_meta($post_id, $key, true), $key === TMV_EM_Event_Types::META_SPEAKERS);
	}

	/* Sanitize a speakers or organizers group before saving */
	public static function sanitize_people_group(mixed $people, bool $is_speaker = false): array {
		if (!is_array($people)) {
			return [];
		}

		$sanitized = [];

		foreach ($people as $raw_person) {
			if (!is_array($raw_person)) {
				continue;
			}
		
			$person = [
				'first_name'	=> sanitize_text_field($raw_person['first_name'] ?? ''),
				'last_name'		=> sanitize_text_field($raw_person['last_name'] ?? ''),
				'affiliation'	=> sanitize_text_field($raw_person['affiliation'] ?? ''),
				'email'			=> sanitize_email((string) ($raw_person['email'] ?? '')),
			];
		
			if ($is_speaker) {
				$person['website'] = TMV_EM_Event_Types::sanitize_public_url((string) ($raw_person['website'] ?? ''));
				$person['presence_date_start'] = self::sanitize_date($raw_person['presence_date_start'] ?? '');
				$person['presence_date_end'] = self::sanitize_date($raw_person['presence_date_end'] ?? '');
			}
		
			if (!self::is_empty_person($person, $is_speaker)) {
				$sanitized[] = $person;
			}
		}

		return array_slice($sanitized, 0, self::MAX_PEOPLE);
	}

	/* Sanitize dates */
	private static function sanitize_date(mixed $date): string {
		$date = sanitize_text_field((string) $date);
	
		return self::is_valid_date($date) ? $date : '';
	}

	/* Check date format */
	private static function is_valid_date(string $date): bool {
		$parsed_date = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

		return $parsed_date instanceof DateTimeImmutable && $parsed_date->format('Y-m-d') === $date;
	}

	/* A person is empty only when all public fields are empty */
	public static function is_empty_person(mixed $person, bool $is_speaker = false): bool {
		if (!is_array($person)) {
			return true;
		}
	
		$fields = self::PERSON_FIELDS;
	
		if ($is_speaker) {
			$fields = array_merge($fields, self::SPEAKER_FIELDS);
		}
	
		foreach ($fields as $field) {
			if (self::get_array_value($person, $field) !== '') {
				return false;
			}
		}
	
		return true;
	}

	/* Check whether every submitted person is valid */
	public static function validate_people_group(mixed $people, bool $is_speaker = false): bool {
		if (!is_array($people)) {
			return true;
		}

		$filled_people = 0;

		foreach ($people as $person) {
			if (!is_array($person)) {
				return false;
			}

			if (self::is_empty_person($person, $is_speaker)) {
				continue;
			}

			$filled_people++;

			if ($filled_people > self::MAX_PEOPLE) {
				return false;
			}

			if (self::get_array_value($person, 'first_name') === ''
				|| self::get_array_value($person, 'last_name') === ''
			) {
				return false;
			}

			if ($is_speaker && !self::has_valid_presence_dates($person)) {
				return false;
			}
		}

		return true;
	}

	/* Check whether the presence dates of one speaker are valid and coherent */
	private static function has_valid_presence_dates(array $person): bool {
		$presence_date_start = self::get_array_value($person, 'presence_date_start');
		$presence_date_end = self::get_array_value($person, 'presence_date_end');

		if ($presence_date_start !== '' && !self::is_valid_date($presence_date_start)) {
			return false;
		}

		if ($presence_date_end !== '' && !self::is_valid_date($presence_date_end)) {
			return false;
		}

		return $presence_date_start === ''
			|| $presence_date_end === ''
			|| $presence_date_end >= $presence_date_start;
	}

	/* Build the public display name of a person */
	public static function get_person_name(array $person): string {
		return trim(
			self::get_array_value($person, 'first_name') . ' ' . self::get_array_value($person, 'last_name')
		);
	}

	/* Return normalized venue data */
	private static function get_venue(int $post_id): array {
		$venue_slug = self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME);

		return [
			'slug'		=> $venue_slug,
			'name'		=> TMV_EM_Event_Types::get_venue_label($venue_slug, true),
			'full_name'	=> TMV_EM_Event_Types::get_venue_label($venue_slug),
			'building'	=> self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING),
			'room'		=> self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM),
			'address'	=> self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS),
			'notes'		=> self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_NOTES),
		];
	}

	/* Return normalized online-event data */
	private static function get_online(int $post_id): array {
		return [
			'platform' => self::get_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM),
			'url' => esc_url_raw(self::get_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL)),
			'notes' => self::get_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES),
		];
	}

	/* Read a string value from an array */
	private static function get_array_value(array $array, string $key): string {
		return isset($array[$key]) ? trim((string) $array[$key]) : '';
	}

	/* Clear the cached normalized data of one event, or of every event */
	private static function clear_cache(int $event_id): void {
		unset(self::$event_cache[$event_id]);
	}

	/* Clear every per-request cache holding data about one event */
	/* NOTE: Single entry point, called from the save routines. The three caches hold overlapping
	   data — normalized event, occurrences, relationships — so clearing only one of them would let
	   a routine that saves and then re-reads the event within the same request get stale values */
	public static function invalidate_event(int $event_id): void {
		self::clear_cache($event_id);

		TMV_EM_Event_Datetime::clear_occurrence_cache($event_id);
		TMV_EM_Event_Relationships::clear_relationship_cache();
	}

	/* Return the readable display name of one user */
	public static function get_user_display_name(int $user_id): string {
		$user = $user_id > 0 ? get_userdata($user_id) : null;

		if (!$user) {
			return '';
		}

		return $user->display_name ?: $user->user_login;
	}

	/* Return the raw editable values of one event, in the shape both editing forms need */
	/* NOTE: Single source of truth for the front-end submission form and the admin Event Details
	   meta box: the two differ only in the key names their templates expect */
	public static function get_editable_fields(int $event_id): array {
		$stored_venue_name = self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME);
		$venue_is_other = TMV_EM_Event_Types::venue_is_custom($stored_venue_name);

		return [
			'abstract'			=> self::get_meta($event_id, TMV_EM_Event_Types::META_ABSTRACT),
			'contact_email'		=> self::get_meta($event_id, TMV_EM_Event_Types::META_CONTACT_EMAIL),
			'notes'				=> self::get_meta($event_id, TMV_EM_Event_Types::META_NOTES),

			'occurrences'		=> TMV_EM_Event_Datetime::get_occurrences_for_form($event_id),

			'speakers'			=> self::get_people($event_id, TMV_EM_Event_Types::META_SPEAKERS),
			'organizers'		=> self::get_people($event_id, TMV_EM_Event_Types::META_ORGANIZERS),

			'venue_name'		=> $venue_is_other ? 'other' : $stored_venue_name,
			'venue_is_other'	=> $venue_is_other,
			'venue_custom_name'	=> $venue_is_other ? $stored_venue_name : '',
			'venue_building'	=> self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_BUILDING),
			'venue_room'		=> self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_ROOM),
			'venue_address'		=> self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_ADDRESS),
			'venue_notes'		=> self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_NOTES),

			'online_platform'	=> self::get_meta($event_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM),
			'online_url'		=> self::get_meta($event_id, TMV_EM_Event_Types::META_ONLINE_URL),
			'online_notes'		=> self::get_meta($event_id, TMV_EM_Event_Types::META_ONLINE_NOTES),

			'notes_to_reviewer'	=> self::get_meta($event_id, TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER),
		];
	}
}
