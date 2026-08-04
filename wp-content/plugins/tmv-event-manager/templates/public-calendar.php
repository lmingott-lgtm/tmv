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

    <!------ EVENT MODAL ------>
    <div id="tmv-event-modal" class="tmv-modal">
        <div class="tmv-modal-content">
            <button id="tmv-event-modal-close" class="tmv-modal-close" type="button">&times;</button>
            <div id="tmv-event-modal-body"></div>
        </div>
    </div>

    <!------ FILTERS ------>
    <?php
    $institutions = get_terms([
    	'taxonomy'   => TMV_EM_Event_Types::TAX_INSTITUTION,
    	'hide_empty' => false,
    ]);

    $event_types = get_terms([
    	'taxonomy'   => TMV_EM_Event_Types::TAX_EVENT_TYPE,
    	'hide_empty' => false,
    ]);

    $formats = get_terms([
    	'taxonomy'   => TMV_EM_Event_Types::TAX_FORMAT,
    	'hide_empty' => false,
    ]);

    $research_areas = get_terms([
    	'taxonomy'   => TMV_EM_Event_Types::TAX_RESEARCH_AREA,
    	'hide_empty' => false,
    ]);
    
	$institutions   = is_wp_error($institutions) ? [] : $institutions;
	$event_types    = is_wp_error($event_types) ? [] : $event_types;
	$formats        = is_wp_error($formats) ? [] : $formats;
	$research_areas = is_wp_error($research_areas) ? [] : $research_areas;
	
	render_event_filters($institutions, $event_types, $formats, $research_areas, 'tmv-calendar-filters');?>

</div>
