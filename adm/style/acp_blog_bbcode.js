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
		$(document).on('click', '.acp-blog-bbcode-btn', function () {
			var $btn = $(this);
			var targetId = $btn.closest('.acp-blog-bbcode-bar').data('target');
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
	});
})(jQuery);
