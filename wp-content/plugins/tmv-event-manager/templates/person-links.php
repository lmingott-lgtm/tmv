<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ==================================================
     TEMPLATE: SPEAKER AND ORGANIZER PERSONAL LINKS
=================================================== -->

<?php

/* RENDERS THE E-MAIL AND WEBSITE ICONS OF A SPEAKER / ORGANIZER */
function tmv_em_render_person_links(array $person, string $person_name = ''): void {

	$email		= sanitize_email((string) ($person['email'] ?? ''));
	$website	= TMV_EM_Event_Types::sanitize_public_url((string) ($person['website'] ?? ''));

	/* Nothing to render when the person has neither an e-mail nor a website */
	if ($email === '' && $website === '') {
		return;
	}

	/* Fallback wording for the accessible labels when the name is missing */
	$person_label = $person_name !== '' ? $person_name : __('this person', 'tmv-event-manager');

	/* translators: %s: person name, or "this person" when the name is missing */
	$email_label = sprintf(__('Send an email to %s', 'tmv-event-manager'), $person_label);

	/* translators: %s: person name, or "this person" when the name is missing */
	$website_label = sprintf(__('Open personal website of %s', 'tmv-event-manager'), $person_label);
?>


	<div class="tmv-se-person-links">

		<!------ E-MAIL ------>
		<?php if ($email !== '') :?>
			<a
				class="tmv-icon"
				href="mailto:<?php echo esc_attr($email);?>"
				aria-label="<?php echo esc_attr($email_label);?>"
				title="<?php echo esc_attr($email_label);?>"
			>
				<span
					class="dashicons dashicons-email-alt"
					aria-hidden="true"
				></span>
			</a>
		<?php endif;?>

		<!------ PERSONAL WEBSITE ------>
		<?php if ($website !== '') :?>
			<a
				class="tmv-icon"
				href="<?php echo esc_url($website);?>"
				target="_blank"
				rel="noopener noreferrer"
				aria-label="<?php echo esc_attr($website_label);?>"
				title="<?php echo esc_attr($website_label);?>"
			>
				<span
					class="dashicons dashicons-admin-site-alt3"
					aria-hidden="true"
				></span>
			</a>
		<?php endif;?>

	</div>

<?php }
