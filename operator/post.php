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

	/** @var string */
	protected $post_tags_table;

	/**
	* Constructor
	*
	* @param ContainerInterface $container
	* @param db_interface $db
	* @param cache_interface $cache
	* @param string $posts_table
	* @param string $categories_table
	* @param string $post_tags_table
	*/
	public function __construct(
		ContainerInterface $container,
		db_interface $db,
		cache_interface $cache,
		$posts_table,
		$categories_table,
		$post_tags_table
	)
	{
		$this->container = $container;
		$this->db = $db;
		$this->cache = $cache;
		$this->posts_table = $posts_table;
		$this->categories_table = $categories_table;
		$this->post_tags_table = $post_tags_table;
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
	* - tag_id: int
	* - year: int (4-digit year)
	* - month: int (1-12, used with year)
	* - published_only: bool (status = published AND post_published <= now)
	*
	* @param array $filters
	* @param int $limit
	* @param int $offset
	* @return post_entity[]
	*/
	public function get_posts(array $filters = [], $limit = 10, $offset = 0)
	{
		$join_sql = $this->build_join_sql($filters);
		$where_sql = $this->build_where_sql($filters);

		$sql = 'SELECT p.*
			FROM ' . $this->posts_table . ' p' .
			$join_sql .
			$where_sql . '
			ORDER BY p.post_sticky DESC, p.post_published DESC, p.post_id DESC';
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
	* Load posts by an ordered array of IDs, preserving the input order.
	*
	* @param int[] $post_ids
	* @return post_entity[]
	*/
	public function get_posts_by_ids(array $post_ids)
	{
		$post_ids = array_values(array_unique(array_filter(array_map('intval', $post_ids))));
		if (empty($post_ids))
		{
			return [];
		}

		$sql = 'SELECT *
			FROM ' . $this->posts_table . '
			WHERE ' . $this->db->sql_in_set('post_id', $post_ids);
		$result = $this->db->sql_query($sql);

		$by_id = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			/** @var post_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.post');
			$by_id[(int) $row['post_id']] = $entity->import($row);
		}
		$this->db->sql_freeresult($result);

		$ordered = [];
		foreach ($post_ids as $id)
		{
			if (isset($by_id[$id]))
			{
				$ordered[] = $by_id[$id];
			}
		}

		return $ordered;
	}

	/**
	* Count posts matching optional filters.
	*
	* @param array $filters
	* @return int
	*/
	public function count_posts(array $filters = [])
	{
		$join_sql = $this->build_join_sql($filters);
		$where_sql = $this->build_where_sql($filters);

		$sql = 'SELECT COUNT(p.post_id) AS total
			FROM ' . $this->posts_table . ' p' .
			$join_sql .
			$where_sql;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	* Get archive summary grouped by year and month (cached).
	*
	* @param bool $use_cache
	* @return array<int, array{year: int, month: int, count: int}>
	*/
	public function get_archive_months($use_cache = true)
	{
		$archive = $use_cache ? $this->cache->get(ext::CACHE_KEY_ARCHIVE) : false;

		if ($archive === false)
		{
			$counts = [];
			$sql = 'SELECT post_published
				FROM ' . $this->posts_table . '
				WHERE post_status = ' . ext::POST_STATUS_PUBLISHED . '
					AND post_published > 0
					AND post_published <= ' . time() . '
				ORDER BY post_published DESC';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$ts = (int) $row['post_published'];
				$key = gmdate('Y-m', $ts);
				if (!isset($counts[$key]))
				{
					$counts[$key] = [
						'year'	=> (int) gmdate('Y', $ts),
						'month'	=> (int) gmdate('n', $ts),
						'count'	=> 0,
					];
				}
				$counts[$key]['count']++;
			}
			$this->db->sql_freeresult($result);

			$archive = array_values($counts);
			$this->cache->put(ext::CACHE_KEY_ARCHIVE, $archive, 3600);
		}

		return $archive;
	}

	/**
	* Get map of day-of-month => published post count for a given year and month.
	*
	* @param int $year
	* @param int $month
	* @return array<int, int>
	*/
	public function get_published_days_in_month($year, $month)
	{
		$year = (int) $year;
		$month = (int) $month;
		$start = gmmktime(0, 0, 0, $month, 1, $year);
		$end = gmmktime(0, 0, 0, $month + 1, 1, $year);
		$now = time();

		$sql = 'SELECT post_published
			FROM ' . $this->posts_table . '
			WHERE post_status = ' . ext::POST_STATUS_PUBLISHED . '
				AND post_published >= ' . $start . '
				AND post_published < ' . min($end, $now + 1);
		$result = $this->db->sql_query($sql);

		$days = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$day = (int) gmdate('j', (int) $row['post_published']);
			if (!isset($days[$day]))
			{
				$days[$day] = 0;
			}
			$days[$day]++;
		}
		$this->db->sql_freeresult($result);

		return $days;
	}

	/**
	* Get the immediately previous and next published posts relative to a given post.
	*
	* @param post_entity $post
	* @return array{prev: post_entity|null, next: post_entity|null}
	*/
	public function get_adjacent_posts(post_entity $post)
	{
		$now = time();
		$ts = $post->get_published_time() ?: $post->get_created_time();
		$id = $post->get_id();

		$sql_prev = 'SELECT *
			FROM ' . $this->posts_table . '
			WHERE post_status = ' . ext::POST_STATUS_PUBLISHED . '
				AND post_published <= ' . $now . '
				AND (post_published < ' . $ts . ' OR (post_published = ' . $ts . ' AND post_id < ' . $id . '))
			ORDER BY post_published DESC, post_id DESC';
		$result = $this->db->sql_query_limit($sql_prev, 1);
		$prev_row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		$sql_next = 'SELECT *
			FROM ' . $this->posts_table . '
			WHERE post_status = ' . ext::POST_STATUS_PUBLISHED . '
				AND post_published <= ' . $now . '
				AND (post_published > ' . $ts . ' OR (post_published = ' . $ts . ' AND post_id > ' . $id . '))
			ORDER BY post_published ASC, post_id ASC';
		$result = $this->db->sql_query_limit($sql_next, 1);
		$next_row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		$prev = null;
		if ($prev_row)
		{
			/** @var post_entity $prev */
			$prev = $this->container->get('vinny.blog.entity.post');
			$prev->import($prev_row);
		}

		$next = null;
		if ($next_row)
		{
			/** @var post_entity $next */
			$next = $this->container->get('vinny.blog.entity.post');
			$next->import($next_row);
		}

		return [
			'prev'	=> $prev,
			'next'	=> $next,
		];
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
		$this->invalidate_post_caches();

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
		$this->invalidate_post_caches();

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
		$this->invalidate_post_caches();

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
	* Build optional SQL JOIN clause for tag filtering.
	*
	* @param array $filters
	* @return string
	*/
	protected function build_join_sql(array $filters)
	{
		if (isset($filters['tag_id']) && (int) $filters['tag_id'] > 0)
		{
			return ' INNER JOIN ' . $this->post_tags_table . ' pt ON pt.post_id = p.post_id';
		}

		return '';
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
			$where[] = 'p.post_status = ' . ext::POST_STATUS_PUBLISHED;
			$where[] = 'p.post_published <= ' . time();
		}
		else if (isset($filters['status']) && $filters['status'] !== '')
		{
			$where[] = 'p.post_status = ' . (int) $filters['status'];
		}

		if (isset($filters['category_id']) && (int) $filters['category_id'] > 0)
		{
			$where[] = 'p.category_id = ' . (int) $filters['category_id'];
		}

		if (isset($filters['tag_id']) && (int) $filters['tag_id'] > 0)
		{
			$where[] = 'pt.tag_id = ' . (int) $filters['tag_id'];
		}

		if (isset($filters['year']) && (int) $filters['year'] >= 1970 && (int) $filters['year'] <= 2100)
		{
			$year = (int) $filters['year'];
			if (isset($filters['month']) && (int) $filters['month'] >= 1 && (int) $filters['month'] <= 12)
			{
				$month = (int) $filters['month'];
				if (isset($filters['day']) && (int) $filters['day'] >= 1 && (int) $filters['day'] <= 31)
				{
					$day = (int) $filters['day'];
					$start = gmmktime(0, 0, 0, $month, $day, $year);
					$end = gmmktime(0, 0, 0, $month, $day + 1, $year);
				}
				else
				{
					$start = gmmktime(0, 0, 0, $month, 1, $year);
					$end = gmmktime(0, 0, 0, $month + 1, 1, $year);
				}
			}
			else
			{
				$start = gmmktime(0, 0, 0, 1, 1, $year);
				$end = gmmktime(0, 0, 0, 1, 1, $year + 1);
			}
			$where[] = 'p.post_published >= ' . $start;
			$where[] = 'p.post_published < ' . $end;
		}

		if (isset($filters['search']) && trim((string) $filters['search']) !== '')
		{
			$term = utf8_strtolower(trim((string) $filters['search']));
			$like = $this->db->sql_like_expression(
				$this->db->get_any_char() . $this->db->sql_escape($term) . $this->db->get_any_char()
			);
			$where[] = '(LOWER(p.post_title) ' . $like . ' OR LOWER(p.post_excerpt) ' . $like . ' OR LOWER(p.post_content) ' . $like . ')';
		}

		return !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
	}

	/**
	* Get latest published posts (cached for sidebar widget).
	*
	* @param int $limit
	* @return post_entity[]
	*/
	public function get_recent_posts($limit = 5)
	{
		$limit = max(1, (int) $limit);
		$rows = $this->cache->get(ext::CACHE_KEY_RECENT);

		if ($rows === false)
		{
			$rows = [];
			$sql = 'SELECT *
				FROM ' . $this->posts_table . '
				WHERE post_status = ' . ext::POST_STATUS_PUBLISHED . '
					AND post_published <= ' . time() . '
				ORDER BY post_published DESC, post_id DESC';
			$result = $this->db->sql_query_limit($sql, 10);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$rows[] = $row;
			}
			$this->db->sql_freeresult($result);

			$this->cache->put(ext::CACHE_KEY_RECENT, $rows, 600);
		}

		$entities = [];
		foreach (array_slice($rows, 0, $limit) as $row)
		{
			/** @var post_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.post');
			$entities[] = $entity->import($row);
		}

		return $entities;
	}

	/**
	* Invalidate archive and feed caches after post changes.
	*
	* @return void
	*/
	protected function invalidate_post_caches()
	{
		$this->cache->destroy(ext::CACHE_KEY_ARCHIVE);
		$this->cache->destroy(ext::CACHE_KEY_RECENT);
		$this->cache->destroy(ext::CACHE_KEY_FEED_RSS);
		$this->cache->destroy(ext::CACHE_KEY_FEED_ATOM);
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
