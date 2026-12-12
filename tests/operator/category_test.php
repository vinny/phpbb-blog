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
use vinny\blog\entity\category as category_entity;
use vinny\blog\ext;
use vinny\blog\operator\category as category_operator;

class category_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $container;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $cache;

	/** @var category_operator */
	protected $operator;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(db_interface::class)->getMock();
		$this->cache = $this->getMockBuilder(cache_interface::class)->getMock();
		$this->container = $this->getMockBuilder(ContainerInterface::class)->getMock();

		$db = $this->db;
		$this->container->method('get')->with('vinny.blog.entity.category')->willReturnCallback(function () use ($db) {
			return new category_entity($db, 'phpbb_blog_categories');
		});

		$this->operator = new category_operator(
			$this->container,
			$this->db,
			$this->cache,
			'phpbb_blog_categories',
			'phpbb_blog_posts'
		);
	}

	public function test_get_categories_from_db_and_cache()
	{
		$row = [
			'category_id'			=> 1,
			'category_name'			=> 'General',
			'category_slug'			=> 'general',
			'category_description'	=> '',
			'category_order'		=> 1,
			'post_count'			=> 3,
		];

		$this->cache->expects($this->exactly(2))
			->method('get')
			->with(ext::CACHE_KEY_CATEGORIES)
			->willReturnOnConsecutiveCalls(false, [1 => $row]);
		$this->cache->expects($this->once())->method('put')->with(ext::CACHE_KEY_CATEGORIES, [1 => $row]);

		$this->db->expects($this->once())->method('sql_query')->willReturn('res');
		$this->db->expects($this->exactly(2))->method('sql_fetchrow')->willReturnOnConsecutiveCalls($row, false);
		$this->db->expects($this->once())->method('sql_freeresult');

		$from_db = $this->operator->get_categories(true);
		$this->assertCount(1, $from_db);
		$this->assertSame('General', $from_db[1]->get_name());

		$from_cache = $this->operator->get_categories(true);
		$this->assertCount(1, $from_cache);
		$this->assertSame('general', $from_cache[1]->get_slug());
	}

	public function test_get_category_and_by_slug()
	{
		$row = ['category_id' => 2, 'category_name' => 'News', 'category_slug' => 'news'];

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->expects($this->exactly(2))->method('sql_fetchrow')->willReturn($row);
		$this->db->expects($this->exactly(2))->method('sql_freeresult');

		$cat = $this->operator->get_category(2);
		$this->assertSame('News', $cat->get_name());

		$cat_slug = $this->operator->get_category_by_slug('news');
		$this->assertSame(2, $cat_slug->get_id());
	}

	public function test_add_save_delete_and_sync_category()
	{
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(['category_id' => 1], false, false);
		$this->db->method('sql_fetchfield')->willReturnOnConsecutiveCalls(4, 6);
		$this->db->method('sql_nextid')->willReturn(8);

		$this->cache->expects($this->exactly(4))->method('destroy')->with(ext::CACHE_KEY_CATEGORIES);

		$entity = new category_entity($this->db, 'phpbb_blog_categories');
		$entity->set_name('Guides');

		$this->operator->add_category($entity);
		$this->assertSame('guides-2', $entity->get_slug());
		$this->assertSame(5, $entity->get_order());
		$this->assertSame(8, $entity->get_id());

		$this->operator->save_category($entity);
		$this->operator->delete_category(8);
		$this->operator->sync_post_count(0);
		$this->operator->sync_post_count(2);
	}

	public function test_generate_unique_slug_fallback()
	{
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_fetchrow')->willReturn(false);

		$this->assertSame('category', $this->operator->generate_unique_slug('   !!!   '));
	}
}
