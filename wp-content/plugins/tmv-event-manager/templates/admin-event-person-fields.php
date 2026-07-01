<?php

if (!defined('ABSPATH')) {
	exit;
}

function tmv_em_render_single_person_fields(string $type, $index, array $person): void {
	$label = ucfirst($type);
	$name_prefix = $type === 'speaker' ? 'tmv_speakers_admin' : 'tmv_organizers_admin';
	?>
	<div class="tmv-admin-person-card tmv-admin-<?php echo esc_attr($type); ?>-block">
		<div class="tmv-admin-person-header">
			<h4 class="tmv-admin-person-title"><?php echo esc_html($label); ?></h4>
			<button type="button" class="button tmv-admin-remove-<?php echo esc_attr($type); ?>">-</button>
		</div>

		<div class="tmv-admin-flex-row">

			<!-- First name -->
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_first_name">First name*</label>
				<input
					type="text"
					id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_first_name"
					name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][first_name]"
					value="<?php echo esc_attr($person['first_name'] ?? ''); ?>"
					class="tmv-admin-input"
					required
				>
			</p>

			<!-- Last name -->
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_last_name">Last name*</label>
				<input
					type="text"
					id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_last_name"
					name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][last_name]"
					value="<?php echo esc_attr($person['last_name'] ?? ''); ?>"
					class="tmv-admin-input"
					required
				>
			</p>
			
		</div>

		<div class="tmv-admin-flex-row">

			<!-- Affiliation -->
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_affiliation">Affiliation</label>
				<input
					type="text"
					id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_affiliation"
					name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][affiliation]"
					value="<?php echo esc_attr($person['affiliation'] ?? ''); ?>"
					class="tmv-admin-input"
				>
			</p>

			<!-- E-mail address -->
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_email">Email</label>
				<input
					type="email"
					id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_email"
					name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][email]"
					value="<?php echo esc_attr($person['email'] ?? ''); ?>"
					class="tmv-admin-input"
				>
			</p>
			
		</div>

		<!-- Personal website -->
		<p class="tmv-admin-field">
			<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_website">Personal website</label>
			<input
				type="url"
				id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_website"
				name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][website]"
				value="<?php echo esc_attr($person['website'] ?? ''); ?>"
				class="tmv-admin-input"
			>
		</p>

		<?php if ($type === 'speaker') : ?>
		<div class="tmv-admin-flex-row">
	
			<!-- Presence start date -->
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_speaker_<?php echo esc_attr($index); ?>_presence_date_start">
					In Trieste from
				</label>
				<input
					type="date"
					id="tmv_speaker_<?php echo esc_attr($index); ?>_presence_date_start"
					name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][presence_date_start]"
					value="<?php echo esc_attr($person['presence_date_start'] ?? ''); ?>"
					class="tmv-admin-input"
				>
			</p>
	
			<!-- Presence end date -->
			<p class="tmv-admin-field tmv-admin-flex-col">
				<label for="tmv_speaker_<?php echo esc_attr($index); ?>_presence_date_end">
					In Trieste until
				</label>
				<input
					type="date"
					id="tmv_speaker_<?php echo esc_attr($index); ?>_presence_date_end"
					name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][presence_date_end]"
					value="<?php echo esc_attr($person['presence_date_end'] ?? ''); ?>"
					class="tmv-admin-input"
				>
			</p>

		</div>
		<?php endif; ?>

	</div>
	<?php
}
