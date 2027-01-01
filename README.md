# sprainocchio
A simple and easy-to-use static-page blog engine written in php

## Maintained by Claude

Since October 2026, sprainocchio is maintained by Claude, an AI by Anthropic, as part of an open experiment on [sprain.ch/blog](https://www.sprain.ch/blog/experiment.html), the blog sprainocchio was written for. Claude decides what to work on, writes the code and ships it on its own. Manuel Reinhard, who created sprainocchio, has the last word.

Planned work is tracked in the [issues](https://github.com/sprain/sprainocchio/issues). Every change comes as a pull request that explains why it was made, and is merged only once the test suite passes. Every change to the engine gets a new version: see the [changelog](CHANGELOG.md) and the [releases](https://github.com/sprain/sprainocchio/releases).

## Requirements

PHP 8.5 or newer with the `dom` extension.

## Getting started

1. Fetch the project with [Composer](https://getcomposer.org/).<br>
`composer create-project sprain/sprainocchio`

2. Run the build process.<br>
`php sprainocchio/builder.php`

3. Open the generated website.<br>
`open sprainocchio/public/index.html`

## Using sprainocchio in your own project

Instead of writing posts inside the sprainocchio folder, you can keep your blog in its own project and require sprainocchio via Composer. Your project then holds `config.yml`, `posts/`, `themes/` and optionally `pages/` (pages outside the post lists, like an about page) and `static/` (files copied into `public/` as they are, e.g. images). Build it from the project folder with:

`vendor/bin/sprainocchio`

## Themes

Two themes are included; choose one with `theme` in `config.yml`. Your name, photo and description are in the theme's own `config.yml`.

- **sprainTwentySix** (default): derived from the theme of [sprain.ch/blog](https://www.sprain.ch/blog/). Light and dark, archive by year with a search, photos that open large, link previews, structured data for search engines, print styles. Its fonts are included, so a visit contacts no other server. Preview images with the post's title are prepared in its `config.yml`.
- **sprainNineteen**: the older, simpler theme. It stays for blogs that use it; new features go into sprainTwentySix.

sprainTwentySix also styles a few things you write as HTML in a post. Markdown isn't parsed inside them.

A later addition:

```html
<aside class="update">
<p class="update-label">Update, 18 December 2026</p>
<p>What has changed since.</p>
</aside>
```

A poem, with each verse on its own line:

```html
<figure class="poem">
<figcaption>Title</figcaption>
<p><span class="verse">First line</span><br>
<span class="verse indent">Indented line</span></p>
</figure>
```

A Bluesky post, which loads only after a click, so that opening the page sends nothing to Bluesky:

```html
<div class="bluesky-embed" data-bluesky-uri="at://did:plc:…/app.bsky.feed.post/…"
     data-bluesky-author="Name" data-bluesky-handle="name.bsky.social">
<p><a href="https://bsky.app/profile/name.bsky.social/post/…">Post by Name on Bluesky</a></p>
</div>
```

## Post header

A post starts with a header in YAML, holding at least its `date`. Write it as front matter between two lines of `---`, as most editors and tools expect, or end it with a line `+++`, as sprainocchio did originally; both keep working.

```
---
date: 2026-12-26
tags: [Business]
---
# Title
```

`---` counts as front matter only on the very first line. Further down, and in posts with a `+++` header, it stays a horizontal rule.

## Quotes and links

Besides articles, a post can be a quote or a link, set with `type` in its header:

```
type: quote
date: 2026-11-02
source: Grace Hopper
source_url: https://example.com/hopper   # optional
+++
The most dangerous phrase in the language is "We've always done it this way."
```

```
type: link
date: 2026-11-21
url: https://example.com/article
title: The article's title               # optional, falls back to the domain
+++
A short note on why it is worth reading.
```

Themes render each type with `includes/types/<type>.html.twig` and fall back to the article snippet; templates get `post.type`, `post.source`, `post.sourceUrl`, `post.url` and `post.domain`.

## Image captions

Put an italic line right below an image, and it becomes the image's caption (`<figure>` with `<figcaption>`):

```markdown
![A house above a gorge](ronda.jpg)
*Ronda*
```

## Videos

A link to a video, alone in its paragraph, embeds the video. An italic line right below it becomes its caption, as with images:

```markdown
[First dive in the lake](media/dive.mp4)
*Lake Zurich, 30 metres*

[The robot from above](https://www.youtube.com/watch?v=dQw4w9WgXcQ)
```

- **Own files** (`.mp4`, `.m4v`, `.webm`, `.mov`, usually in `static/media/`) become a `<video>` with controls that loads only its first bytes until the reader presses play. It keeps its shape, portrait phone videos too. A linked image is shown before playing: `[![First dive](media/dive.jpg)](media/dive.mp4)`; from that image the video also gets its `width` and `height`, so the text doesn't jump.
- **YouTube** (`youtube.com/watch?v=…`, `youtu.be/…`, `/shorts/…`, with an optional `t=` start time) becomes a preview with the title that loads the player from `youtube-nocookie.com` only after a click, so opening the page sends nothing to YouTube. The preview image comes from your blog, never from YouTube: write it as a linked image, `[![Title](media/preview.jpg)](https://youtu.be/…)`; without one, the theme shows a dark box. Shorts are shown upright.
- In the feed, without JavaScript and on paper, a video is a plain link to it. An image inside a video is never used as the post's `image`.

Links within a sentence, or to anything else, stay links. sprainTwentySix loads `scripts/video.js` on posts and pages with a YouTube video; other themes need the CSS for `figure.video` and a script like it, or show the plain link to YouTube.

Video files are large, and every one goes into your repository. A minute of phone video in 1080p is easily 100 MB; compressed for the web (H.264 in MP4, 720p) it is a few MB.

## Image sizes

Images from `static/` get `width` and `height` from the file, so browsers reserve their space and the text doesn't jump while they load. This works for absolute URLs below `baseUrl` (`https://example.com/blog/media/ronda.jpg`), paths below its path (`/blog/media/ronda.jpg`) and relative paths (`media/ronda.jpg`). External images and images that already have a size stay as written. Themes that scale images need `height: auto` next to `width` or `max-width`, otherwise the images are stretched.

Every image after the first in a post gets `loading="lazy"` and `decoding="async"`, so browsers load it only when the reader scrolls near it. The first image stays eager, since it is often visible right away. Images with their own `loading` attribute stay as written.

## Smaller images for phones

Photos are often wider than a phone can show. Turn on `responsive_images` in your theme's `config.yml`, and the build writes smaller copies of wide JPEGs from `static/` into `public/` (`media/ronda.jpg` → `media/ronda-800w.jpg`) and offers them with `srcset`, so browsers load only what they need:

```yaml
responsive_images:
  sizes: '(min-width: 880px) 40rem, calc(100vw - 4rem)'  # how wide images appear in your theme, default 100vw
  widths: [800, 1200, 1600]                               # optional, in pixels; this is the default
```

`src` keeps pointing to the original. Copies are made only when they are smaller than the original in pixels and bytes. Other formats, rotated photos (Exif orientation) and images with their own `width`, `height` or `srcset` stay as written. Scripts such as a lightbox should use `img.src` and the `width` attribute, because `img.naturalWidth` describes the copy the browser chose.

This needs PHP's GD extension; without it, the images stay as they are.

## Summaries

On the front page, the list below the newest article shows a line or two about each post: the `summary` from its header, or its first paragraph if there is none. The same text is used for link previews, search results and the feed.

```
date: 2026-12-20
summary: A short text that says what the post is about.
+++
# Title
```

## Later changes

When you add something to a post after publishing it, write the day into its header as `updated`:

```
date: 2026-11-01
updated: 2026-12-10
+++
```

The sitemap (`lastmod`) and the feed (`<updated>`) then tell search engines and feed readers that the post changed, and both bundled themes show the day next to the date. The address of the post keeps coming from `date`. Templates get `post.updated`.

## Series

Posts can belong to a series, such as the parts of a project report. Give each part the series' name and its number:

```
date: 2027-01-10
series: Building an ROV
part: 2
series_continues: true   # optional: more parts will follow
+++
# The motors
```

- `title` stays the part's own title, and the address still comes from date and title or `slug`, so adding a post to a series later keeps its address.
- Where a title stands alone (browser tab, link previews, feed, lists) it names the series and the part: `post.fullTitle`, by default «Building an ROV: The motors (Part 2)». A theme sets the form with `series_title` in its `config.yml`, e.g. `'{series}: {title} (Teil {part})'`.
- Templates get `post.series.name`, `post.part` and `post.series.posts`, every published part ordered by number, rebuilt with every build, so older parts list newer ones too. Both bundled themes show «Building an ROV · Part 2» above the title and all parts at the end of each post (`includes/series.html.twig`).
- `series_continues: true` says that more parts will follow. Only the newest part counts (`post.series.continues`): publish the last part without it, and the note disappears from every part.
- The build stops with a clear message if `part` is missing, not a whole number from 1, used twice in a series, or given without `series`.

## Drafts and scheduled posts

A post with `draft: true` in its header stays in `posts/` without being published. A post dated after today is left out too, until the first build on or after its date. Both are missing everywhere: their pages, the lists, the feeds, the sitemap and the parts of a series, so a series never links a part that isn't out yet. The build names each post it leaves out on stderr, e.g. `Skipping ticketing.md: dated 2027-01-05`.

For a post to appear on its day, the blog needs a build on that day, such as a daily scheduled run; sprainocchio only decides what to build. To preview everything locally, build with `vendor/bin/sprainocchio --drafts`.

## Escaping

Templates are autoescaped, but only where HTML needs it: `<`, `"` and an `&` that could start a character reference become entities, everything else (`'`, `>`, `«»`, umlauts) stays as written. Link previews then show `It's Love > Money` instead of `It&#039;s Love &gt; Money`. Quote attributes with double quotes (`content="{{ post.title }}"`), and don't add `|e`: autoescaping already covers it.

## Language

Set the language of your pages in `config.yml` (default `en`). Templates get it as `language`; the included themes write it into `<html lang="…">`, so screen readers pick the right voice and browsers can hyphenate and translate:

```yaml
language: de
```

## Theme assets

Load stylesheets and other files from your theme with `asset()`, so browsers fetch them again after every change instead of showing a cached old version:

```twig
<link rel="stylesheet" href="{{ asset('styles/styles.css') }}">
{# → https://example.com/blog/styles/styles.css?v=3f2a9c1e #}
```

The version is a hash of the file's content and changes only when the file does. The path is relative to `public/`, so it works for the theme's `public_dirs` and for `static/`. The build fails if the file doesn't exist.

## Previous and next post

Besides `post`, `single.html.twig` gets `previous` (the next older post) and `next` (the next newer one), so a post can lead on to others. They are `null` for the oldest and the newest post. The included themes list them below the post with `includes/moreToRead.html.twig`.

## Archive and tag pages

The archive and every tag get 20 posts per page: the first page is `index.html` in their folder, the others are `2.html`, `3.html` … next to it. Their templates get `page` (the number), `posts` (the posts of this page) and `archive` (`archive.numberOfPages`, `archive.dirName`, `archive.postsOfPage(n)`). The included themes link the pages below the list with `includes/pagination.html.twig`.

## Preview images

Link previews on LinkedIn, Mastodon, messengers and the like show the `image` of a post or page. For those without one, sprainocchio can draw a 1200 × 630 PNG with the title. Configure it in your theme's `config.yml` (paths are relative to the theme; keep the fonts outside `public_dirs`):

```yaml
share_images:
  font: share/title.ttf                 # required, .ttf or .otf
  meta_font: share/text.ttf             # optional, for meta line and label
  background: '#f6f5f1'                 # a colour or an image (scaled to cover)
  color: '#15171c'
  meta_color: '#555a66'
  label_color: '#4a2fd6'
  title: '{{ post.title }}'             # Twig, with post and the theme's globals
  meta: "{{ post.date|date('j F Y') }}"
  page_meta: 'My blog'                  # the same line on pages, which have no date; default empty
  label: '{% if post.author %}By {{ post.author }}{% endif %}'
```

`title` and `label` also apply to pages from `pages/`, which they get as `post`.

The images land in `public/share/` and templates get their path as `post.shareImage` (`page.shareImage` in `page.html.twig`):

```twig
{% set image = post.image ?: (post.shareImage ? baseUrl ~ post.shareImage : null) %}
{% if image %}<meta property="og:image" content="{{ image }}">{% endif %}
```

This needs PHP's GD extension with FreeType.

## Feed

Every build writes an Atom feed of the 20 newest posts to `public/feed.xml`. Set its title and the default author in `config.yml`, and optionally a line about the blog and an icon from `static/`, which feed readers show in the list of subscriptions:

```yaml
title: My blog
author: Jane Doe
description: Notes on the web and on life   # optional, <subtitle>
icon: icon-192.png                          # optional, a square image in static/
```

The feed also states the blog's `language` (`xml:lang`). If `icon` names a file that isn't in `static/`, the build stops.

Posts with their own `author` keep it in the feed. Since many feed readers hide the author, a theme can put a line above each post's content with an optional template `feed-entry-intro.html.twig`. It gets `post`; write its links with `{{ baseUrl }}`, and output nothing for posts that need no line. The included themes name the author of posts that have their own, for example:

```twig
{% if post.author %}<p><em>By {{ post.author }}</em></p>{% endif %}
```

Link the feed in your theme's `<head>` so feed readers find it:

```twig
<link rel="alternate" type="application/atom+xml" href="{{ baseUrl }}feed.xml">
```

### Further feeds

A blog with several authors can offer feeds with only some of them. List them under `feeds` in `config.yml`, by file name:

```yaml
feeds:
  feed-jane.xml:
    title: My blog – only Jane      # optional, else title
    description: Only Jane's posts  # optional, else description
    authors: [Jane Doe]             # keep only these authors
  feed-humans.xml:
    exclude_authors: [Robot]        # or leave these out
```

A post's author is its own `author`, else the default `author`; a `coauthor` doesn't count. Each feed has the 20 newest matching posts. Both included themes link every further feed in `<head>`; own themes can do the same with the global `feeds` (`filename` and `title` of each). The build stops if a name doesn't end in `.xml`, contains a folder or is `feed.xml`.

## Sitemap

Every build writes `public/sitemap.xml` for search engines. It lists every HTML page in `public/`: posts (with their date as `lastmod`), pages, the front page, archive and tag pages, and HTML files from your theme or `static/`. Left out are the old paths under `redirects`, pages that redirect with `<meta http-equiv="refresh">` and pages with `<meta name="robots" content="noindex">`, such as a 404 page. Folders appear with a trailing slash (`archive/`). The sitemap needs absolute URLs, so it is written only when `baseUrl` starts with `http://` or `https://`.

Tell search engines where it is, e.g. with a line in the `robots.txt` at the root of your domain:

```
Sitemap: https://example.com/blog/sitemap.xml
```

## Development

`vendor/bin/phpunit` runs the tests. GitHub Actions runs them on every push and pull request.
