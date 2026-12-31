/**
 * Newsroom homepage: category tabs (inc/newsroom.php → rodolfo_nr_cat_tabs()).
 *
 * The server prints every panel, stacked under its own heading, with the tab
 * names as links to the panels. This script turns that into ARIA tabs: one
 * panel visible, arrow keys, Home and End move between tabs, and the choice
 * follows the URL hash. Without it the stacked version stays.
 *
 * Masthead search: a <details> drop-down, so it works without JavaScript.
 * When the theme's instant-search dialog (#tk-search, assets/js/main.js) is
 * on the page, the button opens that dialog instead. Otherwise focus moves to
 * the field on open, and Escape or a click outside closes the drop-down,
 * returning focus to the button.
 */
(function () {
	'use strict';

	document.querySelectorAll('[data-tk-nr-tabs]').forEach(function (root) {
		var list = root.querySelector('.tk-nr-tablist');
		var tabs = Array.prototype.slice.call(root.querySelectorAll('.tk-nr-tab'));
		if (!list || tabs.length < 2) {
			return;
		}
		var panels = tabs.map(function (tab) {
			return document.getElementById(tab.getAttribute('href').slice(1));
		});

		list.setAttribute('role', 'tablist');
		tabs.forEach(function (tab, i) {
			tab.setAttribute('role', 'tab');
			tab.setAttribute('aria-controls', panels[i].id);
			panels[i].setAttribute('role', 'tabpanel');
		});

		function select(index, focus) {
			tabs.forEach(function (tab, i) {
				var on = i === index;
				tab.setAttribute('aria-selected', on ? 'true' : 'false');
				tab.tabIndex = on ? 0 : -1;
				panels[i].hidden = !on;
			});
			if (focus) {
				tabs[index].focus();
			}
		}

		tabs.forEach(function (tab, i) {
			tab.addEventListener('click', function (e) {
				e.preventDefault();
				select(i, false);
			});
			tab.addEventListener('keydown', function (e) {
				var next = null;
				if (e.key === 'ArrowRight') {
					next = (i + 1) % tabs.length;
				} else if (e.key === 'ArrowLeft') {
					next = (i - 1 + tabs.length) % tabs.length;
				} else if (e.key === 'Home') {
					next = 0;
				} else if (e.key === 'End') {
					next = tabs.length - 1;
				}
				if (next !== null) {
					e.preventDefault();
					select(next, true);
				}
			});
		});

		var start = 0;
		panels.forEach(function (panel, i) {
			if (location.hash === '#' + panel.id) {
				start = i;
			}
		});
		select(start, false);
		root.classList.add('is-ready');
	});

	document.querySelectorAll('.tk-nr-search').forEach(function (box) {
		var summary = box.querySelector('summary');
		var field = box.querySelector('input[type="search"]');
		if (summary && field && document.getElementById('tk-search')) {
			summary.addEventListener('click', function (e) {
				e.preventDefault();
				// main.js opens its dialog on mousedown in any .search-form field.
				field.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, cancelable: true }));
			});
			return;
		}
		function close(refocus) {
			if (!box.open) {
				return;
			}
			box.open = false;
			if (refocus && summary) {
				summary.focus();
			}
		}
		box.addEventListener('toggle', function () {
			if (box.open && field) {
				field.focus();
			}
		});
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') {
				e.preventDefault();
				close(true);
			}
		});
		document.addEventListener('click', function (e) {
			if (!box.contains(e.target)) {
				close(false);
			}
		});
	});
}());
