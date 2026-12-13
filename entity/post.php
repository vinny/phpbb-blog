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

use phpbb\config\config;
use phpbb\db\driver\driver_interface;
use vinny\blog\ext;

/**
* Blog post entity
*/
class post
{
	/** @var driver_interface */
	protected $db;

	/** @var config */
	protected $config;

	/** @var string */
	protected $posts_table;

	/** @var array */
	protected $data = [];

	/** @var array */
	protected $parse_warnings = [];

	/**
	* Constructor
	*
	* @param driver_interface $db
	* @param config $config
	* @param string $posts_table
	*/
	public function __construct(driver_interface $db, config $config, $posts_table)
	{
		$this->db = $db;
		$this->config = $config;
		$this->posts_table = $posts_table;
	}

	/**
	* Load post by ID.
	*
	* @param int $id
	* @return $this|null
	*/
	public function load($id)
	{
		$sql = 'SELECT *
			FROM ' . $this->posts_table . '
			WHERE post_id = ' . (int) $id;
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
	* Load post by slug.
	*
	* @param string $slug
	* @return $this|null
	*/
	public function load_by_slug($slug)
	{
		$sql = 'SELECT *
			FROM ' . $this->posts_table . "
			WHERE post_slug = '" . $this->db->sql_escape((string) $slug) . "'";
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
	* Insert a new post into the database.
	*
	* @return $this
	*/
	public function insert()
	{
		$sql_ary = $this->build_sql_array();

		$sql = 'INSERT INTO ' . $this->posts_table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
		$this->db->sql_query($sql);

		$this->data['post_id'] = (int) $this->db->sql_nextid();

		return $this;
	}

	/**
	* Update existing post in the database.
	*
	* @return $this
	*/
	public function save()
	{
		$sql_ary = $this->build_sql_array();

		$sql = 'UPDATE ' . $this->posts_table . '
			SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . '
			WHERE post_id = ' . $this->get_id();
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
			'category_id'		=> $this->get_category_id(),
			'author_id'			=> $this->get_author_id(),
			'post_title'		=> $this->get_title(),
			'post_slug'			=> $this->get_slug(),
			'post_content'		=> $this->get_content_raw(),
			'post_excerpt'		=> $this->get_excerpt(),
			'bbcode_uid'		=> $this->get_bbcode_uid(),
			'bbcode_bitfield'	=> $this->get_bbcode_bitfield(),
			'bbcode_options'	=> $this->get_bbcode_options(),
			'post_status'		=> $this->get_status(),
			'post_sticky'		=> (int) $this->is_sticky(),
			'comments_enabled'	=> (int) $this->are_comments_enabled(),
			'comments_locked'	=> (int) $this->are_comments_locked(),
			'comment_count'		=> $this->get_comment_count(),
			'post_views'		=> $this->get_views(),
			'meta_title'		=> $this->get_meta_title(),
			'meta_description'	=> $this->get_meta_description(),
			'post_created'		=> $this->get_created_time(),
			'post_updated'		=> $this->get_updated_time(),
			'post_published'	=> $this->get_published_time(),
		];
	}

	public function get_id()
	{
		return isset($this->data['post_id']) ? (int) $this->data['post_id'] : 0;
	}

	public function get_category_id()
	{
		return isset($this->data['category_id']) ? (int) $this->data['category_id'] : 0;
	}

	public function set_category_id($category_id)
	{
		$this->data['category_id'] = max(0, (int) $category_id);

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

	public function get_title()
	{
		return isset($this->data['post_title']) ? (string) $this->data['post_title'] : '';
	}

	public function set_title($title)
	{
		$this->data['post_title'] = trim((string) $title);

		return $this;
	}

	public function get_slug()
	{
		return isset($this->data['post_slug']) ? (string) $this->data['post_slug'] : '';
	}

	public function set_slug($slug)
	{
		$this->data['post_slug'] = trim((string) $slug);

		return $this;
	}

	public function get_content_raw()
	{
		return isset($this->data['post_content']) ? (string) $this->data['post_content'] : '';
	}

	/**
	* Parse and store post content with phpBB text formatter (BBCode, smilies, magic URLs).
	*
	* @param string $content
	* @param bool $allow_bbcode
	* @param bool $allow_urls
	* @param bool $allow_smilies
	* @return $this
	*/
	public function set_content($content, $allow_bbcode = true, $allow_urls = true, $allow_smilies = true)
	{
		$text = (string) $content;
		$uid = $bitfield = '';
		$options = 0;

		$this->parse_warnings = generate_text_for_storage($text, $uid, $bitfield, $options, $allow_bbcode, $allow_urls, $allow_smilies);

		if (empty($this->parse_warnings))
		{
			$this->data['post_content'] = $text;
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
	* Get post content formatted for HTML display.
	*
	* @return string
	*/
	public function get_content_for_display()
	{
		return generate_text_for_display(
			$this->get_content_raw(),
			$this->get_bbcode_uid(),
			$this->get_bbcode_bitfield(),
			$this->get_bbcode_options()
		);
	}

	/**
	* Get post content formatted for editing in textarea.
	*
	* @return array{text: string, allow_bbcode: bool, allow_smilies: bool, allow_urls: bool}
	*/
	public function get_content_for_edit()
	{
		return generate_text_for_edit(
			$this->get_content_raw(),
			$this->get_bbcode_uid(),
			$this->get_bbcode_options()
		);
	}

	public function get_excerpt()
	{
		return isset($this->data['post_excerpt']) ? (string) $this->data['post_excerpt'] : '';
	}

	public function set_excerpt($excerpt)
	{
		$this->data['post_excerpt'] = trim((string) $excerpt);

		return $this;
	}

	/**
	* Return explicit excerpt or auto-generated plain-text summary from content.
	*
	* @param int $max_length
	* @param string|null $rendered_html Optional pre-rendered HTML to avoid double parsing
	* @return string
	*/
	public function get_display_excerpt($max_length = 280, $rendered_html = null)
	{
		$excerpt = $this->get_excerpt();
		if ($excerpt !== '')
		{
			return $excerpt;
		}

		$html = ($rendered_html !== null) ? $rendered_html : $this->get_content_for_display();
		$plain = strip_tags($html);
		$plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$plain = preg_replace('/\s+/u', ' ', trim($plain));

		if (utf8_strlen($plain) <= $max_length)
		{
			return $plain;
		}

		return rtrim(utf8_substr($plain, 0, $max_length)) . '…';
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
		return isset($this->data['post_status']) ? (int) $this->data['post_status'] : ext::POST_STATUS_DRAFT;
	}

	public function set_status($status)
	{
		$status = (int) $status;
		$this->data['post_status'] = ($status === ext::POST_STATUS_PUBLISHED)
			? ext::POST_STATUS_PUBLISHED
			: ext::POST_STATUS_DRAFT;

		return $this;
	}

	public function is_published()
	{
		return $this->get_status() === ext::POST_STATUS_PUBLISHED;
	}

	public function is_sticky()
	{
		return !empty($this->data['post_sticky']);
	}

	public function set_sticky($sticky)
	{
		$this->data['post_sticky'] = (bool) $sticky;

		return $this;
	}

	public function are_comments_enabled()
	{
		return !isset($this->data['comments_enabled']) || !empty($this->data['comments_enabled']);
	}

	public function set_comments_enabled($enabled)
	{
		$this->data['comments_enabled'] = (bool) $enabled;

		return $this;
	}

	public function are_comments_locked()
	{
		return !empty($this->data['comments_locked']);
	}

	public function set_comments_locked($locked)
	{
		$this->data['comments_locked'] = (bool) $locked;

		return $this;
	}

	public function get_comment_count()
	{
		return isset($this->data['comment_count']) ? (int) $this->data['comment_count'] : 0;
	}

	public function set_comment_count($count)
	{
		$this->data['comment_count'] = max(0, (int) $count);

		return $this;
	}

	public function get_views()
	{
		return isset($this->data['post_views']) ? (int) $this->data['post_views'] : 0;
	}

	public function set_views($views)
	{
		$this->data['post_views'] = max(0, (int) $views);

		return $this;
	}

	public function get_meta_title()
	{
		return isset($this->data['meta_title']) ? (string) $this->data['meta_title'] : '';
	}

	public function set_meta_title($meta_title)
	{
		$this->data['meta_title'] = trim((string) $meta_title);

		return $this;
	}

	public function get_meta_description()
	{
		return isset($this->data['meta_description']) ? (string) $this->data['meta_description'] : '';
	}

	public function set_meta_description($meta_description)
	{
		$this->data['meta_description'] = trim((string) $meta_description);

		return $this;
	}

	public function get_created_time()
	{
		return isset($this->data['post_created']) ? (int) $this->data['post_created'] : 0;
	}

	public function set_created_time($timestamp)
	{
		$this->data['post_created'] = max(0, (int) $timestamp);

		return $this;
	}

	public function get_updated_time()
	{
		return isset($this->data['post_updated']) ? (int) $this->data['post_updated'] : 0;
	}

	public function set_updated_time($timestamp)
	{
		$this->data['post_updated'] = max(0, (int) $timestamp);

		return $this;
	}

	public function get_published_time()
	{
		return isset($this->data['post_published']) ? (int) $this->data['post_published'] : 0;
	}

	public function set_published_time($timestamp)
	{
		$this->data['post_published'] = max(0, (int) $timestamp);

		return $this;
	}
}
