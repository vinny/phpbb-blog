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
use vinny\blog\entity\tag as tag_entity;
use vinny\blog\ext;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\comment as comment_operator;
use vinny\blog\operator\post as post_operator;
use vinny\blog\operator\subscription as subscription_operator;
use vinny\blog\operator\tag as tag_operator;
use vinny\blog\service\seo as seo_service;
use vinny\blog\service\view_counter;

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

	/** @var tag_operator */
	protected $tag_operator;

	/** @var subscription_operator */
	protected $subscription_operator;

	/** @var seo_service */
	protected $seo_service;

	/** @var view_counter */
	protected $view_counter;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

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
	* @param tag_operator $tag_operator
	* @param subscription_operator $subscription_operator
	* @param seo_service $seo_service
	* @param view_counter $view_counter
	* @param string $root_path
	* @param string $php_ext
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
		comment_operator $comment_operator,
		tag_operator $tag_operator,
		subscription_operator $subscription_operator,
		seo_service $seo_service,
		view_counter $view_counter,
		$root_path,
		$php_ext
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
		$this->tag_operator = $tag_operator;
		$this->subscription_operator = $subscription_operator;
		$this->seo_service = $seo_service;
		$this->view_counter = $view_counter;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* Display blog index (paginated list of published posts).
	*
	* @return Response
	*/
	public function index()
	{
		$this->check_access();

		return $this->render_post_list();
	}

	/**
	* Search published blog posts by keyword.
	*
	* @throws http_exception
	* @return Response
	*/
	public function search()
	{
		$this->check_access();

		if (!$this->auth->acl_get('u_blog_search'))
		{
			throw new http_exception(403, 'BLOG_SEARCH_NO_PERMISSION');
		}

		$query = trim($this->request->variable('q', '', true));

		return $this->render_post_list(null, null, 0, 0, 0, $query);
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
	* Display published posts filtered by tag slug.
	*
	* @param string $slug
	* @return Response
	*/
	public function tag($slug)
	{
		$this->check_access();

		$tag = $this->tag_operator->get_tag_by_slug($slug);
		if (!$tag)
		{
			throw new http_exception(404, 'BLOG_TAG_NOT_FOUND');
		}

		return $this->render_post_list(null, $tag);
	}

	/**
	* Display published posts archived by year, optional month, and optional day.
	*
	* @param int $year
	* @param int $month
	* @param int $day
	* @return Response
	*/
	public function archive($year, $month = 0, $day = 0)
	{
		$this->check_access();

		$year = (int) $year;
		$month = (int) $month;
		$day = (int) $day;

		if ($year < 1970 || $year > 2100 || $month < 0 || $month > 12 || $day < 0 || $day > 31)
		{
			throw new http_exception(404, 'BLOG_ARCHIVE_NOT_FOUND');
		}

		if ($day > 0 && ($month === 0 || !checkdate($month, $day, $year)))
		{
			throw new http_exception(404, 'BLOG_ARCHIVE_NOT_FOUND');
		}

		return $this->render_post_list(null, null, $year, $month, $day);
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
		$is_scheduled = ($post && $post->is_published() && $post->get_published_time() > time());
		if (!$post || ((!$post->is_published() || $is_scheduled) && !$this->auth->acl_get('a_blog')))
		{
			throw new http_exception(404, 'BLOG_POST_NOT_FOUND');
		}

		$views = $post->get_views();
		if ($post->is_published() && !$is_scheduled && $this->view_counter->record_view($post->get_id()))
		{
			$views++;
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

		$this->assign_sidebar($categories, $category ? $category->get_id() : 0);

		$post_tags = $this->tag_operator->get_tags_for_post($post->get_id());
		foreach ($post_tags as $tag)
		{
			$this->template->assign_block_vars('post_tags', [
				'NAME'	=> $tag->get_name(),
				'U_TAG'	=> $this->helper->route('vinny_blog_tag', ['slug' => $tag->get_slug()]),
			]);
		}

		$related_enabled = !isset($this->config['vinny_blog_related_posts']) || !empty($this->config['vinny_blog_related_posts']);
		if ($related_enabled)
		{
			$related_ids = $this->tag_operator->get_related_post_ids($post->get_id(), $post->get_category_id(), 4);
			$related_posts = $this->post_operator->get_posts_by_ids($related_ids);
			foreach ($related_posts as $related)
			{
				$this->template->assign_block_vars('related_posts', [
					'TITLE'	=> $related->get_title(),
					'DATE'	=> $this->user->format_date($related->get_published_time() ?: $related->get_created_time()),
					'U_VIEW'=> $this->helper->route('vinny_blog_post', ['slug' => $related->get_slug()]),
				]);
			}
		}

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
		$comment_limit = max(1, isset($this->config['vinny_blog_comments_per_page']) ? (int) $this->config['vinny_blog_comments_per_page'] : 20);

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
			$this->template->assign_block_vars('blog_comments', [
				'ID'				=> $comment->get_id(),
				'AUTHOR_FULL'		=> $comment->get_author_id() > 0 && $comment->get_author_id() !== ANONYMOUS
					? $this->user_loader->get_username($comment->get_author_id(), 'full')
					: $comment->get_author_name(),
				'DATE'				=> $this->user->format_date($comment->get_created_time()),
				'TEXT'				=> $comment->get_text_for_display(),
				'S_REPORTED'		=> $comment->is_reported(),
				'REPORT_REASON'		=> $is_comment_mod ? $comment->get_report_reason() : '',
				'U_REPORT'			=> ($this->user->data['is_registered'] && !$comment->is_reported())
					? $this->helper->route('vinny_blog_comment_report', ['id' => $comment->get_id()])
					: '',
				'U_DISMISS_REPORT'	=> ($is_comment_mod && $comment->is_reported())
					? $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'dismiss_report'])
					: '',
				'U_REJECT'			=> $is_comment_mod
					? $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'reject'])
					: '',
				'U_DELETE'			=> $is_comment_mod
					? $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'delete'])
					: '',
			]);
		}

		foreach ($pending_comments as $comment)
		{
			$this->template->assign_block_vars('blog_pending_comments', [
				'ID'			=> $comment->get_id(),
				'AUTHOR_FULL'	=> $comment->get_author_id() > 0 && $comment->get_author_id() !== ANONYMOUS
					? $this->user_loader->get_username($comment->get_author_id(), 'full')
					: $comment->get_author_name(),
				'DATE'			=> $this->user->format_date($comment->get_created_time()),
				'TEXT'			=> $comment->get_text_for_display(),
				'U_APPROVE'		=> $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'approve']),
				'U_REJECT'		=> $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'reject']),
				'U_DELETE'		=> $this->helper->route('vinny_blog_comment_moderate', ['id' => $comment->get_id(), 'action' => 'delete']),
			]);
		}

		$comment_draft = '';
		$comment_preview = '';

		if ($can_comment)
		{
			$this->language->add_lang('posting');

			if (!function_exists('display_custom_bbcodes'))
			{
				include($this->root_path . 'includes/functions_display.' . $this->php_ext);
			}
			display_custom_bbcodes();

			if ($this->request->is_set_post('preview') && check_form_key('vinny_blog_comment'))
			{
				$comment_draft = $this->request->variable('message', '', true);
				if (trim($comment_draft) !== '')
				{
					$preview_text = $comment_draft;
					$uid = $bitfield = '';
					$options = 0;
					$preview_warnings = generate_text_for_storage($preview_text, $uid, $bitfield, $options, true, true, true);
					if (empty($preview_warnings))
					{
						$comment_preview = generate_text_for_display($preview_text, $uid, $bitfield, $options);
					}
				}
			}

			add_form_key('vinny_blog_comment');
		}

		$post_url = $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]);
		$this->pagination->generate_template_pagination($post_url, 'pagination', 'start', $total_comments, $comment_limit, $comment_start);

		$rendered_content = $post->get_content_for_display();
		$reading_minutes = $this->seo_service->estimate_reading_time($rendered_content);
		$canonical_url = $this->make_absolute_url($post_url);
		$author_plain = $this->user_loader->get_username($post->get_author_id(), 'username');

		$seo_meta = $this->seo_service->build_post_meta(
			$post,
			$canonical_url,
			$author_plain,
			$this->config['sitename'],
			$category ? $category->get_name() : ''
		);

		$adjacent = $this->post_operator->get_adjacent_posts($post);

		$can_subscribe = !empty($this->user->data['is_registered'])
			&& empty($this->user->data['is_bot'])
			&& $post->is_published()
			&& !$is_scheduled
			&& $comments_enabled;
		$is_subscribed = $can_subscribe
			? $this->subscription_operator->is_subscribed($post->get_id(), (int) $this->user->data['user_id'])
			: false;
		$subscribe_hash = $can_subscribe ? generate_link_hash('vinny_blog_subscribe_' . $post->get_id()) : '';
		$u_subscribe_on = $can_subscribe
			? $this->helper->route('vinny_blog_subscribe', ['slug' => $post->get_slug(), 'action' => 'subscribe', 'hash' => $subscribe_hash])
			: '';
		$u_subscribe_off = $can_subscribe
			? $this->helper->route('vinny_blog_subscribe', ['slug' => $post->get_slug(), 'action' => 'unsubscribe', 'hash' => $subscribe_hash])
			: '';

		$this->template->assign_vars(array_merge($seo_meta, [
			'S_VINNY_BLOG_PAGE'				=> true,
			'S_VINNY_BLOG_SUBSCRIBED'		=> $is_subscribed,
			'U_VINNY_BLOG_SUBSCRIBE'		=> $can_subscribe ? ($is_subscribed ? $u_subscribe_off : $u_subscribe_on) : '',
			'U_VINNY_BLOG_SUBSCRIBE_TOGGLE'	=> $can_subscribe ? ($is_subscribed ? $u_subscribe_on : $u_subscribe_off) : '',
			'S_VINNY_BLOG_SUBSCRIBE_TITLE'	=> $is_subscribed ? $this->language->lang('BLOG_UNSUBSCRIBE_POST') : $this->language->lang('BLOG_SUBSCRIBE_POST'),
			'S_VINNY_BLOG_SUBSCRIBE_TOGGLE'	=> $is_subscribed ? $this->language->lang('BLOG_SUBSCRIBE_POST') : $this->language->lang('BLOG_UNSUBSCRIBE_POST'),
			'BLOG_TITLE'				=> $blog_title,
			'POST_ID'					=> $post->get_id(),
			'POST_TITLE'				=> $post->get_title(),
			'POST_CONTENT'				=> $rendered_content,
			'POST_AUTHOR_FULL'			=> $this->user_loader->get_username($post->get_author_id(), 'full'),
			'POST_DATE'					=> $this->user->format_date($post->get_published_time() ?: $post->get_created_time()),
			'POST_UPDATED'				=> $post->get_updated_time() > $post->get_published_time()
				? $this->user->format_date($post->get_updated_time())
				: '',
			'POST_CATEGORY_NAME'		=> $category ? $category->get_name() : '',
			'U_POST_CATEGORY'			=> $category
				? $this->helper->route('vinny_blog_category', ['slug' => $category->get_slug()])
				: '',
			'POST_READING_TIME'			=> $this->language->lang('BLOG_READING_TIME', $reading_minutes),
			'POST_VIEWS'				=> $this->language->lang('BLOG_TOTAL_VIEWS', $views),
			'S_POST_DRAFT'				=> !$post->is_published(),
			'S_POST_SCHEDULED'			=> $is_scheduled,
			'S_POST_STICKY'				=> $post->is_sticky(),
			'PREV_POST_TITLE'			=> $adjacent['prev'] ? $adjacent['prev']->get_title() : '',
			'U_PREV_POST'				=> $adjacent['prev']
				? $this->helper->route('vinny_blog_post', ['slug' => $adjacent['prev']->get_slug()])
				: '',
			'NEXT_POST_TITLE'			=> $adjacent['next'] ? $adjacent['next']->get_title() : '',
			'U_NEXT_POST'				=> $adjacent['next']
				? $this->helper->route('vinny_blog_post', ['slug' => $adjacent['next']->get_slug()])
				: '',
			'S_COMMENTS_ENABLED'		=> $comments_enabled,
			'S_COMMENTS_LOCKED'			=> $comments_locked,
			'S_CAN_COMMENT'				=> $can_comment,
			'S_COMMENT_MOD'				=> $is_comment_mod,
			'S_COMMENT_NEEDS_APPROVAL'	=> $comment_needs_approval,
			'S_BBCODE_ALLOWED'			=> $can_comment,
			'S_BBCODE_QUOTE'			=> true,
			'S_BBCODE_IMG'				=> false,
			'S_BBCODE_URL'				=> true,
			'S_BBCODE_FLASH'			=> false,
			'S_COMMENT_PREVIEW'			=> ($comment_preview !== ''),
			'COMMENT_PREVIEW'			=> $comment_preview,
			'COMMENT_DRAFT'				=> $comment_draft,
			'TOTAL_COMMENTS'			=> $this->language->lang('BLOG_TOTAL_COMMENTS', $total_comments),
			'U_COMMENT_ACTION'			=> $this->helper->route('vinny_blog_comment_add', ['slug' => $post->get_slug()]),
			'U_COMMENT_PREVIEW'			=> $post_url . '#comment-preview',
			'U_BLOG_INDEX'				=> $this->helper->route('vinny_blog_index'),
			'U_BLOG_FEED_RSS'			=> (!isset($this->config['vinny_blog_feeds_enabled']) || !empty($this->config['vinny_blog_feeds_enabled']))
				? $this->helper->route('vinny_blog_feed_rss')
				: '',
			'U_BLOG_FEED_ATOM'			=> (!isset($this->config['vinny_blog_feeds_enabled']) || !empty($this->config['vinny_blog_feeds_enabled']))
				? $this->helper->route('vinny_blog_feed_atom')
				: '',
		]));

		return $this->helper->render('@vinny_blog/blog_view.html', $seo_meta['META_TITLE']);
	}

	/**
	* Render paginated list of posts (index, category, tag, or archive).
	*
	* @param category_entity|null $active_category
	* @param tag_entity|null $active_tag
	* @param int $archive_year
	* @param int $archive_month
	* @param int $archive_day
	* @return Response
	*/
	protected function render_post_list(
		?category_entity $active_category = null,
		?tag_entity $active_tag = null,
		$archive_year = 0,
		$archive_month = 0,
		$archive_day = 0,
		$search_query = ''
	)
	{
		$start = max(0, $this->request->variable('start', 0));
		$limit = max(1, (int) $this->config['vinny_blog_posts_per_page']);

		$filters = ['published_only' => true];
		if ($active_category)
		{
			$filters['category_id'] = $active_category->get_id();
		}
		if ($active_tag)
		{
			$filters['tag_id'] = $active_tag->get_id();
		}
		if ($archive_year > 0)
		{
			$filters['year'] = $archive_year;
			if ($archive_month > 0)
			{
				$filters['month'] = $archive_month;
				if ($archive_day > 0)
				{
					$filters['day'] = $archive_day;
				}
			}
		}
		if ($search_query !== '')
		{
			$filters['search'] = $search_query;
		}

		$posts = $this->post_operator->get_posts($filters, $limit, $start);
		$total_posts = $this->post_operator->count_posts($filters);
		$categories = $this->category_operator->get_categories();

		$author_ids = [];
		$post_ids = [];
		foreach ($posts as $post)
		{
			$author_ids[] = $post->get_author_id();
			$post_ids[] = $post->get_id();
		}
		if (!empty($author_ids))
		{
			$this->user_loader->load_users(array_unique($author_ids));
		}

		$post_tags_map = $this->tag_operator->get_tags_for_posts($post_ids);

		foreach ($posts as $post)
		{
			$cat = isset($categories[$post->get_category_id()]) ? $categories[$post->get_category_id()] : null;
			$rendered_html = $post->get_content_for_display();
			$reading_minutes = $this->seo_service->estimate_reading_time($rendered_html);

			$this->template->assign_block_vars('blog_posts', [
				'ID'				=> $post->get_id(),
				'TITLE'				=> $post->get_title(),
				'EXCERPT'			=> $post->get_display_excerpt(280, $rendered_html),
				'AUTHOR_FULL'		=> $this->user_loader->get_username($post->get_author_id(), 'full'),
				'DATE'				=> $this->user->format_date($post->get_published_time() ?: $post->get_created_time()),
				'CATEGORY_NAME'		=> $cat ? $cat->get_name() : '',
				'U_CATEGORY'		=> $cat ? $this->helper->route('vinny_blog_category', ['slug' => $cat->get_slug()]) : '',
				'COMMENT_COUNT'		=> $this->language->lang('BLOG_TOTAL_COMMENTS', $post->get_comment_count()),
				'READING_TIME'		=> $this->language->lang('BLOG_READING_TIME', $reading_minutes),
				'VIEWS'				=> $this->language->lang('BLOG_TOTAL_VIEWS', $post->get_views()),
				'S_STICKY'			=> $post->is_sticky(),
				'U_VIEW'			=> $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]),
			]);

			if (!empty($post_tags_map[$post->get_id()]))
			{
				foreach ($post_tags_map[$post->get_id()] as $tag)
				{
					$this->template->assign_block_vars('blog_posts.tags', [
						'NAME'	=> $tag->get_name(),
						'U_TAG'	=> $this->helper->route('vinny_blog_tag', ['slug' => $tag->get_slug()]),
					]);
				}
			}
		}

		$blog_title = $this->config['vinny_blog_title'] ?: $this->language->lang('BLOG');
		$heading = $blog_title;
		$sub_desc = $this->config['vinny_blog_description'];

		if ($active_category)
		{
			$base_url = $this->helper->route('vinny_blog_category', ['slug' => $active_category->get_slug()]);
			$heading = $active_category->get_name();
			$sub_desc = $active_category->get_description();
			$page_title = $active_category->get_name() . ' - ' . $blog_title;
		}
		else if ($active_tag)
		{
			$base_url = $this->helper->route('vinny_blog_tag', ['slug' => $active_tag->get_slug()]);
			$heading = $this->language->lang('BLOG_TAG_HEADING', $active_tag->get_name());
			$sub_desc = '';
			$page_title = $heading . ' - ' . $blog_title;
		}
		else if ($archive_year > 0)
		{
			if ($archive_month > 0 && $archive_day > 0)
			{
				$base_url = $this->helper->route('vinny_blog_archive_day', [
					'year'	=> $archive_year,
					'month'	=> sprintf('%02d', $archive_month),
					'day'	=> sprintf('%02d', $archive_day),
				]);
				$ts = gmmktime(12, 0, 0, $archive_month, $archive_day, $archive_year);
				$label = $this->user->format_date($ts, 'F j, Y');
			}
			else if ($archive_month > 0)
			{
				$base_url = $this->helper->route('vinny_blog_archive_month', [
					'year'	=> $archive_year,
					'month'	=> sprintf('%02d', $archive_month),
				]);
				$label = $this->format_archive_label($archive_year, $archive_month);
			}
			else
			{
				$base_url = $this->helper->route('vinny_blog_archive_year', ['year' => $archive_year]);
				$label = (string) $archive_year;
			}
			$heading = $this->language->lang('BLOG_ARCHIVE_HEADING', $label);
			$sub_desc = '';
			$page_title = $heading . ' - ' . $blog_title;
		}
		else if ($search_query !== '')
		{
			$base_url = $this->helper->route('vinny_blog_search', ['q' => $search_query]);
			$heading = $this->language->lang('BLOG_SEARCH_HEADING', $search_query);
			$sub_desc = '';
			$page_title = $heading . ' - ' . $blog_title;
		}
		else
		{
			$base_url = $this->helper->route('vinny_blog_index');
			$page_title = $blog_title;
		}

		$this->pagination->generate_template_pagination($base_url, 'pagination', 'start', $total_posts, $limit, $start);

		$this->add_breadcrumb($blog_title, $this->helper->route('vinny_blog_index'));
		if ($active_category)
		{
			$this->add_breadcrumb($active_category->get_name(), $base_url);
		}
		else if ($active_tag || $archive_year > 0 || $search_query !== '')
		{
			$this->add_breadcrumb($heading, $base_url);
		}

		$this->assign_sidebar(
			$categories,
			$active_category ? $active_category->get_id() : 0,
			$active_tag ? $active_tag->get_id() : 0,
			$archive_year,
			$archive_month,
			$archive_day,
			$search_query
		);

		$seo_meta = $this->seo_service->build_index_meta(
			$page_title,
			$sub_desc ?: $this->config['sitename'],
			$this->make_absolute_url($base_url),
			$this->config['sitename']
		);

		$this->template->assign_vars(array_merge($seo_meta, [
			'S_VINNY_BLOG_PAGE'			=> true,
			'BLOG_TITLE'				=> $blog_title,
			'BLOG_HEADING'				=> $heading,
			'BLOG_SUB_DESCRIPTION'		=> $sub_desc,
			'S_IS_FILTERED'				=> ($active_category !== null || $active_tag !== null || $archive_year > 0 || $search_query !== ''),
			'S_IS_SEARCH'				=> ($search_query !== ''),
			'TOTAL_POSTS'				=> $this->language->lang('BLOG_TOTAL_POSTS', $total_posts),
			'PAGE_NUMBER'				=> $this->pagination->on_page($total_posts, $limit, $start),
			'U_BLOG_INDEX'				=> $this->helper->route('vinny_blog_index'),
			'U_BLOG_FEED_RSS'			=> (!isset($this->config['vinny_blog_feeds_enabled']) || !empty($this->config['vinny_blog_feeds_enabled']))
				? $this->helper->route('vinny_blog_feed_rss')
				: '',
			'U_BLOG_FEED_ATOM'			=> (!isset($this->config['vinny_blog_feeds_enabled']) || !empty($this->config['vinny_blog_feeds_enabled']))
				? $this->helper->route('vinny_blog_feed_atom')
				: '',
		]));

		return $this->helper->render('@vinny_blog/blog_index.html', $page_title);
	}

	/**
	* Populate all reusable sidebar blocks (categories, recent posts, tags, calendar, archives).
	*
	* @param category_entity[] $categories
	* @param int $active_category_id
	* @param int $active_tag_id
	* @param int $archive_year
	* @param int $archive_month
	* @param int $archive_day
	* @return void
	*/
	protected function assign_sidebar(
		array $categories,
		$active_category_id = 0,
		$active_tag_id = 0,
		$archive_year = 0,
		$archive_month = 0,
		$archive_day = 0,
		$search_query = ''
	)
	{
		$this->template->assign_vars([
			'S_CAN_SEARCH'		=> $this->auth->acl_get('u_blog_search'),
			'U_BLOG_SEARCH'		=> $this->helper->route('vinny_blog_search'),
			'BLOG_SEARCH_QUERY'	=> $search_query,
		]);
		// Categories
		foreach ($categories as $category)
		{
			$this->template->assign_block_vars('blog_categories', [
				'ID'			=> $category->get_id(),
				'NAME'			=> $category->get_name(),
				'POST_COUNT'	=> $category->get_post_count(),
				'S_ACTIVE'		=> ($category->get_id() === (int) $active_category_id),
				'U_CATEGORY'	=> $this->helper->route('vinny_blog_category', ['slug' => $category->get_slug()]),
			]);
		}

		// Recent posts (cached)
		$recent_posts = $this->post_operator->get_recent_posts(5);
		foreach ($recent_posts as $recent)
		{
			$this->template->assign_block_vars('blog_recent_posts', [
				'TITLE'		=> $recent->get_title(),
				'DATE'		=> $this->user->format_date($recent->get_published_time() ?: $recent->get_created_time(), 'M j, Y'),
				'U_VIEW'	=> $this->helper->route('vinny_blog_post', ['slug' => $recent->get_slug()]),
			]);
		}

		// Tags
		$all_tags = $this->tag_operator->get_tags();
		foreach ($all_tags as $tag)
		{
			$this->template->assign_block_vars('blog_tags', [
				'NAME'			=> $tag->get_name(),
				'POST_COUNT'	=> $tag->get_post_count(),
				'S_ACTIVE'		=> ($tag->get_id() === (int) $active_tag_id),
				'U_TAG'			=> $this->helper->route('vinny_blog_tag', ['slug' => $tag->get_slug()]),
			]);
		}

		// Archives (monthly list + calendar widget)
		$archives = $this->post_operator->get_archive_months();
		foreach ($archives as $item)
		{
			$this->template->assign_block_vars('blog_archives', [
				'LABEL'		=> $this->format_archive_label($item['year'], $item['month']),
				'COUNT'		=> $item['count'],
				'S_ACTIVE'	=> ($archive_year === $item['year'] && $archive_month === $item['month'] && $archive_day === 0),
				'U_ARCHIVE'	=> $this->helper->route('vinny_blog_archive_month', [
					'year'	=> $item['year'],
					'month'	=> sprintf('%02d', $item['month']),
				]),
			]);
		}

		$this->assign_calendar($archives, $archive_year, $archive_month, $archive_day);
	}

	/**
	* Build monthly archive calendar grid with clickable post days and prev/next month links.
	*
	* @param array $archives
	* @param int $archive_year
	* @param int $archive_month
	* @param int $archive_day
	* @return void
	*/
	protected function assign_calendar(array $archives, $archive_year = 0, $archive_month = 0, $archive_day = 0)
	{
		$cal_year = ($archive_year > 0 && $archive_month > 0) ? $archive_year : (int) gmdate('Y');
		$cal_month = ($archive_year > 0 && $archive_month > 0) ? $archive_month : (int) gmdate('n');

		$today_y = (int) gmdate('Y');
		$today_m = (int) gmdate('n');
		$today_d = (int) gmdate('j');

		$post_days = $this->post_operator->get_published_days_in_month($cal_year, $cal_month);
		$first_day_ts = gmmktime(12, 0, 0, $cal_month, 1, $cal_year);
		$start_weekday = (int) gmdate('w', $first_day_ts); // 0 = Sunday .. 6 = Saturday
		$days_in_month = (int) gmdate('t', $first_day_ts);

		$cells = [];
		for ($i = 0; $i < $start_weekday; $i++)
		{
			$cells[] = null;
		}
		for ($d = 1; $d <= $days_in_month; $d++)
		{
			$cells[] = $d;
		}
		while (count($cells) % 7 !== 0)
		{
			$cells[] = null;
		}

		$weeks = array_chunk($cells, 7);
		foreach ($weeks as $week)
		{
			$this->template->assign_block_vars('blog_calendar_weeks', []);

			foreach ($week as $day)
			{
				$count = ($day !== null && isset($post_days[$day])) ? $post_days[$day] : 0;

				$this->template->assign_block_vars('blog_calendar_weeks.days', [
					'DAY'			=> $day !== null ? $day : '',
					'S_EMPTY'		=> ($day === null),
					'S_TODAY'		=> ($day !== null && $cal_year === $today_y && $cal_month === $today_m && $day === $today_d),
					'S_ACTIVE'		=> ($day !== null && $cal_year === $archive_year && $cal_month === $archive_month && $day === $archive_day),
					'S_HAS_POSTS'	=> ($count > 0),
					'TITLE'			=> $count > 0 ? $this->language->lang('BLOG_CALENDAR_POSTS_ON_DAY', $count) : '',
					'U_DAY'			=> $count > 0
						? $this->helper->route('vinny_blog_archive_day', [
							'year'	=> $cal_year,
							'month'	=> sprintf('%02d', $cal_month),
							'day'	=> sprintf('%02d', $day),
						])
						: '',
				]);
			}
		}

		// Find nearest previous and next archive months that contain posts
		$current_ym = ($cal_year * 100) + $cal_month;
		$prev_archive = null;
		$next_archive = null;

		foreach ($archives as $item)
		{
			$ym = ($item['year'] * 100) + $item['month'];
			if ($ym < $current_ym && $prev_archive === null)
			{
				$prev_archive = $item;
			}
			if ($ym > $current_ym)
			{
				$next_archive = $item;
			}
		}

		$this->template->assign_vars([
			'CALENDAR_TITLE'		=> $this->format_archive_label($cal_year, $cal_month),
			'U_CALENDAR_MONTH'		=> $this->helper->route('vinny_blog_archive_month', [
				'year'	=> $cal_year,
				'month'	=> sprintf('%02d', $cal_month),
			]),
			'U_CALENDAR_PREV'		=> $prev_archive
				? $this->helper->route('vinny_blog_archive_month', [
					'year'	=> $prev_archive['year'],
					'month'	=> sprintf('%02d', $prev_archive['month']),
				])
				: '',
			'CALENDAR_PREV_LABEL'	=> $prev_archive ? $this->format_archive_label($prev_archive['year'], $prev_archive['month']) : '',
			'U_CALENDAR_NEXT'		=> $next_archive
				? $this->helper->route('vinny_blog_archive_month', [
					'year'	=> $next_archive['year'],
					'month'	=> sprintf('%02d', $next_archive['month']),
				])
				: '',
			'CALENDAR_NEXT_LABEL'	=> $next_archive ? $this->format_archive_label($next_archive['year'], $next_archive['month']) : '',
		]);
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
	* Format an archive year/month label using phpBB localized month names.
	*
	* @param int $year
	* @param int $month
	* @return string
	*/
	protected function format_archive_label($year, $month)
	{
		$ts = gmmktime(12, 0, 0, $month, 1, $year);

		return $this->user->format_date($ts, 'F Y');
	}

	/**
	* Convert a relative phpBB route URL to an absolute, session-free URL for canonical/OG tags.
	*
	* @param string $url
	* @return string
	*/
	protected function make_absolute_url($url)
	{
		$url = html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8');
		$url = preg_replace('/([?&])sid=[0-9a-f]+(&|$)/i', '$1', $url);
		$url = rtrim((string) $url, '?&');

		if (preg_match('#^https?://#i', $url))
		{
			return $url;
		}

		return rtrim(generate_board_url(), '/') . '/' . ltrim($url, './');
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
