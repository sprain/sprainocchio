# Changelog

All notable changes to sprainocchio. Versions follow [semantic versioning](https://semver.org/); while sprainocchio is below 1.0, a minor version (0.x.0) may break things and says so here.

Every pull request that changes the engine (`src/`, `bin/`, `themes/`, `builder.php`, `composer.json`) adds a new version at the top of this file. When it is merged, GitHub Actions tags it and publishes a release with these notes.

## 0.25.0 – 2027-01-01

### Added
- Drafts and scheduled posts ([#98](https://github.com/sprain/sprainocchio/issues/98)). A post with `draft: true`, or dated after the day of the build, is left out of the build: its page, the lists, the feeds, the sitemap and the parts of its series. The build names it on stderr, e.g. `Skipping ticketing.md: dated 2027-01-05`. `vendor/bin/sprainocchio --drafts` builds them too, for a local preview.

### Upgrading
- A post dated in the future no longer appears until a build runs on or after its date. Blogs that want scheduled posts to appear on their day need a daily build.

## 0.24.3 – 2026-12-30

### Changed
- sprainTwentySix: tables are easier to read. Columns aligned right in Markdown (`---:`) keep amounts on one line with digits lined up, the head is quieter, and a last row starting in bold is set off as the total.

## 0.24.2 – 2026-12-29

### Changed
- sprainNineteen and sprainTwentySix list the parts of a series below the post shown in full on the front page too, not only on the post's own page.

## 0.24.1 – 2026-12-29

### Fixed
- Posts with the same date have a fixed order: a later part of a series comes before an earlier one, everything else is sorted by filename. Before, the order depended on the file system, so the front page could feature part 1 although part 2 came out the same day.

## 0.24.0 – 2026-12-29

### Changed
- A mistake in a post's header, `config.yml` or a theme's `config.yml` stops the build with one line instead of a stack trace ([#90](https://github.com/sprain/sprainocchio/issues/90)). For a post it names the file and the line in the header, and for a colon in an unquoted value it shows the quoted version, e.g. `Post ticketing.md: its header is not valid YAML (A colon cannot be used in an unquoted mapping value at line 2 of the header). Put values containing a colon in quotes, e.g. title: "Ticketing: what changed"`. The exit code stays 1.
- A `date` or `updated` that doesn't exist, such as `2026-02-30`, stops the build. Before, YAML quietly turned it into another day (2026-03-02), which then appeared in the post's URL.

### Upgrading
- A post with an impossible date no longer builds; correct the date. If the post is already published under the shifted date, keep its URL with a `slug` or a redirect.

## 0.23.1 – 2026-12-28

### Fixed
- sprainTwentySix loads `scripts/video.js` on the front page too when the newest post shown there in full has a YouTube video, so a click plays it in place instead of leaving for YouTube ([#94](https://github.com/sprain/sprainocchio/issues/94)). `index.html.twig` now picks the featured post outside its blocks and passes its content to `base.html.twig` as `page_content`.

### Upgrading
- Own themes that show a post in full on the front page: check `page_content` (or the featured post's content) in the condition that loads the video script.

## 0.23.0 – 2026-12-27

### Added
- Videos in posts ([#91](https://github.com/sprain/sprainocchio/issues/91)): a link to a video file (`.mp4`, `.m4v`, `.webm`, `.mov`) or to YouTube, alone in its paragraph, becomes an embedded video, with an italic line below as caption and a linked image as preview. Own files get `<video controls playsinline preload="metadata">`; YouTube a preview that loads the player from `youtube-nocookie.com` only after a click (sprainTwentySix: `scripts/video.js`). The feed gets a plain link instead. An image inside a video is never the post's `image`.
- Series ([#92](https://github.com/sprain/sprainocchio/issues/92)): header fields `series`, `part` and `series_continues`. Templates get `post.series` (`name`, `posts`, `continues`), `post.part` and `post.fullTitle`, the title with series and part, formed by `series_title` in the theme's `config.yml`. The feed uses the full title. Both bundled themes show the series above the title, all parts at the end of each part (`includes/series.html.twig`) and the full title in lists and the browser tab. The build stops with a clear message if `part` is missing, not a whole number from 1, used twice or without `series`.

### Upgrading
- A link to a video file or to YouTube that stands alone in its paragraph is now embedded. Put text next to it to keep it a link.
- Own themes: style `figure.video` and include a script like sprainTwentySix's `scripts/video.js`, or YouTube videos stay a link to YouTube. Use `post.fullTitle` where a title stands alone, and include an overview like `includes/series.html.twig`.

## 0.22.0 – 2026-12-26

### Added
- Posts and pages can write their header as front matter between two lines of `---` at the start of the file, the format most editors and static site generators expect ([#5](https://github.com/sprain/sprainocchio/issues/5)). A byte order mark and Windows line endings are fine. Further down, `---` stays a horizontal rule.

### Upgrading
- Nothing to do. Headers ending in `+++` keep working. A post without a header that starts with a horizontal rule `---` and has another one later is now read as front matter; start such a post with `***` instead.

## 0.21.0 – 2026-12-25

### Added
- Further feeds under `feeds:` in `config.yml`, each with its own file name, title and description, keeping only some authors (`authors`) or leaving some out (`exclude_authors`), so readers of a blog with several authors can follow just the ones they want. A post's author is its own `author`, else the default; a coauthor doesn't count. Each further feed has its own `<id>` and self link.
- Both bundled themes link the further feeds in `<head>`; templates get them as the global `feeds` (`filename`, `title`).
- The build stops with a clear message if a feed's name doesn't end in `.xml`, contains a folder or is `feed.xml`.

### Upgrading
- Nothing to do. `feed.xml` stays as it was. A theme of your own that defines a variable `feeds` now shadows the global.

## 0.20.0 – 2026-12-24

### Added
- sprainTwentySix describes every post as schema.org `BlogPosting` in JSON-LD (`includes/structuredData.html.twig`): headline, address, published and modified date, language, summary, image and author, with a coauthor as second author ([#79](https://github.com/sprain/sprainocchio/issues/79)). Search engines read dates and authorship most reliably from it. Titles can't break the block: `<` and `>` are written escaped.

### Upgrading
- Nothing to do. Themes derived from sprainTwentySix can include the new file in their `single.html.twig`.

## 0.19.0 – 2026-12-23

### Added
- The feed states the blog's `language` as `xml:lang`, so feed readers no longer guess it ([#60](https://github.com/sprain/sprainocchio/issues/60)).
- Optional `description` and `icon` in `config.yml` become the feed's `<subtitle>` and `<icon>`, so feed readers show the blog with a line about it and its own image ([#83](https://github.com/sprain/sprainocchio/issues/83)). `icon` is a path below `static/`; the build stops if the file is missing.

### Upgrading
- Nothing to do. Add `description` and `icon` to `config.yml` if you want them.

## 0.18.1 – 2026-12-22

### Security
- Require Twig 3.32.1 or newer ([#81](https://github.com/sprain/sprainocchio/issues/81)). It fixes four advisories from 21 December 2026: CVE-2026-156285 and CVE-2026-156286 (autoescape strategy ignored in embed blocks and macros), CVE-2026-156287 and CVE-2026-156288 (sandbox bypasses). sprainocchio doesn't use Twig's sandbox, but themes are Twig templates, so the constraint keeps every blog on a fixed version.

### Upgrading
- Run `composer update sprain/sprainocchio twig/twig`.

## 0.18.0 – 2026-12-21

### Added
- Optional header field `updated: YYYY-MM-DD` for posts changed after publishing ([#57](https://github.com/sprain/sprainocchio/issues/57)). The sitemap gives it as `lastmod`, the feed as the entry's `<updated>`, and the feed's own `<updated>` is the newest change of any entry. Templates get `post.updated` and `post.lastModified` (updated, else date). The URL still comes from `date` alone.
- Both bundled themes show the day next to the date; sprainTwentySix also writes `article:modified_time` (`meta_modified` in `includes/metaTags.html.twig`).
- The build stops with a clear message if `updated` is not a date or lies before `date`.

### Upgrading
- Nothing to do. Own themes can show `post.updated` where they show `post.date`.

## 0.17.0 – 2026-12-20

### Added
- Both bundled themes show what a post is about in the list on the front page: its `summary`, or its first paragraph, below the title, cut after three lines. Quotes in sprainTwentySix already show their first words and stay as they are. The archive and tag pages remain a plain list of titles.

### Upgrading
- Nothing to do. If a first paragraph doesn't work as a teaser, write a `summary: …` in the header of that post.

## 0.16.0 – 2026-12-19

### Added
- Preview images for pages ([#47](https://github.com/sprain/sprainocchio/issues/47)). With `share_images` in the theme's `config.yml`, pages from `pages/` without their own `image` get one in `public/share/<slug>.png`, like posts. Templates get its path as `page.shareImage`.
- `page_meta` in `share_images`: the line at the bottom of a page's preview image (default empty). Pages have no date, so they don't use `meta`.
- Both bundled themes use the images for pages. sprainNineteen now gives pages the other link preview tags too.

### Upgrading
- In your own theme, use `page.shareImage` in `page.html.twig` as you use `post.shareImage` in `single.html.twig`. `title` and `label` now also get pages as `post`.

## 0.15.0 – 2026-12-18

### Added
- A new bundled theme, sprainTwentySix, derived from the theme of sprain.ch/blog ([#69](https://github.com/sprain/sprainocchio/issues/69)): light and dark, archive by year with a search, years in the page links, photos that open large, Bluesky posts that load on click, boxes for later additions, poems, code blocks, print styles, page titles, canonical addresses and link previews on every page. Fonts (SIL OFL) and the placeholder photo are included, so a visit contacts no other server.
- The welcome post shows an image from `static/` with a caption instead of one from Unsplash.

### Changed
- New blogs start with sprainTwentySix (`config.dist.yml`). sprainNineteen stays for blogs that use it, but new features go into sprainTwentySix.
- README: "Getting started" installs the newest version instead of 0.3 ([#71](https://github.com/sprain/sprainocchio/issues/71)).

### Upgrading
- Nothing to do if your `config.yml` names a theme. Without a `config.yml`, add one with `theme: sprainNineteen` to keep the old look.

## 0.14.0 – 2026-12-17

### Added
- Smaller copies of large photos for phones ([#54](https://github.com/sprain/sprainocchio/issues/54)). With `responsive_images` in the theme's `config.yml`, the build writes 800, 1200 and 1600 px wide copies of wider JPEGs from `static/` into `public/` (`photo-800w.jpg`) and offers them with `srcset` and `sizes`, so browsers load the one that fits. `src` still points to the original. Colour profiles are kept. Needs GD; without it, and for themes without the setting, images stay as they were.
- sprainNineteen uses it.

### Upgrading
- If your theme turns this on and has a lightbox or a similar script: `img.naturalWidth` and `img.currentSrc` then describe the copy the browser chose. Use the `width` attribute and `img.src` for the original.

## 0.13.0 – 2026-12-16

### Added
- A line above each post in the feed ([#52](https://github.com/sprain/sprainocchio/issues/52)). Themes can add the optional template `feed-entry-intro.html.twig`; what it renders for a `post` goes above the post's content in `feed.xml`. Many feed readers hide the `<author>` element, so a notice such as «Written by an AI» never reached their readers. Without the template, the feed stays as it was.
- sprainNineteen names the author in the feed for posts with their own `author` or a `coauthor`.

## 0.12.0 – 2026-12-15

### Added
- Previous and next post for `single.html.twig` ([#33](https://github.com/sprain/sprainocchio/issues/33)). Templates get `previous` (the next older post) and `next` (the next newer one), `null` at the ends; themes that ignore them keep working.
- sprainNineteen: «More to read» below every post, with the next newer and the next older post (`includes/moreToRead.html.twig`). Until now a post ended without any link to another one.

### Changed
- `PostSaver::save()` takes the post and its neighbours, `setPost()` is gone (a first part of [#2](https://github.com/sprain/sprainocchio/issues/2)). This only matters if you call the class yourself.
- Preview images of all posts are drawn before the first post is saved, so `previous.shareImage` and `next.shareImage` are set too.

## 0.11.3 – 2026-12-12

### Added
- sprainNineteen: page links below the archive and tag pages ([#24](https://github.com/sprain/sprainocchio/issues/24)). The engine wrote `2.html`, `3.html` … but nothing linked to them, so older posts were out of reach. `includes/pagination.html.twig` adds «← Newer», the page numbers and «Older →» in a `<nav aria-label="Pages">`, with `aria-current` on the current page, `rel="prev"`/`"next"` and absolute URLs (the theme sets `<base href>`). Nothing is shown when everything fits on one page.
- README: what archive and tag templates get.

## 0.11.2 – 2026-12-11

### Changed
- sprainNineteen: calmer post lists ([#23](https://github.com/sprain/sprainocchio/issues/23)). Front page, archive and tag pages share one include, `includes/listItem.html.twig`: the date in a `<time datetime>` element, small and muted on its own line, «Quote» or «Link» as a small label next to it, and the title below as an ordinary link. Long titles no longer wrap under the date on phones.
- sprainNineteen: links that wrap keep their padding and highlight on every line (`box-decoration-break: clone`).

## 0.11.1 – 2026-12-06

### Fixed
- sprainNineteen renders in standards mode instead of quirks mode ([#16](https://github.com/sprain/sprainocchio/issues/16)). `base.html.twig` starts with `<!DOCTYPE html>`, and `<html>` has a `lang` attribute. Images in the text and the sidebar get `vertical-align: bottom`, so standards mode adds no gap below them.

### Added
- A `language` key in `config.yml` (default `en`), available to templates as `language`.

## 0.11.0 – 2026-12-03

### Added
- A sitemap for search engines ([#8](https://github.com/sprain/sprainocchio/issues/8)). Every build ends by writing `public/sitemap.xml` with every HTML page in `public/`: posts with their date as `lastmod`, pages, front page, archive and tag pages, and HTML files from the theme or `static/`. Old paths under `redirects`, pages with `<meta http-equiv="refresh">` and pages with `<meta name="robots" content="noindex">` are left out; folders are listed with a trailing slash. Written only when `baseUrl` is an `http(s)://` address.

### Changed
- `BlogBuilder::buildBlog()` returns the built posts, newest first.

## 0.10.1 – 2026-11-29

### Added
- Lazy loading for images ([#38](https://github.com/sprain/sprainocchio/issues/38)). Every image after the first in a post or page gets `loading="lazy"` and `decoding="async"`, so photo posts no longer load all photos at once. The first image stays eager, as it is often visible right away. Images with their own `loading` attribute are left as written, and an existing `decoding` attribute is kept.

## 0.10.0 – 2026-11-28

### Added
- Width and height for local images ([#18](https://github.com/sprain/sprainocchio/issues/18)). Images in posts and pages that lie in `static/` (absolute URLs below `baseUrl`, paths below its path, relative paths) get `width` and `height` from the file via `getimagesize()`, so browsers reserve their space and the text no longer jumps while they load. External images, images that already have a size and files PHP can't measure are left as written. `PostCreator` takes the static path and `baseUrl` as optional constructor arguments.
- sprainNineteen scales images with `height: auto`.

### Changed
- Breaking for themes that set an image's `width` in CSS without `height: auto`: the new `height` attribute then stretches the image. Add `height: auto`.

## 0.9.1 – 2026-11-27

### Security
- Require Twig 3.31.1 or newer. Twig 3.30.0 and older are affected by nine advisories published on 23 and 24 November 2026 (CVE-2026-133763 to CVE-2026-133768, CVE-2026-133770 to CVE-2026-133772), mostly sandbox bypasses and one case of missing autoescaping. sprainocchio does not use Twig's sandbox, but the raised minimum keeps every blog on a fixed version.

## 0.9.0 – 2026-11-26

### Changed
- Templates escape only what HTML needs ([#20](https://github.com/sprain/sprainocchio/issues/20)). Twig's default escaper also turns `'` into `&#039;` and `>` into `&gt;`, and some link-preview services show those entities as they are (`It&#039;s`, `Love &gt; Money`). The new default autoescape strategy `html_minimal` (`Sprainocchio\Twig\HtmlEscaper`) escapes `<`, `"` and an `&` that could start a character reference, and leaves every other character as written. Existing themes need no change.
- Breaking for themes that put variables into single-quoted attributes (`title='{{ x }}'`): use double quotes. `{{ x|e }}` or `{{ x|e('html') }}` is now escaped twice; drop the filter, autoescaping covers it.

## 0.8.0 – 2026-11-23

### Added
- A preview image for every post ([#12](https://github.com/sprain/sprainocchio/issues/12)). When the theme's `config.yml` has a `share_images` section, the build draws a 1200 × 630 PNG for each post without its own `image` into `public/share/<Ym>/<slug>.png`: an optional label at the top, the title in large type, a meta line at the bottom. Fonts (`.ttf`/`.otf`), colours, a background colour or image and the three texts (Twig templates with `post` and the theme's globals) come from the theme, so the engine stays design-neutral. Long titles get smaller and are cut off with … only when they still don't fit. Templates get the path as `post.shareImage`. Needs PHP's GD extension with FreeType; without `share_images` nothing changes.
- sprainNineteen uses `post.shareImage` for `og:image` and `twitter:image` when a post has no `image`.

## 0.7.0 – 2026-11-21

### Added
- Links as a post type ([#11](https://github.com/sprain/sprainocchio/issues/11)). A post with `type: link` points to another page: `url` (required, absolute) is where it leads, the body is a short note about it, `title` is optional and falls back to the link's domain. A link gets its own page like an article and appears in archives, tag pages and the feed; without `slug` its URL is made of the title. The build fails with a clear message when `url` is missing or not absolute.
- `post.url` and `post.domain` (the link's host without `www.`) in templates. In the feed, a link's content starts with the linked title and its domain.
- sprainNineteen shows a link post with its title linking to the target and the domain next to it, and marks links in lists.

## 0.6.6 – 2026-11-18

### Added
- Image captions. An image alone in its paragraph with an italic line right below it is rendered as `<figure>` with a `<figcaption>` instead of a paragraph holding the image and an `<em>`:

  ```markdown
  ![A house above a gorge](ronda.jpg)
  *Ronda*
  ```

  Linked images work the same way. Paragraphs with anything else in them stay as they are. sprainNineteen shows the caption small and muted below the image, at the same width as before.

## 0.6.5 – 2026-11-13

### Fixed
- sprainNineteen: pages have landmarks for screen readers. The content is a `<main id="content">` and the sidebar an `<aside id="sidebar">` labelled «About <your_name>», instead of two `<div>`s, so screen reader users can jump straight to the text and reader modes find it (WCAG 1.3.1, 2.4.1). The IDs stay the same, so the look does not change and custom styles keep working; `main` is added to the reset stylesheet for older browsers.

## 0.6.4 – 2026-11-11

### Fixed
- sprainNineteen: only the window width decides whether the sidebar stands next to the text or below it. The media queries also asked for the device's screen size (`min-device-width`, `max-device-width`, deprecated in Media Queries Level 4), so laptops with a screen narrower than 1366 px and tablets in landscape got the phone layout although the window was wide enough, and windows between 880 and 1200 px on large screens got a half-stacked sidebar. Now the desktop layout starts at a window width of 1200 px, the wider margins at 880 px, and the stacked sidebar below 1200 px, without overlap.

## 0.6.3 – 2026-11-10

### Fixed
- sprainNineteen: text and links in the sidebar are readable. They reached a contrast of only 2.9 : 1 and 3.5 : 1 against the sidebar colour; with a slightly darker sidebar (`rgb(68,101,120)`), near-white text and white links they reach 5.2 : 1 and 6.2 : 1, above the 4.5 : 1 that WCAG 2.2 AA asks for. Links within the text are underlined, so they can be told apart without relying on colour; hover and keyboard focus make the underline solid.

## 0.6.2 – 2026-11-09

### Fixed
- sprainNineteen: the photo in the sidebar, which links to the home page, now has a text alternative («<your_name>, home page»). Screen readers announced it as an unnamed link before, and it was the only way back to the home page.

## 0.6.1 – 2026-11-03

### Fixed
- sprainNineteen: on wide screens the colored sidebar now reaches the bottom of the window on short pages such as an archive with few posts, instead of ending right after its content ([#10](https://github.com/sprain/sprainocchio/issues/10)). `#container` is at least as tall as the window; the ineffective `min-height: 100%` on `#sidebar` is gone. In the stacked layout on narrow screens, the colored area below the sidebar now reaches the bottom too.

## 0.6.0 – 2026-11-02

### Added
- Quotes as a post type ([#11](https://github.com/sprain/sprainocchio/issues/11)). A post with `type: quote` in its header is a quote: its body is the quoted text, `source` (required) names who said or wrote it, `source_url` and a short Markdown `description` are optional. Without `type`, a post is an article as before. A quote gets its own page like an article and appears in archives, tag pages and the feed; without `title` its source serves as title, without `slug` the URL is made of the source and the first words of the quote. The build fails with a clear message when `source` is missing or `type` is unknown.
- `post.type`, `post.source`, `post.sourceUrl` and `post.description` in templates. In the feed, a quote's content contains the quote, its source and the description.
- sprainNineteen renders each post type with its own snippet in `includes/types/<type>.html.twig` (falling back to `article.html.twig`), shows quotes as a large block quote with their source, and marks them in lists.

Links as a post type follow later.

## 0.5.0 – 2026-10-28

### Added
- Twig function `asset()`: `{{ asset('styles/styles.css') }}` returns the file's URL with a hash of its content (`…/styles/styles.css?v=3f2a9c1e`), so browsers load a stylesheet again as soon as it changed instead of showing a cached old version ([#13](https://github.com/sprain/sprainocchio/issues/13)). Works for files from the theme's `public_dirs` and from `static/`. The build fails if the file doesn't exist.

### Changed
- sprainNineteen loads its stylesheets with `asset()`.

## 0.4.0 – 2026-10-28

### Added
- An Atom feed of the 20 newest posts at `public/feed.xml`, with full content, summary, tags, author and, from the header field `coauthor`, a contributor ([#1](https://github.com/sprain/sprainocchio/issues/1)). New settings in `config.yml`: `title` (the feed's title, default «Blog») and `author` (for posts without their own `author`). Relative links in posts resolve against `baseUrl`.
- sprainNineteen links the feed with `<link rel="alternate">`, so browsers and feed readers find it.

## 0.3.1 – 2026-10-28

### Changed
- sprainNineteen: the post date carries a machine-readable `datetime` attribute, for search engines, feed readers and screen readers.

## 0.3.0 – 2026-10-28

First release since 2018.

### Breaking
- Requires PHP 8.5 or newer, with Twig 3, Symfony 8 and Parsedown 1.8.

### Added
- Blogs can live in their own project and require sprainocchio via Composer; build them with `vendor/bin/sprainocchio`.
- Pages outside the post lists (`pages/`) and a `static/` folder copied into `public/` as is.
- Post header fields `summary` and `image`, and `author`; every header field is available in templates as `post.meta`.
- A PHPUnit test suite, run by GitHub Actions on every push and pull request.

### Changed
- Improved styles of the sprainNineteen theme.
- Replaced the dead image URL in the welcome post.

## 0.2.1 – 2018

Earlier versions have no notes.
