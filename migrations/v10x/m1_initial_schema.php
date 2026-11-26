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

class m1_initial_schema extends \phpbb\db\migration\migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'blog_posts')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'blog_categories');
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\phpbb\db\migration\data\v330\v330'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'blog_categories' => [
					'COLUMNS' => [
						'category_id'			=> ['UINT', null, 'auto_increment'],
						'category_name'			=> ['VCHAR:255', ''],
						'category_slug'			=> ['VCHAR:255', ''],
						'category_description'	=> ['TEXT_UNI', ''],
						'category_order'		=> ['UINT', 0],
						'post_count'			=> ['UINT', 0],
					],
					'PRIMARY_KEY' => 'category_id',
					'KEYS' => [
						'cat_slug'	=> ['UNIQUE', 'category_slug'],
						'cat_order'	=> ['INDEX', 'category_order'],
					],
				],
				$this->table_prefix . 'blog_posts' => [
					'COLUMNS' => [
						'post_id'			=> ['UINT', null, 'auto_increment'],
						'category_id'		=> ['UINT', 0],
						'author_id'			=> ['UINT', 0],
						'post_title'		=> ['VCHAR:255', ''],
						'post_slug'			=> ['VCHAR:255', ''],
						'post_content'		=> ['MTEXT_UNI', ''],
						'post_excerpt'		=> ['TEXT_UNI', ''],
						'bbcode_uid'		=> ['VCHAR:8', ''],
						'bbcode_bitfield'	=> ['VCHAR:255', ''],
						'bbcode_options'	=> ['UINT:11', 7],
						'featured_image'	=> ['VCHAR:255', ''],
						'post_status'		=> ['TINT:1', 0],
						'post_sticky'		=> ['BOOL', 0],
						'comments_enabled'	=> ['BOOL', 1],
						'comments_locked'	=> ['BOOL', 0],
						'comment_count'		=> ['UINT', 0],
						'post_views'		=> ['UINT', 0],
						'meta_title'		=> ['VCHAR:255', ''],
						'meta_description'	=> ['VCHAR:255', ''],
						'post_created'		=> ['TIMESTAMP', 0],
						'post_updated'		=> ['TIMESTAMP', 0],
						'post_published'	=> ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'post_id',
					'KEYS' => [
						'post_slug'		=> ['UNIQUE', 'post_slug'],
						'cat_id'		=> ['INDEX', 'category_id'],
						'author_id'		=> ['INDEX', 'author_id'],
						'post_status'	=> ['INDEX', 'post_status'],
						'post_sticky'	=> ['INDEX', 'post_sticky'],
						'post_pub'		=> ['INDEX', 'post_published'],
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
				$this->table_prefix . 'blog_posts',
				$this->table_prefix . 'blog_categories',
			],
		];
	}
}
