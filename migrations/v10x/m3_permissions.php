<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\migrations\v10x;

class m3_permissions extends \phpbb\db\migration\migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		$sql = 'SELECT auth_option_id
			FROM ' . ACL_OPTIONS_TABLE . "
			WHERE auth_option = 'a_blog'";
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return !empty($row);
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\vinny\blog\migrations\v10x\m2_initial_data'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_data()
	{
		return [
			// Add permissions
			['permission.add', ['u_blog_view']],
			['permission.add', ['u_blog_search']],
			['permission.add', ['u_blog_comment']],
			['permission.add', ['u_blog_comment_noapprove']],
			['permission.add', ['m_blog_comment']],
			['permission.add', ['a_blog']],

			// Assign admin permissions
			['permission.permission_set', ['ROLE_ADMIN_FULL', 'a_blog']],
			['permission.permission_set', ['ROLE_ADMIN_STANDARD', 'a_blog']],

			// Assign moderator permissions
			['permission.permission_set', ['ROLE_MOD_FULL', 'm_blog_comment']],
			['permission.permission_set', ['ROLE_MOD_STANDARD', 'm_blog_comment']],

			// Assign user role permissions
			['permission.permission_set', ['ROLE_USER_FULL', 'u_blog_view']],
			['permission.permission_set', ['ROLE_USER_FULL', 'u_blog_search']],
			['permission.permission_set', ['ROLE_USER_FULL', 'u_blog_comment']],
			['permission.permission_set', ['ROLE_USER_STANDARD', 'u_blog_view']],
			['permission.permission_set', ['ROLE_USER_STANDARD', 'u_blog_search']],
			['permission.permission_set', ['ROLE_USER_STANDARD', 'u_blog_comment']],

			// Assign default group permissions
			['permission.permission_set', ['GUESTS', 'u_blog_view', 'group']],
			['permission.permission_set', ['GUESTS', 'u_blog_search', 'group']],
			['permission.permission_set', ['REGISTERED', 'u_blog_view', 'group']],
			['permission.permission_set', ['REGISTERED', 'u_blog_search', 'group']],
			['permission.permission_set', ['REGISTERED', 'u_blog_comment', 'group']],
		];
	}
}
