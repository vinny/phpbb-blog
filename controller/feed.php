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
use phpbb\cache\driver\driver_interface as cache_interface;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\exception\http_exception;
use phpbb\language\language;
use phpbb\user_loader;
use Symfony\Component\HttpFoundation\Response;
use vinny\blog\ext;
use vinny\blog\operator\category as category_operator;
use vinny\blog\operator\post as post_operator;

/**
* Blog RSS 2.0 and Atom 1.0 feed controller
*/
class feed
{
	/** Feed cache TTL in seconds (10 minutes) */
	protected const CACHE_TTL = 600;

	/** Maximum items included in feed */
	protected const FEED_LIMIT = 20;

	/** @var auth */
	protected $auth;

	/** @var cache_interface */
	protected $cache;

	/** @var config */
	protected $config;

	/** @var helper */
	protected $helper;

	/** @var language */
	protected $language;

	/** @var user_loader */
	protected $user_loader;

	/** @var post_operator */
	protected $post_operator;

	/** @var category_operator */
	protected $category_operator;

	/**
	* Constructor
	*
	* @param auth $auth
	* @param cache_interface $cache
	* @param config $config
	* @param helper $helper
	* @param language $language
	* @param user_loader $user_loader
	* @param post_operator $post_operator
	* @param category_operator $category_operator
	*/
	public function __construct(
		auth $auth,
		cache_interface $cache,
		config $config,
		helper $helper,
		language $language,
		user_loader $user_loader,
		post_operator $post_operator,
		category_operator $category_operator
	)
	{
		$this->auth = $auth;
		$this->cache = $cache;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->user_loader = $user_loader;
		$this->post_operator = $post_operator;
		$this->category_operator = $category_operator;
	}

	/**
	* Render RSS 2.0 feed.
	*
	* @throws http_exception
	* @return Response
	*/
	public function rss()
	{
		$this->check_access();

		$xml = $this->cache->get(ext::CACHE_KEY_FEED_RSS);
		if ($xml === false)
		{
			$xml = $this->build_rss_xml();
			$this->cache->put(ext::CACHE_KEY_FEED_RSS, $xml, self::CACHE_TTL);
		}

		return new Response($xml, Response::HTTP_OK, [
			'Content-Type'	=> 'application/rss+xml; charset=UTF-8',
		]);
	}

	/**
	* Render Atom 1.0 feed.
	*
	* @throws http_exception
	* @return Response
	*/
	public function atom()
	{
		$this->check_access();

		$xml = $this->cache->get(ext::CACHE_KEY_FEED_ATOM);
		if ($xml === false)
		{
			$xml = $this->build_atom_xml();
			$this->cache->put(ext::CACHE_KEY_FEED_ATOM, $xml, self::CACHE_TTL);
		}

		return new Response($xml, Response::HTTP_OK, [
			'Content-Type'	=> 'application/atom+xml; charset=UTF-8',
		]);
	}

	/**
	* Verify blog is enabled and user can view it.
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

		if (isset($this->config['vinny_blog_feeds_enabled']) && empty($this->config['vinny_blog_feeds_enabled']))
		{
			throw new http_exception(404, 'BLOG_FEEDS_DISABLED');
		}

		if (!$this->auth->acl_get('u_blog_view'))
		{
			throw new http_exception(403, 'BLOG_NO_PERMISSION');
		}
	}

	/**
	* Build RSS 2.0 XML document.
	*
	* @return string
	*/
	protected function build_rss_xml()
	{
		$board_url = generate_board_url();
		$blog_url = $this->make_absolute_url($this->helper->route('vinny_blog_index', [], false, ''), $board_url);
		$feed_url = $this->make_absolute_url($this->helper->route('vinny_blog_feed_rss', [], false, ''), $board_url);
		$title = $this->config['vinny_blog_title'] ?: $this->language->lang('BLOG');
		$description = $this->config['vinny_blog_description'] ?: $this->config['sitename'];

		$posts = $this->post_operator->get_posts(['published_only' => true], self::FEED_LIMIT, 0);
		$categories = $this->category_operator->get_categories();
		$this->preload_authors($posts);

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n";
		$xml .= "\t<channel>\n";
		$xml .= "\t\t<title>" . $this->escape_xml($title) . "</title>\n";
		$xml .= "\t\t<link>" . $this->escape_xml($blog_url) . "</link>\n";
		$xml .= "\t\t<description>" . $this->escape_xml($description) . "</description>\n";
		$xml .= "\t\t<atom:link href=\"" . $this->escape_xml($feed_url) . "\" rel=\"self\" type=\"application/rss+xml\" />\n";
		$xml .= "\t\t<lastBuildDate>" . gmdate('r') . "</lastBuildDate>\n";

		foreach ($posts as $post)
		{
			$post_url = $this->make_absolute_url($this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()], false, ''), $board_url);
			$pub_date = gmdate('r', $post->get_published_time() ?: $post->get_created_time());
			$cat = isset($categories[$post->get_category_id()]) ? $categories[$post->get_category_id()] : null;

