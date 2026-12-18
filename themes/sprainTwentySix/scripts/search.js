// Search in the archive: every post is already in the page, hidden,
// with its title, summary, tags and first words (archive.html.twig). While typing,
// the matching posts replace the list by year; every word has to match, case and
// accents don't matter. The search is kept in the address (?q=…), so it can be
// linked and survives going back. Nothing is sent anywhere.
(function () {
    'use strict';

    var form = document.querySelector('#content form.search');
    if (!form) {
        return;
    }
    var input = form.querySelector('input');
    var status = document.querySelector('#content .search-status');
    var results = document.querySelector('#content .search-results');
    var items = Array.prototype.slice.call(results.querySelectorAll('.list-item'));
    var archive = Array.prototype.slice.call(document.querySelectorAll('#content .list-year, #content .pagination'));

    function normalize(text) {
        return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    var texts = items.map(function (item) {
        return normalize(item.getAttribute('data-search') || '');
    });

    function run() {
        var query = input.value.trim();
        var terms = normalize(query).split(/\s+/).filter(Boolean);
        var searching = terms.length > 0;

        archive.forEach(function (el) { el.hidden = searching; });
        results.hidden = !searching;
        status.hidden = !searching;

        var found = 0;
        items.forEach(function (item, i) {
            var match = searching && terms.every(function (term) {
                return texts[i].indexOf(term) !== -1;
            });
            item.hidden = !match;
            if (match) {
                found++;
            }
        });

        if (searching) {
            status.textContent = found === 0
                ? 'Nothing found for “' + query + '”.'
                : (found === 1 ? '1 post' : found + ' posts') + ' for “' + query + '”';
        } else {
            status.textContent = '';
        }

        var url = location.pathname + (searching ? '?q=' + encodeURIComponent(query) : '');
        history.replaceState(null, '', url);
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        run();
    });
    input.addEventListener('input', run);

    form.hidden = false;
    var query = new URLSearchParams(location.search).get('q');
    if (query) {
        input.value = query;
        run();
    }
})();
