<?php
?>

<fieldset class="inline-edit-col-center tmv-quick-edit-taxonomies-wrap">
	<div class="tmv-quick-edit-taxonomies">
		<div class="tmv-quick-edit-block">
			<p><strong>Format</strong></p>
			<?php foreach ($format_terms as $term) : ?>
				<label>
					<input type="radio" name="tmv_quick_edit_format" value="<?php echo esc_attr($term->term_id); ?>">
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="tmv-quick-edit-block">
			<p><strong>Institutions</strong></p>
			<?php foreach ($institution_terms as $term) : ?>
				<label>
					<input type="checkbox" name="tmv_quick_edit_institutions[]" value="<?php echo esc_attr($term->term_id); ?>">
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="tmv-quick-edit-block">
			<p><strong>Language</strong></p>
			<?php foreach ($language_terms as $term) : ?>
				<label>
					<input type="radio" name="tmv_quick_edit_language" value="<?php echo esc_attr($term->term_id); ?>">
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="tmv-quick-edit-block">
			<p><strong>Modality</strong></p>
			<?php foreach ($modality_terms as $term) : ?>
				<label>
					<input type="radio" name="tmv_quick_edit_modality" value="<?php echo esc_attr($term->term_id); ?>">
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="tmv-quick-edit-block tmv-quick-edit-topics-block">
			<p><strong>Topics</strong></p>

			<div class="tmv-quick-edit-topics-scroll">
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
