<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ============================================================
     TEMPLATE: EVENT FILTERS (SHARED BY ARCHIVE AND CALENDAR)
============================================================= -->

<?php

/* RENDERS THE INSTITUTION / FORMAT / RESEARCH AREA / EVENT TYPE FILTERS FORM */
function tmv_em_render_event_filters(array $filter_terms, string $form_id): void {

	$institutions	= $filter_terms['institutions'] ?? [];
	$event_types	= $filter_terms['event_types'] ?? [];
	$formats		= $filter_terms['formats'] ?? [];
	$research_areas	= $filter_terms['research_areas'] ?? [];

	/* Nothing to filter by: the whole form is skipped */
	if (empty($institutions) && empty($event_types) && empty($formats) && empty($research_areas)) {
		return;
	}
?>


	<form
		id="<?php echo esc_attr($form_id);?>"
		class="tmv-filters"
	>

		<!------ HEADING ------>
		<h3><?php esc_html_e('Filter by', 'tmv-event-manager');?></h3>

		<!------ INSTITUTION, FORMAT, RESEARCH AREA ------>
		<div class="tmv-filter-wrapper">

			<!---- INSTITUTION ---->
			<?php if (!empty($institutions)) :?>
				<fieldset class="tmv-filter">

					<!-- Legend -->
					<legend class="tmv-heading-large">
						<?php esc_html_e('Institution', 'tmv-event-manager');?>
					</legend>

					<!-- Checkboxes -->
					<div class="tmv-wrapper tmv-wrapper--small tmv-options">
						<?php foreach ($institutions as $institution) :?>
							<label class="tmv-option">
								<input
									type="checkbox"
									name="institution[]"
									value="<?php echo esc_attr($institution->slug);?>"
								>
								<span>
									<?php echo esc_html(TMV_EM_Event_Types::get_venue_label($institution->slug, true));?>
								</span>
							</label>
						<?php endforeach;?>
					</div>

				</fieldset>
			<?php endif;?>

			<!---- FORMAT ---->
			<?php if (!empty($formats)) :?>
				<fieldset class="tmv-filter">

					<!-- Legend -->
					<legend class="tmv-heading-large">
						<?php esc_html_e('Format', 'tmv-event-manager');?>
					</legend>

					<!-- Checkboxes -->
					<div class="tmv-wrapper tmv-wrapper--small tmv-options">
						<?php foreach ($formats as $format) :?>
							<label class="tmv-option">
								<input
									type="checkbox"
									name="format[]"
									value="<?php echo esc_attr($format->slug);?>"
								>
								<span>
									<?php echo esc_html($format->name);?>
								</span>
							</label>
						<?php endforeach;?>
					</div>

				</fieldset>
			<?php endif;?>

			<!---- RESEARCH AREA ---->
			<?php if (!empty($research_areas)) :?>
				<fieldset class="tmv-filter">

					<!-- Legend -->
					<legend class="tmv-heading-large">
						<?php esc_html_e('Research Area', 'tmv-event-manager');?>
					</legend>

					<!-- Checkboxes -->
					<div class="tmv-wrapper tmv-wrapper--small tmv-options">
						<?php foreach ($research_areas as $research_area) :?>
							<label class="tmv-option">
								<input
									type="checkbox"
									name="research_area[]"
									value="<?php echo esc_attr($research_area->slug);?>"
								>
								<span>
									<?php echo esc_html($research_area->name);?>
								</span>
							</label>
						<?php endforeach;?>
					</div>

				</fieldset>
			<?php endif;?>

		</div>

		<!------ EVENT TYPE ------>
		<?php if (!empty($event_types)) :?>
			<div class="tmv-filter-wrapper tmv-filter-wrapper--type">
				<fieldset class="tmv-filter">

					<!-- Legend -->
					<legend class="tmv-heading-large">
						<?php esc_html_e('Event Type', 'tmv-event-manager');?>
					</legend>

					<!-- Checkboxes -->
					<div class="tmv-wrapper tmv-wrapper--small tmv-options tmv-options--type">
						<?php foreach ($event_types as $event_type) :?>
							<label class="tmv-option">
								<input
									type="checkbox"
									name="event_type[]"
									value="<?php echo esc_attr($event_type->slug);?>"
								>
								<span>
									<?php echo esc_html($event_type->name);?>
								</span>
							</label>
						<?php endforeach;?>
					</div>

				</fieldset>
			</div>
		<?php endif;?>

		<!------ ACTIONS ------>
		<div class="tmv-filter-actions">

			<!-- Apply filters -->
			<button
				type="submit"
				class="tmv-button"
			>
				<?php esc_html_e('Apply filters', 'tmv-event-manager');?>
			</button>

			<!-- Reset filters -->
			<button
				type="reset"
				class="tmv-button"
			>
				<?php esc_html_e('Reset filters', 'tmv-event-manager');?>
			</button>

		</div>

	</form>

<?php }
