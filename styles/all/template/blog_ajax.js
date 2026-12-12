/* global phpbb */

(function ($) {
	'use strict';

	phpbb.addAjaxCallback('vinny_blog_comment_moderate', function (res) {
		if (!res || !res.success || !res.comment_id) {
			return;
		}

		var $comment = $('#comment-' + res.comment_id);
		var $pendingWrap = $('#vinny-blog-pending-comments');
		var $approvedWrap = $('#vinny-blog-approved-comments');

		if (res.total_comments) {
			$('#vinny-blog-total-comments').text(res.total_comments);
		}

		if (res.action === 'delete' || res.action === 'reject') {
			$comment.fadeOut(250, function () {
				$comment.remove();
				if ($pendingWrap.length && !$pendingWrap.find('.vinny-blog-comment').length) {
					$pendingWrap.remove();
				}
			});
		} else if (res.action === 'dismiss_report') {
			$comment.find('.post-notice.reported').fadeOut(200, function () {
				$(this).remove();
			});
			$comment.find('[data-blog-action="dismiss_report"]').closest('li').remove();
		} else if (res.action === 'approve') {
			$comment.find('.post-notice.unapproved').remove();
			$comment.find('[data-blog-action="approve"]').closest('li').remove();
			$approvedWrap.find('.vinny-blog-no-comments').remove();
			$comment.hide().appendTo($approvedWrap).fadeIn(250);

			if ($pendingWrap.length && !$pendingWrap.find('.vinny-blog-comment').length) {
				$pendingWrap.remove();
			}
		}

		phpbb.closeDarkenWrapper(2000);
	});
})(jQuery);
