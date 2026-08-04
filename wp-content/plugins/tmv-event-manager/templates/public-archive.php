<?php

if (!defined('ABSPATH')) {
	exit;
}

require_once TMV_EM_PATH . 'templates/event-filters.php';?>

<!-- ==================================
     TEMPLATE: PUBLIC EVENT ARCHIVE
=================================== -->

<?php
$institutions	= is_wp_error($institutions) ? [] : $institutions;
$event_types	= is_wp_error($event_types) ? [] : $event_types;
$formats		= is_wp_error($formats) ? [] : $formats;
$research_areas	= is_wp_error($research_areas) ? [] : $research_areas;
?>

<section class="tmv-archive">
	<div class="tmv-archive-layout">

		<!------ MAIN (EVENT LIST & PAGINATION) ------>
		<div class="tmv-archive-main">

			<!---- ARCHIVE STATUS ---->
			<p
				id="tmv-archive-status"
				aria-live="polite"
			></p>
		
			<!---- EVENT LIST ---->
			<div id="tmv-archive-list"></div>
		
			<!---- PAGINATION ---->
			<nav
				id="tmv-archive-pagination"
				class="tmv-archive-pagination"
				aria-label="<?php esc_attr_e('Event archive pagination', 'tmv-event-manager'); ?>"
				hidden
			>
				<!-- PREVIOUS Button -->
				<button
					type="button"
					id="tmv-archive-previous"
					class="tmv-button tmv-button--small tmv-button--pagination"
					aria-label="<?php esc_attr_e('Previous page', 'tmv-event-manager'); ?>"
				>
					<span aria-hidden="true">&#9664;&#xfe0e;</span>
				</button>

				<!-- Page number -->
				<span id="tmv-archive-page-info"></span>

				<!-- NEXT Button -->
				<button
					type="button"
					id="tmv-archive-next"
					class="tmv-button tmv-button--small tmv-button--pagination"
					aria-label="<?php esc_attr_e('Next page', 'tmv-event-manager'); ?>"
				>
					<span aria-hidden="true">&#9654;&#xfe0e;</span>
				</button>
				
			</nav>

		</div>

		<!------ SIDEBAR (FILTERS) ------>
		<aside class="tmv-archive-sidebar">
			<form
				id="tmv-archive-filters"
				class="tmv-filters"
			>
			
				<h3><?php esc_html_e('Filter by', 'tmv-event-manager');?></h3>

				<!---- Institution, Format, Research Area ---->
				<div class="tmv-filter-wrapper">

					<!-- Institution -->
					<fieldset class="tmv-filter">
						<legend class="tmv-heading-large">
							<?php esc_html_e('Institution', 'tmv-event-manager');?>
						</legend>
						<div class="tmv-wrapper tmv-wrapper--small tmv-options">
							<?php foreach ($institutions as $institution) : ?>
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
							<?php endforeach; ?>
						</div>
					</fieldset>
			
					<!-- Format -->
					<fieldset class="tmv-filter">
						<legend class="tmv-heading-large">
							<?php esc_html_e('Format', 'tmv-event-manager');?>
						</legend>
						<div class="tmv-wrapper tmv-wrapper--small tmv-options">
							<?php foreach ($formats as $format) : ?>
								<label class="tmv-option">
									<input
										type="checkbox"
										name="format[]"
										value="<?php echo esc_attr($format->slug); ?>"
									>
									<span>
										<?php echo esc_html($format->name);?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
			
					<!-- Research Area -->
					<fieldset class="tmv-filter">
						<legend class="tmv-heading-large">
							<?php esc_html_e('Research Area', 'tmv-event-manager');?>
						</legend>
						<div class="tmv-wrapper tmv-wrapper--small tmv-options">
							<?php foreach ($research_areas as $research_area) : ?>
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
							<?php endforeach; ?>
						</div>
					</fieldset>
			
				</div>
			
				<!---- Event Type ---->
				<div class="tmv-filter-wrapper tmv-filter-wrapper--type">
					<fieldset class="tmv-filter">
						<legend class="tmv-heading-large">
							<?php esc_html_e('Event Type', 'tmv-event-manager');?>
						</legend>
						<div class="tmv-wrapper tmv-wrapper--small tmv-options tmv-options--type">
							<?php foreach ($event_types as $event_type) : ?>
								<label class="tmv-option">
									<input
										type="checkbox"
										name="event_type[]"
										value="<?php echo esc_attr($event_type->slug); ?>"
									>
									<span>
										<?php echo esc_html($event_type->name); ?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</div>
			
				<!---- Buttons ---->
				<div class="tmv-filter-actions">
					<button
						type="submit"
						class="tmv-button"
					>
						<?php esc_html_e('Apply filters', 'tmv-event-manager');?>
					</button>
					<button
						type="reset"
						class="tmv-button"
					>
						<?php esc_html_e('Reset filters', 'tmv-event-manager');?>
					</button>
				</div>
			
			</form>
		</aside>

	</div>
</section>
