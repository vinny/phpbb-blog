# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0-a2] - 2026-12-26

### Added
- Post comment subscriptions (`m7_subscriptions_schema`, `operator\subscription`, AJAX `toggle_link` in the footer navbar on post pages, and notification checkbox in the comment form).
- Native phpBB notification type (`blog_comment_reply`) alerting subscribed users when approved comments are posted, with automatic cleanup when comments, posts, or users are deleted.
- PHPStan (level 5) and Twigcs checks in GitHub Actions (`.github/workflows/tests.yml`, `phpstan.neon.dist`, `.twig_cs.dist`), plus expanded unit and functional test suites with Codecov reporting.
- Clear-filter link (`View all posts`) on filtered blog listings and a dedicated empty-search message showing the searched query.

### Changed
- Refactored `styles/all/theme/blog.css` with `:root` custom properties, theme-adaptive borders, `overflow-x: clip`, responsive `minmax(0, 1fr)` grid sizing, `:focus-visible` outlines, and `prefers-reduced-motion` support.
- Replaced bullet-separated post metadata with flex-spaced items, moved reading time and comment count into a dedicated post card footer alongside the Read more button, improved article line-height and responsive image sizing, and unnested preview cards in the comment and report forms.
- Initial data migration (`m2_initial_data`) now leaves `vinny_blog_title` empty so it falls back to the `BLOG` language string until customized in the ACP, and creates the default category from the `BLOG_DEFAULT_CATEGORY` language string.
- Updated user-facing schema columns to `VCHAR_UNI` and `MTEXT_UNI` for Unicode compatibility across MySQL, PostgreSQL, SQL Server, and Oracle.
- Matched the comment report form’s Cancel button to Prosilver’s `report_body.html` layout and removed the redundant icon before comment authors.

### Fixed
- Added `utf8_encode_ucr()` encoding and server-side length validation for blog settings, post/category fields, tags, SEO metadata, and report reasons to prevent SQL errors with emojis or long encoded text.
- Validated `generate_text_for_storage()` warnings before saving or previewing posts and comments so unparsed text is never stored or rendered raw.
- Fixed `GROUP BY` compatibility in `operator\tag::get_related_post_ids()` for PostgreSQL and SQL Server, and grouped tag count lookups in `sync_tag_counts()`.
- Removed orphaned comment notifications when deleting a post, enforced 32-bit `TIMESTAMP` bounds on scheduled publish dates, validated submitted category IDs, eliminated double-escaping in RSS/Atom feeds and SEO/Open Graph/JSON-LD output, and updated nullable parameters for PHP 8.4 compatibility.

## [1.0.0-a1] - 2026-12-12

### Added
- Initial extension structure (`composer.json`, `ext.php`, Symfony DI configuration, and routing).
- Database migrations for `blog_posts` and `blog_categories` tables, default settings, ACP modules, and default category.
- Permission set (`u_blog_view`, `u_blog_comment`, `u_blog_comment_noapprove`, `m_blog_comment`, `a_blog`) grouped under a dedicated **Blog** tab in the ACP.
- Post and category entities and operators with automatic unique slug generation, BBCode/smilies/magic URLs support, and category caching.
- ACP management pages for blog settings, posts, and categories with CSRF protection and admin logging.
- Prosilver frontend pages for the blog index, category filtering, and single post view, including pagination, breadcrumbs, navbar link, and Who is Online integration.
- English language files (`common`, `acp_blog`, `info_acp_blog`, `permissions_blog`).
- Initial project documentation (`README.md` and `CHANGELOG.md`).
- Comment system (`blog_comments` schema migration, `entity\comment`, `operator\comment`, and `controller\comment`) with pending, approved, and rejected states.
- ACP comment moderation queue (`Moderate comments`) with status filters, approve/reject/delete actions, and inline moderation controls on post pages.
- Native phpBB notification type (`blog_comment`) alerting moderators and administrators when new comments wait for approval, with `ext.php` lifecycle hooks.
- Prosilver comment list, comment submission form, approval notices, and comment count display.
- Tagging system (`blog_tags` and `blog_post_tags` schema migration, `entity\tag`, `operator\tag`, `/blog/tag/{slug}` route, and ACP tag input) with tag- and category-based related posts.
- SEO metadata (`service\seo`) outputting canonical URLs, meta descriptions, Open Graph tags, and Schema.org `Article` JSON-LD, plus editable meta title and meta description fields in the ACP.
- Estimated reading time and cached view counter (`service\view_counter`) with per-visitor deduplication and bot filtering.
- Cached RSS 2.0 (`/blog/feed`) and Atom 1.0 (`/blog/feed/atom`) feeds (`controller\feed`) with automatic cache invalidation.
- Monthly and yearly post archives (`/blog/archive/{year}` and `/blog/archive/{year}/{month}`) with cached archive counts.
- Two-column Prosilver blog layout (`blog_index.html` and `blog_view.html`) with a reusable WordPress-style sidebar (`blog_sidebar.html`) featuring categories, recent posts, tags, clickable daily archive calendar (`/blog/archive/{year}/{month}/{day}`), monthly archive list, and RSS/Atom feed links.
- ACP `Comments per page` setting (`vinny_blog_comments_per_page`) controlling comment pagination on post pages.
- Comment flood protection enforcing phpBB’s `flood_interval` for non-moderators.
- Blog keyword search (`/blog/search`) with a sidebar search widget and dedicated `u_blog_search` permission.
- Scheduled publishing support via publish date/time in the ACP and previous/next post navigation on single post pages.
- BBCode toolbars and post/comment preview in both the ACP post editor and the frontend comment form.
- Comment reporting workflow (`/blog/comment/{id}/report`) with alerts in the frontend comment list and a **Reported** filter tab with dismiss action in the ACP.
- Optional **Latest blog posts** block on the board index configurable in ACP settings (`vinny_blog_index_block`, `vinny_blog_index_count`).
- ACP settings to enable or disable related posts (`vinny_blog_related_posts`) and RSS/Atom feeds (`vinny_blog_feeds_enabled`).
- Native AJAX `confirm_box` dialogs for frontend comment moderation actions (approve, reject, delete, dismiss report) and viewtopic-aligned comment layout.
- PHPUnit unit test suite, Stylelint CSS linting, and GitHub Actions CI/release workflows (`.github/workflows/tests.yml`, `.github/workflows/release.yml`).

### Removed
- Featured image URL field and rendering (images can be inserted directly in post content via BBCode).

### Fixed
- Prevented session IDs (`sid`) from leaking into cached RSS/Atom feeds and canonical/Open Graph URLs.
- Eliminated N+1 post queries in the ACP comment moderation list, avoided double BBCode rendering on post listings, cached sidebar recent posts, guarded CSS inclusion, and improved dark-theme border contrast.
