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
