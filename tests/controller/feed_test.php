<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\controller;

use phpbb\auth\auth;
use phpbb\cache\driver\driver_interface as cache_interface;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\exception\http_exception;
use phpbb\language\language;
use phpbb\user_loader;
use vinny\blog\controller\feed;
use vinny\blog\entity\category;
use vinny\blog\entity\post;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\post as post_operator;

class feed_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $auth;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $cache;

	/** @var config */
	protected $config;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $helper;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $language;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $user_loader;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $post_operator;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $category_operator;

	/** @var mixed */
	protected $orig_config;

	/** @var mixed */
	protected $orig_user;

	protected function setUp(): void
	{
		parent::setUp();

		$this->orig_config = isset($GLOBALS['config']) ? $GLOBALS['config'] : null;
		$this->orig_user = isset($GLOBALS['user']) ? $GLOBALS['user'] : null;
		$GLOBALS['config'] = new config([
			'force_server_vars'	=> true,
			'server_protocol'	=> 'https://',
			'server_name'		=> 'example.com',
			'server_port'		=> 443,
			'script_path'		=> '',
		]);
		$GLOBALS['user'] = (object) [
			'host'	=> 'example.com',
			'page'	=> ['root_script_path' => '/'],
		];

		$this->auth = $this->getMockBuilder(auth::class)->disableOriginalConstructor()->getMock();
		$this->cache = $this->getMockBuilder(cache_interface::class)->getMock();
		$this->config = new config([
			'vinny_blog_enabled'		=> 1,
			'vinny_blog_feeds_enabled'	=> 1,
			'vinny_blog_title'			=> 'Example Blog',
			'vinny_blog_description'	=> 'Latest news',
			'sitename'					=> 'Example Board',
		]);
		$this->helper = $this->getMockBuilder(helper::class)->disableOriginalConstructor()->getMock();
		$this->language = $this->getMockBuilder(language::class)->disableOriginalConstructor()->getMock();
		$this->user_loader = $this->getMockBuilder(user_loader::class)->disableOriginalConstructor()->getMock();
		$this->post_operator = $this->getMockBuilder(post_operator::class)->disableOriginalConstructor()->getMock();
		$this->category_operator = $this->getMockBuilder(category_operator::class)->disableOriginalConstructor()->getMock();
	}

	protected function tearDown(): void
	{
		$GLOBALS['config'] = $this->orig_config;
		$GLOBALS['user'] = $this->orig_user;
		parent::tearDown();
	}

	protected function create_controller()
	{
		return new feed(
			$this->auth,
			$this->cache,
			$this->config,
			$this->helper,
			$this->language,
			$this->user_loader,
			$this->post_operator,
			$this->category_operator
		);
	}

	public function test_rss_and_atom_generation()
	{
		$this->auth->method('acl_get')->with('u_blog_view')->willReturn(true);
		$this->cache->method('get')->willReturn(false);
		$this->cache->expects($this->exactly(2))->method('put');

		$post = $this->getMockBuilder(post::class)->disableOriginalConstructor()->getMock();
		$post->method('get_author_id')->willReturn(2);
		$post->method('get_category_id')->willReturn(1);
		$post->method('get_title')->willReturn('Hello & Welcome');
		$post->method('get_slug')->willReturn('hello-welcome');
		$post->method('get_display_excerpt')->willReturn('Summary <text>');
		$post->method('get_published_time')->willReturn(1700000000);
		$post->method('get_updated_time')->willReturn(1700003600);

		$category = $this->getMockBuilder(category::class)->disableOriginalConstructor()->getMock();
		$category->method('get_name')->willReturn('News');

		$this->post_operator->method('get_posts')->willReturn([$post]);
		$this->category_operator->method('get_categories')->willReturn([1 => $category]);
		$this->user_loader->method('get_username')->willReturn('Vinny');
		$this->helper->method('route')->willReturnCallback(function ($route) {
			if ($route === 'vinny_blog_index')
			{
				return './app.php/blog';
			}
			if ($route === 'vinny_blog_feed_rss')
			{
				return 'https://example.com/app.php/blog/feed';
			}

			return './app.php/blog/hello-welcome';
		});

		$controller = $this->create_controller();

		$rss = $controller->rss();
		$this->assertSame(200, $rss->getStatusCode());
		$this->assertStringContainsString('application/rss+xml', $rss->headers->get('Content-Type'));
		$this->assertStringContainsString('<title>Hello &amp; Welcome</title>', $rss->getContent());
		$this->assertStringContainsString('<category>News</category>', $rss->getContent());

		$atom = $controller->atom();
		$this->assertSame(200, $atom->getStatusCode());
		$this->assertStringContainsString('application/atom+xml', $atom->headers->get('Content-Type'));
		$this->assertStringContainsString('<feed xmlns="http://www.w3.org/2005/Atom">', $atom->getContent());
		$this->assertStringContainsString('<name>Vinny</name>', $atom->getContent());
	}

	public function test_access_checks_throw_http_exceptions()
	{
		$controller = $this->create_controller();

		$this->config['vinny_blog_enabled'] = 0;
		try
		{
			$controller->rss();
			$this->fail('Expected 404 when blog disabled');
		}
		catch (http_exception $e)
		{
			$this->assertSame(404, $e->getStatusCode());
		}

		$this->config['vinny_blog_enabled'] = 1;
		$this->config['vinny_blog_feeds_enabled'] = 0;
		try
		{
			$controller->atom();
			$this->fail('Expected 404 when feeds disabled');
		}
		catch (http_exception $e)
		{
			$this->assertSame(404, $e->getStatusCode());
		}

		$this->config['vinny_blog_feeds_enabled'] = 1;
		$this->auth->method('acl_get')->with('u_blog_view')->willReturn(false);
		try
		{
			$controller->rss();
			$this->fail('Expected 403 without permission');
		}
		catch (http_exception $e)
		{
			$this->assertSame(403, $e->getStatusCode());
		}
	}
}
