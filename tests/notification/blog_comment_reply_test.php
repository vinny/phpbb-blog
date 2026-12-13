<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\notification;

use phpbb\auth\auth;
use phpbb\controller\helper;
use phpbb\db\driver\driver_interface;
use phpbb\language\language;
use phpbb\user;
use phpbb\user_loader;
use vinny\blog\notification\type\blog_comment_reply;
use vinny\blog\operator\subscription as subscription_operator;

class blog_comment_reply_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $auth;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $language;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $helper;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $user_loader;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $subscription_operator;

	/** @var blog_comment_reply */
	protected $notification;

	protected function setUp(): void
	{
		parent::setUp();

		$db = $this->getMockBuilder(driver_interface::class)->getMock();
		$this->language = $this->getMockBuilder(language::class)->disableOriginalConstructor()->getMock();
		$user = $this->getMockBuilder(user::class)->disableOriginalConstructor()->getMock();
		$this->auth = $this->getMockBuilder(auth::class)->disableOriginalConstructor()->getMock();
		$this->helper = $this->getMockBuilder(helper::class)->disableOriginalConstructor()->getMock();
		$this->user_loader = $this->getMockBuilder(user_loader::class)->disableOriginalConstructor()->getMock();
		$this->subscription_operator = $this->getMockBuilder(subscription_operator::class)->disableOriginalConstructor()->getMock();

		$this->notification = new blog_comment_reply(
			$db,
			$this->language,
			$user,
			$this->auth,
			'./',
			'php',
			'phpbb_user_notifications'
		);
		$this->notification->set_helper($this->helper);
		$this->notification->set_user_loader($this->user_loader);
		$this->notification->set_subscription_operator($this->subscription_operator);
	}

	public function test_type_availability_and_item_ids()
	{
		$this->assertSame('vinny.blog.notification.type.blog_comment_reply', $this->notification->get_type());
		$this->assertSame(14, blog_comment_reply::get_item_id(['comment_id' => '14']));
		$this->assertSame(6, blog_comment_reply::get_item_parent_id(['post_id' => '6']));
		$this->assertFalse($this->notification->get_email_template());
		$this->assertSame([], $this->notification->get_email_template_variables());

		$this->auth->expects($this->once())->method('acl_get')->with('u_blog_view')->willReturn(true);
		$this->assertTrue($this->notification->is_available());
	}

	public function test_create_insert_array_title_url_and_avatar()
	{
		$this->notification->create_insert_array([
			'comment_id'	=> 14,
			'post_id'		=> 6,
			'post_title'	=> 'Release Notes',
			'post_slug'		=> 'release-notes',
			'author_id'		=> 3,
			'author_name'	=> 'Alice',
		]);
		$insert = $this->notification->get_insert_array();

		$this->assertSame(14, $insert['item_id']);
		$this->assertSame(6, $insert['item_parent_id']);
		$this->assertSame([3], $this->notification->users_to_query());

		$this->user_loader->method('get_username')->with(3, 'no_profile')->willReturn('Alice');
		$this->user_loader->method('get_avatar')->with(3, false, true)->willReturn('<img src="alice.png" />');
		$this->language->method('lang')->with('NOTIFICATION_BLOG_COMMENT_REPLY', 'Alice', 'Release Notes')->willReturn('Alice commented on “Release Notes”');
		$this->helper->method('route')->with('vinny_blog_post', ['slug' => 'release-notes'])->willReturn('/blog/release-notes');

		$this->assertSame('Alice commented on “Release Notes”', $this->notification->get_title());
		$this->assertSame('/blog/release-notes#comment-14', $this->notification->get_url());
		$this->assertSame('<img src="alice.png" />', $this->notification->get_avatar());
	}
}
