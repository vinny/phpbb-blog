<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\event;

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\event\data;
use phpbb\language\language;
use phpbb\template\template;
use phpbb\user;
use phpbb\user_loader;
use vinny\blog\entity\category;
use vinny\blog\entity\post;
use vinny\blog\event\main_listener;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\post as post_operator;
use vinny\blog\operator\subscription as subscription_operator;

class main_listener_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $auth;

	/** @var config */
	protected $config;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $helper;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $language;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $template;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $user;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $user_loader;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $post_operator;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $category_operator;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $subscription_operator;

	/** @var main_listener */
	protected $listener;

	protected function setUp(): void
	{
		parent::setUp();

		$this->auth = $this->getMockBuilder(auth::class)->disableOriginalConstructor()->getMock();
		$this->config = new config([
			'vinny_blog_enabled'		=> 1,
			'vinny_blog_title'			=> 'Community Blog',
			'vinny_blog_index_block'	=> 1,
			'vinny_blog_index_count'	=> 3,
		]);
		$this->helper = $this->getMockBuilder(helper::class)->disableOriginalConstructor()->getMock();
		$this->language = $this->getMockBuilder(language::class)->disableOriginalConstructor()->getMock();
		$this->template = $this->getMockBuilder(template::class)->getMock();
		$this->user = $this->getMockBuilder(user::class)->disableOriginalConstructor()->getMock();
		$this->user_loader = $this->getMockBuilder(user_loader::class)->disableOriginalConstructor()->getMock();
		$this->post_operator = $this->getMockBuilder(post_operator::class)->disableOriginalConstructor()->getMock();
		$this->category_operator = $this->getMockBuilder(category_operator::class)->disableOriginalConstructor()->getMock();
		$this->subscription_operator = $this->getMockBuilder(subscription_operator::class)->disableOriginalConstructor()->getMock();

		$this->listener = new main_listener(
			$this->auth,
			$this->config,
			$this->helper,
			$this->language,
			$this->template,
			$this->user,
			$this->user_loader,
			$this->post_operator,
			$this->category_operator,
			$this->subscription_operator,
			'php'
		);
	}

	public function test_subscribed_events()
	{
		$events = main_listener::getSubscribedEvents();
		$this->assertArrayHasKey('core.user_setup', $events);
		$this->assertArrayHasKey('core.page_header', $events);
		$this->assertArrayHasKey('core.permissions', $events);
		$this->assertArrayHasKey('core.viewonline_overwrite_location', $events);
		$this->assertArrayHasKey('core.index_modify_page_title', $events);
		$this->assertArrayHasKey('core.delete_user_after', $events);
	}

	public function test_load_language_on_setup()
	{
		$event = new data(['lang_set_ext' => []]);
		$this->listener->load_language_on_setup($event);

		$this->assertCount(1, $event['lang_set_ext']);
		$this->assertSame('vinny/blog', $event['lang_set_ext'][0]['ext_name']);
		$this->assertSame('common', $event['lang_set_ext'][0]['lang_set']);
	}

	public function test_add_page_header_link()
	{
		$this->auth->method('acl_get')->with('u_blog_view')->willReturn(true);
		$this->helper->method('route')->with('vinny_blog_index')->willReturn('/blog');

		$this->template->expects($this->once())
			->method('assign_vars')
			->with([
				'S_VINNY_BLOG_LINK'		=> true,
				'VINNY_BLOG_NAV_TITLE'	=> 'Community Blog',
				'U_VINNY_BLOG'			=> '/blog',
			]);

		$this->listener->add_page_header_link();
	}

	public function test_add_permissions()
	{
		$event = new data([
			'categories'	=> [],
			'permissions'	=> [],
		]);

		$this->listener->add_permissions($event);

		$this->assertSame('ACL_CAT_BLOG', $event['categories']['blog']);
		$this->assertArrayHasKey('u_blog_view', $event['permissions']);
		$this->assertArrayHasKey('u_blog_search', $event['permissions']);
		$this->assertArrayHasKey('u_blog_comment', $event['permissions']);
		$this->assertArrayHasKey('u_blog_comment_noapprove', $event['permissions']);
		$this->assertArrayHasKey('m_blog_comment', $event['permissions']);
		$this->assertArrayHasKey('a_blog', $event['permissions']);
	}

	public function test_add_viewonline_location()
	{
		$this->language->method('lang')->with('BLOG_VIEWONLINE')->willReturn('Viewing blog');
		$this->helper->method('route')->with('vinny_blog_index')->willReturn('/blog');

		$event = new data([
			'on_page'		=> [1 => 'app'],
			'row'			=> ['session_page' => 'app.php/blog/post'],
			'location'		=> '',
			'location_url'	=> '',
		]);

		$this->listener->add_viewonline_location($event);

		$this->assertSame('Viewing blog', $event['location']);
		$this->assertSame('/blog', $event['location_url']);
	}

	public function test_display_index_latest_posts()
	{
		$this->auth->method('acl_get')->with('u_blog_view')->willReturn(true);

		$post = $this->getMockBuilder(post::class)->disableOriginalConstructor()->getMock();
		$post->method('get_author_id')->willReturn(2);
		$post->method('get_category_id')->willReturn(1);
		$post->method('get_title')->willReturn('Latest Post');
		$post->method('get_slug')->willReturn('latest-post');
		$post->method('get_display_excerpt')->willReturn('Excerpt text');
		$post->method('get_published_time')->willReturn(1700000000);
		$post->method('get_comment_count')->willReturn(4);
		$post->method('get_views')->willReturn(25);

		$category = $this->getMockBuilder(category::class)->disableOriginalConstructor()->getMock();
		$category->method('get_name')->willReturn('General');
		$category->method('get_slug')->willReturn('general');

		$this->post_operator->method('get_posts')->willReturn([$post]);
		$this->category_operator->method('get_categories')->willReturn([1 => $category]);
		$this->user_loader->expects($this->once())->method('load_users')->with([2]);
		$this->user_loader->method('get_username')->willReturn('Vinny');
		$this->user->method('format_date')->willReturn('12 Dec 2026');
		$this->helper->method('route')->willReturn('/blog/latest-post');

		$this->template->expects($this->once())->method('assign_block_vars');
		$this->template->expects($this->once())->method('assign_vars')->with(['S_VINNY_BLOG_INDEX_BLOCK' => true]);

		$this->listener->display_index_latest_posts();
	}

	public function test_delete_user_subscriptions()
	{
		$this->subscription_operator->expects($this->once())
			->method('delete_by_users')
			->with([5, 9]);

		$event = new data(['user_ids' => [5, 9]]);
		$this->listener->delete_user_subscriptions($event);
	}
}
