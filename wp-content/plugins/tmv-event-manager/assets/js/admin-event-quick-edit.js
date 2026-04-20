(function ($) {
	const wpInlineEdit = inlineEditPost.edit;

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
	};
})(jQuery);
