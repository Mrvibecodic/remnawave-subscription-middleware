var chatPhoto = (function(){
    'use strict';
    var MAX_BYTES = 700 * 1024, MAX_PARTS = 6, SHORT_SIDE = 1440, LONG_SIDE = 3840;
    var TRIES = [[1, .85], [1, .7], [.8, .75], [.6, .75], [.45, .7]];
    var CLIP = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 6-8.414 8.586a2 2 0 0 0 2.829 2.829l8.414-8.586a4 4 0 1 0-5.657-5.657l-8.379 8.551a6 6 0 1 0 8.485 8.485l8.379-8.551"/></svg>';
    var TEXT = {
        image: 'Не получилось открыть картинку. Подойдёт скриншот, JPEG или PNG.',
        canvas: 'Защита браузера не даёт обработать картинку. Откройте чат в другом браузере.',
        tall: 'Скриншот слишком длинный. Разделите его на части.',
        many: 'За один раз — не больше ' + MAX_PARTS + ' фото.',
        rate: 'Слишком много сообщений. Попробуйте позже.',
        limit: 'Больше фото в этот диалог отправить нельзя.',
        'photo busy': 'Фото сейчас не принимаются. Опишите текстом.',
        'photo off': 'Фото сейчас не принимаются. Опишите текстом.',
        send: 'Фото не отправилось. Попробуйте ещё раз.'
    };

    function fail(code){ var e = new Error(code); e.code = code; return e; }
    function text(e, other){ return TEXT[e.code] || TEXT[other]; }
    function el(tag, cls, parent){
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (parent) parent.appendChild(n);
        return n;
    }
    function button(cls, label, parent){
        var b = el('button', cls, parent);
        b.type = 'button';
        b.setAttribute('aria-label', label);
        return b;
    }
    function remove(n){ if (n.parentNode) n.parentNode.removeChild(n); }

    function load(blob){
        var url = URL.createObjectURL(blob);
        return new Promise(function(ok, no){
            var im = new Image();
            im.alt = 'Фото';
            im.onload = function(){ if (im.naturalWidth && im.naturalHeight) ok(im); else no(fail('image')); };
            im.onerror = function(){ no(fail('image')); };
            im.src = url;
        }).then(function(im){ URL.revokeObjectURL(url); return im; }, function(e){ URL.revokeObjectURL(url); throw e; });
    }

    function canvas(w, h, paint){
        var cv = el('canvas'), c = cv.getContext('2d');
        if (!c) throw fail('canvas');
        cv.width = w;
        cv.height = h;
        c.fillStyle = '#fff';
        c.fillRect(0, 0, w, h);
        paint(c);
        return cv;
    }
    function canvasWorks(){
        try {
            var px = canvas(1, 1, function(c){ c.fillStyle = 'rgb(60,120,180)'; c.fillRect(0, 0, 1, 1); }).getContext('2d').getImageData(0, 0, 1, 1).data;
            return Math.abs(px[0] - 60) < 9 && Math.abs(px[1] - 120) < 9 && Math.abs(px[2] - 180) < 9;
        } catch (e) { return false; }
    }
    function squeeze(im, top, h){
        var w = im.naturalWidth, fit = Math.min(1, SHORT_SIDE / Math.min(w, h), LONG_SIDE / Math.max(w, h));
        function attempt(i){
            if (i === TRIES.length) throw fail('image');
            var k = fit * TRIES[i][0], cw = Math.max(1, Math.round(w * k)), ch = Math.max(1, Math.round(h * k));
            var cv = canvas(cw, ch, function(c){ c.drawImage(im, 0, top, w, h, 0, 0, cw, ch); });
            return new Promise(function(ok){ cv.toBlob(ok, 'image/jpeg', TRIES[i][1]); }).then(function(b){
                cv.width = cv.height = 0;
                if (!b) throw fail('canvas');
                return b.size <= MAX_BYTES ? b : attempt(i + 1);
            });
        }
        return attempt(0);
    }
    function prepare(file){
        return load(file).then(function(im){
            var w = im.naturalWidth, h = im.naturalHeight, n = h > 2.5 * w ? Math.ceil(h / (2.2 * w)) : 1, out = [];
            if (n > MAX_PARTS) throw fail('tall');
            if (!canvasWorks()) throw fail('canvas');
            function part(i){
                if (i === n) return out;
                var top = Math.round(h * i / n);
                return squeeze(im, top, Math.round(h * (i + 1) / n) - top).then(function(b){ out.push(b); return part(i + 1); });
            }
            return part(0);
        });
    }

    function isImage(f){ return /^image\//.test(f.type) || /\.(jpe?g|png|webp|gif|bmp|hei[cf])$/i.test(f.name || ''); }
    function has(dt, type){ return [].indexOf.call(dt && dt.types || [], type) >= 0; }
    function isRichText(dt){ return has(dt, 'text/plain') && (has(dt, 'text/html') || has(dt, 'text/rtf')); }

    function attach(o){
        var row = o.input.parentNode, clip = button('cph-clip', 'Прикрепить фото'), file = el('input'), strip = el('div', 'cph-strip'), draft;
        clip.innerHTML = CLIP;
        clip.hidden = !o.on;
        file.type = 'file';
        file.accept = 'image/*';
        file.multiple = true;
        file.hidden = true;
        row.insertBefore(clip, o.input);
        row.insertBefore(file, o.input);
        row.parentNode.insertBefore(strip, row);

        function ready(){ return clip.getClientRects().length > 0; }
        function clear(){
            draft = {items: [], busy: 0};
            strip.textContent = '';
            strip.classList.remove('cph-busy');
        }
        function drop(d, item){
            var i = d.items.indexOf(item);
            if (i >= 0) d.items.splice(i, 1);
            remove(item.box);
        }
        function put(d, blob, before){
            var item = {blob: blob, box: el('div', 'cph-item')}, x = button('cph-drop', 'Убрать фото', item.box);
            x.textContent = '×';
            x.addEventListener('click', function(){ drop(d, item); });
            load(blob).then(function(im){ item.box.insertBefore(im, x); }, function(){});
            strip.insertBefore(item.box, before);
            d.items.push(item);
        }
        function add(files){
            var d = draft, images = [].filter.call(files || [], isImage);
            if (!images.length || !ready()) return false;
            var wait = el('div', 'cph-item cph-wait', strip);
            d.busy++;
            o.say('');
            images.reduce(function(p, f){
                return p.then(function(){ return prepare(f); }).then(function(blobs){
                    if (d !== draft) return;
                    if (d.items.length + blobs.length > MAX_PARTS) throw fail('many');
                    blobs.forEach(function(b){ put(d, b, wait); });
                });
            }, Promise.resolve()).catch(function(e){ if (d === draft) o.say(text(e, 'image')); }).then(function(){ d.busy--; remove(wait); });
            return true;
        }
        function send(post){
            var d = draft;
            d.busy++;
            strip.classList.add('cph-busy');
            return d.items.slice().reduce(function(p, item){
                return p.then(function(){ return post(item.blob); }).then(function(r){
                    if (!r || !r.ok) throw fail(r && r.error);
                    drop(d, item);
                });
            }, Promise.resolve()).then(function(){ return ''; }, function(e){ return text(e, 'send'); }).then(function(err){
                d.busy--;
                if (d === draft) strip.classList.remove('cph-busy');
                return err;
            });
        }

        clip.addEventListener('click', function(){ file.click(); });
        file.addEventListener('change', function(){ add(file.files); file.value = ''; });
        o.input.addEventListener('paste', function(e){
            var dt = e.clipboardData;
            if (dt && !isRichText(dt) && add(dt.files)) e.preventDefault();
        });
        o.area.addEventListener('dragover', function(e){
            if (!ready() || !has(e.dataTransfer, 'Files')) return;
            e.preventDefault();
            o.area.classList.add('cph-over');
        });
        o.area.addEventListener('dragleave', function(e){ if (!o.area.contains(e.relatedTarget)) o.area.classList.remove('cph-over'); });
        o.area.addEventListener('drop', function(e){
            o.area.classList.remove('cph-over');
            if (!ready() || !has(e.dataTransfer, 'Files')) return;
            e.preventDefault();
            add(e.dataTransfer.files);
        });
        clear();

        return {
            any: function(){ return draft.items.length > 0; },
            busy: function(){ return draft.busy > 0; },
            show: function(on){ clip.hidden = !on; if (!on) clear(); },
            clear: clear,
            send: send
        };
    }

    var view = null, back = null, api = {attach: attach, thumb: thumb, close: close, onShow: null, onLeave: null};
    function keys(e){
        if (e.key === 'Escape') { e.stopPropagation(); leave(); }
        else if (e.key === 'Tab') e.preventDefault();
    }
    function close(){
        if (!view) return;
        remove(view);
        view = null;
        document.removeEventListener('keydown', keys, true);
        if (back && back.focus) back.focus();
    }
    function leave(){ close(); if (api.onLeave) api.onLeave(); }
    function show(blob){
        load(blob).then(function(im){
            if (view) return;
            back = document.activeElement;
            view = el('div', 'cph-view', document.body);
            view.setAttribute('role', 'dialog');
            view.setAttribute('aria-modal', 'true');
            view.setAttribute('aria-label', 'Фото');
            view.appendChild(im);
            var x = button('cph-close', 'Закрыть фото', view);
            x.textContent = '×';
            view.addEventListener('click', function(e){ if (e.target === im) view.classList.toggle('cph-big'); else leave(); });
            document.addEventListener('keydown', keys, true);
            x.focus();
            if (api.onShow) api.onShow();
        }, function(){});
    }

    var lazy = window.IntersectionObserver ? new IntersectionObserver(function(list){
        list.forEach(function(x){ if (x.isIntersecting) { lazy.unobserve(x.target); x.target.cphLoad(); } });
    }, {rootMargin: '300px'}) : null;

    function thumb(photo, request){
        if (photo.gone) { var t = el('span', 'cph-gone'); t.textContent = 'Фото недоступно'; return t; }
        var b = button('cph-pic', 'Открыть фото'), k = Math.min(1, 220 / photo.w, 260 / photo.h), full = null, busy = false;
        b.style.width = Math.max(48, Math.round(photo.w * k)) + 'px';
        b.style.height = Math.max(40, Math.round(photo.h * k)) + 'px';
        b.cphLoad = function(){
            busy = true;
            b.textContent = '';
            request().then(function(r){ if (!r.ok) throw fail('load'); return r.blob(); })
                .then(function(blob){ return load(blob).then(function(im){ b.appendChild(im); full = blob; }); })
                .catch(function(){ b.textContent = 'Загрузить ещё раз'; })
                .then(function(){ busy = false; });
        };
        b.addEventListener('click', function(){ if (full) show(full); else if (!busy) b.cphLoad(); });
        if (lazy) lazy.observe(b); else b.cphLoad();
        return b;
    }

    return api;
})();
