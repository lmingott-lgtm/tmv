<?php

if (!defined('ABSPATH')) {
	exit;
}

/* =========================================================================================
   TMV EM EVENT TYPES
--------------------------------------------------------------------------------------------
   Registers the Event CPT, taxonomies, metadata, and shared configurations of the plugin
========================================================================================= */

final class TMV_EM_Event_Types {

	public const CPT = 'tmv_event'; /* Name of the custom post type holding every TMV event */

	public const TAX_EVENT_TYPE    = 'tmv_event_type';    /* Taxonomy: one single or container type per event */
	public const TAX_INSTITUTION   = 'tmv_institution';   /* Taxonomy: one or more organizing institutions */
	public const TAX_FORMAT        = 'tmv_format';        /* Taxonomy: in person, hybrid, or online */
	public const TAX_RESEARCH_AREA = 'tmv_research_area'; /* Taxonomy: none, one, or more research areas */

	public const META_ABSTRACT      = 'tmv_abstract';      /* Public description of the event */
	public const META_CONTACT_EMAIL = 'tmv_contact_email'; /* Public contact address of the event */
	public const META_NOTES         = 'tmv_notes';         /* General public notes about the event */

	public const META_SPEAKERS   = 'tmv_speakers';   /* Repeatable group of speaker records */
	public const META_ORGANIZERS = 'tmv_organizers'; /* Repeatable group of organizer records */

	public const META_DATETIME_START = 'tmv_datetime_start'; /* Start of the first occurrence, in UTC, used for sorting and querying */
	public const META_DATETIME_END   = 'tmv_datetime_end';   /* End of the last occurrence, in UTC, used for sorting and querying */
	public const META_OCCURRENCES    = 'tmv_occurrences';    /* Complete schedule of the event, as a list of occurrences */

	public const META_VENUE_NAME     = 'tmv_venue_name';     /* Institutional venue slug, or the free text name of a custom venue */
	public const META_VENUE_BUILDING = 'tmv_venue_building'; /* Building, for institutional venues only */
	public const META_VENUE_ROOM     = 'tmv_venue_room';     /* Room, for institutional venues only */
	public const META_VENUE_ADDRESS  = 'tmv_venue_address';  /* Address, for custom venues only */
	public const META_VENUE_NOTES    = 'tmv_venue_notes';    /* Additional venue notes, for custom venues only */

	public const META_ONLINE_PLATFORM = 'tmv_online_platform'; /* Videoconference platform */
	public const META_ONLINE_URL      = 'tmv_online_url';      /* Videoconference access link */
	public const META_ONLINE_NOTES    = 'tmv_online_notes';    /* Videoconference access notes */

	public const META_CONTAINER_EVENT_ID = 'tmv_container_event_id'; /* ID of the container event, stored on the single event only */

	public const META_EDITORIAL_FLAG = '_tmv_editorial_flag'; /* Internal editorial flag: the leading underscore keeps it out of the native custom fields box */

	public const FLAG_NEEDS_CORRECTION     = 'needs_correction';     /* A Reviewer has requested corrections */
	public const FLAG_CORRECTION_SUBMITTED = 'correction_submitted'; /* The owner has resubmitted the event after corrections */
	public const FLAG_CRITICAL_UPDATE      = 'critical_update';      /* A published event was critically modified and returned to review */
	public const FLAG_RESTORED             = 'restored';             /* A trashed event was restored from the front end */

	public const FORMATS_WITH_VENUE  = ['in-person', 'hybrid']; /* Formats that require venue information */
	public const FORMATS_WITH_ONLINE = ['online', 'hybrid'];    /* Formats that require videoconference information */


	/* CHECK WHETHER ONE FORMAT SLUG REQUIRES VENUE INFORMATION */
	public static function format_has_venue(string $format_slug): bool {
		return in_array($format_slug, self::FORMATS_WITH_VENUE, true);
	}


