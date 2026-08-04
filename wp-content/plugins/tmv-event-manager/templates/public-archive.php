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
			<?php render_event_filters($institutions, $event_types, $formats, $research_areas, 'tmv-archive-filters');?>
		</aside>

	</div>
</section>
