<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Event_Types {
	const CPT = 'tmv_event';

	const TAX_EVENT_TYPE = 'tmv_event_type';
	const TAX_INSTITUTION = 'tmv_institution';
	const TAX_FORMAT = 'tmv_format';
	const TAX_RESEARCH_AREA = 'tmv_research_area';

	const META_ABSTRACT = 'tmv_abstract';
	const META_CONTACT_EMAIL = 'tmv_contact_email';
	const META_NOTES = 'tmv_notes';
	
	const META_SPEAKERS = 'tmv_speakers';
	const META_ORGANIZERS = 'tmv_organizers';
	
	const META_DATETIME_START = 'tmv_datetime_start';
	const META_DATETIME_END = 'tmv_datetime_end';

	const META_VENUE_NAME = 'tmv_venue_name';
	const META_VENUE_BUILDING = 'tmv_venue_building';
	const META_VENUE_ROOM = 'tmv_venue_room';
	const META_VENUE_ADDRESS = 'tmv_venue_address';
	const META_VENUE_NOTES = 'tmv_venue_notes';

	const META_ONLINE_PLATFORM = 'tmv_online_platform';
	const META_ONLINE_URL = 'tmv_online_url';
	const META_ONLINE_NOTES = 'tmv_online_notes';

	const META_EDITORIAL_FLAG = '_tmv_editorial_flag';

	const FLAG_NEEDS_CORRECTION = 'needs_correction';
	const FLAG_CORRECTION_SUBMITTED = 'correction_submitted';
	const FLAG_CRITICAL_UPDATE = 'critical_update';
	const FLAG_RESTORED = 'restored';

	/* CPT and taxonomy registration */
	public static function register(): void {
		register_post_type(self::CPT, [
			'labels' => [
				'name'          		=> 'Events',
				'singular_name' 		=> 'Event',
				'menu_name'             => 'Events',
				'name_admin_bar'        => 'Event',
				'add_new'               => 'Add Event',
				'add_new_item'          => 'Add New Event',
				'new_item'              => 'New Event',
				'edit_item'             => 'Edit Event',
				'view_item'             => 'View Event',
				'all_items'             => 'All Events',
				'search_items'          => 'Search Events',
				'not_found'             => 'No events found.',
				'not_found_in_trash'    => 'No events found in Trash.',
				'archives'              => 'Event Archives',
				'attributes'            => 'Event Attributes',
				'insert_into_item'      => 'Insert into event',
				'uploaded_to_this_item' => 'Uploaded to this event',
			],
			'rewrite' => [
				'slug' => 'events',
				'with_front' => false,
			],
			'has_archive'		 => false,
			'menu_icon'    		 => 'dashicons-calendar-alt',
			'public'			 => true,
			'publicly_queryable' => true,
			'show_ui'			 => true,
			'show_in_menu'		 => true,
			'supports'     		 => ['title'],
		]);

		register_taxonomy(self::TAX_EVENT_TYPE, [self::CPT], [
			'labels' => [
				'name'              => 'Event Types',
				'singular_name'     => 'Event Type',
				'search_items'      => 'Search Event Types',
				'all_items'         => 'All Event Types',
				'edit_item'         => 'Edit Event Type',
				'update_item'       => 'Update Event Type',
				'add_new_item'      => 'Add New Event Type',
				'new_item_name'     => 'New Event Type Name',
				'menu_name'         => 'Event Types',
			],
			'rewrite' => [
				'slug' => 'event-type',
			],
			'public'           		=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> true,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> false,
			'meta_box_cb'       	=> false,
		]);

		register_taxonomy(self::TAX_INSTITUTION, [self::CPT], [
			'labels' => [
				'name'              => 'Institutions',
				'singular_name'     => 'Institution',
				'search_items'      => 'Search Institutions',
				'all_items'         => 'All Institutions',
				'edit_item'         => 'Edit Institution',
				'update_item'       => 'Update Institution',
				'add_new_item'      => 'Add New Institution',
				'new_item_name'     => 'New Institution Name',
				'menu_name'         => 'Institutions',
			],
			'rewrite' => [
				'slug' => 'institution',
			],
			'public'            	=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> true,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> false,
			'meta_box_cb'       	=> false,
		]);
		
		register_taxonomy(self::TAX_FORMAT, [self::CPT], [
			'labels' => [
				'name'              => 'Formats',
				'singular_name'     => 'Format',
				'search_items'      => 'Search Formats',
				'all_items'         => 'All Formats',
				'edit_item'         => 'Edit Format',
				'update_item'       => 'Update Format',
				'add_new_item'      => 'Add New Format',
				'new_item_name'     => 'New Format Name',
				'menu_name'         => 'Formats',
			],
			'rewrite' => [
				'slug' => 'format',
			],
			'public'            	=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> true,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> false,
			'meta_box_cb'       	=> false,
		]);

		register_taxonomy(self::TAX_RESEARCH_AREA, [self::CPT], [
			'labels' => [
				'name'          	=> 'Research Areas',
				'singular_name' 	=> 'Research Area',
				'search_items'      => 'Search Research Areas',
				'all_items'         => 'All Research Areas',
				'edit_item'         => 'Edit Research Area',
				'update_item'       => 'Update Research Area',
				'add_new_item'      => 'Add New Research Area',
				'new_item_name'     => 'New Research Area Name',
				'menu_name'         => 'Research Areas',
			],
			'rewrite' => [
				'slug' => 'research-area',
			],
			'public'            	=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> true,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> false,
			'meta_box_cb' 			=> false,
		]);

		add_action(
			'save_post_' . self::CPT,
			[__CLASS__, 'sanitize_event_slug_on_save'],
			20,
			3
		);
	}

	/* Meta fields registration */
	public static function register_meta(): void {
		self::register_protected_meta(
			self::META_ABSTRACT,
			'string',
			'sanitize_textarea_field'
		);
		
		self::register_protected_meta(
			self::META_CONTACT_EMAIL,
			'string',
			'sanitize_email'
		);

		self::register_protected_meta(
			self::META_NOTES,
			'string',
			'sanitize_textarea_field'
		);

		self::register_protected_meta(
			self::META_SPEAKERS,
			'array',
			[__CLASS__, 'sanitize_people_group'],
			false
		);
		
		self::register_protected_meta(
			self::META_ORGANIZERS,
			'array',
			[__CLASS__, 'sanitize_people_group'],
			false
		);
		
		self::register_protected_meta(
			self::META_DATETIME_START,
			'string',
			[__CLASS__, 'sanitize_datetime_utc']
		);

		self::register_protected_meta(
			self::META_DATETIME_END,
			'string',
			[__CLASS__, 'sanitize_datetime_utc']
		);

		self::register_protected_meta(
			self::META_VENUE_NAME,
			'string',
			'sanitize_text_field'
		);

		self::register_protected_meta(
			self::META_VENUE_BUILDING,
			'string',
			'sanitize_text_field'
		);
	
		self::register_protected_meta(
			self::META_VENUE_ROOM,
			'string',
			'sanitize_text_field'
		);
	
		self::register_protected_meta(
			self::META_VENUE_ADDRESS,
			'string',
			'sanitize_text_field'
		);

		self::register_protected_meta(
			self::META_VENUE_NOTES,
			'string',
			'sanitize_textarea_field'
		);
		
		self::register_protected_meta(
			self::META_ONLINE_PLATFORM,
			'string',
			'sanitize_text_field'
		);
	
		self::register_protected_meta(
			self::META_ONLINE_URL,
			'string',
			'esc_url_raw'
		);
	
		self::register_protected_meta(
			self::META_ONLINE_NOTES,
			'string',
			'sanitize_textarea_field'
		);
	}

	/* Generalize meta field registration */
	private static function register_protected_meta(string $meta_key, string $type, callable $sanitize_callback, bool|array $show_in_rest = true): void {
		register_post_meta(self::CPT, $meta_key, [
			'type'              => $type,
			'single'            => true,
			'show_in_rest'      => $show_in_rest,
			'sanitize_callback' => $sanitize_callback,
			'auth_callback'     => [__CLASS__, 'auth_edit_event_meta'],
		]);
	}

	/* Give "Edit Post" capability to all authorized users */
	public static function auth_edit_event_meta($allowed, $meta_key, $post_id, $user_id, $cap, $caps): bool {
		$post_id = (int) $post_id;
		$user_id = (int) $user_id;

		if ($post_id <= 0 || $user_id <= 0) {
			return false;
		}

		return user_can($user_id, 'edit_post', $post_id);
	}

	/* Assign default terms to taxonomies */
	public static function ensure_default_terms(): void {
		$event_types = [
			['name' => 'Colloquium', 'slug' => 'colloquium'],
			['name' => 'Conference', 'slug' => 'conference'],
			['name' => 'Course', 'slug' => 'course'],
			['name' => 'Lecture', 'slug' => 'lecture'],
			['name' => 'Masterclass', 'slug' => 'masterclass'],
			['name' => 'Outreach Event', 'slug' => 'outreach-event'],
			['name' => 'Public Lecture', 'slug' => 'public-lecture'],
			['name' => 'School', 'slug' => 'school'],
			['name' => 'Seminar', 'slug' => 'seminar'],
			['name' => 'Symposium', 'slug' => 'symposium'],
			['name' => 'Tutorial', 'slug' => 'tutorial'],
			['name' => 'Workshop', 'slug' => 'workshop'],
		];
		
		$institutions = [
			['name' => 'SISSA – International School for Advanced Studies',	'slug' => 'sissa'],
			['name' => 'ICTP – International Centre for Theoretical Physics', 'slug' => 'ictp'],
			['name' => 'University of Trieste', 'slug' => 'units'],
		];
		
		$formats = [
			['name' => 'In person',	'slug' => 'in-person'],
			['name' => 'Hybrid', 'slug' => 'hybrid'],
			['name' => 'Online', 'slug' => 'online'],
		];
		
		$research_areas = [
			['name' => 'Geometry and Mathematical Physics',	'slug' => 'geometry'],
			['name' => 'Mathematical Analysis',	'slug' => 'analysis'],
			['name' => 'Modelling and Applications', 'slug' => 'modelling'],
		];

		self::ensure_named_slug_terms(self::TAX_EVENT_TYPE, $event_types);
		self::ensure_named_slug_terms(self::TAX_INSTITUTION, $institutions);
		self::ensure_named_slug_terms(self::TAX_FORMAT, $formats);
		self::ensure_named_slug_terms(self::TAX_RESEARCH_AREA, $research_areas);
	}

	/* Assign names and slugs to taxonomy terms */
	private static function ensure_named_slug_terms(string $taxonomy, array $terms): void {
		foreach ($terms as $term) {
			$name = isset($term['name']) ? (string) $term['name'] : '';
			$slug = isset($term['slug']) ? (string) $term['slug'] : '';

			if ($name === '' || $slug === '') {
				continue;
			}

			$term_by_slug = get_term_by('slug', $slug, $taxonomy);

			if ($term_by_slug instanceof WP_Term) {
				wp_update_term(
					(int) $term_by_slug->term_id,
					$taxonomy,
					[
						'name' => $name,
						'slug' => $slug,
					]
				);

				continue;
			}

			$term_by_name = get_term_by('name', $name, $taxonomy);

			if ($term_by_name instanceof WP_Term) {
				wp_update_term(
					(int) $term_by_name->term_id,
					$taxonomy,
					[
						'name' => $name,
						'slug' => $slug,
					]
				);

				continue;
			}

			wp_insert_term(
				$name,
				$taxonomy,
				[
					'slug' => $slug,
				]
			);
		}
	}

	// Sanitize an optional public contact email address.
	public static function sanitize_optional_email(string $email): string {
		$email = sanitize_email($email);
	
		if ($email !== '' && !is_email($email)) {
			return '';
		}
	
		return $email;
	}

	/* Get building and room data for each venue */
	public static function get_venue_data(): array {
		return [
			'sissa' => [
				'label' => 'SISSA – International School for Advanced Studies',
				'short_label' => 'SISSA',
				'buildings' => [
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
				'label' => 'ICTP – International Centre for Theoretical Physics',
				'short_label' => 'ICTP',
				'buildings' => [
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
				'label' => 'University of Trieste',
				'short_label' => 'University of Trieste',
				'buildings' => [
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
	}

	/* Get the public display label for a venue value */
	public static function get_venue_label(string $venue_name, bool $short = false): string {
		$venue_name = trim($venue_name);
	
		if ($venue_name === '') {
			return '';
		}
	
		$venue_data = self::get_venue_data();
	
		if (!isset($venue_data[$venue_name]) || !is_array($venue_data[$venue_name])) {
			return $venue_name;
		}
	
		if ($short && !empty($venue_data[$venue_name]['short_label'])) {
			return $venue_data[$venue_name]['short_label'];
		}
	
		if (!empty($venue_data[$venue_name]['label'])) {
			return $venue_data[$venue_name]['label'];
		}
	
		return $venue_name;
	}

	/* Validate venue fields */
	public static function validate_venue_fields(array $venue_fields, bool $has_venue_fields): array {
		$errors = [];
	
		$venue_name = isset($venue_fields['venue_name'])
			? sanitize_text_field($venue_fields['venue_name'])
			: '';
	
		$venue_custom_name = isset($venue_fields['venue_custom_name'])
			? sanitize_text_field($venue_fields['venue_custom_name'])
			: '';
	
		$venue_building = isset($venue_fields['venue_building'])
			? sanitize_text_field($venue_fields['venue_building'])
			: '';
	
		$venue_room = isset($venue_fields['venue_room'])
			? sanitize_text_field($venue_fields['venue_room'])
			: '';
	
		$venue_address = isset($venue_fields['venue_address'])
			? sanitize_text_field($venue_fields['venue_address'])
			: '';
	
		$venue_notes = isset($venue_fields['venue_notes'])
			? sanitize_textarea_field($venue_fields['venue_notes'])
			: '';
	
		if (!$has_venue_fields) {
			return [
				'values' => [
					'venue_name'     => '',
					'venue_building' => '',
					'venue_room'     => '',
					'venue_address'  => '',
					'venue_notes'    => '',
				],
				'errors' => [],
			];
		}
	
		if ($venue_name === '') {
			$errors['tmv_venue_name'] = 'Please select a venue.';
		}
	
		if ($venue_name === 'other') {
			if ($venue_custom_name === '') {
				$errors['tmv_venue_custom_name'] = 'Please specify the venue name.';
			}
	
			$venue_name = $venue_custom_name;
			$venue_building = '';
			$venue_room = '';
		} else {
			$venue_data = self::get_venue_data();
	
			if ($venue_name !== '' && !isset($venue_data[$venue_name])) {
				$errors['tmv_venue_name'] = 'The selected venue is not valid.';
			}
	
			if ($venue_name !== '' && isset($venue_data[$venue_name])) {
				$buildings = $venue_data[$venue_name]['buildings'];
	
				if ($venue_building !== '' && !isset($buildings[$venue_building])) {
					$errors['tmv_venue_building'] = 'The selected building is not valid for this venue.';
				}
	
				if ($venue_room !== '') {
					if ($venue_building === '') {
						$errors['tmv_venue_room'] = 'Please select a building before selecting a room.';
					} elseif (
						isset($buildings[$venue_building]) &&
						!in_array($venue_room, $buildings[$venue_building], true)
					) {
						$errors['tmv_venue_room'] = 'The selected room is not valid for this building.';
					}
				}
			}
	
			$venue_address = '';
			$venue_notes = '';
		}
	
		return [
			'values' => [
				'venue_name'     => $venue_name,
				'venue_building' => $venue_building,
				'venue_room'     => $venue_room,
				'venue_address'  => $venue_address,
				'venue_notes'    => $venue_notes,
			],
			'errors' => $errors,
		];
	}

	/* Convert local date and time to UTC */
	public static function convert_datetime_local_to_utc_mysql(string $input): string {
		$input = trim($input);

		if ($input === '') {
			return '';
		}

		try {
			$trieste_tz = new DateTimeZone('Europe/Rome');
			$utc_tz = new DateTimeZone('UTC');

			$dt = new DateTime($input, $trieste_tz);
			$dt->setTimezone($utc_tz);

			return $dt->format('Y-m-d H:i:s');
		} catch (Exception $e) {
			return '';
		}
	}

	/* Sanitize UTC date and time */
	public static function sanitize_datetime_utc($value): string {
		$value = is_string($value) ? trim($value) : '';

		if ($value === '') {
			return '';
		}

		try {
			$utc_tz = new DateTimeZone('UTC');
			$dt = new DateTime($value, $utc_tz);
			$dt->setTimezone($utc_tz);

			return $dt->format('Y-m-d H:i:s');
		} catch (Exception $e) {
			return '';
		}
	}

	/* Convert UTC date and time to local (display only) */
	public static function convert_utc_mysql_to_trieste_display(string $input, string $format = 'Y-m-d H:i'): string {
		$input = trim($input);

		if ($input === '') {
			return '';
		}

		try {
			$utc_tz = new DateTimeZone('UTC');
			$trieste_tz = new DateTimeZone('Europe/Rome');

			$dt = new DateTime($input, $utc_tz);
			$dt->setTimezone($trieste_tz);

			return $dt->format($format);
		} catch (Exception $e) {
			return '';
		}
	}

	/* Convert UTC date and time to local */
	public static function convert_utc_mysql_to_trieste_datetime_local(string $input): string {
		$input = trim($input);

		if ($input === '') {
			return '';
		}

		try {
			$utc_tz = new DateTimeZone('UTC');
			$trieste_tz = new DateTimeZone('Europe/Rome');

			$dt = new DateTime($input, $utc_tz);
			$dt->setTimezone($trieste_tz);

			return $dt->format('Y-m-d\TH:i');
		} catch (Exception $e) {
			return '';
		}
	}

	/* Sanitize speakers and organizers data */
	public static function sanitize_people_group(mixed $people): array {
		if (!is_array($people)) {
			return [];
		}

		$sanitized = [];

		foreach ($people as $person) {
			if (!is_array($person)) {
				continue;
			}

			$first_name = isset($person['first_name']) ? sanitize_text_field($person['first_name']) : '';
			$last_name = isset($person['last_name']) ? sanitize_text_field($person['last_name']) : '';
			$affiliation = isset($person['affiliation']) ? sanitize_text_field($person['affiliation']) : '';
			$email = isset($person['email']) ? self::sanitize_optional_email((string) $person['email']) : '';
			$website = isset($person['website']) ? self::sanitize_public_url((string) $person['website']) : '';

			if (
				$first_name === '' &&
				$last_name === '' &&
				$affiliation === '' &&
				$email === '' &&
				$website === ''
			) {
				continue;
			}

			$sanitized[] = [
				'first_name' => $first_name,
				'last_name' => $last_name,
				'affiliation' => $affiliation,
				'email' => $email,
				'website' => $website,
			];
		}

		return $sanitized;
	}

	/* Validate public HTTP/HTTPS URLs */
	public static function is_valid_public_url(string $url): bool {
		$url = trim($url);
	
		if ($url === '') {
			return true;
		}
	
		$scheme = wp_parse_url($url, PHP_URL_SCHEME);
	
		if (!in_array($scheme, ['http', 'https'], true)) {
			return false;
		}
	
		return (bool) wp_http_validate_url($url);
	}

	/* Sanitize public HTTP/HTTPS URLs */
	public static function sanitize_public_url(string $url): string {
		$url = trim($url);
	
		if ($url === '') {
			return '';
		}
	
		$url = esc_url_raw($url, ['http', 'https']);
	
		return self::is_valid_public_url($url) ? $url : '';
	}

	/* Remove trash-related suffixes from a slug-like string */
	public static function clean_event_slug(string $value, int $post_id = 0): string {
		$value = trim($value);
	
		// Remove one or more WordPress trash suffixes, even if repeated.
		$value = preg_replace('/(__trashed(?:-\d+)?)+$/', '', $value);
		$value = trim((string) $value, '-_ ');
	
		$slug = sanitize_title($value);
		$slug = preg_replace('/(__trashed(?:-\d+)?)+$/', '', $slug);
		$slug = trim((string) $slug, '-_');
	
		if ($slug !== '') {
			return $slug;
		}
	
		if ($post_id > 0) {
			return 'event-' . $post_id;
		}
	
		return 'event';
	}
	
	/* Generate the canonical ID-based slug for an event */
	public static function generate_event_slug(string $title, int $post_id = 0, string $post_status = 'pending'): string {
	    if ($post_id > 0) {
	        return 'event-' . $post_id;
	    }
	
	    return 'event';
	}

	/* Force the canonical ID-based event slug after the event has already been saved */
	public static function force_event_slug(int $post_id, ?string $title = null): void {
	    global $wpdb;
	
	    $post = get_post($post_id);
	
	    if (!$post || $post->post_type !== self::CPT) {
	        return;
	    }
	
	    if ($post->post_status === 'auto-draft') {
	        return;
	    }
	
	    $slug = self::generate_event_slug(
	        '',
	        $post_id,
	        $post->post_status
	    );
	
	    if ($post->post_name === $slug) {
	        return;
	    }
	
	    $wpdb->update(
	        $wpdb->posts,
	        [
	            'post_name' => $slug,
	        ],
	        [
	            'ID' => $post_id,
	        ],
	        [
	            '%s',
	        ],
	        [
	            '%d',
	        ]
	    );
	
	    clean_post_cache($post_id);
	}
	
	/* Keep event slugs clean whenever an event post is saved */
	public static function sanitize_event_slug_on_save(int $post_id, WP_Post $post, bool $update): void {
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
	
		if (wp_is_post_revision($post_id)) {
			return;
		}
	
		if ($post->post_type !== self::CPT) {
			return;
		}
	
		self::force_event_slug($post_id);
	}

	/* Return all valid editorial flag values. */
	public static function get_editorial_flags(): array {
		return [
			self::FLAG_NEEDS_CORRECTION,
			self::FLAG_CORRECTION_SUBMITTED,
			self::FLAG_CRITICAL_UPDATE,
			self::FLAG_RESTORED,
		];
	}
	
	/* Check whether an editorial flag value is valid. */
	public static function is_valid_editorial_flag(string $flag): bool {
		return in_array($flag, self::get_editorial_flags(), true);
	}
}
