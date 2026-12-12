<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\functional;

/**
* @group functional
*/
class blog_test extends \phpbb_functional_test_case
{
	protected static function setup_extensions()
	{
		return ['vinny/blog'];
	}

	public function test_blog_index_page()
	{
		$this->add_lang_ext('vinny/blog', 'common');

		$crawler = self::request('GET', 'app.php/blog');
		$this->assertStringContainsString($this->lang('BLOG_NO_POSTS'), $crawler->filter('#page-body')->text());
	}

	public function test_acp_blog_settings_page()
	{
		$this->login();
		$this->admin_login();
		$this->add_lang_ext('vinny/blog', ['info_acp_blog', 'acp_blog']);

		$crawler = self::request('GET', 'adm/index.php?i=-vinny-blog-acp-blog_module&mode=settings&sid=' . $this->sid);
		$this->assertStringContainsString($this->lang('ACP_BLOG_SETTINGS'), $crawler->filter('#main h1')->text());
	}
}
