# Blog for phpBB

[![Tests](https://github.com/vinny/phpbb-blog/actions/workflows/tests.yml/badge.svg)](https://github.com/vinny/phpbb-blog/actions/workflows/tests.yml)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%205-brightgreen.svg)](https://github.com/vinny/phpbb-blog/actions/workflows/tests.yml)
[![Twigcs](https://img.shields.io/badge/Twigcs-checked-brightgreen.svg)](https://github.com/vinny/phpbb-blog/actions/workflows/tests.yml)
[![codecov](https://codecov.io/gh/vinny/phpbb-blog/graph/badge.svg?token=SLVZFV5WVK)](https://codecov.io/gh/vinny/phpbb-blog)

Blog adds a publishing section to your phpBB board where administrators create and organize posts from the Admin Control Panel.

> [!NOTE]
> This extension is an alpha pre-release (`1.0.0-a1`). Test it on a local or staging board before using it in production.

## Features

- **Admin-managed posts:** Create, edit, schedule, pin, preview, and delete posts in the Admin Control Panel with draft, scheduled, and published states.
- **Categories:** Organize posts into ordered categories with automatic URL slugs and cached post counts.
- **Tags and related posts:** Assign tags to posts from the ACP, browse posts by tag (`/blog/tag/{slug}`), and show related posts based on shared tags or categories.
- **Blog search:** Search published posts from the sidebar widget (`/blog/search`), controlled by the `u_blog_search` permission.
- **SEO and metadata:** Outputs canonical URLs, meta descriptions, Open Graph tags, and Schema.org `Article` JSON-LD, with optional custom meta title and meta description per post.
- **Reading time and view counts:** Displays estimated reading time and tracks post views with cache-based deduplication while ignoring bots.
- **Feeds and archives:** Provides cached RSS 2.0 (`/blog/feed`) and Atom 1.0 (`/blog/feed/atom`) feeds, plus a clickable daily archive calendar and monthly/yearly archives (`/blog/archive/{year}/{month}/{day}`).
- **Moderated comments:** Registered users can comment using the BBCode toolbar with live preview, flood protection, comment reporting, optional global approval, per-post comment toggles and locks, inline moderation, and an ACP moderation queue.
- **Post subscriptions and notifications:** Registered users can subscribe to a post via the AJAX footer navbar link or the comment form checkbox to receive native phpBB notifications for new comments, while moderators and administrators are notified when comments wait for approval.
- **phpBB text formatting:** Write posts and comments using BBCode, smilies, and automatic links, with optional custom excerpts.
- **Prosilver frontend:** Two-column layout with a reusable sidebar, pagination, previous/next post navigation, breadcrumbs, and an optional latest posts block on the board index.
- **Navigation and Who is Online:** Adds a link to the board navigation bar and shows when users are viewing the blog.
- **Dedicated permissions:** Manage access under a **Blog** tab in phpBB’s permission settings.

## Requirements

- **PHP:** 7.2.0 or higher
- **phpBB:** 3.3.0 or higher

## Installation

1. Download the [latest release](https://github.com/vinny/phpbb-blog/releases) and extract the archive.
2. Upload the `vinny/blog` directory into your phpBB installation under `ext/vinny/blog/`:
   ```text
   phpBB/ext/vinny/blog/
   ```
3. Open the **Admin Control Panel (ACP)** and go to **Customise** > **Manage extensions**.
4. Find **Blog** under **Disabled Extensions** and click **Enable**.

## Configuration

After enabling the extension, open **Extensions** > **Blog** in the Admin Control Panel:

- **Settings:** Enable or disable the blog, change the title and description, set posts per page, and configure comment options.
- **Manage posts:** Add, edit, or remove blog posts.
- **Manage categories:** Create, reorder, or remove post categories.
- **Moderate comments:** Filter comments by status (pending, reported, approved, rejected, or all) and approve, reject, dismiss reports, or delete them.

## Permissions

All extension permissions appear under the **Blog** tab in the ACP permission screens:

- `u_blog_view` — Can view blog
- `u_blog_search` — Can search blog posts
- `u_blog_comment` — Can comment on blog posts
- `u_blog_comment_noapprove` — Can comment on blog posts without approval
- `m_blog_comment` — Can moderate blog comments
- `a_blog` — Can manage blog settings and posts

## Development

To run the CSS linter locally:

```bash
npm install
npm test
```

## License

GNU General Public License, version 2 (GPL-2.0).
