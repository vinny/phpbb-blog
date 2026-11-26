<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\acp;

class blog_info
{
	public function module()
	{
		return [
			'filename'	=> '\vinny\blog\acp\blog_module',
			'title'		=> 'ACP_BLOG_TITLE',
			'modes'		=> [
				'settings'	=> [
					'title'	=> 'ACP_BLOG_SETTINGS',
					'auth'	=> 'ext_vinny/blog && acl_a_blog',
					'cat'	=> ['ACP_BLOG_TITLE'],
				],
				'posts'		=> [
					'title'	=> 'ACP_BLOG_POSTS',
					'auth'	=> 'ext_vinny/blog && acl_a_blog',
					'cat'	=> ['ACP_BLOG_TITLE'],
				],
				'categories'	=> [
					'title'	=> 'ACP_BLOG_CATEGORIES',
					'auth'	=> 'ext_vinny/blog && acl_a_blog',
					'cat'	=> ['ACP_BLOG_TITLE'],
				],
				'comments'		=> [
					'title'	=> 'ACP_BLOG_COMMENTS',
					'auth'	=> 'ext_vinny/blog && acl_a_blog',
					'cat'	=> ['ACP_BLOG_TITLE'],
				],
			],
		];
	}
}
