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
	'BLOG'						=> 'Blog',
	'BLOG_ALL_CATEGORIES'		=> 'All categories',
	'BLOG_BACK_TO_INDEX'		=> 'Return to blog',
	'BLOG_CATEGORY_NOT_FOUND'	=> 'The requested category could not be found.',
	'BLOG_DISABLED'				=> 'The blog is currently disabled.',
	'BLOG_DRAFT_NOTICE'			=> 'This post is a draft and is only visible to administrators.',
	'BLOG_NO_PERMISSION'		=> 'You do not have permission to view the blog.',
	'BLOG_NO_POSTS'				=> 'There are no posts to display.',
	'BLOG_POST_NOT_FOUND'		=> 'The requested post could not be found.',
	'BLOG_POSTED_BY'			=> 'By %s',
	'BLOG_READ_MORE'			=> 'Read more',
	'BLOG_STICKY'				=> 'Featured',
	'BLOG_TOTAL_POSTS'			=> [
		0	=> '0 posts',
		1	=> '1 post',
		2	=> '%d posts',
	],
	'BLOG_UPDATED_ON'			=> 'Updated %s',
	'BLOG_VIEWONLINE'			=> 'Viewing blog',
]);
