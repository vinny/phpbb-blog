<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'BLOG'								=> 'Blog',
	'BLOG_ALL_CATEGORIES'				=> 'All categories',
	'BLOG_APPROVE_COMMENT'				=> 'Approve comment',
	'BLOG_ARCHIVE_HEADING'				=> 'Archive: %s',
	'BLOG_ARCHIVE_NOT_FOUND'			=> 'The requested archive period is invalid.',
	'BLOG_ARCHIVES'						=> 'Archives',
	'BLOG_BACK_TO_INDEX'				=> 'Return to blog',
	'BLOG_CALENDAR_SUN'					=> 'Su',
	'BLOG_CALENDAR_MON'					=> 'Mo',
	'BLOG_CALENDAR_TUE'					=> 'Tu',
	'BLOG_CALENDAR_WED'					=> 'We',
	'BLOG_CALENDAR_THU'					=> 'Th',
	'BLOG_CALENDAR_FRI'					=> 'Fr',
	'BLOG_CALENDAR_SAT'					=> 'Sa',
	'BLOG_CALENDAR_POSTS_ON_DAY'		=> [
		1	=> '1 post on this day',
		2	=> '%d posts on this day',
	],
	'BLOG_CATEGORIES'					=> 'Categories',
	'BLOG_CATEGORY_NOT_FOUND'			=> 'The requested category could not be found.',
	'BLOG_COMMENT_ADDED'				=> 'Your comment has been posted.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_ALREADY_REPORTED'		=> 'This comment has already been reported.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_APPROVAL_NOTICE'		=> 'Comments on this blog require approval before they appear publicly.',
	'BLOG_COMMENT_APPROVED'				=> 'The comment has been approved.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_APPROVED_AJAX'		=> 'The comment has been approved.',
	'BLOG_COMMENT_DELETED'				=> 'The comment has been deleted.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_DELETED_AJAX'			=> 'The comment has been deleted.',
	'BLOG_COMMENT_EMPTY'				=> 'Please enter a comment before submitting.',
	'BLOG_COMMENT_FLOOD'				=> 'You cannot post another comment so soon after your last one.',
	'BLOG_COMMENT_LABEL'				=> 'Comment',
	'BLOG_COMMENT_MOD_NO_PERMISSION'	=> 'You do not have permission to moderate blog comments.',
	'BLOG_COMMENT_NO_PERMISSION'		=> 'You do not have permission to comment on blog posts.',
	'BLOG_COMMENT_NOT_FOUND'			=> 'The requested comment could not be found.',
	'BLOG_COMMENT_PENDING'				=> 'Your comment has been submitted and is waiting for approval.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_REJECTED'				=> 'The comment has been rejected.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_REJECTED_AJAX'		=> 'The comment has been rejected.',
	'BLOG_COMMENT_REPORT_DISMISSED'		=> 'The report has been dismissed.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_REPORT_DISMISSED_AJAX'=> 'The report has been dismissed.',
	'BLOG_COMMENT_REPORTED'				=> 'The comment has been reported to moderators.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_COMMENT_REPORTED_NOTICE'		=> 'Reported comment',
	'BLOG_CONFIRM_APPROVE_COMMENT'		=> 'Are you sure you want to approve this comment?',
	'BLOG_CONFIRM_DELETE_COMMENT'		=> 'Are you sure you want to delete this comment? This action cannot be undone.',
	'BLOG_CONFIRM_DISMISS_REPORT'		=> 'Are you sure you want to dismiss this report?',
	'BLOG_CONFIRM_REJECT_COMMENT'		=> 'Are you sure you want to reject this comment?',
	'BLOG_DISMISS_REPORT'				=> 'Dismiss report',
	'BLOG_REPORT_COMMENT'				=> 'Report comment',
	'BLOG_REPORT_COMMENT_EXPLAIN'		=> 'Report this comment on “%s” for moderator review.',
	'BLOG_REPORT_NO_PERMISSION'			=> 'You must be logged in to report a comment.',
	'BLOG_REPORT_REASON'				=> 'Reason',
	'BLOG_REPORT_REASON_PLACEHOLDER'	=> 'Briefly describe the issue (optional)',
	'BLOG_REPORT_REASON_TOO_LONG'		=> 'The report reason is too long.',
	'BLOG_COMMENTS'						=> 'Comments',
	'BLOG_COMMENTS_DISABLED'			=> 'Comments are disabled for this post.',
	'BLOG_COMMENTS_LOCKED'				=> 'Comments are closed for this post.',
	'BLOG_DEFAULT_CATEGORY'				=> 'General',
	'BLOG_DISABLED'						=> 'The blog is currently disabled.',
	'BLOG_DRAFT_NOTICE'					=> 'This post is a draft and is only visible to administrators.',
	'BLOG_INVALID_ACTION'				=> 'Invalid action.',
	'BLOG_LEAVE_COMMENT'				=> 'Leave a comment',
	'BLOG_LOGIN_TO_COMMENT'				=> 'Please log in to leave a comment.',
	'BLOG_NEXT_POST'					=> 'Next post',
	'BLOG_NO_COMMENTS'					=> 'No comments yet.',
	'BLOG_NO_PERMISSION'				=> 'You do not have permission to view the blog.',
	'BLOG_NO_POSTS'						=> 'There are no posts to display.',
	'BLOG_PENDING_COMMENTS'				=> 'Pending comments (visible to moderators only)',
	'BLOG_POST_NOT_FOUND'				=> 'The requested post could not be found.',
	'BLOG_POSTED_BY'					=> 'By %s',
	'BLOG_PREV_POST'					=> 'Previous post',
	'BLOG_FEED_ATOM'					=> 'Atom',
	'BLOG_FEED_RSS'						=> 'RSS',
	'BLOG_FEEDS'						=> 'Feeds',
	'BLOG_FEEDS_DISABLED'				=> 'Blog feeds are currently disabled.',
	'BLOG_INDEX_LATEST_POSTS'			=> 'Latest blog posts',
	'BLOG_INDEX_PUBLISHED'				=> 'Published',
	'BLOG_READ_MORE'					=> 'Read more',
	'BLOG_RECENT_POSTS'					=> 'Recent posts',
	'BLOG_READING_TIME'					=> [
		1	=> '1 min read',
		2	=> '%d min read',
	],
	'BLOG_REJECT_COMMENT'				=> 'Reject comment',
	'BLOG_RELATED_POSTS'				=> 'Related posts',
	'BLOG_SCHEDULED_NOTICE'				=> 'This post is scheduled for %s and is only visible to administrators until then.',
	'BLOG_SEARCH'						=> 'Search',
	'BLOG_SEARCH_HEADING'				=> 'Search results for “%s”',
	'BLOG_SEARCH_NO_PERMISSION'			=> 'You do not have permission to search the blog.',
	'BLOG_SEARCH_PLACEHOLDER'			=> 'Search posts…',
	'BLOG_STATUS_PENDING'				=> 'Pending',
	'BLOG_STICKY'						=> 'Featured',
	'BLOG_SUBMIT_COMMENT'				=> 'Post comment',
	'BLOG_TAG_HEADING'					=> 'Tag: %s',
	'BLOG_TAG_NOT_FOUND'				=> 'The requested tag could not be found.',
	'BLOG_TAGS'							=> 'Tags',
	'BLOG_TOTAL_COMMENTS'				=> [
		0	=> '0 comments',
		1	=> '1 comment',
		2	=> '%d comments',
	],
	'BLOG_TOTAL_POSTS'					=> [
		0	=> '0 posts',
		1	=> '1 post',
		2	=> '%d posts',
	],
	'BLOG_TOTAL_VIEWS'					=> [
		0	=> '0 views',
		1	=> '1 view',
		2	=> '%d views',
	],
	'BLOG_NOTIFY_COMMENTS'				=> 'Notify me when new comments are posted',
	'BLOG_POST_SUBSCRIBED'				=> 'You are now subscribed to this post.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_POST_SUBSCRIBED_AJAX'			=> 'You are now subscribed to this post.',
	'BLOG_POST_UNSUBSCRIBED'			=> 'You are no longer subscribed to this post.<br /><br />%1$sReturn to the post%2$s',
	'BLOG_POST_UNSUBSCRIBED_AJAX'		=> 'You are no longer subscribed to this post.',
	'BLOG_SUBSCRIBE_POST'				=> 'Subscribe post',
	'BLOG_UNSUBSCRIBE_POST'				=> 'Unsubscribe post',
	'BLOG_UPDATED_ON'					=> 'Updated %s',
	'BLOG_VIEWONLINE'					=> 'Viewing blog',

	'NOTIFICATION_TYPE_BLOG_COMMENT'		=> 'Someone commented on a blog post and it needs approval',
	'NOTIFICATION_BLOG_COMMENT_PENDING'		=> '%1$s commented on “%2$s” (waiting for approval)',
	'NOTIFICATION_TYPE_BLOG_COMMENT_REPLY'	=> 'Someone comments on a blog post you are subscribed to',
	'NOTIFICATION_BLOG_COMMENT_REPLY'		=> '%1$s commented on “%2$s”',
]);
