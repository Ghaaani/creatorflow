<?php
/** CreatorFlow preflight checks. Does not bootstrap Laravel or expose secrets. */
$root = dirname(__DIR__);
$checks = [];
function reportCheck(string $name, bool $ok, string $hint = ''): void {
    global $checks;
    $checks[] = $ok;
    echo ($ok ? '[OK]   ' : '[FAIL] ') . $name . ($ok || !$hint ? '' : " — $hint") . PHP_EOL;
}
reportCheck('PHP >= 8.3', PHP_VERSION_ID >= 80300, 'Install PHP 8.3+');
foreach (['ctype','curl','dom','fileinfo','filter','hash','mbstring','openssl','pcre','pdo','session','tokenizer','xml','xmlwriter'] as $extension) {
    reportCheck("PHP extension: $extension", extension_loaded($extension), "Enable ext-$extension in php.ini");
}
reportCheck('PDO SQLite (local smoke tests)', extension_loaded('pdo_sqlite'), 'Install pdo_sqlite or configure a suitable database');
reportCheck('Composer dependencies: vendor/autoload.php', is_file($root.'/vendor/autoload.php'), 'Run composer install');
reportCheck('Node dependencies: node_modules', is_dir($root.'/node_modules'), 'Run npm ci');
reportCheck('Environment: .env', is_file($root.'/.env'), 'Copy .env.example to .env, then run php artisan key:generate');
reportCheck('Environment template: .env.example', is_file($root.'/.env.example'));
reportCheck('Storage folder: storage', is_dir($root.'/storage'));
reportCheck('Bootstrap cache folder', is_dir($root.'/bootstrap/cache'), 'Create bootstrap/cache with write permission');
$failures = count(array_filter($checks, static fn(bool $ok): bool => !$ok));
echo PHP_EOL . count($checks) . ' checks, ' . $failures . ' not ready.' . PHP_EOL;
exit($failures ? 1 : 0);
