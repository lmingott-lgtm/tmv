<?php

if (!defined('ABSPATH')) {
	exit;
}

/* Renders one relationship autocomplete field: input, results, selected items and hidden inputs */
/* NOTE: The four instances (container/contained × front-end/admin) differ only in element IDs and
   input classes; the ARIA wiring between input, listbox and results must stay identical */
function tmv_em_render_autocomplete_field(array $config): void {

	$root_id			= (string) ($config['root_id'] ?? '');
	$root_class			= (string) ($config['root_class'] ?? '');
	$input_id			= (string) ($config['input_id'] ?? '');
	$input_class		= (string) ($config['input_class'] ?? '');
	$results_id			= (string) ($config['results_id'] ?? '');
	$selected_id		= (string) ($config['selected_id'] ?? '');
	$hidden_inputs_id	= (string) ($config['hidden_inputs_id'] ?? '');

	if ($root_id === '' || $input_id === '' || $results_id === '') {
		return;
	}
?>

	<!---- AUTOCOMPLETE BLOCK ---->
	<div
		id="<?php echo esc_attr($root_id);?>"
		class="<?php echo esc_attr($root_class);?>"
	>

		<!-- Autocomplete field -->
		<input
			type="text"
			id="<?php echo esc_attr($input_id);?>"
			class="<?php echo esc_attr($input_class);?>"
			placeholder="<?php esc_attr_e('Start typing an event title', 'tmv-event-manager');?>"
			autocomplete="off"
			role="combobox"
			aria-autocomplete="list"
			aria-controls="<?php echo esc_attr($results_id);?>"
			aria-expanded="false"
		>

		<!-- Results -->
		<div
			id="<?php echo esc_attr($results_id);?>"
			class="tmv-autocomplete-results tmv-hidden"
			role="listbox"
		></div>

		<!-- Selected events -->
		<div
			id="<?php echo esc_attr($selected_id);?>"
			class="tmv-autocomplete-selected"
		></div>

		<!-- Hidden inputs -->
		<div id="<?php echo esc_attr($hidden_inputs_id);?>"></div>

	</div>

<?php }
