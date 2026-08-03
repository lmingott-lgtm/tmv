<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- ===========================================================
     TEMPLATE: EVENT RELATIONSHIPS BOX IN ADMIN EVENT EDITOR
============================================================ -->

<!------ CONTAINER EVENT ------>
<div
	id="tmv-admin-single-event-relationship"
	class="tmv-hidden"
>

	<!---- LABEL ---->
	<p class="tmv-admin-label">
		Container event
	</p>

	<!---- EXPLANATION ---->
	<p class="tmv-admin-explanation">
		Start typing and select one compatible container event.
	</p>

	<!---- AUTOCOMPLETE BLOCK ---->
	<div
		id="tmv-admin-container-event-autocomplete"
		class="tmv-event-autocomplete"
	>

		<!-- Autocomplete field -->
		<input
			type="text"
			id="tmv_container_event_search_admin"
			class="widefat tmv-event-autocomplete-input"
			placeholder="Start typing an event title"
			autocomplete="off"
		>

		<!-- Results -->
		<div
			id="tmv-admin-container-event-results"
			class="tmv-event-autocomplete-results tmv-hidden"
		></div>

		<!-- Selected event -->
		<div
			id="tmv-admin-container-event-selected"
			class="tmv-event-autocomplete-selected"
		></div>

		<!-- Hidden inputs -->
		<div
			id="tmv-admin-container-event-hidden-inputs"
			class="tmv-event-autocomplete-hidden-inputs"
		></div>
		
	</div>

</div>

<!-- Container-event relationship -->
<div
	id="tmv-admin-container-event-relationship"
	class="tmv-admin-taxonomy tmv-hidden"
>

	<!-- Contained-events relationship heading -->
	<p class="tmv-admin-taxonomy-title"><strong>Contained events</strong></p>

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
			class="tmv-event-autocomplete-results tmv-hidden"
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


<!-- SCRIPT: Relationship autocomplete configuration -->
<script
	type="application/json"
	id="tmv-admin-relationship-autocomplete-config"
>
	<?php

	/* Prepare the currently selected container event */
	$current_container_event = [];

	if (!empty($relationship_data['current_container_event_id'])) {
		$current_container_event = TMV_EM_Event_Relationships::get_event_reference((int) $relationship_data['current_container_event_id']);
	}

	/* Prepare the currently selected contained events */
	$current_contained_events = TMV_EM_Event_Relationships::get_event_references($relationship_data['current_contained_event_ids'] ?? []);

	/* Output the autocomplete configuration */
	echo wp_json_encode([
		'endpoint' => rest_url('v1/event-relationship-candidates'),
		'nonce' => wp_create_nonce('wp_rest'),
		'current_event_id' => get_the_ID(),
		'selected_container_items' => !empty($current_container_event) ? [$current_container_event] : [],
		'selected_contained_items' => $current_contained_events,
	]);
	?>
</script>
