<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\controller;

use phpbb\config\config;
use phpbb\language\language;
use phpbb\log\log_interface;
use phpbb\pagination;
use phpbb\request\request_interface;
use phpbb\template\template;
use phpbb\user;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\category as category_entity;
use vinny\blog\entity\post as post_entity;
use vinny\blog\ext;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\post as post_operator;

/**
* Blog ACP controller
*/
class acp
{
	/** @var config */
	protected $config;

	/** @var language */
	protected $language;

	/** @var log_interface */
	protected $log;

	/** @var pagination */
	protected $pagination;

	/** @var request_interface */
	protected $request;

	/** @var template */
	protected $template;

	/** @var user */
	protected $user;

	/** @var ContainerInterface */
	protected $container;

	/** @var post_operator */
	protected $post_operator;

	/** @var category_operator */
	protected $category_operator;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var string */
	protected $u_action = '';

	/**
	* Constructor
	*
	* @param config $config
	* @param language $language
	* @param log_interface $log
	* @param pagination $pagination
	* @param request_interface $request
	* @param template $template
	* @param user $user
	* @param ContainerInterface $container
	* @param post_operator $post_operator
	* @param category_operator $category_operator
	* @param string $root_path
	* @param string $php_ext
	*/
	public function __construct(
		config $config,
		language $language,
		log_interface $log,
		pagination $pagination,
		request_interface $request,
		template $template,
		user $user,
		ContainerInterface $container,
		post_operator $post_operator,
		category_operator $category_operator,
		$root_path,
		$php_ext
	)
	{
		$this->config = $config;
		$this->language = $language;
		$this->log = $log;
		$this->pagination = $pagination;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->container = $container;
		$this->post_operator = $post_operator;
		$this->category_operator = $category_operator;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* Set ACP module page URL.
	*
	* @param string $u_action
	* @return void
	*/
	public function set_page_url($u_action)
	{
		$this->u_action = $u_action;
	}

	/**
	* Display and save blog general settings.
	*
	* @return void
	*/
	public function manage_settings()
	{
		$form_key = 'vinny_blog_settings';
		add_form_key($form_key);

		$errors = [];

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key($form_key))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}

			$blog_title = trim($this->request->variable('vinny_blog_title', '', true));
			$posts_per_page = $this->request->variable('vinny_blog_posts_per_page', 10);

