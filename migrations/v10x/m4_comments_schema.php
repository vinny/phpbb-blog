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

class m4_comments_schema extends \phpbb\db\migration\migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'blog_comments');
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\vinny\blog\migrations\v10x\m3_permissions'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'blog_comments' => [
					'COLUMNS' => [
						'comment_id'		=> ['UINT', null, 'auto_increment'],
						'post_id'			=> ['UINT', 0],
						'author_id'			=> ['UINT', 0],
						'author_name'		=> ['VCHAR:255', ''],
						'author_ip'			=> ['VCHAR:40', ''],
						'comment_text'		=> ['MTEXT_UNI', ''],
						'bbcode_uid'		=> ['VCHAR:8', ''],
						'bbcode_bitfield'	=> ['VCHAR:255', ''],
						'bbcode_options'	=> ['UINT:11', 7],
						'comment_status'	=> ['TINT:1', 0],
						'comment_created'	=> ['TIMESTAMP', 0],
						'comment_updated'	=> ['TIMESTAMP', 0],
						'approved_by'		=> ['UINT', 0],
						'approved_time'		=> ['TIMESTAMP', 0],
						'comment_reported'	=> ['BOOL', 0],
						'report_reason'		=> ['VCHAR:255', ''],
						'reported_by'		=> ['UINT', 0],
						'reported_time'		=> ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'comment_id',
					'KEYS' => [
						'post_id'			=> ['INDEX', 'post_id'],
						'author_id'			=> ['INDEX', 'author_id'],
						'comment_status'	=> ['INDEX', 'comment_status'],
						'comment_created'	=> ['INDEX', 'comment_created'],
						'comment_reported'	=> ['INDEX', 'comment_reported'],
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
				$this->table_prefix . 'blog_comments',
			],
		];
	}
}
