<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- =====================================================
     TEMPLATE: OCCURRENCE FIELDS BOX IN ADMIN EVENT EDITOR
====================================================== -->

<div class="tmv-admin-input-block">

	<!---- HEADER (OCCURRENCE NUMBER + REMOVE BUTTON) ---->
	<div class="tmv-admin-header">

		<!-- Occurrence number  -->
		<p class="tmv-admin-heading">
			<?php esc_html_e('Occurrence', 'tmv-event-manager');?>
			<span class="tmv-item-number"></span>
		</p>

		<!-- REMOVE button  -->
		<button
			type="button"
			class="tmv-admin-button tmv-admin-button--remove"
			aria-label="<?php echo esc_attr__('Remove occurrence', 'tmv-event-manager');?>"
		></button>
		
	</div>

	<!---- START/END DATE ---->
	<div class="tmv-flex-row">

		<!-- Start Date -->
		<div class="tmv-flex-col">

			<!-- Label -->
			<label
				for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_start"
				class="tmv-admin-label"
			>
				<?php esc_html_e('Start Date*', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="date"
				id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_start"
				name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][date_start]"
				class="tmv-admin-input"
				value="<?php echo esc_attr($occurrence['date_start'] ?? '');?>"
			>
			
		</div>

		<!-- End Date -->
		<div
			class="tmv-flex-col tmv-hidden"
			data-tmv-occurrence-end-date-block
		>

			<!-- Label -->
			<label
				for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_end"
				class="tmv-admin-label"
			>
				<?php esc_html_e('End Date*', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="date"
				id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_date_end"
				name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][date_end]"
				class="tmv-admin-input"
				value="<?php echo esc_attr($occurrence['date_end'] ?? '');?>"
			>
			
		</div>
		
	</div>

	<!---- START/END TIME ---->
	<div
		class="tmv-flex-row tmv-hidden"
		data-tmv-occurrence-time-block
	>

		<!-- Start Time -->
		<div class="tmv-flex-col">

			<!-- Label -->
			<label
				for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_start"
				class="tmv-admin-label"
			>
				<?php esc_html_e('Start Time*', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="time"
				id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_start"
				name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][time_start]"
				class="tmv-admin-input"
				value="<?php echo esc_attr($occurrence['time_start'] ?? '');?>"
			>
			
		</div>

		<!-- End Time -->
		<div class="tmv-flex-col">

			<!-- Label -->
			<label
				for="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_end"
				class="tmv-admin-label"
			>
				<?php esc_html_e('End Time*', 'tmv-event-manager');?>
			</label>

			<!-- Input box -->
			<input
				type="time"
				id="tmv_occurrence_admin_<?php echo esc_attr($index);?>_time_end"
				name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][time_end]"
				class="tmv-admin-input"
				value="<?php echo esc_attr($occurrence['time_end'] ?? '');?>"
			>
			
		</div>
		
	</div>

	<!-- Occurrence options -->
	<fieldset class="tmv-admin-options">

		<!-- Multi-day option -->
		<label class="tmv-admin-option">
			<input
				type="checkbox"
				name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][is_multi_day]"
				value="1"
				<?php checked(!empty($occurrence['is_multi_day']));?>
			>
			<span><?php esc_html_e('Multi-day occurrence', 'tmv-event-manager');?></span>
		</label>

		<!-- Time option -->
		<label class="tmv-admin-option">
			<input
				type="checkbox"
				name="tmv_occurrences_admin[<?php echo esc_attr($index);?>][has_time]"
				value="1"
				<?php checked(!empty($occurrence['has_time']));?>
			>
			<span><?php esc_html_e('Specify time', 'tmv-event-manager');?></span>
		</label>
		
	</fieldset>
	
</div>
