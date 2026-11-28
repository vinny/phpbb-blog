<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\entity;

use phpbb\db\driver\driver_interface;

/**
* Blog tag entity
*/
class tag
{
	/** @var driver_interface */
	protected $db;

	/** @var string */
	protected $tags_table;

	/** @var array */
	protected $data = [];

	/**
	* Constructor
	*
	* @param driver_interface $db
	* @param string $tags_table
	*/
	public function __construct(driver_interface $db, $tags_table)
	{
		$this->db = $db;
		$this->tags_table = $tags_table;
	}

	/**
	* Load tag by ID.
	*
	* @param int $id
	* @return $this|null
	*/
	public function load($id)
	{
		$sql = 'SELECT *
			FROM ' . $this->tags_table . '
			WHERE tag_id = ' . (int) $id;
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			return null;
		}

		$this->data = $row;

		return $this;
	}

	/**
	* Load tag by slug.
	*
	* @param string $slug
	* @return $this|null
	*/
	public function load_by_slug($slug)
	{
		$sql = 'SELECT *
			FROM ' . $this->tags_table . "
			WHERE tag_slug = '" . $this->db->sql_escape((string) $slug) . "'";
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			return null;
		}

		$this->data = $row;

		return $this;
	}

	/**
	* Import raw database row into entity.
	*
	* @param array $data
	* @return $this
	*/
	public function import(array $data)
	{
		$this->data = $data;

		return $this;
	}

	/**
	* Insert a new tag into the database.
	*
	* @return $this
	*/
	public function insert()
	{
		$sql_ary = [
			'tag_name'		=> $this->get_name(),
			'tag_slug'		=> $this->get_slug(),
			'post_count'	=> $this->get_post_count(),
		];

		$sql = 'INSERT INTO ' . $this->tags_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);

		$this->data['tag_id'] = (int) $this->db->sql_nextid();

		return $this;
	}

	public function get_id()
	{
		return isset($this->data['tag_id']) ? (int) $this->data['tag_id'] : 0;
	}

	public function get_name()
	{
		return isset($this->data['tag_name']) ? (string) $this->data['tag_name'] : '';
	}

	public function set_name($name)
	{
		$this->data['tag_name'] = trim((string) $name);

		return $this;
	}

	public function get_slug()
	{
		return isset($this->data['tag_slug']) ? (string) $this->data['tag_slug'] : '';
	}

	public function set_slug($slug)
	{
		$this->data['tag_slug'] = trim((string) $slug);

		return $this;
	}

	public function get_post_count()
	{
		return isset($this->data['post_count']) ? (int) $this->data['post_count'] : 0;
	}

	public function set_post_count($count)
	{
		$this->data['post_count'] = max(0, (int) $count);

		return $this;
	}
}
