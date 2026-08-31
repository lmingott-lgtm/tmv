<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- =========================
     TEMPLATE: EVENT MODAL
========================== -->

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
		aria-label="<?php esc_attr_e('Event details', 'tmv-event-manager');?>"
		tabindex="-1"
	>

		<!-- Close button -->
		<button
			id="tmv-event-modal-close"
			class="tmv-modal-close"
			type="button"
			aria-label="<?php esc_attr_e('Close', 'tmv-event-manager');?>"
		>
			&times;
		</button>

		<!-- Modal body -->
		<!-- NOTE: Filled by JavaScript with one of the templates below -->
		<div id="tmv-event-modal-body"></div>

	</div>
</div>


<!------ LOCALIZED LABELS ------>
<!-- NOTE: The modal is built client-side, so the translatable strings it needs are passed
     to JavaScript through these data attributes -->
<div
	id="tmv-event-modal-config"
	hidden
	data-all-day="<?php esc_attr_e('Not specified', 'tmv-event-manager');?>"
	data-from="<?php esc_attr_e('from', 'tmv-event-manager');?>"
	data-to="<?php esc_attr_e('to', 'tmv-event-manager');?>"
	data-until="<?php esc_attr_e('until', 'tmv-event-manager');?>"
	data-event="<?php esc_attr_e('event', 'tmv-event-manager');?>"
	data-event-details="<?php esc_attr_e('Event details', 'tmv-event-manager');?>"
></div>


<!------ TEMPLATE: COMPLETE EVENT SUMMARY (CALENDAR, SINGLE-EVENT PAGES) ------>
<template id="tmv-event-summary-template">
	<div>

		<!-- Event Title -->
		<h2 data-tmv-event-title></h2>

		<!-- Event Type -->
		<div
			class="tmv-modal-section tmv-badge tmv-badge--event-type"
			data-tmv-event-type
		></div>

		<!-- Occurrences -->
		<div
			class="tmv-modal-section"
			data-tmv-event-datetime-section
			hidden
		>
			<div
				class="tmv-occurrences"
				data-tmv-event-datetime
			></div>
		</div>

		<!-- Format and Venue -->
		<div
			class="tmv-modal-section tmv-wrapper-badge-text"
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
				class="tmv-description"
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
			<h3><?php esc_html_e('Speakers', 'tmv-event-manager');?></h3>
			<div
				class="tmv-modal-people"
				data-tmv-event-speakers
			></div>
		</div>

		<!-- Research Areas -->
		<div
			class="tmv-modal-section"
			data-tmv-event-areas-section
			hidden
		>
			<div
				class="tmv-badges"
				data-tmv-event-areas
			></div>
		</div>

		<!-- Contained events -->
		<!-- NOTE: The calendar modal shows one occurrence at a time, so only the contained
		     events overlapping that occurrence are listed here -->
		<div
			class="tmv-modal-section"
			data-tmv-contained-events-section
			hidden
		>
			<h3><?php esc_html_e('Events in this occurrence', 'tmv-event-manager');?></h3>
			<div
				class="tmv-wrapper tmv-wrapper--small"
				data-tmv-contained-events
			></div>
		</div>

		<!-- Button -->
		<div
			class="tmv-modal-section"
			data-tmv-event-actions
			hidden
		>
			<a
				class="tmv-button"
				data-tmv-event-link
			>
				<?php esc_html_e('Go to event page', 'tmv-event-manager');?>
			</a>
		</div>

	</div>
</template>

<!------ TEMPLATE: WHOLE DAY SUMMARY (CALENDAR MONTH VIEW, MOBILE) ------>
<template id="tmv-day-summary-template">
	<div>

		<!-- Day -->
		<h3 data-tmv-day-title></h3>

		<!-- Event list -->
		<div data-tmv-day-events></div>

	</div>
</template>

