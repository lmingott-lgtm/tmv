<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ================================
     TEMPLATE: "MY EVENTS" PAGE
================================= -->

<!------ NOTICE ------>
<!-- NOTE: Shown only after an action (delete, restore, ...) has left a message -->
<?php if (!empty($notice)) :?>
	<?php echo wp_kses_post($notice);?>
<?php endif;?>


<!------ ACTIVE EVENTS ------>
<h2>
	<?php esc_html_e('Active Events', 'tmv-event-manager');?>
</h2>

<?php
/* NOTE: The shared table template reads $groups and $empty_message, so both must be set again before each require */
$groups			= $active_events;
$empty_message	= __('You have no active events.', 'tmv-event-manager');

require TMV_EM_PATH . 'templates/my-events-table.php';
?>

<!------ PAST EVENTS ------>
<h2>
	<?php esc_html_e('Past Events', 'tmv-event-manager');?>
</h2>

<?php
$groups			= $past_events;
$empty_message	= __('You have no past events.', 'tmv-event-manager');

require TMV_EM_PATH . 'templates/my-events-table.php';
?>

<!------ DELETED EVENTS ------>
<h2>
	<?php esc_html_e('Deleted Events', 'tmv-event-manager');?>
</h2>

<?php
$groups			= $trashed_events;
$empty_message	= __('You have no deleted events.', 'tmv-event-manager');

require TMV_EM_PATH . 'templates/my-events-table.php';
?>
