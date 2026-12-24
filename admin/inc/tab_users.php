<?php
$ux_list = [];
foreach ($users as $__u) { $__n = ua_norm($__u); if ($__n && $__n['su'] !== '') $ux_list[] = $__n; }
$ux_ovb = [];
foreach ($ov_index as $__s => $__o) if (($__o['reason'] ?? '') === 'blocked') $ux_ovb[$__s] = 1;
$ux_nl = [];
foreach ($nolog_set as $__k => $__v) $ux_nl[(string) $__k] = 1;
$ux_ts = [];
$__tc = tokscope_cached();
if ($__tc) foreach ($__tc['rows'] as $__r) if (isset($__r['s'], $__r['st'])) $ux_ts[(string) $__r['s']] = (string) $__r['st'];
$ux_hwb = [];
foreach ($overrides as $__o) if (($__o['match_type'] ?? '') === 'hwid' && ($__o['reason'] ?? '') === 'blocked') $ux_hwb[] = mb_strtolower((string) $__o['match_value']);
$ux_cfg = [
    'csrf'  => $token,
    't0'    => (int) ($users_t0 ?? time()),
    'gsq'   => grace_squad_uuid(),
    'reset' => grace_reset_traffic_on_exit(),
    'gr'    => (object) ua_grace_map(),
    'ovb'   => (object) $ux_ovb,
    'as'    => (object) $addsub_links,
    'nl'    => (object) $ux_nl,
    'ts'    => (object) $ux_ts,
    'hwb'   => $ux_hwb,
    'mirror'=> $mirror !== '',
    'fc'    => (object) fc_map(),
    'wh'    => webhook_secret() !== '',
    'sort'  => ua_sort(),
    'hide'  => ua_cols_hidden(),
    'quick' => ua_quick(),
    'quickdef' => ua_quick_default(),
    'qr'    => 'assets/qrcode.js?v=' . substr(md5_file(__DIR__ . '/../assets/qrcode.js'), 0, 10),
    'sess'  => null,
    'sx'    => (object) [],
    'nodes' => (object) [],
    'usage' => function_exists('usage_fetch') ? ['sc' => usage_scope(), 'opts' => usage_days_opts()] : null,
    'utd'   => function_exists('usage_today_cfg') ? usage_today_cfg() : null,
    'hvfp'  => function_exists('hostov_fp_values') ? hostov_fp_values() : [],
    'hvfpr' => function_exists('hostov_fp_values') ? hostov_fp_values('reality') : [],
    'hvpr'  => function_exists('hostov_presets') ? hostov_presets() : ['frag' => [], 'noise' => []],
    'hvlv'  => function_exists('hostov_log_values') ? hostov_log_values() : [],
];
$ux_sess = function_exists('sess_enabled');
if ($ux_sess) {
    $ux_an_rules = sess_anom_rules();
    $ux_cfg['sess'] = ['on' => sess_enabled(), 'alive' => function_exists('cron_alive') && cron_alive(), 'sc' => sess_scopes(), 'nolim' => sess_nolim(), 'win' => sess_win_days(), 'ankeep' => sess_anom_keep_days(), 'every' => sess_every(), 'gap' => sess_gap(), 'city' => geoip_city_ready(), 'glim' => sess_enabled() ? sess_hwid_cached() : null, 'geo' => function_exists('geoip_geo_ready') ? geoip_geo_ready() : geoip_reader('asn') !== null,
        'an' => $ux_an_rules, 'anm' => sess_anom_metrics(), 'ank' => sess_anom_kinds(), 'andef' => sess_anom_default()];
    if (sess_enabled()) { $ux_cfg['sx'] = (object) sess_metrics(); $ux_cfg['ano'] = (object) sess_anom_open_map(); $ux_cfg['anh'] = (object) sess_anom_hist_map(); }
    $ux_sst = sess_state();
    $ux_go = function_exists('go_view') ? go_view() : null;
    if ($ux_go !== null && sess_enabled()) $ux_cfg['go'] = ['on' => 1];
    $ux_sc = sess_scopes();
    $ux_sc_miss = array_values(array_filter([$ux_sc['node'], $ux_sc['node_res']], fn($s) => ($ux_ts[$s] ?? '') === 'miss'));
    if (array_filter(array_column($ux_list, 'node'))) {
        $ux_nodes = [];
        $__kn = sess_nodes_fresh();
        foreach ($__kn as $__id => $__n) $ux_nodes[(string) $__id] = ['n' => (string) ($__n['n'] ?? ''), 'h' => array_values((array) ($__n['h'] ?? []))];
        $ux_cfg['nodes'] = (object) $ux_nodes;
        // Ключ «нода|сквады» строится так же, как uSq() в JS; в конфиг идут только подписи, отличные от подписи ноды.
        $__sqi = [];
        $__nh = [];
        foreach ($ux_list as $__r) {
            $__nu = (string) $__r['node'];
            if ($__nu === '' || !isset($__kn[$__nu])) continue;
            $__sq = ua_sq_all($__r['sq'], $ux_cfg['gr']->{$__r['su']} ?? null);
            $__k = $__nu . '|' . implode(',', $__sq);
            if (isset($__nh[$__k])) continue;
            $__sk = implode(',', $__sq);
            if (!array_key_exists($__sk, $__sqi)) $__sqi[$__sk] = sess_sq_inb($__sq);
            $__nh[$__k] = sess_user_hosts($__nu, $__kn[$__nu], $__sqi[$__sk]);
        }
        $__nh = array_filter($__nh, static fn($h, $k) => $h !== $ux_nodes[strstr($k, '|', true)]['h'], ARRAY_FILTER_USE_BOTH);
        if ($__nh) $ux_cfg['nh'] = (object) $__nh;
    }
}
$__jf = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
    <style>
.ux{--ux-gap:.9rem}
.ux .card{margin-bottom:var(--ux-gap);padding:1rem 1.1rem}
.ux .card h2{font-size:1rem;margin:0}
.ux .wb,.ux-dr .wb,.ux-menu .wb{background:var(--bg2);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:.42rem .8rem;font-size:.82rem;font-weight:600;display:inline-flex;align-items:center;gap:.4rem;white-space:nowrap;line-height:1.2;min-height:0;cursor:pointer}
.ux .wb:hover,.ux-dr .wb:hover{background:var(--hover);filter:none;border-color:var(--accent)}
.ux .wb:active,.ux-dr .wb:active{transform:none}
.ux .wb.pri,.ux-dr .wb.pri{background:var(--accent);color:var(--on-accent);border-color:var(--accent)}
.ux .wb.pri:hover,.ux-dr .wb.pri:hover{background:var(--accent-h)}
.ux .wb.sm,.ux-dr .wb.sm{padding:.26rem .55rem;font-size:.76rem}
.ux .wb.bad,.ux-dr .wb.bad{color:var(--c-bad-fg)}
.ux .wb:disabled,.ux-dr .wb:disabled,.ux-dr .wb[aria-disabled="true"]{opacity:.5;cursor:not-allowed;border-color:var(--line)}
.ux-dr .wb[aria-disabled="true"]:hover{background:var(--bg2)}
.ux .wb svg,.ux-dr .wb svg{width:15px;height:15px;flex:none}
.ux-ib{width:30px;height:30px;padding:0!important;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid transparent;background:none;color:var(--muted);cursor:pointer;min-height:0}
.ux-ib,.ux-ib:hover,.ux-ib:active{filter:none;transform:none}
.ux-ib:hover{background:var(--hover);color:var(--text-strong);border-color:var(--line)}
.ux-ib svg{width:16px;height:16px}
.ux-kpis{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.7rem}
.ux .ux-kpi{border:1px solid var(--line);background:var(--bg2);border-radius:12px;padding:.75rem .9rem;display:flex;flex-direction:column;gap:.15rem;text-align:left;cursor:pointer;color:var(--text);font-weight:400;min-height:0;transition:border-color .12s}
.ux .ux-kpi:hover{border-color:var(--accent);background:var(--bg2);filter:none}
.ux .ux-kpi:active{transform:none}
.ux .ux-kpi.on{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent) inset;background:var(--accent-light)}
.ux-kpi .k{font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;display:flex;align-items:center;gap:.4rem}
.ux-kpi .k i{width:7px;height:7px;border-radius:50%;flex:none}
.ux-kpi .v{font-size:1.45rem;font-weight:700;color:var(--text-strong);font-variant-numeric:tabular-nums;line-height:1.2}
.ux-kpi .d{font-size:.76rem;color:var(--muted)}
.ux-h{display:flex;align-items:center;justify-content:space-between;gap:.6rem 1rem;flex-wrap:wrap;margin-bottom:.85rem}
.ux-h .ux-cnt{font-weight:500;color:var(--muted);font-size:.86rem;margin-left:.35rem}
.ux-acts{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
.ux-flt{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
.ux-flt .sp{flex:1}
.ux-flt input#uxQ{flex:99 1 12rem;max-width:20rem;min-width:0;height:38px;min-height:38px;margin:0}
.ux-flt select{width:auto;height:38px;min-height:38px;padding-top:0;padding-bottom:0;font-size:.84rem;margin:0}
.ux-chip{display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .6rem;border:1px solid var(--accent);border-radius:999px;background:var(--accent-light);color:var(--accent-text);font-size:.8rem;font-weight:600}
.ux .ux-chip button{all:unset;cursor:pointer;line-height:1;opacity:.8}
.ux-seg{display:inline-flex;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:var(--bg2)}
.ux .ux-seg button,.ux-dr .ux-seg button{padding:.45rem .7rem;font-size:.82rem;color:var(--muted);border:0;border-left:1px solid var(--line);background:transparent;border-radius:0;min-height:0;height:auto;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem}
.ux .ux-seg button:first-child,.ux-dr .ux-seg button:first-child{border-left:0}
.ux .ux-seg button:hover,.ux-dr .ux-seg button:hover{background:var(--hover);filter:none;color:var(--text)}
.ux .ux-seg button:active,.ux-dr .ux-seg button:active{transform:none}
.ux .ux-seg button.on,.ux-dr .ux-seg button.on{background:var(--accent-light);color:var(--accent-text);font-weight:600}
.ux-seg svg{width:15px;height:15px}
.ux-wrap{margin-top:.85rem;border:1px solid var(--line);border-radius:12px;overflow:clip}
.ux-tbl{width:100%;border-collapse:separate;border-spacing:0;font-size:.86rem;min-width:0}
.ux-tbl thead th{position:sticky;top:64px;z-index:5;background:var(--bg2);font-size:.71rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);font-weight:600;text-align:left;padding:0 .7rem;height:40px;white-space:nowrap;box-shadow:inset 0 -1px 0 var(--line);border:0}
.ux-tbl thead th.srt{cursor:pointer;user-select:none}
.ux-tbl thead th.srt:hover{color:var(--accent-text)}
.ux-tbl thead th .sar{font-size:.65rem;margin-left:.25rem}
.ux-tbl thead th.num,.ux-tbl td.num{text-align:right}
.ux-tbl th.c-id,.ux-tbl td.c-id{width:1%;white-space:nowrap}
.ux-tbl td.c-id{color:var(--muted);font-variant-numeric:tabular-nums}
.ux-tbl td{padding:.55rem .7rem;height:46px;box-shadow:inset 0 -1px 0 var(--line);border:0;vertical-align:middle;background:transparent}
.ux-tbl tbody tr:last-child td{box-shadow:none}
.ux-tbl tbody tr{cursor:pointer}
.ux-tbl tbody tr:hover td{background:var(--hover2)}
.ux-tbl.compact td{padding-top:.3rem;padding-bottom:.3rem;height:34px}
.ux-tbl.compact .u-sub{display:none}
.ux-tbl .acts{width:1%;white-space:nowrap;text-align:right;padding-right:.45rem}
.ux-tbl .acts .ux-ib.q{opacity:0}
.ux-tbl tr:hover .acts .ux-ib.q,.ux-tbl tr:focus-within .acts .ux-ib.q{opacity:1}
.ux-cbx{appearance:none;-webkit-appearance:none;width:16px;height:16px;margin:0;border:1.5px solid var(--muted);border-radius:4px;background:transparent;cursor:pointer;position:relative;vertical-align:middle;display:inline-block;padding:0;min-height:0}
.ux-cbx:checked{background:var(--accent);border-color:var(--accent)}
.ux-cbx:checked::after{content:"";position:absolute;left:4px;top:1px;width:4px;height:8px;border:solid var(--on-accent);border-width:0 2px 2px 0;transform:rotate(45deg)}
.u-nm{color:var(--text-strong);font-weight:600;display:flex;align-items:center;gap:.4rem;min-width:0}
.u-nm span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.u-sub{display:block;color:var(--muted);font-size:.76rem;margin-top:.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:16rem}
.ux-pill{display:inline-flex;align-items:center;gap:.3rem;padding:.1rem .5rem;border-radius:999px;font-size:.74rem;font-weight:600;white-space:nowrap;font-variant-numeric:tabular-nums;line-height:1.5}
.ux-pill i{width:6px;height:6px;border-radius:50%;background:currentColor;flex:none}
.st-ok{background:var(--c-ok-bg);color:var(--c-ok-fg)}
.st-warn{background:var(--c-warn-bg);color:var(--c-warn-fg)}
.st-bad{background:var(--c-bad-bg);color:var(--c-bad-fg)}
.st-info{background:var(--c-info-bg);color:var(--c-info-fg)}
.st-vio{background:var(--c-violet-bg);color:var(--c-violet-fg)}
.st-mut{background:var(--hover);color:var(--muted)}
.ux-tag{display:inline-flex;font-size:.66rem;font-weight:700;padding:.05rem .4rem;border-radius:5px;letter-spacing:.03em;background:var(--hover);color:var(--muted);border:1px solid var(--line);flex:none}
.ux-tr{min-width:8rem}
.ux-tr .t{display:flex;justify-content:space-between;gap:.5rem;font-size:.8rem;font-variant-numeric:tabular-nums;white-space:nowrap}
.ux-tr .t b{color:var(--text-strong);font-weight:600}
.ux-tr .t span{color:var(--muted)}
.ux-bar{height:4px;border-radius:999px;background:var(--hover);overflow:hidden;margin-top:.3rem}
.ux-bar i{display:block;height:100%;background:var(--accent);border-radius:999px}
.ux-bar.lv-w i{background:var(--c-warn-fg)}
.ux-bar.lv-b i{background:var(--c-bad-fg)}
.ux-bar.lv-i i{background:var(--muted);opacity:.45}
.ux-bw{display:flex;align-items:center;gap:.4rem;margin-top:.3rem}
.ux-bw .ux-bar{flex:1;min-width:0;margin-top:0}
.ux-tdy{flex:none;width:3.7rem;margin:-4px 0;text-align:right;font-style:normal;font-size:.7rem;line-height:12px;color:var(--c-ok-fg);white-space:nowrap;font-variant-numeric:tabular-nums}
.ux-dt{white-space:nowrap;font-variant-numeric:tabular-nums}
.ux-dt .r{display:block;font-size:.76rem;color:var(--muted)}
.ux-dt .r.lv-w{color:var(--c-warn-fg)}
.ux-dt .r.lv-b{color:var(--c-bad-fg)}
.ux-sqs{display:flex;gap:.25rem;flex-wrap:wrap;max-width:10rem}
.ux-sq{display:inline-block;max-width:8rem;overflow:hidden;text-overflow:ellipsis;font-size:.72rem;padding:.08rem .45rem;border-radius:999px;background:var(--bg2);border:1px solid var(--line);color:var(--text);white-space:nowrap}
.ux-sq.gr{background:var(--c-violet-bg);color:var(--c-violet-fg);border-color:transparent}
.ux-on{display:inline-flex;align-items:center;gap:.4rem;white-space:nowrap;font-size:.82rem;color:var(--muted)}
.ux-on i{width:7px;height:7px;border-radius:50%;background:var(--line);flex:none}
.ux-on.live{color:var(--text)}
.ux-on.live i{background:var(--c-ok-fg);box-shadow:0 0 0 3px var(--c-ok-bg)}
.ux-onw{display:flex;flex-direction:column;align-items:flex-start;gap:.15rem;min-width:0}
.ux-nd{display:block;max-width:14rem;padding-left:calc(7px + .4rem);font-size:.74rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ux-tbl.compact .ux-onw{flex-direction:row;align-items:center;gap:.45rem}
.ux-tbl.compact .ux-nd{padding-left:0}
.ux-tbl.compact .ux-nd::before{content:'· '}
.ux-sgp{margin:0 0 .2rem;font-size:.82rem;line-height:1.45;max-width:72rem}
.ux-sgg{display:grid;grid-template-columns:1fr 1fr;gap:.55rem;margin-top:.7rem}
.ux-sgg .set-row{margin:0}
@media(max-width:1000px){.ux-sgg{grid-template-columns:1fr}}
.ux-sgf .set-row{padding:.55rem .8rem}
.ux-sgf .set-row>input[type=number]{width:84px}
.ux-sgf .set-row>select{flex:0 0 auto;width:auto;min-width:7.5rem}
.ux-dk.ux-dk5{grid-template-columns:repeat(5,minmax(0,1fr))}
.ux-dr .ux-dk.ux-dk5>div{padding:.6rem .62rem}
.ux-dr .ux-dk.ux-dk5 .v{font-size:1rem}
.ux-dk>.bad{border-color:var(--c-bad-fg)}
.ux-dk>.bad .v{color:var(--c-bad-fg)}
.ux-dk>.warn{border-color:var(--c-warn-fg)}
.ux-dk>.warn .v{color:var(--c-warn-fg)}
.ux-sl{display:flex;flex-wrap:wrap;gap:.3rem 1.4rem;margin:.7rem 0 .2rem;font-size:.8rem;color:var(--muted)}
.ux-sl b{color:var(--text);font-weight:600;margin-right:.35rem}
@media(max-width:900px){.ux-dk.ux-dk5{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:520px){.ux-dk.ux-dk5{grid-template-columns:repeat(2,minmax(0,1fr))}.ux-dk.ux-dk5>:last-child:nth-child(odd){grid-column:1/-1}}
.ux-dv{font-variant-numeric:tabular-nums;white-space:nowrap}
.ux-dv.full{color:var(--c-warn-fg);font-weight:600}
.ux-pgr{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-top:.75rem;flex-wrap:wrap;font-size:.82rem;color:var(--muted);min-height:36px}
.ux-pgr .nav{display:flex;gap:.35rem;align-items:center}
.ux-pgr select{width:auto;height:32px;min-height:32px;padding-top:0;padding-bottom:0;font-size:.82rem;margin:0 0 0 .35rem}
.ux-empty{padding:2.2rem 1rem;text-align:center;color:var(--muted)}
.ux-menu{position:fixed;z-index:98;min-width:15rem;background:var(--card);border:1px solid var(--line);border-radius:10px;box-shadow:var(--shadow);padding:.3rem;display:none}
.ux-menu.open{display:block}
.ux-menu button{all:unset;box-sizing:border-box;width:100%;display:flex;align-items:center;gap:.6rem;padding:.48rem .65rem;border-radius:7px;font-size:.85rem;color:var(--text);cursor:pointer}
.ux-menu button:hover,.ux-menu button:focus-visible{background:var(--hover);color:var(--text-strong)}
.ux-menu button svg{width:16px;height:16px;color:var(--muted);flex:none}
.ux-menu button.bad,.ux-menu button.bad svg{color:var(--c-bad-fg)}
.ux-menu button .kb{margin-left:auto;font-size:.72rem;color:var(--muted)}
.ux-menu hr{border:0;border-top:1px solid var(--line);margin:.3rem .2rem}
.ux-menu .ux-mt{padding:.4rem .65rem .25rem;font-size:.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;font-weight:600}
.ux-menu label.ux-colr{display:flex;align-items:center;gap:.6rem;padding:.48rem .65rem;border-radius:7px;font-size:.85rem;font-weight:500;color:var(--text);cursor:pointer;margin:0}
.ux-menu label.ux-colr:hover{background:var(--hover);color:var(--text-strong)}
.ux-menu label.ux-colr input{width:auto;margin:0;accent-color:var(--accent)}
@media(min-width:1101px){.ux-tbl.hide-id .c-id,.ux-tbl.hide-st .c-st,.ux-tbl.hide-tr .c-tr,.ux-tbl.hide-ex .c-ex,.ux-tbl.hide-sq .c-sq,.ux-tbl.hide-on .c-on{display:none}}
html{scrollbar-gutter:stable}
.ux-ov{position:fixed;inset:0;z-index:95;background:rgba(2,6,23,.45);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);opacity:0;pointer-events:none;transition:opacity .16s}
.ux-ov.open{opacity:1;pointer-events:auto}
.ux-dr{position:absolute;top:0;right:0;bottom:0;width:min(100vw,max(760px,46vw));background:var(--card);border-left:1px solid var(--line);box-shadow:var(--shadow);display:flex;flex-direction:column;transform:translateX(24px);transition:transform .18s ease-out;border-radius:var(--radius) 0 0 var(--radius)}
.ux-ov.open .ux-dr{transform:none}
.ux-dh{padding:1rem 1.2rem .8rem;border-bottom:1px solid var(--line);display:flex;flex-direction:column;gap:.7rem}
.ux-dh .r1{display:flex;align-items:flex-start;gap:.8rem}
.ux-av{width:42px;height:42px;border-radius:12px;background:var(--accent-light);color:var(--accent-text);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex:none;text-transform:uppercase}
.ux-dh .nm{font-size:1.15rem;font-weight:700;color:var(--text-strong);display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.ux-dh .id{font-size:.78rem;color:var(--muted);margin-top:.15rem;display:flex;gap:.6rem;flex-wrap:wrap;align-items:center}
.ux-dh .id code{font-size:.76rem;cursor:copy;padding:.05rem .35rem}
.ux-dh .nmw{min-width:0;flex:1}
.ux-dh .r1>.x{margin-left:auto}
.ux-ha{display:flex;align-items:center;gap:.15rem;flex:none;margin-left:auto}
.ux-ha .sep{width:1px;height:18px;background:var(--line);margin:0 .25rem}
.ux-ib.bad{color:var(--c-bad-fg)}
.ux-ib.bad:hover{background:var(--c-bad-bg);border-color:transparent;color:var(--c-bad-fg)}
.ux-ib.ok{color:var(--c-ok-fg)}
.ux-ib:disabled,.ux-ib[aria-disabled="true"]{opacity:.4;cursor:not-allowed}
.ux-ib:disabled:hover,.ux-ib[aria-disabled="true"]:hover{background:none;border-color:transparent;color:var(--muted)}
.ux-qa{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center}
.ux-qa .ux-ib{width:28px;height:28px}
.ux-qc{box-sizing:border-box;display:inline-flex;align-items:center;gap:.38rem;max-width:100%;padding:.3rem .72rem .3rem .55rem;border-radius:999px;border:1px solid var(--line);background:var(--bg2);color:var(--text);font:inherit;font-size:.8rem;font-weight:600;line-height:1.25;white-space:nowrap;min-height:0;cursor:pointer}
.ux-qc,.ux-qc:hover,.ux-qc:active{filter:none;transform:none}
.ux-qc svg{width:14px;height:14px;flex:none;color:var(--accent-text)}
.ux-qc>span{overflow:hidden;text-overflow:ellipsis}
.ux-qc:focus-visible{border-color:var(--accent);background:var(--accent-light);color:var(--text-strong);outline:0}
@media(hover:hover){.ux-qc:hover{border-color:var(--accent);background:var(--accent-light);color:var(--text-strong)}}
.ux-qc[aria-disabled="true"],.ux-qc[aria-disabled="true"]:hover{opacity:.45;cursor:not-allowed;border-color:var(--line);background:var(--bg2);color:var(--text)}
.ux-qc[aria-disabled="true"] svg{color:var(--muted)}
.ux-qc.pv{cursor:default;pointer-events:none}
.ux-dk>.pvw{border-color:var(--accent);background:var(--accent-light)}
.ux-dk>.pvw .d{color:var(--accent-text);font-weight:600}
.ux-tabs{display:flex;gap:.2rem;padding:0 1.2rem;border-bottom:1px solid var(--line)}
.ux-dr .ux-tabs button{all:unset;cursor:pointer;padding:.65rem .75rem;font-size:.86rem;font-weight:600;color:var(--muted);border-bottom:2px solid transparent;margin-bottom:-1px;display:inline-flex;gap:.4rem;align-items:center}
.ux-dr .ux-tabs button:hover{color:var(--text-strong)}
.ux-dr .ux-tabs button.on{color:var(--accent-text);border-bottom-color:var(--accent)}
.ux-dr .ux-tabs button:disabled{opacity:.45;cursor:not-allowed}
.ux-tabs .n{font-size:.7rem;background:var(--hover);color:var(--muted);border-radius:999px;padding:.02rem .4rem;font-weight:700}
.ux-db{flex:1;overflow:auto;scrollbar-gutter:stable;padding:1rem 1.2rem 1.4rem}
.ux-df{border-top:1px solid var(--line);padding:.75rem 1.2rem;display:flex;align-items:center;gap:.6rem;background:var(--card);border-radius:0 0 0 var(--radius)}
.ux-df .sp{flex:1}
.ux-df .chg{font-size:.82rem;color:var(--muted)}
.ux-df .chg b{color:var(--text-strong)}
.ux-dk{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.6rem}
.ux-dk>div{border:1px solid var(--line);background:var(--bg2);border-radius:12px;padding:.65rem .8rem;min-width:0}
.ux-dk .k{font-size:.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.ux-dk>.go{cursor:pointer;transition:border-color .15s,background .15s}
.ux-dk>.go .k{display:flex;align-items:center;justify-content:space-between;gap:.4rem}
.ux-dk>.go .k svg{color:var(--muted);transition:color .15s,transform .15s}
.ux-dk>.go:hover,.ux-dk>.go:focus-visible{border-color:var(--accent);background:var(--hover);outline:0}
.ux-dk>.go:hover .k svg,.ux-dk>.go:focus-visible .k svg{color:var(--accent-text);transform:translateX(2px)}
.ux-dk .v{font-size:1.08rem;font-weight:700;color:var(--text-strong);font-variant-numeric:tabular-nums;margin-top:.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ux-dk .d{font-size:.74rem;color:var(--muted);margin-top:.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ux-sect{font-size:.72rem;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);font-weight:700;margin:1.2rem 0 .55rem;display:flex;align-items:center;gap:.6rem}
.ux-sect:first-child{margin-top:0}
.ux-sect .sp{flex:1;height:1px;background:var(--line)}
.ux-sect .ux-sl{all:unset;cursor:pointer;display:inline-flex;gap:.3rem;align-items:center;font-size:.76rem;text-transform:none;letter-spacing:0;color:var(--muted);font-weight:600;padding:.15rem .45rem;border-radius:6px}
.ux-sect .ux-sl svg{width:13px;height:13px}
.ux-sect .ux-sl:hover{color:var(--accent-text);background:var(--hover)}
.ux-sect .ux-sl:focus-visible{outline:2px solid var(--accent);outline-offset:1px}
.ux-sect .ux-sl:disabled{opacity:.45;cursor:not-allowed;background:none;color:var(--muted)}
.ux-pc{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.9rem 1.4rem;padding:.15rem 0 .1rem}
.ux-pc>.c{min-width:0}
.ux-pc>.c.w{grid-column:1/-1}
.ux-pc .k{font-size:.78rem;color:var(--muted);margin-bottom:.12rem}
.ux-pc .v{font-size:.88rem;color:var(--text-strong);display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;min-width:0;overflow-wrap:anywhere;min-height:1.35rem}
.ux-pc .v .m{color:var(--muted)}
.ux-pc .v code{font-size:.8rem;padding:.05rem .35rem}
.ux-cpb{width:22px;height:22px;padding:0!important;border:0;background:none;color:var(--muted);border-radius:6px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;min-height:0;flex:none}
.ux-cpb,.ux-cpb:hover,.ux-cpb:active{filter:none;transform:none}
.ux-cpb:hover{background:var(--hover);color:var(--text-strong)}
.ux-cpb svg{width:13px;height:13px}
.ux-ml{border:1px solid var(--line);border-radius:12px;overflow:hidden}
.ux-ml>.r{display:flex;align-items:center;gap:.75rem;padding:.6rem .8rem;border-top:1px solid var(--line);min-height:56px}
.ux-ml>.r:first-child{border-top:0}
.ux-ml .i{width:32px;height:32px;border-radius:9px;background:var(--bg2);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;color:var(--muted);flex:none}
.ux-ml .i svg{width:16px;height:16px}
.ux-ml .i.tn-ok{background:var(--c-ok-bg);color:var(--c-ok-fg);border-color:transparent}
.ux-ml .i.tn-bad{background:var(--c-bad-bg);color:var(--c-bad-fg);border-color:transparent}
.ux-ml .i.tn-vio{background:var(--c-violet-bg);color:var(--c-violet-fg);border-color:transparent}
.ux-ml .i.tn-warn{background:var(--c-warn-bg);color:var(--c-warn-fg);border-color:transparent}
.ux-ml .t{flex:1;min-width:0}
.ux-ml .t>.k{font-size:.74rem;color:var(--muted)}
.ux-ml .t>.v{font-size:.88rem;color:var(--text-strong);font-weight:600;display:flex;gap:.35rem;align-items:center;flex-wrap:wrap;min-width:0;overflow-wrap:anywhere;margin-top:.05rem}
.ux-ml .t>.v .m{color:var(--muted);font-weight:400}
.ux-ml .t>.v code{font-size:.78rem;padding:.05rem .35rem;font-weight:400}
.ux-ml .t>.s{font-size:.78rem;color:var(--muted);margin-top:.05rem;overflow-wrap:anywhere}
.ux-ml .tc-bad{color:var(--c-bad-fg)}
.ux-ml .tc-vio{color:var(--c-violet-fg)}
.ux-ml .tc-warn{color:var(--c-warn-fg)}
.ux-ml .a{flex:none;display:flex;align-items:center}
.ux-lk{display:inline-flex;align-items:center;gap:.2rem;font-size:.8rem;color:var(--muted);text-decoration:none;padding:.3rem .45rem;border-radius:7px;font-weight:600;white-space:nowrap}
.ux-lk svg{width:13px;height:13px}
.ux-lk:hover{color:var(--accent-text);background:var(--hover);text-decoration:none}
.ux-gb{border:1px solid var(--c-violet-fg);background:var(--c-violet-bg);border-radius:12px;padding:.8rem .9rem;margin-bottom:1rem}
.ux-gb .h{display:flex;gap:.6rem;align-items:center;color:var(--text-strong);font-weight:700;font-size:.92rem}
.ux-gb .h svg{width:18px;height:18px;color:var(--c-violet-fg);flex:none}
.ux-gb p{margin:.35rem 0 0;font-size:.84rem;color:var(--text)}
.ux-gb .acts{display:flex;gap:.5rem;margin-top:.65rem;flex-wrap:wrap;align-items:center}
.ux-gb.ux-fcb{border-color:var(--c-info-fg);background:var(--c-info-bg)}
.ux-gb.ux-fcb .h svg{color:var(--c-info-fg)}
.ux-gb.ux-fcb.bad{border-color:var(--c-bad-fg);background:var(--c-bad-bg)}
.ux-gb.ux-fcb.bad .h svg{color:var(--c-bad-fg)}
.ux-fcw{display:flex;gap:.5rem;align-items:flex-start;margin-top:.85rem;padding-top:.8rem;border-top:1px dashed var(--line)}
.ux-fcw .ux-opt{flex:1}
.ux-fcw .qh{margin-left:.4rem}
.ux-fcw .d b{color:var(--text-strong)}
.ux-rt{display:grid;grid-template-columns:max-content minmax(0,max-content) max-content minmax(0,1fr);gap:.3rem .6rem;font-size:.82rem;margin-top:.6rem;align-items:center}
.ux-rt .k{color:var(--muted)}
.ux-rt .a{color:var(--muted);text-decoration:line-through;text-decoration-color:var(--muted)}
.ux-rt .b{color:var(--text-strong);font-weight:600}
.ux-rt .ar{color:var(--c-violet-fg)}
.ux-fs{border:1px solid var(--line);border-radius:12px;padding:.85rem .95rem;margin-bottom:.8rem}
.ux-fs>.t{font-weight:700;color:var(--text-strong);font-size:.9rem;margin-bottom:.7rem;display:flex;align-items:center;gap:.5rem}
.ux-fs>.t svg{width:16px;height:16px;color:var(--muted)}
.ux-fs>.t .sp{flex:1}
.ux-fs .hint2{font-size:.78rem;color:var(--muted);margin-top:.3rem}
.ux-g2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}
.ux-f{display:flex;flex-direction:column;gap:.3rem;min-width:0}
.ux-f>label{font-size:.8rem;color:var(--muted);font-weight:600;display:flex;align-items:center;gap:.4rem;margin:0}
.ux-dr input[type=text],.ux-dr input[type=number],.ux-dr input[type=email],.ux-dr input[type=datetime-local],.ux-dr select,.ux-dr textarea{width:100%;margin:0;height:38px;min-height:38px;font-size:.88rem}
.ux-dr textarea{height:auto;min-height:64px;resize:vertical}
.ux-dr input.mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.82rem}
.ux-dr input.chg,.ux-dr select.chg,.ux-dr textarea.chg{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent) inset}
.ux-dr input.err{border-color:var(--red);box-shadow:0 0 0 1px var(--red) inset}
.ux-err{font-size:.78rem;color:var(--c-bad-fg)}
.ux-err:empty{display:none}
.ux-pre{display:flex;gap:.35rem;flex-wrap:wrap;margin-top:.45rem}
.ux-dr .ux-pre button{all:unset;cursor:pointer;font-size:.76rem;font-weight:600;padding:.22rem .55rem;border-radius:999px;border:1px solid var(--line);background:var(--bg2);color:var(--text)}
@media(pointer:coarse){.ux-dr .ux-pre button{padding:.45rem .7rem}}
.ux-dr .ux-pre button:hover{border-color:var(--accent);color:var(--accent-text)}
.ux-will{font-size:.8rem;color:var(--muted);margin-top:.35rem}
.ux-will b{color:var(--text-strong)}
.ux-inl{display:flex;gap:.45rem;align-items:center}
.ux-inl>input{flex:1}
.ux-inl>select{width:auto;flex:none}
.ux-was{font-size:.68rem;font-weight:700;padding:.04rem .4rem;border-radius:999px;background:var(--c-violet-bg);color:var(--c-violet-fg);text-transform:none;letter-spacing:0}
.ux-sqg{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:.45rem}
.ux-dr .ux-sqi{display:flex;align-items:center;gap:.55rem;border:1px solid var(--line);padding:.5rem .65rem;border-radius:9px;background:var(--bg2);cursor:pointer;margin:0;font-size:.85rem;color:var(--text);min-width:0}
.ux-sqi.on{border-color:var(--accent);background:var(--accent-light)}
.ux-sqi .nm{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600;color:var(--text-strong)}
.ux-sqi .c{font-size:.72rem;color:var(--muted)}
.ux-sqi.gr .nm::after{content:"грейс";margin-left:.35rem;font-size:.64rem;font-weight:700;padding:.02rem .35rem;border-radius:999px;background:var(--c-violet-bg);color:var(--c-violet-fg);vertical-align:1px}
.ux-sw{display:flex;align-items:center;justify-content:space-between;gap:1rem;font-size:.86rem}
.ux-sw .d{font-size:.78rem;color:var(--muted);margin-top:.1rem}
.ux-opt{display:flex;gap:.6rem;align-items:flex-start;font-size:.86rem;cursor:pointer;margin:0}
.ux-opt .ux-cbx{margin-top:.15rem;flex:none}
.ux-opt b{color:var(--text-strong)}
.ux-opt .d{display:block;font-size:.78rem;color:var(--muted);margin-top:.1rem;font-weight:400}
.ux-dev{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.7rem .8rem;border:1px solid var(--line);border-radius:12px;background:var(--bg2);margin-bottom:.55rem}
.ux-dev .l{display:flex;gap:.75rem;align-items:center;min-width:0}
.ux-dev .os{width:34px;height:34px;border-radius:9px;background:var(--card);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;color:var(--muted);flex:none}
.ux-dev .os svg{width:17px;height:17px}
.ux-dev .m1{color:var(--text-strong);font-weight:600;font-size:.9rem;display:flex;gap:.4rem;align-items:center}
.ux-dev .m2{color:var(--muted);font-size:.78rem}
.ux-dev .m3{color:var(--muted);font-size:.74rem;font-family:ui-monospace,monospace;overflow-wrap:anywhere}
.ux-dev .a{display:flex;gap:.4rem;flex:none}
.ux-tl{display:flex;flex-direction:column}
.ux-tl>div{display:grid;grid-template-columns:7.5rem 1.6rem minmax(0,1fr);gap:.2rem .5rem;padding:.5rem 0;border-top:1px solid var(--line);font-size:.84rem;align-items:start}
.ux-tl>div:first-child{border-top:0}
.ux-tl .tm{color:var(--muted);font-variant-numeric:tabular-nums;font-size:.8rem;padding-top:.1rem}
.ux-tl .ic{width:22px;height:22px;border-radius:6px;display:flex;align-items:center;justify-content:center}
.ux-tl .ic svg{width:13px;height:13px}
.ux-tl .tx b{color:var(--text-strong);font-weight:600}
.ux-tl .tx .s{display:block;color:var(--muted);font-size:.78rem}
.ux-ok{display:flex;flex-direction:column;align-items:center;text-align:center;gap:.7rem;padding:1.5rem .5rem}
.ux-ok .ic{width:52px;height:52px;border-radius:14px;background:var(--c-ok-bg);color:var(--c-ok-fg);display:flex;align-items:center;justify-content:center}
.ux-ok .ic svg{width:26px;height:26px}
.ux-ok h3{margin:0;color:var(--text-strong);font-size:1.1rem}
.ux-ok .lnk{font-family:ui-monospace,monospace;font-size:.82rem;background:var(--bg2);border:1px solid var(--line);border-radius:8px;padding:.5rem .7rem;max-width:100%;overflow-wrap:anywhere;cursor:copy}
.ux-qr{display:flex;flex-direction:column;align-items:center;gap:.8rem}
.ux-qr .box{background:var(--qr-bg);padding:12px;border-radius:12px;line-height:0}
.ux-qr .box svg{width:240px;height:240px;display:block}
.ux-qr code{font-size:.78rem;overflow-wrap:anywhere;text-align:center}
@media(max-width:1600px){.ux-tbl .c-sq{display:none}}
@media(max-width:1760px){.ux-kpis{grid-template-columns:repeat(12,minmax(0,1fr))}.ux .ux-kpi{grid-column:span 3}.ux .ux-kpi:nth-child(n+5){grid-column:span 4}}
@media(max-width:1280px){.ux-tbl .c-on{display:none}}
@media(min-width:1101px) and (max-width:1180px){.ux-tr{min-width:6.5rem}.ux-tr .t{flex-direction:column;gap:0}.u-sub{max-width:11rem}}
@media(max-width:900px){.ux-dk{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:1100px){
.ux-wrap{border:0;overflow:visible}
.ux-tbl,.ux-tbl tbody{display:block}
.ux-tbl thead{display:none}
.ux-tbl tbody tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.35rem .6rem;border:1px solid var(--line);border-radius:12px;background:var(--bg2);padding:.75rem .8rem;margin-bottom:.6rem;align-items:center}
.ux-tbl tbody tr:hover td{background:transparent}
.ux-tbl td{display:block;padding:0;height:auto;box-shadow:none}
.ux-tbl td.c-nm{grid-row:1;grid-column:1}
.ux-tbl td.c-id{display:none}
#uxColsSeg{display:none}
.ux-tbl td.acts{grid-row:1;grid-column:2;width:auto}
.ux-tbl td.c-st,.ux-tbl td.c-tr,.ux-tbl td.c-ex,.ux-tbl td.c-dv,.ux-tbl td.c-on,.ux-tbl td.c-sq{grid-column:1/3;display:flex;justify-content:space-between;align-items:center;gap:1rem}
.ux-tbl td.c-on,.ux-tbl td.c-sq{display:flex}
.ux-tbl td.c-on .ux-onw{align-items:flex-end}
.ux-tbl td.c-on .ux-nd{padding-left:0;max-width:12rem;text-align:right}
.ux-tbl td[data-l]::before{content:attr(data-l);color:var(--muted);font-size:.78rem}
.ux-tbl .acts .ux-ib.q{opacity:1}
.ux-tr{min-width:0;width:60%}
}
@media(max-width:820px){
.ux-flt input#uxQ{flex:1 1 100%;max-width:none}
.ux-g2{grid-template-columns:minmax(0,1fr)}
.ux-rt{grid-template-columns:auto minmax(0,1fr)}
.ux-rt .ar{display:none}
.ux-dr{border-radius:0}
}
@media(max-width:520px){.ux-dk{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}}

.ux-dr input[type=email],.ux-dr input[type=datetime-local]{padding:.6rem .7rem;background:var(--bg2);border:1px solid var(--line);color:var(--text);font-family:inherit;border-radius:var(--radius);transition:border-color .16s,box-shadow .16s}
.ux-dr input[type=email]:focus,.ux-dr input[type=datetime-local]:focus{border-color:var(--accent);box-shadow:var(--focus);outline:none}
html[data-theme=dark] .ux-dr input[type=datetime-local],html[data-theme=black] .ux-dr input[type=datetime-local]{color-scheme:dark}
.ux-sqs{flex-wrap:nowrap}
.ux input[type=radio]{accent-color:var(--accent)}

.modal.ux-cf{max-width:540px;overflow:hidden}
.ux-cfh{display:flex;gap:.8rem;align-items:center;padding:1rem 1.15rem;border-bottom:1px solid var(--line)}
.ux-cfh .modal-x{margin-left:auto;align-self:flex-start}
.ux-cfi{width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;flex:none}
.ux-cfi svg{width:20px;height:20px}
.tn-acc{background:var(--accent-light);color:var(--accent-text)}
.tn-bad{background:var(--c-bad-bg);color:var(--c-bad-fg)}
.tn-vio{background:var(--c-violet-bg);color:var(--c-violet-fg)}
.tn-warn{background:var(--c-warn-bg);color:var(--c-warn-fg)}
.tn-info{background:var(--c-info-bg);color:var(--c-info-fg)}
.tn-ok{background:var(--c-ok-bg);color:var(--c-ok-fg)}
.ux-cfh .t{font-weight:700;color:var(--text-strong);font-size:1rem;line-height:1.3}
.ux-cfh .s{font-size:.8rem;color:var(--muted);margin-top:.1rem;display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}
.ux-cfh .s b{color:var(--text);font-weight:600}
.ux-cfb{padding:.35rem 1.15rem 1rem;overflow:auto}
.ux-cfb:empty{display:none}
.ux-cfr{display:grid;grid-template-columns:30px minmax(6.5rem,max-content) minmax(0,1fr);gap:.7rem;align-items:center;padding:.5rem 0;border-top:1px solid var(--line)}
.ux-cfr:first-child{border-top:0}
.ux-cfr .i{width:30px;height:30px;border-radius:8px;background:var(--bg2);border:1px solid var(--line);color:var(--muted);display:flex;align-items:center;justify-content:center}
.ux-cfr .i svg{width:15px;height:15px}
.ux-cfr .l{font-size:.82rem;color:var(--muted)}
.ux-cfr .v{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;min-width:0;font-size:.87rem;justify-content:flex-end;text-align:right}
.ux-cfr .o{color:var(--muted);text-decoration:line-through;text-decoration-color:var(--muted)}
.ux-cfr .o.ch{text-decoration:none;opacity:.55;display:inline-flex;gap:.25rem;flex-wrap:wrap}
.ux-cfr .ar{color:var(--muted);display:inline-flex}
.ux-cfr .ar svg{width:14px;height:14px}
.ux-cfr .n{color:var(--text-strong);font-weight:600;display:inline-flex;gap:.25rem;flex-wrap:wrap;justify-content:flex-end}
.ux-cfr .n .ux-sq{border-color:var(--accent);background:var(--accent-light);color:var(--accent-text)}
.ux-cfm{font-size:.8rem;color:var(--muted);padding:.3rem 0 0 2.6rem}
.ux-cfn{display:flex;gap:.65rem;align-items:center;padding:.6rem .75rem;border-radius:10px;margin-top:.55rem;font-size:.84rem}
.ux-cfn:first-child{margin-top:.65rem}
.ux-cfn svg{width:17px;height:17px;flex:none}
.ux-cfn b{font-weight:700}
.ux-cfn span{color:var(--text);opacity:.85}
.ux-cff{display:flex;align-items:center;gap:.6rem;padding:.8rem 1.15rem;border-top:1px solid var(--line);background:var(--bg2)}
.ux-cff .sp{flex:1}
.ux-cff .h{font-size:.76rem;color:var(--muted);display:flex;gap:.35rem;align-items:center;min-width:0;overflow-wrap:anywhere}
.ux-cff .h svg{width:14px;height:14px;flex:none}
.ux-cff .btn{white-space:nowrap}
@media(max-width:560px){.ux-cfr{grid-template-columns:30px minmax(0,1fr)}.ux-cfr .v{grid-column:2;justify-content:flex-start;text-align:left}.ux-cff{flex-wrap:wrap}.ux-cff .h{flex:1 1 100%}}
.ux-menu .mo{display:none}
@media(max-width:600px){.ux-menu button.mo{display:flex}.ux-menu hr.mo{display:block}}
.modal.ux-cf.ux-qk{max-width:780px}
.ux-qkl{display:flex;flex-direction:column;gap:.55rem;padding-top:.65rem}
.ux-qkr{border:1px solid var(--line);border-radius:11px;padding:.6rem .7rem .7rem;background:var(--bg2)}
.ux-qkr.err{border-color:var(--c-bad-fg)}
.ux-qkr .l1{display:flex;gap:.45rem;align-items:center}
.ux-qkr .mv{display:flex;flex-direction:column}
.ux-qkr .mv .ux-ib{width:22px;height:16px;border-radius:5px}
.ux-qkr .mv .ux-ib svg{width:13px;height:13px}
.ux-qkr .l1 .nmi{flex:1;width:auto;min-width:0;height:32px;min-height:32px;margin:0;padding:0 .6rem;font-size:.88rem;font-weight:600;background:var(--card)}
.ux-qkr .l2{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.5rem;margin-top:.55rem}
.ux-qkr .lb{font-size:.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;display:flex;gap:.3rem;align-items:center;margin-bottom:.25rem}
.ux-qkr .lb svg{width:12px;height:12px}
.ux-qkr .fi{display:flex;align-items:center;border:1px solid var(--line);border-radius:9px;background:var(--card);height:32px;overflow:hidden;margin:0}
.ux-qkr .fi:focus-within{border-color:var(--accent)}
.ux-qkr .fi .pre{padding-left:.55rem;color:var(--muted);font-weight:700;font-size:.86rem}
.ux-qkr .fi input[type=number]{flex:1;width:auto;min-width:0;height:100%;min-height:0;margin:0;padding:0 .35rem;border:0;border-radius:0;background:none;box-shadow:none;font-size:.86rem;font-variant-numeric:tabular-nums;color:var(--text-strong);-moz-appearance:textfield;appearance:textfield}
.ux-qkr .fi input[type=number]:focus{box-shadow:none;border:0}
.ux-qkr .fi input::-webkit-outer-spin-button,.ux-qkr .fi input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.ux-qkr .fi .u{padding:0 .55rem;color:var(--muted);font-size:.78rem;border-left:1px solid var(--line);height:100%;display:flex;align-items:center}
.ux-qkr .fi .us{display:flex;height:100%}
.ux-qkr .fi .us button{all:unset;padding:0 .5rem;font-size:.76rem;height:100%;display:flex;align-items:center;cursor:pointer;color:var(--muted);border-left:1px solid var(--line)}
.ux-qkr .fi .us button:focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
.ux-qkr .fi .us button.on{background:var(--accent-light);color:var(--accent-text);font-weight:600}
.ux-qkr label.fi.sw{justify-content:space-between;padding:0 .55rem;cursor:pointer;font-size:.82rem;color:var(--muted);font-weight:500}
.ux-qkr .er{font-size:.78rem;color:var(--c-bad-fg);margin-top:.45rem;display:none;gap:.35rem;align-items:center}
.ux-qkr .er svg{width:14px;height:14px}
.ux-qkr.err .er{display:flex}
.ux-qk .ux-qkadd{width:100%;margin-top:.6rem;display:flex;justify-content:center;align-items:center;gap:.4rem;padding:.5rem;border:1px dashed var(--line);border-radius:11px;background:none;color:var(--muted);font-size:.84rem;font-weight:600;cursor:pointer;min-height:0}
.ux-qk .ux-qkadd:hover{border-color:var(--accent);color:var(--accent-text);background:var(--hover);filter:none}
.ux-qk .ux-qkadd:disabled{opacity:.45;cursor:not-allowed;border-color:var(--line);color:var(--muted);background:none}
.ux-qk .ux-qkadd svg{width:15px;height:15px}
.ux-qke{font-size:.82rem;color:var(--muted);margin-top:.6rem}
@media(max-width:760px){.ux-qkr .l2{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:440px){.ux-qkr .l1 .ux-qc{display:none}.ux-qk .ux-cff .sp{display:none}.ux-qk .ux-cff .btn{flex:1;justify-content:center}.ux-qk .ux-cff [data-qk=def]{flex:1 1 100%}}
.ux-an{display:inline-flex;align-items:center;gap:.4rem}
.ux-an .n{font-size:.7rem;background:var(--c-bad-bg);color:var(--c-bad-fg);border-radius:999px;padding:.02rem .4rem;font-weight:700}
.ux-an.on{border-color:var(--c-bad-fg);background:var(--c-bad-bg);color:var(--c-bad-fg)}
.ux-an .pd{font-size:.72rem;font-weight:600;color:var(--muted)}
.ux-an.on .pd{color:inherit;opacity:.8}
.ux-an .cv{margin-left:-.1rem;opacity:.7}
.ux-sb.h{background:transparent;box-shadow:inset 0 0 0 1.5px currentColor;opacity:.7}
.ux-menu .ux-anr .dim{color:var(--muted);font-weight:500}
.ux-menu .ux-anr .ck{visibility:hidden}
.ux-menu .ux-anr.on .ck{visibility:visible;color:var(--accent)}
.ux-menu .ux-anh{padding:.35rem .65rem .25rem;font-size:.72rem;line-height:1.4;color:var(--muted);max-width:17rem}
@media(max-width:600px){.ux-menu .ux-anh{max-width:none;font-size:.8rem}}
.ux-sb{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:5px;font-size:.62rem;font-weight:800;flex:none;cursor:help}
.ux-sb.b{background:var(--c-bad-bg);color:var(--c-bad-fg)}
.ux-sb.w{background:var(--c-warn-bg);color:var(--c-warn-fg)}
.ux-anb{margin-top:.7rem}
.an-empty{border:1px dashed var(--line);border-radius:12px;padding:1rem;display:flex;gap:.9rem;align-items:center;background:var(--bg2)}
.an-empty .ic{width:38px;height:38px;border-radius:10px;background:var(--c-warn-bg);color:var(--c-warn-fg);display:grid;place-items:center;flex:none}
.an-empty .t{font-weight:600;color:var(--text-strong);font-size:.92rem}
.an-empty .d{font-size:.8rem;color:var(--muted);margin-top:.15rem;line-height:1.4}
.an-empty .act{margin-left:auto;display:flex;gap:.5rem;flex-wrap:wrap;justify-content:flex-end}
.an-g{border:1px solid var(--line);border-left:4px solid var(--c-bad-fg);border-radius:12px;background:var(--bg2);overflow:hidden}
.an-g.w{border-left-color:var(--c-warn-fg)}
.an-g+.an-g{margin-top:0}
.an-gh{display:flex;align-items:center;gap:.6rem;padding:.55rem .8rem;border-bottom:1px solid var(--line);flex-wrap:wrap}
.an-gh .nm{font-weight:700;color:var(--text-strong);font-size:.9rem;margin-right:auto;background:none;border:0;padding:.1rem .3rem;border-radius:6px;min-width:6rem;max-width:16rem;height:auto}
.an-gh .hint{font-size:.76rem;color:var(--muted)}
.an-gh .nm:focus{outline:1px solid var(--accent);background:var(--bg)}
.an-seg{display:inline-flex;border:1px solid var(--line);border-radius:8px;overflow:hidden;height:28px}
.an-seg button,.an-seg button:hover{background:none;border:0;color:var(--muted);padding:0 .65rem;font:inherit;font-size:.76rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem;min-height:0;filter:none;transform:none;box-shadow:none}
.an-seg button.on{background:var(--hover);color:var(--text-strong)}
.an-seg .dot{width:9px;height:9px;border-radius:50%;background:var(--c-bad-fg);flex:none}
.an-seg .dot.w{background:var(--c-warn-fg)}
.an-ib,.an-ib:hover,.an-ib:active{background:none;border:0;padding:0;filter:none;transform:none;box-shadow:none;min-height:0}
.an-ib{cursor:pointer;width:28px;height:28px;display:grid;place-items:center;border-radius:7px;color:var(--muted);flex:none}
.an-ib:hover{background:var(--hover);color:var(--text-strong)}
.an-ib.del:hover{color:var(--c-bad-fg)}
.an-c{display:grid;grid-template-columns:minmax(11rem,16rem) max-content minmax(9rem,11rem) 72px 28px;justify-content:start;gap:.45rem;align-items:center;padding:.5rem .8rem}
.an-c+.an-c{border-top:1px dashed var(--line)}
.an-c select,.an-c input{width:100%;min-width:0;margin:0;height:32px}
.an-c .op{font-size:.82rem;color:var(--muted);white-space:nowrap}
.an-c .num{text-align:center}
.an-add{padding:.45rem .8rem .6rem}
.an-add button,.an-add button:hover{background:none;border:0;padding:.2rem .3rem;filter:none;transform:none;box-shadow:none;min-height:0;cursor:pointer;color:var(--accent-text);font-size:.82rem;font-weight:600;display:inline-flex;align-items:center;gap:.35rem;border-radius:6px}
.an-add button:hover{background:var(--hover)}
.an-read{font-size:.8rem;color:var(--muted);padding:.5rem .8rem;border-top:1px solid var(--line);line-height:1.45}
.an-read b{color:var(--text);font-weight:600}
.an-or{display:flex;align-items:center;gap:.7rem;margin:.75rem 0 .5rem;color:var(--muted);font-size:.74rem;font-weight:800;letter-spacing:.08em}
.an-or::before,.an-or::after{content:"";flex:1;border-top:1px solid var(--line)}
.an-or span{border:1px solid var(--line);border-radius:999px;padding:.1rem .6rem;background:var(--card)}
.an-foot{display:flex;gap:.5rem;margin-top:.8rem;flex-wrap:wrap}
.an-foot .btn,.an-empty .btn{display:inline-flex;align-items:center;gap:.4rem}
.an-ev{border:1px solid var(--line);border-left:4px solid var(--c-bad-fg);border-radius:12px;background:var(--bg2);padding:.7rem .9rem;margin-top:.6rem}
.an-ev.w{border-left-color:var(--c-warn-fg)}
.an-ev.closed{opacity:.72}
.an-evh{display:flex;align-items:baseline;gap:.6rem;flex-wrap:wrap}
.an-evh .g{font-weight:700;color:var(--text-strong);font-size:.9rem}
.an-evh .t{font-size:.8rem;color:var(--muted);font-variant-numeric:tabular-nums}
.an-evh .st{margin-left:auto;font-size:.7rem;font-weight:700;padding:.1rem .5rem;border-radius:6px;background:var(--hover);color:var(--muted)}
.an-evh .st.open{background:var(--c-bad-bg);color:var(--c-bad-fg)}
.an-ev.w .an-evh .st.open{background:var(--c-warn-bg);color:var(--c-warn-fg)}
.an-why{font-size:.84rem;color:var(--text);margin-top:.35rem}
.an-why b{font-weight:700;color:var(--text-strong)}
.an-ips{display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.5rem}
.an-ip{display:inline-flex;align-items:center;gap:.35rem;border:1px solid var(--line);border-radius:999px;padding:.12rem .55rem .12rem .4rem;font-size:.76rem;background:var(--card);font-variant-numeric:tabular-nums;max-width:100%}
.an-ip .ip{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--text-strong)}
.an-ip .as{color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:11rem}
.an-ip .nd{color:var(--muted);border-left:1px solid var(--line);padding-left:.4rem;white-space:nowrap}
.an-pg{border:1px solid var(--line);border-radius:10px;background:var(--card);margin-top:.5rem;overflow:hidden}
.an-ph{display:flex;align-items:center;gap:.5rem;padding:.45rem .7rem;font-size:.84rem;font-weight:600;color:var(--text-strong);border-bottom:1px solid var(--line)}
.an-ph .nm{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.an-ph .nm .as{color:var(--muted);font-weight:500}
.an-ph .c{color:var(--muted);font-weight:500;font-size:.76rem;white-space:nowrap}
.an-rt{font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);font-weight:700;padding:.4rem .7rem .1rem}
.an-r{display:grid;grid-template-columns:minmax(9rem,13rem) minmax(0,1fr) 8.5rem;gap:.25rem .8rem;align-items:center;padding:.35rem .7rem;font-size:.8rem}
.an-rt+.an-r,.an-ph+.an-r{border-top:0}
.an-r+.an-r{border-top:1px dashed var(--line)}
.an-r .ip{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--text-strong);overflow-wrap:anywhere}
.an-r .nd{color:var(--muted);min-width:0;overflow-wrap:anywhere}
.an-r .rq{justify-self:end;display:inline-flex;align-items:center;gap:.3rem;font-size:.72rem;font-weight:600;padding:.1rem .45rem;border-radius:6px;background:var(--c-ok-bg);color:var(--c-ok-fg);white-space:nowrap;cursor:help}
.an-r .rq svg{width:12px;height:12px}
.an-sub{font-size:.76rem;color:var(--muted);margin-top:.3rem}
.an-sub b{color:var(--text);font-weight:600}
@media(max-width:600px){.an-r{grid-template-columns:minmax(0,1fr) auto}.an-r .nd{grid-column:1/3;grid-row:2}}
@media(max-width:640px){
 .an-empty{flex-wrap:wrap}.an-empty .act{margin-left:0;width:100%;flex-direction:column}.an-empty .act>*{width:100%;justify-content:center;box-sizing:border-box;white-space:nowrap}
 .an-c{grid-template-columns:minmax(0,1fr) 72px 28px;grid-template-areas:"m m d" "o o o" "k n n";row-gap:.4rem}
 .an-c .m{grid-area:m}.an-c .del{grid-area:d}.an-c .op{grid-area:o;font-size:.78rem}.an-c .k{grid-area:k}.an-c .num{grid-area:n;width:100%}
 .an-gh .nm{width:100%;max-width:none;margin-right:0}
}
.ux-live{border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-bottom:.5rem}
.ux-live>div{display:grid;grid-template-columns:minmax(9rem,1.7fr) minmax(0,1fr) minmax(0,1.5fr) auto;gap:.5rem .8rem;align-items:center;padding:.55rem .8rem;border-top:1px solid var(--line);font-size:.84rem}
.ux-live>div:first-child{border-top:0}
.ux-live .nd{font-weight:600;color:var(--text-strong);display:flex;gap:.4rem;align-items:center;min-width:0}
.ux-live .nd span{min-width:0;overflow-wrap:anywhere}
.ux-live .ip{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ux-live .ip{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.82rem;color:var(--text-strong)}
.ux-live .pv{color:var(--muted);font-size:.8rem;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ux-live .pv b{color:var(--text);font-weight:600}
.ux-fl{font-family:'Twemoji Country Flags',sans-serif;font-size:1.05em;line-height:1;flex:none}
.ux-cc{display:inline-flex;font-size:.62rem;font-weight:700;letter-spacing:.04em;padding:.05rem .32rem;border-radius:4px;background:var(--hover);color:var(--muted);border:1px solid var(--line);flex:none;font-family:ui-monospace,monospace}
.ux-sg{border:1px solid var(--line);border-radius:12px;margin-bottom:.55rem;background:var(--bg2)}
.ux-sg>summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:.6rem;padding:.65rem .85rem;font-size:.88rem;color:var(--text-strong);font-weight:600}
.ux-sg>summary::-webkit-details-marker{display:none}
.ux-sg>summary .ch{color:var(--muted);transition:transform .15s;flex:none}
.ux-sg[open]>summary .ch{transform:rotate(90deg)}
.ux-sg>summary .sp{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ux-sg>summary .st{color:var(--muted);font-weight:500;font-size:.78rem;white-space:nowrap;font-variant-numeric:tabular-nums}
.ux-sg .rg{padding:0 .85rem .25rem 1.4rem}
.ux-sg .rt{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted);font-weight:700;margin:.45rem 0 .25rem}
.ux-sr{display:grid;grid-template-columns:minmax(8rem,1fr) minmax(0,1.6fr) auto;gap:.3rem .8rem;align-items:center;padding:.4rem 0;border-top:1px solid var(--line);font-size:.82rem}
.ux-sr .ip{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--text-strong);font-size:.8rem;overflow-wrap:anywhere}
.ux-sr .nd{color:var(--muted);min-width:0;overflow-wrap:anywhere}
.ux-sr .tm{color:var(--muted);font-variant-numeric:tabular-nums;white-space:nowrap;text-align:right;font-size:.78rem}
.ux-sr .tm b{color:var(--text);font-weight:600}
.ux-act{display:block;font-size:.74rem;color:var(--muted);font-weight:400;cursor:help;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ux-sr.live .ip::before{content:"";display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--c-ok-fg);box-shadow:0 0 0 2px var(--c-ok-bg);margin-right:.4rem;vertical-align:1px}
@media(max-width:600px){.ux-live>div{grid-template-columns:minmax(0,1fr) auto}.ux-live .pv{grid-column:1/3}.ux-live .wb{grid-column:1/3;justify-self:start}.ux-sr{grid-template-columns:minmax(0,1fr) auto}.ux-sr .nd{grid-column:1/3}}
.ux-sect.ux-wr{flex-wrap:wrap}
.ux-ctl{display:inline-flex;gap:.6rem;align-items:center;margin-left:auto}
.ux-ctl .ux-seg{text-transform:none;letter-spacing:0;font-weight:500}
.ux-ctl button{white-space:nowrap}
.ux-ch{display:flex;align-items:flex-end;gap:2px;height:140px;margin-top:.9rem;border-bottom:1px solid var(--line)}
.ux-ch.d90{gap:1px}
.ux-ch>i{flex:1 1 0;min-width:0;display:flex;flex-direction:column-reverse;border-radius:3px 3px 0 0;overflow:hidden}
.ux-ch>i.z{min-height:2px;background:var(--line)}
.ux-ch b,.ux-cs b{display:block;flex:none;transition:opacity .12s}
.ux-ch>i:hover b{filter:brightness(1.15)}
.ux-ch.hl b,.ux-cs.hl b{opacity:.18}
.ux-ch.hl b.on,.ux-cs.hl b.on{opacity:1}
.ux-chx{display:flex;justify-content:space-between;font-size:.72rem;color:var(--muted);margin-top:.3rem;font-variant-numeric:tabular-nums}
.ux-cs{display:flex;gap:2px;height:12px;margin:.9rem 0 .3rem;border-radius:999px;overflow:hidden}
.ux-cs b{min-width:3px;cursor:default}
.ux-ut{border:1px solid var(--line);border-radius:12px;overflow:hidden}
.ux-ut>div{display:grid;grid-template-columns:12px minmax(8rem,1.5fr) minmax(0,1fr) 5.2rem 5.4rem;gap:.4rem .7rem;align-items:center;padding:0 .7rem;min-height:40px;border-top:1px solid var(--line);font-size:.84rem;cursor:pointer}
.ux-ut>div.hd{min-height:32px;background:var(--bg2);border-top:0;cursor:default;font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);font-weight:600;white-space:nowrap}
.ux-ut>div.ft{background:var(--bg2);cursor:default;color:var(--muted);font-size:.8rem}
.ux-ut>div.ft .tv{color:var(--text-strong)}
.ux-ut>div:hover:not(.hd):not(.ft),.ux-ut>div.on{background:var(--hover)}
.ux-ut>div.on .nd{color:var(--accent-text)}
.ux-ut .r{text-align:right}
.ux-ut .sw{width:12px;height:12px;border-radius:4px;flex:none}
.ux-ut .nd{font-weight:600;color:var(--text-strong);display:flex;gap:.4rem;align-items:center;min-width:0}
.ux-ut .nd>span:last-child{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ux-ut .oth .sw{background:var(--ch8);opacity:.6}
.ux-ut .oth .nd{color:var(--muted);font-weight:500}
.ux-ut .sh{display:flex;align-items:center;gap:.5rem;min-width:0}
.ux-ut .sh .ux-bar{flex:1;margin:0;height:6px}
.ux-ut .pc{color:var(--muted);font-size:.78rem;width:2.6rem;text-align:right;font-variant-numeric:tabular-nums;flex:none}
.ux-ut .tv{text-align:right;font-variant-numeric:tabular-nums;color:var(--text-strong);font-weight:600;white-space:nowrap}
.ux-ut .d2{text-align:right;font-variant-numeric:tabular-nums;color:var(--muted);white-space:nowrap;font-size:.8rem}
.ux-ut .d2 i{font-style:normal;display:none}
/* Трафик: группа «Сегодня» — текущие сутки панели */
.ux-sect .ux-tdr{font-size:.74rem;text-transform:none;letter-spacing:0;font-weight:500;color:var(--muted);font-variant-numeric:tabular-nums}
.ux-td{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,16rem),1fr));gap:.6rem}
.ux-td>div{border:1px solid var(--line);background:var(--bg2);border-radius:12px;padding:.75rem .9rem;min-width:0}
.ux-td .k{font-size:.7rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.ux-td .big{font-size:1.6rem;font-weight:700;color:var(--text-strong);font-variant-numeric:tabular-nums;line-height:1.15;margin-top:.15rem;white-space:nowrap}
.ux-td .cmp{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;font-size:.8rem;color:var(--muted);margin-top:.35rem}
.ux-td .cmp .ux-pill{font-size:.7rem;white-space:normal;line-height:1.3;border-radius:8px;max-width:100%}
.ux-td .tm{margin-top:.7rem;font-size:.74rem;color:var(--muted);display:flex;flex-wrap:wrap;justify-content:space-between;gap:.1rem .8rem;font-variant-numeric:tabular-nums}
.ux-td .tm span{white-space:nowrap}
.ux-td .tm+.ux-bar{height:5px}
.ux-td .lim{margin-top:.55rem;font-size:.78rem;color:var(--muted)}
.ux-td .lim b{color:var(--text-strong);font-weight:600}
.ux-td .ux-cs{margin:.55rem 0 .5rem}
.ux-tdl>div{display:grid;grid-template-columns:10px minmax(0,1fr) auto 2.6rem;gap:.55rem;align-items:center;font-size:.82rem;padding:.22rem 0}
.ux-tdl .sw{width:10px;height:10px;border-radius:3px}
.ux-tdl .nd{display:flex;gap:.35rem;align-items:center;min-width:0;color:var(--text-strong);font-weight:600}
.ux-tdl .nd>span:last-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ux-tdl .tv{font-variant-numeric:tabular-nums;color:var(--text-strong);font-weight:600;text-align:right;white-space:nowrap}
.ux-tdl .pc{font-variant-numeric:tabular-nums;color:var(--muted);font-size:.76rem;text-align:right}
.ux-tdl>div[data-n]{cursor:pointer;border-radius:6px;margin:0 -.35rem;padding:.22rem .35rem}
.ux-tdl>div[data-n]:hover,.ux-tdl>div.on{background:var(--hover)}
.ux-tdl>div.on .nd{color:var(--accent-text)}
.ux-tdl .oth .nd{color:var(--muted);font-weight:500}
@media(max-width:600px){.ux-ut>div{grid-template-columns:12px minmax(0,1fr) auto;gap:.2rem .6rem;padding:.5rem .6rem;min-height:0}.ux-ut>div.hd{display:none}.ux-ut .sw{grid-column:1;grid-row:1}.ux-ut .nd{grid-column:2;grid-row:1}.ux-ut .tv{grid-column:3;grid-row:1}.ux-ut .sh{grid-column:2;grid-row:2}.ux-ut .d2{grid-column:3;grid-row:2;font-size:.74rem}.ux-ut .d2 i{display:inline;margin-right:.25rem}.ux-ut>div.ft .sh{display:none}}
.ux-tbl thead th:first-child{border-top-left-radius:12px}
.ux-tbl thead th:last-child{border-top-right-radius:12px}
.ux-load{color:var(--muted);font-size:.86rem;padding:1rem 0}
.ux-warn{background:var(--c-bad-bg);color:var(--c-bad-fg);border-radius:10px;padding:.6rem .8rem;font-size:.85rem;margin-bottom:.8rem}
.ux-dr .ux-tag{font-size:.7rem}
.ux-dv{white-space:nowrap}
@media(max-width:820px){
.ux-dh{padding:calc(.8rem + env(safe-area-inset-top)) max(1rem,env(safe-area-inset-right)) .7rem max(1rem,env(safe-area-inset-left));gap:.6rem}
.ux-tabs{padding:0 max(.6rem,env(safe-area-inset-right)) 0 max(.6rem,env(safe-area-inset-left));overflow-x:auto;scrollbar-width:none}
.ux-tabs::-webkit-scrollbar{display:none}
.ux-dr .ux-tabs button{flex:none;padding:.7rem .7rem}
.ux-db{padding:1rem max(1rem,env(safe-area-inset-right)) calc(1.4rem + env(safe-area-inset-bottom)) max(1rem,env(safe-area-inset-left));overscroll-behavior:contain}
.ux-df{padding:.65rem max(1rem,env(safe-area-inset-right)) calc(.65rem + env(safe-area-inset-bottom)) max(1rem,env(safe-area-inset-left));border-radius:0;flex-wrap:wrap}
.ux-dr{height:100vh;height:100dvh;bottom:auto}
}
@media(max-width:600px){
.ux-kpis{grid-template-columns:repeat(3,minmax(0,1fr));gap:.45rem}
.ux .ux-kpi{padding:.5rem .6rem;border-radius:10px}
.ux .ux-kpi:nth-child(n){grid-column:auto}
.ux .ux-kpi:first-child{grid-column:1/-1}
.ux-kpi .k{font-size:.62rem;letter-spacing:.02em;line-height:1.25;align-items:flex-start}
.ux-kpi .k i{margin-top:.25em}
.ux-kpi .v{font-size:1.2rem;margin-top:auto}
.ux-kpi .d{display:none}
.ux-kpi:first-child .d{display:block}
.ux-tbl tbody tr{grid-template-columns:minmax(0,1fr) auto;gap:.3rem .6rem;padding:.65rem .75rem}
.ux-tbl td[data-l]::before{content:none}
.ux-tbl td.c-st{grid-row:2;grid-column:1;justify-content:flex-start}
.ux-tbl td.c-ex{grid-row:2;grid-column:2;justify-content:flex-end;text-align:right}
.ux-tbl td.c-ex .ux-dt{font-size:.8rem}
.ux-tbl td.c-tr{grid-row:3;grid-column:1/3}
.ux-tbl td.c-tr .ux-tr{width:100%}
.ux-tbl td.c-sq{grid-row:4;grid-column:1;justify-content:flex-start;min-width:0;overflow:hidden}
.ux-tbl td.c-on{grid-row:4;grid-column:2;justify-content:flex-end}
.ux-tbl td.c-on .ux-on{font-size:.76rem}
.ux-tbl.compact td.c-sq,.ux-tbl.compact td.c-on,.ux-tbl.compact td.c-tr{display:none}
.ux-tbl .acts{display:flex;justify-content:flex-end;gap:.15rem}
.ux-tbl .acts .ux-ib{width:38px;height:38px;flex:0 0 auto}
.u-sub{max-width:100%}
.ux-dh .r1{gap:.65rem}
.ux-av{width:36px;height:36px;border-radius:10px;font-size:.9rem}
.ux-dh .nm{font-size:1.02rem;gap:.35rem}
.ux-ha{margin:-.3rem -.4rem 0 auto}
.ux-dh .r1>.x{width:40px;height:40px;margin:-.3rem -.4rem 0 auto}
.ux-ha .ux-hm,.ux-ha .sep{display:none}
.ux-ha .ux-ib{width:40px;height:40px}
.ux-qa{gap:.35rem}
.ux-qc{padding:.42rem .7rem .42rem .55rem;font-size:.78rem}
.ux-qa .ux-ib{width:34px;height:34px}
.ux-pc{grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem 1rem}
.ux-ml>.r{padding:.55rem .7rem;gap:.6rem}
.ux-ml .a .wb{min-height:34px}
.ux-menu{left:0!important;right:0;top:auto!important;bottom:0;min-width:0;width:100%;max-height:80vh;max-height:80dvh;overflow-y:auto;border-radius:16px 16px 0 0;border-bottom:0;padding:.5rem .5rem calc(.5rem + env(safe-area-inset-bottom));box-shadow:0 0 0 100vmax rgba(2,6,23,.45);animation:sheetIn .18s ease-out;overscroll-behavior:contain}
.ux-menu button{min-height:46px;padding:.55rem .8rem;font-size:.95rem;gap:.8rem}
.ux-menu label.ux-colr{min-height:46px;padding:.55rem .8rem;font-size:.95rem;gap:.8rem}
.ux-menu button svg{width:18px;height:18px}
.ux-cbx{width:20px;height:20px}
.ux-cbx:checked::after{left:6px;top:2px;width:5px;height:10px}
}
.ux-eng{display:inline-flex;align-items:center;font-size:.74rem;font-weight:700;line-height:1;padding:.28rem .5rem;border-radius:var(--radius);white-space:nowrap;flex:none;cursor:help}
.ux-eng.go{background:var(--accent-light);color:var(--accent-text)}
.coll-head .ux-eng{margin-left:.35rem}
.ux-eng.php{background:var(--hover);color:var(--muted)}
.ux-eng.wn{background:var(--c-warn-bg);color:var(--c-warn-fg)}
.ux-gol{font-size:.8rem;margin:.6rem 0 0}
.ux-sxh{display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap;margin:1.3rem 0 .1rem;padding-top:1.1rem;border-top:1px solid var(--line)}
.ux-sxh h3{margin:0;font-size:.95rem;color:var(--text-strong);display:inline-flex;align-items:center;gap:.5rem}
.ux-sxh .seg{margin:0}
.ux-sxh .seg button,.ux-plf button{background:transparent;color:var(--muted);border:0;border-radius:0;padding:.42rem .8rem;font-size:.82rem;font-weight:600;min-height:34px;display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;flex:none}
.ux-sxh .seg button.on,.ux-plf button.on{background:var(--accent-light);color:var(--accent-text)}
.ux-psm{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:.6rem;margin-top:.7rem}
@media(max-width:900px){.ux-psm{grid-template-columns:minmax(0,1fr)}}
.ux-psc{border:1px solid var(--line);background:var(--bg2);border-radius:12px;padding:.75rem .85rem}
.ux-psc .hd{display:flex;align-items:center;flex-wrap:wrap;gap:.3rem .5rem;margin-bottom:.55rem;font-size:.86rem;font-weight:700;color:var(--text-strong)}
.ux-psc .hd .n{font-size:.78rem;color:var(--muted);font-weight:500}
.ux-psg{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.5rem}
@media(max-width:520px){.ux-psg{grid-template-columns:repeat(2,minmax(0,1fr))}}
.ux-psg>div{min-width:0}
.ux-psg .k{font-size:.68rem;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.ux-psg .v{font-size:1.15rem;font-weight:700;color:var(--text-strong);font-variant-numeric:tabular-nums;margin-top:.1rem}
.ux-psg .v.ok{color:var(--c-ok-fg)}
.ux-psg .v.w{color:var(--c-warn-fg)}
.ux-psg .d{font-size:.72rem;color:var(--muted)}
.ux-psc .em{font-size:.8rem;color:var(--muted)}
.ux-psf{font-size:.8rem;color:var(--muted);margin:.6rem 0 0;line-height:1.45}
.ux-psf b{color:var(--text);font-weight:600}
.ux-psf .wn{color:var(--c-warn-fg)}
.ux-plb{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-top:.9rem}
.ux-plb .ux-plf{display:inline-flex;border:1px solid var(--line);border-radius:.5rem;overflow:hidden;max-width:100%;overflow-x:auto;scrollbar-width:none}
.ux-plf button .c{font-size:.7rem;opacity:.75;font-variant-numeric:tabular-nums}
.ux-plb .sp{flex:1}
.ux-plt{width:100%;margin-top:.7rem}
.ux-plt td{font-variant-numeric:tabular-nums;vertical-align:top}
.ux-plt td.e{color:var(--muted);font-size:.8rem}
.ux-plt td.e b{color:var(--c-bad-fg);font-weight:600}
.ux-plt .nd.part{color:var(--c-warn-fg);font-weight:600}
.ux-plt .nd.zero{color:var(--c-bad-fg);font-weight:600}
.ux-rtry{display:inline-flex;align-items:center;margin-left:.35rem;font-size:.7rem;font-weight:700;padding:.1rem .4rem;border-radius:6px;background:var(--c-info-bg);color:var(--c-info-fg);white-space:nowrap;cursor:help;vertical-align:middle}
.ux-plt .ux-eng,.ux-psc .ux-eng{cursor:default}
@media(min-width:901px){.ux-plt tr.fb>td{background:color-mix(in srgb,var(--c-warn-bg) 55%,transparent)}}
@media(max-width:900px){table.ux-plt>tbody>tr.fb{border-color:color-mix(in srgb,var(--c-warn-fg) 50%,var(--line))}}
.ux-plft{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap;margin-top:.7rem;font-size:.8rem;color:var(--muted)}
.hv-imm{font-size:.74rem;font-weight:500;color:var(--muted);text-transform:none;letter-spacing:0}
.hv-note{font-size:.8rem;color:var(--muted);margin:-.15rem 0 .7rem;line-height:1.45}
.hv-list{border:1px solid var(--line);border-radius:12px;overflow:hidden;background:var(--card)}
.hv-h{min-width:0}
.hv-h .n{font-weight:600;color:var(--text-strong);font-size:.88rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.hv-h .m{display:flex;gap:.3rem;flex-wrap:wrap;margin-top:.2rem}
.hv-mt{font-size:.68rem;font-weight:600;padding:.02rem .4rem;border-radius:5px;background:var(--bg2);border:1px solid var(--line);color:var(--muted);letter-spacing:.02em}
.hv-v{display:flex;flex-direction:column;gap:.2rem;min-width:0}
.hv-v .k{font-size:.74rem;color:var(--muted)}
.hv-v .ln{display:flex;align-items:center;gap:.45rem}
.hv-ar{color:var(--muted);display:inline-flex}
.hv-ar svg{width:14px;height:14px}
.hv-sel,#uxDr select.hv-sel{flex:0 0 auto;width:auto;height:30px;min-height:0;padding:0 1.9rem 0 .55rem;font-size:.82rem;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;border-radius:8px;width:auto;min-width:7.5rem}
.hv-till{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem;font-size:.78rem;color:var(--text);padding:.28rem .55rem;border:1px dashed var(--line);border-radius:8px;white-space:nowrap}
.hv-till svg{width:14px;height:14px;color:var(--muted)}
.hv-till:hover{border-color:var(--accent);color:var(--text-strong)}
.hv-till,.hv-till:hover,.hv-till:active{background:none;filter:none;transform:none}
.hv-till.none{color:var(--muted)}
.hv-st{display:flex;align-items:center;gap:.4rem;font-size:.78rem;margin-top:.5rem;color:var(--muted)}
.hv-st svg{width:14px;height:14px;flex:none}
.hv-st.ok{color:var(--c-ok-fg)}
.hv-st.wait{color:var(--c-warn-fg)}
.hv-st.bad{color:var(--c-bad-fg)}
.hv-st .d{color:var(--muted)}
.hv-add{margin-top:.7rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
.hv-empty{display:flex;gap:.8rem;align-items:center;padding:.85rem .9rem;border:1px dashed var(--line);border-radius:12px;color:var(--muted);font-size:.84rem}
.hv-empty .ic{width:34px;height:34px;border-radius:10px;background:var(--bg2);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;flex:none}
.hv-empty .ic svg{width:17px;height:17px}
.hv-empty b{color:var(--text-strong);font-weight:600;display:block;font-size:.86rem}
.hv-pk{margin-top:.7rem;border:1px solid var(--accent);border-radius:12px;background:var(--bg2);overflow:hidden}
.hv-pk .ph{display:flex;align-items:center;gap:.5rem;padding:.6rem .8rem;border-bottom:1px solid var(--line);font-weight:600;color:var(--text-strong);font-size:.86rem}
.hv-pk .ph .sp{flex:1}
.hv-pk .ph .s{font-size:.74rem;color:var(--muted);font-weight:400}
.hv-hl{display:flex;flex-direction:column}
.hv-hi{display:grid;grid-template-columns:20px minmax(0,1fr) auto;gap:.6rem;align-items:center;padding:.55rem .8rem;border-top:1px solid var(--line);cursor:pointer;background:var(--card)}
.hv-hi:first-child{border-top:0}
.hv-hi:hover{background:var(--hover2)}
.hv-hi.on{background:var(--accent-light)}
.hv-hi.dis{cursor:not-allowed;background:var(--card)}
.hv-hi.dis .hv-h{opacity:.55}
.hv-hi .cv{width:20px;height:20px;display:inline-flex;align-items:center;justify-content:center;color:var(--muted)}
.hv-hi .cv svg{width:15px;height:15px;transition:transform .15s ease}
.hv-hi.on .cv{color:var(--accent-text)}
.hv-hi.on .cv svg{transform:rotate(90deg)}
.hv-hi.dis .cv{opacity:.35}
.hv-hx{border-top:1px solid var(--line);box-shadow:inset 3px 0 0 var(--accent)}
.hv-hx>.hv-pf:first-child{border-top:0}
.hv-b .hv-pk.in{margin:.15rem .8rem .8rem}
.hv-bh .hv-lk.on{background:var(--accent-light)}
@media(prefers-reduced-motion:reduce){.hv-hi .cv svg{transition:none}}
.hv-hi .cur{font-size:.76rem;color:var(--muted);white-space:nowrap;text-align:right}
.hv-hi .cur b{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:var(--text);font-weight:600}
.hv-hi .why{font-size:.74rem;color:var(--muted);white-space:nowrap}
.hv-pf{padding:.75rem .8rem;border-top:1px solid var(--line);background:var(--card)}
.hv-pf .lb{font-size:.78rem;color:var(--muted);margin-bottom:.4rem;display:flex;gap:.4rem;align-items:center}
.hv-pf .lb b{color:var(--text-strong);font-weight:600}
.hv-fp{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.35rem}
.hv-fp button{all:unset;box-sizing:border-box;cursor:pointer;text-align:center;padding:.4rem .3rem;border:1px solid var(--line);border-radius:8px;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.8rem;color:var(--text);background:var(--bg2);position:relative}
.hv-fp button:hover{border-color:var(--accent)}
.hv-fp button.on{background:var(--accent-light);border-color:var(--accent);color:var(--accent-text);font-weight:700}
.hv-fp button.pn{color:var(--muted);cursor:not-allowed;border-style:dashed}
.hv-fp button.pn:hover{border-color:var(--line)}
.hv-fp button .pd{position:absolute;top:3px;right:4px;width:6px;height:6px;border-radius:50%;background:var(--muted)}
.hv-tl{display:flex;gap:.35rem;flex-wrap:wrap;align-items:center}
.hv-tl .ux-pre{margin:0}
.hv-tl input[type=date],.hv-pop input[type=date]{height:32px;min-height:0;padding:0 .55rem;font-size:.82rem;width:auto;border-radius:8px;background:var(--bg2);border:1px solid var(--line);color:var(--text);font-family:inherit;color-scheme:dark}
html[data-theme="light"] .hv-tl input[type=date],html[data-theme="light"] .hv-pop input[type=date]{color-scheme:light}
.hv-pf .row2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:1rem;margin-top:.8rem}
.hv-pa{display:flex;gap:.5rem;justify-content:flex-end;align-items:center;padding:.6rem .8rem;border-top:1px solid var(--line);background:var(--card)}
.hv-pa .s{flex:1;font-size:.78rem;color:var(--muted)}
.hv-rn{margin-left:.4rem;font-weight:400;color:var(--muted);font-size:.74rem}
.hv-pn{padding:.45rem .8rem;font-size:.74rem;color:var(--muted);border-top:1px solid var(--line)}
.hv-msg{padding:1rem .9rem;display:flex;gap:.7rem;align-items:flex-start;font-size:.84rem;color:var(--text);background:var(--card)}
.hv-msg .ic{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;flex:none}
.hv-msg .ic svg{width:16px;height:16px}
.hv-msg .ic.bad{background:var(--c-bad-bg);color:var(--c-bad-fg)}
.hv-msg .ic.info{background:var(--c-info-bg);color:var(--c-info-fg)}
.hv-msg b{display:block;color:var(--text-strong);margin-bottom:.15rem}
.hv-msg .acts{margin-top:.55rem;display:flex;gap:.5rem;flex-wrap:wrap}
.hv-sk{height:44px;border-top:1px solid var(--line);background:linear-gradient(90deg,var(--card) 0,var(--hover2) 50%,var(--card) 100%);background-size:200% 100%;animation:hvsk 1.2s linear infinite}
.hv-sk:first-child{border-top:0}
@keyframes hvsk{from{background-position:100% 0}to{background-position:-100% 0}}
.hv-pop{position:fixed;z-index:400;background:var(--card);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow);padding:.7rem;width:17.5rem}
.hv-pop .t{font-size:.78rem;color:var(--muted);margin-bottom:.45rem}
.hv-pop .ux-pre{margin:0 0 .5rem}
.hv-pop input[type=date]{width:100%}
.hv-pop .a{display:flex;justify-content:flex-end;gap:.4rem;margin-top:.55rem}
@media(max-width:700px){
 .hv-fp{grid-template-columns:repeat(3,minmax(0,1fr))}
 .hv-pf .row2{grid-template-columns:1fr}
 #hvSec>.t{flex-wrap:wrap;row-gap:.1rem}#hvSec>.t .sp{display:none}#hvSec>.t .hv-imm{flex:1 1 100%;padding-left:1.5rem}
 .hv-pk .ph .s{display:none}
 .hv-hi{grid-template-columns:20px minmax(0,1fr)}
 .hv-hi .cur,.hv-hi .why{grid-column:2;text-align:left}
 .hv-b .hv-pk.in{margin:.15rem .55rem .7rem}
 .hv-pa{flex-wrap:wrap}.hv-pa .s{flex:1 1 100%}
}

.ux-pre button.on{background:var(--accent-light);border-color:var(--accent);color:var(--accent-text)}
button.ux-lk.hv-go,button.ux-lk.hv-go:active{background:none;border:0;cursor:pointer;min-height:0;filter:none;transform:none;font-family:inherit}
button.ux-lk.hv-go:hover{background:var(--hover);color:var(--accent-text)}
/* ===== Подмена параметров: несколько параметров на хост ===== */
.hv-b{border-top:1px solid var(--line)}
.hv-b:first-child{border-top:0}
.hv-bh{display:flex;align-items:center;gap:.6rem;padding:.6rem .8rem .35rem}
.hv-bh .hv-h{flex:1}
.hv-bh .hv-lk{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:.3rem;font-size:.78rem;color:var(--accent-text);white-space:nowrap;padding:.2rem .3rem;border-radius:6px}
.hv-bh .hv-lk svg{width:14px;height:14px}
.hv-bh .hv-lk:hover{background:var(--hover)}
.hv-b.off .hv-bh .hv-h{opacity:.55}
.hv-pr{padding:.45rem .8rem .55rem 1.95rem;position:relative}
.hv-pr:before{content:"";position:absolute;left:1.05rem;top:0;bottom:0;border-left:1px dashed var(--line)}
.hv-pr:last-child{padding-bottom:.7rem}
.hv-pr:last-child:before{bottom:calc(100% - 1.15rem)}
.hv-pr .l1{display:grid;grid-template-columns:8.6rem minmax(0,1fr) auto auto;gap:.8rem;align-items:center}
.hv-pk2{display:flex;align-items:center;gap:.4rem;font-size:.8rem;color:var(--text);font-weight:500;white-space:nowrap}
.hv-pk2 svg{width:15px;height:15px;color:var(--muted);flex:none}
.hv-pr .hv-v .ln{flex-wrap:nowrap;min-width:0}
.hv-pk2 .nm{display:flex;flex-direction:column;align-items:flex-start;gap:.2rem}
.hv-pk2{align-self:center}
.hv-pr.off .hv-pk2,.hv-pr.off .hv-v{opacity:.55}
.hv-pr .hv-st{margin-top:.35rem}
.hv-st.na{color:var(--muted)}
.hv-st.na b{color:var(--text);font-weight:600}
.hv-vb{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;max-width:100%;min-width:0;padding:.26rem .5rem;border:1px solid var(--line);border-radius:8px;background:var(--bg2);font-size:.8rem;color:var(--text-strong)}
.hv-vb:hover{border-color:var(--accent)}
.hv-vb b{font-weight:600;white-space:nowrap}
.hv-vb .s{color:var(--muted);font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.74rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}
.hv-vb svg{width:13px;height:13px;color:var(--muted);flex:none}
.hv-was.t{font-family:inherit;font-size:.78rem}
.hv-xo{font-size:.68rem;font-weight:600;padding:.02rem .4rem;border-radius:5px;background:var(--c-info-bg);color:var(--c-info-fg);white-space:nowrap;letter-spacing:.01em}
/* выбор хоста: доступные параметры */
.hv-hi .ps{display:flex;gap:.25rem;flex-wrap:wrap;justify-content:flex-end}
.hv-hi .ps span{font-size:.7rem;padding:.04rem .4rem;border-radius:5px;border:1px solid var(--line);color:var(--text);background:var(--bg2);white-space:nowrap}
.hv-hi .ps span.u{color:var(--muted);text-decoration:line-through;background:none}
/* шаг «что меняем» */
.hv-sw{display:flex;gap:.35rem;flex-wrap:wrap}
.hv-sw button{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .7rem;border:1px solid var(--line);border-radius:9px;font-size:.82rem;color:var(--text);background:var(--bg2)}
.hv-sw button svg{width:15px;height:15px;color:var(--muted)}
.hv-sw button:hover{border-color:var(--accent)}
.hv-sw button.on{background:var(--accent-light);border-color:var(--accent);color:var(--accent-text);font-weight:600}
.hv-sw button.on svg{color:var(--accent-text)}
.hv-sw button.dis{cursor:not-allowed;color:var(--muted);border-style:dashed;background:none}
.hv-sw button .e{font-size:.7rem;color:var(--muted);font-weight:400}
.hv-pf+.hv-pf{border-top:1px dashed var(--line)}
/* пресеты */
.fm-ps{display:flex;flex-wrap:wrap;gap:.35rem}
.fm-ps button{all:unset;box-sizing:border-box;cursor:pointer;padding:.38rem .75rem;border:1px solid var(--line);border-radius:999px;background:var(--bg2);font-size:.82rem;font-weight:600;color:var(--text-strong);white-space:nowrap}
.fm-ps button:hover{border-color:var(--accent)}
.fm-ps button:focus-visible{outline:2px solid var(--accent);outline-offset:1px}
.fm-ps button.on{background:var(--accent-light);border-color:var(--accent);color:var(--accent-text)}
.fm-ps button.own{border-style:dashed}
.fm-ps button.own.on{border-style:solid}
.fm-pd{margin-top:.45rem;font-size:.78rem;color:var(--muted);line-height:1.45}
/* свои значения */
.fm-own{margin-top:.7rem;padding:.7rem .75rem;border:1px solid var(--line);border-radius:10px;background:var(--bg2);display:flex;flex-direction:column;gap:.65rem}
.fm-f{display:grid;grid-template-columns:11rem minmax(0,1fr);gap:.7rem;align-items:center}
.fm-f>.k{font-size:.8rem;color:var(--text)}
.fm-f>.k small{display:block;color:var(--muted);font-size:.72rem;margin-top:.05rem}
.fm-f .w{display:flex;gap:.45rem;align-items:center;flex-wrap:wrap}
.fm-f .ux-pre{margin:0}
.fm-f .ux-pre button[disabled]{opacity:.45;cursor:not-allowed}
.fm-rg{display:inline-flex;align-items:center;gap:.3rem;font-size:.8rem;color:var(--muted)}
.fm-rg input,.fm-pk input,.fm-pk select,.fm-js{height:30px;min-height:0;padding:0 .45rem;font-size:.82rem;border-radius:7px;background:var(--card);border:1px solid var(--line);color:var(--text);font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
.fm-rg input{width:4.4rem;text-align:center}
.fm-rg input.bad,.fm-pk input.bad{border-color:var(--c-bad-fg)}
.fm-h{font-size:.72rem;color:var(--muted)}
.fm-er{font-size:.76rem;color:var(--c-bad-fg);display:flex;gap:.35rem;align-items:center}
.fm-er svg{width:14px;height:14px}
.fm-pks{display:flex;flex-direction:column;gap:.35rem}
.fm-pk{display:grid;grid-template-columns:1.2rem 8.5rem minmax(0,1fr) auto 30px;gap:.4rem;align-items:center}
.fm-pk .no{font-size:.74rem;color:var(--muted);text-align:right;font-variant-numeric:tabular-nums}
.fm-pk select{width:100%;padding-right:1.6rem}
.fm-pk .val{display:flex;gap:.3rem;align-items:center;min-width:0}
.fm-pk .val input.tx{flex:1;min-width:0;width:100%}
.fm-pk .dl{display:inline-flex;align-items:center;gap:.3rem;font-size:.76rem;color:var(--muted);white-space:nowrap}
.fm-pk .ux-ib{width:30px;height:30px}
.fm-js{width:100%;height:auto;min-height:7.5rem;padding:.5rem .55rem;font-size:.76rem;line-height:1.45;resize:vertical;box-sizing:border-box}
.fm-tg{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem;font-size:.78rem;color:var(--accent-text)}
.fm-tg svg{width:14px;height:14px}
/* заметки под формой */
.fm-nts{display:flex;flex-direction:column;gap:.3rem;margin-top:.7rem}
.fm-nt{display:flex;gap:.45rem;align-items:flex-start;font-size:.76rem;color:var(--muted);line-height:1.45}
.fm-nt svg{width:14px;height:14px;flex:none;margin-top:.1rem}
.fm-nt.i svg{color:var(--c-info-fg)}
.fm-nt.w{color:var(--c-warn-fg)}
.fm-nt b{color:var(--text);font-weight:600}
.fm-nt code{font-size:.72rem;padding:0 .25rem;border-radius:4px;background:var(--bg2);border:1px solid var(--line)}
@media(max-width:700px){
 .hv-pr{padding-left:1.6rem}
 .hv-pr:before{left:.85rem}
 .hv-pr .l1{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"k x" "v v" "t t";row-gap:.4rem}
 .hv-pr .l1>.hv-pk2{grid-area:k}.hv-pr .l1>.hv-v{grid-area:v}.hv-pr .l1>.hv-tw{grid-area:t}.hv-pr .l1>.hv-x{grid-area:x}
 .fm-f{grid-template-columns:1fr;gap:.3rem}
 .fm-pk{grid-template-columns:1.1rem minmax(0,1fr) 30px;grid-template-areas:"n t x" ". v v" ". d d"}
 .fm-pk .no{grid-area:n}.fm-pk select{grid-area:t}.fm-pk .val{grid-area:v}.fm-pk .dl{grid-area:d}.fm-pk .ux-ib{grid-area:x}
 .hv-hi .ps{justify-content:flex-start;grid-column:2}
 .hv-bh{flex-wrap:wrap}
}
.hv-pr.ed{background:var(--accent-light)}
.hv-rn{margin-left:auto;font-size:.72rem;color:var(--muted);font-weight:400}
.fm-pk .fm-rg input{width:3.3rem}
.hv-pk .hv-pf .row2{margin-top:0}
#uxDr .fm-rg input,#uxDr .fm-pk input,#uxDr .fm-pk select{height:30px;min-height:0;padding:0 .45rem;font-size:.82rem;border-radius:7px;margin:0}
#uxDr .fm-rg input{width:4.4rem;text-align:center}
#uxDr .fm-pk .fm-rg input{width:3.3rem}
#uxDr .fm-pk select{width:100%;padding-right:1.6rem}
#uxDr .fm-pk .val input.tx{flex:1;min-width:0;width:100%}
#uxDr input.fm-ls{height:30px;min-height:0;padding:0 .5rem;font-size:.82rem;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;border-radius:7px;width:15rem;max-width:100%;margin:0}
.fm-pk .val{flex-wrap:wrap;row-gap:.3rem}
#uxDr textarea.fm-js{height:auto;min-height:8.5rem;padding:.5rem .55rem;font-size:.76rem;line-height:1.45;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
.ux-dr .ux-pre button.on,.hv-pop .ux-pre button.on{background:var(--accent-light);border-color:var(--accent);color:var(--accent-text)}
.ux-dr .ux-pre button[disabled]{opacity:.45;cursor:not-allowed}
.ux-dr .ux-pre button[disabled]:hover{border-color:var(--line);color:var(--text)}
.fm-f.col{grid-template-columns:1fr;gap:.45rem}
.fm-f.col>.k small{display:inline;margin-left:.4rem}
.hv-sm{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.72rem;color:var(--muted);line-height:1.4}
/* что уйдёт клиенту */
.fm-pv{margin-top:.7rem;border:1px solid var(--line);border-radius:10px;background:var(--bg2);overflow:hidden}
.fm-pv .t{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem .4rem;padding:.45rem .7rem;border-bottom:1px solid var(--line);font-size:.78rem;color:var(--text-strong);font-weight:600}
.fm-pv .t svg{width:14px;height:14px;color:var(--accent-text)}
.fm-pv .t>span{white-space:nowrap}
.fm-pv .t .lgs{margin-left:auto;display:flex;gap:.7rem;flex-wrap:wrap;font-weight:400;font-size:.72rem;color:var(--muted)}
.fm-pv .t .lg{display:inline-flex;align-items:center;gap:.3rem;cursor:help}
.fm-pv .t .sw{width:10px;height:10px;border-radius:3px;display:inline-block}
.fm-pv .t .sw.our{background:color-mix(in srgb,var(--accent) 22%,transparent);box-shadow:inset 2px 0 0 var(--accent)}
.fm-pv .t .sw.pn{background:var(--hover);box-shadow:inset 0 0 0 1px var(--line)}
.fm-pv pre .ln{display:block;min-width:max-content;padding:0 .7rem}
.fm-pv pre .ln.our{color:var(--accent-text);background:color-mix(in srgb,var(--accent) 10%,transparent);box-shadow:inset 2px 0 0 var(--accent)}
.fm-pv pre .ln.pn{color:var(--muted)}
.fm-pv pre .ln.er{color:var(--c-bad-fg)}
.fm-pv pre{margin:0;padding:.55rem 0;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.74rem;line-height:1.5;color:var(--muted);white-space:pre;overflow-x:auto;background:var(--card)}
.fm-pv .f{padding:.45rem .7rem;border-top:1px solid var(--line);font-size:.74rem;color:var(--muted);line-height:1.45}
.fm-pv .f code{font-size:.7rem;padding:0 .25rem;border-radius:4px;background:var(--card);border:1px solid var(--line)}
/* ===== Подмена параметров: вся подписка, устройства, свёрнутый список ===== */
.hv-pk .ph+.hv-pf{border-top:0}
.hv-dl{border:1px solid var(--line);border-radius:10px;overflow:hidden;margin-top:.6rem}
.hv-hi.dv{grid-template-columns:18px minmax(0,1fr) auto;align-items:center}
.hv-hi .ck{width:16px;height:16px;border-radius:5px;border:2px solid var(--line);display:inline-flex;align-items:center;justify-content:center;color:transparent;box-sizing:border-box}
.hv-hi .ck svg{width:11px;height:11px;stroke-width:3}
.hv-hi.on .ck{background:var(--accent);border-color:var(--accent);color:var(--on-accent)}
.hv-h .n .os{font-weight:400;color:var(--muted);font-size:.78rem;margin-left:.35rem}
.hv-hl.bt{border-top:1px solid var(--line)}
.hv-pf.lbo{padding-bottom:.4rem}
.hv-pf.lbo .lb{margin:0}
.hv-fp.lv{display:flex;flex-wrap:wrap}
.hv-fp.lv button{flex:1 1 auto;font-family:inherit;padding:.42rem .7rem;font-size:.82rem}
.hv-scb{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;font-size:.68rem;font-weight:600;padding:.02rem .4rem;border-radius:5px;border:1px solid var(--line);color:var(--muted);white-space:nowrap;letter-spacing:.01em;max-width:100%;overflow:hidden;text-overflow:ellipsis}
.hv-scb,.hv-scb:hover,.hv-scb:active{filter:none;transform:none}
.hv-scb:hover{border-color:var(--accent);color:var(--text);background:none}
.hv-pk2 .hv-scb svg{width:11px;height:11px;flex:none;color:inherit}
.hv-scb.dv,.hv-scb.dv:hover{background:var(--c-violet-bg);color:var(--c-violet-fg);border-color:transparent}
.hv-scb.dv:hover{border-color:var(--c-violet-fg)}
.hv-dc{display:inline-flex;align-items:center;font-size:.74rem;font-weight:600;color:var(--text);padding:.02rem .4rem;border:1px solid var(--line);border-radius:6px;background:var(--bg2);white-space:nowrap;vertical-align:middle;margin-right:.35rem}
.hv-pr .hv-st+.hv-st{margin-top:.2rem}
@media(min-width:701px){.hv-pr .hv-till .rl{display:none}}
.hv-more{all:unset;box-sizing:border-box;cursor:pointer;display:flex;align-items:center;gap:.5rem;width:100%;padding:.55rem .8rem;border-top:1px solid var(--line);font-size:.8rem;color:var(--accent-text);background:var(--bg2)}
.hv-more,.hv-more:hover,.hv-more:active{filter:none;transform:none}
.hv-more:hover{background:var(--hover)}
.hv-more:focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
.hv-more svg{width:14px;height:14px;flex:none}
.hv-more .sp{flex:1}
.hv-more .q{font-size:.76rem;color:var(--muted);white-space:nowrap}
.hv-more .q.w{color:var(--c-warn-fg)}
.hv-more .q.b{color:var(--c-bad-fg)}
@media(max-width:700px){.hv-hi.dv{grid-template-columns:18px minmax(0,1fr)}}
    </style>
<?php $ux_map = function_exists('cmap_view') && function_exists('sess_ensure'); $ux_apps = function_exists('uapps_view') && function_exists('cmap_send'); ?>
<?php if ($ux_map || $ux_apps): ?>
<div class="seg">
    <a class="on" href="?tab=users">Список</a>
<?php if ($ux_map): ?>
    <a href="?tab=users&amp;view=map">Карта подключений</a>
<?php endif; ?>
<?php if ($ux_apps): ?>
    <a href="?tab=users&amp;view=apps">Приложения</a>
<?php endif; ?>
</div>
<?php endif; ?>
<div class="ux" id="ux">
    <?php if ($users_err): ?>
    <div class="warn">API недоступен: <?= h($users_err) ?>. Проверьте URL панели и токен во вкладке «Подключение».</div>
    <?php elseif (!$__tc && remnawave_url() !== '' && remnawave_token() !== ''): ?>
    <div class="info">Права API-токена ещё не проверены — кнопки записи могут не сработать. Нажмите «Проверить» в разделе «Права API-токена» на вкладке <a href="?tab=connection">«Подключение»</a>.</div>
    <?php endif; ?>
    <div class="card">
        <div class="ux-kpis" id="uxKpis"></div>
    </div>

    <div class="card">
        <div class="ux-h">
            <h2>Пользователи панели<span class="ux-cnt" id="uxCnt"></span></h2>
            <div class="ux-acts">
                <a class="wb" href="?tab=users" id="uxRefresh"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>Обновить</a>
                <button type="button" class="qh" onclick="help('userflags')" aria-label="Справка по вкладке">?</button>
                <button type="button" class="wb pri" id="uxCreate" data-w="users:create"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Создать пользователя</button>
            </div>
        </div>
        <div class="ux-flt">
            <input type="text" id="uxQ" role="searchbox" placeholder="Имя, shortUuid, Telegram, email…" autocomplete="off" spellcheck="false">
            <select id="uxSq" aria-label="Сквад"><option value="">Все сквады</option></select>
            <select id="uxTag" aria-label="Тег" hidden><option value="">Все теги</option></select>
            <span id="uxChips"></span>
            <?php if ($ux_sess && sess_enabled()): ?><button type="button" class="wb ux-an" id="uxAn" aria-pressed="false" aria-haspopup="true" aria-expanded="false" data-tip="Срез аномалий: сейчас или за период"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>Аномалии<span class="pd" id="uxAnP"></span><span class="n" id="uxAnN" hidden></span><svg class="cv" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button><?php endif; ?>
            <span class="sp"></span>
            <div class="ux-seg" id="uxColsSeg"><button type="button" id="uxColsBtn" aria-haspopup="true" aria-expanded="false"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="M15 3v18"/></svg>Колонки</button></div>
            <div class="ux-seg" data-tip="Плотность строк">
                <button type="button" class="on" data-dens="0" aria-label="Обычная плотность"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
                <button type="button" data-dens="1" aria-label="Компактная плотность"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 5h16M4 9.7h16M4 14.3h16M4 19h16"/></svg></button>
            </div>
        </div>
        <div class="ux-wrap">
            <table class="ux-tbl" id="uxTbl">
                <thead><tr>
                    <th class="srt" data-s="name">Пользователь<span class="sar"></span></th>
                    <th class="srt c-id" data-s="id" data-tip="Сортировка запоминается">ID<span class="sar"></span></th>
                    <th class="srt c-st" data-s="st">Статус<span class="sar"></span></th>
                    <th class="srt c-tr" data-s="tr">Трафик<span class="sar"></span></th>
                    <th class="srt c-ex" data-s="exp">Истекает<span class="sar"></span></th>
                    <th class="c-sq">Сквады</th>
                    <th class="srt c-on" data-s="on">Онлайн<span class="sar"></span></th>
                    <th class="acts"></th>
                </tr></thead>
                <tbody id="uxBody" class="lp-cap"></tbody>
            </table>
        </div>
        <div class="ux-pgr" id="uxPgr"></div>
    </div>

    <?php if ($ux_sess): ?>
    <section class="<?= coll_cls('users_sess', true) ?>" data-coll="users_sess" id="uxSess">
        <button type="button" class="coll-head" onclick="collToggle(this)"><span>Сессии <?php if (!sess_enabled()): ?><span class="tag expired">выключено</span><?php elseif (!function_exists('cron_alive') || !cron_alive()): ?><span class="tag blocked">планировщик не запущен</span><?php elseif ($ux_sc_miss): ?><span class="tag blocked">нет прав токена</span><?php else: ?><span class="tag normal">собирается</span><?php endif; ?><?php if (sess_enabled() && $ux_go !== null): $ux_gm = $ux_go['mode']; ?><?php if ($ux_gm === 'go'): ?><span class="ux-eng go" data-tip="Ноды опрашивает Go-сервис">Go</span><?php elseif ($ux_gm === 'warn'): ?><span class="ux-eng wn" data-tip="<?= h('PHP вместо Go: ' . $ux_go['err']) ?>"><?= ($ux_go['kind'] ?? '') === 'down' ? 'PHP · Go не отвечает' : 'PHP вместо Go' ?></span><?php else: ?><span class="ux-eng php" data-tip="<?= $ux_gm === 'off' ? 'Ноды опрашивает PHP — Go выключен вручную' : 'Ноды опрашивает PHP' ?>">PHP</span><?php endif; ?><?php endif; ?></span>
            <span class="coll-hr"><svg width="30" height="30" class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
        </button>
        <div class="coll-body">
        <?php if (!function_exists('cron_alive')): ?>
        <div class="warn">Нужен планировщик — обновите прослойку.</div>
        <?php elseif (sess_enabled() && !cron_alive()): ?>
        <div class="warn">Планировщик не запущен — история не собирается. Строки для cron — на вкладке <a href="?tab=sysinfo">«О системе»</a>, блок «Планировщик».</div>
        <?php endif; ?>
        <?php if (sess_enabled() && $ux_sc_miss): ?>
        <div class="warn">У API-токена нет прав <?= h(implode(', ', $ux_sc_miss)) ?> — опрос нод не сработает. Выдайте права токену в панели и нажмите «Проверить» на вкладке <a href="?tab=connection">«Подключение»</a>.</div>
        <?php endif; ?>
        <p class="muted ux-sgp">Планировщик спрашивает у панели, кто сейчас онлайн на каждой ноде и с каких IP, и складывает ответы в сессии: нода, IP, провайдер и регион по GeoIP, с какого по какое время. Сама панель историю не хранит. Что короче интервала опроса — в историю не попадёт.</p>
        <form method="post" data-autosave class="ux-sgf">
            <input type="hidden" name="csrf" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_sess">
            <div class="ux-sgg">
            <div class="set-row">
                <div class="set-info"><div class="set-t">Собирать историю сессий</div><div class="set-d">Хранятся IP пользователей. Накопленное остаётся до чистки.</div></div>
                <label class="switch"><input type="checkbox" name="sess_enabled" <?= sess_enabled() ? 'checked' : '' ?> data-reload><span class="sl"></span></label>
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Как часто опрашивать ноды</div><div class="set-d">Каждый опрос — запросы к панели на каждую ноду. Это же — разрешение истории.<?php if (($ux_go['mode'] ?? '') === 'go'): ?> С Go по умолчанию — 1 минута.<?php endif; ?></div></div>
                <select name="sess_every"><?php foreach (sess_every_opts() as $ux_e): ?><option value="<?= $ux_e ?>" <?= sess_every() === $ux_e ? 'selected' : '' ?>><?= $ux_e < 60 ? $ux_e . ' с' : ($ux_e / 60) . ' мин' ?></option><?php endforeach; ?></select>
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Сколько дней хранить</div><div class="set-d">От 7 до 365. Старше — удаляет планировщик.</div></div>
                <input type="number" name="sess_keep_days" min="7" max="365" value="<?= (int) sess_keep_days() ?>">
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Статистика в карточке за дней</div><div class="set-d">Окно плиток «IP / провайдеров / нод». 1 — за сутки.</div></div>
                <input type="number" name="sess_win_days" min="1" max="30" value="<?= (int) sess_win_days() ?>">
            </div>
            </div>
        </form>
        <?php if (sess_enabled()): $ux_st = $ux_sst ?? []; ?>
        <p class="muted" style="font-size:.8rem;margin:.8rem 0 0"><?php if (!empty($ux_st['ts'])): ?>Последний опрос <span class="ct-time" data-ts="<?= (int) $ux_st['ts'] ?>"><?= h(date('Y-m-d H:i', (int) $ux_st['ts'])) ?></span>: нод <?= (int) ($ux_st['ok'] ?? 0) ?> из <?= (int) ($ux_st['nodes'] ?? 0) ?>, подключений <?= (int) ($ux_st['rows'] ?? 0) ?>, <?= (int) ($ux_st['ms'] ?? 0) ?> мс.<?php if (!empty($ux_st['fail'])): ?> Не ответили: <?= h(implode(', ', (array) $ux_st['fail'])) ?>.<?php endif; ?><?php if (!empty($ux_st['err'])): ?> Ошибка: <?= h((string) $ux_st['err']) ?>.<?php endif; ?><?php else: ?>Опроса ещё не было — планировщик сделает его в ближайший тик.<?php endif; ?>
        Страна, провайдер и регион берутся из баз GeoIP — их настройки на вкладке <a href="?tab=geoip">«Геобазы»</a>.</p>
        <?php if ($ux_go !== null): ?>
        <p class="muted ux-gol">Ноды опрашивает <?= $ux_go['mode'] === 'go' ? 'Go-сервис' : 'PHP' ?>. Состояние, адрес и секрет Go-сервиса — на вкладке <a href="?tab=sysinfo#siGo">«О системе»</a>.</p>
        <div class="ux-sxh"><h3>Журнал опросов</h3><span class="seg ux-plh" role="group" aria-label="Период сводки"><button type="button" class="on" data-h="24">24 ч</button><button type="button" data-h="72">3 дня</button></span></div>
        <div id="uxPlog" class="ux-plog"><p class="muted" style="font-size:.82rem;margin:.6rem 0 0">Загружаю…</p></div>
        <?php endif; ?>
        <?php endif; ?>
        </div>
    </section>
    <section class="<?= coll_cls('users_anom', true) ?>" data-coll="users_anom" id="uxAnom">
        <button type="button" class="coll-head" onclick="collToggle(this)"><span>Аномалии <?php if (!sess_enabled()): ?><span class="tag expired">сбор сессий выключен</span><?php elseif ($ux_an_rules): ?><span class="tag normal">отслеживается</span><?php else: ?><span class="tag blocked">не отслеживается</span><?php endif; ?></span>
            <span class="coll-hr"><svg width="30" height="30" class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></span>
        </button>
        <div class="coll-body">
        <p class="muted ux-sgp">После каждого опроса снимок «кто сейчас онлайн» сверяется со схемой. Сработала любая группа — событие в журнале пользователя и значок в списке; перестала — событие закрывается, но остаётся. Что не добавлено в группу, не учитывается.</p>
        <form method="post" data-autosave class="ux-sgf">
            <input type="hidden" name="csrf" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="save_anom">
            <input type="hidden" name="sess_anom" id="uxAnJson" value="<?= h(json_encode($ux_an_rules, JSON_UNESCAPED_UNICODE)) ?>">
            <div id="uxAnB" class="ux-anb"></div>
            <div class="ux-sgg">
            <div class="set-row">
                <div class="set-info"><div class="set-t">Устройств, если лимит не задан</div><div class="set-d">«Устройства» в условиях — лимит HWID пользователя; без лимита — это число.</div></div>
                <input type="number" name="sess_nolim" min="1" max="50" value="<?= (int) sess_nolim() ?>">
            </div>
            <div class="set-row">
                <div class="set-info"><div class="set-t">Хранить аномалии, дней</div><div class="set-d">От 7 до 30. Закрытые остаются в журнале до этого срока.</div></div>
                <input type="number" name="sess_anom_keep" min="7" max="30" value="<?= (int) sess_anom_keep_days() ?>">
            </div>
            </div>
        </form>
        </div>
    </section>
    <?php endif; ?>

    <div class="ux-menu" id="uxMenu" role="menu"></div>
    <div class="ux-menu" id="uxAnM" role="menu" aria-label="Аномалии"></div>
    <div class="ux-menu" id="uxCols" aria-label="Колонки таблицы">
        <div class="ux-mt">Колонки</div>
        <?php foreach (['id' => 'ID', 'st' => 'Статус', 'tr' => 'Трафик', 'ex' => 'Истекает', 'sq' => 'Сквады', 'on' => 'Онлайн'] as $ux_k => $ux_l): ?>
        <label class="ux-colr"><input type="checkbox" data-col="<?= h($ux_k) ?>" checked><?= h($ux_l) ?></label>
        <?php endforeach; ?>
    </div>

    <div class="ux-ov" id="uxOv">
        <aside class="ux-dr" id="uxDr" role="dialog" aria-modal="true" aria-label="Пользователь"></aside>
    </div>

    <div class="modal-overlay" id="uxQrOv">
        <div class="modal" style="max-width:380px" role="dialog" aria-modal="true" aria-labelledby="uxQrT">
            <div class="modal-head"><span id="uxQrT">QR-код подписки</span><button type="button" class="modal-x" data-close="qr" aria-label="Закрыть">×</button></div>
            <div class="modal-body"><div class="ux-qr"><div class="box" id="uxQrBox"></div><code id="uxQrL"></code><button type="button" class="btn" id="uxQrCopy">Скопировать ссылку</button></div></div>
        </div>
    </div>

    <div class="modal-overlay" id="uxPickOv">
        <div class="modal" style="max-width:520px" role="dialog" aria-modal="true" aria-labelledby="uxPickT">
            <div class="modal-head"><span id="uxPickT"></span><button type="button" class="modal-x" data-close="pick" aria-label="Закрыть">×</button></div>
            <div class="modal-body" id="uxPickB"></div>
        </div>
    </div>

    <div class="modal-overlay" id="uxCfOv">
        <div class="modal ux-cf" role="alertdialog" aria-modal="true" aria-labelledby="uxCfT">
            <div class="ux-cfh"><span class="ux-cfi" id="uxCfI"></span><div style="min-width:0"><div class="t" id="uxCfT"></div><div class="s" id="uxCfS"></div></div><button type="button" class="modal-x" data-close="cf" aria-label="Закрыть">×</button></div>
            <div class="ux-cfb" id="uxCfB"></div>
            <div class="ux-cff"><span class="h" id="uxCfH"></span><span class="sp"></span><button type="button" class="btn ghost" data-close="cf">Отмена</button><button type="button" class="btn" id="uxCfOk"></button></div>
        </div>
    </div>

    <div class="modal-overlay" id="uxQkOv">
        <div class="modal ux-cf ux-qk" role="dialog" aria-modal="true" aria-labelledby="uxQkT">
            <div class="ux-cfh"><span class="ux-cfi tn-acc" id="uxQkI"></span><div style="min-width:0"><div class="t" id="uxQkT">Быстрые действия</div><div class="s">Кнопки в карточке пользователя · общие для всех админов</div></div><button type="button" class="modal-x" data-close="qk" aria-label="Закрыть">×</button></div>
            <div class="ux-cfb" id="uxQkB"></div>
            <div class="ux-cff"><span class="h" id="uxQkH"></span><span class="sp"></span><button type="button" class="btn ghost" data-qk="def">По умолчанию</button><button type="button" class="btn ghost" data-close="qk">Отмена</button><button type="button" class="btn" id="uxQkOk">Сохранить</button></div>
        </div>
    </div>
</div>
    <script>
    window.UX_CFG = <?= json_encode($ux_cfg, $__jf) ?>;
    window.UX_USERS = <?= json_encode($ux_list, $__jf) ?>;
    </script>
    <script>
(function(){
document.documentElement.classList.remove('lp');
var C=window.UX_CFG,U=window.UX_USERS||[];
var GSQ=C.gsq||'',DAY=86400000,GB=1073741824;
var S={f:'all',q:'',sq:'',tag:'',sort:(C.sort&&C.sort.k)||'id',dir:(C.sort&&C.sort.d<0)?-1:1,page:1,size:50,dens:0,an:false,anp:'7'};
var SESS=C.sess||null,SX=C.sx||{},ANO=C.ano||{},ANH=C.anh||{},USG=C.usage||null,ND=C.nodes||{},NH=C.nh||{},SESS_ANK=SESS?SESS.ankeep:30;
try{var v0=parseInt(localStorage.getItem('utbl_size'),10);if([10,25,50,0].indexOf(v0)>-1)S.size=v0;}catch(e){}
try{if(localStorage.getItem('utbl_dens')==='1')S.dens=1;}catch(e){}
try{var a0=localStorage.getItem('utbl_anp');if(['0','1','7','a'].indexOf(a0)>-1)S.anp=a0;}catch(e){}
if(S.anp==='a'&&SESS_ANK<=7)S.anp='7';
var STRAT=[['NO_RESET','Без сброса'],['DAY','Каждый день'],['WEEK','Каждую неделю'],['MONTH','Каждый месяц'],['MONTH_ROLLING','Ежемесячно от даты создания']];
var STRAT_S={NO_RESET:'',DAY:'день',WEEK:'неделя',MONTH:'мес',MONTH_ROLLING:'мес ↻'};
var UTD=C.utd||null,TD=null,TDS=false,TDL=false,TDA=0;
var SQN={};U.forEach(function(u){u.sq.forEach(function(id,i){if(u.sqn[i])SQN[id]=u.sqn[i];});});
var META=null,METAP=null;
function $(id){return document.getElementById(id);}
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
var P={
sliders:'<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
zap:'<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
up:'<path d="m18 15-6-6-6 6"/>',
down:'<path d="m6 9 6 6 6-6"/>',
copy:'<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
qr:'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 17h4v4h-4"/>',
more:'<circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/>',
user:'<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
edit:'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
cal:'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
calp:'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/>',
reset:'<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
power:'<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/>',
dev:'<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M9 18h6"/>',
plus:'<path d="M12 5v14M5 12h14"/>',
eye:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
eyeoff:'<path d="M9.9 4.2A9.1 9.1 0 0 1 12 4c6.5 0 10 7 10 7a13 13 0 0 1-2.2 3M6.6 6.6A13 13 0 0 0 2 11s3.5 7 10 7a9 9 0 0 0 4.5-1.2"/><path d="M2 2l20 20"/>',
key:'<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3 21 2M16 7l3 3M14 9l2 2"/>',
trash:'<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
x:'<path d="M18 6 6 18M6 6l12 12"/>',
layers:'<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
link:'<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
net:'<rect x="9" y="2" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="16" y="16" width="6" height="6" rx="1"/><path d="M12 8v4M5 16v-2h14v2"/>',
log:'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
send:'<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
 sendh:'<path d="M3.714 3.048a.498.498 0 0 0-.683.627l2.843 7.627a2 2 0 0 1 0 1.396l-2.842 7.627a.498.498 0 0 0 .682.627l18-8.5a.5.5 0 0 0 0-.904z"/><path d="M6 12h16"/>',
 pencil:'<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
hour:'<path d="M5 22h14M5 2h14M17 22v-4.2a2 2 0 0 0-.6-1.4L12 12l-4.4 4.4a2 2 0 0 0-.6 1.4V22M7 2v4.2a2 2 0 0 0 .6 1.4L12 12l4.4-4.4a2 2 0 0 0 .6-1.4V2"/>',
back:'<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-1"/>',
check:'<path d="M20 6 9 17l-5-5"/>',
ban:'<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
refresh:'<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
wave:'<path d="M2 12h3l3-8 4 16 3-8h7"/>',
arr:'<path d="M5 12h14M13 6l6 6-6 6"/>',
 chev:'<path d="m9 18 6-6-6-6"/>',
mail:'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
info:'<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
alert:'<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
save:'<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
tag:'<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>'
};
function ico(n,w){return '<svg viewBox="0 0 24 24" width="'+(w||16)+'" height="'+(w||16)+'" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+(P[n]||'')+'</svg>';}
function now(){return Date.now();}
var T0=C.t0?C.t0*1000:now(),L0=now();
function p2(n){return(n<10?'0':'')+n;}
function fdt(ts){var d=new Date(ts);return d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate())+' в '+p2(d.getHours())+':'+p2(d.getMinutes());}
document.querySelectorAll('.ct-time[data-ts]').forEach(function(el){var d=new Date(parseInt(el.getAttribute('data-ts'),10)*1000);if(!isNaN(d.getTime()))el.textContent=d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate())+' '+p2(d.getHours())+':'+p2(d.getMinutes());});
function fd(ts){var d=new Date(ts);return d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate());}
function dlv(ts){var d=new Date(ts);return d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate())+'T'+p2(d.getHours())+':'+p2(d.getMinutes());}
function plural(n,a,b,c){n=Math.abs(n)%100;var m=n%10;if(n>10&&n<20)return c;if(m>1&&m<5)return b;if(m===1)return a;return c;}
function dd(n){return n+' '+plural(n,'день','дня','дней');}
var FC_MAX=30*86400;
function durTxt(s){var d=Math.floor(s/86400),h=Math.floor(s%86400/3600),m=Math.round(s%3600/60),p=[];if(d)p.push(dd(d));if(h)p.push(h+' ч');if(m)p.push(m+' мин');return p.join(' ')||'0 мин';}
function fcDur(F){var t0=F.t0||now(),s=Math.round((F.exp-t0)/1000),a=new Date(t0),b=new Date(F.exp),dm=Math.abs(a.getHours()*60+a.getMinutes()-b.getHours()*60-b.getMinutes());if(s>=43200&&(dm<=15||dm>=1425))return Math.round(s/86400)*86400;var h=Math.round(s/3600)*3600;if(Math.abs(s-h)<=120)return Math.max(0,h);return Math.max(0,Math.round(s/60)*60);}
function fcWait(F){return now()+Math.min(fcDur(F),FC_MAX)*1000;}
function fcPend(su){var f=C.fc[su];return f&&!f.at&&f.until*1000>now()?f:null;}
function rel(ts){var df=ts-now(),a=Math.abs(df),s;if(a<3600000)s=Math.max(1,Math.round(a/60000))+' мин';else if(a<DAY)s=Math.round(a/3600000)+' ч';else s=dd(Math.round(a/DAY));return df>=0?'через '+s:s+' назад';}
function ago(ts){var a=now()-ts;if(a<120000)return 'только что';if(a<3600000)return Math.round(a/60000)+' мин назад';if(a<DAY)return Math.round(a/3600000)+' ч назад';return dd(Math.round(a/DAY))+' назад';}
function fb(b){b=+b||0;if(b>=1024*GB)return(b/1024/GB).toFixed(b>=10*1024*GB?0:1).replace('.',',')+' ТБ';if(b>=GB)return(b/GB).toFixed(b>=100*GB?0:1).replace('.',',')+' ГБ';if(b>=1048576)return Math.round(b/1048576)+' МБ';return b>0?Math.round(b/1024)+' КБ':'0 Б';}
function gbv(b){return Math.round(b/GB*100)/100;}
function expMs(u){return u.exp*1000;}
function gInfo(u){return C.gr[u.su]||null;}
function isGr(u){return !!gInfo(u);}
function sqName(id){if(META)for(var i=0;i<META.sq.length;i++)if(META.sq[i].uuid===id)return META.sq[i].name;return SQN[id]||(id?id.slice(0,8):'');}
function exName(id){if(!id)return '';if(META)for(var i=0;i<META.ex.length;i++)if(META.ex[i].uuid===id)return META.ex[i].name;return id.slice(0,8);}
function nodeName(id){return META&&META.nodes&&META.nodes[id]||(ND[id]&&ND[id].n)||'';}
var HT_MANY=' · через какой хост шло подключение, панель не сообщает';
function hostTip(nm,h){return h&&h.length?'Нода: '+nm+(h.length>1?HT_MANY:''):'';}
function uSq(u){var s=(u.sq||[]).slice(),g=gInfo(u);(g&&g.sq||[]).forEach(function(x){if(s.indexOf(x)<0)s.push(x);});return s.sort();}
function nodeCell(u){if(!u.on||!u.node)return '';var n=ND[u.node]||{},hk=u.node+'|'+uSq(u).join(','),h=Array.isArray(u.nh)?u.nh:Object.prototype.hasOwnProperty.call(NH,hk)?NH[hk]:(n.h||[]),nm=nodeName(u.node)||'нода '+u.node.slice(0,8),lbl=h.length?h.join(', '):nm,tip=h.length?(h.length>1?lbl+' · ':'')+hostTip(nm,h):'';return '<span class="ux-nd"'+(tip?' data-tip="'+esc(tip)+'"':'')+'>'+esc(lbl)+'</span>';}
function isLive(u){return !!u.on&&T0-u.on*1000<5*60000;}
function soon(u){var e=expMs(u);return u.st==='ACTIVE'&&!isGr(u)&&e>now()&&e-now()<=7*DAY;}
function stInfo(u){if(isGr(u)&&u.st==='ACTIVE')return{c:'st-vio',t:'Грейс'};return({ACTIVE:{c:'st-ok',t:'Активен'},EXPIRED:{c:'st-bad',t:'Истёк'},DISABLED:{c:'st-mut',t:'Выключен'},LIMITED:{c:'st-warn',t:'Лимит'}})[u.st]||{c:'st-mut',t:u.st||'—'};}
function pill(u){var s=stInfo(u);return '<span class="ux-pill '+s.c+'"'+(u.st==='LIMITED'?' data-tip="Трафик закончился"':'')+'><i></i>'+s.t+'</span>';}
function hwTxt(v){return v===null||v===undefined?'как в панели':(v===0?'без лимита':String(v));}
function hwSrc(u){if(!META||!META.hwid){if(SESS&&SESS.glim)return{s:SESS.glim,from:'panel'};return null;}var s=META.hwid,from='panel';if(u.ex)for(var i=0;i<META.ex.length;i++)if(META.ex[i].uuid===u.ex&&META.ex[i].hwid){s=META.ex[i].hwid;from='ex';}return{s:s,from:from};}
function hwEff(u){var h=hwSrc(u);if(u.hw===0)return{lim:null,txt:'без лимита',d:'без лимита'};if(!h){return u.hw?{lim:u.hw,txt:String(u.hw),d:'свой'}:{lim:null,txt:'как в панели',d:'как в панели'};}if(!h.s.enabled)return{lim:null,txt:'выключен в панели',d:'выключен в панели'};if(u.hw)return{lim:u.hw,txt:String(u.hw),d:'свой'};var w=h.from==='ex'?'из внешнего сквада':'общий из панели';return{lim:h.s.limit,txt:h.s.limit+' — '+w,d:w};}
function bySu(su){for(var i=0;i<U.length;i++)if(U[i].su===su)return U[i];return null;}
function winTxt(){return SESS.win===1?'за сутки':'за '+dd(SESS.win);}
// Открытые аномалии считает планировщик; здесь только карта uid → {l, n, t}.
function sesFlag(u){var a=SESS&&SESS.on&&u.id&&ANO[u.id];return a?{lvl:a.l,n:a.n,t:a.t}:null;}
function lvc(l){return l==='bad'?'b':(l==='warn'?'w':'');}
function anDays(p){return p==='a'?SESS_ANK:+p;}
function anPerTxt(p){return p==='0'?'сейчас':(p==='1'?'24 ч':anDays(p)+' дн');}
// Срез для списка: идущая сейчас — всегда; иначе последняя закрытая в пределах периода.
function anomAt(u,p){if(!SESS||!SESS.on||!u.id)return null;var a=ANO[u.id];if(a)return{lvl:a.l,open:1,t:'Идёт сейчас — '+a.t};if(p==='0')return null;var h=ANH[u.id];if(!h)return null;var c=now()/1000-anDays(p)*86400,b=h.b>=c?h.b:0,w=h.w>=c?h.w:0;if(!b&&!w)return null;return{lvl:b?'bad':'warn',open:0,t:'Была '+fdt((b||w)*1000).replace(' в ',' ')+' — '+(b?h.tb:h.tw)};}
function sesBadge(u){var f=anomAt(u,S.anp);if(!f)return '';return '<span class="ux-sb '+lvc(f.lvl)+(f.open?'':' h')+'" data-tip="'+esc(f.t)+'">!</span>';}
function canW(sc){return !sc||C.ts[sc]!=='miss';}
function roTip(sc){return 'Нет права '+sc+' у API-токена';}
function toast(m){if(window.uiToast)uiToast(m);}
function copy(v,m){if(!v)return;var done=function(){toast(m||'Скопировано');};try{navigator.clipboard.writeText(v).then(done,function(){fb2(v);done();});}catch(e){fb2(v);done();}}
function fb2(v){try{var t=document.createElement('textarea');t.value=v;t.style.position='fixed';t.style.opacity='0';document.body.appendChild(t);t.select();document.execCommand('copy');t.remove();}catch(e){}}
function post(a,data){var f=new FormData();f.append('csrf',C.csrf);Object.keys(data||{}).forEach(function(k){f.append(k,data[k]);});return fetch('?ajax='+a,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();}).catch(function(){return{ok:false,error:'Сетевая ошибка'};});}
function getj(a,q){return fetch('?ajax='+a+(q||''),{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json();}).catch(function(){return{ok:false,error:'Сетевая ошибка'};});}
function loadMeta(){if(META)return Promise.resolve(META);if(!METAP)METAP=getj('ua_meta').then(function(d){if(d&&d.ok){META={sq:d.sq||[],ex:d.ex||[],nodes:d.nodes||{},hwid:d.hwid||null};META.sq.forEach(function(s){SQN[s.uuid]=s.name;});}else{METAP=null;}return META;});return METAP;}
function applyMw(su,mw){if(!mw)return;if(mw.grace)C.gr[su]=mw.grace;else delete C.gr[su];if(mw.addsub)C.as[su]=mw.addsub;else delete C.as[su];if(mw.nolog)C.nl[su]=1;else delete C.nl[su];if(mw.fc)C.fc[su]=mw.fc;else delete C.fc[su];var b=(mw.ov||[]).some(function(o){return o.t==='shortuuid'&&o.r==='blocked';});if(b)C.ovb[su]=1;else delete C.ovb[su];}
function putUser(nu,mw,oldSu){var i=-1;for(var k=0;k<U.length;k++)if(U[k].su===(oldSu||nu.su)){i=k;break;}if(i>-1)U[i]=nu;else U.unshift(nu);nu.sq.forEach(function(id,j){if(nu.sqn[j])SQN[id]=nu.sqn[j];});applyMw(nu.su,mw);if(CARD&&!CARD.create&&CARD.u.su===(oldSu||nu.su)){CARD.u=nu;if(mw)CARD.mw=mw;}return nu;}

var FLT={
 all:{k:'Всего',dot:'',fn:function(){return true;}},
 active:{k:'Активны',dot:'var(--c-ok-fg)',fn:function(u){return u.st==='ACTIVE'&&!isGr(u);}},
 online:{k:'Онлайн сейчас',dot:'var(--c-ok-fg)',fn:isLive},
 soon:{k:'Истекают ≤ 7 дн.',dot:'var(--c-warn-fg)',fn:soon},
 grace:{k:'В грейсе',dot:'var(--c-violet-fg)',fn:isGr},
 expired:{k:'Истекли',dot:'var(--c-bad-fg)',fn:function(u){return u.st==='EXPIRED';}},
 off:{k:'Выкл. и лимит',dot:'var(--muted)',fn:function(u){return u.st==='DISABLED'||u.st==='LIMITED';}}
};
function renderKpis(){
 var n={},on24=0;
 Object.keys(FLT).forEach(function(k){n[k]=U.filter(FLT[k].fn).length;});
 U.forEach(function(u){if(u.on&&now()-u.on*1000<DAY)on24++;});
 var dis=U.filter(function(u){return u.st==='DISABLED';}).length,lim=U.filter(function(u){return u.st==='LIMITED';}).length;
 var d={all:'онлайн за сутки — '+on24,active:'подписка работает',online:now()-L0<60000?'за последние 5 мин':'за 5 мин до '+p2(new Date(L0).getHours())+':'+p2(new Date(L0).getMinutes()),soon:'пора продлить',grace:'тариф запомнен',expired:'без грейса',off:dis+' выключ. · '+lim+' лимит'};
 $('uxKpis').innerHTML=Object.keys(FLT).map(function(k){var f=FLT[k];return '<button type="button" class="ux-kpi'+(S.f===k?' on':'')+'" data-f="'+k+'"><span class="k">'+(f.dot?'<i style="background:'+f.dot+'"></i>':'')+f.k+'</span><span class="v">'+n[k]+'</span><span class="d">'+d[k]+'</span></button>';}).join('');
}
function fillSelects(){
 var sq=$('uxSq'),tg=$('uxTag'),tags={},ids={};
 U.forEach(function(u){if(u.tag)tags[u.tag]=1;u.sq.forEach(function(id){ids[id]=1;});});
 if(META)META.sq.forEach(function(s){ids[s.uuid]=1;});
 var l=Object.keys(ids).sort(function(a,b){return sqName(a).localeCompare(sqName(b));});
 sq.innerHTML='<option value="">Все сквады</option>'+l.map(function(id){return '<option value="'+esc(id)+'">'+esc(sqName(id))+'</option>';}).join('');
 var tl=Object.keys(tags).sort();
 tg.hidden=!tl.length;
 tg.innerHTML='<option value="">Все теги</option>'+tl.map(function(t){return '<option>'+esc(t)+'</option>';}).join('')+'<option value="-">Без тега</option>';
 sq.value=S.sq;tg.value=S.tag;
}
function matches(u){
 if(!FLT[S.f].fn(u))return false;
 if(S.sq&&u.sq.indexOf(S.sq)<0)return false;
 if(S.tag==='-'&&u.tag)return false;
 if(S.tag&&S.tag!=='-'&&u.tag!==S.tag)return false;
 if(S.an&&!anomAt(u,S.anp))return false;
 if(S.q){var h=[u.un,u.su,u.desc,u.tg,u.em,u.tag].join(' ').toLowerCase();if(h.indexOf(S.q)<0)return false;}
 return true;
}
var STO={ACTIVE:1,LIMITED:2,DISABLED:3,EXPIRED:4};
S.hide=(C.hide||[]).slice();
var COLS=['id','st','tr','ex','sq','on'];
function applyCols(){var t=$('uxTbl');COLS.forEach(function(k){t.classList.toggle('hide-'+k,S.hide.indexOf(k)>-1);});document.querySelectorAll('#uxCols [data-col]').forEach(function(i){i.checked=S.hide.indexOf(i.dataset.col)<0;});}
function openCols(btn){var m=$('uxCols');applyCols();m.classList.add('open');btn.setAttribute('aria-expanded','true');var r=btn.getBoundingClientRect(),mw=m.offsetWidth,mh=m.offsetHeight;var left=Math.max(8,Math.min(r.right-mw,innerWidth-mw-8)),top=r.bottom+4;if(top+mh>innerHeight-8)top=Math.max(8,r.top-mh-4);m.style.left=left+'px';m.style.top=top+'px';}
function closeCols(){$('uxCols').classList.remove('open');$('uxColsBtn').setAttribute('aria-expanded','false');}
function openAnM(btn){
 var m=$('uxAnM'),P=[['0','Сейчас','идут'],['1','За 24 часа',''],['7','За 7 дней','']];if(SESS_ANK>7)P.push(['a','Весь журнал',SESS_ANK+' дн']);
 m.innerHTML='<div class="ux-mt">Срез аномалий</div>'+P.map(function(x){var n=U.filter(function(u){return !!anomAt(u,x[0]);}).length,on=S.anp===x[0];return '<button type="button" class="ux-anr'+(on?' on':'')+'" role="menuitemradio" aria-checked="'+on+'" data-anp="'+x[0]+'"><span class="ck">'+ico('check')+'</span><span>'+x[1]+(x[2]?' <span class="dim">· '+x[2]+'</span>':'')+'</span><span class="kb">'+n+'</span></button>';}).join('')+
  (S.an?'<hr><button type="button" role="menuitem" data-anp="off">'+ico('x')+'Показать всех</button>':'')+
  '<div class="ux-anh">Яркий «!» у имени — идёт сейчас, бледный — была за период. Подробности — в карточке, вкладка «Аномалии».</div>';
 m.classList.add('open');btn.setAttribute('aria-expanded','true');
 var r=btn.getBoundingClientRect(),mw=m.offsetWidth,mh=m.offsetHeight;var left=Math.max(8,Math.min(r.left,innerWidth-mw-8)),top=r.bottom+4;if(top+mh>innerHeight-8)top=Math.max(8,r.top-mh-4);m.style.left=left+'px';m.style.top=top+'px';
}
function closeAnM(){var m=$('uxAnM');if(!m)return;m.classList.remove('open');var b=$('uxAn');if(b)b.setAttribute('aria-expanded','false');}
function anmOpen(){var m=$('uxAnM');return !!m&&m.classList.contains('open');}
function setSort(k,d){S.sort=k;S.dir=d;S.page=1;render();post('users_sort',{sort:k+':'+(d>0?'asc':'desc')}).then(function(r){if(!r.ok)toast('Сортировка не сохранилась');});}
function skey(u){switch(S.sort){
 case 'id':return parseInt(u.id,10)||0;
 case 'name':return u.un.toLowerCase();
 case 'st':return isGr(u)?0:(STO[u.st]||5);
 case 'tr':return u.tl?u.used/u.tl:-1+u.used/1e15;
 case 'exp':return u.exp;
 case 'on':return -u.on;
}return 0;}
function tdyTxt(id){var t=TD&&Object.prototype.hasOwnProperty.call(TD.m,id)?+TD.m[id]||0:0;return t>0?'+'+fb(t):'';}
function trBar(u,bc,pc){
 var b='<div class="ux-bar '+bc+'"><i style="width:'+(u.tl?pc.toFixed(1):100)+'%"></i></div>';
 if(!TDS)return b;
 var t=tdyTxt(u.id);
 return '<div class="ux-bw">'+b+'<i class="ux-tdy" data-id="'+esc(u.id)+'"'+(t?' data-tip="'+TDTIP+'"':'')+'>'+t+'</i></div>';
}
var TDTIP='За сегодня, сутки UTC';
function utcDay(){return new Date().toISOString().slice(0,10);}
function tdyPaint(){document.querySelectorAll('#uxTbl .ux-tdy').forEach(function(el){var t=tdyTxt(el.getAttribute('data-id'));el.textContent=t;if(t)el.setAttribute('data-tip',TDTIP);else el.removeAttribute('data-tip');});}
function tdyLoad(){
 if(TDL)return;TDL=true;TDA=Date.now();
 getj('utoday').then(function(r){
  TDL=false;
  if(r&&r.ok&&r.m){
   // Часы браузера ушли в новые сутки раньше панели — вчерашние цифры не показывать, спросить ещё раз через минуту.
   if(TD&&r.day<TD.day){TDA=Date.now()-240000;return;}
   TD={day:r.day,m:r.m};if(!TDS){TDS=true;render();}else tdyPaint();return;
  }
  if(!TD&&TDS){TDS=false;render();}
 });
}
function tdyInit(){
 if(!UTD||!canW(UTD.sc))return;
 if(UTD.d){TD={day:UTD.d.day,m:UTD.d.m};TDA=Date.now();}
 TDS=!!TD||!UTD.off;
 if(!TD)tdyLoad();
 var cd=utcDay();
 setInterval(function(){
  // Новые сутки UTC: вчерашние цифры убрать сразу, не дожидаясь ответа.
  if(utcDay()!==cd){cd=utcDay();if(TD){TD={day:cd,m:{}};tdyPaint();}TDA=0;}
  if(document.visibilityState==='visible'&&Date.now()-TDA>=300000)tdyLoad();
 },60000);
}
function rowHtml(u){
 var e=expMs(u),pc=u.tl?Math.min(100,u.used/u.tl*100):0;
 var bc=u.tl?(pc>=100?'lv-b':(pc>=80?'lv-w':'')):'lv-i';
 var rc=e<now()?'lv-b':(e-now()<=7*DAY?'lv-w':'');
 var sh=u.sq.slice(0,1).map(function(id){return '<span class="ux-sq'+(id===GSQ?' gr':'')+'">'+esc(sqName(id))+'</span>';}).join('')+(u.sq.length>1?'<span class="ux-sq" data-tip="'+esc(u.sq.slice(1).map(sqName).join(', '))+'">+'+(u.sq.length-1)+'</span>':'');
 var ot=u.on*1000,live=isLive(u);
 var sub=u.desc?esc(u.desc):'<span style="font-family:ui-monospace,monospace">'+esc(u.su)+'</span>';
 return '<tr data-su="'+esc(u.su)+'">'+
  '<td class="c-nm"><div class="u-nm"><span>'+esc(u.un)+'</span>'+sesBadge(u)+(u.tag?'<span class="ux-tag">'+esc(u.tag)+'</span>':'')+(C.ovb[u.su]?'<span class="ux-pill st-bad" data-tip="Заблокирован в оверрайдах" style="font-size:.66rem">блок</span>':'')+(fcPend(u.su)?'<span class="ux-pill st-info" data-tip="'+esc('Срок '+durTxt(fcPend(u.su).dur)+' пойдёт с первого подключения')+'" style="font-size:.66rem">ждёт подключения</span>':'')+'</div><span class="u-sub">'+sub+'</span></td>'+
  '<td class="c-id">'+(u.id?esc(u.id):'<span class="muted">—</span>')+'</td>'+
  '<td class="c-st" data-l="Статус">'+pill(u)+'</td>'+
  '<td class="c-tr" data-l="Трафик"><div class="ux-tr"><div class="t"><b>'+fb(u.used)+'</b><span>'+(u.tl?'из '+fb(u.tl):'без лимита')+(STRAT_S[u.ts]?' · '+STRAT_S[u.ts]:'')+'</span></div>'+trBar(u,bc,pc)+'</div></td>'+
  '<td class="c-ex" data-l="Истекает"><div class="ux-dt">'+(u.exp?fdt(e)+'<span class="r '+rc+'">'+(isGr(u)?'грейс, ':'')+rel(e)+'</span>':'—')+'</div></td>'+
  '<td class="c-sq" data-l="Сквады"><div class="ux-sqs">'+(sh||'<span class="muted">—</span>')+'</div></td>'+
  '<td class="c-on" data-l="Онлайн"><div class="ux-onw"><span class="ux-on'+(live?' live':'')+'"><i></i>'+(u.on?ago(ot):'не подключался')+'</span>'+nodeCell(u)+'</div></td>'+
  '<td class="acts"><button type="button" class="ux-ib q" data-act="copy" data-tip="'+(u.lk?'Скопировать ссылку подписки':'Не задан адрес зеркала')+'" aria-label="Скопировать ссылку"'+(u.lk?'':' disabled')+'>'+ico('copy')+'</button><button type="button" class="ux-ib" data-act="menu" aria-label="Действия" aria-haspopup="menu">'+ico('more')+'</button></td></tr>';
}
function render(){
 renderKpis();
 var list=U.filter(matches);
 list.sort(function(a,b){var x=skey(a),y=skey(b);return(x<y?-1:x>y?1:0)*S.dir;});
 var per=S.size||list.length||1,pages=Math.max(1,Math.ceil(list.length/per));
 if(S.page>pages)S.page=pages;
 var st=(S.page-1)*per,pg=list.slice(st,st+per);
 $('uxBody').innerHTML=pg.length?pg.map(rowHtml).join(''):'<tr><td colspan="8"><div class="ux-empty">'+(U.length?'Под фильтр никто не подходит.':'Пользователей пока нет.')+'</div></td></tr>';
 $('uxCnt').textContent=list.length===U.length?'· '+U.length:'· '+list.length+' из '+U.length;
 $('uxTbl').classList.toggle('compact',S.dens===1);
 COLS.forEach(function(k){$('uxTbl').classList.toggle('hide-'+k,S.hide.indexOf(k)>-1);});
 document.querySelectorAll('.ux-flt [data-dens]').forEach(function(b){b.classList.toggle('on',+b.dataset.dens===S.dens);});
 document.querySelectorAll('#uxTbl th.srt').forEach(function(th){th.querySelector('.sar').textContent=th.dataset.s===S.sort?(S.dir>0?'▲':'▼'):'';});
 var chips=[];if(S.sq)chips.push(['sq','Сквад: '+sqName(S.sq)]);if(S.tag)chips.push(['tag',S.tag==='-'?'Без тега':'Тег: '+S.tag]);
 $('uxChips').innerHTML=chips.map(function(c){return '<span class="ux-chip">'+esc(c[1])+'<button type="button" data-unchip="'+c[0]+'" aria-label="Сбросить фильтр">×</button></span>';}).join(' ');
 $('uxPgr').innerHTML='<span>'+(list.length?(st+1)+'–'+Math.min(st+per,list.length)+' из '+list.length:'0')+'</span><div class="nav">'+(pages>1?'<button type="button" class="wb sm" data-pg="-1"'+(S.page<=1?' disabled':'')+' aria-label="Предыдущая страница">◀</button><span>стр. '+S.page+' / '+pages+'</span><button type="button" class="wb sm" data-pg="1"'+(S.page>=pages?' disabled':'')+' aria-label="Следующая страница">▶</button>':'')+'<label style="margin:0;display:flex;align-items:center;font-size:.82rem">На странице<select id="uxSize"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="0">Все</option></select></label></div>';
 $('uxSize').value=String(S.size);
 var ab=$('uxAn');if(ab){var an=U.filter(function(u){return !!anomAt(u,S.anp);}).length;ab.classList.toggle('on',S.an);$('uxAnP').textContent=anPerTxt(S.anp);$('uxAnN').hidden=!an;$('uxAnN').textContent=an;}
 applyRo(document.getElementById('ux'));
}
function applyRo(root){root.querySelectorAll('[data-w]').forEach(function(b){var sc=b.dataset.w;var dis=!canW(sc);if(dis){b.disabled=true;b.setAttribute('data-tip',roTip(sc));}else if((b.getAttribute('data-tip')||'').indexOf('Нет права')===0){b.removeAttribute('data-tip');}});}

var CF=null;
function cfm(o){
 CF=o;$('uxCfI').className='ux-cfi tn-'+(o.tone||'acc');$('uxCfI').innerHTML=ico(o.ic||'check',20);
 $('uxCfT').textContent=o.title;$('uxCfS').innerHTML=o.sub||'';
 var h=(o.rows||[]).map(function(r){return '<div class="ux-cfr"><span class="i">'+ico(r[0])+'</span><span class="l">'+r[1]+'</span><span class="v">'+(r[2]!=null?'<span class="o'+(r[4]?' ch':'')+'">'+r[2]+'</span><span class="ar">'+ico('arr',14)+'</span>':'')+'<span class="n">'+r[3]+'</span></span></div>';}).join('');
 if(o.more)h+='<div class="ux-cfm">'+o.more+'</div>';
 h+=(o.notes||[]).map(function(n){return '<div class="ux-cfn tn-'+n[1]+'">'+ico(n[0],17)+'<div><b>'+n[2]+'</b>'+(n[3]?' <span>'+n[3]+'</span>':'')+'</div></div>';}).join('');
 $('uxCfB').innerHTML=h;
 $('uxCfH').innerHTML=o.hint?ico('info',14)+o.hint:'';
 var ok=$('uxCfOk');ok.textContent=o.ok||'OK';ok.className='btn'+(o.danger?' danger':'');ok.disabled=false;
 $('uxCfOv').classList.add('open');setTimeout(function(){ok.focus();},30);
}
function cfClose(){$('uxCfOv').classList.remove('open');CF=null;}
function chips(ids){return ids&&ids.length?ids.map(function(id){return '<span class="ux-sq'+(id===GSQ?' gr':'')+'">'+esc(sqName(id))+'</span>';}).join(''):'нет';}

var menuFor=null;
function openMenu(btn,u,card){
 var m=$('uxMenu'),off=u.st==='DISABLED',nl=!!C.nl[u.su];
 var it=card?[['copy','link','Скопировать ссылку','mo'],['qr','qr','QR-код','mo'],[off?'enable':'disable','power',off?'Включить':'Выключить',off?'mo':'bad mo',off?'users:enable':'users:disable'],'-mo',
  ['edit','edit','Изменить',null,'users:update'],['ext','cal','Продлить на свой срок…',null,'users:update'],['reset','reset','Сбросить трафик',null,'users:reset-traffic'],'-',
  ['devs','dev','Устройства'],['addsub','link',C.as[u.su]?'Доп-подписка ✓':'Доп-подписка…'],['nolog',nl?'eye':'eyeoff',nl?'Вернуть в лог запросов':'Скрыть из лога запросов'],['qcfg','sliders','Настроить быстрые действия'],'-',
  ['revoke','key','Новые ключи…',null,'users:revoke-subscription'],['del','trash','Удалить…','bad','users:delete']]:[['open','user','Открыть карточку'],['edit','edit','Изменить',null,'users:update'],'-',
  ['ext30','calp','Продлить на 30 дней',null,'users:update'],['ext','cal','Продлить…',null,'users:update'],['reset','reset','Сбросить трафик',null,'users:reset-traffic'],
  [off?'enable':'disable','power',off?'Включить':'Выключить',null,off?'users:enable':'users:disable'],'-',
  ['qr','qr','QR-код'],['devs','dev','Устройства'],['addsub','link',C.as[u.su]?'Доп-подписка ✓':'Доп-подписка…'],['nolog',nl?'eye':'eyeoff',nl?'Вернуть в лог запросов':'Скрыть из лога запросов'],'-',
  ['revoke','key','Новые ключи…',null,'users:revoke-subscription'],['del','trash','Удалить…','bad','users:delete']];
 m.innerHTML=it.map(function(x){if(x==='-'||x==='-mo')return x==='-mo'?'<hr class="mo">':'<hr>';var nolk=(x[0]==='qr'||x[0]==='copy')&&!u.lk,dis=nolk||(x[4]&&!canW(x[4]));var tip=x[4]&&!canW(x[4])?roTip(x[4]):(nolk?'Не задан адрес зеркала':'');return '<button type="button" role="menuitem" data-m="'+x[0]+'"'+(x[3]?' class="'+x[3]+'"':'')+(dis?' disabled style="opacity:.45;cursor:not-allowed"':'')+(tip?' data-tip="'+esc(tip)+'"':'')+'>'+ico(x[1])+esc(x[2])+'</button>';}).join('');
 m.classList.add('open');menuFor=u;
 var r=btn.getBoundingClientRect(),mw=m.offsetWidth,mh=m.offsetHeight;
 var left=Math.max(8,Math.min(r.right-mw,innerWidth-mw-8)),top=r.bottom+4;if(top+mh>innerHeight-8)top=Math.max(8,r.top-mh-4);
 m.style.left=left+'px';m.style.top=top+'px';
 var f=m.querySelector('button:not([disabled])');if(f)f.focus();
}
function closeMenu(){$('uxMenu').classList.remove('open');menuFor=null;}

function busy(on){var ok=$('uxCfOk');if(ok){ok.disabled=on;ok.classList.toggle('busy',on);}}
function runOne(a,data,okMsg){busy(true);return post(a,data).then(function(d){busy(false);if(!d.ok){if(d.conflict&&d.user){cfClose();putUser(d.user,d.mw,data.su);render();if(CARD)drawCard();}if(window.uiAlert)uiAlert(d.conflict?'Пользователя изменили, пока страница была открыта. Данные обновлены — проверьте и повторите.':(d.error||'Ошибка'),d.conflict?'Данные устарели':'Панель не приняла');return d;}cfClose();if(d.user)putUser(d.user,d.mw,data.su);if(d.warn&&window.uiAlert)uiAlert(d.warn);else if(okMsg)toast(okMsg);render();if(CARD)drawCard();return d;});}
function graceRestore(u){var g=gInfo(u);if(!g)return{};var f={trafficLimitBytes:g.tl,trafficLimitStrategy:g.ts,hwidDeviceLimit:g.hw};if(g.sq&&g.sq.length)f.activeInternalSquads=g.sq;if(g.ex!==null)f.externalSquadUuid=g.ex||null;return f;}
function extFields(u,days){var b=isGr(u)?now():Math.max(now(),expMs(u));var f=isGr(u)?graceRestore(u):{};f.expireAt=Math.round((b+days*DAY)/1000);return f;}
function extend(u,days){
 var notes=[];
 if(isGr(u))notes.push(['hour','vio','Грейс завершится','прежний тариф вернётся']);
 if(isGr(u)&&u.st==='DISABLED')notes.push(['power','warn','Останется выключенным','включите отдельно']);
 if(u.st==='EXPIRED')notes.push(['check','ok','Станет «Активен»','срок — от сегодня']);
 if(fcPend(u.su))notes.push(['hour','info','Отсчёт от подключения отменится','срок будет таким, как здесь']);
 cfm({ic:'calp',title:'Продлить на '+dd(days),sub:'<b>'+esc(u.un)+'</b>',
  rows:[['cal','Срок',u.exp?fd(expMs(u)):'—',fd(extFields(u,days).expireAt*1000)]],
  notes:notes,hint:'Активным — от текущей даты окончания',ok:'Продлить',onOk:function(){
   runOne('ua_save',{su:u.su,fields:JSON.stringify(extFields(u,days)),upd:u.upd,reset:isGr(u)&&(C.reset||u.st==='LIMITED')?'1':''},'Продлено · '+u.un);
  }});
}
function act(u,a){
 var one={su:u.su,act:a};
 if(a==='reset')return cfm({ic:'reset',tone:'info',title:'Сбросить трафик',sub:'<b>'+esc(u.un)+'</b>',rows:[['wave','Использовано',fb(u.used),'0 Б']],notes:u.st==='LIMITED'?[['check','ok','Статус «Лимит» снимется','']]:[],hint:'Лимит и срок не меняются',ok:'Сбросить',onOk:function(){runOne('ua_act',one,'Трафик сброшен · '+u.un);}});
 if(a==='disable')return cfm({ic:'power',tone:'bad',title:'Выключить пользователя',sub:'<b>'+esc(u.un)+'</b>',rows:[['power','Статус',stInfo(u).t,'Выключен']],notes:[['ban','bad','Подписка перестанет работать','до включения']],hint:'Срок и трафик не меняются',ok:'Выключить',danger:true,onOk:function(){runOne('ua_act',one,'Выключен · '+u.un);}});
 if(a==='enable')return cfm({ic:'power',tone:'ok',title:'Включить пользователя',sub:'<b>'+esc(u.un)+'</b>',rows:[['power','Статус','Выключен',expMs(u)<now()?'Истёк':'Активен']],notes:expMs(u)<now()?[['alert','warn','Срок уже прошёл','продлите, чтобы подписка заработала']]:[],ok:'Включить',onOk:function(){runOne('ua_act',one,'Включён · '+u.un);}});
 if(a==='revoke')return cfm({ic:'key',tone:'warn',title:'Новые ключи',sub:'<b>'+esc(u.un)+'</b>',notes:[['link','info','Ссылка остаётся прежней','меняются пароли VLESS, Trojan, Shadowsocks'],['refresh','warn','Клиенту нужно обновить подписку','старые конфиги перестанут работать']],ok:'Выпустить',onOk:function(){runOne('ua_act',one,'Ключи перевыпущены · '+u.un);}});
 if(a==='del')return cfm({ic:'trash',tone:'bad',title:'Удалить пользователя',sub:'<b>'+esc(u.un)+'</b> · из панели',notes:[['alert','bad','Это необратимо','ссылка перестанет работать сразу'],['layers','info','Прослойка подчистит своё','оверрайды, доп-подписку, WG/AWG, грейс']],ok:'Удалить',danger:true,onOk:function(){busy(true);post('ua_act',{su:u.su,act:'delete'}).then(function(d){busy(false);if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка','Панель не приняла');return;}cfClose();U=U.filter(function(x){return x.su!==u.su;});closeCard(true);toast('Удалён · '+u.un);render();});}});
}
function doAction(a,u){
 if(a==='open')return openCard(u,'ov');
 if(a==='edit'||a==='devs'){var to=a==='edit'?'edit':'dev';if(CARD&&!CARD.create&&CARD.u.su===u.su){if(CARD.tab!==to)cardGo(to);return;}return openCard(u,to);}
 if(a==='qcfg')return qkEdit();
 if(a==='copy')return copy(u.lk,'Ссылка подписки скопирована');
 if(a==='qr')return openQr(u);
 if(a==='ext30')return extend(u,30);
 if(a==='ext')return pickExtend(u);
 if(a==='addsub')return pickAddsub(u);
 if(a==='nolog'){var on=!C.nl[u.su];post('toggle_nolog',{short_uuid:u.su,nolog:on?'1':'0'}).then(function(d){if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка');if(CARD)drawCard();return;}if(d.nolog)C.nl[u.su]=1;else delete C.nl[u.su];if(CARD&&CARD.mw&&CARD.u.su===u.su)CARD.mw.nolog=!!d.nolog;toast(d.nolog?'Запросы '+u.un+' скрыты из лога':'Запросы '+u.un+' снова в логе');if(CARD)drawCard();});return;}
 if(['reset','disable','enable','revoke','del'].indexOf(a)>-1)return act(u,a);
}
function openPick(t,html){$('uxPickT').textContent=t;$('uxPickB').innerHTML=html;$('uxPickOv').classList.add('open');applyRo($('uxPickB'));}
function closePick(){$('uxPickOv').classList.remove('open');}
function pickExtend(u){
 openPick('Продлить · '+u.un,
  '<div class="ux-pre" style="margin:0 0 .9rem">'+[[30,'+1 месяц'],[90,'+3 месяца'],[180,'+6 месяцев'],[365,'+1 год']].map(function(p){return '<button type="button" class="wb" data-days="'+p[0]+'">'+p[1]+'</button>';}).join(' ')+'</div>'+
  '<label for="uxPkD" style="font-size:.84rem;color:var(--muted);font-weight:600">Своё число дней</label><div style="display:flex;gap:.5rem;margin-top:.35rem"><input type="number" id="uxPkD" min="1" value="14" style="margin:0;max-width:9rem"><button type="button" class="btn" id="uxPkGo">Продлить</button></div>'+
  '<p class="muted" style="font-size:.8rem;margin:.8rem 0 0">Истёкшим — от сегодня, остальным — от даты окончания.</p>');
 $('uxPickB').onclick=function(e){var b=e.target.closest('[data-days]');if(b){closePick();extend(u,+b.dataset.days);}if(e.target.id==='uxPkGo'){var d=parseInt($('uxPkD').value,10);if(d>0){closePick();extend(u,d);}}};
}
function pickAddsub(u){
 var cur=C.as[u.su]||'';
 openPick('Доп-подписка · '+u.un,'<p class="muted" style="margin-top:0;font-size:.86rem">Серверы второй подписки подмешаются в ссылку этого пользователя. Его ссылка не меняется.</p><input type="text" id="uxPkU" placeholder="https://…/sub/…" spellcheck="false" style="width:100%;font-family:ui-monospace,monospace;font-size:.82rem;margin:0" value="'+esc(cur)+'"><div class="ux-err" id="uxPkE"></div><div style="display:flex;gap:.6rem;margin-top:1rem"><button type="button" class="btn" id="uxPkGo">Сохранить</button>'+(cur?'<button type="button" class="btn ghost" id="uxPkDel">Отвязать</button>':'')+'</div>');
 $('uxPickB').onclick=function(e){
  if(e.target.id==='uxPkGo'){var v=$('uxPkU').value.trim();if(!/^https?:\/\//i.test(v)){$('uxPkE').textContent='Адрес должен начинаться с http:// или https://';return;}post('addsub_map_set',{short_uuid:u.su,url:v}).then(function(d){if(!d.ok){$('uxPkE').textContent=d.error||'Не сохранилось';return;}C.as[u.su]=v;if(CARD&&CARD.mw&&CARD.u.su===u.su)CARD.mw.addsub=v;closePick();toast('Доп-подписка привязана');if(CARD)drawCard();});}
  if(e.target.id==='uxPkDel'){post('addsub_map_del',{short_uuid:u.su}).then(function(d){if(!d.ok){$('uxPkE').textContent=d.error||'Не получилось';return;}delete C.as[u.su];if(CARD&&CARD.mw&&CARD.u.su===u.su)CARD.mw.addsub='';closePick();toast('Доп-подписка отвязана');if(CARD)drawCard();});}
 };
}
var QRP=null;
function qrLib(){if(window.qrcode)return Promise.resolve();if(!QRP)QRP=new Promise(function(res,rej){var s=document.createElement('script');s.src=C.qr;s.onload=res;s.onerror=function(){QRP=null;rej();};document.head.appendChild(s);});return QRP;}
function qrSvg(t){var q=qrcode(0,'M');q.addData(t);q.make();return q.createSvgTag({cellSize:4,margin:0,scalable:true});}
function openQr(u){if(!u.lk)return;qrLib().then(function(){$('uxQrBox').innerHTML=qrSvg(u.lk);$('uxQrT').textContent='QR-код · '+u.un;$('uxQrL').textContent=u.lk;$('uxQrCopy').onclick=function(){copy(u.lk,'Ссылка подписки скопирована');};$('uxQrOv').classList.add('open');},function(){if(window.uiAlert)uiAlert('Не загрузился генератор QR-кода');});}

var QK=C.quick||[],QK_MAX=8,QE=null,QE_TRIED=false;
function cap(s){s=String(s||'');return s.charAt(0).toUpperCase()+s.slice(1);}
function qkSteps(p){return (p.tm?1:0)+(p.hw?1:0)+(p.tl?1:0)+(p.rs?1:0);}
function qkTxt(p,short){var a=[];
 if(p.tm)a.push('+'+p.tm+' '+(p.tu==='d'?(short?'дн':plural(p.tm,'день','дня','дней')):(short?'мес':plural(p.tm,'месяц','месяца','месяцев'))));
 if(p.hw)a.push('+'+p.hw+' '+(short&&a.length?'устр.':plural(p.hw,'устройство','устройства','устройств')));
 if(p.tl)a.push('+'+p.tl+' ГБ');
 if(p.rs)a.push(a.length?'сброс трафика':'Сброс трафика');
 return a;}
function qkLabel(p){return String(p.n||'').trim()||qkTxt(p,true).join(' · ');}
function qkFull(p){return cap(qkTxt(p,false).join(' · '));}
function qkIco(p){if(qkSteps(p)>1)return 'zap';if(p.tm)return 'calp';if(p.hw)return 'dev';if(p.tl)return 'wave';return 'reset';}
// Календарный месяц: 31 января + 1 мес = последний день февраля, а не 3 марта.
function addMonC(ts,m){var d=new Date(ts),day=d.getDate();d.setDate(1);d.setMonth(d.getMonth()+m);d.setDate(Math.min(day,new Date(d.getFullYear(),d.getMonth()+1,0).getDate()));return d.getTime();}
// В грейсе шаги считаются от запомненного тарифа: при продлении вернётся он.
function qkBase(u){var g=gInfo(u);return g?{hw:g.hw,tl:g.tl,ex:g.ex!==null?(g.ex||''):u.ex}:{hw:u.hw,tl:u.tl,ex:u.ex};}
function qkHw(u){var b=qkBase(u);return hwEff({hw:b.hw,ex:b.ex});}
function qkHwWhy(u){var b=qkBase(u);if(b.hw===0)return 'устройства без лимита';return qkHw(u).txt==='выключен в панели'?'лимит устройств выключен в панели':'лимит устройств неизвестен';}
function qkAvail(u,p){
 if((p.tm||p.hw||p.tl)&&!canW('users:update'))return{off:roTip('users:update')};
 if(p.rs&&!canW('users:reset-traffic'))return{off:roTip('users:reset-traffic')};
 if(isGr(u)&&!p.tm&&(p.hw||p.tl))return{off:'В грейсе сначала продлите срок — вернётся прежний тариф'};
 var left=(p.tm?1:0)+(p.rs?1:0),why=[];
 if(p.hw){if(qkHw(u).lim)left++;else why.push(qkHwWhy(u));}
 if(p.tl){if(qkBase(u).tl)left++;else why.push('трафик без лимита');}
 return left?{}:{off:cap(why.join(', '))};
}
function qkPlan(u,p){
 var g=gInfo(u),rows=[],notes=[],f={},nx={},rsS=false;
 if(p.tm){
  var b=g?now():Math.max(now(),expMs(u)),ne=p.tu==='d'?b+p.tm*DAY:addMonC(b,p.tm);
  if(g)f=graceRestore(u);
  f.expireAt=Math.round(ne/1000);nx.exp=ne;
  rows.push(['cal','Срок',u.exp?fd(expMs(u)):'—',fd(ne)]);
  if(g){notes.push(['hour','vio','Грейс завершится','прежний тариф вернётся']);rsS=!!(p.rs||C.reset||u.st==='LIMITED');}
  if(u.st==='DISABLED')notes.push(['power','warn','Останется выключенным','включите отдельно']);
  else if(!g&&u.st==='EXPIRED')notes.push(['check','ok','Станет «Активен»','срок — от сегодня']);
  if(fcPend(u.su))notes.push(['hour','info','Отсчёт от подключения отменится','срок будет таким, как здесь']);
 }
 if(p.hw){var e=qkHw(u);
  if(e.lim){var nh=e.lim+p.hw,cur=hwEff(u);f.hwidDeviceLimit=nh;nx.hw=nh;rows.push(['dev','Лимит устройств',esc(cur.lim?String(cur.lim):cur.txt),String(nh)]);if(qkBase(u).hw==null)notes.push(['info','info','Лимит станет своим','сейчас '+esc(e.d)+' — '+e.lim]);}
  else notes.push(['alert','warn','Лимит устройств не меняется',esc(qkHwWhy(u))]);}
 if(p.tl){var t0=qkBase(u).tl;
  if(t0){var nt=t0+p.tl*GB;f.trafficLimitBytes=nt;nx.tl=nt;rows.push(['wave','Лимит трафика',u.tl?fb(u.tl):'без лимита',fb(nt)]);}
  else notes.push(['alert','warn','Лимит трафика не меняется','трафик без лимита']);}
 if(p.rs||rsS){rows.push(['reset','Использовано',fb(u.used),'0 Б']);nx.used=0;if(u.st==='LIMITED')notes.push(['check','ok','Статус «Лимит» снимется','']);}
 var hint=p.tm?(g||expMs(u)<now()?'Срок считается от сегодня':'Срок прибавляется к дате окончания'):(qkSteps(p)===1&&p.rs?'Лимит и срок не меняются':'Срок не меняется');
 return{rows:rows,notes:notes,f:f,nx:nx,rsS:rsS,hint:hint};
}
var QK_ED='Недоступно на вкладке «Изменить»';
function qkBar(u){
 var ed=CARD&&CARD.tab==='edit',dis=ed?' aria-disabled="true" data-tip="'+esc(QK_ED)+'"':'';
 if(!QK.length)return '<div class="ux-qa"><button type="button" class="wb sm" data-a="qcfg"'+dis+'>'+ico('sliders')+'Быстрые действия</button></div>';
 return '<div class="ux-qa">'+QK.map(function(p,i){var a=ed?{off:QK_ED}:qkAvail(u,p),tip=a.off||(String(p.n||'').trim()||qkSteps(p)>1?qkFull(p):'');return '<button type="button" class="ux-qc" data-q="'+i+'"'+(a.off?' aria-disabled="true"':'')+(tip?' data-tip="'+esc(tip)+'"':'')+'>'+ico(qkIco(p),14)+'<span>'+esc(qkLabel(p))+'</span></button>';}).join('')+
  '<button type="button" class="ux-ib" data-a="qcfg" aria-label="Настроить быстрые действия"'+(dis||' data-tip="Настроить быстрые действия"')+'>'+ico('sliders')+'</button></div>';
}
function qkPv(i){
 if(!CARD||CARD.create||CARD.tab!=='ov')return;
 var p=i===null?null:QK[i],pv=p&&!qkAvail(CARD.u,p).off?qkPlan(CARD.u,p).nx:null;
 if(!pv&&!CARD.pv)return;
 CARD.pv=pv;var w=$('uxDkW');if(w)w.innerHTML=dkHtml(CARD.u);
}
function qkRun(u,i){
 var p=QK[i];if(!p)return;
 var a=CARD&&CARD.tab==='edit'?{off:QK_ED}:qkAvail(u,p);if(a.off){toast(a.off);return;}
 if(CARD&&CARD.pv){CARD.pv=null;var w=$('uxDkW');if(w)w.innerHTML=dkHtml(u);}
 var pl=qkPlan(u,p),nm=String(p.n||'').trim();
 cfm({ic:qkIco(p),title:nm||qkFull(p),sub:'<b>'+esc(u.un)+'</b>'+(nm?' · '+esc(qkFull(p)):''),rows:pl.rows,notes:pl.notes,hint:pl.hint,ok:'Применить',onOk:function(){qkApply(u,p,pl);}});
}
function qkApply(u,p,pl){
 var su=u.su,un=u.un;
 var fin=function(warn,title){busy(false);cfClose();if(warn&&window.uiAlert)uiAlert(warn,title);else toast(qkLabel(p)+' · '+un);render();if(CARD)drawCard();};
 var reset=function(saved,w0){post('ua_act',{su:su,act:'reset'}).then(function(r){if(r.ok&&r.user)putUser(r.user,r.mw,su);if(r.ok)fin(w0||r.warn||'');else fin((saved?'Сохранено, но трафик не сбросился: ':'')+(r.error||'Ошибка'),saved?'':'Панель не приняла');});};
 busy(true);
 if(!Object.keys(pl.f).length)return reset(false,'');
 post('ua_save',{su:su,fields:JSON.stringify(pl.f),upd:u.upd,reset:pl.rsS?'1':''}).then(function(d){
  if(!d.ok){busy(false);if(d.conflict&&d.user){cfClose();putUser(d.user,d.mw,su);render();if(CARD)drawCard();}if(window.uiAlert)uiAlert(d.conflict?'Пользователя изменили, пока страница была открыта. Данные обновлены — проверьте и повторите.':(d.error||'Ошибка'),d.conflict?'Данные устарели':'Панель не приняла');return;}
  if(d.user)putUser(d.user,d.mw,su);
  // Сброс внутри сохранения делается, только если грейс закрыл этот же запрос.
  if(p.rs&&!d.grace_closed)return reset(true,d.warn||'');
  fin(d.warn||'');
 });
}
function qkEdit(){closeMenu();QE=JSON.parse(JSON.stringify(QK));QE_TRIED=false;$('uxQkI').innerHTML=ico('sliders',20);$('uxQkH').innerHTML=ico('info',14)+'Пустое поле — не меняется. Месяц — календарный.';qkEdDraw();$('uxQkOv').classList.add('open');}
function qkEdClose(){$('uxQkOv').classList.remove('open');QE=null;}
function qkErr(p){if(!qkSteps(p))return['tm','Выберите хотя бы одно изменение'];if(p.tm>(p.tu==='d'?3650:120))return['tm',p.tu==='d'?'Срок — не больше 3650 дней':'Срок — не больше 120 месяцев'];if(p.hw>100)return['hw','Устройств — не больше 100'];if(p.tl>100000)return['tl','Трафик — не больше 100 000 ГБ'];return null;}
function qkFl(ic,t,inner){return '<div class="f"><div class="lb">'+ico(ic,12)+t+'</div><div class="fi">'+inner+'</div></div>';}
function qkRow(p,i){
 var num=function(f,v,mx,l){return '<input type="number" min="0" max="'+mx+'" step="1" inputmode="numeric" data-f="'+f+'" data-i="'+i+'" value="'+(v||'')+'" placeholder="0" aria-label="'+l+'">';};
 var er=QE_TRIED&&qkErr(p);
 return '<div class="ux-qkr'+(er?' err':'')+'" data-i="'+i+'"><div class="l1"><div class="mv"><button type="button" class="ux-ib" data-mv="-1" data-i="'+i+'"'+(i?'':' disabled')+' aria-label="Выше">'+ico('up')+'</button><button type="button" class="ux-ib" data-mv="1" data-i="'+i+'"'+(i<QE.length-1?'':' disabled')+' aria-label="Ниже">'+ico('down')+'</button></div>'+
  '<input type="text" class="nmi" data-f="n" data-i="'+i+'" value="'+esc(p.n)+'" placeholder="'+esc(qkTxt(p,true).join(' · ')||'Название')+'" maxlength="24" aria-label="Название">'+
  '<span class="ux-qc pv" data-pv>'+ico(qkIco(p),14)+'<span>'+esc(qkLabel(p)||'—')+'</span></span>'+
  '<button type="button" class="ux-ib bad" data-del="'+i+'" aria-label="Удалить действие" data-tip="Удалить действие">'+ico('trash')+'</button></div><div class="l2">'+
  qkFl('cal','Срок','<span class="pre">+</span>'+num('tm',p.tm,p.tu==='d'?3650:120,'Срок')+'<span class="us"><button type="button" data-tu="d" data-i="'+i+'" class="'+(p.tu==='d'?'on':'')+'">дн</button><button type="button" data-tu="m" data-i="'+i+'" class="'+(p.tu!=='d'?'on':'')+'">мес</button></span>')+
  qkFl('dev','Устройства','<span class="pre">+</span>'+num('hw',p.hw,100,'Устройства')+'<span class="u">шт</span>')+
  qkFl('wave','Лимит трафика','<span class="pre">+</span>'+num('tl',p.tl,100000,'Лимит трафика')+'<span class="u">ГБ</span>')+
  '<div class="f"><div class="lb">'+ico('reset',12)+'Трафик</div><label class="fi sw">Сбросить<span class="switch sm"><input type="checkbox" data-f="rs" data-i="'+i+'"'+(p.rs?' checked':'')+'><span class="sl"></span></span></label></div>'+
  '</div><div class="er">'+ico('alert',14)+'<span>'+(er?esc(er[1]):'')+'</span></div></div>';
}
function qkEdDraw(){
 $('uxQkB').innerHTML='<div class="ux-qkl">'+QE.map(qkRow).join('')+'</div>'+(QE.length?'':'<div class="ux-qke">Список пуст — в карточке останется только кнопка настройки.</div>')+
  '<button type="button" class="ux-qkadd" data-qk="add"'+(QE.length>=QK_MAX?' disabled':'')+'>'+ico('plus')+(QE.length>=QK_MAX?'Не больше '+QK_MAX+' действий':'Добавить действие')+'</button>';
}
function qkSync(i){
 var r=$('uxQkB').querySelector('.ux-qkr[data-i="'+i+'"]'),p=QE&&QE[i];if(!r||!p)return;
 var er=QE_TRIED&&qkErr(p);r.classList.toggle('err',!!er);r.querySelector('.er span').textContent=er?er[1]:'';
 r.querySelector('[data-pv]').innerHTML=ico(qkIco(p),14)+'<span>'+esc(qkLabel(p)||'—')+'</span>';
 r.querySelector('.nmi').placeholder=qkTxt(p,true).join(' · ')||'Название';
}
function qkSave(){
 var bad=-1;
 QE.forEach(function(p,i){p.n=String(p.n||'').trim();p.rs=p.rs?1:0;if(bad<0&&qkErr(p))bad=i;});
 if(bad>-1){QE_TRIED=true;qkEdDraw();var r=$('uxQkB').querySelectorAll('.ux-qkr')[bad];r.scrollIntoView({block:'nearest'});r.querySelector('[data-f="'+qkErr(QE[bad])[0]+'"]').focus();return;}
 var ok=$('uxQkOk');ok.disabled=true;
 post('users_quick',{list:JSON.stringify(QE)}).then(function(d){ok.disabled=false;if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка','Не сохранилось');return;}QK=d.list||[];C.quick=QK;qkEdClose();toast('Быстрые действия сохранены');if(CARD&&!CARD.create)drawCard();});
}

var CARD=null;
function openCard(u,tab){CARD={u:u,tab:tab||'ov',create:false,F:null,restore:true,resetTr:!!C.reset,mw:null,devs:null,hist:null,sess:null,live:null,usage:null,ud:30,seq:0};drawCard();$('uxOv').classList.add('open');document.documentElement.style.overflow='hidden';cardPush();refreshCard();}
function refreshCard(){if(!CARD||CARD.create)return;var su=CARD.u.su,s=++CARD.seq;loadMeta().then(function(){if(CARD&&!CARD.create&&CARD.seq===s){var f=$('uxForm'),sc=f?f.scrollTop:0;drawCard();f=$('uxForm');if(f)f.scrollTop=sc;}});getj('ua_user','&su='+encodeURIComponent(su)).then(function(d){if(!CARD||CARD.create||CARD.u.su!==su)return;if(d.ok){putUser(d.user,d.mw);hvRedraw();if(CARD.tab==='edit'&&CARD.F&&CARD.O&&CARD.O.upd!==d.user.upd&&!diffList().length)CARD.F=null;if(CARD.tab!=='edit'||!CARD.F)drawCard();render();}else{CARD.err=d.error;if(CARD.tab!=='edit')drawCard();}});}
function openCreate(){CARD={u:null,tab:'edit',create:true,F:null,done:null};drawCard();$('uxOv').classList.add('open');document.documentElement.style.overflow='hidden';cardPush();loadMeta().then(function(){if(CARD&&CARD.create&&!CARD.done){var sc=$('uxForm')?$('uxForm').scrollTop:0;drawCard();if($('uxForm'))$('uxForm').scrollTop=sc;}});setTimeout(function(){var i=$('fUser');if(i)i.focus();},60);}
function closeCard(force){
 if(!CARD)return;
 if(!force&&CARD.tab==='edit'&&!CARD.done&&CARD.F&&diffList().length){cfm({ic:'alert',tone:'warn',title:'Закрыть без сохранения?',sub:'изменения в форме пропадут',ok:'Закрыть',danger:true,onOk:function(){cfClose();closeCard(true);}});return;}
 $('uxOv').classList.remove('open');document.documentElement.style.overflow='';document.body.style.overflow='';CARD=null;
 if(cardPushed){cardPushed=false;history.back();}
}
function cardGo(to){if(CARD.tab==='edit'&&to!=='edit'&&CARD.F&&diffList().length){cfm({ic:'alert',tone:'warn',title:'Уйти без сохранения?',sub:'изменения в форме пропадут',ok:'Уйти',danger:true,onOk:function(){cfClose();CARD.F=null;CARD.tab=to;drawCard();}});return;}
 CARD.tab=to;if(to==='edit'){CARD.F=null;CARD.restore=true;CARD.touched={};}drawCard();if((to==='edit'||to==='ov')&&CARD.mw&&(CARD.mw.hv||[]).length)hvFresh();}
var cardPushed=false;
function cardPush(){if(!cardPushed&&matchMedia('(max-width:900px)').matches){history.pushState({uxCard:1},'');cardPushed=true;}}
if(history.state&&history.state.uxCard)history.replaceState(null,'');
window.addEventListener('popstate',function(){
 if(!cardPushed)return;cardPushed=false;if(!CARD)return;
 var dlg=document.getElementById('uiDlg');
 if(dlg&&dlg.classList.contains('open')){}
 else if($('uxQkOv').classList.contains('open'))qkEdClose();
 else if($('uxCfOv').classList.contains('open'))cfClose();
 else if($('uxMenu').classList.contains('open'))closeMenu();
 else if($('uxCols').classList.contains('open'))closeCols();
 else if(anmOpen())closeAnM();
 else if($('uxPickOv').classList.contains('open'))closePick();
 else if($('uxQrOv').classList.contains('open'))$('uxQrOv').classList.remove('open');
 else closeCard();
 if(CARD)cardPush();
});
function head(u){
 var off=u.st==='DISABLED',ini=u.un.replace(/[^a-zA-Zа-яА-Я0-9]/g,'').slice(0,2)||'?',lk=function(t){return u.lk?' data-tip="'+t+'"':' disabled data-tip="Не задан адрес зеркала"';};
 return '<div class="ux-dh"><div class="r1"><div class="ux-av">'+esc(ini)+'</div><div class="nmw"><div class="nm">'+esc(u.un)+' '+pill(u)+(u.tag?' <span class="ux-tag">'+esc(u.tag)+'</span>':'')+'</div>'+
  '<div class="id"><code data-copy="'+esc(u.su)+'" data-tip="shortUuid — нажмите, чтобы скопировать">'+esc(u.su)+'</code>'+(u.id?'<span>ID '+esc(u.id)+'</span>':'')+'</div></div>'+
  '<div class="ux-ha"><button type="button" class="ux-ib ux-hm" data-a="copy" aria-label="Скопировать ссылку подписки"'+lk('Скопировать ссылку подписки')+'>'+ico('link')+'</button>'+
  '<button type="button" class="ux-ib ux-hm" data-a="qr" aria-label="QR-код подписки"'+lk('QR-код подписки')+'>'+ico('qr')+'</button>'+
  '<button type="button" class="ux-ib ux-hm '+(off?'ok':'bad')+'" data-a="'+(off?'enable':'disable')+'" data-w="'+(off?'users:enable':'users:disable')+'" aria-label="'+(off?'Включить':'Выключить')+'" data-tip="'+(off?'Включить':'Выключить')+'">'+ico('power')+'</button>'+
  '<button type="button" class="ux-ib" data-a="menu" aria-label="Ещё действия" data-tip="Ещё действия">'+ico('more')+'</button><span class="sep"></span>'+
  '<button type="button" class="ux-ib x" data-close aria-label="Закрыть">'+ico('x',18)+'</button></div></div>'+qkBar(u)+'</div>'+
  '<div class="ux-tabs" role="tablist">'+[['ov','Обзор'],['edit','Изменить'],['dev','Устройства'],['sess','Сессии'],['anom','Аномалии'],['usage','Трафик'],['hist','История']].filter(function(t){return ((t[0]!=='sess'&&t[0]!=='anom')||SESS)&&(t[0]!=='usage'||USG);}).map(function(t){var sf=t[0]==='anom'?sesFlag(u):null;return '<button type="button" role="tab" data-tab="'+t[0]+'" class="'+(CARD.tab===t[0]?'on':'')+'"'+(t[0]==='edit'&&!canW('users:update')?' disabled data-tip="'+esc(roTip('users:update'))+'"':'')+'>'+t[1]+(sf?'<span class="n '+(sf.lvl==='bad'?'b':'w')+'">'+sf.n+'</span>':'')+'</button>';}).join('')+'</div>';
}
// Карточка перерисовывается целиком: ряд вкладок сохраняет прокрутку, выбранная вкладка остаётся на виду.
function tabsKeep(dr,sl){
 var t=dr.querySelector('.ux-tabs'),b=t&&t.querySelector('button.on');if(!t)return;
 t.scrollLeft=sl;if(!b)return;
 var r=b.getBoundingClientRect(),q=t.getBoundingClientRect();
 if(r.left<q.left)t.scrollLeft-=q.left-r.left+8;else if(r.right>q.right)t.scrollLeft+=r.right-q.right+8;
}
function drawCard(){
 if(!CARD)return;
 var dr=$('uxDr'),u=CARD.u;
 var tb=dr.querySelector('.ux-tabs'),tsl=tb?tb.scrollLeft:0;
 if(CARD.create){dr.innerHTML=CARD.done?createDone():formHtml(true);if(!CARD.done)bindForm(true);applyRo(dr);if(CARD.done)qrLib().then(function(){var b=$('uxOkQr');if(b&&CARD&&CARD.done)b.innerHTML=qrSvg(CARD.done.lk);},function(){});return;}
 if(CARD.tab==='edit'){dr.innerHTML=head(u)+formHtml(false);tabsKeep(dr,tsl);bindForm(false);applyRo(dr);return;}
 var h=head(u)+'<div class="ux-db">'+(CARD.err?'<div class="ux-warn">'+esc(CARD.err)+'</div>':'');
 if(CARD.tab==='ov')h+=ovHtml(u);
 else if(CARD.tab==='dev')h+=devHtml(u);
 else if(CARD.tab==='sess')h+=sessHtml(u);
 else if(CARD.tab==='anom')h+=anomHtml(u);
 else if(CARD.tab==='usage')h+=usageHtml(u);
 else h+=histHtml(u);
 dr.innerHTML=h+'</div>';tabsKeep(dr,tsl);applyRo(dr);
 if((CARD.tab==='dev'||CARD.tab==='ov')&&CARD.devs===null)loadDevs();
 if(CARD.tab==='ov'&&CARD.sess===null&&SESS&&SESS.on)loadSess();
 if(CARD.tab==='hist'&&CARD.hist===null)loadHist();
 if(CARD.tab==='usage'){if(CARD.usage===null)loadUsage();else uhlApply();}
 if(CARD.tab==='sess'){if(CARD.sess===null)loadSess();if(CARD.live===null)loadLive();}
 if(CARD.tab==='anom'&&CARD.sess===null)loadSess();
}
function graceRows(u,g){
 var tl=function(b,s){return(b?fb(b):'без лимита')+(STRAT_S[s]?', сброс: '+STRAT_S[s]:'');};
 var R=[['Сквады',u.sq.map(sqName).join(', ')||'—',g.sq.map(sqName).join(', ')||'—'],['Трафик',tl(u.tl,u.ts),tl(g.tl,g.ts)],['Устройства',hwTxt(u.hw),hwTxt(g.hw)]];
 if(g.ex!==null)R.push(['Внешний сквад',exName(u.ex)||'нет',exName(g.ex)||'нет']);
 return '<div class="ux-rt">'+R.map(function(r){return '<span class="k">'+r[0]+'</span><span class="a">'+esc(r[1])+'</span><span class="ar">→</span><span class="b">'+esc(r[2])+'</span>';}).join('')+'</div>';
}
function dkHtml(u){
 var e=expMs(u),nx=CARD.pv||{},pv=function(k){return CARD.pv&&k.some(function(x){return x in nx;})?' pvw':'';};
 var tl=('tl' in nx)?nx.tl:u.tl,used=('used' in nx)?nx.used:u.used,pc=tl?Math.min(100,used/tl*100):0,bc=tl?(pc>=100?'lv-b':(pc>=80?'lv-w':'')):'lv-i',he=hwEff(u);
 var trP=pv(['tl','used']),exP=pv(['exp']),hwP=pv(['hw']);
 var trD=trP?'→ '+fb(used)+(tl?' из '+fb(tl):''):(u.tl?'из '+fb(u.tl):'без лимита')+(STRAT_S[u.ts]?' · '+STRAT_S[u.ts]:'');
 return '<div class="ux-dk'+(SESS&&SESS.on?' ux-dk5':'')+'">'+
  (USG?'<div class="go'+trP+'" data-tab="usage" role="button" tabindex="0" data-tip="Открыть трафик по дням"><div class="k">Трафик'+ico('chev',13)+'</div>':'<div class="'+trP.trim()+'"><div class="k">Трафик</div>')+'<div class="v">'+fb(u.used)+'</div><div class="d">'+trD+'</div><div class="ux-bar '+bc+'"><i style="width:'+(tl?pc.toFixed(1):100)+'%"></i></div></div>'+
  '<div class="'+exP.trim()+'"><div class="k">Истекает</div><div class="v">'+(u.exp?fd(e):'—')+'</div>'+(exP?'<div class="d">→ '+fd(nx.exp)+' · '+rel(nx.exp)+'</div>':'<div class="d" style="color:'+(e<now()?'var(--c-bad-fg)':(e-now()<7*DAY?'var(--c-warn-fg)':'var(--muted)'))+'">'+(u.exp?rel(e):'')+'</div>')+'</div>'+
  '<div class="go'+hwP+'" data-tab="dev" role="button" tabindex="0" data-tip="Открыть список устройств"><div class="k">Устройства'+ico('chev',13)+'</div><div class="v">'+(CARD.devs?CARD.devs.length:'…')+(he.lim?' / '+he.lim:'')+'</div><div class="d">'+(hwP?'→ лимит '+nx.hw:'лимит: '+esc(he.d))+'</div></div>'+
  (SESS&&SESS.on?sessTile(u)+anomTile(u):'<div><div class="k">Онлайн</div><div class="v" style="font-size:.98rem">'+(u.on?ago(u.on*1000):'—')+'</div><div class="d">'+(u.node?esc(nodeName(u.node)||'нода '+u.node.slice(0,8)):'не подключался')+'</div></div>')+'</div>';
}
function ovHtml(u){
 var h='',e=expMs(u),mw=CARD.mw,g=isGr(u)?gInfo(u):null,fc=C.fc[u.su]||null;
 if(fc&&fc.at){
  h+='<div class="ux-gb ux-fcb bad"><div class="h">'+ico('alert',18)+'Срок от подключения не записан</div><p>Подключился '+fdt(fc.at*1000)+', срок '+esc(durTxt(fc.dur))+' должен идти до <b>'+fdt((fc.at+fc.dur)*1000)+'</b>, но панель не приняла: '+esc(fc.err||'ошибка')+'</p>'+
  '<div class="acts"><button type="button" class="wb pri sm" data-a="fcretry" data-w="users:update">'+ico('refresh')+'Записать срок</button><button type="button" class="wb sm" data-a="fccancel">Отменить</button></div></div>';
 }else if(fcPend(u.su)){
  h+='<div class="ux-gb ux-fcb"><div class="h">'+ico('hour',18)+'Ждёт первого подключения</div><p>Подписка на <b>'+esc(durTxt(fc.dur))+'</b> — отсчёт пойдёт с первого подключения. Ждём до <b>'+fdt(fc.until*1000)+'</b> · '+rel(fc.until*1000)+'; не подключится — истечёт как обычно.</p>'+
  '<div class="acts"><button type="button" class="wb sm" data-a="fccancel">Отменить отсчёт</button><button type="button" class="qh" data-help="firstconn" aria-label="Справка: срок с первого подключения">?</button></div></div>';
 }
 if(g){
  h+='<div class="ux-gb"><div class="h">'+ico('hour',18)+'В грейсе до '+fdt(g.until*1000)+' · '+rel(g.until*1000)+'</div>'+
  '<p>'+(g.oexp?'Подписка истекла '+fdt(g.oexp*1000)+'. ':'')+'При продлении вернётся прежний тариф:</p>'+graceRows(u,g)+
  '<div class="acts"><button type="button" class="wb pri sm" data-a="restore" data-w="users:update">'+ico('back')+'Вернуть тариф и продлить…</button></div></div>';
 }
 h+='<div id="uxDkW">'+dkHtml(u)+'</div>';
 var sqs=u.sq.map(function(id){return '<span class="ux-sq'+(id===GSQ?' gr':'')+'">'+esc(sqName(id))+'</span>';}).join(' ');
 var emp='<span class="m">—</span>',cell=function(k,v,o){o=o||{};return '<div class="c'+(o.w?' w':'')+'"><div class="k">'+k+'</div><div class="v">'+(v||emp)+(o.cp?'<button type="button" class="ux-cpb" data-copy="'+esc(o.cp)+'" aria-label="Скопировать" data-tip="Скопировать">'+ico('copy',13)+'</button>':'')+'</div></div>';};
 var eb=canW('users:update')?'<button type="button" class="ux-sl" data-tab="edit">':'<button type="button" class="ux-sl" disabled data-tip="'+esc(roTip('users:update'))+'">';
 var ud=u.upd?Date.parse(u.upd):NaN;
 h+='<div class="ux-sect">Панель<span class="sp"></span>'+eb+ico('edit',13)+'Изменить</button></div><div class="ux-pc">'+
  cell('Внутренние сквады',sqs)+cell('Внешний сквад',u.ex?esc(exName(u.ex)):'')+cell('Сброс трафика',esc((STRAT.filter(function(x){return x[0]===u.ts;})[0]||['',u.ts])[1]))+
  cell('Telegram ID',u.tg?'<code>'+esc(u.tg)+'</code>':'',{cp:u.tg?String(u.tg):''})+cell('Email',u.em?'<span>'+esc(u.em)+'</span>':'',{cp:u.em||''})+cell('Трафик за всё время',fb(u.life))+
  cell('Создан',u.cr?fd(u.cr*1000):'')+cell('Первое подключение',u.first?fdt(u.first*1000):'')+cell('Изменён',isNaN(ud)?'':'<span data-tip="'+esc(fdt(ud))+'">'+cap(ago(ud))+'</span>')+
  (u.desc?cell('Описание',esc(u.desc),{w:1}):'')+'</div>';
 var lo='<span class="m">загрузка…</span>';
 var blk=mw?(mw.ov||[]).some(function(o){return o.r==='blocked';}):!!C.ovb[u.su];
 var sv=blk?['Заглушка — блок в оверрайдах','bad','ban']:(g&&u.st==='ACTIVE'?['Конфиги грейс-сквада','vio','hour']:(u.st==='ACTIVE'?['Конфиг панели','ok','layers']:['Ответ панели — подписка не активна','warn','alert']));
 var lr=mw&&mw.last,decL={blocked:['блок','st-bad'],expired:['истёк','st-bad'],grace:['грейс','st-vio'],error:['ошибка','st-warn'],hwid_limit:['лимит HWID','st-warn'],hwid_none:['нет HWID','st-warn']},dc=lr&&decL[lr.dec];
 var as=mw?mw.addsub:(C.as[u.su]||''),nl=mw?mw.nolog:!!C.nl[u.su],nov=mw?(mw.ov||[]).length:0;
 var wg=mw?(mw.wg.m?'Ручная привязка'+(mw.wg.a?' и из пула: '+mw.wg.a:''):(mw.wg.a?'Из пула: '+mw.wg.a:'<span class="m">не выдаётся</span>')):lo;
 var row=function(ic,tn,k,v,sub,act){return '<div class="r"><span class="i'+(tn?' tn-'+tn:'')+'">'+ico(ic)+'</span><div class="t"><div class="k">'+k+'</div><div class="v">'+v+'</div>'+(sub?'<div class="s">'+sub+'</div>':'')+'</div><div class="a">'+act+'</div></div>';};
 var lk=function(href,t){return '<a class="ux-lk" href="'+href+'">'+t+ico('chev',13)+'</a>';};
 h+='<div class="ux-sect">Прослойка<span class="sp"></span></div><div class="ux-ml">'+
  row(sv[2],sv[1],'Что отдаётся','<span class="tc-'+sv[1]+'">'+sv[0]+'</span>','',lk('?tab=overrides',nov?'Оверрайды · '+nov:'Оверрайды'))+
  row('send','','Последний запрос',mw?(lr?esc(lr.app||'клиент не распознан')+(dc?' <span class="ux-pill '+dc[1]+'">'+dc[0]+'</span>':''):'<span class="m">запросов не было</span>'):lo,lr?esc([lr.os,ago(lr.t*1000)].filter(Boolean).join(' · ')):'',lk('?tab=reqlog&amp;rl_hours=0&amp;rl_q='+encodeURIComponent(u.su),'Лог'))+
  row('link','','Доп-подписка',as?'<code>'+esc(as)+'</code>':'<span class="m">не привязана</span>','','<button type="button" class="wb sm" data-a="addsub">'+(as?'Изменить':'Привязать')+'</button>')+
  row('net','','WG / AWG',wg,'',lk('?tab=wg_pool','Открыть'))+
  hvOvRow(mw)+
  row(nl?'eyeoff':'log','','Лог запросов',nl?'<span class="m">скрыт из лога</span>':'пишется','','<label class="switch sm" data-tip="'+(nl?'Вернуть в лог запросов':'Скрыть из лога запросов')+'"><input type="checkbox" data-nl aria-label="Писать запросы в лог"'+(nl?'':' checked')+'><span class="sl"></span></label>')+'</div>';
 return h;
}
P.server='<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01M6 18h.01"/>';
P.arrr='<path d="M5 12h14M13 6l6 6-6 6"/>';
P.okc='<path d="M22 11.1V12a10 10 0 1 1-5.9-9.1"/><path d="M22 4 12 14l-3-3"/>';
P.key2='<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>';
P.ext='<path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>';
P.fpr='<path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/><path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M2 16h.01"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M9 6.8a6 6 0 0 1 9 5.2c0 .47 0 1.17-.02 2"/>';
P.cut='<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12"/>';
P.noise='<path d="M2 10v3M6 6v11M10 3v18M14 8v7M18 5v13M22 10v3"/>';
P.code='<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>';
var HVFP=C.hvfp||[],HVFPR=C.hvfpr||[],HVPR=C.hvpr||{frag:{},noise:{}},HVTL=[['0','Без срока'],['1','1 день'],['3','3 дня'],['7','7 дней']];
var HVPS=['fp','frag','noise'],HVPN={fp:'Отпечаток TLS',frag:'Фрагментация',noise:'Шум',log:'Уровень логов'},HVSH={fp:'отпечаток',frag:'фрагментация',noise:'шум',log:'уровень логов'},HVPI={fp:'fpr',frag:'cut',noise:'noise',log:'term'};
// Параметр всей подписки (уровень логов) живёт в строке без хоста; в карточке у него свой «хост» — HVSUB.
var HVSUB='@sub',HVSH0={uuid:HVSUB,name:'Вся подписка',sub:1,caps:{log:true},why:{}},HVLV=C.hvlv||[],HVLN={off:'Выключены',error:'Ошибки',warning:'Предупреждения',info:'Инфо',debug:'Отладка'};
P.term='<path d="m4 17 6-6-6-6M12 19h8"/>';
var HVNT={rand:'Случайные байты',str:'Строка',hex:'HEX',b64:'Base64',exp:'Выражение'};
function hvDm(ts){var d=new Date(ts);return p2(d.getDate())+'.'+p2(d.getMonth()+1);}
function hvOff(o){return !!(o.till&&o.till*1000<=now());}
function hvFps(sec){return sec==='reality'?HVFPR:HVFP;}
// то же, что hostov_caps на сервере
function hvCaps(sec,tr,proto){tr=String(tr||'').toLowerCase();var udp=['kcp','mkcp','hysteria','xhttp3'].indexOf(tr)>-1||proto==='hysteria2',tls=sec==='tls'||sec==='reality',kn=!!proto;
 return {fp:tls&&tr!=='hysteria'&&tr!=='xhttp3'&&proto!=='ss'&&proto!=='hysteria2',frag:kn&&!udp,hello:kn&&!udp&&tls,noise:kn&&(udp||proto==='ss')};}
function hvL(){return (CARD&&CARD.mw&&CARD.mw.hv)||[];}
function hvHid(o){return o.h||HVSUB;}
function hvPsOf(h){return h===HVSUB?['log']:HVPS;}
function hvLvN(v){return v==='off'?'выключены':v;}
// Занято — в той же области: общая подмена не мешает подмене на выбранные устройства, и наоборот.
function hvUsed(h,p){var K=CARD.hvpk,a=K&&K.sc==='sel'?K.aps:null;return hvL().some(function(o){return hvHid(o)===h&&o.p===p&&(a?a.indexOf(o.ak)>-1:!o.ak);});}
// Подмена в карточке — одна строка: общая или несколько строк таблицы (по одной на устройство) с одним значением и сроком.
function hvGroups(L){
 var m={},g=[];
 (L||hvL()).forEach(function(o){var k=hvHid(o)+'|'+o.p+'|'+o.v+'|'+(o.m?JSON.stringify(o.m):'')+'|'+(o.till||0)+'|'+(o.ak?'a':'');
  if(!m[k]){m[k]={h:hvHid(o),o:o,rows:[],cr:0,id:0};g.push(m[k]);}
  m[k].rows.push(o);m[k].cr=Math.max(m[k].cr,o.cr||0);m[k].id=Math.max(m[k].id,o.id);});
 return g;
}
function hvIds(G){return G.rows.map(function(o){return o.id;}).join(',');}
function hvNa(G){return G.rows.filter(function(o){return o.ak;}).length;}
// Последняя созданная подмена — её и видно в свёрнутом блоке.
function hvLast(g){var b=null;g.forEach(function(x){if(!b||x.cr>b.cr||(x.cr===b.cr&&x.id>b.id))b=x;});return b;}
function hvGOff(G){return G.rows.every(function(o){var s=hvSt(o)[0];return s===''||s==='bad';});}
function hvGWait(G){return !hvGOff(G)&&G.rows.some(function(o){return o.st==='wait';});}
// Устройства пользователя — те же, что на вкладке «Устройства»; ключ устройства, его клиент и что ядру клиента не отправить — в d.hv.
function hvDev(k){var r=null;(Array.isArray(CARD.devs)?CARD.devs:[]).forEach(function(d){if(!r&&d.hv&&d.hv.k===k)r=d;});return r;}
function hvDevN(k,l){var d=hvDev(k);return (d&&d.hv.l)||l||k;}
// Почему параметр не отправить выбранным устройствам (пусто — можно всем)
function hvUnfit(p){var K=CARD.hvpk,r=[];if(!K||K.sc!=='sel')return r;K.aps.forEach(function(k){var d=hvDev(k),w=d&&d.hv.no&&d.hv.no[p];if(w)r.push(hvDevN(k)+' — '+w);});return r;}
function hvOkP(h,c,p){return !!c[p]&&!hvUsed(h,p)&&!hvUnfit(p).length;}
function hvChips(sec,tr,proto){var a=[];if(proto)a.push({vless:'VLESS',trojan:'Trojan',ss:'Shadowsocks',hysteria2:'Hysteria2',vmess:'VMess'}[proto]||proto.toUpperCase());if(sec&&sec!=='quic'&&proto!=='ss')a.push(sec==='none'?'без TLS':sec.toUpperCase());if(tr&&a.indexOf(tr)<0)a.push(tr);return a.map(function(x){return '<span class="hv-mt">'+esc(x)+'</span>';}).join('');}
function hvSt(o){
 var ma=o.ma?' · '+esc(o.ma):'';
 if(o.st==='exp'||hvOff(o))return ['','hour','Срок вышел '+fdt(o.till*1000)+' — не действует'];
 if(o.st==='inv')return ['bad','alert',o.p==='fp'?'С REALITY это значение не работает — подмена не применяется. Выберите chrome, firefox, safari или randomized':(o.p==='log'?'Значение не подходит — не применяется':'Маска не подходит этому хосту — не применяется')];
 if(o.st==='na')return ['na','info','Последний раз подписку взял <b>'+esc(o.nap||'клиент')+'</b> ('+esc(o.naf||'другой формат')+', '+ago(o.nt*1000)+') — '+(o.p==='log'?'настроек ядра там нет, уровень логов не менялся':(o.p==='frag'?'фрагментации':'шума')+' там нет, хост ушёл как в панели. Сработает в клиенте на ядре Xray')];
 if(o.st==='bad')return ['bad','alert',o.lh&&o.lh>=o.at?'Больше недели не уходила'+(o.p==='log'?'':' — в выдаче хоста нет')+ma:(o.p==='log'?'Конфиг в выдаче не распознан — подмена не сработала':'Хоста не было в выдаче — подмена не сработала')+ma];
 if(o.st==='wait')return ['wait','hour','Ещё не уходила — обновите подписку в приложении'];
 return ['ok','okc','Ушла '+ago(o.lh*1000)+(o.la?' <span class="d">· '+esc(o.la)+'</span>':'')+(o.st==='part'?' <span class="d">· в последней выдаче'+ma+' хоста не было</span>':'')];
}
function hvStLine(s,pre){return '<div class="hv-st '+s[0]+'">'+ico(s[1],14)+'<span>'+(pre||'')+s[2]+'</span></div>';}
function hvPrRow(G){
 var o=G.o,ids=hvIds(G),na=hvNa(G),K=CARD.hvpk,off=hvGOff(G),ex=hvOff(o),ed=K&&(K.ed===o.id||K.scid===o.id),ar='<span class="hv-ar">'+ico('arrr',14)+'</span>',val,sm='';
 if(o.p==='fp'){
  val=(o.pv?'<span class="hv-was" data-tip="Сейчас в панели">'+esc(o.pv)+'</span>'+ar:'')+
   '<select class="hv-sel" data-hvsel="'+ids+'" aria-label="Отпечаток TLS">'+hvFps(o.sec).concat(hvFps(o.sec).indexOf(o.v)<0?[o.v]:[]).filter(function(f){return f!==o.pv||f===o.v;}).map(function(f){return '<option'+(f===o.v?' selected':'')+'>'+esc(f)+'</option>';}).join('')+'</select>';
 }else if(o.p==='log'){
  // что было в шаблоне панели, видно только из самой выдачи
  var lw=G.rows.filter(function(x){return x.lh;})[0];
  val=(lw?'<span class="hv-was" data-tip="Было в последней выдаче — из шаблона панели">'+esc(lw.pv?hvLvN(lw.pv):'нет')+'</span>'+ar:'')+
   '<select class="hv-sel" data-hvsel="'+ids+'" aria-label="Уровень логов">'+HVLV.concat(HVLV.indexOf(o.v)<0?[o.v]:[]).map(function(x){return '<option value="'+esc(x)+'"'+(x===o.v?' selected':'')+'>'+esc(HVLN[x]||x)+'</option>';}).join('')+'</select>';
 }else{
  val='<span class="hv-was t" data-tip="'+(o.pv?'В панели: '+esc(o.pv):'Сейчас в панели')+'">'+(o.pv?'из панели':'нет')+'</span>'+ar+
   '<button type="button" class="hv-vb" data-hv="ed" data-id="'+o.id+'" data-ids="'+ids+'" data-tip="Изменить"><b>'+esc(o.vn)+'</b>'+ico('pencil',13)+'</button>';
  sm='<span class="hv-sm">'+esc(o.mt)+'</span>';
 }
 var sc='<button type="button" class="hv-scb'+(na?' dv':'')+'" data-hv="sc" data-id="'+o.id+'" data-tip="'+(na?'Только для выбранных устройств — важнее общей подмены. Нажмите, чтобы изменить':'Общая подмена — для всех устройств пользователя. Нажмите, чтобы выбрать устройства')+'">'+ico('dev',11)+(na?(na===1?esc(o.al||o.ak):na+' '+plural(na,'устройство','устройства','устройств')):'все устройства')+'</button>';
 var st=na?G.rows.map(function(x){return hvStLine(hvSt(x),'<span class="hv-dc">'+esc(x.al||x.ak)+'</span>');}).join(''):hvStLine(hvSt(o));
 return '<div class="hv-pr'+(off?' off':'')+(ed?' ed':'')+'"><div class="l1"><span class="hv-pk2">'+ico(HVPI[o.p],15)+'<span class="nm">'+HVPN[o.p]+(o.p==='frag'||o.p==='noise'?'<span class="hv-xo" data-tip="Действует только в клиентах на ядре Xray">только Xray</span>':'')+sc+'</span></span>'+
  '<div class="hv-v"><span class="ln">'+val+'</span>'+sm+'</div>'+
  '<div class="hv-tw"><button type="button" class="hv-till'+(o.till?'':' none')+'" data-hv="till" data-id="'+o.id+'" data-ids="'+ids+'" data-tip="Срок подмены'+(o.till&&!ex?' · '+rel(o.till*1000):'')+'">'+ico('cal',14)+(o.till?(ex?'истёк ':'до ')+hvDm(o.till*1000)+(ex?'':'<span class="rl"> · '+rel(o.till*1000)+'</span>'):'без срока')+'</button></div>'+
  '<div class="hv-x"><button type="button" class="ux-ib bad" data-hv="del" data-id="'+o.id+'" data-ids="'+ids+'" aria-label="Снять подмену" data-tip="Снять подмену">'+ico('trash')+'</button></div></div>'+
  st+'</div>';
}
function hvBlocks(){
 var gs=hvGroups(),K=CARD.hvpk,last=hvLast(gs),PO=['log','fp','frag','noise'];
 // Свёрнуто: видна последняя созданная подмена. Правка другой подмены или добавление в блок раскрывают весь список.
 var vis=CARD.hvall||gs.length<2||(K&&(K.at==='blk'||((K.ed||K.scid)&&K.ed!==last.o.id&&K.scid!==last.o.id)))?gs:[last];
 var by={},ord=[];
 vis.forEach(function(G){if(!by[G.h]){by[G.h]=[];ord.push(G.h);}by[G.h].push(G);});
 ord.sort(function(a,b){return (b===HVSUB?1:0)-(a===HVSUB?1:0);});
 var h=ord.map(function(hid){
  // строки отпечатка из первой версии без протокола: возможности хоста — по строке, где он записан
  var rows=hvL().filter(function(o){return hvHid(o)===hid;}),f=rows.filter(function(o){return o.proto;})[0]||rows[0],sub=hid===HVSUB,cp=sub?HVSH0.caps:hvCaps(f.sec,f.trk,f.proto);
  var it=by[hid].slice().sort(function(a,b){return (PO.indexOf(a.o.p)-PO.indexOf(b.o.p))||((hvNa(a)?1:0)-(hvNa(b)?1:0))||(a.id-b.id);});
  var free=hvPsOf(hid).filter(function(p){return cp[p];}),off=it.every(hvGOff),ad=!!(K&&K.at==='blk'&&K.h===hid);
  return '<div class="hv-b'+(off?' off':'')+'" data-hb="'+esc(hid)+'"><div class="hv-bh"><div class="hv-h"><div class="n">'+(sub?'Вся подписка':esc(f.n))+'</div><div class="m">'+(sub?'<span class="hv-mt">конфиг целиком</span>':hvChips(f.sec,f.tr,f.proto))+'</div></div>'+
   (free.length?'<button type="button" class="hv-lk'+(ad?' on':'')+'" data-hv="addh" data-h="'+esc(hid)+'" aria-expanded="'+(ad?'true':'false')+'" data-tip="'+(ad?'Скрыть':'Ещё подмена: другой параметр или другие устройства')+'">'+ico('plus',14)+'Подмена</button>':'')+'</div>'+
   it.map(function(G){return hvPrRow(G)+(K&&K.ed===G.o.id?hvEdPanel():'')+(K&&K.scid===G.o.id?hvScPanel():'');}).join('')+(ad?hvBlkAdd():'')+'</div>';
 }).join('');
 if(gs.length>1&&vis.length<gs.length){
  var bad=0,wt=0,n=gs.length-1;
  gs.forEach(function(G){if(G===last)return;if(hvGOff(G))bad++;else if(hvGWait(G))wt++;});
  h+='<button type="button" class="hv-more" data-hv="more" data-v="1" data-tip="Показана последняя созданная подмена">'+ico('down',14)+'Ещё '+n+' '+plural(n,'подмена','подмены','подмен')+'<span class="sp"></span>'+
   (bad?'<span class="q b">'+bad+' не '+plural(bad,'действует','действуют','действуют')+'</span>':'')+(wt?'<span class="q w">'+wt+' ещё не '+plural(wt,'уходила','уходили','уходили')+'</span>':'')+'</button>';
 }else if(gs.length>1&&CARD.hvall)h+='<button type="button" class="hv-more" data-hv="more" data-v="0">'+ico('up',14)+'Свернуть до последней</button>';
 return h;
}

/* ---- значения масок: поля ↔ JSON (весь набор Xray 26.10.31) ---- */
function hvRj(a){return a[0]===a[1]?a[0]:a[0]+'-'+a[1];}
function hvRp(x){if(typeof x==='number')return Number.isInteger(x)&&x>=0?[x,x]:null;var m=/^(\d+)(?:-(\d+))?$/.exec(String(x==null?'':x).trim());if(!m)return null;var a=+m[1],b=m[2]!=null?+m[2]:a;return a>b?[b,a]:[a,b];}
// список диапазонов «0, 20-40» ↔ ['0','20-40']
function hvLs(t){t=String(t||'').trim();if(!t)return [];return t.split(/[\s,;]+/).filter(Boolean);}
function hvLsOk(t){return hvLs(t).every(function(x){return !!hvRp(x);});}
function hvLv(x){var r=hvRp(x);return r[0]===r[1]?r[0]:r[0]+'-'+r[1];}
function hvMaskOf(p,f){
 if(p==='frag'){var s={};if(f.m==='hello')s.packets='tlshello';else if(f.m==='rec')s.packets=f.r[0]+'-'+f.r[1];
  var ls=hvLs(f.ls),ds=hvLs(f.ds);
  if(Number.isFinite(f.l[0])&&Number.isFinite(f.l[1]))s.length=hvRj(f.l);
  if(Number.isFinite(f.d[0])&&Number.isFinite(f.d[1]))s.delay=hvRj(f.d);
  if(ls.length)s.lengths=ls.map(hvLv);if(ds.length)s.delays=ds.map(hvLv);
  if(f.s[1]>0)s.maxSplit=hvRj(f.s);return {type:'fragment',settings:s};}
 var n={};if(f.rs[1]>0)n.reset=hvRj(f.rs);
 if(f.mode==='sc'){n.script=f.sc;return {type:'noise',settings:n};}
 n.noise=f.it.map(function(x){var o;
  if(x.t==='rand'){o={rand:hvRj(x.r)};if(x.rr&&(x.rr[0]!==0||x.rr[1]!==255))o.randRange=hvRj(x.rr);}
  else o={type:x.t==='b64'?'base64':x.t,packet:x.s};
  if(x.d[1]>0)o.delay=hvRj(x.d);return o;});
 return {type:'noise',settings:n};
}
// Поля из настроек маски; null — в поля не укладывается (тогда правка JSON).
function hvFields(p,s){
 if(!s||typeof s!=='object')return null;
 var r=function(k,d){if(s[k]===undefined)return d;return hvRp(s[k]);};
 var lst=function(k){if(s[k]===undefined)return '';if(!Array.isArray(s[k])||!s[k].every(function(x){return !!hvRp(x);}))return null;return s[k].map(hvLv).join(', ');};
 if(p==='frag'){
  if(Object.keys(s).some(function(k){return ['packets','length','delay','lengths','delays','maxSplit'].indexOf(k)<0;}))return null;
  if(s.packets!==undefined&&typeof s.packets!=='string')return null;
  var pk=String(s.packets==null?'':s.packets).toLowerCase(),f={m:pk==='tlshello'?'hello':(pk===''?'all':'rec'),r:pk&&pk!=='tlshello'?hvRp(pk):[1,3],l:s.length===undefined?[NaN,NaN]:hvRp(s.length),d:s.delay===undefined?[NaN,NaN]:hvRp(s.delay),s:r('maxSplit',[0,0]),ls:lst('lengths'),ds:lst('delays')};
  return f.r&&f.l&&f.d&&f.s&&f.ls!==null&&f.ds!==null?f:null;
 }
 if(Object.keys(s).some(function(k){return ['reset','noise','script'].indexOf(k)<0;}))return null;
 var rs=s.reset===undefined?[0,0]:hvRp(s.reset);if(!rs)return null;
 if(s.script!==undefined){if(typeof s.script!=='string'||s.noise!==undefined)return null;return {mode:'sc',sc:s.script,it:[{t:'rand',r:[50,100],rr:[0,255],s:'',d:[0,0]}],rs:rs};}
 if(!Array.isArray(s.noise))return null;
 var it=[],ok=true;
 s.noise.forEach(function(x){
  if(!x||typeof x!=='object'||Object.keys(x).some(function(k){return ['rand','randRange','type','packet','delay'].indexOf(k)<0;})){ok=false;return;}
  var t=String(x.type||'').toLowerCase(),d=x.delay===undefined?[0,0]:hvRp(x.delay);if(!d){ok=false;return;}
  if(x.rand!==undefined&&x.packet===undefined&&(t===''||t==='array')){var rr=hvRp(x.rand),rg=x.randRange===undefined?[0,255]:hvRp(x.randRange);if(!rr||!rg){ok=false;return;}it.push({t:'rand',r:rr,rr:rg,s:'',d:d});return;}
  if(x.rand===undefined&&x.randRange===undefined&&typeof x.packet==='string'&&['str','hex','base64','exp'].indexOf(t)>-1){it.push({t:t==='base64'?'b64':t,r:[50,100],rr:[0,255],s:x.packet,d:d});return;}
  ok=false;
 });
 return ok&&it.length?{mode:'pk',sc:'',it:it,rs:rs}:null;
}
function hvTxt(p,m){var s=m&&m.settings;if(!s)return '';var v=function(x){return Array.isArray(x)?x.map(function(y){return typeof y==='object'?JSON.stringify(y):y;}).join(','):String(x);};
 var kv=function(a){return Object.keys(a).map(function(k){return k+' '+v(a[k]);});};
 if(p==='frag')return kv(s).join(' · ');
 if(s.script!=null)return 'script '+v(s.script)+(s.reset!=null?' · reset '+v(s.reset):'');
 var it=(s.noise||[]).map(function(n){return kv(n).join(' ');}),u=it.filter(function(x,i){return it.indexOf(x)===i;});
 return (u.length===1&&it.length>1?it.length+' × '+u[0]:it.join(' | '))+(s.reset!=null?' · reset '+v(s.reset):'');}
function hvOk(a){return a&&a.every(function(x){return Number.isInteger(x)&&x>=0&&x<=2147483647;});}
// Проверка выражения exp — те же правила, что у ядра (parseNoiseExp)
function hvExpErr(e){var re=/<\s*([a-z]+)(?:\s+([^>]*?))?\s*>/g,m,last=0,n=0;
 while((m=re.exec(e))){if(e.slice(last,m.index).trim())return 'лишний текст «'+e.slice(last,m.index).trim()+'»';last=re.lastIndex;n++;
  var k=m[1],a=m[2]||'';
  if(k==='b'){var hx=a.replace(/\s+/g,'').replace(/^0x/i,'');if(!hx||hx.length%2||!/^[0-9a-f]+$/i.test(hx))return '<b …> — байты в hex';}
  else if(k==='r'||k==='rc'||k==='rd'){var q=/^(\d+)(?:-(\d+))?$/.exec(a.trim());if(!q||(q[2]!=null&&+q[1]>+q[2])||+(q[2]!=null?q[2]:q[1])>65535)return '<'+k+' N> или <'+k+' N-M>, до 65535';}
  else if(k==='t'||k==='c'||k==='n'){if(a)return '<'+k+'> без аргумента';}
  else return 'неизвестное <'+k+'>';}
 if(e.slice(last).trim())return 'лишний текст в конце';if(!n)return 'пустое выражение';return '';}
// Ошибка в полях или JSON до отправки; подробную проверку по правилам Xray делает сервер.
function hvErr(){
 var K=CARD.hvpk;if(!K||!K.p||K.p==='fp'||K.v!=='own')return '';
 if(K.js){var j;try{j=JSON.parse(K.json);}catch(e){return 'Это не JSON: '+e.message;}
  var need=K.p==='frag'?'fragment':'noise';
  if(!j||typeof j!=='object'||Array.isArray(j))return 'Нужна одна маска — объект { "type": "'+need+'", "settings": { … } }';
  if(j.type!==need)return 'Здесь только маска «'+need+'». Серверные маски хоста меняются в панели';
  if(!j.settings||typeof j.settings!=='object'||Array.isArray(j.settings))return 'Нет «settings»';
  return '';}
 var f=K.f;
 if(K.p==='frag'){
  var ls=hvLs(f.ls),hasL=Number.isFinite(f.l[0])||Number.isFinite(f.l[1]);
  if(!hvLsOk(f.ls))return 'Длины по кускам: числа или диапазоны «N-M» через запятую';
  if(!hvLsOk(f.ds))return 'Паузы по кускам: числа или диапазоны «N-M» через запятую';
  if(!ls.length&&!hasL)return 'Нужна длина куска';
  if(hasL&&!hvOk(f.l))return 'Длина — целые числа от 0';
  var hasD=Number.isFinite(f.d[0])||Number.isFinite(f.d[1]);
  if(![f.s].concat(hasD?[f.d]:[]).concat(f.m==='rec'?[f.r]:[]).every(hvOk))return 'Только целые числа от 0';
  if(f.m==='rec'&&f.r[0]<1)return 'Записи считаются с 1';
  if(ls.length){if(hvRp(ls[ls.length-1])[0]<1)return 'Последняя длина в списке — от 1 байта: с нулём Xray не запустится';}
  else if(f.l[0]<1)return 'Длина куска — от 1 байта: с нулём Xray не запустится';
  var nm=[['записях',f.m==='rec'?f.r:[0,0]],['длине',hasL?f.l:[0,0]],['паузе',hasD?f.d:[0,0]],['числе кусков',f.s]];
  for(var i=0;i<nm.length;i++)if(nm[i][1][0]>nm[i][1][1])return 'В '+nm[i][0]+' «от» больше «до»';
  return '';}
 if(!hvOk(f.rs))return 'Повтор — целое число секунд';
 if(f.rs[0]>f.rs[1])return 'В повторе «от» больше «до»';
 if(f.mode==='sc'){if(!f.sc.trim())return 'Укажите файл скрипта';if(!/\.lua$/i.test(f.sc.trim())||/[\r\n]/.test(f.sc))return 'Скрипт — путь к файлу .lua на устройстве клиента';return '';}
 if(!f.it.length)return 'Нужен хотя бы один пакет';
 for(var j2=0;j2<f.it.length;j2++){var x=f.it[j2],n='Пакет '+(j2+1)+': ';
  if(!hvOk(x.d))return n+'пауза — целое число от 0';
  if(x.d[0]>x.d[1])return n+'в паузе «от» больше «до»';
  if(x.t==='rand'){if(!hvOk(x.r))return n+'размер — целое число';if(x.r[0]<1)return n+'размер от 1 байта';if(x.r[0]>x.r[1])return n+'в размере «от» больше «до»';
   if(!hvOk(x.rr)||x.rr[1]>255)return n+'байты — от 0 до 255';if(x.rr[0]>x.rr[1])return n+'в байтах «от» больше «до»';}
  else if(!x.s)return n+'пусто';
  else if(x.t==='hex'&&!/^([0-9a-fA-F]{2})+$/.test(x.s))return n+'HEX — пары символов 0–9, a–f';
  else if(x.t==='b64'){try{if(btoa(atob(x.s))!==x.s)throw 0;}catch(e){return n+'это не Base64';}}
  else if(x.t==='exp'){var ee=hvExpErr(x.s);if(ee)return n+'выражение: '+ee;}}
 return '';
}
// С какой сборки Xray поле понимается ядром — то же, что hostov_mask_need на сервере
function hvNeed(m){var s=m&&m.settings,v='',up=function(x){if(!v||x>v)v=x;};if(!s)return '';
 if(Array.isArray(s.lengths)&&s.lengths.length)up('26.6.22');if(Array.isArray(s.delays)&&s.delays.length)up('26.6.22');
 if(Array.isArray(s.noise)&&s.noise.some(function(x){return x&&String(x.type||'').toLowerCase()==='exp';}))up('26.9.30');
 if(s.script!=null)up('26.10.21');return v;}
function hvMask(){var K=CARD.hvpk;if(!K||K.p==='fp'||K.p==='log')return null;if(K.v!=='own')return {type:K.p==='frag'?'fragment':'noise',settings:(HVPR[K.p][K.v]||{}).s};if(K.js){try{return JSON.parse(K.json);}catch(e){return null;}}return hvMaskOf(K.p,K.f);}
function hvCanSave(){var K=CARD.hvpk;return !!(K&&K.h&&K.p&&K.v&&!hvErr()&&(K.ed||K.sc!=='sel'||K.aps.length));}
function hvPaTxt(){var K=CARD.hvpk;if(!K.ed&&K.sc==='sel'&&!K.aps.length)return 'Отметьте устройства';if(!K.h)return 'Выберите, где меняем';if(!K.p)return 'Выберите, что меняем';if(!K.v)return K.p==='fp'?'Выберите отпечаток':(K.p==='log'?'Выберите уровень':'Выберите значение');if(hvErr())return 'Исправьте значения';return K.ed?'Изменение уйдёт при следующем обновлении подписки':'Сохранится сразу, панель не меняется';}
// Хост для формы: из списка панели (добавление) или из строки подмены (правка)
function hvHostOf(K){
 if(K.h===HVSUB)return HVSH0;
 if(K.ed){var o=hvL().filter(function(x){return x.id===K.ed;})[0];if(!o)return null;var pr=o.proto;
  return {uuid:o.h,name:o.n,sec:o.sec,tr:o.tr,trk:o.trk,proto:pr,fp:o.p==='fp'?o.pv:'',caps:hvCaps(o.sec,o.trk,pr),pm:o.pm||{tcp:[],udp:[]},pfrag:o.p==='frag'?o.pv:'',pnoise:o.p==='noise'?o.pv:'',ln:pr==='hysteria2'?'hysteria2://':(pr?pr+'://':''),dl:false};}
 var hs=null;((CARD.hvh&&CARD.hvh.hosts)||[]).forEach(function(h){if(h.uuid===K.h)hs=h;});return hs;
}
function hvDefault(p,h){if(p==='fp'||p==='log')return null;if(p==='noise')return 'one';var c=h.caps||{};return c.hello?'std':'rec';}
function hvSetP(K,p,h){K.p=p;K.v=hvDefault(p,h);K.js=false;K.json=null;K.f=p==='fp'||p==='log'?null:hvFields(p,(HVPR[p][K.v]||{}).s);}

/* ---- формы ---- */
function hvRg(path,a,b,unit){var o=CARD.hvpk.f,ps=path.split('.');for(var i=0;i<ps.length;i++)o=o[ps[i]];
 var g=function(k){var x=o[k];return Number.isFinite(x)?x:'';};
 return '<span class="fm-rg">'+(a===''?'':(a||'от')+' ')+'<input type="text" inputmode="numeric" data-hvrg="'+path+'.0" value="'+g(0)+'" aria-label="'+esc(a||'от')+'"> '+(b||'до')+' <input type="text" inputmode="numeric" data-hvrg="'+path+'.1" value="'+g(1)+'" aria-label="'+esc(b||'до')+'">'+(unit?' '+unit:'')+'</span>';}
// Пресеты — короткие кнопки; что делает и что уйдёт клиенту — в подсказке у каждой и строкой под рядом у выбранной.
function hvPresets(p,h){var K=CARD.hvpk,P2=HVPR[p]||{},ks=Object.keys(P2).filter(function(k){return p!=='frag'||!!P2[k].tls===!!(h.caps&&h.caps.hello);});
 var own=p==='frag'?'Что резать, длина кусков, паузы — или JSON маски':'Пакеты, паузы, повтор или файл скрипта — или JSON маски';
 var chip=function(k,n,tip){var on=K.v===k;return '<button type="button" data-hv="pr" data-v="'+k+'" class="'+(k==='own'?'own':'')+(on?' on':'')+'" aria-pressed="'+(on?'true':'false')+'" data-tip="'+esc(tip)+'">'+esc(n)+'</button>';};
 var cur=K.v&&K.v!=='own'?P2[K.v]:null,d=cur?cur.d.charAt(0).toUpperCase()+cur.d.slice(1):(K.v==='own'?own:'');
 return '<div class="fm-ps" role="group" aria-label="Значение">'+ks.map(function(k){return chip(k,P2[k].n,P2[k].d+' — '+hvTxt(p,{settings:P2[k].s}));}).join('')+chip('own','Свои значения',own)+'</div>'+
  (d?'<div class="fm-pd">'+esc(d)+'</div>':'');}
function hvJsonBox(p){var K=CARD.hvpk;return '<textarea class="fm-js" id="hvJs" spellcheck="false" aria-label="JSON маски">'+esc(K.json)+'</textarea>'+
 '<span class="fm-h">Одна маска <code>'+(p==='frag'?'fragment':'noise')+'</code> в формате Xray 26.10.31 — проверится при сохранении по правилам ядра.</span>';}
function hvOwnFrag(h){var K=CARD.hvpk,f=K.f,hello=f.m==='hello';
 var mb=function(k,t,dis,tip){return '<button type="button" data-hv="fm" data-v="'+k+'" class="'+(f.m===k?'on':'')+'"'+(dis?' disabled data-tip="'+tip+'"':'')+'>'+t+'</button>';};
 var li=function(k,ph,lab){return '<input type="text" class="fm-ls" data-hvls="'+k+'" value="'+esc(f[k])+'" placeholder="'+ph+'" aria-label="'+lab+'">';};
 return '<div class="fm-own">'+(K.js?hvJsonBox('frag'):
  '<div class="fm-f"><span class="k">Что резать</span><div class="w"><div class="ux-pre">'+mb('hello','ClientHello',!(h.caps&&h.caps.hello),'Без TLS ClientHello нет')+mb('rec','Первые записи')+mb('all','Весь поток')+'</div>'+(f.m==='rec'?hvRg('r','с','по'):'')+'</div></div>'+
  '<div class="fm-f"><span class="k">Длина куска<small>байт</small></span><div class="w">'+hvRg('l')+'</div></div>'+
  '<div class="fm-f"><span class="k">Пауза между кусками<small>мс</small></span><div class="w">'+hvRg('d')+'<span class="fm-h">'+(hello?'0 — куски уйдут одним TCP-пакетом':'0 — без пауз')+'</span></div></div>'+
  '<div class="fm-f"><span class="k">Длины по кускам<small>необязательно · lengths</small></span><div class="w">'+li('ls','например 0, 20-40','Длины по кускам')+'<span class="fm-h">N-й кусок берёт N-е значение, последнее повторяется; 0 — пустой кусок. Задано — длина выше не нужна</span></div></div>'+
  '<div class="fm-f"><span class="k">Паузы по кускам<small>необязательно · delays, мс</small></span><div class="w">'+li('ds','например 0, 5-10','Паузы по кускам')+'<span class="fm-h">Так же по кускам; задано — пауза выше не используется</span></div></div>'+
  '<div class="fm-f"><span class="k">Не больше кусков<small>необязательно</small></span><div class="w">'+hvRg('s')+'<span class="fm-h">0 — сколько получится</span></div></div>')+
  '<div id="hvErr">'+hvErrHtml()+'</div><div><button type="button" class="fm-tg" data-hv="js">'+ico('code',14)+(K.js?'Назад к полям':'Править JSON маски')+'</button></div></div>';}
function hvOwnNoise(){var K=CARD.hvpk,f=K.f;
 var row=function(x,j){var val;
  if(x.t==='rand')val=hvRg('it.'+j+'.r','','–','Б')+' <span class="fm-h">из байтов</span> '+hvRg('it.'+j+'.rr','','–');
  else val='<input type="text" class="tx" data-hvtx="'+j+'" value="'+esc(x.s)+'" placeholder="'+(x.t==='str'?'текст':x.t==='hex'?'например 16030100':x.t==='exp'?'например <b 1603> <r 20-40> <t>':'например AAECAw==')+'" aria-label="Содержимое пакета '+(j+1)+'">';
  return '<div class="fm-pk"><span class="no">'+(j+1)+'</span><select data-hvnt="'+j+'" aria-label="Тип пакета '+(j+1)+'">'+Object.keys(HVNT).map(function(k){return '<option value="'+k+'"'+(x.t===k?' selected':'')+'>'+HVNT[k]+'</option>';}).join('')+'</select>'+
  '<span class="val">'+val+'</span>'+
  '<span class="dl">пауза '+hvRg('it.'+j+'.d','','–','мс')+'</span>'+
  '<button type="button" class="ux-ib bad" data-hv="np" data-v="del:'+j+'" aria-label="Убрать пакет"'+(f.it.length<2?' disabled':'')+'>'+ico('x')+'</button></div>';};
 var mb=function(k,t){return '<button type="button" data-hv="nm" data-v="'+k+'" class="'+(f.mode===k?'on':'')+'">'+t+'</button>';};
 return '<div class="fm-own">'+(K.js?hvJsonBox('noise'):
  '<div class="fm-f"><span class="k">Как задать</span><div class="w"><div class="ux-pre">'+mb('pk','Пакеты')+mb('sc','Файл скрипта Lua')+'</div></div></div>'+
  (f.mode==='sc'?
   '<div class="fm-f"><span class="k">Файл скрипта<small>на устройстве клиента</small></span><div class="w"><input type="text" class="fm-ls" data-hvsc="1" value="'+esc(f.sc)+'" placeholder="noise.lua" aria-label="Файл скрипта"><span class="fm-h">В Xray 26.10.31 скрипт задаётся только путём к файлу .lua — текст скрипта ядро пока не принимает. Файл с функцией HandleNoise(plan, address) должен лежать рядом с конфигом Xray или по полному пути; в мобильных приложениях так не выйдет</span></div></div>':
   '<div class="fm-f col"><span class="k">Пакеты<small>уходят по порядку перед первым пакетом соединения</small></span><div class="fm-pks">'+f.it.map(row).join('')+
   (f.it.length<16?'<div><button type="button" class="fm-tg" data-hv="np" data-v="add">'+ico('plus',14)+'Ещё пакет</button></div>':'')+'</div>'+
   (f.it.some(function(x){return x.t==='exp';})?'<span class="fm-h">Выражение собирается заново при каждой отправке: &lt;b hex&gt; байты, &lt;r N-M&gt; случайные, &lt;rc N&gt; буквы, &lt;rd N&gt; цифры, &lt;t&gt; время, &lt;c&gt; счётчик, &lt;n&gt; 8 случайных байт</span>':'')+'</div>')+
  '<div class="fm-f"><span class="k">Повторять шум<small>необязательно</small></span><div class="w">'+hvRg('rs','если соединение молчало от','до','с')+'<span class="fm-h">0 — только в начале</span></div></div>')+
  '<div id="hvErr">'+hvErrHtml()+'</div><div><button type="button" class="fm-tg" data-hv="js">'+ico('code',14)+(K.js?'Назад к полям':'Править JSON маски')+'</button></div></div>';}
function hvErrHtml(){var e=hvErr();return e?'<div class="fm-er">'+ico('alert',14)+'<span>'+esc(e)+'</span></div>':'';}
function hvNotes(p,h){
 if(p==='fp'||p==='log')return '';
 var n=[],pm=h.pm||{tcp:[],udp:[]},srv=(p==='frag'?pm.tcp:pm.udp).filter(function(t){return t!==(p==='frag'?'fragment':'noise');});
 n.push(['i','<b>Только для клиентов на ядре Xray</b> — формат Xray JSON'+(h.proto==='ss'?'. В ссылке <code>ss://</code> параметров нет, туда маска не попадёт':(h.ln?' и ссылки <code>'+esc(h.ln)+'</code> с параметром <code>fm</code>':''))+'. В mihomo, sing-box, Clash и Stash хост уйдёт как в панели.']);
 if(p==='frag'&&h.pfrag)n.push(['w','У хоста в панели уже есть фрагментация — для этого пользователя её заменит эта.']);
 if(p==='noise'&&h.pnoise)n.push(['w','У хоста в панели уже есть шум — для этого пользователя его заменит этот.']);
 if(srv.length)n.push(['i','Серверные маски хоста ('+srv.map(function(t){return '<code>'+esc(t)+'</code>';}).join(', ')+') остаются как есть, '+(p==='frag'?'фрагментация встаёт первой':'шум встаёт последним')+'.']);
 if(h.trk==='xhttp'||h.trk==='xhttp3')n.push(['i','У XHTTP маска уйдёт и в <code>downloadSettings</code>, если они есть у хоста и подходят по транспорту.']);
 if(h.trk==='xhttp3')n.push(['i','Шум действует, пока XHTTP идёт по HTTP/3 (ALPN хоста — только h3).']);
 var K=CARD.hvpk;if(p==='frag'&&K.v==='own'&&!K.js&&K.f&&K.f.m==='all')n.push(['w','«Весь поток» режет каждую запись соединения — заметно медленнее.']);
 var nd=K.v==='own'&&!hvErr()?hvNeed(hvMask()):'';
 if(nd)n.push(['w','Нужно ядро Xray <b>'+nd+'</b> или новее — на более старом '+(nd==='26.6.22'&&!(hvMask().settings.length===undefined)?'куски по списку не применятся (возьмётся length/delay)':'у клиента не соберётся конфиг')+'.'+(nd==='26.10.21'?' Файла скрипта нет на устройстве — конфиг тоже не соберётся.':'')]);
 if(p==='noise'&&h.proto==='ss')n.push(['i','Для Shadowsocks шум уходит только с UDP-трафиком.']);
 return '<div class="fm-nts" id="hvNts">'+n.map(function(x){return '<div class="fm-nt '+x[0]+'">'+ico(x[0]==='w'?'alert':'info',14)+'<span>'+x[1]+'</span></div>';}).join('')+'</div>';
}
// Превью «Уйдёт клиенту»: код — ровно то, что уйдёт; что от прослойки, а что из панели — подсветкой строк и обозначениями в шапке, не текстом в коде.
function hvPv(p,h){
 var K=CARD.hvpk,ln=function(t,k){return '<span class="ln'+(k?' '+k:'')+'">'+esc(t)+'</span>';};
 var hd=function(pn){return '<div class="t">'+ico('send',14)+'<span>Уйдёт клиенту</span><span class="lgs"><span class="lg" data-tip="Подсвечено то, что подставит прослойка — только для этого пользователя"><i class="sw our"></i>от прослойки</span>'+
  (pn?'<span class="lg" data-tip="Маски хоста из панели — уходят как есть"><i class="sw pn"></i>из панели</span>':'')+'</span></div>';};
 if(p==='log'){
  // ключ и слово у каждого ядра свои
  var nm={xray:'Xray JSON',clash:'mihomo',singbox:'sing-box',links:'Ссылки'},ks=['xray','clash','singbox','links'],w=0;
  ks.forEach(function(k){w=Math.max(w,nm[k].length);});
  var pad=function(s){return s+new Array(w-s.length+3).join(' ');};
  var code=function(k,v){return k==='xray'?'"log": { "loglevel": "'+(v==='off'?'none':v)+'" }':(k==='clash'?'log-level: '+(v==='off'?'silent':v):(v==='off'?'"log": { "disabled": true }':'"log": { "level": "'+(v==='warning'?'warn':v)+'", "disabled": false }'));};
  var ft='В Xray JSON уровень ставится в каждый конфиг массива, остальные ключи <code>log</code> не меняются.'+(K.v&&K.v!=='off'?' В sing-box вместе с уровнем включаются сами логи: <code>disabled: false</code>.':'');
  return '<div class="fm-pv" id="hvPv">'+hd(false)+'<pre>'+ks.map(function(k){return k==='links'?ln(pad(nm[k])+'настроек ядра нет — подмена не действует','pn'):(K.v?ln(pad(nm[k])+code(k,K.v),'our'):ln(pad(nm[k])+'выберите уровень','pn'));}).join('')+'</pre>'+'<div class="f">'+ft+'</div></div>';
 }
 if(p==='fp'){var k1=h.sec==='reality'?'realitySettings':'tlsSettings';
  return '<div class="fm-pv" id="hvPv">'+hd(false)+'<pre>'+(K.v?ln('"fingerprint": "'+K.v+'"','our'):ln('выберите отпечаток','pn'))+'</pre>'+
   '<div class="f">Xray JSON — <code>streamSettings.'+k1+'</code>; в ссылке '+esc(h.ln||'')+' — <code>fp='+esc(K.v||'…')+'</code>; в mihomo — <code>client-fingerprint</code>, в sing-box — <code>utls.fingerprint</code></div></div>';}
 var m=hvErr()?null:hvMask(),k=p==='frag'?'tcp':'udp',pm=(h.pm||{})[k]||[],last=['udphop','xicmp'],mine=p==='frag'?'fragment':'noise',rows;
 if(p==='frag')rows=[{our:1}].concat(pm.filter(function(t){return t!==mine;}).map(function(t){return {pm:t};}));
 else rows=pm.filter(function(t){return t!==mine&&last.indexOf(t)<0;}).map(function(t){return {pm:t};}).concat([{our:1}]).concat(pm.filter(function(t){return last.indexOf(t)>-1;}).map(function(t){return {pm:t};}));
 var out=[ln('{'),ln('  "'+k+'": [')];
 rows.forEach(function(r,i){var c=i<rows.length-1?',':'';
  if(r.our){if(m){var ls=JSON.stringify(m,null,2).split('\n');ls.forEach(function(l,j){out.push(ln('    '+l+(j===ls.length-1?c:''),'our'));});}
   else out.push(ln('    маска с ошибкой — не уйдёт, пока не исправить','er'));return;}
  out.push(ln('    { "type": "'+r.pm+'", "settings": { … } }'+c,'pn'));});
 out.push(ln('  ]'),ln('}'));
 return '<div class="fm-pv" id="hvPv">'+hd(rows.length>1)+'<pre>'+out.join('')+'</pre>'+
  '<div class="f">Xray JSON — <code>streamSettings.finalmask</code>; '+(h.proto==='ss'?'в ссылке <code>ss://</code> параметров нет — маска уйдёт только в Xray JSON':(h.ln?'в ссылке '+esc(h.ln)+' — тот же объект в параметре <code>fm</code>':'в ссылках — тот же объект в параметре <code>fm</code>'))+'</div></div>';
}
function hvForm(h){var K=CARD.hvpk,p=K.p;
 if(p==='log')return '<div class="hv-pf"><div class="lb">Уровень логов</div><div class="hv-fp lv">'+HVLV.map(function(x){return '<button type="button" data-hv="fp" data-v="'+esc(x)+'" class="'+(K.v===x?'on':'')+'">'+esc(HVLN[x]||x)+'</button>';}).join('')+'</div>'+hvPv('log',h)+'</div>';
 if(p==='fp')return '<div class="hv-pf"><div class="lb">Отпечаток TLS'+(h.sec==='reality'?'<span class="hv-rn">с REALITY работают только эти</span>':'')+'</div><div class="hv-fp">'+hvFps(h.sec).map(function(x){var pn=x===h.fp;return '<button type="button" data-hv="fp" data-v="'+esc(x)+'" class="'+(pn?'pn':(K.v===x?'on':''))+'"'+(pn?' disabled data-tip="Сейчас в панели — менять не на что"':'')+'>'+esc(x)+(pn?'<span class="pd"></span>':'')+'</button>';}).join('')+'</div>'+hvPv('fp',h)+'</div>';
 return '<div class="hv-pf">'+hvPresets(p,h)+(K.v==='own'?(p==='frag'?hvOwnFrag(h):hvOwnNoise()):'')+hvPv(p,h)+hvNotes(p,h)+'</div>';
}
function hvTerm(){var K=CARD.hvpk;return '<div class="hv-pf"><div class="row2"><div><div class="lb">Срок</div><div class="hv-tl"><div class="ux-pre">'+HVTL.map(function(t){return '<button type="button" data-hv="tl" data-t="'+t[0]+'" class="'+(!K.d&&K.t===t[0]?'on':'')+'">'+t[1]+'</button>';}).join('')+'</div></div></div>'+
 '<div><div class="lb"><label for="hvPd">или до даты</label></div><div class="hv-tl"><input type="date" id="hvPd" value="'+esc(K.d||'')+'"></div></div></div></div>';}
// Настройки подмены раскрываются прямо под строкой: в списке «где меняем», в блоке («+ Подмена») или под подменой при правке.
function hvSetup(hs){
 var K=CARD.hvpk,c=hs.caps||{},warn=[];
 var f='<div class="hv-pf"><div class="lb">Что меняем</div><div class="hv-sw">'+hvPsOf(hs.uuid).map(function(p){var u=!!c[p]&&hvUsed(hs.uuid,p),nf=c[p]&&!u?hvUnfit(p):[];
   if(nf.length)warn.push('<b>'+HVPN[p]+'</b> — недоступно: '+esc(nf.join('; '))+'.');
   if(!c[p]||u||nf.length)return '<button type="button" class="dis" disabled data-tip="'+esc(u?(K.sc==='sel'?'У этих устройств уже есть такая подмена — меняется в блоке выше':'Уже есть подмена — меняется в блоке выше'):(nf.length?nf.join('; '):((hs.why||{})[p]||'')))+'">'+ico(HVPI[p],15)+HVPN[p]+(u?'<span class="e">· есть</span>':'')+'</button>';
   return '<button type="button" data-hv="pw" data-v="'+p+'" class="'+(K.p===p?'on':'')+'">'+ico(HVPI[p],15)+HVPN[p]+'</button>';}).join('')+'</div>'+
   (warn.length?'<div class="fm-nts">'+warn.map(function(x){return '<div class="fm-nt w">'+ico('alert',14)+'<span>'+x+'</span></div>';}).join('')+'<div class="fm-nt i">'+ico('info',14)+'<span>Снимите галочку с такого устройства — параметр откроется.</span></div></div>':'')+'</div>';
 if(K.p)f+=hvForm(hs)+hvTerm();
 return f+'<div class="hv-pa"><span class="s" id="hvPaS">'+hvPaTxt()+'</span><button type="button" class="wb sm" data-hv="cancel">Отмена</button><button type="button" class="wb sm pri" id="hvAdd" data-hv="add"'+(hvCanSave()?'':' disabled')+'>'+ico('plus',15)+'Добавить</button></div>';
}
// Строка выбора «кому»: устройство пользователя из панели — модель, ОС, клиент. Каждое отмечается отдельно.
// fixed — параметр уже задан (смена «кому»): где его не отправить, строка выключена.
function hvDevRow(d,K,fixed){
 var hv=d.hv||{},k=hv.k||'',on=!!k&&K.aps.indexOf(k)>-1,nf=d.gone?'':(!k?'у устройства нет HWID':(fixed&&hv.no?hv.no[fixed]||'':'')),os=[d.platform,d.osVersion].filter(Boolean).join(' ');
 return '<div class="hv-hi dv'+(on?' on':'')+(nf?' dis':'')+'" '+(nf?'aria-disabled="true"':'data-hv="app" data-k="'+esc(k)+'" tabindex="0"')+' role="checkbox" aria-checked="'+(on?'true':'false')+'"><span class="ck">'+ico('check',12)+'</span>'+
  '<div class="hv-h"><div class="n">'+esc(d.deviceModel||d.platform||'Устройство')+(os?'<span class="os">'+esc(os)+'</span>':'')+'</div>'+(hv.a?'<div class="m"><span class="hv-mt">'+esc(hv.a)+'</span></div>':'')+'</div>'+
  '<span class="why">'+esc(d.gone?'устройства уже нет в панели':nf)+'</span></div>';
}
function hvScope(fixed){
 var K=CARD.hvpk,sel=K.sc==='sel',D=CARD.devs,nt='';
 var h='<div class="hv-pf"><div class="lb">Кому</div><div class="ux-pre" style="margin-top:0">'+[['all','Все устройства'],['sel','Выбранные устройства']].map(function(x){return '<button type="button" data-hv="scm" data-v="'+x[0]+'" class="'+(K.sc===x[0]?'on':'')+'">'+x[1]+'</button>';}).join('')+'</div>';
 if(sel&&!Array.isArray(D))h+='<div class="hv-dl"><div class="hv-sk"></div><div class="hv-sk"></div></div>';
 else if(sel){
  // устройство подмены, которого в панели уже нет, остаётся в списке — иначе с него не снять галочку
  var L=D.concat(K.aps.filter(function(k){return !hvDev(k);}).map(function(k){return {deviceModel:(K.apl||{})[k]||k,gone:1,hv:{k:k}};}));
  if(L.length)h+='<div class="hv-dl" role="group" aria-label="Устройства пользователя">'+L.map(function(d){return hvDevRow(d,K,fixed);}).join('')+'</div>';
  else h+='<div class="hv-empty" style="margin-top:.6rem"><span class="ic">'+ico('dev',17)+'</span><div>'+(CARD.devErr?'<b>Устройства не загрузились</b>Панель не ответила — попробуйте позже.':'<b>Устройств нет</b>В панели у пользователя нет устройств.')+'</div></div>';
  if(L.length&&CARD.devErr)nt='Устройства не загрузились — панель не ответила.';
 }
 return h+(nt?'<div class="fm-nts"><div class="fm-nt i">'+ico('info',14)+'<span>'+nt+'</span></div></div>':'')+'</div>';
}
function hvScPanel(){
 var K=CARD.hvpk,ok=K.sc!=='sel'||K.aps.length>0;
 return '<div class="hv-pk in"><div class="ph">'+ico('dev',16)+'Кому: '+HVSH[K.p]+'</div>'+hvScope(K.p)+
  '<div class="hv-pa"><span class="s">'+(ok?'Значение и срок не меняются':'Отметьте устройства')+'</span><button type="button" class="wb sm" data-hv="cancel">Отмена</button><button type="button" class="wb sm pri" data-hv="scsave"'+(ok?'':' disabled')+'>'+ico('check',15)+'Сохранить</button></div></div>';
}
// После смены «кому» выбранный параметр мог перестать подходить
function hvFixK(){
 var K=CARD.hvpk;if(!K||K.ed||K.scid||!K.h)return;var hs=hvHostOf(K);if(!hs)return;var c=hs.caps||{};
 if(K.p&&!hvOkP(K.h,c,K.p)){K.p=null;K.v=null;K.f=null;K.js=false;K.json=null;}
 if(!K.p){var p=hvPsOf(K.h).filter(function(x){return hvOkP(K.h,c,x);})[0];if(p)hvSetP(K,p,hs);else if(K.at==='list')K.h=null;}
}
function hvHMsg(H){
 if(H.why==='right')return '<div class="hv-msg"><span class="ic bad">'+ico('key2',16)+'</span><div><b>У токена нет права смотреть хосты пользователя</b>Нужны права «subscriptions: connection-keys» и «hosts: list». Выдайте их токену в панели и проверьте снова.<div class="acts"><a class="wb sm" href="?tab=connection">'+ico('ext',15)+'Права токена</a><button type="button" class="wb sm" data-hv="retry">'+ico('refresh',15)+'Проверить снова</button><button type="button" class="wb sm" data-hv="cancel">Закрыть</button></div></div></div>';
 return '<div class="hv-msg"><span class="ic bad">'+ico('alert',16)+'</span><div><b>'+(H.why==='nouser'?'Панель не нашла пользователя':'Панель не ответила')+'</b>Список хостов не загрузился. Уже заданные подмены продолжают работать.<div class="acts"><button type="button" class="wb sm pri" data-hv="retry">'+ico('refresh',15)+'Повторить</button><button type="button" class="wb sm" data-hv="cancel">Закрыть</button></div></div></div>';
}
function hvEdPanel(){
 var K=CARD.hvpk,he=hvHostOf(K);if(!he)return '';
 return '<div class="hv-pk in"><div class="ph">'+ico(HVPI[K.p],16)+'Изменить: '+HVSH[K.p]+'</div>'+hvForm(he)+
  '<div class="hv-pa"><span class="s" id="hvPaS">'+hvPaTxt()+'</span><button type="button" class="wb sm" data-hv="cancel">Отмена</button><button type="button" class="wb sm pri" id="hvAdd" data-hv="save"'+(hvCanSave()?'':' disabled')+'>'+ico('check',15)+'Сохранить</button></div></div>';
}
function hvBlkAdd(){
 var H=CARD.hvh,K=CARD.hvpk,hd='<div class="ph">'+ico('plus',16)+'Новая подмена</div>';
 if(K.h===HVSUB)return '<div class="hv-pk in">'+hd+hvScope('')+hvSetup(HVSH0)+'</div>';
 if(!H)return '<div class="hv-pk in">'+hd+'<div class="hv-pa"><span class="s">Загружаю хосты из панели…</span><button type="button" class="wb sm" data-hv="cancel">Отмена</button></div></div>';
 if(!H.ok)return '<div class="hv-pk in">'+hd+hvHMsg(H)+'</div>';
 var hs=hvHostOf(K);
 if(!hs)return '<div class="hv-pk in">'+hd+'<div class="hv-msg"><span class="ic info">'+ico('info',16)+'</span><div><b>Хоста сейчас нет у пользователя</b>Панель не отдаёт этот хост пользователю — добавить к нему нечего.<div class="acts"><button type="button" class="wb sm" data-hv="cancel">Закрыть</button></div></div></div></div>';
 return '<div class="hv-pk in">'+hd+hvScope('')+hvSetup(hs)+'</div>';
}
// Строка «где меняем»: вся подписка (i = -1) или хост панели. Видны только параметры, которые можно поставить выбранным устройствам.
function hvTgt(h,i){
 var K=CARD.hvpk,c=h.caps||{},av=hvPsOf(h.uuid).filter(function(p){return c[p];}),ok=av.filter(function(p){return hvOkP(h.uuid,c,p);}),dis=!ok.length,on=!dis&&K.h===h.uuid,tip=[];
 if(dis)av.forEach(function(p){hvUnfit(p).forEach(function(x){if(tip.indexOf(x)<0)tip.push(x);});});
 var why=!av.length?(h.no||'менять нечего'):(av.every(function(p){return hvUsed(h.uuid,p);})?'всё уже подменено':'не для выбранных устройств');
 return {dis:dis,html:'<div class="hv-hi'+(on?' on':'')+(dis?' dis':'')+'" data-hv="host" data-i="'+i+'" role="button" aria-expanded="'+(on?'true':'false')+'"'+(dis?' aria-disabled="true"':' tabindex="0"')+'><span class="cv">'+ico('chev',15)+'</span>'+
  '<div class="hv-h"><div class="n">'+esc(h.name)+'</div><div class="m">'+(h.sub?'<span class="hv-mt">конфиг целиком</span>':hvChips(h.sec,h.tr,h.proto))+'</div></div>'+
  (dis?'<span class="why"'+(tip.length?' data-tip="'+esc(tip.join('; '))+'"':'')+'>'+esc(why)+'</span>':'<span class="ps">'+ok.map(function(p){return '<span>'+HVSH[p]+'</span>';}).join('')+'</span>')+'</div>'+
  (on?'<div class="hv-hx">'+hvSetup(h)+'</div>':'')};
}
function hvPick(){
 var H=CARD.hvh,K=CARD.hvpk,ok=[],no=[],tail='';
 var put=function(t){(t.dis?no:ok).push(t.html);};
 put(hvTgt(HVSH0,-1));
 // уровню логов список хостов не нужен: он доступен, даже когда панель их не отдала
 if(!H)tail='<div class="hv-sk"></div><div class="hv-sk"></div><div class="hv-sk"></div>';
 else if(!H.ok)tail=hvHMsg(H);
 else H.hosts.forEach(function(h,i){put(hvTgt(h,i));});
 return '<div class="hv-pk"><div class="ph">'+ico('plus',16)+'Новая подмена</div>'+hvScope('')+
  '<div class="hv-pf lbo"><div class="lb">Где меняем</div></div><div class="hv-hl bt" role="group" aria-label="Где меняем">'+ok.join('')+tail+
  (no.length?'<button type="button" class="hv-more" data-hv="tu">'+ico(K.tu?'up':'down',14)+'Недоступно сейчас · '+no.length+'</button>'+(K.tu?no.join(''):''):'')+'</div>'+
  (H&&H.ok?'<div class="hv-pn">'+(H.hosts.length?'Хостов, которые панель исключила из формата ссылок (Xray base64), здесь нет.':'Панель не отдаёт пользователю ни одного хоста.')+'</div>':'')+
  '<div class="hv-pa"><span class="s">'+(K.h?'':'Нажмите на строку — настройки откроются под ней')+'</span><button type="button" class="wb sm" data-hv="cancel">Закрыть</button></div></div>';
}
function hvSec(){
 var L=CARD.mw?(CARD.mw.hv||[]):null,h='<div class="ux-fs" id="hvSec"><div class="t">'+ico('sliders')+'Подмена параметров<span class="sp"></span><span class="hv-imm">сохраняется сразу · панель не меняется</span></div>'+
  '<div class="hv-note">Меняет клиентские параметры только в подписке этого пользователя, для тестов — для всех его устройств или для выбранных. Вся подписка: уровень логов. Хост: отпечаток TLS, фрагментация, шум.</div>';
 if(L===null)return h+'<div class="ux-load">Загрузка…</div></div>';
 if(L.length)h+='<div class="hv-list">'+hvBlocks()+'</div>';
 else if(!(CARD.hvpk&&CARD.hvpk.at==='list'))h+='<div class="hv-empty"><span class="ic">'+ico('sliders',17)+'</span><div><b>Подмен нет</b>Пользователь получает подписку как в панели.</div></div>';
 h+=CARD.hvpk&&CARD.hvpk.at==='list'?hvPick():'<div class="hv-add"><button type="button" class="wb sm" data-hv="open">'+ico('plus',15)+'Добавить подмену</button></div>';
 return h+'</div>';
}
function hvRedraw0(){var s=$('hvSec');if(s&&CARD&&!CARD.create)s.outerHTML=hvSec();}
// Блок перерисовывается целиком, поэтому любая перерисовка держит что-то на месте экрана:
// нажатый элемент (HVCLK), а если нажатия не было — первый видимый хост, блок или открытые настройки.
var HVCLK='';
function hvRedraw(){var sel=HVCLK||hvAutoSel();if(sel)hvRedrawAt(sel);else hvRedraw0();}
function hvClkSel(b){
 if(!b.closest('#hvSec'))return '';var sel='[data-hv="'+b.dataset.hv+'"]';
 ['v','i','id','h','t','k'].forEach(function(a){if(b.dataset[a]!==undefined)sel+='[data-'+a+'="'+CSS.escape(b.dataset[a])+'"]';});
 return document.querySelectorAll('#hvSec '+sel).length===1?sel:'';
}
function hvAutoSel(){
 var s=$('hvSec'),sc=s&&hvScroller(s);if(!sc)return '';var vr=sc.getBoundingClientRect(),xs=s.querySelectorAll('[data-hb],.hv-hi[data-i],.hv-hx,.hv-pk.in'),first='';
 for(var i=0;i<xs.length;i++){var x=xs[i],r=x.getBoundingClientRect();if(r.bottom<=vr.top||r.top>=vr.bottom)continue;
  var sel=x.dataset.hb!==undefined?'.hv-b[data-hb="'+CSS.escape(x.dataset.hb)+'"]':(x.dataset.i!==undefined?'.hv-hi[data-i="'+x.dataset.i+'"]':(x.classList.contains('hv-hx')?'.hv-hx':'.hv-pk.in'));
  // верх целиком на экране — лучший якорь; иначе первый частично видимый
  if(r.top>=vr.top)return sel;if(!first)first=sel;}
 return first;
}
function hvLive(){var e=$('hvErr');if(e)e.innerHTML=hvErrHtml();var a=$('hvAdd');if(a)a.disabled=!hvCanSave();var s=$('hvPaS');if(s)s.textContent=hvPaTxt();
 var pv=$('hvPv'),K=CARD&&CARD.hvpk,h=K&&hvHostOf(K);if(pv&&h)pv.outerHTML=hvPv(K.p,h);var nt=$('hvNts');if(nt&&h)nt.outerHTML=hvNotes(K.p,h);}
function hvOvRow(mw){
 var L=mw?(mw.hv||[]):null;
 if(L===null)return '';
 var gs=hvGroups(L),act=gs.filter(function(G){return !hvGOff(G);}),wait=gs.filter(hvGWait).length,bad=gs.length-act.length,g={},ord=[],PO=['log','fp','frag','noise'];
 act.forEach(function(G){if(!g[G.h]){g[G.h]=[];ord.push(G.h);}g[G.h].push(G);});
 ord.sort(function(a,b){return (b===HVSUB?1:0)-(a===HVSUB?1:0);});
 var one=function(G){var o=G.o,na=hvNa(G);return (o.p==='fp'?esc(o.v):(o.p==='log'?'логи '+esc(hvLvN(o.v)):HVSH[o.p]))+(na?' ('+(na===1?esc(o.al||o.ak):na+' '+plural(na,'устройство','устройства','устройств'))+')':'');};
 var v=gs.length?(act.length?act.length+' '+plural(act.length,'параметр','параметра','параметров')+' · '+ord.map(function(k){return (k===HVSUB?'Подписка':esc(g[k][0].o.n))+': '+g[k].sort(function(a,b){return PO.indexOf(a.o.p)-PO.indexOf(b.o.p);}).map(one).join(', ');}).join(' · '):'<span class="m">не действуют</span>'):'<span class="m">нет</span>';
 var sub=[];
 if(wait)sub.push('<span style="color:var(--c-warn-fg)">'+wait+' ещё не '+plural(wait,'уходил','уходили','уходили')+' в приложение</span>');
 if(bad)sub.push(bad+' не '+plural(bad,'действует','действуют','действуют'));
 var a=canW('users:update')?(gs.length?'<button type="button" class="ux-lk hv-go" data-hv="go">Изменить'+ico('chev',13)+'</button>':'<button type="button" class="wb sm" data-hv="go">Добавить</button>'):'<a class="ux-lk" href="?tab=hostov">Открыть'+ico('chev',13)+'</a>';
 return '<div class="r"><span class="i'+(act.length?' tn-vio':'')+'">'+ico('sliders')+'</span><div class="t"><div class="k">Подмена параметров</div><div class="v">'+v+'</div>'+(sub.length?'<div class="s">'+sub.join(' · ')+'</div>':'')+'</div><div class="a">'+a+'</div></div>';
}
function hvFresh(){var su=CARD.u.su;getj('hv_list','&su='+encodeURIComponent(su)).then(function(d){if(!d.ok||!CARD||CARD.create||CARD.u.su!==su||!CARD.mw)return;CARD.mw.hv=d.hv||[];if(CARD.tab==='edit')hvRedraw();else if(CARD.tab==='ov')drawCard();});}
function hvLoad(then){var su=CARD.u.su;CARD.hvh=null;hvRedraw();getj('hv_hosts','&uid='+encodeURIComponent(CARD.u.id||0)).then(function(d){if(!CARD||CARD.create||CARD.u.su!==su)return;CARD.hvh=d;if(then)then();hvRedraw();});}
function hvDone(d,msg){if(!d||!d.ok){if(window.uiAlert)uiAlert((d&&d.error)||'Ошибка','Подмена не сохранилась');return false;}if(CARD&&CARD.mw)CARD.mw.hv=d.hv||[];hvRedraw();if(d.warn&&window.uiAlert)uiAlert(d.warn,'Сохранено — проверьте ядро клиента');else if(msg)toast(msg);return true;}
function hvScroller(el){for(var e=el&&el.parentElement;e&&e!==document.body;e=e.parentElement){var o=getComputedStyle(e).overflowY;if(o==='auto'||o==='scroll')return e;}return null;}
// Запас внизу прокрутки: когда внизу длинного списка что-то сворачивается, прокрутке не во что упереться — без запаса всё съехало бы вниз.
// Запас убывает сам, пока прокручивают вверх, и не двигает видимое.
function hvSpacer(sc,px){var e=$('hvSp');if(px<1){if(e)e.remove();return;}if(!e||e.parentElement!==sc){if(e)e.remove();e=document.createElement('div');e.id='hvSp';e.setAttribute('aria-hidden','true');e.style.cssText='margin:0;padding:0;border:0;flex:none';sc.appendChild(e);}e.style.height=Math.ceil(px)+'px';}
document.addEventListener('scroll',function(){var e=$('hvSp');if(!e)return;var sc=e.parentElement,need=sc.getBoundingClientRect().bottom-e.getBoundingClientRect().top;if(need<e.offsetHeight-1)hvSpacer(sc,need);},true);
// Сдвинуть прокрутку так, чтобы элемент n снова оказался на высоте t (где был до перерисовки).
function hvHold(t,n){
 if(!n)return;var d=n.getBoundingClientRect().top-t;if(Math.abs(d)<1)return;var sc=hvScroller(n);
 if(!sc){window.scrollBy(0,d);return;}
 for(var i=0;i<3&&Math.abs(d)>=1;i++){
  var want=sc.scrollTop+d,max=sc.scrollHeight-sc.clientHeight;if(want>max){var sp=$('hvSp'),h=sp&&sp.parentElement===sc?sp.offsetHeight:0;hvSpacer(sc,h+want-max);}
  sc.scrollTop=want;d=n.getBoundingClientRect().top-t;
 }
}
// Перерисовка без рывка: элемент sel (обычно тот, на который нажали) остаётся там же на экране, даже если выше или ниже что-то свернулось.
function hvRedrawAt(sel){
 var a=sel&&document.querySelector('#hvSec '+sel),t=a?a.getBoundingClientRect().top:0,sc=hvScroller($('hvSec'));
 // свою привязку прокрутки браузера выключаем: она срабатывает кадром позже и сдвигает уже выставленное
 if(sc)sc.style.overflowAnchor='none';hvRedraw0();
 var n=a&&document.querySelector('#hvSec '+sel);if(!n)return null;hvHold(t,n);return n;
}
// Раскрытое под элементом ушло за нижний край — плавно показать его начало (не выше самого элемента). Если видно — ничего не двигать.
function hvReveal(el){
 if(!el)return;var nx=el.nextElementSibling,p=nx&&/hv-hx|hv-pk/.test(nx.className)?nx:el.closest('.hv-pr')?el.closest('.hv-pr').nextElementSibling:(el.closest('.hv-b')?el.closest('.hv-b').querySelector('.hv-pk.in'):null);if(!p)return;
 var sc=hvScroller(el);if(!sc)return;var vr=sc.getBoundingClientRect(),r=p.getBoundingClientRect();
 if(r.top>vr.bottom-120){var e=el.getBoundingClientRect(),d=Math.min(e.top-vr.top-12,r.top+Math.min(r.height,320)-(vr.bottom-16));if(d>0)sc.scrollTo({top:sc.scrollTop+d,behavior:'smooth'});}
}
function hvSelOf(b){var k=b.dataset.hv;if(k==='host')return '[data-hv="host"][data-i="'+b.dataset.i+'"]';if(k==='ed')return '[data-hv="ed"][data-id="'+b.dataset.id+'"]';if(k==='addh')return '[data-hv="addh"][data-h="'+CSS.escape(b.dataset.h)+'"]';if(k==='sc')return '[data-hv="sc"][data-id="'+b.dataset.id+'"]';return '';}
var HVPOP=null;
function hvPopClose(){if(HVPOP){HVPOP.remove();HVPOP=null;}}
function hvPopOpen(btn,id){
 hvPopClose();var o=hvL().filter(function(x){return x.id===id;})[0];if(!o)return;
 var d=o.till?new Date(o.till*1000):null,dv=d?d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate()):'';
 HVPOP=document.createElement('div');HVPOP.className='hv-pop';HVPOP.setAttribute('data-id',String(id));HVPOP.setAttribute('data-ids',btn.dataset.ids||String(id));
 HVPOP.innerHTML='<div class="t">Срок подмены — после него параметр снова как в панели</div><div class="ux-pre">'+HVTL.map(function(t){return '<button type="button" data-hvpp="'+t[0]+'">'+t[1]+'</button>';}).join('')+'</div><input type="date" id="hvPopD" aria-label="До даты" value="'+dv+'"><div class="a"><button type="button" class="wb sm pri" data-hvpp="ok">Готово</button></div>';
 ($('uxDr')||document.body).appendChild(HVPOP);
 var r=btn.getBoundingClientRect(),w=HVPOP.offsetWidth,h=HVPOP.offsetHeight,x=Math.max(8,Math.min(r.right-w,innerWidth-w-8)),y=r.bottom+6;if(y+h>innerHeight-8)y=Math.max(8,r.top-h-6);
 HVPOP.style.left=x+'px';HVPOP.style.top=y+'px';
}
function hvDateTs(v){if(!v)return 0;var t=new Date(v+'T23:59:59').getTime();return isNaN(t)?0:Math.floor(t/1000);}
function hvNewPk(at){return {h:null,p:null,v:null,f:null,js:false,json:null,t:'0',d:'',ed:0,at:at||'list',sc:'all',aps:[],tu:false,scid:0};}
function hvPickHost(K,uuid){var hs=uuid===HVSUB?HVSH0:null;if(!hs)((CARD.hvh&&CARD.hvh.hosts)||[]).forEach(function(h){if(h.uuid===uuid)hs=h;});if(!hs)return;K.h=uuid;var c=hs.caps||{},p=hvPsOf(uuid).filter(function(x){return hvOkP(uuid,c,x);})[0]||null;if(p)hvSetP(K,p,hs);else{K.p=null;K.v=null;}}
function hvMaskPost(K){return K.p!=='fp'&&K.v==='own'?JSON.stringify(hvMask()):null;}
function hvAct(b){HVCLK=hvClkSel(b);try{hvAct0(b);}finally{HVCLK='';}}
function hvAct0(b){
 var k=b.dataset.hv,K=CARD.hvpk;
 if(k==='go'){cardGo('edit');setTimeout(function(){var s=$('hvSec');if(s)s.scrollIntoView({block:'start',behavior:'smooth'});},60);return;}
 if(k==='open'){CARD.hvpk=hvNewPk('list');if(!CARD.hvh||!CARD.hvh.ok)hvLoad();else hvRedraw();return;}
 if(k==='addh'){var uu=b.dataset.h,sl=hvSelOf(b);
  if(K&&K.at==='blk'&&K.h===uu){CARD.hvpk=null;hvRedrawAt(sl);return;}
  CARD.hvpk=hvNewPk('blk');CARD.hvpk.h=uu;var go=function(){if(CARD.hvpk&&CARD.hvpk.at==='blk'&&CARD.hvpk.h===uu)hvPickHost(CARD.hvpk,uu);};
  if(uu===HVSUB)go();else if(!CARD.hvh||!CARD.hvh.ok)hvLoad(go);else go();hvReveal(hvRedrawAt(sl));return;}
 if(k==='cancel'){var hx=b.closest('.hv-hx'),hi=hx&&hx.previousElementSibling;
  if(K&&K.at==='list'&&hi&&hi.dataset.hv==='host'){K.h=null;K.p=null;K.v=null;K.f=null;K.js=false;K.json=null;hvRedrawAt(hvSelOf(hi));return;}
  var cs=K&&(K.scid?'[data-hv="sc"][data-id="'+K.scid+'"]':K.ed?'[data-hv="ed"][data-id="'+K.ed+'"]':(K.at==='blk'&&K.h?'[data-hv="addh"][data-h="'+CSS.escape(K.h)+'"]':(K.h?'.hv-hi.on':'')));CARD.hvpk=null;hvRedrawAt(cs);return;}
 if(k==='retry'){var KR=CARD.hvpk;hvLoad(KR&&KR.at==='blk'?function(){if(CARD.hvpk===KR)hvPickHost(KR,KR.h);}:null);return;}
 if(k==='more'){CARD.hvall=b.dataset.v==='1';hvRedraw();return;}
 if(hvActRow(b))return;
 if(!K)return;
 if(k==='tu'){K.tu=!K.tu;hvRedraw();return;}
 if(k==='scm'){K.sc=b.dataset.v;if(K.sc==='sel'&&CARD.devs===null)loadDevs();hvFixK();hvRedraw();return;}
 if(k==='app'){var ak=b.dataset.k,ai=K.aps.indexOf(ak);if(ai>-1)K.aps.splice(ai,1);else K.aps.push(ak);hvFixK();hvRedraw();return;}
 if(k==='scsave'){
  if(b.disabled||(K.sc==='sel'&&!K.aps.length))return;var su1=CARD.u.su,sel1=K.sc==='sel';b.disabled=true;
  post('hv_scope',{id:K.scids,apps:JSON.stringify(sel1?K.aps.map(function(x){return {k:x,l:hvDevN(x,(K.apl||{})[x])};}):[])}).then(function(d){if(!CARD||CARD.u.su!==su1)return;if(d&&d.ok)CARD.hvpk=null;
   if(!hvDone(d,sel1?'Подмена теперь только для выбранных устройств — уйдёт при следующем обновлении подписки':'Подмена теперь общая — для всех устройств'))b.disabled=false;});
  return;}
 if(k==='host'){if(b.classList.contains('dis'))return;var hi2=+b.dataset.i,hh=hi2<0?HVSH0:(CARD.hvh&&CARD.hvh.hosts?CARD.hvh.hosts[hi2]:null);if(!hh)return;var hsl=hvSelOf(b);
  if(K.h===hh.uuid){K.h=null;K.p=null;K.v=null;K.f=null;K.js=false;K.json=null;hvRedrawAt(hsl);return;}
  hvPickHost(K,hh.uuid);var hn=hvRedrawAt(hsl);hvReveal(hn);if(hn)hn.focus({preventScroll:true});return;}
 if(k==='pw'){if(b.disabled)return;var hs=hvHostOf(K);if(hs)hvSetP(K,b.dataset.v,hs);hvRedraw();return;}
 if(k==='fp'){if(b.disabled)return;K.v=b.dataset.v;hvRedraw();return;}
 if(k==='pr'){var v=b.dataset.v,hs2=hvHostOf(K);
  if(v==='own'){if(K.v!=='own'){var pm=K.v?{type:K.p==='frag'?'fragment':'noise',settings:(HVPR[K.p][K.v]||{}).s}:null;K.f=pm?hvFields(K.p,pm.settings):null;
   if(!K.f)K.f=K.p==='frag'?{m:hs2&&hs2.caps.hello?'hello':'rec',r:[1,3],l:[100,200],d:[10,20],s:[0,0],ls:'',ds:''}:{mode:'pk',sc:'',it:[{t:'rand',r:[50,100],rr:[0,255],s:'',d:[0,0]}],rs:[0,0]};K.v='own';K.js=false;K.json=null;}}
  else{K.v=v;K.js=false;K.json=null;K.f=hvFields(K.p,(HVPR[K.p][v]||{}).s);}
  hvRedraw();return;}
 if(k==='nm'){K.f.mode=b.dataset.v;if(K.f.mode==='sc'&&!K.f.sc)K.f.sc='noise.lua';hvRedraw();return;}
 if(k==='fm'){if(b.disabled)return;K.f.m=b.dataset.v;if(K.f.m==='rec'&&!hvOk(K.f.r))K.f.r=[1,3];hvRedraw();return;}
 if(k==='js'){if(K.js){var ff=null;try{var jj=JSON.parse(K.json);ff=jj&&jj.type===(K.p==='frag'?'fragment':'noise')?hvFields(K.p,jj.settings):null;}catch(e){}
   if(!ff&&window.uiConfirm){uiConfirm('Эта маска в поля не укладывается — правка JSON пропадёт. Вернуться к полям?',function(){K.js=false;K.json=null;hvRedraw();},'Вернуться',true);return;}
   if(ff)K.f=ff;K.js=false;K.json=null;}
  else{K.json=JSON.stringify(hvErr()?{type:K.p==='frag'?'fragment':'noise',settings:{}}:hvMaskOf(K.p,K.f),null,2);K.js=true;}
  hvRedraw();if(K.js){var ta=$('hvJs');if(ta)ta.focus();}return;}
 if(k==='np'){if(b.disabled)return;var nv=b.dataset.v;if(nv==='add')K.f.it.push({t:'rand',r:[50,100],rr:[0,255],s:'',d:[0,0]});else K.f.it.splice(+nv.split(':')[1],1);hvRedraw();return;}
 if(k==='tl'){K.t=b.dataset.t;K.d='';hvRedraw();return;}
 if(k==='add'){
  if(b.disabled||!hvCanSave())return;var hs3=hvHostOf(K);if(!hs3)return;
  var till=K.d?hvDateTs(K.d):(+K.t?Math.floor(now()/1000)+(+K.t)*86400:0),u=CARD.u,mk=hvMaskPost(K),pd={su:u.su,uid:(CARD.hvh&&CARD.hvh.uid)||u.id||0,un:u.un,p:K.p,v:K.v,till:till};if(!hs3.sub)pd.host=JSON.stringify(hs3);if(K.sc==='sel')pd.apps=JSON.stringify(K.aps.map(function(x){return {k:x,l:hvDevN(x)};}));if(mk!==null)pd.mask=mk;b.disabled=true;
  var hbs=K.at==='blk'?'[data-hv="addh"][data-h="'+CSS.escape(K.h)+'"]':'';
  post('hv_save',pd).then(function(d){if(!CARD||CARD.u.su!==u.su)return;
   if(!(d&&d.ok)){hvDone(d);b.disabled=false;return;}
   CARD.hvpk=null;var ab=hbs&&document.querySelector('#hvSec '+hbs),bh0=ab&&ab.closest('.hv-b').querySelector('.hv-bh'),at0=bh0?bh0.getBoundingClientRect().top:0;
   hvDone(d,'Подмена сохранена — уйдёт при следующем обновлении подписки');
   var nb=document.querySelector('#hvSec .hv-b[data-hb="'+CSS.escape(hs3.uuid)+'"]');if(!nb)return;
   if(bh0)hvHold(at0,nb.querySelector('.hv-bh'));else nb.scrollIntoView({block:'nearest',behavior:'smooth'});});
  return;}
 if(k==='save'){
  if(b.disabled||!hvCanSave())return;var su0=CARD.u.su,mk2=hvMaskPost(K),pd2={id:K.eds||K.ed,v:K.v};if(mk2!==null)pd2.mask=mk2;b.disabled=true;
  post('hv_set',pd2).then(function(d){if(!CARD||CARD.u.su!==su0)return;if(d&&d.ok)CARD.hvpk=null;if(!hvDone(d,'Подмена изменена — уйдёт при следующем обновлении подписки'))b.disabled=false;});
  return;}
}
function hvActRow(b){
 var k=b.dataset.hv;
 if(k==='ed'){var id=+b.dataset.id,o=hvL().filter(function(x){return x.id===id;})[0];if(!o)return;
  if(CARD.hvpk&&CARD.hvpk.ed===id){CARD.hvpk=null;hvRedrawAt(hvSelOf(b));return true;}
  var K=hvNewPk('ed'),s=o.m&&o.m.settings;K.h=o.h;K.p=o.p;K.v=o.v;K.ed=id;K.eds=b.dataset.ids||String(id);
  if(o.v==='own'){K.f=hvFields(o.p,s);if(!K.f){K.js=true;K.json=JSON.stringify(o.m,null,2);}}else K.f=hvFields(o.p,(HVPR[o.p][o.v]||{}).s);
  CARD.hvpk=K;hvReveal(hvRedrawAt(hvSelOf(b)));return true;}
 if(k==='del'){var su=CARD.u.su;uiConfirm('Снять подмену? Параметр снова будет как в панели.',function(){post('hv_del',{id:b.dataset.ids||b.dataset.id}).then(function(d){if(CARD&&CARD.u.su===su){if(CARD.hvpk&&(CARD.hvpk.ed===+b.dataset.id||CARD.hvpk.scid===+b.dataset.id))CARD.hvpk=null;hvDone(d,'Подмена снята — параметр снова как в панели');}});},'Снять',true);return true;}
 if(k==='sc'){var sid=+b.dataset.id,G=hvGroups().filter(function(x){return x.o.id===sid;})[0];if(!G)return true;
  if(CARD.hvpk&&CARD.hvpk.scid===sid){CARD.hvpk=null;hvRedrawAt(hvSelOf(b));return true;}
  var K2=hvNewPk('sc');K2.scid=sid;K2.scids=hvIds(G);K2.h=G.h;K2.p=G.o.p;K2.v=G.o.v;K2.apl={};
  G.rows.forEach(function(x){if(x.ak){K2.aps.push(x.ak);K2.apl[x.ak]=x.al;}});K2.sc=K2.aps.length?'sel':'all';
  CARD.hvpk=K2;if(CARD.devs===null)loadDevs();hvReveal(hvRedrawAt(hvSelOf(b)));return true;}
 if(k==='till'){hvPopOpen(b,+b.dataset.id);return true;}
 return false;
}
document.addEventListener('click',function(e){
 if(!HVPOP)return;var t=e.target;
 var pp=t.closest&&t.closest('.hv-pop [data-hvpp]');
 if(pp){var HVPOP_IDS=HVPOP.getAttribute('data-ids'),id=+HVPOP.getAttribute('data-id'),v=pp.getAttribute('data-hvpp'),till=v==='ok'?hvDateTs(($('hvPopD')||{}).value):(+v?Math.floor(now()/1000)+(+v)*86400:0),su=CARD&&CARD.u.su;hvPopClose();
  post('hv_set',{id:HVPOP_IDS||id,till:till}).then(function(d){if(CARD&&CARD.u.su===su)hvDone(d,'Срок подмены изменён');});return;}
 if(!(t.closest&&t.closest('.hv-pop,[data-hv="till"]')))hvPopClose();
},true);
document.addEventListener('scroll',function(e){if(HVPOP&&!(e.target&&e.target.closest&&e.target.closest('.hv-pop')))hvPopClose();},true);
document.addEventListener('change',function(e){var t=e.target;if(!CARD||CARD.create)return;
 if(t.matches&&t.matches('#uxDr [data-hvsel]')){var su=CARD.u.su;post('hv_set',{id:t.getAttribute('data-hvsel'),v:t.value}).then(function(d){if(CARD&&CARD.u.su===su)hvDone(d,'Подмена сохранена — уйдёт при следующем обновлении подписки');});return;}
 if(t.matches&&t.matches('#uxDr [data-hvnt]')&&CARD.hvpk&&CARD.hvpk.f){var it=CARD.hvpk.f.it[+t.getAttribute('data-hvnt')];if(it){it.t=t.value;if(it.t==='rand'){if(!hvOk(it.r))it.r=[50,100];if(!hvOk(it.rr))it.rr=[0,255];}else it.s='';}hvRedraw();return;}
 if(t.id==='hvPd'&&CARD.hvpk){CARD.hvpk.d=t.value;hvRedraw();}
});
document.addEventListener('input',function(e){var t=e.target,K=CARD&&!CARD.create&&CARD.hvpk;if(!K||!t.closest||!t.closest('#uxDr'))return;
 var r=t.getAttribute('data-hvrg');
 if(r&&K.f){var x=t.value.trim(),ps=r.split('.'),o=K.f;for(var i=0;i<ps.length-1;i++)o=o[ps[i]];o[ps[ps.length-1]]=x===''?NaN:(/^\d+$/.test(x)?+x:NaN);hvLive();return;}
 var ls=t.getAttribute('data-hvls');
 if(ls&&K.f){K.f[ls]=t.value;hvLive();return;}
 if(t.getAttribute('data-hvsc')&&K.f){K.f.sc=t.value;hvLive();return;}
 var tx=t.getAttribute('data-hvtx');
 if(tx!==null&&K.f){K.f.it[+tx].s=t.value;hvLive();return;}
 if(t.id==='hvJs'){K.json=t.value;hvLive();}
});
document.addEventListener('keydown',function(e){if((e.key==='Enter'||e.key===' ')&&e.target.matches&&e.target.matches('#uxDr .hv-hi[data-hv]')){e.preventDefault();e.target.click();}});
function loadDevs(){var su=CARD.u.su;CARD.devs=false;getj('hwids','&uuid='+encodeURIComponent(CARD.u.rv)).then(function(d){if(!CARD||CARD.create||CARD.u.su!==su)return;CARD.devs=d.ok?(d.devices||[]):[];CARD.devErr=d.ok?'':(d.error||'Ошибка');if(CARD.tab==='dev'||CARD.tab==='ov')drawCard();else if(CARD.tab==='edit'&&CARD.hvpk)hvRedraw();});}
function devHtml(u){
 if(!CARD.devs)return '<div class="ux-load">Загрузка…</div>';
 if(CARD.devErr)return '<div class="ux-warn">'+esc(CARD.devErr)+'</div>';
 var ds=CARD.devs,h='<div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:.8rem"><span class="muted" style="font-size:.88rem">Устройств: <b style="color:var(--text-strong)">'+ds.length+'</b>'+(hwEff(u).lim?' из '+hwEff(u).lim:'')+' · лимит: '+esc(hwEff(u).d)+'</span>'+(ds.length>1?'<button type="button" class="wb sm bad" data-a="delall" data-w="hwid-user-devices:delete">'+ico('trash')+'Удалить все</button>':'')+'</div>';
 if(!ds.length)return h+'<div class="ux-empty">Устройств нет — клиент ещё не присылал HWID.</div>';
 return h+ds.map(function(d,i){var hw=d.hwid||'',bl=C.hwb.indexOf(String(hw).toLowerCase())>-1,dt=Date.parse(d.updatedAt||d.createdAt||'');return '<div class="ux-dev"><div class="l"><span class="os">'+ico('dev',17)+'</span><div style="min-width:0"><div class="m1">'+esc(d.deviceModel||d.platform||'Устройство')+(bl?' <span class="ux-pill st-bad" style="font-size:.66rem">блок</span>':'')+'</div><div class="m2">'+esc([d.platform,d.osVersion].filter(Boolean).join(' ')||'ОС неизвестна')+(d.userAgent?' · '+esc(d.userAgent):'')+'</div><div class="m3">'+esc(hw)+(isNaN(dt)?'':' · '+fdt(dt))+'</div></div></div><div class="a"><button type="button" class="wb sm" data-a="hwblock" data-i="'+i+'">'+ico(bl?'check':'ban')+(bl?'Разблок.':'Блок')+'</button><button type="button" class="wb sm bad" data-a="hwdel" data-i="'+i+'" data-w="hwid-user-devices:delete">'+ico('trash')+'Удалить</button></div></div>';}).join('');
}
function sessTile(u){
 var m=SX[u.id]||null;
 var v=SESS.on?((m?m.iw:0)+' IP <span style="font-size:.74rem;color:var(--muted);font-weight:500">'+winTxt()+'</span>'):'<span style="font-size:.9rem">сбор выкл.</span>';
 var d=u.on?'онлайн '+ago(u.on*1000)+(u.node?' · '+esc(nodeName(u.node)||'нода '+u.node.slice(0,8)):''):'не подключался';
 return '<div class="go" data-tab="sess" role="button" tabindex="0" data-tip="Открыть сессии"><div class="k">Сессии'+ico('chev',13)+'</div><div class="v">'+v+'</div><div class="d">'+d+'</div></div>';
}
function anomTile(u){
 var f=sesFlag(u),sd=CARD.sess,tot=sd&&sd.an?sd.an.length:null;
 if(!SESS.on)return '<div class="go" data-tab="anom" role="button" tabindex="0"><div class="k">Аномалии'+ico('chev',13)+'</div><div class="v"><span style="font-size:.9rem">сбор выкл.</span></div></div>';
 if(!SESS.an.length)return '<div class="go" data-tab="anom" role="button" tabindex="0" data-tip="Схема пуста — настройки внизу вкладки"><div class="k">Аномалии'+ico('chev',13)+'</div><div class="v"><span style="font-size:.9rem">не отслеживаются</span></div></div>';
 return '<div class="go'+(f?(f.lvl==='bad'?' bad':' warn'):'')+'" data-tab="anom" role="button" tabindex="0" data-tip="Журнал аномалий"><div class="k">Аномалии'+ico('chev',13)+'</div><div class="v">'+(f?f.n:0)+(tot!==null?' <span style="font-size:.85rem;color:var(--muted);font-weight:500">/ '+tot+'</span>':'')+'</div><div class="d">'+(tot!==null?'сейчас / за '+SESS_ANK+' дн':(f?'сейчас':'нет открытых'))+'</div></div>';
}
function loadSess(){var su=CARD.u.su,u=CARD.u;CARD.sess=false;getj('sess_user','&id='+encodeURIComponent(u.id||0)+'&su='+encodeURIComponent(u.su||'')+'&sq='+encodeURIComponent(uSq(u).join(','))).then(function(d){if(!CARD||CARD.create||CARD.u.su!==su)return;CARD.sess=d.ok?d:{rows:[],nodes:{},err:d.error||'Ошибка'};if(d.ok&&u.id){if(d.m)SX[u.id]=d.m;else delete SX[u.id];}if(CARD.tab==='sess'||CARD.tab==='anom'||CARD.tab==='ov')drawCard();});}
function loadLive(){var su=CARD.u.su,u=CARD.u;if(!canW(SESS.sc.user)||!canW(SESS.sc.user_res)){CARD.live={err:roTip(canW(SESS.sc.user)?SESS.sc.user_res:SESS.sc.user)};return;}CARD.live=false;getj('sess_live','&rv='+encodeURIComponent(u.rv)+'&sq='+encodeURIComponent(uSq(u).join(','))).then(function(d){if(!CARD||CARD.create||CARD.u.su!==su)return;CARD.live=d.ok?{nodes:d.nodes||[],ts:d.ts||0}:{err:d.error||'Ошибка'};if(CARD.tab==='sess')drawCard();});}
function flag(cc){return /^[A-Z]{2}$/.test(cc||'')?'<span class="ux-fl" data-tip="'+cc+'">'+String.fromCodePoint(0x1F1A5+cc.charCodeAt(0),0x1F1A5+cc.charCodeAt(1))+'</span>':'';}
function hasFlag(s){return /[\u{1F1E6}-\u{1F1FF}]{2}/u.test(s||'');}
function sInfo(sd,id){var n=sd&&sd.nodes&&sd.nodes[id];return{n:n&&n.n?n.n:(nodeName(id)||'нода '+String(id).slice(0,8)),h:n&&n.h&&n.h.length?n.h:[],cc:n&&n.cc||''};}
function sNode(sd,id){var i=sInfo(sd,id);return i.h.length?i.h.join(', '):i.n;}
function sTip(sd,id){var i=sInfo(sd,id);return i.h.length?'Нода: '+i.n:'';}
function provHtml(x){var p=[];if(x.cc)p.push(flag(x.cc)||'<span class="ux-cc">'+esc(x.cc)+'</span>');p.push(x.org?'<b>'+esc(x.org)+'</b>':(x.asn?'<b>AS'+x.asn+'</b>':'<span>провайдер неизвестен</span>'));if(x.sub)p.push(esc(x.sub));if(x.city&&x.city!==x.sub)p.push(esc(x.city));return p.join(' · ');}
var ACT_TIP='Когда с этого IP последний раз открылось новое соединение. Пока идёт долгая загрузка в одном соединении, время не меняется';
function actTxt(a,e){var t=fdt(a*1000);return fd(a*1000)===fd(e*1000)?t.split(' в ')[1]:t.replace(' в ',' ');}
function spanTxt(s,e){var a=fdt(s*1000),b=fdt(e*1000);if(fd(s*1000)===fd(e*1000))return a.replace(' в ',' ')+'–'+b.split(' в ')[1];return a.replace(' в ',' ')+' – '+b.replace(' в ',' ');}
function netKey(ip){return ip.indexOf(':')>-1?'n6:'+ip.split(':').slice(0,3).join(':'):'n4:'+ip.split('.').slice(0,3).join('.');}
function sessSum(rows,days){var t=now()/1000-days*86400,ips={},as={},nd={},sec=0;rows.forEach(function(r){if(r.e<t)return;ips[r.ip]=1;as[r.asn>0?'a'+r.asn:netKey(r.ip)]=1;nd[r.node]=1;sec+=Math.max(r.e,t)-Math.max(r.s,t)+SESS.every;});return{ip:Object.keys(ips).length,as:Object.keys(as).length,nd:Object.keys(nd).length,h:Math.round(sec/360)/10};}
function sessGroups(rows){
 var G={},lv=now()/1000-SESS.gap;
 rows.forEach(function(r){
  var gk=r.asn>0?'a'+r.asn:'i'+r.ip,g=G[gk]||(G[gk]={k:gk,cc:r.cc,asn:r.asn,org:r.org,R:{},e:0,ips:{}});
  if(r.e>g.e)g.e=r.e;g.ips[r.ip]=1;if(!g.org&&r.org)g.org=r.org;if(!g.cc&&r.cc)g.cc=r.cc;
  var rk=r.sub||'',rg=g.R[rk]||(g.R[rk]={I:{},C:{}}),x=rg.I[r.ip]||(rg.I[r.ip]={ip:r.ip,nodes:{},s:r.s,e:r.e,n:0,sec:0,live:false,a:0});
  if(r.city&&r.city!==rk)rg.C[r.city]=1;x.nodes[r.node]=1;if(r.a>x.a)x.a=r.a;x.s=Math.min(x.s,r.s);x.e=Math.max(x.e,r.e);x.n++;x.sec+=r.e-r.s+SESS.every;if(r.e>=lv)x.live=true;
 });
 return Object.keys(G).map(function(k){return G[k];}).sort(function(a,b){return b.e-a.e;});
}
function liveHtml(){
 var L=CARD.live;
 if(L===null||L===false)return '<div class="ux-load">Спрашиваем ноды через панель…</div>';
 if(L.err)return '<div class="ux-warn">'+esc(L.err)+'</div>';
 if(!L.nodes.length)return '<div class="ux-empty" style="padding:1rem">Сейчас подключений нет'+(L.ts?' · '+fdt(L.ts*1000).replace(' в ',' '):'')+'</div>';
 var rows=[];
 L.nodes.forEach(function(n){n.ips.forEach(function(x){var lbl=n.h&&n.h.length?n.h.join(', '):(n.name||'нода '+String(n.node).slice(0,8));rows.push('<div><span class="nd"'+(n.h&&n.h.length?' data-tip="'+esc(hostTip(n.name,n.h))+'"':'')+'>'+(n.ncc&&!hasFlag(lbl)?flag(n.ncc):'')+'<span>'+esc(lbl)+'</span></span><span class="ip">'+esc(x.ip)+'</span><span class="pv">'+provHtml(x)+(x.seen?'<span class="ux-act" data-tip="'+ACT_TIP+'">активность '+ago(x.seen*1000)+'</span>':'')+'</span><button type="button" class="wb sm" data-a="sdrop" data-ip="'+esc(x.ip)+'" data-w="'+esc(SESS.sc.drop)+'">'+ico('ban')+'Сбросить</button></div>');});});
 return '<div class="ux-live">'+rows.join('')+'</div><div class="muted" style="font-size:.76rem;margin:-.1rem 0 .4rem">Снимок '+fdt(L.ts*1000).replace(' в ',' ')+' · IP остаётся в списке, пока с него открыто соединение.</div>';
}
function sessHtml(u){
 var h='',sd=CARD.sess,sc=SESS.sc,hasLive=CARD.live&&CARD.live.nodes&&CARD.live.nodes.length;
 if(!SESS.on)h+='<div class="ux-gb ux-fcb"><div class="h">'+ico('info',18)+'История не собирается</div><p>Сбор сессий выключен — включите его внизу вкладки «Пользователи». «Сейчас онлайн» работает и без него.</p></div>';
 else if(!SESS.alive)h+='<div class="ux-gb ux-fcb bad"><div class="h">'+ico('alert',18)+'Планировщик не запущен</div><p>История не пополняется. Строки для cron — <a href="?tab=sysinfo">«О системе»</a>, блок «Планировщик».</p></div>';
 h+='<div class="ux-sect">Сейчас онлайн<span class="sp"></span><button type="button" class="wb sm" data-a="slive"'+(CARD.live===false?' disabled':'')+'>'+ico('refresh')+'Обновить</button>'+(hasLive?'<button type="button" class="wb sm bad" data-a="sdropall" data-w="'+esc(sc.drop)+'">'+ico('ban')+'Сбросить все</button>':'')+'</div>';
 h+=liveHtml();
 if(sd===null||sd===false)return h+'<div class="ux-load">Загрузка истории…</div>';
 if(sd.err)return h+'<div class="ux-warn">'+esc(sd.err)+'</div>';
 var sw=sessSum(sd.rows,SESS.win),s7=sessSum(sd.rows,7),s30=sessSum(sd.rows,30),m=(u.id&&SX[u.id])||sd.m||null;
 h+='<div class="ux-sect">'+winTxt().charAt(0).toUpperCase()+winTxt().slice(1)+'<span class="sp"></span></div>';
 h+='<div class="ux-dk ux-dk5"><div><div class="k">IP</div><div class="v">'+sw.ip+'</div><div class="d">разных</div></div><div><div class="k">Пик IP</div><div class="v">'+(m?m.pi:0)+'</div><div class="d">одновременно</div></div><div><div class="k">Провайдеров</div><div class="v">'+(m?m.da:sw.as)+'</div><div class="d">разных</div></div><div><div class="k">Нод</div><div class="v">'+sw.nd+'</div></div><div><div class="k">Часов онлайн</div><div class="v">'+sw.h+'</div><div class="d">шаг '+Math.round(SESS.every/60)+' мин</div></div></div>';
 h+='<div class="ux-sl"><span><b>7 дн</b> '+s7.ip+' IP · '+s7.as+' пров. · '+s7.nd+' '+plural(s7.nd,'нода','ноды','нод')+' · '+s7.h+' ч</span><span><b>30 дн</b> '+s30.ip+' IP · '+s30.as+' пров. · '+s30.nd+' '+plural(s30.nd,'нода','ноды','нод')+' · '+s30.h+' ч</span></div>';
 h+='<div class="ux-sect">История за 30 дней<span class="sp"></span></div>';
 if(!sd.rows.length)return h+'<div class="ux-empty">Записей пока нет.</div>';
 var G=sessGroups(sd.rows),open=G.length<=3;
 h+=G.map(function(g){
  var regs=Object.keys(g.R).sort(function(a,b){return(a===''?1:0)-(b===''?1:0)||a.localeCompare(b);});
  return '<details class="ux-sg"'+(open?' open':'')+'><summary>'+ico('chev',14).replace('<svg','<svg class="ch"')+(g.cc?flag(g.cc):'')+'<span class="sp">'+esc(g.org||(g.asn?'AS'+g.asn:'Провайдер неизвестен'))+(g.asn&&g.org?' <span class="muted" style="font-weight:500">AS'+g.asn+'</span>':'')+'</span><span class="st">'+Object.keys(g.ips).length+' IP · '+ago(g.e*1000)+'</span></summary>'+
   regs.map(function(rk){var ips=Object.keys(g.R[rk].I).map(function(k){return g.R[rk].I[k];}).sort(function(a,b){return b.e-a.e;});
    return '<div class="rg">'+(regs.length>1||rk?'<div class="rt">'+(rk?esc(rk):'регион неизвестен')+(Object.keys(g.R[rk].C).length?' <span class="muted" style="font-weight:500">· '+esc(Object.keys(g.R[rk].C).sort().join(', '))+'</span>':'')+'</div>':'')+ips.map(function(x){var ids=Object.keys(x.nodes),nn=ids.map(function(id){return sNode(sd,id);}).join(', '),tp=ids.map(function(id){return sTip(sd,id);}).filter(Boolean).join('; ');tp=tp?tp+(ids.some(function(id){return sInfo(sd,id).h.length>1;})?HT_MANY:''):nn;return '<div class="ux-sr'+(x.live?' live':'')+'"><span class="ip">'+esc(x.ip)+'</span><span class="nd"'+(tp?' data-tip="'+esc(tp)+'"':'')+'>'+esc(nn)+'</span><span class="tm"><b>'+spanTxt(x.s,x.e)+'</b><br>'+x.n+' '+plural(x.n,'сессия','сессии','сессий')+' · '+(Math.round(x.sec/360)/10)+' ч'+(x.a?'<span class="ux-act" data-tip="'+ACT_TIP+'">активность '+actTxt(x.a,x.e)+'</span>':'')+'</span></div>';}).join('')+'</div>';
   }).join('')+'</details>';
 }).join('');
 return h;
}
function durTxtS(sec){sec=Math.max(0,Math.round(sec));if(sec<90)return sec+' с';var m=Math.round(sec/60);if(m<90)return m+' мин';var h=Math.floor(m/60);m=m%60;if(h<48)return h+' ч'+(m?' '+m+' мин':'');return Math.round(h/24)+' дн';}
function anomWhy(ev){var L=SESS.anm;return (ev.h||[]).map(function(h){var m=(L[h[0]]||h[0]);if(ev.e)m=m.replace(/ сейчас$/,'');return m.charAt(0).toUpperCase()+m.slice(1)+' <b>'+h[1]+'</b> при пороге <b>'+h[2]+'</b>';}).join(' · ')+(ev.dev?' <span class="muted" style="font-size:.78rem">(устройств: '+ev.dev+')</span>':'');}
// IP события: провайдер (AS, без него — сеть /24 или /48) → регион → IP; метка — с IP обновлялась подписка.
function anomIps(ips,sd){
 if(!ips.length)return '';
 var G={},ord=[];
 ips.forEach(function(x){var k=x.asn>0?'a'+x.asn:netKey(x.ip),g=G[k];if(!g){g=G[k]={x:x,R:{},rk:[],n:0};ord.push(k);}if(!g.x.org&&x.org)g.x=x;var r=x.sub||'';if(!g.R[r]){g.R[r]=[];g.rk.push(r);}g.R[r].push(x);g.n++;});
 return ord.map(function(k){var g=G[k],h=g.x,rk=g.rk.sort(function(a,b){return(a===''?1:0)-(b===''?1:0)||a.localeCompare(b);});
  var nm=h.asn>0?esc(h.org||'AS'+h.asn)+(h.org?' <span class="as">AS'+h.asn+'</span>':''):'Провайдер неизвестен <span class="as">сеть '+esc(k.slice(3)+(k.charAt(1)==='4'?'.0/24':'::/48'))+'</span>';
  return '<div class="an-pg"><div class="an-ph">'+(h.cc?flag(h.cc):'')+'<span class="nm">'+nm+'</span><span class="c">'+g.n+' IP</span></div>'+
   rk.map(function(r){return (rk.length>1||r?'<div class="an-rt">'+(r?esc(r):'регион неизвестен')+'</div>':'')+g.R[r].map(function(x){var nd=sd?sNode(sd,x.node):'',q=x.rq;
    return '<div class="an-r"><span class="ip">'+esc(x.ip)+'</span><span class="nd">'+esc(nd)+'</span>'+(q?'<span class="rq" data-tip="'+esc('Подписку с этого IP обновляли '+q.n+' '+plural(q.n,'раз','раза','раз')+', последний — '+fdt(q.t*1000).replace(' в ',' ')+(q.app?' · '+q.app:''))+'">'+ico('check')+'подписка '+fdt(q.t*1000).split(' в ')[1]+'</span>':'<span></span>')+'</div>';}).join('');}).join('')+'</div>';
 }).join('');
}
function anomSub(ips){var n=ips.filter(function(x){return !!x.rq;}).length;return ips.length?'<div class="an-sub">Подписку обновляли с <b>'+n+'</b> из '+ips.length+' IP · за сутки до начала и во время аномалии</div>':'';}
function anomHtml(u){
 var h='',sd=CARD.sess;
 if(!SESS.on)return '<div class="ux-gb ux-fcb"><div class="h">'+ico('info',18)+'Сбор сессий выключен</div><p>Аномалии считаются по снимкам опроса — включите сбор внизу вкладки «Пользователи».</p></div>';
 if(!SESS.an.length)h+='<div class="ux-gb ux-fcb"><div class="h">'+ico('info',18)+'Схема пуста — аномалии не отслеживаются</div><p>История копится, но ни одно условие не задано. Соберите группу условий в блоке «Сессии и аномалии» внизу вкладки «Пользователи».</p></div>';
 if(sd===null||sd===false)return h+'<div class="ux-load">Загрузка журнала…</div>';
 if(sd.err)return h+'<div class="ux-warn">'+esc(sd.err)+'</div>';
 var ev=sd.an||[];
 h+='<div class="ux-sect">Журнал за '+SESS_ANK+' дн<span class="sp"></span><span class="muted" style="text-transform:none;letter-spacing:0;font-weight:500">'+ev.length+' '+plural(ev.length,'событие','события','событий')+'</span></div>';
 if(!ev.length)return h+'<div class="ux-empty">Аномалий не было.</div>';
 return h+ev.map(function(e){var open=!e.e,st=e.s*1000,en=(e.e||e.l)*1000;
  var t=open?'с '+fdt(st).replace(' в ',' ')+' · идёт '+durTxtS(now()/1000-e.s):fdt(st).replace(' в ',' ')+' — '+(fd(st)===fd(en)?fdt(en).split(' в ')[1]:fdt(en).replace(' в ',' '))+' · '+durTxtS(e.e-e.s);
  return '<div class="an-ev'+(e.lvl==='warn'?' w':'')+(open?'':' closed')+'"><div class="an-evh"><span class="g">'+esc(e.g)+'</span><span class="t">'+t+'</span><span class="st'+(open?' open':'')+'">'+(open?'открыта':'закрыта')+'</span></div><div class="an-why">'+anomWhy(e)+'</div>'+anomSub(e.ips||[])+anomIps(e.ips||[],sd)+'</div>';}).join('');
}
// Конструктор схемы: группы ИЛИ, внутри И/ИЛИ; состояние — в скрытом поле формы, сохраняет автосохранение формы.
var AN=null;
function anSel(cls,opts,val){return '<select class="'+cls+'">'+Object.keys(opts).map(function(k){return '<option value="'+k+'"'+(k===val?' selected':'')+'>'+esc(opts[k])+'</option>';}).join('')+'</select>';}
function anRead(g){var L=SESS.anm,K=SESS.ank;var parts=g.c.map(function(c){var m=L[c.m]||c.m;return '<b>'+m.charAt(0).toUpperCase()+m.slice(1)+' больше '+(c.k==='abs'?c.n:(K[c.k]+' '+c.n))+'</b>';});return 'Читается: '+parts.join(g.op==='and'?' и ':' или ')+' → '+(g.lvl==='warn'?'жёлтый':'красный')+' значок.';}
function anDraw(){
 var box=$('uxAnB');if(!box||!SESS)return;
 if(!AN.length){box.innerHTML='<div class="an-empty"><div class="ic">'+ico('alert',20)+'</div><div><div class="t">Схема пуста — аномалии не отслеживаются</div><div class="d">История копится. Соберите группу условий или начните с типовой.</div></div><div class="act"><button type="button" class="btn" data-an="def">'+ico('plus',15)+'Типовая схема</button><button type="button" class="btn ghost" data-an="add">Новая группа</button></div></div>';return;}
 box.innerHTML=AN.map(function(g,gi){
  return (gi?'<div class="an-or"><span>ИЛИ</span></div>':'')+'<div class="an-g'+(g.lvl==='warn'?' w':'')+'" data-g="'+gi+'"><div class="an-gh"><input class="nm" value="'+esc(g.name)+'" maxlength="40" aria-label="Название группы">'+
   '<span class="an-seg" data-tip="Цвет значка"><button type="button" class="'+(g.lvl==='bad'?'on':'')+'" data-an="lvl" data-v="bad"><span class="dot"></span>Аномалия</button><button type="button" class="'+(g.lvl==='warn'?'on':'')+'" data-an="lvl" data-v="warn"><span class="dot w"></span>Взглянуть</button></span>'+
   '<button type="button" class="an-ib del" data-an="gdel" data-tip="Удалить группу">'+ico('trash',16)+'</button></div>'+
   '<div class="an-gh"><span class="hint">Сработает, если</span><span class="an-seg"><button type="button" class="'+(g.op==='and'?'on':'')+'" data-an="op" data-v="and">все условия</button><button type="button" class="'+(g.op==='or'?'on':'')+'" data-an="op" data-v="or">любое из условий</button></span></div>'+
   g.c.map(function(c,ci){return '<div class="an-c" data-c="'+ci+'">'+anSel('m',SESS.anm,c.m)+'<span class="op">больше</span>'+anSel('k',SESS.ank,c.k)+'<input class="num" type="number" min="'+(c.k==='mul'?1:0)+'" max="'+(c.k==='mul'?20:999)+'" value="'+c.n+'"><button type="button" class="an-ib del" data-an="cdel" data-tip="Убрать условие">'+ico('x',15)+'</button></div>';}).join('')+
   '<div class="an-add"><button type="button" data-an="cadd">'+ico('plus',14)+'условие</button></div><div class="an-read">'+anRead(g)+'</div></div>';
 }).join('')+'<div class="an-foot"><button type="button" class="btn ghost" data-an="add">'+ico('plus',15)+'Группа</button><button type="button" class="btn ghost" data-an="def">Типовая схема</button></div>';
}
function anSync(submit){var inp=$('uxAnJson');if(!inp)return;inp.value=JSON.stringify(AN.map(function(g){return{name:g.name,lvl:g.lvl,op:g.op,c:g.c};}));if(submit){var f=inp.form;if(f&&f.requestSubmit)f.requestSubmit();else if(f)f.dispatchEvent(new Event('submit',{cancelable:true}));}}
function anInit(){
 var box=$('uxAnB');if(!box||!SESS)return;
 AN=(SESS.an||[]).map(function(g){return{name:g.name,lvl:g.lvl,op:g.op,c:g.c.map(function(c){return{m:c.m,k:c.k,n:c.n};})};});
 anDraw();
 function grp(t){var g=t.closest('.an-g');return g?AN[+g.getAttribute('data-g')]:null;}
 function cond(t){var c=t.closest('.an-c'),g=grp(t);return c&&g?g.c[+c.getAttribute('data-c')]:null;}
 box.addEventListener('click',function(e){
  var b=e.target.closest('[data-an]');if(!b)return;
  var a=b.getAttribute('data-an'),g=grp(b);
  if(a==='def'){AN=(SESS.andef||[]).map(function(x){return{name:x.name,lvl:x.lvl,op:x.op,c:x.c.map(function(c){return{m:c.m,k:c.k,n:c.n};})};});}
  else if(a==='add'){AN.push({name:'Группа '+(AN.length+1),lvl:'bad',op:'or',c:[{m:'ip',k:'mul',n:2}]});}
  else if(a==='gdel'&&g){AN.splice(AN.indexOf(g),1);}
  else if(a==='cadd'&&g){g.c.push({m:'asn',k:'add',n:1});}
  else if(a==='cdel'&&g){var c=cond(b);g.c.splice(g.c.indexOf(c),1);if(!g.c.length)AN.splice(AN.indexOf(g),1);}
  else if((a==='lvl'||a==='op')&&g){g[a]=b.getAttribute('data-v');}
  else return;
  anDraw();anSync(true);
 });
 // Поля без name: автосохранение формы их не шлёт, но событие change/focusout ловит — к этому моменту JSON уже обновлён.
 box.addEventListener('change',function(e){var t=e.target,g=grp(t),c=cond(t);if(!g)return;
  if(t.classList.contains('m')&&c)c.m=t.value;else if(t.classList.contains('k')&&c){c.k=t.value;if(c.k==='mul'&&c.n<1)c.n=1;}else if(t.classList.contains('num')&&c)c.n=Math.max(c.k==='mul'?1:0,Math.min(c.k==='mul'?20:999,parseInt(t.value,10)||0));else if(t.classList.contains('nm'))g.name=t.value.trim()||g.name;else return;
  anSync(false);var rd=t.closest('.an-g').querySelector('.an-read');if(rd)rd.innerHTML=anRead(g);
 },true);
 box.addEventListener('focusout',function(e){var t=e.target;if(t.classList.contains('nm')||t.classList.contains('num'))t.dispatchEvent(new Event('change',{bubbles:true}));},true);
}
anInit();
function sessDrop(cu,ip){
 cfm({ic:'ban',tone:'warn',title:ip?'Сбросить соединения с IP':'Сбросить все соединения',sub:'<b>'+esc(cu.un)+'</b>'+(ip?' · <code>'+esc(ip)+'</code>':''),notes:[['info','info','Клиент переподключится сам','подписка и ключи не меняются'],['net','info','На всех подключённых нодах','']].concat(ip?[['alert','warn','Отключит этот IP у всех пользователей','за одним адресом (NAT) бывает несколько']]:[]),ok:'Сбросить',onOk:function(){busy(true);post('sess_drop',{rv:cu.rv,ip:ip||''}).then(function(d){busy(false);if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка','Панель не приняла');return;}cfClose();toast(ip?'Соединения с '+ip+' сброшены':'Соединения сброшены · '+cu.un);setTimeout(function(){if(CARD&&CARD.u&&CARD.u.su===cu.su&&CARD.tab==='sess'){CARD.live=null;drawCard();}},1500);});}});
}
function dayLbl(s){var m=/^(\d{4})-(\d{2})-(\d{2})/.exec(s||'');return m?m[3]+'.'+m[2]:String(s||'');}
function uNode(s){return s.h&&s.h.length?s.h.join(', '):(s.name||'нода '+String(s.node||'').slice(0,8));}
var UMAX=8;
function uCol(s,i){return i>=UMAX?'var(--ch8)':(s.c||'var(--ch'+(i%8+1)+')');}
function uhN(el){return el.dataset.n==='o'?'o':+el.dataset.n;}
function loadUsage(){var su=CARD.u.su,u=CARD.u,d=CARD.ud;CARD.uh=null;CARD.uht=null;if(!canW(USG.sc)){CARD.usage={err:roTip(USG.sc)};if(CARD.tab==='usage')drawCard();return;}CARD.usage=false;getj('usage','&rv='+encodeURIComponent(u.rv)+'&d='+d+'&sq='+encodeURIComponent(uSq(u).join(','))).then(function(r){if(!CARD||CARD.create||CARD.u.su!==su||CARD.ud!==d)return;CARD.usage=r.ok?r:{err:r.error||'Ошибка'};if(CARD.tab==='usage')drawCard();});}
function uhlApply(){
 var dr=$('uxDr');if(!dr||!CARD)return;
 var n=CARD.uh!=null?CARD.uh:(CARD.uht!=null?CARD.uht:null);
 dr.querySelectorAll('.ux-ch,.ux-cs').forEach(function(el){el.classList.toggle('hl',n!==null);});
 dr.querySelectorAll('.ux-ch b,.ux-cs b').forEach(function(b){var k=+b.dataset.n;b.classList.toggle('on',n!==null&&(n==='o'?k>=UMAX:k===n));});
 dr.querySelectorAll('.ux-ut>div[data-n],.ux-tdl>div[data-n]').forEach(function(r){r.classList.toggle('on',CARD.uh!=null&&uhN(r)===CARD.uh);});
}
// «Сегодня»: последние сутки из того же ответа панели (сутки по UTC, как и весь график).
function todayHtml(u,D){
 var n=D.days.length,S=D.series,td=new Date((D.ts||0)*1000||now()).toISOString().slice(0,10),old=new Date(now()).toISOString().slice(0,10)!==td,i=-1,k;
 for(k=n-1;k>=0;k--)if(String(D.days[k]).slice(0,10)===td){i=k;break;}
 var v=i>=0?(D.tot[i]||0):0,parts=[],ps=0,pa=0;
 if(i>=0)S.forEach(function(s,j){var x=s.data[i]||0;if(x>0)parts.push([x,j]);});
 parts.sort(function(a,b){return b[0]-a[0];});
 D.tot.forEach(function(x,j){if(j!==i&&x>0){ps+=x;pa++;}});
 var avg=pa?ps/pa:0,r=avg?v/avg:0,t=new Date(now()),el=t.getUTCHours()*60+t.getUTCMinutes();
 var d0=Date.UTC(t.getUTCFullYear(),t.getUTCMonth(),t.getUTCDate()),loc=function(ms){var d=new Date(ms);return p2(d.getHours())+':'+p2(d.getMinutes());};
 var off=-t.getTimezoneOffset(),rng=off?'00:00–23:59 UTC · у вас '+loc(d0)+'–'+loc(d0+DAY-60000):'00:00–23:59';
 // День ещё не закончился: показываем, какую долю обычного дня уже набрали, а не «больше/меньше».
 var cmp=!v?'':(!avg?'<span>первый день с трафиком за период</span>':(r>1.05?'<span class="ux-pill st-warn">'+ico('up',12)+'в '+r.toFixed(1).replace('.',',')+' раза больше обычного</span>':'<span class="ux-pill st-mut">пока '+Math.round(r*100)+'% от обычного</span>')+'<span>обычно '+fb(avg)+' в день</span>');
 var left=u.tl?Math.max(0,u.tl-u.used):0;
 var h='<div class="ux-sect ux-wr">Сегодня, '+esc(dayLbl(td))+'<span class="sp"></span><span class="ux-tdr" data-tip="Панель считает трафик по суткам UTC">'+esc(rng)+'</span></div>'+(old?'<div class="ux-warn">Сутки по UTC сменились после загрузки — это данные за '+esc(dayLbl(td))+'. Нажмите «Обновить».</div>':'')+'<div class="ux-td">';
 h+='<div><div class="k">За сутки</div><div class="big">'+fb(v)+'</div><div class="cmp">'+(cmp||'<span>'+(old?'подключений не было':'подключений пока не было')+'</span>')+'</div>'+
  (old?'':'<div class="tm"><span>прошло '+Math.floor(el/60)+' ч '+p2(el%60)+' мин</span><span>ещё '+Math.floor((1440-el)/60)+' ч '+p2((1440-el)%60)+' мин</span></div><div class="ux-bar lv-i"><i style="width:'+(el/1440*100).toFixed(1)+'%"></i></div>')+
  (u.tl?'<div class="lim">До лимита осталось <b>'+fb(left)+'</b> из '+fb(u.tl)+'</div>':'')+'</div>';
 if(!v)return h+'</div>';
 var top=parts.slice(0,4),rest=parts.slice(4),rt=rest.reduce(function(a,p){return a+p[0];},0),pct=function(x){var q=x/v*100;return (q>0&&q<1?'&lt;1':Math.round(q))+'%';};
 h+='<div><div class="k">По серверам · '+parts.length+'</div><div class="ux-cs">'+parts.map(function(p){var s=S[p[1]];return '<b data-n="'+p[1]+'" style="flex:'+p[0]+' 0 0;background:'+uCol(s,p[1])+'" data-tip="'+esc(uNode(s)+' · '+fb(p[0]))+'"></b>';}).join('')+'</div><div class="ux-tdl">'+
  top.map(function(p){var s=S[p[1]],lbl=uNode(s);return '<div data-a="uhl" data-n="'+p[1]+'"><span class="sw" style="background:'+uCol(s,p[1])+'"></span><span class="nd" data-tip="'+esc(lbl)+'">'+(s.cc&&!hasFlag(lbl)?flag(s.cc):'')+'<span>'+esc(lbl)+'</span></span><span class="tv">'+fb(p[0])+'</span><span class="pc">'+pct(p[0])+'</span></div>';}).join('')+
  (rest.length?'<div class="oth"><span class="sw" style="background:var(--ch8);opacity:.6"></span><span class="nd"><span>Прочие · '+rest.length+'</span></span><span class="tv">'+fb(rt)+'</span><span class="pc">'+pct(rt)+'</span></div>':'')+'</div></div></div>';
 return h;
}
function usageHtml(u){
 var D=CARD.usage,ld=D===null||D===false;
 var h='<div class="ux-sect ux-wr">Трафик по дням<span class="sp"></span><span class="ux-ctl"><span class="ux-seg">'+USG.opts.map(function(d){return '<button type="button" data-a="ud" data-d="'+d+'" class="'+(CARD.ud===d?'on':'')+'"'+(ld?' disabled':'')+'>'+d+' дн</button>';}).join('')+'</span><button type="button" class="wb sm" data-a="urefresh"'+(ld?' disabled':'')+'>'+ico('refresh')+'Обновить</button></span></div>';
 if(ld)return h+'<div class="ux-load">Спрашиваем панель…</div>';
 if(D.err)return h+'<div class="ux-warn">'+esc(D.err)+'</div>';
 h=todayHtml(u,D)+h;
 var n=D.days.length,sum=D.sum||0,mx=0,mi=-1,act=0,S=D.series;
 D.tot.forEach(function(v,i){if(v>0)act++;if(v>mx){mx=v;mi=i;}});
 var top=S[0]||null,lim=u.tl?(u.ts==='NO_RESET'?Math.round(sum/u.tl*100)+'% от лимита':'лимит '+fb(u.tl)+(STRAT_S[u.ts]?' · сброс: '+STRAT_S[u.ts]:'')):'лимита нет';
 h+='<div class="ux-dk"><div><div class="k">За '+CARD.ud+' дн</div><div class="v">'+fb(sum)+'</div><div class="d">'+esc(lim)+'</div></div>'+
  '<div><div class="k">В день</div><div class="v">'+fb(act?sum/act:0)+'</div><div class="d">'+(act?'в '+act+' '+plural(act,'активный день','активных дня','активных дней'):'подключений не было')+'</div></div>'+
  '<div><div class="k">Пик</div><div class="v">'+fb(mx)+'</div><div class="d">'+(mi>=0&&mx>0?dayLbl(D.days[mi]):'—')+'</div></div>'+
  '<div><div class="k">Серверов</div><div class="v">'+S.length+'</div><div class="d">'+(top&&sum?esc(uNode(top))+' — '+Math.round(top.total/sum*100)+'%':'—')+'</div></div></div>';
 if(!sum||!n)return h+'<div class="ux-empty">За этот период трафика не было.</div>';
 h+='<div class="ux-ch'+(n>45?' d90':'')+'">'+D.tot.map(function(v,i){
  var pct=mx&&v>0?Math.max(2,v/mx*100):0,parts=[],segs='';
  S.forEach(function(s,k){var x=s.data[i]||0;if(x<=0)return;parts.push([x,k]);segs+='<b data-n="'+k+'" style="height:'+(x/v*100).toFixed(2)+'%;background:'+uCol(s,k)+'"></b>';});
  parts.sort(function(a,b){return b[0]-a[0];});
  var tip=dayLbl(D.days[i])+' · '+fb(v)+parts.slice(0,6).map(function(p){return '\n'+uNode(S[p[1]])+' — '+fb(p[0]);}).join('')+(parts.length>6?'\nещё '+(parts.length-6):'');
  return '<i class="'+(v>0?'':'z')+'" style="height:'+pct.toFixed(1)+'%" data-tip="'+esc(tip)+'">'+segs+'</i>';}).join('')+'</div>';
 h+='<div class="ux-chx"><span>'+esc(dayLbl(D.days[0]))+'</span>'+(n>2?'<span>'+esc(dayLbl(D.days[Math.floor(n/2)]))+'</span>':'')+'<span>'+esc(dayLbl(D.days[n-1]))+'</span></div>';
 var main=S.slice(0,UMAX),rest=S.slice(UMAX),tot30=sum/Math.max(1,act);
 h+='<div class="ux-sect">По серверам<span class="sp"></span>'+(rest.length?'<span style="font-weight:500;text-transform:none;letter-spacing:0">'+UMAX+' из '+S.length+' · остальные в «прочих»</span>':'')+'</div>';
 h+='<div class="ux-cs">'+S.map(function(s,k){var p=s.total/sum*100;return '<b data-n="'+k+'" style="flex:'+s.total+' 0 0;background:'+uCol(s,k)+'" data-tip="'+esc(uNode(s)+' · '+(p>0&&p<1?'<1':Math.round(p))+'% · '+fb(s.total))+'"></b>';}).join('')+'</div>';
 var pcTxt=function(p){return (p>0&&p<1?'&lt;1':Math.round(p))+'%';};
 h+='<div class="ux-ut"><div class="hd"><span></span><span>Сервер</span><span>Доля</span><span class="r">За период</span><span class="r">В день</span></div>';
 h+=main.map(function(s,k){var p=s.total/sum*100,lbl=uNode(s),ad=s.data.filter(function(x){return x>0;}).length;return '<div data-a="uhl" data-n="'+k+'"><span class="sw" style="background:'+uCol(s,k)+'"></span><span class="nd"'+(s.h&&s.h.length?' data-tip="'+esc(hostTip(s.name,s.h))+'"':'')+'>'+(s.cc&&!hasFlag(lbl)?flag(s.cc):'')+'<span>'+esc(lbl)+'</span></span><span class="sh"><span class="ux-bar"><i style="width:'+p.toFixed(1)+'%;background:'+uCol(s,k)+'"></i></span><span class="pc">'+pcTxt(p)+'</span></span><span class="tv">'+fb(s.total)+'</span><span class="d2"><i>в день</i>'+fb(ad?s.total/ad:0)+'</span></div>';}).join('');
 if(rest.length){var rt=rest.reduce(function(a,s){return a+s.total;},0),rp=rt/sum*100;h+='<div class="oth" data-a="uhl" data-n="o"><span class="sw"></span><span class="nd"><span>Прочие · '+rest.length+' '+plural(rest.length,'сервер','сервера','серверов')+'</span></span><span class="sh"><span class="ux-bar"><i style="width:'+Math.max(rp,1).toFixed(1)+'%;background:var(--ch8)"></i></span><span class="pc">'+pcTxt(rp)+'</span></span><span class="tv">'+fb(rt)+'</span><span class="d2">—</span></div>';}
 h+='<div class="ft"><span></span><span>Всего · '+CARD.ud+' дн</span><span class="sh"><span class="ux-bar"><i style="width:100%;background:var(--muted);opacity:.4"></i></span><span class="pc">100%</span></span><span class="tv">'+fb(sum)+'</span><span class="d2"><i>в день</i>'+fb(tot30)+'</span></div></div>';
 h+='<div class="muted" style="font-size:.76rem;margin-top:.6rem">Данные панели, сутки по UTC · '+fdt(D.ts*1000).replace(' в ',' ')+' · наведите или нажмите на сервер, чтобы выделить его на графике</div>';
 return h;
}
function loadHist(){var su=CARD.u.su;CARD.hist=false;getj('ua_hist','&su='+encodeURIComponent(su)).then(function(d){if(!CARD||CARD.create||CARD.u.su!==su)return;CARD.hist=d.ok?d.ev:[];if(CARD.tab==='hist')drawCard();});}
var EVN={'user.created':'Создан','user.modified':'Изменён в панели','user.deleted':'Удалён','user.revoked':'Новые ключи или ссылка','user.disabled':'Выключен','user.enabled':'Включён','user.limited':'Лимит трафика','user.expired':'Истёк','user.traffic_reset':'Сброс трафика','user.expiration':'Напоминание о сроке','user.first_connected':'Первое подключение','user.not_connected':'Давно не подключался','user.bandwidth_usage_threshold_reached':'Порог трафика','user_hwid_devices.added':'Новое устройство','user_hwid_devices.deleted':'Устройство удалено'};
var OPN={patch:'Изменение',reset_traffic:'Сброс трафика',enable:'Включение',disable:'Выключение',revoke:'Новые ключи',create:'Создание',delete:'Удаление'};
function srcL(s){if(s==='admin')return 'из админки';if(s==='first_conn')return 'срок от подключения';if(/^grace/.test(s))return 'грейс';return s;}
function histHtml(u){
 if(!CARD.hist)return '<div class="ux-load">Загрузка…</div>';
 var ev=CARD.hist;
 var foot='<p class="muted" style="font-size:.8rem;margin-top:1rem"><a href="?tab=reqlog&amp;rl_hours=0&amp;rl_q='+encodeURIComponent(u.su)+'">Лог запросов →</a> &nbsp; <a href="?tab=whlog&amp;wh_user='+encodeURIComponent(u.su)+'">Лог вебхуков →</a></p>';
 if(!ev.length)return '<div class="ux-empty">Записей пока нет.</div>'+foot;
 var dv=function(x){return typeof x==='number'?fdt(x*1000):esc(x);};
 return '<div class="ux-tl">'+ev.map(function(e){
  var ic,tn,t,s;
  if(e.k==='rq'){ic='sendh';tn='st-info';t='Запрос подписки';s=esc([e.app||'клиент не распознан',e.dev||e.os].filter(Boolean).join(' · '))+(e.dec&&e.dec!=='normal'?' <span class="ux-pill '+(e.dec==='blocked'||e.dec==='error'?'st-bad':(e.dec==='grace'?'st-vio':'st-warn'))+'" style="font-size:.66rem">'+esc(({blocked:'блок',expired:'истёк',grace:'грейс',error:'ошибка',hwid_limit:'лимит HWID',hwid_none:'нет HWID'})[e.dec]||e.dec)+'</span>':'');}
  else if(e.k==='wh'){ic='pencil';tn='st-mut';t=EVN[e.ev]||e.ev;s=(e.dev?[esc(e.dev)]:[]).concat((e.d||[]).map(function(x){return esc(x.l)+': '+dv(x.a)+' → '+dv(x.b);})).join('<br>')+(e.mw===1?' <span class="ux-pill st-ok" style="font-size:.66rem">прослойка</span>':(e.mw===0?' <span class="ux-pill st-mut" style="font-size:.66rem">извне</span>':''));}
  else{ic='layers';tn=e.ok?'st-ok':'st-bad';t='Прослойка: '+(OPN[e.op]||e.op).toLowerCase();s=esc(srcL(e.src))+(e.f&&e.f.length?' · '+esc(e.f.join(', ')):'')+(e.ok?'':' · <span style="color:var(--c-bad-fg)">'+esc(e.err||'ошибка')+'</span>');}
  return '<div><span class="tm">'+fdt(e.t*1000).replace(' в ',' ')+'</span><span class="ic '+tn+'">'+ico(ic,13)+'</span><span class="tx"><b>'+esc(t)+'</b><span class="s">'+s+'</span></span></div>';
 }).join('')+'</div>'+foot;
}

function snapF(u){return{upd:u.upd||'',exp:expMs(u),status:u.st==='DISABLED'?'DISABLED':'ACTIVE',tl:u.tl,ts:u.ts,hw:u.hw,sq:u.sq.slice().sort(),ex:u.ex||'',tag:u.tag||'',desc:u.desc||'',tg:u.tg||'',email:u.em||''};}
function newF(){var d=new Date(now()+30*DAY);d.setSeconds(0,0);return{exp:d.getTime(),status:'ACTIVE',tl:0,ts:'NO_RESET',hw:null,sq:[],ex:'',tag:'',desc:'',tg:'',email:'',username:'',addsub:'',fc:false,t0:now(),nolog:false,tpl:''};}
function graceF(g,F){F.sq=g.sq.slice().sort();F.tl=g.tl;F.ts=g.ts;F.hw=g.hw;if(g.ex!==null)F.ex=g.ex||'';}
var LBL={exp:'Срок',status:'Статус',tl:'Лимит трафика',ts:'Сброс трафика',hw:'Лимит устройств',sq:'Сквады',ex:'Внешний сквад',tag:'Тег',desc:'Описание',tg:'Telegram ID',email:'Email'};
var FICO={exp:'cal',status:'power',tl:'wave',ts:'refresh',hw:'dev',sq:'net',ex:'link',tag:'tag',desc:'edit',tg:'send',email:'mail'};
var API={exp:'expireAt',status:'status',tl:'trafficLimitBytes',ts:'trafficLimitStrategy',hw:'hwidDeviceLimit',sq:'activeInternalSquads',ex:'externalSquadUuid',tag:'tag',desc:'description',tg:'telegramId',email:'email'};
function fmtF(k,v){if(k==='exp')return v?fdt(v):'—';if(k==='status')return v==='ACTIVE'?'включён':'выключен';if(k==='tl')return v?fb(v):'без лимита';if(k==='ts')return(STRAT.filter(function(s){return s[0]===v;})[0]||['',v])[1];if(k==='hw')return hwTxt(v);if(k==='sq')return v.map(sqName).join(', ')||'нет';if(k==='ex')return exName(v)||'нет';return v===''?'—':v;}
function fmtH(k,v){if(k==='sq')return chips(v);return esc(fmtF(k,v));}
function apiVal(k,v){if(k==='exp')return Math.round(v/1000);if(k==='ex')return v||null;return v;}
function diffList(){
 if(!CARD||!CARD.F)return[];if(CARD.create){var F0=CARD.F;return(F0.username||F0.addsub||F0.desc.trim()||F0.tag||F0.tg||F0.email)?[1]:[];}
 var O=CARD.O,F=CARD.F,out=[];
 Object.keys(LBL).forEach(function(k){var a=O[k],b=F[k];if(k==='sq'){if(a.join()!==b.join())out.push(k);}else if(k==='exp'){if(Math.abs(a-b)>59000)out.push(k);}else if(String(a==null?'':a)!==String(b==null?'':b)||(k==='hw'&&a!==b))out.push(k);});
 return out;
}
function grTouch(d){return d.some(function(k){return ['exp','status','tl','ts','hw','sq','ex'].indexOf(k)>-1;});}
function errs(){
 var F=CARD.F,E={},cr=CARD.create;
 if(cr&&F.fc&&F.exp>now()&&fcDur(F)<3600)E.exp='С первого подключения — срок от часа';
 if(F.exp<=now()&&(cr||Math.abs(F.exp-CARD.O.exp)>59000))E.exp='Панель не принимает дату в прошлом';
 if(cr){if(!/^[a-zA-Z0-9_-]{3,36}$/.test(F.username))E.username=F.username?'3–36 символов: латиница, цифры, _ и -':'Обязательное поле';else if(U.some(function(u){return u.un.toLowerCase()===F.username.toLowerCase();}))E.username='Такое имя уже есть в панели';
  if(F.addsub&&!/^https?:\/\//i.test(F.addsub))E.addsub='Адрес начинается с http:// или https://';}
 if(F.tag&&!/^[A-Z0-9_]{1,16}$/.test(F.tag))E.tag='До 16 символов: A–Z, 0–9, _';
 if(F.email&&!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(F.email))E.email='Неверный email';
 if(F.tg&&!/^\d{1,15}$/.test(F.tg))E.tg='Только цифры';
 if(F.hw!==null&&F.hw!==0&&!(F.hw>=1))E.hw='Укажите число';
 if(!cr&&isGr(CARD.u)&&CARD.restore&&Math.abs(F.exp-CARD.O.exp)<60000)E.exp='Поставьте новую дату';
 return E;
}
function fsec(ic,t,body){return '<div class="ux-fs"><div class="t">'+ico(ic)+t+'<span class="sp"></span></div>'+body+'</div>';}
function was(){var u=CARD.u;if(CARD.create||!u||!isGr(u)||!CARD.restore)return '';return ' <span class="ux-was">прежнее</span>';}
function formHtml(create){
 if(!CARD.F){CARD.F=create?newF():snapF(CARD.u);CARD.O=create?newF():snapF(CARD.u);if(!create&&isGr(CARD.u)&&CARD.restore)graceF(gInfo(CARD.u),CARD.F);if(create&&META&&!CARD.F.sq.length){}}
 var F=CARD.F,u=CARD.u,gr=!create&&isGr(u),h='';
 if(create)h+='<div class="ux-dh"><div class="r1"><div class="ux-av">'+ico('plus',20)+'</div><div><div class="nm">Новый пользователь</div><div class="id">Создаётся в панели Remnawave</div></div><button type="button" class="ux-ib x" data-close aria-label="Закрыть">'+ico('x',18)+'</button></div></div>';
 h+='<div class="ux-db" id="uxForm">';
 if(create){
  h+='<div class="ux-fs"><div class="ux-g2"><div class="ux-f"><label for="fUser">Имя пользователя</label><input type="text" id="fUser" class="mono" value="'+esc(F.username)+'" placeholder="ivan_petrov" autocomplete="off" spellcheck="false"><div class="ux-err" data-e="username"></div><div class="hint2" style="font-size:.76rem;color:var(--muted)">Латиница, цифры, _ и -, 3–36 символов. Изменить потом нельзя.</div></div>'+
  '<div class="ux-f"><label for="fTpl">Заполнить как у пользователя</label><select id="fTpl"><option value="">— не заполнять —</option>'+U.slice().sort(function(a,b){return a.un.localeCompare(b.un);}).map(function(x){return '<option value="'+esc(x.su)+'"'+(F.tpl===x.su?' selected':'')+'>'+esc(x.un)+'</option>';}).join('')+'</select><div class="hint2" style="font-size:.76rem;color:var(--muted)">Возьмёт сквады, трафик, устройства и тег.</div></div></div></div>';
 }
 if(gr){var g=gInfo(u),fr=CARD.restore&&u.st==='LIMITED';
  h+='<div class="ux-gb"><label class="ux-opt"><input type="checkbox" class="ux-cbx" id="fRestore"'+(CARD.restore?' checked':'')+'><span><b>Вернуть прежний тариф</b><span class="d">Поставьте новую дату — остальное вернётся как до грейса.</span></span></label>'+
  (CARD.restore?graceRows(u,g):'<p style="font-size:.82rem">Грейс завершится, сохранятся значения из формы.</p>')+
  '<label class="ux-opt" style="margin-top:.7rem"><input type="checkbox" class="ux-cbx" id="fResetTr"'+(CARD.resetTr||fr?' checked':'')+(fr?' disabled':'')+'><span><b>Сбросить использованный трафик</b><span class="d">'+(fr?'«Лимит» снимается только сбросом трафика.':'Как при обычном выходе из грейса.')+'</span></span></label></div>';
 }
 h+=fsec('cal','Срок и статус',
  '<div class="ux-g2"><div class="ux-f"><label for="fExp">Дата окончания'+(gr&&CARD.restore?' <span class="ux-was">новая</span>':'')+'</label><input type="datetime-local" id="fExp" value="'+dlv(F.exp)+'"><div class="ux-err" data-e="exp"></div>'+
  '<div class="ux-pre">'+[[1,'+1 мес'],[3,'+3 мес'],[6,'+6 мес'],[12,'+1 год']].map(function(p){return '<button type="button" data-mon="'+p[0]+'">'+p[1]+'</button>';}).join('')+'<button type="button" data-mon="2099">2099</button></div>'+
  '<div class="ux-will" id="fWill"></div></div>'+
  '<div class="ux-f"><label for="fSt">Статус</label><div class="ux-sw" style="border:1px solid var(--line);border-radius:9px;padding:.55rem .7rem;background:var(--bg2)"><div><b style="color:var(--text-strong);font-size:.88rem">'+(create?'Создать включённым':'Подписка включена')+'</b><div class="d">'+(create?'Выключите, чтобы завести заранее':'Выключенный не подключается')+'</div></div><label class="switch" style="margin:0"><input type="checkbox" id="fSt"'+(F.status==='ACTIVE'?' checked':'')+'><span class="sl"></span></label></div>'+
  (!create&&u.st==='EXPIRED'?'<div class="hint2" style="font-size:.76rem;color:var(--muted);margin-top:.3rem">Новая дата в будущем вернёт статус «Активен».</div>':'')+
  (!create&&u.st==='LIMITED'?'<div class="hint2" style="font-size:.76rem;color:var(--c-warn-fg);margin-top:.3rem">«Лимит» снимется, если поднять или убрать лимит трафика.</div>':'')+'</div></div>'+
  (create?'<div class="ux-fcw"><label class="ux-opt"><input type="checkbox" class="ux-cbx" id="fFc"'+(F.fc?' checked':'')+(C.wh&&canW('users:update')?'':' disabled')+'><span><b>Срок — с первого подключения</b><button type="button" class="qh" data-help="firstconn" aria-label="Справка: срок с первого подключения">?</button><span class="d" id="fFcT"></span></span></label></div>':''));
 var tb=F.tl&&F.tl>=1024*GB&&F.tl%(1024*GB)===0,tlVal=F.tl?(tb?F.tl/1024/GB:gbv(F.tl)):'';
 h+=fsec('wave','Трафик'+was(),
  '<div class="ux-g2"><div class="ux-f"><label for="fTl">Лимит трафика</label><div class="ux-inl"><input type="number" id="fTl" min="0" step="any" value="'+tlVal+'" placeholder="без лимита"><select id="fTlU" aria-label="Единица"><option value="gb"'+(tb?'':' selected')+'>ГБ</option><option value="tb"'+(tb?' selected':'')+'>ТБ</option></select></div>'+
  '<div class="ux-pre">'+[0,50,100,200,500].map(function(x){return '<button type="button" data-gb="'+x+'">'+(x?x+' ГБ':'Без лимита')+'</button>';}).join('')+'</div>'+
  (!create?'<div class="hint2" style="font-size:.76rem;color:var(--muted);margin-top:.35rem">Использовано: '+fb(u.used)+'</div>':'')+'</div>'+
  '<div class="ux-f"><label for="fTs">Сброс трафика</label><select id="fTs">'+STRAT.map(function(s){return '<option value="'+s[0]+'"'+(F.ts===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('')+'</select><div class="hint2" style="font-size:.76rem;color:var(--muted)">Когда панель обнуляет использованное.</div></div></div>');
 var hm=F.hw===null?'def':(F.hw===0?'off':'num');
 h+=fsec('dev','Устройства'+was(),
  '<div class="ux-seg" id="fHwM">'+[['def','Как в панели'+(function(){var h=create?(META&&META.hwid?{s:META.hwid}:null):hwSrc(u);return h&&h.s.enabled&&h.s.limit!=null?' · '+h.s.limit:'';})()],['off','Без лимита'],['num','Своё число']].map(function(m){return '<button type="button" data-hm="'+m[0]+'" class="'+(hm===m[0]?'on':'')+'">'+m[1]+'</button>';}).join('')+'</div>'+
  '<div class="ux-inl" id="fHwBox" style="margin-top:.6rem;max-width:14rem'+(hm==='num'?'':';display:none')+'"><input type="number" id="fHw" min="1" value="'+(F.hw>0?F.hw:3)+'" aria-label="Лимит устройств"><span class="muted" style="font-size:.84rem;white-space:nowrap">устройств</span></div><div class="ux-err" data-e="hw"></div>'+
  '<div class="hint2">'+(function(){var h=create?(META&&META.hwid?{s:META.hwid}:null):hwSrc(u);if(!h)return 'Работает, если в панели включён лимит HWID.';if(!h.s.enabled)return 'Лимит HWID в панели выключен — число устройств сейчас не ограничено.';return 'Общий лимит '+(h.from==='ex'?'внешнего сквада':'панели')+': '+h.s.limit+'.';})()+'</div>');
 var sqList=META?META.sq:null;
 h+=fsec('net','Доступ'+was(),
  '<div class="ux-f"><label>Внутренние сквады</label>'+(sqList?'<div class="ux-sqg" id="fSq">'+sqList.map(function(s){var on=F.sq.indexOf(s.uuid)>-1;return '<label class="ux-sqi'+(on?' on':'')+(s.uuid===GSQ?' gr':'')+'"><input type="checkbox" class="ux-cbx" value="'+esc(s.uuid)+'"'+(on?' checked':'')+'><span class="nm">'+esc(s.name)+'</span><span class="c" data-tip="Пользователей в скваде">'+(s.members||0)+'</span></label>';}).join('')+'</div>':'<div class="ux-load">Загрузка сквадов…</div>')+
  (F.sq.indexOf(GSQ)>-1&&GSQ?'<div class="hint2" style="color:var(--c-violet-fg)">Грейс-сквад обычно ставит и снимает прослойка.</div>':'')+'</div>'+
  '<div class="ux-f" style="margin-top:.8rem;max-width:22rem"><label for="fEx">Внешний сквад</label><select id="fEx"><option value="">— нет —</option>'+(META?META.ex.map(function(x){return '<option value="'+esc(x.uuid)+'"'+(F.ex===x.uuid?' selected':'')+'>'+esc(x.name)+'</option>';}).join(''):(F.ex?'<option value="'+esc(F.ex)+'" selected>'+esc(exName(F.ex))+'</option>':''))+'</select></div>');
 h+=fsec('tag','Метки и контакты',
  '<div class="ux-g2"><div class="ux-f"><label for="fTag">Тег</label><input type="text" id="fTag" class="mono" value="'+esc(F.tag)+'" placeholder="VIP" maxlength="16" spellcheck="false"><div class="ux-err" data-e="tag"></div></div>'+
  '<div class="ux-f"><label for="fTg">Telegram ID</label><input type="text" id="fTg" inputmode="numeric" class="mono" value="'+esc(F.tg)+'" placeholder="528114200"><div class="ux-err" data-e="tg"></div></div>'+
  '<div class="ux-f"><label for="fEm">Email</label><input type="email" id="fEm" value="'+esc(F.email)+'" placeholder="user@example.com"><div class="ux-err" data-e="email"></div></div>'+
  '<div class="ux-f" style="grid-column:1/-1"><label for="fDesc">Описание</label><textarea id="fDesc" rows="2" placeholder="Видно только в панели и здесь">'+esc(F.desc)+'</textarea></div></div>');
 if(create){
  h+=fsec('layers','Прослойка',
   '<div class="ux-f"><label for="fAdd">Доп-подписка</label><input type="text" id="fAdd" class="mono" value="'+esc(F.addsub)+'" placeholder="https://…/sub/… — необязательно" spellcheck="false"><div class="ux-err" data-e="addsub"></div><div class="hint2">Серверы второй подписки подмешаются в ссылку.</div></div>'+
   '<label class="ux-opt" style="margin-top:.8rem"><input type="checkbox" class="ux-cbx" id="fNolog"'+(F.nolog?' checked':'')+'><span><b>Не писать запросы в лог</b><span class="d">Например, для своих тестовых пользователей.</span></span></label>');
 }
 if(!create)h+=hvSec();
 h+='</div><div class="ux-df"><span class="chg" id="fChg"></span><span class="sp"></span>'+(create?'<button type="button" class="wb" data-close>Отмена</button>':'<button type="button" class="wb" id="fRevert">Сбросить</button>')+'<button type="button" class="wb pri" id="fSave" data-w="'+(create?'users:create':'users:update')+'">'+(create?'Создать':'Сохранить')+'</button></div>';
 return h;
}
function addMon(ts,m){var d=new Date(ts);if(m===2099)d.setFullYear(2099);else d.setMonth(d.getMonth()+m);return d.getTime();}
function bindForm(create){
 var root=$('uxDr'),F=CARD.F;
 function upd(){
  if(!CARD||!CARD.F)return;
  var E=errs(),allE=errs(),d=diffList(),u=CARD.u,T=CARD.touched||(CARD.touched={});
  Object.keys(E).forEach(function(k){if(create&&!CARD.tried&&!T[k])delete E[k];});
  root.querySelectorAll('[data-e]').forEach(function(el){el.textContent=E[el.dataset.e]||'';});
  var map={exp:'fExp',username:'fUser',tag:'fTag',tg:'fTg',email:'fEm',addsub:'fAdd'};
  Object.keys(map).forEach(function(k){var el=$(map[k]);if(el)el.classList.toggle('err',!!E[k]);});
  if(!create){var cm={exp:'fExp',tl:'fTl',ts:'fTs',ex:'fEx',tag:'fTag',tg:'fTg',email:'fEm',desc:'fDesc'};Object.keys(cm).forEach(function(k){var el=$(cm[k]);if(el)el.classList.toggle('chg',d.indexOf(k)>-1&&!E[k]);});}
  var w=$('fWill');if(w)w.innerHTML=F.exp>now()?(create&&F.fc?'Подписка на <b>'+esc(durTxt(fcDur(F)))+'</b>, отсчёт пойдёт с первого подключения':'До <b>'+fdt(F.exp)+'</b> · '+rel(F.exp)):'';
  var sw=$('fSt');if(sw&&create){if(F.fc){F.status='ACTIVE';sw.checked=true;}sw.disabled=!!F.fc;}
  var ft=$('fFcT');if(ft)ft.innerHTML=!C.wh?'Нужен вебхук панели — сначала задайте «Секрет вебхука» во вкладке «Подключение».':(!canW('users:update')?esc(roTip('users:update'))+' — дату по подключению записать не выйдет.':(F.fc&&F.exp>now()?'Ждём подключения до <b>'+fdt(fcWait(F))+'</b>'+(fcDur(F)>FC_MAX?' (не дольше 30 дней)':'')+'. Не подключится — истечёт как обычно.':'Пользователь сразу активен, а срок начнёт идти, когда он впервые подключится.'));
  var c=$('fChg');if(c){if(create)c.textContent=Object.keys(E).length?'Исправьте поля, отмеченные красным':'';else c.innerHTML=d.length?'Изменено: <b>'+d.length+'</b> · '+d.map(function(k){return LBL[k].toLowerCase();}).join(', '):'Нет изменений';}
  var s=$('fSave');if(s){var sc=create?'users:create':'users:update';s.disabled=!canW(sc)||(!create&&(!!Object.keys(allE).length||!d.length));if(!create)s.textContent=isGr(u)&&grTouch(d)&&CARD.restore?'Вернуть тариф и сохранить':'Сохранить';}
 }
 CARD.upd=upd;
 var on=function(id,ev,fn){var el=$(id);if(el)el.addEventListener(ev,fn);};
 var touch=function(k){if(CARD)(CARD.touched||(CARD.touched={}))[k]=1;};
 on('fUser','input',function(){F.username=this.value.trim();upd();});
 on('fUser','blur',function(){touch('username');upd();});
 on('fExp','input',function(){var t=new Date(this.value).getTime();if(!isNaN(t)){F.exp=t;F.t0=now();}touch('exp');upd();});
 on('fSt','change',function(){F.status=this.checked?'ACTIVE':'DISABLED';upd();});
 on('fFc','change',function(){F.fc=this.checked;touch('exp');upd();});
 var tlRead=function(){var v=parseFloat($('fTl').value),m=$('fTlU').value==='tb'?1024*GB:GB;F.tl=v>0?Math.round(v*m):0;upd();};
 on('fTl','input',tlRead);on('fTlU','change',tlRead);
 on('fTs','change',function(){F.ts=this.value;upd();});
 on('fHw','input',function(){F.hw=parseInt(this.value,10)||NaN;upd();});
 on('fEx','change',function(){F.ex=this.value;upd();});
 on('fTag','input',function(){var p=this.selectionStart;this.value=this.value.toUpperCase();this.setSelectionRange(p,p);F.tag=this.value.trim();upd();});
 on('fTag','blur',function(){touch('tag');upd();});
 on('fTg','input',function(){F.tg=this.value.trim();upd();});
 on('fTg','blur',function(){touch('tg');upd();});
 on('fEm','input',function(){F.email=this.value.trim();upd();});
 on('fEm','blur',function(){touch('email');upd();});
 on('fDesc','input',function(){F.desc=this.value;upd();});
 on('fAdd','input',function(){F.addsub=this.value.trim();upd();});on('fAdd','blur',function(){touch('addsub');upd();});
 on('fNolog','change',function(){F.nolog=this.checked;});
 on('fTpl','change',function(){F.tpl=this.value;var x=bySu(this.value);if(x){var s=snapF(x);F.sq=s.sq.filter(function(q){return q!==GSQ;});F.tl=s.tl;F.ts=s.ts;F.hw=s.hw;F.ex=s.ex;F.tag=s.tag;if(isGr(x))graceF(gInfo(x),F);}var sc=$('uxForm').scrollTop;drawCard();$('uxForm').scrollTop=sc;});
 on('fRestore','change',function(){CARD.restore=this.checked;var keep={exp:F.exp,status:F.status,tag:F.tag,desc:F.desc,tg:F.tg,email:F.email};CARD.F=snapF(CARD.u);Object.keys(keep).forEach(function(k){CARD.F[k]=keep[k];});if(CARD.restore)graceF(gInfo(CARD.u),CARD.F);var sc=$('uxForm').scrollTop;drawCard();$('uxForm').scrollTop=sc;});
 on('fResetTr','change',function(){CARD.resetTr=this.checked;});
 on('fRevert','click',function(){CARD.F=null;CARD.touched={};drawCard();});
 root.querySelectorAll('[data-mon]').forEach(function(b){b.addEventListener('click',function(){var m=+b.dataset.mon,base=create||isGr(CARD.u)?now():Math.max(now(),CARD.O.exp);F.exp=addMon(base,m);F.t0=base;$('fExp').value=dlv(F.exp);upd();});});
 root.querySelectorAll('[data-gb]').forEach(function(b){b.addEventListener('click',function(){var x=+b.dataset.gb;F.tl=x*GB;$('fTl').value=x||'';$('fTlU').value='gb';upd();});});
 root.querySelectorAll('#fHwM [data-hm]').forEach(function(b){b.addEventListener('click',function(){var m=b.dataset.hm;root.querySelectorAll('#fHwM button').forEach(function(x){x.classList.toggle('on',x===b);});$('fHwBox').style.display=m==='num'?'':'none';F.hw=m==='def'?null:(m==='off'?0:(parseInt($('fHw').value,10)||3));upd();});});
 root.querySelectorAll('#fSq input').forEach(function(i){i.addEventListener('change',function(){var v=i.value;F.sq=F.sq.filter(function(x){return x!==v;});if(i.checked)F.sq.push(v);F.sq.sort();i.closest('.ux-sqi').classList.toggle('on',i.checked);upd();});});
 on('fSave','click',function(){if(create)doCreate();else doSave();});
 upd();
}
function doSave(){
 var u=CARD.u,F=CARD.F,O=CARD.O,d=diffList(),gr=isGr(u)&&grTouch(d),rs=gr&&(CARD.resetTr||(CARD.restore&&u.st==='LIMITED'));if(!d.length)return;
 var notes=[];
 if(gr)notes.push(['hour','vio','Грейс завершится',CARD.restore?'прежний тариф вернётся':'сохранятся значения из формы']);
 if(rs)notes.push(['reset','info','Трафик обнулится','сейчас '+fb(u.used)]);
 if(gr&&u.st==='DISABLED'&&F.status!=='ACTIVE')notes.push(['power','warn','Останется выключенным','статус в форме не менялся']);
 if(fcPend(u.su)&&d.indexOf('exp')>-1)notes.push(['hour','info','Отсчёт от подключения отменится','срок будет таким, как в форме']);
 if(!gr&&u.st==='EXPIRED'&&d.indexOf('exp')>-1&&F.exp>now()&&F.status==='ACTIVE')notes.push(['check','ok','Статус станет «Активен»','']);
 var fields={};d.forEach(function(k){fields[API[k]]=apiVal(k,F[k]);});
 cfm({ic:'save',tone:gr?'vio':'acc',title:'Сохранить изменения',sub:'<b>'+esc(u.un)+'</b> · '+d.length+' '+plural(d.length,'поле','поля','полей'),
  rows:d.map(function(k){return [FICO[k],LBL[k],k==='hw'?esc(hwEff({hw:O[k],ex:F.ex}).txt):fmtH(k,O[k]),k==='hw'?esc(hwEff({hw:F[k],ex:F.ex}).txt):fmtH(k,F[k]),k==='sq'];}),notes:notes,hint:'В панель уйдут только эти поля',ok:'Сохранить',onOk:function(){
   busy(true);
   post('ua_save',{su:u.su,fields:JSON.stringify(fields),upd:CARD.O.upd,reset:rs?'1':''}).then(function(r){
    busy(false);
    if(r.conflict){cfClose();putUser(r.user,r.mw);cfm({ic:'alert',tone:'warn',title:'Пользователя изменили',sub:'пока форма была открыта — например, бот или панель',notes:[['refresh','info','Форма покажет свежие данные','ваши правки нужно будет повторить']],ok:'Обновить форму',onOk:function(){cfClose();CARD.F=null;CARD.touched={};drawCard();}});render();return;}
    if(!r.ok){if(window.uiAlert)uiAlert(r.error||'Ошибка','Панель не приняла');return;}
    cfClose();putUser(r.user,r.mw);CARD.F=null;CARD.tab='ov';CARD.devs=null;CARD.hist=null;
    if(r.warn&&window.uiAlert)uiAlert(r.warn);else toast(r.grace_closed?(CARD.restore?'Тариф возвращён · ':'Грейс завершён · ')+u.un:'Сохранено · '+u.un);
    render();drawCard();
   });
  }});
}
function doCreate(){
 var F=CARD.F;if(Object.keys(errs()).length){CARD.tried=true;CARD.upd();var el=$('uxDr').querySelector('input.err');if(el){el.focus();el.scrollIntoView({block:'center'});}return;}
 var notes=[];if(F.status==='DISABLED')notes.push(['power','warn','Создаётся выключенным','']);if(F.addsub)notes.push(['link','info','Доп-подписка',esc(F.addsub)]);if(F.nolog)notes.push(['eyeoff','info','Запросы не пишутся в лог','']);if(F.fc)notes.push(['hour','info','Ждём подключения до '+fdt(fcWait(F)),'не подключится — истечёт как обычно']);
 cfm({ic:'plus',title:'Создать пользователя',sub:'<b>'+esc(F.username)+'</b> · в панели Remnawave',
  rows:[['cal','Срок',null,F.fc?esc(durTxt(fcDur(F)))+' с первого подключения':fdt(F.exp)],['wave','Трафик',null,esc(fmtF('tl',F.tl)+(F.tl&&F.ts!=='NO_RESET'?' · '+fmtF('ts',F.ts).toLowerCase():''))],['dev','Устройства',null,esc(hwTxt(F.hw))],['net','Сквады',null,chips(F.sq)],['link','Внешний сквад',null,fmtH('ex',F.ex)]],
  notes:notes,hint:'Ссылку и ключи сгенерирует панель',ok:'Создать',onOk:function(){
   var f={username:F.username,expireAt:Math.round(F.exp/1000),status:F.status,trafficLimitBytes:F.tl,trafficLimitStrategy:F.ts,activeInternalSquads:F.sq};
   if(F.hw!==null)f.hwidDeviceLimit=F.hw;if(F.ex)f.externalSquadUuid=F.ex;if(F.tag)f.tag=F.tag;if(F.desc.trim())f.description=F.desc;if(F.tg)f.telegramId=F.tg;if(F.email)f.email=F.email;
   busy(true);
   post('ua_create',{fields:JSON.stringify(f),addsub:F.addsub,nolog:F.nolog?'1':'',fcdur:F.fc?String(fcDur(F)):''}).then(function(r){
    busy(false);
    if(!r.ok){if(window.uiAlert)uiAlert(r.error||'Ошибка','Панель не приняла');return;}
    cfClose();putUser(r.user,r.mw);CARD.done=r.user;render();drawCard();
    if(r.warn&&window.uiAlert)uiAlert(r.warn);else toast('Создан · '+r.user.un);
   });
  }});
}
function createDone(){
 var u=CARD.done;
 return '<div class="ux-dh"><div class="r1"><div class="ux-av">'+ico('check',20)+'</div><div><div class="nm">'+esc(u.un)+' '+pill(u)+'</div><div class="id">Пользователь создан в панели</div></div><button type="button" class="ux-ib x" data-close aria-label="Закрыть">'+ico('x',18)+'</button></div></div>'+
  '<div class="ux-db"><div class="ux-ok"><div class="ic">'+ico('check',26)+'</div><h3>Готово — ссылку можно отдавать</h3>'+
  (u.lk?'<p class="muted" style="margin:0;font-size:.86rem">Ссылка уже с адресом зеркала. '+(fcPend(u.su)?'Срок '+esc(durTxt(fcPend(u.su).dur))+' пойдёт с первого подключения, ждём до '+fdt(fcPend(u.su).until*1000):'Действует до '+fdt(expMs(u)))+'.</p><div class="lnk" data-copy="'+esc(u.lk)+'" data-tip="Нажмите, чтобы скопировать">'+esc(u.lk)+'</div><div class="ux-qr"><div class="box" id="uxOkQr"></div></div>':'<p class="muted" style="margin:0;font-size:.86rem">Адрес зеркала не задан — ссылку возьмите в панели.</p>')+
  '<div style="display:flex;gap:.5rem;flex-wrap:wrap;justify-content:center">'+(u.lk?'<button type="button" class="wb pri" data-a="copy">'+ico('copy')+'Скопировать ссылку</button>':'')+'<button type="button" class="wb" data-a="opencard">'+ico('user')+'Открыть карточку</button><button type="button" class="wb" data-a="again" data-w="users:create">'+ico('plus')+'Создать ещё</button></div></div></div>';
}

document.addEventListener('click',function(e){
 var t=e.target;
 var hb=t.closest&&t.closest('[data-help]');if(hb){e.preventDefault();help(hb.dataset.help);return;}
 if(!t.closest)return;
 if($('uxMenu').classList.contains('open')&&!t.closest('#uxMenu')&&!t.closest('[data-act="menu"],[data-a="menu"]'))closeMenu();
 if($('uxCols').classList.contains('open')&&!t.closest('#uxCols')&&!t.closest('#uxColsBtn'))closeCols();
 if(t.closest('#uxColsBtn')){if($('uxCols').classList.contains('open'))closeCols();else openCols(t.closest('#uxColsBtn'));return;}
 if(anmOpen()&&!t.closest('#uxAnM')&&!t.closest('#uxAn'))closeAnM();
 if(t.closest('#uxAn')){if(anmOpen())closeAnM();else openAnM(t.closest('#uxAn'));return;}
 var ap=t.closest('#uxAnM [data-anp]');if(ap){var v=ap.dataset.anp;if(v==='off')S.an=false;else{S.anp=v;S.an=true;try{localStorage.setItem('utbl_anp',v);}catch(_){}}S.page=1;closeAnM();render();return;}
 var mi=t.closest('#uxMenu [data-m]');if(mi){if(mi.disabled)return;var u0=menuFor;closeMenu();doAction(mi.dataset.m,u0);return;}
 if(!t.closest('#ux'))return;
 if(t.id==='uxCfOk'){if(CF&&CF.onOk&&!t.disabled)CF.onOk();return;}
 if(t.closest('[data-close="cf"]')||t.id==='uxCfOv'){cfClose();return;}
 if(t.closest('[data-close="qr"]')||t.id==='uxQrOv'){$('uxQrOv').classList.remove('open');return;}
 if(t.closest('[data-close="pick"]')||t.id==='uxPickOv'){closePick();return;}
 if(t.id==='uxOv'){closeCard();return;}
 var k=t.closest('.ux-kpi');if(k){S.f=S.f===k.dataset.f&&k.dataset.f!=='all'?'all':k.dataset.f;S.page=1;render();return;}
 var th=t.closest('#uxTbl th.srt');if(th){var s=th.dataset.s;setSort(s,S.sort===s?-S.dir:((s==='id'||s==='tr'||s==='on')?-1:1));return;}
 var dn=t.closest('.ux-flt [data-dens]');if(dn){S.dens=+dn.dataset.dens;try{localStorage.setItem('utbl_dens',String(S.dens));}catch(_){}render();return;}
 var uc=t.closest('[data-unchip]');if(uc){S[uc.dataset.unchip]='';fillSelects();S.page=1;render();return;}
 var pg=t.closest('[data-pg]');if(pg){S.page+=+pg.dataset.pg;render();return;}
 var tr=t.closest('#uxBody tr[data-su]');
 if(tr){var u=bySu(tr.dataset.su);if(!u)return;
  var ab=t.closest('[data-act]');if(ab){if(ab.disabled)return;if(ab.dataset.act==='menu'){if(menuFor===u)closeMenu();else openMenu(ab,u);}else doAction(ab.dataset.act,u);return;}
  openCard(u,'ov');return;}
 if(t.closest('#uxDr')){
  if(t.closest('[data-close]')){closeCard();return;}
  var cp=t.closest('[data-copy]');if(cp){copy(cp.dataset.copy,'Скопировано');return;}
  var qc=t.closest('[data-q]');if(qc){if(!CARD.create)qkRun(CARD.u,+qc.dataset.q);return;}
  var hb=t.closest('[data-hv]');if(hb){if(!CARD.create)hvAct(hb);return;}
  var tb=t.closest('[data-tab]');if(tb){if(tb.disabled)return;cardGo(tb.dataset.tab);return;}
  var da=t.closest('[data-a]');if(da){if(da.disabled)return;if(da.getAttribute('aria-disabled')==='true'){if(da.dataset.tip)toast(da.dataset.tip);return;}var a2=da.dataset.a,cu=CARD.create?CARD.done:CARD.u;
   if(a2==='menu'){if(menuFor)closeMenu();else openMenu(da,cu,true);return;}
   if(a2==='restore'){CARD.tab='edit';CARD.F=null;CARD.restore=true;CARD.touched={};drawCard();var fe=$('fExp');if(fe){fe.focus();fe.scrollIntoView({block:'center'});}return;}
   if(a2==='hwblock'){var dv=CARD.devs[+da.dataset.i],hw=String(dv.hwid||''),lc=hw.toLowerCase(),bl=C.hwb.indexOf(lc)>-1;
    cfm({ic:'ban',tone:bl?'ok':'bad',title:bl?'Снять блок устройства':'Заблокировать устройство',sub:'<b>'+esc(dv.deviceModel||dv.platform||'Устройство')+'</b> · '+esc(cu.un),notes:[bl?['check','ok','Клиент снова получит конфиг','']:['ban','bad','Клиент с этим HWID получит заглушку','снять можно здесь или в «Оверрайдах»']],hint:esc(hw),ok:bl?'Снять блок':'Заблокировать',danger:!bl,onOk:function(){busy(true);post('block_hwid',{hwid:hw,username:cu.un,block:bl?'0':'1'}).then(function(d){busy(false);if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка');return;}cfClose();if(bl)C.hwb=C.hwb.filter(function(x){return x!==lc;});else C.hwb.push(lc);toast(bl?'Блок снят':'Устройство заблокировано');drawCard();});}});return;}
   if(a2==='hwdel'){var dv2=CARD.devs[+da.dataset.i];cfm({ic:'trash',tone:'bad',title:'Удалить устройство',sub:'<b>'+esc(dv2.deviceModel||dv2.platform||'Устройство')+'</b> · '+esc(cu.un),notes:[['info','info','Освободит место в лимите','клиент сможет подключиться снова']],hint:esc(dv2.hwid||''),ok:'Удалить',danger:true,onOk:function(){busy(true);post('del_hwid',{uuid:cu.rv,hwid:dv2.hwid||''}).then(function(d){busy(false);if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка','Панель не приняла');return;}cfClose();toast('Устройство удалено');CARD.devs=null;drawCard();});}});return;}
   if(a2==='delall'){var list=CARD.devs.slice();cfm({ic:'trash',tone:'bad',title:'Удалить все устройства',sub:'<b>'+list.length+'</b> · '+esc(cu.un),ok:'Удалить все',danger:true,onOk:function(){cfClose();var i=0;(function next(){if(i>=list.length){toast('Устройства удалены');CARD.devs=null;drawCard();return;}post('del_hwid',{uuid:cu.rv,hwid:list[i++].hwid||''}).then(next);})();}});return;}
   if(a2==='slive'){CARD.live=null;drawCard();return;}
   if(a2==='ud'){var nd=+da.dataset.d;if(nd!==CARD.ud){CARD.ud=nd;CARD.usage=null;drawCard();}return;}
   if(a2==='urefresh'){CARD.usage=null;drawCard();return;}
   if(a2==='uhl'){var hn=uhN(da);CARD.uh=CARD.uh===hn?null:hn;if(CARD.uh===null)CARD.uht=null;uhlApply();return;}
   if(a2==='sdrop'){sessDrop(cu,da.dataset.ip||'');return;}
   if(a2==='sdropall'){sessDrop(cu,'');return;}
   if(a2==='opencard'){openCard(cu,'ov');return;}
   if(a2==='again'){openCreate();return;}
   if(a2==='fccancel'){cfm({ic:'x',tone:'warn',title:'Отменить отсчёт от подключения',sub:'<b>'+esc(cu.un)+'</b>',notes:[['cal','info','Срок останется как есть','до '+fdt(expMs(cu))]],ok:'Отменить отсчёт',onOk:function(){busy(true);post('ua_act',{su:cu.su,act:'fccancel'}).then(function(d){busy(false);if(!d.ok){if(window.uiAlert)uiAlert(d.error||'Ошибка');return;}cfClose();delete C.fc[cu.su];if(CARD.mw)CARD.mw.fc=null;toast('Отсчёт от подключения отменён · '+cu.un);render();drawCard();});}});return;}
   if(a2==='fcretry'){runOne('ua_act',{su:cu.su,act:'fcretry'},'Срок записан · '+cu.un).then(function(d){if(d&&!d.ok&&d.mw){applyMw(cu.su,d.mw);if(CARD)CARD.mw=d.mw;render();if(CARD)drawCard();}});return;}
   doAction(a2,cu);return;}
 }
});
$('uxCreate').addEventListener('click',function(){if(!this.disabled)openCreate();});
$('uxQkOv').addEventListener('input',function(e){var t=e.target,i=+t.dataset.i,f=t.dataset.f;if(!f||!QE||!QE[i])return;if(f==='n')QE[i].n=t.value;else if(f==='rs')QE[i].rs=t.checked?1:0;else{var v=parseInt(t.value,10);QE[i][f]=v>0?v:0;}qkSync(i);});
$('uxQkOv').addEventListener('click',function(e){var t=e.target;if(!QE)return;
 if(t.id==='uxQkOv'||t.closest('[data-close="qk"]')){qkEdClose();return;}
 var b=t.closest('button');if(!b||b.disabled)return;
 if(b.dataset.tu){var i=+b.dataset.i;QE[i].tu=b.dataset.tu;b.parentNode.querySelectorAll('button').forEach(function(x){x.classList.toggle('on',x===b);});b.closest('.fi').querySelector('input').max=b.dataset.tu==='d'?3650:120;qkSync(i);return;}
 if(b.dataset.mv){var a=+b.dataset.i,c=a+(+b.dataset.mv),x=QE[a];if(!QE[c])return;QE[a]=QE[c];QE[c]=x;qkEdDraw();return;}
 if(b.dataset.del!==undefined){QE.splice(+b.dataset.del,1);qkEdDraw();return;}
 if(b.dataset.qk==='add'){QE.push({n:'',tm:0,tu:'m',hw:0,tl:0,rs:0});qkEdDraw();var l=$('uxQkB').querySelector('.ux-qkr:last-child');if(l){l.scrollIntoView({block:'nearest'});l.querySelector('[data-f="tm"]').focus();}return;}
 if(b.dataset.qk==='def'){QE=JSON.parse(JSON.stringify(C.quickdef||[]));qkEdDraw();return;}
 if(b.id==='uxQkOk')qkSave();
});
var QK_HOVER=matchMedia('(hover:hover)').matches;
document.addEventListener('mouseover',function(e){if(!QK_HOVER||!CARD||CARD.create)return;var q=e.target.closest&&e.target.closest('#uxDr [data-q]');qkPv(q?+q.dataset.q:null);});
document.addEventListener('focusin',function(e){if(!CARD||CARD.create)return;var q=e.target.closest&&e.target.closest('#uxDr [data-q]');qkPv(q?+q.dataset.q:null);});
document.addEventListener('change',function(e){var t=e.target;if(t.matches&&t.matches('#uxDr [data-nl]')&&CARD&&!CARD.create)doAction('nolog',CARD.u);});
$('uxQ').addEventListener('input',function(){S.q=this.value.trim().toLowerCase();S.page=1;render();});
$('uxSq').addEventListener('change',function(){S.sq=this.value;S.page=1;render();});
$('uxTag').addEventListener('change',function(){S.tag=this.value;S.page=1;render();});
document.addEventListener('change',function(e){var t=e.target;if(t.matches&&t.matches('#uxCols [data-col]')){var k=t.dataset.col;S.hide=S.hide.filter(function(x){return x!==k;});if(!t.checked)S.hide.push(k);applyCols();post('users_cols',{hide:S.hide.join(',')}).then(function(r){if(!r.ok)toast('Колонки не сохранились');});return;}if(t.id==='uxSize'){S.size=parseInt(t.value,10);S.page=1;try{localStorage.setItem('utbl_size',String(S.size));}catch(_){}render();}});
document.addEventListener('keydown',function(e){if((e.key==='Enter'||e.key===' ')&&e.target.closest&&e.target.closest('.ux-dk>.go')){e.preventDefault();e.target.closest('.ux-dk>.go').click();return;}});
document.addEventListener('keydown',function(e){if(e.key!=='Escape')return;if(HVPOP){hvPopClose();return;}var dlg=document.getElementById('uiDlg');if(dlg&&dlg.classList.contains('open'))return;if($('uxQkOv').classList.contains('open')){qkEdClose();return;}if($('uxCfOv').classList.contains('open')){cfClose();return;}if($('uxMenu').classList.contains('open')){closeMenu();return;}if($('uxCols').classList.contains('open')){closeCols();return;}if(anmOpen()){closeAnM();return;}if($('uxPickOv').classList.contains('open')){closePick();return;}if($('uxQrOv').classList.contains('open')){$('uxQrOv').classList.remove('open');return;}if(CARD)closeCard();});
window.addEventListener('resize',closeMenu);
document.addEventListener('mouseover',function(e){var r=e.target.closest&&e.target.closest('#uxDr .ux-ut>div[data-n],#uxDr .ux-tdl>div[data-n],#uxDr .ux-cs b[data-n]');if(!r||!CARD)return;CARD.uht=uhN(r);uhlApply();});
document.addEventListener('mouseout',function(e){var r=e.target.closest&&e.target.closest('#uxDr .ux-ut>div[data-n],#uxDr .ux-tdl>div[data-n],#uxDr .ux-cs b[data-n]');if(!r||!CARD||CARD.uht==null)return;if(e.relatedTarget&&r.contains(e.relatedTarget))return;CARD.uht=null;uhlApply();});
document.addEventListener('scroll',function(e){if(e.target&&e.target.closest&&e.target.closest('#uxMenu'))return;closeMenu();},true);
document.addEventListener('click',function(e){if(!$('uxMenu').classList.contains('open')||!matchMedia('(max-width:600px)').matches||(e.target.closest&&e.target.closest('#uxMenu')))return;e.preventDefault();e.stopPropagation();closeMenu();},true);
tdyInit();fillSelects();render();
(function(){var m=/[?&]card=([^&#]+)/.exec(location.search);if(!m)return;var su=decodeURIComponent(m[1]),ct=/[?&]ct=edit(&|$)/.test(location.search)&&canW('users:update')?'edit':(/[?&]ct=dev(&|$)/.test(location.search)?'dev':'sess');try{history.replaceState(null,'',location.pathname+'?tab=users'+location.hash);}catch(e){}for(var i=0;i<U.length;i++)if(U[i].su===su){openCard(U[i],ct);if(ct==='edit')setTimeout(function(){var s=$('hvSec');if(s)s.scrollIntoView({block:'start'});},400);break;}})();
(function(){
var G=C.go||null;if(!G)return;
var pl=$('uxPlog');if(!pl)return;
var GI={bolt:'<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',boltx:'<path d="M13 2 4 14h7l-1 8 9-12h-7z"/><path d="m3 3 18 18"/>',code:'<path d="m8 7-5 5 5 5M16 7l5 5-5 5"/>',plug:'<path d="M12 22v-5M9 8V2M15 8V2M18 8v5a6 6 0 0 1-12 0V8z"/>',ref:'<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',dl:'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>'};
function gi(n,w){return '<svg viewBox="0 0 24 24" width="'+(w||16)+'" height="'+(w||16)+'" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+GI[n]+'</svg>';}
var ENG={go:['go','Go'],php:['php','PHP'],fb:['wn','PHP вместо Go']};
function eng(e){var x=ENG[e]||ENG.php;return '<span class="ux-eng '+x[0]+'">'+x[1]+'</span>';}
function p2(x){return (x<10?'0':'')+x;}
function tm(ts){var d=new Date(ts*1000),n=new Date(),hm=p2(d.getHours())+':'+p2(d.getMinutes());return d.toDateString()===n.toDateString()?hm:p2(d.getDate())+'.'+p2(d.getMonth()+1)+' '+hm;}
function sec(ms){return (ms/1000).toFixed(1).replace('.',',')+' с';}
function num(n){return String(n).replace(/\B(?=(\d{3})+(?!\d))/g,' ');}
var PS={f:'all',p:1,h:24},PL=null,loaded=false;
function card(k,s,fb){
 var ic=eng(k);
 if(!s)return '<div class="ux-psc"><div class="hd">'+ic+'</div><div class="em">'+(k==='go'?'Через Go опросов за этот период не было.':'Через PHP опросов за этот период не было.')+'</div></div>';
 var fv=s.full==null?'—':String(s.full).replace('.',',')+' %',fc=s.full==null?'':(s.full>=99?'ok':(s.full<90?'w':''));
 return '<div class="ux-psc"><div class="hd">'+ic+'<span class="n">'+num(s.n)+' опросов'+(fb?' · из них '+num(fb)+' вместо Go':'')+'</span></div><div class="ux-psg">'+
  '<div><div class="k">Все ноды</div><div class="v '+fc+'">'+fv+'</div><div class="d">опросов без пропусков</div></div>'+
  '<div><div class="k">Время</div><div class="v">'+sec(s.ms)+'</div><div class="d">медленнее всего '+sec(s.mx)+'</div></div>'+
  '<div><div class="k">Запросов</div><div class="v">'+num(s.reqs)+'</div><div class="d">к панели за опрос</div></div>'+
  '<div><div class="k">Подключений</div><div class="v">'+num(s.conns)+'</div><div class="d">в среднем за опрос</div></div></div></div>';
}
function plDraw(){
 var d=PL,S=d.sum||{},c=d.counts||{},h='';
 h+='<div class="ux-psm">'+card('go',S.go,0)+card('php',S.php,S.fb)+'</div>';
 h+='<p class="ux-psf">'+(S.fb?'Переходов на PHP — <b>'+num(S.fb)+'</b>'+(S.fb_last?', последний <b>'+tm(S.fb_last.ts)+'</b>'+(S.fb_last.err?': <span class="wn">'+esc(S.fb_last.err)+'</span>':''):'')+'. ':'')+(S.rt?'Опросов, где Go повторял ноду, — <b>'+num(S.rt)+'</b>. ':'')+'Здесь и опросы PHP до установки Go — с ними и сравнивать. Хранится '+7+' дней.</p>';
 var F=[['all','Все'],['go','Go'],['php','PHP'],['fb','PHP вместо Go'],['part','С пропусками'],['rt','С повтором']];
 h+='<div class="ux-plb"><span class="ux-plf" role="group" aria-label="Фильтр журнала">'+F.map(function(f){return '<button type="button" data-pf="'+f[0]+'" class="'+(PS.f===f[0]?'on':'')+'">'+f[1]+' <span class="c">'+num(c[f[0]]||0)+'</span></button>';}).join('')+'</span><span class="sp"></span><a class="wb" href="?sess_plog_csv=1" download>'+gi('dl',15)+'CSV за 7 дней</a></div>';
 if(!d.rows.length){h+='<p class="muted" style="font-size:.82rem;margin:.8rem 0 0">'+(c.all?'Под фильтр ничего не попало.':'Опросов ещё не было — планировщик сделает первый в ближайшую минуту.')+'</p>';pl.innerHTML=h;return;}
 h+='<table class="logtbl ux-plt"><thead><tr><th>Время</th><th>Кто</th><th>Ноды</th><th>Длился</th><th>Запросов</th><th>Подключений</th><th>Не ответили / ошибка</th></tr></thead><tbody>';
 d.rows.forEach(function(r){
  var nc=r.nodes>0&&r.ok===r.nodes?'':(r.ok===0?' zero':' part'),e=[];
  if(r.err){var i=r.err.indexOf(' · ');e.push(r.eng==='fb'||r.ok===0?'<b>'+esc(i>0?r.err.slice(0,i):r.err)+'</b>'+(i>0?esc(r.err.slice(i)):''):esc(r.err));}
  if(r.fail.length)e.push((e.length?'не ответили: ':'')+esc(r.fail.join(', ')));
  h+='<tr class="'+(r.eng==='fb'?'fb':'')+'"><td data-label="Время">'+tm(r.ts)+'</td><td data-label="Кто">'+eng(r.eng)+'</td><td data-label="Ноды" class="nd'+nc+'">'+r.ok+' / '+r.nodes+(r.retry.length?' <span class="ux-rtry" data-tip="'+esc('Повтор: '+r.retry.join(', '))+'">повтор'+(r.retry.length>1?' ×'+r.retry.length:'')+'</span>':'')+'</td><td data-label="Длился">'+sec(r.ms)+'</td><td data-label="Запросов">'+num(r.reqs)+'</td><td data-label="Подключений">'+num(r.conns)+'</td><td data-label="'+(r.err?'Ошибка':'Не ответили')+'" class="e"'+(e.length?'':' data-empty')+'>'+(e.length?e.join(' · '):'—')+'</td></tr>';
 });
 h+='</tbody></table>';
 var pages=Math.max(1,Math.ceil(d.total/d.per));
 h+='<div class="ux-plft"><span>Время — по часам браузера. В CSV — все опросы за 7 дней со всеми полями.</span>'+(pages>1?'<span class="pgr-nav"><button type="button" class="pgr-b" data-pp="'+(PS.p-1)+'"'+(PS.p<=1?' disabled':'')+' aria-label="Назад">‹</button><span class="pgr-st">'+PS.p+' из '+pages+'</span><button type="button" class="pgr-b" data-pp="'+(PS.p+1)+'"'+(PS.p>=pages?' disabled':'')+' aria-label="Вперёд">›</button></span>':'')+'</div>';
 pl.innerHTML=h;
}
function plLoad(){loaded=true;getj('sess_plog','&f='+PS.f+'&p='+PS.p+'&h='+PS.h).then(function(d){if(!d.ok){pl.innerHTML='<p class="muted" style="font-size:.82rem">'+esc(d.error||'Журнал не загрузился')+'</p>';return;}PL=d;plDraw();});}
pl.addEventListener('click',function(e){var b=e.target.closest('[data-pf],[data-pp]');if(!b||b.disabled)return;if(b.hasAttribute('data-pf')){PS.f=b.getAttribute('data-pf');PS.p=1;}else PS.p=+b.getAttribute('data-pp');plLoad();});
document.querySelectorAll('.ux-plh button').forEach(function(b){b.addEventListener('click',function(){PS.h=+b.getAttribute('data-h');document.querySelectorAll('.ux-plh button').forEach(function(x){x.classList.toggle('on',x===b);});plLoad();});});
var box=$('uxSess');
if(box&&!box.classList.contains('collapsed'))plLoad();
else if(box)box.querySelector('.coll-head').addEventListener('click',function(){if(!loaded)setTimeout(plLoad,0);});
})();
})();
    </script>
