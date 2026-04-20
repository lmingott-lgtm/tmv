<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Columns {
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
			'manage_edit-' . TMV_EM_Event_Types::CPT . '_sortable_columns',
			[__CLASS__, 'register_sortable_columns']
		);

		add_action('pre_get_posts', [__CLASS__, 'handle_admin_sorting']);

		add_action(
			'quick_edit_custom_box',
			[TMV_EM_Admin_Event_Quick_Edit::class, 'render_quick_edit_fields'],
			10,
			2
		);
		
		add_action('admin_enqueue_scripts', [TMV_EM_Admin_Event_Quick_Edit::class, 'enqueue_quick_edit_assets']);
		add_action('save_post_' . TMV_EM_Event_Types::CPT, [TMV_EM_Admin_Event_Quick_Edit::class, 'save_quick_edit_terms']);
	}

	public static function add_admin_columns(array $columns): array {
		return [
			'cb'                       => $columns['cb'] ?? '',
			'title'                    => $columns['title'] ?? 'Title',
			'author'                   => $columns['author'] ?? 'Author',
			'tmv_quick_edit_data'		=> '',
			'tmv_submission_timestamp' => 'Submit Date',
			'tmv_datetime_start'       => 'Start Date',
			'tmv_datetime_end'         => 'End Date',
			'tmv_institutions'         => 'Institutions',
		];
	}

	public static function render_admin_columns(string $column, int $post_id): void {
		if ($column === 'tmv_submission_timestamp') {
			$submitted = get_post($post_id);
			echo $submitted ? esc_html(get_the_date('Y-m-d H:i', $submitted)) : '—';
			return;
		}

		if ($column === 'tmv_quick_edit_data') {
			$format_ids = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_FORMAT, ['fields' => 'ids']);
			$institution_ids = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_INSTITUTION, ['fields' => 'ids']);
			$language_ids = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_LANGUAGE, ['fields' => 'ids']);
			$modality_ids = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_MODALITY, ['fields' => 'ids']);
		
			$data = [
				'format'       => is_wp_error($format_ids) ? [] : array_map('intval', $format_ids),
				'institutions' => is_wp_error($institution_ids) ? [] : array_map('intval', $institution_ids),
				'language'     => is_wp_error($language_ids) ? [] : array_map('intval', $language_ids),
				'modality'     => is_wp_error($modality_ids) ? [] : array_map('intval', $modality_ids),
			];
		
			echo '<div class="tmv-quick-edit-data" data-tmv-quick-edit="' . esc_attr(wp_json_encode($data)) . '" style="display:none;"></div>';
			return;
		}

		if ($column === 'tmv_datetime_start') {
			$value = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START, true);
			echo $value !== ''
				? esc_html(TMV_EM_Event_Types::convert_utc_mysql_to_trieste_display($value))
				: '—';
			return;
		}

		if ($column === 'tmv_datetime_end') {
			$value = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END, true);
			echo $value !== ''
				? esc_html(TMV_EM_Event_Types::convert_utc_mysql_to_trieste_display($value))
				: '—';
			return;
		}

		if ($column === 'tmv_institutions') {
			$terms = get_the_terms($post_id, TMV_EM_Event_Types::TAX_INSTITUTION);

			if (empty($terms) || is_wp_error($terms)) {
				echo '—';
				return;
			}

			echo esc_html(implode(', ', wp_list_pluck($terms, 'name')));
			return;
		}
	}

	public static function register_sortable_columns(array $columns): array {
		$columns['tmv_submission_timestamp'] = 'date';
		$columns['tmv_datetime_start'] = 'tmv_datetime_start';
		$columns['tmv_datetime_end'] = 'tmv_datetime_end';

		return $columns;
	}

	public static function handle_admin_sorting(\WP_Query $query): void {
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		if (($query->get('post_type') ?? '') !== TMV_EM_Event_Types::CPT) {
			return;
		}

		if ($query->get('orderby') === 'tmv_datetime_start') {
			$query->set('meta_key', TMV_EM_Event_Types::META_DATETIME_START);
			$query->set('orderby', 'meta_value');
		}

		if ($query->get('orderby') === 'tmv_datetime_end') {
			$query->set('meta_key', TMV_EM_Event_Types::META_DATETIME_END);
			$query->set('orderby', 'meta_value');
		}
	}
}
