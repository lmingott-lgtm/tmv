<?php

defined('ABSPATH') || exit;

class TMV_EM_Event_Relationships {

	/* Define which single-event types can be contained by each container-event type */
	private const EVENT_TYPE_ASSOCIATIONS = [
		'conference' => [
			'colloquium',
			'seminar',
			'talk-session',
			'tutorial',
		],

		'course' => [
			'exam',
			'lecture',
			'tutorial',
		],

		'school' => [
			'colloquium',
			'lecture',
			'tutorial',
		],

		'seminar-series' => [
			'seminar',
		],

		'symposium' => [
			'colloquium',
			'seminar',
			'talk-session',
		],

		'workshop' => [
			'lecture',
			'talk-session',
			'tutorial',
		],
	];

	/* Return all configured single-event type slugs */
	public static function get_single_event_type_slugs(): array {
		$single_event_types = [];

		foreach (self::EVENT_TYPE_ASSOCIATIONS as $allowed_single_types) {
			$single_event_types = array_merge(
				$single_event_types,
				$allowed_single_types
			);
		}

		return array_values(
			array_unique($single_event_types)
		);
	}

	/* Return all configured container-event type slugs */
	public static function get_container_event_type_slugs(): array {
		return array_keys(
			self::EVENT_TYPE_ASSOCIATIONS
		);
	}

		/* Return the container event associated with one single event */
	public static function get_container_event(
		int $event_id
	): array {
		if (!self::event_is_single($event_id)) {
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
			|| !TMV_EM_Event_Relationships::events_can_be_associated(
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
		if (!self::event_is_container($event_id)) {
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
				!self::events_can_be_associated(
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

	/* Check whether an Event Type slug identifies a single event */
	public static function is_single_event_type(
		string $event_type_slug
	): bool {
		return in_array(
			sanitize_title($event_type_slug),
			self::get_single_event_type_slugs(),
			true
		);
	}

	/* Check whether an Event Type slug identifies a container event */
	public static function is_container_event_type(
		string $event_type_slug
	): bool {
		return array_key_exists(
			sanitize_title($event_type_slug),
			self::EVENT_TYPE_ASSOCIATIONS
		);
	}

	/* Return the single-event types allowed inside one container type */
	public static function get_allowed_single_types_for_container(
		string $container_type_slug
	): array {
		$container_type_slug = sanitize_title(
			$container_type_slug
		);

		return self::EVENT_TYPE_ASSOCIATIONS[
			$container_type_slug
		] ?? [];
	}

	/* Return the container-event types allowed for one single type */
	public static function get_allowed_container_types_for_single(
		string $single_type_slug
	): array {
		$single_type_slug = sanitize_title(
			$single_type_slug
		);

		$allowed_container_types = [];

		foreach (
			self::EVENT_TYPE_ASSOCIATIONS
			as $container_type_slug => $allowed_single_types
		) {
			if (
				in_array(
					$single_type_slug,
					$allowed_single_types,
					true
				)
			) {
				$allowed_container_types[] =
					$container_type_slug;
			}
		}

		return $allowed_container_types;
	}

	/* Check whether a single/container Event Type combination is allowed */
	public static function is_valid_event_type_association(
		string $single_type_slug,
		string $container_type_slug
	): bool {
		return in_array(
			sanitize_title($single_type_slug),
			self::get_allowed_single_types_for_container(
				$container_type_slug
			),
			true
		);
	}

	/* Return the Event Type term assigned to one event */
	public static function get_event_type_term(
		int $event_id
	): ?WP_Term {
		$terms = wp_get_post_terms(
			$event_id,
			TMV_EM_Event_Types::TAX_EVENT_TYPE
		);

		if (
			is_wp_error($terms)
			|| count($terms) !== 1
			|| !$terms[0] instanceof WP_Term
		) {
			return null;
		}

		return $terms[0];
	}

	/* Return the Event Type slug assigned to one event */
	public static function get_event_type_slug(
		int $event_id
	): string {
		$term = self::get_event_type_term($event_id);

		return $term instanceof WP_Term
			? $term->slug
			: '';
	}

	/* Check whether one event is a single event */
	public static function event_is_single(
		int $event_id
	): bool {
		return self::is_single_event_type(
			self::get_event_type_slug($event_id)
		);
	}

	/* Check whether one event is a container event */
	public static function event_is_container(
		int $event_id
	): bool {
		return self::is_container_event_type(
			self::get_event_type_slug($event_id)
		);
	}

	/* Check whether two existing events form a valid single/container association */
	public static function events_can_be_associated(
		int $single_event_id,
		int $container_event_id
	): bool {
		if (
			$single_event_id <= 0
			|| $container_event_id <= 0
			|| $single_event_id === $container_event_id
		) {
			return false;
		}

		if (
			get_post_type($single_event_id)
				!== TMV_EM_Event_Types::CPT
			|| get_post_type($container_event_id)
				!== TMV_EM_Event_Types::CPT
		) {
			return false;
		}

		$single_type_slug = self::get_event_type_slug(
			$single_event_id
		);

		$container_type_slug = self::get_event_type_slug(
			$container_event_id
		);

		return self::is_valid_event_type_association(
			$single_type_slug,
			$container_type_slug
		);
	}

	/* Assign one valid container event to a single event */
	public static function set_container_event(
		int $single_event_id,
		int $container_event_id
	): bool {
		if (
			!self::events_can_be_associated(
				$single_event_id,
				$container_event_id
			)
		) {
			return false;
		}

		return false !== update_post_meta(
			$single_event_id,
			TMV_EM_Event_Types::META_CONTAINER_EVENT_ID,
			$container_event_id
		);
	}

	/* Remove the container association from one single event */
	public static function remove_container_event(
		int $single_event_id
	): void {
		delete_post_meta(
			$single_event_id,
			TMV_EM_Event_Types::META_CONTAINER_EVENT_ID
		);
	}
}
