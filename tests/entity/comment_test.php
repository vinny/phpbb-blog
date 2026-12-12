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
use vinny\blog\entity\comment;
use vinny\blog\ext;

class comment_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var comment */
	protected $comment;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(driver_interface::class)->getMock();
		$this->comment = new comment($this->db, 'phpbb_blog_comments');
	}

	public function test_defaults_and_accessors()
	{
		$this->assertSame(0, $this->comment->get_id());
		$this->assertSame(0, $this->comment->get_post_id());
		$this->assertSame(0, $this->comment->get_author_id());
		$this->assertSame('', $this->comment->get_author_name());
		$this->assertSame('', $this->comment->get_author_ip());
		$this->assertSame('', $this->comment->get_text_raw());
		$this->assertSame('', $this->comment->get_bbcode_uid());
		$this->assertSame('', $this->comment->get_bbcode_bitfield());
		$this->assertSame(7, $this->comment->get_bbcode_options());
		$this->assertTrue($this->comment->is_pending());
		$this->assertFalse($this->comment->is_approved());
		$this->assertFalse($this->comment->is_rejected());
		$this->assertFalse($this->comment->is_reported());

		$this->comment
			->set_post_id(10)
			->set_author_id(2)
			->set_author_name('  Vinny  ')
			->set_author_ip(' 127.0.0.1 ')
			->set_status(ext::COMMENT_STATUS_APPROVED)
			->set_created_time(1700000000)
			->set_updated_time(1700000100)
			->set_approved_by(3)
			->set_approved_time(1700000200)
			->set_reported(true)
			->set_report_reason('  ' . str_repeat('a', 300) . '  ')
			->set_reported_by(4)
			->set_reported_time(1700000300);

		$this->assertSame(10, $this->comment->get_post_id());
		$this->assertSame(2, $this->comment->get_author_id());
		$this->assertSame('Vinny', $this->comment->get_author_name());
		$this->assertSame('127.0.0.1', $this->comment->get_author_ip());
		$this->assertTrue($this->comment->is_approved());
		$this->assertSame(1700000000, $this->comment->get_created_time());
		$this->assertSame(1700000100, $this->comment->get_updated_time());
		$this->assertSame(3, $this->comment->get_approved_by());
		$this->assertSame(1700000200, $this->comment->get_approved_time());
		$this->assertTrue($this->comment->is_reported());
		$this->assertSame(255, strlen($this->comment->get_report_reason()));
		$this->assertSame(4, $this->comment->get_reported_by());
		$this->assertSame(1700000300, $this->comment->get_reported_time());

		$this->comment->set_status(ext::COMMENT_STATUS_REJECTED);
		$this->assertTrue($this->comment->is_rejected());

		$this->comment->set_status(999);
		$this->assertTrue($this->comment->is_pending());
	}

	public function test_import_load_insert_and_save()
	{
		$row = [
			'comment_id'		=> 5,
			'post_id'			=> 10,
			'author_id'			=> 2,
			'author_name'		=> 'Vinny',
			'comment_text'		=> 'Nice post!',
			'comment_status'	=> ext::COMMENT_STATUS_APPROVED,
		];

		$this->assertSame($this->comment, $this->comment->import($row));
		$this->assertSame(5, $this->comment->get_id());
		$this->assertSame('Nice post!', $this->comment->get_text_raw());

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->expects($this->exactly(2))
			->method('sql_fetchrow')
			->willReturnOnConsecutiveCalls($row, false);
		$this->db->expects($this->exactly(2))->method('sql_freeresult');
		$this->db->expects($this->once())->method('sql_nextid')->willReturn(15);

		$this->assertSame($this->comment, $this->comment->load(5));
		$this->assertNull($this->comment->load(999));

		$this->assertSame($this->comment, $this->comment->insert());
		$this->assertSame(15, $this->comment->get_id());

		$this->assertSame($this->comment, $this->comment->save());
	}
}
