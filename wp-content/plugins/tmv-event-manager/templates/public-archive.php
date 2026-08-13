<?php

if (!defined('ABSPATH')) {
	exit;
}

require_once TMV_EM_PATH . 'templates/event-filters.php';?>

<!-- ==================================
     TEMPLATE: PUBLIC EVENT ARCHIVE
=================================== -->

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
			<?php tmv_em_render_event_filters(TMV_EM_Event_Types::get_filter_terms(), 'tmv-archive-filters');?>
		</aside>

	</div>
</section>


<!------ YEAR GROUP ------>
<template id="tmv-archive-year-template">
	<section class="tmv-archive-year">

		<!-- Year -->
		<h2
			class="tmv-archive-year-title"
			data-tmv-archive-year-title
		></h2>

		<!-- Event list -->
		<div data-tmv-archive-year-events></div>

	</section>
</template>

<!------ ARCHIVE EVENT ------>
<template id="tmv-archive-event-template">
	<article class="tmv-archive-event">

		<!-- Title, Event Type, dates, contained events -->
		<div class="tmv-archive-event-main">

			<!-- Event Title -->
			<h3
				class="tmv-heading-large"
				data-tmv-archive-event-title
			></h3>

			<!-- Event Type and dates -->
			<div class="tmv-wrapper-badge-text">

				<span
					class="tmv-badge tmv-badge--small tmv-badge--event-type"
					data-tmv-archive-event-type
					hidden
				></span>

				<span
					class="tmv-description tmv-text-small"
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

		<!-- Button -->
		<div class="tmv-archive-event-action">
			<button
				type="button"
				class="tmv-button tmv-button--small tmv-button--view"
				data-tmv-archive-event-button
				aria-haspopup="dialog"
				aria-label="View event"
				data-tooltip="View"
			></button>
		</div>

	</article>
</template>

<!------ CONTAINED EVENT (ARCHIVE) ------>
<template id="tmv-archive-contained-template">
	<li data-tmv-archive-contained-title></li>
</template>
