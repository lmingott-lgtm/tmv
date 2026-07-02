<?php

if (!defined('ABSPATH')) {
	exit;
}

$institutions = is_wp_error($institutions)
	? []
	: $institutions;

$event_types = is_wp_error($event_types)
	? []
	: $event_types;

$formats = is_wp_error($formats)
	? []
	: $formats;

$research_areas = is_wp_error($research_areas)
	? []
	: $research_areas;
?>

<section class="tmv-public-archive">

	<div class="tmv-public-archive-layout">

		<div class="tmv-public-archive-main">

			<p
				id="tmv-archive-status"
				aria-live="polite"
			></p>
		
			<!-- Event list -->
		
			<div id="tmv-archive-list"></div>
		
			<!-- Pagination -->
			<nav
				id="tmv-archive-pagination"
				aria-label="<?php esc_attr_e(
					'Event archive pagination',
					'tmv-event-manager'
				); ?>"
				hidden
			>
				<button
					type="button"
					id="tmv-archive-previous"
					aria-label="<?php esc_attr_e(
						'Previous page',
						'tmv-event-manager'
					); ?>"
				>
					<span aria-hidden="true">&#9664;&#xfe0e;</span>
				</button>
		
				<span id="tmv-archive-page-info"></span>
		
				<button
					type="button"
					id="tmv-archive-next"
					aria-label="<?php esc_attr_e(
						'Next page',
						'tmv-event-manager'
					); ?>"
				>
					<span aria-hidden="true">&#9654;&#xfe0e;</span>
				</button>
			</nav>

		</div>

		<!-- Filters -->
		<aside class="tmv-public-archive-sidebar">
		
			<form
				id="tmv-archive-filters"
				class="tmv-calendar-filters"
			>
			
				<h3>
					<?php esc_html_e(
						'Filter by',
						'tmv-event-manager'
					); ?>
				</h3>
			
				<div class="tmv-calendar-filter-wrapper">
			
					<!-- Institution -->
					<fieldset class="tmv-calendar-filter">
						<legend class="tmv-calendar-filter-title">
							<?php esc_html_e(
								'Institution',
								'tmv-event-manager'
							); ?>
						</legend>
			
						<div class="tmv-calendar-filter-options">
							<?php foreach ($institutions as $institution) : ?>
								<label class="tmv-calendar-filter-option">
									<input
										type="checkbox"
										name="institution[]"
										value="<?php echo esc_attr(
											$institution->slug
										); ?>"
									>
			
									<span>
										<?php
										echo esc_html(
											TMV_EM_Event_Types::get_venue_label(
												$institution->slug,
												true
											)
										);
										?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
			
					<!-- Format -->
					<fieldset class="tmv-calendar-filter">
						<legend class="tmv-calendar-filter-title">
							<?php esc_html_e(
								'Format',
								'tmv-event-manager'
							); ?>
						</legend>
			
						<div class="tmv-calendar-filter-options">
							<?php foreach ($formats as $format) : ?>
								<label class="tmv-calendar-filter-option">
									<input
										type="checkbox"
										name="format[]"
										value="<?php echo esc_attr(
											$format->slug
										); ?>"
									>
			
									<span>
										<?php echo esc_html(
											$format->name
										); ?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
			
					<!-- Research Area -->
					<fieldset class="tmv-calendar-filter">
						<legend class="tmv-calendar-filter-title">
							<?php esc_html_e(
								'Research Area',
								'tmv-event-manager'
							); ?>
						</legend>
			
						<div class="tmv-calendar-filter-options">
							<?php foreach ($research_areas as $research_area) : ?>
								<label class="tmv-calendar-filter-option">
									<input
										type="checkbox"
										name="research_area[]"
										value="<?php echo esc_attr(
											$research_area->slug
										); ?>"
									>
			
									<span>
										<?php echo esc_html(
											$research_area->name
										); ?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
			
				</div>
			
				<!-- Event Type -->
				<div
					class="
						tmv-calendar-filter-wrapper
						tmv-calendar-filter-wrapper--type
					"
				>
					<fieldset class="tmv-calendar-filter">
						<legend class="tmv-calendar-filter-title">
							<?php esc_html_e(
								'Event Type',
								'tmv-event-manager'
							); ?>
						</legend>
			
						<div
							class="
								tmv-calendar-filter-options
								tmv-calendar-filter-options--type
							"
						>
							<?php foreach ($event_types as $event_type) : ?>
								<label class="tmv-calendar-filter-option">
									<input
										type="checkbox"
										name="event_type[]"
										value="<?php echo esc_attr(
											$event_type->slug
										); ?>"
									>
			
									<span>
										<?php echo esc_html(
											$event_type->name
										); ?>
									</span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</div>
			
				<!-- Buttons -->
				<div class="tmv-calendar-filter-actions">
					<button
						type="submit"
						class="tmv-calendar-filter-button"
					>
						<?php esc_html_e(
							'Apply filters',
							'tmv-event-manager'
						); ?>
					</button>
			
					<button type="reset">
						<?php esc_html_e(
							'Reset filters',
							'tmv-event-manager'
						); ?>
					</button>
				</div>
			
			</form>

		</aside>

	</div>

</section>
