<?php
/**
 * One-shot release installer, used only by .github/workflows/deploy-hostinger.yml.
 *
 * Uploading Laravel's ~7,500 files one by one over Hostinger's FTP takes hours
 * and the server drops the connection long before that. Instead the workflow
 * uploads two zips plus a copy of this script under a random 64-hex-character
 * name, calls it once over HTTPS with that same token, and deletes it again.
 *
 * Safety:
 *  - The file name and the POSTed token are both a fresh random value per run;
 *    a wrong or missing token gets a 404 and nothing else.
 *  - The script deletes itself when it finishes (success or failure) and
 *    refuses to run if it is older than 30 minutes.
 *  - sanad-backend/.env and sanad-backend/storage/ are moved into the new
 *    release untouched; neither is ever in the zip.
 *
 * Backend switch: the new release is unpacked next to the live one
 * (sanad-backend.new), .env + storage/ are moved in, then the folders are
 * swapped with two renames. The previous release stays as sanad-backend.prev
 * until the next deploy (instant manual rollback: rename it back).
 */

declare(strict_types=1);

const TOKEN = '__DEPLOY_TOKEN__';
const BACKEND_REL = '__BACKEND_REL__';   // backend dir relative to this web root
const UPLOAD_REL = '__UPLOAD_REL__';     // folder holding the zips, relative to this web root

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$self = __FILE__;
$finish = static function (int $code, array $body) use ($self): void {
    @unlink($self);
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !hash_equals(TOKEN, (string) ($_POST['token'] ?? ''))) {
    http_response_code(404);
    exit;
}
if (time() - (int) filemtime($self) > 1800) {
    $finish(410, ['ok' => false, 'error' => 'installer expired']);
}

@set_time_limit(600);
@ignore_user_abort(true);

$log = [];
$root = __DIR__;
$backend = rtrim($root . '/' . BACKEND_REL, '/');
$uploadDir = rtrim($root . '/' . UPLOAD_REL, '/');
$backendZip = $uploadDir . '/backend.zip';
$frontendZip = $uploadDir . '/frontend.zip';

try {
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('PHP zip extension is not enabled (hPanel → PHP Configuration → zip)');
    }
    foreach ([$backendZip, $frontendZip] as $z) {
        if (!is_file($z)) {
            throw new RuntimeException('missing upload: ' . basename($z));
        }
    }

    $rmrf = static function (string $path) use (&$rmrf): void {
        if (is_link($path) || is_file($path)) {
            @unlink($path);
            return;
        }
        if (!is_dir($path)) {
            return;
        }
        foreach (scandir($path) ?: [] as $f) {
            if ($f !== '.' && $f !== '..') {
                $rmrf($path . '/' . $f);
            }
        }
        @rmdir($path);
    };
    $unzip = static function (string $zipFile, string $dest): array {
        $zip = new ZipArchive();
        if (($r = $zip->open($zipFile)) !== true) {
            throw new RuntimeException('cannot open ' . basename($zipFile) . " (code $r)");
        }
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        if (!$zip->extractTo($dest)) {
            throw new RuntimeException('extract failed: ' . basename($zipFile));
        }
        $zip->close();
        return $names;
    };

    // ── Backend ──────────────────────────────────────────────────────────────
    $new = $backend . '.new';
    $prev = $backend . '.prev';
    $rmrf($new);
    @mkdir($new, 0755, true);
    $n = count($unzip($backendZip, $new));
    if (!is_file($new . '/vendor/autoload.php') || !is_file($new . '/bootstrap/app.php')) {
        throw new RuntimeException('backend.zip is incomplete (no vendor/autoload.php)');
    }
    $log[] = "backend: unpacked $n entries";

    // Carry over server-only state from the live backend.
    if (is_dir($backend . '/storage')) {
        $rmrf($new . '/storage');
        if (!rename($backend . '/storage', $new . '/storage')) {
            throw new RuntimeException('could not move storage/ into the new release');
        }
        $log[] = 'backend: storage/ carried over';
    }
    foreach (['.env'] as $keep) {
        if (is_file($backend . '/' . $keep)) {
            if (!rename($backend . '/' . $keep, $new . '/' . $keep)) {
                throw new RuntimeException("could not move $keep into the new release");
            }
            $log[] = "backend: $keep carried over";
        }
    }

    // Make sure every folder Laravel writes to exists (first deploy).
    $skeleton = $new . '/storage-skeleton';
    if (is_dir($skeleton)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($skeleton, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($it as $item) {
            $target = $new . '/storage/' . substr($item->getPathname(), strlen($skeleton) + 1);
            if ($item->isDir()) {
                is_dir($target) || @mkdir($target, 0755, true);
            } elseif (!file_exists($target)) {
                @mkdir(dirname($target), 0755, true);
                copy($item->getPathname(), $target);
            }
        }
        $rmrf($skeleton);
    }
    foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/uploads', 'bootstrap/cache'] as $d) {
        is_dir($new . '/' . $d) || @mkdir($new . '/' . $d, 0755, true);
    }

    // Swap.
    $rmrf($prev);
    if (is_dir($backend) && !rename($backend, $prev)) {
        throw new RuntimeException('could not move the live backend aside');
    }
    if (!rename($new, $backend)) {
        if (is_dir($prev)) {
            @rename($prev, $backend);
        }
        throw new RuntimeException('could not activate the new backend');
    }
    $log[] = 'backend: new release is live (previous kept as ' . basename($prev) . ')';

    // ── Frontend ─────────────────────────────────────────────────────────────
    $names = $unzip($frontendZip, $root);
    $log[] = 'frontend: unpacked ' . count($names) . ' entries';
    // Drop hashed build files the new index.html no longer references.
    $keepAssets = array_flip(array_filter($names, static fn ($n) => str_starts_with($n, 'assets/')));
    $removed = 0;
    if (is_dir($root . '/assets')) {
        foreach (scandir($root . '/assets') ?: [] as $f) {
            if ($f !== '.' && $f !== '..' && is_file($root . '/assets/' . $f) && !isset($keepAssets['assets/' . $f])) {
                @unlink($root . '/assets/' . $f) && $removed++;
            }
        }
    }
    @unlink($root . '/default.php');   // Hostinger's placeholder page
    $log[] = "frontend: removed $removed old asset files";

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    @unlink($backendZip);
    @unlink($frontendZip);
    @rmdir($uploadDir);
    $finish(200, ['ok' => true, 'log' => $log]);
} catch (Throwable $e) {
    // If the swap never happened, give .env and storage/ back to the live backend.
    if (isset($new) && is_dir($backend) && is_dir($new)) {
        if (!is_dir($backend . '/storage') && is_dir($new . '/storage')) {
            @rename($new . '/storage', $backend . '/storage');
        }
        if (!is_file($backend . '/.env') && is_file($new . '/.env')) {
            @rename($new . '/.env', $backend . '/.env');
        }
    }
    @unlink($backendZip);
    @unlink($frontendZip);
    @rmdir($uploadDir);
    $finish(500, ['ok' => false, 'error' => $e->getMessage(), 'log' => $log]);
}
