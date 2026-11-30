<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\operator;

use vinny\blog\operator\post;

class post_slugify_test extends \phpbb_test_case
{
	public function slugify_data()
	{
		return [
			'simple title'		=> ['Hello World', 'hello-world'],
			'extra punctuation'	=> ['phpBB 3.3: Blog & News!', 'phpbb-3-3-blog-news'],
			'leading trailing'	=> ['  ---Test Slug---  ', 'test-slug'],
			'empty string'		=> ['   ', ''],
		];
	}

	/**
	* @dataProvider slugify_data
	*/
	public function test_slugify($input, $expected)
	{
		$this->assertSame($expected, post::slugify($input));
	}
}
