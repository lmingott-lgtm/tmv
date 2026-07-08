<?php
if (!defined('ABSPATH')) {
	exit;
}
?>

<?php foreach ($taxonomies as $taxonomy_data) : ?>
	<?php
	$is_required_taxonomy = in_array(
		$taxonomy_data['taxonomy'],
		[
			TMV_EM_Event_Types::TAX_EVENT_TYPE,
			TMV_EM_Event_Types::TAX_INSTITUTION,
			TMV_EM_Event_Types::TAX_FORMAT,
		],
		true
	);
	?>

	<div class="tmv-admin-meta-section">
		<p class="tmv-admin-meta-section-title">
			<strong>
				<?php echo esc_html($taxonomy_data['label']); ?>
				<?php if ($is_required_taxonomy) : ?>
					<span class="tmv-admin-required">*</span>
				<?php endif; ?>
			</strong>
		</p>

		<?php if (empty($taxonomy_data['terms'])) : ?>
			<p>—</p>
		<?php else : ?>
			<?php foreach ($taxonomy_data['terms'] as $term) : ?>
				<?php $checked = in_array((int) $term->term_id, $taxonomy_data['current_terms'], true); ?>
				<label class="tmv-admin-option-label">
					<input
						type="<?php echo esc_attr($taxonomy_data['input']); ?>"
						name="<?php echo esc_attr($taxonomy_data['name']); ?>"
						value="<?php echo esc_attr($term->term_id); ?>"
						<?php checked($checked, true); ?>
						<?php if (
							in_array(
								$taxonomy_data['taxonomy'],
								[
									TMV_EM_Event_Types::TAX_EVENT_TYPE,
									TMV_EM_Event_Types::TAX_FORMAT,
									TMV_EM_Event_Types::TAX_INSTITUTION,
								],
								true
							)
						) : ?>
						data-slug="<?php echo esc_attr($term->slug); ?>"
						<?php endif; ?>
					>
					<?php echo esc_html($term->name); ?>
				</label>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
<?php endforeach; ?>
