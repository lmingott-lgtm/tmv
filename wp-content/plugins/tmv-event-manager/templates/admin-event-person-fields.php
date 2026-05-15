<?php

if (!defined('ABSPATH')) {
	exit;
}

if (!function_exists('tmv_em_render_person_fields')) {
	function tmv_em_render_person_fields(string $label, string $field_name, array $rows): void {
		foreach ($rows as $index => $person) :
			?>
			<div class="tmv-admin-person-card tmv-admin-<?php echo esc_attr($type); ?>-block">
				<h4 class="tmv-admin-person-title">
					<?php echo esc_html(ucfirst($type)); ?>
				</h4>
			
				<p class="tmv-admin-field">
					<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_first_name">
						First name
					</label>
					<input
						type="text"
						id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_first_name"
						name="tmv_<?php echo esc_attr($type); ?>s[<?php echo esc_attr($index); ?>][first_name]"
						value="<?php echo esc_attr($person['first_name'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>
			
				<p class="tmv-admin-field">
					<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_last_name">
						Last name
					</label>
					<input
						type="text"
						id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_last_name"
						name="tmv_<?php echo esc_attr($type); ?>s[<?php echo esc_attr($index); ?>][last_name]"
						value="<?php echo esc_attr($person['last_name'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>
			
				<p class="tmv-admin-field">
					<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_affiliation">
						Affiliation
					</label>
					<input
						type="text"
						id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_affiliation"
						name="tmv_<?php echo esc_attr($type); ?>s[<?php echo esc_attr($index); ?>][affiliation]"
						value="<?php echo esc_attr($person['affiliation'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>
			
				<p class="tmv-admin-field">
					<label for="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_email">
						Email
					</label>
					<input
						type="email"
						id="tmv_<?php echo esc_attr($type); ?>_<?php echo esc_attr($index); ?>_email"
						name="tmv_<?php echo esc_attr($type); ?>s[<?php echo esc_attr($index); ?>][email]"
						value="<?php echo esc_attr($person['email'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>
			
				<p class="tmv-admin-remove-row">
					<button
						type="button"
						class="button tmv-admin-remove-<?php echo esc_attr($type); ?>"
						aria-label="Remove <?php echo esc_attr($type); ?>"
					>
						-
					</button>
				</p>
			</div>
			<?php
		endforeach;
	}
}
