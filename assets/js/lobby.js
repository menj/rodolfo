/**
 * Landing design: topic tabs on the front page (inc/lobby.php → rodolfo_lx_front()).
 *
 * Without this file every topic panel shows, one after another, and the tab
 * links jump to them. With it the links become ARIA tabs: one panel at a
 * time, arrow keys, Home and End move between tabs.
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-tk-lx-tabs]').forEach(function (box) {
        var list = box.querySelector('.tk-lx-tablist');
        if (!list) { return; }
        var tabs = Array.prototype.slice.call(list.querySelectorAll('.tk-lx-tab'));
        var panels = tabs.map(function (t) { return document.getElementById(t.getAttribute('href').slice(1)); });
        if (tabs.length < 2 || panels.indexOf(null) !== -1) { return; }

        list.setAttribute('role', 'tablist');
        box.classList.add('is-tabbed');

        function select(i, focus) {
            tabs.forEach(function (t, n) {
                var on = n === i;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.setAttribute('tabindex', on ? '0' : '-1');
                panels[n].hidden = !on;
            });
            if (focus) { tabs[i].focus(); }
        }

        tabs.forEach(function (t, n) {
            t.setAttribute('role', 'tab');
            t.setAttribute('aria-controls', panels[n].id);
            panels[n].setAttribute('role', 'tabpanel');
            t.addEventListener('click', function (e) { e.preventDefault(); select(n, false); });
            t.addEventListener('keydown', function (e) {
                var to = null;
                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { to = (n + 1) % tabs.length; }
                if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { to = (n - 1 + tabs.length) % tabs.length; }
                if (e.key === 'Home') { to = 0; }
                if (e.key === 'End') { to = tabs.length - 1; }
                if (to !== null) { e.preventDefault(); select(to, true); }
            });
        });
        select(0, false);
    });
})();
