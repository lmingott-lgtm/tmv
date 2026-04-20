(function ($) {
	const wpInlineEdit = inlineEditPost.edit;

	function toggleTopicChildren(editRow) {
		editRow.find('.tmv-quick-edit-topic-parent-input').each(function () {
			const parentInput = $(this);
			const targetId = parentInput.attr('data-child-target');
			const childContainer = editRow.find('#' + targetId);

			if (!childContainer.length) {
				return;
			}

			const childInputs = childContainer.find('.tmv-quick-edit-topic-child-input');

			if (parentInput.is(':checked')) {
				childContainer.show();
				childContainer.removeClass('is-disabled');
				childInputs.prop('disabled', false);
			} else {
				childContainer.hide();
				childContainer.addClass('is-disabled');
				childInputs.prop('checked', false);
				childInputs.prop('disabled', true);
			}
		});
	}

	inlineEditPost.edit = function (id) {
		wpInlineEdit.apply(this, arguments);

		$('.inline-edit-tags-wrap').hide();
		$('.taxonomy-tmv_format').hide();
		$('.taxonomy-tmv_institution').hide();
		$('.taxonomy-tmv_language').hide();
		$('.taxonomy-tmv_modality').hide();
		$('.taxonomy-tmv_topic').hide();

		let postId = 0;
		if (typeof id === 'object') {
			postId = parseInt(this.getId(id), 10);
		}

		if (!postId) {
			return;
		}

		const row = $('#post-' + postId);
		const editRow = $('#edit-' + postId);
		const dataHolder = row.find('.tmv-quick-edit-data');
		const raw = dataHolder.attr('data-tmv-quick-edit');

		editRow.find('ul.tmv_topic-checklist')
			.closest('fieldset.inline-edit-categories')
			.hide();

		if (!raw) {
			return;
		}

		let data = {};
		try {
			data = JSON.parse(raw);
		} catch (e) {
			return;
		}

		editRow.find('input[name="tmv_quick_edit_institutions[]"]').prop('checked', false);
		editRow.find('select[name="tmv_quick_edit_format"]').val('');

		if (Array.isArray(data.institutions)) {
			data.institutions.forEach(function (termId) {
				editRow.find('input[name="tmv_quick_edit_institutions[]"][value="' + termId + '"]').prop('checked', true);
			});
		}

		if (Array.isArray(data.format) && data.format.length) {
			editRow.find('select[name="tmv_quick_edit_format"]').val(String(data.format[0]));
		}

		toggleTopicChildren(editRow);

		editRow.find('.tmv-quick-edit-topic-parent-input')
			.off('change.tmvQuickEditTopics')
			.on('change.tmvQuickEditTopics', function () {
				toggleTopicChildren(editRow);
			});
	};
})(jQuery);
