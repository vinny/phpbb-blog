<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\service;

use phpbb\cache\driver\driver_interface as cache_interface;
use phpbb\db\driver\driver_interface as db_interface;
use phpbb\user;

/**
* Cached view counter service for blog posts
*/
class view_counter
{
	/** Deduplication window in seconds (15 minutes) */
	protected const WINDOW_SECONDS = 900;

	/** @var db_interface */
	protected $db;

	/** @var cache_interface */
	protected $cache;

	/** @var user */
	protected $user;

	/** @var string */
	protected $posts_table;

	/**
	* Constructor
	*
	* @param db_interface $db
	* @param cache_interface $cache
	* @param user $user
	* @param string $posts_table
	*/
	public function __construct(
		db_interface $db,
		cache_interface $cache,
		user $user,
		$posts_table
	)
	{
		$this->db = $db;
		$this->cache = $cache;
		$this->user = $user;
		$this->posts_table = $posts_table;
	}

	/**
	* Increment post view counter once per visitor within the cache window.
	*
	* @param int $post_id
	* @return bool True if view was counted
	*/
	public function record_view($post_id)
	{
		$post_id = (int) $post_id;
		if ($post_id <= 0 || !empty($this->user->data['is_bot']))
		{
			return false;
		}

		$visitor = !empty($this->user->data['is_registered'])
			? 'u' . (int) $this->user->data['user_id']
			: 'ip_' . md5((string) $this->user->ip);

		$cache_key = '_vinny_blog_v_' . $post_id . '_' . $visitor;

		if ($this->cache->get($cache_key) !== false)
		{
			return false;
		}

		$sql = 'UPDATE ' . $this->posts_table . '
			SET post_views = post_views + 1
			WHERE post_id = ' . $post_id;
		$this->db->sql_query($sql);

		$this->cache->put($cache_key, 1, self::WINDOW_SECONDS);

		return true;
	}
}
