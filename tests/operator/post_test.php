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
use phpbb\config\config;
use phpbb\db\driver\driver_interface as db_interface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\post as post_entity;
use vinny\blog\ext;
use vinny\blog\operator\post as post_operator;

class post_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $container;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $cache;

	/** @var post_operator */
	protected $operator;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(db_interface::class)->getMock();
		$this->cache = $this->getMockBuilder(cache_interface::class)->getMock();
		$this->container = $this->getMockBuilder(ContainerInterface::class)->getMock();

		$db = $this->db;
		$this->container->method('get')->with('vinny.blog.entity.post')->willReturnCallback(function () use ($db) {
			return new post_entity($db, new config([]), 'phpbb_blog_posts');
		});

		$this->operator = new post_operator(
			$this->container,
			$this->db,
			$this->cache,
			'phpbb_blog_posts',
			'phpbb_blog_categories',
			'phpbb_blog_post_tags'
		);
	}

	public function test_get_posts_count_and_by_ids()
	{
		$row1 = ['post_id' => 10, 'post_title' => 'First', 'post_slug' => 'first'];
		$row2 = ['post_id' => 20, 'post_title' => 'Second', 'post_slug' => 'second'];

		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_in_set')->willReturn('post_id IN (20, 10)');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('get_any_char')->willReturn('%');
		$this->db->method('sql_like_expression')->willReturn("LIKE '%blog%'");
		$this->db->method('sql_fetchfield')->with('total')->willReturn(2);
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			$row1,
			false,
			$row1,
			$row2,
			false,
			$row1,
			$row2
		);

		$filters = [
			'published_only'	=> true,
			'category_id'		=> 1,
			'tag_id'			=> 2,
			'year'				=> 2026,
			'month'				=> 12,
			'day'				=> 11,
			'search'			=> 'Blog',
		];

		$posts = $this->operator->get_posts($filters, 10, 0);
		$this->assertCount(1, $posts);
		$this->assertSame('First', $posts[0]->get_title());

		$this->assertSame(2, $this->operator->count_posts(['status' => ext::POST_STATUS_DRAFT, 'year' => 2026, 'month' => 12]));
		$this->assertSame(2, $this->operator->count_posts(['year' => 2026]));

		$this->assertSame([], $this->operator->get_posts_by_ids([]));
		$ordered = $this->operator->get_posts_by_ids([20, 10]);
		$this->assertCount(2, $ordered);
		$this->assertSame(20, $ordered[0]->get_id());
		$this->assertSame(10, $ordered[1]->get_id());

		$this->assertSame(10, $this->operator->get_post(10)->get_id());
		$this->assertSame(20, $this->operator->get_post_by_slug('second')->get_id());
	}

	public function test_archive_days_adjacent_and_recent_posts()
	{
		$ts1 = gmmktime(10, 0, 0, 11, 5, 2026);
		$ts2 = gmmktime(15, 0, 0, 11, 5, 2026);

		$this->cache->method('get')->willReturn(false);
		$this->cache->expects($this->exactly(2))->method('put');

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			['post_published' => $ts1],
			['post_published' => $ts2],
			false,
			['post_published' => $ts1],
			['post_published' => $ts2],
			false,
			['post_id' => 1, 'post_title' => 'Prev', 'post_slug' => 'prev'],
			['post_id' => 3, 'post_title' => 'Next', 'post_slug' => 'next'],
			['post_id' => 5, 'post_title' => 'Recent', 'post_slug' => 'recent'],
			false
		);

		$archive = $this->operator->get_archive_months();
		$this->assertCount(1, $archive);
		$this->assertSame(2026, $archive[0]['year']);
		$this->assertSame(11, $archive[0]['month']);
		$this->assertSame(2, $archive[0]['count']);

		$days = $this->operator->get_published_days_in_month(2026, 11);
		$this->assertSame([5 => 2], $days);

		$current = new post_entity($this->db, new config([]), 'phpbb_blog_posts');
		$current->import(['post_id' => 2, 'post_published' => $ts1]);
		$adjacent = $this->operator->get_adjacent_posts($current);
		$this->assertSame(1, $adjacent['prev']->get_id());
		$this->assertSame(3, $adjacent['next']->get_id());

		$recent = $this->operator->get_recent_posts(5);
		$this->assertCount(1, $recent);
		$this->assertSame('Recent', $recent[0]->get_title());
	}

	public function test_add_save_delete_and_unique_slug()
	{
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_nextid')->willReturn(12);
		$this->db->method('sql_fetchfield')->willReturn(3);
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			['post_id' => 1],
			false,
			false,
			['post_id' => 12, 'category_id' => 2],
			false,
			false
		);

		$entity = new post_entity($this->db, new config([]), 'phpbb_blog_posts');
		$entity->set_title('Hello World')->set_category_id(1)->set_status(ext::POST_STATUS_PUBLISHED);

		$this->operator->add_post($entity);
		$this->assertSame('hello-world-2', $entity->get_slug());
		$this->assertSame(12, $entity->get_id());

		$entity->set_category_id(2);
		$this->operator->save_post($entity, 1);

		$this->assertTrue($this->operator->delete_post(12));
		$this->assertFalse($this->operator->delete_post(999));

		$this->assertSame('post', $this->operator->generate_unique_slug('   !!!   '));
	}
}
