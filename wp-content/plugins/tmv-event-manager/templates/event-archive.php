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

	<form id="tmv-archive-filters">

		<div>
			<label for="tmv-archive-search">
				<?php esc_html_e(
					'Search',
					'tmv-event-manager'
				); ?>
			</label>

			<input
				type="search"
				id="tmv-archive-search"
				name="search"
			>
		</div>

		<div>
			<label for="tmv-archive-institution">
				<?php esc_html_e(
					'Institution',
					'tmv-event-manager'
				); ?>
			</label>

			<select
				id="tmv-archive-institution"
				name="institution"
			>
				<option value="">
					<?php esc_html_e(
						'All institutions',
						'tmv-event-manager'
					); ?>
				</option>

				<?php foreach ($institutions as $institution) : ?>
					<option
						value="<?php echo esc_attr(
							$institution->slug
						); ?>"
					>
						<?php echo esc_html(
							$institution->name
						); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div>
			<label for="tmv-archive-event-type">
				<?php esc_html_e(
					'Event type',
					'tmv-event-manager'
				); ?>
			</label>

			<select
				id="tmv-archive-event-type"
				name="event_type"
			>
				<option value="">
					<?php esc_html_e(
						'All event types',
						'tmv-event-manager'
					); ?>
				</option>

				<?php foreach ($event_types as $event_type) : ?>
					<option
						value="<?php echo esc_attr(
							$event_type->slug
						); ?>"
					>
						<?php echo esc_html(
							$event_type->name
						); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div>
			<label for="tmv-archive-format">
				<?php esc_html_e(
					'Format',
					'tmv-event-manager'
				); ?>
			</label>

			<select
				id="tmv-archive-format"
				name="format"
			>
				<option value="">
					<?php esc_html_e(
						'All formats',
						'tmv-event-manager'
					); ?>
				</option>

				<?php foreach ($formats as $format) : ?>
					<option
						value="<?php echo esc_attr(
							$format->slug
						); ?>"
					>
						<?php echo esc_html(
							$format->name
						); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div>
			<label for="tmv-archive-research-area">
				<?php esc_html_e(
					'Research area',
					'tmv-event-manager'
				); ?>
			</label>

			<select
				id="tmv-archive-research-area"
				name="research_area"
			>
				<option value="">
					<?php esc_html_e(
						'All research areas',
						'tmv-event-manager'
					); ?>
				</option>

				<?php foreach ($research_areas as $research_area) : ?>
					<option
						value="<?php echo esc_attr(
							$research_area->slug
						); ?>"
					>
						<?php echo esc_html(
							$research_area->name
						); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div>
			<button type="submit">
				<?php esc_html_e(
					'Apply filters',
					'tmv-event-manager'
				); ?>
			</button>

			<button type="reset">
				<?php esc_html_e(
					'Reset',
					'tmv-event-manager'
				); ?>
			</button>
		</div>

	</form>

	<p
		id="tmv-archive-status"
		aria-live="polite"
	></p>

	<div id="tmv-archive-list"></div>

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
		>
			<?php esc_html_e(
				'Previous',
				'tmv-event-manager'
			); ?>
		</button>

		<span id="tmv-archive-page-info"></span>

		<button
			type="button"
			id="tmv-archive-next"
		>
			<?php esc_html_e(
				'Next',
				'tmv-event-manager'
			); ?>
		</button>
	</nav>

</section>
