<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\migrations\v10x;

class m7_subscriptions_schema extends \phpbb\db\migration\migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'blog_subscriptions');
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\vinny\blog\migrations\v10x\m6_tags_schema'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'blog_subscriptions' => [
					'COLUMNS' => [
						'post_id'			=> ['UINT', 0],
						'user_id'			=> ['UINT', 0],
						'subscribed_time'	=> ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['post_id', 'user_id'],
					'KEYS' => [
						'user_id'	=> ['INDEX', 'user_id'],
					],
				],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function revert_schema()
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'blog_subscriptions',
			],
		];
	}
}
