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
use vinny\blog\entity\tag;

class tag_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var tag */
	protected $tag;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(driver_interface::class)->getMock();
		$this->tag = new tag($this->db, 'phpbb_blog_tags');
	}

	public function test_defaults_and_accessors()
	{
		$this->assertSame(0, $this->tag->get_id());
		$this->assertSame('', $this->tag->get_name());
		$this->assertSame('', $this->tag->get_slug());
		$this->assertSame(0, $this->tag->get_post_count());

		$this->tag
			->set_name('  phpBB 3.3  ')
			->set_slug('  phpbb-3-3  ')
			->set_post_count(-3);

		$this->assertSame('phpBB 3.3', $this->tag->get_name());
		$this->assertSame('phpbb-3-3', $this->tag->get_slug());
		$this->assertSame(0, $this->tag->get_post_count());

		$this->tag->set_post_count(5);
		$this->assertSame(5, $this->tag->get_post_count());
	}

	public function test_import_load_and_insert()
	{
		$row = [
			'tag_id'		=> 3,
			'tag_name'		=> 'Releases',
			'tag_slug'		=> 'releases',
			'post_count'	=> 4,
		];

		$this->assertSame($this->tag, $this->tag->import($row));
		$this->assertSame(3, $this->tag->get_id());

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->expects($this->exactly(4))
			->method('sql_fetchrow')
			->willReturnOnConsecutiveCalls($row, false, $row, false);
		$this->db->expects($this->exactly(4))->method('sql_freeresult');
		$this->db->expects($this->once())->method('sql_nextid')->willReturn(11);

		$this->assertSame($this->tag, $this->tag->load(3));
		$this->assertNull($this->tag->load(999));
		$this->assertSame($this->tag, $this->tag->load_by_slug('releases'));
		$this->assertNull($this->tag->load_by_slug('missing'));

		$this->assertSame($this->tag, $this->tag->insert());
		$this->assertSame(11, $this->tag->get_id());
	}
}
