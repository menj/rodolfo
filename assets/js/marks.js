/**
 * Hand-drawn marks (inc/marks.php).
 *
 * For each <span class="tk-hand" data-hand="…">, draws a sketched SVG mark
 * beside the words once they scroll into view, then adds .is-drawn, which
 * switches off the plain CSS version in assets/css/marks.css. Strokes wobble
 * a little and are drawn twice, like a pen going over a line; the wobble is
 * seeded per mark, so a redraw after resizing keeps the same shape.
 *
 * Motion: strokes draw in one after another. Under prefers-reduced-motion, or
 * with body.tk-hd-still, they appear at once.
 *
 * Other scripts can ask for a redraw with
 * document.dispatchEvent(new Event('tk-hand:redraw')).
 */
(function () {
    'use strict';

    if (!document.createElementNS || !window.getComputedStyle) { return; }

    var NS = 'http://www.w3.org/2000/svg';
    var DURATION = 800;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var items = [];

    function still() {
        return reduce || document.body.classList.contains('tk-hd-still');
    }

    function round(n) { return Math.round(n * 10) / 10; }

    // Small seeded generator (Park–Miller), so every redraw looks the same.
    function random(seed) {
        var s = seed % 2147483647;
        if (s <= 0) { s += 2147483646; }
        return function () {
            s = (s * 16807) % 2147483647;
            return (s - 1) / 2147483646;
        };
    }

    function seedOf(text, n) {
        var h = 2166136261;
        for (var i = 0; i < text.length; i++) { h = Math.imul(h ^ text.charCodeAt(i), 16777619); }
        return Math.abs(h + n * 7919) || 1;
    }

    // A slightly bowed line with wobbling ends.
    function line(rnd, x1, y1, x2, y2, wobble) {
        var len = Math.sqrt((x2 - x1) * (x2 - x1) + (y2 - y1) * (y2 - y1));
        var w = Math.min(wobble, len * 0.06);
        function j() { return (rnd() - 0.5) * 2 * w; }
        var mx = (x1 + x2) / 2 + j();
        var my = (y1 + y2) / 2 + j();
        return 'M' + round(x1 + j()) + ' ' + round(y1 + j()) + ' Q' + round(mx) + ' ' + round(my) + ' ' + round(x2 + j()) + ' ' + round(y2 + j());
    }

    // An open loop around a box that overshoots where it started.
    function loop(rnd, cx, cy, rx, ry) {
        var steps = 16;
        var start = -Math.PI * (0.6 + rnd() * 0.3);
        var sweep = Math.PI * 2 + 0.3 + rnd() * 0.35;
        var pts = [];
        for (var i = 0; i <= steps; i++) {
            var t = start + sweep * i / steps;
            var k = 1 + (rnd() - 0.5) * 0.1;
            pts.push([cx + Math.cos(t) * rx * k, cy + Math.sin(t) * ry * k]);
        }
        var d = 'M' + round(pts[0][0]) + ' ' + round(pts[0][1]);
        for (i = 0; i < pts.length - 1; i++) {
            var p0 = pts[i - 1] || pts[i];
            var p1 = pts[i];
            var p2 = pts[i + 1];
            var p3 = pts[i + 2] || p2;
            d += ' C' + round(p1[0] + (p2[0] - p0[0]) / 6) + ' ' + round(p1[1] + (p2[1] - p0[1]) / 6) +
                ' ' + round(p2[0] - (p3[0] - p1[0]) / 6) + ' ' + round(p2[1] - (p3[1] - p1[1]) / 6) +
                ' ' + round(p2[0]) + ' ' + round(p2[1]);
        }
        return d;
    }

    // Line boxes of the words, relative to the SVG's origin.
    function boxes(el, origin) {
        var list = [];
        var rects = el.getClientRects();
        for (var i = 0; i < rects.length; i++) {
            var r = rects[i];
            if (r.width < 2 || r.height < 2) { continue; }
            list.push({ x: r.left - origin.left, y: r.top - origin.top, w: r.width, h: r.height });
        }
        return list;
    }

    function bounds(list) {
        var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
        list.forEach(function (b) {
            x1 = Math.min(x1, b.x); y1 = Math.min(y1, b.y);
            x2 = Math.max(x2, b.x + b.w); y2 = Math.max(y2, b.y + b.h);
        });
        return { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };
    }

    // Path strings (and a stroke width) for one mark.
    function shapes(type, list, rnd, size) {
        var out = [];
        var sw = Math.max(1.5, Math.min(3.5, size / 9));
        var pad = Math.max(3, Math.min(12, size * 0.18));
        var twice = function (fn) { out.push(fn()); out.push(fn()); };
        var b;
        switch (type) {
            case 'highlight':
                list.forEach(function (r) {
                    var y = r.y + r.h * 0.55;
                    out.push(line(rnd, r.x - 2, y, r.x + r.w + 2, y + (rnd() - 0.5) * 2, 2));
                });
                return { paths: out, width: Math.max(8, size * 0.82), cap: 'butt' };
            case 'strike':
                list.forEach(function (r) {
                    twice(function () { var y = r.y + r.h * 0.56; return line(rnd, r.x - 2, y, r.x + r.w + 2, y, 2.5); });
                });
                break;
            case 'cross':
                b = bounds(list);
                twice(function () { return line(rnd, b.x - 2, b.y + 2, b.x + b.w + 2, b.y + b.h - 2, 3); });
                twice(function () { return line(rnd, b.x + b.w + 2, b.y + 2, b.x - 2, b.y + b.h - 2, 3); });
                break;
            // Boxes and circles follow each line, so words that wrap are not
            // fenced in with the text between them. The text box of a large
            // font is taller than its line, so vertical room is trimmed.
            case 'box':
                list.forEach(function (r) {
                    var inset = r.h * 0.08;
                    var x1 = r.x - pad * 0.7, y1 = r.y + inset - pad * 0.3, x2 = r.x + r.w + pad * 0.7, y2 = r.y + r.h - inset + pad * 0.3;
                    twice(function () {
                        return line(rnd, x1, y1, x2, y1, 3) + ' ' + line(rnd, x2, y1, x2, y2, 3) + ' ' +
                            line(rnd, x2, y2, x1, y2, 3) + ' ' + line(rnd, x1, y2, x1, y1, 3);
                    });
                });
                break;
            case 'circle':
                list.forEach(function (r) {
                    var rx = r.w / 2 + pad * 1.1, ry = r.h * 0.44 + pad * 0.35;
                    twice(function () { return loop(rnd, r.x + r.w / 2, r.y + r.h / 2, rx, ry); });
                });
                break;
            case 'bracket':
                b = bounds(list);
                var arm = Math.max(5, size * 0.3), l = b.x - pad, r2 = b.x + b.w + pad, t = b.y - 2, bt = b.y + b.h + 2;
                twice(function () {
                    return line(rnd, l + arm, t, l, t, 1.5) + ' ' + line(rnd, l, t, l, bt, 2) + ' ' + line(rnd, l, bt, l + arm, bt, 1.5) + ' ' +
                        line(rnd, r2 - arm, t, r2, t, 1.5) + ' ' + line(rnd, r2, t, r2, bt, 2) + ' ' + line(rnd, r2, bt, r2 - arm, bt, 1.5);
                });
                break;
            default: // underline
                list.forEach(function (r) {
                    twice(function () { var y = r.y + r.h - Math.max(1, r.h * 0.06); return line(rnd, r.x - 1, y, r.x + r.w + 1, y + (rnd() - 0.5) * 2, 2.5); });
                });
        }
        return { paths: out, width: sw, cap: 'round' };
    }

    function draw(item, animate) {
        var el = item.el;
        var svg = item.svg;
        while (svg.firstChild) { svg.removeChild(svg.firstChild); }
        var origin = svg.getBoundingClientRect();
        var list = boxes(el, origin);
        if (!list.length) { return; }
        var size = parseFloat(getComputedStyle(el).fontSize) || 16;
        var set = shapes(item.type, list, random(item.seed), size);
        var total = 0;
        var made = set.paths.map(function (d) {
            var p = document.createElementNS(NS, 'path');
            p.setAttribute('d', d);
            p.setAttribute('fill', 'none');
            p.setAttribute('stroke', 'currentColor');
            p.setAttribute('stroke-width', set.width);
            p.setAttribute('stroke-linecap', set.cap);
            p.setAttribute('stroke-linejoin', 'round');
            svg.appendChild(p);
            var len = p.getTotalLength ? p.getTotalLength() : 0;
            total += len;
            return { p: p, len: len };
        });
        el.classList.add('is-drawn');
        if (!animate || !total) { return; }
        var delay = 0;
        made.forEach(function (m) {
            var time = DURATION * (m.len / total);
            m.p.style.strokeDasharray = m.len + ' ' + m.len;
            m.p.style.strokeDashoffset = m.len;
            m.p.getBoundingClientRect(); // commit the start state
            m.p.style.transition = 'stroke-dashoffset ' + Math.round(time) + 'ms ease-out ' + Math.round(delay) + 'ms';
            m.p.style.strokeDashoffset = '0';
            delay += time;
        });
    }

    function redraw() {
        items.forEach(function (item) { if (item.shown) { draw(item, false); } });
    }

    function setup(root) {
        var found = (root || document).querySelectorAll('.tk-hand:not([data-hand-ready])');
        Array.prototype.forEach.call(found, function (el, n) {
            el.setAttribute('data-hand-ready', '');
            var type = el.getAttribute('data-hand') || 'underline';
            var svg = document.createElementNS(NS, 'svg');
            svg.setAttribute('class', 'tk-hand-svg tk-hand-svg--' + type);
            svg.setAttribute('aria-hidden', 'true');
            svg.setAttribute('focusable', 'false');
            el.parentNode.insertBefore(svg, el);
            items.push({ el: el, svg: svg, type: type, seed: seedOf(el.textContent || '', items.length + n), shown: false });
        });
    }

    setup();
    if (!items.length) { return; }

    function show(item) {
        if (item.shown) { return; }
        item.shown = true;
        draw(item, !still());
    }

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (!e.isIntersecting) { return; }
                items.forEach(function (item) { if (item.el === e.target) { show(item); } });
                io.unobserve(e.target);
            });
        }, { rootMargin: '0px 0px -12% 0px' });
        items.forEach(function (item) { io.observe(item.el); });
    } else {
        items.forEach(show);
    }

    var timer = null;
    window.addEventListener('resize', function () {
        clearTimeout(timer);
        timer = setTimeout(redraw, 120);
    });
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(redraw); }
    document.addEventListener('tk-hand:redraw', redraw);
})();
