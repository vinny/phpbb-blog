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
	'ACP_BLOG_SETTINGS_EXPLAIN'			=> 'Configure blog settings and comment options.',
	'ACP_BLOG_GENERAL_SETTINGS'			=> 'General settings',
	'ACP_BLOG_COMMENT_SETTINGS'			=> 'Comment settings',
	'ACP_BLOG_ENABLED'					=> 'Enable blog',
	'ACP_BLOG_ENABLED_EXPLAIN'			=> 'Show the blog to users who have permission to view it.',
	'ACP_BLOG_PAGE_TITLE'				=> 'Blog title',
	'ACP_BLOG_PAGE_TITLE_EXPLAIN'		=> 'Title displayed in the navigation bar and blog header.',
	'ACP_BLOG_DESCRIPTION'				=> 'Blog description',
	'ACP_BLOG_DESCRIPTION_EXPLAIN'		=> 'Short description shown at the top of the blog index.',
	'ACP_BLOG_POSTS_PER_PAGE'			=> 'Posts per page',
	'ACP_BLOG_POSTS_PER_PAGE_EXPLAIN'	=> 'Number of posts displayed per page (1 to 100).',
	'ACP_BLOG_INDEX_BLOCK'				=> 'Show latest posts on board index',
	'ACP_BLOG_INDEX_BLOCK_EXPLAIN'		=> 'Display a block with recent blog posts on the forum index page.',
	'ACP_BLOG_INDEX_COUNT'				=> 'Latest posts on board index',
	'ACP_BLOG_INDEX_COUNT_EXPLAIN'		=> 'Number of recent blog posts shown on the board index (1 to 10).',
	'ACP_BLOG_COMMENTS_ENABLED'			=> 'Enable comments',
	'ACP_BLOG_COMMENTS_ENABLED_EXPLAIN'	=> 'Allow users with permission to comment on blog posts.',
	'ACP_BLOG_COMMENTS_APPROVAL'		=> 'Require comment approval',
	'ACP_BLOG_COMMENTS_APPROVAL_EXPLAIN'=> 'Hold new comments for moderation before displaying them publicly.',
	'ACP_BLOG_COMMENTS_PER_PAGE'		=> 'Comments per page',
	'ACP_BLOG_COMMENTS_PER_PAGE_EXPLAIN'=> 'Number of comments displayed per page on a post (1 to 100).',
	'ACP_BLOG_SETTINGS_SAVED'			=> 'Blog settings have been updated.',

	'ACP_BLOG_ERROR_TITLE_EMPTY'			=> 'Blog title cannot be empty.',
	'ACP_BLOG_ERROR_POSTS_PER_PAGE'			=> 'Posts per page must be between 1 and 100.',
	'ACP_BLOG_ERROR_COMMENTS_PER_PAGE'		=> 'Comments per page must be between 1 and 100.',
	'ACP_BLOG_ERROR_INDEX_COUNT'			=> 'Latest posts on board index must be between 1 and 10.',
	'ACP_BLOG_ERROR_POST_NOT_FOUND'			=> 'The requested post could not be found.',
	'ACP_BLOG_ERROR_POST_TITLE_EMPTY'		=> 'Post title cannot be empty.',
	'ACP_BLOG_ERROR_POST_CONTENT_EMPTY'		=> 'Post content cannot be empty.',
	'ACP_BLOG_ERROR_PUBLISH_DATE'			=> 'Invalid publish date format.',
	'ACP_BLOG_ERROR_CATEGORY_NOT_FOUND'		=> 'The requested category could not be found.',
	'ACP_BLOG_ERROR_CATEGORY_NAME_EMPTY'	=> 'Category name cannot be empty.',

	'ACP_BLOG_POSTS_EXPLAIN'			=> 'Create, edit, and delete blog posts. Only administrators can manage posts.',
	'ACP_BLOG_ADD_POST'					=> 'Add post',
	'ACP_BLOG_EDIT_POST'				=> 'Edit post',
	'ACP_BLOG_POST_DETAILS'				=> 'Post details',
	'ACP_BLOG_POST_OPTIONS'				=> 'Post options',
	'ACP_BLOG_POST_TITLE'				=> 'Title',
	'ACP_BLOG_POST_SLUG'				=> 'URL slug',
	'ACP_BLOG_POST_SLUG_EXPLAIN'		=> 'Leave blank to generate automatically from the title.',
	'ACP_BLOG_CATEGORY'					=> 'Category',
	'ACP_BLOG_UNCATEGORIZED'			=> 'Uncategorized',
	'ACP_BLOG_POST_CONTENT'				=> 'Content',
	'ACP_BLOG_POST_CONTENT_EXPLAIN'		=> 'BBCode, smilies, and automatic links are supported.',
	'ACP_BLOG_POST_EXCERPT'				=> 'Excerpt',
	'ACP_BLOG_POST_EXCERPT_EXPLAIN'		=> 'Optional summary shown in the post list. Leave blank to generate automatically.',
	'ACP_BLOG_POST_TAGS'				=> 'Tags',
	'ACP_BLOG_POST_TAGS_EXPLAIN'		=> 'Separate multiple tags with commas (for example: phpBB, tutorial, release).',
	'ACP_BLOG_SEO_OPTIONS'				=> 'SEO metadata',
	'ACP_BLOG_META_TITLE'				=> 'Meta title',
	'ACP_BLOG_META_TITLE_EXPLAIN'		=> 'Optional title for search engines and social sharing. Uses the post title if left blank.',
	'ACP_BLOG_META_DESCRIPTION'			=> 'Meta description',
	'ACP_BLOG_META_DESCRIPTION_EXPLAIN'	=> 'Optional summary for search engines and Open Graph tags. Uses the excerpt if left blank.',
	'ACP_BLOG_POST_STATUS'				=> 'Status',
	'ACP_BLOG_POST_PUBLISH_DATE'		=> 'Publish date',
	'ACP_BLOG_POST_PUBLISH_DATE_EXPLAIN'=> 'Leave blank to publish now, or choose a future date and time to schedule the post.',
	'ACP_BLOG_STATUS_DRAFT'				=> 'Draft',
	'ACP_BLOG_STATUS_PUBLISHED'			=> 'Published',
	'ACP_BLOG_STATUS_SCHEDULED'			=> 'Scheduled',
	'ACP_BLOG_POST_STICKY'				=> 'Pin post',
	'ACP_BLOG_POST_STICKY_EXPLAIN'		=> 'Keep this post at the top of the blog list.',
	'ACP_BLOG_STICKY_BADGE'				=> 'Featured',
	'ACP_BLOG_POST_COMMENTS_ENABLED'	=> 'Allow comments on this post',
	'ACP_BLOG_POST_COMMENTS_LOCKED'		=> 'Lock comments',
	'ACP_BLOG_PARSE_OPTIONS'			=> 'Formatting options',
	'ACP_BLOG_POST_DATE'				=> 'Date',
	'ACP_BLOG_NO_POSTS'					=> 'No blog posts have been created yet.',
	'ACP_BLOG_POST_ADDED'				=> 'The blog post has been created.',
	'ACP_BLOG_POST_UPDATED'				=> 'The blog post has been updated.',
	'ACP_BLOG_POST_DELETED'				=> 'The blog post has been deleted.',
	'ACP_BLOG_CONFIRM_DELETE_POST'		=> 'Are you sure you want to delete the post “%s”? This action cannot be undone.',

	'ACP_BLOG_CATEGORIES_EXPLAIN'		=> 'Organize blog posts into categories.',
	'ACP_BLOG_ADD_CATEGORY'				=> 'Add category',
	'ACP_BLOG_EDIT_CATEGORY'			=> 'Edit category',
	'ACP_BLOG_CATEGORY_DETAILS'			=> 'Category details',
	'ACP_BLOG_CATEGORY_NAME'			=> 'Category name',
	'ACP_BLOG_CATEGORY_SLUG'			=> 'URL slug',
	'ACP_BLOG_CATEGORY_SLUG_EXPLAIN'	=> 'Leave blank to generate automatically from the name.',
	'ACP_BLOG_CATEGORY_DESCRIPTION'		=> 'Description',
	'ACP_BLOG_CATEGORY_ORDER'			=> 'Display order',
	'ACP_BLOG_CATEGORY_ORDER_EXPLAIN'	=> 'Lower numbers appear first. Use 0 to append to the end.',
	'ACP_BLOG_NO_CATEGORIES'			=> 'No categories have been created yet.',
	'ACP_BLOG_CATEGORY_ADDED'			=> 'The blog category has been created.',
	'ACP_BLOG_CATEGORY_UPDATED'			=> 'The blog category has been updated.',
	'ACP_BLOG_CATEGORY_DELETED'			=> 'The blog category has been deleted.',
	'ACP_BLOG_CONFIRM_DELETE_CATEGORY'	=> 'Are you sure you want to delete the category “%s”? Posts in this category will become uncategorized.',

	'ACP_BLOG_COMMENTS_EXPLAIN'			=> 'Review, approve, reject, or delete user comments submitted on blog posts.',
	'ACP_BLOG_COMMENT_AUTHOR'			=> 'Author',
	'ACP_BLOG_COMMENT_CONTENT'			=> 'Comment',
	'ACP_BLOG_COMMENT_POST'				=> 'Post',
	'ACP_BLOG_STATUS_PENDING'			=> 'Pending',
	'ACP_BLOG_STATUS_REPORTED'			=> 'Reported',
	'ACP_BLOG_STATUS_APPROVED'			=> 'Approved',
	'ACP_BLOG_STATUS_REJECTED'			=> 'Rejected',
	'ACP_BLOG_STATUS_ALL'				=> 'All',
	'ACP_BLOG_APPROVE'					=> 'Approve',
	'ACP_BLOG_REJECT'					=> 'Reject',
	'ACP_BLOG_DISMISS_REPORT'			=> 'Dismiss report',
	'ACP_BLOG_COMMENT_REPORTED_ALERT'	=> 'Reported comment',
	'ACP_BLOG_NO_COMMENTS'				=> 'No comments match the selected filter.',
	'ACP_BLOG_COMMENT_APPROVED'			=> 'The comment has been approved.',
	'ACP_BLOG_COMMENT_REJECTED'			=> 'The comment has been rejected.',
	'ACP_BLOG_COMMENT_REPORT_DISMISSED'	=> 'The report has been dismissed.',
	'ACP_BLOG_COMMENT_DELETED'			=> 'The comment has been deleted.',
	'ACP_BLOG_ERROR_COMMENT_NOT_FOUND'	=> 'The requested comment could not be found.',
	'ACP_BLOG_CONFIRM_DELETE_COMMENT'	=> 'Are you sure you want to delete this comment? This action cannot be undone.',
]);
