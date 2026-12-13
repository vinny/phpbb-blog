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
use phpbb\user;
use phpbb\user_loader;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\post as post_operator;
use vinny\blog\operator\subscription as subscription_operator;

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

	/** @var user */
	protected $user;

	/** @var user_loader */
	protected $user_loader;

	/** @var post_operator */
	protected $post_operator;

	/** @var category_operator */
	protected $category_operator;

	/** @var subscription_operator */
	protected $subscription_operator;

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
	* @param user $user
	* @param user_loader $user_loader
	* @param post_operator $post_operator
	* @param category_operator $category_operator
	* @param subscription_operator $subscription_operator
	* @param string $php_ext
	*/
	public function __construct(
		auth $auth,
		config $config,
		helper $helper,
		language $language,
		template $template,
		user $user,
		user_loader $user_loader,
		post_operator $post_operator,
		category_operator $category_operator,
		subscription_operator $subscription_operator,
		$php_ext
	)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
		$this->user_loader = $user_loader;
		$this->post_operator = $post_operator;
		$this->category_operator = $category_operator;
		$this->subscription_operator = $subscription_operator;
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
			'core.index_modify_page_title'			=> 'display_index_latest_posts',
			'core.delete_user_after'				=> 'delete_user_subscriptions',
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

	/**
	* Display latest blog posts block on the board index when enabled in ACP.
	*
	* @return void
	*/
	public function display_index_latest_posts()
	{
		if (empty($this->config['vinny_blog_enabled'])
			|| empty($this->config['vinny_blog_index_block'])
			|| !$this->auth->acl_get('u_blog_view'))
		{
			return;
		}

		$limit = isset($this->config['vinny_blog_index_count']) ? max(1, min(10, (int) $this->config['vinny_blog_index_count'])) : 3;
		$posts = $this->post_operator->get_posts(['published_only' => true], $limit, 0);

		if (empty($posts))
		{
			return;
		}

		$categories = $this->category_operator->get_categories();
		$author_ids = [];
		foreach ($posts as $post)
		{
			$author_ids[] = $post->get_author_id();
		}
		$this->user_loader->load_users(array_unique($author_ids));

		foreach ($posts as $post)
		{
			$cat = isset($categories[$post->get_category_id()]) ? $categories[$post->get_category_id()] : null;

			$this->template->assign_block_vars('vinny_blog_index_posts', [
				'TITLE'			=> $post->get_title(),
				'EXCERPT'		=> $post->get_display_excerpt(140),
				'AUTHOR_FULL'	=> $this->user_loader->get_username($post->get_author_id(), 'full'),
				'DATE'			=> $this->user->format_date($post->get_published_time() ?: $post->get_created_time()),
				'CATEGORY_NAME'	=> $cat ? $cat->get_name() : '',
				'U_CATEGORY'	=> $cat ? $this->helper->route('vinny_blog_category', ['slug' => $cat->get_slug()]) : '',
				'COMMENTS'		=> $post->get_comment_count(),
				'VIEWS'			=> $post->get_views(),
				'U_VIEW'		=> $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]),
			]);
		}

		$this->template->assign_vars(['S_VINNY_BLOG_INDEX_BLOCK' => true]);
	}

	/**
	* Remove blog post subscriptions when users are deleted.
	*
	* @param data $event
	* @return void
	*/
	public function delete_user_subscriptions(data $event)
	{
		if (!empty($event['user_ids']))
		{
			$this->subscription_operator->delete_by_users((array) $event['user_ids']);
		}
	}
}
