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
use vinny\blog\ext;

/**
* Blog comment entity
*/
class comment
{
	/** @var driver_interface */
	protected $db;

	/** @var string */
	protected $comments_table;

	/** @var array */
	protected $data = [];

	/** @var array */
	protected $parse_warnings = [];

	/**
	* Constructor
	*
	* @param driver_interface $db
	* @param string $comments_table
	*/
	public function __construct(driver_interface $db, $comments_table)
	{
		$this->db = $db;
		$this->comments_table = $comments_table;
	}

	/**
	* Load comment by ID.
	*
	* @param int $id
	* @return $this|null
	*/
	public function load($id)
	{
		$sql = 'SELECT *
			FROM ' . $this->comments_table . '
			WHERE comment_id = ' . (int) $id;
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
	* Insert a new comment into the database.
	*
	* @return $this
	*/
	public function insert()
	{
		$sql_ary = $this->build_sql_array();

		$sql = 'INSERT INTO ' . $this->comments_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);

		$this->data['comment_id'] = (int) $this->db->sql_nextid();

		return $this;
	}

	/**
	* Update existing comment in the database.
	*
	* @return $this
	*/
	public function save()
	{
		$sql_ary = $this->build_sql_array();

		$sql = 'UPDATE ' . $this->comments_table . '
			SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . '
			WHERE comment_id = ' . $this->get_id();
		$this->db->sql_query($sql);

		return $this;
	}

	/**
	* Build SQL array from entity properties.
	*
	* @return array
	*/
	protected function build_sql_array()
	{
		return [
			'post_id'			=> $this->get_post_id(),
			'author_id'			=> $this->get_author_id(),
			'author_name'		=> $this->get_author_name(),
			'author_ip'			=> $this->get_author_ip(),
			'comment_text'		=> $this->get_text_raw(),
			'bbcode_uid'		=> $this->get_bbcode_uid(),
			'bbcode_bitfield'	=> $this->get_bbcode_bitfield(),
			'bbcode_options'	=> $this->get_bbcode_options(),
			'comment_status'	=> $this->get_status(),
			'comment_created'	=> $this->get_created_time(),
			'comment_updated'	=> $this->get_updated_time(),
			'approved_by'		=> $this->get_approved_by(),
			'approved_time'		=> $this->get_approved_time(),
			'comment_reported'	=> (int) $this->is_reported(),
			'report_reason'		=> $this->get_report_reason(),
			'reported_by'		=> $this->get_reported_by(),
			'reported_time'		=> $this->get_reported_time(),
		];
	}

	public function get_id()
	{
		return isset($this->data['comment_id']) ? (int) $this->data['comment_id'] : 0;
	}

	public function get_post_id()
	{
		return isset($this->data['post_id']) ? (int) $this->data['post_id'] : 0;
	}

	public function set_post_id($post_id)
	{
		$this->data['post_id'] = max(0, (int) $post_id);

		return $this;
	}

	public function get_author_id()
	{
		return isset($this->data['author_id']) ? (int) $this->data['author_id'] : 0;
	}

	public function set_author_id($author_id)
	{
		$this->data['author_id'] = max(0, (int) $author_id);

		return $this;
	}

	public function get_author_name()
	{
		return isset($this->data['author_name']) ? (string) $this->data['author_name'] : '';
	}

	public function set_author_name($author_name)
	{
		$this->data['author_name'] = trim((string) $author_name);

		return $this;
	}

	public function get_author_ip()
	{
		return isset($this->data['author_ip']) ? (string) $this->data['author_ip'] : '';
	}

	public function set_author_ip($ip)
	{
		$this->data['author_ip'] = trim((string) $ip);

		return $this;
	}

	public function get_text_raw()
	{
		return isset($this->data['comment_text']) ? (string) $this->data['comment_text'] : '';
	}

	/**
	* Parse and store comment text with phpBB text formatter.
	*
	* @param string $text
	* @param bool $allow_bbcode
	* @param bool $allow_urls
	* @param bool $allow_smilies
	* @return $this
	*/
	public function set_text($text, $allow_bbcode = true, $allow_urls = true, $allow_smilies = true)
	{
		$parsed = (string) $text;
		$uid = $bitfield = '';
		$options = 0;

		$this->parse_warnings = generate_text_for_storage($parsed, $uid, $bitfield, $options, $allow_bbcode, $allow_urls, $allow_smilies);

		if (empty($this->parse_warnings))
		{
			$this->data['comment_text'] = $parsed;
			$this->data['bbcode_uid'] = $uid;
			$this->data['bbcode_bitfield'] = $bitfield;
			$this->data['bbcode_options'] = (int) $options;
		}

		return $this;
	}

