<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\operator;

use phpbb\cache\driver\driver_interface as cache_interface;
use phpbb\db\driver\driver_interface as db_interface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\category as category_entity;
use vinny\blog\ext;

/**
* Blog category operator
*/
class category
{
	/** @var ContainerInterface */
	protected $container;

	/** @var db_interface */
	protected $db;

	/** @var cache_interface */
	protected $cache;

	/** @var string */
	protected $categories_table;

	/** @var string */
	protected $posts_table;

	/**
	* Constructor
	*
	* @param ContainerInterface $container
	* @param db_interface $db
	* @param cache_interface $cache
	* @param string $categories_table
	* @param string $posts_table
	*/
	public function __construct(
		ContainerInterface $container,
		db_interface $db,
		cache_interface $cache,
		$categories_table,
		$posts_table
	)
	{
		$this->container = $container;
		$this->db = $db;
		$this->cache = $cache;
		$this->categories_table = $categories_table;
		$this->posts_table = $posts_table;
	}

	/**
	* Get all categories ordered by category_order, category_name.
	*
	* @param bool $use_cache
	* @return category_entity[] Indexed by category_id
	*/
	public function get_categories($use_cache = true)
	{
		$rows = $use_cache ? $this->cache->get(ext::CACHE_KEY_CATEGORIES) : false;

		if ($rows === false)
		{
			$rows = [];
			$sql = 'SELECT *
				FROM ' . $this->categories_table . '
				ORDER BY category_order ASC, category_name ASC';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$rows[(int) $row['category_id']] = $row;
			}
			$this->db->sql_freeresult($result);

			$this->cache->put(ext::CACHE_KEY_CATEGORIES, $rows);
		}

		$entities = [];
		foreach ($rows as $id => $row)
		{
			/** @var category_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.category');
			$entities[$id] = $entity->import($row);
		}

		return $entities;
	}

	/**
	* Get a single category by ID.
	*
	* @param int $category_id
	* @return category_entity|null
	*/
	public function get_category($category_id)
	{
		/** @var category_entity $entity */
		$entity = $this->container->get('vinny.blog.entity.category');

		return $entity->load((int) $category_id);
	}

	/**
	* Get a single category by slug.
	*
	* @param string $slug
	* @return category_entity|null
	*/
	public function get_category_by_slug($slug)
	{
		/** @var category_entity $entity */
		$entity = $this->container->get('vinny.blog.entity.category');

		return $entity->load_by_slug($slug);
	}

	/**
	* Add a new category.
	*
	* @param category_entity $entity
	* @return category_entity
	*/
	public function add_category(category_entity $entity)
	{
		$slug_source = $entity->get_slug() !== '' ? $entity->get_slug() : $entity->get_name();
		$entity->set_slug($this->generate_unique_slug($slug_source));

		if ($entity->get_order() === 0)
		{
			$entity->set_order($this->get_next_order());
		}

		$entity->insert();
		$this->clear_cache();

		return $entity;
	}

	/**
	* Save an existing category.
	*
	* @param category_entity $entity
	* @return category_entity
	*/
	public function save_category(category_entity $entity)
	{
		$slug_source = $entity->get_slug() !== '' ? $entity->get_slug() : $entity->get_name();
		$entity->set_slug($this->generate_unique_slug($slug_source, $entity->get_id()));

		$entity->save();
		$this->clear_cache();

		return $entity;
	}

	/**
	* Delete a category and unassign its posts.
	*
	* @param int $category_id
	* @return void
	*/
	public function delete_category($category_id)
	{
		$category_id = (int) $category_id;

		$sql = 'UPDATE ' . $this->posts_table . '
			SET category_id = 0
			WHERE category_id = ' . $category_id;
		$this->db->sql_query($sql);

		$sql = 'DELETE FROM ' . $this->categories_table . '
			WHERE category_id = ' . $category_id;
		$this->db->sql_query($sql);

		$this->clear_cache();
	}

	/**
	* Recalculate and store published post count for a category.
	*
	* @param int $category_id
	* @return void
	*/
	public function sync_post_count($category_id)
	{
		$category_id = (int) $category_id;
		if ($category_id <= 0)
		{
			return;
		}

		$sql = 'SELECT COUNT(post_id) AS total
			FROM ' . $this->posts_table . '
			WHERE category_id = ' . $category_id . '
				AND post_status = ' . ext::POST_STATUS_PUBLISHED;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		$sql = 'UPDATE ' . $this->categories_table . '
			SET post_count = ' . $total . '
			WHERE category_id = ' . $category_id;
		$this->db->sql_query($sql);

		$this->clear_cache();
	}

	/**
	* Generate a unique URL-safe slug for a category.
	*
	* @param string $text
	* @param int $exclude_id
	* @return string
	*/
	public function generate_unique_slug($text, $exclude_id = 0)
	{
		$base = post::slugify($text);
		if ($base === '')
		{
			$base = 'category';
		}

		$slug = $base;
		$suffix = 2;

		while ($this->slug_exists($slug, $exclude_id))
		{
			$slug = $base . '-' . $suffix;
			$suffix++;
		}

		return $slug;
	}

	/**
	* Check whether a category slug is already taken.
	*
	* @param string $slug
	* @param int $exclude_id
	* @return bool
	*/
	protected function slug_exists($slug, $exclude_id = 0)
	{
		$sql = 'SELECT category_id
			FROM ' . $this->categories_table . "
			WHERE category_slug = '" . $this->db->sql_escape($slug) . "'";

		if ($exclude_id > 0)
		{
			$sql .= ' AND category_id <> ' . (int) $exclude_id;
		}

		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return !empty($row);
	}

	/**
	* Get the next display order value.
	*
	* @return int
	*/
	protected function get_next_order()
	{
		$sql = 'SELECT MAX(category_order) AS max_order
			FROM ' . $this->categories_table;
		$result = $this->db->sql_query($sql);
		$max = (int) $this->db->sql_fetchfield('max_order');
		$this->db->sql_freeresult($result);

		return $max + 1;
	}

	/**
	* Clear cached categories.
	*
	* @return void
	*/
	public function clear_cache()
	{
		$this->cache->destroy(ext::CACHE_KEY_CATEGORIES);
	}
}
