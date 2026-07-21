<?php

if (!defined('ABSPATH')) {
	exit;
}

/* Renders the fields for a single speaker or organizer.
 *
 * @param string     $type   Person type: speaker or organizer.
 * @param int|string $index  Row index or JavaScript template placeholder.
 * @param array      $person Stored person data.
 */
function tmv_em_render_single_person_fields(
	string $type,
	$index,
	array $person
): void {
	$label = ucfirst($type);

	$name_prefix = $type === 'speaker'
		? 'tmv_speakers_admin'
		: 'tmv_organizers_admin';
	?>

	<!-- Person card -->
	<div
		class="
			tmv-admin-person
			tmv-admin-<?php echo esc_attr($type); ?>-block
		"
	>

		<!-- Person card header -->
		<div class="tmv-admin-person-header">
			<h4 class="tmv-admin-person-title">
				<?php echo esc_html($label); ?>
				<span class="tmv-admin-person-number">
					<?php echo is_numeric($index) ? esc_html((int) $index + 1) : ''; ?>
				</span>
			</h4>

			<button
				type="button"
				class="
					button
					tmv-admin-remove-<?php echo esc_attr($type); ?>
				"
				aria-label="Remove <?php echo esc_attr(strtolower($label)); ?>"
			>−</button>
		</div>

		<!-- Person name fields -->
		<div class="tmv-admin-person-row">

			<!-- First name -->
			<p class="tmv-admin-field tmv-admin-column">
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_first_name"
					class="tmv-admin-label"
				>
					First name*
				</label>

				<input
					type="text"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_first_name"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][first_name]"
					value="<?php echo esc_attr($person['first_name'] ?? '');?>"
					class="tmv-admin-control"
					required
				>
			</p>

			<!-- Last name -->
			<p class="tmv-admin-field tmv-admin-column">
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_last_name"
					class="tmv-admin-label"
				>
					Last name*
				</label>

				<input
					type="text"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_last_name"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][last_name]"
					value="<?php echo esc_attr($person['last_name'] ?? '');?>"
					class="tmv-admin-control"
					required
				>
			</p>
		</div>

		<!-- Person affiliation and e-mail -->
		<div class="tmv-admin-person-row">

			<!-- Affiliation -->
			<p class="tmv-admin-field tmv-admin-column">
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_affiliation"
					class="tmv-admin-label"
				>
					Affiliation
				</label>

				<input
					type="text"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_affiliation"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index); ?>][affiliation]"
					value="<?php echo esc_attr($person['affiliation'] ?? ''); ?>"
					class="tmv-admin-control"
				>
			</p>

			<!-- Email address -->
			<p class="tmv-admin-field tmv-admin-column">
				<label
					for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_email"
					class="tmv-admin-label"
				>
					Email
				</label>

				<input
					type="email"
					id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_email"
					name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][email]"
					value="<?php echo esc_attr($person['email'] ?? '');?>"
					class="tmv-admin-control"
				>
			</p>
		</div>

		<!-- Personal website -->
		<p class="tmv-admin-field">
			<label
				for="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_website"
				class="tmv-admin-label"
			>
				Personal website
			</label>

			<input
				type="url"
				id="tmv_<?php echo esc_attr($type);?>_<?php echo esc_attr($index);?>_website"
				name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][website]"
				value="<?php echo esc_attr($person['website'] ?? '');?>"
				class="tmv-admin-control"
			>
		</p>

		<!-- Speaker presence dates -->
		<?php if ($type === 'speaker') : ?>
			<div class="tmv-admin-person-row">

				<!-- Presence start date -->
				<p class="tmv-admin-field tmv-admin-column">
					<label
						for="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_start"
						class="tmv-admin-label"
					>
						In Trieste from
					</label>

					<input
						type="date"
						id="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_start"
						name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][presence_date_start]"
						value="<?php echo esc_attr($person['presence_date_start'] ?? '');?>"
						class="tmv-admin-control"
					>
				</p>

				<!-- Presence end date -->
				<p class="tmv-admin-field tmv-admin-column">
					<label
						for="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_end"
						class="tmv-admin-label"
					>
						In Trieste until
					</label>

					<input
						type="date"
						id="tmv_speaker_<?php echo esc_attr($index);?>_presence_date_end"
						name="<?php echo esc_attr($name_prefix);?>[<?php echo esc_attr($index);?>][presence_date_end]"
						value="<?php echo esc_attr($person['presence_date_end'] ?? '');?>"
						class="tmv-admin-control"
					>
				</p>
			</div>
		<?php endif; ?>

	</div>
	<?php
}
