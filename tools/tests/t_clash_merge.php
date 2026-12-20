<?php
declare(strict_types=1);

// Слияние Clash: как бы ни была записана вторая подписка, узлы и имена в группах сходятся, а отступы — от основной.
require __DIR__ . '/_boot.php';

$A = "mixed-port: 7890\nproxies:\n  - name: \"A 1\"\n    type: ss\n    server: a.example.net\n    port: 1\nproxy-groups:\n  - name: P\n    type: select\n    proxies:\n      - \"A 1\"\n  - name: Auto\n    type: url-test\n    proxies:\n      - A 1\nrules:\n  - MATCH,P\n";
$want = static fn(string $node, string $name) => "mixed-port: 7890\nproxies:\n{$node}\n  - name: \"A 1\"\n    type: ss\n    server: a.example.net\n    port: 1\nproxy-groups:\n  - name: P\n    type: select\n    proxies:\n      - \"A 1\"\n      - \"{$name}\"\n  - name: Auto\n    type: url-test\n    proxies:\n      - A 1\n      - \"{$name}\"\nrules:\n  - MATCH,P\n";
set_setting('addsub_label', '');
$label = addsub_label();
$nm = static fn(string $n) => $label !== '' ? $label . ' ' . $n : $n;
$block = static fn(string $n) => "  - name: \"{$n}\"\n    type: ss\n    server: b.example.net\n    port: 2";

foreach ([
    'как у панели'             => "proxies:\n  - name: B 1\n    type: ss\n    server: b.example.net\n    port: 2\nrules: []\n",
    'отступ 4'                 => "proxies:\n    - name: B 1\n      type: ss\n      server: b.example.net\n      port: 2\nrules: []\n",
    'без отступа'              => "proxies:\n- name: B 1\n  type: ss\n  server: b.example.net\n  port: 2\nrules: []\n",
    'одинарные кавычки'        => "proxies:\n  - name: 'B 1'\n    type: ss\n    server: b.example.net\n    port: 2\n",
    'комментарий после ключа'  => "proxies: # узлы\n  - name: B 1 # первый\n    type: ss\n    server: b.example.net\n    port: 2\n",
    'переводы строк Windows'   => "proxies:\r\n  - name: B 1\r\n    type: ss\r\n    server: b.example.net\r\n    port: 2\r\n",
] as $how => $b) t_eq($how, addsub_merge_clash($A, $b), $want($block($nm('B 1')), $nm('B 1')));

t_eq('имя не первым ключом', addsub_merge_clash($A, "proxies:\n- cipher: aes-128-gcm\n  plugin-opts:\n    name: чужое\n  name: B 1\n  type: ss\n"),
    $want("  - cipher: aes-128-gcm\n    plugin-opts:\n      name: чужое\n    name: \"{$nm('B 1')}\"\n    type: ss", $nm('B 1')));
t_eq('узел одной строкой', addsub_merge_clash($A, "proxies:\n    - {servername: x, name: 'B, 1', type: ss}\n"), $want("  - {servername: x, name: \"{$nm('B, 1')}\", type: ss}", $nm('B, 1')));
t_eq('узел в виде JSON', addsub_merge_clash($A, "proxies:\n  - {\"type\":\"ss\",\"name\":\"B 1\"}\n"), $want("  - {\"type\":\"ss\",\"name\":\"{$nm('B 1')}\"}", $nm('B 1')));
t_eq('имя с кодами символов', addsub_merge_clash($A, "proxies:\n  - name: \"\\U0001F1E9\\U0001F1EA \\x42 \\\"1\\\"\"\n    type: ss\n"), $want("  - name: \"" . $nm('🇩🇪 B \\"1\\"') . "\"\n    type: ss", $nm('🇩🇪 B \\"1\\"')));
t_eq('CRLF основной сохраняется', addsub_merge_clash(str_replace("\n", "\r\n", $A), "proxies:\n- name: B 1\n  type: ss\n"), str_replace("\n", "\r\n", $want("  - name: \"{$nm('B 1')}\"\n    type: ss", $nm('B 1'))));

$A0 = "proxies:\n- name: A 1\n  type: ss\nproxy-groups:\n- name: P\n  type: select\n  proxies:\n  - A 1\nrules:\n- MATCH,P\n";
t_eq('основная без отступов: узлы встают по ней', addsub_merge_clash($A0, "proxies:\n  - name: B 1\n    type: ss\n"),
    "proxies:\n- name: \"{$nm('B 1')}\"\n  type: ss\n- name: A 1\n  type: ss\nproxy-groups:\n- name: P\n  type: select\n  proxies:\n  - A 1\n  - \"{$nm('B 1')}\"\nrules:\n- MATCH,P\n");
t_eq('пустой список узлов', clash_insert_proxies("proxies: []\nproxy-groups:\n  - name: P\n    proxies:\n    type: select\n", ["  - {name: \"X\"}"], ['X']),
    "proxies:\n  - {name: \"X\"}\nproxy-groups:\n  - name: P\n    proxies:\n    - \"X\"\n    type: select\n");
$flow = "proxies: [{name: A, type: ss}]\nproxy-groups:\n  - name: P\n    proxies:\n      - A\n";
t_eq('узлы основной одной строкой: подписка не меняется', addsub_merge_clash($flow, "proxies:\n  - name: B 1\n    type: ss\n"), $flow);
t_eq('повтор имени узла или группы не добавляется', addsub_merge_clash(str_replace('A 1', $nm('B 1'), $A), "proxies:\n  - name: B 1\n    type: ss\n"), str_replace('A 1', $nm('B 1'), $A));
t_eq('вторая без узлов', addsub_merge_clash($A, "proxies: []\nrules: []\n"), $A);

t_done();
