<?php

if (!defined('ABSPATH')) {
	exit;
}

/* Renders the fields for a single speaker or organizer */
function render_single_person_fields(string $type, $index, array $person): void {
	$label		  = $type === 'speaker' ? 'Speaker' : 'Organizer';
	$remove_label = $type === 'speaker' ? __('Remove speaker', 'tmv-event-manager') : __('Remove organizer', 'tmv-event-manager');
	$name_prefix  = $type === 'speaker' ? 'tmv_speakers_admin' : 'tmv_organizers_admin';
?>

<!-- =====================================================
     TEMPLATE: PERSON FIELDS BOX IN ADMIN EVENT EDITOR
====================================================== -->

	<!------ PERSON CARD ------>
	<div class="tmv-admin-input-block tmv-admin-<?php echo esc_attr($type);?>-block">

		<!---- HEADER (PERSON NUMBER + REMOVE BUTTON) ---->
		<div class="tmv-admin-header">

			<!-- Speaker/Organizer number  -->
			<p class="tmv-admin-heading">
				<?php echo esc_html($label);?>
				<span class="tmv-item-number">
					<?php echo esc_html((string) ($index + 1));?>
				</span>
			</p>

			<!-- REMOVE button  -->
			<button
				type="button"
				class="tmv-admin-button tmv-admin-button--remove"
				aria-label="<?php echo esc_attr($remove_label);?>"
			>
				−
			</button>
			
		</div>

		<!---- FIRST NAME & LAST NAME ---->
		<div class="tmv-flex-row">

			<!-- First name -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_first_name"
					class="tmv-admin-label"
				>
					<?php esc_html_e('First Name*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="text"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_first_name"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][first_name]"
					value="<?php echo esc_attr($person['first_name'] ?? '');?>"
					class="tmv-admin-input"
					required
				>
				
			</div>

			<!-- Last name -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_last_name"
					class="tmv-admin-label"
				>
					<?php esc_html_e('Last Name*', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="text"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_last_name"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][last_name]"
					value="<?php echo esc_attr($person['last_name'] ?? '');?>"
					class="tmv-admin-input"
					required
				>
				
			</div>
			
		</div>

		<!---- AFFILIATION & E-MAIL ---->
		<div class="tmv-flex-row">

			<!-- Affiliation -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_affiliation"
					class="tmv-admin-label"
				>
					<?php esc_html_e('Affiliation', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="text"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_affiliation"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index); ?>][affiliation]"
					value="<?php echo esc_attr($person['affiliation'] ?? ''); ?>"
					class="tmv-admin-input"
				>
				
			</div>

			<!-- Email address -->
			<div class="tmv-flex-col">

				<!-- Label -->
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_email"
					class="tmv-admin-label"
				>
					<?php esc_html_e('E-mail', 'tmv-event-manager');?>
				</label>

				<!-- Input box -->
				<input
					type="email"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_email"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][email]"
					value="<?php echo esc_attr($person['email'] ?? '');?>"
					class="tmv-admin-input"
					placeholder="name@example.com"
				>
				
			</div>
			
		</div>

		<?php if ($type === 'speaker') :?>

			<!---- PERSONAL WEBSITE ---->
			<div class="tmv-flex-row">
				<div class="tmv-flex-col">
	
					<!-- Label -->
					<label
						for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_website"
						class="tmv-admin-label"
					>
						<?php esc_html_e('Personal Website', 'tmv-event-manager');?>
					</label>
	
					<!-- Input box -->
					<input
						type="url"
						id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_website"
						name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][website]"
						value="<?php echo esc_attr($person['website'] ?? '');?>"
						class="tmv-admin-input"
						placeholder="https://example.com"
					>
					
				</div>
			</div>

			<!---- SPEAKER PRESENCE DATES ---->
			<div class="tmv-flex-row">

				<!-- In Trieste from -->
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_start"
						class="tmv-admin-label"
					>
						<?php esc_html_e('In Trieste from', 'tmv-event-manager');?>
					</label>

					<!-- Input box -->
					<input
						type="date"
						id="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_start"
						name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][presence_date_start]"
						value="<?php echo esc_attr($person['presence_date_start'] ?? '');?>"
						class="tmv-admin-input"
					>
					
				</div>

				<!-- In Trieste until -->
				<div class="tmv-flex-col">

					<!-- Label -->
					<label
						for="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_end"
						class="tmv-admin-label"
					>
						<?php esc_html_e('In Trieste until', 'tmv-event-manager');?>
					</label>

					<!-- Input box -->
					<input
						type="date"
						id="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_end"
						name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][presence_date_end]"
						value="<?php echo esc_attr($person['presence_date_end'] ?? '');?>"
						class="tmv-admin-input"
					>
					
				</div>
				
			</div>
		
		<?php endif; ?>

	</div>
	
<?php }
