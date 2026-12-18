/**
 * Read-more fold (inc/read-more.php): front-end behaviour.
 *
 * Opens the fold when the reader presses the button, when keyboard focus
 * moves into the folded part, or when a link targets an anchor inside it
 * (footnotes, table of contents, shared # links). Settings come from data
 * attributes on the gate and on <html>; there is no inline configuration.
 *
 * Automatic colours read the first painted background behind the article and
 * its text colour, and follow the dark-mode toggle.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    var reduceMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    var containers = [];
    var counter = 0;

    // Without :has() support the CSS cannot fold anything, so stand down.
    if (!window.CSS || !CSS.supports || !CSS.supports('selector(:has(*))')) {
        root.classList.remove('tk-rm-on');
        return;
    }

    function isActive() {
        return root.classList.contains('tk-rm-on');
    }

    function isOpen(container) {
        return container.classList.contains('tk-rm-open');
    }

    // Full height of the container, measured without the fold.
    function fullHeight(container) {
        var previous = container.style.maxHeight;
        container.style.maxHeight = 'none';
        var height = container.offsetHeight;
        container.style.maxHeight = previous;
        return height;
    }

    function open(container, options) {
        options = options || {};
        if (isOpen(container)) {
            return;
        }
        if (container.tkRmButton) {
            container.tkRmButton.setAttribute('aria-expanded', 'true');
        }

        var animate = isActive() && !options.instant && !(reduceMotion && reduceMotion.matches);
        if (!animate) {
            container.classList.add('tk-rm-open');
        } else {
            var start = container.getBoundingClientRect().height;
            var end = fullHeight(container);
            var finished = false;
            var finish = function () {
                if (finished) {
                    return;
                }
                finished = true;
                container.classList.remove('tk-rm-animating');
                container.style.removeProperty('max-height');
                container.style.removeProperty('transition');
            };

            container.style.maxHeight = start + 'px';
            container.classList.add('tk-rm-open', 'tk-rm-animating');
            void container.offsetHeight; // Commit the start height before animating.
            container.style.transition = 'max-height 0.45s ease';
            container.style.maxHeight = end + 'px';
            container.addEventListener('transitionend', function handler(event) {
                if (event.target === container && 'max-height' === event.propertyName) {
                    container.removeEventListener('transitionend', handler);
                    finish();
                }
            });
            window.setTimeout(finish, 700);
        }

        // The button disappears, so keep keyboard users in the article.
        if (options.focus) {
            if (!container.hasAttribute('tabindex')) {
                container.setAttribute('tabindex', '-1');
                container.setAttribute('data-tk-rm-focus', '');
            }
            container.focus({ preventScroll: true });
        }
    }

    function reveal(hash) {
        var id;
        if (!hash || hash.length < 2) {
            return;
        }
        try {
            id = decodeURIComponent(hash.slice(1));
        } catch (error) {
            id = hash.slice(1);
        }
        var target = document.getElementById(id);
        if (!target) {
            return;
        }
        containers.forEach(function (container) {
            if (!isOpen(container) && container.contains(target)) {
                open(container, { instant: true });
            }
        });
    }

    // True when a computed colour has zero alpha.
    function isTransparent(colour) {
        if (!colour || 'transparent' === colour) {
            return true;
        }
        var slash = colour.match(/\/\s*([\d.]+)(%?)\s*\)$/);
        var comma = colour.match(/^rgba\((?:[^,]+,){3}\s*([\d.]+)\s*\)$/);
        var alpha = slash ? slash[1] : (comma ? comma[1] : null);
        return null !== alpha && 0 === parseFloat(alpha);
    }

    // First painted background at or above the element.
    function backgroundOf(element) {
        while (element && 1 === element.nodeType) {
            var colour = window.getComputedStyle(element).backgroundColor;
            if (!isTransparent(colour)) {
                return colour;
            }
            element = element.parentElement;
        }
        return '#ffffff';
    }

    // "all": fade and button follow the page; "fade": only the fade (accent button).
    function applyAutoColours(container) {
        var mode = container.tkRmAuto;
        if (!mode) {
            return;
        }
        var background = backgroundOf(container);
        var style = container.style;
        style.setProperty('--tk-rm-fade', background);
        if ('all' !== mode) {
            return;
        }
        var text = window.getComputedStyle(container).color;
        style.setProperty('--tk-rm-bg', background);
        style.setProperty('--tk-rm-text', text);
        style.setProperty('--tk-rm-border', text);
        style.setProperty('--tk-rm-hover-bg', text);
        style.setProperty('--tk-rm-hover-text', background);
    }

    function setup(gate) {
        var container = gate.parentElement;
        var button = gate.querySelector('.tk-rm-button');
        if (!container || !button) {
            return;
        }
        if (!container.id) {
            counter += 1;
            container.id = 'tk-rm-article-' + counter;
        }
        button.setAttribute('aria-controls', container.id);
        container.tkRmButton = button;
        container.tkRmAuto = gate.getAttribute('data-auto') || '';
        containers.push(container);
        applyAutoColours(container);

        button.addEventListener('click', function () {
            open(container, { focus: true });
        });

        // Tabbing into a link below the fold opens the article.
        container.addEventListener('focusin', function (event) {
            if (isActive() && !isOpen(container) && !gate.contains(event.target)) {
                open(container, { instant: true });
            }
        });

        // An article that barely passes the fold opens at once.
        var height = parseInt(gate.getAttribute('data-height'), 10) || 600;
        var fade = parseInt(gate.getAttribute('data-fade'), 10) || 160;
        if (isActive() && fullHeight(container) <= height + fade) {
            open(container, { instant: true });
        }
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('.tk-rm-gate'), setup);
        if (!containers.length) {
            return;
        }

        reveal(window.location.hash);
        window.addEventListener('hashchange', function () {
            reveal(window.location.hash);
        });

        // Same-page anchor links: open before the browser scrolls.
        document.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('a[href*="#"]') : null;
            if (link && link.hash && link.pathname === window.location.pathname && link.host === window.location.host) {
                reveal(link.hash);
            }
        });

        // Automatic colours follow the theme's dark-mode toggle.
        if (window.MutationObserver) {
            new MutationObserver(function () {
                containers.forEach(applyAutoColours);
            }).observe(root, { attributes: true, attributeFilter: ['class'] });
        }

        // Mobile-only mode follows the viewport as it changes.
        var flag = root.getAttribute('data-rm');
        if (flag && 'all' !== flag && window.matchMedia) {
            var query = window.matchMedia('(max-width: ' + parseInt(flag, 10) + 'px)');
            var sync = function () {
                root.classList.toggle('tk-rm-on', query.matches);
            };
            if (query.addEventListener) {
                query.addEventListener('change', sync);
            } else if (query.addListener) {
                query.addListener(sync);
            }
        }
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
