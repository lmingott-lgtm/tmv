<?php

if (!defined('ABSPATH')) {
	exit;
}

define('TMV_PEF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TMV_PEF_PLUGIN_URL', plugin_dir_url(__FILE__));

final class TMV_PEF_Admin_Event_Quick_Edit {
	public static function init(): void {
		add_action(
			'quick_edit_custom_box',
			[self::class, 'render_quick_edit_fields'],
			10,
			2
		);
	
		add_action(
			'admin_enqueue_scripts',
			[self::class, 'enqueue_quick_edit_assets']
		);
	
		add_action(
			'save_post',
			[self::class, 'save_quick_edit_terms']
		);
	}

	public static function render_quick_edit_fields(string $column_name, string $post_type): void {
		if ($post_type !== TMV_PEF_Post_Types::CPT || $column_name !== 'tmv_quick_edit_data') {
			return;
		}

		wp_nonce_field('tmv_quick_edit_terms', 'tmv_quick_edit_terms_nonce');

		$format_terms = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_FORMAT,
			'hide_empty' => false,
		]);

		$institution_terms = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_INSTITUTION,
			'hide_empty' => false,
		]);

		$language_terms = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_LANGUAGE,
			'hide_empty' => false,
		]);

		$modality_terms = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_MODALITY,
			'hide_empty' => false,
		]);

		$topic_terms = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_TOPIC,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		]);

		$parent_topics = [];
		$child_topics_by_parent = [];

		if (!is_wp_error($topic_terms) && !empty($topic_terms)) {
			foreach ($topic_terms as $term) {
				if ((int) $term->parent === 0) {
					$parent_topics[$term->term_id] = $term;
				} else {
					$child_topics_by_parent[$term->parent][] = $term;
				}
			}
		}

		$template_path = TMV_PEF_PLUGIN_DIR . 'templates/tmv-admin-event-quick-edit-fields.php';

		if (file_exists($template_path)) {
			require $template_path;
		}
	}

	public static function enqueue_quick_edit_assets(string $hook): void {
		if ($hook !== 'edit.php') {
			return;
		}
	
		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== TMV_PEF_Post_Types::CPT) {
			return;
		}
	
		$css_file = TMV_PEF_PLUGIN_DIR . 'assets/css/tmv-admin-event-quick-edit-fields.css';
		$js_file  = TMV_PEF_PLUGIN_DIR . 'assets/js/tmv-admin-event-quick-edit.js';
	
		wp_enqueue_style(
			'tmv-admin-event-quick-edit',
			TMV_PEF_PLUGIN_URL . 'assets/css/tmv-admin-event-quick-edit-fields.css',
			[],
			file_exists($css_file) ? filemtime($css_file) : false
		);
	
		wp_enqueue_script(
			'tmv-admin-event-quick-edit',
			TMV_PEF_PLUGIN_URL . 'assets/js/tmv-admin-event-quick-edit.js',
			['jquery', 'inline-edit-post'],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}

	public static function save_quick_edit_terms(int $post_id): void {
		if (
			!isset($_POST['tmv_quick_edit_terms_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_quick_edit_terms_nonce'])),
				'tmv_quick_edit_terms'
			)
		) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$format_id = isset($_POST['tmv_quick_edit_format']) ? absint(wp_unslash($_POST['tmv_quick_edit_format'])) : 0;
		if ($format_id > 0) {
			$term = get_term($format_id, TMV_PEF_Post_Types::TAX_FORMAT);
			if ($term instanceof WP_Term && !is_wp_error($term)) {
				wp_set_post_terms($post_id, [$format_id], TMV_PEF_Post_Types::TAX_FORMAT, false);
			}
		}

		$language_id = isset($_POST['tmv_quick_edit_language']) ? absint(wp_unslash($_POST['tmv_quick_edit_language'])) : 0;
		if ($language_id > 0) {
			$term = get_term($language_id, TMV_PEF_Post_Types::TAX_LANGUAGE);
			if ($term instanceof WP_Term && !is_wp_error($term)) {
				wp_set_post_terms($post_id, [$language_id], TMV_PEF_Post_Types::TAX_LANGUAGE, false);
			}
		}

		$modality_id = isset($_POST['tmv_quick_edit_modality']) ? absint(wp_unslash($_POST['tmv_quick_edit_modality'])) : 0;
		if ($modality_id > 0) {
			$term = get_term($modality_id, TMV_PEF_Post_Types::TAX_MODALITY);
			if ($term instanceof WP_Term && !is_wp_error($term)) {
				wp_set_post_terms($post_id, [$modality_id], TMV_PEF_Post_Types::TAX_MODALITY, false);
			}
		}

		$institution_ids = [];
		if (isset($_POST['tmv_quick_edit_institutions']) && is_array($_POST['tmv_quick_edit_institutions'])) {
			$institution_ids = array_map('absint', wp_unslash($_POST['tmv_quick_edit_institutions']));
			$institution_ids = array_values(array_filter($institution_ids, function ($term_id) {
				$term = get_term($term_id, TMV_PEF_Post_Types::TAX_INSTITUTION);
				return $term instanceof WP_Term && !is_wp_error($term);
			}));
			$institution_ids = array_values(array_unique($institution_ids));
		}
		wp_set_post_terms($post_id, $institution_ids, TMV_PEF_Post_Types::TAX_INSTITUTION, false);

		$topic_ids = [];
		if (isset($_POST['tmv_quick_edit_topics']) && is_array($_POST['tmv_quick_edit_topics'])) {
			$topic_ids = array_map('absint', wp_unslash($_POST['tmv_quick_edit_topics']));
			$topic_ids = array_values(array_filter($topic_ids, function ($term_id) {
				$term = get_term($term_id, TMV_PEF_Post_Types::TAX_TOPIC);
				return $term instanceof WP_Term && !is_wp_error($term);
			}));
			$topic_ids = array_values(array_unique($topic_ids));
		}
		wp_set_post_terms($post_id, $topic_ids, TMV_PEF_Post_Types::TAX_TOPIC, false);
	}
}

TMV_PEF_Admin_Event_Quick_Edit::init();
