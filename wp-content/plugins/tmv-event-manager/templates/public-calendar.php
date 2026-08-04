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
	?>
	
	<?php if (!empty($institutions) || !empty($event_types) || !empty($formats) || !empty($research_areas)) : ?>

        <form
            id="tmv-calendar-filters"
        	class="tmv-filters"
        >
        
            <h3><?php esc_html_e('Filter by', 'tmv-event-manager');?></h3>

            <!---- Institution, Format, Research Area ---->
            <div class="tmv-filter-wrapper">

                <!-- Institution -->
                <fieldset class="tmv-filter">
                    <legend class="tmv-heading-large">
                        <?php esc_html_e('Institution', 'tmv-event-manager');?>
                    </legend>
                    <div class="tmv-wrapper tmv-wrapper--small tmv-options">
                        <?php foreach ($institutions as $institution) : ?>
                            <label class="tmv-option">
                                <input
                                    type="checkbox"
                                    name="institution[]"
                                    value="<?php echo esc_attr($institution->slug);?>"
                                >
                                <span>
                                    <?php echo esc_html(TMV_EM_Event_Types::get_venue_label($institution->slug, true));?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
        
                <!-- Format -->
                <fieldset class="tmv-filter">
                    <legend class="tmv-heading-large">
                        <?php esc_html_e('Format', 'tmv-event-manager');?>
                    </legend>
                    <div class="tmv-wrapper tmv-wrapper--small tmv-options">
                        <?php foreach ($formats as $format) : ?>
                            <label class="tmv-option">
                                <input
                                    type="checkbox"
                                    name="format[]"
                                    value="<?php echo esc_attr($format->slug); ?>"
                                >
                                <span>
                                    <?php echo esc_html($format->name);?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
        
                <!-- Research Area -->
                <fieldset class="tmv-filter">
                    <legend class="tmv-heading-large">
                        <?php esc_html_e('Research Area', 'tmv-event-manager');?>
                    </legend>
                    <div class="tmv-wrapper tmv-wrapper--small tmv-options">
                        <?php foreach ($research_areas as $research_area) : ?>
                            <label class="tmv-option">
                                <input
                                    type="checkbox"
                                    name="research_area[]"
                                    value="<?php echo esc_attr($research_area->slug);?>"
                                >
                                <span>
                                    <?php echo esc_html($research_area->name);?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
        
            </div>
        
            <!---- Event Type ---->
            <div class="tmv-filter-wrapper tmv-filter-wrapper--type">
                <fieldset class="tmv-filter">
                    <legend class="tmv-heading-large">
                        <?php esc_html_e('Event Type', 'tmv-event-manager');?>
                    </legend>
                    <div class="tmv-wrapper tmv-wrapper--small tmv-options tmv-options--type">
                        <?php foreach ($event_types as $event_type) : ?>
                            <label class="tmv-option">
                                <input
                                    type="checkbox"
                                    name="event_type[]"
                                    value="<?php echo esc_attr($event_type->slug); ?>"
                                >
                                <span>
                                    <?php echo esc_html($event_type->name); ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>
        
            <!---- Buttons ---->
            <div class="tmv-filter-actions">
                <button
                    type="submit"
                    class="tmv-button"
                >
                    <?php esc_html_e('Apply filters', 'tmv-event-manager');?>
                </button>
                <button
                    type="reset"
                    class="tmv-button"
                >
                    <?php esc_html_e('Reset filters', 'tmv-event-manager');?>
                </button>
            </div>
        
        </form>
    
    <?php endif; ?>

</div>





    
</div>
