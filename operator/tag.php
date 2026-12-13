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
use vinny\blog\entity\tag as tag_entity;
use vinny\blog\ext;

/**
* Blog tag operator
*/
class tag
{
	/** @var ContainerInterface */
	protected $container;

	/** @var db_interface */
	protected $db;

	/** @var cache_interface */
	protected $cache;

	/** @var string */
	protected $tags_table;

	/** @var string */
	protected $post_tags_table;

	/** @var string */
	protected $posts_table;

	/**
	* Constructor
	*
	* @param ContainerInterface $container
	* @param db_interface $db
	* @param cache_interface $cache
	* @param string $tags_table
	* @param string $post_tags_table
	* @param string $posts_table
	*/
	public function __construct(
		ContainerInterface $container,
		db_interface $db,
		cache_interface $cache,
		$tags_table,
		$post_tags_table,
		$posts_table
	)
	{
		$this->container = $container;
		$this->db = $db;
		$this->cache = $cache;
		$this->tags_table = $tags_table;
		$this->post_tags_table = $post_tags_table;
		$this->posts_table = $posts_table;
	}

	/**
	* Get all tags with at least one published post (cached).
	*
	* @param bool $use_cache
	* @return tag_entity[] Indexed by tag_id
	*/
	public function get_tags($use_cache = true)
	{
		$rows = $use_cache ? $this->cache->get(ext::CACHE_KEY_TAGS) : false;

		if ($rows === false)
		{
			$rows = [];
			$sql = 'SELECT *
				FROM ' . $this->tags_table . '
				WHERE post_count > 0
				ORDER BY post_count DESC, tag_name ASC';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$rows[(int) $row['tag_id']] = $row;
			}
			$this->db->sql_freeresult($result);

			$this->cache->put(ext::CACHE_KEY_TAGS, $rows);
		}

		$entities = [];
		foreach ($rows as $id => $row)
		{
			/** @var tag_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.tag');
			$entities[$id] = $entity->import($row);
		}

		return $entities;
	}

	/**
	* Get a single tag by slug.
	*
	* @param string $slug
	* @return tag_entity|null
	*/
	public function get_tag_by_slug($slug)
	{
		/** @var tag_entity $entity */
		$entity = $this->container->get('vinny.blog.entity.tag');

		return $entity->load_by_slug($slug);
	}

	/**
	* Get all tags assigned to a single post.
	*
	* @param int $post_id
	* @return tag_entity[]
	*/
	public function get_tags_for_post($post_id)
	{
		$map = $this->get_tags_for_posts([(int) $post_id]);

		return isset($map[(int) $post_id]) ? $map[(int) $post_id] : [];
	}

	/**
	* Batch-load tags for a list of post IDs to avoid N+1 queries.
	*
	* @param int[] $post_ids
	* @return array<int, tag_entity[]>
	*/
	public function get_tags_for_posts(array $post_ids)
	{
		$post_ids = array_values(array_unique(array_filter(array_map('intval', $post_ids))));
		if (empty($post_ids))
		{
			return [];
		}

		$sql = 'SELECT pt.post_id, t.*
			FROM ' . $this->post_tags_table . ' pt
			INNER JOIN ' . $this->tags_table . ' t
				ON t.tag_id = pt.tag_id
			WHERE ' . $this->db->sql_in_set('pt.post_id', $post_ids) . '
			ORDER BY t.tag_name ASC';
		$result = $this->db->sql_query($sql);

		$map = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$pid = (int) $row['post_id'];
			/** @var tag_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.tag');
			$map[$pid][] = $entity->import($row);
		}
		$this->db->sql_freeresult($result);

		return $map;
	}

	/**
	* Replace all tags assigned to a post from a comma-separated string or array.
	*
	* @param int $post_id
	* @param string|string[] $raw_tags
	* @return void
	*/
	public function set_post_tags($post_id, $raw_tags)
	{
		$post_id = (int) $post_id;
		if ($post_id <= 0)
		{
			return;
		}

		if (is_string($raw_tags))
		{
			$raw_tags = explode(',', $raw_tags);
		}

		$clean_names = [];
		foreach ((array) $raw_tags as $name)
		{
			$name = trim((string) $name);
			$slug = substr(post::slugify($name), 0, 100);
			if ($name !== '' && $slug !== '')
			{
				$encoded = utf8_encode_ucr($name);
				if (utf8_strlen($encoded) > 100)
				{
					$encoded = utf8_substr($encoded, 0, 100);
				}
				$clean_names[$slug] = $encoded;
			}
		}

		// Collect previously assigned tag IDs so we can resync their counts
		$affected_tag_ids = [];
		$sql = 'SELECT tag_id
			FROM ' . $this->post_tags_table . '
			WHERE post_id = ' . $post_id;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$affected_tag_ids[] = (int) $row['tag_id'];
		}
		$this->db->sql_freeresult($result);

		$sql = 'DELETE FROM ' . $this->post_tags_table . '
			WHERE post_id = ' . $post_id;
		$this->db->sql_query($sql);

		$new_links = [];
		foreach ($clean_names as $slug => $name)
		{
			$tag = $this->get_tag_by_slug($slug);
			if (!$tag)
			{
				/** @var tag_entity $tag */
				$tag = $this->container->get('vinny.blog.entity.tag');
				$tag->set_name($name)
					->set_slug($slug)
					->set_post_count(0)
					->insert();
			}

			$tag_id = $tag->get_id();
			$affected_tag_ids[] = $tag_id;
			$new_links[] = [
				'post_id'	=> $post_id,
				'tag_id'	=> $tag_id,
			];
		}

		if (!empty($new_links))
		{
			$this->db->sql_multi_insert($this->post_tags_table, $new_links);
		}

		$this->sync_tag_counts($affected_tag_ids);
	}

	/**
	* Remove all tag associations for a deleted post and resync counts.
	*
	* @param int $post_id
	* @return void
	*/
	public function delete_tags_for_post($post_id)
	{
		$post_id = (int) $post_id;
		$affected_tag_ids = [];

		$sql = 'SELECT tag_id
			FROM ' . $this->post_tags_table . '
			WHERE post_id = ' . $post_id;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$affected_tag_ids[] = (int) $row['tag_id'];
		}
		$this->db->sql_freeresult($result);

		$sql = 'DELETE FROM ' . $this->post_tags_table . '
			WHERE post_id = ' . $post_id;
		$this->db->sql_query($sql);

		$this->sync_tag_counts($affected_tag_ids);
	}

