<?php

declare(strict_types=1);

// Installs the archive from dist/ in a temporary folder, then lets it update itself from the same
// archive. Unlike the unit tests, this really replaces the running vendor folder.
// To start from an older release: php scripts/check-update.php path/to/old.zip

use App\Services\Updates\UpdateService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;

$root = dirname(__DIR__);
$version = trim((string) file_get_contents($root.'/VERSION'));
$newZip = $root.'/dist/ShelfVault-'.$version.'.zip';
$oldZip = $argv[1] ?? $newZip;
$work = sys_get_temp_dir().'/shelfvault-update-'.bin2hex(random_bytes(4));

$zip = new ZipArchive;

if ($zip->open($oldZip) !== true || ! mkdir($work) || ! $zip->extractTo($work)) {
    fwrite(STDERR, "Could not extract {$oldZip}\n");
    exit(1);
}

$zip->close();
$site = is_file($work.'/artisan') ? $work : $work.'/ShelfVault';

if ($oldZip === $newZip) {
    file_put_contents($site.'/VERSION', "0.0.1-beta\n");
}

touch($work.'/database.sqlite');
file_put_contents($site.'/php.ini', 'keep');
file_put_contents($site.'/public/.htaccess', "\n# BEGIN Custom\n# keep\n# END Custom\n", FILE_APPEND);
file_put_contents($site.'/.env', implode("\n", [
    'APP_ENV=production',
    'APP_KEY=base64:'.base64_encode(random_bytes(32)),
    'DB_CONNECTION=sqlite',
    'DB_DATABASE='.$work.'/database.sqlite',
    'CACHE_STORE=file',
    'SESSION_DRIVER=file',
    'SHELFVAULT_INSTALLATION_MODE=classic',
    'SHELFVAULT_UPDATE_MANIFEST_URL=https://updates.example.test/manifest.json',
])."\n");

chdir($site);
require $site.'/vendor/autoload.php';
$app = require $site.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$kernel->call('migrate', ['--force' => true]);

Http::fake([
    'updates.example.test/*' => Http::response((string) file_get_contents($root.'/dist/update-manifest.json')),
    '*' => Http::response((string) file_get_contents($newZip)),
]);

$updates = $app->make(UpdateService::class);
$check = $updates->check();
$updates->install($check->toArray());

exec(PHP_BINARY.' '.escapeshellarg($site.'/artisan').' about --only=environment 2>&1', $output, $exitCode);

$failures = array_keys(array_filter([
    'version' => trim((string) file_get_contents($site.'/VERSION')) !== $version,
    'php.ini kept' => ! is_file($site.'/php.ini'),
    '.htaccess custom rules kept' => ! str_contains((string) file_get_contents($site.'/public/.htaccess'), '# keep'),
    'application starts' => $exitCode !== 0,
    'maintenance mode ended' => is_file($site.'/storage/framework/down'),
]));

if ($failures !== []) {
    fwrite(STDERR, 'Update check failed: '.implode(', ', $failures)."\n".implode("\n", $output)."\n");
    exit(1);
}

echo 'Updated '.basename($oldZip).' to '.$version.".\n";
