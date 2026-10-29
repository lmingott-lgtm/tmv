<?php

if (!defined('ABSPATH')) {
	exit;
}


/* ====================================
   TEMPLATE: EVENT OCCURRENCE FIELDS
==================================== */

/* RENDERS THE FIELDS OF ONE EVENT OCCURRENCE, IN BOTH EDITING CONTEXTS */
function tmv_em_render_occurrence_fields(array $config): void {

	$context	= ($config['context'] ?? '') === 'admin' ? 'admin' : 'form';
	$index		= $config['index'] ?? 0;
	$occurrence	= is_array($config['occurrence'] ?? null) ? $config['occurrence'] : [];

	/* NOTE: The index can also be the "__INDEX__" placeholder used by the JavaScript templates */
	$index_attribute = esc_attr((string) $index);

	/* Presentation and field naming depend on the editing context */
	$styles = [
		'form' => [
			'block'			=> 'tmv-form-input-block',
			'header'		=> 'tmv-form-input-block-header',
			'heading_tag'	=> 'span',
			'heading'		=> 'tmv-heading-large',
			'remove'		=> 'tmv-button tmv-button--small tmv-button--remove',
			'label'			=> 'tmv-heading',
			'input'			=> 'tmv-form-input tmv-form-input--full',
			'options'		=> 'tmv-options',
			'option'		=> 'tmv-option',
			'id_prefix'		=> 'tmv_occurrence_',
			'name_prefix'	=> 'tmv_occurrences',
		],

		'admin' => [
			'block'			=> 'tmv-admin-input-block',
			'header'		=> 'tmv-admin-header',
			'heading_tag'	=> 'p',
			'heading'		=> 'tmv-admin-heading',
			'remove'		=> 'tmv-admin-button tmv-admin-button--remove',
			'label'			=> 'tmv-admin-label',
			'input'			=> 'tmv-admin-input',
			'options'		=> 'tmv-admin-options',
			'option'		=> 'tmv-admin-option',
			'id_prefix'		=> 'tmv_occurrence_admin_',
			'name_prefix'	=> 'tmv_occurrences_admin',
		],
	][$context];

	/* NOTE: Only the public form marks Start Date as required. Reviewers must be able to save an
	   incomplete draft; completeness is enforced server-side before publication instead */
	$mark_required	= $context === 'form';
	$remove_label	= __('Remove occurrence', 'tmv-event-manager');

	/* Renders one date or time field with its label */
	$render_field = static function (string $key, string $type, string $label, bool $required = false) use ($styles, $index_attribute, $occurrence, $mark_required): void {

		$field_id = $styles['id_prefix'] . $index_attribute . '_' . $key;
	?>

		<!-- Label -->
		<label
			for="<?php echo esc_attr($field_id);?>"
			class="<?php echo esc_attr($styles['label']);?>"
		>
			<?php echo esc_html($label);?>
		</label>

		<!-- Input box -->
		<input
			type="<?php echo esc_attr($type);?>"
			id="<?php echo esc_attr($field_id);?>"
			name="<?php echo esc_attr($styles['name_prefix']);?>[<?php echo $index_attribute;?>][<?php echo esc_attr($key);?>]"
			class="<?php echo esc_attr($styles['input']);?>"
			value="<?php echo esc_attr($occurrence[$key] ?? '');?>"
			<?php if ($mark_required && $required) :?>
				required
			<?php endif;?>
		>
	<?php
	};
?>


<div class="<?php echo esc_attr($styles['block']);?>">

	<!---- HEADER (OCCURRENCE NUMBER + REMOVE BUTTON) ---->
	<div class="<?php echo esc_attr($styles['header']);?>">

		<!-- Occurrence number -->
		<!-- NOTE: The number itself is filled by JavaScript, which renumbers the blocks on
		     every add or remove -->
		<<?php echo esc_attr($styles['heading_tag']);?> class="<?php echo esc_attr($styles['heading']);?>">
			<?php esc_html_e('Occurrence', 'tmv-event-manager');?>
			<span class="tmv-item-number"></span>
		</<?php echo esc_attr($styles['heading_tag']);?>>

		<!-- REMOVE button -->
		<button
			type="button"
			class="<?php echo esc_attr($styles['remove']);?>"
			aria-label="<?php echo esc_attr($remove_label);?>"
			<?php if ($context === 'form') :?>
				data-tooltip="<?php echo esc_attr($remove_label);?>"
			<?php endif;?>
		></button>

	</div>

	<!---- START & END DATE ---->
	<div class="tmv-flex-row">

		<!-- Start Date -->
		<div class="tmv-flex-col">
			<?php $render_field('date_start', 'date', __('Start Date*', 'tmv-event-manager'), true);?>
		</div>

		<!-- End Date -->
		<!-- NOTE: Revealed by JavaScript only when the multi-day option is selected -->
		<div
			class="tmv-flex-col tmv-hidden"
			data-tmv-occurrence-end-date-block
		>
			<?php $render_field('date_end', 'date', __('End Date*', 'tmv-event-manager'));?>
		</div>

	</div>

	<!---- START & END TIME ---->
	<!-- NOTE: Revealed by JavaScript only when the time option is selected -->
	<div
		class="tmv-flex-row tmv-hidden"
		data-tmv-occurrence-time-block
	>

		<!-- Start Time -->
		<div class="tmv-flex-col">
			<?php $render_field('time_start', 'time', __('Start Time*', 'tmv-event-manager'));?>
		</div>

		<!-- End Time -->
		<div class="tmv-flex-col">
			<?php $render_field('time_end', 'time', __('End Time*', 'tmv-event-manager'));?>
		</div>

	</div>

	<!---- OCCURRENCE OPTIONS ---->
	<fieldset class="<?php echo esc_attr($styles['options']);?>">

		<!-- Visually hidden legend for accessibility -->
		<legend class="tmv-visually-hidden"><?php esc_html_e('Date and time options', 'tmv-event-manager');?></legend>

		<!-- Multi-day occurrence -->
		<label class="<?php echo esc_attr($styles['option']);?>">
			<input
				type="checkbox"
				name="<?php echo esc_attr($styles['name_prefix']);?>[<?php echo $index_attribute;?>][is_multi_day]"
				value="1"
				<?php checked(!empty($occurrence['is_multi_day']));?>
			>
			<span><?php esc_html_e('Multi-day occurrence', 'tmv-event-manager');?></span>
		</label>

		<!-- Specify time -->
		<label class="<?php echo esc_attr($styles['option']);?>">
			<input
				type="checkbox"
				name="<?php echo esc_attr($styles['name_prefix']);?>[<?php echo $index_attribute;?>][has_time]"
				value="1"
				<?php checked(!empty($occurrence['has_time']));?>
			>
			<span><?php esc_html_e('Specify time', 'tmv-event-manager');?></span>
		</label>

	</fieldset>

</div>

<?php }
