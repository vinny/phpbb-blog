<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog;

/**
* Blog extension base class
*/
class ext extends \phpbb\extension\base
{
	/** Post status constants */
	public const POST_STATUS_DRAFT = 0;
	public const POST_STATUS_PUBLISHED = 1;

	/** Comment status constants */
	public const COMMENT_STATUS_PENDING = 0;
	public const COMMENT_STATUS_APPROVED = 1;
	public const COMMENT_STATUS_REJECTED = 2;

	/** Cache key constants */
	public const CACHE_KEY_CATEGORIES = '_vinny_blog_categories';
	public const CACHE_KEY_TAGS = '_vinny_blog_tags';
	public const CACHE_KEY_ARCHIVE = '_vinny_blog_archive';
	public const CACHE_KEY_RECENT = '_vinny_blog_recent';
	public const CACHE_KEY_FEED_RSS = '_vinny_blog_feed_rss';
	public const CACHE_KEY_FEED_ATOM = '_vinny_blog_feed_atom';

	/**
	* Check whether the extension can be enabled.
	*
	* @return bool
	*/
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.0', '>=')
			&& phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}

	/**
	* Enable blog notifications during extension activation.
	*
	* @param mixed $old_state
	* @return mixed
	*/
	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$notification_manager = $this->container->get('notification_manager');
			$notification_manager->enable_notifications('vinny.blog.notification.type.blog_comment');
			$notification_manager->enable_notifications('vinny.blog.notification.type.blog_comment_reply');

			return 'notification';
		}

		return parent::enable_step($old_state);
	}

	/**
	* Disable blog notifications when the extension is disabled.
	*
	* @param mixed $old_state
	* @return mixed
	*/
	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$notification_manager = $this->container->get('notification_manager');
			$notification_manager->disable_notifications('vinny.blog.notification.type.blog_comment');
			$notification_manager->disable_notifications('vinny.blog.notification.type.blog_comment_reply');

			return 'notification';
		}

		return parent::disable_step($old_state);
	}

	/**
	* Purge blog notifications when extension data is deleted.
	*
	* @param mixed $old_state
	* @return mixed
	*/
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$notification_manager = $this->container->get('notification_manager');
			$notification_manager->purge_notifications('vinny.blog.notification.type.blog_comment');
			$notification_manager->purge_notifications('vinny.blog.notification.type.blog_comment_reply');

			return 'notification';
		}

		return parent::purge_step($old_state);
	}
}
