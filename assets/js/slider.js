/**
 * Landing hero slider (inc/landing.php → rodolfo_lp_slider()).
 *
 * The track is a CSS scroll-snap strip, so swiping and keyboard scrolling work
 * without this file; the script adds prev/next buttons, dots and autoplay.
 * Autoplay pauses on hover, on focus, while the tab is hidden, and never runs
 * under prefers-reduced-motion. The countdown restarts whenever a slide comes
 * into view; while it runs the hero carries .is-running, which the Landing
 * design uses to fill its progress bars (assets/css/lobby.css).
 */
(function () {
    'use strict';

    var hero = document.querySelector('.tk-hero');
    if (!hero) { return; }
    var track = hero.querySelector('.tk-hero-track');
    var slides = hero.querySelectorAll('.tk-hero-slide');
    var dots = hero.querySelectorAll('.tk-hero-dot');
    if (!track || slides.length < 2) { return; }

    var current = 0;
    var timer = null;
    var paused = false;
    var interval = parseInt(hero.getAttribute('data-interval'), 10) * 1000;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function go(i) {
        current = (i + slides.length) % slides.length;
        track.scrollTo({ left: slides[current].offsetLeft, behavior: reduce ? 'auto' : 'smooth' });
    }

    function mark(i) {
        var moved = i !== current;
        current = i;
        dots.forEach(function (d, n) {
            if (n === i) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
        });
        if (moved) { start(); }
    }

    // Keep the dots in step with manual swipes as well as button presses.
    if (typeof IntersectionObserver !== 'undefined') {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { mark(Array.prototype.indexOf.call(slides, e.target)); }
            });
        }, { root: track, threshold: 0.6 });
        slides.forEach(function (s) { io.observe(s); });
    }

    var prev = hero.querySelector('.tk-hero-prev');
    var next = hero.querySelector('.tk-hero-next');
    if (prev) { prev.addEventListener('click', function () { go(current - 1); }); }
    if (next) { next.addEventListener('click', function () { go(current + 1); }); }
    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); }); });

    function stop() {
        if (timer) { clearTimeout(timer); timer = null; }
        hero.classList.remove('is-running');
    }
    function start() {
        stop();
        if (reduce || paused || !(interval > 0) || document.hidden) { return; }
        void hero.offsetWidth; // restart the progress animation
        hero.classList.add('is-running');
        timer = setTimeout(function () { go(current + 1); }, interval);
    }

    hero.addEventListener('mouseenter', function () { paused = true; stop(); });
    hero.addEventListener('mouseleave', function () { paused = false; start(); });
    hero.addEventListener('focusin', function () { paused = true; stop(); });
    hero.addEventListener('focusout', function () { paused = false; start(); });
    document.addEventListener('visibilitychange', start);
    start();
})();
