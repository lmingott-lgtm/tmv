<?php

if (!defined('ABSPATH')) {
	exit;
}

/* =======================================================================
   TMV EM AUTH
--------------------------------------------------------------------------
   Manages roles, access, redirects, and menu entries for users
======================================================================= */

final class TMV_EM_Auth {

	public const REVIEWER_ROLE                = 'tmv_event_reviewer';             /* Dedicated role slug: no generic "reviewer" role of another plugin is ever touched */
	private const LEGACY_REVIEWER_ROLE        = 'reviewer';                       /* Role slug used by version 1.0.0 of the role */
	public const REVIEWER_ROLE_VERSION        = '2.0.0';                          /* Version of the capability sets below: increment it whenever they change */
	public const REVIEWER_ROLE_VERSION_OPTION = 'tmv_em_reviewer_role_version';   /* Option name storing the role version currently applied to the site */
	public const REDIRECT_URL                 = TMV_EM_Submission_Form::PAGE_URL; /* Page front-end submitters are always redirected to */

	/* Event capabilities the plugin manages, role by role */
	/* NOTE: true grants, false revokes. To withdraw a capability set it to false instead of deleting
	   the line, and bump REVIEWER_ROLE_VERSION: deleting the line would leave it granted forever.
	   Capabilities not listed here are never touched, so anything an Administrator adds by hand
	   survives every plugin update. No capability on regular posts is granted any more */
	private const ROLE_CAPABILITIES = [
		self::REVIEWER_ROLE => [
			'read'                        => true,
			'edit_tmv_events'             => true,
			'edit_others_tmv_events'      => true,
			'edit_private_tmv_events'     => true,
			'edit_published_tmv_events'   => true,
			'publish_tmv_events'          => true,
			'read_private_tmv_events'     => true,
			'delete_tmv_events'           => true,
			'delete_others_tmv_events'    => true,
			'delete_private_tmv_events'   => true,
			'delete_published_tmv_events' => true,
		],

		'administrator' => [
			'edit_tmv_events'             => true,
			'edit_others_tmv_events'      => true,
			'edit_private_tmv_events'     => true,
			'edit_published_tmv_events'   => true,
			'publish_tmv_events'          => true,
			'read_private_tmv_events'     => true,
			'delete_tmv_events'           => true,
			'delete_others_tmv_events'    => true,
			'delete_private_tmv_events'   => true,
			'delete_published_tmv_events' => true,
		],

		/* Contributors edit their own events from the front end, published ones included, but never publish */
		'contributor' => [
			'edit_tmv_events'           => true,
			'edit_published_tmv_events' => true,
		],
	];

	private const ALLOWED_ADMIN_SCRIPTS = ['admin-post.php']; /* wp-admin endpoints front-end submitters may always reach */


	/* REGISTER EVERY HOOK NEEDED BY THE ROLE, REDIRECT, AND ACCESS LOGIC */
	public static function init(): void {
		add_filter('login_redirect', [__CLASS__, 'login_redirect'], 10, 3);                 /* Send each user to the landing page matching their capabilities */
		add_filter('wp_nav_menu_objects', [__CLASS__, 'filter_menu_items']);                /* Adapt the menu entries to the current user */
		add_filter('show_admin_bar', [__CLASS__, 'hide_admin_bar_for_frontend_submitters']);
		add_action('admin_init', [__CLASS__, 'block_frontend_submitters_from_admin']);
		add_action('init', [__CLASS__, 'maybe_update_reviewer_role'], 20);                  /* Keep the stored role aligned with the capability set above */
	}


	/* CREATE THE DEDICATED REVIEWER ROLE, ALIGN THE EVENT CAPABILITIES OF EVERY MANAGED ROLE, AND STORE THE APPLIED VERSION */
	public static function install_reviewer_role(): void {
		/* The dedicated role is created empty, then aligned like the other roles below */
		if (!get_role(self::REVIEWER_ROLE) instanceof WP_Role) {
			add_role(self::REVIEWER_ROLE, __('Reviewer', 'tmv-event-manager'), []);
		}

		/* Grant or revoke every managed capability, role by role */
		foreach (self::ROLE_CAPABILITIES as $role_name => $capabilities) {
			$role = get_role($role_name);

			/* A site may have removed one of the default roles */
			if (!$role instanceof WP_Role) {
				continue;
			}

			foreach ($capabilities as $capability => $granted) {
				if ($granted) {
					$role->add_cap($capability);
				} else {
					$role->remove_cap($capability);
				}
			}
		}

		self::migrate_legacy_reviewer_role(); /* Must run before the new version is recorded */

		update_option(self::REVIEWER_ROLE_VERSION_OPTION, self::REVIEWER_ROLE_VERSION); /* Record the version just applied */
	}


