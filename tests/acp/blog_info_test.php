<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\acp;

use vinny\blog\acp\blog_info;

class blog_info_test extends \phpbb_test_case
{
	public function test_module_metadata()
	{
		$info = new blog_info();
		$module = $info->module();

		$this->assertSame('\vinny\blog\acp\blog_module', $module['filename']);
		$this->assertSame('ACP_BLOG_TITLE', $module['title']);
		$this->assertArrayHasKey('settings', $module['modes']);
		$this->assertArrayHasKey('posts', $module['modes']);
		$this->assertArrayHasKey('categories', $module['modes']);
		$this->assertArrayHasKey('comments', $module['modes']);
	}
}
