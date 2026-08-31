<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ===================================
     TEMPLATE: PUBLIC EVENT CALENDAR
==================================== -->

<div class="tmv-calendar-wrapper">

	<!------ CALENDAR ------>
	<!-- NOTE: FullCalendar mounts itself into this container -->
	<div
		id="tmv-calendar"
		class="tmv-calendar"
	></div>

	<!------ FILTERS ------>
	<?php tmv_em_render_event_filters(TMV_EM_Event_Types::get_filter_terms(), 'tmv-calendar-filters');?>

</div>
