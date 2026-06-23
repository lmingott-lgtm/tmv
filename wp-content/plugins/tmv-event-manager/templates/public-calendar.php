<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="tmv-public-calendar">

    <!-- Calendar -->
    <div id="tmv-calendar"></div>

    <!-- Pop-up modal -->
    <div id="tmv-event-modal" class="tmv-modal">
        <div class="tmv-modal-content">
            <button id="tmv-event-modal-close" class="tmv-modal-close" type="button">&times;</button>
            <div id="tmv-event-modal-body"></div>
        </div>
    </div>

    <!-- Filters -->
    <?php
    $institutions = get_terms([
    	'taxonomy'   => TMV_EM_Event_Types::TAX_INSTITUTION,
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

    $event_types = get_terms([
    	'taxonomy'   => TMV_EM_Event_Types::TAX_EVENT_TYPE,
    	'hide_empty' => false,
    ]);
    ?>
    
    <?php if (!is_wp_error($institutions) && !empty($institutions)) : ?>
    	<form id="tmv-calendar-filters" class="tmv-calendar-filters">

            <h4>Filter by</h4>

            <div class="tmv-calendar-filter-wrapper">

                <!-- Institution -->
        		<fieldset class="tmv-calendar-filter">
        			<legend class="tmv-calendar-filter-title">
        				Institution
        			</legend>
        
        			<div class="tmv-calendar-filter-options">
        				<?php foreach ($institutions as $institution) : ?>
        					<label class="tmv-calendar-filter-option">
        						<input
        							type="checkbox"
        							name="institution[]"
        							value="<?php echo esc_attr($institution->slug); ?>"
        						>
        						<span>
        							<?php
                                    echo esc_html(
                                    	TMV_EM_Event_Types::get_venue_label(
                                    		$institution->slug, true
                                    	)
                                    );
                                    ?>
        						</span>
        					</label>
        				<?php endforeach; ?>
        			</div>
        		</fieldset>
    
                <!-- Format -->
        		<fieldset class="tmv-calendar-filter">
        			<legend class="tmv-calendar-filter-title">
        				Format
        			</legend>
        
        			<div class="tmv-calendar-filter-options">
        				<?php foreach ($formats as $format) : ?>
        					<label class="tmv-calendar-filter-option">
        						<input
        							type="checkbox"
        							name="format[]"
        							value="<?php echo esc_attr($format->slug); ?>"
        						>
        						<span>
        							<?php echo esc_html($format->name); ?>
        						</span>
        					</label>
        				<?php endforeach; ?>
        			</div>
        		</fieldset>

                <!-- Research Area -->
        		<fieldset class="tmv-calendar-filter">
        			<legend class="tmv-calendar-filter-title">
        				Research Area
        			</legend>
        
        			<div class="tmv-calendar-filter-options">
        				<?php foreach ($research_areas as $research_area) : ?>
        					<label class="tmv-calendar-filter-option">
        						<input
        							type="checkbox"
        							name="research_area[]"
        							value="<?php echo esc_attr($research_area->slug); ?>"
        						>
        						<span>
        							<?php echo esc_html($research_area->name); ?>
        						</span>
        					</label>
        				<?php endforeach; ?>
        			</div>
        		</fieldset>

            </div>

            <!-- Event Type -->
            <div class="tmv-calendar-filter-wrapper tmv-calendar-filter-wrapper--type">
        		<fieldset class="tmv-calendar-filter">
        			<legend class="tmv-calendar-filter-title">
        				Event Type
        			</legend>
        
        			<div class="tmv-calendar-filter-options tmv-calendar-filter-options--type">
        				<?php foreach ($event_types as $event_type) : ?>
        					<label class="tmv-calendar-filter-option">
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

            <!-- Buttons -->
    		<div class="tmv-calendar-filter-actions">
            	<button type="submit" class="tmv-calendar-filter-button">
            		Apply filters
            	</button>
                <button
            		type="button"
            		id="tmv-calendar-filters-reset"
            	>
            		Reset filters
            	</button>
            </div>
    
    	</form>
    <?php endif; ?>







    
</div>
