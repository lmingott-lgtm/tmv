<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ==============================================================================================
   TMV EM ADMIN COLUMNS
-------------------------------------------------------------------------------------------------
   Manages columns, sorting, and custom filters of the Event list in the WordPress back-office
============================================================================================== */

final class TMV_EM_Admin_Columns {

	/* REGISTER EVERY HOOK NEEDED BY THE ADMIN COLUMNS INTERFACE */
	public static function init(): void {

		/* Columns */
		add_filter('manage_' . TMV_EM_Event_Types::CPT . '_posts_columns', [__CLASS__, 'add_admin_columns']);
		add_action('manage_' . TMV_EM_Event_Types::CPT . '_posts_custom_column', [__CLASS__, 'render_admin_columns'], 10, 2);
		add_filter('manage_edit-' . TMV_EM_Event_Types::CPT . '_sortable_columns', [__CLASS__, 'register_sortable_columns']);

		/* Editorial status */
		add_filter('display_post_states', [__CLASS__, 'remove_default_post_states'], 10, 2);

		/* Filters and sorting */
		add_action('restrict_manage_posts', [__CLASS__, 'render_admin_filters']);
		add_action('pre_get_posts', [__CLASS__, 'filter_admin_query']);

		/* Assets */
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
	}


	/* ENQUEUE THE SHARED CSS STYLE ON THE EVENT LIST SCREEN ONLY */
	public static function enqueue_admin_assets(string $hook_suffix): void {
		/* Every list table in the back-office is served by edit.php */
		if ($hook_suffix !== 'edit.php') {
			return;
		}

		$screen = get_current_screen();

		/* Make sure the list being displayed is the event one */
		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
	}


	/* REGISTER EVERY CUSTOM ADMIN COLUMN OF THE EVENT LIST TABLE, IN DISPLAY ORDER */
	public static function add_admin_columns(array $columns): array {
		return [
			'cb'                       => $columns['cb'] ?? '',
			'title'                    => $columns['title'] ?? __('Title', 'tmv-event-manager'),
			'author'                   => $columns['author'] ?? __('Author', 'tmv-event-manager'),
			'tmv_status'               => __('Status', 'tmv-event-manager'),
			'tmv_submission_timestamp' => __('Submitted on', 'tmv-event-manager'),
			'tmv_datetime'             => __('Date and Time', 'tmv-event-manager'),
			'tmv_institutions'         => __('Institutions', 'tmv-event-manager'),
			'tmv_event_types'          => __('Event Type', 'tmv-event-manager'),
		];
	}


	/* RENDER THE CONTENT OF EACH CUSTOM ADMIN COLUMN */
	public static function render_admin_columns(string $column, int $post_id): void {
		echo match ($column) {
			'tmv_status'               => self::get_status_column($post_id),
			'tmv_submission_timestamp' => esc_html(get_the_date(get_option('date_format') . ' ' . get_option('time_format'), $post_id)),
			'tmv_datetime'             => self::get_datetime_column($post_id),
			'tmv_institutions'         => self::get_institutions_column($post_id),
			'tmv_event_types'          => self::get_event_types_column($post_id),
			default                    => '', /* Native columns are rendered by WordPress itself */
		};
	}


	/* RETURN THE PUBLICATION STATUS AND THE EDITORIAL FLAG OF ONE EVENT, AS TWO BADGES */
	private static function get_status_column(int $post_id): string {
		$status = (string) get_post_status($post_id);

		/* Publication status badge */
		$output = '<span class="tmv-badge tmv-badge--small tmv-status-badge tmv-status-badge--'
			. esc_attr($status)
			. '">'
			. esc_html(TMV_EM_Event_Types::get_status_label($status))
			. '</span>';

		$flag        = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);
		$flag_labels = TMV_EM_Event_Types::get_editorial_flag_labels();

		/* Editorial flag badge, added only when the stored flag is a known one */
		if (isset($flag_labels[$flag])) {
			$output .= '<br><span class="tmv-badge tmv-badge--small tmv-badge--admin">'
				. esc_html($flag_labels[$flag])
				. '</span>';
		}

