(function ($) {
	// Keep a reference to WordPress' original Quick Edit function
	const originalInlineEdit = inlineEditPost.edit;

	inlineEditPost.edit = function (id) {
		// Run the default WordPress Quick Edit behavior first
		originalInlineEdit.apply(this, arguments);

		// Move the default Status block from the right column to the left column
		const leftColumn = editRow.find('.inline-edit-col-left');
		const passwordBlock = leftColumn.find('label.inline-edit-password');
		const statusBlock = editRow.find('label.inline-edit-status').closest('div.inline-edit-group');
		
		if (leftColumn.length && passwordBlock.length && statusBlock.length) {
			statusBlock.insertAfter(passwordBlock.closest('div.inline-edit-group'));
		}

		// Resolve the post ID of the row being edited
		let postId = 0;
		if (typeof id === 'object') {
			postId = parseInt(this.getId(id), 10);
		}

		// If the post ID could not be determined, stop here
		if (!postId) {
			return;
		}

		// Get:
		// - the table row of the current post
		// - the Quick Edit row that WordPress has just opened
		const row = $('#post-' + postId);
		const editRow = $('#edit-' + postId);

		// Find the hidden container that stores the JSON data needed to prefill the custom Quick Edit fields
		const dataHolder = row.find('.tmv-quick-edit-data');
		const rawData = dataHolder.attr('data-tmv-quick-edit');

		// If no hidden JSON is available, there is nothing to prefill
		if (!rawData) {
			return;
		}

		// Parse the JSON safely; if parsing fails, stop without breaking the page
		let data = {};
		try {
			data = JSON.parse(rawData);
		} catch (error) {
			return;
		}

		// Reset all custom Quick Edit fields before applying current values
		editRow.find('input[name="tmv_quick_edit_institutions[]"]').prop('checked', false);
		editRow.find('select[name="tmv_quick_edit_format"]').val('');

		// Re-check the Institutions checkboxes based on the stored term IDs
		if (Array.isArray(data.institutions)) {
			data.institutions.forEach(function (termId) {
				editRow
					.find('input[name="tmv_quick_edit_institutions[]"][value="' + termId + '"]')
					.prop('checked', true);
			});
		}

		// Re-select the Format dropdown using the first stored term ID
		if (Array.isArray(data.format) && data.format.length) {
			editRow.find('select[name="tmv_quick_edit_format"]').val(String(data.format[0]));
		}
	};
})(jQuery);
