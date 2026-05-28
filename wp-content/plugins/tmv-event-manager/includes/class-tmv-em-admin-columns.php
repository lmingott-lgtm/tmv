<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Columns {
	private const META_EDITORIAL_FLAG = '_tmv_editorial_flag';

	private const FLAG_NEEDS_CORRECTION = 'needs_correction';
	private const FLAG_CORRECTION_SUBMITTED = 'correction_submitted';
	private const FLAG_CRITICAL_UPDATE = 'critical_update';
	private const FLAG_RESTORED = 'restored';

	// Register all hooks needed for the admin columns interface
	public static function init(): void {
		add_filter(
			'manage_' . TMV_EM_Event_Types::CPT . '_posts_columns',
			[__CLASS__, 'add_admin_columns']
		);

		add_action(
			'manage_' . TMV_EM_Event_Types::CPT . '_posts_custom_column',
			[__CLASS__, 'render_admin_columns'],
			10,
			2
		);

		add_filter(
			'display_post_states',
			[__CLASS__, 'remove_default_post_states'],
			10,
			2
		);

		add_action('transition_post_status',
			[__CLASS__, 'clear_editorial_flags_on_final_status'],
			10,
			3
		);

		add_filter(
			'manage_edit-' . TMV_EM_Event_Types::CPT . '_sortable_columns',
			[__CLASS__, 'register_sortable_columns']
		);

		add_action('pre_get_posts', [__CLASS__, 'handle_admin_sorting']);

		add_action('restrict_manage_posts', [__CLASS__, 'render_admin_filters']);
		add_action('pre_get_posts', [__CLASS__, 'apply_admin_filters']);
	}

	// Register all custom admin columns for the event list table
	public static function add_admin_columns(array $columns): array {
		return [
			'cb'                       	=> $columns['cb'] ?? '',
			'title'                    	=> $columns['title'] ?? 'Title',
			'author'                   	=> $columns['author'] ?? 'Author',
			'tmv_status'				=> 'Status',
			'tmv_submission_timestamp' 	=> 'Submitted on',
			'tmv_datetime'       		=> 'Date and Time',
			'tmv_institutions'         	=> 'Institutions',
			'tmv_format'         		=> 'Format',
		];
	}

	// Render the content of each custom admin column
	public static function render_admin_columns(string $column, int $post_id): void {
		
		// Editorial status + flag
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
					echo '<br><span style="
						display:inline-block;
						margin-top:4px;
						padding:2px 6px;
						border-radius:999px;
						background:#666666;
						color:#fff;
						font-size:11px;
						line-height:1.4;
						white-space:nowrap;
					">';
					echo esc_html($flag_labels[$flag]);
					echo '</span>';
				}
			}

			return;
		}

		// Submitted on
		if ($column === 'tmv_submission_timestamp') {
			$submitted = get_post($post_id);
			echo $submitted ? esc_html(get_the_date('Y-m-d H:i', $submitted)) : '—';
			return;
		}

		// Date and Time
		if ($column === 'tmv_datetime') {
			$value_start = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START, true);
			$value_end 	 = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END, true);

			if ($value_start === '' && $value_end === '') {
				echo '—';
				return;
			}
			
			$display_start = $value_start !== ''
				? esc_html(TMV_EM_Event_Types::convert_utc_mysql_to_trieste_display($value_start))
				: '—';
			
			$display_end = $value_end !== ''
				? esc_html(TMV_EM_Event_Types::convert_utc_mysql_to_trieste_display($value_end))
				: '—';

			if ($display_start !== '' && $display_end !== '') {
				echo 'Start: ' . esc_html($display_start) . '<br>End: ' . esc_html($display_end);
			} elseif ($display_start !== '') {
				echo 'Start: ' . esc_html($display_start);
			} elseif ($display_end !== '') {
				echo 'End: ' . esc_html($display_end);
			} else {
				echo '—';
			}
			return;
		}

		// Institutions
		if ($column === 'tmv_institutions') {
			$terms = get_the_terms($post_id, TMV_EM_Event_Types::TAX_INSTITUTION);

			if (empty($terms) || is_wp_error($terms)) {
				echo '—';
				return;
			}

			echo esc_html(implode(', ', wp_list_pluck($terms, 'name')));
			return;
		}

		// Format
		if ($column === 'tmv_format') {
			$terms = get_the_terms($post_id, TMV_EM_Event_Types::TAX_FORMAT);

			if (empty($terms) || is_wp_error($terms)) {
				echo '—';
				return;
			}

			echo esc_html(implode(', ', wp_list_pluck($terms, 'name')));
			return;
		}
	}

	// Remove default "— Draft" and "— Pending" from event title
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

		$flag = (string) get_post_meta($post->ID, self::META_EDITORIAL_FLAG, true);

		if (!in_array($flag, [
			self::FLAG_NEEDS_CORRECTION,
			self::FLAG_CORRECTION_SUBMITTED,
			self::FLAG_CRITICAL_UPDATE,
			self::FLAG_RESTORED,
		], true)) {
			return;
		}

		delete_post_meta($post->ID, self::META_EDITORIAL_FLAG);
	}

	// Return the editorial flag assigned to an event, if valid
	private static function get_editorial_flag(int $post_id): string {
		$flag = (string) get_post_meta($post_id, self::META_EDITORIAL_FLAG, true);
		$valid_flags = array_keys(self::get_editorial_flag_labels());

		return in_array($flag, $valid_flags, true) ? $flag : '';
	}

	// Return labels for editorial flags shown in the Status column
	private static function get_editorial_flag_labels(): array {
		return [
			self::FLAG_NEEDS_CORRECTION => 'Needs correction',
			self::FLAG_CORRECTION_SUBMITTED => 'Correction submitted',
			self::FLAG_CRITICAL_UPDATE  => 'Critical update',
			self::FLAG_RESTORED         => 'Restored',
		];
	}

	// Register which custom admin columns can be sorted by clicking on the column header
	public static function register_sortable_columns(array $columns): array {
		$columns['tmv_submission_timestamp'] = 'date';
		$columns['tmv_datetime'] = 'tmv_datetime';

		return $columns;
	}

	// Modify the admin query when a sortable custom column is selected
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

	// Render custom filter dropdowns above the admin list table
	public static function render_admin_filters(string $post_type): void {
		if ($post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
		$selected_author = isset($_GET['tmv_author']) ? absint(wp_unslash($_GET['tmv_author'])) : 0;
		$selected_institution = isset($_GET['tmv_institution']) ? sanitize_text_field(wp_unslash($_GET['tmv_institution'])) : '';
		$selected_format = isset($_GET['tmv_format']) ? sanitize_text_field(wp_unslash($_GET['tmv_format'])) : '';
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
			'show_option_all' => 'All formats',
			'taxonomy'        => TMV_EM_Event_Types::TAX_FORMAT,
			'name'            => 'tmv_format',
			'orderby'         => 'name',
			'selected'        => $selected_format,
			'hierarchical'    => false,
			'value_field'     => 'slug',
			'hide_empty'      => false,
		]);
	}

	// Apply the selected admin filters to the event query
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

		$institution = isset($_GET['tmv_institution'])
			? sanitize_text_field(wp_unslash($_GET['tmv_institution']))
			: '';

		if (!in_array($institution, ['', '0'], true)) {
			$tax_query = (array) $query->get('tax_query');

			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_INSTITUTION,
				'field'    => 'slug',
				'terms'    => $institution,
			];

			$query->set('tax_query', $tax_query);
		}

		$format = isset($_GET['tmv_format'])
			? sanitize_text_field(wp_unslash($_GET['tmv_format']))
			: '';

		if (!in_array($format, ['', '0'], true)) {
			$tax_query = (array) $query->get('tax_query');

			$tax_query[] = [
				'taxonomy' => TMV_EM_Event_Types::TAX_FORMAT,
				'field'    => 'slug',
				'terms'    => $format,
			];

			$query->set('tax_query', $tax_query);
		}
	}
}
