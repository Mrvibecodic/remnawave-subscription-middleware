// Общие функции страниц админки. Подключается в <head>: вкладки зовут их по ходу разметки.
window.UI=(function(){
    var ENT={'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'};
    function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return ENT[c];});}
    function p2(n){return (n<10?'0':'')+n;}
    function plural(n,one,few,many){
        n=Math.abs(n)%100;
        var m=n%10;
        return n>10&&n<20?many:(m===1?one:(m>1&&m<5?few:many));
    }
    // ts — секунды; fmt — буквы Y m d H i s, как в date() у PHP
    function date(ts,fmt){
        var d=new Date(ts*1000),v={Y:d.getFullYear(),m:p2(d.getMonth()+1),d:p2(d.getDate()),H:p2(d.getHours()),i:p2(d.getMinutes()),s:p2(d.getSeconds())};
        return fmt.replace(/[YmdHis]/g,function(c){return v[c];});
    }
    // Время в разметке — от сервера, в его поясе; здесь оно переписывается в пояс браузера.
    function localize(root){
        (root||document).querySelectorAll('[data-fmt]').forEach(function(el){
            var ts=+el.getAttribute('data-ts');
            if(ts)el.textContent=date(ts,el.getAttribute('data-fmt'));
        });
    }
    function svg(paths,size,stroke){
        size=size||16;
        return '<svg viewBox="0 0 24 24" width="'+size+'" height="'+size+'" fill="none" stroke="currentColor" stroke-width="'+(stroke||2)+'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+(paths||'')+'</svg>';
    }
    function ago(ts){
        if(!ts)return '';
        var s=Math.max(0,Date.now()/1000-ts);
        return s<60?'только что':s<3600?Math.round(s/60)+' мин назад':s<86400?Math.round(s/3600)+' ч назад':Math.round(s/86400)+' дн назад';
    }
    function json(req){return req.then(function(r){return r.json();}).catch(function(){return {ok:false,error:'Сетевая ошибка'};});}
    function get(q){return json(fetch('?ajax='+q,{credentials:'same-origin',cache:'no-store'}));}
    function post(act,data,csrf){
        var f=new FormData();
        f.append('csrf',csrf);
        Object.keys(data||{}).forEach(function(k){f.append(k,data[k]);});
        return json(fetch('?ajax='+act,{method:'POST',body:f,credentials:'same-origin'}));
    }
    return {esc:esc,p2:p2,plural:plural,date:date,localize:localize,ago:ago,svg:svg,get:get,post:post};
})();
window.LogPager=function(opts){
    var sizes = opts.sizes || [10,25,50,0];
    var body  = document.getElementById(opts.bodyId);
    var top   = document.getElementById(opts.topId);
    var bot   = opts.botId ? document.getElementById(opts.botId) : null;
    if(!body || !top) return null;
    document.documentElement.classList.remove('lp');
    var size, page = 1;
    try { size = parseInt(localStorage.getItem(opts.storeKey),10); } catch(e){}
    if(isNaN(size) || sizes.indexOf(size)<0) size = 25;
    function dataRows(){
        return Array.prototype.filter.call(body.children, function(tr){
            return !tr.querySelector('td[colspan]');
        });
    }
    function label(s){ return s===0 ? 'Все' : String(s); }
    function buildSelect(){
        var sel = '<label class="pgr-size">На странице: <select>';
        sizes.forEach(function(s){ sel += '<option value="'+s+'"'+(s===size?' selected':'')+'>'+label(s)+'</option>'; });
        return sel + '</select></label>';
    }
    function render(){
        var rows = dataRows(), total = rows.length;
        var per = size===0 ? (total||1) : size;
        var pages = Math.max(1, Math.ceil(total/per));
        if(page>pages) page = pages;
        var start = (page-1)*per, end = start+per;
        rows.forEach(function(tr,i){ tr.style.display = (i>=start && i<end) ? '' : 'none'; });
        var nav = '';
        if(total>per){
            nav = '<div class="pgr-nav">'
                + '<button type="button" class="pgr-b" data-go="prev"'+(page<=1?' disabled':'')+'>◀</button>'
                + '<span class="pgr-st">'+((total?start+1:0))+'–'+Math.min(end,total)+' из '+total+' · стр. '+page+'/'+pages+'</span>'
                + '<button type="button" class="pgr-b" data-go="next"'+(page>=pages?' disabled':'')+'>▶</button>'
                + '</div>';
        } else {
            nav = '<div class="pgr-nav"><span class="pgr-st">Всего: '+total+'</span></div>';
        }
        top.innerHTML = buildSelect() + nav;
        if(bot) bot.innerHTML = total>per ? nav : '';
        function wire(host){
            if(!host) return;
            var s = host.querySelector('select');
            if(s) s.addEventListener('change', function(){
                size = parseInt(this.value,10); page = 1;
                try{ localStorage.setItem(opts.storeKey, String(size)); }catch(e){}
                render();
            });
            host.querySelectorAll('.pgr-b').forEach(function(b){
                b.addEventListener('click', function(){
                    if(this.dataset.go==='prev' && page>1) page--;
                    if(this.dataset.go==='next') page++;
                    render();
                });
            });
        }
        wire(top); wire(bot);
    }
    render();
    return { refresh: function(resetPage){ if(resetPage) page=1; render(); } };
};
