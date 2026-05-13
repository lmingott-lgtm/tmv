<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Event_Types {
	const CPT = 'tmv_event';

	const TAX_FORMAT = 'tmv_format';
	const TAX_INSTITUTION = 'tmv_institution';
	const TAX_LANGUAGE = 'tmv_language';
	const TAX_MODALITY = 'tmv_modality';
	const TAX_TOPIC = 'tmv_topic';

	const META_CONTACT_EMAIL = 'tmv_contact_email';
	const META_DATETIME_START = 'tmv_datetime_start';
	const META_DATETIME_END = 'tmv_datetime_end';
	const META_DESCRIPTION = 'tmv_description';

	const META_ONLINE_PLATFORM = 'tmv_online_platform';
	const META_ONLINE_URL = 'tmv_online_url';
	const META_ONLINE_NOTES = 'tmv_online_notes';

	const META_ORGANIZERS = 'tmv_organizers';
	const META_SPEAKERS = 'tmv_speakers';

	const META_VENUE_NAME = 'tmv_venue_name';
	const META_VENUE_BUILDING = 'tmv_venue_building';
	const META_VENUE_ROOM = 'tmv_venue_room';
	const META_VENUE_ADDRESS = 'tmv_venue_address';
	const META_VENUE_URL = 'tmv_venue_url';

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
			],
			'public'       => true,
			'publicly_queryable' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'has_archive'  => true,
			'supports'     => ['title'],
			'menu_icon'    => 'dashicons-calendar-alt',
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

		register_taxonomy(self::TAX_LANGUAGE, [self::CPT], [
			'labels' => [
				'name'              => 'Languages',
				'singular_name'     => 'Language',
				'search_items'      => 'Search Languages',
				'all_items'         => 'All Languages',
				'edit_item'         => 'Edit Language',
				'update_item'       => 'Update Language',
				'add_new_item'      => 'Add New Language',
				'new_item_name'     => 'New Language Name',
				'menu_name'         => 'Languages',
			],
			'rewrite' => [
				'slug' => 'language',
			],
			'public'            	=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> false,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> false,
			'meta_box_cb'       	=> false,
		]);
		
		register_taxonomy(self::TAX_MODALITY, [self::CPT], [
			'labels' => [
				'name'              => 'Modalities',
				'singular_name'     => 'Modality',
				'search_items'      => 'Search Modalities',
				'all_items'         => 'All Modalities',
				'edit_item'         => 'Edit Modality',
				'update_item'       => 'Update Modality',
				'add_new_item'      => 'Add New Modality',
				'new_item_name'     => 'New Modality Name',
				'menu_name'         => 'Modalities',
			],
			'rewrite' => [
				'slug' => 'modality',
			],
			'public'            	=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> true,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> false,
			'meta_box_cb'       	=> false,
		]);

		register_taxonomy(self::TAX_TOPIC, [self::CPT], [
			'labels' => [
				'name'          	=> 'Topics',
				'singular_name' 	=> 'Topic',
				'search_items'      => 'Search Topics',
				'all_items'         => 'All Topics',
				'parent_item'       => 'Parent Topic',
				'parent_item_colon' => 'Parent Topic:',
				'edit_item'         => 'Edit Topic',
				'update_item'       => 'Update Topic',
				'add_new_item'      => 'Add New Topic',
				'new_item_name'     => 'New Topic Name',
				'menu_name'         => 'Topics',
			],
			'rewrite' => [
				'slug' => 'topic',
			],
			'public'            	=> true,
			'show_in_rest'      	=> true,
			'show_admin_column' 	=> true,
			'show_in_quick_edit'	=> false,
			'hierarchical'      	=> true,
			'meta_box_cb' 			=> false,
		]);
	}

	public static function register_meta(): void {
		self::register_protected_meta(
			self::META_CONTACT_EMAIL,
			'string',
			'sanitize_email'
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
			self::META_DESCRIPTION,
			'string',
			'sanitize_textarea_field'
		);

		self::register_protected_meta(
			self::META_ORGANIZERS,
			'array',
			[__CLASS__, 'sanitize_people_group']
		);

		self::register_protected_meta(
			self::META_SPEAKERS,
			'array',
			[__CLASS__, 'sanitize_people_group']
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
			self::META_VENUE_URL,
			'string',
			'esc_url_raw'
		);
	}

	private static function register_protected_meta(string $meta_key, string $type, callable $sanitize_callback): void {
		register_post_meta(self::CPT, $meta_key, [
			'type'              => $type,
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => $sanitize_callback,
			'auth_callback'     => [__CLASS__, 'auth_edit_event_meta'],
		]);
	}

	public static function auth_edit_event_meta($allowed, $meta_key, $post_id, $user_id, $cap, $caps): bool {
		$post_id = (int) $post_id;
		$user_id = (int) $user_id;

		if ($post_id <= 0 || $user_id <= 0) {
			return false;
		}

		return user_can($user_id, 'edit_post', $post_id);
	}

	public static function ensure_default_terms(): void {
		$formats = ['Colloquium', 'Conference', 'Course', 'Lecture', 'Masterclass', 'Outreach Event', 'Public Lecture', 'School', 'Seminar', 'Symposium', 'Tutorial', 'Workshop'];
		$institutions = [
			[
				'name' => 'SISSA',
				'slug' => 'sissa',
			],
			[
				'name' => 'ICTP',
				'slug' => 'ictp',
			],
			[
				'name' => 'University of Trieste',
				'slug' => 'units',
			],
		];
		$languages = ['English', 'Italian'];
		$modalities = ['In person', 'Hybrid', 'Online'];		
		$topics = [
			'Algebra' => [
				'Algebraic Geometry',
				'Analytic Number Theory',
				'Arithmetic Geometry',
				'Category Theory',
				'Commutative Algebra',
				'Number Theory',
				'Representation Theory',
			],
			'Geometry and Topology' => [
				'Differential Geometry',
				'Geometric Measure Theory',
				'Geometric Topology',
				'Holomorphic Dynamics',
				'Low-Dimensional Topology',
				'Noncommutative Geometry',
				'Symplectic Geometry',
				'Sub-Riemannian Geometry',
			],
			'Analysis' => [
				'Calculus of Variations',
				'Complex Analysis',
				'Conservation Laws',
				'Control Theory',
				'Dynamical Systems',
				'Ergodic Theory',
				'Functional Analysis',
				'Geometric Analysis',
				'Harmonic Analysis',
				'Partial Differential Equations',
				'Nonlinear PDEs',
			],
			'Probability and Statistics' => [
				'High-Dimensional Statistics',
				'Probability Theory',
				'Statistical Inference',
				'Stochastic PDEs',
			],
			'Mathematical Physics' => [
				'General Relativity',
				'Hamiltonian Systems',
				'Integrable Systems',
				'Nonlinear Waves',
				'Quantum Field Theory',
				'Quantum Geometry',
				'Random Matrices',
				'Statistical Mechanics',
				'String Theory',
			],
			'Numerical Analysis' => [
				'Approximation Theory',
				'Computational Mechanics',
				'Multiscale Methods',
				'Inverse Problems',
				'Numerical Linear Algebra',
				'Numerical Methods for PDEs',
				'Uncertainty Quantification',
			],
			'Data Science and AI' => [
				'Data Science',
				'Scientific Machine Learning',
				'Theory of Machine Learning',
			],
			'History, Education and Outreach' => [
				'History of Mathematics',
				'Mathematics Education',
				'Philosophy of Mathematics',
				'Public Engagement',
			],
		];

		foreach ($formats as $term) {
			if (!term_exists($term, self::TAX_FORMAT)) {
				wp_insert_term($term, self::TAX_FORMAT);
			}
		}
		
		foreach ($institutions as $institution) {
			$term_by_slug = get_term_by(
				'slug',
				$institution['slug'],
				self::TAX_INSTITUTION
			);
		
			if ($term_by_slug) {
				wp_update_term(
					(int) $term_by_slug->term_id,
					self::TAX_INSTITUTION,
					[
						'name' => $institution['name'],
						'slug' => $institution['slug'],
					]
				);
		
				continue;
			}
		
			$term_by_name = get_term_by(
				'name',
				$institution['name'],
				self::TAX_INSTITUTION
			);
		
			if ($term_by_name) {
				wp_update_term(
					(int) $term_by_name->term_id,
					self::TAX_INSTITUTION,
					[
						'name' => $institution['name'],
						'slug' => $institution['slug'],
					]
				);
		
				continue;
			}
		
			wp_insert_term(
				$institution['name'],
				self::TAX_INSTITUTION,
				[
					'slug' => $institution['slug'],
				]
			);
		}

		foreach ($languages as $term) {
			if (!term_exists($term, self::TAX_LANGUAGE)) {
				wp_insert_term($term, self::TAX_LANGUAGE);
			}
		}
		
		foreach ($modalities as $term) {
			if (!term_exists($term, self::TAX_MODALITY)) {
				wp_insert_term($term, self::TAX_MODALITY);
			}
		}

		foreach ($topics as $parent_name => $children) {
			$parent_id = self::ensure_term(self::TAX_TOPIC, $parent_name);

			if (!$parent_id) {
				continue;
			}

			foreach ($children as $child_name) {
				self::ensure_term(self::TAX_TOPIC, $child_name, $parent_id);
			}
		}
	}

	private static function ensure_term(string $taxonomy, string $name, int $parent = 0): int {
		$existing = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'name'       => $name,
			'parent'     => $parent,
		]);

		if (!is_wp_error($existing) && !empty($existing)) {
			return (int) $existing[0]->term_id;
		}

		$inserted = wp_insert_term($name, $taxonomy, [
			'parent' => $parent,
		]);

		if (is_wp_error($inserted)) {
			return 0;
		}

		return (int) $inserted['term_id'];
	}

	public static function get_venue_data(): array {
		return [
			'sissa' => [
				'label' => 'SISSA',
				'buildings' => [
					'SISSA Main Building – A' => [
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
				'label' => 'ICTP',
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

	public static function sanitize_datetime_utc($value): string {
		$value = is_string($value) ? trim($value) : '';

		if ($value === '') {
			return '';
		}

		try {
			$utc_tz = new DateTimeZone('UTC');
			$dt     = new DateTime($value, $utc_tz);
			$dt->setTimezone($utc_tz);

			return $dt->format('Y-m-d H:i:s');
		} catch (Exception $e) {
			return '';
		}
	}

	public static function convert_utc_mysql_to_trieste_display(string $input, string $format = 'Y-m-d H:i'): string {
		$input = trim($input);

		if ($input === '') {
			return '';
		}

		try {
			$utc_tz     = new DateTimeZone('UTC');
			$trieste_tz = new DateTimeZone('Europe/Rome');

			$dt = new DateTime($input, $utc_tz);
			$dt->setTimezone($trieste_tz);

			return $dt->format($format);
		} catch (Exception $e) {
			return '';
		}
	}

	public static function convert_utc_mysql_to_trieste_datetime_local(string $input): string {
		$input = trim($input);

		if ($input === '') {
			return '';
		}

		try {
			$utc_tz     = new DateTimeZone('UTC');
			$trieste_tz = new DateTimeZone('Europe/Rome');

			$dt = new DateTime($input, $utc_tz);
			$dt->setTimezone($trieste_tz);

			return $dt->format('Y-m-d\TH:i');
		} catch (Exception $e) {
			return '';
		}
	}

	public static function sanitize_people_group(mixed $people) : array {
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
			$email = isset($person['email']) ? sanitize_email($person['email']) : '';

        	if (
            	$first_name === '' &&
            	$last_name === '' &&
            	$affiliation === '' &&
            	$email === ''
        	) {
            	continue;
        	}

        	$sanitized[] = [
            	'first_name' => $first_name,
            	'last_name' => $last_name,
            	'affiliation' => $affiliation,
            	'email' => $email,
        	];
    	}

    	return $sanitized;
	}

	public static function get_topics_template_data(int $post_id = 0): array {
		$all_topics = get_terms([
			'taxonomy'   => self::TAX_TOPIC,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		]);
	
		$current_terms = [];
	
		if ($post_id > 0) {
			$current_terms = wp_get_post_terms($post_id, self::TAX_TOPIC, ['fields' => 'ids']);
			$current_terms = is_wp_error($current_terms) ? [] : array_map('intval', $current_terms);
		}
	
		if (is_wp_error($all_topics) || empty($all_topics)) {
			return [
				'has_topics' => false,
				'parent_topics' => [],
				'child_topics_by_parent' => [],
				'current_terms' => $current_terms,
			];
		}
	
		$parent_topics = [];
		$child_topics_by_parent = [];
	
		foreach ($all_topics as $topic) {
			if ((int) $topic->parent === 0) {
				$parent_topics[$topic->term_id] = $topic;
			} else {
				$child_topics_by_parent[$topic->parent][] = $topic;
			}
		}
	
		return [
			'has_topics' => true,
			'parent_topics' => $parent_topics,
			'child_topics_by_parent' => $child_topics_by_parent,
			'current_terms' => $current_terms,
		];
	}
}
