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

class m6_tags_schema extends \phpbb\db\migration\migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'blog_tags')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'blog_post_tags');
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\vinny\blog\migrations\v10x\m5_comments_acp'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'blog_tags' => [
					'COLUMNS' => [
						'tag_id'		=> ['UINT', null, 'auto_increment'],
						'tag_name'		=> ['VCHAR_UNI:100', ''],
						'tag_slug'		=> ['VCHAR:100', ''],
						'post_count'	=> ['UINT', 0],
					],
					'PRIMARY_KEY' => 'tag_id',
					'KEYS' => [
						'tag_slug'	=> ['UNIQUE', 'tag_slug'],
					],
				],
				$this->table_prefix . 'blog_post_tags' => [
					'COLUMNS' => [
						'post_id'	=> ['UINT', 0],
						'tag_id'	=> ['UINT', 0],
					],
					'PRIMARY_KEY' => ['post_id', 'tag_id'],
					'KEYS' => [
						'tag_id'	=> ['INDEX', 'tag_id'],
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
				$this->table_prefix . 'blog_post_tags',
				$this->table_prefix . 'blog_tags',
			],
		];
	}
}
