<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ==================================
     TEMPLATE: PUBLIC EVENT ARCHIVE
=================================== -->

<section class="tmv-archive">
	<div class="tmv-archive-layout">

		<!------ MAIN (EVENT LIST & PAGINATION) ------>
		<div>

			<!---- ARCHIVE STATUS ---->
			<!-- NOTE: Filled by JavaScript with the result count or the loading state -->
			<p
				id="tmv-archive-status"
				aria-live="polite"
			></p>

			<!---- EVENT LIST ---->
			<div
				id="tmv-archive-list"
				class="tmv-archive-list"
			></div>

			<!---- PAGINATION ---->
			<nav
				id="tmv-archive-pagination"
				class="tmv-archive-pagination"
				aria-label="<?php esc_attr_e('Event archive pagination', 'tmv-event-manager');?>"
				hidden
			>

				<!-- PREVIOUS button -->
				<button
					type="button"
					id="tmv-archive-previous"
					class="tmv-button tmv-button--small tmv-button--pagination"
					aria-label="<?php esc_attr_e('Previous page', 'tmv-event-manager');?>"
				>
					<span aria-hidden="true">&#9664;&#xfe0e;</span>
				</button>

				<!-- Page number -->
				<span id="tmv-archive-page-info"></span>

				<!-- NEXT button -->
				<button
					type="button"
					id="tmv-archive-next"
					class="tmv-button tmv-button--small tmv-button--pagination"
					aria-label="<?php esc_attr_e('Next page', 'tmv-event-manager');?>"
				>
					<span aria-hidden="true">&#9654;&#xfe0e;</span>
				</button>

			</nav>

		</div>

		<!------ SIDEBAR (FILTERS) ------>
		<aside class="tmv-archive-sidebar">
			<?php tmv_em_render_event_filters(TMV_EM_Event_Types::get_filter_terms(), 'tmv-archive-filters');?>
		</aside>

	</div>
</section>


<!------ TEMPLATE: YEAR GROUP ------>
<template id="tmv-archive-year-template">
	<section>

		<!-- Year -->
		<h2
			class="tmv-archive-year"
			data-tmv-archive-year
		></h2>

		<!-- Event list -->
		<div data-tmv-archive-events></div>

	</section>
</template>

<!------ TEMPLATE: ARCHIVE EVENT ------>
<template id="tmv-archive-event-template">
	<article class="tmv-archive-event">

		<!---- TITLE, EVENT TYPE, DATES, CONTAINED EVENTS ---->
		<div class="tmv-archive-event-main">

			<!-- Event Title -->
			<div
				class="tmv-heading-large"
				data-tmv-archive-event-title
			></div>

			<!-- Event Type and dates -->
			<div class="tmv-wrapper-badge-text">

				<!-- Event Type -->
				<span
					class="tmv-badge tmv-badge--event-type"
					data-tmv-archive-event-type
					hidden
				></span>

				<!-- Dates -->
				<span
					class="tmv-description"
					data-tmv-archive-event-dates
					hidden
				></span>

			</div>

			<!-- Contained events -->
			<ul
				data-tmv-archive-contained
				hidden
			></ul>

		</div>

		<!---- BUTTON ---->
		<div>
			<a
				class="tmv-button tmv-button--small tmv-button--view"
				data-tmv-archive-event-link
			></a>
		</div>

	</article>
</template>

<!------ TEMPLATE: CONTAINED EVENT (ARCHIVE) ------>
<template id="tmv-archive-contained-template">
	<li></li>
</template>
