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
	'ACL_CAT_BLOG'					=> 'Blog',

	'ACL_U_BLOG_VIEW'				=> 'Can view blog',
	'ACL_U_BLOG_SEARCH'				=> 'Can search blog posts',
	'ACL_U_BLOG_COMMENT'			=> 'Can comment on blog posts',
	'ACL_U_BLOG_COMMENT_NOAPPROVE'	=> 'Can comment on blog posts without approval',
	'ACL_M_BLOG_COMMENT'			=> 'Can moderate blog comments',
	'ACL_A_BLOG'					=> 'Can manage blog settings and posts',
]);
