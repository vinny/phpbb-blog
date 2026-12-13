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

use phpbb\db\driver\driver_interface as db_interface;

/**
* Blog post subscription operator
*/
class subscription
{
	/** @var db_interface */
	protected $db;

	/** @var string */
	protected $subscriptions_table;

	/**
	* Constructor
	*
	* @param db_interface $db
	* @param string $subscriptions_table
	*/
	public function __construct(db_interface $db, $subscriptions_table)
	{
		$this->db = $db;
		$this->subscriptions_table = $subscriptions_table;
	}

	/**
	* Check whether a user is subscribed to a post.
	*
	* @param int $post_id
	* @param int $user_id
	* @return bool
	*/
	public function is_subscribed($post_id, $user_id)
	{
		$post_id = (int) $post_id;
		$user_id = (int) $user_id;

		if ($post_id <= 0 || $user_id <= 0 || $user_id === ANONYMOUS)
		{
			return false;
		}

		$sql = 'SELECT user_id
			FROM ' . $this->subscriptions_table . '
			WHERE post_id = ' . $post_id . '
				AND user_id = ' . $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return !empty($row);
	}

	/**
	* Subscribe a user to new comments on a post.
	*
	* @param int $post_id
	* @param int $user_id
	* @return void
	*/
	public function subscribe($post_id, $user_id)
	{
		$post_id = (int) $post_id;
		$user_id = (int) $user_id;

		if ($post_id <= 0 || $user_id <= 0 || $user_id === ANONYMOUS)
		{
			return;
		}

		if ($this->is_subscribed($post_id, $user_id))
		{
			return;
		}

		$sql_ary = [
			'post_id'			=> $post_id,
			'user_id'			=> $user_id,
			'subscribed_time'	=> time(),
		];

		$sql = 'INSERT INTO ' . $this->subscriptions_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);
	}

	/**
	* Unsubscribe a user from a post.
	*
	* @param int $post_id
	* @param int $user_id
	* @return void
	*/
	public function unsubscribe($post_id, $user_id)
	{
		$post_id = (int) $post_id;
		$user_id = (int) $user_id;

		if ($post_id <= 0 || $user_id <= 0 || $user_id === ANONYMOUS)
		{
			return;
		}

		$sql = 'DELETE FROM ' . $this->subscriptions_table . '
			WHERE post_id = ' . $post_id . '
				AND user_id = ' . $user_id;
		$this->db->sql_query($sql);
	}

	/**
	* Get all user IDs subscribed to a post.
	*
	* @param int $post_id
	* @return int[]
	*/
	public function get_subscriber_ids($post_id)
	{
		$post_id = (int) $post_id;
		if ($post_id <= 0)
		{
			return [];
		}

		$sql = 'SELECT user_id
			FROM ' . $this->subscriptions_table . '
			WHERE post_id = ' . $post_id;
		$result = $this->db->sql_query($sql);

		$user_ids = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$user_ids[] = (int) $row['user_id'];
		}
		$this->db->sql_freeresult($result);

		return $user_ids;
	}

	/**
	* Delete all subscriptions for a deleted post.
	*
	* @param int $post_id
	* @return void
	*/
	public function delete_by_post($post_id)
	{
		$sql = 'DELETE FROM ' . $this->subscriptions_table . '
			WHERE post_id = ' . (int) $post_id;
		$this->db->sql_query($sql);
	}

	/**
	* Delete all subscriptions for deleted users.
	*
	* @param int[] $user_ids
	* @return void
	*/
	public function delete_by_users(array $user_ids)
	{
		$user_ids = array_values(array_unique(array_filter(array_map('intval', $user_ids))));
		if (empty($user_ids))
		{
			return;
		}

		$sql = 'DELETE FROM ' . $this->subscriptions_table . '
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
		$this->db->sql_query($sql);
	}
}
