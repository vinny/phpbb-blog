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

use phpbb\cache\driver\driver_interface as cache_interface;
use phpbb\db\driver\driver_interface as db_interface;
use phpbb\user;
use vinny\blog\service\view_counter;

class view_counter_test extends \phpbb_test_case
{
	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $db;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $cache;

	/** @var \PHPUnit\Framework\MockObject\MockObject */
	protected $user;

	/** @var view_counter */
	protected $counter;

	protected function setUp(): void
	{
		parent::setUp();

		$this->db = $this->getMockBuilder(db_interface::class)->getMock();
		$this->cache = $this->getMockBuilder(cache_interface::class)->getMock();
		$this->user = $this->getMockBuilder(user::class)
			->disableOriginalConstructor()
			->getMock();
		$this->user->data = ['is_bot' => false, 'is_registered' => true, 'user_id' => 2];
		$this->user->ip = '127.0.0.1';

		$this->counter = new view_counter($this->db, $this->cache, $this->user, 'phpbb_blog_posts');
	}

	public function test_ignores_invalid_id_and_bots()
	{
		$this->db->expects($this->never())->method('sql_query');

		$this->assertFalse($this->counter->record_view(0));
		$this->assertFalse($this->counter->record_view(-1));

		$this->user->data['is_bot'] = true;
		$this->assertFalse($this->counter->record_view(5));
	}

	public function test_records_view_once_for_registered_user()
	{
		$this->cache->expects($this->exactly(2))
			->method('get')
			->with('_vinny_blog_v_12_u2')
			->willReturnOnConsecutiveCalls(false, 1);

		$this->db->expects($this->once())->method('sql_query');
		$this->cache->expects($this->once())->method('put')->with('_vinny_blog_v_12_u2', 1, 900);

		$this->assertTrue($this->counter->record_view(12));
		$this->assertFalse($this->counter->record_view(12));
	}

	public function test_records_view_for_guest_by_ip()
	{
		$this->user->data = ['is_bot' => false, 'is_registered' => false, 'user_id' => 1];
		$this->user->ip = '192.0.2.10';
		$expected_key = '_vinny_blog_v_7_ip_' . md5('192.0.2.10');

		$this->cache->expects($this->once())->method('get')->with($expected_key)->willReturn(false);
		$this->db->expects($this->once())->method('sql_query');
		$this->cache->expects($this->once())->method('put')->with($expected_key, 1, 900);

		$this->assertTrue($this->counter->record_view(7));
	}
}
