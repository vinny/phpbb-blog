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

use phpbb\db\driver\driver_interface;
use vinny\blog\entity\category;

class category_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var category */
	protected $category;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(driver_interface::class)->getMock();
		$this->category = new category($this->db, 'phpbb_blog_categories');
	}

	public function test_defaults_and_accessors()
	{
		$this->assertSame(0, $this->category->get_id());
		$this->assertSame('', $this->category->get_name());
		$this->assertSame('', $this->category->get_slug());
		$this->assertSame('', $this->category->get_description());
		$this->assertSame(0, $this->category->get_order());
		$this->assertSame(0, $this->category->get_post_count());

		$this->category
			->set_name('  Announcements  ')
			->set_slug('  announcements  ')
			->set_description('  Board news  ')
			->set_order(-5)
			->set_post_count(-2);

		$this->assertSame('Announcements', $this->category->get_name());
		$this->assertSame('announcements', $this->category->get_slug());
		$this->assertSame('Board news', $this->category->get_description());
		$this->assertSame(0, $this->category->get_order());
		$this->assertSame(0, $this->category->get_post_count());

		$this->category->set_order(3)->set_post_count(12);
		$this->assertSame([
			'category_id'			=> 0,
			'category_name'			=> 'Announcements',
			'category_slug'			=> 'announcements',
			'category_description'	=> 'Board news',
			'category_order'		=> 3,
			'post_count'			=> 12,
		], $this->category->to_array());
	}

	public function test_import_and_load()
	{
		$row = [
			'category_id'			=> 4,
			'category_name'			=> 'Guides',
			'category_slug'			=> 'guides',
			'category_description'	=> 'How-to articles',
			'category_order'		=> 2,
			'post_count'			=> 7,
		];

		$this->assertSame($this->category, $this->category->import($row));
		$this->assertSame(4, $this->category->get_id());
		$this->assertSame('Guides', $this->category->get_name());

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->expects($this->exactly(4))
			->method('sql_fetchrow')
			->willReturnOnConsecutiveCalls($row, false, $row, false);
		$this->db->expects($this->exactly(4))->method('sql_freeresult');

		$this->assertSame($this->category, $this->category->load(4));
		$this->assertNull($this->category->load(999));
		$this->assertSame($this->category, $this->category->load_by_slug('guides'));
		$this->assertNull($this->category->load_by_slug('missing'));
	}

	public function test_insert_and_save()
	{
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->expects($this->exactly(2))->method('sql_query');
		$this->db->expects($this->once())->method('sql_nextid')->willReturn(9);

		$this->category
			->set_name('Updates')
			->set_slug('updates')
			->set_description('Release notes')
			->set_order(1)
			->set_post_count(0);

		$this->assertSame($this->category, $this->category->insert());
		$this->assertSame(9, $this->category->get_id());

		$this->assertSame($this->category, $this->category->save());
	}
}
