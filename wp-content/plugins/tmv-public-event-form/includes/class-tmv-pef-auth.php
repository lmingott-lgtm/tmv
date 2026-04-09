<?php
if (!defined('ABSPATH')) {
	exit;
}

class TMV_PEF_Auth {

	public static function init() {
		add_filter('login_redirect', array(__CLASS__, 'login_redirect'), 10, 3);
		add_action('after_setup_theme', array(__CLASS__, 'hide_admin_bar_for_contributors'));
		add_action('admin_init', array(__CLASS__, 'block_contributors_from_admin'));
	}

  /* Create custom role "Reviewer" */
	public static function register_reviewer_role() {
		$caps = array(
			'delete_others_posts'    => true,
			'delete_posts'           => true,
			'delete_private_posts'   => true,
			'delete_published_posts' => true,
			'edit_others_posts'      => true,
			'edit_posts'             => true,
			'edit_private_posts'     => true,
			'edit_published_posts'   => true,
			'publish_posts'          => true,
			'read'                   => true,
			'read_private_posts'     => true,
			'upload_files'           => true,
		);

		$role = get_role('reviewer');

		if (!$role) {
			add_role('reviewer', 'Reviewer', $caps);
			return;
		}

    /* Remove all capabilities */
		foreach ($role->capabilities as $cap => $granted) {
			$role->remove_cap($cap);
		}

    /* Add only selected capabilities */
		foreach ($caps as $cap => $granted) {
			$role->add_cap($cap, $granted);
		}
	}

  /* Redirect Contributors to submisson form page */
	public static function login_redirect($redirect_to, $requested_redirect_to, $user) {
		if (!($user instanceof WP_User)) {
			return $redirect_to;
		}

		if (in_array('contributor', (array) $user->roles, true)) {
			return home_url('/event-submission-form/');
		}

		return $redirect_to;
	}

  /* Hide admin bar for Contributors*/
	public static function hide_admin_bar_for_contributors() {
		if (!is_user_logged_in()) {
			return;
		}

		$user = wp_get_current_user();

		if (in_array('contributor', (array) $user->roles, true)) {
			show_admin_bar(false);
		}
	}

  /* Prevent Contributors from accessing wp-admin */
	public static function block_contributors_from_admin() {
		if (!is_user_logged_in()) {
			return;
		}

		if (wp_doing_ajax()) {
			return;
		}

		$user = wp_get_current_user();

		if (in_array('contributor', (array) $user->roles, true)) {
			wp_safe_redirect(home_url('/event-submission-form/'));
			exit;
		}
	}
}