	/* CHECK WHETHER ONE FORMAT SLUG REQUIRES VIDEOCONFERENCE INFORMATION */
	public static function format_has_online(string $format_slug): bool {
		return in_array($format_slug, self::FORMATS_WITH_ONLINE, true);
	}


	/* BUILD THE STANDARD ADMIN LABELS OF ONE TAXONOMY FROM ITS SINGULAR AND PLURAL NAMES */
	private static function build_taxonomy_labels(string $singular, string $plural): array {
		return [
			'name'          => $plural,
			'menu_name'     => $plural,
			'singular_name' => $singular,
			/* translators: %s: plural taxonomy name */
			'search_items'  => sprintf(__('Search %s', 'tmv-event-manager'), $plural),
			/* translators: %s: plural taxonomy name */
			'all_items'     => sprintf(__('All %s', 'tmv-event-manager'), $plural),
			/* translators: %s: plural taxonomy name */
			'edit_item'     => sprintf(__('Edit %s', 'tmv-event-manager'), $plural),
			/* translators: %s: singular taxonomy name */
			'update_item'   => sprintf(__('Update %s', 'tmv-event-manager'), $singular),
			/* translators: %s: singular taxonomy name */
			'add_new_item'  => sprintf(__('Add New %s', 'tmv-event-manager'), $singular),
			/* translators: %s: singular taxonomy name */
			'new_item_name' => sprintf(__('New %s Name', 'tmv-event-manager'), $singular),
		];
	}


	/* RETURN THE FOUR EVENT TAXONOMIES WITH THE SETTINGS THAT DIFFER BETWEEN THEM */
	/* NOTE: Every other setting is identical by design and lives in register(): keeping the shared
	   part in one place is what prevents the four registrations from drifting apart over time */
	private static function get_taxonomy_definitions(): array {
		return [
			self::TAX_EVENT_TYPE => [
				'slug'     => 'event-type',
				'singular' => __('Event Type', 'tmv-event-manager'),
				'plural'   => __('Event Types', 'tmv-event-manager'),
			],

			self::TAX_INSTITUTION => [
				'slug'     => 'institution',
				'singular' => __('Institution', 'tmv-event-manager'),
				'plural'   => __('Institutions', 'tmv-event-manager'),
			],

			self::TAX_FORMAT => [
				'slug'     => 'format',
				'singular' => __('Format', 'tmv-event-manager'),
				'plural'   => __('Formats', 'tmv-event-manager'),
			],

			self::TAX_RESEARCH_AREA => [
				'slug'     => 'research-area',
				'singular' => __('Research Area', 'tmv-event-manager'),
				'plural'   => __('Research Areas', 'tmv-event-manager'),
			],
		];
	}


