sqcfgInitEdit();
(function(){
    var NAMES = WGX_CFG.names;
    var CSRF = WGX_CFG.csrf;
    var NZ = WGX_CFG.noise;
    var NZP = WGX_CFG.presets;
    var D = WGX_CFG.cells || {};
    var $ = function(id){ return document.getElementById(id); };
    function esc(s){ var d = document.createElement('div'); d.textContent = (s == null ? '' : String(s)); return d.innerHTML; }
    function ago(ts){ if (!ts) return ''; var d = Math.max(0, Math.floor(Date.now() / 1000) - ts); if (d < 3600) return Math.max(1, Math.floor(d / 60)) + ' мин назад'; if (d < 86400) return Math.floor(d / 3600) + ' ч назад'; return Math.floor(d / 86400) + ' дн назад'; }

    var stF = '', poolF = '', q = '', sel = false, picked = {};
    var chips = Array.prototype.slice.call(document.querySelectorAll('.wgx-chip'));
    function apply(){
        var any = 0;
        document.querySelectorAll('.wgx-sec').forEach(function(sec){
            var secVis = 0;
            if (poolF && sec.dataset.pool !== poolF) { sec.hidden = true; return; }
            sec.querySelectorAll('.wgx-grp').forEach(function(g){
                var n = 0;
                g.querySelectorAll('.wgx-chip').forEach(function(c){
                    var ok = (!stF || c.dataset.st === stF) && (!q || c.dataset.q.indexOf(q) > -1);
                    c.hidden = !ok; if (ok) n++;
                });
                g.hidden = n === 0; secVis += n;
            });
            sec.hidden = secVis === 0; any += secVis;
        });
        if ($('wgxNone')) $('wgxNone').hidden = any > 0 || !chips.length;
        document.querySelectorAll('.wgx-pool').forEach(function(p){ p.classList.toggle('sel', !!poolF && p.dataset.pool === poolF); });
    }
    var stBox = $('wgxSt');
    if (stBox) stBox.addEventListener('click', function(e){ var b = e.target.closest('button'); if (!b) return; stF = b.dataset.st; stBox.querySelectorAll('button').forEach(function(x){ x.classList.toggle('on', x === b); }); apply(); });
    if ($('wgxPool')) $('wgxPool').addEventListener('change', function(){ poolF = this.value; apply(); if (poolF && window.wgxPgTo) window.wgxPgTo(poolF); });
    if ($('wgxQ')) $('wgxQ').addEventListener('input', function(){ q = this.value.trim().toLowerCase(); apply(); });
    document.querySelectorAll('.wgx-pname').forEach(function(b){ b.addEventListener('click', function(){ var v = b.dataset.pool; poolF = poolF === v ? '' : v; if ($('wgxPool')) $('wgxPool').value = poolF; apply(); if (poolF && window.innerWidth <= 1100) $('wgxCfg').scrollIntoView({behavior: 'smooth', block: 'start'}); }); });

    var pop = $('wgxPop'), cur = null, f1 = $('wgxF1');
    function f1go(action, id, extra){ f1.elements.action.value = action; f1.elements.id.value = id; f1.elements.enabled.value = extra || ''; f1.submit(); }
    function popClose(){ pop.hidden = true; document.querySelectorAll('.wgx-chip.pk').forEach(function(c){ c.classList.remove('pk'); }); cur = null; }
    function cid(){ return cur && D[cur] ? String(D[cur].id) : ''; }
    function popOpen(chip){
        var k = chip.dataset.k, id = chip.dataset.id, x = D[k]; if (!x) return;
        if (cur) popClose();
        cur = k; chip.classList.add('pk');
        $('wgxPopN').textContent = x.n || ('#' + id);
        var v = $('wgxPopV'); v.textContent = x.v; v.className = 'wgx-vt ' + x.vc;
        var pn = function(s){ return NAMES[s] || s; };
        var also = (x.sq || []).filter(function(s){ return s !== x.p; }).map(pn).join(', ');
        var rows = [['Пул', pn(x.p) + (x.g ? ' · группа ' + x.g : '')]];
        if (also) rows.push(['Также в', also]);
        rows.push(['Адрес', x.ep || '—']);
        if (x.st === 'used') {
            var who = (x.u || x.su) + (x.man ? ' · вручную' : '');
            var dev = x.hw ? ((x.dm ? x.dm + ' · ' : '') + (x.dp || 'устройство')) : 'любое устройство';
            rows.push(['Выдан', who]); rows.push(['Устройство', dev]);
            if (x.cl || x.seen) rows.push(['Клиент', (x.cl || '—') + (x.seen ? ' · ' + ago(x.seen) : '')]);
        } else rows.push(['Состояние', x.st === 'free' ? 'свободен' : (x.st === 'off' ? 'выключен' : 'общий — получают все в скваде')]);
        $('wgxPopD').innerHTML = rows.map(function(r){ return '<dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd>'; }).join('');
        $('wgxPopEdit').dataset.id = id;
        $('wgxPopFree').hidden = !(x.st === 'used' && !x.man);
        $('wgxPopTog').textContent = x.on ? 'Выключить' : 'Включить';
        var r = chip.getBoundingClientRect(), pw = Math.min(340, window.innerWidth - 24);
        pop.hidden = false;
        var ph = pop.offsetHeight, top = r.bottom + 6;
        if (top + ph > window.innerHeight - 8) top = Math.max(8, r.top - ph - 6);
        pop.style.top = top + 'px';
        pop.style.left = Math.min(Math.max(12, r.left), window.innerWidth - pw - 12) + 'px';
    }
    function bulkSync(){ var n = Object.keys(picked).length; $('wgxBulkN').textContent = n; }
    function setSel(on){ sel = on; $('wgxSelMode').setAttribute('aria-pressed', on ? 'true' : 'false'); $('wgxSelMode').classList.toggle('pri', on); $('wgxBulk').hidden = !on; if (!on) { picked = {}; chips.forEach(function(c){ c.classList.remove('chk'); }); } bulkSync(); popClose(); }
    document.addEventListener('click', function(e){
        var chip = e.target.closest('.wgx-chip');
        if (chip) {
            if (sel) { var id = chip.dataset.id, on = !picked[id]; if (on) picked[id] = 1; else delete picked[id]; document.querySelectorAll('.wgx-chip[data-id="' + id + '"]').forEach(function(c){ c.classList.toggle('chk', on); }); bulkSync(); return; }
            if (cur === chip.dataset.k) popClose(); else popOpen(chip);
            return;
        }
        if (!pop.hidden && !e.target.closest('#wgxPop')) popClose();
    });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') { popClose(); drClose(); manClose(); } });
    window.addEventListener('resize', popClose);
    document.addEventListener('scroll', function(){ if (!pop.hidden) popClose(); }, true);
    $('wgxPopX').addEventListener('click', popClose);
    $('wgxPopEdit').addEventListener('click', popClose);
    $('wgxPopFree').addEventListener('click', function(){ var id = cid(); uiConfirm('Освободить конфиг? Выдача снимется, и конфиг уйдёт следующему подходящему клиенту.', function(){ f1go('pool_free_slot', id); }, 'Освободить', false); });
    $('wgxPopTog').addEventListener('click', function(){ var id = cid(), x = D[cur]; f1go('toggle_squad_config', id, x.on ? '0' : '1'); });
    $('wgxPopDel').addEventListener('click', function(){ var id = cid(), x = D[cur]; uiConfirm('Удалить конфиг «' + (x.n || ('#' + id)) + '»?' + (x.sq && x.sq.length > 1 ? ' Он удалится из всех пулов.' : ''), function(){ f1go('del_squad_config', id); }, 'Удалить', true); });
    $('wgxPopDl').addEventListener('click', function(){ var x = (window.SQCFG || {})[cid()]; if (!x) return; var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([x.raw], {type: 'text/plain'})); a.download = (String(x.name || 'wg').replace(/[^\w.\-]+/g, '_').replace(/^_+|_+$/g, '') || 'wg') + '.conf'; document.body.appendChild(a); a.click(); setTimeout(function(){ URL.revokeObjectURL(a.href); a.remove(); }, 500); });

    if ($('wgxSelMode')) $('wgxSelMode').addEventListener('click', function(){ setSel(!sel); });
    if ($('wgxBulkX')) $('wgxBulkX').addEventListener('click', function(){ setSel(false); });
    if ($('wgxBulkAll')) $('wgxBulkAll').addEventListener('click', function(){ chips.forEach(function(c){ if (!c.hidden && c.offsetParent !== null) { picked[c.dataset.id] = 1; c.classList.add('chk'); } }); bulkSync(); });
    if ($('wgxBulkAct')) $('wgxBulkAct').addEventListener('change', function(){ $('wgxBulkVal').hidden = this.value === 'del'; });
    if ($('wgxBulkGo')) $('wgxBulkGo').addEventListener('click', function(){
        var ids = Object.keys(picked); if (!ids.length) return;
        var a = $('wgxBulkAct').value, v = $('wgxBulkVal').value.trim(), f = $('wgxFB');
        f.elements.ids.value = ids.join(',');
        if (a === 'del') { f.elements.action.value = 'del_squad_configs'; uiConfirm('Удалить выбранные конфиги: ' + ids.length + '?', function(){ f.submit(); }, 'Удалить', true); return; }
        if (a === 'grp') { f.elements.action.value = 'bulk_set_group'; f.elements.group.value = v; uiConfirm('Задать группу «' + (v || 'без группы') + '» у ' + ids.length + ' конфиг(ов)?', function(){ f.submit(); }, 'Применить', false); return; }
        f.elements.action.value = 'bulk_edit_param'; f.elements.param.value = a; f.elements.value.value = v;
        uiConfirm('Изменить ' + $('wgxBulkAct').options[$('wgxBulkAct').selectedIndex].text + ' = «' + (v || 'убрать поле') + '» у ' + ids.length + ' конфиг(ов)?', function(){ f.submit(); }, 'Применить', false);
    });

    var pgBox = $('wgxPg'), pgList = document.querySelector('.wgx-pools'), pgCards = pgList ? Array.prototype.slice.call(pgList.querySelectorAll(':scope>.wgx-pool')) : [], pgs = [], pgI = 0;
    function pgShow(i){
        if (!pgs.length) return;
        pgI = Math.max(0, Math.min(pgs.length - 1, i));
        pgCards.forEach(function(c){ c.hidden = pgs[pgI].indexOf(c) < 0; });
        $('wgxPgN').textContent = (pgI + 1) + ' / ' + pgs.length;
        pgBox.querySelector('[data-pg="-1"]').disabled = pgI === 0;
        pgBox.querySelector('[data-pg="1"]').disabled = pgI === pgs.length - 1;
        try { sessionStorage.setItem('wgxPg', String(pgI)); } catch (e) {}
    }
    function pgBuild(){
        if (!pgBox || !pgCards.length) return;
        var keep = pgs.length ? pgs[pgI][0] : null;
        pgCards.forEach(function(c){ c.hidden = false; });
        var gap = parseFloat(getComputedStyle(pgList).rowGap) || 0, lim = Math.max(380, Math.round(window.innerHeight * 0.62)), cur = [], h = 0;
        var pc = pgList.closest('.card'), cc = $('wgxCfg');
        if (pc && cc && Math.abs(pc.getBoundingClientRect().top - cc.getBoundingClientRect().top) < 2) lim = Math.max(lim, cc.offsetHeight - (pc.offsetHeight - pgList.offsetHeight));
        pgs = [];
        pgCards.forEach(function(c){ var ch = c.offsetHeight + gap; if (cur.length && h + ch > lim) { pgs.push(cur); cur = []; h = 0; } cur.push(c); h += ch; });
        if (cur.length) pgs.push(cur);
        pgBox.hidden = pgs.length < 2;
        var at = 0;
        if (keep) pgs.forEach(function(g, i){ if (g.indexOf(keep) >= 0) at = i; });
        else { try { at = parseInt(sessionStorage.getItem('wgxPg'), 10) || 0; } catch (e) {} }
        pgShow(at);
    }
    window.wgxPgTo = function(pk){ pgs.forEach(function(g, i){ g.forEach(function(c){ if (c.dataset.pool === pk) pgShow(i); }); }); };
    if (pgBox) {
        pgBox.addEventListener('click', function(e){ var b = e.target.closest('[data-pg]'); if (b) pgShow(pgI + parseInt(b.dataset.pg, 10)); });
        pgBuild();
        var pgT = null; window.addEventListener('resize', function(){ clearTimeout(pgT); pgT = setTimeout(pgBuild, 150); });
    }

    var mf = $('wgxModes');
    if (mf) mf.addEventListener('change', function(e){
        var t = e.target;
        if (t.id === 'wgxDays' || t.hasAttribute('data-empty')) { mf.submit(); return; }
        if (t.type !== 'radio') return;
        var grp = mf.querySelectorAll('input[name="' + t.name + '"]'), prev = null;
        grp.forEach(function(r){ if (r.dataset.was === '1') prev = r; });
        var nm = (t.closest('.wgx-pool').querySelector('.wgx-pname') || {}).textContent || '';
        var pending = true, dlg = document.getElementById('uiDlg');
        function back(){ if (pending && prev) prev.checked = true; pending = false; }
        uiConfirm('Сменить режим пула «' + nm + '» на «' + t.parentNode.textContent.trim() + '»? Автовыдачи этого пула сбросятся, клиенты получат конфиги заново при следующем обновлении подписки.', function(){ pending = false; mf.submit(); }, 'Сменить', false);
        if (dlg && window.MutationObserver) { var mo = new MutationObserver(function(){ if (!dlg.classList.contains('open')) { mo.disconnect(); setTimeout(back, 0); } }); mo.observe(dlg, {attributes: true, attributeFilter: ['class']}); }
    });

    document.addEventListener('click', function(e){
        var d = e.target.closest('[data-mandel]');
        if (!d) return;
        uiConfirm('Снять ручное назначение?', function(){ var f = $('wgxManDelF'); f.elements.id.value = d.dataset.mandel; f.submit(); }, 'Снять', true);
    });

    var calc = $('wgxCalc');
    if (calc) calc.addEventListener('click', function(){
        var m = $('wgxCalcMsg'); m.textContent = 'Считаю по панели…'; calc.disabled = true;
        fetch('?ajax=pool_sizing&csrf=' + encodeURIComponent(CSRF)).then(function(r){ return r.json(); }).then(function(d){
            if (!d.ok) { calc.disabled = false; m.textContent = 'Ошибка: ' + (d.error || 'нет данных'); return; }
            location.reload();
        }).catch(function(){ calc.disabled = false; m.textContent = 'Панель не ответила'; });
    });

    var exBox = $('wgxEx'), exSave = $('wgxExSave');
    function exDirty(){ if (exSave) exSave.hidden = false; }
    if ($('wgxExAdd')) $('wgxExAdd').addEventListener('click', function(){
        var r = document.createElement('div'); r.className = 'wgx-ex-r';
        r.innerHTML = '<input type="text" name="ex_ua[]" maxlength="60" placeholder="напр. stash" aria-label="Подстрока UA"><select name="ex_block[]" aria-label="Что не отдавать"><option value="awg">без AWG</option><option value="all">без WG и AWG</option></select><button type="button" class="wx" data-exdel aria-label="Убрать">✕</button>';
        exBox.appendChild(r); r.querySelector('input').focus(); exDirty();
    });
    if (exBox) { exBox.addEventListener('click', function(e){ var b = e.target.closest('[data-exdel]'); if (b) { b.parentNode.remove(); exDirty(); } }); exBox.addEventListener('input', exDirty); exBox.addEventListener('change', exDirty); }

    var dr = $('wgxDr'), drOv = $('wgxDrOv'), upF = $('wgUpForm'), files = $('wgFiles'), raw = $('wgxRaw'), prev = $('wgxPrev'), upGo = $('wgxUpGo'), sum = $('wgxUpSum');
    function drOpen(pool){
        dr.hidden = false; drOv.hidden = false;
        $('wgxDest').querySelectorAll('input[type=checkbox]').forEach(function(cb){ cb.checked = !!pool && cb.value === pool; var l = cb.closest('.sq-item'); if (l) l.classList.toggle('on', cb.checked); });
        refresh();
    }
    function drClose(){ if (dr) { dr.hidden = true; drOv.hidden = true; } }
    document.querySelectorAll('[data-upload]').forEach(function(b){ b.addEventListener('click', function(){ drOpen(b.dataset.upload); }); });
    if ($('wgxDrX')) $('wgxDrX').addEventListener('click', drClose);
    if (drOv) drOv.addEventListener('click', drClose);
    var fileItems = [], parsed = [], seq = 0;
    function render(){
        var tb = prev.querySelector('tbody'), ok = 0, html = '';
        parsed.forEach(function(p){
            var st = !p.ok ? '<span class="bad">' + esc(p.w) + '</span>' : (p.w ? '<span class="wn">' + esc(p.w) + '</span>' : '<span style="color:var(--c-ok-fg)">ок</span>');
            if (p.ok) ok++;
            html += '<tr><td>' + esc(p.n) + '</td><td>' + (p.v ? '<span class="wgx-vt ' + esc(p.vc) + '">' + esc(p.v) + '</span>' : '') + '</td><td class="ep">' + esc(p.ep || '') + '</td><td>' + st + '</td></tr>';
        });
        tb.innerHTML = html; prev.hidden = !parsed.length;
        var dest = $('wgxDest').querySelectorAll('input:checked').length;
        upGo.disabled = !ok || !dest;
        upGo.textContent = ok ? 'Загрузить ' + ok : 'Загрузить';
        sum.textContent = !parsed.length ? 'Выберите файлы или вставьте текст' : (ok + ' из ' + parsed.length + ' подходят' + (parsed.length - ok ? ' · ' + (parsed.length - ok) + ' будет пропущено' : '') + (dest ? '' : ' · отметьте, куда загрузить'));
    }
    function refresh(){
        var my = ++seq;
        if (!fileItems.length && !raw.value.trim()) { parsed = []; render(); return; }
        upGo.disabled = true; sum.textContent = 'Проверяю…';
        var f = new FormData(); f.append('csrf', CSRF); f.append('files_json', JSON.stringify(fileItems)); f.append('raw_batch', raw.value); f.append('label_prefix', upF.elements.label_prefix.value);
        fetch('?ajax=parse_batch', {method: 'POST', body: f}).then(function(r){ return r.json(); }).then(function(d){
            if (my !== seq) return;
            parsed = (d && d.items) || []; render();
            if (d && d.cut) sum.textContent += ' · сверх лимита в 200 не загрузится: ' + d.cut;
        }).catch(function(){ if (my === seq) { parsed = []; render(); sum.textContent = 'Не удалось проверить — загрузка всё равно пропустит битые конфиги'; upGo.disabled = !$('wgxDest').querySelectorAll('input:checked').length; } });
    }
    function readFiles(list){
        var arr = Array.prototype.slice.call(list || []), left = arr.length; fileItems = []; ++seq; upGo.disabled = true; sum.textContent = 'Читаю файлы…';
        if (!left) { refresh(); return; }
        arr.forEach(function(f){ var fr = new FileReader(); fr.onload = function(){ fileItems.push({n: f.name, c: String(fr.result)}); if (--left === 0) refresh(); }; fr.onerror = function(){ if (--left === 0) refresh(); }; fr.readAsText(f); });
    }
    if (files) files.addEventListener('change', function(){ readFiles(files.files); });
    if (raw) raw.addEventListener('input', function(){ clearTimeout(raw._t); raw._t = setTimeout(refresh, 250); });
    if (upF) upF.elements.label_prefix.addEventListener('input', function(){ clearTimeout(raw._t); raw._t = setTimeout(refresh, 400); });
    if ($('wgxDest')) $('wgxDest').addEventListener('change', render);
    var drop = $('wgxDrop');
    if (drop) {
        ['dragenter', 'dragover'].forEach(function(ev){ drop.addEventListener(ev, function(e){ e.preventDefault(); drop.classList.add('on'); }); });
        ['dragleave', 'drop'].forEach(function(ev){ drop.addEventListener(ev, function(e){ e.preventDefault(); drop.classList.remove('on'); }); });
        drop.addEventListener('drop', function(e){ readFiles(e.dataTransfer.files); });
    }
    if (upF) upF.addEventListener('submit', function(){ $('wgFilesJson').value = JSON.stringify(fileItems); if (files) files.disabled = true; upGo.classList.add('busy'); });

    var man = $('wgxManModal');
    function manOpen(){ if (man) man.classList.add('open'); var qi = $('wgm_q'); if (qi) setTimeout(function(){ qi.focus(); }, 30); }
    function manClose(){ if (man) man.classList.remove('open'); }
    document.querySelectorAll('#wgxManOpen,[data-manopen]').forEach(function(b){ b.addEventListener('click', manOpen); });
    document.querySelectorAll('[data-manclose]').forEach(function(b){ b.addEventListener('click', manClose); });
    if (man) man.addEventListener('click', function(e){ if (e.target === man) manClose(); });
    if ($('wgm_q')) $('wgm_q').addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); $('wgm_find').click(); } });
    var nzm = $('wgxNzModal'), nzf = $('wgxNzF');
    function nzMode(){ var r = nzf.querySelector('input[name=nz_mode]:checked'); return r ? r.value : 'off'; }
    function nzSync(){ var m = nzMode(); $('wgxNzPre').disabled = m === 'off'; $('wgxNzJ').placeholder = NZP[m] || ''; }
    function nzOpen(b){
        var pk = b.dataset.nz, st = NZ[pk] || {m: 'off', j: ''};
        nzf.elements.pool.value = pk;
        $('wgxNzN').textContent = b.dataset.nzn || '';
        nzf.querySelectorAll('input[name=nz_mode]').forEach(function(r){ r.checked = r.value === st.m; });
        $('wgxNzJ').value = st.j; $('wgxNzErr').textContent = '';
        nzSync(); nzm.classList.add('open');
    }
    function nzClose(){ nzm.classList.remove('open'); }
    document.querySelectorAll('[data-nz]').forEach(function(b){ b.addEventListener('click', function(){ nzOpen(b); }); });
    document.querySelectorAll('[data-nzclose]').forEach(function(b){ b.addEventListener('click', nzClose); });
    if (nzm) nzm.addEventListener('click', function(e){ if (e.target === nzm) nzClose(); });
    if (nzf) {
        nzf.addEventListener('change', nzSync);
        $('wgxNzPre').addEventListener('click', function(){ var m = nzMode(); if (NZP[m]) { $('wgxNzJ').value = NZP[m]; $('wgxNzErr').textContent = ''; } });
        nzf.addEventListener('submit', function(e){
            e.preventDefault();
            var go = $('wgxNzGo'), fd = new FormData(nzf); fd.append('xhr', '1');
            if (nzMode() !== 'off' && !$('wgxNzJ').value.trim()) { $('wgxNzErr').textContent = 'Вставьте JSON или нажмите «Подставить пример»'; return; }
            go.disabled = true; $('wgxNzErr').textContent = '';
            fetch('index.php', {method: 'POST', credentials: 'same-origin', body: fd}).then(function(r){ return r.json(); }).then(function(d){
                if (!d || !d.ok) { go.disabled = false; $('wgxNzErr').textContent = 'Не сохранено: ' + ((d && d.error) || 'ошибка'); return; }
                if (window.uiToast) uiToast(d.msg || 'Сохранено');
                setTimeout(function(){ location.reload(); }, 450);
            }).catch(function(){ go.disabled = false; $('wgxNzErr').textContent = 'Ошибка сети — не сохранено'; });
        });
    }
    sqcfgInitManual(NAMES);
    apply();
})();