	/**
	* Find related published post IDs by shared tags, falling back to same category.
	*
	* @param int $post_id
	* @param int $category_id
	* @param int $limit
	* @return int[]
	*/
	public function get_related_post_ids($post_id, $category_id, $limit = 4)
	{
		$post_id = (int) $post_id;
		$category_id = (int) $category_id;
		$limit = max(1, (int) $limit);
		$now = time();
		$related_ids = [];

		// 1. Posts sharing tags, ordered by number of shared tags
		$sql = 'SELECT pt2.post_id, COUNT(pt2.tag_id) AS shared_tags
			FROM ' . $this->post_tags_table . ' pt1
			INNER JOIN ' . $this->post_tags_table . ' pt2
				ON pt1.tag_id = pt2.tag_id
			INNER JOIN ' . $this->posts_table . ' p
				ON p.post_id = pt2.post_id
			WHERE pt1.post_id = ' . $post_id . '
				AND pt2.post_id <> ' . $post_id . '
				AND p.post_status = ' . ext::POST_STATUS_PUBLISHED . '
				AND p.post_published <= ' . $now . '
			GROUP BY pt2.post_id, p.post_published
			ORDER BY shared_tags DESC, p.post_published DESC';
		$result = $this->db->sql_query_limit($sql, $limit);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$related_ids[] = (int) $row['post_id'];
		}
		$this->db->sql_freeresult($result);

		// 2. Fill remaining slots with posts from the same category
		$remaining = $limit - count($related_ids);
		if ($remaining > 0 && $category_id > 0)
		{
			$exclude = array_merge([$post_id], $related_ids);
			$sql = 'SELECT post_id
				FROM ' . $this->posts_table . '
				WHERE category_id = ' . $category_id . '
					AND ' . $this->db->sql_in_set('post_id', $exclude, true) . '
					AND post_status = ' . ext::POST_STATUS_PUBLISHED . '
					AND post_published <= ' . $now . '
				ORDER BY post_published DESC, post_id DESC';
			$result = $this->db->sql_query_limit($sql, $remaining);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$related_ids[] = (int) $row['post_id'];
			}
			$this->db->sql_freeresult($result);
		}

		return $related_ids;
	}

	/**
	* Recalculate published post counts for the given tag IDs and clear cache.
	*
	* @param int[] $tag_ids
	* @return void
	*/
	public function sync_tag_counts(array $tag_ids)
	{
		$tag_ids = array_values(array_unique(array_filter(array_map('intval', $tag_ids))));
		if (empty($tag_ids))
		{
			return;
		}

		$counts = array_fill_keys($tag_ids, 0);

		$sql = 'SELECT pt.tag_id, COUNT(pt.post_id) AS total
			FROM ' . $this->post_tags_table . ' pt
			INNER JOIN ' . $this->posts_table . ' p
				ON p.post_id = pt.post_id
			WHERE ' . $this->db->sql_in_set('pt.tag_id', $tag_ids) . '
				AND p.post_status = ' . ext::POST_STATUS_PUBLISHED . '
			GROUP BY pt.tag_id';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[(int) $row['tag_id']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		foreach ($counts as $tag_id => $total)
		{
			$sql = 'UPDATE ' . $this->tags_table . '
				SET post_count = ' . (int) $total . '
				WHERE tag_id = ' . (int) $tag_id;
			$this->db->sql_query($sql);
		}

		$this->cache->destroy(ext::CACHE_KEY_TAGS);
	}
}
