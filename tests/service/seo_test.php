<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\service;

use vinny\blog\entity\post;
use vinny\blog\service\seo;

class seo_test extends \phpbb_test_case
{
	/** @var seo */
	protected $seo;

	protected function setUp(): void
	{
		parent::setUp();
		$this->seo = new seo();
	}

	public function reading_time_data()
	{
		return [
			'empty content'		=> ['', 1],
			'short content'		=> ['<p>Hello phpBB blog world.</p>', 1],
			'medium content'	=> ['<p>' . str_repeat('word ', 350) . '</p>', 2],
			'long content'		=> ['<div>' . str_repeat('article ', 610) . '</div>', 4],
		];
	}

	/**
	* @dataProvider reading_time_data
	*/
	public function test_estimate_reading_time($html, $expected)
	{
		$this->assertSame($expected, $this->seo->estimate_reading_time($html));
	}

	public function test_build_post_meta()
	{
		$post = $this->getMockBuilder(post::class)
			->disableOriginalConstructor()
			->onlyMethods(['get_title', 'get_meta_title', 'get_meta_description', 'get_display_excerpt', 'get_published_time', 'get_created_time', 'get_updated_time'])
			->getMock();

		$post->method('get_title')->willReturn('Test Article');
		$post->method('get_meta_title')->willReturn('Custom SEO Title');
		$post->method('get_meta_description')->willReturn('Custom SEO description.');
		$post->method('get_published_time')->willReturn(1700000000);
		$post->method('get_created_time')->willReturn(1700000000);
		$post->method('get_updated_time')->willReturn(1700003600);

		$meta = $this->seo->build_post_meta(
			$post,
			'https://example.com/blog/test-article',
			'Vinny',
			'Example Board',
			'Announcements'
		);

		$this->assertSame('Custom SEO Title', $meta['META_TITLE']);
		$this->assertSame('Custom SEO description.', $meta['META_DESCRIPTION']);
		$this->assertSame('article', $meta['OG_TYPE']);
		$this->assertSame('https://example.com/blog/test-article', $meta['CANONICAL_URL']);

		$schema = json_decode($meta['SCHEMA_JSON_LD'], true);
		$this->assertIsArray($schema);
		$this->assertSame('Article', $schema['@type']);
		$this->assertSame('Test Article', $schema['headline']);
		$this->assertSame('Vinny', $schema['author']['name']);
		$this->assertSame('Announcements', $schema['articleSection']);
	}

	public function test_build_index_meta()
	{
		$meta = $this->seo->build_index_meta(
			'Blog',
			'Board updates',
			'https://example.com/blog',
			'Example Board'
		);

		$this->assertSame('website', $meta['OG_TYPE']);
		$this->assertSame('Blog', $meta['OG_TITLE']);
		$this->assertSame('', $meta['SCHEMA_JSON_LD']);
	}
}
