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

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\exception\http_exception;
use phpbb\language\language;
use phpbb\pagination;
use phpbb\request\request_interface;
use phpbb\template\template;
use phpbb\user;
use phpbb\user_loader;
use Symfony\Component\HttpFoundation\Response;
use vinny\blog\entity\category as category_entity;
use vinny\blog\ext;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\comment as comment_operator;
use vinny\blog\operator\post as post_operator;

/**
* Blog frontend controller
*/
class main
{
	/** @var auth */
	protected $auth;

	/** @var config */
	protected $config;

	/** @var helper */
	protected $helper;

	/** @var language */
	protected $language;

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

	/** @var post_operator */
	protected $post_operator;

	/** @var category_operator */
	protected $category_operator;

	/** @var comment_operator */
	protected $comment_operator;

	/**
	* Constructor
	*
	* @param auth $auth
	* @param config $config
	* @param helper $helper
	* @param language $language
	* @param pagination $pagination
	* @param request_interface $request
	* @param template $template
	* @param user $user
	* @param user_loader $user_loader
	* @param post_operator $post_operator
	* @param category_operator $category_operator
	* @param comment_operator $comment_operator
	*/
	public function __construct(
		auth $auth,
		config $config,
		helper $helper,
		language $language,
		pagination $pagination,
		request_interface $request,
		template $template,
		user $user,
		user_loader $user_loader,
		post_operator $post_operator,
		category_operator $category_operator,
		comment_operator $comment_operator
	)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->pagination = $pagination;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->user_loader = $user_loader;
		$this->post_operator = $post_operator;
		$this->category_operator = $category_operator;
		$this->comment_operator = $comment_operator;
	}

	/**
	* Display blog index (paginated list of published posts).
	*
	* @return Response
	*/
	public function index()
	{
		$this->check_access();

		return $this->render_post_list(null);
	}

	/**
	* Display published posts filtered by category slug.
	*
	* @param string $slug
	* @return Response
	*/
	public function category($slug)
	{
		$this->check_access();

		$category = $this->category_operator->get_category_by_slug($slug);
		if (!$category)
		{
			throw new http_exception(404, 'BLOG_CATEGORY_NOT_FOUND');
		}

		return $this->render_post_list($category);
	}

	/**
	* Display a single blog post by slug.
	*
	* @param string $slug
	* @return Response
	*/
	public function view($slug)
	{
		$this->check_access();

		$post = $this->post_operator->get_post_by_slug($slug);
		if (!$post || (!$post->is_published() && !$this->auth->acl_get('a_blog')))
		{
			throw new http_exception(404, 'BLOG_POST_NOT_FOUND');
		}

		$this->user_loader->load_users([$post->get_author_id()]);
		$categories = $this->category_operator->get_categories();
		$category = isset($categories[$post->get_category_id()]) ? $categories[$post->get_category_id()] : null;

		$blog_title = $this->config['vinny_blog_title'] ?: $this->language->lang('BLOG');

		$this->add_breadcrumb($blog_title, $this->helper->route('vinny_blog_index'));
		if ($category)
		{
			$this->add_breadcrumb(
				$category->get_name(),
				$this->helper->route('vinny_blog_category', ['slug' => $category->get_slug()])
			);
		}
		$this->add_breadcrumb(
			$post->get_title(),
			$this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()])
		);

		$this->assign_categories($categories, $category ? $category->get_id() : 0);

		$is_comment_mod = $this->auth->acl_get('m_blog_comment') || $this->auth->acl_get('a_blog');
		$comments_enabled = !empty($this->config['vinny_blog_comments_enabled']) && $post->are_comments_enabled();
		$comments_locked = $post->are_comments_locked();
		$can_comment = $comments_enabled
			&& !$comments_locked
			&& $post->is_published()
			&& $this->user->data['is_registered']
			&& ($this->auth->acl_get('u_blog_comment')
				|| $this->auth->acl_get('u_blog_comment_noapprove')
				|| $this->auth->acl_get('a_blog'));

		$comment_needs_approval = !empty($this->config['vinny_blog_comments_approval'])
			&& !$this->auth->acl_get('u_blog_comment_noapprove')
			&& !$is_comment_mod;

		$comment_start = max(0, $this->request->variable('start', 0));
		$comment_limit = 20;

		$approved_comments = $this->comment_operator->get_comments([
			'post_id'	=> $post->get_id(),
			'status'	=> ext::COMMENT_STATUS_APPROVED,
		], $comment_limit, $comment_start, 'ASC');

		$total_comments = $this->comment_operator->count_comments([
			'post_id'	=> $post->get_id(),
			'status'	=> ext::COMMENT_STATUS_APPROVED,
		]);

		$pending_comments = $is_comment_mod
			? $this->comment_operator->get_comments([
				'post_id'	=> $post->get_id(),
				'status'	=> ext::COMMENT_STATUS_PENDING,
			], 50, 0, 'ASC')
			: [];

		$comment_user_ids = [];
		foreach (array_merge($approved_comments, $pending_comments) as $comment)
		{
			if ($comment->get_author_id() > 0)
			{
				$comment_user_ids[] = $comment->get_author_id();
			}
		}
		if (!empty($comment_user_ids))
		{
			$this->user_loader->load_users(array_unique($comment_user_ids));
		}

		foreach ($approved_comments as $comment)
		{
			$hash = $is_comment_mod ? generate_link_hash('vinny_blog_comment_' . $comment->get_id()) : '';

			$this->template->assign_block_vars('blog_comments', [
				'ID'			=> $comment->get_id(),
				'AUTHOR_FULL'	=> $comment->get_author_id() > 0 && $comment->get_author_id() !== ANONYMOUS
					? $this->user_loader->get_username($comment->get_author_id(), 'full')
					: $comment->get_author_name(),
				'AVATAR'		=> $comment->get_author_id() > 0 && $comment->get_author_id() !== ANONYMOUS
					? $this->user_loader->get_avatar($comment->get_author_id())
					: '',
				'DATE'			=> $this->user->format_date($comment->get_created_time()),
				'TEXT'			=> $comment->get_text_for_display(),
				'U_REJECT'		=> $is_comment_mod
					? $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'reject', 'hash' => $hash])
					: '',
				'U_DELETE'		=> $is_comment_mod
					? $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'delete', 'hash' => $hash])
					: '',
			]);
		}

		foreach ($pending_comments as $comment)
		{
			$hash = generate_link_hash('vinny_blog_comment_' . $comment->get_id());

			$this->template->assign_block_vars('blog_pending_comments', [
				'ID'			=> $comment->get_id(),
				'AUTHOR_FULL'	=> $comment->get_author_id() > 0 && $comment->get_author_id() !== ANONYMOUS
					? $this->user_loader->get_username($comment->get_author_id(), 'full')
					: $comment->get_author_name(),
				'DATE'			=> $this->user->format_date($comment->get_created_time()),
				'TEXT'			=> $comment->get_text_for_display(),
				'U_APPROVE'		=> $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'approve', 'hash' => $hash]),
				'U_REJECT'		=> $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'reject', 'hash' => $hash]),
				'U_DELETE'		=> $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'delete', 'hash' => $hash]),
			]);
		}

		if ($can_comment)
		{
			add_form_key('vinny_blog_comment');
		}

		$post_url = $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]);
		$this->pagination->generate_template_pagination($post_url, 'pagination', 'start', $total_comments, $comment_limit, $comment_start);

		$this->template->assign_vars([
			'S_VINNY_BLOG_PAGE'			=> true,
			'BLOG_TITLE'				=> $blog_title,
			'POST_ID'					=> $post->get_id(),
			'POST_TITLE'				=> $post->get_title(),
			'POST_CONTENT'				=> $post->get_content_for_display(),
			'POST_FEATURED_IMAGE'		=> $post->get_featured_image(),
			'POST_AUTHOR_FULL'			=> $this->user_loader->get_username($post->get_author_id(), 'full'),
			'POST_DATE'					=> $this->user->format_date($post->get_published_time() ?: $post->get_created_time()),
			'POST_UPDATED'				=> $post->get_updated_time() > $post->get_published_time()
				? $this->user->format_date($post->get_updated_time())
				: '',
			'POST_CATEGORY_NAME'		=> $category ? $category->get_name() : '',
			'U_POST_CATEGORY'			=> $category
				? $this->helper->route('vinny_blog_category', ['slug' => $category->get_slug()])
				: '',
			'S_POST_DRAFT'				=> !$post->is_published(),
			'S_POST_STICKY'				=> $post->is_sticky(),
			'S_COMMENTS_ENABLED'		=> $comments_enabled,
			'S_COMMENTS_LOCKED'			=> $comments_locked,
			'S_CAN_COMMENT'				=> $can_comment,
			'S_COMMENT_MOD'				=> $is_comment_mod,
			'S_COMMENT_NEEDS_APPROVAL'	=> $comment_needs_approval,
			'TOTAL_COMMENTS'			=> $this->language->lang('BLOG_TOTAL_COMMENTS', $total_comments),
			'U_COMMENT_ACTION'			=> $this->helper->route('vinny_blog_comment_add', ['slug' => $post->get_slug()]),
			'U_BLOG_INDEX'				=> $this->helper->route('vinny_blog_index'),
		]);

		return $this->helper->render('@vinny_blog/blog_view.html', $post->get_title());
	}

	/**
	* Render paginated list of posts (index or category).
	*
	* @param category_entity|null $active_category
	* @return Response
	*/
	protected function render_post_list(category_entity $active_category = null)
	{
		$start = max(0, $this->request->variable('start', 0));
		$limit = max(1, (int) $this->config['vinny_blog_posts_per_page']);

		$filters = ['published_only' => true];
		if ($active_category)
		{
			$filters['category_id'] = $active_category->get_id();
		}

		$posts = $this->post_operator->get_posts($filters, $limit, $start);
		$total_posts = $this->post_operator->count_posts($filters);
		$categories = $this->category_operator->get_categories();

		$author_ids = [];
		foreach ($posts as $post)
		{
			$author_ids[] = $post->get_author_id();
		}
		if (!empty($author_ids))
		{
			$this->user_loader->load_users(array_unique($author_ids));
		}

		foreach ($posts as $post)
		{
			$cat = isset($categories[$post->get_category_id()]) ? $categories[$post->get_category_id()] : null;

			$this->template->assign_block_vars('blog_posts', [
				'ID'				=> $post->get_id(),
				'TITLE'				=> $post->get_title(),
				'EXCERPT'			=> $post->get_display_excerpt(),
				'FEATURED_IMAGE'	=> $post->get_featured_image(),
				'AUTHOR_FULL'		=> $this->user_loader->get_username($post->get_author_id(), 'full'),
				'DATE'				=> $this->user->format_date($post->get_published_time() ?: $post->get_created_time()),
				'CATEGORY_NAME'		=> $cat ? $cat->get_name() : '',
				'U_CATEGORY'		=> $cat ? $this->helper->route('vinny_blog_category', ['slug' => $cat->get_slug()]) : '',
				'COMMENT_COUNT'		=> $this->language->lang('BLOG_TOTAL_COMMENTS', $post->get_comment_count()),
				'S_STICKY'			=> $post->is_sticky(),
				'U_VIEW'			=> $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]),
			]);
		}

		$base_url = $active_category
			? $this->helper->route('vinny_blog_category', ['slug' => $active_category->get_slug()])
			: $this->helper->route('vinny_blog_index');

		$this->pagination->generate_template_pagination($base_url, 'pagination', 'start', $total_posts, $limit, $start);

		$blog_title = $this->config['vinny_blog_title'] ?: $this->language->lang('BLOG');
		$page_title = $active_category ? $active_category->get_name() . ' - ' . $blog_title : $blog_title;

		$this->add_breadcrumb($blog_title, $this->helper->route('vinny_blog_index'));
		if ($active_category)
		{
			$this->add_breadcrumb(
				$active_category->get_name(),
				$this->helper->route('vinny_blog_category', ['slug' => $active_category->get_slug()])
			);
		}

		$this->assign_categories($categories, $active_category ? $active_category->get_id() : 0);

		$this->template->assign_vars([
			'S_VINNY_BLOG_PAGE'			=> true,
			'BLOG_TITLE'				=> $blog_title,
			'BLOG_DESCRIPTION'			=> $this->config['vinny_blog_description'],
			'ACTIVE_CATEGORY_NAME'		=> $active_category ? $active_category->get_name() : '',
			'ACTIVE_CATEGORY_DESC'		=> $active_category ? $active_category->get_description() : '',
			'TOTAL_POSTS'				=> $this->language->lang('BLOG_TOTAL_POSTS', $total_posts),
			'PAGE_NUMBER'				=> $this->pagination->on_page($total_posts, $limit, $start),
			'U_BLOG_INDEX'				=> $this->helper->route('vinny_blog_index'),
		]);

		return $this->helper->render('@vinny_blog/blog_index.html', $page_title);
	}

	/**
	* Verify blog is enabled and user has view permission.
	*
	* @throws http_exception
	* @return void
	*/
	protected function check_access()
	{
		if (empty($this->config['vinny_blog_enabled']))
		{
			throw new http_exception(404, 'BLOG_DISABLED');
		}

		if (!$this->auth->acl_get('u_blog_view'))
		{
			throw new http_exception(403, 'BLOG_NO_PERMISSION');
		}
	}

	/**
	* Assign category list block variables for navigation.
	*
	* @param category_entity[] $categories
	* @param int $active_id
	* @return void
	*/
	protected function assign_categories(array $categories, $active_id = 0)
	{
		foreach ($categories as $category)
		{
			$this->template->assign_block_vars('blog_categories', [
				'ID'			=> $category->get_id(),
				'NAME'			=> $category->get_name(),
				'POST_COUNT'	=> $category->get_post_count(),
				'S_ACTIVE'		=> ($category->get_id() === (int) $active_id),
				'U_CATEGORY'	=> $this->helper->route('vinny_blog_category', ['slug' => $category->get_slug()]),
			]);
		}
	}

	/**
	* Append a breadcrumb item to phpBB's navlinks block.
	*
	* @param string $title
	* @param string $url
	* @return void
	*/
	protected function add_breadcrumb($title, $url)
	{
		$this->template->assign_block_vars('navlinks', [
			'FORUM_NAME'	=> $title,
			'U_VIEW_FORUM'	=> $url,
		]);
	}
}
