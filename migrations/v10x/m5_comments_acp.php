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

class m5_comments_acp extends \phpbb\db\migration\migration
{
	/**
	* {@inheritdoc}
	*/
	public function effectively_installed()
	{
		$sql = 'SELECT module_id
			FROM ' . MODULES_TABLE . "
			WHERE module_class = 'acp'
				AND module_basename = '" . $this->db->sql_escape('\vinny\blog\acp\blog_module') . "'
				AND module_mode = 'comments'";
		$result = $this->db->sql_query($sql);
		$module_id = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		return $module_id > 0;
	}

	/**
	* {@inheritdoc}
	*/
	public static function depends_on()
	{
		return ['\vinny\blog\migrations\v10x\m4_comments_schema'];
	}

	/**
	* {@inheritdoc}
	*/
	public function update_data()
	{
		return [
			['module.add', [
				'acp',
				'ACP_BLOG_TITLE',
				[
					'module_basename'	=> '\vinny\blog\acp\blog_module',
					'modes'				=> ['comments'],
				],
			]],
		];
	}
}
