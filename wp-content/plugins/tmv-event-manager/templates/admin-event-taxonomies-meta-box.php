<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- Event taxonomy fields -->
<?php foreach ($taxonomies as $taxonomy_data) : ?>
	<?php

	/* Determine whether the taxonomy is mandatory */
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

	<!-- Taxonomy group -->
	<div class="tmv-admin-taxonomy">

		<!-- Taxonomy heading -->
		<p class="tmv-admin-taxonomy-title">
			<strong>
				<?php echo esc_html($taxonomy_data['label']); ?>

				<?php if ($is_required_taxonomy) : ?>
					<span class="tmv-admin-required">*</span>
				<?php endif; ?>
			</strong>
		</p>

		<!-- Empty taxonomy message -->
		<?php if (empty($taxonomy_data['terms'])) : ?>
			<p>—</p>

		<!-- Taxonomy options -->
		<?php else : ?>
			<div class="tmv-admin-options">
				<?php foreach ($taxonomy_data['terms'] as $term) : ?>
					<?php
					$checked = in_array(
						(int) $term->term_id,
						$taxonomy_data['current_terms'],
						true
					);

					$has_data_slug = in_array(
						$taxonomy_data['taxonomy'],
						[
							TMV_EM_Event_Types::TAX_EVENT_TYPE,
							TMV_EM_Event_Types::TAX_FORMAT,
							TMV_EM_Event_Types::TAX_INSTITUTION,
						],
						true
					);
					?>

					<!-- Taxonomy option -->
					<label class="tmv-admin-option">
						<input
							type="<?php echo esc_attr($taxonomy_data['input']);?>"
							name="<?php echo esc_attr($taxonomy_data['name']);?>"
							value="<?php echo esc_attr($term->term_id); ?>"
							<?php checked($checked, true); ?>

							<?php if ($has_data_slug) : ?>
								data-slug="<?php echo esc_attr($term->slug); ?>"
							<?php endif; ?>

							<?php if ($taxonomy_data['taxonomy'] === TMV_EM_Event_Types::TAX_EVENT_TYPE) : ?>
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
						>

						<span>
							<?php echo esc_html($term->name); ?>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
<?php endforeach; ?>

<!-- Single-event relationship -->
<div
	id="tmv-admin-single-event-relationship"
	class="tmv-admin-taxonomy tmv-admin-hidden"
>

	<!-- Container-event relationship heading -->
	<p class="tmv-admin-taxonomy-title">
		<strong>Container event</strong>
	</p>

	<!-- Container-event autocomplete -->
	<div
		id="tmv-admin-container-event-autocomplete"
		class="tmv-event-autocomplete"
	>

		<!-- Container-event search field -->
		<input
			type="text"
			id="tmv_container_event_search_admin"
			class="widefat tmv-event-autocomplete-input"
			placeholder="Start typing an event title"
			autocomplete="off"
		>

		<!-- Container-event search results -->
		<div
			id="tmv-admin-container-event-results"
			class="
				tmv-event-autocomplete-results
				tmv-admin-hidden
			"
		></div>

		<!-- Selected container event -->
		<div
			id="tmv-admin-container-event-selected"
			class="tmv-event-autocomplete-selected"
		></div>

		<!-- Container-event hidden inputs -->
		<div
			id="tmv-admin-container-event-hidden-inputs"
			class="tmv-event-autocomplete-hidden-inputs"
		></div>
	</div>

	<!-- Container-event autocomplete description -->
	<p class="description">
		Start typing and select one compatible container event.
	</p>
</div>

<!-- Container-event relationship -->
<div
	id="tmv-admin-container-event-relationship"
	class="tmv-admin-taxonomy tmv-admin-hidden"
>

	<!-- Contained-events relationship heading -->
	<p class="tmv-admin-taxonomy-title">
		<strong>Contained events</strong>
	</p>

	<!-- Contained-events autocomplete -->
	<div
		id="tmv-admin-contained-events-autocomplete"
		class="tmv-event-autocomplete"
	>

		<!-- Contained-events search field -->
		<input
			type="text"
			id="tmv_contained_events_search_admin"
			class="widefat tmv-event-autocomplete-input"
			placeholder="Start typing an event title"
			autocomplete="off"
		>

		<!-- Contained-events search results -->
		<div
			id="tmv-admin-contained-events-results"
			class="
				tmv-event-autocomplete-results
				tmv-admin-hidden
			"
		></div>

		<!-- Selected contained events -->
		<div
			id="tmv-admin-contained-events-selected"
			class="tmv-event-autocomplete-selected"
		></div>

		<!-- Contained-events hidden inputs -->
		<div
			id="tmv-admin-contained-events-hidden-inputs"
			class="tmv-event-autocomplete-hidden-inputs"
		></div>

		<!-- Contained-events autocomplete description -->
		<p class="description">
			Start typing and select one or more compatible single events.
		</p>
	</div>
</div>

<!-- Relationship autocomplete configuration -->
<script
	type="application/json"
	id="tmv-admin-relationship-autocomplete-config"
>
	<?php

	/* Prepare the currently selected container event */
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

	/* Prepare the currently selected contained events */
	$current_contained_events =
		TMV_EM_Event_Relationships::get_event_references(
			$relationship_data[
				'current_contained_event_ids'
			] ?? []
		);

	/* Output the autocomplete configuration */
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
