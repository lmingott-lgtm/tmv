<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- =======================
   TEMPLATE: EVENT MODAL
======================== -->

<!------ MODAL LAYOUT ------>

<div
	id="tmv-event-modal"
	class="tmv-modal"
	aria-hidden="true"
>

	<!---- MODAL CONTENT ---->
	<div
		id="tmv-event-modal-dialog"
		class="tmv-modal-content"
		role="dialog"
		aria-modal="true"
		aria-label="<?php esc_attr_e('Event details', 'tmv-event-manager'); ?>"
	>

		<!-- Close button -->
		<button
			id="tmv-event-modal-close"
			class="tmv-modal-close"
			type="button"
			aria-label="<?php esc_attr_e('Close', 'tmv-event-manager'); ?>"
		>
			&times;
		</button>

		<!-- Modal body -->
		<div id="tmv-event-modal-body"></div>
		
	</div>
</div>


<!------ LOCALIZED LABELS ------>
<div
	id="tmv-event-modal-config"
	hidden
	data-all-day="<?php echo esc_attr__('All day', 'tmv-event-manager'); ?>"
	data-from="<?php echo esc_attr__('from', 'tmv-event-manager'); ?>"
	data-to="<?php echo esc_attr__('to', 'tmv-event-manager'); ?>"
	data-event="<?php echo esc_attr__('event', 'tmv-event-manager'); ?>"
	data-event-details="<?php echo esc_attr__('Event details', 'tmv-event-manager'); ?>"
></div>


<!------ COMPLETE EVENT SUMMARY ------>
<template id="tmv-event-summary-template">
	<div class="tmv-event-summary">

		<!-- Event title -->
		<h2 data-tmv-event-title></h2>

		<!-- Event type -->
		<div
			class="tmv-modal-section tmv-badge tmv-badge--event-type"
			data-tmv-event-type
		></div>

		<!-- Occurrences -->
		<div
			class="tmv-modal-section tmv-occurrences"
			data-tmv-event-datetime-section
			hidden
		>
			<div
				class="tmv-heading-large"
				data-tmv-event-datetime
			></div>
		</div>

		<!-- Format and Venue -->
		<div
			class="tmv-modal-section tmv-format-venue"
			data-tmv-event-format-section
			hidden
		>
			<!-- Format -->
			<span
				class="tmv-badge tmv-badge--format"
				data-tmv-event-format
				hidden
			></span>
			
			<!-- Venue -->
			<span
				data-tmv-event-venue
				hidden
			></span>
		</div>

		<!-- Speakers -->
		<div
			class="tmv-modal-section"
			data-tmv-event-speakers-section
			hidden
		>
			<h3><?php esc_html_e('Speakers', 'tmv-event-manager'); ?></h3>
			<div
				class="tmv-modal-people"
				data-tmv-event-speakers
			></div>
		</div>

		<!-- Research Areas -->
		<div
			class="tmv-modal-section tmv-badges"
			data-tmv-event-areas-section
			hidden
		>
			<div
				class="tmv-badge tmv-badge--research-area"
				data-tmv-event-areas
			></div>
		</div>

		<div
			class="tmv-modal-section tmv-modal-contained-events-section tmv-se-contained-events"
			data-tmv-contained-events-section
			hidden
		>
			<h3>
				<?php esc_html_e('Events', 'tmv-event-manager'); ?>
			</h3>

			<div
				class="tmv-se-contained-events-list tmv-modal-contained-events"
				data-tmv-contained-events
			></div>
		</div>

		<div
			class="tmv-modal-actions"
			data-tmv-event-actions
			hidden
		>
			<a
				class="tmv-modal-button"
				data-tmv-event-link
			>
				<?php esc_html_e('Go to event page', 'tmv-event-manager'); ?>
			</a>
		</div>
	</div>
</template>

<!-- Event occurrence -->
<template id="tmv-event-occurrence-template">
	<div class="tmv-modal-datetime-occurrence">
		<span data-tmv-occurrence-start-date></span>

		<span
			data-tmv-occurrence-end-date-wrapper
			hidden
		>
			<span data-tmv-label-to></span>
			<span data-tmv-occurrence-end-date></span>
		</span>

		<span
			data-tmv-occurrence-time-wrapper
			hidden
		>
			<br>

			<span data-tmv-label-from></span>
			<span data-tmv-occurrence-start-time></span>

			<span
				data-tmv-occurrence-end-time-wrapper
				hidden
			>
				<span data-tmv-label-to></span>
				<span data-tmv-occurrence-end-time></span>
			</span>
		</span>
	</div>
