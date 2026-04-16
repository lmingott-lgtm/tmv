<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Admin_Event_Quick_Edit {

	public static function render_quick_edit_fields(string $column_name, string $post_type): void {
		if (!self::is_supported_quick_edit_context($column_name, $post_type)) {
			return;
		}

		wp_nonce_field('tmv_quick_edit_terms', 'tmv_quick_edit_terms_nonce');

		$view_data = self::get_quick_edit_view_data();

		self::render_template('admin/event-quick-edit-fields.php', $view_data);
	}

	public static function enqueue_quick_edit_assets(string $hook): void {
		if (!self::is_supported_admin_screen($hook)) {
			return;
		}

		wp_enqueue_script(
			'tmv-pef-admin-event-quick-edit',
			TMV_PEF_PLUGIN_URL . 'assets/js/admin-event-quick-edit.js',
			['jquery', 'inline-edit-post'],
			TMV_PEF_VERSION,
			true
		);

		wp_enqueue_style(
			'tmv-pef-admin-event-quick-edit',
			TMV_PEF_PLUGIN_URL . 'assets/css/admin-event-quick-edit.css',
			[],
			TMV_PEF_VERSION
		);
	}

	public static function save_quick_edit_terms(int $post_id): void {
		if (!self::can_save($post_id)) {
			return;
		}

		self::save_single_term_from_post(
			$post_id,
			'tmv_quick_edit_format',
			TMV_PEF_Post_Types::TAX_FORMAT
		);

		self::save_single_term_from_post(
			$post_id,
			'tmv_quick_edit_language',
			TMV_PEF_Post_Types::TAX_LANGUAGE
		);

		self::save_single_term_from_post(
			$post_id,
			'tmv_quick_edit_modality',
			TMV_PEF_Post_Types::TAX_MODALITY
		);

		self::save_multiple_terms_from_post(
			$post_id,
			'tmv_quick_edit_institutions',
			TMV_PEF_Post_Types::TAX_INSTITUTION
		);

		self::save_multiple_terms_from_post(
			$post_id,
			'tmv_quick_edit_topics',
			TMV_PEF_Post_Types::TAX_TOPIC
		);
	}

	private static function is_supported_quick_edit_context(string $column_name, string $post_type): bool {
		return $post_type === TMV_PEF_Post_Types::CPT && $column_name === 'tmv_quick_edit_data';
	}

	private static function is_supported_admin_screen(string $hook): bool {
		if ($hook !== 'edit.php') {
			return false;
		}

		$screen = get_current_screen();

		return $screen && $screen->post_type === TMV_PEF_Post_Types::CPT;
	}

	private static function can_save(int $post_id): bool {
		if (
			!isset($_POST['tmv_quick_edit_terms_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_quick_edit_terms_nonce'])),
				'tmv_quick_edit_terms'
			)
		) {
			return false;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return false;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return false;
		}

		return true;
	}

	private static function get_quick_edit_view_data(): array {
		$format_terms = self::get_terms(TMV_PEF_Post_Types::TAX_FORMAT);
		$institution_terms = self::get_terms(TMV_PEF_Post_Types::TAX_INSTITUTION);
		$language_terms = self::get_terms(TMV_PEF_Post_Types::TAX_LANGUAGE);
		$modality_terms = self::get_terms(TMV_PEF_Post_Types::TAX_MODALITY);
		$topic_terms = self::get_terms(
			TMV_PEF_Post_Types::TAX_TOPIC,
			[
				'orderby' => 'name',
				'order'   => 'ASC',
			]
		);

		[$parent_topics, $child_topics_by_parent] = self::split_hierarchical_terms($topic_terms);

		return [
			'format_terms'           => $format_terms,
			'institution_terms'      => $institution_terms,
			'language_terms'         => $language_terms,
			'modality_terms'         => $modality_terms,
			'parent_topics'          => $parent_topics,
			'child_topics_by_parent' => $child_topics_by_parent,
		];
	}

	private static function get_terms(string $taxonomy, array $args = []): array {
		$terms = get_terms(array_merge([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		], $args));

		if (is_wp_error($terms) || !is_array($terms)) {
			return [];
		}

		return $terms;
	}

	private static function split_hierarchical_terms(array $terms): array {
		$parents = [];
		$children = [];

		foreach ($terms as $term) {
			if (!$term instanceof WP_Term) {
				continue;
			}

			if ((int) $term->parent === 0) {
				$parents[$term->term_id] = $term;
				continue;
			}

			$children[$term->parent][] = $term;
		}

		return [$parents, $children];
	}

	private static function save_single_term_from_post(int $post_id, string $field_name, string $taxonomy): void {
		$term_id = isset($_POST[$field_name]) ? absint(wp_unslash($_POST[$field_name])) : 0;

		if ($term_id <= 0) {
			return;
		}

		$term = get_term($term_id, $taxonomy);
		if ($term instanceof WP_Term && !is_wp_error($term)) {
			wp_set_post_terms($post_id, [$term_id], $taxonomy, false);
		}
	}

	private static function save_multiple_terms_from_post(int $post_id, string $field_name, string $taxonomy): void {
		$term_ids = [];

		if (isset($_POST[$field_name]) && is_array($_POST[$field_name])) {
			$term_ids = array_map('absint', wp_unslash($_POST[$field_name]));
			$term_ids = array_filter($term_ids, static function ($term_id) use ($taxonomy) {
				$term = get_term($term_id, $taxonomy);
				return $term instanceof WP_Term && !is_wp_error($term);
			});
			$term_ids = array_values(array_unique($term_ids));
		}

		wp_set_post_terms($post_id, $term_ids, $taxonomy, false);
	}

	private static function render_template(string $relative_path, array $data = []): void {
		$template_path = TMV_PEF_PLUGIN_DIR . 'templates/' . ltrim($relative_path, '/');

		if (!file_exists($template_path)) {
			return;
		}

		extract($data, EXTR_SKIP);
		require $template_path;
	}
}
