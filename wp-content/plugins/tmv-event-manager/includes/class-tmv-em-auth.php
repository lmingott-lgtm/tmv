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
	const REDIRECT_URL = TMV_EM_Submission_Form::PAGE_URL;

	/* Capabilities the plugin manages for the Reviewer role */
	/* NOTE: true grants, false revokes. To withdraw a capability set it to false instead of deleting
	   the line, and bump REVIEWER_ROLE_VERSION: deleting the line would leave it granted forever.
	   Capabilities not listed here are never touched, so anything an Administrator adds by hand
	   survives every plugin update. */
	private const REVIEWER_CAPABILITIES = [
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

	/* wp-admin endpoints front-end submitters may always reach */
	private const ALLOWED_ADMIN_SCRIPTS = [
		'admin-ajax.php',
		'admin-post.php',
	];

	/* Register all hooks needed for this class */
	public static function init(): void {
		add_filter('login_redirect', [__CLASS__, 'login_redirect'], 10, 3);
		add_filter('wp_nav_menu_objects', [__CLASS__, 'filter_login_menu_item']);
		add_filter('show_admin_bar', [__CLASS__, 'hide_admin_bar_for_frontend_submitters']);
		add_action('admin_init', [__CLASS__, 'block_frontend_submitters_from_admin']);
		add_action('init', [__CLASS__, 'maybe_update_reviewer_role'], 20);
	}

	/* Create the Reviewer role, or align its capabilities, and store the applied role version */
	public static function install_reviewer_role(): void {
		$role = get_role('reviewer');

		if (!$role instanceof WP_Role) {
			add_role('reviewer', __('Reviewer', 'tmv-event-manager'), self::REVIEWER_CAPABILITIES);

			update_option(self::REVIEWER_ROLE_VERSION_OPTION, self::REVIEWER_ROLE_VERSION);

			return;
		}

		foreach (self::REVIEWER_CAPABILITIES as $capability => $granted) {
			if ($granted) {
				$role->add_cap($capability);
			} else {
				$role->remove_cap($capability);
			}
		}

		update_option(self::REVIEWER_ROLE_VERSION_OPTION, self::REVIEWER_ROLE_VERSION);
	}

	/* Users who can edit posts but cannot publish them are treated as front-end submitters */
	private static function is_frontend_submitter(\WP_User $user): bool {
		return $user->exists()
			&& user_can($user, 'edit_posts')
			&& !user_can($user, 'publish_posts');
	}

	/* Check whether the user browsing the site is a front-end submitter */
	private static function current_user_is_frontend_submitter(): bool {
		return is_user_logged_in() && self::is_frontend_submitter(wp_get_current_user());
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

	/* Hide the admin bar for front-end submitters */
	public static function hide_admin_bar_for_frontend_submitters($show_admin_bar): bool {
		return self::current_user_is_frontend_submitter() ? false : (bool) $show_admin_bar;
	}

	/* Prevent front-end submitters from accessing wp-admin */
	/* NOTE: admin_init also runs for the service endpoints under /wp-admin/ that are not pages to
	   look at. Redirecting those would silently break any form or background request that relies on
	   them, so they are listed as always allowed */
	public static function block_frontend_submitters_from_admin(): void {
		if (wp_doing_ajax()
			|| self::current_admin_request_is_allowed()
			|| !self::current_user_is_frontend_submitter()
		) {
			return;
		}

		wp_safe_redirect(home_url(self::REDIRECT_URL));

		exit;
	}

	/* Check whether the current wp-admin request targets an endpoint open to front-end submitters */
	private static function current_admin_request_is_allowed(): bool {
		$script_path = (string) wp_parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);

		return in_array(basename($script_path), self::ALLOWED_ADMIN_SCRIPTS, true);
	}

	/* Update Reviewer role capabilities only when the stored role version changes */
	public static function maybe_update_reviewer_role(): void {
		if ((string) get_option(self::REVIEWER_ROLE_VERSION_OPTION, '') === self::REVIEWER_ROLE_VERSION) {
			return;
		}

		self::install_reviewer_role();
	}

	/* Change the login menu item according to authentication status */
	public static function filter_login_menu_item(array $items): array {
		if (is_user_logged_in()) {
			$title = __('Logout', 'tmv-event-manager');
			$url = wp_logout_url(home_url('/'));
		} else {
			$title = __('Login', 'tmv-event-manager');
			$url = wp_login_url();
		}

		foreach ($items as $item) {
			if (!is_array($item->classes) || !in_array('tmv-login-menu-item', $item->classes, true)) {
				continue;
			}

			$item->title = $title;
			$item->url = $url;
		}

		return $items;
	}
}
