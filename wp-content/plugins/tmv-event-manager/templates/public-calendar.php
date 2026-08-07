<?php
if (!defined('ABSPATH')) {
	exit;
}

require_once TMV_EM_PATH . 'templates/event-filters.php';?>

<!-- ==================================
     TEMPLATE: PUBLIC EVENT CALENDAR
=================================== -->

<div class="tmv-calendar-wrapper">
	
	<!------ CALENDAR ------>
	<div
		id="tmv-calendar"
		class="tmv-calendar">
	</div>

	<!------ FILTERS ------>
	<?php tmv_em_render_event_filters(TMV_EM_Event_Types::get_filter_terms(), 'tmv-calendar-filters');?>

</div>
