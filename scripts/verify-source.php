<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$required = [
    '.htaccess', 'app.php', 'bootstrap.php', 'index.php', 'install.php',
    'schema.sql', 'manifest.webmanifest', 'sw.js', 'cron/sync.php',
    'cron/sync-lib.php', 'assets/app.css', 'assets/extra.css',
    'assets/app.js', 'assets/apple-pwa.js', 'storage/.htaccess',
];

$failures = [];
foreach ($required as $path) {
    if (!is_file($root . '/' . $path)) {
        $failures[] = "Missing required file: {$path}";
    }
}
if (is_file($root . '/storage/config.php')) {
    $failures[] = 'Sensitive runtime file must not be packaged: storage/config.php';
}

$bootstrap = is_file($root . '/bootstrap.php') ? file_get_contents($root . '/bootstrap.php') : '';
$worker = is_file($root . '/sw.js') ? file_get_contents($root . '/sw.js') : '';
if (!preg_match("~const\\s+APP_BASE\\s*=\\s*['\"]\\/fm['\"]\\s*;~", (string) $bootstrap)) {
    $failures[] = 'bootstrap.php is not configured for /fm.';
}
if (!str_contains((string) $worker, "'/fm/")) {
    $failures[] = 'sw.js does not contain /fm/ PWA paths.';
}

if ($failures) {
    foreach ($failures as $failure) {
        fwrite(STDERR, '[FAIL] ' . $failure . PHP_EOL);
    }
    exit(1);
}
echo '[OK] Source tree is complete and contains no runtime configuration.' . PHP_EOL;
