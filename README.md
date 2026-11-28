# Blog for phpBB

Blog adds a publishing section to your phpBB board where administrators create and organize posts from the Admin Control Panel.

> [!NOTE]
> This extension is under active development (`1.0.0-dev`). Test it on a local or staging board before using it in production.

## Features

- **Admin-managed posts:** Create, edit, pin, and delete posts in the Admin Control Panel with draft and published states.
- **Categories:** Organize posts into ordered categories with automatic URL slugs and cached post counts.
- **Tags and related posts:** Assign tags to posts from the ACP, browse posts by tag (`/blog/tag/{slug}`), and show related posts based on shared tags or categories.
- **SEO and metadata:** Outputs canonical URLs, meta descriptions, Open Graph tags, and Schema.org `Article` JSON-LD, with optional custom meta title and meta description per post.
- **Reading time and view counts:** Displays estimated reading time and tracks post views with cache-based deduplication while ignoring bots.
- **Feeds and archives:** Provides cached RSS 2.0 (`/blog/feed`) and Atom 1.0 (`/blog/feed/atom`) feeds, plus monthly and yearly archives (`/blog/archive/{year}/{month}`).
- **Moderated comments:** Registered users can comment on posts, with optional global approval, per-post comment toggles and locks, inline moderation for moderators, and an ACP moderation queue.
- **Moderation notifications:** Native phpBB notifications alert moderators and administrators when new comments wait for approval.
- **phpBB text formatting:** Write post content using BBCode, smilies, and automatic links, with optional custom excerpts and featured image URLs.
- **Prosilver frontend:** Browse the paginated blog index (`/blog`), filter by category (`/blog/category/{slug}`), and read individual posts (`/blog/{slug}`) using standard Prosilver markup.
- **Navigation and Who is Online:** Adds a link to the board navigation bar and shows when users are viewing the blog.
- **Dedicated permissions:** Manage access under a **Blog** tab in phpBB’s permission settings.

## Requirements

- **PHP:** 7.2.0 or higher
- **phpBB:** 3.3.0 or higher

## Installation

1. Download or clone the repository.
2. Copy the files into your phpBB installation under `ext/vinny/blog/`:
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
- **Moderate comments:** Filter comments by status (pending, approved, rejected, or all) and approve, reject, or delete them.

## Permissions

All extension permissions appear under the **Blog** tab in the ACP permission screens:

- `u_blog_view` — Can view blog
- `u_blog_comment` — Can comment on blog posts
- `u_blog_comment_noapprove` — Can comment on blog posts without approval
- `m_blog_comment` — Can moderate blog comments
- `a_blog` — Can manage blog settings and posts

## License

GNU General Public License, version 2 (GPL-2.0).
