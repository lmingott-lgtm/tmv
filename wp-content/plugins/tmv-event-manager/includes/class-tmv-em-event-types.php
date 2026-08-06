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
	const CPT = 'tmv_event';

	const TAX_EVENT_TYPE	= 'tmv_event_type';
	const TAX_INSTITUTION	= 'tmv_institution';
	const TAX_FORMAT		= 'tmv_format';
	const TAX_RESEARCH_AREA	= 'tmv_research_area';

	const META_ABSTRACT			= 'tmv_abstract';
	const META_CONTACT_EMAIL	= 'tmv_contact_email';
	const META_NOTES			= 'tmv_notes';
	
	const META_SPEAKERS		= 'tmv_speakers';
	const META_ORGANIZERS	= 'tmv_organizers';
	
	const META_DATETIME_START	= 'tmv_datetime_start';
	const META_DATETIME_END		= 'tmv_datetime_end';
	const META_OCCURRENCES		= 'tmv_occurrences';

	const META_VENUE_NAME		= 'tmv_venue_name';
	const META_VENUE_BUILDING	= 'tmv_venue_building';
	const META_VENUE_ROOM		= 'tmv_venue_room';
	const META_VENUE_ADDRESS	= 'tmv_venue_address';
	const META_VENUE_NOTES		= 'tmv_venue_notes';

	const META_ONLINE_PLATFORM	= 'tmv_online_platform';
	const META_ONLINE_URL		= 'tmv_online_url';
	const META_ONLINE_NOTES		= 'tmv_online_notes';

	const META_CONTAINER_EVENT_ID = 'tmv_container_event_id';

	const META_EDITORIAL_FLAG = '_tmv_editorial_flag';

	const FLAG_NEEDS_CORRECTION		= 'needs_correction';
	const FLAG_CORRECTION_SUBMITTED	= 'correction_submitted';
	const FLAG_CRITICAL_UPDATE		= 'critical_update';
	const FLAG_RESTORED				= 'restored';

	/* CPT and taxonomy registration */
	public static function register(): void {
		register_post_type(self::CPT, [
			'labels' => [
				'name'          		=> __('Events', 'tmv-event-manager'),
				'singular_name' 		=> __('Event', 'tmv-event-manager'),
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
				'name'              => __('Event Types', 'tmv-event-manager'),
				'singular_name'     => __('Event Type', 'tmv-event-manager'),
				'search_items'      => __('Search Event Types', 'tmv-event-manager'),
				'all_items'         => __('All Event Types', 'tmv-event-manager'),
				'edit_item'         => __('Edit Event Types', 'tmv-event-manager'),
				'update_item'       => __('Update Event Type', 'tmv-event-manager'),
				'add_new_item'      => __('Add New Event Type', 'tmv-event-manager'),
				'new_item_name'     => __('New Event Type Name', 'tmv-event-manager'),
				'menu_name'         => __('Event Types', 'tmv-event-manager'),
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
				'name'              => __('Institutions', 'tmv-event-manager'),
				'singular_name'     => __('Institution', 'tmv-event-manager'),
				'search_items'      => __('Search Institutions', 'tmv-event-manager'),
				'all_items'         => __('All Institutions', 'tmv-event-manager'),
				'edit_item'         => __('Edit Institutions', 'tmv-event-manager'),
				'update_item'       => __('Update Institution', 'tmv-event-manager'),
				'add_new_item'      => __('Add New Institution', 'tmv-event-manager'),
				'new_item_name'     => __('New Institution Name', 'tmv-event-manager'),
				'menu_name'         => __('Institutions', 'tmv-event-manager'),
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
				'name'              => __('Formats', 'tmv-event-manager'),
				'singular_name'     => __('Format', 'tmv-event-manager'),
				'search_items'      => __('Search Formats', 'tmv-event-manager'),
				'all_items'         => __('All Formats', 'tmv-event-manager'),
				'edit_item'         => __('Edit Formats', 'tmv-event-manager'),
				'update_item'       => __('Update Format', 'tmv-event-manager'),
				'add_new_item'      => __('Add New Format', 'tmv-event-manager'),
				'new_item_name'     => __('New Format Name', 'tmv-event-manager'),
				'menu_name'         => __('Formats', 'tmv-event-manager'),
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
				'name'              => __('Research Areas', 'tmv-event-manager'),
				'singular_name'     => __('Research Area', 'tmv-event-manager'),
				'search_items'      => __('Search Research Areas', 'tmv-event-manager'),
				'all_items'         => __('All Research Areas', 'tmv-event-manager'),
				'edit_item'         => __('Edit Research Areas', 'tmv-event-manager'),
				'update_item'       => __('Update Research Area', 'tmv-event-manager'),
				'add_new_item'      => __('Add New Research Area', 'tmv-event-manager'),
				'new_item_name'     => __('New Research Area Name', 'tmv-event-manager'),
				'menu_name'         => __('Research Areas', 'tmv-event-manager'),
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
		self::register_protected_meta(self::META_ABSTRACT, 'string', 'sanitize_textarea_field', '');
		self::register_protected_meta(self::META_CONTACT_EMAIL, 'string', 'sanitize_email', '');
		self::register_protected_meta(self::META_NOTES, 'string', 'sanitize_textarea_field', '');

		self::register_protected_meta(self::META_SPEAKERS, 'array', [TMV_EM_Event_Data::class, 'sanitize_people_group'], [], true);
		self::register_protected_meta(self::META_ORGANIZERS, 'array', [TMV_EM_Event_Data::class, 'sanitize_people_group'], [], false);
		
		self::register_protected_meta(self::META_DATETIME_START, 'string', [TMV_EM_Event_Datetime::class, 'sanitize_utc_mysql'], '');
		self::register_protected_meta(self::META_DATETIME_END, 'string', [TMV_EM_Event_Datetime::class, 'sanitize_utc_mysql'], '');
		self::register_protected_meta(self::META_OCCURRENCES, 'array', [TMV_EM_Event_Datetime::class, 'sanitize_occurrences'], '', false);

		self::register_protected_meta(self::META_VENUE_NAME, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_BUILDING, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_ROOM, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_ADDRESS, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_VENUE_NOTES, 'string', 'sanitize_textarea_field', '');
		
		self::register_protected_meta(self::META_ONLINE_PLATFORM, 'string', 'sanitize_text_field', '');
		self::register_protected_meta(self::META_ONLINE_URL, 'string', 'esc_url_raw', '');
		self::register_protected_meta(self::META_ONLINE_NOTES, 'string', 'sanitize_textarea_field', '');

		self::register_protected_meta(self::META_CONTAINER_EVENT_ID, 'integer', 'absint', '');
	}

	/* Generalize meta field registration */
	private static function register_protected_meta(string $meta_key, string $type, callable $sanitize_callback, mixed $default, ?bool $sanitize_people_with_speaker_fields = null): void {
		if ($sanitize_people_with_speaker_fields !== null) {
			$sanitize_callback = static function ($value) use ($sanitize_callback, $sanitize_people_with_speaker_fields) {
				return call_user_func($sanitize_callback, $value, $sanitize_people_with_speaker_fields);
			};
		}
	
		register_post_meta(self::CPT, $meta_key,
			[
				'type'              => $type,
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => $sanitize_callback,
				'auth_callback'     => static function (): bool {
					return current_user_can('edit_posts');
				},
				'default'           => $default,
			]
		);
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

	/* Check whether an event can be viewed on the public front end */
	public static function event_is_publicly_accessible(int $event_id): bool {
		$post = get_post($event_id);

		if (!$post instanceof WP_Post || $post->post_type !== self::CPT || $post->post_status !== 'publish') {
			return false;
		}

		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);

		if ($container_event_id <= 0) {
			return true;
		}

		return get_post_status($container_event_id) === 'publish';
	}

	/* Return all public filter taxonomy terms, already normalized */
	public static function get_filter_terms(): array {
		$taxonomies = [
			'institutions'   => self::TAX_INSTITUTION,
			'event_types'    => self::TAX_EVENT_TYPE,
			'formats'        => self::TAX_FORMAT,
			'research_areas' => self::TAX_RESEARCH_AREA,
		];

		$filter_terms = [];

		foreach ($taxonomies as $key => $taxonomy) {
			$terms = get_terms([
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			]);

			$filter_terms[$key] = is_wp_error($terms) ? [] : $terms;
		}

		return $filter_terms;
	}

	/* Assign default terms to taxonomies */
	public static function ensure_default_terms(): void {
		$event_types = [
			['name' => 'Colloquium', 'slug' => 'colloquium'],
			['name' => 'Conference', 'slug' => 'conference'],
			['name' => 'Course', 'slug' => 'course'],
			['name' => 'Exam', 'slug' => 'exam'],
			['name' => 'Lecture', 'slug' => 'lecture'],
			['name' => 'School', 'slug' => 'school'],
			['name' => 'Seminar', 'slug' => 'seminar'],
			['name' => 'Seminar Series', 'slug' => 'seminar-series'],
			['name' => 'Symposium', 'slug' => 'symposium'],
			['name' => 'Talk Session', 'slug' => 'talk-session'],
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

	/* Insert missing default taxonomy terms without modifying existing ones */
	private static function ensure_named_slug_terms(string $taxonomy, array $terms): void {
		foreach ($terms as $term) {
			$name = isset($term['name']) ? trim((string) $term['name']) : '';
			$slug = isset($term['slug']) ? sanitize_title((string) $term['slug']) : '';
	
			if ($name === '' || $slug === '') {
				continue;
			}
	
			$term_by_slug = get_term_by('slug', $slug, $taxonomy);
	
			if ($term_by_slug instanceof WP_Term) {
				continue;
			}
	
			$term_by_name = get_term_by('name', $name, $taxonomy);
	
			if ($term_by_name instanceof WP_Term) {
				continue;
			}
	
			wp_insert_term($name, $taxonomy,
				[
					'slug' => $slug,
				]
			);
		}
	}

	/* Sanitize an optional public contact email address */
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

	/* Read and sanitize the venue fields submitted through a form */
	public static function get_posted_venue_fields(string $suffix = ''): array {
		$text_field = static function (string $name) use ($suffix): string {
			$key = $name . $suffix;

			return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
		};

		$notes_key = 'tmv_venue_notes' . $suffix;

		return [
			'venue_name'        => $text_field('tmv_venue_name'),
			'venue_custom_name' => $text_field('tmv_venue_custom_name'),
			'venue_building'    => $text_field('tmv_venue_building'),
			'venue_room'        => $text_field('tmv_venue_room'),
			'venue_address'     => $text_field('tmv_venue_address'),
			'venue_notes'       => isset($_POST[$notes_key]) ? sanitize_textarea_field(wp_unslash($_POST[$notes_key])) : '',
		];
	}

	/* Validate venue fields */
	public static function validate_venue_fields(array $venue_fields, bool $has_venue_fields): array {
		$errors = [];
	
		$venue_name = isset($venue_fields['venue_name']) ? sanitize_text_field($venue_fields['venue_name']) : '';
		$venue_custom_name = isset($venue_fields['venue_custom_name']) ? sanitize_text_field($venue_fields['venue_custom_name']) : '';
		$venue_building = isset($venue_fields['venue_building']) ? sanitize_text_field($venue_fields['venue_building']) : '';
		$venue_room = isset($venue_fields['venue_room']) ? sanitize_text_field($venue_fields['venue_room']) : '';
		$venue_address = isset($venue_fields['venue_address']) ? sanitize_text_field($venue_fields['venue_address']) : '';
		$venue_notes = isset($venue_fields['venue_notes']) ? sanitize_textarea_field($venue_fields['venue_notes']) : '';
	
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
			$errors['tmv_venue_name'] = __('Please select a venue.', 'tmv-event-manager');
		}
	
		if ($venue_name === 'other') {
			if ($venue_custom_name === '') {
				$errors['tmv_venue_custom_name'] = __('Please specify the venue name.', 'tmv-event-manager');
			}
	
			$venue_name = $venue_custom_name;
			$venue_building = '';
			$venue_room = '';
		} else {
			$venue_data = self::get_venue_data();
	
			if ($venue_name !== '' && !isset($venue_data[$venue_name])) {
				$errors['tmv_venue_name'] = __('The selected venue is not valid.', 'tmv-event-manager');
			}
	
			if ($venue_name !== '' && isset($venue_data[$venue_name])) {
				$buildings = $venue_data[$venue_name]['buildings'];
	
				if ($venue_building !== '' && !isset($buildings[$venue_building])) {
					$errors['tmv_venue_building'] = __('The selected building is not valid for this venue.', 'tmv-event-manager');
				}
	
				if ($venue_room !== '') {
					if ($venue_building === '') {
						$errors['tmv_venue_room'] = __('Please select a building before selecting a room.', 'tmv-event-manager');
					} elseif (
						isset($buildings[$venue_building]) &&
						!in_array($venue_room, $buildings[$venue_building], true)
					) {
						$errors['tmv_venue_room'] = __('The selected room is not valid for this building.', 'tmv-event-manager');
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
	
	/* Generate the canonical ID-based slug for an event */
	public static function generate_event_slug(int $post_id = 0): string {
	    return $post_id > 0 ? 'event-' . $post_id : 'event';
	}

	/* Force the canonical ID-based event slug after the event has already been saved */
	public static function force_event_slug(int $post_id): void {
	    global $wpdb;
	
	    $post = get_post($post_id);
	
	    if (!$post || $post->post_type !== self::CPT) {
	        return;
	    }
	
	    if ($post->post_status === 'auto-draft') {
	        return;
	    }
	
	    $slug = self::generate_event_slug($post_id);
	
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

	/* Return all valid editorial flag values */
	public static function get_editorial_flags(): array {
		return [
			self::FLAG_NEEDS_CORRECTION,
			self::FLAG_CORRECTION_SUBMITTED,
			self::FLAG_CRITICAL_UPDATE,
			self::FLAG_RESTORED,
		];
	}
	
	/* Check whether an editorial flag value is valid */
	public static function is_valid_editorial_flag(string $flag): bool {
		return in_array($flag, self::get_editorial_flags(), true);
	}
}
