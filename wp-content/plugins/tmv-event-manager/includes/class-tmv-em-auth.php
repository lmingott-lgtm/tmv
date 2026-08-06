<?php
if (!defined('ABSPATH')) {
	exit;
}

/* =======================================================================
   TMV EM AUTH
--------------------------------------------------------------------------
   Manages roles, access, redirects, and login/logout entries for users
======================================================================= */

final class TMV_EM_Auth {

	/* Increment this version whenever the Reviewer capabilities change */
	const REVIEWER_ROLE_VERSION = '1.0.0';
	const REVIEWER_ROLE_VERSION_OPTION = 'tmv_em_reviewer_role_version';
	
	const REDIRECT_URL = '/submit-event/';
	const MY_EVENTS_URL = '/my-events/;

	/* Register all hooks needed for this class */
	public static function init(): void {
		add_filter('login_redirect', array(__CLASS__, 'login_redirect'), 10, 3);
		add_filter('wp_nav_menu_objects',  array(__CLASS__, 'filter_login_menu_item'));
		add_action('after_setup_theme', array(__CLASS__, 'hide_admin_bar_for_frontend_editors'));
		add_action('admin_init', array(__CLASS__, 'block_frontend_editors_from_admin'));
		add_action('init', array(__CLASS__, 'maybe_update_reviewer_role'), 20);
	}

	/* Create custom role "Reviewer" */
	private static function register_reviewer_role(): void {
		$caps = array[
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
		];

		$role = get_role('reviewer');

		if (!$role) {
			add_role('reviewer', __('Reviewer', 'tmv-event-manager'), $caps);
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

	/* Create or update the Reviewer role and store the applied role version */
	public static function install_reviewer_role(): void {
		self::register_reviewer_role();

		update_option(self::REVIEWER_ROLE_VERSION_OPTION, self::REVIEWER_ROLE_VERSION);
	}

	/* Users who can edit posts but cannot publish them are treated as front-end submitters */
	private static function is_frontend_submitter(\WP_User $user): bool {
		return $user->exists()
			&& user_can($user, 'edit_posts')
			&& !user_can($user, 'publish_posts');
	}

	/* Redirect front-end submitters to submission form page */
	public static function login_redirect(mixed $redirect_to, mixed $requested_redirect_to, mixed $user): string {
		if (!($user instanceof WP_User)) {
			return $redirect_to;
		}

		if (self::is_frontend_submitter($user)) {
			return home_url(self::REDIRECT_URL);
		}

		return $redirect_to;
	}

	/* Hide admin bar for front-end submitters */
	public static function hide_admin_bar_for_frontend_editors(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$user = wp_get_current_user();

		if (self::is_frontend_submitter($user)) {
			show_admin_bar(false);
		}
	}

	/* Prevent front-end submitters from accessing wp-admin */
	public static function block_frontend_editors_from_admin(): void {
		if (!is_user_logged_in()) {
			return;
		}

		if (wp_doing_ajax()) {
			return;
		}

		$user = wp_get_current_user();

		if (self::is_frontend_submitter($user)) {
			wp_safe_redirect(home_url(self::REDIRECT_URL));
			exit;
		}
	}

	/* Update Reviewer role capabilities only when the stored role version changes */
	public static function maybe_update_reviewer_role(): void {
		if ((string) get_option(self::REVIEWER_ROLE_VERSION_OPTION, '') === self::REVIEWER_ROLE_VERSION) {
			return;
		}

		self::install_reviewer_role();
	}

	/* Change the login menu item according to authentication status */
	public static function filter_login_menu_item(
		array $items
	): array {
		foreach ($items as $item) {
			$classes = is_array($item->classes)
				? $item->classes
				: [];
	
			if (!in_array('tmv-login-menu-item', $classes, true)) {
				continue;
			}
	
			if (is_user_logged_in()) {
				$item->title = __('Logout', 'tmv-event-manager');
				$item->url = wp_logout_url(home_url('/'));

			} else {
				$item->title = __('Login', 'tmv-event-manager');
				$item->url = wp_login_url();
			}
		}
	
		return $items;
	}
}
