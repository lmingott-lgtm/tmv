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
			class="widefat"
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
			class="widefat"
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
<?php echo wp_json_encode(TMV_EM_Event_Relationships::get_autocomplete_config((int) $post->ID));?>
