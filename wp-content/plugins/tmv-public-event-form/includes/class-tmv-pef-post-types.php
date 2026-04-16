<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Post_Types {
	const CPT = 'event';
	const TAX_FORMAT = 'format';
	const TAX_INSTITUTION = 'institution';
	const TAX_LANGUAGE = 'language';
	const TAX_MODALITY = 'modality';
	const TAX_TOPIC = 'topic';
	const META_CONTACT_EMAIL = 'contact_email';
	const META_DATETIME_START = 'datetime_start';
	const META_DATETIME_END = 'datetime_end';
	const META_ONLINE_PLATFORM = 'online_platform';
	const META_ONLINE_URL = 'online_url';
	const META_ONLINE_NOTES = 'online_notes';
	const META_ORGANIZERS = 'organizers';
	const META_SPEAKERS = 'speakers';
	const META_VENUE_NAME = 'venue_name';
	const META_VENUE_BUILDING = 'venue_building';
	const META_VENUE_ROOM = 'venue_room';
	const META_VENUE_ADDRESS = 'venue_address';
	const META_VENUE_URL = 'venue_url';
	const META_URL  = 'event_url';

	public static function register(): void {
		register_post_type(self::CPT, [
			'labels' => [
				'name'          => 'Events',
				'singular_name' => 'Event',
			],
			'public'       => true,
			'show_in_rest' => true,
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
				'parent_item'       => 'Parent Format',
				'parent_item_colon' => 'Parent Format:',
				'edit_item'         => 'Edit Format',
				'update_item'       => 'Update Format',
				'add_new_item'      => 'Add New Format',
				'new_item_name'     => 'New Format Name',
				'menu_name'         => 'Formats',
			],
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'meta_box_cb'       => false,
		]);

		register_taxonomy(self::TAX_INSTITUTION, [self::CPT], [
			'labels' => [
				'name'              => 'Institutions',
				'singular_name'     => 'Institution',
				'search_items'      => 'Search Institutions',
				'all_items'         => 'All Institutions',
				'parent_item'       => 'Parent Institution',
				'parent_item_colon' => 'Parent Institution:',
				'edit_item'         => 'Edit Institution',
				'update_item'       => 'Update Institution',
				'add_new_item'      => 'Add New Institution',
				'new_item_name'     => 'New Institution Name',
				'menu_name'         => 'Institutions',
			],
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'meta_box_cb'       => false,
		]);

		register_taxonomy(self::TAX_LANGUAGE, [self::CPT], [
			'labels' => [
				'name'              => 'Languages',
				'singular_name'     => 'Language',
				'search_items'      => 'Search Languages',
				'all_items'         => 'All Languages',
				'parent_item'       => 'Parent Language',
				'parent_item_colon' => 'Parent Language:',
				'edit_item'         => 'Edit Language',
				'update_item'       => 'Update Language',
				'add_new_item'      => 'Add New Language',
				'new_item_name'     => 'New Language Name',
				'menu_name'         => 'Languages',
			],
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => false,
			'hierarchical'      => false,
			'meta_box_cb'       => false,
		]);
		
		register_taxonomy(self::TAX_MODALITY, [self::CPT], [
			'labels' => [
				'name'              => 'Modalities',
				'singular_name'     => 'Modality',
				'search_items'      => 'Search Modalities',
				'all_items'         => 'All Modalities',
				'parent_item'       => 'Parent Modality',
				'parent_item_colon' => 'Parent Modality:',
				'edit_item'         => 'Edit Modality',
				'update_item'       => 'Update Modality',
				'add_new_item'      => 'Add New Modality',
				'new_item_name'     => 'New Modality Name',
				'menu_name'         => 'Modalities',
			],
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'meta_box_cb'       => false,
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
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'meta_box_cb' => false,
		]);
	}

	public static function register_meta(): void {
		register_post_meta(self::CPT, self::META_CONTACT_EMAIL, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_email',
			'auth_callback'     => '__return_true',
		]);
		
		register_post_meta(self::CPT, self::META_DATETIME_START, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => [__CLASS__, 'sanitize_datetime_utc'],
			'auth_callback'     => '__return_true',
		]);
		
		register_post_meta(self::CPT, self::META_DATETIME_END, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => [__CLASS__, 'sanitize_datetime_utc'],
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_ONLINE_PLATFORM, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_ONLINE_URL, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'esc_url_raw',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_ONLINE_NOTES, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_textarea_field',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_ORGANIZERS, [
			'type'              => 'array',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => [__CLASS__, 'sanitize_people_group'],
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_SPEAKERS, [
			'type'              => 'array',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => [__CLASS__, 'sanitize_people_group'],
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_VENUE_NAME, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_VENUE_BUILDING, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_VENUE_ROOM, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_VENUE_ADDRESS, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_VENUE_URL, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'esc_url_raw',
			'auth_callback'     => '__return_true',
		]);

		register_post_meta(self::CPT, self::META_URL, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'esc_url_raw',
			'auth_callback'     => '__return_true',
		]);
	}

	public static function ensure_default_terms(): void {
		$formats = ['Colloquium', 'Conference', 'Course', 'Lecture', 'Masterclass', 'Outreach Event', 'Public Lecture', 'School', 'Seminar', 'Symposium', 'Tutorial', 'Workshop'];
		$institutions = ['SISSA', 'ICTP', 'University of Trieste'];
		$languages = ['English', 'Italian'];
		$modalities = ['in-person', 'hybrid', 'online'];		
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
		
		foreach ($institutions as $term) {
			if (!term_exists($term, self::TAX_INSTITUTION)) {
				wp_insert_term($term, self::TAX_INSTITUTION);
			}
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

	public static function sanitize_people_group($people) {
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
}
