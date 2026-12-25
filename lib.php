<?php

if (!defined('SUBMW')) define('SUBMW', 1);

require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/settings.php';
require_once __DIR__ . '/lib/overrides.php';
require_once __DIR__ . '/lib/substitution.php';
require_once __DIR__ . '/lib/logging.php';
require_once __DIR__ . '/lib/metrics.php';
require_once __DIR__ . '/lib/api.php';
require_once __DIR__ . '/lib/branding.php';
require_once __DIR__ . '/lib/grace.php';
if (is_file(__DIR__ . '/lib/gracewatch.php')) require_once __DIR__ . '/lib/gracewatch.php';
require_once __DIR__ . '/lib/squadconf.php';
require_once __DIR__ . '/lib/wglease.php';
require_once __DIR__ . '/lib/vless.php';
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/rules.php';
require_once __DIR__ . '/lib/update.php';
require_once __DIR__ . '/lib/chat.php';
require_once __DIR__ . '/lib/chat_photo.php';
require_once __DIR__ . '/lib/landing.php';
require_once __DIR__ . '/lib/subpage.php';
require_once __DIR__ . '/lib/pagekeys.php';
require_once __DIR__ . '/lib/tokscopes.php';
require_once __DIR__ . '/lib/addsub.php';
require_once __DIR__ . '/lib/users_admin.php';
require_once __DIR__ . '/lib/junk.php';
require_once __DIR__ . '/lib/chan.php';
require_once __DIR__ . '/lib/chanmw.php';
require_once __DIR__ . '/lib/appchan.php';
require_once __DIR__ . '/lib/appmw.php';
require_once __DIR__ . '/lib/geoip.php';
require_once __DIR__ . '/lib/reports.php';
require_once __DIR__ . '/lib/reports_view.php';
require_once __DIR__ . '/lib/clientver.php';
require_once __DIR__ . '/lib/gc.php';
if (is_file(__DIR__ . '/lib/sessions.php')) require_once __DIR__ . '/lib/sessions.php';
if (is_file(__DIR__ . '/lib/gosvc.php')) require_once __DIR__ . '/lib/gosvc.php';
if (is_file(__DIR__ . '/lib/usage.php')) require_once __DIR__ . '/lib/usage.php';
if (is_file(__DIR__ . '/lib/apistat.php')) require_once __DIR__ . '/lib/apistat.php';
if (is_file(__DIR__ . '/lib/panelrules.php')) require_once __DIR__ . '/lib/panelrules.php';
if (is_file(__DIR__ . '/lib/hostov.php')) require_once __DIR__ . '/lib/hostov.php';
if (is_file(__DIR__ . '/lib/backup.php')) require_once __DIR__ . '/lib/backup.php';
if (is_file(__DIR__ . '/lib/relink.php')) require_once __DIR__ . '/lib/relink.php';
// Прежний апдейтер пишет lib.php раньше lib/cron.php.
if (is_file(__DIR__ . '/lib/cron.php')) require_once __DIR__ . '/lib/cron.php';
