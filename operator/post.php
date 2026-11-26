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
use vinny\blog\entity\post as post_entity;
use vinny\blog\ext;

/**
* Blog post operator
*/
class post
{
	/** @var ContainerInterface */
	protected $container;

	/** @var db_interface */
	protected $db;

	/** @var cache_interface */
	protected $cache;

	/** @var string */
	protected $posts_table;

	/** @var string */
	protected $categories_table;

	/**
	* Constructor
	*
	* @param ContainerInterface $container
	* @param db_interface $db
	* @param cache_interface $cache
	* @param string $posts_table
	* @param string $categories_table
	*/
	public function __construct(
		ContainerInterface $container,
		db_interface $db,
		cache_interface $cache,
		$posts_table,
		$categories_table
	)
	{
		$this->container = $container;
		$this->db = $db;
		$this->cache = $cache;
		$this->posts_table = $posts_table;
		$this->categories_table = $categories_table;
	}

	/**
	* Get a single post by ID.
	*
	* @param int $post_id
	* @return post_entity|null
	*/
	public function get_post($post_id)
	{
		/** @var post_entity $entity */
		$entity = $this->container->get('vinny.blog.entity.post');

		return $entity->load((int) $post_id);
	}

	/**
	* Get a single post by slug.
	*
	* @param string $slug
	* @return post_entity|null
	*/
	public function get_post_by_slug($slug)
	{
		/** @var post_entity $entity */
		$entity = $this->container->get('vinny.blog.entity.post');

		return $entity->load_by_slug($slug);
	}

	/**
	* Get a list of posts matching optional filters.
	*
	* Supported filters:
	* - status: int (POST_STATUS_DRAFT|POST_STATUS_PUBLISHED)
	* - category_id: int
	* - published_only: bool (status = published AND post_published <= now)
	*
	* @param array $filters
	* @param int $limit
	* @param int $offset
	* @return post_entity[]
	*/
	public function get_posts(array $filters = [], $limit = 10, $offset = 0)
	{
		$where_sql = $this->build_where_sql($filters);

		$sql = 'SELECT *
			FROM ' . $this->posts_table .
			$where_sql . '
			ORDER BY post_sticky DESC, post_published DESC, post_id DESC';
		$result = $this->db->sql_query_limit($sql, (int) $limit, (int) $offset);

		$entities = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			/** @var post_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.post');
			$entities[] = $entity->import($row);
		}
		$this->db->sql_freeresult($result);

		return $entities;
	}

	/**
	* Count posts matching optional filters.
	*
	* @param array $filters
	* @return int
	*/
	public function count_posts(array $filters = [])
	{
		$where_sql = $this->build_where_sql($filters);

		$sql = 'SELECT COUNT(post_id) AS total
			FROM ' . $this->posts_table .
			$where_sql;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	* Add a new post.
	*
	* @param post_entity $entity
	* @return post_entity
	*/
	public function add_post(post_entity $entity)
	{
		$now = time();

		$slug_source = $entity->get_slug() !== '' ? $entity->get_slug() : $entity->get_title();
		$entity->set_slug($this->generate_unique_slug($slug_source));

		if ($entity->get_created_time() === 0)
		{
			$entity->set_created_time($now);
		}
		$entity->set_updated_time($now);

		if ($entity->is_published() && $entity->get_published_time() === 0)
		{
			$entity->set_published_time($now);
		}

		$entity->insert();
		$this->sync_category_count($entity->get_category_id());

		return $entity;
	}

	/**
	* Save an existing post.
	*
	* @param post_entity $entity
	* @param int|null $old_category_id
	* @return post_entity
	*/
	public function save_post(post_entity $entity, $old_category_id = null)
	{
		$now = time();

		$slug_source = $entity->get_slug() !== '' ? $entity->get_slug() : $entity->get_title();
		$entity->set_slug($this->generate_unique_slug($slug_source, $entity->get_id()));
		$entity->set_updated_time($now);

		if ($entity->is_published() && $entity->get_published_time() === 0)
		{
			$entity->set_published_time($now);
		}

		$entity->save();

		$this->sync_category_count($entity->get_category_id());
		if ($old_category_id !== null && (int) $old_category_id !== $entity->get_category_id())
		{
			$this->sync_category_count((int) $old_category_id);
		}

		return $entity;
	}

	/**
	* Delete a post by ID.
	*
	* @param int $post_id
	* @return bool
	*/
	public function delete_post($post_id)
	{
		$post = $this->get_post($post_id);
		if (!$post)
		{
			return false;
		}

		$category_id = $post->get_category_id();

		$sql = 'DELETE FROM ' . $this->posts_table . '
			WHERE post_id = ' . (int) $post_id;
		$this->db->sql_query($sql);

		$this->sync_category_count($category_id);

		return true;
	}

	/**
	* Generate a unique URL-safe slug for a post.
	*
	* @param string $text
	* @param int $exclude_id
	* @return string
	*/
	public function generate_unique_slug($text, $exclude_id = 0)
	{
		$base = self::slugify($text);
		if ($base === '')
		{
			$base = 'post';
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
	* Convert an arbitrary UTF-8 string into a clean ASCII URL slug.
	*
	* @param string $text
	* @return string
	*/
	public static function slugify($text)
	{
		$text = trim((string) $text);
		if ($text === '')
		{
			return '';
		}

		if (function_exists('iconv'))
		{
			$converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
			if ($converted !== false)
			{
				$text = $converted;
			}
		}

		$text = strtolower($text);
		$text = preg_replace('/[^a-z0-9]+/', '-', $text);
		$text = trim((string) $text, '-');

		return substr($text, 0, 200);
	}

	/**
	* Build SQL WHERE clause from filter options.
	*
	* @param array $filters
	* @return string
	*/
	protected function build_where_sql(array $filters)
	{
		$where = [];

		if (!empty($filters['published_only']))
		{
			$where[] = 'post_status = ' . ext::POST_STATUS_PUBLISHED;
			$where[] = 'post_published <= ' . time();
		}
		else if (isset($filters['status']) && $filters['status'] !== '')
		{
			$where[] = 'post_status = ' . (int) $filters['status'];
		}

		if (isset($filters['category_id']) && (int) $filters['category_id'] > 0)
		{
			$where[] = 'category_id = ' . (int) $filters['category_id'];
		}

		return !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
	}

	/**
	* Check whether a post slug already exists.
	*
	* @param string $slug
	* @param int $exclude_id
	* @return bool
	*/
	protected function slug_exists($slug, $exclude_id = 0)
	{
		$sql = 'SELECT post_id
			FROM ' . $this->posts_table . "
			WHERE post_slug = '" . $this->db->sql_escape($slug) . "'";

		if ($exclude_id > 0)
		{
			$sql .= ' AND post_id <> ' . (int) $exclude_id;
		}

		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return !empty($row);
	}

	/**
	* Sync published post counter for a category and clear category cache.
	*
	* @param int $category_id
	* @return void
	*/
	protected function sync_category_count($category_id)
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

		$this->cache->destroy(ext::CACHE_KEY_CATEGORIES);
	}
}
