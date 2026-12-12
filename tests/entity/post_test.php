<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\tests\entity;

use phpbb\config\config;
use phpbb\db\driver\driver_interface;
use vinny\blog\entity\post;
use vinny\blog\ext;

class post_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var post */
	protected $post;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(driver_interface::class)->getMock();
		$config = new config([]);
		$this->post = new post($this->db, $config, 'phpbb_blog_posts');
	}

	public function test_defaults_and_accessors()
	{
		$this->assertSame(0, $this->post->get_id());
		$this->assertSame(0, $this->post->get_category_id());
		$this->assertSame(0, $this->post->get_author_id());
		$this->assertSame('', $this->post->get_title());
		$this->assertSame('', $this->post->get_slug());
		$this->assertSame('', $this->post->get_content_raw());
		$this->assertSame('', $this->post->get_excerpt());
		$this->assertSame('', $this->post->get_bbcode_uid());
		$this->assertSame('', $this->post->get_bbcode_bitfield());
		$this->assertSame(7, $this->post->get_bbcode_options());
		$this->assertSame(ext::POST_STATUS_DRAFT, $this->post->get_status());
		$this->assertFalse($this->post->is_published());
		$this->assertFalse($this->post->is_sticky());
		$this->assertTrue($this->post->are_comments_enabled());
		$this->assertFalse($this->post->are_comments_locked());
		$this->assertSame(0, $this->post->get_comment_count());
		$this->assertSame(0, $this->post->get_views());
		$this->assertSame('', $this->post->get_meta_title());
		$this->assertSame('', $this->post->get_meta_description());

		$this->post
			->set_category_id(3)
			->set_author_id(2)
			->set_title('  Hello Blog  ')
			->set_slug('  hello-blog  ')
			->set_excerpt('  Short summary  ')
			->set_status(ext::POST_STATUS_PUBLISHED)
			->set_sticky(true)
			->set_comments_enabled(false)
			->set_comments_locked(true)
			->set_comment_count(8)
			->set_views(120)
			->set_meta_title('  SEO Title  ')
			->set_meta_description('  SEO Description  ')
			->set_created_time(1700000000)
			->set_updated_time(1700001000)
			->set_published_time(1700002000);

		$this->assertSame(3, $this->post->get_category_id());
		$this->assertSame(2, $this->post->get_author_id());
		$this->assertSame('Hello Blog', $this->post->get_title());
		$this->assertSame('hello-blog', $this->post->get_slug());
		$this->assertSame('Short summary', $this->post->get_excerpt());
		$this->assertTrue($this->post->is_published());
		$this->assertTrue($this->post->is_sticky());
		$this->assertFalse($this->post->are_comments_enabled());
		$this->assertTrue($this->post->are_comments_locked());
		$this->assertSame(8, $this->post->get_comment_count());
		$this->assertSame(120, $this->post->get_views());
		$this->assertSame('SEO Title', $this->post->get_meta_title());
		$this->assertSame('SEO Description', $this->post->get_meta_description());
		$this->assertSame(1700000000, $this->post->get_created_time());
		$this->assertSame(1700001000, $this->post->get_updated_time());
		$this->assertSame(1700002000, $this->post->get_published_time());

		$this->post->set_status(99);
		$this->assertFalse($this->post->is_published());
	}

	public function test_get_display_excerpt()
	{
		$this->post->set_excerpt('Explicit excerpt');
		$this->assertSame('Explicit excerpt', $this->post->get_display_excerpt(20));

		$this->post->set_excerpt('');
		$this->assertSame('Plain text summary', $this->post->get_display_excerpt(50, '<p>Plain   <strong>text</strong> summary</p>'));

		$long = '<p>' . str_repeat('word ', 30) . '</p>';
		$excerpt = $this->post->get_display_excerpt(20, $long);
		$this->assertStringEndsWith('…', $excerpt);
	}

	public function test_import_load_insert_and_save()
	{
		$row = [
			'post_id'		=> 7,
			'post_title'	=> 'Release Post',
			'post_slug'		=> 'release-post',
			'post_status'	=> ext::POST_STATUS_PUBLISHED,
		];

		$this->assertSame($this->post, $this->post->import($row));
		$this->assertSame(7, $this->post->get_id());

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->expects($this->exactly(4))
			->method('sql_fetchrow')
			->willReturnOnConsecutiveCalls($row, false, $row, false);
		$this->db->expects($this->exactly(4))->method('sql_freeresult');
		$this->db->expects($this->once())->method('sql_nextid')->willReturn(21);

		$this->assertSame($this->post, $this->post->load(7));
		$this->assertNull($this->post->load(999));
		$this->assertSame($this->post, $this->post->load_by_slug('release-post'));
		$this->assertNull($this->post->load_by_slug('missing'));

		$this->assertSame($this->post, $this->post->insert());
		$this->assertSame(21, $this->post->get_id());

		$this->assertSame($this->post, $this->post->save());
	}
}
