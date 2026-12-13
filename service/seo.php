<?php
/**
*
* Blog extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\blog\service;

use vinny\blog\entity\post;

/**
* SEO metadata, Open Graph, Schema.org Article, and reading time service
*/
class seo
{
	/**
	* Estimate reading time in minutes from rendered HTML content.
	*
	* @param string $html_content
	* @param int $words_per_minute
	* @return int
	*/
	public function estimate_reading_time($html_content, $words_per_minute = 200)
	{
		$plain = strip_tags((string) $html_content);
		$plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$words = preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY);
		$word_count = is_array($words) ? count($words) : 0;

		return max(1, (int) ceil($word_count / max(1, (int) $words_per_minute)));
	}

	/**
	* Build SEO meta tags, Open Graph tags, and Schema.org Article JSON-LD for a post.
	*
	* @param post $post
	* @param string $canonical_url
	* @param string $author_name
	* @param string $site_name
	* @param string $category_name
	* @return array
	*/
	public function build_post_meta(post $post, $canonical_url, $author_name, $site_name, $category_name = '')
	{
		$title = $this->decode_text($post->get_meta_title() !== '' ? $post->get_meta_title() : $post->get_title());
		$description = $this->decode_text($post->get_meta_description() !== ''
			? $post->get_meta_description()
			: $post->get_display_excerpt(160));
		$headline = $this->decode_text($post->get_title());
		$author_plain = $this->decode_text($author_name);
		$site_plain = $this->decode_text($site_name);
		$category_plain = $this->decode_text($category_name);

		$published_ts = $post->get_published_time() ?: $post->get_created_time();
		$updated_ts = $post->get_updated_time() ?: $published_ts;

		$schema = [
			'@context'			=> 'https://schema.org',
			'@type'				=> 'Article',
			'headline'			=> $headline,
			'description'		=> $description,
			'mainEntityOfPage'	=> [
				'@type'	=> 'WebPage',
				'@id'	=> $canonical_url,
			],
			'author'			=> [
				'@type'	=> 'Person',
				'name'	=> $author_plain,
			],
			'publisher'			=> [
				'@type'	=> 'Organization',
				'name'	=> $site_plain,
			],
			'datePublished'		=> gmdate('c', $published_ts),
			'dateModified'		=> gmdate('c', $updated_ts),
		];

		if ($category_plain !== '')
		{
			$schema['articleSection'] = $category_plain;
		}

		return [
			'META_TITLE'		=> $title,
			'META_DESCRIPTION'	=> $description,
			'CANONICAL_URL'		=> $canonical_url,
			'OG_TYPE'			=> 'article',
			'OG_TITLE'			=> $title,
			'OG_DESCRIPTION'	=> $description,
			'OG_URL'			=> $canonical_url,
			'OG_SITE_NAME'		=> $site_plain,
			'SCHEMA_JSON_LD'	=> json_encode(
				$schema,
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			),
		];
	}

	/**
	* Build SEO meta tags and Open Graph tags for listing pages.
	*
	* @param string $title
	* @param string $description
	* @param string $canonical_url
	* @param string $site_name
	* @return array
	*/
	public function build_index_meta($title, $description, $canonical_url, $site_name)
	{
		$title_plain = $this->decode_text($title);
		$description_plain = $this->decode_text($description);
		$site_plain = $this->decode_text($site_name);

		return [
			'META_TITLE'		=> $title_plain,
			'META_DESCRIPTION'	=> $description_plain,
			'CANONICAL_URL'		=> $canonical_url,
			'OG_TYPE'			=> 'website',
			'OG_TITLE'			=> $title_plain,
			'OG_DESCRIPTION'	=> $description_plain,
			'OG_URL'			=> $canonical_url,
			'OG_SITE_NAME'		=> $site_plain,
			'SCHEMA_JSON_LD'	=> '',
		];
	}

	/**
	* Decode stored HTML entities once for plain-text metadata contexts.
	*
	* @param string $value
	* @return string
	*/
	protected function decode_text($value)
	{
		return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	}
}
