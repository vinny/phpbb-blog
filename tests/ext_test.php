<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests;

use phpbb\config\config;
use phpbb\db\migrator;
use phpbb\finder;
use phpbb\notification\manager as notification_manager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\ext;

class ext_test extends \phpbb_test_case
{
	protected function create_ext(config $config, $notification_manager = null)
	{
		$container = $this->getMockBuilder(ContainerInterface::class)->getMock();
		$container->method('get')->willReturnCallback(function ($service) use ($config, $notification_manager) {
			if ($service === 'config')
			{
				return $config;
			}
			if ($service === 'notification_manager')
			{
				return $notification_manager;
			}

			return null;
		});

		$finder = $this->getMockBuilder(finder::class)->disableOriginalConstructor()->getMock();
		$migrator = $this->getMockBuilder(migrator::class)->disableOriginalConstructor()->getMock();

		return new ext($container, $finder, $migrator, 'vinny/blog', '');
	}

	public function test_is_enableable()
	{
		$ext_valid = $this->create_ext(new config(['version' => '3.3.17']));
		$this->assertTrue($ext_valid->is_enableable());

		$ext_old = $this->create_ext(new config(['version' => '3.2.11']));
		$this->assertFalse($ext_old->is_enableable());
	}

	public function test_notification_lifecycle_steps()
	{
		$manager = $this->getMockBuilder(notification_manager::class)->disableOriginalConstructor()->getMock();
		$manager->expects($this->once())->method('enable_notifications')->with('vinny.blog.notification.type.blog_comment');
		$manager->expects($this->once())->method('disable_notifications')->with('vinny.blog.notification.type.blog_comment');
		$manager->expects($this->once())->method('purge_notifications')->with('vinny.blog.notification.type.blog_comment');

		$ext = $this->create_ext(new config(['version' => '3.3.17']), $manager);

		$this->assertSame('notification', $ext->enable_step(false));
		$this->assertSame('notification', $ext->disable_step(false));
		$this->assertSame('notification', $ext->purge_step(false));
	}
}