			if ($blog_title === '')
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_TITLE_EMPTY');
			}

			if ($posts_per_page < 1 || $posts_per_page > 100)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_POSTS_PER_PAGE');
			}

			if (empty($errors))
			{
				$this->config->set('vinny_blog_enabled', $this->request->variable('vinny_blog_enabled', 0));
				$this->config->set('vinny_blog_title', $blog_title);
				$this->config->set('vinny_blog_description', trim($this->request->variable('vinny_blog_description', '', true)));
				$this->config->set('vinny_blog_posts_per_page', $posts_per_page);
				$this->config->set('vinny_blog_comments_enabled', $this->request->variable('vinny_blog_comments_enabled', 0));
				$this->config->set('vinny_blog_comments_approval', $this->request->variable('vinny_blog_comments_approval', 0));

				$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_SETTINGS');

				trigger_error($this->language->lang('ACP_BLOG_SETTINGS_SAVED') . adm_back_link($this->u_action));
			}
		}

		$this->template->assign_vars([
			'S_ERROR'						=> !empty($errors),
			'ERROR_MSG'						=> implode('<br />', $errors),
			'VINNY_BLOG_ENABLED'			=> (bool) $this->config['vinny_blog_enabled'],
			'VINNY_BLOG_TITLE'				=> $this->config['vinny_blog_title'],
			'VINNY_BLOG_DESCRIPTION'		=> $this->config['vinny_blog_description'],
			'VINNY_BLOG_POSTS_PER_PAGE'		=> (int) $this->config['vinny_blog_posts_per_page'],
			'VINNY_BLOG_COMMENTS_ENABLED'	=> (bool) $this->config['vinny_blog_comments_enabled'],
			'VINNY_BLOG_COMMENTS_APPROVAL'	=> (bool) $this->config['vinny_blog_comments_approval'],
			'U_ACTION'						=> $this->u_action,
		]);
	}

	/**
	* Manage blog posts (list, add, edit, delete).
	*
	* @param int $id
	* @param string $mode
	* @return void
	*/
	public function manage_posts($id, $mode)
	{
		$action = $this->request->variable('action', '');
		$post_id = $this->request->variable('post_id', 0);

		switch ($action)
		{
			case 'add':
				$this->edit_post(0);
				return;

			case 'edit':
				$this->edit_post($post_id);
				return;

			case 'delete':
				$this->delete_post($id, $mode, $post_id);
				return;
		}

		$start = $this->request->variable('start', 0);
		$limit = 20;

		$posts = $this->post_operator->get_posts([], $limit, $start);
		$total_posts = $this->post_operator->count_posts([]);
		$categories = $this->category_operator->get_categories();

		foreach ($posts as $post)
		{
			$cat_id = $post->get_category_id();
			$cat_name = isset($categories[$cat_id]) ? $categories[$cat_id]->get_name() : $this->language->lang('ACP_BLOG_UNCATEGORIZED');

			$this->template->assign_block_vars('posts', [
				'POST_ID'		=> $post->get_id(),
				'TITLE'			=> $post->get_title(),
				'SLUG'			=> $post->get_slug(),
				'CATEGORY'		=> $cat_name,
				'S_PUBLISHED'	=> $post->is_published(),
				'S_STICKY'		=> $post->is_sticky(),
				'VIEWS'			=> $post->get_views(),
				'COMMENTS'		=> $post->get_comment_count(),
				'DATE'			=> $post->get_published_time() > 0
					? $this->user->format_date($post->get_published_time())
					: $this->user->format_date($post->get_created_time()),
				'U_EDIT'		=> $this->u_action . '&amp;action=edit&amp;post_id=' . $post->get_id(),
				'U_DELETE'		=> $this->u_action . '&amp;action=delete&amp;post_id=' . $post->get_id(),
			]);
		}

		$this->pagination->generate_template_pagination($this->u_action, 'pagination', 'start', $total_posts, $limit, $start);

		$this->template->assign_vars([
			'S_LIST_POSTS'	=> true,
			'TOTAL_POSTS'	=> $total_posts,
			'U_ADD_POST'	=> $this->u_action . '&amp;action=add',
		]);
	}

	/**
	* Add or edit a blog post.
	*
	* @param int $post_id
	* @return void
	*/
	protected function edit_post($post_id)
	{
		$is_edit = ($post_id > 0);
		$old_category_id = null;

		if ($is_edit)
		{
			$post = $this->post_operator->get_post($post_id);
			if (!$post)
			{
				trigger_error($this->language->lang('ACP_BLOG_ERROR_POST_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$old_category_id = $post->get_category_id();
		}
		else
		{
			/** @var post_entity $post */
			$post = $this->container->get('vinny.blog.entity.post');
		}

		$form_key = 'vinny_blog_post_form';
		add_form_key($form_key);

		$errors = [];
		$submit = $this->request->is_set_post('submit');

		$edit_data = $is_edit
			? $post->get_content_for_edit()
			: ['text' => '', 'allow_bbcode' => true, 'allow_urls' => true, 'allow_smilies' => true];

		$form_title = $post->get_title();
		$form_slug = $post->get_slug();
		$form_category_id = $post->get_category_id();
		$form_content = $edit_data['text'];
		$form_excerpt = $post->get_excerpt();
		$form_featured_image = $post->get_featured_image();
		$form_status = $is_edit ? $post->get_status() : ext::POST_STATUS_PUBLISHED;
		$form_sticky = $post->is_sticky();
		$form_comments_enabled = $post->are_comments_enabled();
		$form_comments_locked = $post->are_comments_locked();
		$form_allow_bbcode = $edit_data['allow_bbcode'];
		$form_allow_urls = $edit_data['allow_urls'];
		$form_allow_smilies = $edit_data['allow_smilies'];

		if ($submit)
		{
			if (!check_form_key($form_key))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}

			$form_title = trim($this->request->variable('post_title', '', true));
			$form_slug = trim($this->request->variable('post_slug', '', true));
			$form_category_id = $this->request->variable('category_id', 0);
			$form_content = $this->request->variable('post_content', '', true);
			$form_excerpt = trim($this->request->variable('post_excerpt', '', true));
			$form_featured_image = trim($this->request->variable('featured_image', '', true));
			$form_status = $this->request->variable('post_status', ext::POST_STATUS_DRAFT);
			$form_sticky = $this->request->variable('post_sticky', 0);
			$form_comments_enabled = $this->request->variable('comments_enabled', 0);
			$form_comments_locked = $this->request->variable('comments_locked', 0);
			$form_allow_bbcode = !$this->request->is_set_post('disable_bbcode');
			$form_allow_urls = !$this->request->is_set_post('disable_magic_url');
			$form_allow_smilies = !$this->request->is_set_post('disable_smilies');

			if ($form_title === '')
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_POST_TITLE_EMPTY');
			}

			if (trim($form_content) === '')
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_POST_CONTENT_EMPTY');
			}

			if (empty($errors))
			{
				$post->set_title($form_title)
					->set_slug($form_slug)
					->set_category_id($form_category_id)
					->set_content($form_content, $form_allow_bbcode, $form_allow_urls, $form_allow_smilies)
					->set_excerpt($form_excerpt)
					->set_featured_image($form_featured_image)
					->set_status($form_status)
					->set_sticky((bool) $form_sticky)
					->set_comments_enabled((bool) $form_comments_enabled)
					->set_comments_locked((bool) $form_comments_locked);

				if ($is_edit)
				{
					$this->post_operator->save_post($post, $old_category_id);
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_POST_UPDATED', false, [$post->get_title()]);
					trigger_error($this->language->lang('ACP_BLOG_POST_UPDATED') . adm_back_link($this->u_action));
				}
				else
				{
					$post->set_author_id((int) $this->user->data['user_id']);
					$this->post_operator->add_post($post);
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_POST_ADDED', false, [$post->get_title()]);
					trigger_error($this->language->lang('ACP_BLOG_POST_ADDED') . adm_back_link($this->u_action));
				}
			}
		}

		$categories = $this->category_operator->get_categories();
		foreach ($categories as $category)
		{
			$this->template->assign_block_vars('categories', [
				'ID'			=> $category->get_id(),
				'NAME'			=> $category->get_name(),
				'S_SELECTED'	=> ($category->get_id() === (int) $form_category_id),
			]);
		}

		$this->template->assign_vars([
			'S_EDIT_POST'			=> true,
			'S_IS_EDIT'				=> $is_edit,
			'S_ERROR'				=> !empty($errors),
			'ERROR_MSG'				=> implode('<br />', $errors),
			'POST_TITLE'			=> $form_title,
			'POST_SLUG'				=> $form_slug,
			'POST_CONTENT'			=> $form_content,
			'POST_EXCERPT'			=> $form_excerpt,
			'FEATURED_IMAGE'		=> $form_featured_image,
			'POST_STATUS'			=> (int) $form_status,
			'S_STATUS_DRAFT'		=> ((int) $form_status === ext::POST_STATUS_DRAFT),
			'S_STATUS_PUBLISHED'	=> ((int) $form_status === ext::POST_STATUS_PUBLISHED),
			'S_POST_STICKY'			=> (bool) $form_sticky,
			'S_COMMENTS_ENABLED'	=> (bool) $form_comments_enabled,
			'S_COMMENTS_LOCKED'		=> (bool) $form_comments_locked,
			'S_DISABLE_BBCODE'		=> !$form_allow_bbcode,
			'S_DISABLE_MAGIC_URL'	=> !$form_allow_urls,
			'S_DISABLE_SMILIES'		=> !$form_allow_smilies,
			'U_ACTION'				=> $this->u_action . '&amp;action=' . ($is_edit ? 'edit&amp;post_id=' . $post_id : 'add'),
			'U_BACK'				=> $this->u_action,
		]);
	}

	/**
	* Delete a blog post after confirmation.
	*
	* @param int $id
	* @param string $mode
	* @param int $post_id
	* @return void
	*/
	protected function delete_post($id, $mode, $post_id)
	{
		$post = $this->post_operator->get_post($post_id);
		if (!$post)
		{
			trigger_error($this->language->lang('ACP_BLOG_ERROR_POST_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (confirm_box(true))
		{
			$title = $post->get_title();
			$this->post_operator->delete_post($post_id);
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_POST_DELETED', false, [$title]);

			trigger_error($this->language->lang('ACP_BLOG_POST_DELETED') . adm_back_link($this->u_action));
		}
		else
		{
			confirm_box(false, $this->language->lang('ACP_BLOG_CONFIRM_DELETE_POST', $post->get_title()), build_hidden_fields([
				'i'			=> $id,
				'mode'		=> $mode,
				'action'	=> 'delete',
				'post_id'	=> $post_id,
			]));
		}
	}

	/**
	* Manage blog categories (list, add, edit, delete).
	*
	* @param int $id
	* @param string $mode
	* @return void
	*/
	public function manage_categories($id, $mode)
	{
		$action = $this->request->variable('action', '');
		$category_id = $this->request->variable('category_id', 0);

		switch ($action)
		{
			case 'add':
				$this->edit_category(0);
				return;

			case 'edit':
				$this->edit_category($category_id);
				return;

			case 'delete':
				$this->delete_category($id, $mode, $category_id);
				return;
		}

		$categories = $this->category_operator->get_categories(false);

		foreach ($categories as $category)
		{
			$this->template->assign_block_vars('categories', [
				'ID'			=> $category->get_id(),
				'NAME'			=> $category->get_name(),
				'SLUG'			=> $category->get_slug(),
				'DESCRIPTION'	=> $category->get_description(),
				'ORDER'			=> $category->get_order(),
				'POST_COUNT'	=> $category->get_post_count(),
				'U_EDIT'		=> $this->u_action . '&amp;action=edit&amp;category_id=' . $category->get_id(),
				'U_DELETE'		=> $this->u_action . '&amp;action=delete&amp;category_id=' . $category->get_id(),
			]);
		}

		$this->template->assign_vars([
			'S_LIST_CATEGORIES'	=> true,
			'U_ADD_CATEGORY'	=> $this->u_action . '&amp;action=add',
		]);
	}

	/**
	* Add or edit a blog category.
	*
	* @param int $category_id
	* @return void
	*/
	protected function edit_category($category_id)
	{
		$is_edit = ($category_id > 0);

		if ($is_edit)
		{
			$category = $this->category_operator->get_category($category_id);
			if (!$category)
			{
				trigger_error($this->language->lang('ACP_BLOG_ERROR_CATEGORY_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}
		}
		else
		{
			/** @var category_entity $category */
			$category = $this->container->get('vinny.blog.entity.category');
		}

		$form_key = 'vinny_blog_category_form';
		add_form_key($form_key);

		$errors = [];

		$form_name = $category->get_name();
		$form_slug = $category->get_slug();
		$form_description = $category->get_description();
		$form_order = $category->get_order();

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key($form_key))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}

			$form_name = trim($this->request->variable('category_name', '', true));
			$form_slug = trim($this->request->variable('category_slug', '', true));
			$form_description = trim($this->request->variable('category_description', '', true));
			$form_order = $this->request->variable('category_order', 0);

			if ($form_name === '')
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_CATEGORY_NAME_EMPTY');
			}

			if (empty($errors))
			{
				$category->set_name($form_name)
					->set_slug($form_slug)
					->set_description($form_description)
					->set_order($form_order);

				if ($is_edit)
				{
					$this->category_operator->save_category($category);
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_CATEGORY_UPDATED', false, [$category->get_name()]);
					trigger_error($this->language->lang('ACP_BLOG_CATEGORY_UPDATED') . adm_back_link($this->u_action));
				}
				else
				{
					$this->category_operator->add_category($category);
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_CATEGORY_ADDED', false, [$category->get_name()]);
					trigger_error($this->language->lang('ACP_BLOG_CATEGORY_ADDED') . adm_back_link($this->u_action));
				}
			}
		}

		$this->template->assign_vars([
			'S_EDIT_CATEGORY'		=> true,
			'S_IS_EDIT'				=> $is_edit,
			'S_ERROR'				=> !empty($errors),
			'ERROR_MSG'				=> implode('<br />', $errors),
			'CATEGORY_NAME'			=> $form_name,
			'CATEGORY_SLUG'			=> $form_slug,
			'CATEGORY_DESCRIPTION'	=> $form_description,
			'CATEGORY_ORDER'		=> (int) $form_order,
			'U_ACTION'				=> $this->u_action . '&amp;action=' . ($is_edit ? 'edit&amp;category_id=' . $category_id : 'add'),
			'U_BACK'				=> $this->u_action,
		]);
	}

	/**
	* Delete a blog category after confirmation.
	*
	* @param int $id
	* @param string $mode
	* @param int $category_id
	* @return void
	*/
	protected function delete_category($id, $mode, $category_id)
	{
		$category = $this->category_operator->get_category($category_id);
		if (!$category)
		{
			trigger_error($this->language->lang('ACP_BLOG_ERROR_CATEGORY_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (confirm_box(true))
		{
			$name = $category->get_name();
			$this->category_operator->delete_category($category_id);
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_CATEGORY_DELETED', false, [$name]);

			trigger_error($this->language->lang('ACP_BLOG_CATEGORY_DELETED') . adm_back_link($this->u_action));
		}
		else
		{
			confirm_box(false, $this->language->lang('ACP_BLOG_CONFIRM_DELETE_CATEGORY', $category->get_name()), build_hidden_fields([
				'i'				=> $id,
				'mode'			=> $mode,
				'action'		=> 'delete',
				'category_id'	=> $category_id,
			]));
		}
	}
}
