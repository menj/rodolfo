document.addEventListener('DOMContentLoaded', () => {
	const l10n = window.tkL10n || {};

	// Table of contents mobile disclosure + scroll-spy.
	const toc = document.querySelector('.tk-toc');
	if (toc) {
		const toggle = toc.querySelector('.tk-toc-toggle');
		if (toggle) {
			toggle.addEventListener('click', () => {
				const open = toc.classList.toggle('is-open');
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		}

		const targets = new Map();
		toc.querySelectorAll('.tk-toc-link').forEach((link) => {
			const id = decodeURIComponent((link.getAttribute('href') || '').slice(1));
			const heading = id && document.getElementById(id);
			if (heading) {
				targets.set(heading, link);
			}
		});

		if (targets.size && typeof IntersectionObserver !== 'undefined') {
			let current = null;
			const spy = new IntersectionObserver(
				(entries) => {
					entries.forEach((entry) => {
						if (entry.isIntersecting) {
							if (current) {
								current.classList.remove('is-current');
							}
							current = targets.get(entry.target);
							if (current) {
								current.classList.add('is-current');
							}
						}
					});
				},
				{ rootMargin: '0px 0px -70% 0px' }
			);
			targets.forEach((_link, heading) => spy.observe(heading));
		}
	}

	// Consent-gated privacy embeds.
	const EMBED_KEY = 'tkEmbedAllow';
	const allowedProviders = () => {
		try {
			return JSON.parse(localStorage.getItem(EMBED_KEY)) || [];
		} catch {
			return [];
		}
	};
	const mountEmbed = (gate) => {
		const frame = document.createElement('iframe');
		frame.src = gate.dataset.embedSrc;
		frame.title = gate.dataset.embedTitle || gate.dataset.embedProvider;
		if (gate.dataset.embedAllow) {
			frame.setAttribute('allow', gate.dataset.embedAllow);
		}
		frame.setAttribute('allowfullscreen', '');
		frame.setAttribute('loading', 'lazy');
		frame.className = 'tk-embed-frame';
		gate.replaceWith(frame);
	};

	document.querySelectorAll('.tk-embed-gate').forEach((gate) => {
		if (allowedProviders().includes(gate.dataset.embedProvider)) {
			mountEmbed(gate);
			return;
		}
		const btn = gate.querySelector('.tk-embed-gate-btn');
		const always = gate.querySelector('.tk-embed-gate-always');
		if (btn) {
			btn.addEventListener('click', () => {
				if (always && always.checked) {
					const list = allowedProviders();
					if (!list.includes(gate.dataset.embedProvider)) {
						list.push(gate.dataset.embedProvider);
						try {
							localStorage.setItem(EMBED_KEY, JSON.stringify(list));
						} catch {
							// Ignore storage write failures.
						}
					}
				}
				mountEmbed(gate);
			});
		}
	});

	// Lazy-load Cloudflare Turnstile on first comment-form focus.
	if (document.querySelector('#commentform .cf-turnstile')) {
		let loaded = false;
		document.getElementById('commentform').addEventListener('focusin', () => {
			if (loaded) {
				return;
			}
			loaded = true;
			const script = document.createElement('script');
			script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
			script.async = true;
			script.defer = true;
			document.head.appendChild(script);
		});
	}

	// Dark-mode switcher.
	const themeToggle = document.getElementById('theme-toggle');
	const rootEl = document.documentElement;
	if (themeToggle) {
		themeToggle.addEventListener('click', () => {
			if (rootEl.classList.contains('dark')) {
				rootEl.classList.remove('dark');
				localStorage.setItem('theme', 'light');
			} else {
				rootEl.classList.add('dark');
				localStorage.setItem('theme', 'dark');
			}
		});
	}

	// Mobile navigation drawer.
	const mobileToggle = document.getElementById('tk-mobile-toggle');
	const mobileMenu = document.getElementById('tk-mobile-menu');
	if (mobileToggle && mobileMenu) {
		mobileToggle.addEventListener('click', () => {
			const open = mobileMenu.classList.toggle('is-open');
			mobileToggle.setAttribute('aria-expanded', String(open));
		});
	}

	// Share / copy-permalink action.
	const shareBtn = document.getElementById('share-btn');
	if (shareBtn) {
		shareBtn.addEventListener('click', async () => {
			const { title, url } = shareBtn.dataset;
			let copied = false;
			try {
				if (navigator.share) {
					await navigator.share({ title, url });
				} else {
					await navigator.clipboard.writeText(url);
					copied = true;
				}
			} catch {
				// User cancelled share sheet or clipboard unavailable.
			}
			if (copied) {
				shareBtn.setAttribute('aria-label', l10n.linkCopied || 'Link copied!');
				shareBtn.classList.add('text-green-600', 'dark:text-green-400');
				setTimeout(() => {
					shareBtn.setAttribute('aria-label', l10n.share || 'Share');
					shareBtn.classList.remove('text-green-600', 'dark:text-green-400');
				}, 2000);
			}
		});
	}

	// LocalStorage reader bookmarks.
	const bookmarkBtn = document.getElementById('bookmark-btn');
	if (bookmarkBtn) {
		const postId = bookmarkBtn.dataset.postId;
		const BOOKMARK_KEY = 'tk_bookmarks';
		const readBookmarks = () => {
			try {
				return JSON.parse(localStorage.getItem(BOOKMARK_KEY) || '[]');
			} catch {
				return [];
			}
		};
		const syncBookmarkUi = (saved) => {
			bookmarkBtn.setAttribute('aria-label', saved ? (l10n.removeBookmark || 'Remove bookmark') : (l10n.bookmark || 'Bookmark'));
			bookmarkBtn.setAttribute('aria-pressed', String(saved));
			bookmarkBtn.classList.toggle('text-blue-600', saved);
			bookmarkBtn.classList.toggle('dark:text-blue-400', saved);
		};
		syncBookmarkUi(readBookmarks().includes(postId));
		bookmarkBtn.addEventListener('click', () => {
			const list = readBookmarks();
			const idx = list.indexOf(postId);
			if (idx === -1) {
				list.push(postId);
			} else {
				list.splice(idx, 1);
			}
			localStorage.setItem(BOOKMARK_KEY, JSON.stringify(list));
			syncBookmarkUi(idx === -1);
		});
	}

	// Cmd/Ctrl+K & '/' live search palette.
	const searchModal = document.getElementById('tk-search');
	if (searchModal) {
		const input = searchModal.querySelector('#tk-search-input');
		const resultsList = searchModal.querySelector('#tk-search-results');
		const emptyState = searchModal.querySelector('.tk-search-empty');
		const restEndpoint = searchModal.dataset.rest;
		const RECENT_KEY = 'tkRecentSearches';

		let activeIdx = -1;
		let debounceId;
		let priorFocus = null;

		const readRecent = () => {
			try {
				return JSON.parse(localStorage.getItem(RECENT_KEY)) || [];
			} catch {
				return [];
			}
		};
		const saveRecent = (term) => {
			if (!term || term.length < 2) {
				return;
			}
			const next = [term].concat(readRecent().filter((item) => item !== term)).slice(0, 5);
			try {
				localStorage.setItem(RECENT_KEY, JSON.stringify(next));
			} catch {
				// Ignore storage errors.
			}
		};
		const highlightRow = (idx) => {
			const rows = resultsList.querySelectorAll('.tk-search-item');
			rows.forEach((row) => row.classList.remove('is-active'));
			activeIdx = idx;
			if (idx >= 0 && rows[idx]) {
				rows[idx].classList.add('is-active');
			}
		};
		const showRecent = () => {
			const recents = readRecent();
			resultsList.innerHTML = '';
			activeIdx = -1;
			emptyState.hidden = true;
			recents.forEach((term) => {
				const li = document.createElement('li');
				li.setAttribute('role', 'option');
				li.className = 'tk-search-item tk-search-recent';
				const btn = document.createElement('button');
				btn.type = 'button';
				btn.innerHTML = '<span class="tk-search-item-title"></span><span class="tk-search-item-type"></span>';
				btn.querySelector('.tk-search-item-title').textContent = term;
				btn.querySelector('.tk-search-item-type').textContent = 'recent';
				btn.addEventListener('click', () => {
					input.value = term;
					input.focus();
					runQuery(term);
				});
				li.appendChild(btn);
				resultsList.appendChild(li);
			});
		};
		const renderResults = (items) => {
			resultsList.innerHTML = '';
			activeIdx = -1;
			emptyState.hidden = items.length > 0;
			items.forEach((item, idx) => {
				const li = document.createElement('li');
				li.setAttribute('role', 'option');
				li.className = 'tk-search-item';
				const link = document.createElement('a');
				link.href = item.url;
				link.innerHTML = '<span class="tk-search-item-title"></span>' + (item.subtype ? '<span class="tk-search-item-type"></span>' : '');
				link.querySelector('.tk-search-item-title').textContent = item.title || '(untitled)';
				if (item.subtype) {
					link.querySelector('.tk-search-item-type').textContent = item.subtype;
				}
				link.addEventListener('mouseenter', () => highlightRow(idx));
				link.addEventListener('click', () => saveRecent(input.value.trim()));
				li.appendChild(link);
				resultsList.appendChild(li);
			});
		};
		const runQuery = (term) => {
			if (!term || term.length < 2) {
				showRecent();
				return;
			}
			Promise.all([
				fetch(`${restEndpoint}?search=${encodeURIComponent(term)}&per_page=6&_fields=title,url,subtype`)
					.then((r) => (r.ok ? r.json() : []))
					.catch(() => []),
				fetch(`${restEndpoint}?search=${encodeURIComponent(term)}&type=term&subtype=category&per_page=3&_fields=title,url,subtype`)
					.then((r) => (r.ok ? r.json() : []))
					.catch(() => [])
			]).then(([posts, cats]) => {
				renderResults(posts.concat(cats).slice(0, 8));
			});
		};
		const openSearch = () => {
			priorFocus = document.activeElement;
			searchModal.hidden = false;
			document.body.style.overflow = 'hidden';
			requestAnimationFrame(() => {
				searchModal.classList.add('is-open');
				input.focus();
			});
			showRecent();
		};
		const closeSearch = () => {
			searchModal.classList.remove('is-open');
			document.body.style.overflow = '';
			setTimeout(() => {
				searchModal.hidden = true;
			}, 150);
			input.value = '';
			resultsList.innerHTML = '';
			emptyState.hidden = true;
			activeIdx = -1;
			if (priorFocus && typeof priorFocus.focus === 'function') {
				priorFocus.focus();
			}
			priorFocus = null;
		};
		const isOpen = () => !searchModal.hidden;

		input.addEventListener('input', () => {
			clearTimeout(debounceId);
			debounceId = setTimeout(() => runQuery(input.value.trim()), 180);
		});

		searchModal.addEventListener('keydown', (e) => {
			const rows = resultsList.querySelectorAll('.tk-search-item');
			if (e.key === 'ArrowDown') {
				e.preventDefault();
				highlightRow(Math.min(activeIdx + 1, rows.length - 1));
			} else if (e.key === 'ArrowUp') {
				e.preventDefault();
				highlightRow(Math.max(activeIdx - 1, 0));
			} else if (e.key === 'Enter' && activeIdx >= 0) {
				e.preventDefault();
				const target = rows[activeIdx].querySelector('a, button');
				if (target) {
					target.click();
				}
			} else if (e.key === 'Escape') {
				e.preventDefault();
				closeSearch();
			}
		});

		searchModal.querySelectorAll('[data-search-close]').forEach((el) => el.addEventListener('click', closeSearch));

		document.addEventListener('keydown', (e) => {
			const inField = /^(input|textarea|select)$/i.test(e.target.tagName) || e.target.isContentEditable;
			if ((e.key === 'k' || e.key === 'K') && (e.metaKey || e.ctrlKey)) {
				e.preventDefault();
				if (isOpen()) {
					closeSearch();
				} else {
					openSearch();
				}
			} else if (e.key === '/' && !inField && !isOpen()) {
				e.preventDefault();
				openSearch();
			}
		});

		document.querySelectorAll('.search-form input[name="s"]').forEach((field) => {
			field.addEventListener('focus', (e) => {
				e.preventDefault();
				field.blur();
				openSearch();
			});
			field.addEventListener('mousedown', (e) => {
				e.preventDefault();
				openSearch();
			});
		});
	}
});

// Numeric 1-9 quick-navigation shortcuts ([data-keynav]).
document.addEventListener('keydown', (e) => {
	if (e.metaKey || e.ctrlKey || e.altKey || /^(input|textarea|select)$/i.test(e.target.tagName) || e.target.isContentEditable) {
		return;
	}
	const palette = document.getElementById('tk-search-palette');
	if ((palette && !palette.hidden && !palette.classList.contains('hidden')) || !/^[1-9]$/.test(e.key)) {
		return;
	}
	const target = document.querySelector('[data-keynav="' + e.key + '"]');
	if (!target) {
		return;
	}
	e.preventDefault();
	const href = target.getAttribute('href') || '';
	if (href.startsWith('#')) {
		const anchor = document.querySelector(href);
		if (anchor) {
			anchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
			anchor.setAttribute('tabindex', '-1');
			anchor.focus({ preventScroll: true });
		}
	} else {
		window.location.href = href;
	}
});
