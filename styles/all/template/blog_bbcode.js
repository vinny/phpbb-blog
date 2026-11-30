(function ($) {
	'use strict';

	function insertBBCode(textarea, openTag, closeTag) {
		var start = textarea.selectionStart;
		var end = textarea.selectionEnd;
		var value = textarea.value;
		var selected = value.substring(start, end);
		var replacement = openTag + selected + closeTag;

		textarea.value = value.substring(0, start) + replacement + value.substring(end);
		textarea.focus();

		var cursorPos = selected.length > 0
			? start + replacement.length
			: start + openTag.length;
		textarea.setSelectionRange(cursorPos, cursorPos);
	}

	$(function () {
		$(document).on('click', '.vinny-blog-bbcode-btn', function () {
			var $btn = $(this);
			var targetId = $btn.closest('.vinny-blog-bbcode-bar').data('target');
			var textarea = document.getElementById(targetId);

			if (!textarea) {
				return;
			}

			insertBBCode(
				textarea,
				$btn.data('bbcode-open') || '',
				$btn.data('bbcode-close') || ''
			);
		});

		$(document).on('click', '.vinny-blog-comment-preview-btn', function () {
			var $btn = $(this);
			var url = $btn.data('preview-url');
			var targetId = $btn.data('target');
			var textarea = document.getElementById(targetId);
			var $previewBox = $('#vinny-blog-comment-preview');
			var $previewContent = $previewBox.find('.vinny-blog-preview-content');

			if (!url || !textarea || !$previewBox.length) {
				return;
			}

			var text = $.trim(textarea.value);
			if (!text) {
				$previewBox.hide();
				return;
			}

			$btn.prop('disabled', true);
			$.ajax({
				url: url,
				method: 'POST',
				dataType: 'json',
				data: {
					comment_text: text
				}
			}).done(function (response) {
				if (response && response.success) {
					$previewContent.html(response.html);
					$previewBox.show();
				}
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});
	});
})(jQuery);
