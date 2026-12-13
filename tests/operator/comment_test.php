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

use phpbb\db\driver\driver_interface as db_interface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\comment as comment_entity;
use vinny\blog\ext;
use vinny\blog\operator\comment as comment_operator;

class comment_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $container;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var comment_operator */
	protected $operator;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(db_interface::class)->getMock();
		$this->container = $this->getMockBuilder(ContainerInterface::class)->getMock();

		$db = $this->db;
		$this->container->method('get')->with('vinny.blog.entity.comment')->willReturnCallback(function () use ($db) {
			return new comment_entity($db, 'phpbb_blog_comments');
		});

		$this->operator = new comment_operator(
			$this->container,
			$this->db,
			'phpbb_blog_comments',
			'phpbb_blog_posts'
		);
	}

	public function test_get_and_count_comments()
	{
		$row = [
			'comment_id'		=> 1,
			'post_id'			=> 4,
			'author_id'			=> 2,
			'comment_status'	=> ext::COMMENT_STATUS_APPROVED,
		];

		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_query')->willReturn('res');
		$this->db->expects($this->exactly(2))->method('sql_fetchrow')->willReturnOnConsecutiveCalls($row, false);
		$this->db->expects($this->once())->method('sql_fetchfield')->with('total')->willReturn(5);

		$filters = [
			'post_id'		=> 4,
			'status'		=> ext::COMMENT_STATUS_APPROVED,
			'reported_only'	=> true,
		];

		$comments = $this->operator->get_comments($filters, 10, 0, 'DESC');
		$this->assertCount(1, $comments);
		$this->assertSame(1, $comments[0]->get_id());

		$this->assertSame(5, $this->operator->count_comments($filters));
	}

	public function test_add_approve_reject_report_dismiss_and_delete()
	{
		$row = [
			'comment_id'		=> 9,
			'post_id'			=> 4,
			'author_id'			=> 2,
			'comment_status'	=> ext::COMMENT_STATUS_PENDING,
		];

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->method('sql_nextid')->willReturn(9);
		$this->db->method('sql_fetchfield')->willReturn(3);
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			$row,
			false,
			$row,
			false,
			$row,
			false,
			$row,
			false,
			$row,
			false,
			['comment_id' => 9],
			false
		);

		$entity = new comment_entity($this->db, 'phpbb_blog_comments');
		$entity->set_post_id(4)->set_status(ext::COMMENT_STATUS_APPROVED);
		$this->operator->add_comment($entity);
		$this->assertSame(9, $entity->get_id());

		$approved = $this->operator->approve_comment(9, 2);
		$this->assertTrue($approved->is_approved());
		$this->assertNull($this->operator->approve_comment(999, 2));

		$rejected = $this->operator->reject_comment(9, 2);
		$this->assertTrue($rejected->is_rejected());
		$this->assertNull($this->operator->reject_comment(999, 2));

		$reported = $this->operator->report_comment(9, 3, 'Spam');
		$this->assertTrue($reported->is_reported());
		$this->assertSame('Spam', $reported->get_report_reason());
		$this->assertNull($this->operator->report_comment(999, 3, 'Spam'));

		$dismissed = $this->operator->dismiss_report(9);
		$this->assertFalse($dismissed->is_reported());
		$this->assertNull($this->operator->dismiss_report(999));

		$this->assertTrue($this->operator->delete_comment(9));
		$this->assertFalse($this->operator->delete_comment(999));

		$this->operator->delete_comments_by_post(4);
		$this->operator->sync_post_comment_count(0);
	}

	public function test_get_last_comment_time()
	{
		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_escape')->willReturnArgument(0);
		$this->db->expects($this->exactly(2))
			->method('sql_fetchfield')
			->with('last_time')
			->willReturnOnConsecutiveCalls(1700000500, 1700000600);

		$this->assertSame(1700000500, $this->operator->get_last_comment_time(2, '127.0.0.1'));
		$this->assertSame(1700000600, $this->operator->get_last_comment_time(ANONYMOUS, '192.0.2.1'));
	}
}
