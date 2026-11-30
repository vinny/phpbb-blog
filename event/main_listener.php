<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\event;

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\event\data;
use phpbb\language\language;
use phpbb\template\template;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
* Blog event listener
*/
class main_listener implements EventSubscriberInterface
{
	/** @var auth */
	protected $auth;

	/** @var config */
	protected $config;

	/** @var helper */
	protected $helper;

	/** @var language */
	protected $language;

	/** @var template */
	protected $template;

	/** @var string */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param auth $auth
	* @param config $config
	* @param helper $helper
	* @param language $language
	* @param template $template
	* @param string $php_ext
	*/
	public function __construct(
		auth $auth,
		config $config,
		helper $helper,
		language $language,
		template $template,
		$php_ext
	)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->php_ext = $php_ext;
	}

	/**
	* {@inheritdoc}
	*/
	public static function getSubscribedEvents()
	{
		return [
			'core.user_setup'						=> 'load_language_on_setup',
			'core.page_header'						=> 'add_page_header_link',
			'core.permissions'						=> 'add_permissions',
			'core.viewonline_overwrite_location'	=> 'add_viewonline_location',
		];
	}

	/**
	* Load common language file on user setup.
	*
	* @param data $event
	* @return void
	*/
	public function load_language_on_setup(data $event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = [
			'ext_name'	=> 'vinny/blog',
			'lang_set'	=> 'common',
		];
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	* Add Blog link to the board navigation header.
	*
	* @return void
	*/
	public function add_page_header_link()
	{
		$can_view = !empty($this->config['vinny_blog_enabled']) && $this->auth->acl_get('u_blog_view');

		$this->template->assign_vars([
			'S_VINNY_BLOG_LINK'		=> $can_view,
			'VINNY_BLOG_NAV_TITLE'	=> $this->config['vinny_blog_title'] ?: $this->language->lang('BLOG'),
			'U_VINNY_BLOG'			=> $can_view ? $this->helper->route('vinny_blog_index') : '',
		]);
	}

	/**
	* Register blog permissions in phpBB ACP permissions UI.
	*
	* @param data $event
	* @return void
	*/
	public function add_permissions(data $event)
	{
		$categories = $event['categories'];
		$categories['blog'] = 'ACL_CAT_BLOG';
		$event['categories'] = $categories;

		$permissions = $event['permissions'];

		$permissions['u_blog_view'] = ['lang' => 'ACL_U_BLOG_VIEW', 'cat' => 'blog'];
		$permissions['u_blog_search'] = ['lang' => 'ACL_U_BLOG_SEARCH', 'cat' => 'blog'];
		$permissions['u_blog_comment'] = ['lang' => 'ACL_U_BLOG_COMMENT', 'cat' => 'blog'];
		$permissions['u_blog_comment_noapprove'] = ['lang' => 'ACL_U_BLOG_COMMENT_NOAPPROVE', 'cat' => 'blog'];
		$permissions['m_blog_comment'] = ['lang' => 'ACL_M_BLOG_COMMENT', 'cat' => 'blog'];
		$permissions['a_blog'] = ['lang' => 'ACL_A_BLOG', 'cat' => 'blog'];

		$event['permissions'] = $permissions;
	}

	/**
	* Show blog location in Who is Online.
	*
	* @param data $event
	* @return void
	*/
	public function add_viewonline_location(data $event)
	{
		if ($event['on_page'][1] === 'app' && strrpos($event['row']['session_page'], 'app.' . $this->php_ext . '/blog') === 0)
		{
			$event['location'] = $this->language->lang('BLOG_VIEWONLINE');
			$event['location_url'] = $this->helper->route('vinny_blog_index');
		}
	}
}
