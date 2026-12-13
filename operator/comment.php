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
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\comment as comment_entity;
use vinny\blog\ext;

/**
* Blog comment operator
*/
class comment
{
	/** @var ContainerInterface */
	protected $container;

	/** @var db_interface */
	protected $db;

	/** @var string */
	protected $comments_table;

	/** @var string */
	protected $posts_table;

	/**
	* Constructor
	*
	* @param ContainerInterface $container
	* @param db_interface $db
	* @param string $comments_table
	* @param string $posts_table
	*/
	public function __construct(
		ContainerInterface $container,
		db_interface $db,
		$comments_table,
		$posts_table
	)
	{
		$this->container = $container;
		$this->db = $db;
		$this->comments_table = $comments_table;
		$this->posts_table = $posts_table;
	}

	/**
	* Get a single comment by ID.
	*
	* @param int $comment_id
	* @return comment_entity|null
	*/
	public function get_comment($comment_id)
	{
		/** @var comment_entity $entity */
		$entity = $this->container->get('vinny.blog.entity.comment');

		return $entity->load((int) $comment_id);
	}

	/**
	* Get comments matching optional filters.
	*
	* Supported filters:
	* - post_id: int
	* - status: int (COMMENT_STATUS_PENDING|APPROVED|REJECTED)
	*
	* @param array $filters
	* @param int $limit
	* @param int $offset
	* @param string $sort_dir ASC or DESC
	* @return comment_entity[]
	*/
	public function get_comments(array $filters = [], $limit = 20, $offset = 0, $sort_dir = 'ASC')
	{
		$where_sql = $this->build_where_sql($filters);
		$direction = strtoupper($sort_dir) === 'DESC' ? 'DESC' : 'ASC';

		$sql = 'SELECT *
			FROM ' . $this->comments_table .
			$where_sql . '
			ORDER BY comment_created ' . $direction . ', comment_id ' . $direction;
		$result = $this->db->sql_query_limit($sql, (int) $limit, (int) $offset);

		$entities = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			/** @var comment_entity $entity */
			$entity = $this->container->get('vinny.blog.entity.comment');
			$entities[] = $entity->import($row);
		}
		$this->db->sql_freeresult($result);

