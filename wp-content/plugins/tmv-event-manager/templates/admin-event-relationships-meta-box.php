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
		<?php esc_html_e('Container event', 'tmv-event-manager');?>
	</p>

	<!---- EXPLANATION ---->
	<p class="tmv-admin-explanation">
		<?php esc_html_e('Start typing and select one compatible container event.', 'tmv-event-manager');?>
	</p>

	<!---- AUTOCOMPLETE BLOCK ---->
	<div
		id="tmv-admin-container-event-autocomplete"
		class="tmv-admin-autocomplete"
	>

		<!-- Autocomplete field -->
		<input
			type="text"
			id="tmv_container_event_search_admin"
			class="widefat tmv-autocomplete-input"
			placeholder="<?php esc_attr_e('Start typing an event title', 'tmv-event-manager');?>"
			autocomplete="off"
			role="combobox"
			aria-autocomplete="list"
			aria-controls="tmv-admin-container-event-results"
			aria-expanded="false"
		>

		<!-- Results -->
		<div
			id="tmv-admin-container-event-results"
			class="tmv-autocomplete-results tmv-hidden"
			role="listbox"
		></div>

		<!-- Selected event -->
		<div
			id="tmv-admin-container-event-selected"
			class="tmv-autocomplete-selected"
		></div>

		<!-- Hidden inputs -->
		<div id="tmv-admin-container-event-hidden-inputs"></div>
		
	</div>

</div>

<!------ CONTAINED EVENTS ------>
<div
	id="tmv-admin-container-event-relationship"
	class="tmv-hidden"
>

	<!---- LABEL ---->
	<p class="tmv-admin-label">
		<?php esc_html_e('Contained events', 'tmv-event-manager');?>
	</p>

	<!---- EXPLANATION ---->
	<p class="tmv-admin-explanation">
		<?php esc_html_e('Start typing and select one or more compatible contained events.', 'tmv-event-manager');?>
	</p>

	<!---- AUTOCOMPLETE BLOCK ---->
	<div
		id="tmv-admin-contained-events-autocomplete"
		class="tmv-admin-autocomplete"
	>

		<!-- Autocomplete field -->
		<input
			type="text"
			id="tmv_contained_events_search_admin"
			class="widefat tmv-autocomplete-input"
			placeholder="<?php esc_attr_e('Start typing an event title', 'tmv-event-manager');?>"
			autocomplete="off"
			role="combobox"
			aria-autocomplete="list"
			aria-controls="tmv-admin-contained-events-results"
			aria-expanded="false"
		>

		<!-- Results -->
		<div
			id="tmv-admin-contained-events-results"
			class="tmv-autocomplete-results tmv-hidden"
			role="listbox"
		></div>

		<!-- Selected events -->
		<div
			id="tmv-admin-contained-events-selected"
			class="tmv-autocomplete-selected"
		></div>

		<!-- Hidden inputs -->
		<div id="tmv-admin-contained-events-hidden-inputs"></div>
		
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
