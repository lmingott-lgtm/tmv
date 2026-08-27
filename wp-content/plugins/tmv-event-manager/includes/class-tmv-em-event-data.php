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

	private static array $event_cache = []; /* Per-request cache of the normalized event data, keyed by event ID */

	public const MAX_PEOPLE = 5; /* Maximum number of speakers, and of organizers, one event may carry */

	/* Fields every person record holds */
	private const PERSON_FIELDS = [
		'first_name',
		'last_name',
		'affiliation',
		'email',
	];

	/* Additional fields held by speakers only */
	private const SPEAKER_FIELDS = [
		'website',
		'presence_date_start',
		'presence_date_end',
	];


	/* RETURN THE NORMALIZED DATA OF ONE EVENT, READY TO BE CONSUMED BY TEMPLATES AND THE REST API */
	public static function get(int $event_id): array {
		if (isset(self::$event_cache[$event_id])) {
			return self::$event_cache[$event_id];
		}

		$post = get_post($event_id);

		/* Anything that is not a TMV event is cached as an empty result, so it is not looked up twice */
		if (!$post instanceof WP_Post || $post->post_type !== TMV_EM_Event_Types::CPT) {
			self::$event_cache[$event_id] = [];

			return [];
		}

		/* Format drives whether the venue and the online blocks are meaningful */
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


	/* RETURN THE NORMALIZED DATA OF EVERY PUBLISHED EVENT CONTAINED IN ONE CONTAINER */
	public static function get_published_contained_events(int $container_event_id): array {
		$contained_events = [];

		foreach (TMV_EM_Event_Relationships::get_published_contained_event_ids($container_event_id) as $contained_event_id) {
			$contained_event = self::get((int) $contained_event_id);

			/* Events that could not be normalized are skipped rather than exposed as empty records */
			if ($contained_event !== []) {
				$contained_events[] = $contained_event;
			}
		}

		return $contained_events;
	}


	/* RETURN A SCALAR META VALUE AS A TRIMMED STRING */
	public static function get_meta(int $post_id, string $key): string {
		$value = get_post_meta($post_id, $key, true);

		/* Structured values have no string representation worth returning */
		if (is_array($value) || is_object($value)) {
			return '';
		}

		return trim((string) $value);
	}


	/* RETURN THE TERMS OF ONE TAXONOMY AS PLAIN ARRAYS OF ID, NAME, AND SLUG */
	public static function get_terms(int $post_id, string $taxonomy): array {
		$terms = get_the_terms($post_id, $taxonomy);

		if (empty($terms) || is_wp_error($terms)) {
			return [];
		}

		/* array_values() keeps the list sequential, as the REST API and the templates expect */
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


	/* RETURN THE NORMALIZED SPEAKERS OR ORGANIZERS OF ONE EVENT */
	public static function get_people(int $post_id, string $key): array {
		return self::sanitize_people_group(get_post_meta($post_id, $key, true), $key === TMV_EM_Event_Types::META_SPEAKERS);
	}


	/* SANITIZE A SPEAKERS OR ORGANIZERS GROUP BEFORE SAVING IT */
	public static function sanitize_people_group(mixed $people, bool $is_speaker = false): array {
		if (!is_array($people)) {
			return [];
		}

		$sanitized = [];

		foreach ($people as $raw_person) {
			if (!is_array($raw_person)) {
				continue;
			}

			/* Fields shared by speakers and organizers */
			$person = [
				'first_name'  => sanitize_text_field($raw_person['first_name'] ?? ''),
				'last_name'   => sanitize_text_field($raw_person['last_name'] ?? ''),
				'affiliation' => sanitize_text_field($raw_person['affiliation'] ?? ''),
				'email'       => sanitize_email((string) ($raw_person['email'] ?? '')),
			];

			/* Fields reserved to speakers */
			if ($is_speaker) {
				$person['website']             = TMV_EM_Event_Types::sanitize_public_url((string) ($raw_person['website'] ?? ''));
				$person['presence_date_start'] = self::sanitize_date($raw_person['presence_date_start'] ?? '');
				$person['presence_date_end']   = self::sanitize_date($raw_person['presence_date_end'] ?? '');
			}

			/* Rows the user left completely blank are dropped instead of being stored */
			if (!self::is_empty_person($person, $is_speaker)) {
				$sanitized[] = $person;
			}
		}

		return array_slice($sanitized, 0, self::MAX_PEOPLE); /* Enforce the maximum group size */
	}


	/* SANITIZE ONE DATE, KEEPING IT ONLY WHEN IT IS A VALID CALENDAR DATE */
	private static function sanitize_date(mixed $date): string {
		$date = sanitize_text_field((string) $date);

		return self::is_valid_date($date) ? $date : '';
	}


	/* CHECK THAT ONE STRING IS A REAL DATE EXPRESSED IN THE Y-M-D FORMAT */
	private static function is_valid_date(string $date): bool {
		$parsed_date = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

		/* Re-formatting the parsed date rejects overflowing values such as 2026-02-31 */
		return $parsed_date instanceof DateTimeImmutable && $parsed_date->format('Y-m-d') === $date;
	}


	/* A PERSON IS EMPTY ONLY WHEN ALL PUBLIC FIELDS ARE EMPTY */
	public static function is_empty_person(mixed $person, bool $is_speaker = false): bool {
		if (!is_array($person)) {
			return true;
		}

		$fields = self::PERSON_FIELDS;

		if ($is_speaker) {
			$fields = array_merge($fields, self::SPEAKER_FIELDS);
		}

		/* One single filled field is enough to make the record meaningful */
		foreach ($fields as $field) {
			if (self::get_array_value($person, $field) !== '') {
				return false;
			}
		}

		return true;
	}


	/* CHECK WHETHER EVERY SUBMITTED PERSON IS VALID */
	public static function validate_people_group(mixed $people, bool $is_speaker = false): bool {
		if (!is_array($people)) {
			return true;
		}

		$filled_people = 0;

		foreach ($people as $person) {
			if (!is_array($person)) {
				return false;
			}

			/* Blank rows are legitimate: they are simply discarded when saving */
			if (self::is_empty_person($person, $is_speaker)) {
				continue;
			}

			$filled_people++;

			if ($filled_people > self::MAX_PEOPLE) {
				return false;
			}

			/* First and last name are mandatory as soon as the record holds anything */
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


	/* CHECK WHETHER THE PRESENCE DATES OF ONE SPEAKER ARE VALID AND COHERENT */
	private static function has_valid_presence_dates(array $person): bool {
		$presence_date_start = self::get_array_value($person, 'presence_date_start');
		$presence_date_end   = self::get_array_value($person, 'presence_date_end');

		/* Each date, when provided, must be a real calendar date */
		if ($presence_date_start !== '' && !self::is_valid_date($presence_date_start)) {
			return false;
		}

		if ($presence_date_end !== '' && !self::is_valid_date($presence_date_end)) {
			return false;
		}

		/* An incomplete range is accepted, an inverted one is not */
		return $presence_date_start === ''
			|| $presence_date_end === ''
			|| $presence_date_end >= $presence_date_start;
	}


	/* BUILD THE PUBLIC DISPLAY NAME OF A PERSON */
	public static function get_person_name(array $person): string {
		return trim(
			self::get_array_value($person, 'first_name') . ' ' . self::get_array_value($person, 'last_name')
		);
	}


	/* RETURN THE NORMALIZED VENUE DATA OF ONE EVENT */
	private static function get_venue(int $post_id): array {
		$venue_slug = self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME);

		return [
			'slug'      => $venue_slug,
			'name'      => TMV_EM_Event_Types::get_venue_label($venue_slug, true), /* Short label */
			'full_name' => TMV_EM_Event_Types::get_venue_label($venue_slug),       /* Extended label */
			'building'  => self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING),
			'room'      => self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM),
			'address'   => self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS),
			'notes'     => self::get_meta($post_id, TMV_EM_Event_Types::META_VENUE_NOTES),
		];
	}


	/* RETURN THE NORMALIZED ONLINE-EVENT DATA OF ONE EVENT */
	private static function get_online(int $post_id): array {
		return [
			'platform' => self::get_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM),
			'url'      => esc_url_raw(self::get_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL)),
			'notes'    => self::get_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES),
		];
	}


	/* READ A STRING VALUE FROM AN ARRAY, RETURNING AN EMPTY STRING WHEN THE KEY IS MISSING */
	private static function get_array_value(array $array, string $key): string {
		return isset($array[$key]) ? trim((string) $array[$key]) : '';
	}


	/* CLEAR THE CACHED NORMALIZED DATA OF ONE EVENT */
	private static function clear_cache(int $event_id): void {
		unset(self::$event_cache[$event_id]);
	}


	/* CLEAR EVERY PER-REQUEST CACHE HOLDING DATA ABOUT ONE EVENT */
	/* NOTE: Single entry point, called from the save routines. The three caches hold overlapping
	   data — normalized event, occurrences, relationships — so clearing only one of them would let
	   a routine that saves and then re-reads the event within the same request get stale values */
	public static function invalidate_event(int $event_id): void {
		self::clear_cache($event_id);

		TMV_EM_Event_Datetime::clear_occurrence_cache($event_id);
		TMV_EM_Event_Relationships::clear_relationship_cache();
	}


	/* RETURN THE READABLE DISPLAY NAME OF ONE USER */
	public static function get_user_display_name(int $user_id): string {
		$user = $user_id > 0 ? get_userdata($user_id) : null;

		if (!$user) {
			return '';
		}

		return $user->display_name ?: $user->user_login; /* Fall back to the login name when no display name is set */
	}


	/* RETURN THE RAW EDITABLE VALUES OF ONE EVENT, IN THE SHAPE BOTH EDITING FORMS NEED */
	/* NOTE: Single source of truth for the front-end submission form and the admin Event Details
	   meta box: the two differ only in the key names their templates expect */
	public static function get_editable_fields(int $event_id): array {
		/* A custom venue is stored as free text, while a known one is stored as its slug */
		$stored_venue_name = self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_NAME);
		$venue_is_other    = TMV_EM_Event_Types::venue_is_custom($stored_venue_name);

		return [
			'abstract'          => self::get_meta($event_id, TMV_EM_Event_Types::META_ABSTRACT),
			'contact_email'     => self::get_meta($event_id, TMV_EM_Event_Types::META_CONTACT_EMAIL),
			'notes'             => self::get_meta($event_id, TMV_EM_Event_Types::META_NOTES),

			'occurrences'       => TMV_EM_Event_Datetime::get_occurrences_for_form($event_id),

			'speakers'          => self::get_people($event_id, TMV_EM_Event_Types::META_SPEAKERS),
			'organizers'        => self::get_people($event_id, TMV_EM_Event_Types::META_ORGANIZERS),

			'venue_name'        => $venue_is_other ? 'other' : $stored_venue_name,
			'venue_is_other'    => $venue_is_other,
			'venue_custom_name' => $venue_is_other ? $stored_venue_name : '',
			'venue_building'    => self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_BUILDING),
			'venue_room'        => self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_ROOM),
			'venue_address'     => self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_ADDRESS),
			'venue_notes'       => self::get_meta($event_id, TMV_EM_Event_Types::META_VENUE_NOTES),

			'online_platform'   => self::get_meta($event_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM),
			'online_url'        => self::get_meta($event_id, TMV_EM_Event_Types::META_ONLINE_URL),
			'online_notes'      => self::get_meta($event_id, TMV_EM_Event_Types::META_ONLINE_NOTES),

			'notes_to_reviewer' => self::get_meta($event_id, TMV_EM_Admin_Event_Editor::META_NOTES_TO_REVIEWER),
		];
	}
}
