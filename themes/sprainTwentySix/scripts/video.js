// YouTube videos in posts load only after a click, so that opening a page sends
// nothing to YouTube. The engine writes a link with a preview:
//   <figure class="video video-youtube">
//     <a class="video-link" href="https://www.youtube.com/watch?v=…" data-youtube="…" data-start="30">
//       <img …><span class="video-title">Title</span></a>
//   </figure>
// A click replaces the link with the player from youtube-nocookie.com. Without
// JavaScript, in print and in the feed, the link to YouTube stays.
(function () {
    'use strict';

    document.querySelectorAll('#content a[data-youtube]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }
            event.preventDefault();

            var id = link.getAttribute('data-youtube');
            if (!/^[A-Za-z0-9_-]{11}$/.test(id)) {
                return;
            }
            var start = parseInt(link.getAttribute('data-start') || '0', 10);
            var title = link.querySelector('.video-title');

            var iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0' + (start > 0 ? '&start=' + start : '');
            iframe.title = title ? title.textContent : 'YouTube';
            iframe.className = 'video-player';
            iframe.setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture; fullscreen');
            iframe.setAttribute('allowfullscreen', '');
            iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');

            link.replaceWith(iframe);
            iframe.focus();
        });
    });
})();
