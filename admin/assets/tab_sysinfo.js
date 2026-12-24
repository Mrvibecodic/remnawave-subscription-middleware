var SI_PANEL = null;
function siFmtBytes(n){n=Number(n)||0;var u=['B','KB','MB','GB','TB'],i=0;while(n>=1024&&i<u.length-1){n/=1024;i++;}return (i===0?Math.round(n):(n>=100?Math.round(n):Math.round(n*10)/10))+' '+u[i];}
function siLocal(ep,withDate){ep=parseInt(ep,10);if(!ep)return '';var d=new Date(ep*1000);function p(n){return(n<10?'0':'')+n;}var t=p(d.getHours())+':'+p(d.getMinutes());return withDate?(d.getFullYear()+'-'+p(d.getMonth()+1)+'-'+p(d.getDate())+' '+t):t;}
function siPnum(v){return (v===null||v===undefined)?'—':Number(v).toLocaleString('ru-RU');}
function siChart(series){
    var box=document.getElementById('si_chart'); if(!box||!series) return;
    var mx=1; series.forEach(function(p){ if(p.hits>mx) mx=p.hits; });
    box.innerHTML=series.map(function(p){
        var sub=Math.min(p.hits,p.sub||0);
        var hpx=p.hits>0?Math.max(3,Math.round(p.hits/mx*108)):2;
        var spx=p.hits>0?Math.round(hpx*sub/p.hits):0;
        var bpx=hpx-spx;
        return '<div class="si-bar2'+(p.hits===0?' zero':'')+'" style="height:'+hpx+'px" data-tip="'+siLocal(p.ts)+' · подписка '+sub+' · краулеры '+(p.hits-sub)+' · всего '+p.hits+' · '+p.ms+' мс"><div class="seg-bot" style="height:'+bpx+'px"></div><div class="seg-sub" style="height:'+spx+'px"></div></div>';
    }).join('');
}
function siPeaks(rows){
    var b=document.getElementById('si_peaks'); if(!b) return;
    if(!rows||!rows.length){ b.innerHTML='<tr><td colspan="5" class="muted">Пиков не зафиксировано</td></tr>'; return; }
    b.innerHTML=rows.map(function(p){
        return '<tr><td class="muted">'+siLocal(p.minute_ts,true)+'</td>'+
               '<td><span class="tag error">'+p.hits+'</span></td>'+
               '<td class="muted">'+p.baseline+'</td>'+
               '<td class="muted">'+p.dur_ms_max+' мс</td>'+
               '<td class="muted">'+siFmtBytes(p.mem_max)+'</td></tr>';
    }).join('');
}
function siSet(id,v){var e=document.getElementById(id); if(e) e.textContent=v;}
function siBreak(id,total,sub){var e=document.getElementById(id); if(!e) return; total=total||0; sub=Math.min(total,sub||0); e.innerHTML='<span class="si-dot sub"></span><span class="vsub">'+sub+'</span> <span class="si-dot bot"></span>'+(total-sub);}
function siRefresh(){
    var a=document.getElementById('siAuto'); if(a) a.textContent='· обновление…';
    fetch('?ajax=sysinfo').then(function(r){return r.json();}).then(function(d){
        if(d.ok){
            var L=d.load||{};
            siSet('si_m1',L.m1); siSet('si_m5',L.m5); siSet('si_m60',L.m60); siSet('si_today',L.today);
            siBreak('si_m1b',L.m1,L.m1_sub); siBreak('si_m5b',L.m5,L.m5_sub); siBreak('si_m60b',L.m60,L.m60_sub); siBreak('si_todayb',L.today,L.today_sub);
            siSet('si_rpm',(L.rpm_60||0).toFixed(1)); siSet('k_rpm',(L.rpm_60||0).toFixed(1));
            var avg=document.getElementById('si_avg'); if(avg) avg.innerHTML=(L.avg_ms||0)+'<span style="font-size:.8rem"> мс</span>';
            var mxc=document.getElementById('si_max'); if(mxc) mxc.innerHTML=(L.max_ms_60||0)+'<span style="font-size:.8rem"> мс</span>';
            siChart(d.series); siPeaks(d.peaks);
            if(d.sys){ if(d.sys.load&&d.sys.load.length){ siSet('si_load', d.sys.load.map(function(x){return Number(x).toFixed(2);}).join(' · ')+(d.sys.cores?(' (ядер: '+d.sys.cores+')'):'')); } siSet('si_mem', siFmtBytes(d.sys.mem_peak)); }
            if(d.db) siSet('si_dbsize', siFmtBytes(d.db.size));
        }
        if(a) a.textContent='· обновлено в '+new Date().toLocaleTimeString();
    }).catch(function(){ if(a) a.textContent='· ошибка обновления'; });
}
function siPanelApply(s){
    if(!s) return;
    var u=s.users||{}, o=s.online||{}, n=s.nodes||{};
    siSet('k_online',siPnum(o.now)); siSet('k_active',siPnum(u.ACTIVE));
    siSet('k_nodes_on', n.online==null?'—':n.online); siSet('k_nodes_tot', n.total==null?'—':n.total);
    siSet('p_active',siPnum(u.ACTIVE)); siSet('p_limited',siPnum(u.LIMITED)); siSet('p_expired',siPnum(u.EXPIRED)); siSet('p_disabled',siPnum(u.DISABLED)); siSet('p_total',siPnum(u.total));
    siSet('p_on_now',siPnum(o.now)); siSet('p_on_day',siPnum(o.day)); siSet('p_on_week',siPnum(o.week));
    siSet('p_nodes_on', n.online==null?'—':n.online); siSet('p_nodes_tot', n.total==null?'—':n.total);
    var st=document.getElementById('p_status');
    if(st){ if(s.error){ st.textContent='· панель недоступна: '+s.error; } else { st.textContent='· обновлено '+(s.age||0)+' с назад'; } }
}
function siPanelFetch(force){
    var st=document.getElementById('p_status'); if(force&&st) st.textContent='· обновление…';
    fetch('?ajax=panelstats'+(force?'&force=1':'')).then(function(r){return r.json();}).then(function(d){ if(d&&d.stats){ SI_PANEL=d.stats; siPanelApply(d.stats); } }).catch(function(){ if(st) st.textContent='· ошибка запроса'; });
    if(force){
        var cur=document.getElementById('si_panel_ver');
        var conf=document.getElementById('siPanelConf');
        fetch('?ajax=panelmeta&force=1').then(function(r){return r.json();}).then(function(d){
            if(!d||!d.meta)return;
            if(cur&&(d.meta.version||'').trim()!==(cur.dataset.ver||'')){location.reload();return;}
            if(conf&&d.conf_sig&&d.conf_sig!==(conf.dataset.sig||'')) location.reload();
        }).catch(function(){});
    }
}
function siSeg(name){
    var btns=document.querySelectorAll('#siSeg button'); for(var i=0;i<btns.length;i++) btns[i].classList.toggle('on',btns[i].getAttribute('data-seg')===name);
    var pans=document.querySelectorAll('.si-seg-panel'); for(var j=0;j<pans.length;j++) pans[j].hidden=(pans[j].getAttribute('data-panel')!==name);
    try{document.cookie='si_seg='+name+';path=/;max-age=31536000;samesite=Lax';}catch(e){}
    try{var u=new URL(location.href);if(u.searchParams.has('seg')){u.searchParams.delete('seg');history.replaceState(history.state,'',u.pathname+u.search+u.hash);}}catch(e){}
    if(name==='panel' && (!SI_PANEL || (SI_PANEL.age||0)>30)) siPanelFetch(false);
}
(function(){var b=document.querySelectorAll('#siSeg button'); for(var i=0;i<b.length;i++) b[i].addEventListener('click',function(){siSeg(this.getAttribute('data-seg'));});})();
(function(){
    var f=document.getElementById('nhForm'); if(!f) return;
    var all=document.getElementById('nhAll'), bd=document.getElementById('navHidBadge');
    var boxes=function(){return f.querySelectorAll('input[type=checkbox]');};
    var saved=[], busy=false, again=false;
    var state=function(){var r=[];boxes().forEach(function(c){r.push(c.checked);});return r;};
    saved=state();
    var paint=function(){
        var G={},T={},any=false;
        f.querySelectorAll('.nh-grp').forEach(function(g){
            var gc=g.querySelector('.nh-gh input'), on=gc.checked, d=g.querySelector('.nh-gh .set-d'), it=g.querySelector('.nh-items');
            g.classList.toggle('off',!on); if(d) d.textContent=on?d.getAttribute('data-on'):d.getAttribute('data-off');
            if(on) it.removeAttribute('inert'); else it.setAttribute('inert','');
            if(!on){G[gc.value]=1;any=true;}
        });
        f.querySelectorAll('.nh-it').forEach(function(l){var c=l.querySelector('input');l.classList.toggle('off',!c.checked);if(!c.checked){T[c.value]=1;any=true;}});
        if(all) all.hidden=!any;
        if(window.navHidApply) navHidApply(G,T);
    };
    var send=function(msg){
        if(busy){again=true;return;}
        busy=true;
        var sent=state(), fd=new FormData(f); fd.append('xhr','1');
        fetch('index.php',{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json();}).then(function(d){
            busy=false;
            if(!d||!d.ok) throw 0;
            saved=sent;
            if(again){again=false;send('Меню обновлено');return;}
            if(window.uiToast) uiToast(msg||d.msg||'Сохранено');
        }).catch(function(){
            busy=false; again=false;
            boxes().forEach(function(c,i){if(i<saved.length)c.checked=saved[i];}); paint();
            if(window.uiToast) uiToast('Не сохранено — переключатели вернулись к сохранённому');
        });
    };
    f.addEventListener('change',function(e){
        var c=e.target; if(!c||c.type!=='checkbox') return;
        paint();
        var it=c.closest('.nh-it'), gr=c.closest('.nh-grp'), nm;
        if(it){nm=it.querySelector('span').textContent.trim();send(c.checked?'«'+nm+'» снова в меню':'«'+nm+'» скрыт из меню — раздел работает, ссылка открывается');}
        else{nm=gr.querySelector('.set-t').textContent.trim();send(c.checked?'Группа «'+nm+'» снова в меню':'Группа «'+nm+'» скрыта из меню');}
    });
    f.addEventListener('submit',function(e){e.preventDefault();send();});
    if(all) all.addEventListener('click',function(){boxes().forEach(function(c){c.checked=true;});paint();send('Все разделы снова в меню');});
    if(bd) bd.addEventListener('click',function(e){if(e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();siSeg('custom');var p=document.querySelector('.si-seg-panel[data-panel="custom"]');if(p)p.scrollIntoView({block:'start',behavior:'smooth'});});
})();
siChart(SI_CFG.series);
document.querySelectorAll('.si-pk-ts[data-ts],.cr-ts[data-ts]').forEach(function(td){var v=siLocal(td.getAttribute('data-ts'),true);if(v)td.textContent=v;});
siPanelFetch(false);
setInterval(function(){ if(document.hidden) return; siRefresh(); var on=document.querySelector('#siSeg button.on'); if(on&&on.getAttribute('data-seg')==='panel') siPanelFetch(false); }, 15000);
document.addEventListener('visibilitychange',function(){ if(!document.hidden) siRefresh(); });
document.querySelectorAll('[data-cr-copy]').forEach(function(b){ b.addEventListener('click', function(){ uiCopy(b.getAttribute('data-cr-copy'), b); }); });
// Период «Запросов к панели» подменяется на месте: страница не перезагружается и не прыгает наверх.
(function(){
    var sec=document.getElementById('siApi'); if(!sec) return;
    sec.addEventListener('click',function(e){
        var a=e.target.closest&&e.target.closest('.api-sw a'); if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.button) return;
        e.preventDefault(); var body=sec.querySelector('.coll-body'), dim=setTimeout(function(){body.style.opacity='.55';},150);
        fetch(a.href,{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.text();}).then(function(html){
            var d=new DOMParser().parseFromString(html,'text/html'), n=d.getElementById('siApi'); if(!n) throw 0;
            body.style.minHeight=body.offsetHeight+'px';body.innerHTML=n.querySelector('.coll-body').innerHTML;setTimeout(function(){body.style.minHeight='';},300);
            var t=sec.querySelector('.coll-head .tag'), nt=n.querySelector('.coll-head .tag'); if(t&&nt) t.textContent=nt.textContent;
            sec.querySelectorAll('.cr-ts[data-ts]').forEach(function(td){var v=siLocal(td.getAttribute('data-ts'),true);if(v)td.textContent=v;});
            try{history.replaceState(null,'',a.href);}catch(_){}
        }).catch(function(){location.href=a.href;}).then(function(){clearTimeout(dim);body.style.opacity='';});
    });
})();
(function(){
var G=SI_CFG.go;if(!G)return;
var box=document.getElementById('siGoState'),root=document.getElementById('siGo');if(!box||!root)return;
var csrf=(root.querySelector('input[name=csrf]')||{}).value||'';
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function p2(x){return (x<10?'0':'')+x;}
function tm(ts){if(!ts)return '';var d=new Date(ts*1000),n=new Date(),hm=p2(d.getHours())+':'+p2(d.getMinutes());return d.toDateString()===n.toDateString()?hm:p2(d.getDate())+'.'+p2(d.getMonth()+1)+' '+hm;}
function dur(s){s=Math.max(0,Math.round(s/60));if(s<60)return s+' мин';var h=Math.floor(s/60);if(h<48)return h+' ч'+(s%60?' '+(s%60)+' мин':'');return Math.round(h/24)+' дн';}
var I={bolt:'<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',boltx:'<path d="M13 2 4 14h7l-1 8 9-12h-7z"/><path d="m3 3 18 18"/>',code:'<path d="m8 7-5 5 5 5M16 7l5 5-5 5"/>',plug:'<path d="M12 22v-5M9 8V2M15 8V2M18 8v5a6 6 0 0 1-12 0V8z"/>',ref:'<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>'};
function ic(n,w){return '<svg viewBox="0 0 24 24" width="'+w+'" height="'+w+'" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+I[n]+'</svg>';}
function draw(){
 var m=G.mode,u='<code>'+esc(G.url)+'</code>',cls,i,t,d,ch=[],k=G.kind;
 if(m==='go'){cls='ok';i='bolt';t='Go-сервис работает';d='Отвечает по адресу '+u+'. Если перестанет отвечать, всё сделает PHP — данные не прервутся.';
  if(G.v)ch.push('<span class="si-go-chip"><span class="k">версия</span>'+esc(G.v)+(G.commit&&G.v!==G.commit?' · '+esc(G.commit.slice(0,7)):'')+'</span>');
  if(G.bridge)ch.push('<span class="si-go-chip ok">мост совпадает</span>');}
 else if(m==='warn'){cls='w';i='boltx';
  t=k==='panel'?'Go не достучался до панели — работу делает PHP':(k==='secret'||k==='nosecret'?'Go не принял запрос — работу делает PHP':(k==='bridge'?'Версия Go не подходит — работу делает PHP':'Go не отвечает — работу делает PHP'));
  d=k==='panel'?'Go по адресу '+u+' работает, но адрес панели из его сети не открывается: '+esc(G.err)+'. В Docker подключите Go к тем же сетям, что и прослойку; при установке файлами — <code>network_mode: host</code>.'
   :(k==='secret'||k==='nosecret'||k==='bridge'?'Адрес '+u+': '+esc(G.err)+'.'
   :'Адрес '+u+': '+esc(G.err||'нет ответа')+'.'+(G.ok_ts?' Последний ответ Go — '+tm(G.ok_ts)+'.':'')+' Проверьте, запущен ли контейнер: <code>'+(G.docker?'docker compose ps':'docker ps')+'</code>.')+' Как только Go справится, работа вернётся на него сама.';
  if(G.since)ch.push('<span class="si-go-chip bad">не справляется '+dur(Date.now()/1000-G.since)+'</span>');}
 else if(m==='off'){cls='off';i='code';t='Go выключен — всё делает PHP';d='Выключено вручную. Чтобы вернуть Go, снимите «Не использовать Go».';}
 else{cls='off';i='plug';t='Go-сервис не найден — всё делает PHP';d='Go опрашивает ноды для «Сессий» все сразу и собирает список пользователей панели параллельно — при десятке нод и тысячах пользователей это заметно быстрее. Ставится отдельным контейнером рядом с прослойкой — в Docker и при установке файлами. Всё остальное работает и без него.';}
 box.innerHTML='<div class="si-go-gs '+cls+'"><div class="ic">'+ic(i,19)+'</div><div class="tx"><div class="t">'+t+'</div><div class="d">'+d+'</div>'+(ch.length?'<div class="si-go-chips">'+ch.join('')+'</div>':'')+'</div><div class="act"><button type="button" class="btn ghost" data-gs="check">'+ic('ref',15)+'Проверить</button></div></div>';
}
draw();
root.querySelectorAll('.si-go-t').forEach(function(e){e.textContent=tm(+e.getAttribute('data-ts'));});
function post(a,x){var f=new FormData();f.append('csrf',csrf);if(x)f.append(x,'1');return fetch('?ajax='+a,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();}).catch(function(){return{ok:false,error:'Сетевая ошибка'};});}
// Состояние в карточке — на момент последней работы Go; открыли страницу — спрашиваем Go сразу, без «Проверить».
if(G.mode!=='off')post('go_check','auto').then(function(d){if(!d||!d.ok||!d.go)return;var s=G.secret;G=d.go;G.secret=s;draw();});
function toast(m){if(window.uiToast)uiToast(m);}
var sv=false,sec=document.getElementById('siGoSec');
var addr=root.querySelector('input.si-go-addr'),warn=document.getElementById('siGoRemote');
if(addr&&warn)addr.addEventListener('input',function(){var v=addr.value.trim(),h='';try{h=v?new URL(v).hostname.replace(/^\[|\]$/g,'').toLowerCase():'';}catch(e){}warn.hidden=!(h&&h!=='localhost'&&h!=='::1'&&h.indexOf('127.')!==0&&(h.indexOf('.')>-1||h.indexOf(':')>-1));});
root.addEventListener('click',function(e){
 var b=e.target.closest('[data-gs]');if(!b)return;var a=b.getAttribute('data-gs');
 if(a==='check'){b.disabled=true;post('go_check').then(function(d){b.disabled=false;if(!d.ok){toast(d.error||'Ошибка');return;}var s=G.secret;G=d.go;G.secret=s;draw();toast(d.alive?'Go отвечает':'Go не ответил: '+(d.err||G.err));});}
 else if(a==='show'){sv=!sv;sec.textContent=sv?G.secret:'••••••••••••••••••••••••••••••••';b.setAttribute('data-tip',sv?'Скрыть':'Показать');}
 else if(a==='copy'){if(window.uiCopy)uiCopy(G.secret);toast('Секрет скопирован');}
 else if(a==='rotate'&&window.uiConfirm){uiConfirm('Сменить секрет Go-сервиса? Go перестанет принимать запросы, пока вы не впишете новый секрет в контейнер; до этого всё делает PHP.',function(){post('go_rotate').then(function(d){if(!d.ok){toast(d.error||'Ошибка');return;}G.secret=d.secret;sv=true;sec.textContent=G.secret;if(window.uiDlgClose)uiDlgClose();toast('Новый секрет — впишите его в Go-контейнер');});},'Сменить',false);}
});
})();
