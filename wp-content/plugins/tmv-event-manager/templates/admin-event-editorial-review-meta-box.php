<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- ========================================================
     TEMPLATE: EDITORIAL REVIEW BOX IN ADMIN EVENT EDITOR
========================================================= -->

<!------ NOTES TO REVIEWER ------>
<?php if (current_user_can('edit_others_posts') && trim($details['notes_to_reviewer'] ?? '') !== '') :?>
	<div class="notice notice-warning inline">

		<!-- Heading --> 
		<p class="tmv-admin-heading">
			<?php esc_html_e('Notes to Reviewer', 'tmv-event-manager');?>
		</p>

		<!-- Notes --> 
		<div><?php echo nl2br(esc_html($details['notes_to_reviewer']));?></div>

		<!-- Explanation --> 
		<p class="tmv-admin-note">
			<?php esc_html_e('This note was provided by the Contributor and is not publicly visible.', 'tmv-event-manager');?>
		</p>
		
	</div>
<?php endif; ?>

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
			placeholder="<?php echo esc_attr__('Explain what needs to be corrected before publication.', 'tmv-event-manager');?>"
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

	</div>
</div>

<!------ CURRENT EDITORIAL STATUS + LAST REVIEW NOTE ------>
<div class="tmv-admin-block">

	<!------ CURRENT EDITORIAL STATUS ------>
	<?php if (($details['editorial_flag'] ?? '') === TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION) :?>
		<div>

			<!-- Label --> 
			<span class="tmv-admin-label">
				<?php esc_html_e('Current editorial status:', 'tmv-event-manager');?>
			</span>
	
			<!-- NEEDS CORRECTION badge -->
			<span class="tmv-badge tmv-badge--small tmv-badge--admin">
				<?php echo esc_html(TMV_EM_Event_Types::get_editorial_flag_labels()[TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION]);?>
			</span>
			
		</div>
	<?php endif;?>

	<!---- LAST REVIEW NOTE ---->
	<?php if (!empty($details['review_note_by']) || !empty($details['review_note_at'])) : ?>
		<div>

			<!-- Label --> 
			<span class="tmv-admin-label">
				<?php esc_html_e('Last review note:', 'tmv-event-manager');?>
			</span>
	
			<!-- Last review author -->
			<?php if (!empty($details['review_note_by'])) :?>
				<?php esc_html_e('by ', 'tmv-event-manager');?>
				<?php echo esc_html($details['review_note_by']);?>
			<?php endif;?>
	
			<!-- Last review timestamp -->
			<?php if (!empty($details['review_note_at'])) :?>
				<?php esc_html_e('on ', 'tmv-event-manager');?>
				<?php echo esc_html($details['review_note_at']);?>
			<?php endif; ?>

		</div>
	<?php endif; ?>
	
</div>
