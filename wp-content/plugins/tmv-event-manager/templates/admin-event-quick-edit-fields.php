<?php
?>

<fieldset class="inline-edit-col-center tmv-quick-edit-taxonomies-wrap">
	<div class="tmv-quick-edit-taxonomies">

		<!-- Institutions -->
		<div class="tmv-quick-edit-block">
			<p><strong>Institutions</strong></p>
			<?php foreach ($institution_terms as $term) : ?>
				<label>
					<input type="checkbox" name="tmv_quick_edit_institutions[]" value="<?php echo esc_attr($term->term_id); ?>">
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<!-- Format -->
		<div class="tmv-quick-edit-block">
			<p><strong>Format</strong></p>
			<?php foreach ($format_terms as $term) : ?>
				<label>
					<input type="radio" name="tmv_quick_edit_format" value="<?php echo esc_attr($term->term_id); ?>">
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		</div>

	</div>
</fieldset>
