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
						
						<?php if (
							$taxonomy_data['taxonomy']
								=== TMV_EM_Event_Types::TAX_EVENT_TYPE
						) : ?>
							data-event-role="<?php
								echo esc_attr(
									TMV_EM_Event_Relationships::is_single_event_type(
										$term->slug
									)
										? 'single'
										: (
											TMV_EM_Event_Relationships::is_container_event_type(
												$term->slug
											)
												? 'container'
												: ''
										)
								);
							?>"
						<?php endif; ?>
						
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

	<div
		id="tmv-admin-container-event-autocomplete"
		class="tmv-event-autocomplete"
	>
		<input
			type="text"
			id="tmv_container_event_search_admin"
			class="widefat tmv-event-autocomplete-input"
			placeholder="Start typing an event title"
			autocomplete="off"
		>

		<div
			id="tmv-admin-container-event-results"
			class="tmv-event-autocomplete-results tmv-admin-hidden"
		></div>

		<div
			id="tmv-admin-container-event-selected"
			class="tmv-event-autocomplete-selected"
		></div>

		<div
			id="tmv-admin-container-event-hidden-inputs"
			class="tmv-event-autocomplete-hidden-inputs"
		></div>
	</div>

	<p class="description">
		Start typing and select one compatible container event.
	</p>
</div>

<div
	id="tmv-admin-container-event-relationship"
	class="tmv-admin-meta-section tmv-admin-hidden"
>
	<p class="tmv-admin-meta-section-title">
		<strong>Contained events</strong>
	</p>

	<div
		id="tmv-admin-contained-events-autocomplete"
		class="tmv-event-autocomplete"
	>
		<input
			type="text"
			id="tmv_contained_events_search_admin"
			class="widefat tmv-event-autocomplete-input"
			placeholder="Start typing an event title"
			autocomplete="off"
		>

		<div
			id="tmv-admin-contained-events-results"
			class="tmv-event-autocomplete-results tmv-admin-hidden"
		></div>

		<div
			id="tmv-admin-contained-events-selected"
			class="tmv-event-autocomplete-selected"
		></div>

		<div
			id="tmv-admin-contained-events-hidden-inputs"
			class="tmv-event-autocomplete-hidden-inputs"
		></div>

		<p class="description">
			Start typing and select one or more compatible single events.
		</p>
	</div>
</div>

<script
	type="application/json"
	id="tmv-admin-relationship-autocomplete-config"
>
	<?php
	$current_container_event = [];
	
	if (
		!empty(
			$relationship_data['current_container_event_id']
		)
	) {
		$current_container_event =
			TMV_EM_Event_Relationships::get_event_reference(
				(int) $relationship_data[
					'current_container_event_id'
				]
			);
	}
	
	$current_contained_events =
		TMV_EM_Event_Relationships::get_event_references(
			$relationship_data[
				'current_contained_event_ids'
			] ?? []
		);
	
	echo wp_json_encode([
		'endpoint' => rest_url(
			'v1/event-relationship-candidates'
		),

		'nonce' => wp_create_nonce('wp_rest'),
	
		'current_event_id' => get_the_ID(),
	
		'selected_container_items' =>
			!empty($current_container_event)
				? [$current_container_event]
				: [],
	
		'selected_contained_items' =>
			$current_contained_events,
	]);
	?>
</script>