	/* REGISTER THE EVENT CUSTOM POST TYPE AND ITS FOUR CONTROLLED TAXONOMIES */
	public static function register(): void {
		register_post_type(self::CPT, [
			'labels' => [
				'name'                  => __('Events', 'tmv-event-manager'),
				'singular_name'         => __('Event', 'tmv-event-manager'),
				'menu_name'             => __('Events', 'tmv-event-manager'),
				'name_admin_bar'        => __('Event', 'tmv-event-manager'),
				'add_new'               => __('Add Event', 'tmv-event-manager'),
				'add_new_item'          => __('Add New Event', 'tmv-event-manager'),
				'new_item'              => __('New Event', 'tmv-event-manager'),
				'edit_item'             => __('Edit Event', 'tmv-event-manager'),
				'view_item'             => __('View Event', 'tmv-event-manager'),
				'all_items'             => __('All Events', 'tmv-event-manager'),
				'search_items'          => __('Search Events', 'tmv-event-manager'),
				'not_found'             => __('No events found.', 'tmv-event-manager'),
				'not_found_in_trash'    => __('No events found in Trash', 'tmv-event-manager'),
				'archives'              => __('Event Archives', 'tmv-event-manager'),
				'attributes'            => __('Event Attributes', 'tmv-event-manager'),
				'insert_into_item'      => __('Insert into event', 'tmv-event-manager'),
				'uploaded_to_this_item' => __('Uploaded to this event', 'tmv-event-manager'),
			],

			/* Public URLs look like /events/event-123/ */
			'rewrite' => [
				'slug'       => 'events',
				'with_front' => false,
			],

			'has_archive'        => false,						  /* The archive is the dedicated TMV page, not the native one */
			'menu_icon'          => 'dashicons-calendar-alt',
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'supports'           => ['title', 'author'], 		  /* Everything else is handled by the custom meta boxes */
			'capability_type'    => ['tmv_event', 'tmv_events'],  /* Dedicated capabilities, separate from regular posts */
			'map_meta_cap'       => true,                         /* Lets WordPress turn "edit this event" into those capabilities */
		]);

		/* The four taxonomies share every setting except slug and labels */
		foreach (self::get_taxonomy_definitions() as $taxonomy => $definition) {
			register_taxonomy($taxonomy, [self::CPT], [
				'labels'  => self::build_taxonomy_labels($definition['singular'], $definition['plural']),

				'rewrite' => [
					'slug' => $definition['slug'],
				],

				'public'             => true,
				'show_in_rest'       => true,
				'show_admin_column'  => false, /* The event list uses its own custom columns */
				'show_in_quick_edit' => false,
				'hierarchical'       => false,
				'meta_box_cb'        => false, /* Assignments are made through the custom meta boxes */
				'capabilities'       => [
					'manage_terms' => 'manage_categories', /* Creating and editing terms stays with Administrators */
					'edit_terms'   => 'manage_categories',
					'delete_terms' => 'manage_categories',
					'assign_terms' => 'edit_tmv_events',   /* Assigning terms to an event follows the event capabilities */
				],
			]);
		}
	}


	/* REGISTER THE HOOKS OWNED BY THIS CLASS */
	public static function init(): void {
		add_action('save_post_' . self::CPT, [__CLASS__, 'force_event_slug'], 20, 1);
	}


	/* REGISTER EVERY EVENT META FIELD WITH ITS TYPE, ITS SANITIZER, AND ITS DEFAULT VALUE */
	public static function register_event_meta(): void {
		self::register_protected_meta(self::META_ABSTRACT, 'string', 'sanitize_textarea_field', '');
		self::register_protected_meta(self::META_CONTACT_EMAIL, 'string', 'sanitize_email', '');
		self::register_protected_meta(self::META_NOTES, 'string', 'sanitize_textarea_field', '');

		/* People groups are sanitized record by record, speakers carrying more fields than organizers */
		self::register_protected_meta(self::META_SPEAKERS, 'array',
			static function ($value): array {
				return TMV_EM_Event_Data::sanitize_people_group($value, true);
			},
			[]
		);

		self::register_protected_meta(self::META_ORGANIZERS, 'array',
			static function ($value): array {
				return TMV_EM_Event_Data::sanitize_people_group($value, false);
			},
			[]
		);

		self::register_protected_meta(self::META_DATETIME_START, 'string', [TMV_EM_Event_Datetime::class, 'sanitize_utc_mysql'], '');
		self::register_protected_meta(self::META_DATETIME_END, 'string', [TMV_EM_Event_Datetime::class, 'sanitize_utc_mysql'], '');
		self::register_protected_meta(self::META_OCCURRENCES, 'array', [TMV_EM_Event_Datetime::class, 'sanitize_occurrences'], []);

		self::register_protected_meta(self::META_VENUE_NAME, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_BUILDING, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_ROOM, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_ADDRESS, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_NOTES, 'string', 'sanitize_textarea_field', '');

		self::register_protected_meta(self::META_ONLINE_PLATFORM, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_ONLINE_URL, 'string', 'esc_url_raw', '');
		self::register_protected_meta(self::META_ONLINE_NOTES, 'string', 'sanitize_textarea_field', '');

		self::register_protected_meta(self::META_CONTAINER_EVENT_ID, 'integer', 'absint', 0);
	}


