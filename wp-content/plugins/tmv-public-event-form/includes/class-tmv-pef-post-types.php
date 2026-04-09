<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Post_Types {
	const CPT = 'event';
	const TAX_FORMAT = 'format';
	const TAX_INSTITUTION = 'institution';
	const TAX_MODALITY = 'modality';
	const TAX_TOPIC = 'topic';
	const META_DATE_START = 'event_date_start_utc';
	const META_DATE_END = 'event_date_end_utc';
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
			'hierarchical'      => true,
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
			'hierarchical'      => true,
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
			'hierarchical'      => true,
			'meta_box_cb'       => false,
		]);

		register_taxonomy(self::TAX_TOPIC, [self::CPT], [
			'labels' => [
				'name'          => 'Topics',
				'singular_name' => 'Topic',
			],
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
		]);
	}

	public static function register_meta(): void {
		register_post_meta(self::CPT, self::META_DATE_START, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => [__CLASS__, 'sanitize_datetime_utc'],
			'auth_callback'     => '__return_true',
		]);
		
		register_post_meta(self::CPT, self::META_DATE_END, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => [__CLASS__, 'sanitize_datetime_utc'],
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
		$formats = ['conference', 'course', 'dissemination event', 'lecture', 'seminar', 'workshop'];
		$institutions = ['SISSA', 'ICTP', 'UNITS'];
		$modalities = ['in-person', 'hybrid', 'online'];
		$topics = ['ALGEBRA', 'CALCULUS', 'GEOMETRY'];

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
		
		foreach ($modalities as $term) {
			if (!term_exists($term, self::TAX_MODALITY)) {
				wp_insert_term($term, self::TAX_MODALITY);
			}
		}

		foreach ($topics as $term) {
			if (!term_exists($term, self::TAX_TOPIC)) {
				wp_insert_term($term, self::TAX_TOPIC);
			}
		}
	}

	public static function sanitize_datetime_utc($value): string {
		$value = is_string($value) ? trim($value) : '';
		if ($value === '') {
			return '';
		}

		try {
			$dt = new DateTime($value, new DateTimeZone('UTC'));
			$dt->setTimezone(new DateTimeZone('UTC'));
			return $dt->format('Y-m-d H:i:s');
		} catch (Exception $e) {
			return '';
		}
	}

	public static function convert_datetime_local_to_utc_mysql(string $input): string {
		$input = trim($input);
		if ($input === '') {
			return '';
		}

		try {
			$dt = new DateTime($input, new DateTimeZone('UTC'));
			$dt->setTimezone(new DateTimeZone('UTC'));
			return $dt->format('Y-m-d H:i:s');
		} catch (Exception $e) {
			return '';
		}
	}
}