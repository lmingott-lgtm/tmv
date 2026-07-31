<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- ========================================================
     TEMPLATE: EDITORIAL REVIEW BOX IN ADMIN EVENT EDITOR
========================================================= -->

<!-- Notes to Reviewers -->
<?php if (current_user_can('edit_others_posts') && trim($details['notes_to_reviewer'] ?? '') !== '') : ?>
	<div class="notice notice-warning inline">
		<p><strong>Notes for Reviewers</strong></p>
		<div><?php echo nl2br(esc_html($details['notes_to_reviewer']));?></div>
		<p><em>This note was provided by the Contributor and is not publicly visible.</em></p>
	</div>
<?php endif; ?>

<!-- Review Note -->
<p class="tmv-admin-field">
	<label
		for="tmv_review_note"
		class="tmv-admin-label"
	>
		<strong>Review note to contributor</strong>
	</label>

	<textarea
		id="tmv_review_note"
		name="tmv_review_note"
		rows="5"
		class="tmv-admin-control"
		placeholder="Explain what needs to be corrected before publication."
	><?php echo esc_textarea($details['review_note'] ?? ''); ?></textarea>
</p>

<!-- Correction request -->
<p class="tmv-admin-field">
	<label class="tmv-admin-option">
		<input
			type="checkbox"
			name="tmv_request_corrections"
			value="1"
		>
		<span>Request corrections from contributor</span>
	</label>
</p>

<!-- Current editorial status -->
<?php if (($details['editorial_flag'] ?? '') === 'needs_correction') : ?>
	<p class="description">
		<strong>Current editorial flag:</strong>
		Needs correction
	</p>
<?php endif; ?>

<!-- Previous review information -->
<?php if (!empty($details['review_note_by']) || !empty($details['review_note_at'])) : ?>
	<p class="description">
		Last review note:
		<?php if (!empty($details['review_note_by'])) : ?>
			by <?php echo esc_html($details['review_note_by']); ?>
		<?php endif; ?>
		<?php if (!empty($details['review_note_at'])) : ?>
			on <?php echo esc_html($details['review_note_at']); ?>
		<?php endif; ?>
	</p>
<?php endif; ?>

<!-- Editorial workflow description -->
<p class="description">
	If corrections are requested, the event will remain in Pending Review and the contributor will receive this note by email.
</p>
