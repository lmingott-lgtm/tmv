<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Admin_Columns {
	public static function init(): void {
		add_filter(
			'manage_' . TMV_PEF_Post_Types::CPT . '_posts_columns',
			[__CLASS__, 'add_admin_columns']
		);

		add_action(
			'manage_' . TMV_PEF_Post_Types::CPT . '_posts_custom_column',
			[__CLASS__, 'render_admin_columns'],
			10,
			2
		);

		add_filter(
			'manage_edit-' . TMV_PEF_Post_Types::CPT . '_sortable_columns',
			[__CLASS__, 'register_sortable_columns']
		);

		add_action('pre_get_posts', [__CLASS__, 'handle_admin_sorting']);

		add_action(
			'quick_edit_custom_box',
			[__CLASS__, 'render_quick_edit_fields'],
			10,
			2
		);
		
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_quick_edit_assets']);
		add_action('save_post_' . TMV_PEF_Post_Types::CPT, [__CLASS__, 'save_quick_edit_terms']);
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
			'date'                     => $columns['date'] ?? 'Date',
		];
	}

	public static function render_admin_columns(string $column, int $post_id): void {
		if ($column === 'tmv_submission_timestamp') {
			$submitted = get_post($post_id);
			echo $submitted ? esc_html(get_the_date('Y-m-d H:i', $submitted)) : '—';
			return;
		}

		if ($column === 'tmv_quick_edit_data') {
			$format_ids = wp_get_post_terms($post_id, TMV_PEF_Post_Types::TAX_FORMAT, ['fields' => 'ids']);
			$institution_ids = wp_get_post_terms($post_id, TMV_PEF_Post_Types::TAX_INSTITUTION, ['fields' => 'ids']);
			$language_ids = wp_get_post_terms($post_id, TMV_PEF_Post_Types::TAX_LANGUAGE, ['fields' => 'ids']);
			$modality_ids = wp_get_post_terms($post_id, TMV_PEF_Post_Types::TAX_MODALITY, ['fields' => 'ids']);
		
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
			$value = (string) get_post_meta($post_id, TMV_PEF_Post_Types::META_DATETIME_START, true);
			echo $value !== ''
				? esc_html(TMV_PEF_Post_Types::convert_utc_mysql_to_trieste_display($value))
				: '—';
			return;
		}

		if ($column === 'tmv_datetime_end') {
			$value = (string) get_post_meta($post_id, TMV_PEF_Post_Types::META_DATETIME_END, true);
			echo $value !== ''
				? esc_html(TMV_PEF_Post_Types::convert_utc_mysql_to_trieste_display($value))
				: '—';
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

		if (($query->get('post_type') ?? '') !== TMV_PEF_Post_Types::CPT) {
			return;
		}

		if ($query->get('orderby') === 'tmv_datetime_start') {
			$query->set('meta_key', TMV_PEF_Post_Types::META_DATETIME_START);
			$query->set('orderby', 'meta_value');
		}

		if ($query->get('orderby') === 'tmv_datetime_end') {
			$query->set('meta_key', TMV_PEF_Post_Types::META_DATETIME_END);
			$query->set('orderby', 'meta_value');
		}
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
	
		?>
		<fieldset class="inline-edit-col-center tmv-quick-edit-taxonomies-wrap">
			<div class="tmv-quick-edit-taxonomies" style="display:grid; grid-template-columns:repeat(5, minmax(160px, 1fr)); gap:24px; margin-top:12px;">
				<div class="tmv-quick-edit-block" style="min-width:160px;">
					<p style="margin:0 0 6px;"><strong>Format</strong></p>
					<?php foreach ($format_terms as $term) : ?>
						<label style="display:block; margin:0;">
							<input type="radio" name="tmv_quick_edit_format" value="<?php echo esc_attr($term->term_id); ?>">
							<?php echo esc_html($term->name); ?>
						</label>
					<?php endforeach; ?>
				</div>
	
				<div class="tmv-quick-edit-block" style="min-width:160px;">
					<p style="margin:0 0 6px;"><strong>Institutions</strong></p>
					<?php foreach ($institution_terms as $term) : ?>
						<label style="display:block; margin:0;">
							<input type="checkbox" name="tmv_quick_edit_institutions[]" value="<?php echo esc_attr($term->term_id); ?>">
							<?php echo esc_html($term->name); ?>
						</label>
					<?php endforeach; ?>
				</div>
	
				<div class="tmv-quick-edit-block" style="min-width:160px;">
					<p style="margin:0 0 6px;"><strong>Language</strong></p>
					<?php foreach ($language_terms as $term) : ?>
						<label style="display:block; margin:0;">
							<input type="radio" name="tmv_quick_edit_language" value="<?php echo esc_attr($term->term_id); ?>">
							<?php echo esc_html($term->name); ?>
						</label>
					<?php endforeach; ?>
				</div>
	
				<div class="tmv-quick-edit-block" style="min-width:160px;">
					<p style="margin:0 0 6px;"><strong>Modality</strong></p>
					<?php foreach ($modality_terms as $term) : ?>
						<label style="display:block; margin:0;">
							<input type="radio" name="tmv_quick_edit_modality" value="<?php echo esc_attr($term->term_id); ?>">
							<?php echo esc_html($term->name); ?>
						</label>
					<?php endforeach; ?>
				</div>
	
				<div class="tmv-quick-edit-block" style="min-width:180px;">
					<p style="margin:0 0 6px;"><strong>Topics</strong></p>
	
					<?php foreach ($parent_topics as $parent_term) : ?>
						<label style="display:block; margin:0; font-weight:600;">
							<input type="checkbox" name="tmv_quick_edit_topics[]" value="<?php echo esc_attr($parent_term->term_id); ?>">
							<?php echo esc_html($parent_term->name); ?>
						</label>
	
						<?php if (!empty($child_topics_by_parent[$parent_term->term_id])) : ?>
							<div style="margin-left:16px;">
								<?php foreach ($child_topics_by_parent[$parent_term->term_id] as $child_term) : ?>
									<label style="display:block; margin:0;">
										<input type="checkbox" name="tmv_quick_edit_topics[]" value="<?php echo esc_attr($child_term->term_id); ?>">
										<?php echo esc_html($child_term->name); ?>
									</label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</fieldset>
		<?php
	}

	public static function enqueue_quick_edit_assets(string $hook): void {
		if ($hook !== 'edit.php') {
			return;
		}
	
		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== TMV_PEF_Post_Types::CPT) {
			return;
		}
	
		wp_add_inline_script('inline-edit-post', self::get_quick_edit_script());
	}

	private static function get_quick_edit_script(): string {
		return <<<'JS'
			(function($){
				const wpInlineEdit = inlineEditPost.edit;
			
				inlineEditPost.edit = function(id) {
					wpInlineEdit.apply(this, arguments);

					$('.inline-edit-tags-wrap').hide();
					$('.taxonomy-tmv_format').hide();
					$('.taxonomy-tmv_institution').hide();
					$('.taxonomy-tmv_language').hide();
					$('.taxonomy-tmv_modality').hide();
			
					let postId = 0;
					if (typeof id === 'object') {
						postId = parseInt(this.getId(id), 10);
					}
			
					if (!postId) {
						return;
					}
			
					const row = $('#post-' + postId);
					const editRow = $('#edit-' + postId);
					const dataHolder = row.find('.tmv-quick-edit-data');
					const raw = dataHolder.attr('data-tmv-quick-edit');
			
					if (!raw) {
						return;
					}
			
					let data = {};
					try {
						data = JSON.parse(raw);
					} catch (e) {
						return;
					}
			
					editRow.find('input[name="tmv_quick_edit_format"]').prop('checked', false);
					editRow.find('input[name="tmv_quick_edit_language"]').prop('checked', false);
					editRow.find('input[name="tmv_quick_edit_modality"]').prop('checked', false);
					editRow.find('input[name="tmv_quick_edit_institutions[]"]').prop('checked', false);
			
					if (Array.isArray(data.format) && data.format.length) {
						editRow.find('input[name="tmv_quick_edit_format"][value="' + data.format[0] + '"]').prop('checked', true);
					}
			
					if (Array.isArray(data.language) && data.language.length) {
						editRow.find('input[name="tmv_quick_edit_language"][value="' + data.language[0] + '"]').prop('checked', true);
					}
			
					if (Array.isArray(data.modality) && data.modality.length) {
						editRow.find('input[name="tmv_quick_edit_modality"][value="' + data.modality[0] + '"]').prop('checked', true);
					}
			
					if (Array.isArray(data.institutions)) {
						data.institutions.forEach(function(termId) {
							editRow.find('input[name="tmv_quick_edit_institutions[]"][value="' + termId + '"]').prop('checked', true);
						});
					}
				};
			})(jQuery);
		JS;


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
	}
}
