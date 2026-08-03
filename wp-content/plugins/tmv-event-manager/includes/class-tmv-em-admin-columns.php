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

	/* Register all hooks needed for the admin columns interface */
	public static function init(): void {
		
		add_filter('manage_' . TMV_EM_Event_Types::CPT . '_posts_columns', [__CLASS__, 'add_admin_columns']);
		add_action('manage_' . TMV_EM_Event_Types::CPT . '_posts_custom_column', [__CLASS__, 'render_admin_columns'], 10, 2);
		
		add_filter('display_post_states', [__CLASS__, 'remove_default_post_states'], 10, 2);
		add_action('transition_post_status', [__CLASS__, 'clear_editorial_flags_on_final_status'], 10, 3);

		add_filter('manage_edit-' . TMV_EM_Event_Types::CPT . '_sortable_columns', [__CLASS__, 'register_sortable_columns']);
		add_action('pre_get_posts', [__CLASS__, 'handle_admin_sorting']);

		add_action('restrict_manage_posts', [__CLASS__, 'render_admin_filters']);
		add_action('pre_get_posts', [__CLASS__, 'apply_admin_filters']);

		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
	}

	/* Enqueue shared CSS style */
	public static function enqueue_admin_assets(string $hook_suffix): void {
		$screen = get_current_screen();

		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
		$css_file    = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';

		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($css_file) ? filemtime($css_file) : false
		);
	}

	/* Register all custom admin columns for the event list table */
	public static function add_admin_columns(array $columns): array {
		return [
			'cb'                       	=> $columns['cb'] ?? '',
			'title'                    	=> $columns['title'] ?? 'Title',
			'author'                   	=> $columns['author'] ?? 'Author',
			'tmv_status'				=> 'Status',
			'tmv_submission_timestamp' 	=> 'Submitted on',
			'tmv_datetime'       		=> 'Date and Time',
			'tmv_institutions'         	=> 'Institutions',
			'tmv_event_types'         	=> 'Event Type',
		];
	}

	/* Render the content of each custom admin column */
	public static function render_admin_columns(string $column, int $post_id): void {
		
		/* Editorial status + flag */
		if ($column === 'tmv_status') {
			$status = get_post_status($post_id);

			$status_labels = [
				'draft'   => 'Draft',
				'pending' => 'Pending Review',
				'publish' => 'Published',
			];

			echo esc_html($status_labels[$status] ?? '—');

			$flag = self::get_editorial_flag($post_id);

			if ($flag !== '') {
				$flag_labels = self::get_editorial_flag_labels();

				if (isset($flag_labels[$flag])) {
					echo '<br><span class="tmv-badge tmv-badge--small tmv-badge--flag tmv-badge--admin">';
					echo esc_html($flag_labels[$flag]);
					echo '</span>';
				}
			}

			return;
		}

		/* Submitted on */
		if ($column === 'tmv_submission_timestamp') {
			$submitted = get_post($post_id);
			echo $submitted ? esc_html(get_the_date('Y-m-d H:i', $submitted)) : '—';
			return;
		}

		/* Date and Time */
		if ($column === 'tmv_datetime') {
			$occurrences = TMV_EM_Event_Datetime::get_event_occurrences($post_id);
		
			if (empty($occurrences)) {
				echo '—';
				return;
			}
		
			foreach ($occurrences as $index => $occurrence) {
				$display_start = TMV_EM_Event_Datetime::utc_to_local((string) $occurrence['start']);
				$display_end = TMV_EM_Event_Datetime::utc_to_local((string) $occurrence['end']);
		
				if ($index > 0) {
					echo '<br><br>';
				}
		
				if (count($occurrences) > 1) {
					echo '<strong>' . esc_html('Occurrence ' . ($index + 1)) . '</strong><br>';
				}
		
				echo 'Start: ' . esc_html($display_start) . '<br>End: ' . esc_html($display_end);
			}
		
			return;
		}

		/* Institutions */
		if ($column === 'tmv_institutions') {
			$terms = get_the_terms($post_id, TMV_EM_Event_Types::TAX_INSTITUTION);
		
			if (empty($terms) || is_wp_error($terms)) {
				echo '—';
				return;
			}
		
			$institutions = array_map(
				static function ($term) {
					return TMV_EM_Event_Types::get_venue_label($term->slug, true);
				},
				$terms
			);
		
			echo esc_html(implode(', ', $institutions));
			return;
		}

		/* Event types */
		if ($column === 'tmv_event_types') {
			$terms = get_the_terms($post_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);

			if (empty($terms) || is_wp_error($terms)) {
				echo '—';
				return;
			}

			echo esc_html($terms[0]->name);
			return;
		}
	}

	/* Remove default "— Draft" and "— Pending" from event title */
	public static function remove_default_post_states(array $post_states, WP_Post $post): array {
		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return $post_states;
		}
		unset($post_states['draft']);
		unset($post_states['pending']);
		return $post_states;
	}

	/* Clear temporary editorial flags when an event is published or trashed */
	public static function clear_editorial_flags_on_final_status(string $new_status, string $old_status, WP_Post $post): void {
		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		if (!in_array($new_status, ['publish', 'trash'], true)) {
			return;
		}

		if ($old_status === $new_status) {
			return;
		}

		$flag = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		if (!TMV_EM_Event_Types::is_valid_editorial_flag($flag)) {
			return;
		}

		delete_post_meta($post->ID, TMV_EM_Event_Types::META_EDITORIAL_FLAG);
	}

	/* Return the editorial flag assigned to an event, if valid */
	private static function get_editorial_flag(int $post_id): string {
		$flag = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);
		return TMV_EM_Event_Types::is_valid_editorial_flag($flag) ? $flag : '';
	}

	/* Return labels for editorial flags shown in the Status column */
	private static function get_editorial_flag_labels(): array {
		return [
			TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION 		=> 'Needs correction',
			TMV_EM_Event_Types::FLAG_CORRECTION_SUBMITTED 	=> 'Correction submitted',
			TMV_EM_Event_Types::FLAG_CRITICAL_UPDATE  		=> 'Critical update',
			TMV_EM_Event_Types::FLAG_RESTORED         		=> 'Restored',
		];
	}

	/* Register which custom admin columns can be sorted by clicking on the column header */
	public static function register_sortable_columns(array $columns): array {
		$columns['tmv_submission_timestamp'] = 'date';
		$columns['tmv_datetime'] = 'tmv_datetime';

		return $columns;
	}

	/* Modify the admin query when a sortable custom column is selected */
	public static function handle_admin_sorting(\WP_Query $query): void {
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		if (($query->get('post_type') ?? '') !== TMV_EM_Event_Types::CPT) {
			return;
		}

		if ($query->get('orderby') === 'tmv_datetime') {
			$query->set('meta_key', TMV_EM_Event_Types::META_DATETIME_START);
			$query->set('orderby', 'meta_value');
		}
	}

	/* Render custom filter dropdowns above the admin list table */
	public static function render_admin_filters(string $post_type): void {
		if ($post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
		$selected_author = isset($_GET['tmv_author']) ? absint(wp_unslash($_GET['tmv_author'])) : 0;
		$selected_institution = isset($_GET['tmv_institution']) ? sanitize_text_field(wp_unslash($_GET['tmv_institution'])) : '';
		$selected_event_type = isset($_GET['tmv_event_type']) ? sanitize_text_field(wp_unslash($_GET['tmv_event_type'])) : '';
		$selected_status = isset($_GET['tmv_status']) ? sanitize_key(wp_unslash($_GET['tmv_status'])) : '';
	
		wp_dropdown_users([
			'name'              => 'tmv_author',
			'show_option_all'   => 'All authors',
			'selected'          => $selected_author,
			'capability'        => 'edit_posts',
			'orderby'           => 'display_name',
			'order'             => 'ASC',
		]);

		$status_options = [
			''        => 'All statuses',
			'draft'   => 'Draft',
			'pending' => 'Pending Review',
			'publish' => 'Published',
		];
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
	
		wp_dropdown_categories([
			'show_option_all' => 'All institutions',
			'taxonomy'        => TMV_EM_Event_Types::TAX_INSTITUTION,
			'name'            => 'tmv_institution',
			'orderby'         => 'name',
			'selected'        => $selected_institution,
			'hierarchical'    => false,
			'value_field'     => 'slug',
			'hide_empty'      => false,
		]);

		wp_dropdown_categories([
			'show_option_all' => 'All event types',
			'taxonomy'        => TMV_EM_Event_Types::TAX_EVENT_TYPE,
			'name'            => 'tmv_event_type',
			'orderby'         => 'name',
			'selected'        => $selected_event_type,
			'hierarchical'    => false,
			'value_field'     => 'slug',
			'hide_empty'      => false,
		]);
	}

	/* Apply the selected admin filters to the event query */
	public static function apply_admin_filters(\WP_Query $query): void {
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}
	
		if (($query->get('post_type') ?? '') !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
		$author = isset($_GET['tmv_author']) ? absint(wp_unslash($_GET['tmv_author'])) : 0;
		if ($author > 0) {
			$query->set('author', $author);
		}

		$status = isset($_GET['tmv_status']) ? sanitize_key(wp_unslash($_GET['tmv_status'])) : '';
		$allowed_statuses = ['draft', 'pending', 'publish'];
		if (in_array($status, $allowed_statuses, true)) {
			$query->set('post_status', $status);
		}

		$institution = isset($_GET['tmv_institution']) ? sanitize_text_field(wp_unslash($_GET['tmv_institution'])) : '';

		if (!in_array($institution, ['', '0'], true)) {
			$tax_query = (array) $query->get('tax_query');

			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_INSTITUTION,
				'field'    => 'slug',
				'terms'    => $institution,
			];

			$query->set('tax_query', $tax_query);
		}

		$event_type = isset($_GET['tmv_event_type']) ? sanitize_text_field(wp_unslash($_GET['tmv_event_type'])) : '';

		if (!in_array($event_type, ['', '0'], true)) {
			$tax_query = (array) $query->get('tax_query');

			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_EVENT_TYPE,
				'field'    => 'slug',
				'terms'    => $event_type,
			];

			$query->set('tax_query', $tax_query);
		}
	}
}
