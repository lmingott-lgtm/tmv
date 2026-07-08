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

<div
	id="tmv-admin-single-event-relationship"
	class="tmv-admin-meta-section tmv-admin-hidden"
>
	<p class="tmv-admin-meta-section-title">
		<strong>Container event</strong>
	</p>

	<select
		id="tmv_container_event_id_admin"
		name="tmv_container_event_id_admin"
		class="widefat"
	>
		<option value="">No container event</option>

		<?php foreach ($relationship_data['containers'] as $container_event) : ?>
			<option
				value="<?php echo esc_attr($container_event['id']); ?>"
				data-event-type-slug="<?php echo esc_attr($container_event['event_type_slug']); ?>"
				<?php selected(
					$relationship_data['current_container_event_id'],
					$container_event['id']
				); ?>
			>
				<?php
				echo esc_html(
					$container_event['title']
					. ' — '
					. $container_event['event_type_name']
				);
				?>
			</option>
		<?php endforeach; ?>
	</select>

	<p class="description">
		Optional. Only compatible container events are shown.
	</p>
</div>

<div
	id="tmv-admin-container-event-relationship"
	class="tmv-admin-meta-section tmv-admin-hidden"
>
	<p class="tmv-admin-meta-section-title">
		<strong>Contained events</strong>
	</p>

	<div id="tmv-admin-contained-event-options">
		<?php foreach ($relationship_data['single_events'] as $single_event) : ?>
			<?php
			$is_linked_elsewhere =
				$single_event['container_event_id'] > 0
				&& $single_event['container_event_id']
					!== get_the_ID();
			?>

			<label
				class="tmv-admin-option-label tmv-admin-contained-event-option"
				data-event-type-slug="<?php echo esc_attr($single_event['event_type_slug']); ?>"
			>
				<input
					type="checkbox"
					name="tmv_contained_event_ids_admin[]"
					value="<?php echo esc_attr($single_event['id']); ?>"
					<?php checked(
						in_array(
							$single_event['id'],
							$relationship_data['current_contained_event_ids'],
							true
						)
					); ?>
					<?php disabled($is_linked_elsewhere); ?>
				>

				<?php
				echo esc_html(
					$single_event['title']
					. ' — '
					. $single_event['event_type_name']
				);
				?>

				<?php if ($is_linked_elsewhere) : ?>
					<small>
						(already associated)
					</small>
				<?php endif; ?>
			</label>
		<?php endforeach; ?>
	</div>

	<p
		id="tmv-admin-no-compatible-contained-events"
		class="description tmv-admin-hidden"
	>
		No compatible single events are currently available.
	</p>
</div>
