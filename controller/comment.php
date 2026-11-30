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
use phpbb\log\log_interface;
use phpbb\notification\manager as notification_manager;
use phpbb\request\request_interface;
use phpbb\template\template;
use phpbb\user;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use vinny\blog\entity\comment as comment_entity;
use vinny\blog\ext;
use vinny\blog\operator\comment as comment_operator;
use vinny\blog\operator\post as post_operator;

/**
* Blog comment controller
*/
class comment
{
	/** @var auth */
	protected $auth;

	/** @var config */
	protected $config;

	/** @var helper */
	protected $helper;

	/** @var language */
	protected $language;

	/** @var log_interface */
	protected $log;

	/** @var notification_manager */
	protected $notification_manager;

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

	/** @var comment_operator */
	protected $comment_operator;

	/**
	* Constructor
	*
	* @param auth $auth
	* @param config $config
	* @param helper $helper
	* @param language $language
	* @param log_interface $log
	* @param notification_manager $notification_manager
	* @param request_interface $request
	* @param template $template
	* @param user $user
	* @param ContainerInterface $container
	* @param post_operator $post_operator
	* @param comment_operator $comment_operator
	*/
	public function __construct(
		auth $auth,
		config $config,
		helper $helper,
		language $language,
		log_interface $log,
		notification_manager $notification_manager,
		request_interface $request,
		template $template,
		user $user,
		ContainerInterface $container,
		post_operator $post_operator,
		comment_operator $comment_operator
	)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->log = $log;
		$this->notification_manager = $notification_manager;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->container = $container;
		$this->post_operator = $post_operator;
		$this->comment_operator = $comment_operator;
	}

	/**
	* Submit a new comment on a blog post.
	*
	* @param string $slug
	* @throws http_exception
	* @return Response
	*/
	public function add($slug)
	{
		if (empty($this->config['vinny_blog_enabled']))
		{
			throw new http_exception(404, 'BLOG_DISABLED');
		}

		if (!$this->auth->acl_get('u_blog_view'))
		{
			throw new http_exception(403, 'BLOG_NO_PERMISSION');
		}

		$post = $this->post_operator->get_post_by_slug($slug);
		if (!$post || !$post->is_published())
		{
			throw new http_exception(404, 'BLOG_POST_NOT_FOUND');
		}

		if (empty($this->config['vinny_blog_comments_enabled']) || !$post->are_comments_enabled())
		{
			throw new http_exception(403, 'BLOG_COMMENTS_DISABLED');
		}

		if ($post->are_comments_locked())
		{
			throw new http_exception(403, 'BLOG_COMMENTS_LOCKED');
		}

		if (!$this->can_user_comment())
		{
			throw new http_exception(403, 'BLOG_COMMENT_NO_PERMISSION');
		}

		if (!check_form_key('vinny_blog_comment'))
		{
			throw new http_exception(400, 'FORM_INVALID');
		}

		$comment_text = trim($this->request->variable('comment_text', '', true));
		if ($comment_text === '')
		{
			throw new http_exception(400, 'BLOG_COMMENT_EMPTY');
		}

		// Enforce phpBB flood interval for non-moderators
		$flood_interval = (int) $this->config['flood_interval'];
		if ($flood_interval > 0 && !$this->auth->acl_get('m_blog_comment') && !$this->auth->acl_get('a_blog'))
		{
			$last_time = $this->comment_operator->get_last_comment_time((int) $this->user->data['user_id'], (string) $this->user->ip);
			if ($last_time > 0 && (time() - $last_time) < $flood_interval)
			{
				throw new http_exception(429, 'BLOG_COMMENT_FLOOD');
			}
		}

		$needs_approval = !empty($this->config['vinny_blog_comments_approval'])
			&& !$this->auth->acl_get('u_blog_comment_noapprove')
			&& !$this->auth->acl_get('m_blog_comment')
			&& !$this->auth->acl_get('a_blog');

		$status = $needs_approval ? ext::COMMENT_STATUS_PENDING : ext::COMMENT_STATUS_APPROVED;

		/** @var comment_entity $comment */
		$comment = $this->container->get('vinny.blog.entity.comment');
		$comment->set_post_id($post->get_id())
			->set_author_id((int) $this->user->data['user_id'])
			->set_author_name($this->user->data['username'])
			->set_author_ip($this->user->ip)
			->set_text($comment_text, true, true, true)
			->set_status($status);

		if (!$needs_approval)
		{
			$comment->set_approved_by((int) $this->user->data['user_id']);
		}

		$this->comment_operator->add_comment($comment);

		if ($needs_approval)
		{
			$this->notification_manager->add_notifications('vinny.blog.notification.type.blog_comment', [
				'comment_id'	=> $comment->get_id(),
				'post_id'		=> $post->get_id(),
				'post_title'	=> $post->get_title(),
				'post_slug'		=> $post->get_slug(),
				'author_id'		=> $comment->get_author_id(),
				'author_name'	=> $comment->get_author_name(),
			]);
		}

		$post_url = $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]) . '#comments';
		meta_refresh(3, $post_url);

		$message_key = $needs_approval ? 'BLOG_COMMENT_PENDING' : 'BLOG_COMMENT_ADDED';

		return $this->helper->message($message_key, [
			'<a href="' . $post_url . '">',
			'</a>',
		]);
	}

	/**
	* Moderate a comment directly from a post page (approve, reject, or delete).
	*
	* @param int $id
	* @param string $action
	* @throws http_exception
	* @return Response
	*/
	public function moderate($id, $action)
	{
		if (!$this->auth->acl_get('m_blog_comment') && !$this->auth->acl_get('a_blog'))
		{
			throw new http_exception(403, 'BLOG_COMMENT_MOD_NO_PERMISSION');
		}

		$comment_id = (int) $id;
		$hash = $this->request->variable('hash', '');
		if (!check_link_hash($hash, 'vinny_blog_comment_' . $comment_id))
		{
			throw new http_exception(400, 'FORM_INVALID');
		}

		$comment = $this->comment_operator->get_comment($comment_id);
		if (!$comment)
		{
			throw new http_exception(404, 'BLOG_COMMENT_NOT_FOUND');
		}

		$post = $this->post_operator->get_post($comment->get_post_id());
		$redirect_url = $post
			? $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]) . '#comments'
			: $this->helper->route('vinny_blog_index');

		switch ($action)
		{
			case 'approve':
				$this->comment_operator->approve_comment($comment_id, (int) $this->user->data['user_id']);
				$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', [$comment_id]);
				$this->log->add('mod', $this->user->data['user_id'], $this->user->ip, 'LOG_BLOG_COMMENT_APPROVED', false, [$post ? $post->get_title() : $comment->get_post_id()]);
				$message_key = 'BLOG_COMMENT_APPROVED';
				break;

			case 'reject':
				$this->comment_operator->reject_comment($comment_id, (int) $this->user->data['user_id']);
				$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', [$comment_id]);
				$this->log->add('mod', $this->user->data['user_id'], $this->user->ip, 'LOG_BLOG_COMMENT_REJECTED', false, [$post ? $post->get_title() : $comment->get_post_id()]);
				$message_key = 'BLOG_COMMENT_REJECTED';
				break;

			case 'delete':
				$this->comment_operator->delete_comment($comment_id);
				$this->notification_manager->delete_notifications('vinny.blog.notification.type.blog_comment', [$comment_id]);
				$this->log->add('mod', $this->user->data['user_id'], $this->user->ip, 'LOG_BLOG_COMMENT_DELETED', false, [$post ? $post->get_title() : $comment->get_post_id()]);
				$message_key = 'BLOG_COMMENT_DELETED';
				break;

			case 'dismiss_report':
				$this->comment_operator->dismiss_report($comment_id);
				$this->log->add('mod', $this->user->data['user_id'], $this->user->ip, 'LOG_BLOG_COMMENT_REPORT_DISMISSED', false, [$post ? $post->get_title() : $comment->get_post_id()]);
				$message_key = 'BLOG_COMMENT_REPORT_DISMISSED';
				break;

			default:
				throw new http_exception(400, 'BLOG_INVALID_ACTION');
		}

		meta_refresh(2, $redirect_url);

		return $this->helper->message($message_key, [
			'<a href="' . $redirect_url . '">',
			'</a>',
		]);
	}

	/**
	* Report a blog comment for moderator review.
	*
	* @param int $id
	* @throws http_exception
	* @return Response
	*/
	public function report($id)
	{
		if (empty($this->config['vinny_blog_enabled']))
		{
			throw new http_exception(404, 'BLOG_DISABLED');
		}

		if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_blog_view'))
		{
			throw new http_exception(403, 'BLOG_REPORT_NO_PERMISSION');
		}

		$comment_id = (int) $id;
		$comment = $this->comment_operator->get_comment($comment_id);
		if (!$comment || !$comment->is_approved())
		{
			throw new http_exception(404, 'BLOG_COMMENT_NOT_FOUND');
		}

		$post = $this->post_operator->get_post($comment->get_post_id());
		if (!$post || !$post->is_published())
		{
			throw new http_exception(404, 'BLOG_POST_NOT_FOUND');
		}

		$post_url = $this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()]) . '#comment-' . $comment_id;

		if ($comment->is_reported())
		{
			meta_refresh(3, $post_url);

			return $this->helper->message('BLOG_COMMENT_ALREADY_REPORTED', [
				'<a href="' . $post_url . '">',
				'</a>',
			]);
		}

		$form_key = 'vinny_blog_report_comment';
		add_form_key($form_key);

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key($form_key))
			{
				throw new http_exception(400, 'FORM_INVALID');
			}

			$reason = trim($this->request->variable('report_reason', '', true));
			$this->comment_operator->report_comment($comment_id, (int) $this->user->data['user_id'], $reason);

			meta_refresh(3, $post_url);

			return $this->helper->message('BLOG_COMMENT_REPORTED', [
				'<a href="' . $post_url . '">',
				'</a>',
			]);
		}

		$this->template->assign_vars([
			'S_VINNY_BLOG_PAGE'	=> true,
			'POST_TITLE'		=> $post->get_title(),
			'COMMENT_TEXT'		=> $comment->get_text_for_display(),
			'U_ACTION'			=> $this->helper->route('vinny_blog_comment_report', ['id' => $comment_id]),
			'U_CANCEL'			=> $post_url,
		]);

		return $this->helper->render('@vinny_blog/blog_comment_report.html', $this->language->lang('BLOG_REPORT_COMMENT'));
	}

	/**
	* Render a live BBCode preview for a comment via AJAX.
	*
	* @return JsonResponse
	*/
	public function preview()
	{
		if (empty($this->config['vinny_blog_enabled']) || !$this->auth->acl_get('u_blog_view') || !$this->can_user_comment())
		{
			return new JsonResponse(['success' => false], 403);
		}

		$text = trim($this->request->variable('comment_text', '', true));
		if ($text === '')
		{
			return new JsonResponse(['success' => true, 'html' => '']);
		}

		$uid = $bitfield = $options = '';
		generate_text_for_storage($text, $uid, $bitfield, $options, true, true, true);
		$html = generate_text_for_display($text, $uid, $bitfield, $options);

		return new JsonResponse([
			'success'	=> true,
			'html'		=> $html,
		]);
	}

	/**
	* Check whether the current user is allowed to post comments.
	*
	* @return bool
	*/
	protected function can_user_comment()
	{
		return $this->user->data['is_registered']
			&& ($this->auth->acl_get('u_blog_comment')
				|| $this->auth->acl_get('u_blog_comment_noapprove')
				|| $this->auth->acl_get('a_blog'));
	}
}
