(() => {
	'use strict';

	const cfg = window.rodolfoParallax;
	if (
		!cfg ||
		!cfg.selector ||
		!window.IntersectionObserver ||
		!window.matchMedia ||
		!window.CSS ||
		!CSS.supports('translate', '0 1px') ||
		!CSS.supports('scale', '1.1')
	) {
		return;
	}

	const reduced = matchMedia('(prefers-reduced-motion: reduce)');
	const small = matchMedia('(max-width: 767px)');
	const items = [...document.querySelectorAll(cfg.selector)]
		.map((box) => ({ box, img: box.querySelector('img') }))
		.filter((x) => x.img);
	const visible = new Set();
	const strength = Math.max(0, Math.min(0.1, Number(cfg.strength) || 0.035));

	let observer = null;
	let frame = 0;
	let active = false;

	function draw() {
		frame = 0;
		if (!active) {
			return;
		}
		const h = window.innerHeight || document.documentElement.clientHeight;
		const updates = [];

		for (const x of visible) {
			const r = x.box.getBoundingClientRect();
			const ir = x.img.offsetHeight;
			if (!r.height || !ir) {
				continue;
			}
			const amount = Math.min(r.height, ir) * strength;
			const progress = Math.max(-1, Math.min(1, (h / 2 - r.top - r.height / 2) / ((h + r.height) / 2)));
			const scale = 1 + (2 * amount) / ir;
			updates.push([x, amount * progress, scale]);
		}

		for (const [x, y, s] of updates) {
			x.box.classList.add('tk-parallax-active');
			x.img.classList.add('tk-parallax-image');
			x.img.style.setProperty('--tk-parallax-y', y.toFixed(2) + 'px');
			x.img.style.setProperty('--tk-parallax-scale', s.toFixed(4));
		}
	}

	function schedule() {
		if (active && !frame) {
			frame = requestAnimationFrame(draw);
		}
	}

	function reset(x) {
		x.box.classList.remove('tk-parallax-active');
		x.img.classList.remove('tk-parallax-image');
		x.img.style.removeProperty('--tk-parallax-y');
		x.img.style.removeProperty('--tk-parallax-scale');
	}

	function stop() {
		active = false;
		if (frame) {
			cancelAnimationFrame(frame);
		}
		frame = 0;
		if (observer) {
			observer.disconnect();
		}
		observer = null;
		visible.clear();
		items.forEach(reset);
		window.removeEventListener('scroll', schedule);
		window.removeEventListener('resize', schedule);
	}

	function sync() {
		const allowed = !reduced.matches && (cfg.mobile || !small.matches);
		if (!allowed) {
			stop();
			return;
		}
		if (active || !items.length) {
			return;
		}
		active = true;
		const lookup = new Map(items.map((x) => [x.box, x]));
		observer = new IntersectionObserver((entries) => {
			for (const e of entries) {
				const x = lookup.get(e.target);
				if (e.isIntersecting) {
					visible.add(x);
				} else {
					visible.delete(x);
					reset(x);
				}
			}
			schedule();
		});
		items.forEach((x) => observer.observe(x.box));
		window.addEventListener('scroll', schedule, { passive: true });
		window.addEventListener('resize', schedule, { passive: true });
		schedule();
	}

	for (const m of [reduced, small]) {
		if (m.addEventListener) {
			m.addEventListener('change', sync);
		} else if (m.addListener) {
			m.addListener(sync);
		}
	}

	sync();
})();
