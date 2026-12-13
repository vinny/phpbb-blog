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

use phpbb\cache\driver\driver_interface as cache_interface;
use phpbb\db\driver\driver_interface as db_interface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\tag as tag_entity;
use vinny\blog\ext;
use vinny\blog\operator\tag as tag_operator;

class tag_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $container;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $cache;

	/** @var tag_operator */
	protected $operator;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(db_interface::class)->getMock();
		$this->cache = $this->getMockBuilder(cache_interface::class)->getMock();
		$this->container = $this->getMockBuilder(ContainerInterface::class)->getMock();

		$db = $this->db;
		$this->container->method('get')->with('vinny.blog.entity.tag')->willReturnCallback(function () use ($db) {
			return new tag_entity($db, 'phpbb_blog_tags');
		});

		$this->operator = new tag_operator(
			$this->container,
			$this->db,
			$this->cache,
			'phpbb_blog_tags',
			'phpbb_blog_post_tags',
			'phpbb_blog_posts'
		);
	}

	public function test_get_tags_and_for_posts()
	{
		$row = ['tag_id' => 1, 'tag_name' => 'phpBB', 'tag_slug' => 'phpbb', 'post_count' => 2];

		$this->cache->method('get')->with(ext::CACHE_KEY_TAGS)->willReturn(false);
		$this->cache->expects($this->once())->method('put')->with(ext::CACHE_KEY_TAGS, [1 => $row]);

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_in_set')->willReturn('pt.post_id IN (5)');
		$this->db->expects($this->exactly(4))
			->method('sql_fetchrow')
			->willReturnOnConsecutiveCalls(
				$row,
				false,
				['post_id' => 5, 'tag_id' => 1, 'tag_name' => 'phpBB', 'tag_slug' => 'phpbb', 'post_count' => 2],
				false
			);

		$tags = $this->operator->get_tags();
		$this->assertCount(1, $tags);
		$this->assertSame('phpBB', $tags[1]->get_name());

		$this->assertSame([], $this->operator->get_tags_for_posts([]));
		$post_tags = $this->operator->get_tags_for_post(5);
		$this->assertCount(1, $post_tags);
		$this->assertSame('phpbb', $post_tags[0]->get_slug());
	}

	public function test_set_and_delete_post_tags()
	{
		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('sql_in_set')->willReturn('pt.tag_id IN (1, 3)');
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->method('sql_nextid')->willReturn(3);
		$this->db->expects($this->once())->method('sql_multi_insert');
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			['tag_id' => 1],
			false,
			false,
			['tag_id' => 3, 'total' => 1],
			false,
			['tag_id' => 3],
			false,
			false
		);

		$this->cache->expects($this->exactly(2))->method('destroy')->with(ext::CACHE_KEY_TAGS);

		$this->operator->set_post_tags(0, 'ignored');
		$this->operator->set_post_tags(10, 'Release,  ');
		$this->operator->delete_tags_for_post(10);
		$this->operator->sync_tag_counts([]);
	}

	public function test_get_related_post_ids()
	{
		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_in_set')->willReturn('post_id NOT IN (1, 2)');
		$this->db->expects($this->exactly(4))
			->method('sql_fetchrow')
			->willReturnOnConsecutiveCalls(
				['post_id' => 2, 'shared_tags' => 2],
				false,
				['post_id' => 5],
				false
			);

		$ids = $this->operator->get_related_post_ids(1, 3, 4);
		$this->assertSame([2, 5], $ids);
	}
}
