<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ==========================================
     TEMPLATE: SPEAKER AND ORGANIZER FIELDS
=========================================== -->

<?php

/* RENDERS THE FIELDS OF ONE SPEAKER OR ORGANIZER, IN BOTH EDITING CONTEXTS */
function tmv_em_render_person_fields(array $config): void {

	$context	= ($config['context'] ?? '') === 'admin' ? 'admin' : 'form';
	$type		= ($config['type'] ?? '') === 'organizer' ? 'organizer' : 'speaker';
	$index		= $config['index'] ?? 0;
	$person		= is_array($config['person'] ?? null) ? $config['person'] : [];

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
		],

		'admin' => [
			'block'			=> 'tmv-admin-input-block',
			'header'		=> 'tmv-admin-header',
			'heading_tag'	=> 'p',
			'heading'		=> 'tmv-admin-heading',
			'remove'		=> 'tmv-admin-button tmv-admin-button--remove',
			'label'			=> 'tmv-admin-label',
			'input'			=> 'tmv-admin-input',
		],
	][$context];

	/* NOTE: Only the public form marks fields as required. In the admin editor a missing
	   mandatory field moves the event to Draft instead */
	$mark_required	= $context === 'form';
	$is_speaker		= $type === 'speaker';

	/* Wording depends on the person type */
	$heading_label = $is_speaker
		? __('Speaker', 'tmv-event-manager')
		: __('Organizer', 'tmv-event-manager');

	$remove_label = $is_speaker
		? __('Remove speaker', 'tmv-event-manager')
		: __('Remove organizer', 'tmv-event-manager');

	$name_prefix = ($is_speaker ? 'tmv_speakers' : 'tmv_organizers') . ($context === 'admin' ? '_admin' : '');

	/* Field descriptors, one inner array per rendered row */
	$rows = [
		[
			/* First Name */
			[
				'key'		=> 'first_name',
				'type'		=> 'text',
				'label'		=> __('First Name*', 'tmv-event-manager'),
				'required'	=> true,
			],

			/* Last Name */
			[
				'key'		=> 'last_name',
				'type'		=> 'text',
				'label'		=> __('Last Name*', 'tmv-event-manager'),
				'required'	=> true,
			],
		],

		[
			/* Affiliation */
			[
				'key'	=> 'affiliation',
				'type'	=> 'text',
				'label'	=> __('Affiliation', 'tmv-event-manager'),
			],

			/* E-mail */
			[
				'key'			=> 'email',
				'type'			=> 'email',
				'label'			=> __('E-mail', 'tmv-event-manager'),
				'placeholder'	=> 'name@example.com',
			],
		],
	];

	/* Speaker-only fields */
	if ($is_speaker) {

		$rows[] = [

			/* Personal Website */
			[
				'key'			=> 'website',
				'type'			=> 'url',
				'label'			=> __('Personal website', 'tmv-event-manager'),
				'placeholder'	=> 'https://example.com',
			],
		];

		$rows[] = [

			/* In Trieste from */
			[
				'key'	=> 'presence_date_start',
				'type'	=> 'date',
				'label'	=> __('In Trieste from', 'tmv-event-manager'),
			],

			/* In Trieste until */
			[
				'key'	=> 'presence_date_end',
				'type'	=> 'date',
				'label'	=> __('In Trieste until', 'tmv-event-manager'),
			],
		];
	}
?>


<div class="<?php echo esc_attr($styles['block']);?>">

	<!---- HEADER (PERSON NUMBER + REMOVE BUTTON) ---->
	<div class="<?php echo esc_attr($styles['header']);?>">

		<!-- Person number -->
		<!-- NOTE: The number itself is filled by JavaScript, which renumbers the blocks on
		     every add or remove -->
		<<?php echo esc_attr($styles['heading_tag']);?> class="<?php echo esc_attr($styles['heading']);?>">
			<?php echo esc_html($heading_label);?>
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

	<!---- FIELD ROWS ---->
	<?php foreach ($rows as $row) :?>
		<div class="tmv-flex-row">
			<?php foreach ($row as $field) :?>
				<?php $field_id = 'tmv_' . $type . '_' . $index_attribute . '_' . $field['key'];?>

				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="<?php echo esc_attr($field_id);?>"
						class="<?php echo esc_attr($styles['label']);?>"
					>
						<?php echo esc_html($field['label']);?>
					</label>

					<!-- Input box -->
					<input
						id="<?php echo esc_attr($field_id);?>"
						class="<?php echo esc_attr($styles['input']);?>"
						type="<?php echo esc_attr($field['type']);?>"
						name="<?php echo esc_attr($name_prefix);?>[<?php echo $index_attribute;?>][<?php echo esc_attr($field['key']);?>]"
						value="<?php echo esc_attr($person[$field['key']] ?? '');?>"
						<?php if (!empty($field['placeholder'])) :?>
							placeholder="<?php echo esc_attr($field['placeholder']);?>"
						<?php endif;?>
						<?php if ($mark_required && !empty($field['required'])) :?>
							required
						<?php endif;?>
					>

				</div>
			<?php endforeach;?>
		</div>
	<?php endforeach;?>

</div>

<?php }