	/* MOVE THE USERS OF THE OLD "reviewer" ROLE TO THE DEDICATED ONE, THEN REMOVE THE OLD ROLE */
	/* NOTE: Runs only where version 1.0.0 of the role was applied, that is where TMV itself created
	   or modified the old role. A fresh installation never touches a "reviewer" role */
	private static function migrate_legacy_reviewer_role(): void {
		if ((string) get_option(self::REVIEWER_ROLE_VERSION_OPTION, '') !== '1.0.0') {
			return;
		}

		if (!get_role(self::LEGACY_REVIEWER_ROLE) instanceof WP_Role) {
			return;
		}

		foreach (get_users(['role' => self::LEGACY_REVIEWER_ROLE]) as $user) {
			$user->add_role(self::REVIEWER_ROLE);
			$user->remove_role(self::LEGACY_REVIEWER_ROLE);
		}

		remove_role(self::LEGACY_REVIEWER_ROLE);
	}


	/* TREAT AS FRONT-END SUBMITTERS THE USERS WHO CAN EDIT POSTS BUT CANNOT PUBLISH THEM */
	private static function is_frontend_submitter(\WP_User $user): bool {
		return $user->exists()
			&& user_can($user, 'edit_tmv_events')
			&& !user_can($user, 'publish_tmv_events');
	}


	/* CHECK WHETHER THE USER BROWSING THE SITE IS A FRONT-END SUBMITTER */
	private static function current_user_is_frontend_submitter(): bool {
		return is_user_logged_in() && self::is_frontend_submitter(wp_get_current_user());
	}


	/* SEND CONTRIBUTORS AND REVIEWERS TO THE FRONT-END FORM RIGHT AFTER LOGIN */
	public static function login_redirect(mixed $redirect_to, mixed $requested_redirect_to, mixed $user): string {
		/* Leave the destination untouched when the login attempt did not produce a user */
		if (!($user instanceof WP_User)) {
			return $redirect_to;
		}

		/* Contributors and Reviewers both work from the front end, and reach the back-office
		   through the dedicated menu entry */
		if (user_can($user, 'edit_tmv_events') && !user_can($user, 'manage_options')) {
			return home_url(self::REDIRECT_URL);
		}

		return $redirect_to; /* Administrators keep the default destination */
	}


	/* HIDE THE ADMIN BAR FOR FRONT-END SUBMITTERS */
	public static function hide_admin_bar_for_frontend_submitters(bool $show_admin_bar): bool {
		return self::current_user_is_frontend_submitter() ? false : $show_admin_bar;
	}


	/* PREVENT FRONT-END SUBMITTERS FROM REACHING THE WORDPRESS DASHBOARD */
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


	/* CHECK WHETHER THE CURRENT WP-ADMIN REQUEST TARGETS AN ENDPOINT OPEN TO FRONT-END SUBMITTERS */
	private static function current_admin_request_is_allowed(): bool {
		$script_path = (string) wp_parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH); /* Path of the script serving the request */

		return in_array(basename($script_path), self::ALLOWED_ADMIN_SCRIPTS, true);
	}


	/* UPDATE THE REVIEWER ROLE CAPABILITIES ONLY WHEN THE STORED ROLE VERSION IS OUT OF DATE */
	public static function maybe_update_reviewer_role(): void {
		if ((string) get_option(self::REVIEWER_ROLE_VERSION_OPTION, '') === self::REVIEWER_ROLE_VERSION) {
			return;
		}

		self::install_reviewer_role();
	}


	/* ADAPT THE MENU TO THE CURRENT USER, IN ONE PASS OVER ITS ENTRIES */
	/* NOTE: Hiding the reserved entries is cosmetic. The pages themselves are protected by
	   TMV_EM_Plugin::enforce_protected_page_access(), which runs before any output */
	public static function filter_menu_items(array $items): array {
		$user_manages_events   = current_user_can('edit_tmv_events');        /* Contributors and above */
		$user_moderates_events = current_user_can('edit_others_tmv_events'); /* Reviewers and above */

		/* Label and destination of the login entry, according to the authentication status */
		if (is_user_logged_in()) {
			$title = __('Logout', 'tmv-event-manager');
			$url   = wp_logout_url(home_url('/'));
		} else {
			$title = __('Login', 'tmv-event-manager');
			$url   = wp_login_url();
		}

		$visible_items = [];

		foreach ($items as $item) {
			$classes = is_array($item->classes) ? $item->classes : [];

			/* Entries reserved to event managers disappear for everybody else */
			if (!$user_manages_events && in_array('tmv-members-only-menu-item', $classes, true)) {
				continue;
			}

			/* The back-office entry is reserved to who can moderate events, and points at the event list */
			if (in_array('tmv-event-manager-menu-item', $classes, true)) {
				if (!$user_moderates_events) {
					continue;
				}

				$item->url = admin_url('edit.php?post_type=' . TMV_EM_Event_Types::CPT);
			}

			/* Entries marked as the TMV login entry are rewritten in place */
			if (in_array('tmv-login-menu-item', $classes, true)) {
				$item->title = $title;
				$item->url   = $url;
			}

			$visible_items[] = $item;
		}

		return $visible_items;
	}
}
