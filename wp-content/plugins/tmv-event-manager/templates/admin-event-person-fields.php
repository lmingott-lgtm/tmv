<?php

if (!defined('ABSPATH')) {
	exit;
}

if (!function_exists('tmv_em_render_person_fields')) {
	function tmv_em_render_person_fields(string $label, string $field_name, array $rows): void {
		foreach ($rows as $index => $person) :
			?>
			<div class="tmv-admin-person-card">
				<p class="tmv-admin-person-title">
					<strong><?php echo esc_html($label . ' ' . ($index + 1)); ?></strong>
				</p>

				<p class="tmv-admin-field">
					<label>First name</label>
					<input
						type="text"
						name="<?php echo esc_attr($field_name . '[' . $index . '][first_name]'); ?>"
						value="<?php echo esc_attr($person['first_name'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>

				<p class="tmv-admin-field">
					<label>Last name</label>
					<input
						type="text"
						name="<?php echo esc_attr($field_name . '[' . $index . '][last_name]'); ?>"
						value="<?php echo esc_attr($person['last_name'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>

				<p class="tmv-admin-field">
					<label>Affiliation</label>
					<input
						type="text"
						name="<?php echo esc_attr($field_name . '[' . $index . '][affiliation]'); ?>"
						value="<?php echo esc_attr($person['affiliation'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>

				<p class="tmv-admin-field">
					<label>E-mail address</label>
					<input
						type="email"
						name="<?php echo esc_attr($field_name . '[' . $index . '][email]'); ?>"
						value="<?php echo esc_attr($person['email'] ?? ''); ?>"
						class="tmv-admin-input"
					>
				</p>
			</div>
			<?php
		endforeach;
	}
}
