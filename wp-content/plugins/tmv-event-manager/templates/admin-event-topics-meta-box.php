<?php
if (!defined('ABSPATH')) {
	exit;
}
if (empty($topics_data['has_topics'])) {
	return;
}
?>

<div class="tmv-admin-meta-section">
	<p class="tmv-admin-meta-section-title">
		<strong>Topics</strong>
	</p>

	<?php foreach ($topics_data['parent_topics'] as $parent_topic) : ?>
		<?php
		$parent_checked = in_array((int) $parent_topic->term_id, $topics_data['current_terms'], true);
		$child_topics = $topics_data['child_topics_by_parent'][$parent_topic->term_id] ?? [];
		$child_container_id = 'tmv-admin-child-topics-' . (int) $parent_topic->term_id;
		?>
		<div class="tmv-admin-topic-row">
			<label class="tmv-admin-option-label tmv-admin-topic-parent-label">
				<input
					type="checkbox"
					class="tmv-admin-parent-topic"
					name="tmv_tax_parent_topics[]"
					value="<?php echo esc_attr($parent_topic->term_id); ?>"
					data-child-target="<?php echo esc_attr($child_container_id); ?>"
					<?php checked($parent_checked, true); ?>
				>
				<?php echo esc_html($parent_topic->name); ?>
			</label>

			<div
				id="<?php echo esc_attr($child_container_id); ?>"
				class="tmv-admin-child-topics"
			>
				<?php foreach ($child_topics as $child_topic) : ?>
					<?php $child_checked = in_array((int) $child_topic->term_id, $topics_data['current_terms'], true); ?>
					<label class="tmv-admin-option-label tmv-admin-topic-child-label">
						<input
							type="checkbox"
							class="tmv-admin-child-topic"
							name="tmv_tax_child_topics[]"
							value="<?php echo esc_attr($child_topic->term_id); ?>"
							<?php checked($child_checked, true); ?>
						>
						<?php echo esc_html($child_topic->name); ?>
					</label>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
