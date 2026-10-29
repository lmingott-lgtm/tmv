<?php

if (!defined('ABSPATH')) {
	exit;
}


/* ============================================
   TEMPLATE: RELATIONSHIP AUTOCOMPLETE FIELD
============================================ */

/* RENDERS ONE RELATIONSHIP AUTOCOMPLETE FIELD, IN BOTH EDITING CONTEXTS AND FOR BOTH ROLES */
function tmv_em_render_autocomplete_field(array $config): void {

	$context	= ($config['context'] ?? '') === 'admin' ? 'admin' : 'form';
	$role		= ($config['role'] ?? '') === 'contained' ? 'contained' : 'container';
	$label_tag	= in_array($config['label_tag'] ?? '', ['label', 'legend', 'p'], true) ? $config['label_tag'] : 'p';

	$root_id			= (string) ($config['root_id'] ?? '');
	$input_id			= (string) ($config['input_id'] ?? '');
	$results_id			= (string) ($config['results_id'] ?? '');
	$selected_id		= (string) ($config['selected_id'] ?? '');
	$hidden_inputs_id	= (string) ($config['hidden_inputs_id'] ?? '');

	/* Without these three ids the JavaScript cannot wire the field up, so nothing is rendered */
	if ($root_id === '' || $input_id === '' || $results_id === '') {
		return;
	}

	/* Presentation depends on the editing context */
	$styles = [
		'form' => [
			'root'			=> 'tmv-form-autocomplete',
			'input'			=> 'tmv-form-input tmv-form-input--full',
			'label'			=> 'tmv-heading-large',
			'explanation'	=> 'tmv-explanation tmv-text-small',
		],

		'admin' => [
			'root'			=> 'tmv-admin-autocomplete',
			'input'			=> 'widefat',
			'label'			=> 'tmv-admin-label',
			'explanation'	=> 'tmv-admin-explanation',
		],
	][$context];

	/* Wording depends on the relationship role */
	$texts = [
		'container' => [
			'label'			=> __('Container Event', 'tmv-event-manager'),
			'explanation'	=> __('Start typing and select one compatible container event.', 'tmv-event-manager'),
		],

		'contained' => [
			'label'			=> __('Contained Events', 'tmv-event-manager'),
			'explanation'	=> __('Start typing and select one or more compatible contained events.', 'tmv-event-manager'),
		],
	][$role];
?>


	<!---- LABEL ---->
	<!-- NOTE: The tag is variable because the caller decides whether the field sits in a
	     fieldset (legend), next to a single input (label), or on its own (p) -->
	<<?php echo esc_attr($label_tag);?>
		class="<?php echo esc_attr($styles['label']);?>"
		<?php if ($label_tag === 'label') :?>
			for="<?php echo esc_attr($input_id);?>"
		<?php endif;?>
	>
		<?php echo esc_html($texts['label']);?>
	</<?php echo esc_attr($label_tag);?>>

	<!---- EXPLANATION ---->
	<div
		id="<?php echo esc_attr($input_id);?>-description"
		class="<?php echo esc_attr($styles['explanation']);?>"
	>
		<?php echo esc_html($texts['explanation']);?>
	</div>

	<!---- AUTOCOMPLETE BLOCK ---->
	<div
		id="<?php echo esc_attr($root_id);?>"
		class="<?php echo esc_attr($styles['root']);?>"
	>

		<!-- Autocomplete input box -->
		<!-- NOTE: The label above only names this input when it is rendered as a <label for>. A
		     <legend> names the surrounding fieldset instead, and a <p> names nothing at all, so in
		     those two cases the input carries the same wording as its own accessible name -->
		<input
			type="text"
			id="<?php echo esc_attr($input_id);?>"
			class="<?php echo esc_attr($styles['input']);?>"
			placeholder="<?php esc_attr_e('Start typing an event title', 'tmv-event-manager');?>"
			autocomplete="off"
			role="combobox"
			aria-autocomplete="list"
			aria-controls="<?php echo esc_attr($results_id);?>"
			aria-describedby="<?php echo esc_attr($input_id);?>-description"
			aria-expanded="false"
			<?php if ($label_tag !== 'label') :?>
				aria-label="<?php echo esc_attr($texts['label']);?>"
			<?php endif;?>
		>

		<!-- Autocomplete results -->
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
		<!-- NOTE: Filled by JavaScript with the ids actually submitted with the form -->
		<div id="<?php echo esc_attr($hidden_inputs_id);?>"></div>

	</div>

<?php }
