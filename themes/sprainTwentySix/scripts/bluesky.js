// Embedded Bluesky posts load only after a click, so that opening a page sends
// nothing to Bluesky. Without JavaScript (and in the feed) the plain link stays.
// Markup in a post:
//   <div class="bluesky-embed" data-bluesky-uri="at://did:plc:…/app.bsky.feed.post/…"
//        data-bluesky-author="Name" data-bluesky-handle="handle.bsky.social">
//     <p><a href="https://bsky.app/profile/…/post/…">Post by Name (@handle) on Bluesky</a></p>
//   </div>
// The script turns it into a card; the iframe is built like Bluesky's own
// embed.js, without passing the page URL.
(function () {
    'use strict';

    var EMBED_URL = 'https://embed.bsky.app';

    function element(tag, className, text) {
        var el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        if (text) {
            el.textContent = text;
        }
        return el;
    }

    function load(embed, uri) {
        var id = String(Math.random()).slice(2);
        var iframe = document.createElement('iframe');
        iframe.src = EMBED_URL + '/embed/' + uri.slice('at://'.length) + '?id=' + id + '&colorMode=light';
        iframe.setAttribute('data-bluesky-id', id);
        iframe.setAttribute('title', 'Post on Bluesky');
        iframe.setAttribute('scrolling', 'no');

        embed.textContent = '';
        embed.appendChild(iframe);
        embed.classList.add('bluesky-embed--loaded');
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== EMBED_URL || !event.data || !event.data.id) {
            return;
        }
        var iframe = document.querySelector('iframe[data-bluesky-id="' + event.data.id + '"]');
        if (iframe && event.data.height) {
            iframe.style.height = parseInt(event.data.height, 10) + 'px';
        }
    });

    document.querySelectorAll('.bluesky-embed[data-bluesky-uri]').forEach(function (embed) {
        var uri = embed.getAttribute('data-bluesky-uri') || '';
        var link = embed.querySelector('a');
        if (uri.indexOf('at://') !== 0 || !link) {
            return;
        }

        var author = embed.getAttribute('data-bluesky-author');
        var handle = embed.getAttribute('data-bluesky-handle');

        // Header: who wrote it, linked to the post on Bluesky
        var head = element('a', 'bluesky-embed-head');
        head.href = link.href;
        var who = element('span', 'bluesky-embed-who');
        who.appendChild(element('span', 'bluesky-embed-author', author || link.textContent));
        if (handle) {
            who.appendChild(element('span', 'bluesky-embed-handle', '@' + handle));
        }
        head.appendChild(who);
        head.appendChild(element('span', 'bluesky-embed-source', 'Bluesky'));

        // Footer: load button and what loading means
        var foot = element('div', 'bluesky-embed-foot');
        var button = element('button', null, 'Show post');
        button.type = 'button';
        button.addEventListener('click', function () {
            load(embed, uri);
        });
        foot.appendChild(button);
        foot.appendChild(element('span', 'bluesky-embed-note', 'Loads the post from Bluesky. Only then does Bluesky learn that you are here.'));

        embed.textContent = '';
        embed.appendChild(head);
        embed.appendChild(foot);
        embed.classList.add('bluesky-embed--ready');
    });
})();
