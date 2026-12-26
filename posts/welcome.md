---
date: 2018-12-24
---
# Welcome to sprainocchio
You can find the source for this post in the project folder you just created in `posts/welcome.md`.
You will see that it is a simple textfile written in [Markdown](https://github.com/adam-p/markdown-here/wiki/Markdown-Cheatsheet) format.

## Adding a new post is simple
* Create a new markdown file in `posts` with some contents.
* Start it with a header that holds at least the post's date, between two lines of `---`:
  `---`, then `date: 2018-12-24`, then `---` again. Ending the header with a single line `+++` instead, the original format, works too.
  The header can also set `tags: [Business]`, `title`, `summary`, `image`, `author` and `slug` (the post's file name in the URL). Themes can read any other header field as `post.meta.<name>`.
* Pages that don't belong in the post lists, like an about page, go into a `pages` folder. They don't need a date and are saved as `<slug>.html`.
* Run `php sprainocchio/builder.php` again.
* Reload this page.

## Configure your blog
* Check out `config.yml` in project root
* Your name, photo and the title of your blog are in `themes/sprainTwentySix/config.yml`

## Deploy your blog
* You need to put the generated content of the `public` folder onto the internet somewhere. How you do that is currently totally up to you.

## What else?

Planned improvements are tracked in the [issues on GitHub](https://github.com/sprain/sprainocchio/issues).
You are welcome to contribute [on Github](https://github.com/sprain/sprainocchio).

Oh, the template supports images, too. Put your own into `static/media/`:

![A bright sun above layers of violet hills](media/welcome.jpg)
*An italic line right below an image becomes its caption*
