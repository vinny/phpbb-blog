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

class m2_initial_data extends \phpbb\db\migration\container_aware_migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		return isset($this->config['vinny_blog_enabled']);
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\vinny\blog\migrations\v10x\m1_initial_schema'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_data()
	{
		return [
			['config.add', ['vinny_blog_enabled', 1]],
			['config.add', ['vinny_blog_title', '']],
			['config.add', ['vinny_blog_description', '']],
			['config.add', ['vinny_blog_posts_per_page', 10]],
			['config.add', ['vinny_blog_comments_per_page', 20]],
			['config.add', ['vinny_blog_comments_enabled', 1]],
			['config.add', ['vinny_blog_comments_approval', 1]],
			['config.add', ['vinny_blog_index_block', 0]],
			['config.add', ['vinny_blog_index_count', 3]],
			['config.add', ['vinny_blog_related_posts', 1]],
			['config.add', ['vinny_blog_feeds_enabled', 1]],

			['module.add', [
				'acp',
				'ACP_CAT_DOT_MODS',
				'ACP_BLOG_TITLE',
			]],

			['module.add', [
				'acp',
				'ACP_BLOG_TITLE',
				[
					'module_basename'	=> '\vinny\blog\acp\blog_module',
					'modes'				=> ['settings', 'posts', 'categories'],
				],
			]],

			['custom', [[$this, 'insert_default_category']]],
		];
	}

	/**
	* Insert a default category on first installation.
	*
	* @return void
	*/
	public function insert_default_category()
	{
		$table = $this->table_prefix . 'blog_categories';

		$sql = 'SELECT COUNT(category_id) AS total
			FROM ' . $table;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		if ($total === 0)
		{
			/** @var \phpbb\language\language $language */
			$language = $this->container->get('language');
			$language->add_lang('common', 'vinny/blog');

			$category_name = $language->lang('BLOG_DEFAULT_CATEGORY');
			$category_slug = \vinny\blog\operator\post::slugify($category_name);
			if ($category_slug === '')
			{
				$category_slug = 'general';
			}

			$sql_ary = [
				'category_name'			=> $category_name,
				'category_slug'			=> $category_slug,
				'category_description'	=> '',
				'category_order'		=> 1,
				'post_count'			=> 0,
			];

			$sql = 'INSERT INTO ' . $table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
			$this->db->sql_query($sql);
		}
	}
}