</template>

<!-- Event speaker -->
<template id="tmv-event-speaker-template">
	<div class="tmv-modal-person">
		<p>
			<span data-tmv-speaker-name></span>

			<span
				data-tmv-speaker-affiliation
				hidden
			></span>
		</p>
	</div>
</template>

<!-- Research area -->
<template id="tmv-event-area-template">
	<span
		class="tmv-modal-badge-area"
		data-tmv-event-area
	></span>
</template>

<!-- Contained-event day -->
<template id="tmv-contained-day-template">
	<section class="tmv-se-contained-day tmv-modal-contained-day">
		<div
			class="tmv-se-contained-day-title tmv-modal-contained-day-title"
			data-tmv-contained-day-title
		></div>

		<div
			class="tmv-se-contained-day-events tmv-modal-contained-day-events"
			data-tmv-contained-day-events
		></div>
	</section>
</template>

<!-- Contained event -->
<template id="tmv-contained-event-template">
	<article class="tmv-se-contained-event tmv-modal-contained-event">
		<div class="tmv-se-contained-event-datetime tmv-modal-contained-event-datetime">
			<div
				class="tmv-bold"
				data-tmv-contained-time
				hidden
			></div>
		</div>

		<div class="tmv-se-contained-event-content tmv-modal-contained-event-content">
			<h4
				class="tmv-se-contained-event-title tmv-modal-contained-event-title"
				data-tmv-contained-title
			></h4>

			<div
				class="tmv-se-contained-event-type tmv-modal-contained-event-type"
				data-tmv-contained-type-wrapper
				hidden
			>
				<span
					class="tmv-se-badge tmv-se-badge--type"
					data-tmv-contained-type
				></span>
			</div>

			<div
				class="tmv-se-contained-event-location tmv-modal-contained-event-location"
				data-tmv-contained-location
				hidden
			>
				<span
					class="tmv-se-card-label tmv-modal-contained-event-format"
					data-tmv-contained-format
					hidden
				></span>

				<span
					class="tmv-se-contained-event-venue tmv-modal-contained-event-venue"
					data-tmv-contained-venue
					hidden
				></span>
			</div>

			<div
				class="tmv-se-contained-event-action tmv-modal-contained-event-action"
				data-tmv-contained-action
				hidden
			>
				<a
					class="tmv-se-contained-event-link tmv-modal-contained-event-link"
					data-tmv-contained-link
					aria-label="<?php esc_attr_e('View event', 'tmv-event-manager'); ?>"
				></a>
			</div>
		</div>
	</article>
</template>

<!-- Mobile day summary -->
<template id="tmv-day-summary-template">
	<section class="tmv-modal-day-summary">
		<h2 data-tmv-day-title></h2>

		<div
			class="tmv-modal-day-events"
			data-tmv-day-events
		></div>
	</section>
</template>

<!-- Mobile day event -->
<template id="tmv-day-event-template">
	<article class="tmv-modal-day-event">
		<div class="tmv-modal-section">
			<div
				class="tmv-modal-day-event-time"
				data-tmv-day-event-time
			></div>
		</div>

		<div class="tmv-modal-section">
			<h3
				class="tmv-modal-day-event-title"
				data-tmv-day-event-title
			></h3>
		</div>

		<div
			class="tmv-modal-section"
			data-tmv-day-event-type-section
			hidden
		>
			<div
				class="tmv-modal-badge-type"
				data-tmv-day-event-type
			></div>
		</div>

		<div
			class="tmv-modal-section"
			data-tmv-day-event-location-section
			hidden
		>
			<div
				class="tmv-modal-day-event-format"
				data-tmv-day-event-format
				hidden
			></div>

			<div
				class="tmv-modal-venue"
				data-tmv-day-event-venue
				hidden
			></div>
		</div>

		<div
			class="tmv-modal-day-event-actions"
			data-tmv-day-event-actions
			hidden
		>
			<a
				class="tmv-modal-button"
				data-tmv-day-event-link
			>
				<?php esc_html_e('Go to event page', 'tmv-event-manager'); ?>
			</a>
		</div>
	</article>
</template>
