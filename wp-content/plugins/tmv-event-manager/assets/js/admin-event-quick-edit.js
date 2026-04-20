(function ($) {
	// Keep a reference to WordPress' original Quick Edit function.
	// We run it first, then apply our custom adjustments.
	const originalInlineEdit = inlineEditPost.edit;

	inlineEditPost.edit = function (id) {
		// Open the native WordPress Quick Edit row first.
		originalInlineEdit.apply(this, arguments);

		// Resolve the post ID from the clicked Quick Edit trigger.
		let postId = 0;
		if (typeof id === 'object') {
			postId = parseInt(this.getId(id), 10);
		}

		// Stop if the post ID cannot be determined.
		if (!postId) {
			return;
		}

		// Get:
		// - the original table row of the post
		// - the Quick Edit row just opened by WordPress
		const row = $('#post-' + postId);
		const editRow = $('#edit-' + postId);

		// Move the native Status block from the right column
		// to the left column, placing it just below Password/Private.
		const passwordGroup = editRow
			.find('.inline-edit-col-left .inline-edit-password-input')
			.closest('.inline-edit-group');

		const statusGroup = editRow
			.find('.inline-edit-col-right .inline-edit-status')
			.closest('.inline-edit-group');

		if (passwordGroup.length && statusGroup.length) {
			statusGroup.insertAfter(passwordGroup);
		}

		// Read the hidden JSON payload stored in the list-table row.
		// This data is used to prefill the custom Quick Edit fields.
		const dataHolder = row.find('.tmv-quick-edit-data');
		const rawData = dataHolder.attr('data-tmv-quick-edit');

		// If the payload is missing, there is nothing to prefill.
		if (!rawData) {
			return;
		}

		// Parse the JSON safely.
		let data = {};
		try {
			data = JSON.parse(rawData);
		} catch (error) {
			return;
		}

		// Reset custom fields before setting current values.
		// This prevents values from a previously opened row from leaking in.
		editRow.find('input[name="tmv_quick_edit_institutions[]"]').prop('checked', false);
		editRow.find('select[name="tmv_quick_edit_format"]').val('');

		// Re-check the Institutions checkboxes using stored term IDs.
		if (Array.isArray(data.institutions)) {
			data.institutions.forEach(function (termId) {
				editRow
					.find('input[name="tmv_quick_edit_institutions[]"][value="' + termId + '"]')
					.prop('checked', true);
			});
		}

		// Re-select the Format dropdown.
		if (Array.isArray(data.format) && data.format.length) {
			editRow.find('select[name="tmv_quick_edit_format"]').val(String(data.format[0]));
		}
	};
})(jQuery);
