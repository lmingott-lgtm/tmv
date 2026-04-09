<?php
/**
 * Public Event Form Template
 *
 * Variables available:
 * - $message
 * - $institutions
 * - $topics
 */
?>

<div class="tmv-public-event-form-wrapper">
	<?php echo $message; ?>

	<form method="post" class="tmv-public-event-form">
		<?php wp_nonce_field(self::NONCE_ACTION, 'tmv_public_event_form_nonce'); ?>

		<input
			type="text"
			name="tmv_hp_field"
			value=""
			autocomplete="off"
			style="position:absolute; left:-9999px;"
		>

		<input type="hidden" name="tmv_public_event_form_submitted" value="1">

		<p>
			<label for="tmv_title"><strong>Title</strong></label><br>
			<input
				type="text"
				id="tmv_title"
				name="tmv_title"
				required
				maxlength="255"
				style="width:100%;"
			>
		</p>

		<p>
			<label for="tmv_format"><strong>Formats</strong></label><br>
			<select
				id="tmv_format"
				name="tmv_format"
				required
				style="width:100%;"
			>
				<option value="">Select format</option>

				<?php foreach ($formats as $format) : ?>
					<option value="<?php echo esc_attr($format->term_id); ?>">
						<?php echo esc_html($format->name); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="tmv_institution"><strong>Institution</strong></label><br>
			<select
				id="tmv_institution"
				name="tmv_institution"
				required
				style="width:100%;"
			>
				<option value="">Select institution</option>

				<?php foreach ($institutions as $institution) : ?>
					<option value="<?php echo esc_attr($institution->term_id); ?>">
						<?php echo esc_html($institution->name); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		  
		<p>
			<label for="tmv_modality"><strong>Modality</strong></label><br>
			<select
				id="tmv_modality"
				name="tmv_modality"
				required
				style="width:100%;"
			>
				<option value="">Select modality</option>

				<?php foreach ($modalities as $modality) : ?>
					<option value="<?php echo esc_attr($modality->term_id); ?>">
						<?php echo esc_html($modality->name); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<fieldset style="margin-bottom:1.5em;">
			<legend><strong>Topics</strong></legend>

			<?php foreach ($topics as $topic) : ?>
				<label style="display:block; margin-bottom:0.5em;">
					<input
						type="checkbox"
						name="tmv_topics[]"
						value="<?php echo esc_attr($topic->term_id); ?>"
					>
					<?php echo esc_html($topic->name); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>

		<p>
			<label for="tmv_date_start"><strong>Start date (UTC)</strong></label><br>
			<input
				type="datetime-local"
				id="tmv_date_start"
				name="tmv_date_start"
				required
				style="width:100%;"
			>
		</p>
		  
		<p>
			<label for="tmv_date_end"><strong>End date (UTC)</strong></label><br>
			<input
				type="datetime-local"
				id="tmv_date_end"
				name="tmv_date_end"
				required
				style="width:100%;"
			>
		</p>

		<p>
			<label for="tmv_url"><strong>URL</strong></label><br>
			<input
				type="url"
				id="tmv_url"
				name="tmv_url"
				placeholder="https://example.org/event-page"
				style="width:100%;"
			>
		</p>

		<p>
			<input type="submit" value="Submit Event">
		</p>
	</form>
</div>