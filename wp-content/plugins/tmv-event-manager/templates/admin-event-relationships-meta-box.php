<?php

if (!defined('ABSPATH')) {
	exit;
}

require_once TMV_EM_PATH . 'templates/autocomplete-field.php';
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
	<?php tmv_em_render_autocomplete_field([
		'context'          => 'admin',
		'role'             => 'container',
		'label_tag'        => 'p',
		'root_id'          => 'tmv-admin-container-event-autocomplete',
		'input_id'         => 'tmv_container_event_search_admin',
		'results_id'       => 'tmv-admin-container-event-results',
		'selected_id'      => 'tmv-admin-container-event-selected',
		'hidden_inputs_id' => 'tmv-admin-container-event-hidden-inputs',
	]);?>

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
	<?php tmv_em_render_autocomplete_field([
		'context'          => 'admin',
		'role'             => 'contained',
		'label_tag'        => 'p',
		'root_id'          => 'tmv-admin-contained-events-autocomplete',
		'input_id'         => 'tmv_contained_events_search_admin',
		'results_id'       => 'tmv-admin-contained-events-results',
		'selected_id'      => 'tmv-admin-contained-events-selected',
		'hidden_inputs_id' => 'tmv-admin-contained-events-hidden-inputs',
	]);?>

</div>


<!-- SCRIPT: Relationship autocomplete configuration -->
<script
	type="application/json"
	id="tmv-admin-relationship-autocomplete-config"
>
	<?php echo wp_json_encode(TMV_EM_Event_Relationships::get_autocomplete_config((int) $post->ID));?>
</script>
