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

class blog_module
{
	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	/**
	* Main ACP module entry point.
	*
	* @param int $id
	* @param string $mode
	* @return void
	*/
	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var \vinny\blog\controller\acp $acp_controller */
		$acp_controller = $phpbb_container->get('vinny.blog.controller.acp');
		$acp_controller->set_page_url($this->u_action);

		/** @var \phpbb\language\language $language */
		$language = $phpbb_container->get('language');
		$language->add_lang('acp_blog', 'vinny/blog');

		switch ($mode)
		{
			case 'posts':
				$this->tpl_name = 'acp_blog_posts';
				$this->page_title = $language->lang('ACP_BLOG_POSTS');
				$acp_controller->manage_posts($id, $mode);
				break;

			case 'categories':
				$this->tpl_name = 'acp_blog_categories';
				$this->page_title = $language->lang('ACP_BLOG_CATEGORIES');
				$acp_controller->manage_categories($id, $mode);
				break;

			case 'comments':
				$this->tpl_name = 'acp_blog_comments';
				$this->page_title = $language->lang('ACP_BLOG_COMMENTS');
				$acp_controller->manage_comments($id, $mode);
				break;

			case 'settings':
			default:
				$this->tpl_name = 'acp_blog_settings';
				$this->page_title = $language->lang('ACP_BLOG_SETTINGS');
				$acp_controller->manage_settings();
				break;
		}
	}
}
