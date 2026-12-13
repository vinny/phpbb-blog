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
use vinny\blog\operator\subscription as subscription_operator;

/**
* Blog subscribed post new comment notification type
*/
class blog_comment_reply extends \phpbb\notification\type\base
{
	/** @var helper */
	protected $helper;

	/** @var user_loader */
	protected $user_loader;

	/** @var subscription_operator */
	protected $subscription_operator;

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
	* Set subscription operator.
	*
	* @param subscription_operator $subscription_operator
	* @return void
	*/
	public function set_subscription_operator(subscription_operator $subscription_operator)
	{
		$this->subscription_operator = $subscription_operator;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_type()
	{
		return 'vinny.blog.notification.type.blog_comment_reply';
	}

	/**
	* Notification option settings for UCP.
	*
	* @var array
	*/
	public static $notification_option = [
		'lang'	=> 'NOTIFICATION_TYPE_BLOG_COMMENT_REPLY',
		'group'	=> 'NOTIFICATION_GROUP_POSTING',
	];

	/**
	* {@inheritdoc}
	*/
	public function is_available()
	{
		return $this->auth->acl_get('u_blog_view');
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
	* Find subscribed users who have permission to view the blog.
	*
	* @param array $data
	* @param array $options
	* @return array
	*/
	public function find_users_for_notification($data, $options = [])
	{
		$post_id = isset($data['post_id']) ? (int) $data['post_id'] : 0;
		$author_id = isset($data['author_id']) ? (int) $data['author_id'] : 0;

		$subscribers = $this->subscription_operator->get_subscriber_ids($post_id);
		$subscribers = array_values(array_filter($subscribers, function ($uid) use ($author_id) {
			return $uid > 0 && $uid !== ANONYMOUS && $uid !== $author_id;
		}));

		if (empty($subscribers))
		{
			return [];
		}

		$auth_users = $this->auth->acl_get_list($subscribers, 'u_blog_view', 0);
		$allowed = !empty($auth_users[0]['u_blog_view']) ? array_map('intval', $auth_users[0]['u_blog_view']) : [];

		if (empty($allowed))
		{
			return [];
		}

		return $this->check_user_notification_options($allowed, $options);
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
			'NOTIFICATION_BLOG_COMMENT_REPLY',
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
		]) . '#comment-' . (int) $this->get_data('comment_id');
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