		return $entities;
	}

	/**
	* Count comments matching optional filters.
	*
	* @param array $filters
	* @return int
	*/
	public function count_comments(array $filters = [])
	{
		$where_sql = $this->build_where_sql($filters);

		$sql = 'SELECT COUNT(comment_id) AS total
			FROM ' . $this->comments_table .
			$where_sql;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	* Add a new comment and update post count when approved.
	*
	* @param comment_entity $entity
	* @return comment_entity
	*/
	public function add_comment(comment_entity $entity)
	{
		$now = time();

		if ($entity->get_created_time() === 0)
		{
			$entity->set_created_time($now);
		}
		$entity->set_updated_time($now);

		if ($entity->is_approved() && $entity->get_approved_time() === 0)
		{
			$entity->set_approved_time($now);
		}

		$entity->insert();

		if ($entity->is_approved())
		{
			$this->sync_post_comment_count($entity->get_post_id());
		}

		return $entity;
	}

	/**
	* Approve a comment and update post counter.
	*
	* @param int $comment_id
	* @param int $moderator_id
	* @return comment_entity|null
	*/
	public function approve_comment($comment_id, $moderator_id)
	{
		$comment = $this->get_comment($comment_id);
		if (!$comment)
		{
			return null;
		}

		$now = time();
		$comment->set_status(ext::COMMENT_STATUS_APPROVED)
			->set_approved_by((int) $moderator_id)
			->set_approved_time($now)
			->set_updated_time($now)
			->save();

		$this->sync_post_comment_count($comment->get_post_id());

		return $comment;
	}

	/**
	* Reject a comment and update post counter.
	*
	* @param int $comment_id
	* @param int $moderator_id
	* @return comment_entity|null
	*/
	public function reject_comment($comment_id, $moderator_id)
	{
		$comment = $this->get_comment($comment_id);
		if (!$comment)
		{
			return null;
		}

		$comment->set_status(ext::COMMENT_STATUS_REJECTED)
			->set_approved_by((int) $moderator_id)
			->set_updated_time(time())
			->save();

		$this->sync_post_comment_count($comment->get_post_id());

		return $comment;
	}

	/**
	* Delete a single comment and update post counter.
	*
	* @param int $comment_id
	* @return bool
	*/
	public function delete_comment($comment_id)
	{
		$comment = $this->get_comment($comment_id);
		if (!$comment)
		{
			return false;
		}

		$post_id = $comment->get_post_id();

		$sql = 'DELETE FROM ' . $this->comments_table . '
			WHERE comment_id = ' . (int) $comment_id;
		$this->db->sql_query($sql);

		$this->sync_post_comment_count($post_id);

		return true;
	}

	/**
	* Delete all comments belonging to a post and return their IDs.
	*
	* @param int $post_id
	* @return int[]
	*/
	public function delete_comments_by_post($post_id)
	{
		$post_id = (int) $post_id;
		$comment_ids = [];

		$sql = 'SELECT comment_id
			FROM ' . $this->comments_table . '
			WHERE post_id = ' . $post_id;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$comment_ids[] = (int) $row['comment_id'];
		}
		$this->db->sql_freeresult($result);

		if (!empty($comment_ids))
		{
			$sql = 'DELETE FROM ' . $this->comments_table . '
				WHERE post_id = ' . $post_id;
			$this->db->sql_query($sql);
		}

		return $comment_ids;
	}

	/**
	* Recalculate and store the approved comment count for a post.
	*
	* @param int $post_id
	* @return void
	*/
	public function sync_post_comment_count($post_id)
	{
		$post_id = (int) $post_id;
		if ($post_id <= 0)
		{
			return;
		}

		$sql = 'SELECT COUNT(comment_id) AS total
			FROM ' . $this->comments_table . '
			WHERE post_id = ' . $post_id . '
				AND comment_status = ' . ext::COMMENT_STATUS_APPROVED;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		$sql = 'UPDATE ' . $this->posts_table . '
			SET comment_count = ' . $total . '
			WHERE post_id = ' . $post_id;
		$this->db->sql_query($sql);
	}

	/**
	* Get the timestamp of the most recent comment by a user or IP for flood checks.
	*
	* @param int $user_id
	* @param string $ip
	* @return int
	*/
	public function get_last_comment_time($user_id, $ip)
	{
		$user_id = (int) $user_id;
		$where = ($user_id > 0 && $user_id !== ANONYMOUS)
			? 'author_id = ' . $user_id
			: "author_ip = '" . $this->db->sql_escape((string) $ip) . "'";

		$sql = 'SELECT MAX(comment_created) AS last_time
			FROM ' . $this->comments_table . '
			WHERE ' . $where;
		$result = $this->db->sql_query($sql);
		$last_time = (int) $this->db->sql_fetchfield('last_time');
		$this->db->sql_freeresult($result);

		return $last_time;
	}

	/**
	* Mark a comment as reported by a user.
	*
	* @param int $comment_id
	* @param int $reporter_id
	* @param string $reason
	* @return comment_entity|null
	*/
	public function report_comment($comment_id, $reporter_id, $reason = '')
	{
		$comment = $this->get_comment($comment_id);
		if (!$comment)
		{
			return null;
		}

		$comment->set_reported(true)
			->set_report_reason($reason)
			->set_reported_by((int) $reporter_id)
			->set_reported_time(time())
			->save();

		return $comment;
	}

	/**
	* Clear the reported flag on a comment.
	*
	* @param int $comment_id
	* @return comment_entity|null
	*/
	public function dismiss_report($comment_id)
	{
		$comment = $this->get_comment($comment_id);
		if (!$comment)
		{
			return null;
		}

		$comment->set_reported(false)
			->set_report_reason('')
			->set_reported_by(0)
			->set_reported_time(0)
			->save();

		return $comment;
	}

	/**
	* Build SQL WHERE clause from filters.
	*
	* @param array $filters
	* @return string
	*/
	protected function build_where_sql(array $filters)
	{
		$where = [];

		if (isset($filters['post_id']) && (int) $filters['post_id'] > 0)
		{
			$where[] = 'post_id = ' . (int) $filters['post_id'];
		}

		if (isset($filters['status']) && $filters['status'] !== '')
		{
			$where[] = 'comment_status = ' . (int) $filters['status'];
		}

		if (!empty($filters['reported_only']))
		{
			$where[] = 'comment_reported = 1';
		}

		return !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
	}
}
