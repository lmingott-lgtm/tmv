<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ========================================================
     TEMPLATE: EDITORIAL REVIEW BOX IN ADMIN EVENT EDITOR
========================================================= -->

<!------ CONTAINER HOLDING BACK PUBLICATION ------>
<?php if (!empty($details['container_holds_back'])) :?>
	<div class="notice notice-warning inline">
		<p><?php esc_html_e('This event is published, but it is not visible to the public: its container event has not been published yet. It will appear on the public site as soon as the container is published.', 'tmv-event-manager');?></p>
	</div>
<?php endif;?>

<!------ NOTES TO REVIEWER ------>
<?php if (current_user_can('edit_others_tmv_events') && trim($details['notes_to_reviewer'] ?? '') !== '') :?>
	<div class="notice notice-warning inline">

		<!-- Heading -->
		<p class="tmv-admin-heading">
			<?php esc_html_e('Editorial Notes to Reviewers', 'tmv-event-manager');?>
		</p>

		<!-- Notes -->
		<div><?php echo nl2br(esc_html($details['notes_to_reviewer']));?></div>

		<!-- Explanation -->
		<p class="tmv-admin-note">
			<?php esc_html_e('This note was provided by the Contributor and is not publicly visible.', 'tmv-event-manager');?>
		</p>

	</div>
<?php endif;?>

<!------ NOTES TO CONTRIBUTOR + CORRECTION REQUEST ------>
<div class="tmv-admin-block">
	<div>

		<!---- NOTES TO CONTRIBUTOR ---->

		<!-- Label -->
		<label
			for="tmv_review_note"
			class="tmv-admin-label"
		>
			<?php esc_html_e('Review notes to Contributor', 'tmv-event-manager');?>
		</label>

		<!-- Input box -->
		<textarea
			id="tmv_review_note"
			name="tmv_review_note"
			rows="5"
			class="tmv-admin-input"
			placeholder="<?php esc_attr_e('Explain what needs to be corrected before publication.', 'tmv-event-manager');?>"
		><?php echo esc_textarea($details['review_note'] ?? '');?></textarea>

		<!---- CORRECTION REQUEST ---->

		<!-- Checkbox -->
		<label class="tmv-admin-option">
			<input
				type="checkbox"
				name="tmv_request_corrections"
				value="1"
			>
			<span><?php esc_html_e('Request corrections from Contributor', 'tmv-event-manager');?></span>
		</label>

		<!-- Note -->
		<p class="tmv-admin-note">
			<?php esc_html_e('If corrections are requested, the event will remain in Pending Review and the contributor will receive this note by e-mail.', 'tmv-event-manager');?>
		</p>

		<!-- Warning about pre-existing notes -->
		<!-- NOTE: Shown only when a note is already stored: on an empty field it would warn about something that cannot happen -->
		<?php if (trim($details['review_note'] ?? '') !== '') :?>
			<p class="tmv-admin-note">
				<?php esc_html_e('This event already carries a review note. Clearing the field above deletes it, together with the name and date of the Reviewer who wrote it.', 'tmv-event-manager');?>
			</p>
		<?php endif;?>

	</div>
</div>

<!------ CURRENT EDITORIAL STATUS + LAST REVIEW NOTE ------>
<div class="tmv-admin-block">

	<!---- CURRENT EDITORIAL STATUS ---->
	<!-- NOTE: This block appears only for "needs correction". Every other flag — and the absence of
	     any flag — means the event is waiting for a Reviewer, so the block must stay hidden -->
	<?php if (($details['editorial_flag'] ?? '') === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) :?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e('This event has already been reviewed: corrections were requested and it is waiting for the Contributor to respond.', 'tmv-event-manager');?></p>
		</div>
	<?php endif;?>

	<!---- LAST REVIEW NOTE ---->
	<?php

	/* Author and timestamp of the last review note, as stored on the event */
	$review_note_author		= (string) ($details['review_note_by'] ?? '');
	$review_note_timestamp	= (string) ($details['review_note_at'] ?? '');

	/* Timestamp formatted according to the site date and time settings */
	$review_note_date = '';

	if ($review_note_timestamp !== '') {
		$review_note_date = wp_date(
			get_option('date_format') . ' ' . get_option('time_format'),
			(int) strtotime(get_gmt_from_date($review_note_timestamp))
		);
	}

	/* One-line summary, built from whichever of the two pieces of information is available */
	$review_note_summary = '';

	if ($review_note_author !== '' && $review_note_date !== '') {
		/* translators: 1: reviewer name, 2: date and time of the review note */
		$review_note_summary = sprintf(__('by %1$s on %2$s', 'tmv-event-manager'), $review_note_author, $review_note_date);

	} elseif ($review_note_author !== '') {
		/* translators: %s: reviewer name */
		$review_note_summary = sprintf(__('by %s', 'tmv-event-manager'), $review_note_author);

	} elseif ($review_note_date !== '') {
		/* translators: %s: date and time of the review note */
		$review_note_summary = sprintf(__('on %s', 'tmv-event-manager'), $review_note_date);
	}
	?>

	<?php if ($review_note_summary !== '') :?>
		<div>

			<!-- Label -->
			<span class="tmv-admin-label">
				<?php esc_html_e('Last review note:', 'tmv-event-manager');?>
			</span>

			<!-- Author and timestamp -->
			<span><?php echo esc_html($review_note_summary);?></span>

		</div>
	<?php endif;?>

</div>
