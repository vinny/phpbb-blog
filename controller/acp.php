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
use phpbb\notification\manager as notification_manager;
use phpbb\pagination;
use phpbb\request\request_interface;
use phpbb\template\template;
use phpbb\user;
use phpbb\user_loader;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vinny\blog\entity\category as category_entity;
use vinny\blog\entity\post as post_entity;
use vinny\blog\ext;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\comment as comment_operator;
use vinny\blog\operator\post as post_operator;
use vinny\blog\operator\subscription as subscription_operator;
use vinny\blog\operator\tag as tag_operator;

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

	/** @var notification_manager */
	protected $notification_manager;

	/** @var pagination */
	protected $pagination;

	/** @var request_interface */
	protected $request;

	/** @var template */
	protected $template;

	/** @var user */
	protected $user;

	/** @var user_loader */
	protected $user_loader;

	/** @var ContainerInterface */
	protected $container;

	/** @var post_operator */
	protected $post_operator;

	/** @var category_operator */
	protected $category_operator;

	/** @var comment_operator */
	protected $comment_operator;

	/** @var tag_operator */
	protected $tag_operator;

	/** @var subscription_operator */
	protected $subscription_operator;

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
	* @param notification_manager $notification_manager
	* @param pagination $pagination
	* @param request_interface $request
	* @param template $template
	* @param user $user
	* @param user_loader $user_loader
	* @param ContainerInterface $container
	* @param post_operator $post_operator
	* @param category_operator $category_operator
	* @param comment_operator $comment_operator
	* @param tag_operator $tag_operator
	* @param subscription_operator $subscription_operator
	* @param string $root_path
	* @param string $php_ext
	*/
	public function __construct(
		config $config,
		language $language,
		log_interface $log,
		notification_manager $notification_manager,
		pagination $pagination,
		request_interface $request,
		template $template,
		user $user,
		user_loader $user_loader,
		ContainerInterface $container,
		post_operator $post_operator,
		category_operator $category_operator,
		comment_operator $comment_operator,
		tag_operator $tag_operator,
		subscription_operator $subscription_operator,
		$root_path,
		$php_ext
	)
	{
		$this->config = $config;
		$this->language = $language;
		$this->log = $log;
		$this->notification_manager = $notification_manager;
		$this->pagination = $pagination;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->user_loader = $user_loader;
		$this->container = $container;
		$this->post_operator = $post_operator;
		$this->category_operator = $category_operator;
		$this->comment_operator = $comment_operator;
		$this->tag_operator = $tag_operator;
		$this->subscription_operator = $subscription_operator;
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

			$blog_title = utf8_encode_ucr(trim($this->request->variable('vinny_blog_title', '', true)));
			$blog_description = utf8_encode_ucr(trim($this->request->variable('vinny_blog_description', '', true)));
			$posts_per_page = $this->request->variable('vinny_blog_posts_per_page', 10);
			$comments_per_page = $this->request->variable('vinny_blog_comments_per_page', 20);
			$index_count = $this->request->variable('vinny_blog_index_count', 3);

			if (utf8_strlen($blog_title) > 255)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_TITLE_TOO_LONG');
			}

			if (utf8_strlen($blog_description) > 255)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_DESCRIPTION_TOO_LONG');
			}

			if ($posts_per_page < 1 || $posts_per_page > 100)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_POSTS_PER_PAGE');
			}

			if ($comments_per_page < 1 || $comments_per_page > 100)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_COMMENTS_PER_PAGE');
			}

			if ($index_count < 1 || $index_count > 10)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_INDEX_COUNT');
			}

			if (empty($errors))
			{
				$this->config->set('vinny_blog_enabled', $this->request->variable('vinny_blog_enabled', 0));
				$this->config->set('vinny_blog_title', $blog_title);
				$this->config->set('vinny_blog_description', $blog_description);
				$this->config->set('vinny_blog_posts_per_page', $posts_per_page);
				$this->config->set('vinny_blog_comments_per_page', $comments_per_page);
				$this->config->set('vinny_blog_comments_enabled', $this->request->variable('vinny_blog_comments_enabled', 0));
				$this->config->set('vinny_blog_comments_approval', $this->request->variable('vinny_blog_comments_approval', 0));
				$this->config->set('vinny_blog_index_block', $this->request->variable('vinny_blog_index_block', 0));
				$this->config->set('vinny_blog_index_count', $index_count);
				$this->config->set('vinny_blog_related_posts', $this->request->variable('vinny_blog_related_posts', 0));
				$this->config->set('vinny_blog_feeds_enabled', $this->request->variable('vinny_blog_feeds_enabled', 0));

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
			'VINNY_BLOG_COMMENTS_PER_PAGE'	=> isset($this->config['vinny_blog_comments_per_page']) ? (int) $this->config['vinny_blog_comments_per_page'] : 20,
			'VINNY_BLOG_COMMENTS_ENABLED'	=> (bool) $this->config['vinny_blog_comments_enabled'],
			'VINNY_BLOG_COMMENTS_APPROVAL'	=> (bool) $this->config['vinny_blog_comments_approval'],
			'VINNY_BLOG_INDEX_BLOCK'		=> !empty($this->config['vinny_blog_index_block']),
			'VINNY_BLOG_INDEX_COUNT'		=> isset($this->config['vinny_blog_index_count']) ? (int) $this->config['vinny_blog_index_count'] : 3,
			'VINNY_BLOG_RELATED_POSTS'		=> !isset($this->config['vinny_blog_related_posts']) || !empty($this->config['vinny_blog_related_posts']),
			'VINNY_BLOG_FEEDS_ENABLED'		=> !isset($this->config['vinny_blog_feeds_enabled']) || !empty($this->config['vinny_blog_feeds_enabled']),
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
				'S_SCHEDULED'	=> ($post->is_published() && $post->get_published_time() > time()),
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
		$preview = $this->request->is_set_post('preview');
		$preview_content = '';

		$edit_data = $is_edit
			? $post->get_content_for_edit()
			: ['text' => '', 'allow_bbcode' => true, 'allow_urls' => true, 'allow_smilies' => true];

		$form_title = $post->get_title();
		$form_slug = $post->get_slug();
		$form_category_id = $post->get_category_id();
		$form_content = $edit_data['text'];
		$form_excerpt = $post->get_excerpt();
		$form_meta_title = $post->get_meta_title();
		$form_meta_description = $post->get_meta_description();
		$form_tags = '';
		if ($is_edit)
		{
			$tag_names = [];
			foreach ($this->tag_operator->get_tags_for_post($post_id) as $tag)
			{
				$tag_names[] = $tag->get_name();
			}
			$form_tags = implode(', ', $tag_names);
		}
		$form_status = $is_edit ? $post->get_status() : ext::POST_STATUS_PUBLISHED;
		$form_published_at = '';
		if ($post->get_published_time() > 0)
		{
			$dt = $this->user->create_datetime('@' . $post->get_published_time());
			$dt->setTimezone($this->user->timezone);
			$form_published_at = $dt->format('Y-m-d\TH:i');
		}
		$form_sticky = $post->is_sticky();
		$form_comments_enabled = $post->are_comments_enabled();
		$form_comments_locked = $post->are_comments_locked();
		$form_allow_bbcode = $edit_data['allow_bbcode'];
		$form_allow_urls = $edit_data['allow_urls'];
		$form_allow_smilies = $edit_data['allow_smilies'];

		if ($submit || $preview)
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
			$form_tags = trim($this->request->variable('post_tags', '', true));
			$form_meta_title = trim($this->request->variable('meta_title', '', true));
			$form_meta_description = trim($this->request->variable('meta_description', '', true));
			$form_status = $this->request->variable('post_status', ext::POST_STATUS_DRAFT);
			$form_published_at = trim($this->request->variable('post_published_at', ''));
			$form_sticky = $this->request->variable('post_sticky', 0);
			$form_comments_enabled = $this->request->variable('comments_enabled', 0);
			$form_comments_locked = $this->request->variable('comments_locked', 0);
			$form_allow_bbcode = !$this->request->is_set_post('disable_bbcode');
			$form_allow_urls = !$this->request->is_set_post('disable_magic_url');
			$form_allow_smilies = !$this->request->is_set_post('disable_smilies');

			if ($preview && empty($errors))
			{
				$preview_text = $form_content;
				$uid = $bitfield = '';
				$options = 0;
				$preview_warnings = generate_text_for_storage($preview_text, $uid, $bitfield, $options, $form_allow_bbcode, $form_allow_urls, $form_allow_smilies);
				if (!empty($preview_warnings))
				{
					$errors = array_merge($errors, $preview_warnings);
				}
				else
				{
					$preview_content = generate_text_for_display($preview_text, $uid, $bitfield, $options);
				}
			}
			else if ($submit)
			{
				$encoded_title = utf8_encode_ucr($form_title);
				$encoded_excerpt = utf8_encode_ucr($form_excerpt);
				$encoded_meta_title = utf8_encode_ucr($form_meta_title);
				$encoded_meta_description = utf8_encode_ucr($form_meta_description);

				if ($form_title === '')
				{
					$errors[] = $this->language->lang('ACP_BLOG_ERROR_POST_TITLE_EMPTY');
				}
				else if (utf8_strlen($encoded_title) > 255)
				{
					$errors[] = $this->language->lang('ACP_BLOG_ERROR_POST_TITLE_TOO_LONG');
				}

				if (utf8_strlen($encoded_meta_title) > 255)
				{
					$errors[] = $this->language->lang('ACP_BLOG_ERROR_META_TITLE_TOO_LONG');
				}

				if (utf8_strlen($encoded_meta_description) > 255)
				{
					$errors[] = $this->language->lang('ACP_BLOG_ERROR_META_DESC_TOO_LONG');
				}

				if (trim($form_content) === '')
				{
					$errors[] = $this->language->lang('ACP_BLOG_ERROR_POST_CONTENT_EMPTY');
				}

				$categories_map = $this->category_operator->get_categories();
				if ($form_category_id > 0 && !isset($categories_map[$form_category_id]))
				{
					$errors[] = $this->language->lang('ACP_BLOG_ERROR_CATEGORY_NOT_FOUND');
				}

				$published_timestamp = 0;
				if ($form_published_at !== '')
				{
					$parsed_dt = \DateTime::createFromFormat('Y-m-d\TH:i', $form_published_at, $this->user->timezone);
					if ($parsed_dt === false)
					{
						$errors[] = $this->language->lang('ACP_BLOG_ERROR_PUBLISH_DATE');
					}
					else
					{
						$published_timestamp = $parsed_dt->getTimestamp();
						if ($published_timestamp <= 0 || $published_timestamp > 2147483647)
						{
							$errors[] = $this->language->lang('ACP_BLOG_ERROR_PUBLISH_DATE');
						}
					}
				}

				if (empty($errors))
				{
					$post->set_content($form_content, $form_allow_bbcode, $form_allow_urls, $form_allow_smilies);
					$parse_warnings = $post->get_parse_warnings();
					if (!empty($parse_warnings))
					{
						$errors = array_merge($errors, $parse_warnings);
					}
				}

				if (empty($errors))
				{
					$post->set_title($encoded_title)
						->set_slug($form_slug)
						->set_category_id($form_category_id)
						->set_excerpt($encoded_excerpt)
						->set_meta_title($encoded_meta_title)
						->set_meta_description($encoded_meta_description)
						->set_status($form_status)
						->set_published_time($published_timestamp)
						->set_sticky((bool) $form_sticky)
						->set_comments_enabled((bool) $form_comments_enabled)
						->set_comments_locked((bool) $form_comments_locked);

					if ($is_edit)
					{
						$this->post_operator->save_post($post, $old_category_id);
						$this->tag_operator->set_post_tags($post->get_id(), $form_tags);
						$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_POST_UPDATED', false, [$post->get_title()]);
						trigger_error($this->language->lang('ACP_BLOG_POST_UPDATED') . adm_back_link($this->u_action));
					}
					else
					{
						$post->set_author_id((int) $this->user->data['user_id']);
						$this->post_operator->add_post($post);
						$this->tag_operator->set_post_tags($post->get_id(), $form_tags);
						$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_POST_ADDED', false, [$post->get_title()]);
						trigger_error($this->language->lang('ACP_BLOG_POST_ADDED') . adm_back_link($this->u_action));
					}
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

		$this->language->add_lang('posting');

		if (!function_exists('display_custom_bbcodes'))
		{
			include($this->root_path . 'includes/functions_display.' . $this->php_ext);
		}
		display_custom_bbcodes();

		$this->template->assign_vars([
			'S_EDIT_POST'			=> true,
			'S_IS_EDIT'				=> $is_edit,
			'S_PREVIEW'				=> ($preview && $preview_content !== ''),
			'PREVIEW_CONTENT'		=> $preview_content,
			'S_BBCODE_ALLOWED'		=> true,
			'S_BBCODE_QUOTE'		=> true,
			'S_BBCODE_IMG'			=> true,
			'S_BBCODE_URL'			=> true,
			'S_BBCODE_FLASH'		=> false,
			'S_LINKS_ALLOWED'		=> true,
			'S_SMILIES_ALLOWED'		=> true,
			'S_ERROR'				=> !empty($errors),
			'ERROR_MSG'				=> implode('<br />', $errors),
			'POST_TITLE'			=> $form_title,
			'POST_SLUG'				=> $form_slug,
			'POST_CONTENT'			=> $form_content,
			'POST_EXCERPT'			=> $form_excerpt,
			'POST_TAGS'				=> $form_tags,
			'META_TITLE'			=> $form_meta_title,
			'META_DESCRIPTION'		=> $form_meta_description,
			'POST_STATUS'			=> (int) $form_status,
			'POST_PUBLISHED_AT'		=> $form_published_at,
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
			$comment_ids = $this->comment_operator->delete_comments_by_post($post_id);
			if (!empty($comment_ids))
			{
				$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', $comment_ids);
				$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment_reply', $comment_ids);
			}
			$this->subscription_operator->delete_by_post($post_id);
			$this->tag_operator->delete_tags_for_post($post_id);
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

			$encoded_name = utf8_encode_ucr($form_name);
			$encoded_description = utf8_encode_ucr($form_description);

			if ($form_name === '')
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_CATEGORY_NAME_EMPTY');
			}
			else if (utf8_strlen($encoded_name) > 255)
			{
				$errors[] = $this->language->lang('ACP_BLOG_ERROR_CATEGORY_NAME_TOO_LONG');
			}

			if (empty($errors))
			{
				$category->set_name($encoded_name)
					->set_slug($form_slug)
					->set_description($encoded_description)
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

	/**
	* Manage blog comments (moderation queue, approve, reject, delete).
	*
	* @param int $id
	* @param string $mode
	* @return void
	*/
	public function manage_comments($id, $mode)
	{
		$action = $this->request->variable('action', '');
		$comment_id = $this->request->variable('comment_id', 0);
		$filter_status = $this->request->variable('status', 'pending');

		if (!in_array($filter_status, ['pending', 'approved', 'rejected', 'reported', 'all'], true))
		{
			$filter_status = 'pending';
		}

		$back_url = $this->u_action . '&amp;status=' . $filter_status;

		switch ($action)
		{
			case 'dismiss_report':
				if (!check_link_hash($this->request->variable('hash', ''), 'acp_blog_comment_' . $comment_id))
				{
					trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($back_url), E_USER_WARNING);
				}

				$comment = $this->comment_operator->dismiss_report($comment_id);
				if (!$comment)
				{
					trigger_error($this->language->lang('ACP_BLOG_ERROR_COMMENT_NOT_FOUND') . adm_back_link($back_url), E_USER_WARNING);
				}

				$post = $this->post_operator->get_post($comment->get_post_id());
				$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_COMMENT_REPORT_DISMISSED', false, [$post ? $post->get_title() : $comment->get_post_id()]);

				trigger_error($this->language->lang('ACP_BLOG_COMMENT_REPORT_DISMISSED') . adm_back_link($back_url));
				return;

			case 'approve':
				$comment = $this->comment_operator->get_comment($comment_id);
				if (!$comment)
				{
					trigger_error($this->language->lang('ACP_BLOG_ERROR_COMMENT_NOT_FOUND') . adm_back_link($back_url), E_USER_WARNING);
				}

				if (confirm_box(true))
				{
					$this->comment_operator->approve_comment($comment_id, (int) $this->user->data['user_id']);
					$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', [$comment_id]);
					$post = $this->post_operator->get_post($comment->get_post_id());
					if ($post)
					{
						$this->notification_manager->add_notifications('vinny.blog.notification.type.blog_comment_reply', [
							'comment_id'	=> $comment_id,
							'post_id'		=> $post->get_id(),
							'post_title'	=> $post->get_title(),
							'post_slug'		=> $post->get_slug(),
							'author_id'		=> $comment->get_author_id(),
							'author_name'	=> $comment->get_author_name(),
						]);
					}
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_COMMENT_APPROVED', false, [$post ? $post->get_title() : $comment->get_post_id()]);

					trigger_error($this->language->lang('ACP_BLOG_COMMENT_APPROVED') . adm_back_link($back_url));
				}
				else
				{
					confirm_box(false, $this->language->lang('ACP_BLOG_CONFIRM_APPROVE_COMMENT'), build_hidden_fields([
						'i'				=> $id,
						'mode'			=> $mode,
						'action'		=> 'approve',
						'comment_id'	=> $comment_id,
						'status'		=> $filter_status,
					]));
				}
				return;

			case 'reject':
				$comment = $this->comment_operator->get_comment($comment_id);
				if (!$comment)
				{
					trigger_error($this->language->lang('ACP_BLOG_ERROR_COMMENT_NOT_FOUND') . adm_back_link($back_url), E_USER_WARNING);
				}

				if (confirm_box(true))
				{
					$this->comment_operator->reject_comment($comment_id, (int) $this->user->data['user_id']);
					$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', [$comment_id]);
					$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment_reply', [$comment_id]);
					$post = $this->post_operator->get_post($comment->get_post_id());
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_COMMENT_REJECTED', false, [$post ? $post->get_title() : $comment->get_post_id()]);

					trigger_error($this->language->lang('ACP_BLOG_COMMENT_REJECTED') . adm_back_link($back_url));
				}
				else
				{
					confirm_box(false, $this->language->lang('ACP_BLOG_CONFIRM_REJECT_COMMENT'), build_hidden_fields([
						'i'				=> $id,
						'mode'			=> $mode,
						'action'		=> 'reject',
						'comment_id'	=> $comment_id,
						'status'		=> $filter_status,
					]));
				}
				return;

			case 'delete':
				$comment = $this->comment_operator->get_comment($comment_id);
				if (!$comment)
				{
					trigger_error($this->language->lang('ACP_BLOG_ERROR_COMMENT_NOT_FOUND') . adm_back_link($back_url), E_USER_WARNING);
				}

				if (confirm_box(true))
				{
					$post = $this->post_operator->get_post($comment->get_post_id());
					$this->comment_operator->delete_comment($comment_id);
					$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', [$comment_id]);
					$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment_reply', [$comment_id]);
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_ACP_BLOG_COMMENT_DELETED', false, [$post ? $post->get_title() : $comment->get_post_id()]);

					trigger_error($this->language->lang('ACP_BLOG_COMMENT_DELETED') . adm_back_link($back_url));
				}
				else
				{
					confirm_box(false, $this->language->lang('ACP_BLOG_CONFIRM_DELETE_COMMENT'), build_hidden_fields([
						'i'				=> $id,
						'mode'			=> $mode,
						'action'		=> 'delete',
						'comment_id'	=> $comment_id,
						'status'		=> $filter_status,
					]));
				}
				return;
		}

		$status_map = [
			'pending'	=> ext::COMMENT_STATUS_PENDING,
			'approved'	=> ext::COMMENT_STATUS_APPROVED,
			'rejected'	=> ext::COMMENT_STATUS_REJECTED,
		];

		$filters = [];
		if ($filter_status === 'reported')
		{
			$filters['reported_only'] = true;
		}
		else if (isset($status_map[$filter_status]))
		{
			$filters['status'] = $status_map[$filter_status];
		}

		$start = max(0, $this->request->variable('start', 0));
		$limit = 20;

		$comments = $this->comment_operator->get_comments($filters, $limit, $start, 'DESC');
		$total_filtered = $this->comment_operator->count_comments($filters);

		$user_ids = [];
		$post_ids = [];
		foreach ($comments as $comment)
		{
			if ($comment->get_author_id() > 0)
			{
				$user_ids[] = $comment->get_author_id();
			}
			if ($comment->get_reported_by() > 0)
			{
				$user_ids[] = $comment->get_reported_by();
			}
			$post_ids[] = $comment->get_post_id();
		}

		$post_titles = [];
		if (!empty($post_ids))
		{
			foreach ($this->post_operator->get_posts_by_ids($post_ids) as $post)
			{
				$post_titles[$post->get_id()] = $post->get_title();
			}
		}

		if (!empty($user_ids))
		{
			$this->user_loader->load_users(array_unique($user_ids));
		}

		foreach ($comments as $comment)
		{
			$hash = generate_link_hash('acp_blog_comment_' . $comment->get_id());
			$author_full = ($comment->get_author_id() > 0 && $comment->get_author_id() !== ANONYMOUS)
				? $this->user_loader->get_username($comment->get_author_id(), 'full')
				: $comment->get_author_name();
			$reporter_full = ($comment->get_reported_by() > 0 && $comment->get_reported_by() !== ANONYMOUS)
				? $this->user_loader->get_username($comment->get_reported_by(), 'full')
				: '';

			$this->template->assign_block_vars('comments', [
				'ID'				=> $comment->get_id(),
				'AUTHOR_FULL'		=> $author_full,
				'AUTHOR_IP'			=> $comment->get_author_ip(),
				'TEXT'				=> $comment->get_text_for_display(),
				'POST_TITLE'		=> isset($post_titles[$comment->get_post_id()]) ? $post_titles[$comment->get_post_id()] : '#' . $comment->get_post_id(),
				'DATE'				=> $this->user->format_date($comment->get_created_time()),
				'S_PENDING'			=> $comment->is_pending(),
				'S_APPROVED'		=> $comment->is_approved(),
				'S_REJECTED'		=> $comment->is_rejected(),
				'S_REPORTED'		=> $comment->is_reported(),
				'REPORT_REASON'		=> $comment->get_report_reason(),
				'REPORTER_FULL'		=> $reporter_full,
				'U_APPROVE'			=> $back_url . '&amp;action=approve&amp;comment_id=' . $comment->get_id(),
				'U_REJECT'			=> $back_url . '&amp;action=reject&amp;comment_id=' . $comment->get_id(),
				'U_DISMISS_REPORT'	=> $back_url . '&amp;action=dismiss_report&amp;comment_id=' . $comment->get_id() . '&amp;hash=' . $hash,
				'U_DELETE'			=> $back_url . '&amp;action=delete&amp;comment_id=' . $comment->get_id(),
			]);
		}

		$this->pagination->generate_template_pagination($back_url, 'pagination', 'start', $total_filtered, $limit, $start);

		$pending_count = $this->comment_operator->count_comments(['status' => ext::COMMENT_STATUS_PENDING]);
		$approved_count = $this->comment_operator->count_comments(['status' => ext::COMMENT_STATUS_APPROVED]);
		$rejected_count = $this->comment_operator->count_comments(['status' => ext::COMMENT_STATUS_REJECTED]);
		$reported_count = $this->comment_operator->count_comments(['reported_only' => true]);

		$this->template->assign_vars([
			'FILTER_STATUS'		=> $filter_status,
			'PENDING_COUNT'		=> $pending_count,
			'APPROVED_COUNT'	=> $approved_count,
			'REJECTED_COUNT'	=> $rejected_count,
			'REPORTED_COUNT'	=> $reported_count,
			'ALL_COUNT'			=> $pending_count + $approved_count + $rejected_count,
			'U_FILTER_PENDING'	=> $this->u_action . '&amp;status=pending',
			'U_FILTER_APPROVED'	=> $this->u_action . '&amp;status=approved',
			'U_FILTER_REJECTED'	=> $this->u_action . '&amp;status=rejected',
			'U_FILTER_REPORTED'	=> $this->u_action . '&amp;status=reported',
			'U_FILTER_ALL'		=> $this->u_action . '&amp;status=all',
		]);
	}
}
