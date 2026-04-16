<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Admin_Event_Quick_Edit {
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
	
				<div class="tmv-quick-edit-block tmv-quick-edit-topics-block">
					<p><strong>Topics</strong></p>
				
					<div class="tmv-quick-edit-topics-scroll" style="min-width:280px;">
						<?php foreach ($parent_topics as $parent_term) : ?>
							<div class="tmv-quick-edit-topic-group">
								<label class="tmv-quick-edit-topic-parent">
									<input
										type="checkbox"
										class="tmv-quick-edit-topic-parent-input"
										name="tmv_quick_edit_topics[]"
										value="<?php echo esc_attr($parent_term->term_id); ?>"
										data-child-target="tmv-quick-edit-topic-children-<?php echo esc_attr($parent_term->term_id); ?>"
									>
									<?php echo esc_html($parent_term->name); ?>
								</label>
				
								<?php if (!empty($child_topics_by_parent[$parent_term->term_id])) : ?>
									<div
										id="tmv-quick-edit-topic-children-<?php echo esc_attr($parent_term->term_id); ?>"
										class="tmv-quick-edit-topic-children"
									>
										<?php foreach ($child_topics_by_parent[$parent_term->term_id] as $child_term) : ?>
											<label>
												<input
													type="checkbox"
													class="tmv-quick-edit-topic-child-input"
													name="tmv_quick_edit_topics[]"
													value="<?php echo esc_attr($child_term->term_id); ?>"
												>
												<?php echo esc_html($child_term->name); ?>
											</label>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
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
		wp_add_inline_style('list-tables', self::get_quick_edit_css());
	}

	private static function get_quick_edit_script(): string {
		return <<<'JS'
			(function($){
				const wpInlineEdit = inlineEditPost.edit;
			
				function toggleTopicChildren(editRow) {
					editRow.find('.tmv-quick-edit-topic-parent-input').each(function() {
						const parentInput = $(this);
						const targetId = parentInput.attr('data-child-target');
						const childContainer = editRow.find('#' + targetId);
			
						if (!childContainer.length) {
							return;
						}
			
						const childInputs = childContainer.find('.tmv-quick-edit-topic-child-input');
			
						if (parentInput.is(':checked')) {
							childContainer.show();
							childContainer.removeClass('is-disabled');
							childInputs.prop('disabled', false);
						} else {
							childContainer.hide();
							childContainer.addClass('is-disabled');
							childInputs.prop('checked', false);
							childInputs.prop('disabled', true);
						}
					});
				}
			
				inlineEditPost.edit = function(id) {
					wpInlineEdit.apply(this, arguments);
			
					$('.inline-edit-tags-wrap').hide();
					$('.taxonomy-tmv_format').hide();
					$('.taxonomy-tmv_institution').hide();
					$('.taxonomy-tmv_language').hide();
					$('.taxonomy-tmv_modality').hide();
					$('.taxonomy-tmv_topic').hide();
			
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

					editRow.find('ul.tmv_topic-checklist')
						.closest('fieldset.inline-edit-categories')
						.hide();
			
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
					editRow.find('input[name="tmv_quick_edit_topics[]"]').prop('checked', false);
			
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
			
					if (Array.isArray(data.topics)) {
						data.topics.forEach(function(termId) {
							editRow.find('input[name="tmv_quick_edit_topics[]"][value="' + termId + '"]').prop('checked', true);
						});
					}
			
					toggleTopicChildren(editRow);
			
					editRow.find('.tmv-quick-edit-topic-parent-input')
						.off('change.tmvQuickEditTopics')
						.on('change.tmvQuickEditTopics', function() {
							toggleTopicChildren(editRow);
						});
					};
				})(jQuery);
		JS;
	}

	private static function get_quick_edit_css(): string {
		return <<<'CSS'
			.column-tmv_quick_edit_data { width: 0; padding: 0 !important; }
			.column-tmv_quick_edit_data .tmv-quick-edit-data { display: none !important; }
			
			.inline-edit-row .tmv-quick-edit-taxonomies-wrap {
				clear: both;
				width: 100%;
				margin-top: 12px;
				padding-top: 8px;
				border-top: 1px solid #dcdcde;
			}
			
			.inline-edit-row .tmv-quick-edit-taxonomies {
				display: grid;
				grid-template-columns: repeat(5, minmax(160px, 1fr));
				gap: 24px;
				width: 100%;
			}
			
			.inline-edit-row .tmv-quick-edit-block p {
				margin: 0 0 6px;
			}
			
			.inline-edit-row .tmv-quick-edit-block label {
				display: block;
				margin: 0;
			}
			
			.inline-edit-row .tmv-quick-edit-topic-group {
				margin-bottom: 6px;
			}
			
			.inline-edit-row .tmv-quick-edit-topic-children {
				margin-left: 16px;
				margin-top: 2px;
				display: none;
			}
			
			.inline-edit-row .tmv-quick-edit-topic-children.is-open {
				display: block;
			}
			
			.inline-edit-row .tmv-quick-edit-topic-children.is-disabled {
				opacity: 0.6;
			}
			
			.inline-edit-row .tmv-quick-edit-topics-scroll {
				max-height: 220px;
				overflow-y: auto;
				overflow-x: hidden;
				padding-right: 6px;
				scrollbar-gutter: stable;
			}
			
			.inline-edit-row .tmv-quick-edit-hide-default {
				display: none !important;
			}
	CSS;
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
