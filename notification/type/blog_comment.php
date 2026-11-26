<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\notification\type;

use phpbb\controller\helper;
use phpbb\user_loader;

/**
* Blog comment moderation notification type
*/
class blog_comment extends \phpbb\notification\type\base
{
	/** @var helper */
	protected $helper;

	/** @var user_loader */
	protected $user_loader;

	/**
	* Set controller helper.
	*
	* @param helper $helper
	* @return void
	*/
	public function set_helper(helper $helper)
	{
		$this->helper = $helper;
	}

	/**
	* Set user loader.
	*
	* @param user_loader $user_loader
	* @return void
	*/
	public function set_user_loader(user_loader $user_loader)
	{
		$this->user_loader = $user_loader;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_type()
	{
		return 'vinny.blog.notification.type.blog_comment';
	}

	/**
	* Notification option settings for UCP.
	*
	* @var array
	*/
	public static $notification_option = [
		'lang'	=> 'NOTIFICATION_TYPE_BLOG_COMMENT',
		'group'	=> 'NOTIFICATION_GROUP_MODERATION',
	];

	/**
	* {@inheritdoc}
	*/
	public function is_available()
	{
		return $this->auth->acl_get('m_blog_comment') || $this->auth->acl_get('a_blog');
	}

	/**
	* {@inheritdoc}
	*/
	public static function get_item_id($data)
	{
		return (int) $data['comment_id'];
	}

	/**
	* {@inheritdoc}
	*/
	public static function get_item_parent_id($data)
	{
		return (int) $data['post_id'];
	}

	/**
	* Find moderators and administrators who can approve blog comments.
	*
	* @param array $data
	* @param array $options
	* @return array
	*/
	public function find_users_for_notification($data, $options = [])
	{
		$auth_users = $this->auth->acl_get_list(false, ['m_blog_comment', 'a_blog'], 0);
		$users = [];

		if (!empty($auth_users[0]))
		{
			foreach ($auth_users[0] as $user_ids)
			{
				$users = array_merge($users, $user_ids);
			}
		}

		$author_id = isset($data['author_id']) ? (int) $data['author_id'] : 0;
		$users = array_unique(array_map('intval', $users));
		$users = array_values(array_filter($users, function ($uid) use ($author_id) {
			return $uid > 0 && $uid !== ANONYMOUS && $uid !== $author_id;
		}));

		if (empty($users))
		{
			return [];
		}

		return $this->check_user_notification_options($users, $options);
	}

	/**
	* {@inheritdoc}
	*/
	public function users_to_query()
	{
		$author_id = (int) $this->get_data('author_id');

		return $author_id > 0 ? [$author_id] : [];
	}

	/**
	* {@inheritdoc}
	*/
	public function create_insert_array($data, $pre_insert_data = [])
	{
		$this->set_data('comment_id', (int) $data['comment_id']);
		$this->set_data('post_id', (int) $data['post_id']);
		$this->set_data('post_title', (string) $data['post_title']);
		$this->set_data('post_slug', (string) $data['post_slug']);
		$this->set_data('author_id', (int) $data['author_id']);
		$this->set_data('author_name', (string) $data['author_name']);

		return parent::create_insert_array($data, $pre_insert_data);
	}

	/**
	* {@inheritdoc}
	*/
	public function get_title()
	{
		$author_id = (int) $this->get_data('author_id');
		$username = ($author_id > 0 && $author_id !== ANONYMOUS)
			? $this->user_loader->get_username($author_id, 'no_profile')
			: $this->get_data('author_name');

		return $this->language->lang(
			'NOTIFICATION_BLOG_COMMENT_PENDING',
			$username,
			$this->get_data('post_title')
		);
	}

	/**
	* {@inheritdoc}
	*/
	public function get_url()
	{
		return $this->helper->route('vinny_blog_post', [
			'slug'	=> $this->get_data('post_slug'),
		]) . '#comments';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_avatar()
	{
		$author_id = (int) $this->get_data('author_id');

		return ($author_id > 0 && $author_id !== ANONYMOUS)
			? $this->user_loader->get_avatar($author_id, false, true)
			: '';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_email_template()
	{
		return false;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_email_template_variables()
	{
		return [];
	}
}
