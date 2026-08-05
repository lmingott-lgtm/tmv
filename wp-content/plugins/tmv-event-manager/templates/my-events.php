<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- ============================
   TEMPLATE: "MY EVENTS" PAGE
============================= -->

<!------ ACTIVE EVENTS ------>
<h2>
	<?php esc_html_e('Active Events', 'tmv-event-manager');?>
</h2>

<?php
$groups = $active_events;
$empty_message = __('You have no active events.', 'tmv-event-manager');

require TMV_EM_PATH . 'templates/my-events-table.php';
?>

<!------ DELETED EVENTS ------>
<h2>
	<?php esc_html_e('Deleted Events', 'tmv-event-manager');?>
</h2>

<?php
$groups = $trashed_events;
$empty_message = __('You have no deleted events.', 'tmv-event-manager');

require TMV_EM_PATH . 'templates/my-events-table.php';
?>
