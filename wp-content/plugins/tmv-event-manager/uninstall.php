<?php

/* =========================================================================================
   TMV EM UNINSTALL
--------------------------------------------------------------------------------------------
   Removes the settings the plugin stored on the site. WordPress runs this file only when the
   plugin is deleted from the Plugins screen, never when it is merely deactivated
========================================================================================= */

/* NOTE: The plugin is not loaded while this file runs, so its classes and constants are not
   available: every name below repeats the value used by the plugin, and must be kept aligned
   with it (role and options in TMV_EM_Auth and TMV_EM_REST_API, transient prefixes in the
   classes that set them).
   Events, their terms and their meta are content written by users, and are deliberately kept:
   deleting the plugin must never destroy them. To remove them, delete the events from the
   admin before deleting the plugin.
   Single-site installations only: on a multisite network each site keeps its own settings */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

/* Event capabilities granted by the plugin, as listed in TMV_EM_Auth::ROLE_CAPABILITIES */
$tmv_em_capabilities = [
	'edit_tmv_events',
	'edit_others_tmv_events',
	'edit_private_tmv_events',
	'edit_published_tmv_events',
	'publish_tmv_events',
	'read_private_tmv_events',
	'delete_tmv_events',
	'delete_others_tmv_events',
	'delete_private_tmv_events',
	'delete_published_tmv_events',
];

/* Remove those capabilities from every role, so that none is left behind on Administrators or Contributors */
foreach (wp_roles()->role_objects as $tmv_em_role) {
	foreach ($tmv_em_capabilities as $tmv_em_capability) {
		$tmv_em_role->remove_cap($tmv_em_capability);
	}
}

/* Reviewers become Subscribers: they keep their account, but lose every editorial power */
foreach (get_users(['role' => 'tmv_event_reviewer']) as $tmv_em_user) {
	$tmv_em_user->set_role('subscriber');
}

remove_role('tmv_event_reviewer');

/* Options */
delete_option('tmv_em_reviewer_role_version');
delete_option('tmv_em_public_rest_cache_version');

/* Transients: public REST cache, values of failed submissions, one-time admin notices */
/* NOTE: Transients are temporary and expire by themselves; removing them now only avoids
   leaving rows behind. With a persistent object cache they are not stored in the options
   table, and simply expire there */
global $wpdb;

$tmv_em_transient_prefixes = [
	'tmv_em_rest_',
	'tmv_submission_form_old_',
	'tmv_publish_validation_notice_',
	'tmv_review_note_required_notice_',
	'tmv_occurrences_not_saved_notice_',
];

foreach ($tmv_em_transient_prefixes as $tmv_em_prefix) {
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like('_transient_' . $tmv_em_prefix) . '%',
			$wpdb->esc_like('_transient_timeout_' . $tmv_em_prefix) . '%'
		)
	);
}
