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
	'ACP_BLOG_TITLE'				=> 'Blog',
	'ACP_BLOG_SETTINGS'				=> 'Settings',
	'ACP_BLOG_POSTS'				=> 'Manage posts',
	'ACP_BLOG_CATEGORIES'			=> 'Manage categories',

	'LOG_ACP_BLOG_SETTINGS'			=> '<strong>Updated blog settings</strong>',
	'LOG_ACP_BLOG_POST_ADDED'		=> '<strong>Added blog post</strong><br />» %s',
	'LOG_ACP_BLOG_POST_UPDATED'		=> '<strong>Updated blog post</strong><br />» %s',
	'LOG_ACP_BLOG_POST_DELETED'		=> '<strong>Deleted blog post</strong><br />» %s',
	'LOG_ACP_BLOG_CATEGORY_ADDED'	=> '<strong>Added blog category</strong><br />» %s',
	'LOG_ACP_BLOG_CATEGORY_UPDATED'	=> '<strong>Updated blog category</strong><br />» %s',
	'LOG_ACP_BLOG_CATEGORY_DELETED'	=> '<strong>Deleted blog category</strong><br />» %s',
]);
