// Карта СНГ для «Пользователей» и «Статистики»: рисует регионы, двигает, приближает, открывает во весь экран.
// o.box — рамка .mapv; o.over — что лежит поверх карты и её не двигает; o.change() — вид карты изменился; o.reset() — нажали «Вся карта».
window.MapView = function (o) {
    'use strict';
    var M = window.SUBMW_CIS || {r: {}, c: {}}, W = 1000, H = 540, MIN = 45, NS = 'http://www.w3.org/2000/svg';
    var ICO = {
        plus: '<path d="M12 5v14M5 12h14"/>',
        minus: '<path d="M5 12h14"/>',
        all: '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        full: '<path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3M16 21h3a2 2 0 0 0 2-2v-3"/>',
        shrink: '<path d="M8 3v3a2 2 0 0 1-2 2H3M21 8h-3a2 2 0 0 1-2-2V3M3 16h3a2 2 0 0 1 2 2v3M16 21v-3a2 2 0 0 1 2-2h3"/>'
    };
    var box = o.box, paths = {}, vb = [0, 0, W, H];
    var raf = 0, anim = 0, hintT = 0, active = false, pushed = false, dragEnd = 0, ptrs = {}, from = null;

    var svg = document.createElementNS(NS, 'svg');
    var path = function (d, cls) { var p = document.createElementNS(NS, 'path'); p.setAttribute('d', d); p.setAttribute('class', cls); svg.appendChild(p); return p; };
    Object.keys(M.r).forEach(function (id) { paths[id] = path(M.r[id].d, 'rg'); paths[id].dataset.id = id; });
    Object.keys(M.c).forEach(function (cc) { path(M.c[cc], 'cb'); });
    box.insertBefore(svg, box.firstChild);

    var add = function (cls) { var e = document.createElement('div'); e.className = cls; box.appendChild(e); return e; };
    var zoom = add('mapv-zoom'), hint = add('mapv-hint'), tip = add('mapv-tip');
    zoom.setAttribute('role', 'group'); zoom.setAttribute('aria-label', 'Масштаб карты');
    hint.textContent = 'Нажмите на карту или держите Ctrl, чтобы приближать колёсиком';
    var face = function (b, ic, label) { b.innerHTML = UI.svg(ICO[ic], 15); b.setAttribute('aria-label', label); b.setAttribute('data-tip', label); };
    var btn = function (ic, label, fn) { var b = document.createElement('button'); b.type = 'button'; face(b, ic, label); b.addEventListener('click', fn); zoom.appendChild(b); return b; };

    var isFs = function () { return box.classList.contains('fs'); };
    var size = function () { var b = box.getBoundingClientRect(); return {left: b.left, top: b.top, width: b.width || W, height: b.height || H}; };
    var ratio = function () { if (!isFs()) return H / W; var b = size(); return b.height / b.width; };
    var maxW = function () { return Math.max(W, H / ratio()); };
    var clamp = function (v, lo, hi) { return Math.max(lo, Math.min(hi, v)); };
    // Вид задаётся центром и шириной; за край карты уходит не больше четверти
    var view = function (cx, cy, w) {
        w = clamp(w, MIN, maxW());
        var h = w * ratio();
        return [
            w >= W ? (W - w) / 2 : clamp(cx - w / 2, -w * .25, W - w * .75),
            h >= H ? (H - h) / 2 : clamp(cy - h / 2, -h * .25, H - h * .75),
            w, h
        ];
    };
    var draw = function () {
        cancelAnimationFrame(raf); raf = 0;
        svg.setAttribute('viewBox', vb.map(function (x) { return x.toFixed(2); }).join(' '));
        bIn.disabled = vb[2] <= MIN + .5; bOut.disabled = bAll.hidden = vb[2] >= maxW() - .5;
        o.change();
    };
    var set = function (v) { vb = v; if (!raf) raf = requestAnimationFrame(draw); };
    var go = function (cx, cy, w, smooth) {
        var to = view(cx, cy, w), was = vb, t0 = performance.now();
        cancelAnimationFrame(anim);
        if (!smooth || matchMedia('(prefers-reduced-motion: reduce)').matches) { vb = to; draw(); return; }
        var step = function (t) {
            var k = clamp((t - t0) / 220, 0, 1), e = 1 - Math.pow(1 - k, 3);
            set(was.map(function (f, i) { return f + (to[i] - f) * e; }));
            if (k < 1) anim = requestAnimationFrame(step);
        };
        anim = requestAnimationFrame(step);
    };
    // Приблизить так, чтобы точка (x, y) осталась на своём месте
    var near = function (x, y, factor) {
        var w = clamp(vb[2] / factor, MIN, maxW()), f = w / vb[2];
        return [x + (vb[0] + vb[2] / 2 - x) * f, y + (vb[1] + vb[3] / 2 - y) * f, w];
    };
    var zoomAt = function (x, y, factor) { var v = near(x, y, factor); go(v[0], v[1], v[2], true); };
    var zoomBy = function (factor) { zoomAt(vb[0] + vb[2] / 2, vb[1] + vb[3] / 2, factor); };
    var toMap = function (e) { var b = size(); return [vb[0] + (e.clientX - b.left) / b.width * vb[2], vb[1] + (e.clientY - b.top) / b.height * vb[3]]; };
    var reset = function () { go(W / 2, H / 2, maxW(), true); };
    var hideTip = function () { tip.style.display = 'none'; };

    var setFs = function (on) {
        var cx = vb[0] + vb[2] / 2, cy = vb[1] + vb[3] / 2;
        box.classList.toggle('fs', on);
        face(bFs, on ? 'shrink' : 'full', on ? 'Свернуть карту' : 'Во весь экран');
        go(cx, cy, vb[2], false);
        // Кнопка «Назад» сворачивает карту, а не уводит со страницы
        if (on && !pushed) { history.pushState({mapv: 1}, ''); pushed = true; }
    };
    var exitFs = function () { if (pushed) { pushed = false; history.back(); } setFs(false); };

    var bIn = btn('plus', 'Приблизить', function () { zoomBy(2); });
    var bOut = btn('minus', 'Отдалить', function () { zoomBy(.5); });
    var bAll = btn('all', 'Вся карта', function () { if (o.reset) o.reset(); reset(); });
    var bFs = btn('full', 'Во весь экран', function () { if (isFs()) exitFs(); else setFs(true); });

    if (history.state && history.state.mapv) history.replaceState(null, '');
    window.addEventListener('popstate', function () { if (pushed) { pushed = false; setFs(false); } });
    window.addEventListener('resize', function () { go(vb[0] + vb[2] / 2, vb[1] + vb[3] / 2, vb[2], false); });

    var over = function (e) { return e.target.closest('.mapv-zoom,' + o.over); };
    box.addEventListener('wheel', function (e) {
        if (over(e) && !e.ctrlKey && !e.metaKey) return;
        if (!active && !isFs() && !e.ctrlKey && !e.metaKey) {
            hint.classList.add('on'); clearTimeout(hintT); hintT = setTimeout(function () { hint.classList.remove('on'); }, 1400);
            return;
        }
        e.preventDefault();
        cancelAnimationFrame(anim);
        var m = toMap(e), v = near(m[0], m[1], Math.pow(1.0018, -(e.deltaMode === 1 ? e.deltaY * 33 : e.deltaY)));
        set(view(v[0], v[1], v[2]));
    }, {passive: false});
    box.addEventListener('mouseleave', function () { active = false; hideTip(); });
    box.addEventListener('dblclick', function (e) {
        if (over(e)) return;
        e.preventDefault();
        var m = toMap(e); zoomAt(m[0], m[1], e.shiftKey ? .5 : 2);
    });
    var grab = function () { var p = {}; Object.keys(ptrs).forEach(function (k) { p[k] = ptrs[k]; }); from = Object.keys(p).length ? {vb: vb, p: p} : null; };
    box.addEventListener('pointerdown', function (e) {
        if (e.button > 0 || over(e)) return;
        cancelAnimationFrame(anim);
        active = true; ptrs[e.pointerId] = [e.clientX, e.clientY]; grab();
    });
    window.addEventListener('pointermove', function (e) {
        if (!ptrs[e.pointerId]) return;
        ptrs[e.pointerId] = [e.clientX, e.clientY];
        var ids = Object.keys(ptrs), b = size(), v = from.vb, a0 = from.p[ids[0]], a = ptrs[ids[0]], w = v[2], c0 = a0, c = a;
        if (ids.length > 1) {
            var z0 = from.p[ids[1]], z = ptrs[ids[1]];
            w = clamp(w * (Math.hypot(a0[0] - z0[0], a0[1] - z0[1]) || 1) / (Math.hypot(a[0] - z[0], a[1] - z[1]) || 1), MIN, maxW());
            c0 = [(a0[0] + z0[0]) / 2, (a0[1] + z0[1]) / 2]; c = [(a[0] + z[0]) / 2, (a[1] + z[1]) / 2];
        } else if (!box.classList.contains('dragging') && Math.hypot(c[0] - c0[0], c[1] - c0[1]) < 5) return;
        box.classList.add('dragging'); hideTip();
        // Точка карты, что была под пальцами в начале, остаётся под ними
        var h = w * ratio(), x = v[0] + (c0[0] - b.left) / b.width * v[2], y = v[1] + (c0[1] - b.top) / b.height * v[3];
        set(view(x - (c[0] - b.left) / b.width * w + w / 2, y - (c[1] - b.top) / b.height * h + h / 2, w));
    });
    ['pointerup', 'pointercancel'].forEach(function (t) {
        window.addEventListener(t, function (e) {
            if (!ptrs[e.pointerId]) return;
            delete ptrs[e.pointerId]; grab();
            if (from || !box.classList.contains('dragging')) return;
            box.classList.remove('dragging'); dragEnd = Date.now();
        });
    });

    set(vb);
    return {
        paths: paths,
        go: go,
        reset: reset,
        isFs: isFs,
        exitFs: exitFs,
        width: function () { return vb[2]; },
        // Место точки карты в рамке, % слева и сверху
        at: function (x, y) { return [(x - vb[0]) / vb[2] * 100, (y - vb[1]) / vb[3] * 100]; },
        // Щелчок, которым закончили двигать карту, — не нажатие
        dragged: function () { return Date.now() - dragEnd < 250; },
        // Видимые регионы, которые на экране сливаются, — одной точкой; n — вес региона
        groups: function (list) {
            var k = size().width / vb[2], out = [];
            list.map(function (r) { return {ids: [r.id], x: M.r[r.id].x, y: M.r[r.id].y, n: r.n}; })
                .filter(function (p) { return p.x > vb[0] && p.x < vb[0] + vb[2] && p.y > vb[1] && p.y < vb[1] + vb[3]; })
                .sort(function (a, b) { return b.n - a.n; })
                .forEach(function (p) {
                    var hit = out.filter(function (g) { return Math.hypot((g.x - p.x) * k, (g.y - p.y) * k) < 28; })[0];
                    if (hit) hit.ids.push(p.ids[0]); else out.push(p);
                });
            return out;
        },
        hideTip: hideTip,
        tip: function (e, html) {
            tip.innerHTML = html; tip.style.display = 'block';
            var b = size(), x = e.clientX - b.left + 14, y = e.clientY - b.top + 14;
            if (x + tip.offsetWidth > b.width - 6) x = e.clientX - b.left - tip.offsetWidth - 14;
            if (y + tip.offsetHeight > b.height - 6) y = e.clientY - b.top - tip.offsetHeight - 14;
            tip.style.left = Math.max(6, x) + 'px'; tip.style.top = Math.max(6, y) + 'px';
        }
    };
};
