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
use vinny\blog\operator\subscription as subscription_operator;

class subscription_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var subscription_operator */
	protected $operator;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(db_interface::class)->getMock();
		$this->operator = new subscription_operator($this->db, 'phpbb_blog_subscriptions');
	}

	public function test_is_subscribed_and_subscribe_unsubscribe()
	{
		$this->assertFalse($this->operator->is_subscribed(0, 2));
		$this->assertFalse($this->operator->is_subscribed(5, ANONYMOUS));

		$this->db->method('sql_query_limit')->willReturn('res');
		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_build_array')->willReturn('(cols) VALUES (vals)');
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			['user_id' => 2],
			false
		);

		$this->assertTrue($this->operator->is_subscribed(5, 2));

		$this->operator->subscribe(5, 2);
		$this->operator->unsubscribe(5, 2);
		$this->operator->subscribe(0, 2);
		$this->operator->unsubscribe(0, 2);
	}

	public function test_get_subscriber_ids_and_deletes()
	{
		$this->assertSame([], $this->operator->get_subscriber_ids(0));

		$this->db->method('sql_query')->willReturn('res');
		$this->db->method('sql_in_set')->willReturn('user_id IN (2, 4)');
		$this->db->method('sql_fetchrow')->willReturnOnConsecutiveCalls(
			['user_id' => 2],
			['user_id' => 4],
			false
		);

		$this->assertSame([2, 4], $this->operator->get_subscriber_ids(7));

		$this->operator->delete_by_post(7);
		$this->operator->delete_by_users([]);
		$this->operator->delete_by_users([2, 4]);
	}
}