			$xml .= "\t\t<item>\n";
			$xml .= "\t\t\t<title>" . $this->escape_xml($post->get_title()) . "</title>\n";
			$xml .= "\t\t\t<link>" . $this->escape_xml($post_url) . "</link>\n";
			$xml .= "\t\t\t<guid isPermaLink=\"true\">" . $this->escape_xml($post_url) . "</guid>\n";
			$xml .= "\t\t\t<pubDate>" . $pub_date . "</pubDate>\n";
			if ($cat)
			{
				$xml .= "\t\t\t<category>" . $this->escape_xml($cat->get_name()) . "</category>\n";
			}
			$xml .= "\t\t\t<description>" . $this->escape_xml($post->get_display_excerpt(400)) . "</description>\n";
			$xml .= "\t\t</item>\n";
		}

		$xml .= "\t</channel>\n";
		$xml .= "</rss>\n";

		return $xml;
	}

	/**
	* Build Atom 1.0 XML document.
	*
	* @return string
	*/
	protected function build_atom_xml()
	{
		$board_url = generate_board_url();
		$blog_url = $this->make_absolute_url($this->helper->route('vinny_blog_index', [], false, ''), $board_url);
		$feed_url = $this->make_absolute_url($this->helper->route('vinny_blog_feed_atom', [], false, ''), $board_url);
		$title = $this->config['vinny_blog_title'] ?: $this->language->lang('BLOG');
		$description = $this->config['vinny_blog_description'] ?: $this->config['sitename'];

		$posts = $this->post_operator->get_posts(['published_only' => true], self::FEED_LIMIT, 0);
		$this->preload_authors($posts);

		$latest_ts = !empty($posts)
			? ($posts[0]->get_updated_time() ?: $posts[0]->get_published_time() ?: time())
			: time();

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<feed xmlns="http://www.w3.org/2005/Atom">' . "\n";
		$xml .= "\t<title>" . $this->escape_xml($title) . "</title>\n";
		$xml .= "\t<subtitle>" . $this->escape_xml($description) . "</subtitle>\n";
		$xml .= "\t<link href=\"" . $this->escape_xml($blog_url) . "\" />\n";
		$xml .= "\t<link href=\"" . $this->escape_xml($feed_url) . "\" rel=\"self\" type=\"application/atom+xml\" />\n";
		$xml .= "\t<id>" . $this->escape_xml($blog_url) . "</id>\n";
		$xml .= "\t<updated>" . gmdate('c', $latest_ts) . "</updated>\n";

		foreach ($posts as $post)
		{
			$post_url = $this->make_absolute_url($this->helper->route('vinny_blog_post', ['slug' => $post->get_slug()], false, ''), $board_url);
			$published = gmdate('c', $post->get_published_time() ?: $post->get_created_time());
			$updated = gmdate('c', $post->get_updated_time() ?: $post->get_published_time() ?: $post->get_created_time());
			$author = $this->user_loader->get_username($post->get_author_id(), 'username');

			$xml .= "\t<entry>\n";
			$xml .= "\t\t<title>" . $this->escape_xml($post->get_title()) . "</title>\n";
			$xml .= "\t\t<link href=\"" . $this->escape_xml($post_url) . "\" />\n";
			$xml .= "\t\t<id>" . $this->escape_xml($post_url) . "</id>\n";
			$xml .= "\t\t<published>" . $published . "</published>\n";
			$xml .= "\t\t<updated>" . $updated . "</updated>\n";
			$xml .= "\t\t<author><name>" . $this->escape_xml($author) . "</name></author>\n";
			$xml .= "\t\t<summary>" . $this->escape_xml($post->get_display_excerpt(400)) . "</summary>\n";
			$xml .= "\t</entry>\n";
		}

		$xml .= "</feed>\n";

		return $xml;
	}

	/**
	* Batch-load post authors for feed generation.
	*
	* @param \vinny\blog\entity\post[] $posts
	* @return void
	*/
	protected function preload_authors(array $posts)
	{
		$ids = [];
		foreach ($posts as $post)
		{
			$ids[] = $post->get_author_id();
		}
		if (!empty($ids))
		{
			$this->user_loader->load_users(array_unique($ids));
		}
	}

	/**
	* Escape string safely for XML output.
	*
	* @param string $value
	* @return string
	*/
	protected function escape_xml($value)
	{
		$decoded = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		return htmlspecialchars($decoded, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}

	/**
	* Convert relative phpBB route URL into an absolute URL.
	*
	* @param string $url
	* @param string $board_url
	* @return string
	*/
	protected function make_absolute_url($url, $board_url)
	{
		if (preg_match('#^https?://#i', $url))
		{
			return $url;
		}

		return rtrim($board_url, '/') . '/' . ltrim($url, './');
	}
}
