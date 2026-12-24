(function () {
    var D = RV_CFG.map, HST = RV_CFG.hst;
    (function () {
        var p2 = function (n) { return (n < 10 ? '0' : '') + n; };
        var dm = function (d) { return p2(d.getDate()) + '.' + p2(d.getMonth() + 1); }, hm = function (d) { return p2(d.getHours()) + ':' + p2(d.getMinutes()); };
        document.querySelectorAll('.rvp [data-ts]').forEach(function (el) {
            var d = new Date(parseInt(el.getAttribute('data-ts'), 10) * 1000); if (isNaN(d.getTime())) return;
            if (el.classList.contains('ct-time')) el.textContent = d.getFullYear() + '-' + p2(d.getMonth() + 1) + '-' + p2(d.getDate()) + ' ' + hm(d);
            else if (el.classList.contains('ct-ago')) { var mn = Math.max(0, Math.round((Date.now() - d.getTime()) / 60000)); el.textContent = dm(d) + ' в ' + hm(d) + ' (' + (mn < 60 ? Math.max(1, mn) + ' мин' : mn < 2880 ? Math.round(mn / 60) + ' ч' : Math.round(mn / 1440) + ' дн') + ' назад)'; }
            else if (el.hasAttribute('data-tipr')) el.setAttribute('data-tip', dm(d) + ' ' + hm(d) + el.getAttribute('data-tipr'));
            else if (el.hasAttribute('data-f')) el.textContent = el.getAttribute('data-f') === 'hm' ? hm(d) : dm(d);
        });
    })();
    (function () {
        var sv = document.querySelector('.rv-chart'), out = document.getElementById('rvCsel');
        if (!sv || !window.matchMedia || !matchMedia('(hover:none)').matches) return;
        var gs = [].slice.call(sv.querySelectorAll('g[data-i]')), n = +sv.getAttribute('data-n') || 1, cur = null, on = false;
        if (!gs.length) return;
        gs.forEach(function (g) { g.setAttribute('data-ct', g.getAttribute('data-tip') || ''); g.removeAttribute('data-tip'); });
        var at = function (cx) {
            var r = sv.getBoundingClientRect(), i = (cx - r.left) / r.width * n, best = null, bd = 1e9;
            gs.forEach(function (g) { var d = Math.abs(+g.getAttribute('data-i') + .5 - i); if (d < bd) { bd = d; best = g; } });
            if (!best || best === cur) return;
            if (cur) cur.classList.remove('sel');
            cur = best; cur.classList.add('sel');
            if (out) out.textContent = cur.getAttribute('data-ct');
        };
        sv.addEventListener('pointerdown', function (e) { on = true; at(e.clientX); });
        sv.addEventListener('pointermove', function (e) { if (on) at(e.clientX); });
        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) { sv.addEventListener(t, function () { on = false; }); });
    })();
    var NAMES = RV_CFG.names;
    var Q0 = RV_CFG.q;
    var PER = RV_CFG.per;
    var MX = RV_CFG.mx, MXK = RV_CFG.mxKind;
    var MXQ = RV_CFG.mxQuery;
    var FQ = RV_CFG.cellQuery;
    var M = window.SUBMW_CIS;
    var CIS = {RU:1, BY:1, UA:1, MD:1, GE:1, AM:1, AZ:1, KZ:1, UZ:1, TM:1, KG:1, TJ:1};
    var KIND = {wifi: 'Wi-Fi', mobile: 'Мобильная', wired: 'Кабель', other: 'Другая'};
    var RCK = RV_CFG.recheck;
    var MED = ['< 100 мс', '100–200 мс', '200–400 мс', '400–800 мс', '0,8–1,5 с', '> 1,5 с'];
    var VIEWS = {all: [0, 0, 1000, 540]};
    var st = {view: 'all', vb: VIEWS.all.slice(), metric: 'fail', sel: null, side: null};
    var dn = null;
    try { dn = new Intl.DisplayNames(['ru'], {type: 'region'}); } catch (e) {}
    var ccName = function (cc) { try { return dn && cc ? dn.of(cc) : cc; } catch (e) { return cc; } };
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
    var ico = function (id, cls) { return '<svg class="rvi' + (cls ? ' ' + cls : '') + '"><use href="#rvi-' + id + '"/></svg>'; };
    var hasFlag = function (x) { return /^\s*[\u{1F1E6}-\u{1F1FF}]{2}/u.test(String(x || '')); };
    var placeNm = function (rg, cc) { return rg && M.r[rg] ? M.r[rg].n + ', ' + ccName(cc) : (cc ? ccName(cc) : 'без геопозиции'); };
    var flagFor = function (cc, name) { return hasFlag(name) || !cc ? '' : flag(cc) + ' '; };
    var flag = function (cc) { return /^[A-Z]{2}$/.test(cc || '') ? '<span class="rv-fl" data-tip="' + cc + '">' + String.fromCodePoint(0x1F1A5 + cc.charCodeAt(0), 0x1F1A5 + cc.charCodeAt(1)) + '</span>' : '<span class="rv-cc">??</span>'; };
    var fl = function (pf, pn) { return pn >= 20 ? pct(pf / pn) : pn > 0 ? pf + ' из ' + pn : '—'; };
    var pct = function (x) { return x === null || x === undefined ? '—' : x === 0 ? '0 %' : (x * 100 < 10 ? (x * 100).toFixed(1).replace('.', ',') : Math.round(x * 100)) + ' %'; };
    var qFail = function (x) { return x === null || x === undefined ? 0 : x < .01 ? 1 : x < .03 ? 2 : x < .10 ? 3 : x < .25 ? 4 : 5; };
    var qMed = function (m) { return m < 0 ? 0 : Math.min(5, m + 1); };
    var plural = function (n, a, b, c) { var m = n % 10, h = n % 100; return m === 1 && h !== 11 ? a : (m >= 2 && m <= 4 && (h < 10 || h >= 20) ? b : c); };
    var ago = function (ts) { if (!ts) return '—'; var s = Math.max(0, Date.now() / 1000 - ts); return s < 3600 ? Math.max(1, Math.round(s / 60)) + ' мин назад' : s < 172800 ? Math.round(s / 3600) + ' ч назад' : Math.round(s / 86400) + ' дн назад'; };
    var nameOf = function (s) { return NAMES[s] || ''; };
    document.querySelectorAll('[data-ccname]').forEach(function (el) { var cc = el.getAttribute('data-ccname'); if (/^[A-Z]{2}$/.test(cc)) el.textContent = ccName(cc); });

    var NODES = D.nodes || [];
    var DEVS = (D.devs || []).map(function (d, i) { return {i: i, s: d.s, h: d.h, p: d.p, m: d.m, o: d.o, c: d.c, lr: d.lr, nets: []}; });
    var NETS = (D.nets || []).map(function (x) {
        var n = {d: DEVS[x[0]], k: x[1], ip: x[2], cc: x[3], asn: x[4], org: x[5], loc: x[6], pn: x[7], pf: x[8], med: x[9], dead: x[10], frz: x[11], vok: x[12], hh: x[13], seen: x[14], ms: (D.ms && D.ms[x[15]]) || [], sub: x[16] || '', net: x[17] || '', rg: null};
        n.fail = n.pn >= 20 ? n.pf / n.pn : null;
        n.d.nets.push(n);
        return n;
    });
    var BEST = {};
    NETS.forEach(function (n) { n.ms.forEach(function (k) { var key = n.d.h + '|' + n.net + '|' + k, b = BEST[key]; if (!b || n.seen > b.seen) BEST[key] = n; }); });
    var top = function (n, k) { return BEST[n.d.h + '|' + n.net + '|' + k] === n; };
    var devN = function (list) { var o = {}; list.forEach(function (e) { o[(e.d || e).h] = 1; }); return Object.keys(o).length; };

    var rad = Math.PI / 180;
    var proj = function (la, lo) {
        var P = M.p, l = lo + P.l0; l = ((l + 180) % 360 + 360) % 360 - 180;
        var s0 = Math.sin(P.p1 * rad), n = (s0 + Math.sin(P.p2 * rad)) / 2, c = 1 + s0 * (2 * n - s0);
        var r = Math.sqrt(Math.max(0, c - 2 * n * Math.sin(la * rad))) / n, r0 = Math.sqrt(c) / n;
        return [P.tx + P.k * r * Math.sin(l * rad * n), P.ty - P.k * (r0 - r * Math.cos(l * rad * n))];
    };

    var gR = document.getElementById('rvGR'), gC = document.getElementById('rvGC'), NS = 'http://www.w3.org/2000/svg', PATHS = {};
    if (M && gR) {
        Object.keys(M.r).forEach(function (id) {
            var p = document.createElementNS(NS, 'path'); p.setAttribute('d', M.r[id].d); p.setAttribute('class', 'rg'); p.dataset.id = id; gR.appendChild(p); PATHS[id] = p;
        });
        Object.keys(M.c).forEach(function (cc) { var p = document.createElementNS(NS, 'path'); p.setAttribute('d', M.c[cc]); p.setAttribute('class', 'cb'); gC.appendChild(p); });
    }
    var BB = {};
    var regionOf = (function () {
        var cache = {};
        return function (loc, cc, sub) {
            if (!M || !CIS[cc]) return null;
            var key = (loc || '') + '|' + cc + '|' + (sub || '');
            if (key in cache) return cache[key];
            var byName = window.cisRegionByName ? window.cisRegionByName(M, cc, sub) : null;
            if (byName) return cache[key] = byName;
            if (!loc) return cache[key] = null;
            var a = loc.split(','), xy = proj(+a[0], +a[1]), hit = null, ha = 1e12, best = null, bd = 1e9;
            Object.keys(PATHS).forEach(function (id) {
                if (M.r[id].cc !== cc) return;
                var b = BB[id] || (BB[id] = PATHS[id].getBBox());
                var dx = Math.max(b.x - xy[0], 0, xy[0] - b.x - b.width), dy = Math.max(b.y - xy[1], 0, xy[1] - b.y - b.height), d0 = Math.hypot(dx, dy);
                if (d0 === 0 && b.width * b.height < ha) {
                    var pt = (window.DOMPoint ? new DOMPoint(xy[0], xy[1]) : null);
                    try { if (pt && PATHS[id].isPointInFill(pt)) { hit = id; ha = b.width * b.height; } } catch (e) {}
                }
                var dc = Math.hypot(M.r[id].x - xy[0], M.r[id].y - xy[1]) + d0 * 4;
                if (dc < bd) { bd = dc; best = id; }
            });
            return cache[key] = hit || (bd < 40 ? best : null);
        };
    })();
    NETS.forEach(function (n) { n.rg = regionOf(n.loc, n.cc, n.sub); });

    var netSt = function (nets) {
        var dead = {}, frz = {}, pn = 0, pf = 0, fr = 0, vok = 0, mb = [0, 0, 0, 0, 0, 0];
        nets.forEach(function (n) { n.dead.forEach(function (k) { dead[k] = 1; }); n.frz.forEach(function (k) { frz[k] = 1; }); pn += n.pn; pf += n.pf; fr += n.frz.length; vok += n.vok; if (n.med >= 0) mb[n.med] += n.pn - n.pf; });
        var tot = mb.reduce(function (a, b) { return a + b; }, 0), run = 0, med = -1;
        for (var i = 0; i < 6 && tot > 0; i++) { run += mb[i]; if (run * 2 >= tot) { med = i; break; } }
        var fail = pn >= 20 ? pf / pn : null, dk = Object.keys(dead).map(Number), fk = Object.keys(frz).map(Number);
        var s = 'ok', t = 'в порядке';
        if (dk.length) { s = 'bad'; t = dk.slice(0, 3).map(function (k) { return NODES[k].nm; }).join(', ') + (dk.length > 3 ? ' и ещё ' + (dk.length - 3) : '') + (dk.length === 1 ? ' не отвечает' : ' не отвечают'); }
        else if (fail !== null && fail >= .1) { s = 'bad'; t = 'неудачных пингов ' + pct(fail); }
        else if (fk.length) { s = 'warn'; t = '16–20 режется: ' + fk.length + ' ' + plural(fk.length, 'узел', 'узла', 'узлов'); }
        else if (fail !== null && fail >= .03) { s = 'warn'; t = 'неудачных пингов ' + pct(fail); }
        else if (med >= 3) { s = 'warn'; t = 'медиана ' + MED[med]; }
        return {st: s, stt: t, fail: fail, med: med, pn: pn, pf: pf, fr: fr, vok: vok, mb: mb};
    };
    DEVS.forEach(function (d) {
        d.here = d.nets.slice().sort(function (a, b) { return (b.hh - a.hh) || (b.seen - a.seen); })[0] || null;
        var r = netSt(d.nets);
        d.st = r.st; d.stt = r.stt; d.fail = r.fail; d.med = r.med;
    });

    var rank = {ok: 0, warn: 1, bad: 2};
    var bag = function (entries) {
        var pn = 0, pf = 0, fr = 0, vok = 0, mb = [0, 0, 0, 0, 0, 0], s = 'ok', cl = {};
        entries.forEach(function (e) {
            var r = e.r || (e.r = netSt(e.nets));
            pn += r.pn; pf += r.pf; fr += r.fr; vok += r.vok;
            for (var i = 0; i < 6; i++) mb[i] += r.mb[i];
            if (rank[r.st] > rank[s]) s = r.st;
            cl[e.d.s] = 1;
        });
        var tot = mb.reduce(function (a, b) { return a + b; }, 0), run = 0, med = -1;
        for (var i = 0; i < 6 && tot > 0; i++) { run += mb[i]; if (run * 2 >= tot) { med = i; break; } }
        return {devs: entries, n: devN(entries), k: Object.keys(cl).length, pn: pn, fail: pn >= 20 ? pf / pn : null, med: med, fr: fr, vok: vok, st: s};
    };
    var REG = {}, OUT = {}, NOREG = {}, NOGEO = [];
    var putIdx = {};
    var put = function (m, key, d, n) {
        var list = m[key] || (m[key] = []), ik = key + '|' + d.i, e = putIdx[ik];
        if (!e || e.m !== m) { e = putIdx[ik] = {d: d, nets: [], m: m}; list.push(e); }
        e.nets.push(n);
    };
    DEVS.forEach(function (d) {
        var placed = false;
        d.nets.forEach(function (n) {
            if (n.rg) { put(REG, n.rg, d, n); placed = true; }
            else if (n.cc && !CIS[n.cc]) { put(OUT, n.cc, d, n); placed = true; }
        });
        if (placed || !d.here) return;
        var withCc = d.nets.filter(function (n) { return n.cc; })[0];
        if (withCc) put(NOREG, withCc.cc, d, withCc); else NOGEO.push({d: d, nets: d.nets.slice()});
    });
    var RB = {};
    Object.keys(REG).forEach(function (id) { RB[id] = bag(REG[id]); });

    var regionQ = function (id) {
        var r = RB[id]; if (!r) return 0;
        if (st.metric === 'fail') return r.fail !== null ? qFail(r.fail) : 0;
        if (st.metric === 'med') return qMed(r.med);
        var all = r.fr + r.vok; if (!all) return 0; var b = r.fr / all;
        return b === 0 ? 1 : b < .1 ? 2 : b < .25 ? 3 : b < .5 ? 4 : 5;
    };
    var paint = function () {
        Object.keys(PATHS).forEach(function (id) {
            var p = PATHS[id], q = regionQ(id);
            p.setAttribute('class', 'rg' + (RB[id] ? ' has' : '') + (q ? ' q' + q : ''));
        });
        document.getElementById('rvMap').setAttribute('viewBox', st.vb.join(' '));
        dots();
        var L = {fail: ['< 1 %', '1–3 %', '3–10 %', '10–25 %', '≥ 25 %'], med: ['< 100 мс', '100–200 мс', '200–400 мс', '400–800 мс', '> 0,8 с'], frz: ['всё проходит', '< 10 % режется', '10–25 %', '25–50 %', '≥ 50 %']}[st.metric];
        document.getElementById('rvLegend').innerHTML = L.map(function (t, i) { return '<span><i style="background:var(--rq' + (i + 1) + ');opacity:.6"></i>' + t + '</span>'; }).join('')
            + '<span><i style="background:var(--accent);opacity:.4"></i>клиенты есть, данных мало</span><span><i style="background:var(--line)"></i>нет клиентов</span><span class="sv"></span>'
            + '<span><span class="dl" style="background:var(--rq1)"></span>всё работает</span><span><span class="dl" style="background:var(--rq3)"></span>деградация</span><span><span class="dl" style="background:var(--rq5)"></span>узлы не отвечают</span>';
    };
    var clusters = function () {
        var vb = st.vb, box = document.getElementById('rvMapBox').getBoundingClientRect(), k = box.width / vb[2] || 1, out = [];
        Object.keys(RB).map(function (id) { return {ids: [id], x: M.r[id].x, y: M.r[id].y, n: RB[id].n}; })
            .filter(function (p) { return p.x >= vb[0] + vb[2] * .02 && p.x <= vb[0] + vb[2] * .98 && p.y >= vb[1] + vb[3] * .03 && p.y <= vb[1] + vb[3] * .97; })
            .sort(function (a, b) { return b.n - a.n; })
            .forEach(function (p) {
                var hit = null;
                out.forEach(function (o) { if (!hit && Math.hypot((o.x - p.x) * k, (o.y - p.y) * k) < 30) hit = o; });
                if (hit) { hit.ids = hit.ids.concat(p.ids); hit.n += p.n; } else out.push(p);
            });
        return out;
    };
    var bagOf = function (ids) { var a = []; ids.forEach(function (id) { a = a.concat(REG[id] || []); }); return bag(a); };
    var dots = function () {
        var vb = st.vb, el = document.getElementById('rvDots');
        el.innerHTML = clusters().map(function (c) {
            var b = bagOf(c.ids), sz = b.n >= 10 ? 'l' : b.n >= 4 ? 'm' : 's', key = c.ids.slice().sort().join('+');
            return '<button type="button" class="rv-dot st-' + b.st + ' ' + sz + (st.sel && st.sel.key === key ? ' sel' : '') + '" style="left:' + ((c.x - vb[0]) / vb[2] * 100).toFixed(2) + '%;top:' + ((c.y - vb[1]) / vb[3] * 100).toFixed(2) + '%" data-ids="' + c.ids.join(',') + '" data-x="' + c.x + '" data-y="' + c.y + '" aria-label="' + esc(c.ids.map(function (id) { return M.r[id].n; }).join(', ')) + ': ' + b.n + '">' + b.n + '</button>';
        }).join('');
        el.querySelectorAll('.rv-dot').forEach(function (d) { d.addEventListener('click', function (e) { e.stopPropagation(); openPop(d.dataset.ids.split(','), +d.dataset.x, +d.dataset.y); }); });
        if (st.sel) placePop();
    };

    var rows = function (entries, where) {
        var by = {}, order = [];
        entries.forEach(function (e) { if (!e.r) e.r = netSt(e.nets); if (!by[e.d.s]) { by[e.d.s] = []; order.push(e.d.s); } by[e.d.s].push(e); });
        var worst = function (s) { return Math.max.apply(null, by[s].map(function (e) { return rank[e.r.st]; })); };
        order.sort(function (a, b) { return (worst(b) - worst(a)) || (by[b].length - by[a].length); });
        return order.map(function (s) {
            var es = by[s].slice().sort(function (a, b) { return rank[b.r.st] - rank[a.r.st]; }), e = es[0], nm = nameOf(s);
            var nets = []; es.forEach(function (x) { x.nets.forEach(function (n) { nets.push(n); }); });
            var n = nets[0] || {};
            var place = where ? (n.rg ? M.r[n.rg].n : (n.cc ? ccName(n.cc) : 'адрес неизвестен')) + ' · ' : '';
            var kinds = nets.map(function (x) { return ico(KIND[x.k] ? x.k : 'other'); }).join('');
            var asns = []; nets.forEach(function (x) { var t = x.asn ? 'AS' + x.asn + ' ' + x.org : 'AS —'; if (asns.indexOf(t) < 0) asns.push(t); });
            return '<button type="button" class="rv-crow" data-s="' + esc(s) + '"><span class="av">' + esc((nm || s).slice(0, 2).toUpperCase()) + '</span><span class="bd">'
                + '<span class="nm">' + esc(nm || s) + (nm ? '<code>' + esc(s.slice(0, 10)) + '</code>' : '') + '</span>'
                + '<span class="sub">' + es.map(function (x) { return ico(x.d.p === 'pc' ? 'pc' : 'android'); }).join('') + '<span>' + es.length + ' ' + plural(es.length, 'устройство', 'устройства', 'устройств') + '</span><span>·</span>' + kinds + '<span>' + esc(place) + esc(asns.join(', ')) + '</span></span>'
                + '<span class="st"><span class="rv-pill st-' + e.r.st + '">' + esc(e.r.stt) + '</span></span></span>' + ico('chev') + '</button>';
        }).join('');
    };
    var bindRows = function (root) { root.querySelectorAll('.rv-crow').forEach(function (b) { b.addEventListener('click', function () { openClient(b.dataset.s); }); }); };

    var openPop = function (ids, x, y) {
        st.sel = {ids: ids, x: x, y: y, key: ids.slice().sort().join('+')};
        var b = bagOf(ids), pop = document.getElementById('rvPop');
        pop.innerHTML = '<div class="rv-ph">' + flag(M.r[ids[0]].cc) + '<div style="min-width:0"><b>' + esc(ids.map(function (id) { return M.r[id].n; }).join(', ')) + '</b>'
            + '<div class="rv-pst"><span class="rv-pill st-mut">' + b.n + ' устр. · ' + b.k + ' ' + plural(b.k, 'клиент', 'клиента', 'клиентов') + '</span><span class="rq q' + qFail(b.fail) + '">неудачи ' + pct(b.fail) + '</span><span class="rv-pill st-mut">медиана ' + (MED[b.med] || '—') + '</span></div></div>'
            + '<button type="button" class="x" aria-label="Закрыть">' + ico('x') + '</button></div><div class="rv-pl">' + rows(b.devs, ids.length > 1) + '</div>';
        pop.classList.add('open');
        pop.querySelector('.x').addEventListener('click', closePop);
        bindRows(pop);
        dots();
    };
    var placePop = function () {
        var pop = document.getElementById('rvPop'), vb = st.vb, s = st.sel, box = document.getElementById('rvMapBox').getBoundingClientRect();
        var px = (s.x - vb[0]) / vb[2] * 100, py = (s.y - vb[1]) / vb[3] * 100;
        pop.style.left = pop.style.right = '';
        pop.style.maxHeight = (box.height - 16) + 'px';
        if (box.width < 560) pop.style.left = '8px';
        else if (px < 58) pop.style.left = 'calc(' + px + '% + 26px)'; else pop.style.right = 'calc(' + (100 - px) + '% + 26px)';
        var h = pop.offsetHeight, yy = py / 100 * box.height;
        pop.style.top = Math.max(8, Math.min(box.height - h - 8, yy - 40)) + 'px';
        var z = document.querySelector('.rv-zoom');
        if (z) {
            var zr = z.getBoundingClientRect(), pr = pop.getBoundingClientRect();
            if (pr.right > zr.left - 6 && pr.top < zr.bottom + 6 && pr.bottom > zr.top - 6) {
                var below = zr.bottom - box.top + 8, dx = px / 100 * box.width;
                var nl = pr.left - box.left - (pr.right - zr.left + 8);
                if (below + h <= box.height - 8) pop.style.top = below + 'px';
                else if (nl >= 8 && (nl + pr.width < dx - 14 || nl > dx + 14)) { pop.style.right = ''; pop.style.left = nl + 'px'; }
                else { pop.style.top = below + 'px'; pop.style.maxHeight = Math.max(160, box.height - below - 8) + 'px'; }
            }
        }
    };
    document.addEventListener('click', function (e) {
        if (!st.sel || Date.now() - drag.end < 250) return;
        var pop = document.getElementById('rvPop');
        if (pop.contains(e.target) || (e.target.closest && e.target.closest('.rv-dot, #rvGR path.has, .rv-drw, .rv-drw-bg'))) return;
        closePop();
    });
    var closePop = function () { st.sel = null; document.getElementById('rvPop').classList.remove('open'); dots(); };

    var side = function () {
        var list = Object.keys(OUT).map(function (cc) { return {cc: cc, b: bag(OUT[cc])}; }).sort(function (a, b) { return b.b.n - a.b.n; });
        var total = devN([].concat.apply([], list.map(function (x) { return x.b.devs; })));
        var row = function (key, title, sub, b, fl) {
            var on = st.side === key;
            return '<button type="button" class="rv-srow' + (on ? ' on' : '') + '" data-k="' + esc(key) + '">' + fl + '<span class="n">' + esc(title) + '<small>' + esc(sub) + '</small></span><span class="rv-sdot st-' + b.st + '"></span><span class="c">' + b.n + '</span></button>'
                + (on ? '<div class="rv-sexp">' + rows(b.devs, false) + '</div>' : '');
        };
        var h = '<div class="rv-sbox"><div class="rv-sh">' + ico('globe') + '<b>Вне СНГ</b><span class="rv-pill st-mut">' + total + ' устр.</span></div>'
            + (list.length ? list.map(function (x) { var n0 = x.b.devs[0].nets[0]; return row('o:' + x.cc, ccName(x.cc), x.b.k + ' ' + plural(x.b.k, 'клиент', 'клиента', 'клиентов') + (n0 && n0.asn ? ' · AS' + n0.asn + ' ' + n0.org : ''), x.b, flag(x.cc)); }).join('') : '<div class="muted" style="padding:.6rem .8rem;font-size:.8rem">Нет устройств за пределами СНГ.</div>') + '</div>';
        var nr = Object.keys(NOREG);
        if (nr.length) h += '<div class="rv-sbox"><div class="rv-sh">' + ico('pin') + '<b>СНГ, регион неизвестен</b></div>' + nr.map(function (cc) { var b = bag(NOREG[cc]); return row('r:' + cc, ccName(cc), 'нет координат адреса — нет базы городов или старые отчёты', b, flag(cc)); }).join('') + '</div>';
        if (NOGEO.length) h += '<div class="rv-sbox">' + row('n:', 'Без геопозиции', 'базы GeoIP нет или адрес ей неизвестен', bag(NOGEO), '<span class="rv-cc">??</span>') + '</div>';
        var el = document.getElementById('rvSide');
        el.innerHTML = h;
        el.querySelectorAll('.rv-srow').forEach(function (b) { b.addEventListener('click', function () { st.side = st.side === b.dataset.k ? null : b.dataset.k; side(); }); });
        bindRows(el);
    };

    var placeName = function (n) { return n.rg ? M.r[n.rg].n : (n.cc ? ccName(n.cc) : 'без геопозиции'); };
    var incidents = function () {
        var out = [], groups = {}, devSide = {}, ak = {}, pk = {};
        var cnt = function (o) { return o ? Object.keys(o).length : 0; };
        var bump = function (m, key, dead) { var c = m[key] || (m[key] = {ms: 0, dead: 0}); c.ms++; if (dead) c.dead++; };
        NETS.forEach(function (n) {
            if (!n.asn) return;
            n.ms.forEach(function (k) { if (!top(n, k)) return; var dd = n.dead.indexOf(k) >= 0; bump(ak, n.asn + '|' + k, dd); bump(pk, (n.rg || n.cc) + '|' + k, dd); });
        });
        var PHYS = {};
        DEVS.forEach(function (d) { (PHYS[d.h] = PHYS[d.h] || {h: d.h, subs: [], nets: [], d: d}).subs.push(d.s); PHYS[d.h].nets = PHYS[d.h].nets.concat(d.nets); });
        Object.keys(PHYS).forEach(function (hk) {
            var P = PHYS[hk], d = P.d;
            var dk = {};
            P.nets.forEach(function (n) { n.dead.forEach(function (k) { dk[k] = 1; }); });
            Object.keys(dk).map(Number).forEach(function (k) {
                var mine = P.nets.filter(function (n) { return n.ms.indexOf(k) >= 0 && top(n, k); });
                if (!mine.length || !mine.every(function (n) { return n.dead.indexOf(k) >= 0; })) return;
                var own = {}, pm = 0, pd = 0;
                mine.forEach(function (n) { if (n.asn && top(n, k)) own[n.asn] = (own[n.asn] || 0) + 1; });
                Object.keys(own).forEach(function (a) { var c = ak[a + '|' + k]; if (c) { pm += c.ms - own[a]; pd += c.dead - own[a]; } });
                var ok = pm - pd;
                if (pm >= 2 && ok / pm >= .8) { devSide[d.h + '|' + k] = 1; out.push({sev: 2.5, tag: 'dev', tagT: 'на устройстве', ic: 'phone', icc: 'info', t: NODES[k].nm + ' не отвечает только у ' + P.subs.map(function (s) { return nameOf(s) || s; }).join(', ') + ' — во всех сетях устройства', why: esc([d.m, d.o, d.c].filter(Boolean).join(', ')) + (d.m || d.o || d.c ? '. ' : '') + 'У ' + ok + ' из ' + pm + ' других сетей тех же провайдеров узел работает. Вероятно, устаревший конфиг или неверное время на устройстве — пусть обновит подписку.', client: d.s}); }
            });
        });
        var nodeAll = {};
        NODES.forEach(function (nd, k) {
            var ms = 0, dd = 0, asn = {};
            NETS.forEach(function (n) { if (n.ms.indexOf(k) < 0 || !top(n, k)) return; ms++; if (n.asn) asn[n.asn] = 1; if (n.dead.indexOf(k) >= 0 && !devSide[n.d.h + '|' + k]) dd++; });
            if (ms >= 3 && dd / ms >= .8) { nodeAll[k] = 1; out.push({sev: 4, tag: 'node', tagT: 'узел недоступен', ic: 'server', icc: 'bad', t: nd.nm + ' не отвечает почти ни у кого', why: 'Без ответа в <b>' + dd + ' из ' + ms + '</b> ' + plural(ms, 'сети', 'сетей', 'сетей') + (cnt(asn) >= 2 ? ' у разных провайдеров — скорее всего, лежит сам узел или его порт.' : ' — все они у одного провайдера, так что это может быть и блок у него.') + ' <code>' + esc(nd.a) + '</code>', node: nd.k}); }
        });
        NETS.forEach(function (n) {
            if (!n.asn) return;
            var key = n.asn + '|' + (n.rg || n.cc);
            var g = groups[key] = groups[key] || {asn: n.asn, org: n.org, pkey: n.rg || n.cc, place: placeName(n), rg: n.rg, devs: {}, ms: {}, dead: {}, frz: {}, msN: {}, deadN: {}};
            g.devs[n.d.h] = 1;
            n.ms.forEach(function (k) { if (!top(n, k)) return; (g.ms[k] = g.ms[k] || {})[n.d.h] = 1; g.msN[k] = (g.msN[k] || 0) + 1; if (n.dead.indexOf(k) >= 0) g.deadN[k] = (g.deadN[k] || 0) + 1; });
            n.dead.forEach(function (k) { if (top(n, k) && !devSide[n.d.h + '|' + k]) (g.dead[k] = g.dead[k] || {})[n.d.h] = 1; });
            n.frz.forEach(function (k) { if (top(n, k)) (g.frz[k] = g.frz[k] || {})[n.d.h] = 1; });
        });
        var isp = {}, frz = [];
        Object.keys(groups).forEach(function (key) {
            var g = groups[key], cmp = {};
            var dn = Object.keys(g.dead).map(Number).filter(function (k) {
                if (nodeAll[k] || cnt(g.dead[k]) < 2 || cnt(g.dead[k]) / Math.max(1, cnt(g.ms[k])) < .5) return false;
                var c = pk[g.pkey + '|' + k] || {ms: 0, dead: 0}, om = c.ms - (g.msN[k] || 0), od = c.dead - (g.deadN[k] || 0);
                if (om > 0 && od / om >= .5) return false;
                cmp[k] = om > 0;
                return true;
            });
            if (dn.length) {
                var hit = {}; dn.forEach(function (k) { Object.keys(g.dead[k]).forEach(function (i) { hit[i] = 1; }); });
                var ik = dn.join(',');
                (isp[ik] = isp[ik] || {dn: dn, places: []}).places.push({org: g.org, place: g.place, hit: cnt(hit), tot: cnt(g.devs), asn: g.asn, rg: g.rg, cmp: dn.every(function (k) { return cmp[k]; })});
            }
            var fz = Object.keys(g.frz).map(Number).filter(function (k) { return cnt(g.frz[k]) >= 2 && cnt(g.frz[k]) / Math.max(1, cnt(g.ms[k])) >= .5; });
            if (fz.length) { var fh = {}; fz.forEach(function (k) { Object.keys(g.frz[k]).forEach(function (i) { fh[i] = 1; }); }); frz.push({org: g.org, place: g.place, fz: fz, hit: cnt(fh), tot: cnt(g.devs), asn: g.asn, rg: g.rg}); }
        });
        var byAsn = function (list, part) {
            var o = {}, order = [];
            list.forEach(function (p) { if (!o[p.asn]) { o[p.asn] = {org: p.org, asn: p.asn, items: [], hit: 0}; order.push(p.asn); } o[p.asn].items.push(p); o[p.asn].hit += p.hit; });
            order.sort(function (a, b) { return o[b].hit - o[a].hit; });
            return {n: order.length, html: order.slice(0, 5).map(function (a) { var g = o[a]; return '<b>' + esc(g.org || 'AS' + a) + ' (AS' + a + ')</b>: ' + g.items.slice(0, 6).map(part).join(', ') + (g.items.length > 6 ? ' и ещё ' + (g.items.length - 6) : ''); }).join('; ') + (order.length > 5 ? '; ещё ' + (order.length - 5) + ' ' + plural(order.length - 5, 'провайдер', 'провайдера', 'провайдеров') : '')};
        };
        Object.keys(isp).forEach(function (ik) {
            var x = isp[ik], one = x.dn.length === 1, hy = x.dn.every(function (k) { return /hysteria|tuic|wireguard|quic/i.test(NODES[k].t); });
            x.places.sort(function (a, b) { return b.hit - a.hit; });
            var ga = byAsn(x.places, function (p) { return esc(p.place) + ' — ' + p.hit + ' из ' + p.tot + ' ' + plural(p.tot, 'устройства', 'устройств', 'устройств'); });
            out.push({sev: 3 + x.places.length / 1000, tag: 'isp', tagT: 'блок у провайдера', ic: 'xoct', icc: 'bad',
                t: x.dn.map(function (k) { return NODES[k].nm; }).join(', ') + ' не ' + (one ? 'отвечает' : 'отвечают') + ' у ' + ga.n + ' ' + plural(ga.n, 'провайдера', 'провайдеров', 'провайдеров'),
                why: ga.html + '. ' + (x.places.every(function (p) { return p.cmp; }) ? 'У других провайдеров в тех же местах ' + (one ? 'узел работает' : 'узлы работают') + '.' : x.places.some(function (p) { return p.cmp; }) ? 'Где есть с кем сравнить, у других провайдеров ' + (one ? 'узел работает' : 'узлы работают') + '; в остальных местах других провайдеров в отчётах нет.' : 'Других провайдеров в этих местах в отчётах нет — сравнить не с кем.') + (hy ? ' Все — на UDP (' + esc(NODES[x.dn[0]].t) + '): похоже, режется UDP.' : ''),
                mx: {nk: NODES[x.dn[0]].k, asn: x.places[0].asn}, rg: x.places[0].rg});
        });
        if (frz.length) {
            frz.sort(function (a, b) { return b.hit - a.hit; });
            var gf = byAsn(frz, function (p) { return esc(p.place) + ' — ' + p.fz.length + ' ' + plural(p.fz.length, 'узел', 'узла', 'узлов') + ', ' + p.hit + ' из ' + p.tot + ' ' + plural(p.tot, 'устройства', 'устройств', 'устройств'); });
            out.push({sev: 2, tag: 'frz', tagT: 'режется 16–20', ic: 'scissors', icc: 'warn', t: '16–20 режется у ' + gf.n + ' ' + plural(gf.n, 'провайдера', 'провайдеров', 'провайдеров') + ' — пинг есть, данные не идут',
                why: gf.html + '. Соединение рвётся после первых килобайт — так работает DPI. Помогает другой транспорт или порт.',
                mx: {nk: NODES[frz[0].fz[0]].k, asn: frz[0].asn}, rg: frz[0].rg});
        }
        var far = Object.keys(RB).filter(function (id) { return RB[id].med >= 3 && RB[id].pn >= 100; });
        if (far.length) out.push({sev: 1, tag: 'far', tagT: 'высокий пинг', ic: 'clock', icc: 'info', t: 'Высокий пинг: ' + far.slice(0, 6).map(function (id) { return M.r[id].n; }).join(', ') + (far.length > 6 ? ' и ещё ' + (far.length - 6) : ''), why: 'Медиана ' + MED[RB[far[0]].med] + ' и выше. Клиентам там стоит предложить узлы поближе.', rg: far[0]});
        return out.sort(function (a, b) { return b.sev - a.sev; });
    };
    var renderIncs = function () {
        var list = incidents(), el = document.getElementById('rvIncs'), lim = 8;
        if (!list.length) { el.innerHTML = '<div class="rv-inc"><span class="ic st-info">' + ico('check') + '</span><div><div class="t">Явных проблем нет</div><div class="why">' + (DEVS.length ? 'Ни один узел не молчит у групп клиентов, 16–20 не режется.' : 'Нет отчётов за период.') + '</div></div></div>'; return; }
        var draw = function (all) {
            el.innerHTML = list.slice(0, all ? list.length : lim).map(function (x, i) {
                return '<div class="rv-inc"><span class="ic st-' + x.icc + '">' + ico(x.ic) + '</span><div style="flex:1;min-width:0"><div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap"><span class="rv-tag ' + x.tag + '">' + x.tagT + '</span><span class="t">' + esc(x.t) + '</span></div><div class="why">' + x.why + '</div><div class="act">'
                    + (x.mx ? '<button type="button" class="btn ghost" data-i="' + i + '" data-a="mx">' + ico('list') + 'Кто именно</button>' : '')
                    + (x.rg ? '<button type="button" class="btn ghost" data-i="' + i + '" data-a="map">' + ico('pin') + 'На карте</button>' : '')
                    + (x.client ? '<button type="button" class="btn ghost" data-i="' + i + '" data-a="cl">' + ico('user') + 'Открыть клиента</button>' : '')
                    + (x.node ? '<a class="btn ghost" href="?' + esc(FQ) + '&tab=reports&node=' + esc(x.node) + '">' + ico('server') + 'Только этот узел</a>' : '')
                    + '</div></div></div>';
            }).join('') + (!all && list.length > lim ? '<div style="padding-top:.5rem"><button type="button" class="btn ghost" id="rvIncAll">Показать все (' + list.length + ')</button></div>' : '');
            var more = document.getElementById('rvIncAll'); if (more) more.addEventListener('click', function () { draw(true); });
            el.querySelectorAll('[data-a]').forEach(function (b) {
                b.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var x = list[+b.dataset.i];
                    if (b.dataset.a === 'cl') openClient(x.client);
                    if (b.dataset.a === 'mx') { var c = document.querySelector('.rv-mc[data-nk="' + x.mx.nk + '"][data-asn="' + x.mx.asn + '"]'); if (c) { c.click(); document.getElementById('rvMxCard').scrollIntoView({behavior: 'smooth'}); } }
                    if (b.dataset.a === 'map') showRegion(x.rg);
                });
            });
        };
        draw(false);
    };
    var showRegion = function (id) {
        var r = M.r[id]; if (!r) return;
        var v = st.vb, inside = r.x >= v[0] + v[2] * .05 && r.x <= v[0] + v[2] * .95 && r.y >= v[1] + v[3] * .05 && r.y <= v[1] + v[3] * .95;
        if (!inside || v[2] > 500) { var w = Math.min(v[2], 360); zoomTo([r.x - w / 2, r.y - w * .27, w, w * .54], false); }
        document.getElementById('rvMapBox').scrollIntoView({behavior: 'smooth', block: 'center'});
        var dot = Array.prototype.find.call(document.querySelectorAll('.rv-dot'), function (d) { return d.dataset.ids.split(',').indexOf(id) >= 0; });
        if (dot) openPop(dot.dataset.ids.split(','), +dot.dataset.x, +dot.dataset.y);
    };

    var MAPW = 1000, MAPH = 540, MINW = 45;
    var asp = function () { var bx = document.getElementById('rvMapBox'); if (!bx || !bx.classList.contains('fs')) return MAPH / MAPW; var b = bx.getBoundingClientRect(); return b.width > 0 && b.height > 0 ? b.height / b.width : MAPH / MAPW; };
    var maxW = function () { return Math.max(MAPW, MAPH / asp()); };
    var clampVB = function (v) {
        var a = asp(), w = Math.max(MINW, Math.min(maxW(), v[2])), h = w * a;
        var cx = v[0] + v[2] / 2, cy = v[1] + v[3] / 2;
        var x = Math.max(-w * .25, Math.min(MAPW - w * .75, cx - w / 2)), y = Math.max(-h * .25, Math.min(MAPH - h * .75, cy - h / 2));
        if (w >= MAPW) x = (MAPW - w) / 2;
        if (h >= MAPH) y = (MAPH - h) / 2;
        return [x, y, w, h];
    };
    var raf = 0, anim = 0;
    var redraw = function () { if (raf) return; raf = requestAnimationFrame(function () { raf = 0; document.getElementById('rvMap').setAttribute('viewBox', st.vb.map(function (v) { return v.toFixed(2); }).join(' ')); zoomUi(); dots(); }); };
    var zoomUi = function () {
        var near = function (a) { return a.every(function (v, i) { return Math.abs(v - st.vb[i]) < .5; }); };
        var zi = document.getElementById('rvZin'), zo = document.getElementById('rvZout'), zr = document.getElementById('rvZreset');
        if (zi) zi.disabled = st.vb[2] <= MINW + .5;
        if (zo) zo.disabled = st.vb[2] >= maxW() - .5;
        if (zr) zr.hidden = near(clampVB([0, 0, maxW(), maxW() * asp()]));
    };
    var zoomTo = function (v, animate) {
        var to = clampVB(v), from = st.vb.slice();
        cancelAnimationFrame(anim);
        if (!animate || window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) { st.vb = to; redraw(); return; }
        var t0 = performance.now();
        var step = function (t) {
            var k = Math.min(1, (t - t0) / 220), e = 1 - Math.pow(1 - k, 3);
            st.vb = from.map(function (f, i) { return f + (to[i] - f) * e; });
            redraw();
            if (k < 1) anim = requestAnimationFrame(step);
        };
        anim = requestAnimationFrame(step);
    };
    var zoomAt = function (factor, px, py, animate) {
        var v = st.vb, w = Math.max(MINW, Math.min(maxW(), v[2] / factor)), f = w / v[2];
        zoomTo([px - (px - v[0]) * f, py - (py - v[1]) * f, w, w * asp()], animate);
    };
    var mapBox = document.getElementById('rvMapBox');
    var toMap = function (cx, cy) { var b = mapBox.getBoundingClientRect(), v = st.vb; return [v[0] + (cx - b.left) / b.width * v[2], v[1] + (cy - b.top) / b.height * v[3]]; };
    var drag = {end: 0, ptrs: {}, moved: false, start: null};
    var hint = document.getElementById('rvZhint'), hintT = 0, mapActive = false;
    var showHint = function () { if (!hint) return; hint.classList.add('on'); clearTimeout(hintT); hintT = setTimeout(function () { hint.classList.remove('on'); }, 1400); };
    if (mapBox) {
        mapBox.addEventListener('wheel', function (e) {
            if (e.target.closest && e.target.closest('.rv-pop')) return;
            if (!mapActive && !e.ctrlKey && !e.metaKey) { showHint(); return; }
            e.preventDefault();
            var m = toMap(e.clientX, e.clientY);
            zoomAt(Math.pow(1.0018, -(e.deltaMode === 1 ? e.deltaY * 33 : e.deltaY)), m[0], m[1], false);
        }, {passive: false});
        mapBox.addEventListener('mouseleave', function () { mapActive = false; });
        mapBox.addEventListener('dblclick', function (e) {
            if (e.target.closest && e.target.closest('.rv-pop, .rv-zoom, .rv-dot')) return;
            e.preventDefault();
            var m = toMap(e.clientX, e.clientY); zoomAt(e.shiftKey ? .5 : 2, m[0], m[1], true);
        });
        mapBox.addEventListener('pointerdown', function (e) {
            if (e.button > 0 || (e.target.closest && e.target.closest('.rv-pop, .rv-zoom, .rv-dot'))) return;
            mapActive = true;
            drag.ptrs[e.pointerId] = {x: e.clientX, y: e.clientY};
            drag.moved = false;
            drag.start = {vb: st.vb.slice(), ptrs: JSON.parse(JSON.stringify(drag.ptrs))};
        });
        window.addEventListener('pointermove', function (e) {
            if (!drag.ptrs[e.pointerId] || !drag.start) return;
            drag.ptrs[e.pointerId] = {x: e.clientX, y: e.clientY};
            var ids = Object.keys(drag.ptrs), b = mapBox.getBoundingClientRect(), v0 = drag.start.vb, p0 = drag.start.ptrs;
            if (ids.length >= 2 && p0[ids[0]] && p0[ids[1]]) {
                var a = drag.ptrs[ids[0]], c = drag.ptrs[ids[1]], a0 = p0[ids[0]], c0 = p0[ids[1]];
                var d0 = Math.hypot(a0.x - c0.x, a0.y - c0.y) || 1, d1 = Math.hypot(a.x - c.x, a.y - c.y) || 1;
                var w = Math.max(MINW, Math.min(maxW(), v0[2] * d0 / d1)), mx0 = (a0.x + c0.x) / 2, my0 = (a0.y + c0.y) / 2, mx1 = (a.x + c.x) / 2, my1 = (a.y + c.y) / 2;
                var px = v0[0] + (mx0 - b.left) / b.width * v0[2], py = v0[1] + (my0 - b.top) / b.height * v0[3], h = w * asp();
                st.vb = clampVB([px - (mx1 - b.left) / b.width * w, py - (my1 - b.top) / b.height * h, w, h]);
                drag.moved = true; redraw(); return;
            }
            var q = p0[e.pointerId]; if (!q) return;
            var dx = e.clientX - q.x, dy = e.clientY - q.y;
            if (!drag.moved && Math.hypot(dx, dy) < 5) return;
            if (!drag.moved) { drag.moved = true; mapBox.classList.add('dragging'); tip.style.display = 'none'; }
            st.vb = clampVB([v0[0] - dx / b.width * v0[2], v0[1] - dy / b.height * v0[3], v0[2], v0[3]]);
            redraw();
        });
        var up = function (e) {
            if (!drag.ptrs[e.pointerId]) return;
            delete drag.ptrs[e.pointerId];
            if (drag.moved) drag.end = Date.now();
            mapBox.classList.remove('dragging');
            drag.start = Object.keys(drag.ptrs).length ? {vb: st.vb.slice(), ptrs: JSON.parse(JSON.stringify(drag.ptrs))} : null;
        };
        window.addEventListener('pointerup', up);
        window.addEventListener('pointercancel', up);
        var zbtn = function (id, fn) { var el = document.getElementById(id); if (el) el.addEventListener('click', fn); };
        zbtn('rvZin', function () { zoomAt(2, st.vb[0] + st.vb[2] / 2, st.vb[1] + st.vb[3] / 2, true); });
        zbtn('rvZout', function () { zoomAt(.5, st.vb[0] + st.vb[2] / 2, st.vb[1] + st.vb[3] / 2, true); });
        zbtn('rvZreset', function () { closePop(); zoomTo([0, 0, maxW(), maxW() * asp()], true); });
        var fsPushed = false;
        var setFs = function (on) {
            var w = st.vb[2], cx = st.vb[0] + st.vb[2] / 2, cy = st.vb[1] + st.vb[3] / 2, fb = document.getElementById('rvZfs');
            mapBox.classList.toggle('fs', on);
            if (fb) { fb.setAttribute('aria-label', on ? 'Свернуть карту' : 'Во весь экран'); fb.title = on ? 'Свернуть карту' : 'Во весь экран'; fb.querySelector('use').setAttribute('href', on ? '#rvi-shrink' : '#rvi-full'); }
            cancelAnimationFrame(anim);
            st.vb = clampVB([cx - w / 2, cy - w * asp() / 2, w, w * asp()]);
            redraw();
            if (on && !fsPushed) { history.pushState({rvMap: 1}, ''); fsPushed = true; }
        };
        var exitFs = function () { if (fsPushed) { fsPushed = false; history.back(); } setFs(false); };
        if (history.state && history.state.rvMap) history.replaceState(null, '');
        zbtn('rvZfs', function () { if (mapBox.classList.contains('fs')) exitFs(); else setFs(true); });
        window.addEventListener('popstate', function () { if (fsPushed) { fsPushed = false; setFs(false); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mapBox.classList.contains('fs') && !document.querySelector('.rv-drw.open, .rv-mod.open')) exitFs(); }, true);
        window.addEventListener('resize', function () { if (mapBox.classList.contains('fs')) { st.vb = clampVB(st.vb); redraw(); } });
    }

    var histWhy = function (seen) {
        if (!HST.with) return 'Почасовой истории ещё нет ни в одном отчёте: все отчёты за период пришли до обновления прослойки. Клиент шлёт отчёт при плановом обновлении подписки, не чаще раза в 6 часов — полоса заполнится со следующего.';
        if (seen < HST.first) return 'Этот отчёт пришёл ' + ago(seen) + ', до обновления прослойки — по часам он не разложен. Первый отчёт с историей пришёл ' + ago(HST.first) + '; у этого устройства полоса заполнится со следующего отчёта (не чаще раза в 6 часов).';
        return 'В отчёте ' + ago(seen) + ' не было часов с пингами до этого узла в этой сети.';
    };
    var hoursTbl = function (r, day, dayNm) {
        if (!r.hc || !r.hh) return '';
        var cells = r.hc.split(','), len = cells.length, rows = [], w6 = 0;
        for (var i = len - 1; i >= 0; i--) {
            if (!cells[i]) continue;
            var v = cells[i].split('.').map(function (x) { return parseInt(x, 36) || 0; });
            while (v.length < 8) v.push(0);
            var row = {t: r.hh - (len - 1 - i) * 3600, pn: v[0], pf: Math.min(v[1], v[0]), b: v.slice(2, 8), w6: false};
            if (row.pn > 0 && w6 < 6) { row.w6 = true; w6++; }
            rows.push(row);
        }
        if (!rows.length) return '';
        if (day) {
            rows = rows.filter(function (x) { return x.t >= day && x.t < day + 86400; });
            if (!rows.length) return '<div class="muted" style="font-size:.78rem;margin-top:.6rem">Почасовых замеров за этот день нет: по часам хранятся только последние 48 часов.</div>';
        }
        var p2 = function (n) { return (n < 10 ? '0' : '') + n; };
        var tf = function (t) { var d = new Date(t * 1000); return p2(d.getDate()) + '.' + p2(d.getMonth() + 1) + ' ' + p2(d.getHours()) + ':' + p2(d.getMinutes()); };
        var edge = Math.floor(Date.now() / 3600000) * 3600 - 47 * 3600, old = rows.filter(function (x) { return x.t < edge; }).length;
        var med = function (b) { var t = 0, s = 0; b.forEach(function (x) { t += x; }); if (!t) return -1; for (var i = 0; i < 6; i++) { s += b[i]; if (s * 2 >= t) return i; } return 5; };
        var bars = function (b) { var m = Math.max.apply(null, b.concat([1])); return '<span class="rv-hb">' + b.map(function (x, i) { return '<i class="h' + i + '" style="height:' + (x ? Math.max(2, Math.round(x / m * 16)) : 1) + 'px' + (x ? '' : ';opacity:.3') + '"></i>'; }).join('') + '</span>'; };
        return '<details class="rv-hrs"' + (CS.hro ? ' open' : '') + '><summary>По часам' + (day ? ' за ' + esc(dayNm) : '') + ' — ' + rows.length + ' ' + plural(rows.length, 'час', 'часа', 'часов') + ' с замерами</summary>'
            + '<div class="muted" style="font-size:.76rem;margin:.35rem 0 .2rem">Время — ваше. Подсвечены последние ' + w6 + ' ' + plural(w6, 'час', 'часа', 'часов') + ' с замерами: только по ним решается «не отвечает». Отдельные пинги клиент не присылает — только итоги за час.' + (old ? ' Бледные строки — ' + old + ' ' + plural(old, 'час', 'часа', 'часов') + ' раньше полосы: таблица идёт до последнего часа с замерами в этой сети.' : '') + '</div>'
            + '<div class="rv-wrap"><table class="rv-lt"><thead><tr><th>Час</th><th class="n">Пингов</th><th class="n">Неудачных</th><th>Медиана</th><th>Задержки</th></tr></thead><tbody>'
            + rows.map(function (x) { var m = med(x.b); return '<tr' + (x.w6 ? ' class="w6"' : x.t < edge ? ' class="ol" data-tip="Раньше полосы: этот час старше 48 часов от текущего момента"' : '') + '><td>' + tf(x.t) + '</td><td class="n">' + x.pn + '</td><td class="n">' + (x.pf ? '<span class="rq q' + (x.pf >= x.pn ? 5 : qFail(x.pf / x.pn)) + '">' + x.pf + '</span>' : '0') + '</td><td>' + (m >= 0 ? '<span class="rq q' + Math.min(5, m + 1) + '">' + MED[m] + '</span>' : '<span class="muted">—</span>') + '</td><td data-tip="' + esc(x.b.map(function (c, i) { return MED[i] + ': ' + c; }).join(' · ')) + '">' + bars(x.b) + '</td></tr>'; }).join('')
            + '</tbody></table></div></details>';
    };
    var histCells = function (hist, hh, lh) {
        var now = Math.floor(Date.now() / 3600000) * 3600, out = '';
        for (var i = 0; i < 48; i++) {
            var t = now - (47 - i) * 3600, ch = '.';
            if (hh > 0 && hist) { var j = hist.length - 1 - Math.round((hh - t) / 3600); if (j >= 0 && j < hist.length) ch = hist.charAt(j); }
            out += '<i class="' + (ch === 'x' ? 'hx' : /[0-5]/.test(ch) ? 'h' + ch : lh > 0 && t > lh ? 'hp' : '') + '"></i>';
        }
        return out;
    };
    var mxd = document.getElementById('rvMxd'), mxd0 = mxd ? mxd.innerHTML : '', mxT = document.getElementById('rvMxT'), mxNote = document.getElementById('rvMxNote'), mxSeq = 0, cellSeq = 0;
    var mxQ = function () { return MXQ + (MXQ ? '&' : '') + (MXK ? 'kind=' + encodeURIComponent(MXK) : ''); };
    var drawMx = function () {
        if (!mxT) return;
        document.querySelectorAll('#rvMxKind button').forEach(function (b) { b.classList.toggle('on', b.dataset.k === MXK); });
        var cols = MX.cols || [], cells = MX.cells || {};
        var rowsN = NODES.filter(function (n) { return cols.some(function (c) { return cells[n.k + '|' + c.asn]; }); });
        mxNote.textContent = cols.length ? cols.length + ' ' + plural(cols.length, 'провайдер', 'провайдера', 'провайдеров') + (MX.total > cols.length ? ' из ' + MX.total + ' — самые многочисленные' : '') + (cols.length > 6 ? ' · листаются вбок' : '') : '';
        mxd.style.minHeight = ''; mxd.style.opacity = ''; mxd.innerHTML = mxd0;
        if (!cols.length || !rowsN.length) { mxT.innerHTML = '<p class="muted">Нет данных за период' + (MXK ? ' в сетях «' + esc(MXK === 'home' ? 'Домашний' : KIND[MXK] || MXK) + '»' : '') + '.</p>'; return; }
        mxT.innerHTML = '<div class="rv-wrap rv-mxs"><table class="rv-mx rv-mxw"><thead><tr><th class="rh">Узел</th>' + cols.map(function (c) {
            return '<th class="pc">' + flag(c.cc) + '<div class="o" data-tip="' + esc(c.org) + '">' + esc(c.org || '—') + '</div><div style="font-weight:400">AS' + c.asn + ' · ' + c.n + '</div></th>';
        }).join('') + '</tr></thead><tbody>' + rowsN.map(function (n) {
            return '<tr><td class="rh">' + flagFor(n.cc, n.nm) + '<b>' + esc(n.nm) + '</b><small>' + esc(n.t) + '</small></td>' + cols.map(function (col) {
                var c = cells[n.k + '|' + col.asn];
                if (!c || c.pn <= 0) return '<td><div class="rv-mc"><span class="a">—</span></div></td>';
                var cls = c.dead > 0 && c.dead >= c.n ? 'dead' : 'q' + qFail(c.fail);
                return '<td><button type="button" class="rv-mc ' + cls + '" data-nk="' + esc(n.k) + '" data-asn="' + col.asn + '" data-tip="' + esc(n.nm + ' × AS' + col.asn) + '"><span class="a">' + pct(c.fail) + (c.ffr > 0 ? ' <svg class="rvi" style="width:11px;height:11px"><use href="#rvi-scissors"/></svg>' : '') + '</span>'
                    + '<span class="b">' + (c.dead > 0 ? '<svg class="rvi"><use href="#rvi-xoct"/></svg> ' + c.dead + '/' + c.n : (MED[c.med] || '—')) + '</span></button></td>';
            }).join('') + '</tr>';
        }).join('') + '</tbody></table></div>';
        var wr = mxT.querySelector('.rv-mxs'); if (wr) wr.addEventListener('scroll', function () { wr.classList.toggle('sx', wr.scrollLeft > 2); }, {passive: true});
    };
    document.querySelectorAll('#rvMxKind button').forEach(function (b) {
        b.addEventListener('click', function () {
            if (b.dataset.k === MXK) return;
            MXK = b.dataset.k; var seq = ++mxSeq; cellSeq++;
            document.querySelectorAll('#rvMxKind button').forEach(function (x) { x.classList.toggle('on', x === b); });
            mxT.style.minHeight = mxT.offsetHeight + 'px'; mxT.style.opacity = '.55';
            fetch('?ajax=rep_mx&' + mxQ(), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
                if (seq !== mxSeq) return;
                MX = j && j.ok ? j : {cols: [], cells: {}, total: 0}; mxT.style.opacity = ''; drawMx(); mxT.style.minHeight = '';
            }).catch(function () { if (seq !== mxSeq) return; mxT.style.opacity = ''; mxT.style.minHeight = ''; mxT.innerHTML = '<span class="muted">Не удалось загрузить.</span>'; });
        });
    });
    drawMx();
    if (mxT) mxT.addEventListener('click', function (e) {
        var c = e.target.closest('button.rv-mc'); if (!c) return;
        (function () {
            if (c.classList.contains('sel')) {
                c.classList.remove('sel');
                mxd.style.minHeight = ''; mxd.style.opacity = '';
                mxd.innerHTML = mxd0;
                return;
            }
            mxT.querySelectorAll('button.rv-mc.sel').forEach(function (x) { x.classList.remove('sel'); });
            c.classList.add('sel');
            var nd = NODES.find(function (n) { return n.k === c.dataset.nk; }) || {nm: c.dataset.nk, t: '', a: ''};
            mxd.style.minHeight = mxd.offsetHeight + 'px';
            mxd.style.opacity = '.55';
            var cseq = ++cellSeq;
            fetch('?ajax=rep_cell&' + mxQ() + '&nk=' + encodeURIComponent(c.dataset.nk) + '&asn=' + encodeURIComponent(c.dataset.asn), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
                if (!c.classList.contains('sel') || cseq !== cellSeq || !c.isConnected) return;
                var rs = (j && j.rows) || [];
                rs.forEach(function (r) { r.rg = regionOf(r.loc, r.cc, r.sub); if (r.name) NAMES[r.s] = r.name; });
                mxd.style.opacity = '';
                var un = {}; rs.forEach(function (r) { un[r.hw + '|' + r.net] = 1; }); var nn = Object.keys(un).length;
                mxd.innerHTML = '<h3>' + esc(nd.nm) + ' × AS' + esc(c.dataset.asn) + ' — ' + nn + ' ' + plural(nn, 'сеть', 'сети', 'сетей') + (rs.length > nn ? ' (' + rs.length + ' ' + plural(rs.length, 'строка', 'строки', 'строк') + ': устройство стоит в нескольких подписках)' : '') + '</h3><div class="muted" style="font-size:.8rem;margin-bottom:.5rem">' + esc(nd.t) + ' · <code>' + esc(nd.a) + '</code></div>'
                    + '<div class="rv-wrap"><table class="rv-lt"><thead><tr><th>Клиент</th><th>Устройство</th><th>Сеть</th><th>Регион</th><th>Адрес</th><th>Неудачи</th><th>Медиана</th><th>16–20</th><th>За 48 ч</th><th>Отчёт</th></tr></thead><tbody>'
                    + rs.map(function (r) {
                        return '<tr class="clk" data-s="' + esc(r.s) + '"><td><b style="color:var(--text-strong)">' + esc(r.name || r.s) + '</b>' + (r.name ? '<div class="muted"><code>' + esc(r.s.slice(0, 10)) + '</code></div>' : '') + '</td>'
                            + '<td>' + ico(r.p === 'pc' ? 'pc' : 'android') + ' ' + esc(r.m || (r.p === 'pc' ? 'ПК' : r.p === 'android' ? 'Android' : '—')) + (r.o ? '<div class="muted" style="font-size:.74rem">' + esc(r.o) + '</div>' : '') + '</td>'
                            + '<td>' + ico(KIND[r.k] ? r.k : 'other') + ' ' + esc(KIND[r.k] || r.k) + '</td><td>' + flag(r.cc) + ' ' + esc(r.rg ? M.r[r.rg].n : ccName(r.cc) || '—') + '</td><td><code>' + esc(r.ip || '—') + '</code></td>'
                            + '<td>' + (r.dead ? '<span class="rq q5">нет ответа</span>' : '<span class="rq q' + qFail(r.pn ? r.pf / r.pn : null) + '">' + fl(r.pf, r.pn) + '</span>') + '</td><td>' + (r.med >= 0 ? '<span class="rq q' + qMed(r.med) + '">' + MED[r.med] + '</span>' : '—') + '</td>'
                            + '<td>' + (r.v === 'frozen' ? '<span class="rv-pill st-warn">режется</span>' : r.v === 'ok' ? '<span class="rv-pill st-ok">проходит</span>' : '<span class="muted">—</span>') + '</td>'
                            + '<td><div class="rv-hist sm"' + (r.hist ? '' : ' data-tip="' + esc(histWhy(r.seen)) + '"') + '>' + histCells(r.hist, r.hh) + '</div></td><td class="muted" style="white-space:nowrap">' + ago(r.seen) + '</td></tr>';
                    }).join('') + '</tbody></table></div>';
                mxd.style.minHeight = '';
                mxd.querySelectorAll('tr.clk').forEach(function (t) { t.addEventListener('click', function () { openClient(t.dataset.s); }); });
            }).catch(function () { if (!c.classList.contains('sel') || cseq !== cellSeq) return; mxd.style.minHeight = ''; mxd.style.opacity = ''; mxd.innerHTML = '<span class="muted">Не удалось загрузить.</span>'; });
        })();
    });

    var drw = document.getElementById('rvDrw'), drwBg = document.getElementById('rvDrwBg'), mod = document.getElementById('rvMod'), CS = null;
    var closeMod = function () { mod.classList.remove('open'); if (!drw.classList.contains('open')) drwBg.classList.remove('open'); };
    var closeClient = function () { drw.classList.remove('open'); if (!mod.classList.contains('open')) drwBg.classList.remove('open'); };
    document.querySelectorAll('.rv-deadbtn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var k = -1; NODES.forEach(function (n, i) { if (n.k === btn.dataset.nk) k = i; });
            var devs = [];
            DEVS.forEach(function (d) { var dn = d.nets.filter(function (n) { return n.dead.indexOf(k) >= 0; }); if (dn.length) devs.push({d: d, nets: dn}); });
            var nd = NODES[k] || {nm: btn.dataset.nk, t: '', a: ''};
            mod.innerHTML = '<div class="rv-ph"><div style="min-width:0"><b>' + esc(nd.nm) + ' не отвечает</b><div class="rv-pst"><span class="rv-pill st-mut">' + devN(devs) + ' ' + plural(devN(devs), 'устройство', 'устройства', 'устройств') + '</span><span class="rv-pill st-mut">' + esc(nd.t) + '</span></div></div><button type="button" class="x" aria-label="Закрыть">' + ico('x') + '</button></div>'
                + '<div class="rv-pl">' + rows(devs, true) + '</div>';
            mod.classList.add('open'); drwBg.classList.add('open');
            mod.querySelector('.x').addEventListener('click', closeMod);
            mod.querySelectorAll('.rv-crow').forEach(function (b) { b.addEventListener('click', function () { closeMod(); openClient(b.dataset.s); }); });
        });
    });
    var frzSeq = 0;
    document.querySelectorAll('.rv-frzbtn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var v = btn.dataset.v, VN = {fr: 'режется', ok: 'работает'}, seq = ++frzSeq;
            var head = function (extra) { return '<div class="rv-ph"><div style="min-width:0"><b>Проверка 16–20: ' + VN[v] + '</b>' + (extra || '') + '</div><button type="button" class="x" aria-label="Закрыть">' + ico('x') + '</button></div>'; };
            mod.innerHTML = head() + '<div class="rv-pl"><div class="muted" style="padding:1rem">Загружаю…</div></div>';
            mod.classList.add('open'); drwBg.classList.add('open');
            mod.querySelector('.x').addEventListener('click', closeMod);
            fetch('?ajax=rep_frz&' + FQ + '&v=' + v + (btn.dataset.nk ? '&nk=' + encodeURIComponent(btn.dataset.nk) : '') + (btn.dataset.asn ? '&asn=' + encodeURIComponent(btn.dataset.asn) : ''), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
                if (seq !== frzSeq || !mod.classList.contains('open')) return;
                var rows = (j && j.rows) || [], dv = {}, st = j && j.src === 'state';
                rows.forEach(function (x) { dv[x.hw] = 1; });
                var ndn = function (k) { var r = k; NODES.forEach(function (n) { if (n.k === k) r = n.nm; }); return r; };
                var dd = function (t) { var x = new Date(t * 1000); return (x.getDate() < 10 ? '0' : '') + x.getDate() + '.' + (x.getMonth() < 9 ? '0' : '') + (x.getMonth() + 1); };
                mod.innerHTML = head('<div class="rv-pst"><span class="rv-pill st-mut">' + Object.keys(dv).length + ' ' + plural(Object.keys(dv).length, 'устройство', 'устройства', 'устройств') + '</span><span class="rv-pill st-mut">' + (st ? 'по последней проверке' : 'по дням периода') + '</span></div>')
                    + '<div class="rv-pl">' + (rows.length ? rows.map(function (x) {
                        var nm = x.nm || NAMES[x.s] || x.s, de = [x.m || (x.p === 'pc' ? 'ПК' : x.p === 'android' ? 'Android' : ''), x.cl ? 'Clod Clash ' + x.cl : ''].filter(Boolean).join(' · ');
                        return '<button type="button" class="rv-crow" data-s="' + esc(x.s) + '" data-hw="' + esc(x.hw) + '" data-k="' + esc(x.n + '|' + x.net) + '" data-d="' + (st ? 0 : x.ld) + '"><span class="av">' + esc(nm.slice(0, 2).toUpperCase()) + '</span><span class="bd"><span class="nm">' + esc(nm) + '</span><span class="sub">' + esc(de || x.hw.slice(0, 16)) + '</span><span class="sub">' + esc(ndn(x.n)) + ' · ' + esc((KIND[x.k] || x.k) + (x.org ? ' · ' + x.org : (x.asn ? ' · AS' + x.asn : ''))) + '</span>'
                            + '<span class="st"><span class="rq ' + (v === 'ok' ? 'q1' : 'q4') + '">' + (st ? VN[v] : x.c + ' из ' + x.t + ' ' + plural(x.t, 'проверки', 'проверок', 'проверок')) + '</span> <span class="muted" style="font-size:.74rem">' + (st ? 'последняя ' + dd(x.ld) : (x.days > 1 ? 'дней: ' + x.days + ', последний ' : '') + dd(x.ld)) + '</span></span></span></button>';
                    }).join('') : '<div class="muted" style="padding:1rem">Устройств с таким итогом за период нет.</div>') + '</div>';
                mod.querySelector('.x').addEventListener('click', closeMod);
                mod.querySelectorAll('.rv-crow').forEach(function (b) { b.addEventListener('click', function () { closeMod(); openClient(b.dataset.s, {hw: b.dataset.hw, cell: b.dataset.k, day: +b.dataset.d}); }); });
            }).catch(function () { if (seq === frzSeq) { var pl = mod.querySelector('.rv-pl'); if (pl) pl.innerHTML = '<div class="muted" style="padding:1rem">Не удалось загрузить</div>'; } });
        });
    });
    drwBg.addEventListener('click', function () { closeMod(); closeClient(); });
    document.addEventListener('keydown', function (e) { if (e.key !== 'Escape') return; if (mod.classList.contains('open')) closeMod(); else if (drw.classList.contains('open')) closeClient(); });
    var clientSeq = 0;
    var openClient = function (q, opt) {
        var seq = ++clientSeq;
        drw.innerHTML = '<div class="rv-dh"><h2>Загружаю…</h2><span class="sp"></span><button type="button" class="btn ghost" id="rvDrwX" aria-label="Закрыть">' + ico('x') + '</button></div>';
        drw.querySelector('#rvDrwX').addEventListener('click', closeClient);
        drw.classList.add('open'); drwBg.classList.add('open');
        fetch('?ajax=rep_client&' + FQ + '&q=' + encodeURIComponent(q), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
            if (seq !== clientSeq) return;
            if (!j || !j.ok || !j.card) { drw.querySelector('h2').textContent = 'Отчётов от этого клиента нет'; return; }
            var c = j.card;
            c.nk = {}; (c.nodes || []).forEach(function (n) { c.nk[n.k] = n; });
            c.rows.forEach(function (r) { r.rg = regionOf(r.loc, r.cc, r.sub); r.rgo = regionOf(r.ol || '', r.occ || r.cc, r.osb || ''); });
            c.devs.forEach(function (d) { if (d.pl) d.pl.rg = regionOf(d.pl.loc, d.pl.cc, d.pl.sub); });
            Object.keys(c.ips || {}).forEach(function (k) { c.ips[k].forEach(function (x) { x.rg = regionOf(x.loc, x.cc, x.sub); }); });
            if (c.name) NAMES[c.short] = c.name;
            CS = {c: c, dev: 0, cell: null, only: false, raw: ''};
            if ((!c.subs || !c.subs.length) && opt && opt.subs) { c.subs = opt.subs; c.hw = opt.hw; }
            var wantHw = (opt && opt.hw) || c.hw;
            if (wantHw) c.devs.forEach(function (x, i) { if (x.hw === wantHw) CS.dev = i; });
            if (opt) {
                if (opt.cell) { CS.cell = opt.cell; CS.jump = opt.cell; }
                if (opt.day !== undefined) CS.day = opt.day;
            }
            drawClient();
        }).catch(function () { if (seq !== clientSeq) return; var h = drw.querySelector('h2'); if (h) h.textContent = 'Не удалось загрузить'; });
    };
    var drawClient = function (keep) {
        var oldDb = drw.querySelector('.rv-db'), oldTop = oldDb ? oldDb.scrollTop : 0;
        var c = CS.c, d = c.devs[CS.dev] || c.devs[0], nm = c.name || nameOf(c.short);
        var rs = c.rows.filter(function (r) { return r.hw === d.hw; });
        var nets = [], nmap = {};
        rs.forEach(function (r) { if (!nmap[r.net]) { nmap[r.net] = {net: r.net, k: r.k, ip: '', ip6: '', cc: '', asn: 0, org: '', rg: null, hh: 0, seen: 0, cells: {}, ah: -1, rgo: null, occ: ''}; nets.push(nmap[r.net]); } var n = nmap[r.net]; n.cells[r.n] = r; n.hh = Math.max(n.hh, r.hh); n.seen = Math.max(n.seen, r.seen); if (r.ip && r.hh >= n.ah) { n.ah = r.hh; n.ip = r.ip; n.ip6 = r.ip6; n.cc = r.cc; n.asn = r.asn; n.org = r.org; n.rg = r.rg; n.rgo = r.rgo; n.occ = r.occ || r.cc; n.k = r.k; } });
        nets.sort(function (a, b) { return (b.hh - a.hh) || (b.seen - a.seen); });
        var label = function (n) { return (KIND[n.k] || n.k) + ' · ' + (n.org || (n.asn ? 'AS' + n.asn : 'провайдер неизвестен')); };
        var nkeys = []; rs.forEach(function (r) { if (r.pn > 0 && nkeys.indexOf(r.n) < 0) nkeys.push(r.n); });
        var nodeNm = function (k) { return (c.nk[k] && c.nk[k].nm) || k; };
        nkeys.sort(function (a, b) { return nodeNm(a).localeCompare(nodeNm(b)); });
        var peer = function (asn, k) { return c.peers[asn + '|' + k] || null; };
        var q2 = function (n) { return (n < 10 ? '0' : '') + n; };
        var tfm = function (t) { var x = new Date(t * 1000); return q2(x.getDate()) + '.' + q2(x.getMonth() + 1) + ' ' + q2(x.getHours()) + ':' + q2(x.getMinutes()); };
        var medOf = function (b) { var t = 0, s2 = 0; b.forEach(function (x) { t += x; }); if (!t) return -1; for (var i = 0; i < 6; i++) { s2 += b[i]; if (s2 * 2 >= t) return i; } return 5; };
        var dRows = (c.days || []).filter(function (r) { return r.hw === d.hw; });
        // День — общий для всей карточки: по нему же считаются плашки всех устройств,
        // и выбор другого устройства его не меняет
        var dayList = []; (c.days || []).forEach(function (r) { if (dayList.indexOf(r.d) < 0) dayList.push(r.d); }); dayList.sort(function (a, b) { return b - a; });
        // Первый выбор — по открытому устройству: «сегодня», если у него есть, иначе
        // его последний день, без дней — «48 ч сводно»
        if (CS.day === undefined || (CS.day && dayList.indexOf(CS.day) < 0)) {
            var own = []; dRows.forEach(function (r) { if (own.indexOf(r.d) < 0) own.push(r.d); }); own.sort(function (a, b) { return b - a; });
            CS.day = own.length ? (own.indexOf(c.today) >= 0 ? c.today : own[0]) : 0;
        }
        var dName = function (x) { if (x === c.today) return 'Сегодня'; if (x === c.today - 86400) return 'Вчера'; var t = new Date((x + c.tz) * 1000); return q2(t.getUTCDate()) + '.' + q2(t.getUTCMonth() + 1); };
        var dWd = function (x) { return ['вс', 'пн', 'вт', 'ср', 'чт', 'пт', 'сб'][new Date((x + c.tz) * 1000).getUTCDay()]; };
        var segState = function (hw, day) {
            var st = '';
            if (day) (c.days || []).forEach(function (r) { if (r.hw !== hw || r.d !== day || !r.pn) return; if (r.pf >= r.pn) st = 'bad'; else if (st !== 'bad' && (r.ffr > 0 || (r.pn >= 20 && r.pf / r.pn >= .10))) st = 'warn'; else if (!st) st = 'ok'; });
            else c.rows.forEach(function (r) { if (r.hw !== hw || !r.pn) return; if (r.dead) st = 'bad'; else if (st !== 'bad' && (r.v === 'frozen' || (r.fail !== null && r.fail >= .10))) st = 'warn'; else if (!st) st = 'ok'; });
            return st;
        };
        var dState = function (x) { return segState(d.hw, x) || 'mut'; };
        var buildM = function (day) {
            if (!day) return {nets: nets, map: nmap, keys: nkeys};
            var o = {nets: [], map: {}, keys: []};
            dRows.forEach(function (r) {
                if (r.d !== day) return;
                var n = o.map[r.net];
                if (!n) { var s = nmap[r.net]; n = o.map[r.net] = {net: r.net, k: s ? s.k : r.k, ip: s ? s.ip : '', ip6: '', cc: s ? s.cc : '', asn: s ? s.asn : r.asn, org: s ? s.org : r.org, hh: s ? s.hh : 0, seen: s ? s.seen : 0, cells: {}}; o.nets.push(n); }
                var pf = Math.min(r.pf, r.pn);
                n.cells[r.n] = {pn: r.pn, pf: pf, b: r.b, med: medOf(r.b), fail: r.pn >= 20 ? pf / r.pn : null, dead: r.pn > 0 && pf >= r.pn, fok: r.fok, ffr: r.ffr, vl: r.vl, vs: r.vs, va: r.va, hrs: r.hrs, tb: r.tb};
                if (r.pn > 0 && o.keys.indexOf(r.n) < 0) o.keys.push(r.n);
            });
            o.nets.sort(function (a, b) { return (b.hh - a.hh) || (b.seen - a.seen); });
            o.keys.sort(function (a, b) { return nodeNm(a).localeCompare(nodeNm(b)); });
            return o;
        };
        var M = buildM(CS.day);
        if (CS.jump && CS.day && CS.cell) { var jp = CS.cell.split('|'); if (!(M.map[jp[1]] && M.map[jp[1]].cells[jp[0]] && M.map[jp[1]].cells[jp[0]].pn)) { CS.day = 0; M = buildM(0); } }
        var mNets = M.nets, mMap = M.map, mKeys = M.keys;
        var dayM = !!CS.day, cut = function (y) { return dayM ? y.ffr > 0 : y.v === 'frozen'; };
        var diag = [];
        mKeys.forEach(function (k) {
            var on = mNets.filter(function (n) { return n.cells[k] && n.cells[k].pn > 0; }), dd = on.filter(function (n) { return n.cells[k].dead; });
            if (!dd.length) return;
            var pn = 0, pd = 0; dd.forEach(function (n) { var p = peer(n.asn, k); if (p) { pn += p.n; pd += p.dead; } });
            if (dd.length === on.length) {
                if (pn >= 2 && pd / pn < .2) diag.push({j: k + '|' + dd[0].net, s: 'bad', ic: 'phone', t: nodeNm(k) + ' не отвечает ни в одной сети устройства', w: 'У других клиентов тех же провайдеров (' + pn + ' ' + plural(pn, 'сеть', 'сети', 'сетей') + ') узел работает — дело в устройстве: обновить подписку, проверить дату и время, переустановить конфиг.'});
                else diag.push({j: k + '|' + dd[0].net, s: 'bad', ic: 'xoct', t: nodeNm(k) + ' не отвечает ни в одной сети устройства', w: pn ? 'У других клиентов тех же провайдеров тоже: без ответа ' + pd + ' из ' + pn + ' ' + plural(pn, 'сети', 'сетей', 'сетей') + ' — проблема не на устройстве.' : 'Сравнить не с кем — других клиентов этих провайдеров в отчётах нет.'});
            } else {
                dd.forEach(function (n) {
                    var p = peer(n.asn, k), alt = mKeys.filter(function (x) { var y = n.cells[x]; return y && !y.dead && !cut(y) && (y.fail === null || y.fail < .05); }).slice(0, 2).map(nodeNm);
                    diag.push({j: k + '|' + n.net, s: 'bad', ic: 'xoct', t: nodeNm(k) + ' не отвечает в сети «' + label(n) + '»', w: 'В других сетях устройства узел работает — режет сеть, а не узел.' + (p ? ' У других клиентов этого провайдера без ответа ' + p.dead + ' из ' + p.n + '.' : '') + (alt.length ? ' В этой сети работают: ' + esc(alt.join(', ')) + '.' : '')});
                });
            }
        });
        mNets.forEach(function (n) {
            var fz = mKeys.filter(function (k) { return n.cells[k] && cut(n.cells[k]); });
            var fa = 0, fb = 0; fz.forEach(function (k) { var y = n.cells[k], t = dayM && y.vl !== 'frozen' ? 0 : y.va; if (t > 0) { fa = fa ? Math.min(fa, t) : t; fb = Math.max(fb, t); } });
            if (fz.length) diag.push({j: fz[0] + '|' + n.net, s: 'warn', ic: 'scissors', t: '16–20 режется в сети «' + label(n) + '»: ' + fz.map(nodeNm).join(', '), w: 'Пинг до узлов проходит, а соединение рвётся после первых килобайт — признак DPI. Помогает другой транспорт или порт.' + (fa ? ' Проверка — ' + (fb - fa > 3600 ? tfm(fa) + '–' + (tfm(fa).slice(0, 5) === tfm(fb).slice(0, 5) ? tfm(fb).slice(6) : tfm(fb)) : tfm(fb)) + (dayM && CS.day !== c.today ? '.' : '; ' + (fa + RCK.frozen > Date.now() / 1000 ? 'клиент повторит её не раньше ' + tfm(fa + RCK.frozen) + ', пока приложение запущено, и новый итог придёт со следующим отчётом.' : 'повтор ожидался с ' + tfm(fa + RCK.frozen) + ' — новый итог придёт со следующим отчётом и заменит этот.')) : '')});
        });
        mNets.forEach(function (n) {
            var lo = mKeys.filter(function (k) { var y = n.cells[k]; return y && y.pn > 0 && !y.dead && y.fail !== null && y.fail >= .10; });
            if (lo.length) diag.push({j: lo[0] + '|' + n.net, s: 'warn', ic: 'xoct', t: 'Теряются пинги в сети «' + label(n) + '»: ' + lo.map(function (k) { return nodeNm(k) + ' — ' + pct(n.cells[k].fail); }).join(', '), w: 'Узел отвечает с перебоями: часть пингов осталась без ответа.'});
        });
        var mb = [0, 0, 0, 0, 0, 0], tp = 0, tf = 0;
        mNets.forEach(function (n) { mKeys.forEach(function (k) { var y = n.cells[k]; if (!y || !y.pn) return; tp += y.pn; tf += y.pf; if (dayM) y.b.forEach(function (x, i) { mb[i] += x; }); else if (y.med >= 0) mb[y.med] += y.pn - y.pf; }); });
        var tot = mb.reduce(function (a, b) { return a + b; }, 0), run = 0, med = -1;
        for (var i = 0; i < 6 && tot > 0; i++) { run += mb[i]; if (run * 2 >= tot) { med = i; break; } }
        if (med >= 3) {
            var cur = mNets[0], best = cur ? mKeys.filter(function (k) { return cur.cells[k] && cur.cells[k].med >= 0 && !cur.cells[k].dead; }).sort(function (a, b) { return cur.cells[a].med - cur.cells[b].med; }).slice(0, 2).map(nodeNm) : [];
            diag.push({s: 'warn', ic: 'clock', t: 'Высокий пинг: медиана ' + MED[med], w: best.length ? 'Ближе всего сейчас: ' + esc(best.join(', ')) + '.' : ''});
        }
        if (!diag.length) diag.push(tp ? {s: 'ok', ic: 'check', t: 'Все узлы отвечают во всех сетях', w: 'Неудачных пингов ' + pct(tp >= 20 ? tf / tp : null) + ', медиана ' + (MED[med] || '—') + '.'} : {s: 'mut', ic: 'clock', t: dayM ? 'За этот день пингов нет' : 'Пингов в отчётах нет', w: ''});
        var isBad = function (y) { return !!y && y.pn > 0 && (y.dead || y.ffr > 0 || y.v === 'frozen' || (y.fail !== null && y.fail >= .10) || y.med >= 3); };
        var probKeys = mKeys.filter(function (k) { return mNets.some(function (n) { return isBad(n.cells[k]); }); });
        if (!probKeys.length) CS.only = false;
        var show = CS.only ? probKeys : mKeys;
        if (!CS.cell || !mMap[CS.cell.split('|')[1]] || !mMap[CS.cell.split('|')[1]].cells[CS.cell.split('|')[0]]) {
            CS.cell = null;
            mKeys.some(function (k) { return mNets.some(function (n) { if (n.cells[k] && n.cells[k].dead) { CS.cell = k + '|' + n.net; return true; } return false; }); });
            if (!CS.cell) mKeys.some(function (k) { return mNets.some(function (n) { if (isBad(n.cells[k])) { CS.cell = k + '|' + n.net; return true; } return false; }); });
            if (!CS.cell && mKeys.length && mNets.length) CS.cell = mKeys[0] + '|' + mNets[0].net;
        }
        if (CS.only && !CS.jump && CS.cell && show.indexOf(CS.cell.split('|')[0]) < 0) {
            CS.cell = null;
            show.some(function (k) { return mNets.some(function (n) { if (isBad(n.cells[k])) { CS.cell = k + '|' + n.net; return true; } return false; }); });
        }
        var cell = function (r, key) {
            if (!r || !r.pn) return '<div class="rv-mc"><span class="a">—</span></div>';
            var sel = CS.cell === key ? ' sel' : '';
            if (r.dead) return '<button type="button" class="rv-mc dead' + sel + '" data-cell="' + esc(key) + '"><span class="a">нет ответа</span><span class="b">0 из ' + r.pn + '</span></button>';
            return '<button type="button" class="rv-mc q' + qFail(r.pf / r.pn) + sel + '" data-cell="' + esc(key) + '"><span class="a">' + fl(r.pf, r.pn) + (r.v === 'frozen' || r.ffr > 0 ? ' <svg class="rvi" style="width:11px;height:11px"><use href="#rvi-scissors"/></svg>' + (r.ffr > 1 ? r.ffr : '') : '') + '</span><span class="b">' + (MED[r.med] || '—') + '</span></button>';
        };
        var worst = function (hw) {
            var best = null, bs = 0;
            var score = function (dead, frz, fail, med) { return dead ? 4 : frz ? 3 : fail !== null && fail >= .03 ? 2 + fail : med >= 3 ? 1 + med / 10 : 0; };
            var take = function (sc, key) { if (sc > bs) { bs = sc; best = key; } };
            if (CS.day) (c.days || []).forEach(function (r) { if (r.hw === hw && r.d === CS.day && r.pn) take(score(r.pf >= r.pn, r.ffr > 0, r.pn >= 20 ? r.pf / r.pn : null, medOf(r.b)), r.n + '|' + r.net); });
            else c.rows.forEach(function (r) { if (r.hw === hw && r.pn) take(score(r.dead, r.v === 'frozen', r.fail, r.med), r.n + '|' + r.net); });
            return best;
        };
        var ipList = function (hw, n) {
            var list = (c.ips || {})[hw + '|' + n.net] || [];
            if (!list.length) return '';
            return '<details class="rv-ipl" data-net="' + esc(n.net) + '"' + (CS.ipo && CS.ipo[n.net] ? ' open' : '') + '><summary>Адреса сети ' + esc(PER) + ': ' + list.length + '</summary><table>'
                + list.map(function (x) { return '<tr><td><code>' + esc(x.ip) + '</code></td><td>' + flag(x.cc) + ' ' + esc(placeNm(x.rg, x.cc)) + '</td><td class="n" data-tip="Последний час с замерами с этого адреса">' + esc(tfm(x.lh)) + '</td></tr>'; }).join('')
                + '</table></details>';
        };
        var segTip = CS.day ? 'Итог за ' + (CS.day === c.today ? 'сегодня' : CS.day === c.today - 86400 ? 'вчера' : dName(CS.day)) : 'Итог за последние 48 часов';
        var devTabs = c.devs.map(function (x, i) {
            var xs = segState(x.hw, CS.day), bad = xs === 'bad', warn = xs === 'warn';
            return '<div role="button" tabindex="0" class="rv-dtab' + (i === CS.dev ? ' on' : '') + '" data-i="' + i + '">' + ico(x.p === 'pc' ? 'pc' : 'android') + '<span><span class="t">' + esc(x.m || (x.p === 'pc' ? 'ПК' : x.p === 'android' ? 'Android' : 'Устройство')) + '</span><span class="s">' + esc([x.o, x.c ? 'Clod Clash ' + x.c : ''].filter(Boolean).join(' · ') || x.hw.slice(0, 16)) + '</span></span><span style="flex:1"></span>' + (bad || warn ? '<button type="button" class="rv-pill rv-jump st-' + (bad ? 'bad' : 'warn') + '" data-tip="' + segTip + ' — показать проблемный узел">' + (bad ? 'проблемы' : 'деградация') + '</button>' : '<span class="rv-pill st-' + (xs ? 'ok' : 'mut') + '" data-tip="' + segTip + '">' + (xs ? 'в порядке' : 'нет замеров' + (CS.day ? ' за ' + (CS.day === c.today ? 'сегодня' : CS.day === c.today - 86400 ? 'вчера' : dName(CS.day)) : '')) + '</span>') + '</div>';
        }).join('');
        var sel = CS.cell ? CS.cell.split('|') : null, sr = sel && mMap[sel[1]] ? mMap[sel[1]].cells[sel[0]] : null, sn = sel ? mMap[sel[1]] : null, sp = sr && sn ? peer(sn.asn, sel[0]) : null;
        var lastSeen = 0; rs.forEach(function (r) { lastSeen = Math.max(lastSeen, r.seen); });
        var use = {}, useT = 0; rs.forEach(function (r) { if (r.tb > 0 && r.seen === lastSeen) { use[r.n] = (use[r.n] || 0) + r.tb; useT += r.tb; } });
        var gb = function (b) { var u = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'], i = 0; while (b >= 1024 && i < 4) { b /= 1024; i++; } return (i ? b.toFixed(b < 10 ? 1 : 0).replace('.', ',') : b) + ' ' + u[i]; };
        var p90b = function (b) { var t = 0, s2 = 0; b.forEach(function (x) { t += x; }); if (t < 20) return ''; for (var i = 0; i < 6; i++) { s2 += b[i]; if (s2 >= t * .9) return i < 5 ? ' · 90 % ответов — быстрее ' + ['100 мс', '200 мс', '400 мс', '800 мс', '1,5 с'][i] : ' · больше 10 % ответов — дольше 1,5 с'; } return ''; };
        var p90 = function (hc) { var b = [0, 0, 0, 0, 0, 0]; String(hc || '').split(',').forEach(function (c) { if (!c) return; c.split('.').slice(2, 8).forEach(function (x, i) { b[i] += parseInt(x, 36) || 0; }); }); return p90b(b); };
        var useTop = Object.keys(use).sort(function (a, b) { return use[b] - use[a]; }).slice(0, 3);
        var VTX = {ok: 'работает', frozen: 'режется'};
        var dayDetail = function (r, n, s) {
            var k = s[0], dnm = CS.day === c.today ? 'сегодня' : CS.day === c.today - 86400 ? 'вчера' : dName(CS.day), fz = r.fok + r.ffr;
            var hist = dRows.filter(function (x) { return x.n === k && x.net === n.net; }).sort(function (a, b) { return b.d - a.d; });
            var vcell = function (x) { if (!(x.fok + x.ffr)) return '<span class="muted">—</span>'; return '<span class="rv-vb">' + (x.ffr ? '<span class="rq q4">✂ ' + x.ffr + '</span>' : '') + (x.fok ? '<span class="rq q1">✓ ' + x.fok + '</span>' : '') + '</span>'; };
            var s48 = nmap[n.net] && nmap[n.net].cells[k];
            return '<div class="rv-mxd"><h3>' + esc(nodeNm(k)) + ' в сети «' + esc(label(n)) + '» — ' + esc(dnm) + '</h3>'
                + '<div class="muted" style="font-size:.8rem">Пингов ' + r.pn + ', неудачных ' + r.pf + (r.pn >= 20 ? ' (' + pct(r.pf / r.pn) + ')' : '') + ' · медиана ' + (MED[r.med] || '—') + p90b(r.b) + ' · часов с замерами ' + r.hrs
                + (fz ? ' · 16–20: ' + [r.ffr ? 'режется ' + r.ffr : '', r.fok ? 'работает ' + r.fok : ''].filter(Boolean).join(', ') + (r.vl && VTX[r.vl] ? '; последняя — ' + VTX[r.vl] + (r.vs ? ', код ' + r.vs : '') + (r.va ? ', ' + tfm(r.va) : '') : '') : ' · 16–20 в этот день не проверялась') + '</div>'
                + (hist.length > 1 ? '<div class="rv-wrap" style="margin-top:.6rem"><table class="rv-lt"><thead><tr><th>День</th><th class="n">Пингов</th><th class="n">Неудачных</th><th>Медиана</th><th>16–20</th></tr></thead><tbody>'
                    + hist.map(function (x) { var m = medOf(x.b), pf = Math.min(x.pf, x.pn); return '<tr class="clk' + (x.d === CS.day ? ' cur' : '') + '" data-day="' + x.d + '" data-tip="Показать этот день"><td>' + esc(dName(x.d)) + (x.d < c.today - 86400 ? ' <span class="muted">' + dWd(x.d) + '</span>' : '') + '</td><td class="n">' + x.pn + '</td><td class="n">' + (pf ? '<span class="rq q' + (pf >= x.pn ? 5 : qFail(pf / x.pn)) + '">' + (x.pn >= 20 ? pct(pf / x.pn) : pf + ' из ' + x.pn) + '</span>' : '0') + '</td><td>' + (m >= 0 ? '<span class="rq q' + Math.min(5, m + 1) + '">' + MED[m] + '</span>' : '<span class="muted">—</span>') + '</td><td>' + vcell(x) + '</td></tr>'; }).join('')
                    + '</tbody></table></div>' : '')
                + (s48 ? hoursTbl(s48, CS.day, dnm) : '') + '</div>';
        };
        drw.innerHTML = '<div class="rv-dh"><span class="av">' + esc((nm || c.short).slice(0, 2).toUpperCase()) + '</span><div style="min-width:0"><h2>' + esc(nm || c.short) + '</h2><div class="muted" style="font-size:.78rem">' + (nm ? 'имя из панели · ' : '') + '<code>' + esc(c.short) + '</code></div></div>'
            + '<span class="rv-pill st-mut">' + c.devs.length + ' ' + plural(c.devs.length, 'устройство', 'устройства', 'устройств') + '</span><span class="sp"></span>'
            + '<a class="btn ghost" href="?tab=reqlog&rl_q=' + encodeURIComponent(c.short) + '">' + ico('list') + 'Лог запросов</a>'
            + '<button type="button" class="btn ghost" id="rvDrwX" aria-label="Закрыть">' + ico('x') + '</button></div>'
            + '<div class="rv-db">' + (c.subs && c.subs.length > 1 ? '<div class="rv-sect" style="margin-top:0">Подписки этого устройства</div><div class="rv-seg" id="rvSubs" style="flex-wrap:wrap">' + c.subs.map(function (x) { return '<button type="button"' + (x.s === c.short ? ' class="on"' : '') + ' data-sub="' + esc(x.s) + '">' + esc(NAMES[x.s] || x.s) + '</button>'; }).join('') + '</div>' : '') + '<div class="rv-sect"' + (c.subs && c.subs.length > 1 ? '' : ' style="margin-top:0"') + '>Устройства</div><div class="rv-dtabs">' + devTabs + '</div>'
            + '<div class="rv-kv"><div><span>Модель и ОС</span><b>' + esc([d.m, d.o].filter(Boolean).join(' · ') || '—') + '</b></div><div><span>Клиент</span><b>' + esc(d.c ? 'Clod Clash ' + d.c : '—') + (d.p ? ' · ' + (d.p === 'pc' ? 'ПК' : 'Android') : '') + '</b></div><div><span>HWID</span><b><code>' + esc(d.hw) + '</code></b></div><div><span>Отчётов</span><b>' + (d.r || '—') + ' · последний ' + ago(d.lr) + '</b></div>'
            + (useTop.length ? '<div><span>' + (Math.abs(lastSeen - d.lr) < 600 ? 'Трафик в последнем отчёте' : 'Трафик в отчёте ' + esc(ago(lastSeen))) + '</span><b data-tip="Через какие узлы шёл трафик устройства в отчёте, пришедшем ' + esc(ago(lastSeen)) + ': за часы с предыдущего отчёта. Всего ' + esc(gb(useT)) + '.">' + useTop.map(function (k) { return esc(nodeNm(k)) + ' <em style="font-style:normal;font-weight:500;color:var(--muted);white-space:nowrap">' + pct(use[k] / useT) + ' · ' + esc(gb(use[k])) + '</em>'; }).join('<br>') + '</b></div>' : '')
            + (d.pl ? '<div><span>Регион устройства</span><b data-tip="' + esc((d.pl.src === 'home' ? 'По домашним сетям (Wi-Fi и кабель)' : 'По всем сетям устройства') + ': ' + d.pl.w + ' из ' + d.pl.tw + ' часов замеров' + (d.pl.n > 1 ? ', адреса числились в ' + d.pl.n + ' местах' : '') + '. Мобильная сеть и динамические адреса регион не переносят; сеть в другой стране показывается отдельно.') + '">' + flag(d.pl.cc) + ' ' + esc(placeNm(d.pl.rg, d.pl.cc)) + '</b></div>' : '') + '</div>'
            + '<div class="rv-sect">Отчёты устройства<button type="button" class="btn ghost" id="rvRawBtn" style="margin-left:auto;font-size:.76rem;padding:.25rem .6rem;min-height:0;height:auto;text-transform:none;letter-spacing:0">' + (CS.raw ? 'Скрыть' : 'Показать') + '</button></div><div id="rvRaw">' + (CS.raw ? CS.raw : '') + '</div>'
            + '<div class="rv-sect">Диагноз</div>' + diag.map(function (x) { return '<div class="rv-diag st-' + x.s + '"' + (x.j ? ' data-jump="' + esc(x.j) + '" role="button" tabindex="0" data-tip="Показать в таблице пингов"' : '') + '><span class="ic st-' + x.s + '">' + ico(x.ic) + '</span><div><div class="t">' + esc(x.t) + '</div>' + (x.w ? '<div class="w">' + x.w + '</div>' : '') + '</div>' + (x.j ? '<span class="go">к узлу ↓</span>' : '') + '</div>'; }).join('')
            + '<div class="rv-sect">Сети устройства</div><div class="rv-nets">' + nets.map(function (n, i) {
                var mn = dayM ? mMap[n.net] : n, pn = 0, pf = 0, dd = 0; if (mn) mKeys.forEach(function (k) { var y = mn.cells[k]; if (y) { pn += y.pn; pf += y.pf; if (y.dead) dd++; } });
                return '<div class="rv-net"><div class="h">' + ico(KIND[n.k] ? n.k : 'other') + esc(KIND[n.k] || n.k) + (i === 0 ? ' <span class="rv-pill st-info">последняя</span>' : '') + '<span class="sp"></span>' + (!pn ? '<span class="rv-pill st-mut" data-tip="' + segTip + '">нет замеров</span>' : dd ? '<span class="rv-pill st-bad" data-tip="' + segTip + '">' + dd + ' без ответа</span>' : '<span class="rq q' + qFail(pf / pn) + '" data-tip="' + segTip + '">' + fl(pf, pn) + '</span>') + '</div>'
                    + '<div class="r"><b style="color:var(--text)">' + (n.asn ? 'AS' + n.asn + ' ' : '') + esc(n.org || '—') + '</b><br><code>' + esc(n.ip || '—') + '</code>' + (n.ip6 ? ' · <code>' + esc(n.ip6) + '</code>' : '') + '<br>' + flag(n.cc) + ' ' + esc(placeNm(n.rg, n.cc))
                    + ((n.rgo !== n.rg || n.occ !== n.cc) && (n.rgo || n.occ) ? '<br><span data-tip="Где адрес сети числится в базе адресов. Устройство стоит там, где провело больше всего часов: динамические адреса провайдера заведены на разные регионы.">адрес оператора — ' + esc(placeNm(n.rgo, n.occ)) + '</span>' : '')
                    + '<br>замер ' + ago(n.seen) + '</div>' + ipList(d.hw, n) + '</div>';
            }).join('') + '</div>'
            + '<div class="rv-sect">Пинги до узлов по сетям<label' + (probKeys.length ? '' : ' class="off"') + ' data-tip="Проблемный узел — не отвечает на пинг или режется по проверке 16–20, неудачных пингов от 10 % или медиана от 400 мс хотя бы в одной сети."><input type="checkbox" id="rvOnly"' + (CS.only ? ' checked' : '') + (probKeys.length ? '' : ' disabled') + '> только проблемные (' + probKeys.length + ' из ' + mKeys.length + ')</label></div>'
            + (dayList.length ? '<div class="rv-days">' + dayList.slice(0, 14).map(function (x) { return '<button type="button" class="rv-day' + (CS.day === x ? ' on' : '') + '" data-day="' + x + '"><i class="st-' + dState(x) + '"></i>' + dName(x) + (x < c.today - 86400 ? ' <small>' + dWd(x) + '</small>' : '') + '</button>'; }).join('') + '<button type="button" class="rv-day' + (!CS.day ? ' on' : '') + '" data-day="0" data-tip="Сумма последних 48 часов с замерами в каждой сети, без деления по дням."><i class="st-mut"></i>48 ч сводно</button></div>' : '<div class="muted" style="font-size:.78rem;margin:.1rem 0 .6rem">По дням данные копятся с обновления прослойки — пока показано за последние 48 часов.</div>')
            + (mKeys.length ? '<div class="rv-wrap"><table class="rv-mx"><thead><tr><th class="rh">Узел</th>' + mNets.map(function (n) { return '<th style="min-width:140px">' + ico(KIND[n.k] ? n.k : 'other') + '<div style="color:var(--text);margin-top:.15rem">' + esc(label(n)) + '</div><div style="font-weight:400"><code>' + esc(n.ip || '—') + '</code></div></th>'; }).join('') + '</tr></thead><tbody>'
                + show.map(function (k) { var nd = c.nk[k] || {}; return '<tr data-k="' + esc(k) + '"' + (sel && sel[0] === k ? ' class="cur"' : '') + '><td class="rh">' + flagFor(nd.cc, nodeNm(k)) + '<b>' + esc(nodeNm(k)) + '</b><small>' + esc(nd.t || '') + '</small></td>' + mNets.map(function (n) { return '<td>' + cell(n.cells[k], k + '|' + n.net) + '</td>'; }).join('') + '</tr>'; }).join('')
                + '</tbody></table></div>' : '<p class="muted">' + (CS.day ? 'За этот день пингов нет.' : 'Пингов в отчётах нет.') + '</p>')
            + (sr && CS.day ? dayDetail(sr, sn, sel) : '')
            + (sr && !CS.day ? '<div class="rv-mxd"><h3>' + esc(nodeNm(sel[0])) + ' в сети «' + esc(label(sn)) + '» — последние 48 часов</h3><div class="muted" style="font-size:.8rem">Пингов ' + sr.pn + ', неудачных ' + sr.pf + ' · медиана ' + (MED[sr.med] || '—') + p90(sr.hc) + (sr.v && VTX[sr.v] ? ' · 16–20: ' + VTX[sr.v] + (sr.vs ? ', код ' + sr.vs : '') + (sr.va ? ', ' + tfm(sr.va) + (RCK[sr.v] ? (sr.va + RCK[sr.v] > Date.now() / 1000 ? ', повтор не раньше ' : ', повтор ожидался с ') + tfm(sr.va + RCK[sr.v]) : '') : '') : '') + (sp ? ' · у других клиентов этого провайдера: неудач ' + pct(sp.fail) + ', медиана ' + (MED[sp.med] || '—') + (sp.dead ? ', без ответа ' + sp.dead + ' из ' + sp.n : '') : '') + '</div>'
                + '<div class="rv-hist">' + histCells(sr.hist, sr.hh, d.lh) + '</div><div class="rv-hax"><span>48 ч назад</span><span>24 ч</span><span>сейчас</span></div>'
                + '<div class="rv-legend"><span><i style="background:var(--rq1)"></i>&lt; 100 мс</span><span><i style="background:var(--rq2)"></i>100–200</span><span><i style="background:var(--rq3)"></i>200–400</span><span><i style="background:var(--rq4)"></i>400–800</span><span><i style="background:var(--rq5)"></i>&gt; 0,8 с</span><span><i class="hx" style="background:repeating-linear-gradient(135deg,var(--rq5) 0 3px,transparent 3px 6px)"></i>нет ответа</span><span><i style="background:var(--line)"></i>нет замеров в этой сети</span><span><i style="background:transparent;box-shadow:inset 0 0 0 1px var(--line)"></i>отчёт ещё не пришёл</span></div>'
                + (sr.hist ? '' : '<div class="muted" style="font-size:.78rem;margin-top:.3rem">' + esc(histWhy(sr.seen)) + '</div>') + hoursTbl(sr) + '</div>' : '')
            + '</div>';
        drw.querySelector('#rvDrwX').addEventListener('click', closeClient);
        var newDb = drw.querySelector('.rv-db'); if (keep && newDb) newDb.scrollTop = oldTop;
        drw.querySelectorAll('.rv-dtab').forEach(function (b) {
            var pick = function (jump) {
                CS.dev = +b.dataset.i; CS.cell = null; CS.raw = '';
                if (jump) { var w = worst(c.devs[CS.dev].hw); if (w) { CS.cell = w; CS.jump = w; } }
                drawClient(true);
            };
            b.addEventListener('click', function (e) { pick(!!(e.target.closest && e.target.closest('.rv-jump'))); });
            b.addEventListener('keydown', function (e) { if (e.target === b && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pick(false); } });
            var jb = b.querySelector('.rv-jump'); if (jb) jb.addEventListener('click', function (e) { e.stopPropagation(); pick(true); });
        });
        var jumpTo = function (key) { CS.cell = key; CS.jump = key; drawClient(true); };
        drw.querySelectorAll('.rv-diag[data-jump]').forEach(function (b) {
            b.addEventListener('click', function () { jumpTo(b.dataset.jump); });
            b.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); jumpTo(b.dataset.jump); } });
        });
        if (CS.jump) {
            var jk = CS.jump.split('|')[0]; CS.jump = null;
            if (CS.only && show.indexOf(jk) < 0) { CS.only = false; CS.jump = CS.cell; drawClient(true); return; }
            var tr = drw.querySelector('tr[data-k="' + (window.CSS && CSS.escape ? CSS.escape(jk) : jk) + '"]');
            if (tr) {
                var box = drw.querySelector('.rv-db'), rb = tr.getBoundingClientRect(), bb = box.getBoundingClientRect();
                var to = Math.max(0, Math.min(box.scrollTop + rb.top - bb.top - Math.max(16, (bb.height - rb.height) / 3), box.scrollHeight - box.clientHeight));
                if (Math.abs(to - box.scrollTop) > 2) {
                    try { box.scrollTo({top: to, behavior: 'smooth'}); } catch (e) { box.scrollTop = to; }
                    setTimeout(function () { if (Math.abs(box.scrollTop - to) > 4) box.scrollTop = to; }, 650);
                }
                var fc = tr.querySelector('.rv-mc.sel'); if (fc) { try { fc.focus({preventScroll: true}); } catch (e) {} }
                var sc = tr.querySelector('.rv-mc.sel'); if (sc && sc.scrollIntoView) { var wr = tr.closest('.rv-wrap'); if (wr) wr.scrollLeft = Math.max(0, sc.parentNode.offsetLeft - wr.clientWidth / 2); }
                tr.classList.add('rv-flash'); setTimeout(function () { tr.classList.remove('rv-flash'); }, 2500);
            }
        }
        drw.querySelectorAll('#rvSubs [data-sub]').forEach(function (b) { b.addEventListener('click', function () { if (b.dataset.sub !== c.short) openClient(b.dataset.sub, {hw: c.hw, subs: c.subs}); }); });
        drw.querySelectorAll('[data-cell]').forEach(function (b) { b.addEventListener('click', function () { CS.cell = b.dataset.cell; drawClient(true); }); });
        drw.querySelectorAll('[data-day]').forEach(function (b) { b.addEventListener('click', function () { CS.day = +b.dataset.day; drawClient(true); }); });
        var only = drw.querySelector('#rvOnly'); if (only) only.addEventListener('change', function () { CS.only = only.checked; drawClient(true); });
        var rawBtn = drw.querySelector('#rvRawBtn');
        if (rawBtn) rawBtn.addEventListener('click', function () {
            if (CS.raw) { CS.raw = ''; drawClient(true); return; }
            var box = drw.querySelector('#rvRaw'), hw = d.hw, sh = c.short;
            box.innerHTML = '<div class="muted" style="font-size:.8rem">Загружаю…</div>';
            fetch('?ajax=rep_raw_list&s=' + encodeURIComponent(sh) + '&hw=' + encodeURIComponent(hw), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
                if (!CS || CS.c !== c) return;
                var items = (j && j.items) || [];
                var STT = {204: ['принят', 'ok'], 202: ['ждёт разбора', 'mut'], 203: ['разбирается', 'mut'], 409: ['без HWID — ждёт устройство', 'warn'], 429: ['повтор, не принят', 'mut'], 400: ['не разобран', 'bad'], 413: ['слишком большой', 'bad'], 500: ['ошибка базы', 'bad']};
                var insts = {}; items.forEach(function (x) { if (x.inst) insts[x.inst] = 1; });
                var ni = Object.keys(insts).length;
                CS.raw = items.length ? '<div class="muted" style="font-size:.76rem;margin-bottom:.35rem">Каждый отчёт — ровно то, что прислал клиент. Скачайте, чтобы проверить пинги, узлы и адреса.</div>'
                    + (ni > 1 ? '<div class="rv-diag st-warn" style="margin-bottom:.5rem"><span class="ic st-warn">' + ico('phone') + '</span><div><div class="t">С этим HWID пишут ' + ni + ' ' + plural(ni, 'установка', 'установки', 'установок') + ' клиента</div><div class="w">Метка установки у отчётов разная — похоже, один HWID у нескольких устройств или клиент переустанавливали. Сети и адреса таких установок видны вместе.</div></div></div>' : '')
                    + '<div class="rv-wrap"><table class="rv-lt"><thead><tr><th>Пришёл</th><th>Итог</th><th class="n">Размер</th><th>Клиент</th><th>Установка</th><th></th></tr></thead><tbody>'
                    + items.map(function (x) { var t = +x.st === 204 && x.why === 'old' ? ['старый клиент — не учтён', 'warn'] : (STT[x.st] || [String(x.st), 'mut']); return '<tr><td>' + esc(tfm(+x.ts)) + '</td><td><span class="rv-pill st-' + t[1] + '">' + esc(t[0]) + '</span></td><td class="n">' + esc(gb(+x.bytes)) + '</td><td>' + esc(x.client || '—') + '</td><td><code>' + esc((x.inst || '—').slice(0, 8)) + '</code>' + (x.hwid ? '' : ' <span class="muted">без HWID</span>') + '</td><td><a href="?ajax=rep_raw_get&id=' + (+x.id) + '" download>Скачать JSON</a></td></tr>'; }).join('')
                    + '</tbody></table></div>' : '<div class="muted" style="font-size:.8rem">Сохранённых отчётов этого устройства нет: они появляются с этой версии прослойки.</div>';
                drawClient(true);
            }).catch(function () { box.innerHTML = '<div class="muted" style="font-size:.8rem">Не удалось загрузить.</div>'; });
        });
        var hrs = drw.querySelector('.rv-hrs'); if (hrs) hrs.addEventListener('toggle', function () { CS.hro = hrs.open; });
        drw.querySelectorAll('.rv-ipl').forEach(function (el) { el.addEventListener('toggle', function () { CS.ipo = CS.ipo || {}; CS.ipo[el.dataset.net] = el.open; }); });
    };

    window.rvOpenClient = openClient;
    document.getElementById('rvFind').addEventListener('submit', function (e) {
        e.preventDefault();
        var v = document.getElementById('rvQ').value.trim(); if (!v) return;
        var lv = v.toLowerCase(), hit = null;
        Object.keys(NAMES).some(function (s) { if ((NAMES[s] || '').toLowerCase() === lv) { hit = s; return true; } return false; });
        if (!hit) Object.keys(NAMES).some(function (s) { if ((NAMES[s] || '').toLowerCase().indexOf(lv) >= 0) { hit = s; return true; } return false; });
        openClient(hit || v);
    });
    document.querySelectorAll('#rvMetric button').forEach(function (b) { b.addEventListener('click', function () { st.metric = b.dataset.m; document.querySelectorAll('#rvMetric button').forEach(function (x) { x.classList.toggle('on', x === b); }); paint(); }); });
    var tip = document.getElementById('rvTip'), box = document.getElementById('rvMapBox');
    if (gR) {
        gR.addEventListener('mousemove', function (e) {
            var id = e.target.dataset && e.target.dataset.id; if (!id) { tip.style.display = 'none'; return; }
            var r = RB[id], b = box.getBoundingClientRect();
            tip.innerHTML = '<b>' + esc(M.r[id].n) + '</b> ' + flag(M.r[id].cc) + (r ? '<br>' + r.n + ' устр. · ' + r.k + ' ' + plural(r.k, 'клиент', 'клиента', 'клиентов') + '<br>Неудачных: ' + pct(r.fail) + ' · медиана ' + (MED[r.med] || '—') + (r.fr ? '<br>16–20 режется: ' + r.fr : '') : '<br><span class="muted">клиентов нет</span>');
            tip.style.display = 'block';
            var x = e.clientX - b.left + 14; if (x + tip.offsetWidth > b.width) x = e.clientX - b.left - tip.offsetWidth - 10;
            tip.style.left = x + 'px'; tip.style.top = (e.clientY - b.top + 14) + 'px';
        });
        gR.addEventListener('mouseleave', function () { tip.style.display = 'none'; });
        gR.addEventListener('click', function (e) { if (Date.now() - drag.end < 250) return; var id = e.target.dataset && e.target.dataset.id; if (id && RB[id]) showRegion(id); });
    }
    var ndSort = document.getElementById('rvNdSort'), ndBody = document.getElementById('rvNdBody');
    if (ndSort && ndBody) {
        var ndRows = Array.prototype.slice.call(ndBody.children);
        ndSort.addEventListener('click', function (e) {
            var b = e.target.closest('button'); if (!b) return;
            ndSort.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
            var list = b.dataset.s === 'b' ? ndRows.slice().sort(function (x, y) { return +y.dataset.b - +x.dataset.b; }) : ndRows;
            list.forEach(function (tr) { ndBody.appendChild(tr); });
        });
    }
    window.addEventListener('resize', function () { dots(); });
    zoomUi();

    paint();
    side();
    renderIncs();
    if (Q0) openClient(Q0);
    var rb = document.getElementById('rvRebuild');
    if (rb) {
        var rbRun = function (start) {
            var done = 0;
            rb.disabled = true;
            var step = function (first) {
                var fd = new FormData();
                fd.append('csrf', rb.dataset.csrf);
                if (first) fd.append('start', '1');
                fetch('?ajax=rep_rebuild', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
                    if (!j || !j.ok) { rb.disabled = false; rb.textContent = 'Не удалось — повторить'; rb.dataset.active = '1'; return; }
                    done += j.done || 0;
                    if (j.active) { rb.textContent = 'Пересборка: ' + done + (j.left ? ' из ' + (done + j.left) : ''); var pg = document.getElementById('rvRbProg'); if (pg) pg.textContent = rb.textContent + '.'; step(false); return; }
                    rb.textContent = 'Готово';
                    location.reload();
                }).catch(function () { rb.disabled = false; rb.textContent = 'Не удалось — повторить'; rb.dataset.active = '1'; });
            };
            step(start);
        };
        rb.addEventListener('click', function () {
            if (rb.dataset.active === '1') { rbRun(false); return; }
            uiConfirm('Пересобрать статистику из сырых отчётов? Сводки сотрутся и соберутся заново из сохранённых отчётов. То, что пришло до их сохранения, пересобрать не из чего — оно удалится.', function () { rbRun(true); }, 'Пересобрать', true);
        });
        // Пересборка уже идёт (начата вручную или прослойкой) — продолжается сама, пока вкладка открыта.
        if (rb.dataset.active === '1') rbRun(false);
        var rbGo = document.getElementById('rvRbGo');
        if (rbGo) rbGo.addEventListener('click', function () { rb.click(); });
    }
    var clr = document.getElementById('rvClear'), clrDlg = document.getElementById('rvClrDlg');
    if (clr && clrDlg) {
        var cw = document.getElementById('rvClrWord'), cgo = document.getElementById('rvClrGo'), cbusy = false;
        var cok = function () { return cw.value.trim().toLowerCase() === 'очистить'; };
        var cclose = function () { if (!cbusy) clrDlg.classList.remove('open'); };
        clr.addEventListener('click', function () { cw.value = ''; cgo.disabled = true; clrDlg.classList.add('open'); setTimeout(function () { cw.focus(); }, 50); });
        cw.addEventListener('input', function () { cgo.disabled = !cok(); });
        document.getElementById('rvClrX').addEventListener('click', cclose);
        document.getElementById('rvClrNo').addEventListener('click', cclose);
        clrDlg.addEventListener('click', function (e) { if (e.target === clrDlg) cclose(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && clrDlg.classList.contains('open')) cclose(); });
        document.getElementById('rvClrForm').addEventListener('submit', function (e) {
            if (!cok() || cbusy) { e.preventDefault(); return; }
            cbusy = true; cgo.disabled = true; cgo.textContent = 'Очищаю…';
        });
    }
    if (DEVS.length) {
        fetch('?ajax=clod_names', {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
            if (!j || !j.names) return;
            var ch = false;
            Object.keys(NAMES).forEach(function (s) { if (j.names[s] && j.names[s] !== NAMES[s]) { NAMES[s] = j.names[s]; ch = true; } });
            if (ch) { side(); renderIncs(); if (st.sel) openPop(st.sel.ids, st.sel.x, st.sel.y); }
        }).catch(function () {});
    }
})();
