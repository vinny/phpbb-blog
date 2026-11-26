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
* Blog category entity
*/
class category
{
	/** @var driver_interface */
	protected $db;

	/** @var string */
	protected $categories_table;

	/** @var array */
	protected $data = [];

	/**
	* Constructor
	*
	* @param driver_interface $db
	* @param string $categories_table
	*/
	public function __construct(driver_interface $db, $categories_table)
	{
		$this->db = $db;
		$this->categories_table = $categories_table;
	}

	/**
	* Load category by ID.
	*
	* @param int $id
	* @return $this|null
	*/
	public function load($id)
	{
		$sql = 'SELECT *
			FROM ' . $this->categories_table . '
			WHERE category_id = ' . (int) $id;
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
	* Load category by slug.
	*
	* @param string $slug
	* @return $this|null
	*/
	public function load_by_slug($slug)
	{
		$sql = 'SELECT *
			FROM ' . $this->categories_table . "
			WHERE category_slug = '" . $this->db->sql_escape((string) $slug) . "'";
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
	* Insert a new category into the database.
	*
	* @return $this
	*/
	public function insert()
	{
		$sql_ary = [
			'category_name'			=> $this->get_name(),
			'category_slug'			=> $this->get_slug(),
			'category_description'	=> $this->get_description(),
			'category_order'		=> $this->get_order(),
			'post_count'			=> $this->get_post_count(),
		];

		$sql = 'INSERT INTO ' . $this->categories_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);

		$this->data['category_id'] = (int) $this->db->sql_nextid();

		return $this;
	}

	/**
	* Update existing category in the database.
	*
	* @return $this
	*/
	public function save()
	{
		$sql_ary = [
			'category_name'			=> $this->get_name(),
			'category_slug'			=> $this->get_slug(),
			'category_description'	=> $this->get_description(),
			'category_order'		=> $this->get_order(),
			'post_count'			=> $this->get_post_count(),
		];

		$sql = 'UPDATE ' . $this->categories_table . '
			SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . '
			WHERE category_id = ' . $this->get_id();
		$this->db->sql_query($sql);

		return $this;
	}

	/**
	* Export raw data array.
	*
	* @return array
	*/
	public function to_array()
	{
		return [
			'category_id'			=> $this->get_id(),
			'category_name'			=> $this->get_name(),
			'category_slug'			=> $this->get_slug(),
			'category_description'	=> $this->get_description(),
			'category_order'		=> $this->get_order(),
			'post_count'			=> $this->get_post_count(),
		];
	}

	public function get_id()
	{
		return isset($this->data['category_id']) ? (int) $this->data['category_id'] : 0;
	}

	public function get_name()
	{
		return isset($this->data['category_name']) ? (string) $this->data['category_name'] : '';
	}

	public function set_name($name)
	{
		$this->data['category_name'] = trim((string) $name);

		return $this;
	}

	public function get_slug()
	{
		return isset($this->data['category_slug']) ? (string) $this->data['category_slug'] : '';
	}

	public function set_slug($slug)
	{
		$this->data['category_slug'] = trim((string) $slug);

		return $this;
	}

	public function get_description()
	{
		return isset($this->data['category_description']) ? (string) $this->data['category_description'] : '';
	}

	public function set_description($description)
	{
		$this->data['category_description'] = trim((string) $description);

		return $this;
	}

	public function get_order()
	{
		return isset($this->data['category_order']) ? (int) $this->data['category_order'] : 0;
	}

	public function set_order($order)
	{
		$this->data['category_order'] = max(0, (int) $order);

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
