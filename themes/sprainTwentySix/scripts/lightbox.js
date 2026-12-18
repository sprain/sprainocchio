// Photos in a post open large on a dark background when clicked or tapped.
// Only images that are bigger than they appear in the text column; images inside a
// link keep their link. Uses <dialog>: Escape closes, the arrow keys and swiping
// go to the previous or next photo of the same post. Without JavaScript nothing changes.
(function () {
    'use strict';

    if (typeof HTMLDialogElement !== 'function') {
        return;
    }

    var dialog, picture, caption, counter, prevButton, nextButton;
    var images = [];
    var current = 0;
    var opener = null;
    var touchX = null;

    function button(className, label, text) {
        var el = document.createElement('button');
        el.type = 'button';
        el.className = className;
        el.setAttribute('aria-label', label);
        el.textContent = text;
        return el;
    }

    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'lightbox';
        dialog.setAttribute('aria-label', 'Enlarged image');

        var figure = document.createElement('figure');
        picture = document.createElement('img');
        caption = document.createElement('figcaption');
        figure.appendChild(picture);
        figure.appendChild(caption);

        counter = document.createElement('p');
        counter.className = 'lightbox-counter';

        var close = button('lightbox-close', 'Close', '×');
        close.autofocus = true;
        prevButton = button('lightbox-prev', 'Previous image', '‹');
        nextButton = button('lightbox-next', 'Next image', '›');

        close.addEventListener('click', function () { dialog.close(); });
        prevButton.addEventListener('click', function (event) { event.stopPropagation(); show(current - 1); });
        nextButton.addEventListener('click', function (event) { event.stopPropagation(); show(current + 1); });

        // A click anywhere outside the buttons closes, like on the backdrop
        dialog.addEventListener('click', function (event) {
            if (event.target !== prevButton && event.target !== nextButton) {
                dialog.close();
            }
        });
        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                show(current - 1);
            } else if (event.key === 'ArrowRight') {
                show(current + 1);
            }
        });
        dialog.addEventListener('touchstart', function (event) {
            touchX = event.touches.length === 1 ? event.touches[0].clientX : null;
        }, { passive: true });
        dialog.addEventListener('touchend', function (event) {
            if (touchX === null) {
                return;
            }
            var dx = event.changedTouches[0].clientX - touchX;
            touchX = null;
            if (Math.abs(dx) > 50) {
                show(current + (dx < 0 ? 1 : -1));
            }
        });
        dialog.addEventListener('close', function () {
            document.documentElement.classList.remove('lightbox-open');
            if (opener) {
                opener.focus();
            }
        });

        dialog.appendChild(figure);
        dialog.appendChild(counter);
        dialog.appendChild(prevButton);
        dialog.appendChild(nextButton);
        dialog.appendChild(close);
        document.body.appendChild(dialog);
    }

    function captionOf(img) {
        var figure = img.closest('figure');
        var figcaption = figure ? figure.querySelector('figcaption') : null;
        return figcaption ? figcaption.textContent : '';
    }

    function show(index) {
        if (index < 0 || index >= images.length) {
            return;
        }
        current = index;
        var img = images[index];
        // The original, not the smaller copy the browser may have picked from srcset
        picture.src = img.src;
        picture.alt = img.alt;
        caption.textContent = captionOf(img);
        caption.hidden = !caption.textContent;
        var several = images.length > 1;
        counter.hidden = !several;
        counter.textContent = (index + 1) + ' / ' + images.length;
        prevButton.hidden = !several || index === 0;
        nextButton.hidden = !several || index === images.length - 1;
    }

    function open(img) {
        if (!dialog) {
            build();
        }
        opener = img;
        show(images.indexOf(img));
        document.documentElement.classList.add('lightbox-open');
        dialog.showModal();
    }

    // Worth enlarging: the file is clearly bigger than the image on the page
    // (with srcset, naturalWidth follows the text column, so the width attribute tells the size of the original)
    function zoomable(img) {
        return Math.max(img.naturalWidth, Number(img.getAttribute('width'))) > img.clientWidth * 1.25;
    }

    function setUp(img) {
        if (!zoomable(img) || images.indexOf(img) !== -1) {
            return;
        }
        images.push(img);
        // Keep the order of the page, whatever image finished loading first
        images.sort(function (a, b) {
            return a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
        });
        img.classList.add('zoomable');
        img.tabIndex = 0;
        img.setAttribute('role', 'button');
        img.setAttribute('aria-label', 'Enlarge image' + (img.alt ? ': ' + img.alt : ''));
        img.addEventListener('click', function () { open(img); });
        img.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open(img);
            }
        });
    }

    document.querySelectorAll('#content article img').forEach(function (img) {
        if (img.closest('a, .bluesky-embed')) {
            return;
        }
        if (img.complete && img.naturalWidth) {
            setUp(img);
        } else {
            img.addEventListener('load', function () { setUp(img); }, { once: true });
        }
    });
})();