	/**
	* Return any warnings returned by generate_text_for_storage().
	*
	* @return array
	*/
	public function get_parse_warnings()
	{
		return $this->parse_warnings;
	}

	/**
	* Get comment text formatted for HTML display.
	*
	* @return string
	*/
	public function get_text_for_display()
	{
		return generate_text_for_display(
			$this->get_text_raw(),
			$this->get_bbcode_uid(),
			$this->get_bbcode_bitfield(),
			$this->get_bbcode_options()
		);
	}

	/**
	* Get comment text formatted for editing.
	*
	* @return array{text: string, allow_bbcode: bool, allow_smilies: bool, allow_urls: bool}
	*/
	public function get_text_for_edit()
	{
		return generate_text_for_edit(
			$this->get_text_raw(),
			$this->get_bbcode_uid(),
			$this->get_bbcode_options()
		);
	}

	public function get_bbcode_uid()
	{
		return isset($this->data['bbcode_uid']) ? (string) $this->data['bbcode_uid'] : '';
	}

	public function get_bbcode_bitfield()
	{
		return isset($this->data['bbcode_bitfield']) ? (string) $this->data['bbcode_bitfield'] : '';
	}

	public function get_bbcode_options()
	{
		return isset($this->data['bbcode_options']) ? (int) $this->data['bbcode_options'] : 7;
	}

	public function get_status()
	{
		return isset($this->data['comment_status']) ? (int) $this->data['comment_status'] : ext::COMMENT_STATUS_PENDING;
	}

	public function set_status($status)
	{
		$status = (int) $status;
		if (!in_array($status, [ext::COMMENT_STATUS_PENDING, ext::COMMENT_STATUS_APPROVED, ext::COMMENT_STATUS_REJECTED], true))
		{
			$status = ext::COMMENT_STATUS_PENDING;
		}
		$this->data['comment_status'] = $status;

		return $this;
	}

	public function is_pending()
	{
		return $this->get_status() === ext::COMMENT_STATUS_PENDING;
	}

	public function is_approved()
	{
		return $this->get_status() === ext::COMMENT_STATUS_APPROVED;
	}

	public function is_rejected()
	{
		return $this->get_status() === ext::COMMENT_STATUS_REJECTED;
	}

	public function get_created_time()
	{
		return isset($this->data['comment_created']) ? (int) $this->data['comment_created'] : 0;
	}

	public function set_created_time($timestamp)
	{
		$this->data['comment_created'] = max(0, (int) $timestamp);

		return $this;
	}

	public function get_updated_time()
	{
		return isset($this->data['comment_updated']) ? (int) $this->data['comment_updated'] : 0;
	}

	public function set_updated_time($timestamp)
	{
		$this->data['comment_updated'] = max(0, (int) $timestamp);

		return $this;
	}

	public function get_approved_by()
	{
		return isset($this->data['approved_by']) ? (int) $this->data['approved_by'] : 0;
	}

	public function set_approved_by($user_id)
	{
		$this->data['approved_by'] = max(0, (int) $user_id);

		return $this;
	}

	public function get_approved_time()
	{
		return isset($this->data['approved_time']) ? (int) $this->data['approved_time'] : 0;
	}

	public function set_approved_time($timestamp)
	{
		$this->data['approved_time'] = max(0, (int) $timestamp);

		return $this;
	}

	public function is_reported()
	{
		return !empty($this->data['comment_reported']);
	}

	public function set_reported($reported)
	{
		$this->data['comment_reported'] = (bool) $reported;

		return $this;
	}

	public function get_report_reason()
	{
		return isset($this->data['report_reason']) ? (string) $this->data['report_reason'] : '';
	}

	public function set_report_reason($reason)
	{
		$this->data['report_reason'] = utf8_substr(trim((string) $reason), 0, 255);

		return $this;
	}

	public function get_reported_by()
	{
		return isset($this->data['reported_by']) ? (int) $this->data['reported_by'] : 0;
	}

	public function set_reported_by($user_id)
	{
		$this->data['reported_by'] = max(0, (int) $user_id);

		return $this;
	}

	public function get_reported_time()
	{
		return isset($this->data['reported_time']) ? (int) $this->data['reported_time'] : 0;
	}

	public function set_reported_time($timestamp)
	{
		$this->data['reported_time'] = max(0, (int) $timestamp);

		return $this;
	}
}