	/* REGISTER ONE META FIELD THAT IS NEVER EXPOSED THROUGH THE NATIVE REST API */
	private static function register_protected_meta(string $meta_key, string $type, callable $sanitize_callback, mixed $default): void {
		register_post_meta(self::CPT, $meta_key,
			[
				'type'              => $type,
				'single'            => true,
				'show_in_rest'      => false, /* Public data are served by the custom TMV endpoints only */
				'sanitize_callback' => $sanitize_callback,
				'auth_callback'     => static function (): bool {
					return current_user_can('edit_tmv_events');
				},
				'default'           => $default,
			]
		);
	}


	/* CHECK WHETHER AN EVENT CAN BE VIEWED ON THE PUBLIC FRONT END */
	public static function event_is_publicly_accessible(int $event_id): bool {
		$post = get_post($event_id);

		if (!$post instanceof WP_Post || $post->post_type !== self::CPT || $post->post_status !== 'publish') {
			return false;
		}

		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);

		/* A standalone published event is always accessible */
		if ($container_event_id <= 0) {
			return true;
		}

		return get_post_status($container_event_id) === 'publish'; /* A contained event follows its container */
	}


	/* RETURN EVERY TERM OF ONE TAXONOMY, ORDERED BY NAME */
	public static function get_taxonomy_terms(string $taxonomy): array {
		$terms = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false, /* Terms with no event yet must still be selectable */
			'orderby'    => 'name',
			'order'      => 'ASC',
		]);

		return is_wp_error($terms) ? [] : $terms;
	}


	/* RETURN ALL PUBLIC FILTER TAXONOMY TERMS, ALREADY NORMALIZED */
	public static function get_filter_terms(): array {
		$taxonomies = [
			'institutions'   => self::TAX_INSTITUTION,
			'event_types'    => self::TAX_EVENT_TYPE,
			'formats'        => self::TAX_FORMAT,
			'research_areas' => self::TAX_RESEARCH_AREA,
		];

		$filter_terms = [];

		foreach ($taxonomies as $key => $taxonomy) {
			$filter_terms[$key] = self::get_taxonomy_terms($taxonomy);
		}

		return $filter_terms;
	}


	/* ASSIGN THE DEFAULT TERMS OF THE FOUR CONTROLLED VOCABULARIES, ON PLUGIN ACTIVATION */
	public static function ensure_default_terms(): void {
		/* Single-event and container-event types, as defined by the compatibility matrix */
		$event_types = [
			['name' => 'Colloquium',     'slug' => 'colloquium'],
			['name' => 'Conference',     'slug' => 'conference'],
			['name' => 'Course',         'slug' => 'course'],
			['name' => 'Exam',           'slug' => 'exam'],
			['name' => 'Lecture',        'slug' => 'lecture'],
			['name' => 'School',         'slug' => 'school'],
			['name' => 'Seminar',        'slug' => 'seminar'],
			['name' => 'Seminar Series', 'slug' => 'seminar-series'],
			['name' => 'Symposium',      'slug' => 'symposium'],
			['name' => 'Talk Session',   'slug' => 'talk-session'],
			['name' => 'Tutorial',       'slug' => 'tutorial'],
			['name' => 'Workshop',       'slug' => 'workshop'],
		];

		/* Institutions are derived from the venue data, so the two lists can never diverge */
		$institutions = [];

		foreach (self::get_venue_data() as $venue_slug => $venue) {
			$institutions[] = [
				'name' => (string) ($venue['label'] ?? $venue_slug),
				'slug' => $venue_slug,
			];
		}

		$formats = [
			['name' => 'In person', 'slug' => 'in-person'],
			['name' => 'Hybrid',    'slug' => 'hybrid'],
			['name' => 'Online',    'slug' => 'online'],
		];

		$research_areas = [
			['name' => 'Geometry and Mathematical Physics', 'slug' => 'geometry'],
			['name' => 'Mathematical Analysis',             'slug' => 'analysis'],
			['name' => 'Modelling and Applications',        'slug' => 'modelling'],
		];

		self::ensure_named_slug_terms(self::TAX_EVENT_TYPE, $event_types);
		self::ensure_named_slug_terms(self::TAX_INSTITUTION, $institutions);
		self::ensure_named_slug_terms(self::TAX_FORMAT, $formats);
		self::ensure_named_slug_terms(self::TAX_RESEARCH_AREA, $research_areas);
	}


	/* INSERT MISSING DEFAULT TAXONOMY TERMS WITHOUT MODIFYING EXISTING ONES */
	/* NOTE: Existing terms are read once and compared in memory: doing it per term meant two
	   database lookups each, roughly forty for a full run.
	   The name check exists so that a term an Administrator already created by hand is never
	   duplicated under a different slug */
	private static function ensure_named_slug_terms(string $taxonomy, array $terms): void {
		$existing_terms = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		]);

		if (is_wp_error($existing_terms)) {
			return;
		}

		$existing_slugs = [];
		$existing_names = [];

		/* Index what is already there, by slug and by lowercase name */
		foreach ($existing_terms as $existing_term) {
			$existing_slugs[$existing_term->slug]               = true;
			$existing_names[mb_strtolower($existing_term->name)] = true;
		}

		foreach ($terms as $term) {
			$name = isset($term['name']) ? trim((string) $term['name']) : '';
			$slug = isset($term['slug']) ? sanitize_title((string) $term['slug']) : '';

			/* Skip incomplete definitions and terms the site already holds */
			if ($name === ''
				|| $slug === ''
				|| isset($existing_slugs[$slug])
				|| isset($existing_names[mb_strtolower($name)])
			) {
				continue;
			}

			$inserted_term = wp_insert_term($name, $taxonomy, [
				'slug' => $slug,
			]);

			if (is_wp_error($inserted_term)) {
				continue;
			}

			/* Keep the index up to date, so a duplicate inside the same list is caught too */
			$existing_slugs[$slug]                = true;
			$existing_names[mb_strtolower($name)] = true;
		}
	}


	/* RETURN THE BUILDING AND ROOM DATA OF EACH INSTITUTIONAL VENUE */
	/* NOTE: Venue slugs must match the corresponding Institution taxonomy slugs */
	public static function get_venue_data(): array {
		static $venue_data = null; /* Built once per request */

		if ($venue_data !== null) {
			return $venue_data;
		}

		$venue_data = [
			'sissa' => [
				'label'       => 'SISSA – International School for Advanced Studies',
				'short_label' => 'SISSA',
				'buildings'   => [
					'Main Building – A' => [
						'003',
						'004',
						'005',
						'128-129',
						'133',
						'134',
						'135',
						'136',
						'Aula Magna P. Budinich',
						'Big Meeting Room',
					],
				],
			],

			'ictp' => [
				'label'       => 'ICTP – International Centre for Theoretical Physics',
				'short_label' => 'ICTP',
				'buildings'   => [
					'Leonardo Building' => [
						'Budinich Lecture Hall',
						'Euler Lecture Hall',
						'Lecture Room B',
						'Lecture Room D',
						'Lecture Room H',
						'Luigi Stasi Seminar Room',
						'Oppenheimer Meeting Room',
					],

					'Adriatico Guesthouse' => [
						'Giambiagi Lecture Hall',
						'Kastler Lecture Hall',
						'Lundqvist Lecture Hall',
					],
				],
			],

			'units' => [
				'label'       => 'University of Trieste',
				'short_label' => 'University of Trieste',
				'buildings'   => [
					'H2' => [
						'2A',
					],

					'H3' => [
						'0B',
						'1C',
						'2B',
						'3A',
						'Aula Magna',
					],
				],
			],
		];

		return $venue_data;
	}


	/* RETURN THE PUBLIC DISPLAY LABEL OF A VENUE VALUE, IN ITS SHORT OR EXTENDED FORM */
	/* NOTE: Custom venues are stored as their own name, so an unknown slug is returned unchanged:
	   that is the correct label for them, not a missing-data case */
	public static function get_venue_label(string $venue_name, bool $short = false): string {
		$venue_name = trim($venue_name);

		if ($venue_name === '') {
			return '';
		}

		$venue = self::get_venue_data()[$venue_name] ?? []; /* Empty for custom venues, which fall back to their own name */

		$short_label = $short ? (string) ($venue['short_label'] ?? '') : '';

		return ($short_label ?: (string) ($venue['label'] ?? '')) ?: $venue_name; /* Short label, then extended one, then the raw value */
	}


	/* CHECK WHETHER A STORED VENUE NAME MATCHES ONE OF THE KNOWN INSTITUTIONAL VENUE SLUGS */
	public static function is_known_venue_slug(string $venue_name): bool {
		return array_key_exists($venue_name, self::get_venue_data());
	}


	/* CHECK WHETHER A STORED VENUE NAME IS A CUSTOM VENUE RATHER THAN AN INSTITUTIONAL ONE */
	public static function venue_is_custom(string $venue_name): bool {
		return $venue_name !== '' && !self::is_known_venue_slug($venue_name);
	}


	/* READ AND SANITIZE THE VENUE FIELDS SUBMITTED THROUGH A FORM */
	public static function get_posted_venue_fields(string $suffix = ''): array {
		/* The suffix lets the admin editor and the submission form use distinct field names */
		$text_field = static function (string $name) use ($suffix): string {
			$key = $name . $suffix;

			return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
		};

		$notes_key = 'tmv_venue_notes' . $suffix; /* Notes are a textarea, and need their own sanitizer */

		return [
			'venue_name'        => $text_field('tmv_venue_name'),
			'venue_custom_name' => $text_field('tmv_venue_custom_name'),
			'venue_building'    => $text_field('tmv_venue_building'),
			'venue_room'        => $text_field('tmv_venue_room'),
			'venue_address'     => $text_field('tmv_venue_address'),
			'venue_notes'       => isset($_POST[$notes_key]) ? sanitize_textarea_field(wp_unslash($_POST[$notes_key])) : '',
		];
	}


	/* VALIDATE THE BUILDING AND ROOM OF A KNOWN INSTITUTIONAL VENUE */
	private static function validate_known_venue(string $venue_name, string $venue_building, string $venue_room): array {
		if ($venue_name === '') {
			return [];
		}

		$venue_data = self::get_venue_data();

		if (!isset($venue_data[$venue_name])) {
			return [
				'tmv_venue_name' => __('The selected venue is not valid.', 'tmv-event-manager'),
			];
		}

		$buildings = $venue_data[$venue_name]['buildings'] ?? [];
		$errors    = [];

		if ($venue_building !== '' && !isset($buildings[$venue_building])) {
			$errors['tmv_venue_building'] = __('The selected building is not valid for this venue.', 'tmv-event-manager');
		}

		/* Both building and room are optional: nothing more to check without a room */
		if ($venue_room === '') {
			return $errors;
		}

		/* A room only makes sense inside a building, and must belong to that building */
		if ($venue_building === '') {
			$errors['tmv_venue_room'] = __('Please select a building before selecting a room.', 'tmv-event-manager');
		} elseif (isset($buildings[$venue_building]) && !in_array($venue_room, $buildings[$venue_building], true)) {
			$errors['tmv_venue_room'] = __('The selected room is not valid for this building.', 'tmv-event-manager');
		}

		return $errors;
	}


	/* VALIDATE VENUE FIELDS ALREADY SANITIZED BY GET_POSTED_VENUE_FIELDS() */
	/* NOTE: Single exit point: the returned shape (values, errors, missing) is a contract with the
	   submission form and the admin editor, and building it in three places invited drift */
	public static function validate_venue_fields(array $venue_fields, bool $has_venue_fields): array {
		$values = [
			'venue_name'     => '',
			'venue_building' => '',
			'venue_room'     => '',
			'venue_address'  => '',
			'venue_notes'    => '',
		];

		$errors  = [];
		$missing = [];

		/* An online event carries no venue at all, and the empty values above are the correct answer */
		if ($has_venue_fields) {
			foreach (array_keys($values) as $key) {
				$values[$key] = (string) ($venue_fields[$key] ?? '');
			}

			if ($values['venue_name'] === '') {
				$missing['tmv_venue_name'] = __('Please select a venue.', 'tmv-event-manager');

			} elseif ($values['venue_name'] === 'other') {
				/* Custom venue: building and room do not apply, address and notes do */
				$venue_custom_name = (string) ($venue_fields['venue_custom_name'] ?? '');

				if ($venue_custom_name === '') {
					$missing['tmv_venue_custom_name'] = __('Please specify the venue name.', 'tmv-event-manager');
				}

				$values['venue_name']     = $venue_custom_name;
				$values['venue_building'] = '';
				$values['venue_room']     = '';

			} else {
				/* Known venue: address and notes do not apply */
				$errors += self::validate_known_venue($values['venue_name'], $values['venue_building'], $values['venue_room']);

				$values['venue_address'] = '';
				$values['venue_notes']   = '';
			}
		}

		return [
			'values'  => $values,
			'errors'  => $errors,
			'missing' => $missing,
		];
	}


	/* SANITIZE PUBLIC HTTP/HTTPS URLS */
	public static function sanitize_public_url(string $url): string {
		$url = esc_url_raw(trim($url), ['http', 'https']); /* Only these two schemes are accepted */

		if ($url === '') {
			return '';
		}

		/* Local development hosts would never pass the reachability check below */
		if (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'local') {
			return $url;
		}

		return wp_http_validate_url($url) ? $url : '';
	}


	/* FORCE THE CANONICAL ID-BASED EVENT SLUG AFTER THE EVENT HAS ALREADY BEEN SAVED */
	/* NOTE: The slug can only be built once the post ID exists, and this method also runs
	   inside save_post: wp_update_post() would recurse, so the row is updated directly */
	public static function force_event_slug(int $post_id): void {
		global $wpdb;

		if ($post_id <= 0 || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id)) {
			return;
		}

		$post = get_post($post_id);

		if (!$post instanceof WP_Post || $post->post_type !== self::CPT || $post->post_status === 'auto-draft') {
			return;
		}

		$slug = 'event-' . $post_id;

		/* Nothing to write when the slug is already the canonical one */
		if ($post->post_name === $slug) {
			return;
		}

		$updated = $wpdb->update(
			$wpdb->posts,
			['post_name' => $slug],
			['ID' => $post_id],
			['%s'],
			['%d']
		);

		if ($updated === false) {
			return;
		}

		clean_post_cache($post_id); /* The direct write bypassed WordPress, so its cache is now stale */
	}


	/* RETURN THE READABLE LABEL OF A POST STATUS */
	public static function get_status_label(string $status): string {
		$status_labels = [
			'publish' => __('Published', 'tmv-event-manager'),
			'pending' => __('Pending Review', 'tmv-event-manager'),
			'draft'   => __('Draft', 'tmv-event-manager'),
			'trash'   => __('Trashed', 'tmv-event-manager'),
		];

		return $status_labels[$status] ?? ucfirst($status);
	}


	/* RETURN ALL VALID EDITORIAL FLAGS WITH THEIR EDITORIAL LABELS */
	public static function get_editorial_flag_labels(): array {
		return [
			self::FLAG_NEEDS_CORRECTION     => __('Corrections requested', 'tmv-event-manager'),
			self::FLAG_CORRECTION_SUBMITTED => __('Corrections submitted', 'tmv-event-manager'),
			self::FLAG_CRITICAL_UPDATE      => __('Critical update', 'tmv-event-manager'),
			self::FLAG_RESTORED             => __('Restored', 'tmv-event-manager'),
		];
	}


	/* CHECK WHETHER AN EDITORIAL FLAG VALUE IS VALID */
	public static function is_valid_editorial_flag(string $flag): bool {
		return array_key_exists($flag, self::get_editorial_flag_labels());
	}
}
