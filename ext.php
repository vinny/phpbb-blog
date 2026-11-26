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

	/**
	* Check whether or not the extension can be enabled.
	*
	* @return bool
	*/
	public function is_enableable()
	{
		$config = $this->container->get('config');

		return phpbb_version_compare($config['version'], '3.3.0', '>=')
			&& phpbb_version_compare(PHP_VERSION, '7.2.0', '>=');
	}
}