<!------ TEMPLATE: SINGLE EVENT IN DAY SUMMARY ------>
<template id="tmv-day-event-template">
	<article class="tmv-day-event">

		<!-- Time -->
		<div
			class="tmv-heading"
			data-tmv-day-event-time
		></div>

		<!-- Event Title -->
		<div
			class="tmv-heading-large"
			data-tmv-day-event-title
		></div>

		<!-- Event Type -->
		<div
			class="tmv-badge tmv-badge--small tmv-badge--event-type"
			data-tmv-day-event-type
			hidden
		></div>

		<!-- Format and Venue -->
		<div
			class="tmv-wrapper-badge-text"
			data-tmv-day-event-format-section
			hidden
		>

			<!-- Format -->
			<span
				class="tmv-badge tmv-badge--small tmv-badge--format"
				data-tmv-day-event-format
			></span>

			<!-- Venue -->
			<span
				class="tmv-description tmv-text-small"
				data-tmv-day-event-venue
			></span>

		</div>

		<!-- Button -->
		<div
			data-tmv-day-event-actions
			hidden
		>
			<a
				class="tmv-button tmv-button--small tmv-button--view"
				data-tmv-day-event-link
				aria-label="<?php esc_attr_e('View event', 'tmv-event-manager');?>"
				data-tooltip="<?php esc_attr_e('View', 'tmv-event-manager');?>"
			></a>
		</div>

	</article>
</template>

<!------ TEMPLATE: SINGLE OCCURRENCE ------>
<template id="tmv-event-occurrence-template">
	<div class="tmv-occurrence">

		<!-- Start/End Date -->
		<div class="tmv-heading-large">
			<span data-tmv-occurrence-start-date></span>
			<span
				data-tmv-occurrence-end-date-group
				hidden
			>
				<span data-tmv-label-date-to></span>
				<span data-tmv-occurrence-end-date></span>
			</span>
		</div>

		<!-- Start/End Time -->
		<div
			class="tmv-heading"
			data-tmv-occurrence-time-group
			hidden
		>
			<span data-tmv-label-from></span>
			<span data-tmv-occurrence-start-time></span>
			<span
				data-tmv-occurrence-end-time-group
				hidden
			>
				<span data-tmv-label-time-to></span>
				<span data-tmv-occurrence-end-time></span>
			</span>
		</div>

	</div>
</template>

<!------ TEMPLATE: SPEAKERS ------>
<template id="tmv-event-speaker-template">
	<div class="tmv-wrapper tmv-wrapper--small">

		<!-- Full Name -->
		<span
			class="tmv-highlight"
			data-tmv-speaker-name
		></span>

		<!-- Affiliation -->
		<br data-tmv-speaker-line-break hidden>
		<span
			class="tmv-description"
			data-tmv-speaker-affiliation
			hidden
		></span>

	</div>
</template>

<!------ TEMPLATE: RESEARCH AREA ------>
<template id="tmv-event-area-template">
	<span class="tmv-badge tmv-badge--small tmv-badge--research-area"></span>
</template>

<!------ TEMPLATE: CONTAINED EVENTS SINGLE DAY ------>
<template id="tmv-contained-day-template">

	<!-- Day -->
	<div
		class="tmv-wrapper-header"
		data-tmv-contained-day-title
	></div>

	<!-- Event list -->
	<div
		class="tmv-contained-events"
		data-tmv-contained-day-events
	></div>

</template>

<!------ TEMPLATE: CONTAINED EVENT ------>
<template id="tmv-contained-event-template">
	<article class="tmv-contained-event">

		<!-- Start/End Time -->
		<div
			class="tmv-highlight"
			data-tmv-contained-time
		></div>

		<!-- Event Title, Type, Format, Venue -->
		<div class="tmv-contained-event-content">

			<!-- Event Title -->
			<div
				class="tmv-heading-large"
				data-tmv-contained-title
			></div>

			<!-- Event Type -->
			<div
				class="tmv-badge tmv-badge--small tmv-badge--event-type"
				data-tmv-contained-type
			></div>

			<!-- Format and Venue -->
			<div
				class="tmv-wrapper-badge-text"
				data-tmv-contained-location
				hidden
			>

				<!-- Format -->
				<span
					class="tmv-badge tmv-badge--small tmv-badge--format"
					data-tmv-contained-format
					hidden
				></span>

				<!-- Venue -->
				<span
					class="tmv-description tmv-text-small"
					data-tmv-contained-venue
					hidden
				></span>

			</div>

			<!-- Button -->
			<div
				class="tmv-contained-event-button"
				data-tmv-contained-action
				hidden
			>
				<a
					class="tmv-button tmv-button--small tmv-button--view"
					data-tmv-contained-link
					aria-label="<?php esc_attr_e('View event', 'tmv-event-manager');?>"
					data-tooltip="<?php esc_attr_e('View', 'tmv-event-manager');?>"
				></a>
			</div>

		</div>

	</article>
</template>
