<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$failures = 0;
$checks = [['PHP 8.2 or newer', version_compare(PHP_VERSION, '8.2.0', '>=')]];
foreach (['pdo', 'pdo_mysql', 'json', 'mbstring', 'openssl', 'curl'] as $extension) {
    $checks[] = ["PHP extension: {$extension}", extension_loaded($extension)];
}

$root = dirname(__DIR__);
$storage = $root . '/storage';
$checks[] = ['storage directory exists', is_dir($storage)];
$checks[] = ['storage directory is writable', is_dir($storage) && is_writable($storage)];
$checks[] = ['root .htaccess exists', is_file($root . '/.htaccess')];
$checks[] = ['storage protection exists', is_file($storage . '/.htaccess')];

foreach ($checks as [$label, $passed]) {
    echo ($passed ? '[OK]   ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$passed) {
        $failures++;
    }
}

echo PHP_EOL;
if ($failures) {
    echo "Preflight failed with {$failures} problem(s)." . PHP_EOL;
    exit(1);
}
echo 'Preflight passed.' . PHP_EOL;