		return $output;
	}


	/* RETURN EVERY OCCURRENCE OF ONE EVENT, AS A LIST OF START AND END DATES */
	private static function get_datetime_column(int $post_id): string {
		$occurrences = TMV_EM_Event_Datetime::get_event_occurrences($post_id);

		if (empty($occurrences)) {
			return '—';
		}

		$show_occurrence_number = count($occurrences) > 1; /* Numbering only makes sense on multi-occurrence events */
		$rows                   = [];

		foreach ($occurrences as $index => $occurrence) {
			$row = '';

			if ($show_occurrence_number) {
				$row .= '<strong>' . esc_html(sprintf(__('Occurrence %d', 'tmv-event-manager'), $index + 1)) . '</strong><br>';
			}

			$datetime_format = !empty($occurrence['has_time']) ? 'Y-m-d H:i' : 'Y-m-d'; /* Date-only occurrences hide the time */

			/* Stored values are UTC and must be converted to the site timezone before display */
			$row .= esc_html__('Start:', 'tmv-event-manager') . ' '
				. esc_html(TMV_EM_Event_Datetime::utc_to_local((string) $occurrence['start'], $datetime_format))
				. '<br>' . esc_html__('End:', 'tmv-event-manager') . ' '
				. esc_html(TMV_EM_Event_Datetime::utc_to_local((string) $occurrence['end'], $datetime_format));

			$rows[] = $row;
		}

		return implode('<br><br>', $rows);
	}


	/* RETURN THE INSTITUTIONS ASSIGNED TO ONE EVENT, AS A COMMA-SEPARATED LIST OF SHORT LABELS */
	private static function get_institutions_column(int $post_id): string {
		$terms = get_the_terms($post_id, TMV_EM_Event_Types::TAX_INSTITUTION);

		if (!is_array($terms) || $terms === []) {
			return '—';
		}

		/* Institutions are displayed through their short label, not their term name */
		$institution_labels = array_map(
			static function (WP_Term $term): string {
				return TMV_EM_Event_Types::get_venue_label($term->slug, true);
			},
			$terms
		);

		return esc_html(implode(', ', $institution_labels));
	}


	/* RETURN THE EVENT TYPE ASSIGNED TO ONE EVENT */
	private static function get_event_types_column(int $post_id): string {
		$event_type = TMV_EM_Event_Relationships::get_event_type_term($post_id);

		return $event_type instanceof WP_Term ? esc_html($event_type->name) : '—';
	}


	/* REMOVE THE DEFAULT "— DRAFT" AND "— PENDING" SUFFIXES FROM THE EVENT TITLE */
	/* NOTE: The same information is already displayed by the dedicated Status column */
	public static function remove_default_post_states(array $post_states, WP_Post $post): array {
		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return $post_states;
		}

		unset($post_states['draft']);
		unset($post_states['pending']);

		return $post_states;
	}


	/* REGISTER WHICH CUSTOM ADMIN COLUMNS CAN BE SORTED BY CLICKING ON THE COLUMN HEADER */
	public static function register_sortable_columns(array $columns): array {
		$columns['tmv_submission_timestamp'] = 'date';         /* Sorted by the native post date */
		$columns['tmv_datetime']             = 'tmv_datetime'; /* Sorted by the custom occurrence meta, see apply_admin_sorting() */

		return $columns;
	}


	/* APPLY THE SELECTED SORTING AND FILTERS TO THE ADMIN EVENT LIST QUERY */
	public static function filter_admin_query(\WP_Query $query): void {
		/* Only the main back-office query building the event list must be altered */
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		if (!in_array(TMV_EM_Event_Types::CPT, (array) $query->get('post_type'), true)) {
			return;
		}

		self::apply_admin_sorting($query);
		self::apply_admin_filters($query);
	}


	/* MODIFY THE ADMIN QUERY WHEN THE OCCURRENCE DATE COLUMN IS SELECTED FOR SORTING */
	private static function apply_admin_sorting(\WP_Query $query): void {
		if ($query->get('orderby') !== 'tmv_datetime') {
			return;
		}

		$order = strtoupper((string) $query->get('order')) === 'DESC' ? 'DESC' : 'ASC';

		$query->set('meta_query', [
			'relation' => 'AND',

			'occurrence_start' => [
				'key'     => TMV_EM_Event_Types::META_DATETIME_START,
				'compare' => 'EXISTS',
				'type'    => 'DATETIME',
			],

			'occurrence_end' => [
				'key'     => TMV_EM_Event_Types::META_DATETIME_END,
				'compare' => 'EXISTS',
				'type'    => 'DATETIME',
			],
		]);

		/* Start datetime first, end datetime as tie-breaker, both in the requested direction */
		$query->set('orderby', [
			'occurrence_start' => $order,
			'occurrence_end'   => $order,
		]);

		$query->set('order', $order);
	}


	/* RENDER THE CUSTOM FILTER DROPDOWNS DISPLAYED ABOVE THE ADMIN LIST TABLE */
	public static function render_admin_filters(string $post_type): void {
		if ($post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		/* Read back the currently active filters, so that each dropdown keeps its selection */
		$selected_author      = isset($_GET['tmv_author']) ? absint(wp_unslash($_GET['tmv_author'])) : 0;
		$selected_institution = isset($_GET['tmv_institution']) ? sanitize_title(wp_unslash($_GET['tmv_institution'])) : '';
		$selected_event_type  = isset($_GET['tmv_event_type']) ? sanitize_title(wp_unslash($_GET['tmv_event_type'])) : '';
		$selected_status      = isset($_GET['tmv_status']) ? sanitize_key(wp_unslash($_GET['tmv_status'])) : '';

		/* NOTE: None of these dropdowns has a visible label, so each carries one for screen readers
		   only, the way the native WordPress filters do: without it the control is announced as an
		   unnamed combo box */
		/* Author filter, limited to the users who can edit posts */
		printf(
			'<label class="screen-reader-text" for="tmv_author">%s</label>',
			esc_html__('Filter by author', 'tmv-event-manager')
		);

		wp_dropdown_users([
			'name'            => 'tmv_author',
			'show_option_all' => __('All authors', 'tmv-event-manager'),
			'selected'        => $selected_author,
			'capability'      => 'edit_tmv_events',
			'orderby'         => 'display_name',
			'order'           => 'ASC',
		]);

		/* Publication status filter */
		$status_options = [
			''        => __('All statuses', 'tmv-event-manager'),
			'draft'   => __('Draft', 'tmv-event-manager'),
			'pending' => __('Pending Review', 'tmv-event-manager'),
			'publish' => __('Published', 'tmv-event-manager'),
		];

		printf(
			'<label class="screen-reader-text" for="tmv_status">%s</label>',
			esc_html__('Filter by status', 'tmv-event-manager')
		);
		
		echo '<select name="tmv_status" id="tmv_status">';

		foreach ($status_options as $value => $label) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr($value),
				selected($selected_status, $value, false),
				esc_html($label)
			);
		}

		echo '</select>';

		/* Taxonomy filters */
		self::render_taxonomy_filter(
			TMV_EM_Event_Types::TAX_INSTITUTION,
			'tmv_institution',
			$selected_institution,
			__('All institutions', 'tmv-event-manager'),
			__('Filter by institution', 'tmv-event-manager')
		);

		self::render_taxonomy_filter(
			TMV_EM_Event_Types::TAX_EVENT_TYPE,
			'tmv_event_type',
			$selected_event_type,
			__('All event types', 'tmv-event-manager'),
			__('Filter by event type', 'tmv-event-manager')
		);
	}


	/* RENDER ONE SLUG-BASED TAXONOMY FILTER DROPDOWN */
	/* NOTE: wp_dropdown_categories() compares its "selected" argument with the term ID even when
	   value_field is set to "slug", so the selected option would never be marked */
	private static function render_taxonomy_filter(string $taxonomy, string $name, string $selected_slug, string $all_label, string $field_label): void {
		$terms = TMV_EM_Event_Types::get_taxonomy_terms($taxonomy);

		/* An empty vocabulary produces no dropdown at all */
		if ($terms === []) {
			return;
		}

		printf(
			'<label class="screen-reader-text" for="%s">%s</label>',
			esc_attr($name),
			esc_html($field_label)
		);

		printf('<select name="%1$s" id="%1$s">', esc_attr($name));

		/* Neutral option resetting the filter */
		printf(
			'<option value=""%s>%s</option>',
			selected($selected_slug, '', false),
			esc_html($all_label)
		);

		foreach ($terms as $term) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr($term->slug),
				selected($selected_slug, $term->slug, false),
				esc_html($term->name)
			);
		}

		echo '</select>';
	}


	/* APPLY THE SELECTED ADMIN FILTERS TO THE EVENT QUERY */
	private static function apply_admin_filters(\WP_Query $query): void {
		$author = isset($_GET['tmv_author']) ? absint(wp_unslash($_GET['tmv_author'])) : 0;

		if ($author > 0) {
			$query->set('author', $author);
		}

		$status = isset($_GET['tmv_status']) ? sanitize_key(wp_unslash($_GET['tmv_status'])) : '';

		/* Only the three statuses offered by the dropdown are accepted */
		if (in_array($status, ['draft', 'pending', 'publish'], true)) {
			$query->set('post_status', $status);
		}

		$taxonomy_filters = [
			'tmv_institution' => TMV_EM_Event_Types::TAX_INSTITUTION,
			'tmv_event_type'  => TMV_EM_Event_Types::TAX_EVENT_TYPE,
		];

		/* Start from the taxonomy conditions the query already carries, so that none is lost */
		$existing_tax_query = $query->get('tax_query');
		$tax_query          = is_array($existing_tax_query) ? $existing_tax_query : [];

		foreach ($taxonomy_filters as $parameter => $taxonomy) {
			$term_slug = isset($_GET[$parameter]) ? sanitize_title(wp_unslash($_GET[$parameter])) : '';

			if (in_array($term_slug, ['', '0'], true)) {
				continue;
			}

			$tax_query[] = [
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $term_slug,
			];
		}

		if ($tax_query !== []) {
			$query->set('tax_query', $tax_query);
		}
	}
}
